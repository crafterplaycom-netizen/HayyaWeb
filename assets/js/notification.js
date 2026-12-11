/**
 * HayyaWeb Notification System
 * Handles local browser notifications for football matches.
 * Features:
 * - LocalStorage based (Privacy focused)
 * - Match start alerts (60m, 10m, 1m)
 * - Goal detection (Polling)
 * - Custom Scheduler
 */

const NOTIFICATION_CONFIG = {
    API_PROXY: window.API_PROXY || 'api_proxy.php',
    STORAGE_KEY: 'hayya_notifications',
    POLL_INTERVAL: 60000, // Check every 60 seconds for goals/status
    SCHEDULER_INTERVAL: 30000, // Check every 30 seconds for time alerts
    ALERTS: [60, 10, 1] // Minutes before match
};

/**
 * XSS Protection: Escape HTML entities
 */
function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, m => map[m]);
}

class NotificationManager {
    constructor() {
        this.subscriptions = this.loadSubscriptions();
        this.cache = {}; // Runtime cache for deduplication

        // Start Loops
        this.initScheduler();
        this.initPoller();

        // Debug
        this.createDebugPanel();

        // Expose to window for script.js interaction
        window.notificationManager = this;
    }

    /**
     * Load subscriptions from LocalStorage
     */
    loadSubscriptions() {
        try {
            const data = localStorage.getItem(NOTIFICATION_CONFIG.STORAGE_KEY);
            return data ? JSON.parse(data) : {};
        } catch (e) {
            console.error('Failed to load notifications:', e);
            return {};
        }
    }

    /**
     * Save current subscriptions to LocalStorage
     */
    saveSubscriptions() {
        localStorage.setItem(NOTIFICATION_CONFIG.STORAGE_KEY, JSON.stringify(this.subscriptions));
    }

    /**
     * Request Browser Permission
     */
    async requestPermission() {
        console.log('[NotifyDebug] Checking permission state:', Notification.permission);

        if (!('Notification' in window)) {
            console.log('[NotifyDebug] Notifications API not supported in this browser.');
            alert('المتصفح لا يدعم الإشعارات');
            return false;
        }

        if (Notification.permission === 'granted') {
            console.log('[NotifyDebug] Permission is already granted.');
            return true;
        }

        console.log('[NotifyDebug] Requesting permission from user...');
        try {
            const permission = await Notification.requestPermission();
            console.log('[NotifyDebug] User responded:', permission);
            return permission === 'granted';
        } catch (error) {
            console.error('[NotifyDebug] Error requesting permission:', error);
            return false;
        }
    }

    /**
     * Toggle subscription for a match
     * @param {Object} match - The match object
     */
    async toggleSubscription(match) {
        console.log('[NotifyDebug] Toggling subscription for match:', match);
        const hasPermission = await this.requestPermission();
        if (!hasPermission) {
            console.log('[NotifyDebug] Permission denied or failed.');
            alert('يجب تفعيل الإشعارات لتلقي التنبيهات');
            return;
        }

        const matchId = match.match_id || match.id;

        if (this.subscriptions[matchId]) {
            // Unsubscribe
            delete this.subscriptions[matchId];
            this.showToast(`تم إلغاء تفعيل الجرس لمباراة ${this.getMatchTitle(match)}`);
        } else {
            // Subscribe
            const home = match.home_team_ar || match.home_team || match.home_team_en;
            const away = match.away_team_ar || match.away_team || match.away_team_en;

            // Timezone Correction for Scheduler
            const localParsed = this.parseMatchTime(match.match_date, match.match_time);
            let matchTimestamp = localParsed.getTime();

            if (typeof TimezoneManager !== 'undefined') {
                const diff = TimezoneManager.getHourDifference();
                // If Casablanca is 21:00 and Riyadh is 23:00, diff is +2.
                // localParsed (in Riyadh) will be 21:00 Riyadh. 
                // Actual match is 21:00 Casablanca = 23:00 Riyadh.
                matchTimestamp += (diff * 3600000);
            }

            this.subscriptions[matchId] = {
                id: matchId,
                home: home,
                away: away,
                time: match.match_time,
                date: match.match_date,
                timestamp: matchTimestamp,
                score_home: match.score_home || 0,
                score_away: match.score_away || 0,
                status: match.match_status || match.status,
                notified_start: [] // Track sent alerts [60, 10, 1]
            };
            this.showToast(`تم تفعيل الجرس لمباراة ${this.getMatchTitle(match)}`);
        }

        this.saveSubscriptions();
        this.updateUI(matchId);
    }

    isSubscribed(matchId) {
        return !!this.subscriptions[matchId];
    }

    getMatchTitle(match) {
        const home = match.home_team_ar || match.home_team || 'المضيف';
        const away = match.away_team_ar || match.away_team || 'الضيف';
        return `${home} ضد ${away}`;
    }

