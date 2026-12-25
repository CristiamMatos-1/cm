<?php
declare(strict_types=1);

namespace Modules\EstruturaRede\Services;

use app\Helpers\Security;
use Modules\EstruturaRede\Repositories\RedeRepository;

/**
 * Regras de negócio do módulo Estrutura de Rede:
 * - Cálculos de perda/sobra de cabo e BDI
 * - Explosão automática de Kits em Materiais (NF-e) e Serviços (NFS-e)
 * - Seed opcional de catálogo técnico padrão de cabeamento estruturado
 * - Construção da Proposta Técnica/Comercial A4 separada (Materiais vs. Mão de Obra)
 */
class RedeService
{
    public const UNIDADES = [
        'UN' => 'UN — Unidade',
        'MT' => 'MT — Metro',
        'CX' => 'CX — Caixa',
        'HR' => 'HR — Hora Técnica',
        'PT' => 'PT — Ponto de Rede',
    ];

    public const STATUS_PROJETO = [
        'LEVANTAMENTO' => 'Levantamento de Campo',
        'ORCAMENTO'    => 'Orçamento em Análise',
        'APROVADO'     => 'Aprovado',
        'EM_EXECUCAO'  => 'Em Execução',
        'CERTIFICACAO' => 'Em Certificação',
        'CONCLUIDO'    => 'Concluído (As-Built)',
        'CANCELADO'    => 'Cancelado',
    ];

    public const TRABALHO_ALTURA = [
        'NAO'        => 'Não necessário (até 2m)',
        'ESCADA'     => 'Escada (2m a 4m)',
        'ANDAIME'    => 'Andaime Tubular / Torre',
        'PLATAFORMA' => 'Plataforma Elevatória (NR-35)',
    ];

    public const TIPO_PROJETO = [
        'NOVA_ESTRUTURA'         => 'Nova Estrutura (Topologia & Implantação)',
        'MANUTENCAO_DIAGNOSTICO' => 'Estrutura Existente (Diagnóstico & Manutenção)',
    ];

    public const DIAGNOSTICO_STATUS = [
        'OK'      => 'OK — Conforme',
        'ALERTA'  => 'ALERTA — Atenção',
        'CRITICO' => 'CRÍTICO — Ação Imediata',
    ];

    public const DIAGNOSTICO_CATEGORIAS = [
        'Rack e Organização',
        'Cabeamento e Conectividade',
        'Identificação e Documentação',
        'Energia, Aterramento e Nobreak',
        'Climatização e Ventilação',
        'Ativos de Rede (Switch / Firewall / Wi-Fi)',
        'Segurança Física e Lógica',
    ];

    public const TOPOLOGIA_TIPOS = [
        'LINK'        => 'Link / Modem ISP',
        'FIREWALL'    => 'Firewall / UTM',
        'ROTEADOR'    => 'Roteador / Gateway',
        'SWITCH'      => 'Switch (Core / Acesso)',
        'PATCH_PANEL' => 'Patch Panel',
        'AP'          => 'Access Point Wi-Fi',
        'SERVIDOR'    => 'Servidor / NAS',
        'ENDPOINT'    => 'Ponto Final / Equipamento',
    ];

    public const CORES_PATCH_CORD = [
        'Azul'     => '#2563EB',
        'Amarelo'  => '#EAB308',
        'Vermelho' => '#DC2626',
        'Verde'    => '#16A34A',
        'Cinza'    => '#6B7280',
        'Preto'    => '#1F2937',
        'Branco'   => '#E5E7EB',
        'Laranja'  => '#EA580C',
    ];

    public const TIPOS_DISPOSITIVO = [
        'PC'          => 'Computador / Estação',
        'IMPRESSORA'  => 'Impressora de Rede',
        'AP_WIFI'     => 'Access Point Wi-Fi',
        'CAMERA_CFTV' => 'Câmera IP / CFTV',
        'TELEFONE_IP' => 'Telefone IP / VoIP',
        'SERVIDOR'    => 'Servidor / Storage',
        'UPLINK'      => 'Uplink / Cascata',
        'OUTRO'       => 'Outro Equipamento',
    ];

    public const STATUS_PORTA = [
        'ATIVO'   => 'Ativo',
        'LIVRE'   => 'Livre',
        'DEFEITO' => 'Defeito',
        'RESERVA' => 'Reserva',
    ];

    public const STATUS_TESTE = [
        'PENDENTE'  => 'Pendente',
        'APROVADO'  => 'Aprovado (Certificado)',
        'REPROVADO' => 'Reprovado',
    ];

    private RedeRepository $repo;

    public function __construct(?RedeRepository $repo = null)
    {
        $this->repo = $repo ?? new RedeRepository();
    }

    /**
     * Calcula quantidade final (com % perda para cabos/infra) e subtotal (com % BDI).
     *
     * @return array{quantidade_final:float, preco_com_bdi:float, subtotal:float}
     */
    public function calcularLinha(
        float $quantidadeBase,
        float $precoUnitario,
        bool $aplicaPerdaCabo,
        float $percentualPerdaCabo,
        float $percentualBdi
    ): array {
        $qtdBase = max(0.0, $quantidadeBase);
        $perda = $aplicaPerdaCabo ? max(0.0, $percentualPerdaCabo) : 0.0;
        $bdi = max(0.0, $percentualBdi);

        $qtdFinal = round($qtdBase * (1 + ($perda / 100)), 2);
        $precoComBdi = round(max(0.0, $precoUnitario) * (1 + ($bdi / 100)), 2);
        $subtotal = round($qtdFinal * $precoComBdi, 2);

        return [
            'quantidade_final' => $qtdFinal,
            'preco_com_bdi'    => $precoComBdi,
            'subtotal'         => $subtotal,
        ];
    }

    /**
     * Recalcula todas as linhas do orçamento de um projeto e atualiza os totalizadores distintos
     * (Materiais NF-e vs. Serviços NFS-e vs. Total Geral).
     *
     * @return array{total_materiais:float, total_servicos:float, total_geral:float, desconto:float}
     */
    public function recalcularOrcamento(int $projetoId): array
    {
        $projeto = $this->repo->findProjetoById($projetoId);
        if (!$projeto) {
            return ['total_materiais' => 0.0, 'total_servicos' => 0.0, 'total_geral' => 0.0, 'desconto' => 0.0];
        }

        $perda = (float)($projeto['percentual_perda_cabo'] ?? 15.0);
        $bdi = (float)($projeto['percentual_bdi'] ?? 0.0);
        $desconto = max(0.0, (float)($projeto['desconto_valor'] ?? 0.0));

        $itens = $this->repo->getOrcamentoItens($projetoId);
        $totalMat = 0.0;
        $totalSrv = 0.0;

        foreach ($itens as $item) {
            $calc = $this->calcularLinha(
                (float)$item['quantidade_base'],
                (float)$item['preco_unitario'],
                !empty($item['aplica_perda_cabo']),
                $perda,
                $bdi
            );
            $this->repo->updateOrcamentoItemCalc((int)$item['id'], $calc['quantidade_final'], $calc['subtotal']);
            if ($item['tipo'] === 'MATERIAL') {
                $totalMat += $calc['subtotal'];
            } else {
                $totalSrv += $calc['subtotal'];
            }
        }

        $totalMat = round($totalMat, 2);
        $totalSrv = round($totalSrv, 2);
        $totalGeral = round(max(0.0, ($totalMat + $totalSrv) - $desconto), 2);

        $this->repo->updateProjetoTotais($projetoId, $totalMat, $totalSrv, $totalGeral);

        return [
            'total_materiais' => $totalMat,
            'total_servicos'  => $totalSrv,
            'total_geral'     => $totalGeral,
            'desconto'        => $desconto,
        ];
    }

