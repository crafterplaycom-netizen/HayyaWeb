/**
 * Advanced Football Lineup Visualizer
 * Optimized for: Position mapping (x,y), Player images, and Team Toggle
 */

let currentMatchLineup = null;
let activeTeamSide = 'home';

function getPersonImage(url) {
    const defaultPerson = 'assets/images/dark.webp';
    const fallback = 'assets/images/dark.webp';
    if (!url || url === defaultPerson) return fallback;
    return url;
}

const ASSIST_ICON_SVG = `<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" fill="none" viewBox="0 0 16 17" style="width: 12px; height: 12px;"><g clip-path="url(#assist-2_svg__a)"><path fill="#0038E0" d="m.908 8.49-.265-.17a.414.414 0 0 1-.139-.548l.815-1.475 1.147.736-1.002 1.355a.414.414 0 0 1-.556.102M2.928 9.85l-.262-.173a.414.414 0 0 1-.13-.55l.836-1.463 1.136.754-1.022 1.34a.414.414 0 0 1-.558.093M7.431 13.512l-.262-.174a.41.41 0 0 1-.137-.54l.806-1.415 1.137.754-.993 1.292a.41.41 0 0 1-.55.083M9.356 14.741l-.271-.16a.41.41 0 0 1-.167-.532l.726-1.46 1.175.694-.919 1.345a.407.407 0 0 1-.544.113M11.325 15.885l-.278-.146a.41.41 0 0 1-.194-.524l.647-1.496 1.208.633-.845 1.393a.405.405 0 0 1-.538.14M13.545 16.809l-.286-.132a.413.413 0 0 1-.22-.514l.565-1.53 1.238.57-.769 1.438c-.1.185-.33.259-.528.168"></path><path fill="#0038E0" d="M15.692 14.071c-.083-.105-14.29-10.56-14.1-10.926l-.566.892a37 37 0 0 0-.88 1.905.74.74 0 0 0 .35.934c1.136.583 3.712 2.034 5.63 4.078 2.065 2.2 6.432 4.446 8.02 5.038 1.411.527 2.102-1.21 1.545-1.92"></path><path fill="#E1EFFB" d="M4.564.858c-1.697.435-2.87 1.995-3.538 3.179a1.507 1.507 0 0 0 .594 2.062c1.361.743 3.548 2.088 5.172 3.817 2.532 2.698 8.854 5.596 8.854 5.596a1.48 1.48 0 0 0-.101-1.753c-1.262-1.52-3.864-4.766-4.725-6.702-.61-1.37-.801-2.476-.792-3.114a.484.484 0 0 0-.518-.487l-1.566.109A2 2 0 0 1 6.008 2.48C5.618 1.703 5.028.74 4.564.858"></path><path fill="#0038E0" d="M6.792 9.917C5.17 8.187 2.982 6.843 1.621 6.1a1.51 1.51 0 0 1-.667-1.916 36 36 0 0 0-.807 1.759.74.74 0 0 0 .349.933c1.136.583 3.712 2.034 5.63 4.078 2.065 2.2 6.432 4.446 8.02 5.039.697.26 1.218-.033 1.5-.48-.016-.007-6.325-2.901-8.854-5.596"></path><path fill="#BACED8" d="M8.473 8.983C6.849 7.253 4.66 5.907 3.299 5.165A1.506 1.506 0 0 1 2.71 3.1c.402-.711.986-1.557 1.755-2.213-1.641.47-2.78 1.988-3.436 3.148A1.51 1.51 0 0 0 1.62 6.1c1.36.743 3.548 2.088 5.171 3.817 2.532 2.698 8.854 5.596 8.854 5.596a1.48 1.48 0 0 0-.027-1.657.5.5 0 0 0-.168-.15c-.729-.41-5.454-3.1-6.978-4.723"></path><path fill="#0038E0" d="m4.433 7.868 5.849-2.297a6.8 6.8 0 0 1-.244-1.325L3.106 6.97c.426.269.875.57 1.327.899M6.708 9.83l4.613-1.812a10 10 0 0 1-.598-1.186L5.645 8.827c.369.316.727.652 1.063 1.003"></path><path fill="#3F4A4A" d="m5.052 6.207-1.946.764.003.003c.425.268.873.567 1.323.896h.001l1.923-.755a23 23 0 0 0-1.304-.908M8.473 8.98a14 14 0 0 0-.931-.902l-1.897.745c.369.317.727.652 1.063 1.003l1.872-.735z"></path><path fill="#0038E0" d="m13.01 10.583.033-.006c-.92-1.248-1.79-2.55-2.222-3.521-.61-1.371-.802-2.476-.792-3.114a.484.484 0 0 0-.518-.488l-.997.07c-.006 1.448 1.634 7.006 4.496 7.06"></path><path fill="#E1EFFB" d="M4.508 3.197c.602 0 1.15-.226 1.566-.598a2 2 0 0 1-.065-.118C5.618 1.703 5.03.738 4.565.858c-.804.206-1.49.665-2.06 1.216a2.35 2.35 0 0 0 2.003 1.123"></path><path fill="#D0E2EF" d="M2.986 2.638c.378-.595.87-1.232 1.478-1.751L4.414.9c-.74.222-1.375.657-1.91 1.174q.197.32.482.563"></path></g><defs><clipPath id="assist-2_svg__a"><path fill="#fff" d="M0 .848h16v16H0z"></path></clipPath></defs></svg>`;
const SUB_ICON_SVG = `<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" fill="none" viewBox="0 0 8 10" style="width: 10px; height: 12.5px;"><path fill="#DD2704" d="M3.806 7.841a.17.17 0 0 1 .157-.095H5.18V3.204a.15.15 0 0 1 .05-.115.18.18 0 0 1 .124-.046h1.043q.077 0 .125.046a.15.15 0 0 1 .05.115v4.542h1.216q.114 0 .158.095a.15.15 0 0 1-.027.176L6.017 9.95a.18.18 0 0 1-.125.05.19.19 0 0 1-.13-.05L3.833 8.017a.15.15 0 0 1-.027-.176"></path><path fill="#48FF5A" d="M4.194 2.159a.17.17 0 0 1-.157.095H2.82v4.542a.15.15 0 0 1-.05.115.18.18 0 0 1-.124.046H1.603a.18.18 0 0 1-.125-.046.15.15 0 0 1-.05-.115V2.254H.213q-.114 0-.158-.095a.15.15 0 0 1 .027-.176L1.983.05A.18.18 0 0 1 2.108 0q.075 0 .13.05l1.93 1.933a.15.15 0 0 1 .026.176"></path></svg>`;