    /**
     * Convert date/time string to Date object
     * Handles inputs like '2023-10-20' and '21:00'
     */
    parseMatchTime(dateStr, timeStr) {
        if (!dateStr || !timeStr) return new Date(); // Fallback
        return new Date(`${dateStr}T${timeStr}:00`);
    }

    /**
     * Update UI Bell Icon
     */
    updateUI(matchId) {
        const btn = document.querySelector(`button[data-match-id="${matchId}"]`);
        if (!btn) return;

        const isSub = this.isSubscribed(matchId);
        const icon = btn.querySelector('i');

        if (isSub) {
            btn.classList.add('active');
            icon.classList.remove('fa-regular');
            icon.classList.add('fa-solid');
        } else {
            btn.classList.remove('active');
            icon.classList.remove('fa-solid');
            icon.classList.add('fa-regular');
        }
    }

    /**
     * Show internal toast message (UI Feedback)
     */
    showToast(msg, type = 'info') {
        let toast = document.getElementById('toast-notification');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'toast-notification';
            document.body.appendChild(toast);
        }

        // Determine icon based on type or content
        let icon = '<i class="fa-solid fa-bell"></i>';

        if (type === 'success') {
            icon = '<i class="fa-solid fa-check-circle"></i>';
        } else if (type === 'error') {
            icon = '<i class="fa-solid fa-circle-exclamation" style="color:#ef4444"></i>';
        } else {
            // Legacy/Auto detection
            if (msg.includes('إلغاء')) {
                icon = '<i class="fa-solid fa-bell-slash"></i>';
            } else if (msg.includes('تفعيل')) {
                icon = '<i class="fa-solid fa-check-circle"></i>';
            }
        }

        toast.innerHTML = `${icon} <span>${msg}</span>`;

        // Trigger animation
        toast.classList.remove('show');
        void toast.offsetWidth; // Force reflow
        toast.classList.add('show');

        // Clear existing timeout if any
        if (this.toastTimeout) clearTimeout(this.toastTimeout);

