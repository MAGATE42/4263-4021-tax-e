<?php
// bd/init.php — crée la base à partir de schema.sql puis seed.sql

$dbPath = __DIR__ . '/taxe.sqlite';
$files = ['schema.sql', 'seed.sql'];

foreach ($files as $file) {
    if (!is_file(__DIR__ . '/' . $file)) {
        fwrite(STDERR, "Fichier manquant : $file\n");
        exit(1);
    }
}

// Sauvegarde de l'ancienne base si elle existe
if (file_exists($dbPath)) {
    $backupPath = $dbPath . '.bak';
    if (file_exists($backupPath)) {
        $backupSuffix = date('YmdHis');
        $backupNumber = 1;
        $datedBackupPath = $backupPath . '.' . $backupSuffix . '.' . $backupNumber;
        while (file_exists($datedBackupPath)) {
            $backupNumber++;
            $datedBackupPath = $backupPath . '.' . $backupSuffix . '.' . $backupNumber;
        }
        if (!rename($backupPath, $datedBackupPath)) {
            fwrite(STDERR, "Impossible de préserver la sauvegarde existante.\n");
            exit(1);
        }
    }
    if (!rename($dbPath, $backupPath)) {
        fwrite(STDERR, "Impossible de sauvegarder la base existante.\n");
        exit(1);
    }
    echo "Ancienne base sauvegardée : taxe.sqlite.bak\n";
}

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

foreach ($files as $file) {
    $path = __DIR__ . '/' . $file;
    $sql = file_get_contents($path);
    if ($sql === false) {
        fwrite(STDERR, "Lecture impossible : $file\n");
        exit(1);
    }
    $pdo->exec($sql);
    echo "OK : $file exécuté\n";
}

$migrationName = '20261208000000_add_reservation_ownership_and_user_trash.sql';
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS _migrations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL UNIQUE,
        applied_at TEXT NOT NULL
    )'
);
$migration = $pdo->prepare('INSERT OR IGNORE INTO _migrations (name, applied_at) VALUES (?, ?)');
$migration->execute([$migrationName, date('c')]);

echo "Base prête : $dbPath\n";