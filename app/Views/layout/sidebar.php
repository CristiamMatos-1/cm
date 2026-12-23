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
<aside id="sidebar" class="bg-corpBlue-900 text-white w-64 py-6 px-2 absolute inset-y-0 left-0 transform -translate-x-full md:relative md:translate-x-0 transition duration-200 ease-in-out z-30 flex flex-col shrink-0">
    <div class="flex items-center space-x-2 px-4 mb-6">
        <i class="fas fa-headset text-2xl text-blue-300"></i>
        <span class="text-2xl font-extrabold tracking-wider">ITSM<span class="text-blue-300">Pro</span></span>
    </div>

    <nav class="flex-1 overflow-y-auto space-y-1 px-1" aria-label="Menu principal">
        <?php foreach ($menuItems as $item):
            $section = $item['section'] ?? '';
            if ($section !== '' && $section !== $lastSection):
                $lastSection = $section;
        ?>
            <div class="px-3 pt-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-blue-300/80">
                <?= Security::esc($section) ?>
            </div>
        <?php endif;
            $active = false;
            foreach (($item['match'] ?? []) as $prefix) {
                $p = strtolower($prefix);
                if ($normalizedPath === $p || strpos($normalizedPath, $p . '/') === 0) {
                    $active = true;
                    break;
                }
            }
        ?>
            <a href="<?= Security::esc(BASE_URL . $item['href']) ?>"
               class="flex items-center py-2.5 px-3 rounded transition duration-200 hover:bg-corpBlue-700 hover:text-white text-sm <?= $active ? 'bg-corpBlue-700 font-semibold text-white' : 'text-blue-50' ?>"
               <?= $active ? 'aria-current="page"' : '' ?>>
                <i class="fas <?= Security::esc($item['icon']) ?> mr-3 w-5 text-center"></i>
                <span class="truncate"><?= Security::esc($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="px-4 py-3 mt-4 border-t border-corpBlue-700 text-sm">
        <p class="text-blue-200 text-xs">Logado como:</p>
        <p class="font-bold truncate"><?= Security::esc($_SESSION['user_name'] ?? '') ?></p>
        <p class="text-xs text-blue-300 uppercase mt-1"><?= Security::esc($userType) ?></p>
    </div>
</aside>
