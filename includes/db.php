<?php
declare(strict_types=1);

function bitacora_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $path = __DIR__ . '/../config.php';
    if (!file_exists($path)) {
        http_response_code(500);
        die('Falta config.php. Copiá config.sample.php como config.php y completá tus datos.');
    }

    $config = require $path;
    date_default_timezone_set($config['timezone'] ?? 'UTC');
    return $config;
}

function bitacora_db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $config = bitacora_config();
    $db = $config['db'];

    $pdo = new PDO($db['dsn'], $db['user'] ?? null, $db['pass'] ?? null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    bitacora_migrate($pdo);

    return $pdo;
}

function bitacora_is_sqlite(PDO $pdo): bool
{
    return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
}

function bitacora_migrate(PDO $pdo): void
{
    if (bitacora_is_sqlite($pdo)) {
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS entries (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                log_date TEXT NOT NULL,
                type TEXT NOT NULL,
                meal_yesno INTEGER NULL,
                duration_min INTEGER NULL,
                calories INTEGER NULL,
                rpe TEXT NULL,
                weight_kg REAL NULL,
                sleep_hours REAL NULL,
                sleep_quality TEXT NULL,
                wind TEXT NULL,
                tacks_gybes INTEGER NULL,
                feeling TEXT NULL,
                link_url TEXT NULL,
                photo_path TEXT NULL,
                meters INTEGER NULL,
                activity_name TEXT NULL,
                fatigue INTEGER NULL,
                supplements TEXT NULL,
                notes TEXT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        ');
    } else {
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS entries (
                id INT AUTO_INCREMENT PRIMARY KEY,
                log_date DATE NOT NULL,
                type VARCHAR(20) NOT NULL,
                meal_yesno TINYINT NULL,
                duration_min INT NULL,
                calories INT NULL,
                rpe VARCHAR(20) NULL,
                weight_kg DECIMAL(5,2) NULL,
                sleep_hours DECIMAL(4,1) NULL,
                sleep_quality VARCHAR(20) NULL,
                wind VARCHAR(20) NULL,
                tacks_gybes INT NULL,
                feeling VARCHAR(20) NULL,
                link_url VARCHAR(500) NULL,
                photo_path VARCHAR(255) NULL,
                meters INT NULL,
                activity_name VARCHAR(100) NULL,
                fatigue TINYINT NULL,
                supplements VARCHAR(255) NULL,
                notes TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_log_date (log_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ');
    }

    // Agrega columnas nuevas a instalaciones que ya tenían la tabla creada.
    // Si una columna ya existe, se ignora el error y sigue con las demás.
    $isSqlite = bitacora_is_sqlite($pdo);
    $newColumns = [
        'photo_path' => $isSqlite ? 'TEXT NULL' : 'VARCHAR(255) NULL',
        'meters' => $isSqlite ? 'INTEGER NULL' : 'INT NULL',
        'activity_name' => $isSqlite ? 'TEXT NULL' : 'VARCHAR(100) NULL',
        'fatigue' => $isSqlite ? 'INTEGER NULL' : 'TINYINT NULL',
        'supplements' => $isSqlite ? 'TEXT NULL' : 'VARCHAR(255) NULL',
    ];
    foreach ($newColumns as $column => $definition) {
        try {
            $pdo->exec("ALTER TABLE entries ADD COLUMN $column $definition");
        } catch (PDOException $e) {
            // la columna ya existe, no hay nada que hacer
        }
    }
}
