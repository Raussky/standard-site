<?php
// Страницы админки. $view и данные готовит admin/index.php

const ICONS = [
    'oil' => 'M12 3.5s6.5 7 6.5 11a6.5 6.5 0 0 1-13 0c0-4 6.5-11 6.5-11zM9 15a3 3 0 0 0 3 3', 'brake' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6zM12 5.8v.1M12 18.1v.1M5.8 12h.1M18.1 12h.1',
    'back' => 'M15 5l-7 7 7 7', 'plus' => 'M12 5v14M5 12h14', 'find' => 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM20 20l-4-4', 'x' => 'M6 6l12 12M18 6L6 18',
    'cam' => 'M4 8h3l2-3h6l2 3h3v11H4zM12 10a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7z', 'out' => 'M14 5h5v14h-5M10 8l-4 4 4 4M6 12h9',
    'site' => 'M14 5h5v5M19 5l-8 8M10 6H5v13h13v-5', 'set' => 'M4 7h9M17 7h3M4 17h3M11 17h9M15 4.5v5M9 14.5v5', 'bin' => 'M5 7h14M10 7V4h4v3M7 7l1 13h8l1-13',
    'copy' => 'M9 9h11v11H9zM5 15H4V4h11v1', 'edit' => 'M4 20l1-4L16 5l3 3L8 19zM14 7l3 3', 'pen' => 'M5 19l9-9M12 4l.8 2.2L15 7l-2.2.8L12 10l-.8-2.2L9 7l2.2-.8zM19 10l.6 1.4L21 12l-1.4.6L19 14l-.6-1.4L17 12l1.4-.6z', 'pct' => 'M6 18L18 6M7.5 5.5a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM16.5 14.5a2 2 0 1 0 0 4 2 2 0 0 0 0-4z',
];
// Подсказки при вводе бренда. Вписать можно любой
const BRANDS = [
    'oil' => ['Toyota', 'Lexus', 'Castrol', 'Mobil', 'Shell', 'Liqui Moly', 'Motul', 'Idemitsu', 'Eneos', 'ZIC', 'Total', 'Elf', 'Ravenol', 'Лукойл', 'Роснефть', 'G-Energy', 'Kixx', 'Takayama', 'Petro-Canada', 'Valvoline'],
    'brake' => ['Toyota', 'Lexus', 'TRW', 'ATE', 'Bosch', 'Brembo', 'Castrol', 'Motul', 'Liqui Moly', 'Лукойл', 'Роса', 'ZIC', 'Febi'],
];
const STAR = '<i class="rq" aria-hidden="true">*</i>';
function icon(string $k): string
{
    return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . ICONS[$k] . '"/></svg>';
}

/** Поле формы: подпись, само поле, под ним подсказка или ошибка. $bad — что сказать, если поле заполнено неверно. */
function field(string $k, string $label, $value, array $err, string $attr = '', string $hint = '', string $bad = ''): string
{
    $area = strpos($attr, 'rows=') !== false;
    $attr = "id=\"$k\" name=\"$k\" $attr aria-describedby=\"n-$k\"" . (isset($err[$k]) ? ' aria-invalid="true"' : '') . ' data-bad="' . h($bad) . '" data-hint="' . h($hint) . '"';
    $input = $area ? "<textarea $attr>" . h($value) . '</textarea>' : "<input $attr value=\"" . h($value) . '">';
    if (strpos($attr, 'type="password"') !== false) $input = "<span class=\"pw\">$input<button type=\"button\" class=\"eye\" aria-controls=\"$k\" aria-pressed=\"false\">Показать</button></span>";
    if ($k === 'price') $input = "<span class=\"tg\">$input<i>₸</i></span>";
    // На карточке товара звёздочкой отмечены поля, без которых не сохранить
    $star = strpos($attr, 'data-star') !== false ? STAR : '';
    return "<div class=\"f\"><label for=\"$k\">$label$star</label>$input" . note($k, $err, $hint) . '</div>';
}
function note(string $k, array $err, string $hint = ''): string
{
    return "<span class=\"nt" . (isset($err[$k]) ? ' bad' : '') . "\" id=\"n-$k\">" . h($err[$k] ?? $hint) . '</span>';
}
/** Кнопки, которые вписывают готовое значение в поле. */
function fills(string $for, array $values): string
{
    if (!$values) return '';
    $out = '';
    foreach ($values as $v) $out .= '<button type="button" class="ch">' . h($v) . '</button>';
    return "<div class=\"chs\" data-for=\"$for\">$out</div>";
}
function pick(string $name, array $values, string $now): string
{
    $out = '';
    foreach ($values as $v => $label) $out .= "<label class=\"rd\"><input type=\"radio\" name=\"$name\" value=\"" . h($v) . '" required' . ((string)$v === $now ? ' checked' : '') . '><span>' . h($label) . '</span></label>';
    return "<div class=\"chs\">$out</div>";
}

