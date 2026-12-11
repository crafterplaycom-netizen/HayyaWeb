// API Configuration (loaded from api-config.php)
const API_PROXY = window.API_PROXY || 'api_proxy.php';
const IMG_BASE_URL = window.IMG_BASE_URL;

// Format minutes to make extra time smaller
function formatMinutes(text) {
    if (!text) return '';
    return String(text).replace(/(\+\d+)/g, '<span class="extra-time">$1</span>');
}

function getLiveMinuteDisplay(match, details = {}) {
    const possibleMinutes = [details.match_time, match.current_time, match.minute, match.match_time];
    const explicitMinute = possibleMinutes.find(value => value && String(value).trim() !== '' && !String(value).includes(':'));
    if (explicitMinute !== undefined) {
        return explicitMinute;
    }

    const scheduledClock = [match.match_time, details.details_match_time, match.match_time_detail, details.match_time]
        .find(value => value && String(value).includes(':'));

    if (scheduledClock) {
        return '0';
    }

    return match.match_time || details.match_time || 'مباشر';
}

// Parse minute string (like "45+2") into a total number for sorting
function parseMinute(min) {
    if (!min) return 0;
    const s = String(min).replace(/'/g, '').trim();
    if (s.includes('+')) {
        const parts = s.split('+');
        return (parseInt(parts[0]) || 0) + (parseInt(parts[1]) || 0);
    }
    return parseInt(s) || 0;
}

document.addEventListener('DOMContentLoaded', () => {
    // Tab Switching Logic
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabPanes = document.querySelectorAll('.tab-pane');

    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            tabBtns.forEach(b => b.classList.remove('active'));
            tabPanes.forEach(p => p.classList.remove('active'));
            btn.classList.add('active');

            const tabId = btn.dataset.tab;
            const targetPane = document.getElementById(tabId);
            if (targetPane) {
                targetPane.classList.add('active');
                // Relocate Chat and handle sidebar details visibility
                const chatCard = document.getElementById('main-chat-card');
                const chatTabPane = document.getElementById('chat');
                const liveAnchor = document.getElementById('live-chat-anchor');
                const sidebarAnchor = document.getElementById('sidebar-chat-anchor');
                const detailsWidget = document.querySelector('.details-widget');
                const newsWidget = document.getElementById('latest-news-widget-container');
                const adsWidget = document.querySelector('.ads-widget');
                const matchHero = document.querySelector('.match-hero');
                const isDesktop = window.matchMedia('(min-width: 901px)').matches;
                const isMobile = window.matchMedia('(max-width: 768px)').matches;

                // Reset visibility and height by default
                if (detailsWidget) detailsWidget.style.display = '';
                if (newsWidget) newsWidget.style.display = '';
                if (adsWidget) adsWidget.style.display = '';
                if (matchHero) matchHero.style.display = '';
                if (chatCard) chatCard.style.height = '';

                if (tabId === 'chat') {
                    if (chatCard && chatTabPane && chatCard.parentElement !== chatTabPane) {
                        chatTabPane.appendChild(chatCard);
                        lastChatLength = -1;
                    }
                    initChat();
                } else if (tabId === 'live') {
                    if (matchHero && isMobile) {
                        matchHero.style.display = 'none';
                    }
                    const status = window.lastMatchData ? getMatchStatusText(window.lastMatchData.match_status || window.lastMatchData.status) : '';
                    if (status === 'مباشر' && chatCard) {
                        if (isDesktop && sidebarAnchor) {
                            if (chatCard.parentElement !== sidebarAnchor) {
                                sidebarAnchor.appendChild(chatCard);
                                lastChatLength = -1;
                            }
                            if (detailsWidget) detailsWidget.style.display = 'none';
                            if (newsWidget) newsWidget.style.display = 'none';
                            if (adsWidget) adsWidget.style.display = 'none';

                            const centerCol = document.querySelector('.match-center-column');
                            if (centerCol) chatCard.style.height = centerCol.offsetHeight + 'px';
                        } else if (liveAnchor) {
                            if (chatCard.parentElement !== liveAnchor) {
                                liveAnchor.appendChild(chatCard);
                                lastChatLength = -1;
                            }
                        }
                        initChat();
                    }
                } else {
                    if (chatCard && chatTabPane && chatCard.parentElement !== chatTabPane) {
                        chatTabPane.appendChild(chatCard);
                    }
                }
            }
        });
    });

    // Handle resize for chat location on live tab
    window.matchMedia('(min-width: 901px)').addEventListener('change', () => {
        const liveBtn = document.querySelector('[data-tab="live"]');
        if (liveBtn && liveBtn.classList.contains('active')) {
            liveBtn.click();
        }
    });

    // Handle height sync on window resize
    window.addEventListener('resize', () => {
        const liveBtn = document.querySelector('[data-tab="live"]');
        if (liveBtn && liveBtn.classList.contains('active')) {
            const chatCard = document.getElementById('main-chat-card');
            const centerCol = document.querySelector('.match-center-column');
            const isDesktop = window.matchMedia('(min-width: 901px)').matches;
            if (isDesktop && chatCard && centerCol && chatCard.parentElement && chatCard.parentElement.id === 'sidebar-chat-anchor') {
                chatCard.style.height = centerCol.offsetHeight + 'px';
            }
        }
    });

    // Listen for Timezone Changes
    window.addEventListener('timezoneChanged', () => {
        if (window.lastMatchData) {
            renderMatchDetails(window.lastMatchData);
        }
    });

    // Initialize Tab Drag and Fade
    initTabScroll();

    // Load Match Data
    const urlParams = new URLSearchParams(window.location.search);
    const slug = window.MATCH_SLUG || urlParams.get('slug');
    const rawId = (window.MATCH_ID && window.MATCH_ID !== 'null') ? window.MATCH_ID : (urlParams.get('match_id') || urlParams.get('id'));
    const matchId = window.decryptMatchId ? window.decryptMatchId(rawId) : rawId;

    if (slug) {
        getMatchDetailsBySlug(slug);
    } else if (matchId && !isNaN(matchId) && parseInt(matchId) > 0) {
        getMatchDetails(parseInt(matchId));
    } else {
        document.getElementById('match-hero').innerHTML = '<div class="loading-state"><p>معرف المباراة غير صالح.</p></div>';
    }

    // Load Latest News Widget
    loadLatestNews();

    // Mobile tabs sticky observer
    initMobileStickyTabs();
});

async function getMatchDetailsBySlug(slug) {
    if (!slug) return;
    renderDetailsSkeleton();

    // 1. Extract date from slug (ends with DD-MM-YYYY)
    const parts = slug.split('-');
    if (parts.length < 3) {
        document.getElementById('match-hero').innerHTML = '<div class="loading-state"><p>رابط غير صالح.</p></div>';
        return;
    }

    const year = parts.pop();
    const month = parts.pop();
    const day = parts.pop();

    // Simple validation
    if (isNaN(year) || isNaN(month) || isNaN(day)) {
        document.getElementById('match-hero').innerHTML = '<div class="loading-state"><p>تنسيق الرابط غير صحيح.</p></div>';
        return;
    }

    const dateFormatted = `${year}-${month}-${day}`; // YYYY-MM-DD for API

    try {
        // 2. Fetch all matches for that date
        const response = await fetch(`${API_PROXY}?action=matches&date=${dateFormatted}`);
        const data = await response.json();

        if (data.status && data.data && data.data.length > 0) {
            // 3. Find the matching match
            const match = data.data.find(m => {
                const s = window.generateMatchSlug(m);
                return s === slug;
            });

            if (match) {
                // Now we have the match ID, fetch its full details
                getMatchDetails(match.match_id || match.id);
                return;
            }
        }

        document.getElementById('match-hero').innerHTML = '<div class="loading-state"><p>عذراً، لم يتم العثور على المباراة.</p></div>';
    } catch (error) {
        console.error('Fetch Error:', error);
        document.getElementById('match-hero').innerHTML = '<div class="loading-state"><p>حدث خطأ في الاتصال.</p></div>';
    }
}

// Skeleton Loaders
// Skeleton Loaders
function renderDetailsSkeleton() {
    // 1. Hero Skeleton (Inner elements + Container effect)
    const hero = document.getElementById('match-hero');
    if (hero) {
        hero.classList.add('skeleton'); // Add container skeleton class for background effect
        hero.style.minHeight = '280px';
        hero.style.borderRadius = '15px';
        hero.innerHTML = `
            <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; gap: 1.5rem; padding-top: 1rem;">
                <div class="skeleton skeleton-text" style="width: 150px; height: 15px;"></div>
                <div style="display: flex; align-items: center; gap: 3rem; width: 100%; justify-content: center;">
                     <div style="display: flex; flex-direction: column; align-items: center; gap: 0.5rem;">
                        <div class="skeleton skeleton-circle" style="width: 60px; height: 60px;"></div>
                        <div class="skeleton skeleton-text" style="width: 80px;"></div>
                     </div>
                     <div class="skeleton" style="width: 80px; height: 40px; border-radius: 8px;"></div>
                     <div style="display: flex; flex-direction: column; align-items: center; gap: 0.5rem;">
                        <div class="skeleton skeleton-circle" style="width: 60px; height: 60px;"></div>
                        <div class="skeleton skeleton-text" style="width: 80px;"></div>
                     </div>
                </div>
                <div class="skeleton skeleton-text" style="width: 200px; height: 15px;"></div>
            </div>
        `;
    }

    // 2. Sidebar Skeleton (Inner list items)
    const sidebarWidget = document.querySelector('.details-widget');
    if (sidebarWidget) {
        sidebarWidget.style.display = 'block';
        // Cleanup potential previous placeholder
        const ph = document.getElementById('sidebar-skeleton');
        if (ph) ph.remove();

        // Hide the H3 title during loading
        const title = sidebarWidget.querySelector('h3');
        if (title) title.style.display = 'none';

        const list = document.getElementById('match-info-list');
        if (list) {
            list.innerHTML = '';
            for (let i = 0; i < 6; i++) {
                list.innerHTML += `
                     <li style="display: flex; justify-content: space-between; align-items: center; padding: 12px 0;">
                        <div class="skeleton skeleton-text" style="width: 30%;"></div>
                        <div class="skeleton skeleton-text" style="width: 45%;"></div>
                     </li>
                `;
            }
        }
    }

    // 3. Center Column Skeleton (Target individual sections to preserve structure)
    // Summary
    const summary = document.getElementById('match-summary-content');
    if (summary) {
        summary.innerHTML = '<div class="skeleton" style="width: 100%; height: 120px; border-radius: 8px; margin-bottom: 1rem;"></div><div class="skeleton" style="width: 100%; height: 120px; border-radius: 8px;"></div>';
    }

    // Standings
    const standingsBody = document.getElementById('standings-body');
    if (standingsBody) {
        let rows = '';
        for (let i = 0; i < 6; i++) {
            rows += `
                <tr>
                    <td colspan="9">
                        <div class="skeleton" style="width: 100%; height: 35px; border-radius: 4px;"></div>
                    </td>
                </tr>
            `;
        }
        standingsBody.innerHTML = rows;
    }

    // Events
    const eventsList = document.getElementById('match-events-list');
    if (eventsList) {
        eventsList.innerHTML = '<div class="skeleton" style="width: 100%; height: 300px; border-radius: 8px;"></div>';
    }

    // Lineup
    const lineupContent = document.getElementById('match-lineup-content');
    if (lineupContent) {
        lineupContent.innerHTML = '<div class="skeleton" style="width: 100%; height: 400px; border-radius: 8px;"></div>';
    }

    // Make sure center column is visible if it was hidden
    const centerCol = document.querySelector('.match-center-column');
    if (centerCol) centerCol.style.display = 'block';

    const centerPh = document.getElementById('center-col-skeleton');
    if (centerPh) centerPh.remove();
}

async function getMatchDetails(matchId) {
    renderDetailsSkeleton();

    try {
        const response = await fetch(`${API_PROXY}?action=match&id=${matchId}&include_standings=true&include_statistics=true&include_news=true&include_previous_meetings=true`);
        const data = await response.json();

        if (data.status && data.data) {
            window.lastMatchData = data.data;
            renderMatchDetails(data.data);
        } else {
            console.error('API Error:', data.message);
            document.getElementById('match-hero').innerHTML = '<div class="loading-state"><p>عذراً، لم يتم العثور على المباراة.</p></div>';
        }
    } catch (error) {
        console.error('Fetch Error:', error);
        document.getElementById('match-hero').innerHTML = '<div class="loading-state"><p>حدث خطأ في الاتصال.</p></div>';
    }
}

