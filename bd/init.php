<?php
// bd/init.php — crée la base à partir de schema.sql puis seed.sql

$dbPath = __DIR__ . '/taxe.sqlite';

// Sauvegarde de l'ancienne base si elle existe
if (file_exists($dbPath)) {
    rename($dbPath, $dbPath . '.bak');
    echo "Ancienne base sauvegardée : taxe.sqlite.bak\n";
}

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

foreach (['schema.sql', 'seed.sql'] as $file) {
    $path = __DIR__ . '/' . $file;
    if (!file_exists($path)) {
        fwrite(STDERR, "Fichier manquant : $file\n");
        exit(1);
    }
    $sql = file_get_contents($path);
    $pdo->exec($sql);
    echo "OK : $file exécuté\n";
}

echo "Base prête : $dbPath\n";