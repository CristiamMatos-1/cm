        </main>
    </div>

    <div id="toast-container" class="fixed top-4 right-4 left-4 sm:left-auto sm:w-96 z-[100] space-y-2 pointer-events-none" aria-live="polite"></div>

    <script>window.BASE_URL = <?= \app\Helpers\Security::jsonForScript(BASE_URL) ?>;</script>
    <script src="<?= BASE_URL ?>/assets/js/cnpj-autofill.js"></script>

    <?php if (\Config\AuthMiddleware::isAdmin()): ?>
        <?php require_once APP_PATH . '/Views/partials/modal_novo_cliente.php'; ?>
    <?php endif; ?>
    <?php if (\Config\AuthMiddleware::isStaff()): ?>
        <?php require_once APP_PATH . '/Views/partials/modal_pesquisa_ml.php'; ?>
    <?php endif; ?>

    <script src="<?= BASE_URL ?>/assets/js/ui.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/budgets.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const btn = document.getElementById('mobile-menu-btn');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');

            const toggleMenu = (open) => {
                if (!sidebar) return;
                sidebar.classList.toggle('-translate-x-full', !open);
                if (overlay) overlay.classList.toggle('hidden', !open);
            };

            if (btn) btn.addEventListener('click', () => toggleMenu(sidebar.classList.contains('-translate-x-full')));
            if (overlay) overlay.addEventListener('click', () => toggleMenu(false));

            // Cadastro Rápido Inline: adiciona botão "+ Novo Cliente" ao lado de qualquer <select name="cliente_id"> no Admin
            if (typeof window.openQuickClientModal === 'function') {
                document.querySelectorAll('select[name="cliente_id"]').forEach((sel, idx) => {
                    if (sel.closest('#quick-client-modal') || sel.dataset.quickClientBound) return;
                    sel.dataset.quickClientBound = '1';
                    if (!sel.id) sel.id = 'auto_cliente_select_' + idx;
                    const wrap = document.createElement('div');
                    wrap.className = 'flex items-center gap-2';
                    sel.parentNode.insertBefore(wrap, sel);
                    wrap.appendChild(sel);
                    sel.classList.add('flex-1');
                    const addBtn = document.createElement('button');
                    addBtn.type = 'button';
                    addBtn.className = 'shrink-0 px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow whitespace-nowrap';
                    addBtn.innerHTML = '<i class="fas fa-user-plus mr-1"></i> + Novo Cliente';
                    addBtn.title = 'Cadastrar novo cliente sem perder os dados preenchidos';
                    addBtn.addEventListener('click', () => window.openQuickClientModal('#' + sel.id, false));
                    wrap.appendChild(addBtn);
                });
            }
        });
    </script>
</body>
</html>
