/**
 * HayyaWeb Intelligence - Universal Timezone Converter
 * Handles Casablanca to Local/Custom conversion
 */

const TimezoneManager = {
    serverTimezone: 'Africa/Casablanca',

    // Available Timezone Options
    options: {
        'auto': { label: 'تلقائي (حسب جهازك)', zone: Intl.DateTimeFormat().resolvedOptions().timeZone },
        'saudi': { label: 'مكة المكرمة (KSA)', zone: 'Asia/Riyadh' },
        'utc': { label: 'التوقيت العالمي (UTC)', zone: 'UTC' },
        'morocco': { label: 'توقيت المغرب', zone: 'Africa/Casablanca' }
    },

    /**
     * Get currently active timezone key
     */
    getSelectedKey() {
        return localStorage.getItem('user_timezone') || 'auto';
    },

    /**
     * Get currently active timezone zone string
     */
    getActiveZone() {
        const key = this.getSelectedKey();
        return this.options[key]?.zone || this.options['auto'].zone;
    },

    /**
     * Get the hour difference between Casablanca and the active timezone
     */
    getHourDifference() {
        try {
            const now = new Date();
            const activeZone = this.getActiveZone();

            const formatterCas = new Intl.DateTimeFormat('en-US', { timeZone: this.serverTimezone, hour: 'numeric', hour12: false });
            const formatterActive = new Intl.DateTimeFormat('en-US', { timeZone: activeZone, hour: 'numeric', hour12: false });

            const casHour = parseInt(formatterCas.format(now));
            const activeHour = parseInt(formatterActive.format(now));

            return activeHour - casHour;
        } catch (e) {
            return 0;
        }
    },

    /**
     * Converts a time string (HH:MM) from Casablanca to Active Timezone
     */
    convertToLocalTime(timeStr) {
        if (!timeStr || !timeStr.includes(':')) return timeStr;

        let cleanTime = timeStr.replace(/[^\d:]/g, '');
        let parts = cleanTime.split(':');
        if (parts.length < 2) return timeStr;

        let [h, m] = parts.map(Number);

        if (timeStr.includes('مساءً') && h < 12) h += 12;
        else if (timeStr.includes('صباحاً') && h === 12) h = 0;

        const diff = this.getHourDifference();
        let newH = (h + diff + 24) % 24;

        const formattedTime = `${String(newH).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
        const suffix = newH >= 12 ? 'مساءً' : 'صباحاً';
        return `${formattedTime} ${suffix}`;
    },

    /**
     * Simple HH:MM conversion
     */
    formatRaw(timeStr) {
        if (!timeStr || !timeStr.includes(':')) return timeStr;
        let cleanTime = timeStr.replace(/[^\d:]/g, '');
        let parts = cleanTime.split(':');
        if (parts.length < 2) return timeStr;

        let [h, m] = parts.map(Number);

        if (timeStr.includes('مساءً') && h < 12) h += 12;
        else if (timeStr.includes('صباحاً') && h === 12) h = 0;

        const diff = this.getHourDifference();
        let newH = (h + diff + 24) % 24;
        return `${String(newH).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
    },

    getCasablancaDate() {
        try {
            const options = { timeZone: this.serverTimezone, year: 'numeric', month: '2-digit', day: '2-digit' };
            const parts = new Intl.DateTimeFormat('en-US', options).formatToParts(new Date());
            const d = parts.find(p => p.type === 'day').value;
            const m = parts.find(p => p.type === 'month').value;
            const y = parts.find(p => p.type === 'year').value;
            return `${y}-${m}-${d}`;
        } catch (e) {
            return new Date().toISOString().split('T')[0];
        }
    },

    getCasablancaNow() {
        return new Date(this.getCasablancaDate());
    },

    setTimezone(key) {
        if (this.options[key]) {
            localStorage.setItem('user_timezone', key);
            window.dispatchEvent(new Event('timezoneChanged'));
        }
    }
};

window.TimezoneManager = TimezoneManager;
