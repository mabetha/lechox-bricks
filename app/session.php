<?php
declare(strict_types=1);

function startOffice(): void
{
    header('X-Robots-Tag: noindex, nofollow');
    header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
    // cPanel hotlink protection checks the referring page for office images.
    header('Referrer-Policy: same-origin');
    ini_set('session.use_strict_mode', '1');
    session_name('lechox_staff');
    session_set_cookie_params([
        'path' => '/office/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) || getenv('SECURE_COOKIES') === '1',
    ]);
    session_start();
    header('Cache-Control: no-store');
    if (time() - ($_SESSION['seen'] ?? time()) > 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['seen'] = time();
    $_SESSION['token'] ??= bin2hex(random_bytes(32));
}

function currentUser(PDO $db): ?array
{
    if (!isset($_SESSION['id'])) return null;
    return query($db, 'SELECT id,username,role,version FROM users WHERE active=TRUE AND id=? AND version=?',
        [$_SESSION['id'], $_SESSION['version']])->fetch() ?: null;
}

function login(PDO $db, string $email, string $password): void
{
    $bucket = hash('sha256', $_SERVER['REMOTE_ADDR']);
    $db->exec('DELETE FROM login_limits WHERE expires_at <= NOW()');
    query($db, 'INSERT INTO login_limits VALUES(?,1,NOW()+INTERVAL 10 MINUTE)
        ON DUPLICATE KEY UPDATE attempts=attempts+1', [$bucket]);
    $attempts = query($db, 'SELECT attempts FROM login_limits WHERE bucket=?', [$bucket])->fetchColumn();
    if ($attempts > 15) {
        throw new DomainException('Too many attempts. Please try again in ten minutes.');
    }
    $account = query($db, 'SELECT * FROM users WHERE lower(email)=lower(?) AND active=TRUE', [$email])->fetch();
    if (!$account || !password_verify($password, $account['password_hash'])) {
        throw new DomainException('Email or password incorrect.');
    }
    query($db, 'DELETE FROM login_limits WHERE bucket=?', [$bucket]);
    session_regenerate_id(true);
    $_SESSION = ['id' => $account['id'], 'version' => $account['version']];
}
