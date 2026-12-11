export default function workspaceShell() {
    return {
        navigationOpen: false,
        desktop: false,
        mediaQuery: null,
        mediaListener: null,

        init() {
            this.mediaQuery = window.matchMedia('(min-width: 1024px)');
            this.desktop = this.mediaQuery.matches;
            this.mediaListener = (event) => {
                this.desktop = event.matches;
                if (this.desktop) this.closeNavigation(false);
            };
            this.mediaQuery.addEventListener('change', this.mediaListener);
        },

        openNavigation() {
            this.navigationOpen = true;
            document.body.classList.add('navigation-is-open');
            this.$nextTick(() => this.$refs.navigation.querySelector('button, a')?.focus());
        },

        closeNavigation(restoreFocus = true) {
            this.navigationOpen = false;
            document.body.classList.remove('navigation-is-open');
            if (restoreFocus) this.$nextTick(() => this.$refs.navigationToggle?.focus());
        },

        trapNavigationFocus(event) {
            if (!this.navigationOpen || this.desktop) return;
            const focusable = [...this.$refs.navigation.querySelectorAll('a[href], button:not([disabled])')]
                .filter((element) => element.getClientRects().length > 0);
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last?.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first?.focus();
            }
        },

        destroy() {
            this.mediaQuery?.removeEventListener('change', this.mediaListener);
            document.body.classList.remove('navigation-is-open');
        },
    };
}
