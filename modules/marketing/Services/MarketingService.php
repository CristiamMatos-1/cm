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
        'proposta'          => 'Aguardando Autorização',
        'ajuste_solicitado' => 'Ajuste Solicitado',
        'aprovado'          => 'Autorizado',
        'em_andamento'      => 'Em Andamento',
        'concluido'         => 'Concluído',
        'cancelado'         => 'Cancelado',
    ];

    public const DEFAULT_CONDICOES = "1. Os honorários de gestão e implantação (setup) são pagos diretamente à DevSolutio conforme vencimento acordado.\n2. Os valores destinados às plataformas de anúncios e ferramentas (Meta Ads, Google Ads, etc.) são pagos diretamente pelo cliente às respectivas plataformas, não estando inclusos nos honorários da DevSolutio.\n3. O início da execução e veiculação das campanhas ocorre após a autorização desta proposta e liberação dos acessos necessários.\n4. Os relatórios de desempenho serão compartilhados periodicamente pelo painel em tempo real.";

    public const DEFAULT_DOCUMENT_TEMPLATE = "## 1. Diagnóstico Inicial e Cenário Atual\n- Situação atual da marca, canais ativos e principais gargalos identificados:\n\n## 2. Público-Alvo e Persona\n- Perfil do cliente ideal, dores, desejos e região de atuação:\n\n## 3. Estratégia de Canais e Funil de Conversão\n- Topo, meio e fundo de funil (Meta Ads, Google Ads, Orgânico, Landing Page, WhatsApp):\n\n## 4. Planejamento de Campanhas, Criativos e Copy\n- Linhas editoriais, ofertas principais e anúncios em produção:\n\n## 5. Evolução e Ajustes com o Cliente\n- Registro de decisões de reuniões, testes A/B e otimizações aplicadas:\n\n## 6. Próximos Passos e Pendências\n- Ações previstas para a próxima semana/ciclo:";

    private MarketingRepository $repo;

    public function __construct(?MarketingRepository $repo = null)
    {
        $this->repo = $repo ?? new MarketingRepository();
    }

    /**
     * Sanitiza e calcula soma das verbas destinadas diretamente às plataformas.
     *
     * @return array{items:array, total:float}
     */
    public function normalizePlatforms(array $platformsInput): array
    {
        $items = [];
        $total = 0.0;

        foreach ($platformsInput as $pl) {
            $nome = trim((string)($pl['plataforma'] ?? ''));
            $valor = max(0.0, round((float)($pl['valor'] ?? 0), 2));
            if ($nome === '' && $valor <= 0) {
                continue;
            }
            if ($nome === '') {
                continue;
            }
            $tipo = in_array($pl['tipo_cobranca'] ?? '', ['mensal', 'unico'], true) ? $pl['tipo_cobranca'] : 'mensal';
            $items[] = [
                'plataforma'      => substr($nome, 0, 120),
                'tipo_cobranca'   => $tipo,
                'valor'           => $valor,
                'forma_pagamento' => substr(trim((string)($pl['forma_pagamento'] ?? 'Pago diretamente pelo cliente na plataforma')), 0, 120),
                'observacao'      => substr(trim((string)($pl['observacao'] ?? '')), 0, 255),
            ];
            $total += $valor;
        }

        return ['items' => $items, 'total' => round($total, 2)];
    }

    /**
     * Calcula resumo financeiro separando claramente DevSolutio vs Plataformas.
     */
    public function computeFinancialSummary(array $project, array $platforms): array
    {
        $devSolutioFee = (float)($project['valor_devsolutio'] ?? 0);
        if ($devSolutioFee <= 0 && (float)($project['valor'] ?? 0) > 0) {
            $devSolutioFee = (float)$project['valor'];
        }
        $devSolutioSetup = (float)($project['valor_setup'] ?? 0);

        $platMensal = 0.0;
        $platUnico = 0.0;
        foreach ($platforms as $pl) {
            $v = (float)($pl['valor'] ?? 0);
            if (($pl['tipo_cobranca'] ?? 'mensal') === 'unico') {
                $platUnico += $v;
            } else {
                $platMensal += $v;
            }
        }
        $platTotal = !empty($platforms)
            ? round($platMensal + $platUnico, 2)
            : round((float)($project['valor_plataformas'] ?? 0), 2);

        $devSolutioTotalPrimeiroMes = round($devSolutioFee + $devSolutioSetup, 2);
        $investimentoTotalPrimeiroMes = round($devSolutioTotalPrimeiroMes + $platTotal, 2);
        $investimentoMensalRecorrente = round(
            ($project['tipo_cobranca'] === 'mensal' ? $devSolutioFee : 0.0) + $platMensal,
            2
        );

        return [
            'devsolutio_fee'                => $devSolutioFee,
            'devsolutio_setup'              => $devSolutioSetup,
            'devsolutio_primeiro_mes'       => $devSolutioTotalPrimeiroMes,
            'plataformas_mensal'            => round($platMensal, 2),
            'plataformas_unico'             => round($platUnico, 2),
            'plataformas_total'             => $platTotal,
            'investimento_total_primeiro_mes' => $investimentoTotalPrimeiroMes,
            'investimento_mensal_recorrente'  => $investimentoMensalRecorrente,
        ];
    }

    public function createProposal(array $data, array $platformsInput, array $milestonesInput, ?int $authorId = null): int
    {
        return Database::transaction(function () use ($data, $platformsInput, $milestonesInput, $authorId): int {
            $normPlatforms = $this->normalizePlatforms($platformsInput);
            $data['valor_plataformas'] = $normPlatforms['total'];
            $data['token_aprovacao'] = bin2hex(random_bytes(32));

            $projectId = $this->repo->createProject($data);
            $this->repo->replacePlatforms($projectId, $normPlatforms['items']);

            $docContent = trim((string)($data['documento_projeto'] ?? ''));
            if ($docContent !== '') {
                $this->repo->addDocumentRevision($projectId, $authorId, 1, 'Redação inicial do projeto', $docContent);
            }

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

            if (empty($validMilestones)) {
                $defaults = [
                    ['ordem' => 1, 'titulo' => 'Briefing, Diagnóstico e Acessos às Plataformas'],
                    ['ordem' => 2, 'titulo' => 'Planejamento Estratégico e Calendário'],
                    ['ordem' => 3, 'titulo' => 'Produção de Criativos e Setup de Campanhas'],
                    ['ordem' => 4, 'titulo' => 'Revisão e Aprovação do Cliente'],
                    ['ordem' => 5, 'titulo' => 'Publicação, Otimização e Relatório de Resultados'],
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

    public function updateProposal(int $projectId, array $data, array $platformsInput, ?int $authorId = null): void
    {
        Database::transaction(function () use ($projectId, $data, $platformsInput, $authorId): void {
            $existing = $this->repo->findById($projectId);
            $prevDoc = trim((string)($existing['documento_projeto'] ?? ''));
            $newDoc = trim((string)($data['documento_projeto'] ?? ''));

            $normPlatforms = $this->normalizePlatforms($platformsInput);
            $data['valor_plataformas'] = $normPlatforms['total'];
            $this->repo->updateProject($projectId, $data);
            $this->repo->replacePlatforms($projectId, $normPlatforms['items']);

            if ($newDoc !== '' && $newDoc !== $prevDoc) {
                $nextVer = $this->repo->getNextDocumentVersion($projectId);
                $this->repo->addDocumentRevision($projectId, $authorId, $nextVer, 'Atualização via edição da proposta', $newDoc);
            }
        });
    }

    /**
     * Salva a redação viva do projeto de Marketing Digital e registra nova versão no histórico (transação MySQL).
     */
    public function saveProjectDocument(int $projectId, int $authorId, string $conteudo, ?string $resumo = null): array
    {
        $cleanContent = trim(str_replace("\0", '', $conteudo));
        $cleanResumo = $resumo !== null ? trim(str_replace("\0", '', $resumo)) : '';

        return Database::transaction(function () use ($projectId, $authorId, $cleanContent, $cleanResumo): array {
            $pdo = Database::connection();
            $stmt = $pdo->prepare("SELECT id FROM mkt_projetos WHERE id = :id FOR UPDATE");
            $stmt->bindValue(':id', $projectId, \PDO::PARAM_INT);
            $stmt->execute();
            if (!$stmt->fetch()) {
                throw new RuntimeException('Projeto de marketing não encontrado.');
            }

            $this->repo->updateProjectDocument($projectId, $cleanContent);

            $versao = $this->repo->getNextDocumentVersion($projectId);
            $resumoFinal = $cleanResumo !== '' ? $cleanResumo : ($versao === 1 ? 'Redação inicial do projeto' : 'Atualização da redação do projeto');
            $revId = $this->repo->addDocumentRevision($projectId, $authorId, $versao, $resumoFinal, $cleanContent);

            return [
                'revision_id'       => $revId,
                'versao'            => $versao,
                'resumo_alteracao'  => $resumoFinal,
                'conteudo_snapshot' => $cleanContent,
                'created_at'        => date('d/m/Y H:i'),
            ];
        });
    }

    /**
     * Processa decisão do cliente sobre proposta (aprovar ou solicitar ajuste) dentro de transação + auditoria.
     */
    public function processProposalDecision(
        string $token,
        string $action,
        ?string $autorizadorNome,
        ?string $observacao,
        string $ip,
        string $userAgent
    ): array {
        if (!in_array($action, ['aprovado', 'ajuste_solicitado'], true)) {
            return ['ok' => false, 'message' => 'Ação inválida para esta proposta.'];
        }

        return Database::transaction(function () use ($token, $action, $autorizadorNome, $observacao, $ip, $userAgent): array {
            $pdo = Database::connection();
            $stmt = $pdo->prepare("SELECT * FROM mkt_projetos WHERE token_aprovacao = :token FOR UPDATE");
            $stmt->bindValue(':token', $token);
            $stmt->execute();
            $project = $stmt->fetch();

            if (!$project) {
                return ['ok' => false, 'message' => 'Proposta não encontrada ou token inválido.'];
            }

            if (in_array($project['status'], ['aprovado', 'em_andamento', 'concluido', 'cancelado'], true)) {
                return ['ok' => false, 'message' => 'Esta proposta já foi autorizada/finalizada anteriormente.'];
            }

            $newStatus = $action === 'aprovado' ? 'em_andamento' : 'ajuste_solicitado';
            $cleanNome = $autorizadorNome !== null ? substr(trim($autorizadorNome), 0, 150) : null;

            $this->repo->updateProjectStatus((int)$project['id'], $newStatus, $action === 'aprovado', $cleanNome);
            $this->repo->logApproval((int)$project['id'], $action, $cleanNome, $observacao, $ip, $userAgent);

            return [
                'ok'         => true,
                'project_id' => (int)$project['id'],
                'status'     => $newStatus,
                'message'    => $action === 'aprovado'
                    ? 'Proposta autorizada com sucesso! O acompanhamento em tempo real foi ativado.'
                    : 'Solicitação de ajuste registrada! A equipe DevSolutio revisará e retornará em breve.',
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
