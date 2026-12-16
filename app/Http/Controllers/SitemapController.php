<?php

namespace App\Http\Controllers;

use App\Cms\Sitemap;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * /sitemap.xml from the published pages and posts in the database. The English/Arabic hreflang links are in each
 * page's <head>; xhtml:link tags here would make browsers render the file as HTML text instead of the XML tree.
 */
class SitemapController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $site = $request->getSchemeAndHttpHost().rtrim($request->getBasePath(), '/');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach (Sitemap::entries() as $url) {
            $xml .= "    <url>\n"
                .'        <loc>'.e($site.$url['path'])."</loc>\n"
                .'        <lastmod>'.$url['lastmod']."</lastmod>\n"
                .'        <priority>'.$url['priority']."</priority>\n"
                ."    </url>\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
