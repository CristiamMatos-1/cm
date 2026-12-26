<?php
declare(strict_types=1);

namespace app\Services;

use app\Helpers\Security;

/**
 * Motor unificado de Impressão A4 e Exportação PDF da DevSolutio.
 *
 * Padrão obrigatório aplicado em 100% dos documentos:
 * - Papel: Folha A4 (210mm x 297mm), orientação retrato
 * - Fonte: Times New Roman, tamanho 12pt
 * - Alinhamento: Justificado (text-align: justify) nos textos e parágrafos
 * - Papel Timbrado Oficial: public/images/papel-timbrado.jpeg como fundo fixo
 *   em TODAS as páginas, respeitando margens seguras (topo 48mm, rodapé 28mm, laterais 20mm)
 *   para nunca sobrepor o logotipo no topo nem o rodapé (+55 (31) 98249-4565 | suporte@devsolutio.com.br | www.devsolutio.com.br | Nova Lima - MG).
 */
final class DocumentPrintService
{
    public const DEFAULT_LETTERHEAD_RELATIVE = 'public/images/papel-timbrado.jpeg';

    private static ?array $cachedLetterheadMeta = null;
    private static ?string $cachedLetterheadDataUri = null;

    public static function clearLetterheadCache(): void
    {
        self::$cachedLetterheadMeta = null;
        self::$cachedLetterheadDataUri = null;
    }