$inside = in_array($view, ['list', 'edit', 'settings'], true);
$s = SECTIONS[$sec];
$count = function (string $k) use ($all): int { return count(array_filter($all, function ($p) use ($k) { return $p['sec'] === $k; })); };
$titles = ['setup' => 'Создайте вход', 'closed' => 'Вход ещё не создан', 'login' => 'Вход', 'forgot' => 'Забыли пароль?', 'sent' => 'Проверьте почту',
    'expired' => 'Ссылка не работает', 'reset' => 'Новый пароль', 'settings' => 'Настройки входа', 'list' => $s['name']];
$title = $view === 'edit' ? ($form['id'] !== '' ? trim("{$form['brand']} {$form['line']}") . " {$form['grade']}, {$form['vol']} л" : ($sec === 'oil' ? 'Новое масло' : 'Новая жидкость')) : ($titles[$view] ?? 'Админка');
$m = str_in($_GET, 'm');
$good = $m === 'ok' ? find_product($all, str_in($_GET, 't')) : null;
$n = max(1, (int)str_in($_GET, 'n'));
$toast = $err ? '' : ([
    'ok' => $view === 'edit' ? 'Сохранено. Ниже копия: поменяйте объём и цену' : 'Сохранено, на сайте уже видно', 'del' => $n > 1 ? 'Удалено: ' . goods_count($n) : 'Товар удалён', 'many' => 'Изменено: ' . goods_count($n), 'undo' => 'Вернули как было', 'same' => 'Менять было нечего', 'pass' => 'Новый пароль сохранён', 'set' => 'Настройки сохранены',
    'hello' => "Готово. Проверочное письмо ушло на {$me['email']}, загляните и в спам", 'nomail' => 'Вход сохранён, но письмо не отправилось. Проверьте адрес в настройках',
][$m] ?? '');
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($title) ?> | Админка Standard</title>
<meta name="robots" content="noindex">
<link rel="icon" type="image/png" href="/assets/icon.png">
<link rel="apple-touch-icon" href="/assets/icon.png">
<link rel="stylesheet" href="/assets/site.css?v=8">
<link rel="stylesheet" href="/assets/admin.css?v=3">
</head>
<body>
<?php if (!$inside): ?>
<div class="page gate">
  <div class="gate-l">
    <span class="logo d">Standard<i aria-hidden="true"></i></span>
    <p class="gate-t d"><span>Склад</span> под рукой<i>.</i></p>
  </div>
  <main class="gate-r">
    <div class="ticket"><span class="hole" aria-hidden="true"></span>
      <h1 class="d"><?= $fatal ? 'Что-то сломалось' : h($title) ?></h1>
<?php if ($fatal): ?>
      <p class="fat" role="alert"><?= h($fatal) ?></p>
<?php elseif ($view === 'closed'): ?>
      <p>Откройте ссылку первого входа, которую вам прислали. По ней задаются почта и пароль.</p>
<?php elseif ($view === 'sent'): ?>
      <p>Если <b><?= h(post('email')) ?></b> — почта этой админки, ссылка для нового пароля уже в пути. Она работает <?= RESET_MINUTES ?> минут.</p>
      <p class="mut">Письма нет? Посмотрите в папке «Спам». Повторить можно через минуту.</p>
      <a class="btn btn-s" href="/admin/">Вернуться ко входу</a>