function updateSEOMetadata(match) {
    if (!match) return;
    const home = match.home_team_ar || match.localTeamNameAr || match.home_name_ar || match.team_home_name_ar || match.home_team || match.localTeamName || 'فريق';
    const away = match.away_team_ar || match.visitorTeamNameAr || match.away_name_ar || match.team_away_name_ar || match.away_team || match.visitorTeamName || 'فريق';
    const appName = window.APP_NAME || 'هيا شوت';

    // Date formatting (DD-MM-YYYY)
    let dateStr = '';
    const details = match.match_details || {};
    const rawDate = details.match_date || match.match_date || (typeof window.formatDate === 'function' && typeof window.currentDate !== 'undefined' ? window.formatDate(window.currentDate) : '');
    if (rawDate && rawDate.includes('-')) {
        const parts = rawDate.split('-');
        if (parts.length === 3) {
            dateStr = parts[0].length === 4 ? `${parts[2]}-${parts[1]}-${parts[0]}` : rawDate;
        }
    } else {
        const d = new Date();
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        dateStr = `${day}-${m}-${y}`;
    }

    // Format: مشاهدة مباراة [الفريق الأول] ضد [الفريق الثاني] بث مباشر اليوم [التاريخ] - [اسم الموقع]
    const title = `مشاهدة مباراة ${home} ضد ${away} بث مباشر اليوم ${dateStr} - ${appName}`;
    document.title = title;

    // Meta Description: شاهد مباراة [الفريق الأول] ضد [الفريق الثاني] بث مباشر اليوم [التاريخ] بتوقيت المغرب، تعرف على التشكيلة المتوقعة والقنوات الناقلة على [اسم الموقع].
    const description = `شاهد مباراة ${home} ضد ${away} بث مباشر اليوم ${dateStr} بتوقيت المغرب، تعرف على التشكيلة المتوقعة والقنوات الناقلة على ${appName}.`;
    const metaDesc = document.querySelector('meta[name="description"]');
    if (metaDesc) {
        metaDesc.setAttribute('content', description);
    }
}
function renderMatchDetails(match) {
    // Parse match_details if it's a string
    if (match.match_details && typeof match.match_details === 'string') {
        try { match.match_details = JSON.parse(match.match_details); } catch (e) { }
    }

    // Dynamic SEO Update
    updateSEOMetadata(match);

    // Restore sidebar title visibility
    const sidebarWidget = document.querySelector('.details-widget');
    if (sidebarWidget) {
        const title = sidebarWidget.querySelector('h3');
        if (title) title.style.display = '';
    }

    // Rescue tabs before wiping hero (Critical for mobile view re-renders)
    const tabs = document.querySelector('.match-tabs');
    const tabsContainer = document.querySelector('.tabs-container');
    const hero = document.getElementById('match-hero');

    if (tabs && hero && tabs.parentElement === hero && tabsContainer) {
        tabsContainer.appendChild(tabs);
        tabs.classList.remove('mobile-nav-in-hero');
    }

    // 1. Render Hero
    renderHero(match);

    // 2. Render Sidebar Details
    renderSidebarDetails(match);

    // 3. Render Standings
    renderStandings(match.standings, match);

    // 4. Render Lineups
    renderLineups(match);

    // 5. Render Events
    renderEvents(match.events, match);

    // 6. Render Summary Content (Details Tab)
    renderSummaryContent(match);
    renderQuickEvents(match.events, match);

    // 7. Render H2H and Recent Form
    renderH2H(match);
    renderRecentForm(match);
    renderMiniStandings(match);
    renderTacticsAndManagers(match);
    renderStatistics(match);

    // 8. Render Live Stream
    renderLiveStream(match);

    // Auto-switch to Live tab if match is LIVE and move chat there
    const status = getMatchStatusText(match.match_status || match.status);
    const chatCard = document.getElementById('main-chat-card');
    const liveAnchor = document.getElementById('live-chat-anchor');
    const chatTabPane = document.getElementById('chat');

    if (status === 'مباشر') {
        const liveBtn = document.querySelector('[data-tab="live"]');
        if (liveBtn) liveBtn.click();
    } else {
        if (chatCard && chatTabPane && chatCard.parentElement !== chatTabPane) {
            chatTabPane.appendChild(chatCard);
        }
    }

    // Handle mobile tabs placement
    // moveTabsForMobile(); // Disabled in favor of CSS solution
}

function renderHero(match) {
    const hero = document.getElementById('match-hero');
    if (hero) {
        hero.classList.remove('skeleton');
        hero.style.minHeight = '';
        hero.style.borderRadius = '';
    }
    const homeName = match.home_team_ar || match.home_team || match.home_team_en;
    const awayName = match.away_team_ar || match.away_team || match.away_team_en;
    const homeLogo = getImageUrl(match.home_team_logo || match.home_logo);
    const awayLogo = getImageUrl(match.away_team_logo || match.away_logo);

    const statusText = getMatchStatusText(match.match_status || match.status);
    const isFinished = statusText === 'انتهت';
    const isLive = statusText === 'مباشر';

    const statusType = String(match.match_status || match.status || '').toLowerCase();
    let middleStatus = '-';


    if (isLive) {
        if (statusType === 'ht' || statusType === 'half-time') {
            middleStatus = 'إستراحة';
        } else {
            // Parse match_details if it's a string
            let details = match.match_details || {};
            if (typeof details === 'string' && details.trim() !== '') {
                try { details = JSON.parse(details); } catch (e) { }
            }

            // Identify Live Minute: Check multiple sources
            // Priority 1: Fields without colons (typical for minutes)
            let liveTime = getLiveMinuteDisplay(match, details);

            // Format: add ' if numeric
            if (liveTime !== 'مباشر' && liveTime !== 'إستراحة') {
                let clean = String(liveTime).replace(/'/g, '').trim();
                if (!isNaN(clean) && clean !== '' && !String(liveTime).includes(':')) {
                    liveTime = clean + "'";
                } else {
                    // If it contains a color or is not a number, just format it (extra time etc)
                    liveTime = formatMinutes(liveTime);
                }
            }

            middleStatus = liveTime;
        }
    } else if (isFinished) {
        middleStatus = 'انتهت';
    } else if (['postponed', 'pst', 'delayed'].includes(statusType)) {
        middleStatus = 'مؤجلة';
    } else if (['cancelled', 'can', 'abd', 'abandoned'].includes(statusType)) {
        middleStatus = 'ملغاة';
    }

    const showScore = isLive || isFinished || (middleStatus !== '-' && match.score_home !== undefined);

    middleStatus = formatMinutes(middleStatus);
    let details = match.match_details || {};
    if (typeof details === 'string' && details.trim() !== '') {
        try { details = JSON.parse(details); } catch (e) { }
    }

    // Top display time (Kickoff) should look for a value with a colon (:)
    const timeSources = [details.details_match_time, match.match_time_detail, match.match_time, details.match_time];
    let displayTime = timeSources.find(s => s && String(s).includes(':')) || '';

    // Fallback if no colon found
    if (!displayTime) displayTime = details.details_match_time || match.match_time || '';

    const displayDate = details.match_date || match.match_date || '';

    // --- Timezone Intelligence ---
    if (typeof TimezoneManager !== 'undefined') {
        displayTime = TimezoneManager.convertToLocalTime(displayTime);
    }

    // Attempt to extract scorers from events
    // ... (rest of the scorers logic stays the same) ...
    // Note: I will only replace the specific block to be safe.

    // Actually, I should just replace the part that handles displayTime and the countdown HTML.

    // Let's refine the ReplacementContent to be precise.

    let scorersHtml = '';
    if (match.events && match.events.length > 0) {
        // Filter out cancelled goals from the top scorers display
        const goals = match.events.filter(e => {
            const type = (e.type || e.event_type || '').toLowerCase();
            const detail = (e.event_details || e.detail || '').toLowerCase();
            const isGoal = type === 'goal' || type.includes('goal');
            const isCancelled = type.includes('cancel') || detail.includes('ملغي') || detail.includes('cancel');
            return isGoal && !isCancelled;
        });

        if (goals.length > 0) {
            const homeId = String(match.home_team_id || match.homeTeamId || '');
            const awayId = String(match.away_team_id || match.awayTeamId || '');

            const processGoals = (goalList, isAway = false) => {
                return goalList.map(g => {
                    const name = g.player_name || g.player || 'Unknown';
                    const minute = g.time || g.event_minute || '';
                    const detail = (g.event_details || g.detail || '').toLowerCase();
                    const type = (g.event_type || g.type || '').toUpperCase();

                    const isOwnGoal = (type === 'OWN_GOAL' || detail.includes('مرماه') || detail.includes('own_goal'));

                    // For the hero section, we don't color it red anymore as per second request
                    let subText = '';
                    if (isOwnGoal) subText = ' (هدف في مرماه)';

                    const minsHtml = `<span class="scorer-mins">(${formatMinutes(minute)}')</span>`;

                    if (isAway) {
                        return `<span>${minsHtml} ${name}${subText}</span>`;
                    }
                    return `<span>${name}${subText} ${minsHtml}</span>`;
                }).join('');
            };

            const homeGoalsRaw = goals.filter(g => {
                const side = String(g.team_side || g.side || g.team || '').toLowerCase();
                const tid = String(g.team_id || g.teamid || '');
                const isHome = side === 'home' || side === 'local' || side === '1' || (tid && tid === homeId);
                return isHome;
            });

            const awayGoalsRaw = goals.filter(g => {
                const side = String(g.team_side || g.side || g.team || '').toLowerCase();
                const tid = String(g.team_id || g.teamid || '');
                const isAway = side === 'away' || side === 'visitor' || side === '2' || (tid && tid === awayId);
                return isAway;
            });

            const homeGoalsHtml = processGoals(homeGoalsRaw, false);
            const awayGoalsHtml = processGoals(awayGoalsRaw, true);

            if (homeGoalsHtml || awayGoalsHtml) {
                scorersHtml = `
                <div class="scorers">
                    <div class="home-scorers">${homeGoalsHtml}</div>
                    <div class="away-scorers">${awayGoalsHtml}</div>
                </div>`;
            }
        }
    }

    // Apply live styling (color/animation) if the match is live, regardless of whether it's a minute or text
    const isLiveMinute = isLive;

    hero.innerHTML = `
        <div class="match-score-card">
            <div class="team team-home">
                <img src="${homeLogo}" alt="${homeName}" onerror="this.src='assets/images/default.png'">
                <h3>${homeName}</h3>
            </div>
            <div class="score-info">
                <div class="match-time-top">${displayTime}</div>
                ${showScore ? `
                    <div class="score">
                        <span class="score-num ${parseInt(match.score_home) > parseInt(match.score_away) ? 'winning-score' : ''}">${match.score_home}</span>
                        <span class="score-divider ${isLiveMinute ? 'is-live-minute' : ''}">${middleStatus}</span>
                        <span class="score-num ${parseInt(match.score_away) > parseInt(match.score_home) ? 'winning-score' : ''}">${match.score_away}</span>
                    </div>
                ` : `
                    <div id="match-countdown" class="match-hero-countdown" data-date="${displayDate}" data-time="${displayTime}">
                        --:--:--
                    </div>
                    <div id="match-days-left" class="match-days-left"></div>
                `}
            </div>
            <div class="team team-away">
                <img src="${awayLogo}" alt="${awayName}" onerror="this.src='assets/images/default.png'">
                <h3>${awayName}</h3>
            </div>
        </div>
        ${scorersHtml}
    `;

    if (!isFinished && !isLive) {
        startCountdown();
    }
}

function startCountdown() {
    const countdownEl = document.getElementById('match-countdown');
    if (!countdownEl) return;

    const mDate = countdownEl.dataset.date;
    const mTime = countdownEl.dataset.time;

    if (!mDate || !mTime) return;

    // Handle Arabic AM/PM and convert to 24h format for Date object
    let [hours, minutes] = mTime.replace(/[^\d:]/g, '').split(':').map(Number);
    if (mTime.includes('مساءً') && hours < 12) hours += 12;
    else if (mTime.includes('صباحاً') && hours === 12) hours = 0;

    const formattedTime = `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:00`;

    // Parse date safely
    const targetDate = new Date(`${mDate.replace(/\//g, '-')}T${formattedTime}`);

    const updateTimer = () => {
        const now = new Date();
        const diff = targetDate - now;

        if (diff <= 0) {
            countdownEl.innerHTML = '<span class="started-status">بدأت المباراة</span>';
            const daysEl = document.getElementById('match-days-left');
            if (daysEl) daysEl.style.display = 'none';
            return;
        }

        const hTotal = Math.floor(diff / (1000 * 60 * 60));
        const days = Math.floor(hTotal / 24);
        const h = hTotal % 24;
        const m = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        const s = Math.floor((diff % (1000 * 60)) / 1000);

        countdownEl.innerHTML = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;

        const daysEl = document.getElementById('match-days-left');
        if (daysEl && days > 0) {
            daysEl.innerHTML = `متبقي ${days} ${days === 1 ? 'يوم' : (days > 2 && days < 11 ? 'أيام' : 'يوم')}`;
        }
    };

    updateTimer();
    const interval = setInterval(() => {
        if (!document.getElementById('match-countdown')) {
            clearInterval(interval);
            return;
        }
        updateTimer();
    }, 1000);
}

function renderSidebarDetails(match) {
    const list = document.getElementById('match-info-list');
    let html = '';

    const addDetail = (label, value) => {
        if (!value || value === '-' || value === 'غير محدد' || value === 'غير معروف') return;
        html += `
            <li>
                <div class="detail-text">
                    <span class="detail-label">${label}</span>
                    <span class="detail-value">${value}</span>
                </div>
            </li>
        `;
    };

    const details = match.match_details || {};
    addDetail('البطولة', details.league_name || match.league_name_ar || match.league_name);

    addDetail('ملعب ', details.stadium || match.stadium_name || match.venue);
    addDetail('القناة', details.channel || match.channel || match.match_channel || match.channel_name);

    // Referee logic
    const referee = (() => {
        let raw = details.referee || match.referee;
        if (!raw) return null;

        let parsed = null;
        try {
            parsed = typeof raw === 'string' ? JSON.parse(raw) : raw;
            // Handle double-encoded JSON
            if (typeof parsed === 'string' && (parsed.trim().startsWith('[') || parsed.trim().startsWith('{'))) {
                parsed = JSON.parse(parsed);
            }
        } catch (e) {
            // Regex fallback for truncated or malformed JSON
            const nameMatch = /"name"\s*:\s*"([^"]+)"/.exec(String(raw));
            if (nameMatch && nameMatch[1]) return nameMatch[1];
            return typeof raw === 'string' && raw.length > 100 ? raw.substring(0, 50) + '...' : raw;
        }

        if (Array.isArray(parsed) && parsed.length > 0) {
            const main = parsed.find(r => r.type === 'حكم الساحة' || r.type === 'Main Referee') || parsed[0];
            return main.name || main.player_name || main;
        }

        if (typeof parsed === 'object' && parsed !== null) {
            return parsed.name || parsed.player_name || parsed;
        }

        return parsed;
    })();
    addDetail('الحكم', referee);

    // Time logic
    const time = (() => {
        let fullTime = details.details_match_time || details.match_time || match.details_match_time || match.match_time || '';
        if (!fullTime || fullTime === '-') return null;
        if (typeof TimezoneManager !== 'undefined') {
            return TimezoneManager.convertToLocalTime(fullTime);
        }
        return fullTime;
    })();
    addDetail('وقت المباراة', time);

    // Date logic
    let formattedDate = null;
    const rawDate = details.match_date || match.match_date;
    if (rawDate && rawDate !== '-') {
        try {
            const dateObj = new Date(rawDate);
            const days = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
            formattedDate = `${days[dateObj.getDay()]} ${rawDate}`;
        } catch (e) {
            formattedDate = rawDate;
        }
    }
    addDetail('تاريخ المباراة', formattedDate);

    if (!html) {
        list.innerHTML = `
            <div style="list-style: none; width: 100%;">
                <div class="no-data" style="text-align: center; padding: 2rem; color: var(--text-secondary); display: flex; flex-direction: column; align-items: center; justify-content: center;">
                    <span class="material-icons-round" style="font-size: 48px; margin-bottom: 1rem; opacity: 0.5;"><i class="fa-solid fa-info"></i></span>
                    <p style="margin: 0;">لا توجد تفاصيل لهذه المباراة.</p>
                </div>
            </div>
        `;
    } else {
        list.innerHTML = html;
    }
}

