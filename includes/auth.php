<?php
require_once __DIR__ . '/../config/db.php';
requireSession();

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function requireLogin(): array {
    $user = currentUser();
    if (!$user) {
        jsonResponse(['error' => 'No autenticado. Inicia sesión.'], 401);
    }
    return $user;
}

function requireAdmin(): array {
    $user = requireLogin();
    if ($user['rol'] !== 'ADMIN') {
        jsonResponse(['error' => 'Solo un administrador puede realizar esta acción.'], 403);
    }
    return $user;
}
