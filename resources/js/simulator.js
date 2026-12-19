const SETUPS_KEY = 'ussd-simulator:setups';
const TESTS_KEY = 'ussd-simulator:tests';

const read = (key) => {
    try {
        const value = JSON.parse(localStorage.getItem(key) ?? '[]');

        return Array.isArray(value) ? value : [];
    } catch {
        return [];
    }
};

const write = (key, value) => localStorage.setItem(key, JSON.stringify(value));

// Kept in the browser only: setups can hold API keys in their headers, and the
// simulator stores nothing about its users on the server.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('setups', () => ({
        open: false,
        name: '',
        copied: false,
        setups: read(SETUPS_KEY),

        save() {
            const name = this.name.trim();

            if (name === '') {
                return;
            }

            const setup = {
                name,
                url: this.$wire.url,
                method: this.$wire.method,
                network: this.$wire.network,
                phoneNumber: this.$wire.phoneNumber,
                aggregator: this.$wire.aggregator,
                custom: this.$wire.custom,
                headers: this.$wire.headers,
                timeout: this.$wire.timeout,
            };

            this.setups = [...this.setups.filter((saved) => saved.name !== name), setup];
            write(SETUPS_KEY, this.setups);
            this.name = '';
        },

        load(setup) {
            this.$wire.applySetup(setup);
            this.open = false;
        },

        remove(index) {
            this.setups.splice(index, 1);
            write(SETUPS_KEY, this.setups);
        },

        async copyLink() {
            await navigator.clipboard.writeText(await this.$wire.shareUrl());
            this.copied = true;
            setTimeout(() => (this.copied = false), 1500);
        },
    }));

    window.Alpine.data('tests', () => ({
        open: false,
        name: '',
        tests: read(TESTS_KEY),

        get steps() {
            return (this.$wire.history ?? [])
                .filter((entry) => entry.status === 'open' || entry.status === 'ended')
                .map((entry) => ({ input: entry.input, output: entry.output }));
        },

        save() {
            const name = this.name.trim();

            if (name === '' || this.steps.length === 0) {
                return;
            }

            this.tests = [...this.tests.filter((test) => test.name !== name), { name, steps: this.steps }];
            write(TESTS_KEY, this.tests);
            this.name = '';
        },

        run(test) {
            this.open = false;
            this.$wire.replay(test.name, test.steps);
        },

        remove(index) {
            this.tests.splice(index, 1);
            write(TESTS_KEY, this.tests);
        },
    }));

    window.Alpine.data('countdown', (seconds) => ({
        left: seconds,
        timer: null,

        init() {
            if (! seconds) {
                return;
            }

            this.timer = setInterval(() => {
                this.left--;

                if (this.left <= 0) {
                    this.stop();
                    this.$wire.expire();
                }
            }, 1000);
        },

        stop() {
            clearInterval(this.timer);
        },

        destroy() {
            this.stop();
        },

        get label() {
            const minutes = Math.floor(this.left / 60);
            const rest = String(this.left % 60).padStart(2, '0');

            return `${minutes}:${rest}`;
        },
    }));
});
