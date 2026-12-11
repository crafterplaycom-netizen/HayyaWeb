// Configuration
// API Configuration (loaded from api-config.php)
const API_PROXY = window.API_PROXY || 'api_proxy.php';
const IMG_BASE_URL = window.IMG_BASE_URL;

// State
let currentDate = (typeof TimezoneManager !== 'undefined') ? TimezoneManager.getCasablancaNow() : new Date();
window.currentDate = currentDate;
let matchesData = [];
let leaguesMatchesMap = new Map();
let leagueGroupObserver = null;

const NO_MATCHES_ICON = `
<svg xmlns="http://www.w3.org/2000/svg" width="50.743" height="50.243" viewBox="0 0 50.743 50.243">
    <path id="Path_35" data-name="Path 35" d="M-119.131,20h-41.249a1.376,1.376,0,0,0-1.375,1.375h0V51.625A1.376,1.376,0,0,0-160.381,53h41.249a1.376,1.376,0,0,0,1.375-1.375h0V21.375A1.376,1.376,0,0,0-119.131,20Zm-19.249,11.2a5.473,5.473,0,0,1,3.959,6.651,5.473,5.473,0,0,1-3.959,3.959Zm-20.625,0a5.473,5.473,0,0,1,3.959,6.651,5.473,5.473,0,0,1-3.959,3.959Zm17.875,10.61a5.473,5.473,0,0,1-3.959-6.651A5.473,5.473,0,0,1-141.13,31.2Zm0-13.431a8.241,8.241,0,0,0-6.759,9.494,8.24,8.24,0,0,0,6.759,6.759v5.623h-17.877V44.626a8.241,8.241,0,0,0,6.759-9.494,8.242,8.242,0,0,0-6.759-6.759V22.751h17.875Zm20.625,13.431a5.473,5.473,0,0,1-3.959-6.651,5.472,5.472,0,0,1,3.959-3.959Zm0-13.431a8.241,8.241,0,0,0-6.759,9.494,8.24,8.24,0,0,0,6.759,6.759v5.623h-17.875V44.626a8.241,8.241,0,0,0,6.759-9.494,8.242,8.242,0,0,0-6.759-6.759V22.751h17.874Z" transform="translate(163.877 -10.379)" fill="#4c5064"></path>
    <line id="Line_83" data-name="Line 83" x2="44.5" y2="44" transform="translate(2.121 4.121)" fill="none" stroke="#4c5064" stroke-linecap="round" stroke-width="3"></line>
    <line id="Line_84" data-name="Line 84" x2="44.5" y2="44" transform="translate(4.121 2.121)" fill="none" style="stroke: var(--bg-color)" stroke-linecap="round" stroke-width="3"></line>
</svg>
`;

// DOM Elements
const matchesContainer = document.getElementById('matches-container');
const dateDisplay = document.getElementById('current-date-display');
const prevDateBtn = document.getElementById('prev-date');
const nextDateBtn = document.getElementById('next-date');
const matchesTitle = document.getElementById('matches-header-title');

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    // Only run match-page logic if the matches container exists
    if (!matchesContainer) return;

    initFilters();
    initDateNav();
    if (typeof initBottomSheet === 'function') initBottomSheet();
    if (typeof initCalendarSheet === 'function') initCalendarSheet();

    // Paint all skeleton UIs immediately, even if some requests are deferred.
    renderMatchesSkeleton();
    renderLeaguesSkeleton();
    renderLatestNewsSkeleton();

    fetchMatches(formatDate(currentDate)).finally(() => {
        scheduleNonCriticalTask(fetchLeagues, 150);
        scheduleNonCriticalTask(loadLatestNews, 350);
    });
});

function scheduleNonCriticalTask(task, delay = 0) {
    const runTask = () => {
        window.setTimeout(() => {
            Promise.resolve()
                .then(task)
                .catch(() => { });
        }, delay);
    };

    if ('requestIdleCallback' in window) {
        window.requestIdleCallback(runTask, { timeout: 1200 + delay });
        return;
    }

    runTask();
}




