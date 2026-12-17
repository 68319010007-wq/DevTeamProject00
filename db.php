<?php
$pdo = new PDO(
    "mysql:host=127.0.0.1;dbname=admission_db;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODEE => PDO::ERRMODE_EXCEPTION]
);