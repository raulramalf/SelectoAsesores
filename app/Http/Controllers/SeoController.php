<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Support\Seo;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    /** /sitemap.xml con las páginas indexables y sus funciones activas. */
    public function sitemap(): Response
    {
        try {
            $hayNoticias = News::visiblesHoy()->exists();
        } catch (\Throwable) {
            $hayNoticias = false;
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach (Seo::urlsSitemap($hayNoticias) as $url) {
            $xml .= '  <url><loc>' . htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc></url>\n";
        }

        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** /robots.txt dinámico para que la línea Sitemap use siempre el dominio de APP_URL. */
    public function robots(): Response
    {
        $lineas = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /dashboard',
            'Disallow: /profile',
            '',
            'Sitemap: ' . Seo::url('/sitemap.xml'),
            '',
        ];

        return response(implode("\n", $lineas), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
