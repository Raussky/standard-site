<?php
// Раздел каталога и страница товара. $sec задаёт motornoe-maslo/index.php, язык и адрес товара передаёт .htaccess
define('LANG', ($_GET['lang'] ?? '') === 'kk' ? 'kk' : 'ru');
require_once __DIR__ . '/tovary.php';

try {
    $all = products();
} catch (RuntimeException $e) {
    // 500 говорит поисковику «зайдите позже», и страница не выпадает из поиска
    error_log($e->getMessage());
    http_response_code(500);
    exit('Каталог временно не открывается. Напишите нам в WhatsApp: +7 775 610 70 77');
}

$p = null;
$id = is_string($_GET['t'] ?? null) ? $_GET['t'] : '';
if ($id !== '') {
    $i = find_product($all, $id);
    if ($i === null) {
        http_response_code(404);
        readfile(dirname(__DIR__) . '/404.html');
        exit;
    }
    $p = $all[$i];
    $sec = $p['sec'];
}
// У страницы один адрес: со старого адреса товара и без косой черты в конце ведём на него
$url = sec_url($sec, $p['id'] ?? '');
[$asked, $query] = explode('?', $_SERVER['REQUEST_URI'], 2) + [1 => ''];
if ($asked !== $url) {
    header("Location: $url" . ($query === '' ? '' : "?$query"), true, 301);
    exit;
}

$s = SECTIONS[$sec];
$bySec = [];
foreach (SECTIONS as $k => $_) {
    $bySec[$k] = array_values(array_filter($all, function ($x) use ($k) { return $x['sec'] === $k; }));
}
$items = sort_products($bySec[$sec]);
$name = sec_name($sec);
$low = mb_strtolower($name);
$site = 'https://stdparts.kz';
$home = t('/', '/kk/');
$crumbs = [['Standard', $home], [$name, sec_url($sec)]];

if ($p) {
    $full = "$name " . good_name($p);
    $title = t("$full в Актау, цена", "$full Ақтауда, бағасы");
    $kind = $p['orig'] ? t('Оригинал', 'Түпнұсқа') : 'Аналог';
    $desc = t("$full в Актау: цена и наличие. ", "$full Ақтауда, бағасы. ") . $kind . ($p['spec'] !== '' ? ", {$p['spec']}" : '')
        . t('. Подбор по VIN и заказ в WhatsApp. Рынок Алем-Т, 21 мкр.', '. VIN бойынша таңдау және WhatsApp-та тапсырыс. Алем-Т базары, 21 ш/а.');
    $crumbs[] = [good_name($p), $url];
    $facts = array_filter([
        t($s['gradeName'], $s['gradeKk']) => $p['grade'] . ', ' . grade_hint($sec, $p['grade']),
        t('Объём', 'Көлемі') => litres($p['vol']),
        'Бренд' => $p['brand'],
        t('Название', 'Атауы') => $p['line'],
        t('Тип', 'Түрі') => $kind,
        $sec === 'oil' ? t('Допуски', 'Стандарттары') : t('Стандарт', 'Стандарты') => $p['spec'],
        'Артикул' => $p['sku'],
    ], 'strlen');
    // Рядом сначала та же вязкость, потом остальные
    $more = array_filter($items, function ($x) use ($p) { return $x['id'] !== $p['id']; });
    usort($more, function ($a, $b) use ($p) { return ($b['grade'] === $p['grade']) <=> ($a['grade'] === $p['grade']); });
    $more = array_slice($more, 0, 4);
} else {
    $title = t("$name для Toyota и Lexus в Актау, цены", "Ақтауда Toyota, Lexus үшін $low, бағасы");
    $grades = array_values(array_unique(array_column($items, 'grade')));
    $brands = array_values(array_unique(array_column($items, 'brand')));
    $volNums = array_unique(array_column($items, 'vol'));
    sort($volNums);
    $list = implode(', ', array_slice($grades, 0, 5));
    $desc = t(trim("$name $list") . ' для Toyota и Lexus в Актау', 'Ақтауда Toyota және Lexus үшін ' . trim("$low $list"))
        . ($brands ? ': ' . implode(', ', array_slice($brands, 0, 4)) : '')
        . t('. Подбор по VIN и заказ в WhatsApp. Рынок Алем-Т, 21 мкр.', '. VIN бойынша таңдау және WhatsApp-та тапсырыс. Алем-Т базары, 21 ш/а.');
}

if (mb_strlen($title) <= 54) $title .= ' | Standard'; // длиннее поиск обрежет

