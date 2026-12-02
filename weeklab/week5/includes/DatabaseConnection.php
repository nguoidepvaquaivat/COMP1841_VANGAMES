<?php
declare(strict_types=1);

try {
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=COMP1841_WEEK5;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $error) {
    exit('Database connection failed. Start MySQL in XAMPP and try again.');
}
