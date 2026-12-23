<?php
declare(strict_types=1);

namespace Modules\AssistenciaTecnica\Services;

use Config\Database;
use Config\StorageGuard;
use Modules\AssistenciaTecnica\Repositories\OrdemServicoRepository;
use RuntimeException;

class OrdemServicoService
{
    public const STATUSES = [
        'aguardando_analise'   => 'Aguardando Análise',
        'aguardando_aprovacao' => 'Aguardando Aprovação',
        'em_manutencao'        => 'Em Manutenção',
        'aguardando_peca'      => 'Aguardando Peça',
        'testes_finais'        => 'Testes Finais',
        'pronto_retirada'      => 'Pronto para Retirada',
        'entregue'             => 'Entregue',
        'cancelada'            => 'Cancelada',
    ];

    public const CHECKLIST_ITEMS = [
        'liga_normalmente' => 'Equipamento liga',
        'tela_integra'     => 'Tela sem trincas/manchas',
        'carcaca_integra'  => 'Carcaça e dobradiças íntegras',
        'teclado_ok'       => 'Teclado / Touchpad funcionais',
        'carregador_ok'    => 'Fonte / Carregador entregue',
        'bateria_presente' => 'Bateria presente',
        'possui_backup'    => 'Cliente informou possuir backup dos dados',
    ];

    private OrdemServicoRepository $repo;

    public function __construct(?OrdemServicoRepository $repo = null)
    {
        $this->repo = $repo ?? new OrdemServicoRepository();
    }

