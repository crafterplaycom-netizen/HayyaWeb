<?php
require_once 'init.php';
?>
<script>
    window.SITE_LOGO = "<?php echo $site_logo; ?>";
    window.APP_NAME = "<?php echo htmlspecialchars($app_name); ?>";
</script>
<header class="main-header">
    <div class="container">
        <?php if ($current_page == 'match-details.php' || $current_page == 'news-details.php'): ?>
        <button class="mobile-back-btn" onclick="history.back()" aria-label="رجوع">
            <i class="fa-solid fa-chevron-left"></i>
        </button>
        <?php else: ?>
        <div class="mobile-left-actions">
            <a href="<?php echo BASE_PATH; ?>/news" class="mobile-header-news-btn" aria-label="الأخبار">
                <i class="fa-regular fa-newspaper"></i>
            </a>
            <div class="mobile-actions-divider"></div>
            <button class="mobile-menu-btn" onclick="toggleMobileMenu()" aria-label="القائمة">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>
        <?php endif; ?>
        <div class="header-left" style="flex: 0.5;">
            <div class="logo">
                <a href="<?php echo BASE_PATH; ?>/home">
                    <img src="<?php echo htmlspecialchars($site_logo); ?>?v=<?php echo $site_version; ?>" alt="<?php echo htmlspecialchars($app_name ?? 'هيا شوت'); ?>" class="site-logo">
                </a>
            </div>
            <div class="header-search">
                <div class="search-icon">
                    <svg id="zoom-out" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 20 20">
                        <path id="Combined_Shape" data-name="Combined Shape" d="M18.292,19.707l-3.678-3.678a9.009,9.009,0,1,1,1.414-1.414l3.678,3.678a1,1,0,0,1-1.415,1.415ZM2,9a7,7,0,0,0,11.87,5.024,1,1,0,0,1,.154-.154A7,7,0,1,0,2,9Z" fill="currentColor"></path>
                    </svg>
                </div>
                <input type="text" id="header-search-input" placeholder="بحث عن مباراة، فريق" autocomplete="off">
                <div id="search-results" class="search-results-dropdown"></div>
            </div>
        </div>

        <div class="header-middle">
            <nav class="main-nav">
                <ul>
                    <li><a href="<?php echo BASE_PATH; ?>/home" class="<?php echo ($current_page == 'index.php' || $current_page == '' || $current_page == 'match-details.php') ? 'active' : ''; ?>">المباريات</a></li>
                    <li><a href="<?php echo BASE_PATH; ?>/news" class="<?php echo ($current_page == 'news.php' || $current_page == 'news-details.php') ? 'active' : ''; ?>">الأخبار</a></li>
                    <li><a href="<?php echo BASE_PATH; ?>/standings" class="<?php echo ($current_page == 'standings.php') ? 'active' : ''; ?>">جداول الترتيب</a></li>
                    <li><a href="<?php echo BASE_PATH; ?>/app" class="<?php echo ($current_page == 'app.php') ? 'active' : ''; ?>">تطبيقنا</a></li>
                    <li><a href="<?php echo BASE_PATH; ?>/free-api" class="<?php echo ($current_page == 'free-api.php') ? 'active' : ''; ?>">API مجاني</a></li>
                    <li class="more-dropdown-wrapper">
                        <button class="more-trigger" id="more-menu-trigger" aria-label="المزيد من الصفحات">
                            <svg id="more-horizontal" xmlns="http://www.w3.org/2000/svg" width="22" height="6" viewBox="0 0 22 6">
                                <path d="M19,6a3,3,0,1,1,3-3A3,3,0,0,1,19,6Zm0-4a1,1,0,1,0,1,1A1,1,0,0,0,19,2ZM11,6a3,3,0,1,1,3-3A3,3,0,0,1,11,6Zm0-4a1,1,0,1,0,1,1A1,1,0,0,0,11,2ZM3,6A3,3,0,1,1,6,3,3,3,0,0,1,3,6ZM3,2A1,1,0,1,0,4,3,1,1,0,0,0,3,2Z" fill="currentColor"></path>
                            </svg>
                        </button>
                        <div class="more-dropdown-menu" id="more-dropdown">
                            <a href="<?php echo BASE_PATH; ?>/about">من نحن</a>
                            <a href="<?php echo BASE_PATH; ?>/contact">اتصل بنا</a>
                            <a href="<?php echo BASE_PATH; ?>/privacy">سياسة الخصوصية</a>
                        </div>
                    </li>
                </ul>
            </nav>
        </div>

        <div class="header-actions">
            <!-- Actions (Favorites, Theme, Dashboard, Profile) are handled by auth-helper.js -->
        </div>
    </div>
</header>

