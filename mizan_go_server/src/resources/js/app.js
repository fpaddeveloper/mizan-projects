import Trix from 'trix';
import 'trix/dist/trix.css';

// Campaign pages are text only: no pasted or dropped files
document.addEventListener('trix-file-accept', (event) => event.preventDefault());

// Stat boxes: one "Label: Value" per line (e.g. "Aset: 18 M"); the app shows each
// line as a card. Stored as <dl>, which Trix's own cleaner lets through. Trix
// registers its elements on the next tick, so this lands before any editor parses.
Trix.config.blockAttributes.stats = { tagName: 'dl', terminal: true };
Trix.config.lang.stats = 'Stat boxes';

const defaultToolbar = Trix.config.toolbar.getDefaultHTML;
Trix.config.toolbar.getDefaultHTML = () =>
    defaultToolbar().replace(
        /(<button[^>]*data-trix-attribute="code"[^>]*>[^<]*<\/button>)/,
        `$1<button type="button" class="trix-button trix-button--icon trix-button--icon-stats" data-trix-attribute="stats" title="${Trix.config.lang.stats}" tabindex="-1">${Trix.config.lang.stats}</button>`,
    );

import './confirm';
import './picker';
