<?php
session_start();
header('Content-Type: application/javascript');
require_once 'db.php';

$api_key = '';
$api_url = '';
$img_base_url = ''; // Default

if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM api_settings");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        $api_key = $settings['api_key'] ?? '';
        $api_url = $settings['api_url'] ?? '';
        $site_logo_val = $settings['site_logo'] ?? 'logo-font.png';
        $site_logo = (strpos($site_logo_val, '/') !== false) ? $site_logo_val : 'assets/images/' . $site_logo_val;
        $app_name = $settings['app_name_ar'] ?? 'هيا شوت';
        
        // Fetch Ads Settings
        $ads_stmt = $pdo->query("SELECT placement, code, status FROM ads");
        $ads = $ads_stmt->fetchAll(PDO::FETCH_ASSOC);
        $ads_config = [];
        foreach ($ads as $ad) {
            $ads_config[$ad['placement']] = [
                'code' => $ad['code'],
                'status' => (int)$ad['status']
            ];
        }

    } catch (PDOException $e) {
        echo "// Database Error: " . str_replace("\n", " ", $e->getMessage()) . "\n";
    }
}

// User Session Data
$user_data = [
    'loggedIn' => isset($_SESSION['user_id']),
    'user_id' => $_SESSION['user_id'] ?? null,
    'username' => $_SESSION['username'] ?? '',
    'role' => $_SESSION['role'] ?? 'user'
];
?>
<?php $base_path = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'); ?>
window.API_PROXY = '<?php echo $base_path; ?>/api';
window.SITE_LOGO = '<?php echo $base_path; ?>/<?php echo addslashes($site_logo ?? 'assets/images/logo-font.png'); ?>';
window.APP_NAME = '<?php echo addslashes($app_name ?? 'هيا شوت'); ?>';
window.ADS_CONFIG = <?php echo json_encode($ads_config ?? []); ?>;
window.USER = <?php echo json_encode($user_data); ?>;

// Global Date Formatter (YYYY-MM-DD)
window.formatDate = function(date) {
    if (!date) return '';
    const d = new Date(date);
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
};

