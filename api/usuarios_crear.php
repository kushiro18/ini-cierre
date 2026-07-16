<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Método no permitido'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$nombre = trim($input['nombre'] ?? '');
$usuario = trim($input['usuario'] ?? '');
$password = (string)($input['password'] ?? '');
$rol = ($input['rol'] ?? 'SUPERVISOR') === 'ADMIN' ? 'ADMIN' : 'SUPERVISOR';

if ($nombre === '' || $usuario === '' || $password === '') {
    jsonResponse(['error' => 'Nombre, usuario y contraseña son obligatorios'], 400);
}
if (strlen($password) < 6) {
    jsonResponse(['error' => 'La contraseña debe tener al menos 6 caracteres'], 400);
}
if (!preg_match('/^[a-zA-Z0-9._-]{3,80}$/', $usuario)) {
    jsonResponse(['error' => 'El usuario solo puede contener letras, números, puntos, guiones y guion bajo (3-80 caracteres)'], 400);
}

$pdo = getDB();

$check = $pdo->prepare('SELECT id FROM usuarios WHERE usuario = ?');
$check->execute([$usuario]);
if ($check->fetch()) {
    jsonResponse(['error' => 'Ya existe un usuario con ese nombre de usuario'], 409);
}

$hash = password_hash($password, PASSWORD_BCRYPT);
$stmt = $pdo->prepare('INSERT INTO usuarios (nombre, usuario, password_hash, rol, activo) VALUES (?, ?, ?, ?, 1)');
$stmt->execute([$nombre, $usuario, $hash, $rol]);

jsonResponse(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
