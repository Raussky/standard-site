<?php
// Админка каталога «Масла и жидкости»: разбирает запрос и выбирает страницу. Вид — в lib/admin-vid.php
require dirname(__DIR__) . '/lib/tovary.php';
require dirname(__DIR__) . '/lib/admin.php';

header('X-Robots-Tag: noindex');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
// Ссылка с кодом не должна уйти на другие сайты
header('Referrer-Policy: same-origin');

function str_in(array $from, string $k): string
{
    return is_string($from[$k] ?? null) ? $from[$k] : '';
}
function post(string $k): string
{
    return str_in($_POST, $k);
}
function go(string $query = ''): void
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

$sec = isset(SECTIONS[str_in($_GET, 'r')]) ? $_GET['r'] : 'oil';
$a = post('a');
$ajax = in_array($a, ['quick', 'preview', 'text'], true);
$err = [];
$fatal = '';
$form = null;
$all = [];
$auth = false;
$me = ['email' => '', 'hash' => ''];
$kod = post('kod') ?: str_in($_GET, 'kod');
$key = post('sbros') ?: str_in($_GET, 'sbros');
$view = '';

try {
    // Чужой сайт не должен отправлять формы от имени админа
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_ORIGIN'])
        && parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST) !== explode(':', $_SERVER['HTTP_HOST'])[0]) {
        http_response_code(403);
        exit('Запрос с другого сайта');
    }
    $me = account();
    $auth = logged_in($me['hash']);
    $pass = post('pass');

    // Страницы без входа
    if ($a === 'setup' && can_setup($me, $kod)) {
        $email = check_email(post('email'), $err);
        check_pass($pass, $err);
        if (!$err) {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            save_account($email, $hash);
            set_login($hash);
            go(send_welcome($email) ? 'm=hello' : 'm=nomail');
        }
    } elseif ($a === 'login') {
        $email = check_email(post('email'), $err);
        if (!$err && $me['hash'] !== '' && ($me['email'] === '' || $me['email'] === $email) && password_verify($pass, $me['hash'])) {
            // Пароль задан ещё в первой версии: запоминаем почту, с которой вошли
            if ($me['email'] === '') {
                save_account($email, $me['hash']);
                $sent = send_welcome($email);
            }
            set_login($me['hash']);
            go(isset($sent) ? ($sent ? 'm=hello' : 'm=nomail') : '');
        }
        // shortcut: пауза вместо счётчика попыток, считать попытки по IP, если в журнале появится перебор
        sleep(1);
        if (!$err) $err['pass'] = 'Почта или пароль не подошли';
    } elseif ($a === 'forgot') {
        $email = check_email(post('email'), $err);
        if (!$err) {
            if ($me['email'] === $email && !send_reset($email)) $err['email'] = 'Письмо не отправилось. Попробуйте через несколько минут';
            else $view = 'sent';
        }
    } elseif ($a === 'reset' && can_reset($key)) {
        check_pass($pass, $err);
        if (!$err) {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            save_account($me['email'], $hash);
            put_secret('sbros', '-');
            set_login($hash);
            go('m=pass');
        }
    }

    if (!$auth) {
        if ($ajax) json(['error' => 'Вход устарел. Обновите страницу и войдите снова.'], 401);
        if ($view === '') {
            if ($key !== '') $view = can_reset($key) ? 'reset' : 'expired';
            elseif ($kod !== '' && can_setup($me, $kod)) $view = 'setup';
            elseif ($me['hash'] === '') $view = 'closed';
            else $view = $a === 'forgot' || isset($_GET['zabyl']) ? 'forgot' : 'login';
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = post('id');
        if (!$_POST) {
            $fatal = 'Файл слишком большой, выберите фото поменьше';
        } elseif ($a === 'logout') {
            set_login('');
            go();
        } elseif ($a === 'settings') {
            $view = 'settings';
            $email = check_email(post('email'), $err);
            if ($pass !== '') check_pass($pass, $err);
            if (!password_verify(post('now'), $me['hash'])) {
                sleep(1);
                $err['now'] = 'Пароль не подошёл';
            }
            if (!$err) {
                $hash = $pass === '' ? $me['hash'] : password_hash($pass, PASSWORD_DEFAULT);
                save_account($email, $hash);
                set_login($hash);
                go('p=set&m=' . ($email === $me['email'] || send_welcome($email) ? 'set' : 'nomail'));
            }
        } elseif ($a === 'preview') {
            [$p] = check_product($_POST);
            $p['grade'] = $p['grade'] ?: '—';
            $p['brand'] = $p['brand'] ?: 'Бренд';
            exit(card($p));
        } elseif ($a === 'text') {
            [$p, $err] = check_product($_POST);
            if (isset($err['grade']) || isset($err['brand']) || isset($err['vol'])) json(['error' => 'Сначала заполните бренд, ' . mb_strtolower(SECTIONS[$p['sec']]['gradeName']) . ' и объём'], 422);
            json(describe($p));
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
            $i = find_product($list = products(), $id);
            change_many([$i === null ? '' : $list[$i]['id']], function () { return null; });
            go("r=$sec&m=del");
        } elseif (in_array($a, ['many-yes', 'many-no', 'many-del', 'many-price'], true)) {
            $pct = filter_var(post('pct'), FILTER_VALIDATE_INT, ['options' => ['min_range' => -50, 'max_range' => 100]]);
            $n = $a === 'many-price' && !$pct ? 0 : change_many(array_filter((array)($_POST['ids'] ?? []), 'is_string'), function ($p) use ($a, $pct) {
                if ($a === 'many-del') return null;
                if ($a !== 'many-price') return ['stock' => $a === 'many-yes'] + $p;
                return ['price' => $p['price'] ? new_price($p['price'], $pct) : null] + $p;
            });
            go("r=$sec&m=" . ($n ? ($a === 'many-del' ? 'del' : 'many') . "&n=$n" : 'same'));
        } elseif ($a === 'undo') {
            go("r=$sec&m=" . (undo() ? 'undo' : 'same'));
        } elseif ($a === 'save' || $a === 'more') {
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
                $saved = '';
                $new = $photo !== '' || post('drop') === '1' ? $photo : null;
                change_products(function ($list) use ($id, $p, $new, &$old, &$saved) {
                    $i = find_product($list, $id);
                    if ($new !== null && $i !== null) $old = $list[$i]['photo'];
                    $list = put_product($list, $id, $p, $new);
                    $saved = end($list)['id'];
                    return $list;
                });
                drop_photo($old);
                go("r={$p['sec']}&m=ok&t=$saved" . ($a === 'more' ? "&id=new&ot=$saved" : ''));
            }
            // Показываем форму с тем, что ввели
            $form = array_map('strval', array_filter($_POST, 'is_string')) + ['orig' => '', 'stock' => '', 'grade' => ''];
            $sec = $p['sec'];
        }
    }
    if ($auth) $all = products();
} catch (RuntimeException $e) {
    if ($ajax) json(['error' => $e->getMessage()], 500);
    http_response_code(500);
    $fatal = $e->getMessage() . '. Товары не изменены.';
}

