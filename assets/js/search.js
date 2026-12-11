/**
 * Hayya Live Search Handler
 * Implements real-time search for matches, teams, and leagues.
 */

class HayyaSearch {
    constructor() {
        this.searchInput = document.getElementById('header-search-input');
        this.resultsDropdown = document.getElementById('search-results');
        this.leaguesData = [];
        this.teamsData = [];
        this.matchesData = [];
        this.isDataLoaded = false;
        this.loadPromise = null;
        this.searchWrapper = document.querySelector('.header-search');

        if (this.searchInput) {
            this.init();
        }
    }

    async init() {
        // Debounce search input
        let debounceTimer;
        this.searchInput.addEventListener('input', (e) => {
            clearTimeout(debounceTimer);
            const query = e.target.value.trim();

            const q = query.toLowerCase().trim();
            if (!q) {
                this.renderSuggestions();
                if (this.searchWrapper) this.searchWrapper.classList.remove('loading');
                return;
            }

            // Show Loader in dropdown
            this.showLoader();

            debounceTimer = setTimeout(async () => {
                try {
                    await this.ensureDataLoaded(true);
                    this.performSearch(query);
                } catch (error) {
                    this.renderNoResults('تعذر تحميل بيانات البحث الآن');
                }
            }, 300);
        });

        // Show suggestions on focus
        this.searchInput.addEventListener('focus', async () => {
            const query = this.searchInput.value.trim();
            try {
                await this.ensureDataLoaded(query.length < 1);
            } catch (error) {
                return;
            }

            if (query.length < 1) {
                this.renderSuggestions();
            }
        });

        // Close on click outside
        document.addEventListener('click', (e) => {
            if (!this.searchInput.contains(e.target) && !this.resultsDropdown.contains(e.target)) {
                this.closeResults();
            }
        });

    }

    async ensureDataLoaded(showLoader = false) {
        if (this.isDataLoaded) {
            return true;
        }

        if (showLoader) {
            this.showLoader();
        }

        if (!this.loadPromise) {
            if (this.searchWrapper) {
                this.searchWrapper.classList.add('loading');
            }

            this.loadPromise = this.loadSearchData().finally(() => {
                if (this.searchWrapper) {
                    this.searchWrapper.classList.remove('loading');
                }
                this.loadPromise = null;
            });
        }

        await this.loadPromise;
        return this.isDataLoaded;
    }