<!-- Mobile Side Menu -->
<div id="mobile-side-menu" class="mobile-side-menu">
    <div class="side-menu-header">
        <img src="<?php echo htmlspecialchars($site_logo); ?>?v=<?php echo $site_version; ?>" alt="Logo" class="side-menu-logo">
        <button class="close-menu-btn" onclick="toggleMobileMenu()"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="side-menu-content">
        <div class="side-menu-search-wrapper" onclick="toggleMobileMenu(); toggleMobileSearch();">
            <i class="fa-solid fa-magnifying-glass"></i>
            <span>ابحث عن مباراة، فريق...</span>
        </div>
        <nav class="side-nav">
            <ul>
                <li><a href="<?php echo BASE_PATH; ?>/home" class="<?php echo ($current_page == 'index.php' || $current_page == '' || $current_page == 'match-details.php') ? 'active' : ''; ?>"><i class="fa-solid fa-house"></i> المباريات</a></li>
                <li><a href="<?php echo BASE_PATH; ?>/news" class="<?php echo ($current_page == 'news.php' || $current_page == 'news-details.php') ? 'active' : ''; ?>"><i class="fa-regular fa-newspaper"></i> الأخبار</a></li>
                <li><a href="<?php echo BASE_PATH; ?>/standings" class="<?php echo ($current_page == 'standings.php') ? 'active' : ''; ?>"><i class="fa-solid fa-table-list"></i> جداول الترتيب</a></li>
                <li><a href="<?php echo BASE_PATH; ?>/app" class="<?php echo ($current_page == 'app.php') ? 'active' : ''; ?>"><i class="fa-solid fa-mobile-screen"></i> تطبيقنا</a></li>
                <li><a href="<?php echo BASE_PATH; ?>/free-api" class="<?php echo ($current_page == 'free-api.php') ? 'active' : ''; ?>"><i class="fa-solid fa-code"></i> API مجاني</a></li>
                <hr>
                <li><a href="<?php echo BASE_PATH; ?>/about"><i class="fa-solid fa-info-circle"></i> من نحن</a></li>
                <li><a href="<?php echo BASE_PATH; ?>/contact"><i class="fa-solid fa-envelope"></i> اتصل بنا</a></li>
                <li><a href="<?php echo BASE_PATH; ?>/privacy"><i class="fa-solid fa-shield-halved"></i> سياسة الخصوصية</a></li>
            </ul>
        </nav>
    </div>
    <div class="side-menu-footer">
        <a href="#" class="side-menu-settings-btn" onclick="event.preventDefault(); toggleMobileMenu(); setTimeout(() => { if(window.toggleUserMenu) window.toggleUserMenu(event); }, 300);">
            <i class="fa-solid fa-gear"></i> الإعدادات
        </a>
        <a href="<?php echo BASE_PATH; ?>/login" class="side-menu-login-btn">
            <i class="fa-solid fa-right-to-bracket"></i> تسجيل الدخول
        </a>
    </div>
</div>
<div id="mobile-menu-overlay" class="mobile-menu-overlay" onclick="toggleMobileMenu()"></div>

<!-- Mobile Search Modal -->
<div id="mobile-search-modal" class="mobile-search-modal" onclick="if(event.target === this) toggleMobileSearch();">
    <div class="mobile-search-bar">
        <svg class="mobile-search-icon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
        <input type="text" id="mobile-search-input" placeholder="ابحث عن..." autocomplete="off">
        <button class="mobile-search-cancel" onclick="toggleMobileSearch()"><i class="fa-solid fa-chevron-left"></i></button>
    </div>
    <div id="mobile-search-results" class="search-results-dropdown"></div>
</div>

<script>
function toggleMobileSearch() {
    const modal = document.getElementById('mobile-search-modal');
    const input = document.getElementById('mobile-search-input');
    const results = document.getElementById('mobile-search-results');
    
    modal.classList.toggle('active');
    
    if (modal.classList.contains('active')) {
        setTimeout(() => input.focus(), 300);
    } else {
        input.value = '';
        results.innerHTML = '';
        results.classList.remove('active');
    }
}

function toggleMobileMenu() {
    const menu = document.getElementById('mobile-side-menu');
    const overlay = document.getElementById('mobile-menu-overlay');
    
    menu.classList.toggle('active');
    overlay.classList.toggle('active');
    
    if (menu.classList.contains('active')) {
        document.body.style.overflow = 'hidden';
    } else {
        document.body.style.overflow = '';
    }
}

// Mobile search: reuse HayyaSearch logic
document.addEventListener('DOMContentLoaded', () => {
    const mobileInput = document.getElementById('mobile-search-input');
    const mobileResults = document.getElementById('mobile-search-results');
    if (!mobileInput || !mobileResults) return;

    let debounceTimer;
    mobileInput.addEventListener('input', (e) => {
        clearTimeout(debounceTimer);
        const query = e.target.value.trim();

        // Reuse desktop HayyaSearch instance
        const search = window.HayyaSearch;
        if (!search) return;

        if (!query) {
            // Show suggestions
            const origDropdown = search.resultsDropdown;
            search.resultsDropdown = mobileResults;
            search.renderSuggestions();
            search.resultsDropdown = origDropdown;
            return;
        }

        // Show loader
        mobileResults.innerHTML = `<div class="search-loader-container"><div class="search-loader"></div></div>`;
        mobileResults.classList.add('active');

        debounceTimer = setTimeout(() => {
            if (!search.isDataLoaded) return;
            // Temporarily swap dropdown to render into mobile results
            const origDropdown = search.resultsDropdown;
            search.resultsDropdown = mobileResults;
            search.performSearch(query);
            search.resultsDropdown = origDropdown;
        }, 300);
    });

    mobileInput.addEventListener('focus', () => {
        const search = window.HayyaSearch;
        if (!search) return;
        if (!mobileInput.value.trim()) {
            const origDropdown = search.resultsDropdown;
            search.resultsDropdown = mobileResults;
            search.renderSuggestions();
            search.resultsDropdown = origDropdown;
        }
    });
});
</script>