if ($auth && $view === '') {
    $id = $form['id'] ?? str_in($_GET, 'id');
    $i = $id === '' ? null : find_product($all, $id);
    $cur = $i === null ? null : $all[$i];
    $view = $form || $cur || $id === 'new' ? 'edit' : (str_in($_GET, 'p') === 'set' ? 'settings' : 'list');
    if ($cur) $sec = $cur['sec'];
    if ($view === 'edit' && !$form) {
        $blank = ['id' => '', 'sec' => $sec, 'grade' => '', 'brand' => '', 'line' => '', 'sku' => '', 'vol' => $sec === 'oil' ? 4 : 0.5,
            'orig' => true, 'spec' => '', 'about' => '', 'about_kk' => '', 'price' => null, 'stock' => true, 'photo' => ''];
        $from = find_product($all, str_in($_GET, 'ot'));
        // Похожий товар: всё, кроме того, что у другой канистры точно своё
        $form = $cur ?: ($from === null ? $blank : array_intersect_key($blank, ['id' => 1, 'sku' => 1, 'price' => 1, 'photo' => 1]) + $all[$from]);
        $form = ['vol' => str_replace('.', ',', (string)(float)$form['vol']), 'price' => $form['price'] ? number_format($form['price'], 0, '', ' ') : '',
            'orig' => $form['orig'] ? '1' : '', 'stock' => $form['stock'] ? '1' : ''] + $form;
    }
}
require dirname(__DIR__) . '/lib/admin-vid.php';
