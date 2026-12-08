<?php

$projectRoot = dirname(__DIR__);
$databasePath = $projectRoot . '/app/database.sqlite';

if (file_exists($databasePath)) {
    fwrite(STDERR, "La base existe déjà : {$databasePath}\nAucune donnée n'a été modifiée.\n");
    exit(1);
}

$databaseCreated = false;

try {
    $database = new PDO('sqlite:' . $databasePath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $databaseCreated = true;
    $database->exec('PRAGMA foreign_keys = ON;');

    foreach (['schema.sql', 'seed.sql'] as $sqlFile) {
        $sqlPath = $projectRoot . '/db/' . $sqlFile;
        $sql = file_get_contents($sqlPath);

        if ($sql === false) {
            throw new RuntimeException("Impossible de lire {$sqlPath}");
        }

        $database->exec($sql);
    }

    unset($database);
    fwrite(STDOUT, "Base SQLite créée avec le schéma et les données de démonstration.\n");
} catch (Throwable $error) {
    unset($database);

    if ($databaseCreated && file_exists($databasePath)) {
        unlink($databasePath);
    }

    fwrite(STDERR, "Échec de la création de la base : {$error->getMessage()}\n");
    exit(1);
}