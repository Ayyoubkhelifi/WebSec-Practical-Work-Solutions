<?php

declare(strict_types=1);

/**
 * Gestionnaire de connexion PDO vers la base MySQL du laboratoire sqli-lab.
 */
class Database
{
    private static ?PDO $instance = null;

    /**
     * Retourne une instance PDO unique configurée avec gestion des exceptions
     * et requêtes préparées natives (ATTR_EMULATE_PREPARES = false).
     */
    public static function getConnection(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $dbName = getenv('DB_NAME') ?: 'sqli_lab';
        $user = getenv('DB_USER') ?: 'lab_user';
        $pass = getenv('DB_PASS') ?: 'lab_pass_2026';

        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $dbName);

        self::$instance = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        return self::$instance;
    }

    /**
     * Journalise une erreur technique côté serveur sans l'exposer au client.
     */
    public static function logServerError(string $scenario, Throwable $exception): void
    {
        $logFile = sys_get_temp_dir() . '/sqli_lab_server.log';
        $entry = sprintf(
            "[%s] [%s] %s (%s:%d)\n",
            date('Y-m-d H:i:s'),
            $scenario,
            $exception->getMessage(),
            basename($exception->getFile()),
            $exception->getLine()
        );
        @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
        error_log(trim($entry));
    }
}