    public function openOrder(array $data, array $uploadedPhotos, int $userId, array $hardwareItems = []): array
    {
        return Database::transaction(function () use ($data, $uploadedPhotos, $userId, $hardwareItems): array {
            $data['codigo_os'] = 'OS-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $data['token_aprovacao'] = bin2hex(random_bytes(32));

            $validParts = [];
            $partsSummaryLines = [];
            if (!empty($data['usou_pecas'])) {
                foreach ($hardwareItems as $part) {
                    $desc = trim((string)($part['descricao'] ?? ''));
                    $qtd = max(1, (int)($part['quantidade'] ?? 1));
                    $unit = max(0.0, round((float)($part['valor_unitario'] ?? 0), 2));
                    if ($desc === '') {
                        continue;
                    }
                    $validParts[] = [
                        'descricao'      => $desc,
                        'quantidade'     => $qtd,
                        'valor_unitario' => $unit,
                    ];
                    $partsSummaryLines[] = $qtd . 'x ' . $desc . ($unit > 0 ? ' (R$ ' . number_format($unit, 2, ',', '.') . ')' : '');
                }
            }

            if (empty($data['pecas_trocadas']) && !empty($partsSummaryLines)) {
                $data['pecas_trocadas'] = implode("\n", $partsSummaryLines);
            }

            $ordemId = $this->repo->create($data);

            $valorMaoObra = max(0.0, round((float)($data['valor_mao_obra'] ?? 0), 2));
            if ($valorMaoObra > 0) {
                $laborDesc = !empty($data['descricao_servico'])
                    ? 'Mão de Obra — ' . substr((string)$data['descricao_servico'], 0, 140)
                    : 'Mão de Obra — Manutenção de ' . (($data['tipo_equipamento'] ?? '') === 'desktop' ? 'Computador (Desktop)' : 'Notebook');
                $this->repo->addBudgetItem($ordemId, 'mao_obra', $laborDesc, 1, $valorMaoObra);
            }

            foreach ($validParts as $part) {
                if ($part['valor_unitario'] > 0) {
                    $this->repo->addBudgetItem($ordemId, 'peca', $part['descricao'], $part['quantidade'], $part['valor_unitario']);
                }
            }

            if ($valorMaoObra > 0 || !empty($validParts)) {
                $this->repo->recalculateTotals($ordemId);
            }

            $uploadErrors = [];

            foreach ($this->normalizeMultipleFiles($uploadedPhotos) as $photoFile) {
                if (($photoFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $stored = StorageGuard::storeUploadedFile($photoFile, 'assistencia/os_' . $ordemId, StorageGuard::ALLOWED_IMAGES);
                if ($stored['ok']) {
                    $this->repo->addPhoto($ordemId, $userId, 'entrada', $stored, 'Foto de entrada');
                } else {
                    $uploadErrors[] = $stored['error'] ?? 'Falha no upload de foto.';
                }
            }

            return ['id' => $ordemId, 'upload_errors' => $uploadErrors];
        });
    }

    public function updateBench(int $ordemId, array $data, ?float $directLaborPrice = null): void
    {
        Database::transaction(function () use ($ordemId, $data, $directLaborPrice): void {
            $this->repo->updateExecution($ordemId, $data);
            if ($directLaborPrice !== null) {
                $laborDesc = !empty($data['descricao_servico'])
                    ? 'Mão de Obra — ' . substr((string)$data['descricao_servico'], 0, 140)
                    : 'Mão de Obra — Manutenção Técnica';
                $this->repo->syncDirectLaborItem($ordemId, $directLaborPrice, $laborDesc);
                $this->repo->recalculateTotals($ordemId);
            }
        });
    }

    public function addItem(int $ordemId, string $tipo, string $descricao, int $quantidade, float $valorUnitario): void
    {
        if (!in_array($tipo, ['peca', 'mao_obra'], true) || $descricao === '' || $valorUnitario <= 0) {
            throw new RuntimeException('Dados inválidos para o item do orçamento da OS.');
        }

        Database::transaction(function () use ($ordemId, $tipo, $descricao, $quantidade, $valorUnitario): void {
            $this->repo->addBudgetItem($ordemId, $tipo, $descricao, max(1, $quantidade), $valorUnitario);
            $this->repo->recalculateTotals($ordemId);
        });
    }

    public function removeItem(int $itemId): ?int
    {
        return Database::transaction(function () use ($itemId): ?int {
            $ordemId = $this->repo->removeBudgetItem($itemId);
            if ($ordemId !== null) {
                $this->repo->recalculateTotals($ordemId);
            }
            return $ordemId;
        });
    }

    /**
     * Aprovação ou recusa de orçamento da OS via link seguro (com SELECT FOR UPDATE + log de auditoria).
     */
    public function decideBudgetByToken(string $token, string $acao, ?string $observacao, string $ip, string $ua): array
    {
        if (!in_array($acao, ['aprovado', 'recusado'], true)) {
            return ['ok' => false, 'message' => 'Ação inválida.'];
        }

        return Database::transaction(function () use ($token, $acao, $observacao, $ip, $ua): array {
            $pdo = Database::connection();
            $stmt = $pdo->prepare("SELECT * FROM os_ordens WHERE token_aprovacao = :token FOR UPDATE");
            $stmt->bindValue(':token', $token);
            $stmt->execute();
            $os = $stmt->fetch();

            if (!$os) {
                return ['ok' => false, 'message' => 'Ordem de Serviço não encontrada ou link inválido.'];
            }

            if (in_array($os['orcamento_status'], ['aprovado', 'recusado'], true)) {
                return ['ok' => false, 'message' => 'Este orçamento de OS já recebeu decisão anteriormente.'];
            }

            $novoStatusOs = $acao === 'aprovado' ? 'em_manutencao' : 'cancelada';
            $upd = $pdo->prepare("
                UPDATE os_ordens
                SET orcamento_status = :orc_status,
                    status = :os_status,
                    aprovado_em = CASE WHEN :acao_check = 'aprovado' THEN NOW() ELSE NULL END
                WHERE id = :id
            ");
            $upd->bindValue(':orc_status', $acao);
            $upd->bindValue(':os_status', $novoStatusOs);
            $upd->bindValue(':acao_check', $acao);
            $upd->bindValue(':id', (int)$os['id'], \PDO::PARAM_INT);
            $upd->execute();

            $this->repo->logApproval((int)$os['id'], $acao, $observacao, $ip, $ua);

            return [
                'ok'      => true,
                'ordem_id'=> (int)$os['id'],
                'message' => $acao === 'aprovado'
                    ? 'Orçamento aprovado! A equipe técnica já está autorizada a iniciar a manutenção.'
                    : 'Orçamento recusado. Nossa equipe entrará em contato para devolução do equipamento.',
            ];
        });
    }

    private function normalizeMultipleFiles(array $files): array
    {
        if (empty($files) || !isset($files['name'])) {
            return [];
        }
        if (!is_array($files['name'])) {
            return [$files];
        }
        $list = [];
        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            $list[] = [
                'name'     => $files['name'][$i] ?? '',
                'type'     => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error'    => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $files['size'][$i] ?? 0,
            ];
        }
        return $list;
    }
}
