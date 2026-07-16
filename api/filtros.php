<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pdo = getDB();

function distinctValues(PDO $pdo, string $col): array {
    $stmt = $pdo->query("SELECT DISTINCT $col AS v FROM registros WHERE $col IS NOT NULL AND $col <> '' ORDER BY $col ASC");
    return array_column($stmt->fetchAll(), 'v');
}

jsonResponse([
    'region' => distinctValues($pdo, 'region'),
    'oficina' => distinctValues($pdo, 'oficina'),
    'supervisor' => distinctValues($pdo, 'supervisor'),
    'tipo_registro' => distinctValues($pdo, 'tipo_registro'),
    'tipo_agencia' => distinctValues($pdo, 'tipo_agencia'),
]);
