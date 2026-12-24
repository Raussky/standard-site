<?php
// Админка каталога «Масла и жидкости»: вход, список с быстрой правкой, карточка товара с фото
require dirname(__DIR__) . '/lib/tovary.php';

header('X-Robots-Tag: noindex');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');

const COOKIE = 'std_admin';
const DAYS = 30;

// Секреты лежат в .php с exit в начале: даже если открыть файл в браузере, он ничего не покажет
const GUARD = "<?php exit; ?>\n";
function secret(string $name): string
{
    $f = DATA . "/$name.php";
    return is_file($f) ? trim(substr((string)file_get_contents($f), strlen(GUARD))) : '';
}
function put_secret(string $name, string $value): void
{
    if (!is_dir(DATA) && !mkdir(DATA, 0755, true)) throw new RuntimeException('Не удалось создать папку data');
    if (!file_put_contents(DATA . "/$name.php", GUARD . $value . "\n")) throw new RuntimeException('Не удалось записать в папку data');
    chmod(DATA . "/$name.php", 0600);
}
// Вход держится на подписанной куке: сессии на хостинге живут минуты, и форма терялась бы
function sign(string $exp, string $hash): string
{
    return $exp . '.' . hash_hmac('sha256', $exp, $hash);
}
function logged_in(string $hash): bool
{
    $c = is_string($_COOKIE[COOKIE] ?? null) ? $_COOKIE[COOKIE] : '';
    $exp = explode('.', $c)[0];
    return $hash !== '' && ctype_digit($exp) && (int)$exp > time() && hash_equals(sign($exp, $hash), $c);
}
function set_login(string $value, int $exp): void
{
    setcookie(COOKIE, $value, ['expires' => $exp, 'path' => '/admin/', 'secure' => ($_SERVER['HTTPS'] ?? '') === 'on', 'httponly' => true, 'samesite' => 'Lax']);
}
function go(string $query): void
{
    header('Location: /admin/' . ($query ? "?$query" : ''), true, 303);
    exit;
}
function json(array $a, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($a, JSON_UNESCAPED_UNICODE);
    exit;
}
function save_photo(array $f): string
{
    if ($f['error'] !== UPLOAD_ERR_OK) throw new DomainException('Фото не загрузилось, попробуйте файл поменьше');
    $i = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$i[2] ?? 0] ?? '';
    if (!$ext) throw new DomainException('Нужна картинка JPG, PNG или WebP');
    if (!is_dir(FOTO) && !mkdir(FOTO, 0755, true)) throw new RuntimeException('Не удалось создать папку foto');
    $name = bin2hex(random_bytes(8)) . ".$ext";
    if (!move_uploaded_file($f['tmp_name'], FOTO . "/$name")) throw new RuntimeException('Не удалось сохранить фото в папку foto');
    return $name;
}
function post(string $k): string
{
    return is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
}
function drop_photo(string $name): void
{
    if ($name !== '') @unlink(FOTO . '/' . basename($name));
}

$sec = isset(SECTIONS[$_GET['r'] ?? '']) ? $_GET['r'] : 'oil';
$err = [];
$fatal = '';
$form = null;
$hash = '';
$auth = false;
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$a = post('a');