function renderSummaryContent(match) {
    const summaryContainer = document.getElementById('match-summary-content');
    if (!summaryContainer) return;

    let htmlEntries = '';
    const addEntry = (label, value) => {
        if (!value || value === '-' || value === 'غير محدد' || value === 'غير معروف') return;
        htmlEntries += `
            <div class="summary-item">
                <span class="summary-label">${label}</span>
                <span class="summary-value">${value}</span>
            </div>
        `;
    };

    const details = match.match_details || {};
    addEntry('البطولة', details.league_name || match.league_name_ar || match.league_name);

    addEntry('ملعب المباراة', details.stadium || match.stadium_name || match.venue);
    addEntry('القناة', details.channel || match.channel || match.match_channel || match.channel_name);

    // Referee logic
    const referee = (() => {
        let raw = details.referee || match.referee;
        if (!raw) return null;

        let parsed = null;
        try {
            parsed = typeof raw === 'string' ? JSON.parse(raw) : raw;
            // Handle double-encoded JSON
            if (typeof parsed === 'string' && (parsed.trim().startsWith('[') || parsed.trim().startsWith('{'))) {
                parsed = JSON.parse(parsed);
            }
        } catch (e) {
            // Regex fallback for truncated or malformed JSON
            const nameMatch = /"name"\s*:\s*"([^"]+)"/.exec(String(raw));
            if (nameMatch && nameMatch[1]) return nameMatch[1];
            return typeof raw === 'string' && raw.length > 100 ? raw.substring(0, 50) + '...' : raw;
        }

        if (Array.isArray(parsed) && parsed.length > 0) {
            const main = parsed.find(r => r.type === 'حكم الساحة' || r.type === 'Main Referee') || parsed[0];
            return main.name || main.player_name || main;
        }

        if (typeof parsed === 'object' && parsed !== null) {
            return parsed.name || parsed.player_name || parsed;
        }

        return parsed;
    })();
    addEntry('الحكم', referee);

    // Time logic
    const time = (() => {
        let fullTime = details.details_match_time || details.match_time || match.details_match_time || match.match_time || '';
        if (!fullTime || fullTime === '-') return null;
        if (typeof TimezoneManager !== 'undefined') {
            return TimezoneManager.convertToLocalTime(fullTime);
        }
        return fullTime;
    })();
    addEntry('وقت المباراة', time);

    // Date logic
    let formattedDate = null;
    const rawDate = details.match_date || match.match_date;
    if (rawDate && rawDate !== '-') {
        try {
            const dateObj = new Date(rawDate);
            const days = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
            formattedDate = `${days[dateObj.getDay()]} ${rawDate}`;
        } catch (e) {
            formattedDate = rawDate;
        }
    }
    addEntry('تاريخ المباراة', formattedDate);

    if (!htmlEntries) {
        summaryContainer.innerHTML = `
            <div class="no-data" style="text-align: center; padding: 4rem 2rem; color: var(--text-secondary); width: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                <span class="material-icons-round" style="font-size: 64px; margin-bottom: 1rem; opacity: 0.5;"><i class="fa-solid fa-bars-staggered"></i></span>
                <p style="font-size: 1.1rem; margin: 0;">لا توجد تفاصيل متاحة لهذه المباراة حالياً.</p>
            </div>
        `;
    } else {
        summaryContainer.innerHTML = `
            <div class="summary-header">معلومات اللقاء</div>
            <div class="summary-details-list">
                ${htmlEntries}
            </div>
        `;
    }
}

function renderH2H(match) {
    const container = document.getElementById('h2h-section');
    if (!container) return;

    let prevData = match.previous_meetings || match.previous_matches_data;
    if (typeof prevData === 'string') {
        try { prevData = JSON.parse(prevData); } catch (e) { prevData = null; }
    }

    if (!prevData || !prevData.h2h || !prevData.h2h.matches || prevData.h2h.matches.length === 0) {
        container.style.display = 'none';
        return;
    }

    const h2h = prevData.h2h;
    let matches = [...(h2h.matches || [])];

    // Identify current match status
    const statusText = getMatchStatusText(match.match_status || match.status);
    const isFinished = statusText === 'انتهت';

    if (isFinished) {
        const homeScore = parseInt(match.score_home || match.home_score || 0);
        const awayScore = parseInt(match.score_away || match.away_score || 0);

        const currentMatchObj = {
            home_team: match.home_team_ar || match.home_team,
            away_team: match.away_team_ar || match.away_team,
            score_home: homeScore,
            score_away: awayScore,
            date: match.match_date,
            isCurrent: true
        };
        matches.unshift(currentMatchObj);
    }

    // RECALCULATE STATS BASED ON TEAM NAMES
    let teamAWins = 0;
    let teamBWins = 0;
    let draws = 0;

    const hA = (match.home_team_ar || '').trim().toLowerCase();
    const hE = (match.home_team_en || match.home_team || '').trim().toLowerCase();
    const aA = (match.away_team_ar || '').trim().toLowerCase();
    const aE = (match.away_team_en || match.away_team || '').trim().toLowerCase();

    const isCurrentHome = (n) => {
        if (!n) return false;
        const _n = String(n).trim().toLowerCase();
        return _n === hA || _n === hE;
    };
    const isCurrentAway = (n) => {
        if (!n) return false;
        const _n = String(n).trim().toLowerCase();
        return _n === aA || _n === aE;
    };

    // Helper to get favorite matches from storage
    const getFavs = () => {
        try {
            return JSON.parse(localStorage.getItem('h2h_favorites') || '[]');
        } catch (e) { return []; }
    };
    const favs = getFavs();

    // ID helper for matches
    const getMatchId = (m) => {
        const date = m.date || m.match_date || '';
        return `${m.home_team}_${m.away_team}_${date}`.replace(/\s+/g, '_');
    };

    matches.forEach(m => {
        const sH = parseInt(m.score_home);
        const sA = parseInt(m.score_away);
        if (isNaN(sH) || isNaN(sA)) return;

        if (sH > sA) {
            if (isCurrentHome(m.home_team)) teamAWins++;
            else if (isCurrentAway(m.home_team)) teamBWins++;
        } else if (sA > sH) {
            if (isCurrentHome(m.away_team)) teamAWins++;
            else if (isCurrentAway(m.away_team)) teamBWins++;
        } else {
            draws++;
        }
    });

    // FINAL SORT: Favorites first
    matches.sort((a, b) => {
        const aId = getMatchId(a);
        const bId = getMatchId(b);
        const aFav = favs.includes(aId) ? 1 : 0;
        const bFav = favs.includes(bId) ? 1 : 0;
        if (aFav !== bFav) return bFav - aFav;
        return 0; // Maintain original chronological order otherwise
    });

    const totalMatches = teamAWins + teamBWins + draws;

    const winAPercent = totalMatches > 0 ? (teamAWins / totalMatches) * 100 : 0;
    const drawPercent = totalMatches > 0 ? (draws / totalMatches) * 100 : 0;
    const winBPercent = totalMatches > 0 ? (teamBWins / totalMatches) * 100 : 0;

    container.innerHTML = `
        <div class="summary-header">آخر لقاءات جمعت الفريقين</div>
        <div class="h2h-card">
            <!-- New H2H Stats Bar Design -->
            <div class="h2h-visual-stats">
                <div class="h2h-images-row">
                    <img src="${getImageUrl(match.home_logo)}" class="h2h-team-logo" alt="${match.home_team}">
                    <div class="h2h-total-matches">إجمالي المواجهات (${totalMatches})</div>
                    <img src="${getImageUrl(match.away_logo)}" class="h2h-team-logo" alt="${match.away_team}">
                </div>
                
                <div class="h2h-distribution-bar">
                    <div class="dist-segment win-a" style="width: ${winAPercent}%"></div>
                    <div class="dist-segment draw" style="width: ${drawPercent}%"></div>
                    <div class="dist-segment win-b" style="width: ${winBPercent}%"></div>
                </div>

                <div class="h2h-stats-labels">
                    <div class="h2h-stat-item stat-win-a">
                        <span class="count">${teamAWins}</span> فاز 
                        <span class="percent">${winAPercent.toFixed(0)}%</span>
                    </div>
                    <div class="h2h-stat-item stat-draw">
                        <span class="count">${draws}</span> تعادل 
                        <span class="percent">${drawPercent.toFixed(0)}%</span>
                    </div>
                    <div class="h2h-stat-item stat-win-b">
                        <span class="percent">${winBPercent.toFixed(0)}%</span>
                        فاز 
                        <span class="count">${teamBWins}</span>
                    </div>
                </div>
            </div>

            <div class="h2h-table">
                ${matches.map(m => {
        const mUniqueId = getMatchId(m);
        const isFav = favs.includes(mUniqueId);

        // Logic to find logos based on names
        let hLogo = '';
        let aLogo = '';

        const matchHomeAr = match.home_team_ar;
        const matchAwayAr = match.away_team_ar;
        const matchHomeEn = match.home_team_en || match.home_team;
        const matchAwayEn = match.away_team_en || match.away_team;

        if (m.home_team === matchHomeAr || m.home_team === matchHomeEn) hLogo = match.home_logo;
        else if (m.home_team === matchAwayAr || m.home_team === matchAwayEn) hLogo = match.away_logo;

        if (m.away_team === matchHomeAr || m.away_team === matchHomeEn) aLogo = match.home_logo;
        else if (m.away_team === matchAwayAr || m.away_team === matchAwayEn) aLogo = match.away_logo;

        const year = m.date ? m.date.split('-')[0] : (m.match_date ? m.match_date.split('-')[0] : '');

        return `
                        <div class="h2h-row-v2">
                            <div class="h2h-fav ${isFav ? 'active' : ''}" onclick="toggleH2HFavorite('${mUniqueId}')">
                                <i class="${isFav ? 'fa-solid' : 'fa-regular'} fa-star"></i>
                            </div>
                            <div class="h2h-match-content">
                                <div class="h2h-team-side home">
                                    <span class="h2h-team-name">${m.home_team}</span>
                                    <img src="${getImageUrl(hLogo)}" class="h2h-mini-logo" alt="">
                                </div>
                                <div class="h2h-score-box">
                                    <span class="${parseInt(m.score_home) > parseInt(m.score_away) ? 'winner' : ''}">${m.score_home}</span>
                                    <span class="score-sep">-</span>
                                    <span class="${parseInt(m.score_away) > parseInt(m.score_home) ? 'winner' : ''}">${m.score_away}</span>
                                </div>
                                <div class="h2h-team-side away">
                                    <img src="${getImageUrl(aLogo)}" class="h2h-mini-logo" alt="">
                                    <span class="h2h-team-name">${m.away_team}</span>
                                </div>
                            </div>
                            <div class="h2h-year">${year}</div>
                        </div>
                    `;
    }).join('')}
            </div>
        </div>
    `;
    container.style.display = 'block';
}

