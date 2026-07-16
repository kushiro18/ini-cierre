<?php
/**
 * Configuración de conexión a la base de datos.
 * Ajusta estas constantes según tu servidor.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'cierres_tardios');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Carpeta donde se guardan los archivos de sustento subidos por los supervisores
define('UPLOADS_DIR', __DIR__ . '/../uploads/sustentos/');
define('UPLOADS_URL', 'uploads/sustentos/');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Error de conexión a la base de datos: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

function jsonResponse($data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function requireSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}
