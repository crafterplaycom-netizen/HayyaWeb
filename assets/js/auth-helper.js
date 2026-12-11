// Theme Initialization (Run immediately to prevent flicker)
(function () {
    // We will handle the force-dark logic after USER object is available 
    // but initially set to dark to avoid flicker as requested.
    document.documentElement.setAttribute('data-theme', 'dark');
})();

document.addEventListener('DOMContentLoaded', () => {
    // Basic Fallback for User Object
    if (!window.USER) {
        window.USER = { loggedIn: false, role: 'guest' };
    }

    // Force Dark Mode for ordinary users and guests
    const canSwitchTheme = (window.USER.role === 'admin' || window.USER.role === 'premium');
    if (!canSwitchTheme) {
        document.documentElement.setAttribute('data-theme', 'dark');
        localStorage.setItem('theme', 'dark');
    } else {
        // Only then we honor the saved preference for privileged users
        const savedTheme = localStorage.getItem('theme') || 'dark';
        document.documentElement.setAttribute('data-theme', savedTheme);
    }

    const headerActions = document.querySelector('.header-actions');
    if (!headerActions) return;

    const currentTheme = document.documentElement.getAttribute('data-theme') || 'dark';
    const initials = (window.USER.loggedIn && window.USER.username)
        ? window.USER.username.substring(0, 2).toUpperCase()
        : '<i class="fa-solid fa-user-gear"></i>';

    const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone || 'Africa/Casablanca';

    let adminItem = '';
    if (window.USER.loggedIn && window.USER.role === 'admin') {
        adminItem = `
            <hr>
            <a href="dashboard" class="dropdown-item">لوحة التحكم</a>
        `;
    }

    if (!window.USER.loggedIn) {
        // Guest View: Show Login button + Settings Gear
        const guestHtml = `
            <div class="guest-actions-group">
                <a href="login" class="header-login-btn desktop-only">دخول</a>
                <div class="user-dropdown-wrapper">
                    <button class="action-btn settings-trigger-btn" id="user-menu-trigger" title="الإعدادات">
                        <i class="fa-solid fa-gear"></i>
                    </button>
                    <div class="user-dropdown-menu" id="user-dropdown">
                        <div class="mobile-only">
                            <a href="login" class="dropdown-item">
                                <i class="fa-solid fa-right-to-bracket"></i>
                                <span>تسجيل الدخول</span>
                            </a>
                            <hr>
                        </div>
                        <div class="menu-category">
                            <span class="category-header">اللغة</span>
                            <div class="menu-item-row">
                                <span>اللغة</span>
                                <span class="item-meta">العربية</span>
                            </div>
                        </div>
                        
                        ${(typeof TimezoneManager !== 'undefined') ? `
                        <hr>
                        <div class="menu-category">
                            <span class="category-header">التوقيت</span>
                            <div class="timezone-selector-container">
                                <div class="menu-item-row clickable" id="timezone-main-row">
                                    <span>المنطقة الزمنية</span>
                                    <span class="item-meta" id="current-zone-label">
                                        ${TimezoneManager.options[TimezoneManager.getSelectedKey()]?.label || 'تلقائي'}
                                        <i class="fa-solid fa-chevron-down" style="font-size: 10px; margin-right: 5px;"></i>
                                    </span>
                                </div>
                                <div class="timezone-options-list" id="timezone-options">
                                    ${Object.entries(TimezoneManager.options).map(([key, opt]) => `
                                        <div class="tz-option ${TimezoneManager.getSelectedKey() === key ? 'active' : ''}" data-tz="${key}">
                                            ${opt.label}
                                            ${TimezoneManager.getSelectedKey() === key ? '<i class="fa-solid fa-check"></i>' : ''}
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                        </div>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;
        headerActions.innerHTML = guestHtml;
    } else {
        // Logic to generate settings content (reusable)
        const canSwitchTheme = (window.USER.role === 'admin' || window.USER.role === 'premium');

        const settingsContent = `
            ${canSwitchTheme ? `
            <div class="menu-category">
                <span class="category-header">المظهر</span>
                <div class="menu-item-row">
                    <span>الوضع الليلي</span>
                    <label class="switch">
                        <input type="checkbox" id="theme-switch" ${currentTheme === 'dark' ? 'checked' : ''}>
                        <span class="slider"></span>
                    </label>
                </div>
            </div>
            <hr>
            ` : ''}

            <div class="menu-category">
                <span class="category-header">اللغة</span>
                <div class="menu-item-row">
                    <span>اللغة</span>
                    <span class="item-meta">العربية</span>
                </div>
            </div>

            ${(typeof TimezoneManager !== 'undefined') ? `
            <hr>
            <div class="menu-category">
                <span class="category-header">التوقيت</span>
                <div class="timezone-selector-container">
                    <div class="menu-item-row clickable" id="timezone-main-row">
                        <span>المنطقة الزمنية</span>
                        <span class="item-meta" id="current-zone-label">
                            ${TimezoneManager.options[TimezoneManager.getSelectedKey()]?.label || 'تلقائي'}
                            <i class="fa-solid fa-chevron-down" style="font-size: 10px; margin-right: 5px;"></i>
                        </span>
                    </div>
                    <div class="timezone-options-list" id="timezone-options">
                        ${Object.entries(TimezoneManager.options).map(([key, opt]) => `
                            <div class="tz-option ${TimezoneManager.getSelectedKey() === key ? 'active' : ''}" data-tz="${key}">
                                ${opt.label}
                                ${TimezoneManager.getSelectedKey() === key ? '<i class="fa-solid fa-check"></i>' : ''}
                            </div>
                        `).join('')}
                    </div>
                </div>
            </div>
            ` : ''}
        `;

        // Logged In View: Split Dropdowns
        const dropdownHtml = `
            <div class="user-dropdown-wrapper">
                <button class="header-login-btn" id="user-menu-trigger" style="height: 44px; gap: 10px; padding: 0 20px; background: var(--primary-color); color: #0e1019; border: none; border-radius: 50px; font-weight: 800; cursor: pointer; display: flex; align-items: center;">
                    <span style="font-size: 14px; max-width: 100px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${window.USER.username}</span>
                    <i class="fa-regular fa-user" style="font-size: 18px;"></i>
                </button>
                <div class="user-dropdown-menu" id="user-dropdown">
                    <div class="dropdown-header">
                        <div class="header-user-info">
                            <div class="header-avatar">${initials}</div>
                            <strong>${window.USER.username}</strong>
                        </div>
                        <span class="user-role-tag ${window.USER.role === 'admin' ? 'is-admin' : (window.USER.role === 'premium' ? 'is-premium' : '')}">
                            ${window.USER.role === 'admin' ? 'مدير' : (window.USER.role === 'premium' ? 'فريد' : 'مشجع')}
                        </span>
                    </div>
                    <hr>

                    <!-- Mobile Only Settings -->
                    <div class="mobile-only-settings">
                        ${settingsContent.replace('id="theme-switch"', 'id="theme-switch-mobile"').replace('id="timezone-main-row"', 'id="timezone-main-row-mobile"').replace('id="timezone-options"', 'id="timezone-options-mobile"')}
                        <hr>
                    </div>

                    ${adminItem}
                    <a href="logout" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> تسجيل الخروج</a>
                </div>
            </div>

            <div class="settings-dropdown-wrapper">
                <button class="action-btn settings-trigger-btn" id="settings-menu-trigger" title="الإعدادات">
                    <i class="fa-solid fa-gear"></i>
                </button>
                <div class="user-dropdown-menu" id="settings-dropdown">
                     ${settingsContent}
                </div>
            </div>
        `;
        headerActions.innerHTML = dropdownHtml;
    }

    // Elements
    const trigger = document.getElementById('user-menu-trigger');
    const dropdown = document.getElementById('user-dropdown');

    // Settings Elements
    const settingsTrigger = document.getElementById('settings-menu-trigger');
    const settingsDropdown = document.getElementById('settings-dropdown');

    const moreTrigger = document.getElementById('more-menu-trigger');
    const moreDropdown = document.getElementById('more-dropdown');

    // Helper for Timezone Logic reuse
    const setupTimezoneLogic = (mainRowId, optionsListId) => {
        const mainRow = document.getElementById(mainRowId);
        const optionsList = document.getElementById(optionsListId);
        if (mainRow && optionsList) {
            mainRow.addEventListener('click', (e) => {
                e.preventDefault(); e.stopPropagation();
                optionsList.classList.toggle('active');
            });
            optionsList.querySelectorAll('.tz-option').forEach(opt => {
                opt.addEventListener('click', (e) => {
                    e.preventDefault(); e.stopPropagation();
                    const key = opt.dataset.tz;
                    TimezoneManager.setTimezone(key);
                    const allLists = document.querySelectorAll('.timezone-options-list');
                    allLists.forEach(list => {
                        list.querySelectorAll('.tz-option').forEach(x => x.classList.remove('active'));
                        const match = list.querySelector(`.tz-option[data-tz="${key}"]`);
                        if (match) match.classList.add('active');
                        list.classList.remove('active');
                    });
                    if (dropdown) dropdown.classList.remove('active');
                    if (settingsDropdown) settingsDropdown.classList.remove('active');
                });
            });
        }
    };

    // User Dropdown Toggling
    if (trigger && dropdown) {
        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            if (moreDropdown) moreDropdown.classList.remove('active');
            if (settingsDropdown) settingsDropdown.classList.remove('active');
            dropdown.classList.toggle('active');
            document.querySelectorAll('.timezone-options-list').forEach(l => l.classList.remove('active'));
        });
    }

    // Settings Dropdown Toggling
    if (settingsTrigger && settingsDropdown) {
        settingsTrigger.addEventListener('click', (e) => {
            e.stopPropagation();
            if (moreDropdown) moreDropdown.classList.remove('active');
            if (dropdown) dropdown.classList.remove('active');
            settingsDropdown.classList.toggle('active');
            document.querySelectorAll('.timezone-options-list').forEach(l => l.classList.remove('active'));
        });
    }

    // Global toggle function
    window.toggleUserMenu = function (e) {
        if (e) e.stopPropagation();
        if (dropdown) {
            if (moreDropdown) moreDropdown.classList.remove('active');
            if (settingsDropdown) settingsDropdown.classList.remove('active');
            dropdown.classList.toggle('active');
        }
    };

    // Initialize Timezone Logic for both menus
    setupTimezoneLogic('timezone-main-row', 'timezone-options');
    setupTimezoneLogic('timezone-main-row-mobile', 'timezone-options-mobile');

    // More Dropdown Toggling
    if (moreTrigger && moreDropdown) {
        moreTrigger.addEventListener('click', (e) => {
            e.stopPropagation();
            if (dropdown) dropdown.classList.remove('active');
            if (settingsDropdown) settingsDropdown.classList.remove('active');
            moreDropdown.classList.toggle('active');
        });
    }

    // Close on click outside
    document.addEventListener('click', () => {
        if (dropdown && dropdown.classList.contains('active')) {
            dropdown.classList.remove('active');
        }
        if (settingsDropdown) settingsDropdown.classList.remove('active');
        if (moreDropdown) moreDropdown.classList.remove('active');
        document.querySelectorAll('.timezone-options-list').forEach(l => l.classList.remove('active'));
    });

    // Theme Switch Logic (Handle both switches)
    const handleThemeSwitch = (id) => {
        const sw = document.getElementById(id);
        if (sw) {
            sw.addEventListener('change', () => {
                const newTheme = sw.checked ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', newTheme);
                localStorage.setItem('theme', newTheme);
                // Sync other switches
                const otherSw = document.getElementById(id === 'theme-switch' ? 'theme-switch-mobile' : 'theme-switch');
                if (otherSw) otherSw.checked = sw.checked;
                window.dispatchEvent(new Event('themeChanged'));
            });
        }
    };
    handleThemeSwitch('theme-switch');
    handleThemeSwitch('theme-switch-mobile');
});

// Listener for timezone changes to update labels dynamically if menu is open
window.addEventListener('timezoneChanged', () => {
    // Optional: Fetch or Re-render part of the UI. For now, we often rely on page re-fetching.
    // However, for SPA-like feel, we can just reload the matches.
    if (typeof fetchMatches === 'function' && typeof formatDate === 'function' && typeof currentDate !== 'undefined') {
        fetchMatches(formatDate(currentDate));
    }
    // Update label manually without full re-render
    const label = document.getElementById('current-zone-label');
    if (label) {
        const key = TimezoneManager.getSelectedKey();
        label.innerHTML = `${TimezoneManager.options[key].label} <i class="fa-solid fa-chevron-down" style="font-size: 10px; margin-right: 5px;"></i>`;
    }
});

// Styles for components unique to this script
const style = document.createElement('style');
style.innerHTML = `
    .user-dropdown-wrapper, .settings-dropdown-wrapper { position: relative; display: inline-block; }
    .mobile-only-settings { display: none; }
    .mobile-only { display: none; }
    @media (max-width: 768px) {
        .mobile-only-settings, .mobile-only { display: block; }
        .desktop-only { display: none !important; }
        /* Only hide the desktop settings gear if it's redundant on mobile, 
           but we'll keep it visible if the user prefers it there. */
        .settings-dropdown-wrapper { display: inline-block; }
    }
`;
document.head.appendChild(style);