$ld = [['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array_map(function ($c, $n) use ($site) {
    return ['@type' => 'ListItem', 'position' => $n + 1, 'name' => $c[0], 'item' => $site . $c[1]];
}, $crumbs, array_keys($crumbs))]];
if (!$p) {
    $ld[] = ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $title, 'url' => $site . $url, 'provider' => ['@id' => "$site/#store"]];
} elseif ($p['price']) {
    // Без цены Google считает разметку товара ошибкой, поэтому «По запросу» идёт без неё
    $ld[] = array_filter(['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $full,
        'description' => $p['about'] !== '' ? $p['about'] : $desc, 'image' => $p['photo'] !== '' ? "$site/foto/{$p['photo']}" : '',
        'sku' => $p['sku'], 'brand' => ['@type' => 'Brand', 'name' => $p['brand']],
        'offers' => ['@type' => 'Offer', 'url' => $site . $url, 'price' => $p['price'], 'priceCurrency' => 'KZT',
            'availability' => 'https://schema.org/' . ($p['stock'] ? 'InStock' : 'BackOrder'),
            'itemCondition' => 'https://schema.org/NewCondition', 'seller' => ['@id' => "$site/#store"]]]);
}

/** Группа кнопок фильтра: [значение => подпись под ним]. Если выбирать не из чего, её нет. */
function chips(string $name, string $key, array $values, string $all, string $under = ''): string
{
    if (count($values) < 2) return '';
    $out = '';
    foreach (['' => $under] + $values as $v => $hint) {
        $out .= '<button type="button" class="chip' . ($under ? ' big' : '') . '" data-k="' . $key . '" data-v="' . h($v) . '" aria-pressed="' . ($v === '' ? 'true' : 'false') . '"><b>'
            . h($v === '' ? $all : $v) . '</b>' . ($hint ? '<span>' . h($hint) . '</span>' : '') . '</button>';
    }
    return '<div class="flt" role="group" aria-label="' . h($name) . '"><span class="flt-n">' . h($name) . "</span><div class=\"chips\">$out</div></div>";
}
$js = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG;
$help = WA . '?text=' . rawurlencode(t('Здравствуйте! Подскажите, ' . ($sec === 'oil' ? 'какое моторное масло нужно' : 'какая тормозная жидкость нужна') . '. VIN: ',
    "Сәлеметсіз бе! Маған қандай $low керек? VIN: "));
[$howTitle, $howRule] = $how = (require __DIR__ . '/teksty.php')[$sec];
?>
<!doctype html>
<html lang="<?= LANG ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($title) ?></title>
<meta name="description" content="<?= h($desc) ?>">
<?php if (!$items): ?><meta name="robots" content="noindex"><?php endif ?>

<link rel="canonical" href="<?= $site . $url ?>">
<link rel="alternate" hreflang="ru" href="<?= $site . sec_url($sec, $p['id'] ?? '', 'ru') ?>">
<link rel="alternate" hreflang="kk" href="<?= $site . sec_url($sec, $p['id'] ?? '', 'kk') ?>">
<link rel="alternate" hreflang="x-default" href="<?= $site . sec_url($sec, $p['id'] ?? '', 'ru') ?>">
<?php foreach ($ld as $x): ?><script type="application/ld+json"><?= json_encode($x, $js) ?></script>
<?php endforeach ?>
<meta name="theme-color" content="#121518">
<link rel="icon" type="image/png" href="/assets/icon.png">
<link rel="apple-touch-icon" href="/assets/icon.png">
<meta property="og:type" content="website">
<meta property="og:locale" content="<?= t('ru_RU', 'kk_KZ') ?>">
<meta property="og:title" content="<?= h($p ? $full : t("$name в Актау", "Ақтауда $low")) ?>">
<meta property="og:description" content="<?= h($desc) ?>">
<meta property="og:url" content="<?= $site . $url ?>">
<meta property="og:image" content="<?= $site . ($p && $p['photo'] !== '' ? '/foto/' . h($p['photo']) : '/assets/og.jpg') ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="preload" href="/assets/fonts/fira-sans-extra-condensed-800-cyrillic.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/fira-sans-400-cyrillic.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/site.css?v=9">
</head>
<body>
<div id="top" class="page <?= t('', 'kk') ?>" data-tpl-class="page {{themeCls}} {{langCls}}">

  <header class="hd">
    <div class="wrap hd-in">
      <a href="<?= $home ?>" class="logo d" aria-label="<?= t('Standard, на главную', 'Standard, басты бетке') ?>">Standard<i aria-hidden="true"></i></a>
      <nav class="nav" id="nav" aria-label="<?= t('Разделы сайта', 'Сайт бөлімдері') ?>">
        <a href="<?= $home ?>#zapchasti"><?= t('Запчасти', 'Бөлшектер') ?></a>
        <a href="<?= $home ?>#modeli"><?= t('Модели', 'Модельдер') ?></a>
        <a href="<?= sec_url('oil') ?>" aria-current="true"><?= t('Масла', 'Майлар') ?></a>
        <a href="<?= $home ?>#kontakty"><?= t('Контакты', 'Байланыс') ?></a>
        <button type="button" class="nav-t" data-tpl-text="{{a11y.theme}}"><?= t('Включить светлую тему', 'Ашық тақырыпты қосу') ?></button>
      </nav>
      <div class="tools">
        <div class="seg" role="group" aria-label="<?= t('Язык', 'Тіл') ?>">
