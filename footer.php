<footer class="main-footer">
    <div class="container">
        <div class="footer-grid v-scroll-reveal">
            <!-- Brand Section -->
            <div class="footer-brand">
                <div class="footer-logo-wrapper">
                    <img src="<?php echo htmlspecialchars($site_logo); ?>?v=<?php echo $site_version; ?>" alt="<?php echo htmlspecialchars($app_name); ?>" class="site-logo" loading="lazy">
                    <span class="footer-app-name"><?php echo htmlspecialchars($app_name); ?></span>
                </div>
                <p class="footer-description">
                    <?php echo htmlspecialchars($app_name); ?> منصة رياضية متكاملة تقدم تغطية لحظية دقيقة لكافة الأحداث الرياضية، بما في ذلك جداول المباريات، ترتيب الدوريات، ونتائج المباريات مباشرة. نهدف لتقديم تجربة فريدة لملايين عشاق كرة القدم حول العالم.
                </p>
                <div class="app-buttons">
                    <a href="<?php echo BASE_PATH; ?>/app.php" class="store-btn google-play">
                        <i class="fa-brands fa-google-play"></i>
                        <div class="store-text">
                            <span>GET IT ON</span>
                            <strong>Google Play</strong>
                        </div>
                    </a>
                    <a href="<?php echo BASE_PATH; ?>/app.php" class="store-btn app-store">
                        <i class="fa-brands fa-apple"></i>
                        <div class="store-text">
                            <span>Download on the</span>
                            <strong>App Store</strong>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Links Sections -->
            <div class="footer-links-column">
                <h3 class="footer-title">روابط</h3>
                <ul>
                    <li><a href="<?php echo BASE_PATH; ?>/app">تحميل تطبيق <?php echo htmlspecialchars($app_name); ?></a></li>
                    <li><a href="<?php echo BASE_PATH; ?>/privacy">سياسة الخصوصية</a></li>
                    <li><a href="<?php echo BASE_PATH; ?>/about">من نحن</a></li>
                    <li><a href="<?php echo BASE_PATH; ?>/contact">اتصل بنا</a></li>
                </ul>
            </div>

            <div class="footer-links-column">
                <h3 class="footer-title">خريطة الموقع</h3>
                <ul>
                    <li><a href="<?php echo BASE_PATH; ?>/home">الرئيسية</a></li>
                    <li><a href="<?php echo BASE_PATH; ?>/news">الأخبار</a></li>
                    <li><a href="<?php echo BASE_PATH; ?>/standings">جداول الترتيب</a></li>
                    <li><a href="<?php echo BASE_PATH; ?>/free-api">API مجاني</a></li>
                </ul>
            </div>

            <div class="footer-links-column">
                <h3 class="footer-title">البطولات</h3>
                <ul>
                    <?php $site_slug = generate_slug($app_name); ?>
                    <li><a href="<?php echo BASE_PATH; ?>/standings-<?php echo generate_slug('الدوري الإنجليزي الممتاز'); ?>-<?php echo $site_slug; ?>">الدوري الإنجليزي</a></li>
                    <li><a href="<?php echo BASE_PATH; ?>/standings-<?php echo generate_slug('الدوري الإسباني'); ?>-<?php echo $site_slug; ?>">الدوري الإسباني</a></li>
                    <li><a href="<?php echo BASE_PATH; ?>/standings-<?php echo generate_slug('الدوري الإيطالي'); ?>-<?php echo $site_slug; ?>">الدوري الإيطالي</a></li>
                    <li><a href="<?php echo BASE_PATH; ?>/standings-<?php echo generate_slug('الدوري الألماني'); ?>-<?php echo $site_slug; ?>">الدوري الألماني</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom v-scroll-reveal">
            <div class="social-links-footer">
                <?php if (!empty($id_settings['social_tiktok'])): ?>
                    <a href="<?php echo htmlspecialchars($id_settings['social_tiktok']); ?>" target="_blank" title="TikTok"><i class="fa-brands fa-tiktok"></i></a>
                <?php endif; ?>
                <?php if (!empty($id_settings['social_instagram'])): ?>
                    <a href="<?php echo htmlspecialchars($id_settings['social_instagram']); ?>" target="_blank" title="Instagram"><i class="fa-brands fa-instagram"></i></a>
                <?php endif; ?>
                <?php if (!empty($id_settings['social_facebook'])): ?>
                    <a href="<?php echo htmlspecialchars($id_settings['social_facebook']); ?>" target="_blank" title="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                <?php endif; ?>
                <?php if (!empty($id_settings['social_whatsapp'])): ?>
                    <?php 
                        $wa_link = $id_settings['social_whatsapp'];
                        if (strpos($wa_link, 'http') === false) $wa_link = "https://wa.me/" . ltrim($wa_link, '+');
                    ?>
                    <a href="<?php echo htmlspecialchars($wa_link); ?>" target="_blank" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                <?php endif; ?>
                <?php if (!empty($id_settings['social_gmail'])): ?>
                    <?php 
                        $gmail_link = $id_settings['social_gmail'];
                        if (strpos($gmail_link, '@') !== false && strpos($gmail_link, 'mailto:') === false) {
                            $gmail_link = "mailto:" . $gmail_link;
                        }
                    ?>
                    <a href="<?php echo htmlspecialchars($gmail_link); ?>" target="_blank" title="Gmail"><i class="fa-solid fa-envelope"></i></a>
                <?php endif; ?>
            </div>
            
            <p class="copyright-text">
                &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($app_name); ?>. جميع الحقوق محفوظة.
            </p>

            <div class="site-version-footer">
                <span>إصدار الموقع: <?php echo htmlspecialchars($site_version); ?></span>
            </div>
        </div>
    </div>

    <!-- Global Scripts -->
    <script src="<?php echo BASE_PATH; ?>/api-config.php?v=<?php echo $site_version; ?>"></script>
    <script src="<?php echo BASE_PATH; ?>/assets/js/timezone-helper.js?v=<?php echo $site_version; ?>"></script>
    <script src="<?php echo BASE_PATH; ?>/assets/js/auth-helper.js?v=<?php echo $site_version; ?>"></script>
    <script src="<?php echo BASE_PATH; ?>/assets/js/search.js?v=<?php echo $site_version; ?>"></script>
    <script src="<?php echo BASE_PATH; ?>/assets/js/notification.js?v=<?php echo $site_version; ?>"></script>

    <!-- Intersection Observer for Footer Reveal -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const reveals = document.querySelectorAll('.v-scroll-reveal');
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('active');
                    }
                });
            }, { threshold: 0.1 });

            reveals.forEach(reveal => observer.observe(reveal));
        });
    </script>

    <!-- WebMCP: Expose site tools to AI agents via the browser (webmachinelearning.github.io/webmcp/) -->
    <script>
    (function() {
        if (typeof navigator === 'undefined' || !navigator.modelContext || typeof navigator.modelContext.registerTool !== 'function') {
            return;
        }

        var mc = navigator.modelContext;
        var basePath = '<?php echo BASE_PATH; ?>';

        // Tool 1: Search matches
        mc.registerTool({
            name: 'search_matches',
            description: 'Search for live and upcoming football matches. Returns match data including teams, scores, status, and league info.',
            inputSchema: {
                type: 'object',
                properties: {
                    date: {
                        type: 'string',
                        description: 'Date in YYYY-MM-DD format. Defaults to today.'
                    }
                }
            },
            execute: async function(params) {
                var date = params.date || new Date().toISOString().split('T')[0];
                var resp = await fetch(basePath + '/api?action=matches&date=' + encodeURIComponent(date));
                return await resp.json();
            }
        });

        // Tool 2: Get league standings
        mc.registerTool({
            name: 'get_standings',
            description: 'Get league standings and team rankings for a football league.',
            inputSchema: {
                type: 'object',
                properties: {
                    league_id: {
                        type: 'string',
                        description: 'The league identifier (numeric ID)'
                    }
                },
                required: ['league_id']
            },
            execute: async function(params) {
                var resp = await fetch(basePath + '/api?action=leagues_standings&id=' + encodeURIComponent(params.league_id));
                return await resp.json();
            }
        });

        // Tool 3: Get latest news
        mc.registerTool({
            name: 'get_news',
            description: 'Fetch the latest football news articles and match reports.',
            inputSchema: {
                type: 'object',
                properties: {
                    limit: {
                        type: 'integer',
                        description: 'Number of articles to return (default: 10)'
                    }
                }
            },
            execute: async function(params) {
                var limit = params.limit || 10;
                var resp = await fetch(basePath + '/api?action=news&limit=' + limit);
                return await resp.json();
            }
        });

        // Tool 4: Navigate to a page
        mc.registerTool({
            name: 'navigate',
            description: 'Navigate to a page on the Hayya Shoot website. Available pages: home, news, standings, free-api, app, about, contact, privacy.',
            inputSchema: {
                type: 'object',
                properties: {
                    page: {
                        type: 'string',
                        description: 'Page name to navigate to',
                        enum: ['home', 'news', 'standings', 'free-api', 'app', 'about', 'contact', 'privacy']
                    }
                },
                required: ['page']
            },
            execute: async function(params) {
                window.location.href = basePath + '/' + params.page;
                return { navigated: true, page: params.page };
            }
        });

        // Tool 5: Get match details
        mc.registerTool({
            name: 'get_match_details',
            description: 'Get detailed information about a specific football match including lineups, statistics, and events.',
            inputSchema: {
                type: 'object',
                properties: {
                    match_id: {
                        type: 'string',
                        description: 'The match identifier (numeric ID)'
                    }
                },
                required: ['match_id']
            },
            execute: async function(params) {
                var resp = await fetch(basePath + '/api?action=match&id=' + encodeURIComponent(params.match_id) + '&include_statistics=1&include_previous_meetings=1');
                return await resp.json();
            }
        });
    })();
    </script>
