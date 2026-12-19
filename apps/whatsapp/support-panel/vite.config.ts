// // vite.config.ts (prod)
// import { defineConfig } from 'vite';
// import react from '@vitejs/plugin-react-swc';
// import path from 'path';

// export default defineConfig({
//   plugins: [react()],
//   base: '/panel/',                   // app is hosted at domain root

//   build: {
//     outDir: 'dist',
//     emptyOutDir: true,
//   },
//   resolve: {
//     alias: {
//       '@': path.resolve(__dirname, 'src'),
//     },
//   },
// });

// vite.config.ts (dev)

import { defineConfig } from "vite";
import react from "@vitejs/plugin-react-swc";
import path from "path";
import { componentTagger } from "lovable-tagger";

// Backend target for local/dev; Docker can override with VITE_PROXY_TARGET.
const target = process.env.VITE_PROXY_TARGET || "http://localhost:8000";

function rewriteSetCookieDomainToLocalhost(proxy: any) {
  proxy.on('proxyRes', (proxyRes: any) => {
    const sc = proxyRes.headers['set-cookie'];
    if (Array.isArray(sc)) {
      proxyRes.headers['set-cookie'] = sc.map((c: string) =>
        c.replace(/Domain=[^;]+/i, 'Domain=localhost')
      );
    }
  });
}

const prox = {
  target,
  changeOrigin: true,
  secure: target.startsWith("https://"),
  configure: rewriteSetCookieDomainToLocalhost,
};

// https://vitejs.dev/config/
export default defineConfig(({ mode }) => ({
  base: process.env.VITE_PUBLIC_BASE || "/",
  server: {
    host: "0.0.0.0",
    port: 5173,
    strictPort: true,
    // Temporarily disable HTTPS to test if certificates are the issue
    // https: {
    //   key: fs.readFileSync('./certs/localhost-key.pem'),
    //   cert: fs.readFileSync('./certs/localhost.pem'),
    // },
    proxy: {
      '/wa': prox,
      '/api': prox,
      '/storage': prox,
      '/login': prox,
      '/logout': prox,
      '/sanctum': prox,
    },
  },
  plugins: [
    react(),
    mode === 'development' &&
    componentTagger(),
  ].filter(Boolean),
  resolve: {
    alias: {
      "@": path.resolve(__dirname, "./src"),
    },
  },
  optimizeDeps: {
    exclude: ['lovable-tagger', 'chunk-J2UFAGHP', 'chunk-GQSFUUTX'],
    force: true,
  },
}));
