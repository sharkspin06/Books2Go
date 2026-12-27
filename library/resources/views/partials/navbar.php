<?php
$onHelp = request()->is('help.php');
$currentCategory = ($selected_category ?? '') ?: 'All Books';
?>
<nav class="library-nav" aria-label="Main navigation">
    <div class="mx-auto flex max-w-[1600px] flex-wrap items-center justify-between gap-x-5 px-4 sm:px-6">
        <a href="index.php" class="library-brand">
            <img src="assets/images/books2go.png" alt="" class="size-11 object-contain">
            <span>Books<span class="brand-number">2</span>Go</span>
        </a>
        <button type="button" class="menu-toggle xl:hidden" data-bs-toggle="collapse"
                data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M3 6h18M3 12h18M3 18h18"/>
            </svg>
            Menu
        </button>
        <div class="collapse basis-full xl:flex! xl:flex-1 xl:items-center xl:gap-4" id="navbarNav">
            <div class="category-links">
                <a href="index.php" <?= !$onHelp && $currentCategory === 'All Books' ? 'aria-current="page"' : '' ?>>All Books</a>
                <?php foreach ($categories as $category): ?>
                    <a href="index.php?category=<?= urlencode($category) ?>"
                       <?= !$onHelp && $currentCategory === $category ? 'aria-current="page"' : '' ?>><?= e($category) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="library-actions">
                <a href="help.php" <?= $onHelp ? 'aria-current="page"' : '' ?>>
                    <i class="far fa-circle-question" aria-hidden="true"></i>Help
                </a>
                <a href="admin/login.php" class="library-login">
                    <i class="fas fa-user-shield" aria-hidden="true"></i>Admin Login
                </a>
            </div>
        </div>
    </div>
</nav>
