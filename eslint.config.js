import js from '@eslint/js';
import globals from 'globals';
import { legacyGlobals } from './scripts/legacy-globals.mjs';

// Lints our own browser code in talkila.backend/public, plus the CI/E2E scripts and configs (Node). Vendored libraries and compiled bundles are skipped:
// they are not edited by hand, and their sources (frontend/src) are linted instead.
// CI blocks on errors; warnings are reported only (see .github/workflows/ci-cd.yml).
const PUBLIC = 'talkila.backend/public';
const fromPublic = ( path ) => `${ import.meta.dirname }/${ PUBLIC }/${ path }`; // ESLint may run from any folder

// The legacy scripts share functions through the global scope (scripts/legacy-globals.mjs), plus the libraries
// the pages load: the Sentry fallback (head-scripts.blade.php), moment, Cropper, QRCode, iban.js and the payment SDKs.
const PAGE_GLOBALS = {
    ...legacyGlobals( {
        classic: [ 'frontend/assets/js', 'assets/js', 'js/main.js' ].map( fromPublic ),
        modules: [ 'frontend/src/assets/js', 'frontend/socket.js' ].map( fromPublic ),
    } ),
    Sentry: 'readonly',
    moment: 'readonly',
    Cropper: 'readonly',
    QRCode: 'readonly',
    IBAN: 'readonly',
    Stripe: 'readonly',
    paypal: 'readonly',
    grecaptcha: 'readonly',
};

export default [
    {
        ignores: [
            'node_modules/',
            'playwright-report/',
            'test-results/',
            'talkila.backend/vendor/',
            'talkila.backend/node_modules/',
            'talkila.backend/storage/',
            `${ PUBLIC }/**/node_modules/`,
            `${ PUBLIC }/ckeditor/`,
            `${ PUBLIC }/vendor/`,
            `${ PUBLIC }/build/`,
            `${ PUBLIC }/**/*.min.js`,
            `${ PUBLIC }/frontend/assets/js/lib/`, // cookieconsent, cropper, qrcode (frontend/src/assets/js/lib is ours and linted)
            `${ PUBLIC }/**/libs/`,
            `${ PUBLIC }/frontend/assets/js/iban.js`, // iban.js library (UMD)
            `${ PUBLIC }/assets/js/tinymce/`,
            `${ PUBLIC }/assets/js/moment-with-locales.js`,
            `${ PUBLIC }/frontend/assets/js/jquery.dataTables.js`,
            `${ PUBLIC }/frontend/assets/js/drum.js`,
            `${ PUBLIC }/frontend/src/assets/js/jquery.mousewheel.js`,
            `${ PUBLIC }/frontend/src/assets/js/owlCarousel.js`,
            // Compiled bundles (webpack / Laravel Mix output)
            `${ PUBLIC }/js/app.js`,
            `${ PUBLIC }/sockeBundle.js`,
            `${ PUBLIC }/frontend/assets/js/app.js`,
            `${ PUBLIC }/frontend/assets/js/talk/socketBundle.js`,
            `${ PUBLIC }/frontend/assets/js/chunks/`, // vite build output of frontend/src
        ],
    },
    js.configs.recommended,
    {
        files: [ `${ PUBLIC }/**/*.js` ],
        languageOptions: {
            ecmaVersion: 'latest',
            sourceType: 'script',
            globals: { ...globals.browser, ...globals.jquery, ...PAGE_GLOBALS },
        },
        rules: {
            eqeqeq: 'error',
            'prefer-const': 'error',
            'no-var': 'error',
            // A classic script's top-level functions are called from other files and from the markup
            'no-unused-vars': [ 'error', { vars: 'local' } ],
            // ...and those declarations are where PAGE_GLOBALS comes from
            'no-redeclare': [ 'error', { builtinGlobals: false } ],
        },
    },
    {
        // Playwright specs: page.evaluate() callbacks run in the browser
        files: [ 'tests/e2e/**/*.js' ],
        languageOptions: { globals: { ...globals.browser } },
    },
    {
        // webpack entry sources use ES modules
        files: [ `${ PUBLIC }/frontend/src/**/*.js`, `${ PUBLIC }/frontend/socket.js` ],
        languageOptions: { sourceType: 'module' },
        rules: { 'no-unused-vars': 'error' },
    },
    {
        // Legacy code: == compares strings from the DOM with numbers in many places, so === is only for new code.
        // Reported as a warning; new files (frontend/src/assets/js/lib, components, pages) must use ===.
        files: [ `${ PUBLIC }/**/*.js` ],
        ignores: [ `${ PUBLIC }/frontend/src/assets/js/{lib,components,pages}/**` ],
        rules: { eqeqeq: 'warn' },
    },
    {
        files: [ `${ PUBLIC }/frontend/vite.config.js`, `${ PUBLIC }/frontend/tests/**`, 'tests/**', 'scripts/**', '*.config.js' ],
        languageOptions: { sourceType: 'module', globals: { ...globals.node } },
    },
];
