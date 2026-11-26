// The public pages (/{username}): only what their footer needs — Alpine and the
// shared chrome components (the theme toggle). The panel's bundle (app.js:
// the design editor, drag-and-drop, the beacon) stays out of a visitor's page.
import Alpine from 'alpinejs';
import './nexo-ui.js'; // registers nexoTheme / nexoMenu on alpine:init

window.Alpine = Alpine;

Alpine.start();