        this.toastTimeout = setTimeout(() => {
            toast.classList.remove('show');
        }, 3000);
    }

    /**
     * Send System Notification
     */
    sendNotification(title, body, tag = null) {
        console.log(`[NotifyDebug] Attempting to send notification: "${title}"`);

        // Relaxed check: Log warning but proceed, as Notification.permission might be lagging
        if (Notification.permission !== 'granted') {
            console.warn('[NotifyDebug] Notification.permission is:', Notification.permission, '- attempting to send anyway.');
        }

        try {
            const n = new Notification(title, {
                body: body,
                icon: window.SITE_LOGO || 'assets/images/logo-font.png',
                tag: tag,
                dir: 'rtl'
            });
            console.log('[NotifyDebug] Notification dispatched/sent object:', n);
        } catch (e) {
            console.error('[NotifyDebug] Error creating Notification object:', e);

            // Fallback: request permission again if it failed
            if (Notification.permission === 'default') {
                console.log('[NotifyDebug] Permission is default, requesting again...');
                Notification.requestPermission();
            }
        }
    }

    /**
     * SCHEDULER: Checks time-based alerts
     */
    initScheduler() {
        setInterval(() => {
            const now = new Date().getTime();

            Object.values(this.subscriptions).forEach(sub => {
                if (!sub.timestamp) return;

                const diffEnv = (sub.timestamp - now) / 60000; // diff in minutes

                NOTIFICATION_CONFIG.ALERTS.forEach(min => {
                    // Check if close enough (within 1 min window) and not sent
                    if (Math.abs(diffEnv - min) < 1 && !sub.notified_start.includes(min)) {
                        this.sendNotification(
                            'تذكير بالمباراة 🔔',
                            `تبقى ${min} دقيقة على بداية مباراة ${sub.home} و ${sub.away}`,
                            `start_${sub.id}_${min}`
                        );
                        sub.notified_start.push(min);
                        this.saveSubscriptions();
                    }
                });
            });

        }, NOTIFICATION_CONFIG.SCHEDULER_INTERVAL);
    }

    /**
     * POLLER: Checks for goals and status changes
     */
    initPoller() {
        setInterval(() => {
            this.pollMatches();
        }, NOTIFICATION_CONFIG.POLL_INTERVAL);
    }

    async pollMatches() {
        const subIds = Object.keys(this.subscriptions);
        if (subIds.length === 0) return;

        // Group by Date to minimize requests (usually just Today)
        const dates = [...new Set(Object.values(this.subscriptions).map(s => s.date))];

        for (const date of dates) {
            if (!date) continue; // Skip invalid dates
            await this.checkUpdatesForDate(date);
        }
    }

    async checkUpdatesForDate(date) {
        try {
            const url = `${NOTIFICATION_CONFIG.API_PROXY}?action=matches&date=${date}`;
            const res = await fetch(url);
            const json = await res.json();

            if (!json.status || !json.data) return;

            json.data.forEach(updatedMatch => {
                const id = String(updatedMatch.match_id || updatedMatch.id);
                const sub = this.subscriptions[id];

                if (sub) {
                    this.detectChanges(sub, updatedMatch);
                }
            });

            this.saveSubscriptions();

        } catch (e) {
            console.error('Poll Error:', e);
        }
    }

    detectChanges(sub, newMatch) {
        const newScoreHome = parseInt(newMatch.score_home || 0);
        const newScoreAway = parseInt(newMatch.score_away || 0);
        const oldScoreHome = parseInt(sub.score_home || 0);
        const oldScoreAway = parseInt(sub.score_away || 0);

        const newStatus = newMatch.match_status || newMatch.status;

        // Check Goals
        if (newScoreHome > oldScoreHome) {
            this.sendNotification(
                'هدف! ⚽',
                `جووول لـ ${sub.home}! النتيجة الآن ${newScoreHome} - ${newScoreAway}`,
                `goal_${sub.id}_home_${newScoreHome}`
            );
        }

        if (newScoreAway > oldScoreAway) {
            this.sendNotification(
                'هدف! ⚽',
                `جووول لـ ${sub.away}! النتيجة الآن ${newScoreHome} - ${newScoreAway}`,
                `goal_${sub.id}_away_${newScoreAway}`
            );
        }

        // Check Status (Start/End)
        if (sub.status !== newStatus) {
            // Simplified status check
            if (['1h', 'live', '1'].includes(newStatus) && !['1h', 'live', '1'].includes(sub.status)) {
                this.sendNotification('بداية المباراة 🏟️', `انطلقت مباراة ${sub.home} ضد ${sub.away}`, `status_${sub.id}_start`);
            }
        }

        // Update Subscription Data
        sub.score_home = newScoreHome;
        sub.score_away = newScoreAway;
        sub.status = newStatus;
    }


    createDebugPanel() {
        const panel = document.createElement('div');
        panel.id = 'notify-debug-panel';
        panel.innerHTML = `
            <style>
                #notify-debug-panel {
                    display: none; /* Hidden by user request for future use */
                    position: fixed;
                    right: 20px;
                    bottom: 20px;
                    background: #1a1a1a;
                    border: 1px solid #333;
                    padding: 15px;
                    border-radius: 10px;
                    z-index: 9999;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.5);
                    font-family: 'Tajawal', sans-serif;
                    width: 200px;
                    text-align: right;
                }
                #notify-debug-panel h4 {
                    color: #fff;
                    margin: 0 0 10px 0;
                    font-size: 14px;
                    text-align: center;
                    border-bottom: 1px solid #333;
                    padding-bottom: 5px;
                }
                #notify-debug-panel button {
                    display: block;
                    width: 100%;
                    padding: 8px;
                    margin-bottom: 5px;
                    background: #333;
                    color: #fff;
                    border: none;
                    border-radius: 5px;
                    cursor: pointer;
                    font-size: 12px;
                    transition: background 0.2s;
                }
                #notify-debug-panel button:hover {
                    background: #444;
                }
                #notify-debug-panel button.primary {
                    background: #2ecc71; 
                    color: #000;
                    font-weight: bold;
                }
            </style>
            <h4>🐞 اختبار الإشعارات</h4>
            <button onclick="notificationManager.requestPermission()">🔔 طلب الإذن</button>
            <button class="primary" onclick="notificationManager.testGoal()">⚽ هدف (تجريبي)</button>
            <button onclick="notificationManager.testStart()">🏟️ بداية مباراة</button>
            <button onclick="notificationManager.testAlert(10)">⏱️ قبل 10 دقائق</button>
            <button onclick="notificationManager.testAlert(60)">⏱️ قبل ساعة</button>
        `;
        document.body.appendChild(panel);
    }

    async testGoal() {
        console.log('[NotifyDebug] testGoal initiated.');
        if (Notification.permission !== 'granted') {
            await this.requestPermission();
        }
        this.sendNotification(
            'هدف! ⚽',
            'جووول! ريال مدريد سجل هدف التقدم 1-0 على برشلونة',
            'test_goal_' + Date.now()
        );
    }

    async testStart() {
        console.log('[NotifyDebug] testStart initiated.');
        if (Notification.permission !== 'granted') {
            await this.requestPermission();
        }
        this.sendNotification(
            'بداية المباراة 🏟️',
            'انطلقت مباراة القمة الآن!',
            'test_start_' + Date.now()
        );
    }

    async testAlert(mins) {
        console.log('[NotifyDebug] testAlert initiated for:', mins);
        if (Notification.permission !== 'granted') {
            await this.requestPermission();
        }
        this.sendNotification(
            'تذكير ⏰',
            `المباراة ستبدأ خلال ${mins} دقيقة`,
            'test_alert_' + Date.now()
        );
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    new NotificationManager();
});