<?php elseif ($view === 'expired'): ?>
      <p>Срок вышел, или по ней уже задали пароль. Запросите новую.</p>
      <a class="btn btn-p" href="?zabyl=1">Прислать новую ссылку</a>
<?php else: ?>
      <form method="post" action="/admin/" novalidate data-check>
<?php if ($view === 'setup'): ?>
        <p class="mut">Почта будет логином. На неё же придёт ссылка, если забудете пароль.</p>
        <input type="hidden" name="kod" value="<?= h($kod) ?>">
<?php elseif ($view === 'forgot'): ?>
        <p class="mut">Впишите почту, с которой входите. Пришлём ссылку для нового пароля.</p>
<?php elseif ($view === 'reset'): ?>
        <input type="hidden" name="sbros" value="<?= h($key) ?>"><input type="hidden" autocomplete="username" value="<?= h($me['email']) ?>">
<?php endif ?>
<?php if ($view !== 'reset') echo field('email', 'Почта', post('email'), $err, 'type="email" autocomplete="username" autocapitalize="none" spellcheck="false" required' . (post('email') === '' ? ' autofocus' : ''), '', 'Проверьте адрес, например name@gmail.com') ?>
<?php if ($view === 'login') echo field('pass', 'Пароль', '', $err, 'type="password" autocomplete="current-password" required', '', 'Впишите пароль') ?>
<?php if ($view === 'setup' || $view === 'reset') echo field('pass', $view === 'reset' ? 'Новый пароль' : 'Придумайте пароль', '', $err, 'type="password" autocomplete="new-password" minlength="10" required', 'Не меньше 10 знаков', 'Нужно не меньше 10 знаков') ?>
        <button class="btn btn-p" name="a" value="<?= $view ?>"><?= ['setup' => 'Создать вход', 'login' => 'Войти', 'forgot' => 'Прислать ссылку', 'reset' => 'Сохранить и войти'][$view] ?></button>
<?php if ($view === 'login'): ?>
        <a class="lnk" href="?zabyl=1">Забыли пароль?</a>
<?php elseif ($view === 'forgot'): ?>
        <a class="lnk" href="/admin/">Вспомнил, вернуться ко входу</a>
<?php endif ?>
      </form>
<?php endif ?>
    </div>
  </main>
</div>
<?php else: ?>
<div class="page light ad v-<?= $view ?>">
  <a class="skip" href="#main">К содержанию</a>
  <header class="sb">
    <a class="logo d" href="/admin/" aria-label="Standard, к товарам">Standard<i aria-hidden="true"></i></a>
    <nav aria-label="Админка">
<?php foreach (['oil' => 'Масло', 'brake' => 'Жидкости'] as $k => $short): ?>
      <a href="?r=<?= $k ?>"<?= $view !== 'settings' && $k === $sec ? ' aria-current="page"' : '' ?>><?= icon($k) ?><span class="lg"><?= h(SECTIONS[$k]['name']) ?></span><span class="shrt"><?= $short ?></span><b><?= $count($k) ?></b></a>
<?php endforeach ?>
      <a class="sb-n" href="?r=<?= $sec ?>&amp;id=new"><i><?= icon('plus') ?></i><span>Добавить</span></a>
      <a class="sb-s" href="?p=set"<?= $view === 'settings' ? ' aria-current="page"' : '' ?>><?= icon('set') ?><span>Настройки</span></a>
      <a class="dk" href="/" target="_blank"><?= icon('site') ?><span>Открыть сайт</span></a>
      <form class="dk" method="post"><button name="a" value="logout"><?= icon('out') ?><span>Выйти</span></button></form>
    </nav>
  </header>
  <main class="main" id="main">
<?php if ($fatal): ?>
    <p class="fat" role="alert"><?= h($fatal) ?></p>
<?php endif ?>
<?php if ($me['email'] === '' && $view !== 'settings'): ?>
    <p class="fat inf">Почта не указана, и забытый пароль будет не восстановить. <a href="?p=set">Указать почту</a></p>
