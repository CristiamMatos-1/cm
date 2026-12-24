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

        $rowsHtml = '';
        if (empty($itens)) {
            $rowsHtml = '<tr><td colspan="4" class="center">Sem itens detalhados registrados.</td></tr>';
        } else {
            foreach ($itens as $it) {
                $tipoLbl = ($it['tipo'] ?? '') === 'peca' ? 'Peça / Hardware' : 'Mão de Obra';
                $rowsHtml .= '<tr>'
                    . '<td>' . $tipoLbl . '</td>'
                    . '<td>' . Security::esc($it['descricao']) . '</td>'
                    . '<td class="center">' . (int)$it['quantidade'] . '</td>'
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

        $body .= '<h2>6. Resumo Financeiro da Ordem de Serviço</h2>'
            . '<table class="doc-table">'
            . '<thead><tr><th>Tipo</th><th>Descrição do Serviço / Hardware</th><th class="center">Qtd</th><th class="num">Subtotal</th></tr></thead>'
            . '<tbody>' . $rowsHtml . '</tbody>'
            . '</table>'
            . '<div class="totals">Peças: ' . UI::money($os['valor_pecas'] ?? 0)
            . ' &middot; Mão de Obra: ' . UI::money($os['valor_mao_obra'] ?? 0)
            . ' &middot; TOTAL: ' . UI::money($os['valor_total'] ?? 0) . '</div>';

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
