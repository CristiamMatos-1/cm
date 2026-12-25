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

    public function openOrder(
        array $data,
        array $uploadedPhotos,
        int $userId,
        array $hardwareItems = [],
        array $laborItems = []
    ): array {
        return Database::transaction(function () use ($data, $uploadedPhotos, $userId, $hardwareItems, $laborItems): array {
            $data['codigo_os'] = 'OS-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $data['token_aprovacao'] = bin2hex(random_bytes(32));

            $validLabors = [];
            $laborSummaryLines = [];
            foreach ($laborItems as $lab) {
                $desc = trim((string)($lab['descricao'] ?? ''));
                $qtd = max(1, (int)($lab['quantidade'] ?? 1));
                $unit = max(0.0, round((float)($lab['valor_unitario'] ?? 0), 2));
                $catId = !empty($lab['servico_catalogo_id']) ? (int)$lab['servico_catalogo_id'] : null;

                $catItem = $catId ? $this->repo->findLaborCatalogById($catId) : null;
                if ($desc === '' && $catItem) {
                    $desc = (string)$catItem['nome'];
                }
                if ($desc === '' || $unit <= 0) {
                    continue;
                }

                $custo = array_key_exists('custo_unitario', $lab) && $lab['custo_unitario'] !== null
                    ? max(0.0, round((float)$lab['custo_unitario'], 2))
                    : ($catItem ? (float)$catItem['custo_operacional'] : 0.0);

                $validLabors[] = [
                    'descricao'            => $desc,
                    'quantidade'           => $qtd,
                    'valor_unitario'       => $unit,
                    'servico_catalogo_id'  => $catId,
                    'custo_unitario'       => $custo,
                    'aliquota_iss'         => isset($lab['aliquota_iss']) ? (float)$lab['aliquota_iss'] : ($catItem ? (float)$catItem['aliquota_iss'] : LaborPricingService::ISS_NOVA_LIMA_PADRAO),
                    'aliquota_federal'     => isset($lab['aliquota_federal']) ? (float)$lab['aliquota_federal'] : ($catItem ? (float)$catItem['aliquota_federal'] : LaborPricingService::FEDERAL_SERVICO_PADRAO),
                    'codigo_servico_lc116' => !empty($lab['codigo_servico_lc116']) ? (string)$lab['codigo_servico_lc116'] : ($catItem ? (string)$catItem['codigo_servico_lc116'] : '14.01'),
                ];
                $laborSummaryLines[] = ($qtd > 1 ? $qtd . 'x ' : '') . $desc . ' (R$ ' . number_format($unit * $qtd, 2, ',', '.') . ')';
            }

            if (empty($data['descricao_servico']) && !empty($laborSummaryLines)) {
                $data['descricao_servico'] = implode("\n", $laborSummaryLines);
            }

            $catalogoRepo = new \Modules\Vendas\Repositories\CatalogoRepository();
            $validParts = [];
            $partsSummaryLines = [];
            if (!empty($data['usou_pecas'])) {
                foreach ($hardwareItems as $part) {
                    $catItemId = !empty($part['catalogo_item_id']) ? (int)$part['catalogo_item_id'] : null;
                    $catRow = $catItemId ? $catalogoRepo->findById($catItemId) : null;
                    $desc = trim((string)($part['descricao'] ?? ''));
                    if ($desc === '' && $catRow) {
                        $desc = (string)$catRow['nome'];
                    }
                    $qtd = max(1, (int)($part['quantidade'] ?? 1));
                    $unit = max(0.0, round((float)($part['valor_unitario'] ?? 0), 2));
                    if ($unit <= 0 && $catRow) {
                        $unit = (float)$catRow['preco_padrao'];
                    }
                    if ($desc === '') {
                        continue;
                    }
                    $custoPart = array_key_exists('custo_unitario', $part) && $part['custo_unitario'] !== null
                        ? max(0.0, round((float)$part['custo_unitario'], 2))
                        : ($catRow ? (float)($catRow['preco_custo'] ?? 0) : 0.0);

                    $validParts[] = [
                        'catalogo_item_id' => $catItemId,
                        'descricao'        => $desc,
                        'quantidade'       => $qtd,
                        'valor_unitario'   => $unit,
                        'custo_unitario'   => $custoPart,
                        'aliquota_imposto' => isset($part['aliquota_imposto']) ? (float)$part['aliquota_imposto'] : ($catRow ? (float)($catRow['aliquota_tributo_aprox'] ?? LaborPricingService::TRIBUTO_PECA_PADRAO) : LaborPricingService::TRIBUTO_PECA_PADRAO),
                        'ncm'              => $catRow ? ($catRow['ncm'] ?? null) : null,
                        'cfop'             => $catRow ? ($catRow['cfop_interno'] ?? '5102') : null,
                        'ean_gtin'         => $catRow ? ($catRow['ean_gtin'] ?? 'SEM GTIN') : null,
                    ];
                    $partsSummaryLines[] = $qtd . 'x ' . $desc
                        . ($catRow && !empty($catRow['ncm']) ? ' [NCM ' . $catRow['ncm'] . ']' : '')
                        . ($unit > 0 ? ' (R$ ' . number_format($unit, 2, ',', '.') . ')' : '');
                }
            }

            if (empty($data['pecas_trocadas']) && !empty($partsSummaryLines)) {
                $data['pecas_trocadas'] = implode("\n", $partsSummaryLines);
            }

            $ordemId = $this->repo->create($data);

            if (!empty($validLabors)) {
                foreach ($validLabors as $lab) {
                    $this->repo->addBudgetItem(
                        $ordemId,
                        'mao_obra',
                        $lab['descricao'],
                        $lab['quantidade'],
                        $lab['valor_unitario'],
                        [
                            'servico_catalogo_id'  => $lab['servico_catalogo_id'],
                            'custo_unitario'       => $lab['custo_unitario'],
                            'aliquota_iss'         => $lab['aliquota_iss'],
                            'aliquota_federal'     => $lab['aliquota_federal'],
                            'codigo_servico_lc116' => $lab['codigo_servico_lc116'],
                        ]
                    );
                }
            } else {
                $valorMaoObra = max(0.0, round((float)($data['valor_mao_obra'] ?? 0), 2));
                if ($valorMaoObra > 0) {
                    $laborDesc = !empty($data['descricao_servico'])
                        ? 'Mão de Obra — ' . substr((string)$data['descricao_servico'], 0, 140)
                        : 'Mão de Obra — Manutenção de ' . (($data['tipo_equipamento'] ?? '') === 'desktop' ? 'Computador (Desktop)' : 'Notebook');
                    $this->repo->addBudgetItem($ordemId, 'mao_obra', $laborDesc, 1, $valorMaoObra);
                }
            }

            foreach ($validParts as $part) {
                if ($part['valor_unitario'] > 0) {
                    $this->repo->addBudgetItem($ordemId, 'peca', $part['descricao'], $part['quantidade'], $part['valor_unitario'], [
                        'catalogo_item_id' => $part['catalogo_item_id'],
                        'custo_unitario'   => $part['custo_unitario'],
                        'aliquota_imposto' => $part['aliquota_imposto'],
                        'ncm'              => $part['ncm'],
                        'cfop'             => $part['cfop'],
                        'ean_gtin'         => $part['ean_gtin'],
                    ]);
                    if (!empty($part['catalogo_item_id'])) {
                        $catalogoRepo->decrementStock((int)$part['catalogo_item_id'], (float)$part['quantidade']);
                    }
                }
            }

            if (!empty($validLabors) || !empty($validParts) || ((float)($data['valor_mao_obra'] ?? 0) > 0)) {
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

    public function addItem(
        int $ordemId,
        string $tipo,
        string $descricao,
        int $quantidade,
        float $valorUnitario,
        array $meta = []
    ): void {
        if (!in_array($tipo, ['peca', 'mao_obra'], true)) {
            throw new RuntimeException('Tipo de item inválido para o orçamento da OS.');
        }

        if ($tipo === 'mao_obra' && !empty($meta['servico_catalogo_id'])) {
            $catItem = $this->repo->findLaborCatalogById((int)$meta['servico_catalogo_id']);
            if ($catItem) {
                if ($descricao === '') {
                    $descricao = (string)$catItem['nome'];
                }
                if ($valorUnitario <= 0) {
                    $valorUnitario = (float)$catItem['valor_padrao'];
                }
                if (!isset($meta['custo_unitario']) || $meta['custo_unitario'] === null) {
                    $meta['custo_unitario'] = (float)$catItem['custo_operacional'];
                }
                if (!isset($meta['aliquota_iss']) || $meta['aliquota_iss'] === null) {
                    $meta['aliquota_iss'] = (float)$catItem['aliquota_iss'];
                }
                if (!isset($meta['aliquota_federal']) || $meta['aliquota_federal'] === null) {
                    $meta['aliquota_federal'] = (float)$catItem['aliquota_federal'];
                }
                if (empty($meta['codigo_servico_lc116'])) {
                    $meta['codigo_servico_lc116'] = (string)$catItem['codigo_servico_lc116'];
                }
            }
        } elseif ($tipo === 'peca' && !empty($meta['catalogo_item_id'])) {
            $catalogoRepo = new \Modules\Vendas\Repositories\CatalogoRepository();
            $hwItem = $catalogoRepo->findById((int)$meta['catalogo_item_id']);
            if ($hwItem) {
                if ($descricao === '') {
                    $descricao = (string)$hwItem['nome'];
                }
                if ($valorUnitario <= 0) {
                    $valorUnitario = (float)$hwItem['preco_padrao'];
                }
                if (!isset($meta['custo_unitario']) || $meta['custo_unitario'] === null) {
                    $meta['custo_unitario'] = (float)($hwItem['preco_custo'] ?? 0);
                }
                if (!isset($meta['aliquota_imposto']) || $meta['aliquota_imposto'] === null) {
                    $meta['aliquota_imposto'] = (float)($hwItem['aliquota_tributo_aprox'] ?? LaborPricingService::TRIBUTO_PECA_PADRAO);
                }
                $meta['ncm'] = $hwItem['ncm'] ?? null;
                $meta['cfop'] = $hwItem['cfop_interno'] ?? '5102';
                $meta['ean_gtin'] = $hwItem['ean_gtin'] ?? 'SEM GTIN';
            }
        }

        if ($descricao === '' || $valorUnitario <= 0) {
            throw new RuntimeException('Informe a descrição e um valor unitário maior que zero.');
        }

        Database::transaction(function () use ($ordemId, $tipo, $descricao, $quantidade, $valorUnitario, $meta): void {
            $this->repo->addBudgetItem($ordemId, $tipo, $descricao, max(1, $quantidade), $valorUnitario, $meta);
            if ($tipo === 'peca' && !empty($meta['catalogo_item_id'])) {
                (new \Modules\Vendas\Repositories\CatalogoRepository())->decrementStock((int)$meta['catalogo_item_id'], (float)max(1, $quantidade));
            }
            $this->repo->recalculateTotals($ordemId);
        });
    }

    public function updateItem(int $itemId, array $data): ?int
    {
        return Database::transaction(function () use ($itemId, $data): ?int {
            $ordemId = $this->repo->updateBudgetItem($itemId, $data);
            if ($ordemId !== null) {
                $this->repo->recalculateTotals($ordemId);
            }
            return $ordemId;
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
