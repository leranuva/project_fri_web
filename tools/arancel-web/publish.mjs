import { createHash } from 'node:crypto';
import { cp, readFile, readdir, writeFile } from 'node:fs/promises';
import { join, relative } from 'node:path';

const root = 'out';
const base = '/admin/tariff-catalog/book/';
const paths = (await readdir(root, { recursive: true, withFileTypes: true }))
  .filter(item => item.isFile())
  .map(item => relative(root, join(item.parentPath, item.name)).split('\\').join('/'))
  .filter(path => path.startsWith('_next/static/') || path.startsWith('data/') || /^icon-\d+\.png$/.test(path));
const digest = createHash('sha256');
for (const path of ['index.html', ...paths.sort()]) digest.update(await readFile(join(root, path)));
const version = digest.digest('hex').slice(0, 16);
const theme = base + 'theme.css';
const shell = [base, ...paths.map(path => base + path), base + 'manifest.webmanifest', theme];

await writeFile(join(root, 'sw.js'), `
const CACHE = 'fri-arancel-${version}';
const ITEMS = new Set(${JSON.stringify(shell)});
const THEME = ${JSON.stringify(theme)};
self.addEventListener('install', event => event.waitUntil((async () => {
  const cache = await caches.open(CACHE);
  await Promise.all(Array.from(ITEMS, async url => {
    const response = await fetch(url, { cache: 'reload' });
    if (!response.ok || response.redirected) throw Error('Offline asset unavailable');
    await cache.put(url, response);
  }));
  await self.skipWaiting();
})()));
self.addEventListener('activate', event => event.waitUntil((async () => {
  const names = await caches.keys();
  await Promise.all(names.filter(name => name.startsWith('fri-arancel-') && name !== CACHE).map(name => caches.delete(name)));
  await self.clients.claim();
})()));
self.addEventListener('fetch', event => {
  if (event.request.method !== 'GET') return;
  const url = new URL(event.request.url);
  if (url.origin !== self.location.origin || url.search || !ITEMS.has(url.pathname)) return;
  event.respondWith(fetch(event.request).then(async response => {
    if (url.pathname === THEME && response.ok && !response.redirected && response.headers.get('Content-Type')?.includes('text/css')) {
      await (await caches.open(CACHE)).put(THEME, response.clone()).catch(() => {});
    }
    return response;
  }).catch(async () => {
    const cached = await (await caches.open(CACHE)).match(url.pathname);
    return cached ?? Response.error();
  }));
});
`);
await cp(root, '../../storage/app/private/tariffs/book', { recursive: true });
console.log('Libro exportado para Laravel. Versión offline ' + version);
