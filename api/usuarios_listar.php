<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pdo = getDB();
$stmt = $pdo->query('SELECT id, nombre, usuario, rol, activo, creado_en FROM usuarios ORDER BY nombre ASC');
jsonResponse(['data' => $stmt->fetchAll()]);
