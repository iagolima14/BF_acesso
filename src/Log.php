<?php
namespace App;

class Log {
    public static function add(string $acao, string $detalhes = '', ?int $uid = null): void {
        if ($uid === null) $uid = $_SESSION['uid'] ?? null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        DB::get()->prepare('INSERT INTO logs (usuario_id,acao,detalhes,ip_address) VALUES (?,?,?,?)')
                 ->execute([$uid, $acao, $detalhes, $ip]);
    }
}
