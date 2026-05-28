<?php
// ============================================================
// Bahiafarma - Configuração do Sistema v4.0
// ============================================================

// Banco de dados
define('DB_HOST',    'localhost');
define('DB_NAME',    'bahiafarma_acesso');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

// URL base (sem barra no final)
define('BASE_URL', 'http://localhost/bahiafarma_acesso/public');

// Sessão
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Autoload de classes
spl_autoload_register(function ($class) {
    $base = __DIR__ . '/../src/';
    $file = $base . str_replace(['App\\', '\\'], ['', '/'], $class) . '.php';
    if (file_exists($file)) require_once $file;
});
