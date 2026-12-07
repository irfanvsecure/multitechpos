<?php

namespace App\Http\Controllers;

use App\Cms\Locale;
use App\Cms\Sitemap;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** /sitemap.xml from the published pages and posts in the database, with hreflang links between English and Arabic. */
class SitemapController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $site = $request->getSchemeAndHttpHost().rtrim($request->getBasePath(), '/');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
        $entries = Sitemap::entries();
        $listed = array_flip(array_column($entries, 'path'));
        foreach ($entries as $url) {
            $xml .= '  <url><loc>'.e($site.$url['path']).'</loc><lastmod>'.$url['lastmod'].'</lastmod><priority>'.$url['priority'].'</priority>';
            $en = Locale::path($url['path'], 'en');
            $ar = Locale::path($url['path'], 'ar');
            if (isset($listed[$en], $listed[$ar])) {
                $xml .= "\n".'    <xhtml:link rel="alternate" hreflang="en" href="'.e($site.$en).'"/>'
                    ."\n".'    <xhtml:link rel="alternate" hreflang="ar" href="'.e($site.$ar).'"/>'
                    ."\n".'    <xhtml:link rel="alternate" hreflang="x-default" href="'.e($site.$en).'"/>'."\n  ";
            }
            $xml .= '</url>'."\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
