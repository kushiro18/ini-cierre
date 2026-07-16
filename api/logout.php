<?php
require_once __DIR__ . '/../config/db.php';
requireSession();
$_SESSION = [];
session_destroy();
jsonResponse(['ok' => true]);
