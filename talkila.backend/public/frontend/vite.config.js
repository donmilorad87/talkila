import { defineConfig } from 'vite'

// vite build                -> assets/js/app.js (one-line loader) + assets/js/chunks/* (the app, and one file per lazy page)
// vite build --mode socket  -> assets/js/talk/socketBundle.js (call page: Echo + Twilio, one classic script)
// File names stay fixed where the pages reference them; the pages add ?v=<app version> themselves.
const app = {
    outDir: 'assets/js',
    emptyOutDir: false, // the folder also holds hand-written scripts; "npm run build" clears chunks/ first
    sourcemap: true,
    modulePreload: false,
    rollupOptions: {
        input: 'src/assets/js/app.js',
        output: { format: 'es', entryFileNames: 'chunks/[name]-[hash].js', chunkFileNames: 'chunks/[name]-[hash].js' },
    },
}

/**
 * Writes assets/js/app.js, the fixed-name file the pages load with ?v=<version>. It only imports the hashed
 * application chunk: chunks import each other by path, so the application must never live in a file that is
 * also requested with a query string (the browser would run it twice).
 */
const loaderFile = {
    name: 'talkila-loader-file',
    generateBundle(options, bundle) {
        const entry = Object.values(bundle).find((file) => file.type === 'chunk' && file.isEntry)
        if (!entry) this.error('talkila-loader-file: no entry chunk in the bundle')

        this.emitFile({ type: 'asset', fileName: 'app.js', source: `import('./${entry.fileName}')\n` })
    },
}

const socket = {
    outDir: 'assets/js/talk',
    emptyOutDir: false,
    sourcemap: true,
    lib: { entry: 'socket.js', formats: ['iife'], name: 'TalkilaSocket', fileName: () => 'socketBundle.js' },
}

export default defineConfig(({ mode }) => ({
    base: './', // chunks are found next to the file that imports them
    publicDir: false,
    define: { 'process.env.NODE_ENV': '"production"' },
    build: mode === 'socket' ? socket : app,
    plugins: mode === 'socket' ? [] : [loaderFile],
}))
