<?php
// Временная проверка хостинга, будет удалена: версия PHP и переживает ли папка data обновление сайта
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
$d = __DIR__ . '/data';
$f = $d . '/proverka.txt';
echo 'shag=2 php=', PHP_VERSION, ' ', PHP_SAPI, "\n";
foreach (['mbstring', 'json', 'gd', 'fileinfo'] as $x) echo $x, '=', (int)extension_loaded($x), ' ';
echo "\nupload=", ini_get('upload_max_filesize'), ' post=', ini_get('post_max_size'), "\npapka=", is_file($f) ? file_get_contents($f) : 'NET', "\n";
// Прибираем за собой
if (is_file($f)) unlink($f);
if (is_dir($d) && count(scandir($d)) === 2) rmdir($d);
echo 'ubrano=', (int)!is_dir($d), "\n";