    /**
     * Explode um Kit de composição em seus insumos (MATERIAL) e serviços (SERVICO),
     * multiplicando pela quantidade de kits/pontos solicitada.
     */
    public function explodirKitNoOrcamento(int $projetoId, int $kitId, float $quantidadeKits): int
    {
        $projeto = $this->repo->findProjetoById($projetoId);
        $kit = $this->repo->findCatalogoById($kitId);
        if (!$projeto || !$kit || empty($kit['is_kit']) || $quantidadeKits <= 0) {
            return 0;
        }

        $componentes = $this->repo->getKitItens($kitId);
        if (empty($componentes)) {
            return 0;
        }

        $perda = (float)($projeto['percentual_perda_cabo'] ?? 15.0);
        $bdi = (float)($projeto['percentual_bdi'] ?? 0.0);
        $adicionados = 0;

        foreach ($componentes as $comp) {
            $qtdBase = round((float)$comp['quantidade'] * $quantidadeKits, 2);
            $aplicaPerda = !empty($comp['aplica_perda_cabo']) && $comp['tipo'] === 'MATERIAL';
            $calc = $this->calcularLinha($qtdBase, (float)$comp['preco_venda'], $aplicaPerda, $perda, $bdi);

            $this->repo->addOrcamentoItem($projetoId, [
                'catalogo_item_id' => (int)$comp['item_id'],
                'origem_kit_id'    => $kitId,
                'tipo'             => $comp['tipo'],
                'descricao'        => $comp['nome'] . ' [' . $kit['nome'] . ']',
                'unidade'          => $comp['unidade'],
                'quantidade_base'  => $qtdBase,
                'aplica_perda_cabo'=> $aplicaPerda ? 1 : 0,
                'quantidade_final' => $calc['quantidade_final'],
                'custo_unitario'   => (float)$comp['custo'],
                'preco_unitario'   => (float)$comp['preco_venda'],
                'subtotal'         => $calc['subtotal'],
                'ordem'            => $comp['tipo'] === 'MATERIAL' ? 10 : 20,
            ]);
            $adicionados++;
        }

        $this->recalcularOrcamento($projetoId);
        return $adicionados;
    }

    /**
     * Carrega um conjunto inicial de insumos, serviços e o Kit "Ponto de Rede Cat6 Padrão"
     * sem duplicar itens existentes (verifica por SKU).
     */
    public function popularCatalogoPadrao(): int
    {
        $padrao = [
            ['sku' => 'MAT-CABO-CAT6', 'nome' => 'Cabo UTP Cat6 4 Pares 100% Cobre', 'categoria' => 'Cabeamento', 'tipo' => 'MATERIAL', 'unidade' => 'MT', 'perda' => 1, 'custo' => 2.40, 'preco' => 4.20],
            ['sku' => 'MAT-KEYSTONE-CAT6', 'nome' => 'Conector Fêmea Keystone RJ45 Cat6', 'categoria' => 'Conectividade', 'tipo' => 'MATERIAL', 'unidade' => 'UN', 'perda' => 0, 'custo' => 14.50, 'preco' => 28.00],
            ['sku' => 'MAT-ESPELHO-4X2', 'nome' => 'Espelho 4x2 com Suporte para Keystone', 'categoria' => 'Acabamento', 'tipo' => 'MATERIAL', 'unidade' => 'UN', 'perda' => 0, 'custo' => 8.00, 'preco' => 16.00],
            ['sku' => 'MAT-PATCHCORD-15', 'nome' => 'Patch Cord Cat6 1,5m Certificado', 'categoria' => 'Conectividade', 'tipo' => 'MATERIAL', 'unidade' => 'UN', 'perda' => 0, 'custo' => 16.00, 'preco' => 32.00],
            ['sku' => 'MAT-PP-24P-CAT6', 'nome' => 'Patch Panel 24 Portas Cat6 1U', 'categoria' => 'Rack', 'tipo' => 'MATERIAL', 'unidade' => 'UN', 'perda' => 0, 'custo' => 280.00, 'preco' => 490.00],
            ['sku' => 'MAT-GUIA-CABO-1U', 'nome' => 'Guia de Cabos Horizontal Fechada 1U', 'categoria' => 'Rack', 'tipo' => 'MATERIAL', 'unidade' => 'UN', 'perda' => 0, 'custo' => 38.00, 'preco' => 75.00],
            ['sku' => 'SRV-PONTO-CAT6', 'nome' => 'Serviço de Lançamento, Crimpagem, Identificação e Teste de Ponto Cat6', 'categoria' => 'Mão de Obra', 'tipo' => 'SERVICO', 'unidade' => 'PT', 'perda' => 0, 'custo' => 65.00, 'preco' => 150.00],
            ['sku' => 'SRV-MONTAGEM-RACK', 'nome' => 'Montagem, Organização e Manobra de Rack (até 24U)', 'categoria' => 'Mão de Obra', 'tipo' => 'SERVICO', 'unidade' => 'UN', 'perda' => 0, 'custo' => 250.00, 'preco' => 580.00],
            ['sku' => 'SRV-CERTIFICACAO-PT', 'nome' => 'Certificação de Ponto de Rede com Emissão de Laudo Fluke', 'categoria' => 'Certificação', 'tipo' => 'SERVICO', 'unidade' => 'PT', 'perda' => 0, 'custo' => 18.00, 'preco' => 45.00],
        ];

        $ids = [];
        $criados = 0;

        foreach ($padrao as $p) {
            $existing = $this->repo->findCatalogoBySku($p['sku']);
            if ($existing) {
                $ids[$p['sku']] = (int)$existing['id'];
                continue;
            }
            $ids[$p['sku']] = $this->repo->saveCatalogoItem([
                'codigo_sku'        => $p['sku'],
                'nome'              => $p['nome'],
                'categoria'         => $p['categoria'],
                'tipo'              => $p['tipo'],
                'unidade'           => $p['unidade'],
                'aplica_perda_cabo' => $p['perda'],
                'custo'             => $p['custo'],
                'preco_venda'       => $p['preco'],
                'is_kit'            => 0,
                'ativo'             => 1,
            ]);
            $criados++;
        }

        // Kit Padrão: "Ponto de Rede Cat6 Padrão"
        $kitSku = 'KIT-PONTO-CAT6';
        $kitRow = $this->repo->findCatalogoBySku($kitSku);
        if (!$kitRow) {
            $kitId = $this->repo->saveCatalogoItem([
                'codigo_sku'        => $kitSku,
                'nome'              => 'Ponto de Rede Cat6 Padrão',
                'descricao'         => 'Composição padrão por ponto: 30m cabo Cat6 + 2 keystones + 1 espelho 4x2 + 1 patch cord 1,5m + mão de obra de lançamento e crimpagem.',
                'categoria'         => 'Kits Prontos',
                'tipo'              => 'MATERIAL',
                'unidade'           => 'PT',
                'aplica_perda_cabo' => 0,
                'custo'             => 0,
                'preco_venda'       => 0,
                'is_kit'            => 1,
                'ativo'             => 1,
            ]);
            $this->repo->addKitComponent($kitId, $ids['MAT-CABO-CAT6'], 30.0);
            $this->repo->addKitComponent($kitId, $ids['MAT-KEYSTONE-CAT6'], 2.0);
            $this->repo->addKitComponent($kitId, $ids['MAT-ESPELHO-4X2'], 1.0);
            $this->repo->addKitComponent($kitId, $ids['MAT-PATCHCORD-15'], 1.0);
            $this->repo->addKitComponent($kitId, $ids['SRV-PONTO-CAT6'], 1.0);
            $criados++;
        }

        return $criados;
    }

