/**
 * Tableaux lisibles sur téléphone.
 *
 * Pour chaque tableau portant la classe « table-stack », recopie le titre de chaque colonne (thead)
 * dans l'attribut data-label de ses cellules. Sur petit écran, la feuille de style affiche alors chaque
 * ligne comme une carte « titre : valeur » (voir resources/css/app.css). Les cellules qui couvrent
 * plusieurs colonnes (messages « aucune donnée ») n'ont pas de titre.
 *
 * @author Hamza SRAIDI
 */
export function stackTables(root = document) {
    root.querySelectorAll('table.table-stack').forEach((table) => {
        const labels = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
        table.querySelectorAll('tbody tr').forEach((row) => {
            let column = 0;
            for (const cell of row.children) {
                if (cell.tagName === 'TD' && cell.colSpan === 1 && !cell.hasAttribute('data-label')) {
                    cell.dataset.label = labels[column] ?? '';
                }
                column += cell.colSpan || 1;
            }
        });
    });
}
