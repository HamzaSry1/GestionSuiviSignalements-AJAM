/**
 * Actualisation automatique de la page Monitoring.
 *
 * Toutes les N secondes (réglage « Actualisation » du contrôle), la page redemande ses sections au serveur
 * avec l'en-tête X-Monitoring-Refresh : le serveur ne renvoie alors que les panneaux, et cet appel n'est
 * pas compté dans les statistiques. L'actualisation se met en pause quand l'onglet n'est pas visible.
 *
 * @author Hamza SRAIDI
 */
export default (options) => ({
    seconds: options.seconds,
    paused: options.seconds === 0,
    controls: options.controls ?? false,
    loading: false,
    refreshedAt: options.refreshedAt,
    timer: null,

    init() {
        this.schedule();
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && !this.paused) {
                this.refresh();
            }
        });
    },

    /** Relance le minuteur selon l'état pause / lecture. */
    schedule() {
        clearInterval(this.timer);
        if (!this.paused && this.seconds > 0) {
            this.timer = setInterval(() => !document.hidden && this.refresh(), this.seconds * 1000);
        }
    },

    toggle() {
        this.paused = !this.paused;
        this.schedule();
        if (!this.paused) {
            this.refresh();
        }
    },

    /** Recharge uniquement les panneaux, sans recharger toute la page. */
    async refresh() {
        if (this.loading) {
            return;
        }
        this.loading = true;
        try {
            const response = await fetch(window.location.href, {
                headers: { 'X-Monitoring-Refresh': '1', Accept: 'text/html' },
                credentials: 'same-origin',
            });
            if (response.ok) {
                this.$refs.panels.innerHTML = await response.text();
                window.stackTables?.(this.$refs.panels);
                this.refreshedAt = this.$refs.panels.firstElementChild?.dataset.refreshedAt ?? this.refreshedAt;
            }
        } finally {
            this.loading = false;
        }
    },
});
