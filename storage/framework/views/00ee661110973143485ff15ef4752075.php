<nav class="navbar navbar-expand-md site-navbar" aria-label="Main navigation">
    <div class="container">
        <a class="navbar-brand site-brand" href="<?php echo e(route('home')); ?>">
            <span class="site-brand-logo" aria-hidden="true"><i class="bi bi-download"></i></span>
            <span class="site-brand-text">Douyin Downloader</span>
        </a>

        <div class="d-flex align-items-center gap-2 order-md-3">
            <button id="theme-toggle" class="site-icon-btn" type="button" aria-label="Toggle color theme">
                <i class="bi bi-moon-stars" aria-hidden="true"></i>
            </button>
            <button class="navbar-toggler site-icon-btn" type="button" data-bs-toggle="collapse" data-bs-target="#siteNavbarContent">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>
        </div>

        <div class="collapse navbar-collapse order-md-2" id="siteNavbarContent">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="<?php echo e(route('home')); ?>">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="/#how-it-works">How It Works</a></li>
                <li class="nav-item"><a class="nav-link" href="/#faq">FAQ</a></li>
                <li class="nav-item"><a class="nav-link" href="/about">About</a></li>
            </ul>
        </div>
    </div>
</nav><?php /**PATH C:\Users\AHMAD\Desktop\douyin-downloader\resources\views/partials/header.blade.php ENDPATH**/ ?>