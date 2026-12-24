<?php
// Временная проверка хостинга, будет удалена: версия PHP и переживает ли папка data обновление сайта
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
$d = __DIR__ . '/data';
$f = $d . '/proverka.txt';
if (!is_dir($d)) mkdir($d, 0755);
if (!is_file($f)) file_put_contents($f, date('c'));
echo 'shag=1 php=', PHP_VERSION, ' ', PHP_SAPI, "\n";
foreach (['mbstring', 'json', 'gd', 'fileinfo'] as $x) echo $x, '=', (int)extension_loaded($x), ' ';
echo "\nupload=", ini_get('upload_max_filesize'), ' post=', ini_get('post_max_size'), "\npapka=", is_file($f) ? file_get_contents($f) : 'NET', "\n";
