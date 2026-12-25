<?php
declare(strict_types=1);

namespace Modules\AssistenciaTecnica\Services;

use app\Helpers\Security;
use app\Helpers\UI;
use app\Services\DocumentPrintService;

/**
 * Gera o Relatório Técnico Final da OS no padrão obrigatório DevSolutio v5.0:
 * Folha A4 Retrato, Times New Roman 12pt, Justificado, Papel Timbrado oficial em todas as páginas.
 */
class RelatorioPdfService
{
    public function buildBody(array $os, array $itens): string
    {
        $statusLabel = Security::esc(OrdemServicoService::STATUSES[$os['status']] ?? $os['status']);
        $equipTipo = ($os['tipo_equipamento'] ?? '') === 'desktop' ? 'Computador (Desktop)' : 'Notebook';

        $pricing = new LaborPricingService();
        $resumo = $pricing->calcularResumoFinanceiroOs($itens);

        $laborItems = array_values(array_filter($itens, static fn(array $it): bool => ($it['tipo'] ?? '') === 'mao_obra'));
        $partItems  = array_values(array_filter($itens, static fn(array $it): bool => ($it['tipo'] ?? '') !== 'mao_obra'));

        $laborRowsHtml = '';
        if (empty($laborItems)) {
            $laborRowsHtml = '<tr><td colspan="5" class="center">Nenhum serviço de mão de obra discriminado.</td></tr>';
        } else {
            foreach ($laborItems as $it) {
                $aliqIss = isset($it['aliquota_iss']) ? (float)$it['aliquota_iss'] : LaborPricingService::ISS_NOVA_LIMA_PADRAO;
                $aliqFed = isset($it['aliquota_federal']) ? (float)$it['aliquota_federal'] : LaborPricingService::FEDERAL_SERVICO_PADRAO;
                $aliqTot = round($aliqIss + $aliqFed, 2);
                $valImp  = isset($it['valor_imposto']) && (float)$it['valor_imposto'] > 0
                    ? (float)$it['valor_imposto']
                    : round((float)$it['subtotal'] * ($aliqTot / 100), 2);
                $lc = Security::esc((string)($it['codigo_servico_lc116'] ?? '14.01'));
                $laborRowsHtml .= '<tr>'
                    . '<td>' . Security::esc($it['descricao']) . '<br><small style="color:#475569;">LC 116/2003: ' . $lc . ' · Tributos Nova Lima/MG: ' . number_format($aliqTot, 2, ',', '.') . '% (' . UI::money($valImp) . ')</small></td>'
                    . '<td class="center">' . (int)$it['quantidade'] . '</td>'
                    . '<td class="num">' . UI::money($it['valor_unitario']) . '</td>'
                    . '<td class="num">' . UI::money($it['subtotal']) . '</td>'
                    . '</tr>';
            }
        }

        $partRowsHtml = '';
        if (empty($partItems)) {
            $partRowsHtml = '<tr><td colspan="4" class="center">Nenhuma peça ou hardware faturado nesta OS.</td></tr>';
        } else {
            foreach ($partItems as $it) {
                $fiscalPart = [];
                if (!empty($it['ncm'])) {
                    $fiscalPart[] = 'NCM: ' . Security::esc((string)$it['ncm']);
                }
                if (!empty($it['cfop'])) {
                    $fiscalPart[] = 'CFOP: ' . Security::esc((string)$it['cfop']);
                }
                $fiscalPartHtml = !empty($fiscalPart)
                    ? '<br><small style="color:#475569;">' . implode(' · ', $fiscalPart) . '</small>'
                    : '';
                $partRowsHtml .= '<tr>'
                    . '<td>' . Security::esc($it['descricao']) . $fiscalPartHtml . '</td>'
                    . '<td class="center">' . (int)$it['quantidade'] . '</td>'
                    . '<td class="num">' . UI::money($it['valor_unitario']) . '</td>'
                    . '<td class="num">' . UI::money($it['subtotal']) . '</td>'
                    . '</tr>';
            }
        }

        $body = '<h2>1. Dados do Cliente e do Equipamento</h2>'
            . '<table class="doc-table">'
            . '<tr><td><strong>Cliente:</strong> ' . Security::esc($os['cliente_nome'] ?? '-') . '</td><td><strong>CPF/CNPJ:</strong> ' . Security::esc($os['cliente_cpf_cnpj'] ?? '-') . '</td></tr>'
            . '<tr><td><strong>Contato:</strong> ' . Security::esc($os['cliente_telefone'] ?? '-') . ' / ' . Security::esc($os['cliente_email'] ?? '-') . '</td><td><strong>Técnico Responsável:</strong> ' . Security::esc($os['tecnico_nome'] ?: 'Equipe Técnica DevSolutio') . '</td></tr>'
            . '<tr><td><strong>Equipamento:</strong> ' . $equipTipo . ' — ' . Security::esc(trim(($os['marca'] ?? '') . ' ' . ($os['modelo'] ?? ''))) . '</td><td><strong>Nº de Série:</strong> ' . Security::esc($os['numero_serie'] ?: 'Não informado') . '</td></tr>'
            . '<tr><td><strong>Acessórios Deixados:</strong> ' . Security::esc($os['acessorios_deixados'] ?: 'Nenhum') . '</td><td><strong>Status:</strong> ' . $statusLabel . '</td></tr>'
            . '</table>';

        if (!empty($os['asset_nome'])) {
            $body .= '<p><strong>Patrimônio Vinculado:</strong> ' . Security::esc($os['asset_nome'])
                . (!empty($os['asset_tag']) ? ' (Tag: ' . Security::esc($os['asset_tag']) . ')' : '') . '</p>';
        }

        if (!empty($os['descricao_servico'])) {
            $body .= '<h2>2. Descrição do Serviço</h2>'
                . '<div class="box">' . nl2br(Security::esc($os['descricao_servico'])) . '</div>';
        }

        $body .= '<h2>3. Defeito Apresentado pelo Cliente</h2>'
            . '<div class="box">' . nl2br(Security::esc($os['defeito_relatado'] ?? '-')) . '</div>';

        $body .= '<h2>4. Laudo Técnico</h2>'
            . '<div class="box">' . nl2br(Security::esc($os['diagnostico_final'] ?: ($os['laudo_inicial'] ?: 'Laudo técnico em elaboração.'))) . '</div>';

        $body .= '<h2>5. Serviço Executado e Hardware / Peças Utilizadas</h2>'
            . '<div class="box"><p><strong>Serviço Executado:</strong><br>' . nl2br(Security::esc($os['solucao_aplicada'] ?: 'Serviço em finalização.')) . '</p>'
            . '<p style="margin-bottom:0;"><strong>Hardware / Peças Utilizadas:</strong><br>' . nl2br(Security::esc($os['pecas_trocadas'] ?: 'Nenhuma peça ou hardware utilizado.')) . '</p></div>';

        $body .= '<h2>6. Discriminação de Mão de Obra, Peças e Tributos (Nova Lima - MG)</h2>'
            . '<p style="margin:6px 0 4px;"><strong>6.1 Mão de Obra Especializada (Serviços Técnicos — Itens Separados)</strong></p>'
            . '<table class="doc-table">'
            . '<thead><tr><th>Descrição do Serviço Técnico</th><th class="center">Qtd</th><th class="num">Unitário</th><th class="num">Subtotal</th></tr></thead>'
            . '<tbody>' . $laborRowsHtml . '</tbody>'
            . '</table>';

        if (!empty($partItems)) {
            $body .= '<p style="margin:10px 0 4px;"><strong>6.2 Peças / Hardware Utilizados</strong></p>'
                . '<table class="doc-table">'
                . '<thead><tr><th>Descrição da Peça / Hardware</th><th class="center">Qtd</th><th class="num">Unitário</th><th class="num">Subtotal</th></tr></thead>'
                . '<tbody>' . $partRowsHtml . '</tbody>'
                . '</table>';
        }

        $body .= '<div class="totals">'
            . 'Mão de Obra: ' . UI::money($resumo['total_mao_obra'])
            . ' &middot; Peças / Hardware: ' . UI::money($resumo['total_pecas'])
            . ' &middot; TOTAL DA OS: ' . UI::money($resumo['total_bruto'])
            . '</div>';

        // Transparência Tributária — Município de Nova Lima - MG (SEM exibir custo ou lucro interno!)
        if ($resumo['total_mao_obra'] > 0) {
            $body .= '<div class="box" style="margin-top:10px;">'
                . '<p style="margin:0 0 4px;"><strong>Transparência Tributária sobre Serviços — ' . Security::esc($resumo['municipio']) . ' (Lei nº 12.741/2012):</strong></p>'
                . '<p style="margin:0;">Base de Mão de Obra: <strong>' . UI::money($resumo['total_mao_obra']) . '</strong> '
                . '(LC 116/2003: ' . Security::esc($resumo['codigos_lc116']) . ') · '
                . 'ISSQN Municipal (' . Security::esc($resumo['municipio']) . ' — ' . number_format($resumo['aliquota_iss_efetiva'], 2, ',', '.') . '%): <strong>' . UI::money($resumo['iss_mao_obra']) . '</strong> · '
                . 'Tributos Federais sobre Serviços (' . number_format($resumo['aliquota_federal_efetiva'], 2, ',', '.') . '%): <strong>' . UI::money($resumo['federal_mao_obra']) . '</strong> · '
                . 'Total de Tributos Incidentes sobre a Mão de Obra (' . number_format($resumo['aliquota_servico_efetiva'], 2, ',', '.') . '%): <strong>' . UI::money($resumo['imposto_mao_obra']) . '</strong> '
                . '<em>(valores já inclusos no preço final apresentado ao cliente)</em>.</p>'
                . '</div>';
        }

        $body .= '<div class="box" style="margin-top:12px;">'
            . '<p style="margin:0;"><strong>Termo de Garantia:</strong> Este serviço possui garantia de <strong>' . (int)($os['garantia_dias'] ?? 90) . ' dias</strong> contados a partir da entrega/retirada do equipamento ('
            . UI::date($os['finalizado_em'] ?? date('Y-m-d')) . '), válida exclusivamente para o serviço executado e peças substituídas listadas acima, não cobrindo mau uso, contato com líquidos, descargas elétricas ou violação de lacres.</p>'
            . '</div>';

        $body .= '<table class="signatures"><tr>'
            . '<td><div class="sig-line"></div><strong>DevSolutio</strong><br>Responsável Técnico</td>'
            . '<td><div class="sig-line"></div><strong>' . Security::esc($os['cliente_nome'] ?? 'Cliente') . '</strong><br>Assinatura do Cliente (Retirada)</td>'
            . '</tr></table>';

        return $body;
    }

    public function renderHtml(array $os, array $itens, bool $forPdf = false): string
    {
        $title = 'Relatório Técnico de Serviço — ' . ($os['codigo_os'] ?? '');
        $subtitle = 'Ordem de Serviço Nº ' . ($os['codigo_os'] ?? '') . ' · Aberta em ' . UI::date($os['created_at'] ?? date('Y-m-d'), true);
        return DocumentPrintService::renderDocumentHtml(
            $title,
            $subtitle,
            $this->buildBody($os, $itens),
            BASE_URL . '/m/assistencia-tecnica/relatorioPdf/' . (int)$os['id'],
            $forPdf,
            BASE_URL . '/m/assistencia-tecnica/ver/' . (int)$os['id']
        );
    }

    public function generatePdfBytes(array $os, array $itens): ?string
    {
        $title = 'Relatório Técnico de Serviço — ' . ($os['codigo_os'] ?? '');
        $subtitle = 'Ordem de Serviço Nº ' . ($os['codigo_os'] ?? '') . ' · Aberta em ' . UI::date($os['created_at'] ?? date('Y-m-d'), true);
        return DocumentPrintService::generatePdfBytes($title, $subtitle, $this->buildBody($os, $itens));
    }
}