    /**
     * Resolve dinamicamente o arquivo de Papel Timbrado ativo:
     * 1) Se o Admin enviou um papel timbrado personalizado (companies.papel_timbrado_url) e o arquivo existe, usa-o.
     * 2) Caso contrário, mantém o arquivo padrão oficial da DevSolutio (public/images/papel-timbrado.jpeg).
     *
     * @return array{path:string, relative:string, is_custom:bool, mime:string, mtime:int}
     */
    public static function resolveLetterheadFile(): array
    {
        if (self::$cachedLetterheadMeta !== null) {
            return self::$cachedLetterheadMeta;
        }

        $root = dirname(__DIR__, 2);
        $defaultRel = self::DEFAULT_LETTERHEAD_RELATIVE;
        $defaultPath = $root . '/' . $defaultRel;

        try {
            $pdo = \Config\Database::connection();
            $val = $pdo->query("SELECT papel_timbrado_url FROM companies ORDER BY id ASC LIMIT 1")->fetchColumn();
            if (is_string($val)) {
                $rel = ltrim(str_replace('\\', '/', trim($val)), '/');
                if ($rel !== '' && strpos($rel, '..') === false && preg_match('#^uploads/letterhead/[A-Za-z0-9_\-\.]+$#', $rel)) {
                    $abs = $root . '/' . $rel;
                    if (is_file($abs) && is_readable($abs)) {
                        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
                        $mime = ($ext === 'png') ? 'image/png' : 'image/jpeg';
                        self::$cachedLetterheadMeta = [
                            'path'      => $abs,
                            'relative'  => $rel,
                            'is_custom' => true,
                            'mime'      => $mime,
                            'mtime'     => (int)@filemtime($abs),
                        ];
                        return self::$cachedLetterheadMeta;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Fallback silencioso para o papel timbrado padrão
        }

        self::$cachedLetterheadMeta = [
            'path'      => $defaultPath,
            'relative'  => $defaultRel,
            'is_custom' => false,
            'mime'      => 'image/jpeg',
            'mtime'     => is_file($defaultPath) ? (int)@filemtime($defaultPath) : 0,
        ];
        return self::$cachedLetterheadMeta;
    }

    /**
     * Retorna o Data URI base64 do papel timbrado ativo para uso no Dompdf e HTML offline.
     */
    public static function letterheadDataUri(): string
    {
        if (self::$cachedLetterheadDataUri !== null) {
            return self::$cachedLetterheadDataUri;
        }

        $meta = self::resolveLetterheadFile();
        $path = $meta['path'];
        if (is_file($path) && is_readable($path)) {
            $bytes = file_get_contents($path);
            if ($bytes !== false && $bytes !== '') {
                $mime = $meta['mime'] ?: 'image/jpeg';
                if (function_exists('finfo_open')) {
                    $fi = finfo_open(FILEINFO_MIME_TYPE);
                    if ($fi) {
                        $detected = finfo_buffer($fi, $bytes);
                        finfo_close($fi);
                        if (in_array($detected, ['image/png', 'image/jpeg'], true)) {
                            $mime = $detected;
                        }
                    }
                }
                self::$cachedLetterheadDataUri = 'data:' . $mime . ';base64,' . base64_encode($bytes);
                return self::$cachedLetterheadDataUri;
            }
        }

        self::$cachedLetterheadDataUri = '';
        return '';
    }

    public static function letterheadPublicUrl(): string
    {
        $base = defined('BASE_URL') ? BASE_URL : '/cm';
        $meta = self::resolveLetterheadFile();
        $url = rtrim($base, '/') . '/' . ltrim($meta['relative'], '/');
        if (!empty($meta['mtime'])) {
            $url .= '?v=' . $meta['mtime'];
        }
        return $url;
    }

    /**
     * Monta o documento HTML completo no padrão obrigatório A4 / Times New Roman 12pt / Justificado / Papel Timbrado.
     *
     * @param string $docTitle Título do documento (aba do navegador e cabeçalho do documento)
     * @param string $docSubtitle Subtítulo / identificação (ex.: "Orçamento #12 · Emissão: 24/12/2026")
     * @param string $bodyHtml Conteúdo HTML interno do documento (já sanitizado)
     * @param string|null $pdfDownloadUrl URL para o botão "Baixar em PDF" (omitido quando $forPdf = true)
     * @param bool $forPdf Quando true, gera HTML otimizado para Dompdf (sem barra de botões)
     * @param string|null $backUrl URL opcional para botão "Voltar" na visualização web
     */
    public static function renderDocumentHtml(
        string $docTitle,
        string $docSubtitle,
        string $bodyHtml,
        ?string $pdfDownloadUrl = null,
        bool $forPdf = false,
        ?string $backUrl = null
    ): string {
        $bgSrc = $forPdf ? self::letterheadDataUri() : self::letterheadPublicUrl();
        if ($bgSrc === '') {
            $bgSrc = self::letterheadDataUri();
        }

        $safeTitle = Security::esc($docTitle);
        $safeSubtitle = Security::esc($docSubtitle);

        $toolbar = '';
        if (!$forPdf) {
            $pdfBtn = $pdfDownloadUrl
                ? '<a href="' . Security::esc($pdfDownloadUrl) . '" class="btn-pdf">Baixar em PDF</a>'
                : '';
            $backBtn = $backUrl
                ? '<a href="' . Security::esc($backUrl) . '" class="btn-back">&larr; Voltar</a>'
                : '';
            $toolbar = '<div class="no-print toolbar">'
                . '<div class="toolbar-left">' . $backBtn . '<strong>' . $safeTitle . '</strong></div>'
                . '<div class="toolbar-right">'
                . '<button type="button" onclick="window.print()" class="btn-print">Imprimir (A4)</button>'
                . $pdfBtn
                . '</div></div>';
        }

        if ($forPdf) {
            // Dompdf: @page { margin: 54mm 20mm 28mm 20mm; } + imagem fixa cobrindo toda a folha A4 (210mm x 297mm) em TODAS as páginas
            $bgImgTag = $bgSrc !== ''
                ? '<img src="' . $bgSrc . '" class="pdf-letterhead" alt="">'
                : '';

            return "<!DOCTYPE html><html lang='pt-BR' data-theme='light'><head><meta charset='UTF-8'><meta name='color-scheme' content='light only'><title>{$safeTitle}</title><style>
                @page {
                    size: A4 portrait;
                    margin: 54mm 20mm 28mm 20mm;
                }
                :root { color-scheme: light only; }
                * { box-sizing: border-box; }
                body {
                    font-family: 'Times New Roman', Times, serif;
                    font-size: 12pt;
                    line-height: 1.45;
                    color: #111827;
                    background: #ffffff;
                    margin: 0;
                    padding: 0;
                    text-align: justify;
                    overflow-wrap: anywhere;
                    word-wrap: break-word;
                    word-break: break-word;
                }
                .pdf-letterhead {
                    position: fixed;
                    top: -54mm;
                    left: -20mm;
                    width: 210mm;
                    height: 297mm;
                    z-index: -1000;
                }
                h1.doc-title {
                    font-family: 'Times New Roman', Times, serif;
                    font-size: 15pt;
                    font-weight: bold;
                    color: #1e3a8a;
                    margin: 0 0 4px 0;
                    text-align: left;
                    border-bottom: 1.5pt solid #1e3a8a;
                    padding-bottom: 4px;
                }
                .doc-subtitle {
                    font-size: 10.5pt;
                    color: #4b5563;
                    margin: 0 0 14px 0;
                    text-align: left;
                }
                h2, h3, .section-title {
                    font-family: 'Times New Roman', Times, serif;
                    font-size: 12pt;
                    font-weight: bold;
                    text-transform: uppercase;
                    color: #1e3a8a;
                    border-bottom: 0.75pt solid #cbd5e1;
                    padding-bottom: 2px;
                    margin: 14px 0 6px 0;
                    text-align: left;
                    page-break-after: avoid;
                }
                p, div.prose-block, li {
                    font-family: 'Times New Roman', Times, serif;
                    font-size: 12pt;
                    text-align: justify;
                    margin: 0 0 8px 0;
                    overflow-wrap: anywhere;
                    word-wrap: break-word;
                    word-break: break-word;
                }
                table, table.doc-table, .rich-print-content table {
                    table-layout: fixed;
                    width: 100% !important;
                    max-width: 100% !important;
                    border-collapse: collapse;
                    margin: 8px 0 12px 0;
                    font-size: 10.5pt;
                }
                thead { display: table-header-group; }
                tr { page-break-inside: avoid; }
                table.doc-table th, .rich-print-content table th {
                    background: #1e3a8a;
                    color: #ffffff;
                    padding: 5px 6px;
                    text-align: left;
                    border: 0.5pt solid #1e3a8a;
                    overflow-wrap: anywhere;
                    word-wrap: break-word;
                    word-break: break-word;
                }
                table.doc-table td, .rich-print-content table td {
                    padding: 5px 6px;
                    border: 0.5pt solid #cbd5e1;
                    vertical-align: top;
                    text-align: left;
                    overflow-wrap: anywhere;
                    word-wrap: break-word;
                    word-break: break-word;
                }
                .rich-print-content {
                    width: 100%;
                    max-width: 100%;
                    overflow-wrap: anywhere;
                    word-wrap: break-word;
                    word-break: break-word;
                }
                .rich-print-content p, .rich-print-content li {
                    text-align: justify;
                }
                .rich-print-content a, a {
                    color: #1e3a8a;
                    overflow-wrap: anywhere;
                    word-wrap: break-word;
                    word-break: break-all;
                }
                .rich-print-content pre, .rich-print-content code, pre, code {
                    white-space: pre-wrap !important;
                    overflow-wrap: anywhere;
                    word-wrap: break-word;
                    word-break: break-all;
                    font-size: 9.5pt;
                }
                .rich-print-content img {
                    max-width: 100% !important;
                    height: auto !important;
                }
                .num { text-align: right !important; white-space: nowrap; }
                .center { text-align: center !important; }
                .box {
                    border: 0.5pt solid #cbd5e1;
                    background: rgba(248, 250, 252, 0.85);
                    padding: 8px 10px;
                    margin-bottom: 10px;
                    text-align: justify;
                    overflow-wrap: anywhere;
                    word-wrap: break-word;
                    word-break: break-word;
                }
                .totals {
                    text-align: right;
                    font-size: 12pt;
                    font-weight: bold;
                    margin-top: 8px;
                    color: #111827;
                }
                .signatures {
                    width: 100%;
                    margin-top: 28px;
                    border-collapse: collapse;
                    page-break-inside: avoid;
                }
                .signatures td {
                    width: 50%;
                    text-align: center;
                    padding-top: 28px;
                    border: none;
                }
                .sig-line {
                    border-top: 0.75pt solid #1f2937;
                    margin: 0 18px 4px 18px;
                }
            </style></head><body>{$bgImgTag}
                <h1 class='doc-title'>{$safeTitle}</h1>
                <div class='doc-subtitle'>{$safeSubtitle}</div>
                {$bodyHtml}
            </body></html>";
        }

        // Visualização Web + Impressão @media print A4 com papel timbrado fixo em todas as páginas
        $bgCss = $bgSrc !== '' ? "background-image: url('" . Security::esc($bgSrc) . "'); background-size: 210mm 297mm; background-repeat: no-repeat; background-position: top left;" : '';
        $printBgImg = $bgSrc !== '' ? '<img src="' . Security::esc($bgSrc) . '" class="print-letterhead" alt="">' : '';

        return "<!DOCTYPE html><html lang='pt-BR' data-theme='light'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'><meta name='color-scheme' content='light only'><title>{$safeTitle}</title><style>
            @page {
                size: A4 portrait;
                margin: 0;
            }
            :root { color-scheme: light only; }
            * { box-sizing: border-box; }
            body {
                margin: 0;
                padding: 20px;
                background: #e2e8f0;
                font-family: 'Times New Roman', Times, serif;
                font-size: 12pt;
                line-height: 1.5;
                color: #111827;
            }
            .toolbar {
                max-width: 210mm;
                margin: 0 auto 16px auto;
                background: #ffffff;
                border: 1px solid #cbd5e1;
                border-radius: 10px;
                padding: 12px 16px;
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 12px;
                font-family: system-ui, -apple-system, sans-serif;
                font-size: 13px;
                box-shadow: 0 2px 6px rgba(0,0,0,0.06);
            }
            .toolbar-left, .toolbar-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
            .btn-print { background: #1e3a8a; color: #fff; border: 0; padding: 8px 16px; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 13px; }
            .btn-pdf { background: #059669; color: #fff; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-weight: bold; font-size: 13px; }
            .btn-back { color: #475569; text-decoration: none; font-weight: 600; }
            .a4-sheet {
                width: 210mm;
                max-width: 100%;
                min-height: 297mm;
                margin: 0 auto;
                background-color: #ffffff;
                {$bgCss}
                padding: 54mm 20mm 28mm 20mm;
                box-shadow: 0 4px 18px rgba(0,0,0,0.14);
                position: relative;
                text-align: justify;
                overflow-wrap: anywhere;
                word-wrap: break-word;
                word-break: break-word;
            }
            .print-letterhead { display: none; }
            h1.doc-title {
                font-family: 'Times New Roman', Times, serif;
                font-size: 15pt;
                font-weight: bold;
                color: #1e3a8a;
                margin: 0 0 4px 0;
                text-align: left;
                border-bottom: 1.5pt solid #1e3a8a;
                padding-bottom: 4px;
            }
            .doc-subtitle {
                font-size: 10.5pt;
                color: #4b5563;
                margin: 0 0 14px 0;
                text-align: left;
            }
            h2, h3, .section-title {
                font-family: 'Times New Roman', Times, serif;
                font-size: 12pt;
                font-weight: bold;
                text-transform: uppercase;
                color: #1e3a8a;
                border-bottom: 0.75pt solid #cbd5e1;
                padding-bottom: 2px;
                margin: 14px 0 6px 0;
                text-align: left;
                break-after: avoid;
            }
            p, div.prose-block, li {
                font-family: 'Times New Roman', Times, serif;
                font-size: 12pt;
                text-align: justify;
                margin: 0 0 8px 0;
                overflow-wrap: anywhere;
                word-wrap: break-word;
                word-break: break-word;
            }
            table, table.doc-table, .rich-print-content table {
                table-layout: fixed;
                width: 100% !important;
                max-width: 100% !important;
                border-collapse: collapse;
                margin: 8px 0 12px 0;
                font-size: 10.5pt;
                font-family: 'Times New Roman', Times, serif;
            }
            thead { display: table-header-group; }
            tr { break-inside: avoid; page-break-inside: avoid; }
            table.doc-table th, .rich-print-content table th {
                background: #1e3a8a;
                color: #ffffff;
                padding: 6px 7px;
                text-align: left;
                border: 1px solid #1e3a8a;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                overflow-wrap: anywhere;
                word-wrap: break-word;
                word-break: break-word;
            }
            table.doc-table td, .rich-print-content table td {
                padding: 6px 7px;
                border: 1px solid #cbd5e1;
                vertical-align: top;
                text-align: left;
                overflow-wrap: anywhere;
                word-wrap: break-word;
                word-break: break-word;
            }
            .rich-print-content {
                width: 100%;
                max-width: 100%;
                overflow-wrap: anywhere;
                word-wrap: break-word;
                word-break: break-word;
            }
            .rich-print-content p, .rich-print-content li { text-align: justify; }
            .rich-print-content a, a {
                color: #1e3a8a;
                overflow-wrap: anywhere;
                word-wrap: break-word;
                word-break: break-all;
            }
            .rich-print-content pre, .rich-print-content code, pre, code {
                white-space: pre-wrap !important;
                overflow-wrap: anywhere;
                word-wrap: break-word;
                word-break: break-all;
                font-size: 9.5pt;
            }
            .rich-print-content img { max-width: 100% !important; height: auto !important; }
            .num { text-align: right !important; white-space: nowrap; }
            .center { text-align: center !important; }
            .box {
                border: 1px solid #cbd5e1;
                background: rgba(248, 250, 252, 0.9);
                padding: 8px 12px;
                margin-bottom: 10px;
                text-align: justify;
                overflow-wrap: anywhere;
                word-wrap: break-word;
                word-break: break-word;
            }
            .totals { text-align: right; font-size: 12pt; font-weight: bold; margin-top: 8px; }
            .signatures { width: 100%; margin-top: 28px; border-collapse: collapse; break-inside: avoid; }
            .signatures td { width: 50%; text-align: center; padding-top: 28px; border: none; }
            .sig-line { border-top: 1px solid #1f2937; margin: 0 18px 4px 18px; }
            @media print {
                body { background: #fff !important; padding: 0 !important; margin: 0 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                .no-print { display: none !important; }
                .print-letterhead {
                    display: block !important;
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 210mm;
                    height: 297mm;
                    z-index: -1;
                    pointer-events: none;
                }
                .a4-sheet {
                    width: 210mm;
                    max-width: 210mm;
                    min-height: auto;
                    margin: 0;
                    box-shadow: none;
                    background-image: none !important;
                    background-color: transparent !important;
                    padding: 54mm 20mm 28mm 20mm;
                }
            }
        </style></head><body>
            {$toolbar}
            {$printBgImg}
            <div class='a4-sheet'>
                <h1 class='doc-title'>{$safeTitle}</h1>
                <div class='doc-subtitle'>{$safeSubtitle}</div>
                {$bodyHtml}
            </div>
        </body></html>";
    }

    /**
     * Converte o documento HTML padronizado em PDF A4 Portrait (via Dompdf).
     */
    public static function generatePdfBytes(string $docTitle, string $docSubtitle, string $bodyHtml): ?string
    {
        if (!class_exists(\Dompdf\Dompdf::class)) {
            return null;
        }

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Times-Roman');
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new \Dompdf\Dompdf($options);
        $html = self::renderDocumentHtml($docTitle, $docSubtitle, $bodyHtml, null, true);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Envia diretamente o PDF como download HTTP (ou faz fallback para HTML imprimível se Dompdf não existir).
     */
    public static function streamPdf(string $filename, string $docTitle, string $docSubtitle, string $bodyHtml): void
    {
        $bytes = self::generatePdfBytes($docTitle, $docSubtitle, $bodyHtml);
        if ($bytes === null) {
            echo self::renderDocumentHtml($docTitle, $docSubtitle, $bodyHtml, null, false);
            exit;
        }

        $safeName = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $filename) ?: 'documento_devsolutio.pdf';
        if (!str_ends_with(strtolower($safeName), '.pdf')) {
            $safeName .= '.pdf';
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Content-Length: ' . strlen($bytes));
        header('Cache-Control: private, max-age=0, must-revalidate');
        echo $bytes;
        exit;
    }

    // =========================================================================
    // BUILDERS PADRONIZADOS DE DOCUMENTOS (A4 · Times New Roman 12pt · Timbrado)
    // =========================================================================

    public static function buildOrcamentoBody(array $budget, array $items): string
    {
        $rows = '';
        if (empty($items)) {
            $rows = '<tr><td colspan="4" class="center">Orçamento composto por valor global conforme descrição acima.</td></tr>';
        } else {
            foreach ($items as $it) {
                $tipo = ($it['tipo'] ?? '') === 'peca' ? 'Peça / Hardware' : 'Mão de Obra / Serviço';
                $qtd = max(1, (int)($it['quantidade'] ?? 1));
                $sub = (float)($it['subtotal'] ?? ($qtd * (float)($it['valor_unitario'] ?? 0)));
                $rows .= '<tr>'
                    . '<td>' . $tipo . '</td>'
                    . '<td>' . Security::esc($it['descricao'] ?? '') . '</td>'
                    . '<td class="center">' . $qtd . '</td>'
                    . '<td class="num">R$ ' . number_format($sub, 2, ',', '.') . '</td>'
                    . '</tr>';
            }
        }

        $html = '<h2>1. Identificação do Cliente e Proposta</h2>'
            . '<table class="doc-table">'
            . '<tr><td><strong>Cliente:</strong> ' . Security::esc($budget['cliente_nome'] ?? '-') . '</td><td><strong>Status:</strong> ' . strtoupper(Security::esc($budget['status'] ?? 'pendente')) . '</td></tr>'
            . '<tr><td><strong>E-mail:</strong> ' . Security::esc($budget['cliente_email'] ?? '-') . '</td><td><strong>Telefone:</strong> ' . Security::esc($budget['cliente_telefone'] ?? '-') . '</td></tr>'
            . '<tr><td><strong>Título:</strong> ' . Security::esc($budget['titulo'] ?? '-') . '</td><td><strong>Validade:</strong> ' . (!empty($budget['data_validade']) ? date('d/m/Y', strtotime((string)$budget['data_validade'])) : '15 dias') . '</td></tr>'
            . '</table>';

        $html .= '<h2>2. Escopo e Descrição Detalhada</h2>'
            . '<div class="box">' . nl2br(Security::esc($budget['descricao'] ?? '-')) . '</div>';

        $html .= '<h2>3. Composição de Valores</h2>'
            . '<table class="doc-table">'
            . '<thead><tr><th>Tipo</th><th>Descrição</th><th class="center">Qtd</th><th class="num">Subtotal</th></tr></thead>'
            . '<tbody>' . $rows . '</tbody>'
            . '</table>'
            . '<div class="totals">Peças/Materiais: R$ ' . number_format((float)($budget['valor_pecas'] ?? 0), 2, ',', '.')
            . ' &middot; Mão de Obra: R$ ' . number_format((float)($budget['valor_mao_obra'] ?? 0), 2, ',', '.')
            . ' &middot; VALOR TOTAL: R$ ' . number_format((float)($budget['valor_total'] ?? 0), 2, ',', '.') . '</div>';

        $html .= '<p style="margin-top:12px;">A aprovação deste orçamento autoriza a DevSolutio a iniciar a execução dos serviços descritos, com pagamento via Pix ou Cartão através do Portal do Cliente ou condição combinada entre as partes.</p>'
            . '<table class="signatures"><tr>'
            . '<td><div class="sig-line"></div><strong>DevSolutio</strong><br>Responsável Comercial / Técnico</td>'
            . '<td><div class="sig-line"></div><strong>' . Security::esc($budget['cliente_nome'] ?? 'Cliente') . '</strong><br>De Acordo (Contratante)</td>'
            . '</tr></table>';

        return $html;
    }

    public static function buildContratoBody(array $contrato): string
    {
        $endParts = array_filter([
            $contrato['cliente_logradouro'] ?? '',
            !empty($contrato['cliente_numero']) ? 'nº ' . $contrato['cliente_numero'] : '',
            $contrato['cliente_complemento'] ?? '',
            $contrato['cliente_bairro'] ?? '',
            !empty($contrato['cliente_cidade']) ? trim($contrato['cliente_cidade'] . '/' . ($contrato['cliente_estado'] ?? '')) : '',
            !empty($contrato['cliente_cep']) ? 'CEP ' . $contrato['cliente_cep'] : '',
        ]);
        $endereco = !empty($endParts) ? implode(', ', $endParts) : 'Conforme cadastro fiscal do contratante.';
        $razao = !empty($contrato['cliente_razao_social']) ? $contrato['cliente_razao_social'] : ($contrato['cliente_nome'] ?? 'Contratante');
        $diaVenc = max(1, min(28, (int)($contrato['dia_vencimento'] ?? 10)));

        $html = '<h2>1. Qualificação das Partes</h2>'
            . '<p><strong>CONTRATADA:</strong> <strong>DevSolutio Tecnologia e Soluções Digitais</strong>, com sede em Nova Lima - MG, contato telefônico/WhatsApp +55 (31) 98249-4565, e-mail suporte@devsolutio.com.br, site www.devsolutio.com.br.</p>'
            . '<p><strong>CONTRATANTE:</strong> <strong>' . Security::esc($razao) . '</strong>, inscrito(a) no CPF/CNPJ sob o nº <strong>' . Security::esc($contrato['cliente_cpf_cnpj'] ?? 'Não informado') . '</strong>'
            . (!empty($contrato['cliente_ie']) ? ', IE: ' . Security::esc($contrato['cliente_ie']) : '')
            . (!empty($contrato['cliente_im']) ? ', IM: ' . Security::esc($contrato['cliente_im']) : '')
            . ', estabelecido(a) em ' . Security::esc($endereco)
            . ', e-mail ' . Security::esc($contrato['cliente_email'] ?? '-')
            . (!empty($contrato['cliente_email_financeiro']) ? ' (financeiro: ' . Security::esc($contrato['cliente_email_financeiro']) . ')' : '')
            . ', telefone ' . Security::esc($contrato['cliente_telefone'] ?? '-') . '.</p>';

        $html .= '<h2>2. Objeto e Vigência do Contrato</h2>'
            . '<table class="doc-table">'
            . '<tr><td><strong>Contrato Nº:</strong> #' . (int)$contrato['id'] . '</td><td><strong>Status:</strong> ' . strtoupper(Security::esc($contrato['status'] ?? 'ativo')) . '</td></tr>'
            . '<tr><td><strong>Início da Vigência:</strong> ' . (!empty($contrato['data_inicio']) ? date('d/m/Y', strtotime((string)$contrato['data_inicio'])) : '-') . '</td><td><strong>Término Previsto:</strong> ' . (!empty($contrato['data_validade']) ? date('d/m/Y', strtotime((string)$contrato['data_validade'])) : '-') . '</td></tr>'
            . '<tr><td><strong>Valor Mensal:</strong> R$ ' . number_format((float)($contrato['valor_mensal'] ?? 0), 2, ',', '.') . '</td><td><strong>Dia de Vencimento:</strong> Todo dia ' . $diaVenc . '</td></tr>'
            . '<tr><td colspan="2"><strong>Renovação Automática:</strong> A cada ' . (int)($contrato['prazo_renovacao_anos'] ?? 1) . ' ano(s), salvo manifestação prévia de 30 dias.</td></tr>'
            . '</table>';

        if (!empty($contrato['objeto_contrato'])) {
            $html .= '<h2>3. Objeto da Prestação de Serviços</h2>'
                . '<div class="box">' . nl2br(Security::esc($contrato['objeto_contrato'])) . '</div>';
        }

        $html .= '<h2>4. Acordo de Nível de Serviço (SLA) e Cláusulas</h2>'
            . '<div class="box">' . nl2br(Security::esc($contrato['conteudo_sla'] ?: 'Prestação de serviços contínuos de suporte, tecnologia e consultoria conforme escopo acordado entre as partes.')) . '</div>';

        $html .= '<p>Fica eleito o foro da Comarca de Nova Lima - MG para dirimir quaisquer questões oriundas deste instrumento. E, por estarem justas e contratadas, as partes firmam o presente contrato.</p>'
            . '<p style="text-align:right;">Nova Lima - MG, ' . date('d/m/Y') . '.</p>'
            . '<table class="signatures"><tr>'
            . '<td><div class="sig-line"></div><strong>DevSolutio</strong><br>CONTRATADA</td>'
            . '<td><div class="sig-line"></div><strong>' . Security::esc($razao) . '</strong><br>CONTRATANTE</td>'
            . '</tr></table>';

        return $html;
    }

    public static function buildProjetoBody(array $projeto): string
    {
        $html = '<h2>1. Dados do Projeto de Engenharia de Software</h2>'
            . '<table class="doc-table">'
            . '<tr><td><strong>Projeto:</strong> ' . Security::esc($projeto['nome_projeto'] ?? '-') . '</td><td><strong>Status:</strong> ' . strtoupper(Security::esc($projeto['status'] ?? '-')) . '</td></tr>'
            . '<tr><td><strong>Cliente:</strong> ' . Security::esc($projeto['cliente_nome'] ?? '-') . '</td><td><strong>Engenheiro Responsável:</strong> ' . Security::esc($projeto['engenheiro_nome'] ?: 'Equipe DevSolutio') . '</td></tr>'
            . '<tr><td><strong>Data de Início:</strong> ' . (!empty($projeto['data_inicio']) ? date('d/m/Y', strtotime((string)$projeto['data_inicio'])) : '-') . '</td><td><strong>Previsão de Entrega:</strong> ' . (!empty($projeto['data_previsao_fim']) ? date('d/m/Y', strtotime((string)$projeto['data_previsao_fim'])) : '-') . '</td></tr>';
        if (!empty($projeto['link_producao']) || !empty($projeto['link_repositorio'])) {
            $html .= '<tr><td><strong>Ambiente / Produção:</strong> ' . Security::esc($projeto['link_producao'] ?: '-') . '</td><td><strong>Repositório:</strong> ' . Security::esc($projeto['link_repositorio'] ?: '-') . '</td></tr>';
        }
        $html .= '</table>';

        $html .= '<h2>2. Escopo e Descrição do Projeto</h2>'
            . '<div class="box">' . nl2br(Security::esc($projeto['descricao'] ?: 'Sem descrição registrada.')) . '</div>';

        $html .= '<h2>3. Laudo Técnico / Documentação e Arquitetura</h2>'
            . '<div class="box">' . nl2br(Security::esc($projeto['documentacao'] ?: 'Documentação técnica em elaboração.')) . '</div>';

        $html .= '<table class="signatures"><tr>'
            . '<td><div class="sig-line"></div><strong>DevSolutio — Engenharia de Software</strong><br>Responsável Técnico</td>'
            . '<td><div class="sig-line"></div><strong>' . Security::esc($projeto['cliente_nome'] ?? 'Cliente') . '</strong><br>Ciência / Aprovação</td>'
            . '</tr></table>';

        return $html;
    }

    public static function buildChamadoBody(array $chamado): string
    {
        $html = '<h2>1. Identificação do Chamado / Laudo de Atendimento</h2>'
            . '<table class="doc-table">'
            . '<tr><td><strong>Chamado Nº:</strong> #' . (int)$chamado['id'] . '</td><td><strong>Status:</strong> ' . strtoupper(Security::esc($chamado['status'] ?? '-')) . '</td></tr>'
            . '<tr><td><strong>Cliente:</strong> ' . Security::esc($chamado['cliente_nome'] ?? '-') . '</td><td><strong>Tipo de Serviço:</strong> ' . Security::esc($chamado['tipo_servico'] ?? '-') . '</td></tr>'
            . '<tr><td><strong>Abertura:</strong> ' . (!empty($chamado['created_at']) ? date('d/m/Y H:i', strtotime((string)$chamado['created_at'])) : '-') . '</td><td><strong>Valor Total:</strong> R$ ' . number_format((float)($chamado['valor_servico'] ?? 0), 2, ',', '.') . '</td></tr>'
            . '</table>';

        $html .= '<h2>2. Descrição do Problema / Solicitação</h2>'
            . '<div class="box">' . nl2br(Security::esc($chamado['descricao'] ?? '-')) . '</div>';

        $html .= '<h2>3. Relatório Técnico / Solução Executada</h2>'
            . '<div class="box">' . nl2br(Security::esc($chamado['relatorio_final'] ?: 'Atendimento em andamento pela equipe técnica DevSolutio.')) . '</div>';

        if ((float)($chamado['valor_servico'] ?? 0) > 0) {
            $html .= '<div class="totals">Peças: R$ ' . number_format((float)($chamado['valor_pecas'] ?? 0), 2, ',', '.')
                . ' &middot; Mão de Obra: R$ ' . number_format((float)($chamado['valor_mao_obra'] ?? 0), 2, ',', '.')
                . ' &middot; TOTAL: R$ ' . number_format((float)($chamado['valor_servico'] ?? 0), 2, ',', '.') . '</div>';
        }

        $html .= '<table class="signatures"><tr>'
            . '<td><div class="sig-line"></div><strong>DevSolutio</strong><br>Responsável Técnico</td>'
            . '<td><div class="sig-line"></div><strong>' . Security::esc($chamado['cliente_nome'] ?? 'Cliente') . '</strong><br>Assinatura do Cliente</td>'
            . '</tr></table>';

        return $html;
    }

    public static function buildServicoAvulsoBody(array $servico): string
    {
        $html = '<h2>1. Identificação do Serviço Avulso</h2>'
            . '<table class="doc-table">'
            . '<tr><td><strong>Protocolo:</strong> #' . (int)$servico['id'] . '</td><td><strong>Status:</strong> ' . strtoupper(Security::esc($servico['status'] ?? 'pendente')) . '</td></tr>'
            . '<tr><td><strong>Cliente:</strong> ' . Security::esc($servico['cliente_nome'] ?? '-') . '</td><td><strong>Data do Serviço:</strong> ' . (!empty($servico['data_servico']) ? date('d/m/Y', strtotime((string)$servico['data_servico'])) : '-') . '</td></tr>'
            . '</table>';

        $html .= '<h2>2. Descrição do Serviço</h2>'
            . '<div class="box">' . nl2br(Security::esc($servico['descricao'] ?? '-')) . '</div>';

        $html .= '<div class="totals">VALOR DO SERVIÇO: R$ ' . number_format((float)($servico['valor'] ?? 0), 2, ',', '.') . '</div>';

        $html .= '<table class="signatures"><tr>'
            . '<td><div class="sig-line"></div><strong>DevSolutio</strong><br>Prestador de Serviço</td>'
            . '<td><div class="sig-line"></div><strong>' . Security::esc($servico['cliente_nome'] ?? 'Cliente') . '</strong><br>De Acordo (Cliente)</td>'
            . '</tr></table>';

        return $html;
    }

    public static function buildMarketingBody(array $projeto, array $plataformas, array $etapas): string
    {
        $valorDev = (float)($projeto['valor_devsolutio'] ?? $projeto['valor'] ?? 0);
        $valorPlat = (float)($projeto['valor_plataformas'] ?? 0);
        $valorTotal = $valorDev + $valorPlat;
        $periodicidade = ($projeto['tipo_cobranca'] ?? 'mensal') === 'mensal' ? 'Mensal (Recorrente)' : 'Projeto Único';

        $html = '<h2>1. Identificação da Proposta / Projeto de Marketing Digital</h2>'
            . '<table class="doc-table">'
            . '<tr><td><strong>Projeto:</strong> ' . Security::esc($projeto['titulo'] ?? '-') . '</td><td><strong>Cobrança:</strong> ' . $periodicidade . '</td></tr>'
            . '<tr><td><strong>Cliente:</strong> ' . Security::esc($projeto['cliente_nome'] ?? '-') . '</td><td><strong>Status:</strong> ' . strtoupper(Security::esc($projeto['status'] ?? '-')) . '</td></tr>'
            . '<tr><td><strong>Início:</strong> ' . (!empty($projeto['data_inicio']) ? date('d/m/Y', strtotime((string)$projeto['data_inicio'])) : 'A definir') . '</td><td><strong>Término / Ciclo:</strong> ' . (!empty($projeto['data_fim']) ? date('d/m/Y', strtotime((string)$projeto['data_fim'])) : 'Contínuo') . '</td></tr>'
            . '</table>';

        if (!empty($projeto['documento_projeto'])) {
            $html .= '<h2>2. Documento / Estratégia do Projeto</h2>'
                . '<div class="box">' . Security::sanitizeRichHtml((string)$projeto['documento_projeto']) . '</div>';
        }

        $html .= '<h2>3. Escopo e Entregáveis</h2>'
            . '<div class="box"><p><strong>Escopo:</strong><br>' . nl2br(Security::esc($projeto['escopo'] ?? '-')) . '</p>'
            . '<p style="margin-bottom:0;"><strong>Entregáveis:</strong><br>' . nl2br(Security::esc($projeto['entregaveis'] ?? '-')) . '</p></div>';

        $html .= '<h2>4. Investimento Financeiro (DevSolutio vs. Plataformas de Anúncios)</h2>'
            . '<table class="doc-table">'
            . '<thead><tr><th>Destinação</th><th>Detalhamento</th><th class="num">Valor</th></tr></thead><tbody>'
            . '<tr><td><strong>Honorários DevSolutio</strong></td><td>Gestão, planejamento, execução e otimização de Marketing Digital</td><td class="num"><strong>R$ ' . number_format($valorDev, 2, ',', '.') . '</strong></td></tr>';
        foreach ($plataformas as $pl) {
            $html .= '<tr><td>Verba de Plataforma</td><td>' . Security::esc($pl['nome_plataforma'] ?? $pl['plataforma'] ?? 'Plataforma') . (!empty($pl['observacao']) ? ' — ' . Security::esc($pl['observacao']) : '') . '</td><td class="num">R$ ' . number_format((float)($pl['valor'] ?? 0), 2, ',', '.') . '</td></tr>';
        }
        $html .= '</tbody></table>'
            . '<div class="totals">Honorários DevSolutio: R$ ' . number_format($valorDev, 2, ',', '.')
            . ' &middot; Verba Plataformas: R$ ' . number_format($valorPlat, 2, ',', '.')
            . ' &middot; INVESTIMENTO TOTAL: R$ ' . number_format($valorTotal, 2, ',', '.') . '</div>';

        if (!empty($etapas)) {
            $html .= '<h2>5. Cronograma e Etapas (Milestones)</h2><table class="doc-table">'
                . '<thead><tr><th>Etapa</th><th>Status</th><th>Prazo</th></tr></thead><tbody>';
            foreach ($etapas as $et) {
                $html .= '<tr><td>' . Security::esc($et['titulo'] ?? '-') . '</td><td>' . Security::esc($et['status'] ?? '-') . '</td><td>' . (!empty($et['prazo']) ? date('d/m/Y', strtotime((string)$et['prazo'])) : '-') . '</td></tr>';
            }
            $html .= '</tbody></table>';
        }

        if (!empty($projeto['condicoes_comerciais'])) {
            $html .= '<h2>6. Condições Comerciais e Autorização</h2>'
                . '<div class="box">' . nl2br(Security::esc($projeto['condicoes_comerciais'])) . '</div>';
        }

        $html .= '<table class="signatures"><tr>'
            . '<td><div class="sig-line"></div><strong>DevSolutio Marketing Digital</strong><br>Responsável pelo Projeto</td>'
            . '<td><div class="sig-line"></div><strong>' . Security::esc($projeto['cliente_nome'] ?? 'Cliente') . '</strong><br>Aprovação / Autorização</td>'
            . '</tr></table>';

        return $html;
    }

    /**
     * Constrói o corpo padronizado A4 para "Informações, Senhas e Controles de Acesso" (e Observações Internas),
     * removendo larguras fixas coladas de editores e garantindo quebra de linha automática em URLs/senhas longas
     * sem nunca ultrapassar as margens de impressão A4.
     */
    public static function buildInformacoesAcessoBody(array $cliente, string $htmlContent, bool $isInternal = false): string
    {
        $sanitized = Security::sanitizeRichHtml($htmlContent);
        // Remove inline width/min-width/white-space:nowrap que poderiam forçar tabelas a vazar a margem A4
        $sanitized = preg_replace('/\b(width|min-width)\s*:\s*[^;"\']+;?/i', '', $sanitized) ?? $sanitized;
        $sanitized = preg_replace('/\s(width|nowrap)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $sanitized) ?? $sanitized;
        $sanitized = self::insertBreakOpportunities($sanitized);

        $secaoTitulo = $isInternal
            ? '2. Observações Internas Restritas (Uso Exclusivo DevSolutio)'
            : '2. Informações, Senhas e Controles de Acesso';

        $html = '<h2>1. Identificação do Cliente</h2>'
            . '<table class="doc-table">'
            . '<tr><td><strong>Cliente / Razão Social:</strong> ' . Security::esc($cliente['nome'] ?? '-') . '</td><td><strong>CPF / CNPJ:</strong> ' . Security::esc($cliente['cpf_cnpj'] ?? '-') . '</td></tr>'
            . '<tr><td><strong>E-mail:</strong> ' . Security::esc($cliente['email'] ?? '-') . '</td><td><strong>Telefone / WhatsApp:</strong> ' . Security::esc($cliente['telefone'] ?? '-') . '</td></tr>'
            . '</table>';

        $html .= '<h2>' . $secaoTitulo . '</h2>';
        if (trim(strip_tags($sanitized)) === '') {
            $html .= '<div class="box"><p>Nenhuma informação registrada até o momento.</p></div>';
        } else {
            $html .= '<div class="box rich-print-content">' . $sanitized . '</div>';
        }

        $html .= '<p style="margin-top:10px;font-size:10.5pt;color:#4b5563;">Documento confidencial emitido pelo sistema DevSolutio em ' . date('d/m/Y \à\s H:i') . '. Mantenha estas credenciais em local seguro.</p>';

        return $html;
    }

    /**
     * Insere pontos suaves de quebra (&ZeroWidthSpace; / <wbr>) em tokens longos sem espaços (URLs, senhas, hashes)
     * apenas em nós de texto fora de tags HTML, garantindo que tanto navegadores quanto Dompdf respeitem a largura A4.
     */
    private static function insertBreakOpportunities(string $html): string
    {
        $parts = preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($parts)) {
            return $html;
        }
        foreach ($parts as $i => $part) {
            if ($part === '' || $part[0] === '<') {
                continue;
            }
            // Em palavras/tokens com 18+ caracteres sem espaço (não quebrando entidades HTML &...;), insere <wbr>
            $parts[$i] = preg_replace_callback('/[^\s&]{18,}/u', static function (array $m): string {
                $token = $m[0];
                $chunks = preg_split('/(?<=.{16})/u', $token, -1, PREG_SPLIT_NO_EMPTY);
                return $chunks ? implode('<wbr>', $chunks) : $token;
            }, $part) ?? $part;
        }
        return implode('', $parts);
    }
}
