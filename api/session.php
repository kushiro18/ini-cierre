<?php
require_once __DIR__ . '/../config/db.php';
requireSession();
jsonResponse(['user' => $_SESSION['user'] ?? null]);
