// ============================================================
// JS: APP — ang pangunahing JavaScript entry point.
// Dito nilo-load ang lahat ng iba pang JS (bootstrap + philippines
// locations) at sinisimulan ang ALPINE.JS — ang framework na
// ginagamit para sa interactive na bahagi ng pages (dropdowns,
// modals, sidebar toggle, atbp.).
// ============================================================
import './bootstrap';
import './philippinesLocations';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();