<?php endif ?>
<?php if ($view === 'settings'): ?>
    <h1 class="d"><?= $title ?></h1>
    <form method="post" action="?p=set" class="sheet nar" novalidate data-check>
      <section><h2>Почта</h2><?= field('email', 'Почта для входа', $_POST ? post('email') : $me['email'], $err, 'type="email" autocomplete="username" autocapitalize="none" spellcheck="false" required', 'На неё придёт ссылка, если забудете пароль', 'Проверьте адрес, например name@gmail.com') ?></section>
      <section><h2>Пароль</h2><?= field('pass', 'Новый пароль', '', $err, 'type="password" autocomplete="new-password" minlength="10"', 'Оставьте пустым, если менять не нужно', 'Нужно не меньше 10 знаков') ?></section>
      <section class="sure"><?= field('now', 'Нынешний пароль', '', $err, 'type="password" autocomplete="current-password" required', 'Чтобы убедиться, что это вы', 'Впишите нынешний пароль') ?>
        <button class="btn btn-p" name="a" value="settings">Сохранить</button></section>
    </form>
    <form method="post" class="ext"><a class="btn btn-s" href="/" target="_blank"><?= icon('site') ?>Открыть сайт</a><button class="btn btn-s" name="a" value="logout"><?= icon('out') ?>Выйти</button></form>
<?php elseif ($view === 'list'): $items = sort_products(array_values(array_filter($all, function ($p) use ($sec) { return $p['sec'] === $sec; }))); ?>
    <div class="hdl">
      <div><h1 class="d"><?= h($title) ?></h1><a class="see" href="<?= $s['path'] ?>" target="_blank">stdparts.kz<?= rtrim($s['path'], '/') ?><?= icon('site') ?></a></div>
<?php if ($items): ?>
      <a class="btn btn-p add" href="?r=<?= $sec ?>&amp;id=new"><?= icon('plus') ?>Добавить товар</a>
<?php endif ?>
    </div>
<?php if (!$items): ?>
    <div class="emp">
      <span class="emp-v"><?= vessel($sec, $sec === 'oil' ? '5W-30' : 'DOT 4') ?></span>
      <h2 class="d">Полка пустая</h2>
      <p>Напишите первый товар одной строкой, поля заполнятся сами. Как только сохраните, раздел откроется на сайте.</p>
      <form class="emp-f"><input type="hidden" name="r" value="<?= $sec ?>"><input type="hidden" name="id" value="new">
        <input name="s" aria-label="Товар одной строкой" placeholder="<?= $sec === 'oil' ? 'Toyota 5W-30 4 л 11 800' : 'Toyota DOT 4 0,5 л 2 900' ?>" autocomplete="off"><button class="btn btn-p">Добавить</button></form>
    </div>
<?php else: ?>
    <div class="kpi" id="flags" role="group" aria-label="Какие товары показать">
      <button type="button" data-f="" aria-pressed="true"><b class="d"></b><span>Всего</span></button>
      <button type="button" data-f="zakaz" aria-pressed="false"><b class="d"></b><span>Под заказ</span></button>
      <button type="button" data-f="cena" aria-pressed="false"><b class="d"></b><span>Без цены</span></button>
      <button type="button" data-f="foto" aria-pressed="false"><b class="d"></b><span>Без фото</span></button>
    </div>
    <div class="tbl">
      <div class="th">
        <label class="cb"><input type="checkbox" id="every"><span class="vh">Выбрать все</span></label>
        <label class="srch"><?= icon('find') ?><span class="vh">Найти товар</span><input type="search" id="q" placeholder="Бренд, вязкость или артикул" autocomplete="off"><kbd aria-hidden="true">/</kbd></label>
      </div>
      <ul class="its">
