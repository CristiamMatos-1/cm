<?php
use app\Helpers\Security;
use Config\AuthMiddleware;
use Config\ModuleRegistry;

$userType = AuthMiddleware::role() ?: ($_SESSION['user_type'] ?? 'cliente');

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
if (BASE_URL !== '' && strpos($requestPath, BASE_URL) === 0) {
    $requestPath = substr($requestPath, strlen(BASE_URL));
}
$normalizedPath = '/' . ltrim(strtolower(rtrim($requestPath, '/')), '/');
if ($normalizedPath === '') {
    $normalizedPath = '/';
}

$menuItems = ModuleRegistry::menuForCurrentUser();
$lastSection = null;
?>
<!-- Mobile Overlay -->
<div id="sidebar-overlay" class="fixed inset-0 bg-gray-900/50 z-20 hidden md:hidden"></div>

<!-- Sidebar -->
<aside id="sidebar" class="bg-corpBlue-900 text-white w-64 py-5 px-2.5 absolute inset-y-0 left-0 transform -translate-x-full md:relative md:translate-x-0 transition duration-200 ease-in-out z-30 flex flex-col shrink-0 shadow-xl">
    <div class="flex items-center space-x-3 px-3 mb-5 pb-4 border-b border-corpBlue-800">
        <div class="w-9 h-9 shrink-0 rounded-lg bg-white/15 flex items-center justify-center text-blue-200 font-extrabold text-sm tracking-tight">DS</div>
        <div class="min-w-0">
            <span class="block text-lg font-extrabold tracking-wide leading-none">Dev<span class="text-blue-300">Solutio</span></span>
            <span class="block text-[10px] text-blue-300/90 uppercase tracking-wider mt-1"><?= $userType === 'cliente' ? 'Portal do Cliente' : 'Gestão Corporativa' ?></span>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto space-y-0.5 px-1" aria-label="Menu principal">
        <?php
        $exactOnlyPrefixes = ['/client', '/client/index', '/admin', '/admin/index', '/tech', '/tech/index', '/dashboard'];
        foreach ($menuItems as $item):
            $section = $item['section'] ?? '';
            if ($section !== '' && $section !== $lastSection):
                $lastSection = $section;
        ?>
            <div class="px-3 pt-3.5 pb-1 text-[10px] font-semibold uppercase tracking-wider text-blue-300/80">
                <?= Security::esc($section) ?>
            </div>
        <?php endif;
            $active = false;
            foreach (($item['match'] ?? []) as $prefix) {
                $p = strtolower($prefix);
                if ($normalizedPath === $p) {
                    $active = true;
                    break;
                }
                if (!in_array($p, $exactOnlyPrefixes, true) && strpos($normalizedPath, $p . '/') === 0) {
                    $active = true;
                    break;
                }
            }
        ?>
            <a href="<?= Security::esc(BASE_URL . $item['href']) ?>"
               class="flex items-center py-2 px-3 rounded-lg transition duration-150 hover:bg-corpBlue-700 hover:text-white text-[13px] <?= $active ? 'bg-corpBlue-700 font-semibold text-white shadow-sm' : 'text-blue-100' ?>"
               <?= $active ? 'aria-current="page"' : '' ?>>
                <i class="fas <?= Security::esc($item['icon']) ?> mr-2.5 w-4 shrink-0 text-center"></i>
                <span class="truncate"><?= Security::esc($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="px-3 py-3 mt-3 border-t border-corpBlue-800 text-xs">
        <p class="text-blue-300 text-[11px]">Logado como:</p>
        <p class="font-bold text-sm truncate mt-0.5"><?= Security::esc($_SESSION['user_name'] ?? '') ?></p>
        <p class="text-[11px] text-blue-300 uppercase mt-0.5"><?= Security::esc($userType) ?></p>
    </div>
</aside>
