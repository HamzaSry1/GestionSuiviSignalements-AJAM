/**
 * Page Paramétrage (statistiques et export PDF) : aperçu en direct et suivi des modifications.
 *
 * - Les champs principaux (titre, description, palette, couleur des aboutissements, blocs exportés, types de
 *   graphiques) sont liés à l'aperçu de droite, qui se met à jour à chaque frappe.
 * - Dès qu'un champ change, une barre « Modifications non enregistrées » apparaît en bas de l'écran, et le
 *   navigateur prévient avant de quitter la page sans enregistrer.
 * - « Valeurs par défaut » remet tous les réglages d'origine (sans enregistrer : il faut encore valider).
 *
 * @author Hamza SRAIDI
 */
export default (options) => ({
    ...structuredClone(options.values),
    palettes: options.palettes,
    defaults: options.defaults,
    dirty: false,
    saving: false,

    init() {
        window.addEventListener('beforeunload', (event) => {
            if (this.dirty && !this.saving) {
                event.preventDefault();
            }
        });
    },

    /** Couleurs de la palette choisie, pour l'aperçu. */
    get colors() {
        return this.palettes[this.palette] ?? [];
    },

    /** Dégradé conique qui dessine le camembert d'exemple de l'aperçu. */
    get donut() {
        const shares = [34, 24, 18, 14, 10];
        let start = 0;
        const stops = shares.map((share, index) => {
            const stop = `${this.colors[index]} ${start}% ${start + share}%`;
            start += share;
            return stop;
        });
        return `conic-gradient(${stops.join(', ')})`;
    },

    /** Remet les réglages d'origine dans le formulaire ; l'enregistrement reste à faire. */
    resetToDefaults() {
        Object.assign(this, structuredClone(this.defaults));
        this.$root.querySelectorAll('input[name^="chart_titles"]').forEach((input) => { input.value = ''; });
        this.dirty = true;
    },

    /** Coche ou décoche tous les blocs exportés en une fois. */
    toggleAllSections(checked) {
        this.sections = checked ? Object.keys(options.sectionKeys) : [];
        this.dirty = true;
    },
});