</footer>
</footer>

<!-- Logout/Session Expired Modal -->
<div id="logout-modal" class="modal-overlay" style="display: none;">
    <div class="modal-content centered-modal">
        <div class="modal-icon warning">
            <i class="fa-solid fa-right-from-bracket"></i>
        </div>
        <h3 id="logout-modal-title">تم تسجيل الخروج</h3>
        <p id="logout-modal-msg">لقد تم تسجيل خروجك بنجاح.</p>
        <button class="save-btn" onclick="closeLogoutModal()">
            حسناً
        </button>
    </div>
</div>

<style>
/* Centered Modal Styles */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(5px);
    z-index: 10000;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}

.modal-overlay.active {
    opacity: 1;
    visibility: visible;
}

.centered-modal {
    background: var(--card-bg, #1e293b);
    padding: 2.5rem;
    border-radius: 16px;
    text-align: center;
    max-width: 400px;
    width: 90%;
    transform: translateY(20px);
    transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.modal-overlay.active .centered-modal {
    transform: translateY(0);
}

.modal-icon.warning {
    width: 70px;
    height: 70px;
    background: rgba(245, 158, 11, 0.1);
    color: #f59e0b;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    margin: 0 auto 1.5rem;
}

.centered-modal h3 {
    margin-bottom: 0.5rem;
    color: var(--text-primary, #fff);
    font-size: 1.5rem;
}

.centered-modal p {
    color: var(--text-secondary, #94a3b8);
    margin-bottom: 2rem;
    line-height: 1.6;
}

.save-btn {
    background: var(--yssColor);
    color: var(--bg-color);
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    font-size: 16px;
    font-weight: bold;
    font-family: var(--font-family);
    cursor: pointer;
    transition: all 0.3s ease;
    width: 100%;
}

.save-btn:hover {
    background: var(--primary-color);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}
</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const msg = urlParams.get('msg');
        
        if (msg === 'logged_out' || msg === 'session_expired') {
            const modal = document.getElementById('logout-modal');
            const title = document.getElementById('logout-modal-title');
            const message = document.getElementById('logout-modal-msg');
            
            if (modal) {
                if (msg === 'session_expired') {
                    title.textContent = 'انتهت الجلسة';
                    message.textContent = 'لقد انتهت جلسة تسجيل الدخول الخاصة بك بسبب عدم النشاط. الرجاء تسجيل الدخول مرة أخرى.';
                } else {
                    title.textContent = 'تم تسجيل الخروج';
                    message.textContent = 'تم تسجيل خروجك من حسابك بنجاح. نراك قريباً!';
                }
                
                modal.style.display = 'flex';
                // Trigger animation
                setTimeout(() => modal.classList.add('active'), 10);
                
                // Clean URL
                if (window.history.replaceState) {
                    const url = window.location.protocol + "//" + window.location.host + window.location.pathname;
                    window.history.replaceState({path: url}, '', url);
                }
            }
        }
    });

    function closeLogoutModal() {
        const modal = document.getElementById('logout-modal');
        modal.classList.remove('active');
        setTimeout(() => {
            modal.style.display = 'none';
        }, 300);
    }
</script>
