<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * sitemap.xml y robots.txt dinámicos: usan el dominio real (APP_URL) para que
 * los buscadores encuentren siempre las URLs correctas.
 */
class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $urls = [];
        foreach (config('seo.sitemap') as $routeName => [$changefreq, $priority]) {
            $urls[] = sprintf(
                "  <url>\n    <loc>%s</loc>\n    <changefreq>%s</changefreq>\n    <priority>%s</priority>\n  </url>",
                e(route($routeName)),
                $changefreq,
                $priority
            );
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            . "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n"
            . implode("\n", $urls)
            . "\n</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        // No se bloquea ningún rastreador de IA (Googlebot, GPTBot, ClaudeBot, PerplexityBot...):
        // solo se excluyen las zonas privadas.
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /dashboard',
            'Disallow: /profile',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /verify-email',
            'Disallow: /confirm-password',
            'Disallow: /2fa-challenge',
            'Disallow: /noticias/n8n',
            '',
            'Sitemap: ' . url('/sitemap.xml'),
            '',
        ];

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
