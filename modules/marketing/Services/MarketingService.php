<?php
declare(strict_types=1);

namespace Modules\Marketing\Services;

use Config\Database;
use Config\StorageGuard;
use Modules\Marketing\Repositories\MarketingRepository;
use RuntimeException;

class MarketingService
{
    public const ETAPA_STATUSES = [
        'briefing'     => 'Briefing',
        'planejamento' => 'Planejamento',
        'producao'     => 'Produção',
        'em_aprovacao' => 'Em Aprovação',
        'concluido'    => 'Concluído',
    ];

    public const PROJETO_STATUSES = [
        'proposta'          => 'Aguardando Aprovação',
        'ajuste_solicitado' => 'Ajuste Solicitado',
        'aprovado'          => 'Aprovado',
        'em_andamento'      => 'Em Andamento',
        'concluido'         => 'Concluído',
        'cancelado'         => 'Cancelado',
    ];

    private MarketingRepository $repo;

    public function __construct(?MarketingRepository $repo = null)
    {
        $this->repo = $repo ?? new MarketingRepository();
    }

    public function createProposal(array $data, array $milestonesInput): int
    {
        return Database::transaction(function () use ($data, $milestonesInput): int {
            $data['token_aprovacao'] = bin2hex(random_bytes(32));
            $projectId = $this->repo->createProject($data);

            $ordem = 1;
            $validMilestones = [];
            foreach ($milestonesInput as $item) {
                $titulo = trim((string)($item['titulo'] ?? ''));
                if ($titulo === '') {
                    continue;
                }
                $validMilestones[] = [
                    'ordem'              => $ordem++,
                    'titulo'             => $titulo,
                    'descricao'          => trim((string)($item['descricao'] ?? '')),
                    'status'             => 'briefing',
                    'prazo'              => !empty($item['prazo']) ? $item['prazo'] : null,
                    'aguardando_cliente' => 0,
                ];
            }

            // Se o usuário não informar etapas customizadas, cria a linha do tempo padrão
            if (empty($validMilestones)) {
                $defaults = [
                    ['ordem' => 1, 'titulo' => 'Briefing e Diagnóstico', 'status' => 'briefing'],
                    ['ordem' => 2, 'titulo' => 'Planejamento Estratégico', 'status' => 'planejamento'],
                    ['ordem' => 3, 'titulo' => 'Produção de Criativos e Campanhas', 'status' => 'producao'],
                    ['ordem' => 4, 'titulo' => 'Revisão e Aprovação do Cliente', 'status' => 'em_aprovacao'],
                    ['ordem' => 5, 'titulo' => 'Entrega e Otimização Contínua', 'status' => 'concluido'],
                ];
                foreach ($defaults as $def) {
                    $this->repo->addMilestone($projectId, [
                        'ordem'              => $def['ordem'],
                        'titulo'             => $def['titulo'],
                        'descricao'          => '',
                        'status'             => 'briefing',
                        'prazo'              => null,
                        'aguardando_cliente' => $def['ordem'] === 1 ? 1 : 0,
                    ]);
                }
            } else {
                foreach ($validMilestones as $ms) {
                    $this->repo->addMilestone($projectId, $ms);
                }
            }

            return $projectId;
        });
    }

    /**
     * Processa decisão do cliente sobre proposta (aprovar ou solicitar ajuste) dentro de transação + auditoria.
     */
    public function processProposalDecision(string $token, string $action, ?string $observacao, string $ip, string $userAgent): array
    {
        if (!in_array($action, ['aprovado', 'ajuste_solicitado'], true)) {
            return ['ok' => false, 'message' => 'Ação inválida para esta proposta.'];
        }

        return Database::transaction(function () use ($token, $action, $observacao, $ip, $userAgent): array {
            $pdo = Database::connection();
            $stmt = $pdo->prepare("SELECT * FROM mkt_projetos WHERE token_aprovacao = :token FOR UPDATE");
            $stmt->bindValue(':token', $token);
            $stmt->execute();
            $project = $stmt->fetch();

            if (!$project) {
                return ['ok' => false, 'message' => 'Proposta não encontrada ou token inválido.'];
            }

            if (in_array($project['status'], ['aprovado', 'em_andamento', 'concluido', 'cancelado'], true)) {
                return ['ok' => false, 'message' => 'Esta proposta já foi finalizada/aprovada anteriormente.'];
            }

            $newStatus = $action === 'aprovado' ? 'em_andamento' : 'ajuste_solicitado';
            $this->repo->updateProjectStatus((int)$project['id'], $newStatus, $action === 'aprovado');
            $this->repo->logApproval((int)$project['id'], $action, $observacao, $ip, $userAgent);

            return [
                'ok'         => true,
                'project_id' => (int)$project['id'],
                'status'     => $newStatus,
                'message'    => $action === 'aprovado'
                    ? 'Proposta aprovada com sucesso! O acompanhamento em tempo real foi ativado.'
                    : 'Solicitação de ajuste registrada! Nossa equipe entrará em contato em breve.',
            ];
        });
    }

    /**
     * Atualiza status de uma etapa (milestone) e recalcula status geral do projeto automaticamente.
     */
    public function updateMilestone(int $milestoneId, string $status, bool $waitingClient): array
    {
        if (!isset(self::ETAPA_STATUSES[$status])) {
            throw new RuntimeException('Status de etapa inválido.');
        }

        return Database::transaction(function () use ($milestoneId, $status, $waitingClient): array {
            $milestone = $this->repo->findMilestoneById($milestoneId);
            if (!$milestone) {
                throw new RuntimeException('Etapa não encontrada.');
            }

            $projectId = (int)$milestone['projeto_id'];
            $this->repo->updateMilestoneStatus($milestoneId, $status, $waitingClient);

            // Recalcula progresso do projeto
            $all = $this->repo->getMilestones($projectId);
            $total = count($all);
            $done = count(array_filter($all, static fn($m) => $m['status'] === 'concluido'));

            if ($total > 0 && $done === $total) {
                $this->repo->updateProjectStatus($projectId, 'concluido');
            } else {
                $project = $this->repo->findById($projectId);
                if ($project && in_array($project['status'], ['aprovado', 'concluido'], true)) {
                    $this->repo->updateProjectStatus($projectId, 'em_andamento');
                }
            }

            return [
                'milestone' => $this->repo->findMilestoneById($milestoneId),
                'progress'  => [
                    'total'      => $total,
                    'completed'  => $done,
                    'percentage' => $total > 0 ? (int)round(($done / $total) * 100) : 0,
                ],
            ];
        });
    }

    public function uploadAttachment(int $projectId, ?int $milestoneId, int $userId, array $file): array
    {
        $stored = StorageGuard::storeUploadedFile($file, 'marketing/proj_' . $projectId, StorageGuard::ALLOWED_DOCS);
        if (!$stored['ok']) {
            return $stored;
        }

        $id = $this->repo->addAttachment($projectId, $milestoneId, $userId, $stored);
        return [
            'ok'         => true,
            'attachment' => [
                'id'            => $id,
                'nome_original' => $stored['original_name'],
                'mime_type'     => $stored['mime_type'],
                'tamanho_bytes' => $stored['size'],
                'created_at'    => date('Y-m-d H:i:s'),
            ],
        ];
    }
}
