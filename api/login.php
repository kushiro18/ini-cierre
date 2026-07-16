<?php
require_once __DIR__ . '/../config/db.php';
requireSession();

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$usuario = trim($input['usuario'] ?? '');
$password = trim($input['password'] ?? '');

if ($usuario === '' || $password === '') {
    jsonResponse(['error' => 'Usuario y contraseña son obligatorios'], 400);
}

$pdo = getDB();
$stmt = $pdo->prepare('SELECT id, nombre, usuario, password_hash, rol FROM usuarios WHERE usuario = ? AND activo = 1');
$stmt->execute([$usuario]);
$row = $stmt->fetch();

if (!$row || !password_verify($password, $row['password_hash'])) {
    jsonResponse(['error' => 'Credenciales inválidas'], 401);
}

$_SESSION['user'] = [
    'id' => $row['id'],
    'nombre' => $row['nombre'],
    'usuario' => $row['usuario'],
    'rol' => $row['rol'],
];

jsonResponse(['ok' => true, 'user' => $_SESSION['user']]);
