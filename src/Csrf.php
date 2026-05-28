<?php
namespace App;

class Csrf {
    public static function token(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function field(): string {
        return '<input type="hidden" name="_token" value="' . self::token() . '">';
    }

    public static function check(): bool {
        $t = $_POST['_token'] ?? '';
        return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $t);
    }

    public static function verify(): void {
        if (!self::check()) {
            http_response_code(403);
            die('Token inválido. Recarregue a página e tente novamente.');
        }
    }
}
