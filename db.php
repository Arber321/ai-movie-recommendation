<?php
// ====================================================================
// config/db.php  —  LIDHJA ME BAZËN E TË DHËNAVE (MySQL)
// ====================================================================
// Ky skedar krijon variablën $pdo. Me $pdo i bëjmë pyetje bazës (SELECT,
// INSERT, UPDATE, DELETE). Përdorim PDO sepse është e sigurt kundër
// sulmit "SQL Injection" kur përdorim prepared statements (shenjën ?).

require_once __DIR__ . '/constants.php';

// Të dhënat e lidhjes. Në XAMPP, parazgjedhja është: user = root, pa fjalëkalim.
$host   = 'localhost';
$dbname = 'movie_ai_app';   // emri që krijoi database.sql
$user   = 'root';
$pass   = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            // Nëse ka gabim në SQL, PHP na e tregon (në vend që të heshtë)
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Rezultatet vijnë si array me emra kolonash: $row['title']
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    // Nëse MySQL nuk është ndezur ose baza nuk ekziston, shfaq mesazh të qartë
    die('Gabim në lidhjen me bazën e të dhënave: ' . $e->getMessage() .
        '<br>Kontrollo: 1) MySQL është Start në XAMPP, 2) ke importuar database.sql.');
}