function renderLineups(match) {
    currentMatchLineup = match;
    const container = document.getElementById('match-lineup-content');
    if (!container) return;

    // Parse Data
    let home = typeof match.lineup_home === 'string' ? JSON.parse(match.lineup_home) : match.lineup_home;
    let away = typeof match.lineup_away === 'string' ? JSON.parse(match.lineup_away) : match.lineup_away;

    if (!home || !home.starting || !away || !away.starting) {
        container.innerHTML = `
            <div class="statistics-empty">
                <i class="fa-solid fa-users-slash"></i>
                <p>التشكيلة غير متوفرة لهذه المباراة حالياً.</p>
            </div>`;
        return;
    }

    renderLineupUI(container, home, away, match);
}

function renderLineupUI(container, home, away, match) {
    const currentTeam = activeTeamSide === 'home' ? home : away;

    container.innerHTML = `
        <div class="lineup-container">
            <!-- Team Switcher -->
            <div class="lineup-switcher">
                <button class="switcher-btn ${activeTeamSide === 'home' ? 'active' : ''}" onclick="switchLineupTeam('home')">
                    <span>${match.home_team}</span>
                </button>
                <button class="switcher-btn ${activeTeamSide === 'away' ? 'active' : ''}" onclick="switchLineupTeam('away')">
                    <span>${match.away_team}</span>
                </button>
            </div>

            <!-- Team & Coach Info Header -->
            <div class="team-header-info">
                <div class="coach-identity">
                    <div class="coach-img-wrapper">
                        <img src="${getPersonImage(currentTeam.coach_image)}" alt="Coach" onerror="this.src='assets/images/dark.webp'">
                    </div>
                    <span class="coach-name">${currentTeam.coach_ar || currentTeam.coach || 'غير معروف'}</span>
                </div>

                <div class="team-identity">
                    <span class="formation-badge">${currentTeam.formation || '4-3-3'}</span>
                    <div class="team-logo-wrapper">
                         <img src="${activeTeamSide === 'home' ? match.home_logo : match.away_logo}" alt="Team Logo" onerror="this.src='assets/images/logo-font.png'">
                    </div>
                </div>
            </div>

            <!-- Pitch Section -->
            <div class="pitch-wrapper">
                <img src="assets/images/mal3ab.jpg" class="pitch-bg-img" alt="">
                <div class="pitch-team-half">
                    ${renderPitchPlayers(currentTeam.starting)}
                </div>
            </div>

            <!-- Unified Comparison Table (Bench & Injuries) -->
            <div class="comparison-section">
                ${(home.substitutes?.length > 0 || away.substitutes?.length > 0) ? `
                <div class="comparison-block">
                    <!-- Bench Header & Logos -->
                    <div class="comparison-header">
                        <div class="section-title">
                            <i class="fa-solid fa-arrow-right-arrow-left fa-rotate-90"></i>
                            <span>الاحتياط</span>
                        </div>
                        <div class="logos-row">
                            <img src="${match.home_logo}" alt="${match.home_team}" title="${match.home_team}" onerror="this.src='assets/images/logo-font.png'">
                            <img src="${match.away_logo}" alt="${match.away_team}" title="${match.away_team}" onerror="this.src='assets/images/logo-font.png'">
                        </div>
                    </div>
                    
                    <div class="comparison-list">
                        ${renderComparisonList(home.substitutes, away.substitutes)}
                    </div>
                </div>
                ` : ''}

                ${(home.injuries?.length > 0 || away.injuries?.length > 0) ? `
                <div class="comparison-block">
                    <div class="comparison-header">
                        <div class="section-title">
                            <i class="fa-solid fa-user-injured"></i>
                            <span>الإصابات</span>
                        </div>
                        <div class="logos-row">
                            <img src="${match.home_logo}" alt="${match.home_team}" title="${match.home_team}" onerror="this.src='assets/images/logo-font.png'">
                            <img src="${match.away_logo}" alt="${match.away_team}" title="${match.away_team}" onerror="this.src='assets/images/logo-font.png'">
                        </div>
                    </div>
                    <div class="comparison-list">
                        ${renderComparisonList(home.injuries, away.injuries)}
                    </div>
                </div>
                ` : ''}

                ${(home.suspensions?.length > 0 || away.suspensions?.length > 0) ? `
                <div class="comparison-block">
                    <div class="comparison-header">
                        <div class="section-title">
                            <i class="fa-solid fa-ban"></i>
                            <span>الغائبين</span>
                        </div>
                        <div class="logos-row">
                            <img src="${match.home_logo}" alt="${match.home_team}" title="${match.home_team}" onerror="this.src='assets/images/logo-font.png'">
                            <img src="${match.away_logo}" alt="${match.away_team}" title="${match.away_team}" onerror="this.src='assets/images/logo-font.png'">
                        </div>
                    </div>
                    <div class="comparison-list">
                        ${renderComparisonList(home.suspensions, away.suspensions)}
                    </div>
                </div>
                ` : ''}
            </div>
        </div>
    `;
}

