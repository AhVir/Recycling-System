<?php
function wc_sidebar_link_class($page, $currentPage) {
    $baseClass = 'block rounded-lg px-3 py-2 text-sm transition-colors';
    if ($page === $currentPage) {
        return $baseClass . ' bg-emerald-100 text-emerald-700 font-medium';
    }
    return $baseClass . ' text-slate-600 hover:bg-slate-100';
}

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>

<aside class="rounded-2xl border border-emerald-100 bg-white/90 p-4">
    <div class="mb-6">
        <p class="font-display text-xl text-slate-900">Smart Waste</p>
        <p class="text-xs text-slate-500">WASTE COLLECTOR</p>
    </div>

    <nav class="space-y-2">
        <a href="tasks.php" class="<?php echo wc_sidebar_link_class('tasks', $currentPage); ?>">Tasks</a>
        <a href="history.php" class="<?php echo wc_sidebar_link_class('history', $currentPage); ?>">History</a>
        <a href="chat.php" class="<?php echo wc_sidebar_link_class('chat', $currentPage); ?>">Chat</a>
        <a href="notifications.php" class="<?php echo wc_sidebar_link_class('notifications', $currentPage); ?>">Notifications</a>
        <a href="profile.php" class="<?php echo wc_sidebar_link_class('profile', $currentPage); ?>">Profile</a>
    </nav>

    <a href="/logout.php" class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60 border border-emerald-200 bg-white text-emerald-700 hover:bg-emerald-50 mt-6 w-full">Logout</a>
</aside>

<main class="rounded-2xl border border-emerald-100 bg-white/85 p-4 md:p-6">