    /**
     * Monta o corpo HTML da Proposta Técnica/Comercial A4 com separação fiscal e visual clara:
     * BLOCO 1 — MATERIAIS (NF-e) vs. BLOCO 2 — MÃO DE OBRA / SERVIÇOS (NFS-e/ISS).
     */
    public function buildPropostaBody(array $projeto, array $itens): string
    {
        $fmtMoney = static fn(float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
        $fmtQtd = static fn(float $q): string => rtrim(rtrim(number_format($q, 2, ',', '.'), '0'), ',');

        $materiais = array_values(array_filter($itens, static fn($i) => ($i['tipo'] ?? '') === 'MATERIAL'));
        $servicos  = array_values(array_filter($itens, static fn($i) => ($i['tipo'] ?? '') === 'SERVICO'));

        $perda = (float)($projeto['percentual_perda_cabo'] ?? 15.0);
        $bdi   = (float)($projeto['percentual_bdi'] ?? 0.0);
        $desc  = (float)($projeto['desconto_valor'] ?? 0.0);
        $totMat = (float)($projeto['total_materiais'] ?? 0.0);
        $totSrv = (float)($projeto['total_servicos'] ?? 0.0);
        $totGer = (float)($projeto['total_geral'] ?? 0.0);

        $tipoLabel = self::TIPO_PROJETO[$projeto['tipo_projeto'] ?? 'NOVA_ESTRUTURA'] ?? $projeto['tipo_projeto'];
        $alturaLabel = self::TRABALHO_ALTURA[$projeto['trabalho_altura'] ?? 'NAO'] ?? 'Não necessário';
        $validadeFmt = !empty($projeto['validade_orcamento']) ? date('d/m/Y', strtotime((string)$projeto['validade_orcamento'])) : '15 dias corridos';
        $endereco = trim((string)($projeto['endereco_obra'] ?? ''));
        if ($endereco === '') {
            $endereco = trim(implode(', ', array_filter([
                $projeto['cliente_logradouro'] ?? '',
                $projeto['cliente_numero'] ?? '',
                $projeto['cliente_bairro'] ?? '',
                trim(($projeto['cliente_cidade'] ?? '') . ' - ' . ($projeto['cliente_estado'] ?? ''), ' -'),
            ])));
        }

        $html = '
        <table class="meta-table">
            <tr>
                <td style="width:55%;"><strong>Cliente:</strong> ' . Security::esc($projeto['cliente_nome'] ?? '') . '<br>
                    <strong>CPF/CNPJ:</strong> ' . Security::esc($projeto['cliente_documento'] ?? '-') . '<br>
                    <strong>Local da Obra:</strong> ' . Security::esc($endereco !== '' ? $endereco : 'A definir') . '</td>
                <td style="width:45%;"><strong>Código:</strong> ' . Security::esc($projeto['codigo_projeto'] ?? '') . '<br>
                    <strong>Modalidade:</strong> ' . Security::esc($tipoLabel) . '<br>
                    <strong>Validade:</strong> ' . Security::esc($validadeFmt) . (!empty($projeto['codigo_os']) ? '<br><strong>OS Vinculada:</strong> ' . Security::esc($projeto['codigo_os']) : '') . '</td>
            </tr>
        </table>

        <h2 class="section-title">1. Levantamento Técnico de Campo</h2>
        <table class="meta-table">
            <tr>
                <td style="width:25%;"><strong>Distância Média ao Rack:</strong><br>' . ($projeto['distancia_media_rack_m'] !== null ? $fmtQtd((float)$projeto['distancia_media_rack_m']) . ' m' : 'Não informada') . '</td>
                <td style="width:30%;"><strong>Infraestrutura:</strong><br>' . Security::esc($projeto['tipo_infraestrutura'] ?: 'Padrão comercial') . '</td>
                <td style="width:25%;"><strong>Trabalho em Altura:</strong><br>' . Security::esc($alturaLabel) . '</td>
                <td style="width:20%;"><strong>Pontos Estimados:</strong><br>' . (int)($projeto['qtd_pontos_estimada'] ?? 0) . ' pt(s)</td>
            </tr>
        </table>
        <p class="doc-text"><strong>Parâmetros Técnicos Aplicados:</strong> Margem técnica de perda/sobra em cabeamento de <strong>' . $fmtQtd($perda) . '%</strong>'
            . ($bdi > 0 ? ' e BDI (impostos e custos indiretos) de <strong>' . $fmtQtd($bdi) . '%</strong> já incorporado nos valores unitários.' : '.')
            . '</p>';

        if (!empty($projeto['observacoes_levantamento'])) {
            $html .= '<p class="doc-text">' . nl2br(Security::esc((string)$projeto['observacoes_levantamento'])) . '</p>';
        }

        // BLOCO 1: MATERIAIS (NF-e)
        $html .= '<h2 class="section-title">2. Bloco de Materiais e Insumos (Faturamento NF-e)</h2>';
        if (!empty($materiais)) {
            $html .= '
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:42%;">Material / Especificação</th>
                        <th style="width:8%; text-align:center;">Un.</th>
                        <th style="width:11%; text-align:right;">Qtd. Base</th>
                        <th style="width:11%; text-align:right;">Qtd. Final</th>
                        <th style="width:14%; text-align:right;">Unitário</th>
                        <th style="width:14%; text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>';
            foreach ($materiais as $m) {
                $unitBdi = round((float)$m['preco_unitario'] * (1 + ($bdi / 100)), 2);
                $perdaTag = !empty($m['aplica_perda_cabo']) && $perda > 0 ? ' (+' . $fmtQtd($perda) . '%)' : '';
                $html .= '
                    <tr>
                        <td>' . Security::esc($m['descricao']) . ($perdaTag !== '' ? '<br><span style="font-size:9pt; color:#555;">Inclui sobra técnica de cabo' . $perdaTag . '</span>' : '') . '</td>
                        <td style="text-align:center;">' . Security::esc($m['unidade']) . '</td>
                        <td style="text-align:right;">' . $fmtQtd((float)$m['quantidade_base']) . '</td>
                        <td style="text-align:right; font-weight:bold;">' . $fmtQtd((float)$m['quantidade_final']) . '</td>
                        <td style="text-align:right;">' . $fmtMoney($unitBdi) . '</td>
                        <td style="text-align:right; font-weight:bold;">' . $fmtMoney((float)$m['subtotal']) . '</td>
                    </tr>';
            }
            $html .= '
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" style="text-align:right; font-weight:bold; background:#eef2ff;">SUBTOTAL MATERIAIS E INSUMOS (NF-e)</td>
                        <td style="text-align:right; font-weight:bold; background:#eef2ff;">' . $fmtMoney($totMat) . '</td>
                    </tr>
                </tfoot>
            </table>';
        } else {
            $html .= '<p class="doc-text"><em>Nenhum material/insumo incluído nesta proposta (fornecimento por conta do contratante ou escopo exclusivamente de serviços).</em></p>';
        }

        // BLOCO 2: SERVIÇOS / MÃO DE OBRA (NFS-e)
        $html .= '<h2 class="section-title">3. Bloco de Mão de Obra e Serviços Técnicos (Faturamento NFS-e / ISS)</h2>';
        if (!empty($servicos)) {
            $html .= '
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:52%;">Serviço / Escopo Técnico</th>
                        <th style="width:10%; text-align:center;">Un.</th>
                        <th style="width:10%; text-align:right;">Qtd.</th>
                        <th style="width:14%; text-align:right;">Unitário</th>
                        <th style="width:14%; text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>';
            foreach ($servicos as $s) {
                $unitBdi = round((float)$s['preco_unitario'] * (1 + ($bdi / 100)), 2);
                $html .= '
                    <tr>
                        <td>' . Security::esc($s['descricao']) . '</td>
                        <td style="text-align:center;">' . Security::esc($s['unidade']) . '</td>
                        <td style="text-align:right; font-weight:bold;">' . $fmtQtd((float)$s['quantidade_final']) . '</td>
                        <td style="text-align:right;">' . $fmtMoney($unitBdi) . '</td>
                        <td style="text-align:right; font-weight:bold;">' . $fmtMoney((float)$s['subtotal']) . '</td>
                    </tr>';
            }
            $html .= '
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" style="text-align:right; font-weight:bold; background:#ecfdf5;">SUBTOTAL MÃO DE OBRA E SERVIÇOS (NFS-e)</td>
                        <td style="text-align:right; font-weight:bold; background:#ecfdf5;">' . $fmtMoney($totSrv) . '</td>
                    </tr>
                </tfoot>
            </table>';
        } else {
            $html .= '<p class="doc-text"><em>Nenhum item de mão de obra listado separadamente.</em></p>';
        }

        // QUADRO RESUMO FINANCEIRO CONSOLIDADO
        $html .= '
        <h2 class="section-title">4. Resumo Financeiro Consolidado</h2>
        <table class="data-table" style="width:65%; margin-left:auto;">
            <tbody>
                <tr>
                    <td><strong>Bloco 1 — Materiais e Insumos (NF-e)</strong></td>
                    <td style="text-align:right; width:36%;">' . $fmtMoney($totMat) . '</td>
                </tr>
                <tr>
                    <td><strong>Bloco 2 — Mão de Obra e Serviços (NFS-e)</strong></td>
                    <td style="text-align:right;">' . $fmtMoney($totSrv) . '</td>
                </tr>' .
                ($desc > 0 ? '<tr><td>Desconto Comercial</td><td style="text-align:right; color:#b91c1c;">- ' . $fmtMoney($desc) . '</td></tr>' : '') . '
                <tr style="background:#1e3a8a; color:#ffffff;">
                    <td style="font-weight:bold; font-size:12pt;">VALOR TOTAL DA PROPOSTA</td>
                    <td style="text-align:right; font-weight:bold; font-size:12pt;">' . $fmtMoney($totGer) . '</td>
                </tr>
            </tbody>
        </table>';

        $condicoes = trim((string)($projeto['condicoes_comerciais'] ?? ''));
        if ($condicoes === '') {
            $condicoes = "1. Faturamento fiscal segregado: insumos/materiais via NF-e e prestação de serviços técnicos via NFS-e.\n"
                . "2. Garantia técnica de 90 dias sobre os serviços executados e garantia de fabricante para materiais fornecidos.\n"
                . "3. Ao término da obra será entregue o Data Book (As-Built) contendo o mapa de portas do(s) rack(s) e registros fotográficos.";
        }

        $html .= '
        <h2 class="section-title">5. Condições Comerciais e Garantia</h2>
        <p class="doc-text">' . nl2br(Security::esc($condicoes)) . '</p>

        <table style="width:100%; margin-top:26px; border:none;">
            <tr>
                <td style="width:48%; text-align:center; border:none; padding-top:18px;">
                    ____________________________________________<br>
                    <strong>DevSolutio Tecnologia</strong><br>
                    <span style="font-size:10pt;">Responsável Técnico: ' . Security::esc($projeto['responsavel_nome'] ?: 'Equipe de Engenharia') . '</span>
                </td>
                <td style="width:4%; border:none;"></td>
                <td style="width:48%; text-align:center; border:none; padding-top:18px;">
                    ____________________________________________<br>
                    <strong>' . Security::esc($projeto['cliente_nome'] ?? 'Cliente') . '</strong><br>
                    <span style="font-size:10pt;">Aprovação da Proposta • Data: ____/____/______</span>
                </td>
            </tr>
        </table>';

        return $html;
    }

    // =========================================================================
    // ETAPA 3: DIAGNÓSTICO PADRÃO & ÁRVORE DE TOPOLOGIA
    // =========================================================================

    public function popularChecklistDiagnosticoPadrao(int $projetoId, ?int $userId = null): int
    {
        $existentes = $this->repo->getDiagnosticos($projetoId);
        if (!empty($existentes)) {
            return 0;
        }

        $itens = [
            ['Identificação e Documentação', 'Etiquetagem de cabos, patch panels e pontos finais', 'ALERTA', 'Verificar ausência ou ilegibilidade de identificação.', 'Padronizar etiquetagem (RK01-PP01-P01 / PT-XX) e fixar mapa no rack.'],
            ['Cabeamento e Conectividade', 'Qualidade das crimpagens, keystones e patch cords', 'ALERTA', 'Inspecionar cabos mal crimpados, capas soltas ou fora da norma T568A/B.', 'Recrimpar/reterminar conectores fora de padrão e testar continuidade/certificação.'],
            ['Rack e Organização', 'Organização interna, guias de cabos e acomodação dos patch cords', 'ALERTA', 'Avaliar excesso de cabos embolados dificultando manutenção e fluxo de ar.', 'Reorganizar rack com guias 1U e patch cords dimensionados por cor.'],
            ['Ativos de Rede (Switch / Firewall / Wi-Fi)', 'Verificação de loops de rede, Spanning-Tree e gargalos de uplink', 'OK', 'Checar broadcast excessivo, loops físicos e portas 100Mbps em links críticos.', 'Habilitar STP/Loop-Guard e segmentar VLANs críticas.'],
            ['Climatização e Ventilação', 'Temperatura interna do rack e funcionamento de coolers/exaustores', 'OK', 'Avaliar aquecimento excessivo em switches PoE, roteadores e nobreaks.', 'Desobstruir entradas de ar e instalar kit ventilação se necessário.'],
            ['Energia, Aterramento e Nobreak', 'Presença de aterramento, régua de tomadas e Nobreak dimensionado', 'CRITICO', 'Conferir ausência de aterramento, benjamins/extensões improvisadas ou falta de nobreak.', 'Instalar calha de energia dedicada com aterramento e Nobreak senoidal.'],
        ];

        $count = 0;
        foreach ($itens as [$cat, $item, $st, $obs, $rec]) {
            $this->repo->saveDiagnostico($projetoId, [
                'categoria'          => $cat,
                'item_verificado'    => $item,
                'status'             => $st,
                'observacao_tecnica' => $obs,
                'recomendacao_acao'  => $rec,
                'avaliado_por'       => $userId,
            ]);
            $count++;
        }
        return $count;
    }

    public function popularTopologiaModelo(int $projetoId): int
    {
        if (!empty($this->repo->getTopologiaNos($projetoId))) {
            return 0;
        }

        $linkId = $this->repo->saveTopologiaNo($projetoId, [
            'parent_id'        => null,
            'nome_dispositivo' => 'Link ISP Principal (Fibra Dedicada)',
            'tipo'             => 'LINK',
            'ip_vlan'          => 'WAN / IP Fixo',
            'porta_uplink'     => 'ONU Porta 1 (Bridge)',
            'observacoes'      => 'Entrada principal de internet',
            'ordem'            => 1,
        ]);
        $fwId = $this->repo->saveTopologiaNo($projetoId, [
            'parent_id'        => $linkId,
            'nome_dispositivo' => 'Firewall / Roteador de Borda',
            'tipo'             => 'FIREWALL',
            'ip_vlan'          => 'Gateway 192.168.10.1/24 | VLANs 10, 20, 30',
            'porta_uplink'     => 'WAN1 <- ONU | LAN1 -> SW-CORE',
            'observacoes'      => 'DHCP, VPN, regras de segmentação entre VLANs',
            'ordem'            => 2,
        ]);
        $swCoreId = $this->repo->saveTopologiaNo($projetoId, [
            'parent_id'        => $fwId,
            'nome_dispositivo' => 'Switch Core Gerenciável PoE 24/48p (SW01)',
            'tipo'             => 'SWITCH',
            'ip_vlan'          => '192.168.10.2 | Trunk VLANs 10 (Dados), 20 (Wi-Fi), 30 (CFTV)',
            'porta_uplink'     => 'SFP1 / P24 <- Firewall LAN1',
            'observacoes'      => 'Distribuição principal do Rack RK-01',
            'ordem'            => 3,
        ]);
        $this->repo->saveTopologiaNo($projetoId, [
            'parent_id'        => $swCoreId,
            'nome_dispositivo' => 'Patch Panel 24 Portas Cat6 (PP01)',
            'tipo'             => 'PATCH_PANEL',
            'ip_vlan'          => 'VLAN 10 (Estações) / VLAN 30 (Câmeras)',
            'porta_uplink'     => 'Patch Cords -> SW01 P01..P24',
            'observacoes'      => 'Cabeamento horizontal Cat6 certificado',
            'ordem'            => 4,
        ]);
        $this->repo->saveTopologiaNo($projetoId, [
            'parent_id'        => $swCoreId,
            'nome_dispositivo' => 'Access Point Wi-Fi Corporativo (AP-01)',
            'tipo'             => 'AP',
            'ip_vlan'          => '192.168.20.10 | SSID Corporativo (VLAN 10) + Visitantes (VLAN 20)',
            'porta_uplink'     => 'PoE -> SW01',
            'observacoes'      => 'Cobertura área administrativa / recepção',
            'ordem'            => 5,
        ]);

        return 5;
    }

    /**
     * Constrói árvore recursiva de nós da topologia (resiliente a ciclos ou nós órfãos).
     */
    public function buildArvoreTopologia(array $nos): array
    {
        $byId = [];
        foreach ($nos as $n) {
            $n['children'] = [];
            $byId[(int)$n['id']] = $n;
        }

        $roots = [];
        foreach ($byId as $id => &$node) {
            $pid = !empty($node['parent_id']) ? (int)$node['parent_id'] : 0;
            if ($pid > 0 && $pid !== $id && isset($byId[$pid])) {
                $byId[$pid]['children'][] = &$node;
            } else {
                $roots[] = &$node;
            }
        }
        unset($node);

        return $roots;
    }

    // =========================================================================
    // ETAPA 4: NOMENCLATURA AUTOMÁTICA DE PORTAS & MAPA DE RACK PARA IMPRESSÃO
    // =========================================================================

    public static function gerarCodigoPadrao(string $template, string $rackCodigo, string $equipCodigo, int $portaNum): string
    {
        $rk = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $rackCodigo) ?: 'RK01');
        $eq = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $equipCodigo) ?: 'EQ01');
        $pt = str_pad((string)max(1, $portaNum), 2, '0', STR_PAD_LEFT);

        $tpl = trim($template) !== '' ? $template : '{RACK}-{EQUIP}-P{PORTA}';
        return str_replace(['{RACK}', '{EQUIP}', '{PORTA}'], [$rk, $eq, $pt], $tpl);
    }

    /**
     * Monta versão compacta e limpa para fixar na porta do Rack (A4 / PDF).
     */
    public function buildRackMapPrintBody(array $projeto, array $rack, array $equipamentos, array $portas): string
    {
        $pps = array_values(array_filter($equipamentos, static fn($e) => $e['tipo'] === 'PATCH_PANEL'));
        $sws = array_values(array_filter($equipamentos, static fn($e) => $e['tipo'] === 'SWITCH'));

        $html = '
        <table class="meta-table">
            <tr>
                <td style="width:55%;">
                    <strong>Cliente:</strong> ' . Security::esc($projeto['cliente_nome'] ?? '') . '<br>
                    <strong>Projeto:</strong> ' . Security::esc($projeto['codigo_projeto'] ?? '') . ' — ' . Security::esc($projeto['titulo'] ?? '') . '
                </td>
                <td style="width:45%;">
                    <strong>Rack:</strong> ' . Security::esc($rack['codigo_rack']) . ' (' . (int)$rack['tamanho_u'] . 'U' . (!empty($rack['dimensoes']) ? ' • ' . Security::esc($rack['dimensoes']) : '') . ')<br>
                    <strong>Local / Sala:</strong> ' . Security::esc($rack['ambiente']) . '<br>
                    <strong>Equipamentos:</strong> ' . count($pps) . ' Patch Panel(s) • ' . count($sws) . ' Switch(es)
                </td>
            </tr>
        </table>';

        if (!empty($equipamentos)) {
            $html .= '<h2 class="section-title">Inventário de Equipamentos do Rack ' . Security::esc($rack['codigo_rack']) . '</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:12%;">Código</th>
                        <th style="width:18%;">Tipo</th>
                        <th style="width:36%;">Modelo / Descrição</th>
                        <th style="width:12%; text-align:center;">Posição U</th>
                        <th style="width:10%; text-align:center;">Portas</th>
                        <th style="width:12%;">IP Gerência</th>
                    </tr>
                </thead>
                <tbody>';
            foreach ($equipamentos as $eq) {
                $uPos = $eq['posicao_u_inicio'] == $eq['posicao_u_fim']
                    ? 'U' . (int)$eq['posicao_u_inicio']
                    : 'U' . (int)$eq['posicao_u_inicio'] . '-U' . (int)$eq['posicao_u_fim'];
                $html .= '<tr>
                    <td style="font-weight:bold;">' . Security::esc($eq['codigo_equipamento']) . '</td>
                    <td>' . ($eq['tipo'] === 'PATCH_PANEL' ? 'Patch Panel' : 'Switch') . '</td>
                    <td>' . Security::esc($eq['modelo'] ?: '-') . '</td>
                    <td style="text-align:center;">' . $uPos . '</td>
                    <td style="text-align:center;">' . (int)$eq['qtd_portas'] . '</td>
                    <td>' . Security::esc($eq['ip_gerencia'] ?: '-') . '</td>
                </tr>';
            }
            $html .= '</tbody></table>';
        }

        $html .= '<h2 class="section-title">Mapa de Conexões — Patch Panel ↔ Switch (Fixação no Rack)</h2>';
        if (empty($portas)) {
            $html .= '<p class="doc-text"><em>Nenhuma porta mapeada neste rack até o momento.</em></p>';
            return $html;
        }

        $html .= '
        <table class="data-table" style="font-size:8.5pt;">
            <thead>
                <tr>
                    <th style="width:17%;">Patch Panel (Porta)</th>
                    <th style="width:23%;">Etiqueta / Sala / Setor</th>
                    <th style="width:17%;">Switch (Porta)</th>
                    <th style="width:19%;">VLAN / Dispositivo</th>
                    <th style="width:12%;">Patch Cord</th>
                    <th style="width:12%; text-align:center;">Status / Teste</th>
                </tr>
            </thead>
            <tbody>';

        foreach ($portas as $pt) {
            $ppLabel = Security::esc($pt['codigo_padrao_pp'] ?: ($pt['pp_codigo'] . '-P' . str_pad((string)$pt['pp_porta_num'], 2, '0', STR_PAD_LEFT)));
            $swLabel = !empty($pt['sw_codigo']) && !empty($pt['sw_porta_num'])
                ? Security::esc($pt['codigo_padrao_sw'] ?: ($pt['sw_codigo'] . '-P' . str_pad((string)$pt['sw_porta_num'], 2, '0', STR_PAD_LEFT)))
                : '<span style="color:#888;">Livre / Sem vínculo</span>';

            $ponta = '<strong>' . Security::esc($pt['etiqueta_ponto'] ?: '-') . '</strong>';
            if (!empty($pt['ambiente_destino'])) {
                $ponta .= ' — ' . Security::esc($pt['ambiente_destino']);
            }
            if (!empty($pt['setor'])) {
                $ponta .= ' (' . Security::esc($pt['setor']) . ')';
            }

            $vlanDisp = trim(implode(' • ', array_filter([
                $pt['vlan'] ?? '',
                $pt['dispositivo_conectado'] ?? '',
            ])));
            $cabo = trim(implode(' ', array_filter([
                $pt['cor_patch_cord'] ?? '',
                $pt['comprimento_patch_cord'] ?? '',
            ])));

            $stColor = match ($pt['status_porta'] ?? 'LIVRE') {
                'ATIVO'   => '#047857',
                'DEFEITO' => '#b91c1c',
                'RESERVA' => '#b45309',
                default   => '#6b7280',
            };

            $html .= '<tr>
                <td style="font-weight:bold; font-family:monospace;">' . $ppLabel . '</td>
                <td>' . $ponta . '</td>
                <td style="font-weight:bold; font-family:monospace;">' . $swLabel . '</td>
                <td>' . Security::esc($vlanDisp !== '' ? $vlanDisp : '-') . '</td>
                <td>' . Security::esc($cabo !== '' ? $cabo : '-') . '</td>
                <td style="text-align:center;">
                    <strong style="color:' . $stColor . ';">' . Security::esc($pt['status_porta']) . '</strong><br>
                    <span style="font-size:7.5pt; color:#555;">' . Security::esc($pt['status_teste']) . '</span>
                </td>
            </tr>';
        }

        $html .= '</tbody></table>
        <p style="font-size:9pt; color:#555; margin-top:8px;">Documento gerado em ' . date('d/m/Y H:i') . ' — DevSolutio Tecnologia. Fixar na face interna da porta do Rack ' . Security::esc($rack['codigo_rack']) . '.</p>';

        return $html;
    }

    // =========================================================================
    // ETAPA 5: DATA BOOK AS-BUILT COMPLETO EM 1 CLIQUE (PDF A4 / TIMES 12PT)
    // =========================================================================

    private function storageImageToDataUri(?string $relativePath): ?string
    {
        if (empty($relativePath)) {
            return null;
        }
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }
        $full = STORAGE_PATH . '/uploads/' . $clean;
        if (!is_file($full) || !is_readable($full)) {
            return null;
        }
        $ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png'  => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
        $bytes = @file_get_contents($full);
        if (!is_string($bytes) || $bytes === '') {
            return null;
        }
        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    /**
     * Compila o Data Book (As-Built) técnico completo do projeto para geração em PDF A4
     * (Times New Roman 12pt, texto justificado, cabeçalho/papel timbrado padrão do sistema).
     */
    public function buildDataBookBody(
        array $projeto,
        array $diagnosticos,
        array $topologiaNos,
        array $racksCompletos,
        array $diarioFotos
    ): string {
        $tipoLabel = self::TIPO_PROJETO[$projeto['tipo_projeto'] ?? 'NOVA_ESTRUTURA'] ?? $projeto['tipo_projeto'];
        $statusLabel = self::STATUS_PROJETO[$projeto['status'] ?? 'LEVANTAMENTO'] ?? $projeto['status'];
        $alturaLabel = self::TRABALHO_ALTURA[$projeto['trabalho_altura'] ?? 'NAO'] ?? 'Não necessário';

        $totalRacks = count($racksCompletos);
        $totalPortas = 0;
        $portasAtivas = 0;
        $portasCertificadas = 0;
        $portasComLaudo = [];

        foreach ($racksCompletos as $rk) {
            foreach ($rk['portas'] as $pt) {
                $totalPortas++;
                if (($pt['status_porta'] ?? '') === 'ATIVO') $portasAtivas++;
                if (($pt['status_teste'] ?? '') === 'APROVADO') $portasCertificadas++;
                if (!empty($pt['laudo_url']) || ($pt['status_teste'] ?? 'PENDENTE') !== 'PENDENTE') {
                    $pt['_rack_codigo'] = $rk['rack']['codigo_rack'];
                    $portasComLaudo[] = $pt;
                }
            }
        }

        // 1. RESUMO DA OBRA
        $html = '
        <table class="meta-table">
            <tr>
                <td style="width:55%;">
                    <strong>Cliente:</strong> ' . Security::esc($projeto['cliente_nome'] ?? '') . '<br>
                    <strong>CPF / CNPJ:</strong> ' . Security::esc($projeto['cliente_documento'] ?? '-') . '<br>
                    <strong>Local da Obra:</strong> ' . Security::esc($projeto['endereco_obra'] ?: ($projeto['cliente_cidade'] ?? 'Conforme cadastro')) . '
                </td>
                <td style="width:45%;">
                    <strong>Código As-Built:</strong> ' . Security::esc($projeto['codigo_projeto']) . '<br>
                    <strong>Modalidade:</strong> ' . Security::esc($tipoLabel) . '<br>
                    <strong>Status:</strong> ' . Security::esc($statusLabel) . '<br>
                    <strong>Emissão Data Book:</strong> ' . date('d/m/Y H:i') . '
                </td>
            </tr>
        </table>

        <h2 class="section-title">1. Resumo Executivo da Obra (As-Built)</h2>
        <p class="doc-text">
            Este documento técnico (<strong>Data Book / As-Built</strong>) consolida a documentação final da infraestrutura de
            rede e cabeamento estruturado executada para <strong>' . Security::esc($projeto['cliente_nome'] ?? '') . '</strong>
            no escopo do projeto <strong>' . Security::esc($projeto['titulo']) . '</strong> (' . Security::esc($projeto['codigo_projeto']) . ').
            A estrutura entregue contempla <strong>' . $totalRacks . ' rack(s)</strong>, totalizando <strong>' . $totalPortas . ' porta(s)</strong>
            mapeadas em patch panels (sendo <strong>' . $portasAtivas . ' ativa(s)</strong> e <strong>' . $portasCertificadas . ' aprovada(s) em teste/certificação</strong>).
        </p>

        <table class="meta-table">
            <tr>
                <td style="width:25%;"><strong>Infraestrutura:</strong><br>' . Security::esc($projeto['tipo_infraestrutura'] ?: 'Padrão comercial') . '</td>
                <td style="width:25%;"><strong>Distância Média Rack:</strong><br>' . ($projeto['distancia_media_rack_m'] !== null ? number_format((float)$projeto['distancia_media_rack_m'], 1, ',', '.') . ' m' : 'N/I') . '</td>
                <td style="width:25%;"><strong>Trabalho em Altura:</strong><br>' . Security::esc($alturaLabel) . '</td>
                <td style="width:25%;"><strong>Responsável Técnico:</strong><br>' . Security::esc($projeto['responsavel_nome'] ?: 'Equipe DevSolutio') . '</td>
            </tr>
        </table>';

        if (!empty($projeto['observacoes_levantamento'])) {
            $html .= '<p class="doc-text"><strong>Notas Técnicas de Campo:</strong> ' . nl2br(Security::esc((string)$projeto['observacoes_levantamento'])) . '</p>';
        }

        // 2. DIAGNÓSTICO TÉCNICO (SE EXISTIR)
        $secNum = 2;
        if (!empty($diagnosticos)) {
            $html .= '<h2 class="section-title">' . $secNum++ . '. Diagnóstico Técnico e Auditoria da Estrutura</h2>
            <p class="doc-text">Abaixo encontram-se os itens auditados em campo, seus respectivos graus de criticidade, constatações técnicas e ações recomendadas ou aplicadas.</p>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:20%;">Categoria</th>
                        <th style="width:26%;">Item Verificado</th>
                        <th style="width:12%; text-align:center;">Status</th>
                        <th style="width:42%;">Parecer Técnico / Recomendação</th>
                    </tr>
                </thead>
                <tbody>';
            foreach ($diagnosticos as $dg) {
                $c = match ($dg['status']) {
                    'CRITICO' => '#b91c1c',
                    'ALERTA'  => '#b45309',
                    default   => '#047857',
                };
                $parecer = trim(implode("\n", array_filter([
                    !empty($dg['observacao_tecnica']) ? 'Constatação: ' . $dg['observacao_tecnica'] : '',
                    !empty($dg['recomendacao_acao']) ? 'Ação: ' . $dg['recomendacao_acao'] : '',
                ])));
                $html .= '<tr>
                    <td><strong>' . Security::esc($dg['categoria']) . '</strong></td>
                    <td>' . Security::esc($dg['item_verificado']) . '</td>
                    <td style="text-align:center; font-weight:bold; color:' . $c . ';">' . Security::esc($dg['status']) . '</td>
                    <td>' . nl2br(Security::esc($parecer !== '' ? $parecer : '-')) . '</td>
                </tr>';
            }
            $html .= '</tbody></table>';
        }

        // 3. TOPOLOGIA LÓGICA E FÍSICA
        if (!empty($topologiaNos)) {
            $html .= '<h2 class="section-title">' . $secNum++ . '. Topologia Lógica e Física de Rede (VLANs e IPs)</h2>
            <p class="doc-text">Hierarquia estruturada dos ativos de rede, uplinks físicos, segmentação de VLANs e endereçamento IP definido para o ambiente.</p>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:28%;">Dispositivo / Hierarquia</th>
                        <th style="width:14%;">Tipo</th>
                        <th style="width:24%;">IP / VLANs</th>
                        <th style="width:16%;">Uplink / Conexão</th>
                        <th style="width:18%;">Observações</th>
                    </tr>
                </thead>
                <tbody>';

            $arvore = $this->buildArvoreTopologia($topologiaNos);
            $renderRows = static function (array $nodes, int $depth) use (&$renderRows): string {
                $out = '';
                foreach ($nodes as $n) {
                    $indent = $depth > 0 ? str_repeat('&nbsp;&nbsp;&nbsp;', $depth) . '└─ ' : '';
                    $out .= '<tr>
                        <td>' . $indent . '<strong>' . Security::esc($n['nome_dispositivo']) . '</strong></td>
                        <td>' . Security::esc(self::TOPOLOGIA_TIPOS[$n['tipo']] ?? $n['tipo']) . '</td>
                        <td style="font-family:monospace; font-size:9pt;">' . Security::esc($n['ip_vlan'] ?: '-') . '</td>
                        <td>' . Security::esc($n['porta_uplink'] ?: '-') . '</td>
                        <td>' . Security::esc($n['observacoes'] ?: '-') . '</td>
                    </tr>';
                    if (!empty($n['children'])) {
                        $out .= $renderRows($n['children'], $depth + 1);
                    }
                }
                return $out;
            };
            $html .= $renderRows($arvore, 0) . '</tbody></table>';
        }

        // 4. MAPA COMPLETO DE TODOS OS RACKS / PATCH PANELS / SWITCHES
        $html .= '<h2 class="section-title">' . $secNum++ . '. Mapa Completo de Racks, Patch Panels e Switches</h2>';
        if (empty($racksCompletos)) {
            $html .= '<p class="doc-text"><em>Nenhum rack cadastrado neste projeto até o momento.</em></p>';
        } else {
            foreach ($racksCompletos as $rkBundle) {
                $html .= $this->buildRackMapPrintBody(
                    $projeto,
                    $rkBundle['rack'],
                    $rkBundle['equipamentos'],
                    $rkBundle['portas']
                );
            }
        }

        // 5. DIÁRIO DE OBRA — FOTOS ANTES / DURANTE / DEPOIS
        if (!empty($diarioFotos)) {
            $html .= '<h2 class="section-title">' . $secNum++ . '. Registro Fotográfico da Obra (Antes / Durante / Depois)</h2>
            <p class="doc-text">Evidências visuais das etapas de execução, passagem de infraestrutura, organização interna dos racks e acabamento final.</p>
            <table style="width:100%; border-collapse:collapse;">';

            $chunks = array_chunk($diarioFotos, 2);
            foreach ($chunks as $pair) {
                $html .= '<tr>';
                foreach ($pair as $foto) {
                    $uri = $this->storageImageToDataUri($foto['foto_url'] ?? '');
                    $momentoCor = match ($foto['momento']) {
                        'ANTES'  => '#b45309',
                        'DEPOIS' => '#047857',
                        default  => '#1d4ed8',
                    };
                    $html .= '<td style="width:50%; vertical-align:top; padding:6px; border:1px solid #d1d5db;">
                        <div style="font-size:9pt; font-weight:bold; color:' . $momentoCor . '; margin-bottom:4px;">[' . Security::esc($foto['momento']) . '] ' . Security::esc($foto['titulo'] ?: 'Registro fotográfico') . '</div>';
                    if ($uri !== null) {
                        $html .= '<img src="' . $uri . '" style="width:100%; max-height:190px; object-fit:cover; border-radius:4px; margin-bottom:4px;">';
                    } else {
                        $html .= '<div style="padding:14px; background:#f3f4f6; text-align:center; font-size:9pt; color:#666;">Imagem registrada: ' . Security::esc(basename((string)$foto['foto_url'])) . '</div>';
                    }
                    if (!empty($foto['descricao'])) {
                        $html .= '<div style="font-size:9pt; color:#374151; text-align:justify;">' . Security::esc($foto['descricao']) . '</div>';
                    }
                    $html .= '</td>';
                }
                if (count($pair) === 1) {
                    $html .= '<td style="width:50%; border:none;"></td>';
                }
                $html .= '</tr>';
            }
            $html .= '</table>';
        }

        // 6. CERTIFICAÇÕES E LAUDOS FLUKE POR PONTO
        $html .= '<h2 class="section-title">' . $secNum++ . '. Relatório de Testes e Certificações de Pontos</h2>';
        if (empty($portasComLaudo)) {
            $html .= '<p class="doc-text">Nenhum ponto com status de certificação finalizado ou laudo anexado até o momento da emissão deste Data Book.</p>';
        } else {
            $html .= '
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:18%;">Rack / Patch Panel</th>
                        <th style="width:14%;">Etiqueta</th>
                        <th style="width:28%;">Ambiente / Dispositivo</th>
                        <th style="width:16%; text-align:center;">Resultado Teste</th>
                        <th style="width:24%;">Laudo PDF Anexado</th>
                    </tr>
                </thead>
                <tbody>';
            foreach ($portasComLaudo as $pt) {
                $tCor = match ($pt['status_teste']) {
                    'APROVADO'  => '#047857',
                    'REPROVADO' => '#b91c1c',
                    default     => '#b45309',
                };
                $html .= '<tr>
                    <td style="font-family:monospace; font-weight:bold;">' . Security::esc($pt['codigo_padrao_pp'] ?: ($pt['_rack_codigo'] . '-' . $pt['pp_codigo'])) . '</td>
                    <td><strong>' . Security::esc($pt['etiqueta_ponto'] ?: '-') . '</strong></td>
                    <td>' . Security::esc(trim(($pt['ambiente_destino'] ?? '') . (!empty($pt['dispositivo_conectado']) ? ' • ' . $pt['dispositivo_conectado'] : ''), ' •') ?: '-') . '</td>
                    <td style="text-align:center; font-weight:bold; color:' . $tCor . ';">' . Security::esc($pt['status_teste']) . '</td>
                    <td style="font-size:9pt;">' . (!empty($pt['laudo_url']) ? 'Sim (' . Security::esc(basename((string)$pt['laudo_url'])) . ')' : 'Sem anexo PDF') . '</td>
                </tr>';
            }
            $html .= '</tbody></table>';
        }

        // TERMO DE ENTREGA / ASSINATURAS
        $html .= '
        <h2 class="section-title">' . $secNum . '. Termo de Entrega Técnica (As-Built)</h2>
        <p class="doc-text">
            Declaramos que a documentação técnica acima reflete fielmente o estado construído (<em>As-Built</em>) da infraestrutura
            de rede e cabeamento estruturado entregue na data de emissão deste Data Book, ficando o mapeamento disponível também
            para consulta online permanente no Portal do Cliente DevSolutio.
        </p>
        <table style="width:100%; margin-top:26px; border:none;">
            <tr>
                <td style="width:48%; text-align:center; border:none; padding-top:18px;">
                    ____________________________________________<br>
                    <strong>DevSolutio Tecnologia</strong><br>
                    <span style="font-size:10pt;">Responsável Técnico: ' . Security::esc($projeto['responsavel_nome'] ?: 'Engenharia de Redes') . '</span>
                </td>
                <td style="width:4%; border:none;"></td>
                <td style="width:48%; text-align:center; border:none; padding-top:18px;">
                    ____________________________________________<br>
                    <strong>' . Security::esc($projeto['cliente_nome'] ?? 'Cliente') . '</strong><br>
                    <span style="font-size:10pt;">Recebimento do Data Book • Data: ____/____/______</span>
                </td>
            </tr>
        </table>';

        return $html;
    }
}