function renderComparisonList(homeList, awayList) {
    homeList = homeList || [];
    awayList = awayList || [];

    const homeEmpty = homeList.length === 0;
    const awayEmpty = awayList.length === 0;

    // If both lists are empty, return nothing (section will be hidden)
    if (homeEmpty && awayEmpty) {
        return '';
    }

    let html = '';

    // If one side is completely empty, use a different layout
    if (homeEmpty) {
        html = `<div class="comparison-split">
            <div class="empty-side home"><span class="empty-msg-small">لا يوجد نتائج</span></div>
            <div class="players-side away">`;
        for (let i = 0; i < awayList.length; i++) {
            html += `<div class="single-player-row">${renderAwayPlayer(awayList[i])}</div>`;
        }
        html += `</div></div>`;
        return html;
    }

    if (awayEmpty) {
        html = `<div class="comparison-split">
            <div class="players-side home">`;
        for (let i = 0; i < homeList.length; i++) {
            html += `<div class="single-player-row">${renderHomePlayer(homeList[i])}</div>`;
        }
        html += `</div>
            <div class="empty-side away"><span class="empty-msg-small">لا يوجد نتائج</span></div>
        </div>`;
        return html;
    }

    // Normal case: both have players
    const maxLen = Math.max(homeList.length, awayList.length);
    for (let i = 0; i < maxLen; i++) {
        const hPlayer = homeList[i];
        const aPlayer = awayList[i];

        html += `<div class="bench-row">`;

        if (hPlayer) {
            html += renderHomePlayer(hPlayer);
        } else {
            html += `<div class="bench-player home empty"></div>`;
        }

        if (aPlayer) {
            html += renderAwayPlayer(aPlayer);
        } else {
            html += `<div class="bench-player away empty"></div>`;
        }

        html += `</div>`;
    }

    return html;
}

