<?php
$flashMessages = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
foreach (['success', 'error'] as $legacyType) {
    if (!empty($_SESSION[$legacyType])) {
        $flashMessages[] = ['type' => $legacyType, 'message' => $_SESSION[$legacyType]];
        unset($_SESSION[$legacyType]);
    }
}
$pageTitle = $title ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(\app\Helpers\Security::generateCsrfToken()) ?>">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%231e3a8a'/%3E%3Ctext x='50%25' y='54%25' dominant-baseline='middle' text-anchor='middle' fill='%23ffffff' font-family='Arial,sans-serif' font-weight='bold' font-size='28'%3EDS%3C/text%3E%3C/svg%3E">
    <title><?= htmlspecialchars($pageTitle) ?> - DevSolutio</title>
    <script>
        (function () {
            try {
                var stored = localStorage.getItem('devsolutio_theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var isDark = stored === 'dark' || (stored !== 'light' && prefersDark);
                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
            } catch (e) {}
        })();
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        corpBlue: {
                            50: '#eff6ff', 100: '#dbeafe', 500: '#3b82f6',
                            600: '#2563eb', 700: '#1d4ed8', 800: '#1e40af', 900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/app.css?v=632">
</head>
<body class="bg-gray-100 flex h-screen overflow-hidden text-gray-800">
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <div class="flex-1 flex flex-col overflow-hidden min-w-0">
        <header class="bg-white shadow-sm h-16 flex items-center justify-between px-4 md:px-6 z-10 shrink-0 no-print">
            <div class="flex items-center min-w-0">
                <button id="mobile-menu-btn" type="button" aria-label="Abrir menu" class="md:hidden text-gray-500 hover:text-corpBlue-600 focus:outline-none mr-3">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <div class="text-lg md:text-xl font-semibold text-gray-800 truncate">
                    <?= htmlspecialchars($pageTitle) ?>
                </div>
            </div>
            <div class="flex items-center space-x-3 sm:space-x-4 shrink-0">
                <button id="theme-toggle-btn" type="button" onclick="window.toggleDevSolutioTheme && window.toggleDevSolutioTheme()"
                        aria-label="Alternar tema Claro/Escuro" title="Alternar entre Modo Claro e Modo Escuro"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100 text-gray-700 text-xs font-semibold transition-colors cursor-pointer">
                    <i id="theme-toggle-icon" class="fas fa-moon text-indigo-600"></i>
                    <span id="theme-toggle-label" class="hidden sm:inline">Escuro</span>
                </button>
                <span class="text-sm text-gray-600 hidden sm:block">Olá, <?= \app\Helpers\Security::esc($_SESSION['user_name'] ?? 'Usuário') ?></span>
                <form action="<?= BASE_URL ?>/auth/logout" method="POST" class="inline">
                    <input type="hidden" name="csrf_token" value="<?= \app\Helpers\Security::esc(\app\Helpers\Security::generateCsrfToken()) ?>">
                    <button type="submit" data-no-loading class="text-red-500 hover:text-red-700 font-medium text-sm transition-colors cursor-pointer">
                        <i class="fas fa-sign-out-alt mr-1"></i> Sair
                    </button>
                </form>
            </div>
        </header>
        <script>
            (function () {
                function syncThemeButton() {
                    var isDark = document.documentElement.classList.contains('dark');
                    var icon = document.getElementById('theme-toggle-icon');
                    var label = document.getElementById('theme-toggle-label');
                    var btn = document.getElementById('theme-toggle-btn');
                    if (icon) {
                        icon.className = isDark ? 'fas fa-sun text-amber-400' : 'fas fa-moon text-indigo-600';
                    }
                    if (label) {
                        label.textContent = isDark ? 'Claro' : 'Escuro';
                    }
                    if (btn) {
                        btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
                        btn.title = isDark ? 'Mudar para Modo Claro' : 'Mudar para Modo Escuro';
                    }
                }
                window.toggleDevSolutioTheme = function () {
                    var isDark = !document.documentElement.classList.contains('dark');
                    document.documentElement.classList.toggle('dark', isDark);
                    document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
                    try { localStorage.setItem('devsolutio_theme', isDark ? 'dark' : 'light'); } catch (e) {}
                    syncThemeButton();
                };
                syncThemeButton();
            })();
        </script>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100 p-4 md:p-6">
        <script>window.__FLASH__ = <?= json_encode($flashMessages, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>
        <?php if (!empty($_SESSION['forcar_troca_senha']) && ($_SESSION['user_type'] ?? '') === 'cliente'): ?>
            <div class="mb-4 p-3.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs shadow-sm">
                <div class="flex items-center gap-2">
                    <i class="fas fa-shield-alt text-amber-600 text-base"></i>
                    <span><strong>Primeiro acesso / Senha padrão detectada:</strong> por segurança, recomendamos alterar sua senha inicial agora mesmo.</span>
                </div>
                <a href="<?= BASE_URL ?>/client/perfil#trocar-senha" class="shrink-0 px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold">
                    <i class="fas fa-key mr-1"></i> Alterar Minha Senha
                </a>
            </div>
        <?php endif; ?>