<?php foreach (['ru' => 'РУС', 'kk' => 'ҚАЗ'] as $l => $label): ?>
          <a href="<?= sec_url($sec, $p['id'] ?? '', $l) ?>" hreflang="<?= $l ?>"<?= $l === LANG ? ' class="on" aria-current="true"' : '' ?>><?= $label ?></a>
<?php endforeach ?>
        </div>
        <button type="button" class="ico" aria-label="<?= t('Включить светлую тему', 'Ашық тақырыпты қосу') ?>" data-tpl-aria-label="{{a11y.theme}}">
          <span class="sx" data-if="isDark"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"></path></svg></span>
          <span class="sx" data-if="isLight"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"></path></svg></span>
        </button>
        <a class="hd-tel m" href="tel:+77756107077">+7 775 610 70 77</a>
        <a class="btn btn-p hd-wa" href="<?= WA ?>" target="_blank" rel="noopener" aria-label="WhatsApp">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20l1.3-4.2A8 8 0 1 1 8.4 19L4 20z"></path></svg>
          <span>WhatsApp</span>
        </a>
        <button type="button" class="ico menu" aria-expanded="false" aria-controls="nav" aria-label="<?= t('Меню', 'Мәзір') ?>">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
        </button>
      </div>
    </div>
  </header>

  <main class="wrap kat">
    <nav class="crumbs m" aria-label="Навигация"><a href="<?= $home ?>"><?= t('Главная', 'Басты бет') ?></a><span aria-hidden="true">/</span><?php
      if ($p): ?><a href="<?= sec_url($sec) ?>"><?= h($name) ?></a><span aria-hidden="true">/</span><?php endif
      ?><span aria-current="page"><?= h($p ? good_name($p) : $name) ?></span></nav>
<?php if ($p): ?>
    <article class="tov">
      <h1 class="tov-h"><span><?= h("$name " . trim("{$p['brand']} {$p['line']}")) ?></span> <span class="d"><?= h($p['grade']) ?>, <?= litres($p['vol']) ?></span></h1>
      <div class="tov-p"><span class="hole" aria-hidden="true"></span><?= picture($p, false) ?></div>
      <div class="tov-i">
        <div class="tov-c"><?= stock_mark($p) ?><span class="d"><?= price_text($p) ?></span></div>
        <div class="cta">
          <a class="btn btn-p" href="<?= h(order_url($p)) ?>" target="_blank" rel="noopener nofollow"><?= t('Заказать в WhatsApp', 'WhatsApp-та тапсырыс беру') ?></a>
          <a class="btn btn-s" href="tel:+77756107077"><?= t('Позвонить', 'Қоңырау шалу') ?></a>
        </div>
        <?= about($p, 'tov-a') ?>

        <dl class="tov-f">
<?php foreach ($facts as $k => $v): ?>
          <div><dt><?= h($k) ?></dt><dd><?= h($v) ?></dd></div>
<?php endforeach ?>
        </dl>
        <a class="lnk" href="<?= sec_url($sec) ?>#vybor"><?= h($howTitle) ?></a>
      </div>
    </article>
<?php if ($more): ?>
    <h2 class="tov-m d"><?= t('Ещё в каталоге', 'Каталогта тағы') ?></h2>
    <div class="goods">
      <?= implode("\n      ", array_map('card', $more)) ?>

    </div>
<?php endif ?>
<?php else: ?>
    <h1 class="kat-h"><?= h(t("$name для Toyota и Lexus в Актау", "Ақтауда Toyota және Lexus үшін $low")) ?></h1>
    <p class="kat-t d"><?= t('Масла и жидкости', 'Майлар мен сұйықтықтар') ?><span class="sq" aria-hidden="true"></span></p>
    <p class="kat-l"><?= t('Цена и наличие указаны на бирке, заказ открывается в WhatsApp.', 'Бағасы мен қоймада бар-жоғы биркада жазылған, тапсырыс WhatsApp-та ашылады.') ?></p>

    <nav class="doors" aria-label="<?= t('Раздел каталога', 'Каталог бөлімі') ?>">
<?php foreach (SECTIONS as $k => $_): ?>
      <a class="door" href="<?= sec_url($k) ?>"<?= $k === $sec ? ' aria-current="page"' : '' ?>><span class="door-t d"><?= str_replace(' ', '<br>', sec_name($k)) ?></span><span class="door-n"><?= $bySec[$k] ? goods_count(count($bySec[$k])) : t('Спросить в магазине', 'Дүкеннен сұрау') ?></span><?= vessel($k, $k === 'oil' ? '5W-30' : 'DOT 4') ?></a>