function toggleH2HFavorite(matchId) {
    let favs = [];
    try {
        favs = JSON.parse(localStorage.getItem('h2h_favorites') || '[]');
    } catch (e) { }

    const index = favs.indexOf(matchId);
    if (index > -1) {
        favs.splice(index, 1);
    } else {
        favs.push(matchId);
    }

    localStorage.setItem('h2h_favorites', JSON.stringify(favs));

    // Refresh only H2H section if data is available
    if (window.lastMatchData) {
        renderH2H(window.lastMatchData);
    }
}

function renderRecentForm(match) {
    const container = document.getElementById('recent-form-section');
    if (!container) return;

    let prevData = match.previous_meetings || match.previous_matches_data;
    if (typeof prevData === 'string') {
        try { prevData = JSON.parse(prevData); } catch (e) { prevData = null; }
    }

    if (!prevData || (!prevData.teamA && !prevData.teamB)) {
        container.style.display = 'none';
        return;
    }

    const teamAResults = (prevData.teamA && prevData.teamA.results) || [];
    const teamBResults = (prevData.teamB && prevData.teamB.results) || [];

    // Check if match is finished to display more results
    const status = getMatchStatusText(match.match_status || match.status);
    const isFinished = status === 'انتهت';
    const displayCount = isFinished ? 10 : 5;

    const getFormHtml = (results) => {
        // Reverse to show the most recent match on the right side
        return results.slice(0, displayCount).reverse().map(r => {
            let resClass = 'draw';
            let resChar = 'ت';
            if (r.result === 'WIN') { resClass = 'win'; resChar = 'ف'; }
            else if (r.result === 'LOSE') { resClass = 'lose'; resChar = 'خ'; }

            return `<span class="form-circle ${resClass}">${resChar}</span>`;
        }).join('');
    };

    container.innerHTML = `
        <div class="summary-header">اخر ${displayCount} مباريات لكل فريق</div>
        <div class="form-card">
            <div class="form-row">
                <!-- Team A (Home) - Right Side in RTL -->
                <div class="recent-form-group">
                    <img src="${getImageUrl(match.home_logo)}" class="form-team-logo-mini" alt="">
                    <div class="form-circles-ltr">${getFormHtml(teamAResults)}</div>
                </div>
                <!-- Team B (Away) - Left Side in RTL -->
                <div class="recent-form-group">
                    <div class="form-circles-ltr">${getFormHtml(teamBResults)}</div>
                    <img src="${getImageUrl(match.away_logo)}" class="form-team-logo-mini" alt="">
                </div>
            </div>
        </div>
    `;
    container.style.display = 'block';
}

function renderMiniStandings(match) {
    const container = document.getElementById('mini-standings-section');
    if (!container) return;

    // 1. Get Standings Data (Try both direct and JSON string)
    let standings = match.standings;
    if (!standings && match.standings_data) {
        try {
            standings = typeof match.standings_data === 'string' ? JSON.parse(match.standings_data) : match.standings_data;
        } catch (e) {
            console.error("Failed to parse standings_data", e);
        }
    }

    if (!standings || !Array.isArray(standings)) {
        container.style.display = 'none';
        return;
    }

    // 2. Identify Home and Away teams
    const homeId = String(match.home_team_id || '');
    const awayId = String(match.away_team_id || '');
    const homeName = (match.home_team_ar || match.home_team || '').trim();
    const awayName = (match.away_team_ar || match.away_team || '').trim();

    // 3. Filter standings to get only Home and Away teams
    const filteredStandings = standings.filter(team => {
        const teamId = String(team.team_id || team.id || '');
        const teamName = (team.team_name || team.team_name_ar || team.team || team.name || '').trim();

        // Match by ID
        if ((teamId && teamId === homeId) || (teamId && teamId === awayId)) return true;
        // Match by Name (Fallback)
        if (teamName && (teamName === homeName || teamName === awayName)) return true;

        return false;
    });

    if (filteredStandings.length === 0) {
        container.style.display = 'none';
        return;
    }

    // 4. Sort by rank
    filteredStandings.sort((a, b) => parseInt(a.rank) - parseInt(b.rank));

    container.innerHTML = `
        <div class="summary-header">ترتيب الفريقين</div>
        <div class="standings-card" style="margin-bottom: -1.5rem; border: none; background: rgba(255,255,255,0.03);">
            <div class="table-responsive" style="margin-bottom: 0;">
                <table class="standings-table">
                    <thead>
                        <tr>
                            <th class="rank-col">#</th>
                            <th class="team-cell">الفريق</th>
                            <th class="played-col">لعب</th>
                            <th class="win-col">ف</th>
                            <th class="draw-col">ت</th>
                            <th class="lost-col">خ</th>
                            <th class="goals-col">أهداف</th>
                            <th class="diff-col">+/-</th>
                            <th class="pts-col">نقاط</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${filteredStandings.map(team => {
        const teamName = team.team_name || team.team_name_ar || team.team || team.name || 'Unknown';
        const teamLogo = team.team_logo || team.logo;
        const played = team.all_played || team.played || team.p || 0;
        const won = team.all_win || team.won || team.win || team.w || 0;
        const drawn = team.all_draw || team.drawn || team.draw || team.d || 0;
        const lost = team.all_lose || team.lost || team.lose || team.l || 0;
        const goalsFor = team.goals_for || team.all_goals_for || team.gf || 0;
        const goalsAgainst = team.goals_against || team.all_goals_against || team.ga || 0;
        const gd = team.goals_diff !== undefined ? team.goals_diff :
            (team.goal_diff !== undefined ? team.goal_diff :
                (parseInt(goalsFor) - parseInt(goalsAgainst)));
        const points = team.points || team.pts || 0;
        const gdClass = gd > 0 ? 'diff-positive' : (gd < 0 ? 'diff-negative' : '');

        return `
                        <tr>
                            <td class="rank-col">${team.rank}</td>
                            <td class="team-cell">
                                <div class="team-info">
                                    <img src="${getImageUrl(teamLogo)}" alt="" class="team-logo-mini">
                                    <span>${teamName}</span>
                                </div>
                            </td>
                            <td class="played-col">${played}</td>
                            <td class="win-col">${won}</td>
                            <td class="draw-col">${drawn}</td>
                            <td class="lost-col">${lost}</td>
                            <td class="goals-col">${goalsFor}:${goalsAgainst}</td>
                            <td class="diff-col ${gdClass}">${gd > 0 ? '+' : ''}${gd}</td>
                            <td class="pts-col">${points}</td>
                        </tr>
                        `;
    }).join('')}
                    </tbody>
                </table>
            </div>
        </div>
    `;
    container.style.display = 'block';
}

function renderTacticsAndManagers(match) {
    const container = document.getElementById('tactics-managers-section');
    if (!container) return;

    let homeLineup = match.lineup_home;
    let awayLineup = match.lineup_away;

    if (typeof homeLineup === 'string') {
        try { homeLineup = JSON.parse(homeLineup); } catch (e) { homeLineup = null; }
    }
    if (typeof awayLineup === 'string') {
        try { awayLineup = JSON.parse(awayLineup); } catch (e) { awayLineup = null; }
    }

    if (!homeLineup || !awayLineup) {
        container.style.display = 'none';
        return;
    }

    const homeFormation = homeLineup.formation || '4-3-3';
    const awayFormation = awayLineup.formation || '4-3-3';
    const homeManager = homeLineup.coach_ar || homeLineup.coach || 'غير معروف';
    const awayManager = awayLineup.coach_ar || awayLineup.coach || 'غير معروف';
    const homeManagerImg = homeLineup.coach_image || '';
    const awayManagerImg = awayLineup.coach_image || '';

    container.innerHTML = `
        <div class="summary-header">الخطة والمدرب</div>
        <div class="tactics-card">
            <div class="tactic-side home">
                <img src="${getImageUrl(match.home_team_logo || match.home_logo)}" class="tactic-team-logo" alt="">
                <span class="formation-text">${homeFormation}</span>
            </div>
            
            <div class="managers-center">
                <div class="manager-info home">
                    <div class="manager-img-wrapper">
                        <img src="${getImageUrl(homeManagerImg)}" alt="" onerror="this.src='assets/images/dark.webp'">
                    </div>
                    <span class="manager-name">${homeManager}</span>
                </div>
                <div class="manager-info away">
                    <span class="manager-name">${awayManager}</span>
                    <div class="manager-img-wrapper">
                        <img src="${getImageUrl(awayManagerImg)}" alt="" onerror="this.src='assets/images/dark.webp'">
                    </div>
                </div>
            </div>

            <div class="tactic-side away">
                <span class="formation-text">${awayFormation}</span>
                <img src="${getImageUrl(match.away_team_logo || match.away_logo)}" class="tactic-team-logo" alt="">
            </div>
        </div>
    `;
    container.style.display = 'block';
}

function renderStandings(standings, matchInfo) {
    // Update Header if matchInfo is provided
    if (matchInfo) {
        const header = document.getElementById('standings-header');
        if (header) {
            const details = matchInfo.match_details || {};
            const leagueName = details.league_name || matchInfo.league_name_ar || matchInfo.league_name || 'الدوري';
            const leagueLogo = getImageUrl(details.league_logo || matchInfo.league_logo);
            header.innerHTML = `
                <img src="${leagueLogo}" alt="${leagueName}" style="width: 32px; height: 32px; object-fit: contain; margin-left: 0.8rem; vertical-align: middle;">
                <span>ترتيب ${leagueName}</span>
            `;

            // Ensure flex alignment
            header.style.display = 'flex';
            header.style.alignItems = 'center';
        }
    }

    const tbody = document.getElementById('standings-body');
    if (!standings || standings.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align:center; padding: 3rem; color: var(--text-secondary);">لا يوجد ترتيب متاح لهذه البطولة حالياً.</td></tr>';
        return;
    }

    tbody.innerHTML = standings.map(team => {
        const teamName = team.team_name || team.team_name_ar || team.name || team.name_ar || team.team || 'Unknown';
        const teamLogo = team.team_logo || team.logo || 'assets/images/default.png';
        const played = team.all_played || team.played || team.p || 0;
        const won = team.all_win || team.win || team.won || team.wins || team.w || 0;
        const drawn = team.all_draw || team.draw || team.drawn || team.draws || team.d || 0;
        const lost = team.all_lose || team.lose || team.lost || team.losses || team.l || 0;
        const goalsFor = team.goals_for || team.all_goals_for || team.gf || 0;
        const goalsAgainst = team.goals_against || team.all_goals_against || team.ga || 0;
        const gd = team.goals_diff !== undefined ? team.goals_diff :
            (team.goal_diff !== undefined ? team.goal_diff :
                (parseInt(goalsFor) - parseInt(goalsAgainst)));
        const points = team.points || team.pts || 0;

        const gdClass = gd > 0 ? 'diff-positive' : (gd < 0 ? 'diff-negative' : '');

        // Highlight home and away teams in the full standings
        const homeName = (matchInfo?.home_team_ar || matchInfo?.home_team || matchInfo?.team_home_name || '').trim().toLowerCase();
        const awayName = (matchInfo?.away_team_ar || matchInfo?.away_team || matchInfo?.team_away_name || '').trim().toLowerCase();
        const currentName = teamName.trim().toLowerCase();
        const isCurrentMatchTeam =
            (team.team_id && (team.team_id == matchInfo?.home_team_id || team.team_id == matchInfo?.away_team_id)) ||
            (currentName && (currentName === homeName || currentName === awayName || homeName.includes(currentName) || awayName.includes(currentName) || currentName.includes(homeName) || currentName.includes(awayName)));
        const rowClass = isCurrentMatchTeam ? 'highlighted-team-row' : '';

        return `
            <tr class="${rowClass}">
                <td class="rank-col">${team.rank}</td>
                <td class="team-cell">
                    <div class="team-info">
                         <img src="${getImageUrl(teamLogo)}" alt="" class="team-logo-mini" onerror="this.src='assets/images/default.png'">
                        <span>${teamName}</span>
                    </div>
                </td>
                <td class="played-col">${played}</td>
                <td class="win-col">${won}</td>
                <td class="draw-col">${drawn}</td>
                <td class="lost-col">${lost}</td>
                <td class="goals-col">${goalsFor}:${goalsAgainst}</td>
                <td class="diff-col ${gdClass}">${gd > 0 ? '+' : ''}${gd}</td>
                <td class="pts-col">${points}</td>
            </tr>
        `;
    }).join('');
}