// Filter Handling
function initFilters() {
    const filterGroup = document.querySelector('.matches-filters');
    const filterBtns = document.querySelectorAll('.matches-filters .filter-btn');
    const pill = document.querySelector('.matches-filters .selector-pill');

    // Initial position
    const activeBtn = document.querySelector('.matches-filters .filter-btn.active');
    if (activeBtn && pill) {
        const setInitial = () => {
            pill.style.transition = 'none';
            updateSelectorPill(activeBtn, pill);
            pill.style.opacity = '1';
            if (filterGroup) {
                filterGroup.classList.add('selector-ready');
            }

            // Force reflow
            void pill.offsetHeight;
            pill.style.transition = '';
        };

        // Paint the active selector immediately.
        setInitial();

        // Wait for fonts to avoid width mismatch
        if (document.fonts) {
            document.fonts.ready.then(() => {
                requestAnimationFrame(setInitial);
            });
        } else {
            window.setTimeout(setInitial, 50);
        }
    }

    // Window resize handler
    window.addEventListener('resize', () => {
        const currentActive = document.querySelector('.matches-filters .filter-btn.active');
        if (currentActive && pill) {
            updateSelectorPill(currentActive, pill);
        }
    });

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const filterType = btn.dataset.filter;

            // Update UI State for Desktop Filters
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            // Move Pill
            if (pill) {
                updateSelectorPill(btn, pill);
            }

            // Sync Mobile Bottom Sheet Buttons if they exist
            document.querySelectorAll('.bottom-sheet .filter-btn').forEach(b => {
                if (b.dataset.filter === filterType) {
                    b.classList.add('active');
                } else {
                    b.classList.remove('active');
                }
            });

            // Show loader immediately
            renderMatchesSkeleton();

            // Defer filter logic to allow UI update and loader paint, offering visual feedback
            setTimeout(() => {
                applyFilter(filterType);
            }, 150);
        });
    });

    const sheetBtns = document.querySelectorAll('.bottom-sheet .filter-btn');
    sheetBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const filterType = btn.dataset.filter;

            // Update Desktop Buttons
            const desktopBtn = document.querySelector(`.matches-filters .filter-btn[data-filter="${filterType}"]`);
            if (desktopBtn) {
                filterBtns.forEach(b => b.classList.remove('active'));
                desktopBtn.classList.add('active');
                if (pill) updateSelectorPill(desktopBtn, pill);
            }

            // Update Mobile Buttons
            sheetBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            // Show loader immediately to give feedback
            renderMatchesSkeleton();

            // Defer filter logic
            setTimeout(() => {
                applyFilter(filterType);
            }, 150);

            setTimeout(() => {
                if (typeof closeBottomSheet === 'function') closeBottomSheet();
            }, 300);
        });
    });
}

function updateSelectorPill(btn, pill) {
    if (!btn || !pill) return;
    const btnRect = btn.getBoundingClientRect();
    const containerRect = btn.parentElement.getBoundingClientRect();

    pill.style.width = `${btnRect.width}px`;
    pill.style.height = `${btnRect.height}px`;
    pill.style.left = `${btnRect.left - containerRect.left}px`;
    pill.style.top = `${btnRect.top - containerRect.top}px`;
}


// Bottom Sheet Handling


function initBottomSheet() {
    const openBtn = document.getElementById('open-filter-sheet');
    const closeBtn = document.getElementById('close-filter-sheet');
    const sheet = document.getElementById('filter-sheet');
    const overlay = document.getElementById('filter-sheet-overlay');

    if (!openBtn || !sheet || !overlay) return;

    function openSheet() {
        sheet.classList.add('show');
        overlay.classList.add('show');
        document.body.style.overflow = 'hidden'; // Prevent background scrolling
    }

    window.closeBottomSheet = function () {
        sheet.classList.remove('show');
        overlay.classList.remove('show');
        document.body.style.overflow = '';
    }

    openBtn.addEventListener('click', openSheet);

    if (closeBtn) closeBtn.addEventListener('click', closeBottomSheet);

    overlay.addEventListener('click', closeBottomSheet);
}