try {
    // Чужой сайт не должен отправлять формы от имени админа
    if ($isPost && isset($_SERVER['HTTP_ORIGIN']) && parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST) !== explode(':', $_SERVER['HTTP_HOST'])[0]) {
        http_response_code(403);
        exit('Запрос с другого сайта');
    }
    $hash = secret('parol');
    if ($hash === '' && secret('kod') === '') put_secret('kod', bin2hex(random_bytes(6)));
    $auth = logged_in($hash);

    if ($isPost && !$auth) {
        if ($a === 'quick' || $a === 'preview') json(['error' => 'Вход устарел. Обновите страницу и войдите снова.'], 401);
        if ($hash === '' && $a === 'setup') {
            if (!hash_equals(secret('kod'), trim(post('kod')))) {
                sleep(1);
                $err['kod'] = 'Код не подошёл';
            } elseif (mb_strlen(post('pass')) < 10) {
                $err['pass'] = 'Нужно не меньше 10 знаков';
            } else {
                $hash = password_hash(post('pass'), PASSWORD_DEFAULT);
                put_secret('parol', $hash);
                unlink(DATA . '/kod.php');
                $a = 'login';
            }
        }
        if ($hash !== '' && $a === 'login') {
            if (password_verify(post('pass'), $hash)) {
                $exp = time() + DAYS * 86400;
                set_login(sign((string)$exp, $hash), $exp);
                go('');
            }
            sleep(1);
            $err['pass'] = 'Пароль не подошёл';
        }
    } elseif ($isPost) {
        $id = post('id');
        if (!$_POST) {
            $err['photo'] = 'Файл слишком большой, выберите фото поменьше';
        } elseif ($a === 'logout') {
            set_login('', 1);
            go('');
        } elseif ($a === 'preview') {
            [$p] = check_product($_POST);
            exit(card($p));
        } elseif ($a === 'quick') {
            $price = parse_price(post('price'));
            if ($price === false) json(['error' => 'Цена только цифрами'], 422);
            $found = false;
            change_products(function ($list) use ($id, $price, &$found) {
                $i = find_product($list, $id);
                $found = $i !== null;
                if ($found) $list[$i] = ['price' => $price, 'stock' => post('stock') === '1'] + $list[$i];
                return $list;
            });
            json($found ? ['ok' => 1] : ['error' => 'Этот товар уже удалён'], $found ? 200 : 404);
        } elseif ($a === 'delete') {
            $photo = '';
            change_products(function ($list) use ($id, &$photo) {
                $i = find_product($list, $id);
                if ($i !== null) $photo = $list[$i]['photo'];
                unset($list[$i ?? -1]);
                return $list;
            });
            drop_photo($photo);
            go("r=$sec&m=del");
        } elseif ($a === 'save') {
            [$p, $err] = check_product($_POST);
            $photo = '';
            if (!$err && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                try {
                    $photo = save_photo($_FILES['photo']);
                } catch (DomainException $e) {
                    $err['photo'] = $e->getMessage();
                }
            }
            if (!$err) {
                $old = '';
                $new = $photo !== '' || post('drop') === '1' ? $photo : null;
                change_products(function ($list) use ($id, $p, $new, &$old) {
                    $i = find_product($list, $id);
                    if ($new !== null && $i !== null) $old = $list[$i]['photo'];
                    return put_product($list, $id, $p, $new);
                });
                drop_photo($old);
                go("r={$p['sec']}&m=ok");
            }
            // Показываем форму с тем, что ввели
            $form = ['id' => $id, 'photo' => ''] + array_map('strval', array_filter($_POST, 'is_string')) + ['orig' => '', 'stock' => ''];
            $sec = $p['sec'];
        }
    }
    $all = $auth ? products() : [];
} catch (RuntimeException $e) {
    if ($a === 'quick' || $a === 'preview') json(['error' => $e->getMessage()], 500);
    http_response_code(500);
    $fatal = $e->getMessage();
    $all = [];
}