function renderEvents(events, match) {
    const container = document.getElementById('match-events-list');
    if (!events || events.length === 0) {
        container.innerHTML = `
            <div class="statistics-empty">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <p>لا توجد أحداث متاحة لهذه المباراة حالياً.</p>
            </div>`;
        return;
    }

    // Build map first
    buildPlayerImageMap(match);

    // Sort events Descending (Newest first)
    events.sort((a, b) => {
        const minA = parseMinute(a.event_minute || a.time);
        const minB = parseMinute(b.event_minute || b.time);
        return minB - minA;
    });

    let html = '<div class="timeline-section">';

    // Add End Marker if match is finished
    const matchStatusStr = getMatchStatusText(match.match_status || match.status);
    if (matchStatusStr === 'انتهت') {
        html += `
            <div class="timeline-row marker-row" style="margin-bottom:2rem;">
                <div class="timeline-marker ending-marker">
                    <i class="fa-solid fa-whistle"></i> صافرة النهاية
                </div>
            </div>`;
    }

    // Normalize Home Team Identifiers for comparison
    const homeId = match.home_team_id || match.homeTeamId;
    const homeName = (match.home_team || match.home_team_ar || match.home_team_en || '').toLowerCase().trim();

    events.forEach(ev => {
        // --- 1. Robust Side Detection (Home/Away) ---
        let isHome = false;

        // Extract possible side indicators from SQL and common API structures
        const sideInput = String(ev.team_side || ev.side || ev.team || '').toLowerCase().trim();
        const homeIdStr = String(homeId || '').toLowerCase().trim();
        const evTeamIdStr = String(ev.team_id || ev.teamid || '').toLowerCase().trim();
        const evTeamName = String(ev.team_name || '').toLowerCase().trim();

        // Preference 1: Explicit indicators 'home' / 'away' / 'local'
        if (sideInput === 'home' || sideInput === 'local' || sideInput === '1') {
            isHome = true;
        } else if (sideInput === 'away' || sideInput === 'visitor' || sideInput === '2') {
            isHome = false;
        }
        // Preference 2: Team ID comparison
        else if (evTeamIdStr && homeIdStr && evTeamIdStr === homeIdStr) {
            isHome = true;
        }
        // Preference 3: Team name matching
        else if (evTeamName && homeName) {
            isHome = (evTeamName === homeName || evTeamName.includes(homeName) || homeName.includes(evTeamName));
        }
        else {
            isHome = false; // Default
        }


        // --- 2. Fix Event Type (Duck Typing) ---
        let type = (ev.type || ev.event_type || '').toLowerCase().trim();
        const detail = (ev.detail || ev.event_details || '').toLowerCase().trim();

        // Auto-detect based on properties if type is vague or generic
        if (ev.player_in || ev.player_out || type === 'substitution' || type === 'sub') type = 'subst';

        // Card Detection: Check loose terms
        if (
            ev.card_type ||
            type.includes('card') ||
            type === 'booking' ||
            detail.includes('yellow') ||
            detail.includes('red') ||
            detail.includes('card') ||
            detail.includes('صفراء') ||
            detail.includes('حمراء')
        ) {
            type = 'card';
        }

        if (ev.goal_type || ev.result || type.includes('goal')) type = 'goal';

        // Penalty Missed Detection
        if (
            type.includes('missed_penalty') ||
            type.includes('penalty missed') ||
            (type.includes('penalty') && (detail.includes('miss') || type.includes('miss')))
        ) {
            type = 'missed_penalty';
        }

        let iconHtml = '';
        let contentHtml = '';

        // --- 3. Fix Player Image Fetching & Designs ---

        // Goal - Clean Circle Design
        if (type === 'goal') {
            const isOwnGoal = (ev.event_type === 'OWN_GOAL' || detail.includes('مرماه') || detail.includes('own_goal'));
            const isCancelled = (ev.event_type === 'GOAL_VAR_CANCELLED' || detail.includes('ملغي') || detail.includes('cancel'));

            const iconColor = (isOwnGoal || isCancelled) ? '#ef4444' : '#22c55e';
            iconHtml = `<div class="event-icon" style="color:${iconColor};"><i class="fa-solid fa-futbol"></i></div>`;

            const pName = ev.player_name || 'Unknown';
            let pSub = ev.assist_name || ev.player_name_secondary || '';

            if (isOwnGoal) pSub = 'هدف في مرماه';
            else if (isCancelled) pSub = 'هدف ملغي';

            const img = getPlayerImageFromEvent(ev, 'main');
            contentHtml = `
                <div class="event-card">
                    <img src="${img ? getImageUrl(img) : 'assets/images/dark.webp'}" class="player-img" onerror="this.src='assets/images/dark.webp'">
                    <div class="event-info">
                        <span class="player-name">${pName}</span>
                        ${pSub ? `<span class="sub-player-name">${pSub}</span>` : ''}
                    </div>
                    ${iconHtml}
                </div>`;
        }
        // Substitution - Clean Circle Design
        else if (type === 'subst') {
            iconHtml = `
                <div class="event-icon icon-sub">
                    <div class="sub-icons">
                        <i class="fa-solid fa-caret-up" style="color:#4ade80"></i>
                        <i class="fa-solid fa-caret-down" style="color:#ef4444"></i>
                    </div>
                </div>`;

            let imgIn = getPlayerImageFromEvent(ev, 'in');
            if (!imgIn || imgIn.includes('placeholder')) {
                imgIn = getPlayerImageFromEvent(ev, 'main', ev.player_in);
            }

            const pIn = ev.player_in || ev.player_name || 'Unknown';
            const pOut = ev.player_out || ev.player_name_secondary || ev.assist_name || '';

            contentHtml = `
                <div class="event-card">
                     <img src="${imgIn ? getImageUrl(imgIn) : 'assets/images/dark.webp'}" class="player-img" onerror="this.src='assets/images/dark.webp'">
                     <div class="event-info">
                        <span class="player-name">${pIn}</span>
                        <span class="sub-player-name">${pOut}</span>
                     </div>
                     ${iconHtml}
                </div>`;
        }
        // Card - Clean Circle Wrapper
        else if (type === 'card') {
            const isRed = (detail === 'red' || ev.card_type === 'red' || detail.includes('red') || detail.includes('حمراء') || (ev.event_type && ev.event_type.toLowerCase().includes('red')));
            const cardClass = isRed ? 'card-red' : 'card-yellow';

            iconHtml = `
                <div class="event-icon">
                    <div class="match-card ${cardClass}" style="transform: scale(0.8);"></div>
                </div>`;

            const img = getPlayerImageFromEvent(ev, 'main');
            contentHtml = `
                <div class="event-card">
                     <img src="${img ? getImageUrl(img) : 'assets/images/dark.webp'}" class="player-img" onerror="this.src='assets/images/dark.webp'">
                     <div class="event-info">
                        <span class="player-name">${ev.player_name}</span>
                     </div>
                     ${iconHtml}
                </div>`;
        }
        // Missed Penalty - Clean Circle Design
        else if (type === 'missed_penalty') {
            iconHtml = `<div class="event-icon" style="color:#ef4444;"><i class="fa-solid fa-futbol"></i></div>`;
            const img = getPlayerImageFromEvent(ev, 'main');
            contentHtml = `
                <div class="event-card">
                     <img src="${img ? getImageUrl(img) : 'assets/images/dark.webp'}" class="player-img" onerror="this.src='assets/images/dark.webp'">
                     <div class="event-info">
                        <span class="player-name">${ev.player_name}</span>
                        <span class="sub-player-name">ركلة جزاء ضائعة</span>
                     </div>
                     ${iconHtml}
                </div>`;
        }
        // VAR - Clean Circle Design
        else if (type === 'var') {
            iconHtml = `<div class="event-icon" style="color:#3b82f6;"><i class="fa-solid fa-video"></i></div>`;
            const img = getPlayerImageFromEvent(ev, 'main');
            contentHtml = `
                <div class="event-card">
                     ${img ? `<img src="${getImageUrl(img)}" class="player-img" onerror="this.src='assets/images/dark.webp'">` : ''}
                     <div class="event-info">
                        <span class="player-name">${ev.player_name || 'VAR'}</span>
                        <span class="sub-player-name">${ev.detail || 'مراجعة فيديو'}</span>
                     </div>
                     ${iconHtml}
                </div>
            `;
        }
        // Default - Clean Circle Design
        else {
            iconHtml = `<div class="event-icon" style="color:var(--text-secondary);"><i class="fa-solid fa-circle-info"></i></div>`;
            const img = getPlayerImageFromEvent(ev, 'main');
            contentHtml = `
                <div class="event-card">
                     <img src="${img ? getImageUrl(img) : 'assets/images/dark.webp'}" class="player-img" onerror="this.src='assets/images/dark.webp'">
                     <div class="event-info">
                        <span class="player-name">${ev.player_name || type}</span>
                        <span class="sub-player-name">${ev.detail || ''}</span>
                     </div>
                     ${iconHtml}
                </div>`;
        }

        let timeClass = '';
        if (type === 'goal') {
            const isOwnGoal = (ev.event_type === 'OWN_GOAL' || detail.includes('مرماه') || detail.includes('own_goal'));
            const isCancelled = (ev.event_type === 'GOAL_VAR_CANCELLED' || detail.includes('ملغي') || detail.includes('cancel'));
            timeClass = (isOwnGoal || isCancelled) ? 'goal-red-time' : 'goal-time';
        }

        html += `
            <div class="timeline-row">
                <div class="timeline-content ${isHome ? 'home-side' : ''}">
                    ${isHome ? contentHtml : ''}
                </div>
                <div class="timeline-time ${timeClass}">${type === 'goal' ? "'" : ""}${formatMinutes(ev.event_minute || ev.time || "0")}${type === 'goal' ? "" : "'"}</div>
                <div class="timeline-content ${!isHome ? 'away-side' : ''}">
                    ${!isHome ? contentHtml : ''}
                </div>
            </div>`;
    });

    // Add Start Marker
    html += `
        <div class="timeline-row marker-row" style="margin-top:2rem;">
            <div class="timeline-marker">
                <i class="fa-solid fa-whistle"></i> بداية المباراة
            </div>
        </div>
    `;

    html += '</div>';
    container.innerHTML = html;
}


// Helpers

// متغير عام لتخزين خريطة صور اللاعبين
let globalPlayerImageMap = {};
let globalPlayerNameMap = []; // قائمة للبحث الجزئي

// دالة لبناء خريطة صور اللاعبين من التشكيلة
function buildPlayerImageMap(match) {
    const map = {};
    const nameList = []; // لتخزين الأسماء للمقارنة الجزئية

    // Helper function to add players to map
    const addPlayersToMap = (lineup) => {
        if (!lineup) return;

        // Parse if string
        let lineupData = lineup;
        if (typeof lineupData === 'string') {
            try { lineupData = JSON.parse(lineupData); } catch (e) { return; }
        }

        const processPlayer = (player) => {
            if (player.image) {
                // تخزين الصورة لكل أنواع الأسماء المتاحة
                const names = [player.name, player.name_en, player.name_ar].filter(n => n);

                names.forEach(n => {
                    const cleanName = n.trim().toLowerCase();
                    map[cleanName] = player.image;

                    // إضافة للقائمة للبحث الجزئي
                    nameList.push({
                        original: n,
                        clean: cleanName,
                        parts: cleanName.split(' ').filter(p => p.length > 2), // أجزاء الاسم (أكبر من حرفين)
                        image: player.image
                    });
                });
            }
        };

        if (lineupData.starting && Array.isArray(lineupData.starting)) {
            lineupData.starting.forEach(processPlayer);
        }

        if (lineupData.substitutes && Array.isArray(lineupData.substitutes)) {
            lineupData.substitutes.forEach(processPlayer);
        }
    };

    // Process home team lineup
    addPlayersToMap(match.lineup_home);

    // Process away team lineup
    addPlayersToMap(match.lineup_away);

    globalPlayerImageMap = map;
    globalPlayerNameMap = nameList;

    return map;
}

// دالة ذكية للحصول على صورة اللاعب من الحدث
function getPlayerImageFromEvent(event, type = 'main', playerNameOverride = null) {
    // 1. بحث مباشر في الحقول المعروفة في الحدث
    const possibleFields = [];
    if (type === 'main') possibleFields.push('player_image', 'image', 'photo', 'player_photo', 'player_picture');
    if (type === 'in') possibleFields.push('player_in_image', 'in_player_image', 'substitution_in_image');
    if (type === 'out') possibleFields.push('player_out_image', 'out_player_image', 'substitution_out_image');

    for (const field of possibleFields) {
        if (event[field] && event[field] !== '' && event[field] !== null) {
            return event[field];
        }
    }

    // 2. تحديد الاسم للبحث عنه
    let targetName = playerNameOverride;
    if (!targetName) {
        if (type === 'main') targetName = event.player_name || event.player || event.player_name_en || event.player_name_ar;
        if (type === 'in') targetName = event.player_in || event.player_in_name || event.player_in;
        if (type === 'out') targetName = event.player_out || event.player_out_name || event.player_out;
    }

    if (!targetName) return null;

    const cleanTarget = targetName.toString().trim().toLowerCase();

    // 3. تطابق كامل
    if (globalPlayerImageMap[cleanTarget]) {
        return globalPlayerImageMap[cleanTarget];
    }

    // 4. تطابق جزئي (Fuzzy Matching)
    // مفيد للأسماء مثل "K. Young" لمطابقة "Kaide Young" أو "Young"
    const targetParts = cleanTarget.replace('.', '').split(' ').filter(p => p.length > 2);

    if (targetParts.length === 0) return null;

    for (const entry of globalPlayerNameMap) {
        // هل أحد أجزاء الاسم المستهدف موجود في اسم اللاعب في التشكيلة؟
        let matchFound = false;
        for (const part of targetParts) {
            if (entry.parts.includes(part)) {
                matchFound = true;
                break;
            }
        }

        // العكس: هل الاسم في التشكيلة جزء من الاسم في الحدث؟
        if (!matchFound) {
            for (const part of entry.parts) {
                if (targetParts.includes(part)) {
                    matchFound = true;
                    break;
                }
            }
        }

        if (matchFound) return entry.image;
    }

    return null; // لم يتم العثور على صورة
}

