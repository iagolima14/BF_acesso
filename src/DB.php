<?php
namespace App;

use PDO;
use PDOException;

class DB {
    private static ?PDO $conn = null;

    public static function get(): PDO {
        if (self::$conn === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            try {
                self::$conn = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                error_log('DB Error: ' . $e->getMessage());
                die('Erro interno. Tente novamente mais tarde.');
            }
        }
        return self::$conn;
    }
}
