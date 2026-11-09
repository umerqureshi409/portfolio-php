// Entry point for every public page. Each module checks for its own markup and does nothing otherwise.
import 'bootstrap/js/src/collapse';
import { initTheme } from './theme.js';
import { initClock } from './clock.js';
import { initCounters } from './counters.js';
import { initRuler } from './ruler.js';
import { initPalette } from './palette.js';
import { initProjects } from './projects.js';
import { initContact } from './contact.js';
import { initCopy } from './copy.js';
import { initLayers } from './layers.js';
import { initMotion } from './motion.js';

document.documentElement.classList.add('js');

initTheme();
initClock();
initCounters();
initRuler();
initPalette();
initProjects();
initContact();
initCopy();
initLayers();
initMotion();