function getImageUrl(url) {
    const defaultLogo = 'assets/images/default.png';
    const defaultPerson = 'assets/images/dark.webp';

    if (!url || url === 'assets/images/default.png') return defaultLogo;
    if (url === defaultPerson) return 'assets/images/dark.webp';
    if (url.startsWith('http')) return url;

    const cleanUrl = url.startsWith('/') ? url.substring(1) : url;
    return IMG_BASE_URL + cleanUrl;
}

function getMatchStatusText(status) {
    if (!status) return 'لم تبدأ';
    const s = String(status).trim().toLowerCase();
    if (['live', '1', '2', 'ht', 'et', 'p'].includes(s)) return 'مباشر';
    if (['finished', '3', 'ft', 'ended'].includes(s)) return 'انتهت';
    if (['ns', 'scheduled'].includes(s)) return 'لم تبدأ';
    return status;
}

// Live Stream Functions
function renderLiveStream(match) {
    const streamContainer = document.getElementById('live-stream-container');
    if (!streamContainer) return;

    const status = getMatchStatusText(match.match_status || match.status);
    const livePane = document.getElementById('live');
    if (livePane) {
        if (status === 'مباشر') {
            livePane.classList.add('is-live');
        } else {
            livePane.classList.remove('is-live');
        }
    }

    if (status === 'مباشر') {
        // Priority: live_iframe -> embed -> stream_url -> live_url (only if it looks like an embed)
        let streamUrl = match.live_iframe || match.embed || match.stream_url;

        // If no direct embed field, check if live_url looks like an embed/stream
        if (!streamUrl && match.live_url) {
            const urlLower = match.live_url.toLowerCase();
            if (urlLower.includes('embed') ||
                urlLower.includes('player') ||
                urlLower.includes('stream') ||
                urlLower.includes('.m3u8') ||
                match.live_url.trim().startsWith('<iframe')) {
                streamUrl = match.live_url;
            }
        }

        if (streamUrl) {
            if (streamUrl.trim().startsWith('<iframe')) {
                streamContainer.innerHTML = streamUrl;
            } else {
                streamContainer.innerHTML = `<iframe src="${streamUrl}" allowfullscreen allow="autoplay"></iframe>`;
            }
        } else {
            // No valid iframe/embed link found
            streamContainer.innerHTML = `
                <div class="stream-placeholder">
                    <i class="fa-solid fa-video-slash"></i>
                    <p>البث المباشر غير متوفر حالياً.</p>
                </div>`;
        }
    } else {
        // Match not live yet
        streamContainer.innerHTML = `
            <div class="stream-placeholder">
                <i class="fa-solid fa-tv"></i>
                <p>البث المباشر سيتوفر عند بداية المباراة.</p>
            </div>`;
    }
}

/**
 * Renders a simplified version of events (excluding substitutions) in the Summary tab.
 */
function renderQuickEvents(events, match) {
    const container = document.getElementById('quick-events-section');
    if (!container) return;

    // 1. Parsing Statistics for Possession
    let possessionHtml = '';
    let statsData = match.statistics_data;
    if (typeof statsData === 'string') {
        try { statsData = JSON.parse(statsData); } catch (e) { statsData = null; }
    }

    if (statsData) {
        let normalizedStats = [];
        const extractHome = (obj) => obj.home !== undefined ? obj.home : (obj.teamA !== undefined ? obj.teamA : (obj.local !== undefined ? obj.local : (obj.value_home !== undefined ? obj.value_home : 0)));
        const extractAway = (obj) => obj.away !== undefined ? obj.away : (obj.teamB !== undefined ? obj.teamB : (obj.visitor !== undefined ? obj.visitor : (obj.value_away !== undefined ? obj.value_away : 0)));

        if (Array.isArray(statsData)) {
            normalizedStats = statsData.map(s => ({ type: s.type || s.key || s.name || '', home: extractHome(s), away: extractAway(s) }));
        } else if (typeof statsData === 'object') {
            Object.entries(statsData).forEach(([key, value]) => {
                if (Array.isArray(value)) {
                    value.forEach(s => normalizedStats.push({ type: s.type || s.key || s.name || '', home: extractHome(s), away: extractAway(s) }));
                } else if (value && typeof value === 'object' && value.home === undefined) {
                    Object.entries(value).forEach(([subKey, subValue]) => normalizedStats.push({ type: subKey, home: extractHome(subValue), away: extractAway(subValue) }));
                } else if (value && typeof value === 'object') {
                    normalizedStats.push({ type: key, home: extractHome(value), away: extractAway(value) });
                }
            });
        }

        const possessionStat = normalizedStats.find(s => {
            const t = (s.type || '').toLowerCase();
            return t === 'possession' || t === 'ball possession' || t.includes('possession');
        });

        const cornerStat = normalizedStats.find(s => {
            const t = (s.type || '').toLowerCase();
            return t === 'corner_total' || t === 'corner kicks' || t === 'corners';
        });

        if (possessionStat) {
            const homePoss = parseFloat(String(possessionStat.home).replace('%', '')) || 50;
            const awayPoss = parseFloat(String(possessionStat.away).replace('%', '')) || 50;

            const homeCorners = cornerStat ? cornerStat.home : 0;
            const awayCorners = cornerStat ? cornerStat.away : 0;

            const cornerSvg = `<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" fill="none" viewBox="0 0 17 16" class="corner-icon"><path fill="url(#corner_svg__a)" d="M11.675 11.69q-.09.133-.193.257a3.7 3.7 0 0 1-2.865 1.347 3.7 3.7 0 0 1-3.058-1.603l-3.937 2.174v1.045h13.99v-1.045z"></path><path fill="url(#corner_svg__b)" d="m9.025 6.656 4.502-2.536-5.321-2.997v9.105l-1.93 1.066q.07.099.15.192c.548.635 1.345 1 2.19 1a2.88 2.88 0 0 0 2.34-1.192l-1.93-1.066z"></path><defs><linearGradient id="corner_svg__a" x1="8.617" x2="8.617" y1="11.464" y2="16.636" gradientUnits="userSpaceOnUse"><stop stop-color="#22A84F"></stop><stop offset="1" stop-color="#2FFF76"></stop></linearGradient><linearGradient id="corner_svg__b" x1="8.616" x2="8.616" y1="0.259" y2="12.326" gradientUnits="userSpaceOnUse"><stop stop-color="#F1F600"></stop><stop offset="0.271" stop-color="#FFF16C"></stop><stop offset="0.648" stop-color="#D07F06"></stop></linearGradient></defs></svg>`;

            possessionHtml = `
                <div class="possession-section" style="margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 2rem;">
                    <div class="possession-title">الاستحواذ</div>
                    <div class="possession-content-row">
                        <img src="${getImageUrl(match.home_logo)}" class="possession-logo-outer" alt="">
                        
                        <div class="possession-center-col">
                            <div class="possession-track">
                                <div class="possession-segment home js-animate-width" style="width: 0%" data-width="calc(${homePoss}% - 3px)">
                                    <span class="possession-val-large">${homePoss}%</span>
                                </div>
                                <div class="possession-segment away js-animate-width" style="width: 0%" data-width="calc(${awayPoss}% - 3px)">
                                    <span class="possession-val-large">${awayPoss}%</span>
                                </div>
                            </div>
                            
                            <div class="corners-sub-row">
                                <div class="corner-stat home">
                                    ${cornerSvg}
                                    <span>${homeCorners}</span>
                                </div>
                                <div class="corner-stat away">
                                    ${cornerSvg}
                                    <span>${awayCorners}</span>
                                </div>
                            </div>
                        </div>

                        <img src="${getImageUrl(match.away_logo)}" class="possession-logo-outer" alt="">
                    </div>
                </div>`;
        }
    }

    // 2. Process Events
    let eventsHtml = '';
    let hasEvents = false;

    if (events && events.length > 0) {
        buildPlayerImageMap(match);
        const quickEvents = events.filter(ev => {
            let type = (ev.type || ev.event_type || '').toLowerCase().trim();
            const detail = (ev.detail || '').toLowerCase().trim();
            if (ev.player_in || ev.player_out || type === 'substitution' || type === 'sub' || type === 'subst') return false;
            return true;
        });

        if (quickEvents.length > 0) {
            hasEvents = true;
            quickEvents.sort((a, b) => {
                const minA = parseMinute(a.event_minute || a.time);
                const minB = parseMinute(b.event_minute || b.time);
                return minB - minA;
            });
            const homeId = match.home_team_id || match.homeTeamId;
            const homeName = (match.home_team || match.home_team_ar || match.home_team_en || '').toLowerCase().trim();

            eventsHtml += `
                <div class="summary-header">أهم أحداث اللقاء</div>
                <div class="quick-events-timeline timeline-section">
            `;

            quickEvents.forEach(ev => {
                let isHome = false;
                const sideInput = String(ev.team_side || ev.side || ev.team || '').toLowerCase().trim();
                const homeIdStr = String(homeId || '').toLowerCase().trim();
                const evTeamIdStr = String(ev.team_id || ev.teamid || '').toLowerCase().trim();
                const evTeamName = String(ev.team_name || '').toLowerCase().trim();

                if (sideInput === 'home' || sideInput === 'local' || sideInput === '1') isHome = true;
                else if (sideInput === 'away' || sideInput === 'visitor' || sideInput === '2') isHome = false;
                else if (evTeamIdStr && homeIdStr && evTeamIdStr === homeIdStr) isHome = true;
                else if (evTeamName && homeName) isHome = (evTeamName === homeName || evTeamName.includes(homeName) || homeName.includes(evTeamName));

                let type = (ev.type || ev.event_type || '').toLowerCase().trim();
                const detail = (ev.detail || ev.event_details || '').toLowerCase().trim();
                if (ev.card_type || type.includes('card') || type === 'booking' || detail.includes('yellow') || detail.includes('red') || detail.includes('صفراء') || detail.includes('حمراء')) type = 'card';
                if (ev.goal_type || ev.result || type.includes('goal')) type = 'goal';
                if (type.includes('missed_penalty') || type.includes('penalty missed') || (type.includes('penalty') && (detail.includes('miss') || type.includes('miss')))) type = 'missed_penalty';

                let iconHtml = '';
                let contentHtml = '';
                const img = getPlayerImageFromEvent(ev, 'main');

                let subVal = '';
                if (type === 'goal') {
                    const isOwnGoal = (ev.event_type === 'OWN_GOAL' || detail.includes('مرماه') || detail.includes('own_goal'));
                    const isCancelled = (ev.event_type === 'GOAL_VAR_CANCELLED' || detail.includes('ملغي') || detail.includes('cancel'));

                    const iconColor = (isOwnGoal || isCancelled) ? '#ef4444' : '#22c55e';
                    iconHtml = `<div class="event-icon" style="color:${iconColor};"><i class="fa-solid fa-futbol"></i></div>`;

                    subVal = ev.assist_name || ev.player_name_secondary || '';
                    if (isOwnGoal) subVal = 'هدف في مرماه';
                    else if (isCancelled) subVal = 'هدف ملغي';
                } else if (type === 'card') {
                    const isRed = (detail === 'red' || ev.card_type === 'red' || detail.includes('red') || detail.includes('حمراء') || (ev.event_type && ev.event_type.toLowerCase().includes('red')));
                    const cardClass = isRed ? 'card-red' : 'card-yellow';
                    iconHtml = `<div class="event-icon"><div class="match-card ${cardClass}" style="transform: scale(0.7);"></div></div>`;
                } else if (type === 'missed_penalty') {
                    iconHtml = `<div class="event-icon" style="color:#ef4444;"><i class="fa-solid fa-futbol"></i></div>`;
                    subVal = 'ركلة جزاء ضائعة';
                } else {
                    iconHtml = `<div class="event-icon" style="color:var(--text-secondary);"><i class="fa-solid fa-circle-info"></i></div>`;
                }

                contentHtml = `
                    <div class="event-card">
                        <img src="${img ? getImageUrl(img) : 'assets/images/dark.webp'}" class="player-img" onerror="this.src='assets/images/dark.webp'">
                        <div class="event-info">
                            <span class="player-name">${ev.player_name || type}</span>
                            ${subVal ? `<span class="sub-player-name">${subVal}</span>` : ''}
                        </div>
                        ${iconHtml}
                    </div>`;

                let timeClass = '';
                if (type === 'goal') {
                    const isOwnGoal = (ev.event_type === 'OWN_GOAL' || detail.includes('مرماه') || detail.includes('own_goal'));
                    const isCancelled = (ev.event_type === 'GOAL_VAR_CANCELLED' || detail.includes('ملغي') || detail.includes('cancel'));
                    timeClass = (isOwnGoal || isCancelled) ? 'goal-red-time' : 'goal-time';
                }

                eventsHtml += `
                    <div class="timeline-row">
                        <div class="timeline-content ${isHome ? 'home-side' : ''}">${isHome ? contentHtml : ''}</div>
                        <div class="timeline-time ${timeClass}">${type === 'goal' ? "'" : ""}${formatMinutes(ev.event_minute || ev.time || "0")}${type === 'goal' ? "" : "'"}</div>
                        <div class="timeline-content ${!isHome ? 'away-side' : ''}">${!isHome ? contentHtml : ''}</div>
                    </div>`;
            });
            eventsHtml += `</div>`;
        }
    }

    if (!hasEvents && !possessionHtml) {
        container.style.display = 'none';
        return;
    }

    container.innerHTML = possessionHtml + eventsHtml;
    container.style.display = 'block';

    // 3. Init Scroll Animations (Wait for DOM update)
    setTimeout(() => {
        const animatedElements = container.querySelectorAll('.js-animate-width');
        if (animatedElements.length > 0) {
            const observerOptions = { threshold: 0.1, rootMargin: '0px' };
            const observer = new IntersectionObserver((entries, obs) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const el = entry.target;
                        const targetWidth = el.getAttribute('data-width');
                        if (targetWidth) {
                            setTimeout(() => { el.style.width = targetWidth; }, 100);
                        }
                        obs.unobserve(el);
                    }
                });
            }, observerOptions);
            animatedElements.forEach(el => observer.observe(el));
        }
    }, 50);
}
/**
 * Renders the match statistics in the Stats tab.
 */