$s = SECTIONS[$sec];
$items = sort_products(array_values(array_filter($all, function ($p) use ($sec) { return $p['sec'] === $sec; })));
$cur = null;
foreach ($items as $p) {
    if ($p['id'] === ($_GET['id'] ?? $form['id'] ?? '')) $cur = $p;
}
$editing = $form || $cur || ($_GET['id'] ?? '') === 'new';
if (!$form) {
    $form = $cur
        ? ['vol' => str_replace('.', ',', (string)(float)$cur['vol']), 'price' => (string)$cur['price'], 'orig' => $cur['orig'] ? '1' : '', 'stock' => $cur['stock'] ? '1' : ''] + $cur
        : ['id' => '', 'sec' => $sec, 'grade' => $sec === 'oil' ? '5W-30' : 'DOT 4', 'brand' => '', 'line' => '', 'sku' => '', 'about_kk' => '', 'vol' => $sec === 'oil' ? '4' : '0,5', 'orig' => '1', 'spec' => '', 'about' => '', 'price' => '', 'stock' => '1', 'photo' => ''];
}
$photo = $cur['photo'] ?? '';
$brands = array_unique(array_column($all, 'brand'));
function fail(array $err, string $k): string
{
    return isset($err[$k]) ? '<span class="bad" id="e-' . $k . '">' . h($err[$k]) . '</span>' : '';
}
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Админка | Standard</title>
<meta name="robots" content="noindex">
<link rel="icon" type="image/png" href="/assets/icon.png">
<link rel="stylesheet" href="/assets/site.css?v=6">
<style>
body{background:#F2F3F0}
.ad{font-size:16px;line-height:1.5;min-height:100vh}
.ad .top{background:var(--surface);border-bottom:1px solid var(--line)}
.ad .top .wrap{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0 24px;min-height:64px}
.ad .logo{font-size:30px}
.lks{display:flex;align-items:center;gap:20px;font-size:15px;font-weight:500}
.lks a{display:inline-flex;align-items:center;min-height:44px}
.txt{min-height:44px;padding:0;border:0;background:none;color:inherit;font:500 15px/1.2 'Fira Sans',system-ui,sans-serif;text-decoration:underline;text-underline-offset:4px;cursor:pointer}
.ad .red{color:#C4281A}
.main{padding-top:clamp(18px,2.6vw,32px);padding-bottom:48px}
.hdl{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px 24px;margin-bottom:20px}
.hdl h1{margin:0;font-size:clamp(32px,4.2vw,52px)}
.hdl .btn{min-height:48px}
.cols{display:flex;align-items:flex-start;gap:24px}
.lst{flex:1 1 0;min-width:0}
.tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px}
.tabs a{display:inline-flex;align-items:center;min-height:46px;padding:0 16px;border:1px solid #8A9199;border-radius:6px;background:var(--surface);font-weight:500;text-decoration:none}
.tabs a[aria-current]{background:var(--ink);border-color:var(--ink);color:#fff}
.its{list-style:none;margin:0;padding:0;border:1px solid var(--line);border-radius:10px;background:var(--surface);overflow:hidden}
.its li{display:grid;grid-template-columns:minmax(0,1fr) auto auto auto;align-items:center;gap:8px 22px;padding:12px 16px;border-bottom:1px solid var(--line)}
.its li:last-child{border:0}
.its li.on{background:#F2F3F0}
.its form{display:contents}
.it-n{display:flex;flex-direction:column;gap:3px;min-width:0}
.it-n b{font-size:26px}
.it-n span{font-size:14px;line-height:1.3;color:var(--muted);overflow-wrap:anywhere}
.it-p{display:inline-flex;align-items:center;gap:10px;font-size:14px;white-space:nowrap;color:var(--muted)}
.ad .its li .it-p input{width:122px;height:44px}
.it-s{display:inline-flex;align-items:center;gap:10px;min-width:142px;min-height:44px;font-size:14px;cursor:pointer}
.it-m{grid-column:1/-1;font-size:14px;color:#1F7A4D}
.it-m:empty{display:none}
.it-m.bad,.bad{font-size:14px;line-height:1.35;color:#C4281A}
.sw{appearance:none;-webkit-appearance:none;flex:none;width:52px;height:30px;margin:0;border-radius:15px;background:#7A838C;position:relative;cursor:pointer;transition:background .2s}
.sw::after{content:"";position:absolute;left:3px;top:3px;width:24px;height:24px;border-radius:50%;background:#fff;transition:transform .2s}
.sw:checked{background:#1F7A4D}
.sw:checked::after{transform:translateX(22px)}
.box{border:1px solid var(--line);border-radius:10px;background:var(--surface);padding:clamp(16px,2vw,24px);display:flex;flex-direction:column;gap:16px}
.frm{flex:0 0 372px;min-width:0}
.box > h2{margin:0;font-size:34px}
.pv{background:#121518;border-radius:8px;padding:16px;display:flex;justify-content:center}
.pv .good{width:230px;--paper:#121518;--label:#F5F5F1}
.f{display:flex;flex-direction:column;gap:6px;min-width:0;margin:0;padding:0;border:0}
.f > label,.f > legend{padding:0;font-size:14px;font-weight:500;color:var(--muted)}
.f legend{margin-bottom:6px}
.two{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.ad input:not([type=checkbox]):not([type=radio]),.ad select,.ad textarea{width:100%;height:46px;padding:0 12px;border:1px solid #8A9199;border-radius:6px;background:#fff;color:var(--ink);font:500 16px/1.3 'Fira Sans',system-ui,sans-serif}
.ad textarea{height:auto;padding:10px 12px;font-weight:400;resize:vertical}
.ad input[type=file]{height:auto;padding:12px;border-style:dashed;font-size:15px;font-weight:400}
.ad [aria-invalid=true]{border-color:#C4281A;border-width:2px}
.hintt{font-size:14px;line-height:1.4;color:var(--muted)}
.pk{display:flex;gap:18px}
.pk label{display:inline-flex;align-items:center;gap:8px;min-height:44px;cursor:pointer}
.pk input{width:20px;height:20px;margin:0;accent-color:var(--ink)}
.act{display:flex;flex-wrap:wrap;gap:10px}
.act .btn{min-height:50px}
.act .btn-p{flex:1 1 160px}
.ok{padding:12px 16px;margin:0 0 16px!important;border-radius:8px;background:#DDEFE4;color:#14532F;font-weight:500}
.fat{padding:14px 16px;margin:0 0 16px!important;border-radius:8px;background:#FBE3DF;color:#8E1B0E}
.log{max-width:420px;margin:clamp(24px,8vw,96px) auto 0}
.back{display:none}
@media (max-width:980px){
  .cols{display:block}
  .ed .lst,.ed .hdl,.cols:not(.ed) .frm{display:none}
  .back{display:inline-flex;align-items:center;min-height:44px;font-weight:500}
}
@media (max-width:640px){
  .its{border:0;background:none;display:flex;flex-direction:column;gap:10px;border-radius:0}
  .its li,.its li:last-child{grid-template-columns:minmax(0,1fr) auto;padding:14px 16px;border:1px solid var(--line);border-radius:10px;background:var(--surface)}
  .its .it-s{grid-column:2;grid-row:1;min-width:0;flex-direction:row-reverse}
  .it-n b{font-size:32px}
  .tabs a{flex:1 1 0;justify-content:center;padding:0 8px;text-align:center;line-height:1.2}
}
</style>
</head>
<body>
<div class="page light ad">
  <header class="top"><div class="wrap">
    <span class="logo d">Standard<i aria-hidden="true"></i></span>
<?php if ($auth): ?>
    <div class="lks"><a href="<?= $s['path'] ?>" target="_blank">Открыть каталог</a><form method="post"><button class="txt" name="a" value="logout">Выйти</button></form></div>
<?php endif ?>
  </div></header>
  <main class="wrap main">
<?php if ($fatal): ?>
    <p class="fat" role="alert"><?= h($fatal) ?>. Товары не изменены.</p>
<?php endif ?>
<?php if (!$auth && !$fatal): ?>
    <form method="post" class="box log">
      <h1 class="d" style="margin:0;font-size:40px"><?= $hash === '' ? 'Первый вход' : 'Вход' ?></h1>
<?php if ($hash === ''): ?>
      <p>Код лежит на сервере в файле <b>data/kod.php</b>. Откройте его в Plesk: «Файлы», папка httpdocs, папка data.</p>
      <div class="f"><label for="kod">Код из файла</label><input id="kod" name="kod" autocomplete="off" required value="<?= h(post('kod')) ?>"><?= fail($err, 'kod') ?></div>
<?php endif ?>
      <div class="f"><label for="pass"><?= $hash === '' ? 'Придумайте пароль, не меньше 10 знаков' : 'Пароль' ?></label><input id="pass" name="pass" type="password" required autocomplete="<?= $hash === '' ? 'new-password' : 'current-password' ?>"><?= fail($err, 'pass') ?></div>
      <button class="btn btn-p" name="a" value="<?= $hash === '' ? 'setup' : 'login' ?>">Войти</button>
    </form>
<?php elseif ($auth): ?>
<?php if (!$err && isset($_GET['m'])): ?>
    <p class="ok" role="status"><?= $_GET['m'] === 'del' ? 'Товар удалён' : 'Сохранено, на сайте уже видно' ?></p>
<?php endif ?>
    <div class="cols<?= $editing ? ' ed' : '' ?>">
      <div class="lst">
        <div class="hdl"><h1 class="d">Масла и жидкости</h1><a class="btn btn-p" href="?r=<?= $sec ?>&amp;id=new">Добавить товар</a></div>
        <nav class="tabs" aria-label="Раздел">
<?php foreach (SECTIONS as $k => $d): $n = count(array_filter($all, function ($p) use ($k) { return $p['sec'] === $k; })); ?>
          <a href="?r=<?= $k ?>"<?= $k === $sec ? ' aria-current="page"' : '' ?>><?= h($d['name']) ?>, <?= $n ?></a>
<?php endforeach ?>
        </nav>
<?php if (!$items): ?>
        <div class="box"><p>Здесь пока пусто. Добавьте первый товар, и раздел сразу появится на сайте.</p></div>
<?php else: ?>
        <ul class="its">
<?php foreach ($items as $p): $nm = good_name($p); ?>
          <li<?= $cur && $cur['id'] === $p['id'] ? ' class="on"' : '' ?>><form method="post" data-quick>
            <input type="hidden" name="a" value="quick"><input type="hidden" name="id" value="<?= h($p['id']) ?>">
            <span class="it-n"><b class="d"><?= h($p['grade']) ?></b><span><?= h(trim("{$p['brand']} {$p['line']}") . ', ' . litres($p['vol']) . ', ' . ($p['orig'] ? 'оригинал' : 'аналог')) ?></span></span>
            <label class="it-p">Цена, ₸<input name="price" inputmode="numeric" placeholder="По запросу" value="<?= h($p['price']) ?>" aria-label="Цена: <?= h($nm) ?>"></label>
            <label class="it-s"><input type="checkbox" role="switch" class="sw" name="stock" value="1"<?= $p['stock'] ? ' checked' : '' ?> aria-label="В наличии: <?= h($nm) ?>"><span><?= $p['stock'] ? 'Есть' : 'Под заказ' ?></span></label>
            <a class="txt red" style="display:inline-flex;align-items:center" href="?r=<?= $sec ?>&amp;id=<?= h($p['id']) ?>" aria-label="Изменить: <?= h($nm) ?>">Изменить</a>
            <span class="it-m" role="status"></span>
          </form></li>
<?php endforeach ?>
        </ul>
<?php endif ?>
      </div>

      <form method="post" enctype="multipart/form-data" action="?r=<?= $sec ?>" class="box frm" id="frm" data-photo="<?= $photo ? '/foto/' . h($photo) : '' ?>">
        <a class="back" href="?r=<?= $sec ?>">← К списку</a>
        <h2 class="d"><?= $form['id'] !== '' ? 'Карточка товара' : 'Новый товар' ?></h2>
        <div class="pv" id="pv" inert></div>
        <input type="hidden" name="id" value="<?= h($form['id']) ?>"><input type="hidden" name="sec" value="<?= $sec ?>"><input type="hidden" name="drop" value="">
        <div class="two">
          <div class="f"><label for="grade"><?= $s['gradeName'] ?></label><select id="grade" name="grade"><?php foreach ($s['grades'] as $g => $_): ?><option<?= $form['grade'] === (string)$g ? ' selected' : '' ?>><?= $g ?></option><?php endforeach ?></select><?= fail($err, 'grade') ?></div>
          <div class="f"><label for="vol">Объём, л</label><input id="vol" name="vol" inputmode="decimal" required value="<?= h($form['vol']) ?>"<?= isset($err['vol']) ? ' aria-invalid="true" aria-describedby="e-vol"' : '' ?>><?= fail($err, 'vol') ?></div>
          <div class="f"><label for="brand">Бренд</label><input id="brand" name="brand" list="brands" maxlength="40" required value="<?= h($form['brand']) ?>"<?= isset($err['brand']) ? ' aria-invalid="true" aria-describedby="e-brand"' : '' ?>><?= fail($err, 'brand') ?></div>
          <div class="f"><label for="price">Цена, ₸</label><input id="price" name="price" inputmode="numeric" placeholder="По запросу" value="<?= h($form['price']) ?>"<?= isset($err['price']) ? ' aria-invalid="true" aria-describedby="e-price"' : '' ?>><?= fail($err, 'price') ?></div>
        </div>
        <div class="two">
          <div class="f"><label for="line">Название, если есть</label><input id="line" name="line" maxlength="60" value="<?= h($form['line']) ?>"></div>
          <div class="f"><label for="sku">Артикул</label><input id="sku" name="sku" maxlength="40" value="<?= h($form['sku']) ?>"></div>
        </div>
        <datalist id="brands"><?php foreach ($brands as $b): ?><option value="<?= h($b) ?>"></option><?php endforeach ?></datalist>
        <span class="hintt">Бренд отдельно, название отдельно: Castrol и Edge. По артикулу товар тоже находят в поиске.</span>
        <fieldset class="f"><legend>Тип</legend><div class="pk">
          <label><input type="radio" name="orig" value="1"<?= $form['orig'] === '1' ? ' checked' : '' ?>>Оригинал</label>
          <label><input type="radio" name="orig" value="0"<?= $form['orig'] !== '1' ? ' checked' : '' ?>>Аналог</label></div></fieldset>
        <label class="it-s"><input type="checkbox" role="switch" class="sw" name="stock" value="1"<?= $form['stock'] === '1' ? ' checked' : '' ?>>В наличии</label>
        <div class="f"><label for="spec"><?= $sec === 'oil' ? 'Допуски, например API SP, ILSAC GF-6A' : 'Стандарт или температура кипения' ?></label><input id="spec" name="spec" maxlength="120" value="<?= h($form['spec']) ?>"></div>
        <div class="f"><label for="about">Описание</label><textarea id="about" name="about" rows="4" maxlength="1500"><?= h($form['about']) ?></textarea>
          <span class="hintt">Своими словами: для каких моторов и чем отличается. На бирке видно три строки, на странице товара всё.</span></div>
        <div class="f"><label for="about_kk">Описание на казахском</label><textarea id="about_kk" name="about_kk" rows="3" maxlength="1500"><?= h($form['about_kk']) ?></textarea>
          <span class="hintt">Можно не заполнять, тогда на казахской странице будет русское.</span></div>
        <div class="f"><label for="photo">Фото товара</label><input id="photo" name="photo" type="file" accept="image/*"><?= fail($err, 'photo') ?><span class="bad" id="phe" role="alert"></span>
          <span class="hintt">Снимите канистру целиком, спереди, при дневном свете. На айфоне откройте снимок, задержите палец на канистре, нажмите «Поделиться» и сохраните: фон исчезнет, здесь он станет белым.</span>
          <button type="button" class="txt red" id="nophoto" style="align-self:flex-start" hidden>Убрать фото</button></div>
        <div class="act">
          <button class="btn btn-p" name="a" value="save">Сохранить</button>
<?php if ($form['id'] !== ''): ?>
          <button class="btn btn-s" name="a" value="delete" formnovalidate id="del">Удалить</button>
<?php endif ?>
        </div>
      </form>
    </div>
<?php endif ?>
  </main>
</div>
<script>
(function () {
  'use strict';
  function send(fd) {
    return fetch('/admin/', { method: 'POST', body: fd }).then(function (r) {
      if (r.ok) return r;
      return r.json().then(function (j) { throw new Error(j.error); }, function () { throw new Error('Сервер не ответил, попробуйте ещё раз'); });
    }, function () { throw new Error('Нет связи. Изменение не сохранено.'); });
  }

  // Цена и наличие сохраняются сами. Запросы одного товара идут по очереди, чтобы последний победил
  document.querySelectorAll('[data-quick]').forEach(function (f) {
    var msg = f.querySelector('.it-m'), queue = Promise.resolve();
    function save() {
      f.stock.nextElementSibling.textContent = f.stock.checked ? 'Есть' : 'Под заказ';
      var fd = new FormData(f);
      msg.className = 'it-m';
      msg.textContent = 'Сохраняем…';
      queue = queue.then(function () { return send(fd); }).then(function () {
        msg.textContent = 'Сохранено';
      }, function (e) {
        msg.className = 'it-m bad';
        msg.textContent = e.message;
      });
    }
    f.addEventListener('change', save);
    f.addEventListener('submit', function (e) { e.preventDefault(); if (document.activeElement) document.activeElement.blur(); });
  });

  var frm = document.getElementById('frm');
  if (!frm) return;
  var pv = document.getElementById('pv'), phe = document.getElementById('phe'), no = document.getElementById('nophoto');
  var photo = frm.dataset.photo, timer, last = 0;

  // Предпросмотр рисует сервер той же функцией, что и карточку на сайте
  function preview() {
    var fd = new FormData(frm), n = ++last;
    fd.set('a', 'preview');
    fd.delete('photo');
    send(fd).then(function (r) { return r.text(); }).then(function (html) {
      if (n !== last) return;
      pv.innerHTML = html;
      if (!photo) return;
      var img = new Image();
      img.src = photo;
      img.alt = '';
      pv.querySelector('.good-p').replaceChildren(img);
    }, function (e) { pv.textContent = e.message; pv.style.color = '#fff'; });
    no.hidden = !photo;
  }
  frm.addEventListener('input', function (e) {
    if (e.target.type === 'file') return;
    clearTimeout(timer);
    timer = setTimeout(preview, 250);
  });

  // Срезаем пустые белые поля, чтобы канистры на полке были одного роста, и уменьшаем до 900 точек
  function fit(c, g) {
    var d = g.getImageData(0, 0, c.width, c.height).data, l = c.width, r = 0, t = c.height, b = 0;
    for (var y = 0, i = 0; y < c.height; y++) for (var x = 0; x < c.width; x++, i += 4) {
      if (Math.min(d[i], d[i + 1], d[i + 2]) > 240) continue;
      if (x < l) l = x;
      if (x > r) r = x;
      if (y < t) t = y;
      b = y;
    }
    if (r <= l || b <= t) { l = t = 0; r = c.width - 1; b = c.height - 1; }
    var w = r - l + 1, h = b - t + 1, k = Math.min(1, 900 / Math.max(w, h)), out = document.createElement('canvas');
    out.width = Math.round(w * k);
    out.height = Math.round(h * k);
    var o = out.getContext('2d');
    o.imageSmoothingQuality = 'high';
    o.drawImage(c, l, t, w, h, 0, 0, out.width, out.height);
    return out;
  }

  // Фото с телефона весит мегабайты и бывает повёрнуто: уменьшаем прямо в браузере, на сервер уходит готовое
  var busy = false;
  frm.photo.addEventListener('change', function () {
    var file = frm.photo.files[0];
    if (!file) return;
    phe.textContent = '';
    busy = true;
    var img = new Image();
    img.onload = function () {
      var k = Math.min(1, 2400 / Math.max(img.naturalWidth, img.naturalHeight));
      var c = document.createElement('canvas');
      c.width = Math.round(img.naturalWidth * k);
      c.height = Math.round(img.naturalHeight * k);
      var g = c.getContext('2d');
      g.fillStyle = '#fff';
      g.fillRect(0, 0, c.width, c.height);
      g.drawImage(img, 0, 0, c.width, c.height);
      URL.revokeObjectURL(img.src);
      c = fit(c, g);
      c.toBlob(function (b) {
        var dt = new DataTransfer();
        dt.items.add(new File([b], 'photo.jpg', { type: 'image/jpeg' }));
        frm.photo.files = dt.files;
        frm.elements.drop.value = '';
        photo = URL.createObjectURL(b);
        busy = false;
        preview();
      }, 'image/jpeg', 0.86);
    };
    img.onerror = function () {
      busy = false;
      frm.photo.value = '';
      phe.textContent = 'Этот файл не открывается как картинка. Выберите JPG или PNG.';
    };
    img.src = URL.createObjectURL(file);
  });
  no.addEventListener('click', function () {
    frm.photo.value = '';
    frm.elements.drop.value = '1';
    photo = '';
    preview();
  });
  frm.addEventListener('submit', function (e) {
    if (busy) { e.preventDefault(); phe.textContent = 'Фото ещё готовится, нажмите ещё раз через секунду.'; return; }
    if (e.submitter && e.submitter.id === 'del' && !confirm('Удалить товар? Вернуть его будет нельзя.')) e.preventDefault();
  });
  preview();
})();
</script>
</body>
</html>
