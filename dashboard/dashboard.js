document.addEventListener('DOMContentLoaded', () => {
    // API Config should be available from api-config.php
    const API_PROXY = window.API_PROXY || '../api_proxy.php';
    const IMG_BASE_URL = window.IMG_BASE_URL;

    // Elements
    const leaguesCountEl = document.getElementById('leagues-count');
    const usersCountEl = document.getElementById('users-count');
    const newsCountEl = document.getElementById('news-count');
    const onlineCountEl = document.getElementById('online-count');
    const matchesCountEl = document.getElementById('matches-count');
    const liveMatchesCountEl = document.getElementById('live-matches-count');

    const matchesTableBody = document.querySelector('.matches-table tbody');

    // Dates
    // Use local date to avoid timezone issues
    const today = new Date().toLocaleDateString('en-CA'); // YYYY-MM-DD

    // Initialize
    fetchAllData();

    function fetchAllData() {
        fetchGeneralCounts();
        fetchMatchesData();
        fetchSystemStatus();
    }

    async function fetchSystemStatus() {
        try {
            const response = await fetch('dashboard_status.php');
            const data = await response.json();

            // 1. DB Status
            const dbBadge = document.getElementById('db-status-badge');
            if (data.db_status === 'connected') {
                dbBadge.textContent = 'متصل';
                dbBadge.className = 'status-badge success';
            } else {
                dbBadge.textContent = 'منفصل';
                dbBadge.className = 'status-badge neutral'; // or danger
                dbBadge.style.backgroundColor = 'rgba(239, 68, 68, 0.1)';
                dbBadge.style.color = 'var(--accent-red)';
            }

            // 2. API Status & Latency
            const apiBadge = document.getElementById('api-status-badge');
            if (data.api_status === 'connected') {
                const ms = data.api_latency;
                apiBadge.textContent = `${ms} ms`;

                // Color coding based on latency
                if (ms < 200) {
                    apiBadge.className = 'status-badge success';
                } else if (ms < 800) {
                    apiBadge.className = 'status-badge warning';
                } else {
                    apiBadge.className = 'status-badge neutral';
                    apiBadge.style.color = 'var(--accent-red)';
                }
            } else if (data.api_status === 'not_configured') {
                apiBadge.textContent = 'غير مضبوط';
                apiBadge.className = 'status-badge neutral';
            } else {
                // 'error', 'offline', or anything else
                apiBadge.textContent = 'خطأ';
                apiBadge.className = 'status-badge neutral';
                apiBadge.style.color = 'var(--accent-red)';
            }

            // 3. Notification Status (Optional update if backend returns it)
            // const notifBadge = document.getElementById('notif-status-badge');

        } catch (error) {
            console.error('Error fetching system status:', error);
            const apiBadge = document.getElementById('api-status-badge');
            if (apiBadge) {
                apiBadge.textContent = 'فشل';
                apiBadge.className = 'status-badge neutral';
                apiBadge.style.color = 'var(--accent-red)';
            }
        }
    }

    async function fetchGeneralCounts() {
        try {
            // Leagues
            fetch(`${API_PROXY}?action=leagues`)
                .then(res => res.json())
                .then(data => {
                    if (data.data) {
                        leaguesCountEl.textContent = data.data.length;
                    }
                });

            // Users Count (from local database)
            fetch('api_users_count.php')
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        usersCountEl.textContent = data.count;
                    }
                });

            // Online Visitors Count
            fetch('api_online_count.php')
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        onlineCountEl.textContent = data.count;
                    }
                });

            // News
            fetch(`${API_PROXY}?action=news`)
                .then(res => res.json())
                .then(data => {
                    if (data.data) {
                        newsCountEl.textContent = data.data.length;
                    }
                });

        } catch (error) {
            console.error('Error fetching counts:', error);
        }
    }

    async function fetchMatchesData() {
        // 1. Fetch Today's Matches for Table and Live Count
        try {
            const response = await fetch(`${API_PROXY}?action=matches&date=${today}`);
            const data = await response.json();

            if (data.status === false || !data.data) {
                liveMatchesCountEl.textContent = '0';
                matchesTableBody.innerHTML = '<tr><td colspan="4" style="text-align:center;">لا توجد مباريات اليوم</td></tr>';
            } else {
                const matches = data.data;

                // Live Matches Count
                const liveMatches = matches.filter(m => {
                    const status = getMatchStatusText(m.match_status || m.status);
                    return status === 'مباشر';
                });
                liveMatchesCountEl.textContent = liveMatches.length;

                // Populate Table
                renderMatchesTable(matches.slice(0, 6));
            }

        } catch (error) {
            console.error('Error fetching today matches:', error);
            matchesTableBody.innerHTML = '<tr><td colspan="4" style="text-align:center;">خطأ في تحميل المباريات</td></tr>';
        }

        // 2. Fetch Total Matches Count (Global)
        // Try fetching without date to get a "Total" count if API provides it or returns a list
        try {
            const response = await fetch(`${API_PROXY}?action=matches`);
            const data = await response.json();

            if (data.data) {
                // If API returns all matches, show length
                matchesCountEl.textContent = data.data.length;
            } else if (data.total) { // If API has a 'total' field
                matchesCountEl.textContent = data.total;
            } else {
                matchesCountEl.textContent = '0';
            }
        } catch (error) {
            console.error('Error fetching total matches:', error);
            matchesCountEl.textContent = '-';
        }
    }

    function renderMatchesTable(matches) {
        matchesTableBody.innerHTML = matches.map(match => {
            const homeName = match.home_team_ar || match.home_team || match.home_team_en;
            const awayName = match.away_team_ar || match.away_team || match.away_team_en;

            // Logos
            const homeLogo = getImageUrl(match.home_team_logo || match.home_logo || match.team_home_logo);
            const awayLogo = getImageUrl(match.away_team_logo || match.away_logo || match.team_away_logo);


            let time = match.details_match_time;
            if (!time || time.trim() === '') {
                time = match.match_time;
            }
            if (!time) time = '00:00';
            const leagueName = match.league_name_ar || match.league_name || 'غير محدد';

            const statusRaw = match.match_status || match.status || '';
            const statusText = getMatchStatusText(statusRaw);
            let statusClass = 'waiting';

            if (statusText === 'مباشر') statusClass = 'warning';
            else if (statusText === 'انتهت') statusClass = 'success';
            else if (statusText === 'مؤجلة') statusClass = 'neutral';

            return `
                <tr>
                    <td>
                        <div class="match-teams-new">
                            <div class="team-item home">
                                <span class="team-name">${homeName}</span>
                                <img src="${homeLogo}" alt="${homeName}" onerror="this.src='../assets/images/logo-font.png'">
                            </div>
                            <div class="vs-container">
                                <img src="../assets/images/vs.png" alt="VS" class="vs-icon">
                            </div>
                            <div class="team-item away">
                                <img src="${awayLogo}" alt="${awayName}" onerror="this.src='../assets/images/logo-font.png'">
                                <span class="team-name">${awayName}</span>
                            </div>
                        </div>
                    </td>
                    <td>${formatTime(time)}</td>
                    <td>${leagueName}</td>
                    <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                </tr>
            `;
        }).join('');
    }

    // Helpers (Similar to script.js)
    function getImageUrl(url) {
        if (!url) return '../assets/images/logo-font.png';
        if (url.startsWith('http') || url.startsWith('https')) return url;
        const cleanUrl = url.startsWith('/') ? url.substring(1) : url;
        return IMG_BASE_URL + cleanUrl;
    }

    function getMatchStatusText(status) {
        if (!status) return 'قادمة';
        const s = String(status).trim().toLowerCase();
        if (['live', '1', '2', 'ht', '1h', '2h', 'et', 'p', 'pen'].includes(s)) return 'مباشر';
        if (['finished', '3', 'ft', 'aet', 'ended'].includes(s)) return 'انتهت';
        if (['postponed', 'ppd', 'cancelled', 'canc'].includes(s)) return 'مؤجلة';
        if (['scheduled', 'ns', 'not started', '0'].includes(s)) return 'قادمة';
        return status;
    }

    function formatTime(time) {
        if (!time) return '00:00';
        return time.replace(/'/g, ''); // Simple cleanup
    }
    // --- 3D Globe Logic ---
    let mainGlobe, modalGlobe;
    let countryStats = [];

    const countryNamesMap = {
        'MA': 'المغرب', 'SA': 'السعودية', 'EG': 'مصر', 'FR': 'فرنسا',
        'US': 'أمريكا', 'AE': 'الإمارات', 'QA': 'قطر', 'KW': 'الكويت',
        'DZ': 'الجزائر', 'TN': 'تونس', 'LY': 'ليبيا', 'JO': 'الأردن',
        'OM': 'عمان', 'BH': 'البحرين', 'IQ': 'العراق', 'PS': 'فلسطين',
        'LB': 'لبنان', 'SY': 'سوريا', 'SD': 'السودان', 'YE': 'اليمن',
        'TR': 'تركيا', 'DE': 'ألمانيا', 'ES': 'إسبانيا', 'IT': 'إيطاليا',
        'GB': 'بريطانيا', 'CA': 'كندا', 'AU': 'أستراليا', 'BR': 'البرازيل'
    };

    async function initGlobe(containerId = 'globe_div') {
        const container = document.getElementById(containerId);
        if (!container) return;

        // Fetch Data first
        try {
            const response = await fetch('api_visitors_geo.php');
            const result = await response.json();
            if (result.status === 'success') {
                countryStats = result.data;
            }
        } catch (e) {
            console.error('Error fetching geo stats:', e);
        }

        // Update Legend (main card only)
        if (containerId === 'globe_div') {
            const geoCountryListDom = document.getElementById('geoCountryList');
            if (countryStats.length > 0) {
                geoCountryListDom.innerHTML = countryStats.slice(0, 5).map(item =>
                    `<span style="margin-right: 15px; display: inline-block;">
                        <i class="fa-solid fa-circle" style="font-size: 0.5rem; color: var(--accent-blue); vertical-align: middle;"></i> 
                        ${countryNamesMap[item.country_code] || item.country_code}: <b>${item.count}</b>
                    </span>`
                ).join('');
            } else {
                geoCountryListDom.innerHTML = "لا توجد بيانات كافية حالياً";
            }
        }

        const globe = Globe()(container)
            .showAtmosphere(true)
            .atmosphereColor('#ffffff')
            .backgroundColor('rgba(0,0,0,0)')
            .globeImageUrl('//unpkg.com/three-globe/example/img/earth-topology.png'); // Subtle topology for depth

        globe.pointOfView({ altitude: 2.5 });
        globe.controls().autoRotate = true;
        globe.controls().autoRotateSpeed = 0.5;
        globe.controls().enableZoom = (containerId === 'modal_globe_div');

        if (containerId === 'globe_div') mainGlobe = globe;
        else modalGlobe = globe;

        const fitGlobe = () => {
            const w = container.clientWidth;
            const h = container.clientHeight;
            if (w > 10 && h > 10) {
                globe.width(w).height(h);
            }
        };

        fitGlobe();
        window.addEventListener('resize', fitGlobe);

        // Load Countries GeoJSON
        fetch('https://raw.githubusercontent.com/vasturiano/globe.gl/master/example/datasets/ne_110m_admin_0_countries.geojson')
            .then(res => res.json())
            .then(countries => {
                globe
                    .hexPolygonsData(countries.features)
                    .hexPolygonResolution(3)
                    .hexPolygonMargin(0.3)
                    .hexPolygonColor(d => {
                        const code = d.properties.ISO_A2;
                        const stat = countryStats.find(s => s.country_code === code);
                        // Using explicit hex colors for the canvas renderer
                        // Green: #39DBBF (active), Dark Gray: #475569 (inactive)
                        return stat ? '#39DBBF' : '#475569';
                    })
                    .hexPolygonLabel(d => `
                        <div style="background: var(--card-lighter); padding: 10px; border-radius: 8px; border: 1px solid var(--accent-blue); color: white; font-family: 'Tajawal', sans-serif;">
                            <b style="color: var(--accent-blue);">${d.properties.NAME}</b><br/>
                            <span>الزوار: ${(countryStats.find(s => s.country_code === d.properties.ISO_A2)?.count || 0)}</span>
                        </div>
                    `);

                container.style.opacity = '1';
                const loader = document.getElementById(containerId === 'globe_div' ? 'main_globe_loader' : 'modal_globe_loader');
                if (loader) {
                    loader.style.opacity = '0';
                    setTimeout(() => loader.remove(), 300);
                }
            });
    }

    window.openGeoModal = function () {
        document.getElementById('geoModal').style.display = 'flex';
        if (!modalGlobe) {
            setTimeout(() => initGlobe('modal_globe_div'), 100);
        }
    };

    window.closeGeoModal = function () {
        document.getElementById('geoModal').style.display = 'none';
    };

    // --- User Management Logic ---
    let showingAdmins = false;

    window.fetchUsers = function () {
        const action = showingAdmins ? 'list_admins' : 'list_new_users';
        const tableBody = document.getElementById('users-table-body');
        const titleValues = showingAdmins ? 'المشرفين' : 'آخر 8 مستخدمين';
        const btnText = showingAdmins ? '<i class="fa-solid fa-users"></i> عرض المستخدمين الجدد' : '<i class="fa-solid fa-user-shield"></i> عرض المشرفين';

        document.querySelector('.users-widget h3').innerHTML = `<i class="fa-solid fa-users"></i> ${titleValues}`;
        document.getElementById('toggle-users-btn').innerHTML = btnText;

        tableBody.innerHTML = '<tr><td colspan="4" style="text-align:center;">جاري التحميل...</td></tr>';

        fetch(`api_manage_users.php?action=${action}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (data.data.length === 0) {
                        tableBody.innerHTML = '<tr><td colspan="4" style="text-align:center;">لا يوجد بيانات</td></tr>';
                        return;
                    }

                    tableBody.innerHTML = data.data.map(user => `
                        <tr>
                            <td>${user.username}</td>
                            <td>${user.email}</td>
                            <td>
                                <span class="status-badge ${user.role === 'admin' ? 'success' : (user.role === 'premium' ? 'warning' : 'neutral')}">
                                    ${user.role === 'admin' ? 'مشرف' : (user.role === 'premium' ? 'فريد' : 'مستخدم')}
                                </span>
                            </td>
                            <td>
                                <div class="actions-cell">
                                    <button class="action-btn edit" onclick="editUser(${user.id})" title="تعديل">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <button class="action-btn delete" onclick="deleteUser(${user.id})" title="حذف">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `).join('');
                } else {
                    tableBody.innerHTML = `<tr><td colspan="4" style="text-align:center; color: var(--accent-red);">${data.message}</td></tr>`;
                }
            })
            .catch(err => {
                console.error(err);
                tableBody.innerHTML = '<tr><td colspan="4" style="text-align:center; color: var(--accent-red);">خطأ في الاتصال</td></tr>';
            });
    };

    window.toggleUserView = function () {
        showingAdmins = !showingAdmins;
        fetchUsers();
    };

    window.deleteUser = function (id) {
        if (confirm('هل أنت متأكد من حذف هذا المستخدم؟ لا يمكن التراجع عن هذا الإجراء.')) {
            const formData = new FormData();
            formData.append('id', id);

            fetch(`api_manage_users.php?action=delete`, {
                method: 'POST',
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        // Show toast or alert
                        // alert(data.message);
                        fetchUsers(); // Refresh
                    } else {
                        alert(data.message);
                    }
                })
                .catch(err => alert('خطأ في الاتصال'));
        }
    };

    window.editUser = function (id) {
        fetch(`api_manage_users.php?action=get_user&id=${id}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    const user = data.data;
                    document.getElementById('edit_user_id').value = user.id;
                    document.getElementById('edit_username').value = user.username;
                    document.getElementById('edit_email').value = user.email;
                    document.getElementById('edit_role').value = user.role;
                    document.getElementById('edit_password').value = ''; // Don't show password

                    document.getElementById('editUserModal').style.display = 'flex';
                } else {
                    alert(data.message);
                }
            });
    };

    window.closeEditUserModal = function () {
        document.getElementById('editUserModal').style.display = 'none';
    };

    window.handleUserUpdate = function (e) {
        e.preventDefault();
        const form = document.getElementById('edit-user-form');
        const formData = new FormData(form);

        fetch(`api_manage_users.php?action=update`, {
            method: 'POST',
            body: formData
        })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    closeEditUserModal();
                    fetchUsers();
                } else {
                    alert(data.message);
                }
            })
            .catch(err => alert('خطأ في الاتصال'));
    };

    // Initial load
    fetchUsers();

    // --- Search Functionality ---
    const searchInput = document.querySelector('.search-box input');
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            const term = e.target.value.toLowerCase().trim();

            // 1. Filter Users Table
            const userRows = document.querySelectorAll('#users-table-body tr');
            let hasUserMatches = false;
            userRows.forEach(row => {
                // Determine if this is a "no data" row
                if (row.cells.length === 1 && row.textContent.includes('لا يوجد')) return;

                const text = row.textContent.toLowerCase();
                if (text.includes(term)) {
                    row.style.display = '';
                    hasUserMatches = true;
                } else {
                    row.style.display = 'none';
                }
            });

            // 2. Filter Matches Table
            const matchRows = document.querySelectorAll('.matches-table tbody tr');
            let hasMatchMatches = false;
            matchRows.forEach(row => {
                // If it's the loading or empty message row, ignore filtering logic strictly unless empty
                if (row.cells.length === 1) return;

                const text = row.textContent.toLowerCase();
                if (text.includes(term)) {
                    row.style.display = '';
                    hasMatchMatches = true;
                } else {
                    row.style.display = 'none';
                }
            });
        });

        // --- Handle Enter Key for Section Navigation ---
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                const term = searchInput.value.toLowerCase().trim();
                if (!term) return;

                // Elements to search: h2, h3, labels, and specific headers
                // We exclude the dashboard title or sidebar links to focus on content
                const targets = document.querySelectorAll('main h2, main h3, main label, .stat-info h3');

                let bestMatch = null;

                // Simple heuristic: exact match > starts with > includes
                for (const el of targets) {
                    // Skip hidden elements (e.g. in modals not open)
                    if (el.offsetParent === null) continue;

                    const text = el.textContent.toLowerCase().trim();

                    if (text === term) {
                        bestMatch = el;
                        break; // Stop on exact match
                    }
                    if (text.startsWith(term) && !bestMatch) {
                        bestMatch = el;
                    }
                    else if (text.includes(term) && !bestMatch) {
                        bestMatch = el;
                    }
                }

                if (bestMatch) {
                    // Scroll into view
                    bestMatch.scrollIntoView({ behavior: 'smooth', block: 'center' });

                    // Add highlight class
                    bestMatch.classList.add('search-highlight');

                    // Remove after animation
                    setTimeout(() => {
                        bestMatch.classList.remove('search-highlight');
                    }, 2000);
                }
            }
        });
    }

    // Initialize main globe
    setTimeout(initGlobe, 500);
});
