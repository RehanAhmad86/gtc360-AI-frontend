import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';

function localRfpApi() {
  return {
    name: 'local-rfp-api',
    configureServer(server) {
      const listHandlerUrl = pathToFileURL(resolve(process.cwd(), 'api', 'rfps.js')).href;
      const detailHandlerUrl = pathToFileURL(resolve(process.cwd(), 'api', 'rfps', '[slug].js')).href;
      const cronHandlerUrl = pathToFileURL(resolve(process.cwd(), 'api', 'cron', 'sync-sam-rfps.js')).href;
      server.middlewares.use(async (req, res, next) => {
        const url = new URL(req.url || '/', 'http://localhost');
        const detailMatch = url.pathname.match(/^\/api\/rfps\/([^/]+)\/?$/);
        const isList = url.pathname === '/api/rfps';
        const isCron = url.pathname === '/api/cron/sync-sam-rfps';
        if (!isList && !detailMatch && !isCron) return next();

        try {
          req.query = Object.fromEntries(url.searchParams.entries());
          if (detailMatch) req.query.slug = decodeURIComponent(detailMatch[1]);
          res.status = function status(code) {
            this.statusCode = code;
            return this;
          };
          res.json = function json(data) {
            this.setHeader('Content-Type', 'application/json; charset=utf-8');
            this.end(JSON.stringify(data));
            return this;
          };
          const handlerUrl = isCron ? cronHandlerUrl : detailMatch ? detailHandlerUrl : listHandlerUrl;
          const handler = (await import(handlerUrl)).default;
          await handler(req, res);
        } catch (error) {
          next(error);
        }
      });
    },
  };
}

export default defineConfig({
  plugins: [react(), localRfpApi()],
  server: {
    port: 3000,
    host: true,
  },
});
