<?php
if (!isset($currentPage)) {
    $currentPage = basename($_SERVER['PHP_SELF'], '.php');
}

if (!function_exists('admin_sidebar_link_class')) {
    function admin_sidebar_link_class(string $page, string $currentPage): string
    {
        return $page === $currentPage
            ? 'block rounded-lg px-3 py-2 text-sm bg-emerald-100 text-emerald-700'
            : 'block rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100';
    }
}
?>
<aside class="rounded-2xl border border-emerald-100 bg-white/90 p-4">
    <div class="mb-6">
        <p class="font-display text-xl">Smart Waste</p>
        <p class="text-xs text-slate-500">ADMIN</p>
    </div>
    <nav class="space-y-2">
        <a class="<?php echo admin_sidebar_link_class('overview', $currentPage); ?>" href="overview.php"<?php echo $currentPage === 'overview' ? ' aria-current="page"' : ''; ?>><span class="flex items-center justify-between"><span class="flex items-center gap-2"><span>Overview</span></span></span></a>
        <a class="<?php echo admin_sidebar_link_class('collectors', $currentPage); ?>" href="collectors.php"<?php echo $currentPage === 'collectors' ? ' aria-current="page"' : ''; ?>><span class="flex items-center justify-between"><span class="flex items-center gap-2"><span>Collectors</span></span></span></a>
        <a class="<?php echo admin_sidebar_link_class('centers', $currentPage); ?>" href="centers.php"<?php echo $currentPage === 'centers' ? ' aria-current="page"' : ''; ?>><span class="flex items-center justify-between"><span class="flex items-center gap-2"><span>Centers</span></span></span></a>
        <a class="<?php echo admin_sidebar_link_class('zones', $currentPage); ?>" href="zones.php"<?php echo $currentPage === 'zones' ? ' aria-current="page"' : ''; ?>><span class="flex items-center justify-between"><span class="flex items-center gap-2"><span>Zones</span></span></span></a>
        <a class="<?php echo admin_sidebar_link_class('chat', $currentPage); ?>" href="chat.php"<?php echo $currentPage === 'chat' ? ' aria-current="page"' : ''; ?>><span class="flex items-center justify-between"><span class="flex items-center gap-2"><span>Chat</span></span></span></a>
        <a class="<?php echo admin_sidebar_link_class('reports', $currentPage); ?>" href="reports.php"<?php echo $currentPage === 'reports' ? ' aria-current="page"' : ''; ?>><span class="flex items-center justify-between"><span class="flex items-center gap-2"><span>Reports</span></span></span></a>
        <a class="<?php echo admin_sidebar_link_class('notifications', $currentPage); ?>" href="notifications.php"<?php echo $currentPage === 'notifications' ? ' aria-current="page"' : ''; ?>><span class="flex items-center justify-between"><span class="flex items-center gap-2"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg><span>Notifications</span></span></span></a>
        <a class="<?php echo admin_sidebar_link_class('profile', $currentPage); ?>" href="profile.php"<?php echo $currentPage === 'profile' ? ' aria-current="page"' : ''; ?>><span class="flex items-center justify-between"><span class="flex items-center gap-2"><span>Profile</span></span></span></a>
    </nav>
    <a href="/logout.php" class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50 mt-6 w-full">Logout</a>
</aside>

<main class="rounded-2xl border border-emerald-100 bg-white/85 p-4 md:p-6" style="opacity: 1; transform: none;">