<?php endforeach ?>
    </nav>

<?php if ($items): ?>
    <div class="flts">
      <?= chips(t($s['gradeName'], $s['gradeKk']), 'grade', array_combine($grades, array_map(function ($g) use ($sec) { return grade_hint($sec, $g); }, $grades)), t('Все', 'Бәрі'), goods_count(count($items))) ?>

      <?= chips('Бренд', 'brand', array_fill_keys($brands, ''), t('Все', 'Бәрі')) ?>

      <?= chips(t('Объём', 'Көлемі'), 'vol', array_fill_keys(array_map('litres', $volNums), ''), t('Любой', 'Кез келген')) ?>

      <label class="flt-c"><input type="checkbox" id="stock"><?= t('Только в наличии', 'Тек қоймада бары') ?></label>
    </div>
    <p class="shown" role="status" data-text="<?= t('Показано {n} из {m}', 'Көрсетілді: {n} / {m}') ?>"></p>
    <div class="goods">
      <?= implode("\n      ", array_map('card', $items)) ?>

    </div>
<?php endif ?>
    <div class="none"<?= $items ? ' hidden' : '' ?>>
      <p><?= $items
        ? t('Такого сочетания сейчас нет на полке. Сбросьте фильтры или спросите, привезём под заказ.', 'Мұндай тауар қазір сөреде жоқ. Таңдауды тазартыңыз немесе сұраңыз, тапсырыспен әкелеміз.')
        : t('Каталог сейчас заполняем. Напишите в WhatsApp, ответим, что есть в наличии и сколько стоит.', 'Каталогты қазір толтырып жатырмыз. WhatsApp-қа жазыңыз, қоймада не бар екенін және бағасын айтамыз.') ?></p>
      <div class="cta">
<?php if ($items): ?>
        <button type="button" class="btn btn-s" id="reset"><?= t('Сбросить фильтры', 'Таңдауды тазарту') ?></button>
<?php endif ?>
        <a class="btn btn-p" href="<?= h($help) ?>" target="_blank" rel="noopener"><?= t('Спросить в WhatsApp', 'WhatsApp-та сұрау') ?></a>
      </div>
    </div>
<?php endif ?>
  </main>

<?php if (!$p): ?>
  <section class="sec kat-how" id="vybor">
    <div class="wrap faq">
      <div>
        <h2 class="h2 d"><?= h($howTitle) ?></h2>
        <p><?= h($howRule) ?></p>
      </div>
      <div class="faq-l">
<?php foreach (array_slice($how, 2) as $n => [$q, $answer]): ?>
        <details class="faq-i"<?= $n ? '' : ' open' ?>><summary><?= h($q) ?></summary><p><?= h($answer) ?></p></details>
<?php endforeach ?>
      </div>
    </div>
  </section>

<?php endif ?>
  <section class="sec alt kat-vin">
    <div class="wrap">
      <div>
        <h2 class="h2 d"><?= t('Не знаете, что заливать?', 'Не құю керегін білмейсіз бе?') ?></h2>
        <p><?= t('Пришлите VIN в WhatsApp. ', 'WhatsApp-қа VIN жіберіңіз. ') . ($sec === 'oil'
            ? t('Подберём вязкость, допуск и нужный объём под ваш мотор.', 'Моторыңызға сай тұтқырлықты, стандартты және көлемін таңдаймыз.')
            : t('Подскажем класс жидкости и сколько её нужно на вашу машину.', 'Сұйықтық класын және көлігіңізге қанша керегін айтамыз.')) ?></p>
      </div>
      <a class="btn btn-s" href="<?= h($help) ?>" target="_blank" rel="noopener"><?= t('Отправить VIN', 'VIN жіберу') ?></a>
    </div>
  </section>

  <footer class="ft">
    <div class="wrap ft-in">
      <span><?= t('© 2026 Standard. Автозапчасти Toyota и Lexus, Актау.', '© 2026 Standard. Toyota мен Lexus қосалқы бөлшектері, Ақтау.') ?></span>
      <span><?= t('ИП Мамыров Д', 'ЖК Мамыров Д') ?> · <a href="/privacy/" style="color:inherit"><?= t('Политика конфиденциальности', 'Құпиялылық саясаты (орыс тілінде)') ?></a></span>
      <span><?= t('Toyota и Lexus — товарные знаки их правообладателей.', 'Toyota және Lexus — өз иелерінің тауар белгілері.') ?></span>
    </div>
  </footer>

</div>
<script src="/app.js?v=9"></script>
<?php if (!$p && $items): ?>
<script src="/assets/katalog.js?v=1"></script>
<?php endif ?>
</body>
</html>
