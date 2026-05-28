<?php
namespace App;

class Auth {

    // Níveis que podem editar (quase tudo)
    const EDITORES = ['admin','moderador','seguranca','administrativo'];
    // Níveis com acesso à portaria
    const PORTARIA = ['admin','moderador','seguranca','administrativo','vigilancia'];

    public static function login(string $email, string $senha): string {
        $key = 'bf_' . md5($_SERVER['REMOTE_ADDR'] ?? '0');
        if (!isset($_SESSION[$key])) $_SESSION[$key] = ['n' => 0, 't' => time()];
        if (time() - $_SESSION[$key]['t'] > 300) $_SESSION[$key] = ['n' => 0, 't' => time()];
        if ($_SESSION[$key]['n'] >= 10) return 'bloqueado';

        $db   = DB::get();
        $stmt = $db->prepare('SELECT * FROM usuarios WHERE email = ? AND status = "ativo" LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($senha, $user['senha'])) {
            session_regenerate_id(true);
            $_SESSION['uid']   = $user['id'];
            $_SESSION['unome'] = $user['nome'];
            $_SESSION['nivel'] = $user['nivel'];
            $_SESSION[$key]    = ['n' => 0, 't' => time()];
            $db->prepare('INSERT INTO logs (usuario_id,acao,detalhes,ip_address) VALUES (?,?,?,?)')
               ->execute([$user['id'], 'Login', 'Login realizado', $_SERVER['REMOTE_ADDR'] ?? '']);
            return 'ok';
        }

        $_SESSION[$key]['n']++;
        return 'erro';
    }

    public static function logout(): void {
        $uid = $_SESSION['uid'] ?? null;
        if ($uid) {
            DB::get()->prepare('INSERT INTO logs (usuario_id,acao,detalhes,ip_address) VALUES (?,?,?,?)')
                     ->execute([$uid, 'Logout', 'Logout realizado', $_SERVER['REMOTE_ADDR'] ?? '']);
        }
        session_destroy();
    }

    public static function check(): bool {
        return !empty($_SESSION['uid']);
    }

    public static function user(): array {
        return [
            'id'    => $_SESSION['uid']   ?? 0,
            'nome'  => $_SESSION['unome'] ?? '',
            'nivel' => $_SESSION['nivel'] ?? '',
        ];
    }

    public static function require(): void {
        if (!self::check()) { header('Location: login.php'); exit; }
    }

    public static function requireLevel(array $niveis): void {
        self::require();
        if (!in_array($_SESSION['nivel'] ?? '', $niveis)) {
            header('Location: index.php'); exit;
        }
    }

    public static function can(array $niveis): bool {
        return in_array($_SESSION['nivel'] ?? '', $niveis);
    }

    public static function isAdmin(): bool    { return ($_SESSION['nivel'] ?? '') === 'admin'; }
    public static function isMod(): bool      { return in_array($_SESSION['nivel'] ?? '', ['admin','moderador']); }
    public static function isSeguranca(): bool { return ($_SESSION['nivel'] ?? '') === 'seguranca'; }
}
