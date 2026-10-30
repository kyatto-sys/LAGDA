// ============================================================
// JS: APP — the main JavaScript entry point.
// It loads all the other JS files (bootstrap + philippines
// locations) and starts ALPINE.JS — the framework used for
// the interactive parts of the pages (dropdowns, modals,
// sidebar toggle, etc.).
// ============================================================
import './bootstrap';
import './philippinesLocations';
import './formEnhancements';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();
