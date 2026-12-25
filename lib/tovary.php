<?php
// Товары раздела «Масла и жидкости»: хранение, проверка, карточка. Общее для каталога и админки. PHP 7.4+

defined('DATA') || define('DATA', dirname(__DIR__) . '/data');
defined('FOTO') || define('FOTO', dirname(__DIR__) . '/foto');
const WA = 'https://wa.me/77756107077';

// Язык страницы: казахскую версию включает lib/katalog.php, админка всегда на русском
defined('LANG') || define('LANG', 'ru');
function t(string $ru, string $kk): string
{
    return LANG === 'kk' ? $kk : $ru;
}

const SECTIONS = [
    'oil' => [
        'path' => '/motornoe-maslo/', 'name' => 'Моторное масло', 'kk' => 'Мотор майы',
        'gradeName' => 'Вязкость', 'gradeKk' => 'Тұтқырлығы',
        // Холодный пуск, °C: температура испытания по SAE J300 для числа перед W
        'grades' => [
            '0W-16' => 35, '0W-20' => 35, '0W-30' => 35, '0W-40' => 35,
            '5W-20' => 30, '5W-30' => 30, '5W-40' => 30, '5W-50' => 30,
            '10W-30' => 25, '10W-40' => 25, '10W-60' => 25, '15W-40' => 20, '20W-50' => 15,
        ],
    ],
    'brake' => [
        'path' => '/tormoznaya-zhidkost/', 'name' => 'Тормозная жидкость', 'kk' => 'Тежегіш сұйықтығы',
        'gradeName' => 'Класс', 'gradeKk' => 'Класы',
        // Наименьшая температура кипения свежей жидкости, °C, по FMVSS 116
        'grades' => ['DOT 3' => 205, 'DOT 4' => 230, 'DOT 5.1' => 260],
    ],
];

function sec_name(string $sec): string
{
    return t(SECTIONS[$sec]['name'], SECTIONS[$sec]['kk']);
}

function grade_hint(string $sec, string $grade): string
{
    $n = SECTIONS[$sec]['grades'][$grade];
    return $sec === 'oil' ? t("пуск до −$n °C", "−$n °C-қа дейін") : t("кипит от $n °C", "$n °C-тан бастап қайнайды");
}

function sec_url(string $sec, string $id = '', string $lang = LANG): string
{
    return ($lang === 'kk' ? '/kk' : '') . SECTIONS[$sec]['path'] . ($id === '' ? '' : "$id/");
}

/** «Toyota Synthetic 5W-30, 4 л» */
function good_name(array $p): string
{
    return trim("{$p['brand']} {$p['line']}") . " {$p['grade']}, " . litres($p['vol']);
}

function price_text(array $p): string
{
    return $p['price'] ? number_format($p['price'], 0, '', "\u{A0}") . "\u{A0}₸" : t('По запросу', 'Сұраныс бойынша');
}

function order_url(array $p): string
{
    return WA . '?text=' . rawurlencode(t('Здравствуйте! Интересует ', 'Сәлеметсіз бе! Маған керегі: ')
        . mb_strtolower(sec_name($p['sec'])) . ' ' . good_name($p) . '.' . ($p['sku'] !== '' ? " Артикул {$p['sku']}." : ''));
}