function renderHomePlayer(player) {
    return `
        <div class="bench-player home">
            <div class="p-info">
                <span class="p-name">${player.name_ar || player.name}</span>
                ${player.number ? `<span class="p-num">${player.number}</span>` : ''}
            </div>
            <div class="p-img">
                 <img src="${getPersonImage(player.image || player.photo)}" onerror="this.src='assets/images/dark.webp'">
                 ${renderPlayerBadges(player.events)}
            </div>
        </div>`;
}

function renderAwayPlayer(player) {
    return `
        <div class="bench-player away">
            <div class="p-img">
                 <img src="${getPersonImage(player.image || player.photo)}" onerror="this.src='assets/images/dark.webp'">
                 ${renderPlayerBadges(player.events)}
            </div>
            <div class="p-info">
                ${player.number ? `<span class="p-num">${player.number}</span>` : ''}
                <span class="p-name">${player.name_ar || player.name}</span>
            </div>
        </div>`;
}

function renderMiniBadge(events) {
    if (!events) return '';
    // Simply showing standard events if they exist
    if (events.goals > 0 || events.penalties_scored > 0) return '<span class="mini-event goal"><i class="fa-solid fa-futbol"></i></span>';
    if (events.assists > 0) return `<span class="mini-event assist">${ASSIST_ICON_SVG}</span>`;
    if (events.red_cards > 0) return '<span class="mini-event card red"></span>';
    if (events.yellow_cards > 0) return '<span class="mini-event card yellow"></span>';
    if (events.subbed_in) return `<span class="mini-event sub">${SUB_ICON_SVG}</span>`;
    return '';
}

function switchLineupTeam(side) {
    activeTeamSide = side;
    if (currentMatchLineup) {
        renderLineups(currentMatchLineup);
    }
}


function renderPitchPlayers(players) {
    const isHorizontal = window.innerWidth > 768;

    return players.map(player => {
        const pos = calculatePlayerPosition(player, isHorizontal);
        const imgUrl = getPersonImage(player.image || player.photo);

        // Event Icons from player.events (inside lineup data)
        const events = player.events || {};
        const badgesHtml = renderPlayerBadges(events);

        return `
            <div class="player-node" style="top: ${pos.top}; left: ${pos.left};">
                <div class="player-tooltip">
                    <span class="tooltip-num">${player.number}</span>
                    <span class="tooltip-name">${player.name_ar || player.name}</span>
                </div>
                <div class="player-visual">
                    <div class="player-img-container">
                        <img src="${imgUrl}" alt="${player.name}" onerror="this.src='assets/images/dark.webp'">
                    </div>
                    ${badgesHtml}
                    ${player.is_captain ? `<div class="captain-badge">C</div>` : ''}
                </div>
                <div class="player-name-lineup">
                    <span class="player-num-small-pitch">${player.number}</span>
                    ${player.name_ar || player.name}
                </div>
            </div>
        `;
    }).join('');
}


function renderPlayerBadges(events) {
    let html = '';
    if (!events) return '';

    // Scoring & Assists (Combined Badge)
    const totalGoals = (events.goals || 0) + (events.penalties_scored || 0);
    const hasGoals = totalGoals > 0;
    const hasAssists = events.assists > 0;

    if (hasGoals || hasAssists) {
        html += `<div class="event-badge scoring-badge">`;

        // Goals
        if (hasGoals) {
            for (let i = 0; i < totalGoals; i++) {
                html += '<i class="fa-solid fa-futbol goal-icon"></i>';
            }
        }

        // Separator
        if (hasGoals && hasAssists) {
            html += '<span class="badge-separator"></span>';
        }

        // Assists
        if (hasAssists) {
            for (let i = 0; i < events.assists; i++) {
                html += ASSIST_ICON_SVG;
            }
        }

        html += `</div>`;
    }

    // Cards
    if (events.red_cards > 0 || events.card_second_yellow > 0) {
        html += `<div class="event-badge card-circle" title="بطاقة حمراء">
                    <span class="inner-card red"></span>
                 </div>`;
    } else if (events.yellow_cards > 0) {
        html += `<div class="event-badge card-circle" title="بطاقة صفراء">
                    <span class="inner-card yellow"></span>
                 </div>`;
    }

    // Substitutions
    if (events.subbed_out) {
        html += `<div class="event-badge substitution" title="تم استبداله">
                    ${SUB_ICON_SVG}
                 </div>`;
    } else if (events.subbed_in) {
        html += `<div class="event-badge substitution" title="دخل كبديل">
                    ${SUB_ICON_SVG}
                 </div>`;
    }

    return html;
}

