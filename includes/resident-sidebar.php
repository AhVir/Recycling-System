<?php
function resident_sidebar_link_class($page, $currentPage) {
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
        <p class="text-xs text-slate-500">RESIDENT</p>
    </div>

    <nav class="space-y-2">
        <a href="requests.php" class="<?php echo resident_sidebar_link_class('requests', $currentPage); ?>">
            <span class="flex items-center justify-between">
                <span class="flex items-center gap-2">Pickup Requests</span>
            </span>
        </a>
        <a href="track.php" class="<?php echo resident_sidebar_link_class('track', $currentPage); ?>">
            <span class="flex items-center justify-between">
                <span class="flex items-center gap-2">Tracking</span>
            </span>
        </a>
        <a href="ratings.php" class="<?php echo resident_sidebar_link_class('ratings', $currentPage); ?>">
            <span class="flex items-center justify-between">
                <span class="flex items-center gap-2">Ratings</span>
            </span>
        </a>
        <a href="chat.php" class="<?php echo resident_sidebar_link_class('chat', $currentPage); ?>">
            <span class="flex items-center justify-between">
                <span class="flex items-center gap-2">Chat</span>
            </span>
        </a>
        <a href="notifications.php" class="<?php echo resident_sidebar_link_class('notifications', $currentPage); ?>">
            <span class="flex items-center justify-between">
                <span class="flex items-center gap-2">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                    </svg>
                    Notifications
                </span>
            </span>
        </a>
        <a href="profile.php" class="<?php echo resident_sidebar_link_class('profile', $currentPage); ?>">
            <span class="flex items-center justify-between">
                <span class="flex items-center gap-2">Profile</span>
            </span>
        </a>
    </nav>

    <a href="/logout.php" class="mt-6 inline-flex w-full items-center justify-center rounded-xl border border-emerald-200 bg-white px-4 py-2 text-sm font-semibold text-emerald-700 transition-all hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60">
        Logout
    </a>
</aside>

<main class="rounded-2xl border border-emerald-100 bg-white/85 p-4 md:p-6">