function h($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function products(): array
{
    $f = DATA . '/tovary.json';
    if (!is_file($f)) return [];
    $a = json_decode((string)file_get_contents($f), true);
    // Испорченный файл нельзя принять за пустой: следующее сохранение стёрло бы все товары
    if (!is_array($a)) throw new RuntimeException('Файл data/tovary.json повреждён');
    return $a;
}

/** Меняет список товаров под замком, чтобы два открытых телефона не затёрли правки друг друга. */
function change_products(callable $fn): void
{
    if (!is_dir(DATA) && !mkdir(DATA, 0755, true)) throw new RuntimeException('Не удалось создать папку data');
    $lock = fopen(DATA . '/zamok', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Не удалось открыть папку data для записи');
    $json = json_encode(array_values($fn(products())), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    $tmp = DATA . '/tovary.tmp';
    if (file_put_contents($tmp, $json) !== strlen($json) || !rename($tmp, DATA . '/tovary.json')) {
        throw new RuntimeException('Не удалось записать data/tovary.json');
    }
    flock($lock, LOCK_UN);
}

/** Какими были товары до последнего изменения сразу у нескольких или удаления. */
function undo_list(): array
{
    $a = json_decode((string)@file_get_contents(DATA . '/nazad.json'), true);
    return is_array($a) ? $a : [];
}

/**
 * Меняет выбранные товары так, чтобы это можно было отменить. $fn возвращает новый товар или null, если его удалить.
 * Помнит только последнее действие. Возвращает, сколько товаров затронуто.
 */
function change_many(array $ids, callable $fn): int
{
    $was = $gone = [];
    change_products(function ($list) use ($ids, $fn, &$was, &$gone) {
        $out = [];
        foreach ($list as $p) {
            $new = in_array($p['id'], $ids, true) ? $fn($p) : $p;
            if ($new != $p) $was[] = $p; // порядок полей не важен
            if ($new !== null) $out[] = $new;
        }
        if (!$was) return $list;
        $before = undo_list();
        if (!file_put_contents(DATA . '/nazad.json', json_encode($was, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR))) throw new RuntimeException('Не удалось записать в папку data');
        // Фото того, что удалили в прошлый раз: вернуть его уже нельзя
        $gone = array_diff(array_column($before, 'photo'), array_column($list, 'photo'));
        return $out;
    });
    array_map('drop_photo', $gone);
    return count($was);
}

/** Возвращает удалённые товары на место, а у остальных прежние цену и наличие. */
function undo(): int
{
    $n = 0;
    change_products(function ($list) use (&$n) {
        foreach (undo_list() as $old) {
            $i = find_product($list, $old['id']);
            if ($i === null) $list[] = $old;
            else $list[$i] = ['price' => $old['price'], 'stock' => $old['stock']] + $list[$i];
            $n++;
        }
        return $list;
    });
    @unlink(DATA . '/nazad.json');
    return $n;
}

/** Цена после наценки в процентах, до ближайших 50 ₸. Ту же формулу показывает окно в assets/admin.js. */
function new_price(int $price, int $pct): int
{
    return max(50, (int)round($price * (100 + $pct) / 5000) * 50);
}

function drop_photo(string $name): void
{
    if ($name !== '') @unlink(FOTO . '/' . basename($name));
}

/** Чего не хватает карточке, чтобы её охотнее открывали и находили в поиске. */
function missing(array $p): array
{
    $m = ['фото' => $p['photo'], 'цену' => $p['price'], $p['sec'] === 'oil' ? 'допуски' : 'стандарт' => $p['spec'], 'описание' => $p['about'], 'казахский текст' => $p['about_kk']];
    return array_keys(array_filter($m, function ($v) { return !$v; }));
}

/** Готовое описание на двух языках: только то, что следует из вязкости или класса. */
function describe(array $p): array
{
    $n = SECTIONS[$p['sec']]['grades'][$p['grade']];
    $name = trim("{$p['brand']} {$p['line']}");
    $vol = litres($p['vol']);
    [$ru, $kk] = $p['sec'] === 'oil' ? [
        ($p['orig'] ? 'Оригинальное моторное масло' : 'Моторное масло') . " $name для двигателей Toyota и Lexus, которым завод рекомендует вязкость {$p['grade']}. Рассчитано на пуск в мороз до −$n °C. Объём $vol.",
        "$name — " . ($p['orig'] ? 'түпнұсқа мотор майы' : 'мотор майы') . ". Зауыт {$p['grade']} тұтқырлығын ұсынатын Toyota және Lexus қозғалтқыштарына арналған. −$n °C аязда іске қосуға есептелген. Көлемі $vol.",
    ] : [
        ($p['orig'] ? 'Оригинальная тормозная жидкость' : 'Тормозная жидкость') . " $name класса {$p['grade']} для Toyota и Lexus. Свежая закипает не раньше $n °C. Объём $vol.",
        "$name — Toyota және Lexus үшін {$p['grade']} класты " . ($p['orig'] ? 'түпнұсқа тежегіш сұйықтығы' : 'тежегіш сұйықтығы') . ". Жаңасы кемінде $n °C-та қайнайды. Көлемі $vol.",
    ];
    return ['about' => "$ru Подойдёт ли вашей машине, проверим по VIN.", 'about_kk' => "$kk Көлігіңізге сай келетінін VIN бойынша тексереміз."];
}

/** Цена из поля: «12 500» → 12500, пусто → null (по запросу), ерунда → false. */
function parse_price(string $s)
{
    $s = preg_replace('/[\s\x{A0}\x{202F}₸]+/u', '', $s);
    if ($s === '') return null;
    return preg_match('/^[1-9]\d{0,7}$/', (string)$s) ? (int)$s : false;
}

/** Проверяет поля формы. Возвращает [товар, ошибки по полям]. */
function check_product(array $in): array
{
    $t = function (string $k, int $max) use ($in): string {
        $v = is_string($in[$k] ?? null) ? $in[$k] : '';
        return mb_substr(trim(preg_replace('/\s+/u', ' ', mb_convert_encoding($v, 'UTF-8', 'UTF-8'))), 0, $max);
    };
    $err = [];
    $sec = isset(SECTIONS[$t('sec', 10)]) ? $t('sec', 10) : 'oil';
    $grade = $t('grade', 10);
    if (!isset(SECTIONS[$sec]['grades'][$grade])) $err['grade'] = 'Выберите из списка';
    $brand = $t('brand', 40);
    if ($brand === '') $err['brand'] = 'Впишите бренд';
    $vol = str_replace(',', '.', $t('vol', 10));
    if (!preg_match('/^\d{1,4}(\.\d{1,3})?$/', $vol) || (float)$vol <= 0) $err['vol'] = 'Впишите литры числом, например 4 или 0,5';
    $price = parse_price($t('price', 20));
    if ($price === false) $err['price'] = 'Впишите цену цифрами или оставьте пусто';
    return [[
        'sec' => $sec, 'grade' => $grade, 'brand' => $brand, 'line' => $t('line', 60), 'sku' => $t('sku', 40), 'vol' => (float)$vol,
        'orig' => ($in['orig'] ?? '') === '1', 'spec' => $t('spec', 120), 'about' => $t('about', 1500), 'about_kk' => $t('about_kk', 1500),
        'price' => $price ?: null, 'stock' => ($in['stock'] ?? '') === '1',
    ], $err];
}

function sort_products(array $list): array
{
    usort($list, function ($a, $b) {
        return strnatcmp($a['grade'], $b['grade']) ?: $b['orig'] <=> $a['orig'] ?: strcasecmp($a['brand'], $b['brand']) ?: $b['vol'] <=> $a['vol'];
    });
    return $list;
}

function litres($v): string
{
    return str_replace('.', ',', (string)(float)$v) . ' л';
}

function goods_count(int $n): string
{
    $d = $n % 10;
    $h = $n % 100;
    return $n . t($d === 1 && $h !== 11 ? ' товар' : ($d > 1 && $d < 5 && ($h < 12 || $h > 14) ? ' товара' : ' товаров'), ' тауар');
}

/** Адрес товара из его названия: «Лукойл 5W-30 4 л» → lukoil-5w-30-4l. Занятый адрес получает номер. */
function make_id(array $p, array $taken): string
{
    $abc = array_combine(
        preg_split('//u', 'абвгдеёжзийклмнопрстуфхцчшщъыьэюяәғқңөұүһі', -1, PREG_SPLIT_NO_EMPTY),
        explode(' ', 'a b v g d e e zh z i i k l m n o p r s t u f h ts ch sh sch  y  e yu ya a g k n o u u h i')
    );
    $s = strtr(mb_strtolower("{$p['brand']} {$p['line']} {$p['grade']} " . (float)$p['vol'] . 'l'), $abc);
    $base = trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
    for ($n = 2, $id = $base; in_array($id, $taken, true); $n++) $id = "$base-$n";
    return $id;
}

/** Место товара в списке по его адресу или по прежнему адресу. */
function find_product(array $list, string $id): ?int
{
    foreach ($list as $i => $x) if ($x['id'] === $id) return $i;
    foreach ($list as $i => $x) if (in_array($id, $x['was'], true)) return $i;
    return null;
}

/** Добавляет товар или заменяет поля существующего. $photo: null — оставить как было. */
function put_product(array $list, string $id, array $p, ?string $photo): array
{
    $i = find_product($list, $id);
    $old = $i === null ? ['id' => '', 'was' => [], 'photo' => ''] : $list[$i];
    unset($list[$i ?? -1]);
    $new = make_id($p, array_column($list, 'id'));
    // Исправили бренд или литры — адрес сменился, со старого поисковик и покупатель попадут на новый
    $was = array_values(array_diff(array_unique(array_merge($old['was'], [$old['id']])), ['', $new]));
    $list[] = ['id' => $new, 'was' => $was, 'photo' => $photo ?? $old['photo']] + $p;
    return $list;
}

/** Канистра или флакон: на этикетке бренд и объём. */
function vessel(string $sec, string $label, bool $orig = true, string $brand = ''): string
{
    $oil = $sec === 'oil';
    [$x, $w, $size] = $oil ? [10, 86, 34] : [22, 66, 30];
    if (mb_strlen($label) > 4) $size -= mb_strlen($label) > 5 ? 10 : 5;
    $mid = $x + $w / 2;
    // Длинный бренд мельче, чтобы влез в этикетку
    $small = round(min(17, ($w - 8) / max(1, mb_strlen($brand)) * 1.9), 1);
    [$top, $tall, $base] = $brand === '' ? [74, 54, 116] : [64, 68, 122];
    return '<svg class="vsl' . ($orig ? '' : ' an') . '" viewBox="0 0 120 147" aria-hidden="true">'
        . ($oil
            ? '<rect x="22" y="4" width="26" height="17" rx="2" class="f-red"/><path class="vb" d="M25 21H45V28L53 34H92Q106 34 106 48V138Q106 146 98 146H18Q10 146 10 138V56Q10 45 18 38L25 30Z"/><rect class="vh" x="60" y="44" width="35" height="13" rx="6.5"/>'
            : '<rect x="43" y="4" width="34" height="19" rx="2" class="f-red"/><path class="vb" d="M48 23H72V30Q74 40 88 46Q98 50 98 62V138Q98 146 90 146H30Q22 146 22 138V62Q22 50 32 46Q46 40 48 30Z"/>')
        . "<rect x=\"$x\" y=\"$top\" width=\"$w\" height=\"$tall\" fill=\"#fff\"/><rect x=\"$x\" y=\"$top\" width=\"$w\" height=\"6\" class=\"f-red\"/>"
        . '<rect x="' . ($x + $w + 3) . "\" y=\"$top\" width=\"4\" height=\"$tall\" rx=\"2\" fill=\"" . ($oil ? '#E0982F' : '#EBD9A0') . '"/>'
        . ($brand === '' ? '' : "<text x=\"$mid\" y=\"88\" text-anchor=\"middle\" font-size=\"$small\">" . h(mb_strtoupper($brand)) . '</text>')
        . "<text x=\"$mid\" y=\"$base\" text-anchor=\"middle\" font-size=\"$size\">" . h($label) . '</text></svg>';
}

/** Фото товара, а без него рисунок. Канистры стоят в масштабе: высота растёт как кубический корень объёма. */
function picture(array $p, bool $lazy = true): string
{
    if (!empty($p['photo'])) {
        return '<img src="/foto/' . h($p['photo']) . '" alt="' . h(sec_name($p['sec']) . ' ' . good_name($p)) . '"' . ($lazy ? ' loading="lazy"' : '') . '>';
    }
    $height = round(max(52, min(98, 98 * pow($p['vol'] / ($p['sec'] === 'oil' ? 5 : 1), 1 / 3))));
    return "<span class=\"vs\" style=\"height:$height%\">" . vessel($p['sec'], litres($p['vol']), $p['orig'], $p['brand']) . '</span>';
}

function stock_mark(array $p): string
{
    return '<span class="good-st' . ($p['stock'] ? ' in' : '') . '">' . ($p['stock'] ? t('В наличии', 'Қоймада бар') : t('Под заказ', 'Тапсырыспен')) . '</span>';
}

/** Описание на языке страницы. Казахского нет — показываем русское: пустое место хуже. */
function about(array $p, string $class): string
{
    $kk = LANG === 'kk' && $p['about_kk'] !== '';
    $text = $kk ? $p['about_kk'] : $p['about'];
    // ru-KZ, а не ru: блоки lang="ru" на казахской странице скрывает site.css
    return $text === '' ? '' : "<p class=\"$class\"" . (LANG === 'kk' && !$kk ? ' lang="ru-KZ"' : '') . '>' . h($text) . '</p>';
}

/** Карточка-бирка. В админке предпросмотр рисует она же. */
function card(array $p): string
{
    $vol = litres($p['vol']);
    $note = ($p['orig'] ? t('Оригинал', 'Түпнұсқа') : 'Аналог') . ($p['spec'] !== '' ? '. ' . $p['spec'] : '');
    return '<article class="good" data-grade="' . h($p['grade']) . '" data-brand="' . h($p['brand']) . '" data-vol="' . h($vol) . '" data-stock="' . ($p['stock'] ? '1' : '') . '">'
        . '<span class="hole" aria-hidden="true"></span>'
        . '<div class="good-p">' . picture($p) . '</div>'
        . '<h2 class="good-h"><a href="' . h(sec_url($p['sec'], $p['id'] ?? '')) . '"><span class="good-g d">' . h($p['grade']) . '</span> '
        . '<span class="good-n">' . h(trim("{$p['brand']} {$p['line']}")) . ', ' . h($vol) . '</span></a></h2>'
        . '<p class="good-s">' . h($note) . '</p>'
        . about($p, 'good-a')
        . '<div class="good-b"><div>' . stock_mark($p) . '<span class="good-c' . ($p['price'] ? '' : ' ask') . '">' . price_text($p) . '</span></div>'
        . '<a class="btn btn-p" href="' . h(order_url($p)) . '" target="_blank" rel="noopener nofollow" aria-label="' . h(t('Заказать: ', 'Тапсырыс беру: ') . good_name($p)) . '">' . t('Заказать', 'Тапсырыс') . '</a></div>'
        . '</article>';
}