    async loadSearchData() {
        const CACHE_KEY = 'hayya_search_index_v4';
        const cached = sessionStorage.getItem(CACHE_KEY);
        const cacheTime = sessionStorage.getItem('hayya_search_cache_time');

        // Cache for 5 minutes
        if (cached && cacheTime && (Date.now() - cacheTime < 5 * 60 * 1000)) {
            const parsed = JSON.parse(cached);
            if (parsed.leagues && parsed.teams && parsed.matches) {
                this.leaguesData = parsed.leagues;
                this.teamsData = parsed.teams;
                this.matchesData = parsed.matches;
                this.isDataLoaded = true;
                return;
            }
        }

        try {
            const getDateStr = (offset = 0) => {
                const date = new Date();
                date.setDate(date.getDate() + offset);
                const y = date.getFullYear();
                const m = String(date.getMonth() + 1).padStart(2, '0');
                const d = String(date.getDate()).padStart(2, '0');
                return `${y}-${m}-${d}`;
            };

            const [standingsRes, mYesterdayRes, mTodayRes, mTomorrowRes] = await Promise.all([
                fetch(`${window.API_PROXY || 'api_proxy.php'}?action=leagues_standings`),
                fetch(`${window.API_PROXY || 'api_proxy.php'}?action=matches&date=${getDateStr(-1)}`),
                fetch(`${window.API_PROXY || 'api_proxy.php'}?action=matches&date=${getDateStr(0)}`),
                fetch(`${window.API_PROXY || 'api_proxy.php'}?action=matches&date=${getDateStr(1)}`)
            ]);

            const [standingsResult, mYesterday, mToday, mTomorrow] = await Promise.all([
                standingsRes.json(),
                mYesterdayRes.json(),
                mTodayRes.json(),
                mTomorrowRes.json()
            ]);

            const leagues = [];
            const teams = [];
            const teamMap = new Map();

            if (standingsResult.status === 'success' || standingsResult.status === true) {
                (standingsResult.data || []).forEach(league => {
                    const lName = league.league_name_ar || league.league_name;
                    leagues.push({
                        id: league.league_id || lName,
                        name: lName,
                        logo: league.league_logo
                    });

                    if (league.standings) {
                        league.standings.forEach(team => {
                            // High-compatible team name detection
                            const teamName = team.team_name_ar || team.team_name || team.name_ar || team.name || team.team || team.teamName;
                            if (teamName && !teamMap.has(teamName)) {
                                const teamObj = {
                                    name: teamName,
                                    logo: team.team_logo || team.logo || team.teamLogo,
                                    leagueId: league.league_id || lName,
                                    leagueName: lName
                                };
                                teams.push(teamObj);
                                teamMap.set(teamName, teamObj);
                            }
                        });
                    }
                });
            }

            const combineMatches = (data, label) => {
                if (!data || !data.data) return [];
                // Keep fields needed for search + slug generation
                return data.data.map(m => ({
                    match_id: m.match_id || m.id,
                    home_team_ar: m.home_team_ar || m.home_team || m.localTeamName || m.team_home_name,
                    away_team_ar: m.away_team_ar || m.away_team || m.visitorTeamName || m.team_away_name,
                    home_team_en: m.home_team_en || m.home_name_en || m.team_home_name_en,
                    away_team_en: m.away_team_en || m.away_name_en || m.team_away_name_en,
                    localTeamName: m.localTeamName,
                    visitorTeamName: m.visitorTeamName,
                    home_team: m.home_team || m.home_team_ar || m.localTeamName, // Crucial fallback for slug generation
                    away_team: m.away_team || m.away_team_ar || m.visitorTeamName, // Crucial fallback for slug generation
                    home_team_logo: m.home_team_logo || m.home_logo || m.team_home_logo || m.localTeamLogo,
                    away_team_logo: m.away_team_logo || m.away_logo || m.team_away_logo || m.visitorTeamLogo,
                    score_home: m.score_home,
                    score_away: m.score_away,
                    match_status: m.match_status || m.status,
                    match_date: m.match_date || m.date,
                    searchDateLabel: label
                }));
            };

            const matches = [
                ...combineMatches(mYesterday, 'أمس'),
                ...combineMatches(mToday, 'اليوم'),
                ...combineMatches(mTomorrow, 'غداً')
            ];

            this.leaguesData = leagues;
            this.teamsData = teams;
            this.matchesData = matches;
            this.isDataLoaded = true;

            // Try to cache — gracefully handle quota exceeded
            try {
                // Clear old cache first to free space
                sessionStorage.removeItem(CACHE_KEY);
                sessionStorage.removeItem('hayya_search_cache_time');

                const cacheData = JSON.stringify({ leagues, teams, matches });
                sessionStorage.setItem(CACHE_KEY, cacheData);
                sessionStorage.setItem('hayya_search_cache_time', Date.now());
            } catch (storageErr) {
                console.warn('[HayyaSearch] Cache storage failed (quota exceeded), running without cache.', storageErr.message);
                // Clear any partial data
                try {
                sessionStorage.removeItem(CACHE_KEY);
                sessionStorage.removeItem('hayya_search_cache_time');
            } catch (_) { /* ignore */ }
        }

        } catch (e) {
            this.isDataLoaded = false;
            console.error('[HayyaSearch] Error:', e);
            throw e;
        }
    }

    performSearch(query) {
        if (!this.isDataLoaded) {
            return;
        }

        const q = query.toLowerCase().trim();
        if (!q) {
            this.renderSuggestions();
            return;
        }

        // 1. Filter Leagues
        const matchedLeagues = this.leaguesData.filter(l =>
            (l.name || '').toLowerCase().includes(q)
        ).slice(0, 5);

        // 2. Filter Teams
        const matchedTeams = this.teamsData.filter(t =>
            (t.name || '').toLowerCase().includes(q)
        ).slice(0, 8);

        // 3. Filter Matches
        const matchedMatches = this.matchesData.filter(m => {
            const h = (m.home_team_ar || m.home_team || m.localTeamName || m.team_home_name || '').toLowerCase();
            const a = (m.away_team_ar || m.away_team || m.visitorTeamName || m.team_away_name || '').toLowerCase();
            return h.includes(q) || a.includes(q);
        }).slice(0, 15);

        this.renderResults(matchedLeagues, matchedTeams, matchedMatches);
    }