function renderStatistics(match) {
    const container = document.getElementById('statistics-container');
    if (!container) return;

    let statsData = match.statistics_data;
    if (typeof statsData === 'string') {
        try { statsData = JSON.parse(statsData); } catch (e) { statsData = null; }
    }


    if (!statsData || (typeof statsData === 'object' && Object.keys(statsData).length === 0)) {
        container.innerHTML = `
            <div class="statistics-empty">
                <i class="fa-solid fa-chart-column"></i>
                <p>الإحصائيات غير متوفرة لهذه المباراة حالياً.</p>
            </div>`;
        return;
    }

    // Logic to normalize ALL possible API formats (including teamA/teamB)
    let normalizedStats = [];

    const extractHome = (obj) => obj.home !== undefined ? obj.home : (obj.teamA !== undefined ? obj.teamA : (obj.local !== undefined ? obj.local : (obj.value_home !== undefined ? obj.value_home : 0)));
    const extractAway = (obj) => obj.away !== undefined ? obj.away : (obj.teamB !== undefined ? obj.teamB : (obj.visitor !== undefined ? obj.visitor : (obj.value_away !== undefined ? obj.value_away : 0)));

    if (Array.isArray(statsData)) {
        normalizedStats = statsData.map(s => ({
            type: s.type || s.key || s.name || '',
            home: extractHome(s),
            away: extractAway(s),
            accuracy: s.accuracy || null
        }));
    } else if (typeof statsData === 'object') {
        Object.entries(statsData).forEach(([key, value]) => {
            if (Array.isArray(value)) {
                // Handle the format: {"summary": [...], "attacking": [...]}
                value.forEach(s => {
                    normalizedStats.push({
                        type: s.type || s.key || s.name || '',
                        home: extractHome(s),
                        away: extractAway(s),
                        accuracy: s.accuracy || null
                    });
                });
            } else if (value && typeof value === 'object' && value.home === undefined && value.teamA === undefined) {
                // Nested categorization without direct home/away
                Object.entries(value).forEach(([subKey, subValue]) => {
                    normalizedStats.push({
                        type: subKey,
                        home: extractHome(subValue),
                        away: extractAway(subValue),
                        accuracy: subValue.accuracy || null
                    });
                });
            } else if (value && typeof value === 'object') {
                normalizedStats.push({
                    type: key,
                    home: extractHome(value),
                    away: extractAway(value),
                    accuracy: value.accuracy || null
                });
            }
        });
    }

    const statLabelsMap = {
        "possession": "الاستحواذ",
        "expected_goal": "الأهداف المتوقعة",
        "shot_total": "إجمالي التسديدات",
        "shot_on_target": "تسديدات على المرمى",
        "shot_off_target": "تسديدات خارج المرمى",
        "shot_blocked": "تسديدات محجوبة",
        "corner_total": "الركنيات",
        "foul_commited": "المخالفات",
        "offside_total": "التسللات",
        "throw_in": "رميات التماس",
        "cross_total": "العرضيات",
        "pass_total": "إجمالي التمريرات",
        "pass_accurate": "تمريرات ناجحة",
        "save_total": "تصديات الحارس",
        "free_kick": "ركلات حرة",
        "clearance_total": "تشتيت الكرة",
        "interception_total": "اعتراض الكرة",
        "yellow_card_total": "البطاقات الصفراء",
        "red_card_total": "البطاقات الحمراء",
        "goal_kick": "ركلة مرمى",
        "counter_attack": "هجمات مرتدة",
        "key_pass": "تمريرات مفتاحية",
        "air_challenges_won": "صراعات هوائية ناجحة",
        "shots on goal": "تسديدات على المرمى",
        "shots off goal": "تسديدات خارج المرمى",
        "total shots": "إجمالي التسديدات",
        "blocked shots": "تسديدات محجوبة",
        "fouls": "المخالفات",
        "corner kicks": "الركنيات",
        "offsides": "التسللات",
        "ball possession": "الاستحواذ",
        "yellow cards": "البطاقات الصفراء",
        "red cards": "البطاقات الحمراء",
        "goalkeeper saves": "تصديات الحارس",
        "total passes": "إجمالي التمريرات",
        "passes accurate": "تمريرات ناجحة",
        "passes %": "دقة التمرير",
        "expected goals": "الأهداف المتوقعة",
        "shots": "التسديدات"
    };

    const categories = [
        { title: "عام", keys: ["expected_goal", "shot_total", "shot_on_target", "corner_total", "offside_total", "foul_commited", "throw_in"] },
        { title: "الهجوم", keys: ["shot_total", "shot_on_target", "shot_off_target", "shot_blocked", "key_pass", "counter_attack"] },
        { title: "التمرير", keys: ["pass_total", "cross_total"] },
        { title: "الدفاع", keys: ["goal_kick", "save_total", "free_kick", "clearance_total", "interception_total"] },
        { title: "البطاقات", keys: ["yellow_card_total", "red_card_total"] }
    ];

    // Improved case-insensitive find
    const findStat = (keys) => {
        for (const key of keys) {
            const found = normalizedStats.find(s => {
                const sType = (s.type || s.key || '').toLowerCase().trim();
                const targetKey = key.toLowerCase().trim();
                return sType === targetKey || sType.includes(targetKey) || targetKey.includes(sType);
            });
            if (found) return found;
        }
        return null;
    };

    const possessionStat = findStat(["possession", "ball possession"]);

    let html = '<div class="stats-container">';
    let categoriesRendered = 0;

    categories.forEach(cat => {
        const catStats = [];
        cat.keys.forEach(searchKey => {
            const stat = findStat([searchKey]);
            if (stat && !catStats.find(s => s.type === stat.type)) {
                catStats.push(stat);
            }
        });

        const isGeneral = cat.title === "عام";
        if (catStats.length > 0 || (isGeneral && possessionStat)) {
            categoriesRendered++;
            html += `<div class="stats-group"><div class="stats-group-title">${cat.title}</div>`;

            // Special Case: Render Possession Bar inside 'General' category
            if (isGeneral && possessionStat) {
                const homePoss = parseFloat(String(possessionStat.home).replace('%', '')) || 50;
                const awayPoss = parseFloat(String(possessionStat.away).replace('%', '')) || 50;

                html += `
                    <div class="possession-section">
                        <div class="possession-title">الاستحواذ</div>
                        <div class="possession-content-row">
                            <img src="${getImageUrl(match.home_logo)}" class="possession-logo-outer" alt="">
                            <div class="possession-track">
                                <div class="possession-segment home js-animate-width" style="width: 0%" data-width="calc(${homePoss}% - 3px)">
                                    <span class="possession-val-large">${homePoss}%</span>
                                </div>
                                <div class="possession-segment away js-animate-width" style="width: 0%" data-width="calc(${awayPoss}% - 3px)">
                                    <span class="possession-val-large">${awayPoss}%</span>
                                </div>
                            </div>
                             <img src="${getImageUrl(match.away_logo)}" class="possession-logo-outer" alt="">
                        </div>
                    </div>`;
            }

            catStats.forEach(stat => {
                const typeLower = (stat.type || '').toLowerCase();
                const label = statLabelsMap[typeLower] || stat.type;

                const homeValStr = String(stat.home || '0').replace('%', '');
                const awayValStr = String(stat.away || '0').replace('%', '');

                const homeVal = parseFloat(homeValStr) || 0;
                const awayVal = parseFloat(awayValStr) || 0;

                let homePercent = 0;
                let awayPercent = 0;

                const isPercentage = typeLower.includes('%') || typeLower.includes('possession') || label.includes('%');

                if (isPercentage) {
                    homePercent = homeVal;
                    awayPercent = awayVal;
                    // Ensure they don't exceed 100
                    if (homePercent + awayPercent > 105) { // some data might be weird
                        const total = homePercent + awayPercent;
                        homePercent = (homePercent / total) * 100;
                        awayPercent = (awayPercent / total) * 100;
                    }
                } else if ((homeVal + awayVal) > 0) {
                    homePercent = (homeVal / (homeVal + awayVal)) * 100;
                    awayPercent = (awayVal / (homeVal + awayVal)) * 100;
                }

                html += `
                    <div class="stat-item">
                        <div class="stat-info">
                            <div class="stat-value home">${stat.home}${isPercentage && !String(stat.home).includes('%') ? '%' : ''}</div>
                            <div class="stat-label">${label}</div>
                            <div class="stat-value away">${stat.away}${isPercentage && !String(stat.away).includes('%') ? '%' : ''}</div>
                        </div>
                        <div class="stat-bars">
                            <div class="stat-bar-bg home"><div class="stat-bar-fill home js-animate-width" style="width: 0%" data-width="${homePercent}%"></div></div>
                            <div class="stat-bar-bg away"><div class="stat-bar-fill away js-animate-width" style="width: 0%" data-width="${awayPercent}%"></div></div>
                        </div>
                    </div>`;

                // Auto-add accuracy if available in the stat object
                if (stat.accuracy && typeof stat.accuracy === 'object' && (stat.accuracy.home || stat.accuracy.away)) {
                    const hAcc = parseFloat(String(stat.accuracy.home).replace('%', '')) || 0;
                    const aAcc = parseFloat(String(stat.accuracy.away).replace('%', '')) || 0;

                    html += `
                    <div class="stat-item">
                        <div class="stat-info">
                            <div class="stat-value home">${stat.accuracy.home}${!String(stat.accuracy.home).includes('%') ? '%' : ''}</div>
                            <div class="stat-label">دقة التمرير</div>
                            <div class="stat-value away">${stat.accuracy.away}${!String(stat.accuracy.away).includes('%') ? '%' : ''}</div>
                        </div>
                        <div class="stat-bars">
                            <div class="stat-bar-bg home"><div class="stat-bar-fill home js-animate-width" style="width: 0%" data-width="${hAcc}%"></div></div>
                            <div class="stat-bar-bg away"><div class="stat-bar-fill away js-animate-width" style="width: 0%" data-width="${aAcc}%"></div></div>
                        </div>
                    </div>`;
                }
            });
            html += `</div>`;
        }
    });

    if (categoriesRendered === 0) {
        container.innerHTML = `
            <div class="statistics-empty">
                <i class="fa-solid fa-chart-column"></i>
                <p>الإحصائيات متوفرة ولكن بتنسيق مختلف حالياً.</p>
            </div>`;
        return;
    }

    html += '</div>';
    container.innerHTML = html;

    // --- Init Scroll Animations ---
    const animatedElements = container.querySelectorAll('.js-animate-width');
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px'
    };

    const observer = new IntersectionObserver((entries, obs) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const el = entry.target;
                const targetWidth = el.getAttribute('data-width');
                if (targetWidth) {
                    // Small delay to ensure render
                    setTimeout(() => {
                        el.style.width = targetWidth;
                    }, 100);
                }
                obs.unobserve(el);
            }
        });
    }, observerOptions);

    animatedElements.forEach(el => observer.observe(el));
}

// --- General Chat Logic ---
let chatInterval = null;
let lastChatLength = 0;

