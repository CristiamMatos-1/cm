<?php
use app\Helpers\Security;

$p = $projeto;
$rk = $rack;
$portas = $portas ?? [];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etiquetas — <?= Security::esc($rk['codigo_rack']) ?> | DevSolutio</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        body { font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 16px; background: #f3f4f6; color: #111827; }
        .no-print { max-width: 210mm; margin: 0 auto 14px auto; display: flex; justify-content: space-between; align-items: center; gap: 10px; background: #1e3a8a; color: #fff; padding: 10px 16px; border-radius: 10px; }
        .no-print a, .no-print button { background: #fff; color: #1e3a8a; border: none; padding: 7px 14px; border-radius: 6px; font-weight: bold; font-size: 12px; cursor: pointer; text-decoration: none; }
        .sheet { max-width: 210mm; margin: 0 auto; background: #fff; padding: 10mm; box-shadow: 0 2px 12px rgba(0,0,0,0.08); }
        .sheet-header { border-bottom: 2px solid #1e3a8a; padding-bottom: 6px; margin-bottom: 10px; display: flex; justify-content: space-between; font-size: 11px; }
        .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
        .label-card { border: 1px dashed #374151; border-radius: 4px; padding: 6px 8px; page-break-inside: avoid; break-inside: avoid; }
        .code-main { font-family: "Courier New", monospace; font-size: 12px; font-weight: bold; color: #1e3a8a; }
        .point-tag { font-size: 11px; font-weight: bold; color: #111827; margin-top: 2px; }
        .meta { font-size: 9px; color: #374151; margin-top: 2px; line-height: 1.3; }
        .sw-tag { font-family: "Courier New", monospace; font-size: 9px; background: #eef2ff; padding: 1px 4px; border-radius: 3px; display: inline-block; margin-top: 3px; }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .sheet { box-shadow: none; padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <div>
            <strong>Folha de Etiquetas — Rack <?= Security::esc($rk['codigo_rack']) ?></strong>
            <span style="font-size:12px; opacity:0.85;"> (<?= Security::esc($rk['ambiente']) ?> • <?= count($portas) ?> etiquetas)</span>
        </div>
        <div style="display:flex; gap:8px;">
            <a href="<?= BASE_URL ?>/m/estrutura-rede/racks/<?= (int)$p['id'] ?>?rack=<?= (int)$rk['id'] ?>">← Voltar ao Rack</a>
            <button type="button" onclick="window.print()">🖨️ Imprimir Etiquetas (A4)</button>
        </div>
    </div>

    <div class="sheet">
        <div class="sheet-header">
            <div><strong>DevSolutio • Identificação de Cabeamento Estruturado</strong> — <?= Security::esc($p['cliente_nome'] ?? '') ?></div>
            <div>Rack <strong><?= Security::esc($rk['codigo_rack']) ?></strong> (<?= Security::esc($rk['ambiente']) ?>)</div>
        </div>

        <div class="grid">
            <?php foreach ($portas as $pt): ?>
                <div class="label-card">
                    <div class="code-main"><?= Security::esc($pt['codigo_padrao_pp'] ?: ($pt['pp_codigo'] . '-P' . str_pad((string)$pt['pp_porta_num'], 2, '0', STR_PAD_LEFT))) ?></div>
                    <div class="point-tag"><?= Security::esc($pt['etiqueta_ponto'] ?: 'SEM ETIQUETA') ?><?= !empty($pt['ambiente_destino']) ? ' — ' . Security::esc($pt['ambiente_destino']) : '' ?></div>
                    <div class="meta">
                        <?= !empty($pt['dispositivo_conectado']) ? Security::esc($pt['dispositivo_conectado']) : 'Ponto disponível' ?>
                        <?= !empty($pt['vlan']) ? ' • ' . Security::esc($pt['vlan']) : '' ?>
                    </div>
                    <?php if (!empty($pt['codigo_padrao_sw'])): ?>
                        <div class="sw-tag">SW: <?= Security::esc($pt['codigo_padrao_sw']) ?><?= !empty($pt['cor_patch_cord']) ? ' (' . Security::esc($pt['cor_patch_cord']) . ')' : '' ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>