<?php foreach ($items as $p): $nm = good_name($p); $href = "?r=$sec&amp;id=" . h($p['id']); $miss = missing($p); ?>
        <li class="it<?= $p['id'] === str_in($_GET, 't') ? ' new' : '' ?>" data-q="<?= h(mb_strtolower("$nm {$p['sku']} {$p['spec']}")) ?>"<?= $p['photo'] === '' ? ' data-foto' : '' ?>>
          <label class="cb"><input type="checkbox" name="ids[]" form="many" value="<?= h($p['id']) ?>"><span class="vh">Выбрать: <?= h($nm) ?></span></label>
          <a class="it-a" href="<?= $href ?>"><span class="it-f"><?= picture($p) ?></span>
            <b class="d"><?= h($p['grade']) ?></b>
            <span class="it-n"><span><?= h(trim("{$p['brand']} {$p['line']}") . ', ' . str_replace(' ', "\u{A0}", litres($p['vol']))) ?></span><small><?= h(($p['orig'] ? 'Оригинал' : 'Аналог') . ($p['sku'] !== '' ? ", {$p['sku']}" : '')) ?></small><?php if ($miss): ?><small class="ms">Добавить: <?= h(implode(', ', $miss)) ?></small><?php endif ?></span></a>
          <form method="post" data-quick>
            <input type="hidden" name="a" value="quick"><input type="hidden" name="id" value="<?= h($p['id']) ?>">
            <span class="tg"><input name="price" inputmode="numeric" autocomplete="off" placeholder="По запросу" value="<?= $p['price'] ? number_format($p['price'], 0, '', ' ') : '' ?>" aria-label="Цена: <?= h($nm) ?>"><i>₸</i></span>
            <label class="sws"><input type="checkbox" role="switch" class="sw" name="stock" value="1"<?= $p['stock'] ? ' checked' : '' ?> aria-label="В наличии: <?= h($nm) ?>"><span><?= $p['stock'] ? 'Есть' : 'Под заказ' ?></span></label>
            <span class="it-m bad" role="alert"></span>
          </form>
          <span class="it-e"><a href="?r=<?= $sec ?>&amp;id=new&amp;ot=<?= h($p['id']) ?>" title="Сделать копию" aria-label="Сделать копию: <?= h($nm) ?>"><?= icon('copy') ?></a><a href="<?= $href ?>" title="Изменить" aria-label="Изменить: <?= h($nm) ?>"><?= icon('edit') ?></a></span>
        </li>
<?php endforeach ?>
      </ul>
      <div class="nof" id="nof" hidden><b>Не нашлось</b><p>Проверьте написание или покажите все товары.</p><button type="button" class="btn btn-s" id="all">Показать все</button></div>
    </div>
    <form method="post" action="?r=<?= $sec ?>" id="many" class="many" hidden>
      <input type="hidden" name="pct"><b id="many-n" role="status"></b>
      <span><button name="a" value="many-yes">Есть</button><button name="a" value="many-no">Под заказ</button><button type="button" id="pct-b"><?= icon('pct') ?>Цена</button><button name="a" value="many-del" class="dl"><?= icon('bin') ?><span>Удалить</span></button></span>
      <button type="button" id="many-x" aria-label="Снять выбор"><?= icon('x') ?></button>
    </form>
    <dialog id="pct" aria-labelledby="pct-t"><form method="dialog"><h2 id="pct-t">Изменить цены</h2>
      <div class="f"><label for="pct-i">На сколько процентов</label><span class="tg"><input id="pct-i" type="text" inputmode="text" value="+5" autocomplete="off" aria-describedby="pct-p"><i>%</i></span>
        <div class="chs" data-for="pct-i"><button type="button" class="ch">+3</button><button type="button" class="ch">+5</button><button type="button" class="ch">+10</button><button type="button" class="ch">−5</button><button type="button" class="ch">−10</button></div></div>
      <div id="pct-p" class="pct-p" role="status"></div>
      <div class="acts"><button class="btn btn-p" value="ok">Изменить цены</button><button class="btn btn-s" value="" formnovalidate>Отмена</button></div></form></dialog>
<?php endif;
    // Удалённое можно вернуть и после того, как исчезло сообщение
    $lost = array_values(array_filter(undo_list(), function ($p) use ($all, $sec) { return $p['sec'] === $sec && find_product($all, $p['id']) === null; }));
    if ($lost): ?>
    <form method="post" action="?r=<?= $sec ?>" class="lost"><?= icon('bin') ?><span>Удалено недавно: <?= h(good_name($lost[0])) . (count($lost) > 1 ? ' и ещё ' . (count($lost) - 1) : '') ?></span><button name="a" value="undo">Вернуть</button></form>
