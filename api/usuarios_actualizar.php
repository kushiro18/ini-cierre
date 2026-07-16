<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Método no permitido'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$id = (int)($input['id'] ?? 0);
$accion = $input['accion'] ?? '';

if ($id <= 0) {
    jsonResponse(['error' => 'Usuario inválido'], 400);
}

$pdo = getDB();

$stmtUser = $pdo->prepare('SELECT id, rol FROM usuarios WHERE id = ?');
$stmtUser->execute([$id]);
$target = $stmtUser->fetch();
if (!$target) {
    jsonResponse(['error' => 'Usuario no encontrado'], 404);
}

switch ($accion) {
    case 'reset_password':
        $password = (string)($input['password'] ?? '');
        if (strlen($password) < 6) {
            jsonResponse(['error' => 'La contraseña debe tener al menos 6 caracteres'], 400);
        }
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?')->execute([$hash, $id]);
        jsonResponse(['ok' => true, 'mensaje' => 'Contraseña actualizada']);
        break;

    case 'cambiar_rol':
        $rol = ($input['rol'] ?? '') === 'ADMIN' ? 'ADMIN' : 'SUPERVISOR';
        if ($id === $admin['id'] && $rol !== 'ADMIN') {
            jsonResponse(['error' => 'No puedes quitarte a ti mismo el rol de administrador'], 400);
        }
        $pdo->prepare('UPDATE usuarios SET rol = ? WHERE id = ?')->execute([$rol, $id]);
        jsonResponse(['ok' => true, 'mensaje' => 'Rol actualizado']);
        break;

    case 'toggle_activo':
        if ($id === $admin['id']) {
            jsonResponse(['error' => 'No puedes desactivar tu propia cuenta'], 400);
        }
        $pdo->prepare('UPDATE usuarios SET activo = 1 - activo WHERE id = ?')->execute([$id]);
        jsonResponse(['ok' => true, 'mensaje' => 'Estado actualizado']);
        break;

    default:
        jsonResponse(['error' => 'Acción no reconocida'], 400);
}
