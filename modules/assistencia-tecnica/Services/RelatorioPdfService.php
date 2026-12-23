<?php
declare(strict_types=1);

namespace Modules\AssistenciaTecnica\Services;

use app\Helpers\Security;
use app\Helpers\UI;
use app\Models\ConfigModel;

/**
 * Gera o Relatório Técnico Final da OS em HTML limpo para impressão e em PDF (via Dompdf).
 */
class RelatorioPdfService
{
    public function renderHtml(array $os, array $itens, bool $forPdf = false): string
    {
        $empresa = [];
        try {
            $empresa = (new ConfigModel())->getCompanyInfo() ?: [];
        } catch (\Throwable $e) {
            // fallback
        }

        $companyName = Security::esc($empresa['razao_social'] ?? 'DevSolutio Assistência Técnica');
        $companyCnpj = Security::esc($empresa['cnpj'] ?? '');
        $companyTel = Security::esc($empresa['telefone'] ?? '');
        $companyEmail = Security::esc($empresa['email_contato'] ?? '');
        $statusLabel = Security::esc(OrdemServicoService::STATUSES[$os['status']] ?? $os['status']);
        $equipTipo = $os['tipo_equipamento'] === 'desktop' ? 'Desktop' : 'Notebook';

        $rowsHtml = '';
        if (empty($itens)) {
            $rowsHtml = '<tr><td colspan="4" style="text-align:center;color:#6b7280;padding:12px;">Sem itens detalhados registrados.</td></tr>';
        } else {
            foreach ($itens as $it) {
                $tipoLbl = $it['tipo'] === 'peca' ? 'Peça' : 'Mão de Obra';
                $rowsHtml .= '<tr>'
                    . '<td>' . $tipoLbl . '</td>'
                    . '<td>' . Security::esc($it['descricao']) . '</td>'
                    . '<td style="text-align:center;">' . (int)$it['quantidade'] . '</td>'
                    . '<td style="text-align:right;">' . UI::money($it['subtotal']) . '</td>'
                    . '</tr>';
            }
        }

        $printBtn = $forPdf ? '' : '<div class="no-print" style="margin-bottom:16px;display:flex;gap:10px;">'
            . '<button onclick="window.print()" style="background:#1e3a8a;color:#fff;border:0;padding:10px 18px;border-radius:6px;cursor:pointer;font-weight:bold;">Imprimir / Salvar PDF</button>'
            . '<a href="' . Security::esc(BASE_URL . '/m/assistencia-tecnica/relatorioPdf/' . (int)$os['id']) . '" style="background:#059669;color:#fff;text-decoration:none;padding:10px 18px;border-radius:6px;font-weight:bold;">Baixar PDF</a>'
            . '</div>';

        return "<!DOCTYPE html><html lang='pt-BR'><head><meta charset='UTF-8'>"
            . "<title>Relatório Técnico - " . Security::esc($os['codigo_os']) . "</title>"
            . "<style>
                body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color:#1f2937; background:" . ($forPdf ? '#fff' : '#f3f4f6') . "; margin:0; padding:" . ($forPdf ? '0' : '24px') . "; font-size:12px; }
                .sheet { max-width:820px; margin:0 auto; background:#fff; padding:28px; " . ($forPdf ? '' : 'box-shadow:0 2px 12px rgba(0,0,0,.08); border-radius:8px;') . " }
                .header { border-bottom:3px solid #1e3a8a; padding-bottom:12px; margin-bottom:18px; }
                .header h1 { margin:0; color:#1e3a8a; font-size:20px; }
                .meta { color:#4b5563; font-size:11px; margin-top:4px; }
                .section { margin-bottom:16px; }
                .section-title { font-size:11px; text-transform:uppercase; letter-spacing:.05em; color:#1e3a8a; font-weight:bold; border-bottom:1px solid #e5e7eb; padding-bottom:4px; margin-bottom:8px; }
                .grid { width:100%; border-collapse:collapse; }
                .grid td { padding:5px 8px; vertical-align:top; border:1px solid #e5e7eb; }
                .box { background:#f9fafb; border:1px solid #e5e7eb; border-radius:4px; padding:10px; white-space:pre-wrap; }
                table.items { width:100%; border-collapse:collapse; margin-top:6px; }
                table.items th { background:#1e3a8a; color:#fff; padding:7px; text-align:left; font-size:11px; }
                table.items td { padding:7px; border-bottom:1px solid #e5e7eb; }
                .totals { text-align:right; margin-top:10px; font-size:14px; font-weight:bold; color:#111827; }
                .warranty { margin-top:16px; padding:10px 12px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:4px; color:#1e3a8a; }
                .signatures { width:100%; margin-top:36px; border-collapse:collapse; }
                .signatures td { width:50%; text-align:center; padding-top:28px; }
                .sig-line { border-top:1px solid #374151; margin:0 24px 4px; }
                @media print { .no-print { display:none !important; } body { background:#fff; padding:0; } .sheet { box-shadow:none; } }
            </style></head><body><div class='sheet'>
            {$printBtn}
            <div class='header'>
                <h1>{$companyName} — Relatório Técnico de Serviço</h1>
                <div class='meta'>" . ($companyCnpj ? "CNPJ: {$companyCnpj} &middot; " : "") . ($companyTel ? "Tel: {$companyTel} &middot; " : "") . ($companyEmail ? "E-mail: {$companyEmail}" : "") . "</div>
                <div class='meta'><strong>OS:</strong> " . Security::esc($os['codigo_os']) . " &middot; <strong>Abertura:</strong> " . UI::date($os['created_at'], true) . " &middot; <strong>Status:</strong> {$statusLabel}</div>
            </div>

            <div class='section'>
                <div class='section-title'>1. Dados do Cliente e Equipamento</div>
                <table class='grid'>
                    <tr>
                        <td><strong>Cliente:</strong> " . Security::esc($os['cliente_nome']) . "</td>
                        <td><strong>Contato:</strong> " . Security::esc($os['cliente_telefone'] ?? '-') . " / " . Security::esc($os['cliente_email'] ?? '-') . "</td>
                    </tr>
                    <tr>
                        <td><strong>Equipamento:</strong> {$equipTipo} " . Security::esc($os['marca'] . ' ' . $os['modelo']) . "</td>
                        <td><strong>Nº de Série:</strong> " . Security::esc($os['numero_serie'] ?: 'Não informado') . "</td>
                    </tr>
                    <tr>
                        <td><strong>Acessórios Deixados:</strong> " . Security::esc($os['acessorios_deixados'] ?: 'Nenhum') . "</td>
                        <td><strong>Técnico Responsável:</strong> " . Security::esc($os['tecnico_nome'] ?: 'Equipe Técnica') . "</td>
                    </tr>
                </table>
            </div>

            " . (!empty($os['descricao_servico']) ? "
            <div class='section'>
                <div class='section-title'>2. Descrição do Serviço</div>
                <div class='box'>" . Security::esc($os['descricao_servico']) . "</div>
            </div>" : "") . "

            <div class='section'>
                <div class='section-title'>3. Defeito Apresentado pelo Cliente</div>
                <div class='box'>" . Security::esc($os['defeito_relatado']) . "</div>
            </div>

            <div class='section'>
                <div class='section-title'>4. Laudo Técnico</div>
                <div class='box'>" . Security::esc($os['diagnostico_final'] ?: ($os['laudo_inicial'] ?: 'Laudo técnico em elaboração.')) . "</div>
            </div>

            <div class='section'>
                <div class='section-title'>5. Serviço Executado e Hardware / Peças Utilizadas</div>
                <div class='box'><strong>Serviço Executado:</strong>\n" . Security::esc($os['solucao_aplicada'] ?: 'Serviço em finalização.') . "\n\n<strong>Hardware / Peças Utilizadas:</strong>\n" . Security::esc($os['pecas_trocadas'] ?: 'Nenhuma peça / hardware utilizado.') . "</div>
            </div>

            <div class='section'>
                <div class='section-title'>6. Resumo Financeiro da OS (Mão de Obra e Peças)</div>
                <table class='items'>
                    <thead><tr><th>Tipo</th><th>Descrição do Serviço / Hardware</th><th style='text-align:center;'>Qtd</th><th style='text-align:right;'>Subtotal</th></tr></thead>
                    <tbody>{$rowsHtml}</tbody>
                </table>
                <div class='totals'>Preço das Peças: " . UI::money($os['valor_pecas']) . " &middot; Preço da Mão de Obra: " . UI::money($os['valor_mao_obra']) . " &middot; TOTAL: " . UI::money($os['valor_total']) . "</div>
            </div>

            <div class='warranty'>
                <strong>Termo de Garantia:</strong> Este serviço possui garantia de <strong>" . (int)$os['garantia_dias'] . " dias</strong> contados a partir da entrega/retirada do equipamento (" . UI::date($os['finalizado_em'] ?? date('Y-m-d')) . "), válida exclusivamente para o serviço executado e peças substituídas listadas acima, não cobrindo mau uso, líquidos ou violação de lacres.
            </div>

            <table class='signatures'>
                <tr>
                    <td><div class='sig-line'></div><small>Responsável Técnico</small></td>
                    <td><div class='sig-line'></div><small>Assinatura do Cliente (Retirada)</small></td>
                </tr>
            </table>
        </div></body></html>";
    }

    /**
     * Gera o binário PDF usando Dompdf (retorna null se Dompdf ainda não estiver instalado via Composer).
     */
    public function generatePdfBytes(array $os, array $itens): ?string
    {
        if (!class_exists(\Dompdf\Dompdf::class)) {
            return null;
        }

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($this->renderHtml($os, $itens, true), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }
}
