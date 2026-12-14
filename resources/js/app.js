/**
 * Point d'entrée JavaScript de toutes les pages (compilé par Vite) : démarre Alpine.js, la boîte de
 * confirmation et les composants des pages d'administration.
 *
 * @author Hamza SRAIDI
 */
import Alpine from 'alpinejs';
import './confirm-dialog';
import reportSettings from './report-settings';
import { stackTables } from './responsive-tables';

window.Alpine = Alpine;

// Composant Alpine des pages d'administration :
// - « reportSettings » : aperçu en direct et suivi des modifications de la page Paramétrage.
Alpine.data('reportSettings', reportSettings);

Alpine.start();

// Tableaux « empilés » sur téléphone (classe table-stack).
stackTables();
window.stackTables = stackTables;