    renderResults(leagues, teams, matches) {
        if (!leagues.length && !teams.length && !matches.length) {
            this.renderNoResults('لا توجد نتائج تطابق بحثك');
            return;
        }

        let html = '';

        // Group Matches by Date
        if (matches.length > 0) {
            const grouped = matches.reduce((acc, m) => {
                const label = m.searchDateLabel || 'اليوم';
                if (!acc[label]) acc[label] = [];
                acc[label].push(m);
                return acc;
            }, {});

            Object.entries(grouped).forEach(([label, mList]) => {
                html += `<div class="search-category" style="display: flex; flex-direction: column; padding: 0px;"><span class="search-category-title">مباريات ${label}</span>`;
                mList.forEach(m => {
                    const h = m.home_team_ar || m.home_team || m.localTeamName || m.team_home_name;
                    const a = m.away_team_ar || m.away_team || m.visitorTeamName || m.team_away_name;
                    const score = (m.score_home !== null && m.score_away !== null) ? `${m.score_home} - ${m.score_away}` : 'v';
                    const hLogo = this.getImageUrl(m.home_team_logo || m.home_logo || m.team_home_logo || m.localTeamLogo);
                    const aLogo = this.getImageUrl(m.away_team_logo || m.away_logo || m.team_away_logo || m.visitorTeamLogo);

                    html += `
                        <div class="search-result-item" onclick="window.location.href='${window.generateMatchSlug(m)}'">
                            <div class="search-match-mini">
                                <div class="team-mini"><img src="${hLogo}" onerror="this.src='assets/images/logo-font.png'"><span>${h}</span></div>
                                <div class="match-score-center single"><span class="match-score-mini">${score}</span></div>
                                <div class="team-mini"><span>${a}</span><img src="${aLogo}" onerror="this.src='assets/images/logo-font.png'"></div>
                            </div>
                        </div>`;
                });
                html += `</div>`;
            });
        }

        // Leagues Category
        if (leagues.length > 0) {
            html += `<div class="search-category" style="display: flex; flex-direction: column; padding: 0px;"><span class="search-category-title">الدوريات</span>`;
            leagues.forEach(l => {
                html += `
                    <div class="search-result-item" onclick="window.location.href='${window.generateLeagueSlug({ league_name: l.name })}'">
                        <img src="${l.logo || 'assets/images/logo-font.png'}" onerror="this.src='assets/images/logo-font.png'">
                        <div class="search-result-info"><span class="search-result-name">${l.name}</span><span class="search-result-meta">جدول الترتيب</span></div>
                    </div>`;
            });
            html += `</div>`;
        }

        // Teams Category
        if (teams.length > 0) {
            html += `<div class="search-category" style="display: flex; flex-direction: column; padding: 0px;"><span class="search-category-title">الفرق</span>`;
            teams.forEach(t => {
                html += `
                    <div class="search-result-item" onclick="window.location.href='${window.generateLeagueSlug({ league_name: t.leagueName })}?team=${encodeURIComponent(t.name)}'">
                        <img src="${t.logo || 'assets/images/logo-font.png'}" onerror="this.src='assets/images/logo-font.png'">
                        <div class="search-result-info"><span class="search-result-name">${t.name}</span><span class="search-result-meta">عرض الترتيب في الدوري</span></div>
                    </div>`;
            });
            html += `</div>`;
        }

        this.resultsDropdown.innerHTML = html;
        this.resultsDropdown.classList.add('active');
    }

    showLoader() {
        this.resultsDropdown.innerHTML = `
            <div class="search-loader-container">
                <div class="search-loader"></div>
            </div>
        `;
        this.resultsDropdown.classList.add('active');
    }