<?php endif ?>
<?php else:
    $isNew = $form['id'] === '';
    $photo = $isNew ? '' : ($cur['photo'] ?? '');
    $used = array_keys(array_count_values(array_column($all, 'brand')));
    $vols = array_unique(array_merge($sec === 'oil' ? [1.0, 4.0, 5.0] : [0.5, 1.0], array_column(array_filter($all, function ($p) use ($sec) { return $p['sec'] === $sec; }), 'vol')));
    sort($vols);
    $vols = array_map(function ($v) { return str_replace('.', ',', (string)$v); }, array_slice($vols, 0, 8));
    $names = array_values(array_unique(array_merge($used, BRANDS[$sec])));
    $other = $sec === 'oil' ? 'brake' : 'oil';
?>
    <form method="post" enctype="multipart/form-data" action="?r=<?= $sec ?>" class="ed" id="frm" data-photo="<?= $photo !== '' ? '/foto/' . h($photo) : '' ?>"<?= $isNew && !$err && !isset($_GET['ot']) ? ' data-draft="' . $sec . '"' : '' ?> novalidate data-check>
      <input type="hidden" name="id" value="<?= h($form['id']) ?>"><input type="hidden" name="sec" value="<?= $sec ?>"><input type="hidden" name="drop" value="">
      <header class="eh">
        <a class="bk" href="?r=<?= $sec ?>" aria-label="Назад к списку"><?= icon('back') ?></a>
        <h1 class="d" id="ttl"><?= h($title) ?></h1>
        <div class="sv"><button class="btn btn-p" name="a" value="save">Сохранить</button>
          <button class="btn btn-s" name="a" value="more"><span>Сохранить и <span class="lg">добавить </span>ещё</span></button></div>
      </header>
      <div class="ed-f">
<?php if ($err): ?>
        <p class="fat" role="alert">Не сохранено: проверьте поля, отмеченные красным<?= isset($_FILES['photo']) && $_FILES['photo']['size'] ? '. Фото выберите заново' : '' ?>.</p>
<?php endif ?>
<?php if ($isNew): ?>
        <div class="fast">
          <label for="s">Напишите одной строкой, поля заполнятся сами</label>
          <input id="s" value="<?= h(str_in($_GET, 's')) ?>" placeholder="<?= $sec === 'oil' ? 'Castrol Edge 5W-30 4 л 12 500' : 'TRW DOT 4 0,5 л 2 900' ?>" autocomplete="off" data-brands="<?= h(json_encode($names, JSON_UNESCAPED_UNICODE)) ?>" data-other="<?= $other ?>">
          <p id="s-o" role="status"></p>
        </div>
