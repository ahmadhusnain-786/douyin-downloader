<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $baseUrl = url('/');

        // List all public pages here
        $pages = [
            ['url' => '/',             'priority' => '1.0', 'changefreq' => 'daily'],
            ['url' => '/how-to-download-douyin-videos', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['url' => '/douyin-video-downloader',       'priority' => '0.8', 'changefreq' => 'weekly'],
            ['url' => '/douyin-mp4-downloader',         'priority' => '0.8', 'changefreq' => 'weekly'],
            ['url' => '/faq',          'priority' => '0.7', 'changefreq' => 'monthly'],
            ['url' => '/about',        'priority' => '0.5', 'changefreq' => 'monthly'],
            ['url' => '/contact',      'priority' => '0.5', 'changefreq' => 'monthly'],
            ['url' => '/privacy',      'priority' => '0.3', 'changefreq' => 'yearly'],
            ['url' => '/terms',        'priority' => '0.3', 'changefreq' => 'yearly'],
            ['url' => '/dmca',         'priority' => '0.3', 'changefreq' => 'yearly'],
        ];

        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($pages as $page) {
            $loc = $baseUrl . $page['url'];
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$loc}</loc>\n";
            $xml .= "    <changefreq>{$page['changefreq']}</changefreq>\n";
            $xml .= "    <priority>{$page['priority']}</priority>\n";
            $xml .= "    <lastmod>" . date('Y-m-d') . "</lastmod>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';

        return response($xml, 200, [
            'Content-Type' => 'application/xml',
        ]);
    }
}