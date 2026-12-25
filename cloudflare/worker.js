const publicFeeds = new Set(['/api/bootstrap', '/api/feed', '/api/assistant/questions']);

export default {
  async fetch(request, env) {
    const url = new URL(request.url);
    if (url.pathname !== '/api' && !url.pathname.startsWith('/api/')) return new Response(null, { status: 404 });
    // On a Cloudflare route in front of Laravel, fetch continues to the origin.
    if (url.hostname === 'sobat.ura.web.id') return fetch(request);

    // Preview builds can point to a separate Laravel staging instance.
    if (env.LARAVEL_ORIGIN) {
      const target = new URL(env.LARAVEL_ORIGIN);
      if (target.protocol === 'https:' && target.hostname !== url.hostname) {
        target.pathname = url.pathname;
        target.search = url.search;
        return fetch(new Request(target, request), { redirect: 'manual' });
      }
    }

    // Without staging, only load public content. Never forward preview credentials or writes.
    if (request.method === 'GET' && publicFeeds.has(url.pathname)) {
      try {
        const response = await fetch('https://sobat.ura.web.id' + url.pathname, {
          headers: { Accept: 'application/json', 'User-Agent': 'SobatHijau-Preview/1.0' },
          redirect: 'manual',
        });
        if (response.ok && response.headers.get('content-type')?.includes('application/json')) {
          return new Response(response.body, { headers: { 'Content-Type': 'application/json' } });
        }
        return Response.json({ message: 'Konten publik tidak tersedia.', status: response.status }, { status: 502 });
      } catch {
        return Response.json({ message: 'Server Laravel tidak dapat dijangkau.' }, { status: 502 });
      }
    }
    return Response.json({ message: 'Pratinjau memerlukan server Laravel untuk fitur ini.' }, { status: 503 });
  },
};
