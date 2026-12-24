<?php
// Карта сайта для каталога: разделы, где есть товары, и сами товары на двух языках. Подключена в robots.txt
require __DIR__ . '/lib/tovary.php';
try {
    $all = products();
} catch (RuntimeException $e) {
    http_response_code(500);
    exit;
}
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n", '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach (['ru', 'kk'] as $lang) {
    $urls = [];
    foreach ($all as $p) {
        $urls[sec_url($p['sec'], '', $lang)] = 1;
        $urls[sec_url($p['sec'], $p['id'], $lang)] = 1;
    }
    foreach ($urls as $u => $_) echo "  <url><loc>https://stdparts.kz$u</loc></url>\n";
}
echo "</urlset>\n";
