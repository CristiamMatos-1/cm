<?php
use app\Helpers\Security;
require_once APP_PATH . '/Views/layout/header.php';

$statusLabels = [
    'planejamento'    => ['Planejamento', 'bg-blue-100 text-blue-800'],
    'desenvolvimento' => ['Em Desenvolvimento', 'bg-indigo-100 text-indigo-800'],
    'testes'          => ['Em Testes / QA', 'bg-amber-100 text-amber-800'],
    'concluido'       => ['Concluído / Entregue', 'bg-green-100 text-green-800'],
    'pausado'         => ['Pausado', 'bg-gray-100 text-gray-700'],
];
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800"><i class="fas fa-code text-corpBlue-600 mr-2"></i> Engenharia de Software — Projetos e Laudos</h2>
    <p class="text-sm text-gray-500">Acompanhe seus projetos em desenvolvimento, leia documentação/laudos técnicos e imprima ou baixe em PDF timbrado.</p>
</div>

<?php if (empty($projetos)): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 text-center text-gray-500 py-12">
        <i class="fas fa-laptop-code text-4xl mb-3 text-gray-300"></i>
        <p>Nenhum projeto de engenharia de software vinculado à sua conta no momento.</p>
    </div>
<?php else: ?>
    <div class="space-y-5">
        <?php foreach ($projetos as $p):
            $st = $statusLabels[$p['status'] ?? 'planejamento'] ?? [ucfirst((string)$p['status']), 'bg-gray-100 text-gray-800'];
        ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex flex-col md:flex-row md:items-start justify-between gap-4 border-b pb-4 mb-4">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-xl font-bold text-gray-900"><?= Security::esc($p['nome_projeto']) ?></h3>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $st[1] ?>"><?= $st[0] ?></span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">
                        Engenheiro Responsável: <strong><?= Security::esc($p['engenheiro_nome'] ?: 'Equipe DevSolutio') ?></strong>
                        <?php if (!empty($p['data_inicio'])): ?> &middot; Início: <?= date('d/m/Y', strtotime($p['data_inicio'])) ?><?php endif; ?>
                        <?php if (!empty($p['data_previsao_fim'])): ?> &middot; Previsão: <?= date('d/m/Y', strtotime($p['data_previsao_fim'])) ?><?php endif; ?>
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="<?= BASE_URL ?>/client/imprimirProjeto/<?= (int)$p['id'] ?>" target="_blank" class="bg-corpBlue-600 text-white px-3 py-1.5 rounded-lg text-xs font-semibold hover:bg-corpBlue-700">
                        <i class="fas fa-print mr-1"></i> Imprimir (A4)
                    </a>
                    <a href="<?= BASE_URL ?>/client/pdfProjeto/<?= (int)$p['id'] ?>" class="bg-emerald-600 text-white px-3 py-1.5 rounded-lg text-xs font-semibold hover:bg-emerald-700">
                        <i class="fas fa-file-pdf mr-1"></i> Baixar em PDF
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 text-sm">
                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                    <h4 class="font-bold text-gray-800 mb-2 text-xs uppercase tracking-wider">Escopo e Descrição</h4>
                    <p class="text-gray-700 whitespace-pre-wrap"><?= Security::esc($p['descricao'] ?: 'Sem descrição registrada.') ?></p>
                </div>
                <div class="bg-blue-50/50 rounded-lg p-4 border border-blue-100">
                    <h4 class="font-bold text-corpBlue-900 mb-2 text-xs uppercase tracking-wider">Laudo Técnico / Documentação</h4>
                    <p class="text-gray-700 whitespace-pre-wrap"><?= Security::esc($p['documentacao'] ?: 'Documentação em elaboração pela engenharia.') ?></p>
                </div>
            </div>

            <?php if (!empty($p['link_producao']) || !empty($p['link_repositorio'])): ?>
            <div class="mt-4 pt-3 border-t flex flex-wrap gap-4 text-xs">
                <?php if (!empty($p['link_producao'])): ?>
                    <a href="<?= Security::esc($p['link_producao']) ?>" target="_blank" rel="noopener noreferrer" class="text-corpBlue-600 hover:underline font-semibold">
                        <i class="fas fa-external-link-alt mr-1"></i> Acessar Ambiente / Produção
                    </a>
                <?php endif; ?>
                <?php if (!empty($p['link_repositorio'])): ?>
                    <a href="<?= Security::esc($p['link_repositorio']) ?>" target="_blank" rel="noopener noreferrer" class="text-gray-700 hover:underline font-semibold">
                        <i class="fab fa-git-alt mr-1"></i> Repositório do Projeto
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