async function initChat() {
    renderChatInput();
    fetchChatMessages();
    initChatScrollFades();

    // Auto-refresh every 5 seconds if chat is visible
    if (chatInterval) clearInterval(chatInterval);
    chatInterval = setInterval(() => {
        const chatTab = document.querySelector('[data-tab="chat"]');
        const liveTab = document.querySelector('[data-tab="live"]');
        const isChatInLive = document.getElementById('main-chat-card')?.parentElement?.id === 'live-chat-anchor';

        const isChatVisible = (chatTab && chatTab.classList.contains('active')) ||
            (liveTab && liveTab.classList.contains('active') && isChatInLive);

        if (isChatVisible) {
            fetchChatMessages();
        } else {
            clearInterval(chatInterval);
            chatInterval = null;
        }
    }, 5000);
}

function renderChatInput() {
    const wrapper = document.getElementById('chat-input-wrapper');
    if (!wrapper) return;

    wrapper.innerHTML = `
        <form id="chat-form" class="chat-form">
            <input type="text" id="chat-input" placeholder="اكتب رسالتك هنا..." required autocomplete="off">
            <button type="submit" class="chat-send-btn"><i class="fa-solid fa-paper-plane"></i></button>
        </form>
    `;

    const form = document.getElementById('chat-form');
    form.onsubmit = async (e) => {
        e.preventDefault();

        // Check login status
        if (!window.USER || !window.USER.loggedIn) {
            if (window.notificationManager && typeof window.notificationManager.showToast === 'function') {
                window.notificationManager.showToast('يجب تسجيل الدخول أولاً للمشاركة في الدردشة');
            } else {
                alert('يجب تسجيل الدخول أولاً للمشاركة في الدردشة');
            }
            return false;
        }

        const input = document.getElementById('chat-input');
        const message = input.value.trim();
        if (!message) return;

        input.value = '';
        await sendChatMessage(message);
        fetchChatMessages();
        return false;
    };
}

async function fetchChatMessages() {
    const container = document.getElementById('chat-messages');
    if (!container) return;

    try {
        const response = await fetch('api_chat.php');
        const messages = await response.json();

        if (Array.isArray(messages)) {
            renderChatMessages(messages);
        }
    } catch (error) {
        console.error('Error fetching chat:', error);
    }
}

function renderChatMessages(messages) {
    const container = document.getElementById('chat-messages');
    if (!container) return;

    if (messages.length === 0) {
        container.innerHTML = '<div class="no-data" style="text-align:center; padding: 2rem; opacity: 0.6;">لا توجد رسائل حالياً. كن أول من يرسل!</div>';
        return;
    }

    // Only update if number of messages changed or latest message is different
    const latestId = messages[messages.length - 1]?.id;
    const dataChanged = messages.length !== lastChatLength || latestId !== window.lastChatId;

    // Check if user was already at the bottom before updating
    const isAtBottom = container.scrollHeight - container.scrollTop <= container.clientHeight + 100;
    const isFirstLoad = lastChatLength <= 0;

    if (dataChanged) {
        lastChatLength = messages.length;
        window.lastChatId = latestId;

        container.innerHTML = messages.map((msg, i) => {
            const username = msg.registered_name || msg.username || 'زائر';
            const isOwn = window.USER && window.USER.loggedIn && window.USER.user_id && msg.user_id && String(window.USER.user_id) === String(msg.user_id);
            const canDelete = isOwn;

            const prevMsg = messages[i - 1];
            const nextMsg = messages[i + 1];
            const prevUser = prevMsg ? (prevMsg.registered_name || prevMsg.username || 'زائر') : null;
            const nextUser = nextMsg ? (nextMsg.registered_name || nextMsg.username || 'زائر') : null;

            const isFirstInGroup = prevUser !== username;
            const isLastInGroup = nextUser !== username;

            const avatar = msg.avatar ? msg.avatar : `https://ui-avatars.com/api/?name=${encodeURIComponent(username)}&background=random&color=fff&bold=true`;
            const groupClass = isFirstInGroup && isLastInGroup ? 'group-single' : (isFirstInGroup ? 'group-first' : (isLastInGroup ? 'group-last' : 'group-middle'));

            return `
                <div class="chat-message-inline" data-message-id="${msg.id}">
                    <div class="chat-avatar-inline">
                        <img src="${avatar}" alt="${username}">
                    </div>
                    <div class="chat-content-inline">
                        <span class="chat-username">${username}</span> <span class="chat-colon">:</span> 
                        <span class="chat-text-inline">${msg.message.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')}</span>
                        ${canDelete ? `<button class="chat-delete-inline" onclick="deleteChatMessage(${msg.id})" title="حذف"><i class="fa-solid fa-trash-can"></i></button>` : ''}
                    </div>
                </div>
            `;
        }).join('');
    }

    // Scroll to bottom if first load or was already at bottom
    if (isFirstLoad || isAtBottom) {
        const doScroll = () => {
            container.scrollTop = container.scrollHeight;
        };
        // Use timeout to ensure DOM is rendered and height is correct
        setTimeout(doScroll, 50);
        doScroll();
    }
}

async function sendChatMessage(message) {
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const response = await fetch('api_chat.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({ message })
        });
        const result = await response.json();
        if (result.error) {
            console.error('Chat error:', result.error);
            if (window.notificationManager) {
                window.notificationManager.showToast(result.error);
            }
        }
    } catch (error) {
        console.error('Error sending chat:', error);
    }
}

async function deleteChatMessage(messageId) {
    if (!confirm('هل أنت متأكد من حذف هذه الرسالة؟')) return;

    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const response = await fetch('api_chat.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({ message_id: messageId })
        });
        const result = await response.json();
        if (result.success) {
            lastChatLength = -1; // Force re-render
            fetchChatMessages();
            if (window.notificationManager) {
                window.notificationManager.showToast('تم حذف الرسالة بنجاح');
            }
        } else {
            if (window.notificationManager) {
                window.notificationManager.showToast(result.error || 'فشل حذف الرسالة');
            }
        }
    } catch (error) {
        console.error('Error deleting chat:', error);
    }
}
window.deleteChatMessage = deleteChatMessage; // Make it global
// --- Smart Tab Scroll & Fade Logic ---
function initTabScroll() {
    const tabs = document.querySelector('.match-tabs');
    const container = document.querySelector('.tabs-container');
    if (!tabs || !container) return;

    let isDown = false;
    let startX;
    let scrollLeft;

    // Fade Logic
    const updateFades = () => {
        const scrollWidth = tabs.scrollWidth;
        const offsetWidth = tabs.offsetWidth;
        const currentScroll = tabs.scrollLeft;

        // In RTL, scrollLeft is 0 at the start (rightmost), and negative as you move left
        // Or positive depending on browser. Let's handle both.
        const isRTL = document.dir === 'rtl' || getComputedStyle(document.documentElement).direction === 'rtl';

        if (isRTL) {
            // RTL scroll behavior varies by browser (negative vs. from-max)
            // Standardizing for fade:
            const canScrollRight = currentScroll < 0; // Negative values
            const canScrollLeft = Math.abs(currentScroll) < (scrollWidth - offsetWidth - 5);

            container.classList.toggle('show-fade-right', canScrollRight);
            container.classList.toggle('show-fade-left', canScrollLeft);
        } else {
            container.classList.toggle('show-fade-left', currentScroll > 5);
            container.classList.toggle('show-fade-right', currentScroll < (scrollWidth - offsetWidth - 5));
        }
    };

    // Drag Logic
    tabs.addEventListener('mousedown', (e) => {
        isDown = true;
        tabs.classList.add('active');
        startX = e.pageX - tabs.offsetLeft;
        scrollLeft = tabs.scrollLeft;
    });

    tabs.addEventListener('mouseleave', () => {
        isDown = false;
        tabs.classList.remove('active');
    });

    tabs.addEventListener('mouseup', () => {
        isDown = false;
        tabs.classList.remove('active');
    });

    tabs.addEventListener('mousemove', (e) => {
        if (!isDown) return;
        e.preventDefault();
        const x = e.pageX - tabs.offsetLeft;
        const walk = (x - startX) * 2; // Scroll speed
        tabs.scrollLeft = scrollLeft - walk;
    });

    // Sync on scroll
    tabs.addEventListener('scroll', updateFades);
    window.addEventListener('resize', updateFades);

    // Initial check after a small delay to ensure rendering
    setTimeout(updateFades, 500);
}

function initChatScrollFades() {
    const container = document.getElementById('chat-messages');
    if (!container) return;
    const wrapper = container.parentElement;
    if (!wrapper || !wrapper.classList.contains('chat-view-wrapper')) return;

    const updateFades = () => {
        const carriesTop = container.scrollTop > 10;
        const carriesBottom = (container.scrollHeight - container.clientHeight - container.scrollTop) > 10;

        wrapper.classList.toggle('fade-top', carriesTop);
        wrapper.classList.toggle('fade-bottom', carriesBottom);
    };

    container.removeEventListener('scroll', updateFades);
    container.addEventListener('scroll', updateFades);

    setTimeout(updateFades, 100);

    if (window.chatObserver) window.chatObserver.disconnect();
    window.chatObserver = new MutationObserver(updateFades);
    window.chatObserver.observe(container, { childList: true });
}

// Latest News Functions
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
    const logo = window.SITE_LOGO || 'assets/images/default.png';
    const appName = window.APP_NAME || 'هيا شوت';

    container.innerHTML = `
        <article class="news-card-mini" onclick="window.location.href='news-details.php?id=${news.id}'">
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


/**
 * Initialize Scroll Listener to detect when tabs become sticky
 * Replaces IntersectionObserver for better reliability with negative margins
 */
function initMobileStickyTabs() {
    const tabsContainer = document.querySelector('.tabs-container');
    if (!tabsContainer) return;

    // Standard header height on mobile is typically around 72px
    // The sticky top is set to 60px or similar in CSS
    const STICKY_THRESHOLD = 75;

    // Use a throttle or requestAnimationFrame for performance if needed, 
    // but simple check is usually fine for this specific UI toggle
    window.addEventListener('scroll', () => {
        if (window.innerWidth > 768) {
            tabsContainer.classList.remove('is-stuck');
            return;
        }

        const rect = tabsContainer.getBoundingClientRect();

        // If the top of the tabs container hits the sticky position (e.g. < 75px)
        // We add the class. We use a slight buffer to ensure it triggers smoothly.
        if (rect.top <= STICKY_THRESHOLD) {
            tabsContainer.classList.add('is-stuck');
        } else {
            tabsContainer.classList.remove('is-stuck');
        }
    }, { passive: true });

    // Initial check
    if (window.innerWidth <= 768) {
        const rect = tabsContainer.getBoundingClientRect();
        if (rect.top <= STICKY_THRESHOLD) {
            tabsContainer.classList.add('is-stuck');
        }
    }
}


/**
 * Initialize Animated Tab Indicator
 * Creates a sliding underline that matches text width
 */
function initAnimatedTabs() {
    const tabsWrapper = document.querySelector('.match-tabs');
    if (!tabsWrapper) return;

    // Ensure relative positioning for absolute child
    if (getComputedStyle(tabsWrapper).position === 'static') {
        tabsWrapper.style.position = 'relative';
    }

    // Create indicator if not exists
    let indicator = tabsWrapper.querySelector('.tab-indicator');
    if (!indicator) {
        indicator = document.createElement('div');
        indicator.className = 'tab-indicator';
        // Start hidden to avoid flash
        indicator.style.opacity = '0';
        indicator.style.transition = 'opacity 0.2s ease, transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), width 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
        tabsWrapper.appendChild(indicator);
    }

    const tabBtns = tabsWrapper.querySelectorAll('.tab-btn');

    // Helper to calculate and set position
    function updateIndicator(targetBtn) {
        if (!targetBtn) return;

        // Find the text node or span to measure
        // We look for a span we created, or create one if needed
        let textSpan = targetBtn.querySelector('.tab-text-inner');

        if (!textSpan) {
            // Wrap content in span for measurement
            const text = targetBtn.innerText.trim();
            targetBtn.innerHTML = `<span class="tab-text-inner">${text}</span>`;
            textSpan = targetBtn.querySelector('.tab-text-inner');
        }

        if (!textSpan) return;

        // Get dimensions relative to the wrapper
        const wrapperRect = tabsWrapper.getBoundingClientRect();
        const textRect = textSpan.getBoundingClientRect();

        // Calculate relative position accounting for scroll
        // The indicator is inside tabsWrapper, so left is relative to tabsWrapper's left edge + scrollLeft
        const relativeLeft = (textRect.left - wrapperRect.left) + tabsWrapper.scrollLeft;

        indicator.style.width = `${textRect.width}px`;
        indicator.style.transform = `translateX(${relativeLeft}px)`;
        indicator.style.opacity = '1';
    }

    // Attach click listeners
    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            updateIndicator(btn);
        });
    });

    // Handle Window Resize
    window.addEventListener('resize', () => {
        const activeBtn = tabsWrapper.querySelector('.tab-btn.active');
        if (activeBtn) updateIndicator(activeBtn);
    });

    // Handle initial load - wait for layout
    setTimeout(() => {
        const activeBtn = tabsWrapper.querySelector('.tab-btn.active');
        if (activeBtn) updateIndicator(activeBtn);
    }, 100);
}

// Initialize on load
document.addEventListener('DOMContentLoaded', initAnimatedTabs);
