<?php
// Вход в админку, восстановление пароля по почте и фото товаров. Страницы рисует lib/admin-vid.php

const COOKIE = 'std_admin';
const DAYS = 30;
const RESET_MINUTES = 30;
defined('SITE') || define('SITE', 'https://stdparts.kz');
// Отпечаток кода из ссылки первого входа. Сам код есть только у владельца, по отпечатку его не подобрать
defined('SETUP') || define('SETUP', '801715abc2bdbc9a0b60a40f2c063fafbd131e73a1e6db3b5e9061309afbf9d4');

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

/** Почта и отпечаток пароля владельца. Нет учётной записи — обе строки пустые. */
function account(): array
{
    $s = secret('parol');
    $a = json_decode($s, true);
    // Первая версия админки хранила только отпечаток пароля, без почты
    return is_array($a) ? $a : ['email' => '', 'hash' => $s];
}

function save_account(string $email, string $hash): void
{
    put_secret('parol', json_encode(['email' => $email, 'hash' => $hash]));
}

/** Пока почты нет, владельцем становится тот, у кого ссылка первого входа. */
function can_setup(array $me, string $kod): bool
{
    return $me['email'] === '' && hash_equals(SETUP, hash('sha256', $kod));
}

// Вход держится на подписанной куке: сессии на хостинге живут минуты, и форма терялась бы.
// Ключ подписи — отпечаток пароля, поэтому смена пароля закрывает вход на всех устройствах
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

function set_login(string $hash): void
{
    $exp = $hash === '' ? 1 : time() + DAYS * 86400;
    setcookie(COOKIE, $hash === '' ? '' : sign((string)$exp, $hash), ['expires' => $exp, 'path' => '/admin/', 'secure' => ($_SERVER['HTTPS'] ?? '') === 'on', 'httponly' => true, 'samesite' => 'Lax']);
}

function check_email(string $s, array &$err): string
{
    $s = mb_strtolower(trim($s));
    if (!filter_var($s, FILTER_VALIDATE_EMAIL)) $err['email'] = 'Проверьте адрес, например name@gmail.com';
    return $s;
}

function check_pass(string $s, array &$err): void
{
    if (mb_strlen($s) < 10) $err['pass'] = 'Нужно не меньше 10 знаков';
}

function send_mail(string $to, string $subject, string $text): bool
{
    $from = 'admin@' . parse_url(SITE, PHP_URL_HOST);
    return mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $text,
        "From: Standard <$from>\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: 8bit", "-f$from");
}

function send_welcome(string $email): bool
{
    return send_mail($email, 'Админка Standard: почта подключена',
        "Здравствуйте!\n\nЕсли забудете пароль, ссылка для нового придёт на этот адрес.\n\nВход в админку: " . SITE . "/admin/\n");
}

/** Письмо со ссылкой на новый пароль. Не чаще раза в минуту, чтобы чужой не завалил почту. */
function send_reset(string $email): bool
{
    $old = json_decode(secret('sbros'), true);
    if (is_array($old) && $old['exp'] > time() + (RESET_MINUTES - 1) * 60) return true;
    $key = bin2hex(random_bytes(20));
    put_secret('sbros', json_encode(['key' => hash('sha256', $key), 'exp' => time() + RESET_MINUTES * 60]));
    return send_mail($email, 'Новый пароль для админки Standard',
        "Здравствуйте!\n\nЧтобы задать новый пароль, откройте ссылку:\n" . SITE . "/admin/?sbros=$key\n\n"
        . 'Она работает ' . RESET_MINUTES . " минут и только один раз.\nЕсли вы этого не просили, ничего не делайте: старый пароль продолжит работать.\n");
}

function can_reset(string $key): bool
{
    $r = json_decode(secret('sbros'), true);
    return is_array($r) && $r['exp'] > time() && hash_equals($r['key'], hash('sha256', $key));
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

function drop_photo(string $name): void
{
    if ($name !== '') @unlink(FOTO . '/' . basename($name));
}
