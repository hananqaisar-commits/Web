// Pages runs this only for the two API routes. Never log the request body,
// query string, headers, IP address, credentials or provider response.
export async function onRequest({ request, next, env }) {
    const started = Date.now();
    const route = new URL(request.url).pathname === '/api/enquiry' ? 'enquiry' : 'chat';
    let response;
    try {
        response = await next();
    } catch {
        response = Response.json(route === 'enquiry' ? { accepted: false } : {}, {
            status: 500, headers: { 'Cache-Control': 'no-store' },
        });
    }
    const status = response.status;
    if (status >= 500 || status === 429) {
        console.error(JSON.stringify({ route, status, elapsedMs: Date.now() - started }));
    }
    if (status >= 500 && request.headers.get('Accept')?.includes('text/html') && env.ASSETS) {
        // API clients keep JSON. For document requests use the self-contained error page.
        const code = status === 500 ? 500 : 503;
        try {
            const page = await env.ASSETS.fetch(new URL('/' + code, request.url));
            if (page.ok) return new Response(page.body, {
                status, headers: {
                    'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store',
                    'X-Content-Type-Options': 'nosniff', 'X-Robots-Tag': 'noindex',
                    'Content-Security-Policy': "default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'",
                    ...(code === 503 ? { 'Retry-After': '60' } : {}),
                },
            });
        } catch { /* Keep the original failure if static assets are also unavailable. */ }
    }
    return response;
}