function initCalendarSheet() {
    const openBtn = document.getElementById('open-calendar-sheet');
    const applyBtn = document.getElementById('apply-calendar-date');
    const sheet = document.getElementById('calendar-sheet');
    const overlay = document.getElementById('filter-sheet-overlay'); // Reuse same overlay
    const daysGrid = document.getElementById('calendar-days-grid');
    const monthYearDisplay = document.querySelector('.current-month-year');
    const prevMonthBtn = document.querySelector('.prev-month');
    const nextMonthBtn = document.querySelector('.next-month');

    if (!openBtn || !sheet) return;

    let viewDate = new Date(currentDate); // Date used for rendering the calendar view
    let selectedDate = new Date(currentDate);

    function openSheet() {
        viewDate = new Date(currentDate);
        renderCalendar();
        sheet.classList.add('show');
        overlay.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeSheet() {
        sheet.classList.remove('show');
        overlay.classList.remove('show');
        document.body.style.overflow = '';
    }

    function renderCalendar() {
        const year = viewDate.getFullYear();
        const month = viewDate.getMonth();

        // Month Names in Arabic
        const monthNames = [
            "يناير", "فبراير", "مارس", "أبريل", "مايو", "يونيو",
            "يوليو", "أغسطس", "سبتمبر", "أكتوبر", "نوفمبر", "ديسمبر"
        ];
        monthYearDisplay.textContent = `${monthNames[month]} ${year}`;

        const firstDayOfMonth = new Date(year, month, 1).getDay(); // 0 is Sunday
        const lastDateOfMonth = new Date(year, month + 1, 0).getDate();
        const lastDayOfPrevMonth = new Date(year, month, 0).getDate();

        // Adjust for Friday-based week start (Friday is 5)
        // Arabic grid in image starts from Friday
        // JS getDay(): 0=Sun, 1=Mon, 2=Tue, 3=Wed, 4=Thu, 5=Fri, 6=Sat
        // Desired order: 5, 6, 0, 1, 2, 3, 4
        const dayMap = [2, 3, 4, 5, 6, 0, 1]; // Map JS day to our grid index
        const startOffset = dayMap[firstDayOfMonth];

        let daysHtml = '';

        // Previous month's overlapping days
        for (let i = startOffset; i > 0; i--) {
            daysHtml += `<div class="calendar-day other-month">${lastDayOfPrevMonth - i + 1}</div>`;
        }

        // Current month days
        const today = new Date();
        for (let i = 1; i <= lastDateOfMonth; i++) {
            const isToday = i === today.getDate() && month === today.getMonth() && year === today.getFullYear();
            const isSelected = i === selectedDate.getDate() && month === selectedDate.getMonth() && year === selectedDate.getFullYear();

            daysHtml += `
                <div class="calendar-day ${isToday ? 'today' : ''} ${isSelected ? 'selected' : ''}" data-day="${i}">
                    ${i}
                </div>`;
        }

        // Next month's overlapping days
        const totalCells = 42; // 6 rows * 7 days
        const remainingCells = totalCells - (startOffset + lastDateOfMonth);
        for (let i = 1; i <= remainingCells; i++) {
            daysHtml += `<div class="calendar-day other-month">${i}</div>`;
        }

        daysGrid.innerHTML = daysHtml;

        // Add selection listeners
        daysGrid.querySelectorAll('.calendar-day:not(.other-month)').forEach(dayEl => {
            dayEl.addEventListener('click', () => {
                const day = parseInt(dayEl.dataset.day);
                selectedDate = new Date(year, month, day);
                renderCalendar();
            });
        });
    }

    prevMonthBtn.addEventListener('click', () => {
        viewDate.setMonth(viewDate.getMonth() - 1);
        renderCalendar();
    });

    nextMonthBtn.addEventListener('click', () => {
        viewDate.setMonth(viewDate.getMonth() + 1);
        renderCalendar();
    });

    openBtn.addEventListener('click', openSheet);
    overlay.addEventListener('click', closeSheet);

    applyBtn.addEventListener('click', () => {
        currentDate = new Date(selectedDate);
        window.currentDate = currentDate;
        handleDateChange();
        closeSheet();
    });
}

function applyFilter(type) {
    if (!matchesData || matchesData.length === 0) {
        renderMatches([]);
        return;
    }

    let filtered = matchesData;

    if (type === 'live') {
        filtered = matchesData.filter(m => getMatchStatusText(m.match_status || m.status) === 'مباشر');
    } else if (type === 'finished') {
        filtered = matchesData.filter(m => getMatchStatusText(m.match_status || m.status) === 'انتهت');
    } else if (type === 'upcoming') {
        filtered = matchesData.filter(m => {
            const status = getMatchStatusText(m.match_status || m.status);
            return status === 'لم تبدأ' || status === 'مؤجلة';
        });
    }

    renderMatches(filtered);
}

// Date Navigation logic
function initDateNav() {
    updateDateDisplay();
    renderMobileDateStrip();

    if (!prevDateBtn || !nextDateBtn) return;

    prevDateBtn.addEventListener('click', () => {
        currentDate.setDate(currentDate.getDate() - 1);
        handleDateChange();
    });

    nextDateBtn.addEventListener('click', () => {
        currentDate.setDate(currentDate.getDate() + 1);
        handleDateChange();
    });
}

function handleDateChange() {
    updateDateDisplay();
    updateMobileDateStripActive();
    fetchMatches(formatDate(currentDate));
}

function updateDateDisplay() {
    if (!dateDisplay) return;

    const options = { day: 'numeric', month: 'long', year: 'numeric' };
    // 'ar-EG-u-nu-latn' uses Gregorian calendar + Latin numbering (1, 2, 3...)
    const dateStr = currentDate.toLocaleDateString('ar-EG-u-nu-latn', options);
    dateDisplay.textContent = dateStr;

    if (matchesTitle) {
        matchesTitle.textContent = `مباريات ${getDayName(currentDate)}`;
    }
}

// Mobile Date Strip
const MOBILE_STRIP_DAYS_BEFORE = 7;
const MOBILE_STRIP_DAYS_AFTER = 7;
const SHORT_DAY_NAMES = ['أحد', 'إثن', 'ثلا', 'أرب', 'خمي', 'جمع', 'سبت'];

function renderMobileDateStrip() {
    const strip = document.getElementById('mobile-date-strip');
    if (!strip) return;

    const today = (typeof TimezoneManager !== 'undefined') ? TimezoneManager.getCasablancaNow() : new Date();
    const totalDays = MOBILE_STRIP_DAYS_BEFORE + 1 + MOBILE_STRIP_DAYS_AFTER;

    let html = '';
    for (let i = MOBILE_STRIP_DAYS_AFTER; i >= -MOBILE_STRIP_DAYS_BEFORE; i--) {
        const d = new Date(today);
        d.setDate(today.getDate() + i);

        const dayNum = String(d.getDate()).padStart(2, '0');
        const dayName = SHORT_DAY_NAMES[d.getDay()];
        const dateStr = formatDate(d);
        const isToday = i === 0;
        const isActive = formatDate(currentDate) === dateStr;

        html += `<div class="mobile-date-card${isActive ? ' active' : ''}${isToday ? ' today' : ''}" data-date="${dateStr}">
            <span class="day-name">${dayName}</span>
            <span class="day-num">${dayNum}</span>
        </div>`;
    }

    strip.innerHTML = html;

    // Add click handlers
    strip.querySelectorAll('.mobile-date-card').forEach(card => {
        card.addEventListener('click', () => {
            const parts = card.dataset.date.split('-');
            currentDate = new Date(parseInt(parts[0]), parseInt(parts[1]) - 1, parseInt(parts[2]));
            window.currentDate = currentDate;
            handleDateChange();
        });
    });

    // Center the active card
    requestAnimationFrame(() => {
        const activeCard = strip.querySelector('.mobile-date-card.active');
        if (activeCard) {
            scrollCardToCenter(strip, activeCard);
        }
    });
}

function updateMobileDateStripActive() {
    const strip = document.getElementById('mobile-date-strip');
    if (!strip) return;

    const currentFormatted = formatDate(currentDate);
    let activeCard = null;

    strip.querySelectorAll('.mobile-date-card').forEach(card => {
        if (card.dataset.date === currentFormatted) {
            card.classList.add('active');
            activeCard = card;
        } else {
            card.classList.remove('active');
        }
    });

    // If date is out of the current strip range, re-render
    if (!activeCard) {
        renderMobileDateStrip();
        return;
    }

    // Scroll active into center
    scrollCardToCenter(strip, activeCard);
}

function scrollCardToCenter(container, card) {
    const containerRect = container.getBoundingClientRect();
    const cardRect = card.getBoundingClientRect();
    const scrollOffset = card.offsetLeft - container.offsetLeft - (containerRect.width / 2) + (cardRect.width / 2);
    container.scrollTo({ left: scrollOffset, behavior: 'smooth' });
}



// Skeleton Loaders
function renderMatchesSkeleton() {
    let html = '';
    // Generate 5 skeleton items
    for (let i = 0; i < 5; i++) {
        html += `
            <div class="league-group skeleton" style="border:none; margin-bottom: 2rem;">
                <!-- League Header Skeleton -->
                <div class="league-header" style="background: transparent;">
                    <div class="league-info">
                        <div class="skeleton skeleton-circle" style="width: 30px; height: 30px;"></div>
                        <div class="skeleton skeleton-text" style="width: 150px; height: 20px;"></div>
                    </div>
                </div>
                <!-- Matches List Skeleton -->
                <div class="matches-list">
                    ${[1, 2].map(() => `
                        <div class="match-card" style="padding: 1rem; pointer-events: none;">
                            <div class="match-info">
                                <div class="skeleton skeleton-text" style="width: 60px; margin-bottom: 5px;"></div>
                                <div class="skeleton skeleton-text" style="width: 80px;"></div>
                            </div>
                            <div class="teams-container">
                                <div class="team home">
                                    <div class="skeleton skeleton-text" style="width: 100px;"></div>
                                    <div class="skeleton skeleton-circle" style="width: 40px; height: 40px; margin-right: 10px;"></div>
                                </div>
                                <div class="match-vs">
                                     <div class="skeleton skeleton-circle" style="width: 30px; height: 30px;"></div>
                                </div>
                                <div class="team away">
                                    <div class="skeleton skeleton-circle" style="width: 40px; height: 40px; margin-left: 10px;"></div>
                                    <div class="skeleton skeleton-text" style="width: 100px;"></div>
                                </div>
                            </div>
                            <div class="match-status">
                                <div class="skeleton skeleton-text" style="width: 50px;"></div>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>
        `;
    }
    matchesContainer.innerHTML = html;
}

function renderLeaguesSkeleton() {
    const list = document.getElementById('leagues-list');
    if (!list) return;

    let html = '';
    for (let i = 0; i < 10; i++) {
        html += `
            <li class="loading-item" style="pointer-events: none;">
                <div class="skeleton skeleton-circle" style="width: 24px; height: 24px;"></div>
                <div class="skeleton skeleton-text" style="flex: 1; height: 16px;"></div>
            </li>
        `;
    }
    list.innerHTML = html;
}

// API Interaction
async function fetchMatches(date) {
    renderMatchesSkeleton();

    try {
        const url = `${API_PROXY}?action=matches&date=${date}`;
        const response = await fetch(url);

        if (!response.ok) throw new Error('Network response was not ok');

        const data = await response.json();

        if (data.status === false) {
            matchesContainer.innerHTML = `<div class="loading-state">${NO_MATCHES_ICON}<p>${data.message || 'لا توجد مباريات لهذا اليوم'}</p></div>`;
            return;
        }

        matchesData = deduplicateMatches(data.data || []);
        renderMatches(matchesData);

    } catch (error) {
        console.error('Error fetching matches:', error);
        matchesContainer.innerHTML = `
            <div class="loading-state">
                <p>عذراً، حدث خطأ أثناء جلب المباريات.</p>
                <p style="font-size: 0.8rem; color: var(--text-secondary)">تأكد من تشغيل الخادم </p>
                <button onclick="fetchMatches('${date}')" style="margin-top: 1rem; padding: 0.5rem 1rem; cursor: pointer; background-color: var(--primary-color); color: var(--bg-color); border: none; border-radius: 10px; font-weight: bold;">إعادة المحاولة</button>
            </div>
        `;
    }
}

async function fetchLeagues() {
    renderLeaguesSkeleton();

    try {
        const url = `${API_PROXY}?action=leagues`;
        const response = await fetch(url);
        const data = await response.json();

        const list = document.getElementById('leagues-list');

        if (data.data && data.data.length > 0) {
            list.innerHTML = data.data.slice(0, 14).map(l => {
                const displayName = l.name_ar || l.name || l.name_en || l.league_name;
                return `
                <li onclick="scrollToLeague('${displayName.replace(/'/g, "\\'")}')"> 
                    <img class="lazy" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" data-src="${getImageUrl(l.logo || l.logo_url)}" alt="${displayName}" style="width: 24px; height: 24px;" onerror="this.src='assets/images/logo-font.png'">
                    <span>${displayName}</span>
                </li>
            `;
            }).join('');

            // Initialize lazy loading for the new images
            observeImages();
        } else {
            list.innerHTML = `
                <li class="leagues-empty-state">
                    <i class="fa-solid fa-trophy"></i>
                    <span>لا توجد دوريات متاحة حالياً</span>
                </li>
            `;
        }
    } catch (e) {
        console.log('Could not fetch leagues sidebar');
        const list = document.getElementById('leagues-list');
        if (list) {
            list.innerHTML = `
                <li class="leagues-empty-state">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span>تعذر تحميل الدوريات</span>
                </li>
            `;
        }
    }
}

// Scroll to league header in matches section
function scrollToLeague(leagueName) {
    const headers = document.querySelectorAll('.league-header');
    for (const header of headers) {
        const nameEl = header.querySelector('.league-name');
        const headerName = header.getAttribute('data-league-name') || (nameEl ? nameEl.textContent.trim() : '');
        if (headerName === leagueName || headerName.includes(leagueName) || leagueName.includes(headerName)) {
            header.scrollIntoView({ behavior: 'smooth', block: 'center' });
            // Brief highlight effect
            header.classList.add('league-header-highlight');
            setTimeout(() => header.classList.remove('league-header-highlight'), 1500);
            return;
        }
    }
}

// Rendering
// Favorite Leagues Logic
function getFavoriteLeagues() {
    try {
        const favs = localStorage.getItem('favoriteLeagues');
        return favs ? JSON.parse(favs) : [];
    } catch (e) {
        return [];
    }
}

window.toggleFavoriteLeague = function (leagueId) {
    // Decode ID if it was encoded
    const decodedId = decodeURIComponent(leagueId);
    let favs = getFavoriteLeagues();

    if (favs.includes(decodedId)) {
        favs = favs.filter(id => id !== decodedId);
    } else {
        favs.push(decodedId);
    }

    localStorage.setItem('favoriteLeagues', JSON.stringify(favs));
    // Re-render matches without fetching again to update UI
    renderMatches(matchesData);
}

// Rendering
function initLeagueGroupObserver() {
    if (!('IntersectionObserver' in window)) return;

    leagueGroupObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const group = entry.target;
                const leagueId = group.dataset.leagueId;
                const matches = leaguesMatchesMap.get(leagueId);

                if (matches) {
                    const list = group.querySelector('.matches-list');
                    if (list && list.children.length === 0) {
                        list.innerHTML = matches.map(m => createMatchCard(m)).join('');
                        observeImages(); // Scan for lazy images in newly rendered content
                    }
                }
                leagueGroupObserver.unobserve(group);
            }
        });
    }, {
        rootMargin: '600px 0px' // Start rendering 600px before reaching the league
    });
}

function renderMatches(matches) {
    matchesContainer.innerHTML = '';
    leaguesMatchesMap.clear();

    if (!matches || matches.length === 0) {
        matchesContainer.innerHTML = `<div class="loading-state">${NO_MATCHES_ICON}<p>لا توجد مباريات مقررة لهذا اليوم.</p></div>`;
        return;
    }

    // Group by League
    const leagues = {};

    matches.forEach(match => {
        let leagueId = match.league_id;
        let leagueName = match.league_name_ar || match.league_name;
        let leagueLogo = match.league_logo;

        if (match.league && typeof match.league === 'object') {
            leagueId = match.league.id || leagueId;
            leagueName = match.league.name_ar || match.league.name || leagueName;
            leagueLogo = match.league.logo || leagueLogo;
        }

        if (!leagueId && leagueName) {
            leagueId = leagueName;
        }

        leagueId = String(leagueId || 'unknown');

        if (!leagues[leagueId]) {
            leagues[leagueId] = {
                id: leagueId,
                name: leagueName || 'دوري غير معروف',
                logo: getImageUrl(leagueLogo),
                matches: []
            };
        }
        leagues[leagueId].matches.push(match);
    });

    const favorites = getFavoriteLeagues();

    const sortedLeagues = Object.values(leagues).sort((a, b) => {
        const aFav = favorites.includes(a.id);
        const bFav = favorites.includes(b.id);
        const aHasLive = a.matches.some(m => getMatchStatusText(m.match_status || m.status) === 'مباشر');
        const bHasLive = b.matches.some(m => getMatchStatusText(m.match_status || m.status) === 'مباشر');

        if (aFav && !bFav) return -1;
        if (!aFav && bFav) return 1;

        if (aHasLive && !bHasLive) return -1;
        if (!aHasLive && bHasLive) return 1;

        return 0;
    });

    // Initialize/Reset Observer
    if (!leagueGroupObserver) initLeagueGroupObserver();
    if (leagueGroupObserver) {
        // Disconnect and let it be re-initialized if needed, OR just clear existing observations
        // Actually best to disconnected to avoid keeping old elements in observer memory
        leagueGroupObserver.disconnect();
    }

    // Render Groups
    sortedLeagues.forEach((league, index) => {
        const isFav = favorites.includes(league.id);
        const starClass = isFav ? 'fa-solid active' : 'fa-regular';
        const safeId = encodeURIComponent(league.id);

        const group = document.createElement('div');
        group.className = 'league-group';
        group.dataset.leagueId = league.id;

        // Render first 2-3 leagues immediately for perception of speed
        const shouldRenderImmediately = index < 3;
        const matchesHtml = shouldRenderImmediately ? league.matches.map(m => createMatchCard(m)).join('') : '';

        group.innerHTML = `
            <div class="league-header" data-league-name="${league.name}">
                <div class="league-info">
                    <img class="lazy league-logo" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" data-src="${league.logo}" alt="${league.name}" onerror="this.src='assets/images/logo-font.png'">
                    <span class="league-name">${league.name}</span>
                </div>
                <i class="${starClass} fa-star favorite-league" onclick="toggleFavoriteLeague('${safeId}')"></i>
            </div>
            <div class="matches-list">
                ${matchesHtml}
            </div>
        `;

        matchesContainer.appendChild(group);

        if (!shouldRenderImmediately) {
            leaguesMatchesMap.set(league.id, league.matches);
            if (leagueGroupObserver) leagueGroupObserver.observe(group);
        }
    });

    observeImages();
}

// Notification Handler
window.handleNotificationToggle = function (matchId) {
    console.log('[handleNotificationToggle] Called with matchId:', matchId);

    if (typeof notificationManager === 'undefined') {
        console.error('[handleNotificationToggle] Notification Manager not loaded');
        alert('نظام الإشعارات غير متوفر. يرجى إعادة تحميل الصفحة.');
        return;
    }

    // Find match object in current data
    let match = null;

    // Check if matchesData is array (today's matches)
    if (Array.isArray(matchesData)) {
        match = matchesData.find(m => (m.match_id == matchId || m.id == matchId));
        console.log('[handleNotificationToggle] Found match:', match);
    }

    if (match) {
        // Ensure date and time are present for the scheduler
        if (!match.match_date) {
            match.match_date = formatDate(currentDate);
        }
        if (!match.match_time) {
            match.match_time = match.details_match_time || '00:00';
        }
        notificationManager.toggleSubscription(match);
    } else {
        console.error('[handleNotificationToggle] Match not found in matchesData for ID:', matchId);
        // Try to create a minimal match object if not found
        notificationManager.showToast('خطأ: لم يتم العثور على بيانات المباراة');
    }
}

function createMatchCard(match) {
    const homeName = match.home_team_ar || match.home_team || match.home_team_en;
    const awayName = match.away_team_ar || match.away_team || match.away_team_en;

    // Try multiple possible field names for logos
    const homeLogo = getImageUrl(match.home_team_logo || match.home_logo || match.team_home_logo);
    const awayLogo = getImageUrl(match.away_team_logo || match.away_logo || match.team_away_logo);

    const statusRaw = match.match_status || match.status || '';
    const statusText = getMatchStatusText(statusRaw);
    const isLive = statusText === 'مباشر';
    const isFinished = statusText === 'انتهت';

    // Identify Kickoff Time: Prefer fields with a colon (:)
    const timeRaw = [match.details_match_time, match.match_time_detail, match.match_time].find(s => s && String(s).includes(':')) || (match.match_time && !isNaN(String(match.match_time).replace(/'/g, '')) ? '' : match.match_time) || '00:00';
    let localTime = timeRaw;

    // --- Timezone Intelligence ---
    if (typeof TimezoneManager !== 'undefined') {
        localTime = TimezoneManager.formatRaw(timeRaw);
    }

    const score = isFinished || isLive
        ? `${match.score_home || 0} - ${match.score_away || 0}`
        : '-';

    const statusClass = isLive ? 'live' : '';
    const scoreClass = (!isLive && !isFinished) ? 'not-started' : '';

    // Determine Center Content (Score/Time)
    let centerHtml = '';

    if (isLive) {
        const homeScore = parseInt(match.score_home || 0);
        const awayScore = parseInt(match.score_away || 0);
        const winnerClass = homeScore > awayScore ? 'winner-home' : (awayScore > homeScore ? 'winner-away' : '');
        centerHtml = `
            <div class="live-score-box ${winnerClass}">
                <span class="score-num ${homeScore > awayScore ? 'winning-score' : ''}">${homeScore}</span>
                <span class="score-divider is-live-minute">${formatMinutes(getLiveMinuteDisplay(match))}</span>
                <span class="score-num ${awayScore > homeScore ? 'winning-score' : ''}">${awayScore}</span>
            </div>
        `;
    } else if (isFinished) {
        const homeScore = parseInt(match.score_home || 0);
        const awayScore = parseInt(match.score_away || 0);
        const winnerClass = homeScore > awayScore ? 'winner-home' : (awayScore > homeScore ? 'winner-away' : '');
        // Finished: Score with winning highlight
        centerHtml = `
            <div class="match-score ${winnerClass}">
                 <span class="score-num ${homeScore > awayScore ? 'winning-score' : ''}">${homeScore}</span>
                 <span class="score-sep">-</span>
                 <span class="score-num ${awayScore > homeScore ? 'winning-score' : ''}">${awayScore}</span>
            </div>
        `;
    } else {
        // Not Started: Show VS Image (Desktop) or Time (Mobile)
        centerHtml = `
            <div class="match-vs-container">
                <div class="match-vs vs-img-desktop">
                    <img src="assets/images/vs.png" alt="VS" class="vs-icon">
                </div>
                <div class="match-time-box mobile-time-display">
                     <span class="time-text">${formatMinutes(localTime)}</span>
                </div>
            </div>
        `;
    }

    const isSubscribed = typeof notificationManager !== 'undefined' && notificationManager.isSubscribed(match.match_id || match.id);
    const bellClass = isSubscribed ? 'fa-solid fa-bell' : 'fa-regular fa-bell';
    const activeClass = isSubscribed ? 'active' : '';

    // Encode match data to pass safely if needed, but better to look up or pass ID
    // We will attach the toggle function to window context or assume global access
    // Ideally we pass the ID and let the manager handle it, but we need the match objects for the initial save.
    // So we'll store match data in a global map or pass strictly necessary data.
    // For simplicity, we'll attach the handler to the element after creation or use an inline handler with ID
    // and let the toggle function look up the match from matchesData array.

    return `
        <div class="match-card" onclick="window.location.href='${window.generateMatchSlug(match)}'">
            <button class="notify-btn ${activeClass}" 
                    data-match-id="${match.match_id || match.id}"
                    aria-label="تفعيل الإشعارات" 
                    onclick="event.stopPropagation(); handleNotificationToggle('${match.match_id || match.id}')">
                <i class="${bellClass}"></i>
            </button>
            
            <div class="match-info">
                <span class="channel-info">${match.channel || 'غير محدد'}</span>
                <span class="commentator-info">${match.commentator || ''}</span>
            </div>
            
            <div class="teams-container">
                <div class="team home">
                    <span class="team-name">${homeName}</span>
                    <img class="lazy team-logo" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" data-src="${homeLogo}" alt="${homeName}" onerror="this.src='assets/images/logo-font.png'">
                </div>
                
                ${centerHtml}
                
                <div class="team away">
                    <img class="lazy team-logo" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" data-src="${awayLogo}" alt="${awayName}" onerror="this.src='assets/images/logo-font.png'">
                    <span class="team-name">${awayName}</span>
                </div>
            </div>
            
            <div class="match-status ${statusClass}">
                <span class="match-time">${formatMinutes(localTime)}</span>
                <span class="status-text">${statusText}</span>
            </div>
        </div>
    `;
}

// Helpers
function formatMinutes(text) {
    if (!text) return '';
    // If it is a time string (contains colon), return as is
    if (String(text).includes(':')) return text;

    // Clean existing apostrophe to avoid duplicates
    let cleanText = String(text).replace(/'/g, '');
    let formatted = cleanText.replace(/(\+\d+)/g, '<span class="extra-time">$1</span>');
    return formatted + "'";
}

function deduplicateMatches(matches) {
    if (!Array.isArray(matches) || matches.length === 0) {
        return [];
    }

    const map = new Map();

    const hasValue = (value) => {
        if (value === null || value === undefined) return false;
        if (typeof value === 'string') {
            const trimmed = value.trim();
            return trimmed !== '' && trimmed !== '[]' && trimmed !== '{}';
        }
        return true;
    };

    const buildKey = (match) => {
        if (match.external_id) return `external:${match.external_id}`;
        if (match.match_url) return `url:${String(match.match_url).trim().toLowerCase()}`;

        const home = String(match.home_team_en || match.home_team_ar || match.home_team || '').trim().toLowerCase();
        const away = String(match.away_team_en || match.away_team_ar || match.away_team || '').trim().toLowerCase();
        const league = String(match.league_name_en || match.league_name_ar || match.league_name || '').trim().toLowerCase();
        const date = String(match.match_date || '').trim();
        const start = String(match.start_time_utc || match.start_time || '').trim();
        const details = String(match.details_match_time || '').trim();
        return `teams:${home}|${away}|${league}|${date}|${start}|${details}`;
    };

    const completenessScore = (match) => {
        const fields = [
            'external_id', 'match_url', 'start_time_utc', 'details_match_time', 'channel', 'channel_logo',
            'channels_data', 'stadium_name', 'referee', 'match_summary', 'lineup', 'lineup_home',
            'lineup_away', 'standings_data', 'statistics_data', 'previous_matches_data', 'events',
            'live_url', 'live_iframe'
        ];
        return fields.reduce((score, field) => score + (hasValue(match[field]) ? 10 : 0), 0);
    };

    const merge = (preferred, secondary) => {
        const merged = { ...preferred };
        const fields = [
            'external_id', 'match_url', 'detail_url', 'start_time_utc', 'start_time', 'details_match_time',
            'channels_data', 'match_summary', 'lineup', 'lineup_home', 'lineup_away',
            'standings_data', 'statistics_data', 'previous_matches_data', 'stadium_name',
            'referee', 'channel', 'channel_logo', 'commentator', 'events'
        ];

        if ((preferred.status || '') !== 'Finished') {
            fields.push('live_url', 'live_iframe');
        }

        fields.forEach((field) => {
            if (!hasValue(merged[field]) && hasValue(secondary[field])) {
                merged[field] = secondary[field];
            }
        });

        return merged;
    };

    matches.forEach((match) => {
        const key = buildKey(match);
        if (!map.has(key)) {
            map.set(key, match);
            return;
        }

        const current = map.get(key);
        const currentUpdated = Date.parse(current.updated_at || '') || 0;
        const incomingUpdated = Date.parse(match.updated_at || '') || 0;

        let preferred = current;
        let secondary = match;

        if (
            incomingUpdated > currentUpdated ||
            (incomingUpdated === currentUpdated && completenessScore(match) > completenessScore(current))
        ) {
            preferred = match;
            secondary = current;
        }

        map.set(key, merge(preferred, secondary));
    });

    return Array.from(map.values());
}

function getLiveMinuteDisplay(match) {
    const possibleMinutes = [match.current_time, match.minute, match.match_time];
    const explicitMinute = possibleMinutes.find(value => value && String(value).trim() !== '' && !String(value).includes(':'));
    if (explicitMinute !== undefined) {
        return explicitMinute;
    }

    const scheduledClock = [match.match_time, match.details_match_time, match.match_time_detail]
        .find(value => value && String(value).includes(':'));

    if (scheduledClock) {
        return '0';
    }

    return match.match_time || '0';
}

function formatDate(date) {
    // Return YYYY-MM-DD based on the local parts of the provided Date object
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

function getDayName(date) {
    const days = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    return days[date.getDay()];
}

function getMatchStatusText(status) {
    if (!status) return 'لم تبدأ';

    // Normalize status to string and lowercase
    const s = String(status).trim().toLowerCase();

    // Live statuses
    if (['live', '1', '2', 'ht', '1h', '2h', 'et', 'p', 'pen'].includes(s)) return 'مباشر';

    // Finished statuses
    if (['finished', '3', 'ft', 'aet', 'ended'].includes(s)) return 'انتهت';

    // Postponed/Cancelled
    if (['postponed', 'ppd', 'cancelled', 'canc'].includes(s)) return 'مؤجلة';

    // Scheduled / Not Started (Explicit)
    if (['scheduled', 'ns', 'not started', '0'].includes(s)) return 'لم تبدأ';

    // Default: Return raw status
    return status;
}

// Lazy Loading for Images
let imageObserver = null;
function observeImages() {
    const images = document.querySelectorAll('img.lazy');
    if (images.length === 0) return;

    if (!imageObserver && 'IntersectionObserver' in window) {
        imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.classList.remove('lazy');
                        observer.unobserve(img);
                    }
                }
            });
        }, {
            rootMargin: '400px 0px'
        });
    }

    if (imageObserver) {
        images.forEach(img => imageObserver.observe(img));
    } else {
        // Fallback for older browsers
        images.forEach(img => {
            if (img.dataset.src) {
                img.src = img.dataset.src;
                img.classList.remove('lazy');
            }
        });
    }
}

function showLoading() {
    matchesContainer.innerHTML = `
        <div class="loading-state">
            <div class="spinner"></div>
            <p>جاري تحميل المباريات...</p>
        </div>
    `;
}

function getImageUrl(url) {
    const defaultLogo = 'assets/images/logo-font.png';
    if (!url || url === 'assets/images/logo-font.png') return defaultLogo;
    if (url.startsWith('http') || url.startsWith('https')) return url;
    // Remove leading slash if present
    const cleanUrl = url.startsWith('/') ? url.substring(1) : url;
    return IMG_BASE_URL + cleanUrl;
}

// Latest News Widget
async function loadLatestNews() {
    const container = document.getElementById('latest-news-widget-container');
    if (!container) return;

    renderLatestNewsSkeleton();

    try {
        const url = `${API_PROXY}?action=news&limit=1`;
        const response = await fetch(url);
        const data = await response.json();

        if (data.status && data.data && data.data.length > 0) {
            renderLatestNews(data.data[0]);
        } else {
            container.style.display = 'none';
        }
    } catch (error) {
        console.error('Error loading latest news:', error);
        container.style.display = 'none';
    }
}

function renderLatestNewsSkeleton() {
    const container = document.getElementById('latest-news-widget-container');
    if (!container) return;
    container.innerHTML = `
        <article class="news-card-mini latest-news-skeleton-item">
            <div class="news-card-mini__image skeleton">
                <div class="skeleton-img"></div>
            </div>
            <div class="news-card-mini__content">
                <h3 class="news-card-mini__title skeleton skeleton-title" style="height: 1.2rem;"></h3>
                <p class="news-card-mini__desc skeleton skeleton-text"></p>
            </div>
        </article>
    `;
}

function renderLatestNews(news) {
    const container = document.getElementById('latest-news-widget-container');
    const title = news.title;
    const body = news.body ? stripHtml(news.body).substring(0, 100) + '...' : '';
    const img = getImageUrl(news.image);
    const logo = window.SITE_LOGO || 'assets/images/logo-font.png';
    const appName = window.APP_NAME || 'هيا شوت';

    container.innerHTML = `
        <article class="news-card-mini" onclick="window.location.href='${window.generateNewsSlug(news)}'">
            <div class="news-card-mini__image">
                <img src="${img}" alt="${title}" onerror="this.src='assets/images/dark.webp'">
            </div>
            <div class="news-card-mini__content">
                <h3 class="news-card-mini__title">${title}</h3>
                <p class="news-card-mini__desc">${body}</p>
            </div>
        </article>
    `;
}

function stripHtml(html) {
    if (!html) return '';
    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = html;
    return tempDiv.textContent || tempDiv.innerText || '';
}