function calculatePlayerPosition(player, isHorizontal) {
    let top = '50%', left = '50%';

    // API Coords: x=0-100 (horizontal), y=0-100 (vertical)
    // Goal is typically at y=0 or small y

    if (player.position && typeof player.position.x !== 'undefined') {
        const x = player.position.x;
        const y = player.position.y;

        if (isHorizontal) {
            // Horizontal Pitch (Goal at Left)
            // y maps to left (0=Goal)
            // x maps to top (0=Bottom side of screen, 100=Top side)
            left = (y * 0.94 + 3) + '%';
            top = (x * 0.9 + 5) + '%';
        } else {
            // Vertical Pitch (Goal at Bottom)
            // x maps to left
            // y maps to top (but invert so 0 is bottom)
            left = x + '%';
            top = (100 - (y * 0.92 + 4)) + '%';
        }
    } else if (player.grid) {
        // Fallback for grid format x:y
        const [gx, gy] = player.grid.split(':').map(Number);
        if (isHorizontal) {
            // Assuming grid x is vertical, y is horizontal
            left = (gy * 20 - 10) + '%';
            top = (gx * 20 - 10) + '%';
        } else {
            // Assuming grid x is vertical, y is horizontal
            left = (gy * 20 - 10) + '%';
            top = (gx * 20 - 10) + '%';
        }
    }

    return { top, left };
}

// Re-render on window resize to switch horizontal/vertical
window.addEventListener('resize', () => {
    if (currentMatchLineup) {
        renderLineups(currentMatchLineup);
    }
});


function renderPlayerList(players) {
    if (!players || players.length === 0) return '<p class="empty-msg">لا توجد جلب للبيانات حالياً.</p>';

    return players.map(p => {
        const events = p.events || {};
        const eventIcons = renderListEvents(events);

        return `
            <div class="player-list-item">
                <div class="player-main-info">
                    <div class="player-img-wrapper">
                        <img src="${getPersonImage(p.image || p.photo)}" 
                             class="player-img-mini" onerror="this.src='assets/images/dark.webp'">
                    </div>
                    <div class="player-details-mini">
                        <div class="player-name-text">
                            ${p.name_ar || p.name}
                            ${p.is_captain ? '<span class="captain-tag-mini">[C]</span>' : ''}
                        </div>
                        <div class="player-num-tag">#${p.number || '--'}</div>
                    </div>
                </div>
                <div class="player-list-events">
                    ${eventIcons}
                </div>
            </div>
        `;
    }).join('');
}

function renderListEvents(events) {
    let html = '';

    // Cards
    if (events.red_cards > 0 || events.card_second_yellow > 0) {
        html += '<span class="list-event-card red"></span>';
    } else if (events.yellow_cards > 0) {
        html += '<span class="list-event-card yellow"></span>';
    }

    // Goals
    const totalGoals = (events.goals || 0) + (events.penalties_scored || 0);
    if (totalGoals > 0) {
        html += `<span class="list-event-icon goal"><i class="fa-solid fa-futbol"></i> ${totalGoals > 1 ? `x${totalGoals}` : ''}</span>`;
    }

    // Assists
    if (events.assists > 0) {
        html += `<span class="list-event-icon assist">${ASSIST_ICON_SVG} ${events.assists > 1 ? `x${events.assists}` : ''}</span>`;
    }

    // Substitutions
    if (events.subbed_in) {
        html += `<span class="list-event-icon sub-in">${SUB_ICON_SVG}</span>`;
    }
    if (events.subbed_out) {
        html += `<span class="list-event-icon sub-out">${SUB_ICON_SVG}</span>`;
    }

    return html;
}
