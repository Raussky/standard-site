<?php
// Проверка lib/tovary.php: php tools/test_tovary.php
define('DATA', sys_get_temp_dir() . '/std-test-' . getmypid());
define('FOTO', DATA);
require dirname(__DIR__) . '/lib/tovary.php';

function same($got, $want, string $what): void
{
    if ($got !== $want) {
        fwrite(STDERR, "НЕ ТАК: $what\n  вышло: " . var_export($got, true) . "\n  нужно: " . var_export($want, true) . "\n");
        exit(1);
    }
}
same(parse_price('12 500'), 12500, 'цена с пробелом');
same(parse_price("12\u{A0}500 ₸"), 12500, 'цена с неразрывным пробелом и знаком');
same(parse_price(''), null, 'пустая цена');
foreach (['0', '-5', '12.5', 'abc', '123456789'] as $x) same(parse_price($x), false, "плохая цена $x");

$ok = ['sec' => 'oil', 'grade' => '0W-20', 'brand' => ' Toyota ', 'vol' => '0,946', 'orig' => '1', 'price' => '9000', 'stock' => '1'];
[$p, $e] = check_product($ok);
same($e, [], 'хороший товар без ошибок');
same([$p['brand'], $p['vol'], $p['price'], $p['orig'], $p['stock']], ['Toyota', 0.946, 9000, true, true], 'поля товара');
same(array_keys(check_product(['sec' => 'brake', 'grade' => '0W-20', 'brand' => '', 'vol' => '0', 'price' => 'x'])[1]), ['grade', 'brand', 'vol', 'price'], 'ошибки по полям');
same(check_product(['brand' => ['x']] + $ok)[1], ['brand' => 'Впишите бренд'], 'массив вместо строки');
same([litres(4), litres(0.5), litres(0.946)], ['4 л', '0,5 л', '0,946 л'], 'литры');
same(array_map('goods_count', [1, 2, 5, 11, 21, 112]), ['1 товар', '2 товара', '5 товаров', '11 товаров', '21 товар', '112 товаров'], 'склонение');
same(strpos(card(['about' => '<script>'] + $p), '<script>'), false, 'описание экранируется');

// Адреса товаров
$a = put_product([], '', $p, null);
same($a[0]['id'], 'toyota-0w-20-0-946l', 'адрес из названия');
same(make_id(['brand' => 'Лукойл', 'line' => 'Люкс', 'grade' => 'DOT 5.1', 'vol' => 1.0], []), 'lukoil-lyuks-dot-5-1-1l', 'адрес латиницей');
$a = put_product($a, 'net-takogo', $p, 'b.jpg');
same(array_column($a, 'id'), ['toyota-0w-20-0-946l', 'toyota-0w-20-0-946l-2'], 'одинаковые товары получают разные адреса');
$a = array_values(put_product($a, 'toyota-0w-20-0-946l-2', ['vol' => 4.0] + $p, null));
same([$a[1]['id'], $a[1]['was'], $a[1]['photo']], ['toyota-0w-20-4l', ['toyota-0w-20-0-946l-2'], 'b.jpg'], 'новый адрес помнит старый, фото остаётся');
same([find_product($a, 'toyota-0w-20-0-946l-2'), find_product($a, 'toyota-0w-20-0-946l'), find_product($a, 'x')], [1, 0, null], 'поиск по старому адресу');

change_products(function ($l) use ($p) { return put_product([], '', $p, null); });
same(products()[0]['vol'], 0.946, 'запись и чтение');

// Несколько товаров сразу и отмена
change_products(function () use ($p) {
    $l = put_product([], '', ['vol' => 4.0, 'price' => 12500] + $p, 'a.jpg');
    return put_product($l, '', ['vol' => 1.0, 'price' => null] + $p, 'b.jpg');
});
touch(DATA . '/a.jpg');
touch(DATA . '/b.jpg');
$ids = array_column(products(), 'id');
same(array_map(function ($x) { return new_price($x[0], $x[1]); }, [[12500, 5], [3900, -10], [100, -50], [9990, 1]]), [13150, 3500, 50, 10100], 'наценка до 50 ₸');
$start = products();
$up = function ($p) { return ['price' => $p['price'] ? new_price($p['price'], 10) : null] + $p; };
same([change_many($ids, $up), array_column(products(), 'price')], [1, [13750, null]], 'наценка не трогает «По запросу»');
same([undo(), products() == $start, undo()], [1, true, 0], 'отмена наценки, второй раз отменять нечего');
same([change_many(['net'], function () { return null; }), change_many([$ids[0]], function () { return null; })], [0, 1], 'удаление');
same([count(products()), is_file(DATA . '/a.jpg')], [1, true], 'фото удалённого ждёт отмены');
undo();
same([array_column(products(), 'photo'), is_file(DATA . '/a.jpg')], [['b.jpg', 'a.jpg'], true], 'удалённый вернулся с фото');
change_many([$ids[0]], function () { return null; });
change_many([$ids[1]], function ($p) { return ['stock' => false] + $p; });
same([is_file(DATA . '/a.jpg'), is_file(DATA . '/b.jpg')], [false, true], 'после следующего действия фото удалённого убрано, чужое цело');
same(missing(['about' => 'x', 'price' => null, 'photo' => ''] + $p), ['фото', 'цену', 'допуски', 'казахский текст'], 'чего не хватает');
$d = describe(['sec' => 'brake', 'grade' => 'DOT 4', 'vol' => 0.5] + $p);
same([strpos($d['about'], '230 °C') > 0, strpos($d['about_kk'], '0,5 л') > 0], [true, true], 'готовое описание');

file_put_contents(DATA . '/tovary.json', '{обрыв');
$thrown = false;
try { change_products(function ($l) { return []; }); } catch (RuntimeException $x) { $thrown = true; }
same([$thrown, file_get_contents(DATA . '/tovary.json')], [true, '{обрыв'], 'испорченный файл не затирается');

array_map('unlink', glob(DATA . '/*'));
rmdir(DATA);
echo "ok\n";
