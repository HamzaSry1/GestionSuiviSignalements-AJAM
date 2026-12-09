/**
 * Point d'entrée JavaScript de toutes les pages (compilé par Vite) : démarre Alpine.js, la boîte de
 * confirmation et les composants des pages d'administration.
 *
 * @author Hamza SRAIDI
 */
import Alpine from 'alpinejs';
import './confirm-dialog';
import monitoring from './monitoring';
import reportSettings from './report-settings';

window.Alpine = Alpine;

// Composants Alpine des pages d'administration :
// - « monitoring » : actualisation automatique des panneaux de la page Monitoring ;
// - « reportSettings » : aperçu en direct et suivi des modifications de la page Paramétrage.
Alpine.data('monitoring', monitoring);
Alpine.data('reportSettings', reportSettings);

Alpine.start();