// Global ID Obfuscation Helper (matches PHP encrypt_match_id)
window.encryptMatchId = function(id) {
    if (!id) return '';
    try {
        var raw = id + "mx" + (parseInt(id) * 31);
        return btoa(raw).replace(/\+/g, '-').replace(/\//g, '_').replace(/=/g, '');
    } catch(e) { return id; }
};

window.decryptMatchId = function(hash) {
    if (!hash) return null;
    if (/^\d+$/.test(hash)) return parseInt(hash);
    try {
        var fixedHash = hash.replace(/-/g, '+').replace(/_/g, '/');
        while (fixedHash.length % 4) fixedHash += '=';
        var decoded = atob(fixedHash);
        var parts = decoded.split("mx");
        return parts[0] && !isNaN(parts[0]) ? parseInt(parts[0]) : null;
    } catch(e) { return null; }
};

window.generateMatchSlug = function(match) {
    if (!match) return '';
    
    // Arabic to Latin transliteration helper
    const transliterate = (text) => {
        if (!text) return '';
        const map = {
            'أ': 'a', 'إ': 'i', 'آ': 'a', 'ا': 'a', 'ب': 'b', 'ت': 't', 'ث': 'th', 'ج': 'j', 'ح': 'h', 'خ': 'kh', 'د': 'd', 'ذ': 'dh', 'ر': 'r', 'ز': 'z', 'س': 's', 'ش': 'sh', 'ص': 's', 'ض': 'd', 'ط': 't', 'ظ': 'z', 'ع': 'a', 'غ': 'gh', 'ف': 'f', 'ق': 'q', 'ك': 'k', 'ل': 'l', 'م': 'm', 'ن': 'n', 'ه': 'h', 'و': 'w', 'ي': 'y', 'ة': 't', 'ى': 'a', 'ئ': 'e', 'ؤ': 'o', 'ء': 'e'
        };
        return text.split('').map(char => map[char] || char).join('');
    };

    const slugify = (text) => {
        if (!text) return '';
        
        // Transliterate Arabic characters FIRST
        let processed = transliterate(text.toString());
        
        return processed
            .toLowerCase()
            .trim()
            .replace(/\s+/g, '-')           // Replace spaces with -
            .replace(/[^\w\-]+/g, '')       // Remove all non-word chars
            .replace(/\-\-+/g, '-')         // Replace multiple - with single -
            .replace(/^-+/, '')             // Trim - from start of text
            .replace(/-+$/, '');            // Trim - from end of text
    };

    // Try multiple fields for English names first, then fall back to transliterated Arabic
    // Priority: Explicit English -> Local English -> Generic Team Field -> Home/Away fallback
    const homeField = match.home_team_en || match.localTeamName || match.home_name_en || match.team_home_name_en || match.home_team || 'home';
    const awayField = match.away_team_en || match.visitorTeamName || match.away_name_en || match.team_away_name_en || match.away_team || 'away';

    let home = slugify(homeField);
    let away = slugify(awayField);
    
    // Last resort fallbacks if slugify returned empty
    if (!home) home = 'home';
    if (!away) away = 'away';
    
    let dateStr = '';
    // Use match_date if available (usually YYYY-MM-DD)
    const rawDate = match.match_date || (typeof window.formatDate === 'function' && typeof window.currentDate !== 'undefined' ? window.formatDate(window.currentDate) : '');
    
    if (rawDate && rawDate.includes('-')) {
        const parts = rawDate.split('-');
        if (parts.length === 3) {
            // Check if it's YYYY-MM-DD or DD-MM-YYYY
            if (parts[0].length === 4) {
                 dateStr = `${parts[2]}-${parts[1]}-${parts[0]}`; // Convert YYYY-MM-DD to DD-MM-YYYY
            } else {
                 dateStr = rawDate; // Already DD-MM-YYYY?
            }
        }
    }

    return `live-${home}-vs-${away}${dateStr ? '-' + dateStr : ''}`;
};

window.generateNewsSlug = function(news) {
    if (!news) return '';
    
    // Arabic to Latin transliteration helper
    const transliterate = (text) => {
        if (!text) return '';
        const map = {
            'أ': 'a', 'إ': 'i', 'آ': 'a', 'ا': 'a', 'ب': 'b', 'ت': 't', 'ث': 'th', 'ج': 'j', 'ح': 'h', 'خ': 'kh', 'د': 'd', 'ذ': 'dh', 'ر': 'r', 'ز': 'z', 'س': 's', 'ش': 'sh', 'ص': 's', 'ض': 'd', 'ط': 't', 'ظ': 'z', 'ع': 'a', 'غ': 'gh', 'ف': 'f', 'ق': 'q', 'ك': 'k', 'ل': 'l', 'م': 'm', 'ن': 'n', 'ه': 'h', 'و': 'w', 'ي': 'y', 'ة': 't', 'ى': 'a', 'ئ': 'e', 'ؤ': 'o', 'ء': 'e'
        };
        return text.split('').map(char => map[char] || char).join('');
    };

    const slugify = (text) => {
        if (!text) return '';
        let processed = transliterate(text.toString());
        return processed
            .toLowerCase()
            .trim()
            .replace(/\s+/g, '-')
            .replace(/[^\w\-]+/g, '')
            .replace(/\-\-+/g, '-')
            .replace(/^-+/, '')
            .replace(/-+$/, '');
    };

    const titleSlug = slugify(news.title || 'news');
    const siteSlug = slugify(window.APP_NAME || 'hayya-shoot');
    
    // Format: news-title-slug-site-name
    return `news-${titleSlug}-${siteSlug}`;
};

window.generateLeagueSlug = function(league) {
    if (!league) return '';
    
    // Arabic to Latin transliteration helper
    const transliterate = (text) => {
        if (!text) return '';
        const map = {
            'أ': 'a', 'إ': 'i', 'آ': 'a', 'ا': 'a', 'ب': 'b', 'ت': 't', 'ث': 'th', 'ج': 'j', 'ح': 'h', 'خ': 'kh', 'د': 'd', 'ذ': 'dh', 'ر': 'r', 'ز': 'z', 'س': 's', 'ش': 'sh', 'ص': 's', 'ض': 'd', 'ط': 't', 'ظ': 'z', 'ع': 'a', 'غ': 'gh', 'ف': 'f', 'ق': 'q', 'ك': 'k', 'ل': 'l', 'م': 'm', 'ن': 'n', 'ه': 'h', 'و': 'w', 'ي': 'y', 'ة': 't', 'ى': 'a', 'ئ': 'e', 'ؤ': 'o', 'ء': 'e'
        };
        return text.split('').map(char => map[char] || char).join('');
    };

    const slugify = (text) => {
        if (!text) return '';
        let processed = transliterate(text.toString());
        return processed
            .toLowerCase()
            .trim()
            .replace(/\s+/g, '-')
            .replace(/[^\w\-]+/g, '')
            .replace(/\-\-+/g, '-')
            .replace(/^-+/, '')
            .replace(/-+$/, '');
    };

    const leagueName = league.league_name_en || league.league_name || league.league_name_ar || 'league';
    const leagueSlug = slugify(leagueName);
    const siteSlug = slugify(window.APP_NAME || 'hayya-shoot');
    
    // Format: standings-league-name-site-name
    return `standings-${leagueSlug}-${siteSlug}`;
};

window.encryptNewsId = function(id) {
    if (!id) return '';
    try {
        var raw = id + "nx" + (parseInt(id) * 27);
        return btoa(raw).replace(/\+/g, '-').replace(/\//g, '_').replace(/=/g, '');
    } catch(e) { return id; }
};

window.decryptNewsId = function(hash) {
    if (!hash) return null;
    if (/^\d+$/.test(hash)) return parseInt(hash);
    try {
        var fixedHash = hash.replace(/-/g, '+').replace(/_/g, '/');
        while (fixedHash.length % 4) fixedHash += '=';
        var decoded = atob(fixedHash);
        var parts = decoded.split("nx");
        return parts[0] && !isNaN(parts[0]) ? parseInt(parts[0]) : null;
    } catch(e) { return null; }
};

// Ad Helper Function
window.renderAds = function() {
    if (!window.ADS_CONFIG) return;
    
    // Disable ads for Admins and Premium Users
    if (window.USER && (window.USER.role === 'admin' || window.USER.role === 'premium')) {
        return;
    }
    
    // Helper to toggle visibility of the closest widget container
    const toggleWidget = (container, show) => {
        const widget = container.closest('.ads-widget, .sidebar-widget, .ad-placeholder, .article-ad-wrapper, .header-ad-wrapper');
        if (widget) {
            widget.style.display = show ? 'block' : 'none';
        } else {
            container.style.display = show ? 'block' : 'none';
        }
    };

    // Footer Ads (Floating)
    const footerAdElements = document.querySelectorAll('.footer-ad-container');
    if (window.ADS_CONFIG.footer && window.ADS_CONFIG.footer.status === 1) {
        // Create floating container if it doesn't exist
        let floatingAd = document.getElementById('floating-footer-ad');
        if (!floatingAd) {
            floatingAd = document.createElement('div');
            floatingAd.id = 'floating-footer-ad';
            
            // Use CSS variables if available, otherwise fallbacks
            const bg = getComputedStyle(document.body).getPropertyValue('--card-bg') || '#191D2D';
            const borderColor = 'rgba(255,255,255,0.1)';
            const shadow = '0 -5px 20px rgba(0,0,0,0.3)';
            
            floatingAd.style.cssText = `
                position: fixed;
                bottom: 0;
                left: 50%;
                transform: translateX(-50%);
                z-index: 9999;
                background: ${bg};
                width: 100%;
                max-width: 900px; /* Limit width */
                padding: 10px;
                border: 1px solid ${borderColor};
                border-bottom: none;
                border-radius: 12px 12px 0 0; /* Rounded top corners */
                box-shadow: ${shadow};
                transition: transform 0.4s cubic-bezier(0.33, 1, 0.68, 1);
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
            `;

            // Toggle Tab Button
            const toggleBtn = document.createElement('button');
            toggleBtn.id = 'ad-toggle-btn';
            const btnBg = getComputedStyle(document.body).getPropertyValue('--bg-color') || '#0e1019';
            
            // Calculate brighter border for visibility
            toggleBtn.style.cssText = `
                position: absolute;
                top: -30px; /* Height of the tab */
                left: 50%;
                transform: translateX(-50%);
                width: 60px;
                height: 30px;
                background: ${bg};
                border: 1px solid ${borderColor};
                border-bottom: none;
                border-radius: 8px 8px 0 0;
                cursor: pointer;
                color: var(--text-muted, #9ca3af);
                display: flex;
                align-items: center;
                justify-content: center;
                box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
                z-index: 10000;
                transition: color 0.2s;
            `;
            
            // Icon
            const icon = document.createElement('i');
            icon.className = 'fa-solid fa-chevron-down';
            icon.style.fontSize = '14px';
            toggleBtn.appendChild(icon);
            
            toggleBtn.onmouseover = () => icon.style.color = 'var(--accent-blue, #39DBBF)';
            toggleBtn.onmouseout = () => icon.style.color = 'var(--text-muted, #9ca3af)';

            // Toggle Logic
            let isCollapsed = false;
            // Get height of ad content to know how much to slide down
            // But we don't know height yet. Use translateY(100%) which means full height of element.
            // Since button is absolute top: -30px, shifting element down by 100% puts top edge at viewport bottom.
            // Button will be 30px above bottom.
            
            toggleBtn.onclick = () => {
                isCollapsed = !isCollapsed;
                if (isCollapsed) {
                    // Hide
                    floatingAd.style.transform = 'translateX(-50%) translateY(100%)';
                    icon.className = 'fa-solid fa-chevron-up';
                } else {
                    // Show
                    floatingAd.style.transform = 'translateX(-50%) translateY(0)';
                    icon.className = 'fa-solid fa-chevron-down';
                }
            };
            
            floatingAd.appendChild(toggleBtn);
            
            const adContent = document.createElement('div');
            adContent.className = 'footer-ad-container';
            adContent.style.width = '100%';
            adContent.style.display = 'flex';
            adContent.style.justifyContent = 'center';
            adContent.style.alignItems = 'center';
            adContent.style.minHeight = '50px';
            
            floatingAd.appendChild(adContent);
            
            document.body.appendChild(floatingAd);
        }
        
        const adContainers = document.querySelectorAll('.footer-ad-container');
        adContainers.forEach(container => {
            container.innerHTML = window.ADS_CONFIG.footer.code;
        });
        floatingAd.style.display = 'flex';
    } else {
        const floatingAd = document.getElementById('floating-footer-ad');
        if (floatingAd) floatingAd.style.display = 'none';
    }

    // Sidebar Ads
    const sidebarAdContainers = document.querySelectorAll('.sidebar-ad-container');
    if (window.ADS_CONFIG.sidebar && window.ADS_CONFIG.sidebar.status === 1) {
        sidebarAdContainers.forEach(container => {
            container.innerHTML = window.ADS_CONFIG.sidebar.code;
            toggleWidget(container, true);
        });
    } else {
        sidebarAdContainers.forEach(container => toggleWidget(container, false));
    }

    // Article Ads
    const articleAdContainers = document.querySelectorAll('.article-ad-container');
    if (window.ADS_CONFIG.article && window.ADS_CONFIG.article.status === 1) {
        articleAdContainers.forEach(container => {
            container.innerHTML = window.ADS_CONFIG.article.code;
            toggleWidget(container, true);
        });
    } else {
        articleAdContainers.forEach(container => toggleWidget(container, false));
    }

    // Head Script Injection (e.g., AdSense)
    if (window.ADS_CONFIG.head_script && window.ADS_CONFIG.head_script.status === 1 && window.ADS_CONFIG.head_script.code) {
        if (!document.getElementById('ads-head-script')) {
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = window.ADS_CONFIG.head_script.code;
            
            Array.from(tempDiv.children).forEach(node => {
                if (node.tagName === 'SCRIPT') {
                    const script = document.createElement('script');
                    // Copy all attributes
                    Array.from(node.attributes).forEach(attr => script.setAttribute(attr.name, attr.value));
                    script.innerHTML = node.innerHTML;
                    script.id = 'ads-head-script';
                    document.head.appendChild(script);
                } else {
                    document.head.appendChild(node.cloneNode(true));
                }
            });
        }
    }

    // Popup Ad (On Return)
    if (window.ADS_CONFIG.popup && window.ADS_CONFIG.popup.status === 1) {
        let hasLeft = false;
        
        window.addEventListener('blur', () => {
            hasLeft = true;
        });

        window.addEventListener('focus', () => {
            if (hasLeft) {
                showPopupAd();
                hasLeft = false;
            }
        });

        function showPopupAd() {
            if (document.getElementById('interstitial-popup-ad')) return;

            const overlay = document.createElement('div');
            overlay.id = 'interstitial-popup-ad';
            overlay.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.7);
                backdrop-filter: blur(8px);
                -webkit-backdrop-filter: blur(8px);
                z-index: 10000;
                display: flex;
                align-items: center;
                justify-content: center;
                animation: fadeIn 0.3s ease;
            `;

            const content = document.createElement('div');
            // Use CSS variables for theme consistency
            const bg = getComputedStyle(document.body).getPropertyValue('--card-bg') || '#1a1a1a';
            const borderColor = 'rgba(255,255,255,0.1)';
            const textMuted = 'var(--text-muted, #9ca3af)';
            
            content.style.cssText = `
                position: relative;
                background: ${bg};
                border-radius: 16px;
                max-width: 90%;
                max-height: 90%;
                box-shadow: 0 20px 50px rgba(0,0,0,0.5);
                border: 1px solid ${borderColor};
                display: flex;
                flex-direction: column;
                overflow: hidden;
                width: auto;
                min-width: 300px;
            `;

            // Card Header
            const header = document.createElement('div');
            header.style.cssText = `
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 12px 20px;
                border-bottom: 1px solid ${borderColor};
                background: rgba(0,0,0,0.2);
            `;

            // Title "إعلان"
            const title = document.createElement('span');
            title.textContent = 'إعلان';
            title.style.cssText = `
                font-weight: 600;
                color: ${textMuted};
                font-size: 0.9rem;
            `;
            
            // Close Button
            const closeBtn = document.createElement('button');
            closeBtn.innerHTML = '<i class="fa-solid fa-xmark"></i>';
            if (!document.querySelector('link[href*="font-awesome"]')) {
                 closeBtn.innerHTML = '&times;';
            }
            
            closeBtn.style.cssText = `
                background: transparent;
                color: var(--text-primary, #fff);
                border: none;
                width: 30px;
                height: 30px;
                border-radius: 50%;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 16px;
                transition: background 0.2s;
            `;
            
            closeBtn.onmouseover = () => closeBtn.style.background = 'rgba(255,255,255,0.1)';
            closeBtn.onmouseout = () => closeBtn.style.background = 'transparent';
            
            closeBtn.onclick = () => {
                overlay.style.opacity = '0';
                setTimeout(() => overlay.remove(), 300);
            };

            header.appendChild(title);
            header.appendChild(closeBtn);
            content.appendChild(header);

            // Ad Body
            const adBody = document.createElement('div');
            adBody.style.cssText = `
                padding: 20px;
                display: flex;
                justify-content: center;
                align-items: center;
                background: rgba(0,0,0,0.1); /* Slight contrast for content area */
            `;
            adBody.innerHTML = window.ADS_CONFIG.popup.code;

            content.appendChild(adBody);
            overlay.appendChild(content);
            document.body.appendChild(overlay);
        }
    }
};

// Add fade animation if not exists
if (!document.getElementById('ad-animations')) {
    const style = document.createElement('style');
    style.id = 'ad-animations';
    style.innerHTML = `
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
    `;
    document.head.appendChild(style);
}

document.addEventListener('DOMContentLoaded', renderAds);