<?php endif ?>
        <div class="sheet">
        <section class="who">
          <div class="drp" id="drp">
            <span class="drp-i" id="ph"></span>
            <label class="btn btn-s" for="photo"><?= icon('cam') ?><span>Добавить фото</span></label>
            <button type="button" class="txt" id="nophoto" hidden>Убрать</button>
            <input id="photo" name="photo" type="file" accept="image/*" class="vh" aria-describedby="n-photo">
            <?= note('photo', $err) ?>
          </div>
          <div class="who-f">
            <div class="f"><?= field('brand', 'Бренд', $form['brand'], $err, 'maxlength="40" autocomplete="off" list="brands" required data-star', '', 'Впишите бренд') . fills('brand', array_slice($used, 0, 5)) ?></div>
            <datalist id="brands"><?php foreach ($names as $b) echo '<option value="' . h($b) . '">' ?></datalist>
            <div class="two">
              <?= field('line', 'Название', $form['line'], $err, 'maxlength="60" autocomplete="off"', 'Например, Edge') ?>
              <?= field('sku', 'Артикул', $form['sku'], $err, 'maxlength="40" autocomplete="off"', 'По нему тоже ищут') ?>
            </div>
            <fieldset class="f"><legend>Тип</legend><div class="seg2"><?= pick('orig', ['1' => 'Оригинал', '0' => 'Аналог'], $form['orig'] === '1' ? '1' : '0') ?></div></fieldset>
          </div>
        </section>
        <section>
          <fieldset class="f grd" id="grade"><legend><?= $s['gradeName'] . STAR ?></legend><?= pick('grade', array_combine(array_keys($s['grades']), array_keys($s['grades'])), $form['grade']) . note('grade', $err) ?></fieldset>
          <div class="f vol"><?= field('vol', 'Объём, литров', $form['vol'], $err, 'inputmode="decimal" autocomplete="off" pattern="\d{1,4}([.,]\d{1,3})?" required data-star', '', 'Впишите число, например 4 или 0,5') . fills('vol', $vols) ?></div>
        </section>
        <section class="two mid">
          <?= field('price', 'Цена', $form['price'], $err, 'inputmode="numeric" autocomplete="off" placeholder="По запросу" pattern="[\d\s]*"', 'Без цены на сайте будет «По запросу»', 'Только цифры') ?>
          <div class="f"><span class="lb">Наличие</span><label class="sws big"><input type="checkbox" role="switch" class="sw" name="stock" value="1"<?= $form['stock'] === '1' ? ' checked' : '' ?> aria-label="В наличии"><span><?= $form['stock'] === '1' ? 'Есть' : 'Под заказ' ?></span></label></div>
        </section>
        <section>
          <?= field('spec', $sec === 'oil' ? 'Допуски' : 'Стандарт', $form['spec'], $err, 'maxlength="120" autocomplete="off"', $sec === 'oil' ? 'С канистры, например API SP, ILSAC GF-6A' : 'С флакона, например FMVSS 116') ?>
          <div class="bh"><h2>Описание</h2><button type="button" class="btn btn-s" id="wr"><?= icon('pen') ?>Написать за меня</button></div>
          <p class="nt" id="wr-n" role="status">Кнопка составит текст из бренда, вязкости и объёма на двух языках. Поправьте, как вам нравится.</p>
          <div class="two">
            <?= field('about', 'На русском', $form['about'], $err, 'rows="6" maxlength="1500"') ?>
            <?= field('about_kk', 'На казахском', $form['about_kk'], $err, 'rows="6" maxlength="1500" lang="kk"', 'Если пусто, на казахской странице будет русское') ?>
          </div>
        </section>
        </div>
<?php if (!$isNew): ?>
        <div class="ed-x"><a class="txt" href="<?= h(sec_url($sec, $form['id'])) ?>" target="_blank"><?= icon('site') ?>Открыть на сайте</a><a class="txt" href="?r=<?= $sec ?>&amp;id=new&amp;ot=<?= h($form['id']) ?>"><?= icon('copy') ?>Сделать копию</a><button class="txt red" name="a" value="delete" formnovalidate><?= icon('bin') ?>Удалить товар</button></div>
<?php endif ?>
      </div>
      <aside class="ed-p">
        <div class="pv" id="pv" inert></div>
        <div class="chk"><h2 id="chk-t">Карточка заполнена</h2>
          <ul id="chk"><li><button type="button" data-go="photo">Фото</button></li><li><button type="button" data-go="price">Цена</button></li><li><button type="button" data-go="spec"><?= $sec === 'oil' ? 'Допуски' : 'Стандарт' ?></button></li><li><button type="button" data-go="about">Описание</button></li><li><button type="button" data-go="about_kk">Текст на казахском</button></li></ul>
          <details><summary>Как снять красиво</summary><p>Канистра целиком, спереди, при дневном свете. На айфоне откройте снимок, задержите палец на канистре, нажмите «Поделиться» и сохраните: фон исчезнет, а здесь станет белым. Пустые поля срежутся сами.</p></details>
        </div>
      </aside>
    </form>
<?php endif ?>
  </main>
</div>
<?php endif ?>
<div class="toast" id="toast" role="status"<?= $toast ? ' data-on' : '' ?>><span><?= h($toast) ?></span><?php if ($good !== null && $view === 'list'): ?> <a href="<?= h(sec_url($all[$good]['sec'], $all[$good]['id'])) ?>" target="_blank">Открыть</a><?php elseif ($inside && ($m === 'del' || $m === 'many') && undo_list()): ?><form method="post" action="?r=<?= $sec ?>"><button name="a" value="undo">Вернуть</button></form><?php endif ?></div>
<script src="/assets/razbor.js?v=1"></script>
<script src="/assets/admin.js?v=2"></script>
</body>
</html>
