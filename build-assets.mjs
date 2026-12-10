// Builds client/dist with Vite (replaces laravel-mix, 2026-12). Run it through package.json:
//   yarn build   minified, no source maps (what gets committed)
//   yarn dev     unminified, with inline source maps
//   yarn watch   as dev, rebuilding on change
//
// Why a script and not a vite.config file: bundle.js is a classic (non-module) script, so it must be
// built as an IIFE, and Rolldown builds an IIFE from ONE entry only ("multiple inputs are not supported
// when output.codeSplitting is false"). So the script is one build and the styles are another. Vite's
// JS API runs them one after another from one shared config; `vite build` on the command line can only
// run one. Same shape as restruct/silverstripe-admintweaks and silverstripe-cookiebar.
//
// Output names and paths are the ones laravel-mix produced, because _config/config.yml loads them by
// plain path (LeftAndMain extra_requirements_javascript/css) and composer extra.expose publishes
// client/dist. So: no hashes, explicit file names, no manifest, and client/dist is never emptied.
import { build } from 'vite';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('.', import.meta.url));
const args = process.argv.slice(2);
const watch = args.includes('--watch');
const dev = watch || args.includes('--dev');

// Admin globals the imports resolve to, instead of being bundled. Same list as the webpack externals
// in the old webpack.mix.js (names as in @silverstripe/webpack-config js/externals.js). reactstrap is
// NOT in this list: it was bundled under mix too (with classnames), so the field keeps using its own
// reactstrap 9 rather than whatever version the admin exposes.
const globals = {
    'jquery': 'jQuery',
    'react': 'React',
    'lib/Injector': 'Injector',
    'components/FieldHolder/FieldHolder': 'FieldHolder',
    'components/SingleSelectField/SingleSelectField': 'SingleSelectField',
};

// One entry per output file; the key is the output file name (without extension)
const parts = [
    {
        // Styles (_config/config.yml extra_requirements_css)
        input: { 'namedlinkfield': 'client/src/scss/namedlinkfield.scss' },
    },
    {
        // The React field + the legacy entwine behaviour (_config/config.yml extra_requirements_javascript),
        // a classic <script>: an IIFE keeps its top-level code out of the global scope, as the webpack
        // bundle did
        input: { 'bundle': 'client/src/js/bundle.js' },
        format: 'iife',
        // The bundled classnames is a UMD file with a `define.amd` branch. webpack handled AMD inside
        // its own bundle; Rolldown would leave the branch live for a page's AMD loader. Its CommonJS
        // branch is taken first anyway; this removes the dead AMD branch outright
        define: { 'define.amd': 'false' },
    },
];

const config = (part) => ({
    // Everything is configured here; do not pick up a vite.config file
    configFile: false,
    root,
    mode: dev ? 'development' : 'production',
    define: part.define ?? {},
    // Relative URLs in the CSS, as mix's setResourceRoot('../') gave (the styles have none today)
    base: './',
    // No public/ dir: nothing besides the build output is copied into client/dist
    publicDir: false,
    css: {
        preprocessorOptions: {
            scss: {
                // Nothing fires today; list a deprecation here only once a build prints it
                silenceDeprecations: [],
                quietDeps: true,
            },
        },
    },
    build: {
        outDir: 'client/dist',
        // client/dist holds both parts' output; a part must never wipe the other's files
        emptyOutDir: false,
        // `build` is minified without source maps; `dev` is not minified and inlines its source maps,
        // so no stray .map files land in client/dist
        minify: !dev,
        cssMinify: !dev,
        sourcemap: dev ? 'inline' : false,
        // Keep one CSS file per entry, never inlined into JS
        cssCodeSplit: true,
        assetsInlineLimit: 0,
        // Browser floor for the JS and (through cssTarget, which follows target) the CSS minifier.
        // Vite 8's default (chrome111/safari16.4) would rewrite media queries to range syntax,
        // `(width>=576px)`, which Safari before 16.4 ignores. This list is Vite 6's default ("modules").
        target: ['es2020', 'edge88', 'firefox78', 'chrome87', 'safari14'],
        watch: watch ? {} : null,
        rolldownOptions: {
            input: part.input,
            // Imports of admin globals stay external and are read from window (see globals above)
            external: Object.keys(globals),
            // The components are JSX in .js files (mix used @babel/preset-react through .babelrc)
            moduleTypes: { '.js': 'jsx' },
            // Classic runtime: React.createElement on the admin's React global. The automatic runtime
            // would import react/jsx-runtime, which the Silverstripe admin does not provide
            transform: { jsx: { runtime: 'classic' } },
            output: {
                format: part.format ?? 'es',
                globals,
                entryFileNames: 'js/[name].js',
                assetFileNames: 'css/[name][extname]',
                // Vite drops licence comments when it minifies; keep them (the bundled classnames
                // notice). webpack moved them to bundle.js.LICENSE.txt, this keeps them in the file
                comments: { legal: true },
            },
        },
    },
});

for (const part of parts) {
    await build(config(part));
}
