// إعدادات الاتصال
const apiKey = 'YOUR_API_KEY';
const endpoint = 'http://localhost/sport/api/get_data.php';

// 1. دالة مساعدة للتعامل مع الـ API
async function fetchFromApi(action, params = {}) {
    const queryParams = new URLSearchParams({ action, api_key: apiKey, ...params });
    const response = await fetch(`${endpoint}?${queryParams}`);
    return await response.json();
}

// 2. جلب مباريات اليوم (أو تاريخ محدد)
async function getMatches(date = '') {
    const res = await fetchFromApi('matches', { date });
    res.data.forEach(m => {
        // استخدام الأسماء المترجمة إذا توفرت
        const home = m.home_team_en || m.home_team;
        const away = m.away_team_en || m.away_team;
        console.log(`${home} vs ${away} | الوقت: ${m.match_time}`);
    });
}

// 3. جلب تفاصيل المباراة الكاملة (البث، الأحداث، التشكيلة، الإحصائيات، الترتيب، المواجهات السابقة)
async function getMatchFullDetails(matchId) {
    // نستخدم include_standings لجلب جدول الترتيب مع المباراة
    const res = await fetchFromApi('match', { id: matchId, include_standings: 'true' });
    const m = res.data;
    
    const home = m.home_team_en || m.home_team;
    const away = m.away_team_en || m.away_team;
    console.log(`المباراة: ${home} vs ${away}`);
    console.log(`ملعب المباراة: ${m.stadium_name}`);
    
    // أ. روابط البث المباشر (Live Stream)
    if (m.live_url) console.log('رابط البث:', m.live_url);

    // ب. التشكيلة (Lineups) مع الترجمة والصور
    if (m.lineup_home) {
        const homeLineup = JSON.parse(m.lineup_home);
        console.log('--- تشكيلة المضيف ---');
        
        // بيانات المدرب
        const coachName = homeLineup.coach_en || homeLineup.coach;
        const coachImage = homeLineup.coach_image;
        console.log(`المدرب: ${coachName}`);
        console.log(`صورة المدرب: ${coachImage}`);
        
        // اللاعبين الأساسيين
        homeLineup.starting.forEach(player => {
            // الاسم المترجم للاعب وصورته
            let name = player.name_en || player.name; 
            let info = `${name} (#${player.number || '-'})`;
            if (player.is_captain) info += ' [C]';
            console.log(info, 'الصورة:', player.image);
        });
    }

    // ج. الأحداث (Events) مع الترجمة
    if (m.events) {
        console.log('--- أحداث المباراة ---');
        m.events.forEach(ev => {
            const playerName = ev.player_name_en || ev.player_name;
            console.log(`${ev.event_minute}' | ${ev.event_type}: ${playerName}`);
        });
    }

    // د. المواجهات المباشرة (H2H) والنتائج الأخيرة (Form)
    if (m.previous_matches_data) {
        const history = JSON.parse(m.previous_matches_data);
        
        // 1. المواجهات المباشرة (Head-to-Head)
        if (history.h2h) {
            console.log('--- إحصائيات H2H ---');
            console.log(`فوز المضيف: ${history.h2h.stats.teamAWins}`);
            console.log(`فوز الضيف: ${history.h2h.stats.teamBWins}`);
            console.log(`تعادلات: ${history.h2h.stats.draws}`);
            
            history.h2h.matches.forEach(pm => {
                console.log(`${pm.date}: ${pm.home_team} ${pm.score_home}-${pm.score_away} ${pm.away_team}`);
            });
        }

        // 2. نتائج الفريق المضيف الأخيرة (Form) وإحصائياته
        if (history.teamA) {
            console.log(`--- نتائج ${home} الأخيرة ---`);
            const statsA = history.teamA.stats;
            console.log(`الأهداف المسجلة: ${statsA.goals_scored}, المستقبلة: ${statsA.goals_conceded}`);
            console.log(`نسبة +2.5 هدف: ${statsA.over25}/${statsA.total_games}`);
            
            history.teamA.results.forEach(r => {
                console.log(`[${r.result}] ${r.home_team} ${r.score_home}-${r.score_away} ${r.away_team}`);
            });
        }
    }

    // هـ. جدول ترتيب الدوري (Standings) مع الترجمة
    if (m.standings) {
        console.log('--- جدول الترتيب ---');
        m.standings.forEach(row => {
            const teamName = row.team_name_en || row.team_name;
            console.log(`${row.rank}. ${teamName} | Pts: ${row.points}`);
        });
    }
}

// 4. جلب الأخبار وتفاصيلها (مع الترجمة)
async function getNews() {
    const res = await fetchFromApi('news', { limit: 10 });
    const firstNews = res.data[0];
    
    // جلب تفاصيل الخبر بالـ ID
    const details = await fetchFromApi('news_details', { id: firstNews.id });
    const n = details.data;
    
    console.log('العنوان (عربي):', n.title);
    console.log('العنوان (إنجليزي):', n.title_en);
    console.log('المحتوى (عربي):', n.body);
    console.log('المحتوى (إنجليزي):', n.body_en);
    console.log('رابط الصورة:', n.image);
}

// 5. جلب الدوريات والفرق والبلدان (مع الترجمة والشعارات)
async function getGeneralData() {
    // الدوريات
    const leagues = await fetchFromApi('leagues');
    console.log('الدوريات:', leagues.data); // تشمل name_ar, name_en, logo_url

    // الفرق
    const teams = await fetchFromApi('teams');
    console.log('الفرق:', teams.data); // تشمل name_ar, name_en, logo_url

    // البلدان
    const countries = await fetchFromApi('countries');
    console.log('البلدان:', countries.data); // تشمل name_ar, name_en, logo_url
}

// 6. جلب جداول الترتيب لجميع الدوريات (مثل صفحة standings.php)
async function getAllLeaguesStandings() {
    const res = await fetchFromApi('leagues_standings');
    res.data.forEach(league => {
        console.log(`دوري: ${league.league_name_ar || league.league_name}`);
        console.log('الترتيب:', league.standings); // مصفوفة تحتوي على ترتيب الفرق
    });
}

// 7. جلب اللاعبين (مع إمكانية البحث والترجمة)
async function getPlayers() {
    // مثال: البحث عن لاعب
    const res = await fetchFromApi('players', { search: 'Messi' });
    
    console.log(`تم العثور على ${res.total} لاعب:`);
    res.data.forEach(p => {
        console.log(`الاسم (عربي): ${p.name_ar}`);
        console.log(`الاسم (إنجليزي): ${p.name_en}`);
        console.log(`الفريق: ${p.team_name}`);
    });
}

// 8. شرح هيكل بيانات المواجهات السابقة (H2H & Form)
/*
حقل previous_matches_data يحتوي على:
- h2h: { matches: [], stats: { teamAWins, teamBWins, draws, teamAGoals, teamBGoals, over25, btts } }
- teamA: { results: [], stats: { goals_scored, goals_conceded, over25, btts, total_games } }
- teamB: { results: [], stats: { goals_scored, goals_conceded, over25, btts, total_games } }
*/

