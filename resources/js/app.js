import '../../vendor/masmerise/livewire-toaster/resources/js';

document.addEventListener('alpine:init', () => {
    // Both choices are saved in the browser. layouts/app.blade.php applies dark mode before the page is drawn.
    window.Alpine.data('appLayout', () => ({
        dark: localStorage.getItem('dark') === 'true',
        collapsed: localStorage.getItem('sidebar:collapsed') === 'true',
        menuOpen: false,

        init() {
            this.$watch('dark', (dark) => {
                localStorage.setItem('dark', dark);
                document.documentElement.classList.toggle('dark', dark);
            });
            this.$watch('collapsed', (collapsed) => localStorage.setItem('sidebar:collapsed', collapsed));
        },
    }));
});
