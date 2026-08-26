import Alpine from 'alpinejs';

window.Alpine = Alpine;

window.thaiDateField = function (initialValue = '') {
    return {
        display: '',
        gregorian: initialValue || '',
        pickerOpen: false,
        viewYear: null,
        viewMonth: null,
        monthNames: [
            'มกราคม',
            'กุมภาพันธ์',
            'มีนาคม',
            'เมษายน',
            'พฤษภาคม',
            'มิถุนายน',
            'กรกฎาคม',
            'สิงหาคม',
            'กันยายน',
            'ตุลาคม',
            'พฤศจิกายน',
            'ธันวาคม',
        ],
        init() {
            this.display = this.fromGregorian(this.gregorian);
            const baseDate = this.gregorian ? this.parseGregorian(this.gregorian) : new Date();
            this.viewYear = baseDate.getFullYear();
            this.viewMonth = baseDate.getMonth();
        },
        parseGregorian(value) {
            const [year, month, day] = String(value).split('-').map(Number);

            return new Date(year, month - 1, day || 1);
        },
        fromGregorian(value) {
            if (!value) {
                return '';
            }

            const [year, month, day] = String(value).split('-').map(Number);

            if (!year || !month || !day) {
                return '';
            }

            return `${String(day).padStart(2, '0')}/${String(month).padStart(2, '0')}/${year + 543}`;
        },
        syncFromDisplay() {
            const parts = this.display.trim().split(/[\/\-.]/).map((part) => Number(part));

            if (parts.length !== 3 || parts.some((part) => Number.isNaN(part))) {
                this.gregorian = '';
                return;
            }

            let [day, month, year] = parts;

            if (year < 100) {
                year += 2500;
            }

            if (year > 2400) {
                year -= 543;
            }

            const date = new Date(Date.UTC(year, month - 1, day));
            const valid = date.getUTCFullYear() === year
                && date.getUTCMonth() === month - 1
                && date.getUTCDate() === day;

            this.gregorian = valid
                ? `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`
                : '';
        },
        normalizeDisplay() {
            this.syncFromDisplay();
            this.display = this.fromGregorian(this.gregorian);
            if (this.gregorian) {
                const selected = this.parseGregorian(this.gregorian);
                this.viewYear = selected.getFullYear();
                this.viewMonth = selected.getMonth();
            }
        },
        openPicker() {
            this.normalizeDisplay();
            this.pickerOpen = true;
        },
        closePicker() {
            this.pickerOpen = false;
        },
        previousMonth() {
            if (this.viewMonth === 0) {
                this.viewMonth = 11;
                this.viewYear -= 1;
                return;
            }

            this.viewMonth -= 1;
        },
        nextMonth() {
            if (this.viewMonth === 11) {
                this.viewMonth = 0;
                this.viewYear += 1;
                return;
            }

            this.viewMonth += 1;
        },
        days() {
            const firstDate = new Date(this.viewYear, this.viewMonth, 1);
            const lastDate = new Date(this.viewYear, this.viewMonth + 1, 0);
            const leadingBlankDays = firstDate.getDay();
            const days = [];

            for (let i = 0; i < leadingBlankDays; i += 1) {
                days.push(null);
            }

            for (let day = 1; day <= lastDate.getDate(); day += 1) {
                days.push(day);
            }

            return days;
        },
        selectDay(day) {
            if (!day) {
                return;
            }

            this.gregorian = `${this.viewYear}-${String(this.viewMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            this.display = this.fromGregorian(this.gregorian);
            this.closePicker();
        },
        isSelected(day) {
            if (!day || !this.gregorian) {
                return false;
            }

            const selected = this.parseGregorian(this.gregorian);

            return selected.getFullYear() === this.viewYear
                && selected.getMonth() === this.viewMonth
                && selected.getDate() === day;
        },
    };
};

Alpine.start();