    renderSuggestions() {
        // Prepare dynamic clubs from loaded match data
        let dynamicClubs = [];
        const teamWeights = new Map();

        if (this.matchesData && this.matchesData.length > 0) {
            this.matchesData.forEach(m => {
                const statusStr = String(m.match_status || m.status || '').toLowerCase();
                const isLive = ['live', '1', '2', 'ht', '1h', '2h', 'et', 'p', 'pen'].includes(statusStr);
                const isFinished = ['finished', '3', 'ft', 'aet', 'ended'].includes(statusStr);
                const label = m.searchDateLabel || 'اليوم';

                let weight = 0;
                if (label === 'اليوم') {
                    if (isLive) weight = 1000;
                    else if (!isFinished) weight = 500;
                    else weight = 100;
                } else if (label === 'غداً') {
                    weight = 50;
                } else if (label === 'أمس') {
                    weight = 10;
                }

                const teams = [
                    { name: m.home_team_ar || m.home_team || m.localTeamName || m.team_home_name, logo: m.home_team_logo || m.home_logo || m.team_home_logo || m.localTeamLogo },
                    { name: m.away_team_ar || m.away_team || m.visitorTeamName || m.team_away_name, logo: m.away_team_logo || m.away_logo || m.team_away_logo || m.visitorTeamLogo }
                ];

                teams.forEach(t => {
                    if (t.name) {
                        const existing = teamWeights.get(t.name);
                        if (!existing || weight > existing.weight) {
                            teamWeights.set(t.name, { weight, logo: this.getImageUrl(t.logo) });
                        }
                    }
                });
            });

            dynamicClubs = Array.from(teamWeights.entries()).map(([name, data]) => ({
                name,
                logo: data.logo,
                weight: data.weight
            }));
        }

        // Sort by weight (highest first), then randomize within same weight
        const popularClubs = dynamicClubs.sort((a, b) => {
            if (b.weight !== a.weight) return b.weight - a.weight;
            return 0.5 - Math.random();
        }).slice(0, 6);

        // Prepare dynamic leagues from categories - limit to exactly 3
        let popularLeagues = [];
        if (this.leaguesData && this.leaguesData.length > 0) {
            popularLeagues = this.leaguesData.sort(() => 0.5 - Math.random()).slice(0, 3);
        } else {
            // Fallback leagues if data hasn't finished loading yet
            popularLeagues = [
                { name: 'دوري أبطال أوروبا', logo: 'https://media.api-sports.io/football/leagues/2.png' },
                { name: 'الدوري الإنجليزي الممتاز', logo: 'https://media.api-sports.io/football/leagues/39.png' },
                { name: 'الدوري الإسباني', logo: 'https://media.api-sports.io/football/leagues/140.png' }
            ].slice(0, 3);
        }

        let html = `
            <div class="search-suggestions">
                ${popularClubs.length > 0 ? `
                <div class="suggest-section">
                    <span class="suggest-title">أندية تلعب اليوم</span>
                    <div class="popular-clubs-row">
                        ${popularClubs.map(club => `
                            <div class="popular-club-item" title="${club.name}" onclick="setSearchValue('${club.name}')">
                                <img src="${club.logo}" onerror="this.src='assets/images/logo-font.png'" alt="${club.name}">
                            </div>
                        `).join('')}
                    </div>
                </div>` : ''}
                
                ${popularLeagues.length > 0 ? `
                <div class="suggest-section">
                    <span class="suggest-title">أهم الدوريات</span>
                    <div class="popular-leagues-grid">
                        ${popularLeagues.map(league => `
                            <div class="popular-league-pill" onclick="window.location.href='${window.generateLeagueSlug({ league_name: league.name })}'">
                                <img src="${league.logo}" onerror="this.src='assets/images/logo-font.png'" alt="${league.name}">
                                <span>${league.name}</span>
                            </div>
                        `).join('')}
                    </div>
                </div>` : ''}
            </div>
        `;

        this.resultsDropdown.innerHTML = html;
        this.resultsDropdown.classList.add('active');
    }

    renderNoResults(message) {
        this.resultsDropdown.innerHTML = `<div class="search-no-results"><i class="fa-solid fa-magnifying-glass"></i><p>${message}</p></div>`;
        this.resultsDropdown.classList.add('active');
    }

    getImageUrl(url) {
        if (!url) return 'assets/images/logo-font.png';
        if (url.startsWith('http')) return url;
        return (window.IMG_BASE_URL || '') + (url.startsWith('/') ? url.substring(1) : url);
    }

    closeResults() {
        this.resultsDropdown.classList.remove('active');
    }
}

// Global helper for setting search value from suggestions
window.setSearchValue = function (value) {
    const mobileInput = document.getElementById('mobile-search-input');
    const desktopInput = document.getElementById('header-search-input');
    const mobileModal = document.getElementById('mobile-search-modal');

    let targetInput = desktopInput;

    // Check if mobile modal is active
    if (mobileModal && mobileModal.classList.contains('active')) {
        targetInput = mobileInput;
    }

    if (targetInput) {
        targetInput.value = value;
        targetInput.dispatchEvent(new Event('input'));
        targetInput.focus();
    }
};

// Initialize on load
document.addEventListener('DOMContentLoaded', () => { window.HayyaSearch = new HayyaSearch(); });
