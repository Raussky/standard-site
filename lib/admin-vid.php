<?php
// Страницы админки. $view и данные готовит admin/index.php

const ICONS = [
    'back' => 'M15 5l-7 7 7 7', 'plus' => 'M12 5v14M5 12h14', 'find' => 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM20 20l-4-4',
    'cam' => 'M4 8h3l2-3h6l2 3h3v11H4zM12 10a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7z', 'out' => 'M14 5h5v14h-5M10 8l-4 4 4 4M6 12h9',
    'site' => 'M14 5h5v5M19 5l-8 8M10 6H5v13h13v-5', 'set' => 'M4 7h9M17 7h3M4 17h3M11 17h9M15 4.5v5M9 14.5v5', 'bin' => 'M5 7h14M10 7V4h4v3M7 7l1 13h8l1-13',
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
$titles = ['setup' => 'Создайте вход', 'closed' => 'Вход ещё не создан', 'login' => 'Вход', 'forgot' => 'Забыли пароль?', 'sent' => 'Проверьте почту',
    'expired' => 'Ссылка не работает', 'reset' => 'Новый пароль', 'settings' => 'Настройки входа', 'list' => 'Товары'];
$title = $view === 'edit' ? ($form['id'] !== '' ? trim("{$form['brand']} {$form['line']}") . " {$form['grade']}, {$form['vol']} л" : ($sec === 'oil' ? 'Новое масло' : 'Новая жидкость')) : ($titles[$view] ?? 'Админка');
$m = str_in($_GET, 'm');
$good = $m === 'ok' ? find_product($all, str_in($_GET, 't')) : null;
$toast = $err ? '' : ([
    'ok' => $view === 'edit' ? 'Сохранено. Ниже копия: поменяйте объём и цену' : 'Сохранено, на сайте уже видно', 'del' => 'Товар удалён', 'pass' => 'Новый пароль сохранён', 'set' => 'Настройки сохранены',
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
<link rel="stylesheet" href="/assets/admin.css?v=2">
</head>
<body>
<?php if (!$inside): ?>
<div class="page gate">
  <div class="gate-l">
    <span class="logo d">Standard<i aria-hidden="true"></i></span>
    <div>
      <p class="gate-t d">Склад под рукой</p>
      <p class="gate-s">Цены, наличие и фото масел и жидкостей на stdparts.kz.</p>
    </div>
    <div class="shelf" aria-hidden="true"><?= vessel('oil', '5W-30'), vessel('oil', '0W-20', false), vessel('brake', 'DOT 4'), vessel('oil', '5W-40') ?></div>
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
<div class="page light ad">
  <a class="skip" href="#main">К содержанию</a>
  <header class="top"><div class="wrap">
<?php if ($view === 'list'): ?>
    <span class="logo d">Standard<i aria-hidden="true"></i></span>
<?php else: ?>
    <a class="bk" href="?r=<?= $sec ?>"><?= icon('back') ?>Товары</a>
<?php endif ?>
    <nav class="lks" aria-label="Админка">
      <a href="<?= $s['path'] ?>" target="_blank"><?= icon('site') ?><span>Сайт</span></a>
      <a href="?p=set"<?= $view === 'settings' ? ' aria-current="page"' : '' ?>><?= icon('set') ?><span>Настройки</span></a>
      <form method="post"><button name="a" value="logout"><?= icon('out') ?><span>Выйти</span></button></form>
    </nav>
  </div></header>
  <main class="wrap main" id="main">
<?php if ($fatal): ?>
    <p class="fat" role="alert"><?= h($fatal) ?></p>
<?php endif ?>
<?php if ($me['email'] === '' && $view !== 'settings'): ?>
    <p class="fat inf">Почта не указана, и забытый пароль будет не восстановить. <a href="?p=set">Указать почту</a></p>
<?php endif ?>
<?php if ($view === 'settings'): ?>
    <h1 class="d"><?= $title ?></h1>
    <form method="post" action="?p=set" class="box nar" novalidate data-check>
      <?= field('email', 'Почта для входа', $_POST ? post('email') : $me['email'], $err, 'type="email" autocomplete="username" autocapitalize="none" spellcheck="false" required', 'На неё придёт ссылка, если забудете пароль', 'Проверьте адрес, например name@gmail.com') ?>
      <?= field('pass', 'Новый пароль', '', $err, 'type="password" autocomplete="new-password" minlength="10"', 'Оставьте пустым, если менять не нужно', 'Нужно не меньше 10 знаков') ?>
      <?= field('now', 'Нынешний пароль', '', $err, 'type="password" autocomplete="current-password" required', 'Чтобы убедиться, что это вы', 'Впишите нынешний пароль') ?>
      <button class="btn btn-p" name="a" value="settings">Сохранить</button>
    </form>
<?php elseif ($view === 'list'): $items = sort_products(array_values(array_filter($all, function ($p) use ($sec) { return $p['sec'] === $sec; }))); ?>
    <div class="hdl">
      <h1 class="d"><?= $title ?></h1>
      <a class="btn btn-p add" href="?r=<?= $sec ?>&amp;id=new"><?= icon('plus') ?>Добавить товар</a>
    </div>
    <nav class="tabs" aria-label="Раздел">
<?php foreach (SECTIONS as $k => $d): $n = count(array_filter($all, function ($p) use ($k) { return $p['sec'] === $k; })); ?>
      <a href="?r=<?= $k ?>"<?= $k === $sec ? ' aria-current="page"' : '' ?>><?= h($d['name']) ?> <b><?= $n ?></b></a>
<?php endforeach ?>
    </nav>
<?php if (!$items): ?>
    <div class="emp">
      <span class="emp-v"><?= vessel($sec, $sec === 'oil' ? '5W-30' : 'DOT 4') ?></span>
      <h2 class="d">Полка пустая</h2>
      <p>Добавьте первый товар, и раздел сразу откроется на сайте. Хватит бренда, объёма и цены, фото можно позже.</p>
      <a class="btn btn-p" href="?r=<?= $sec ?>&amp;id=new"><?= icon('plus') ?>Добавить товар</a>
    </div>
<?php else: ?>
    <div class="tls">
      <label class="srch"><?= icon('find') ?><span class="vh">Найти товар</span><input type="search" id="q" placeholder="Бренд, вязкость или артикул" autocomplete="off"></label>
      <div class="chs" id="flags" role="group" aria-label="Показать">
        <button type="button" class="ch" data-f="" aria-pressed="true">Все <b></b></button>
        <button type="button" class="ch" data-f="zakaz" aria-pressed="false">Нет в наличии <b></b></button>
        <button type="button" class="ch" data-f="cena" aria-pressed="false">Без цены <b></b></button>
        <button type="button" class="ch" data-f="foto" aria-pressed="false">Без фото <b></b></button>
      </div>
    </div>
    <ul class="its">
<?php foreach ($items as $p): $nm = good_name($p); $href = "?r=$sec&amp;id=" . h($p['id']); ?>
      <li class="it" data-q="<?= h(mb_strtolower("$nm {$p['sku']} {$p['spec']}")) ?>"<?= $p['photo'] === '' ? ' data-foto' : '' ?>>
        <a class="it-a" href="<?= $href ?>"><span class="it-f"><?= picture($p) ?></span>
          <span class="it-n"><b class="d"><?= h($p['grade']) ?></b><span><?= h(trim("{$p['brand']} {$p['line']}") . ', ' . litres($p['vol'])) ?></span><small><?= h(($p['orig'] ? 'Оригинал' : 'Аналог') . ($p['sku'] !== '' ? ", {$p['sku']}" : '')) ?></small></span></a>
        <form method="post" data-quick>
          <input type="hidden" name="a" value="quick"><input type="hidden" name="id" value="<?= h($p['id']) ?>">
          <span class="tg"><input name="price" inputmode="numeric" autocomplete="off" placeholder="По запросу" value="<?= $p['price'] ? number_format($p['price'], 0, '', ' ') : '' ?>" aria-label="Цена: <?= h($nm) ?>"><i>₸</i></span>
          <label class="sws"><input type="checkbox" role="switch" class="sw" name="stock" value="1"<?= $p['stock'] ? ' checked' : '' ?> aria-label="В наличии: <?= h($nm) ?>"><span><?= $p['stock'] ? 'Есть' : 'Под заказ' ?></span></label>
          <span class="it-m bad" role="alert"></span>
        </form>
        <a class="btn btn-s it-e" href="<?= $href ?>" aria-label="Изменить: <?= h($nm) ?>">Изменить</a>
      </li>
<?php endforeach ?>
    </ul>
    <div class="emp" id="nof" hidden><h2 class="d">Не нашлось</h2><p>Проверьте написание или покажите все товары.</p><button type="button" class="btn btn-s" id="all">Показать все</button></div>
<?php endif ?>
<?php else:
    $photo = $form['id'] === '' ? '' : ($cur['photo'] ?? '');
    $brands = array_slice(array_keys(array_count_values(array_column($all, 'brand'))), 0, 8);
    $vols = array_unique(array_merge($sec === 'oil' ? [1.0, 4.0, 5.0] : [0.5, 1.0], array_column(array_filter($all, function ($p) use ($sec) { return $p['sec'] === $sec; }), 'vol')));
    sort($vols);
    $vols = array_map(function ($v) { return str_replace('.', ',', (string)$v); }, array_slice($vols, 0, 8));
?>
    <h1 class="d" id="ttl"><?= h($title) ?></h1>
    <form method="post" enctype="multipart/form-data" action="?r=<?= $sec ?>" class="ed" id="frm" data-photo="<?= $photo !== '' ? '/foto/' . h($photo) : '' ?>" novalidate data-check>
      <input type="hidden" name="id" value="<?= h($form['id']) ?>"><input type="hidden" name="sec" value="<?= $sec ?>"><input type="hidden" name="drop" value="">
      <div class="ed-f">
<?php if ($err): ?>
        <p class="fat" role="alert">Не сохранено: проверьте поля, отмеченные красным<?= isset($_FILES['photo']) && $_FILES['photo']['size'] ? '. Фото выберите заново' : '' ?>.</p>
<?php endif ?>
        <section class="box">
          <div class="bh"><h2>Что это</h2><span class="nt"><?= STAR ?> обязательно</span></div>
          <div class="f"><?= field('brand', 'Бренд', $form['brand'], $err, 'maxlength="40" autocomplete="off" required data-star', '', 'Впишите бренд') . fills('brand', $brands) ?></div>
          <div class="two">
            <?= field('line', 'Название', $form['line'], $err, 'maxlength="60" autocomplete="off"', 'Например, Edge. Можно пропустить') ?>
            <?= field('sku', 'Артикул', $form['sku'], $err, 'maxlength="40" autocomplete="off"', 'По нему тоже ищут') ?>
          </div>
          <fieldset class="f" id="grade"><legend><?= $s['gradeName'] . STAR ?></legend><?= pick('grade', array_combine(array_keys($s['grades']), array_keys($s['grades'])), $form['grade']) . note('grade', $err) ?></fieldset>
          <div class="f"><?= field('vol', 'Объём, литров', $form['vol'], $err, 'inputmode="decimal" autocomplete="off" pattern="\d{1,4}([.,]\d{1,3})?" class="sm" required data-star', '', 'Впишите число, например 4 или 0,5') . fills('vol', $vols) ?></div>
          <fieldset class="f"><legend>Тип</legend><?= pick('orig', ['1' => 'Оригинал', '0' => 'Аналог'], $form['orig'] === '1' ? '1' : '0') ?></fieldset>
        </section>
        <section class="box">
          <h2>Цена и наличие</h2>
          <div class="two mid">
            <?= field('price', 'Цена', $form['price'], $err, 'inputmode="numeric" autocomplete="off" placeholder="По запросу" pattern="[\d\s]*"', 'Пустая цена покажется как «По запросу»', 'Только цифры') ?>
            <label class="sws big"><input type="checkbox" role="switch" class="sw" name="stock" value="1"<?= $form['stock'] === '1' ? ' checked' : '' ?>><span>В наличии</span></label>
          </div>
        </section>
        <section class="box">
          <h2>Фото</h2>
          <div class="drp" id="drp">
            <span class="drp-i" id="ph"></span>
            <span class="drp-t"><label class="btn btn-s" for="photo"><?= icon('cam') ?><span>Выбрать фото</span></label>
              <button type="button" class="txt" id="nophoto" hidden>Убрать</button>
              <span class="nt" id="pht"><span class="drag">Или перетащите сюда. </span>Без фото останется рисунок.</span></span>
            <input id="photo" name="photo" type="file" accept="image/*" class="vh" aria-describedby="n-photo">
          </div>
          <?= note('photo', $err) ?>
          <details><summary>Как снять, чтобы было красиво</summary><p>Канистра целиком, спереди, при дневном свете. На айфоне откройте снимок, задержите палец на канистре, нажмите «Поделиться» и сохраните: фон исчезнет, а здесь станет белым. Пустые поля срежутся сами.</p></details>
        </section>
        <section class="box">
          <h2>Описание</h2>
          <?= field('spec', $sec === 'oil' ? 'Допуски' : 'Стандарт', $form['spec'], $err, 'maxlength="120" autocomplete="off"', $sec === 'oil' ? 'С канистры, например API SP, ILSAC GF-6A' : 'С флакона, например FMVSS 116') ?>
          <?= field('about', 'Своими словами', $form['about'], $err, 'rows="4" maxlength="1500"', 'Для каких моторов и чем отличается. Одного-двух предложений хватит') ?>
          <details<?= $form['about_kk'] !== '' ? ' open' : '' ?>><summary>Описание на казахском</summary><?= field('about_kk', 'Қазақша сипаттама', $form['about_kk'], $err, 'rows="4" maxlength="1500"', 'Если пусто, на казахской странице будет русское') ?></details>
        </section>
      </div>
      <aside class="ed-p"><h2>Так увидит покупатель</h2><div class="pv" id="pv" inert></div></aside>
      <div class="sv"><div class="wrap">
        <button class="btn btn-p" name="a" value="save">Сохранить</button>
        <button class="btn btn-s" name="a" value="more"><span class="lg">Сохранить и добавить похожий</span><span class="shrt">Сохранить и ещё</span></button>
<?php if ($form['id'] !== ''): ?>
        <button type="button" class="txt red" id="del"><?= icon('bin') ?><span>Удалить</span></button>
<?php endif ?>
      </div></div>
<?php if ($form['id'] !== ''): ?>
      <dialog id="dlg" aria-labelledby="dlg-t"><h2 class="d" id="dlg-t">Удалить товар?</h2><p><?= h($title) ?> исчезнет с сайта вместе с фото. Вернуть не получится. Если товар просто закончился, выключите «В наличии».</p>
        <div class="cta"><button class="btn btn-p" name="a" value="delete" formnovalidate>Удалить товар</button><button type="button" class="btn btn-s" id="keep">Оставить</button></div></dialog>
<?php endif ?>
    </form>
<?php endif ?>
  </main>
</div>
<?php endif ?>
<div class="toast" id="toast" role="status"<?= $toast ? ' data-on' : '' ?>><span><?= h($toast) ?></span><?php if ($good !== null && $view === 'list'): ?> <a href="<?= h(sec_url($all[$good]['sec'], $all[$good]['id'])) ?>" target="_blank">Открыть</a><?php endif ?></div>
<script src="/assets/admin.js?v=1"></script>
</body>
</html>
