<?php
declare(strict_types=1);

namespace Italtherm\App;

/** Session login, roles, CSRF and brute-force throttling. */
final class Auth
{
    public const MAX_FAILS = 6;
    public const WINDOW_MIN = 15;

    public function __construct(private Db $db, private string $secret)
    {
    }

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        session_name('it_admin');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
        session_start();
    }

    private function hash(string $v): string
    {
        return hash_hmac('sha256', $v, $this->secret);
    }

    public function throttled(string $ip, string $email): bool
    {
        $since = gmdate('Y-m-d H:i:s', time() - self::WINDOW_MIN * 60);
        $n = (int) $this->db->val('SELECT COUNT(*) FROM login_attempts WHERE at>? AND (ip_hash=? OR email_hash=?)', [$since, $this->hash($ip), $this->hash(strtolower($email))]);
        return $n >= self::MAX_FAILS;
    }

    /** @return array<string,mixed>|null the user row on success */
    public function login(string $email, string $password, string $ip): ?array
    {
        $email = strtolower(trim($email));
        if ($this->throttled($ip, $email)) {
            return null;
        }
        $u = $this->db->one('SELECT * FROM users WHERE email=? AND active=1', [$email]);
        // Always verify against something to keep timing similar for unknown users.
        $ok = password_verify($password, $u['pass_hash'] ?? '$2y$10$usesomesillystringforsaltuoUsKt0n8o8d7kqU9eY6HTQ0T2q1i');
        if (!$u || !$ok) {
            $this->db->run('INSERT INTO login_attempts (ip_hash, email_hash, at) VALUES (?,?,?)', [$this->hash($ip), $this->hash($email), gmdate('Y-m-d H:i:s')]);
            $this->db->run('DELETE FROM login_attempts WHERE at<?', [gmdate('Y-m-d H:i:s', time() - 86400)]);
            return null;
        }
        if (password_needs_rehash($u['pass_hash'], PASSWORD_DEFAULT)) {
            $this->db->run('UPDATE users SET pass_hash=? WHERE id=?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
        }
        $this->db->run('UPDATE users SET last_login=? WHERE id=?', [gmdate('Y-m-d H:i:s'), $u['id']]);
        $this->db->run('DELETE FROM login_attempts WHERE ip_hash=?', [$this->hash($ip)]);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $u['id'];
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
        $_SESSION['seen'] = time();
        return $u;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /** @return array{id:int,name:string,email:string,role:string}|null */
    public function user(): ?array
    {
        $id = $_SESSION['uid'] ?? null;
        if (!$id) {
            return null;
        }
        if (time() - ($_SESSION['seen'] ?? 0) > 8 * 3600) {
            $this->logout();
            return null;
        }
        $_SESSION['seen'] = time();
        $u = $this->db->one('SELECT id, name, email, role FROM users WHERE id=? AND active=1', [$id]);
        return $u ? ['id' => (int) $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']] : null;
    }

    public static function csrf(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(24));
    }

    public static function checkCsrf(?string $t): bool
    {
        return is_string($t) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
    }

    public static function passwordProblem(string $p): ?string
    {
        if (mb_strlen($p) < 10) {
            return 'La password deve avere almeno 10 caratteri.';
        }
        if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) {
            return 'La password deve contenere lettere e numeri.';
        }
        return null;
    }

    public function createUser(string $email, string $name, string $password, string $role): int
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Email non valida.');
        }
        if ($p = self::passwordProblem($password)) {
            throw new \InvalidArgumentException($p);
        }
        if (!in_array($role, ['admin', 'editor'], true)) {
            throw new \InvalidArgumentException('Ruolo non valido.');
        }
        $this->db->run('INSERT INTO users (email, name, pass_hash, role, active, created_at) VALUES (?,?,?,?,1,?)',
            [$email, trim($name), password_hash($password, PASSWORD_DEFAULT), $role, gmdate('Y-m-d H:i:s')]);
        return $this->db->id();
    }
}
