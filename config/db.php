<?php
/**
 * Database Configuration & PDO Singleton
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

class Database
{
    private static ?PDO $instance = null;
    private static array $config = [];

    private function __construct() {}

    public static function configure(array $config): void
    {
        self::$config = $config;
    }

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            if (empty(self::$config)) {
                // Cargar desde variables de entorno o valores por defecto
                self::$config = [
                    'host'     => $_ENV['DB_HOST'] ?? 'localhost',
                    'dbname'   => $_ENV['DB_NAME'] ?? 'invitaciones_saas',
                    'user'     => $_ENV['DB_USER'] ?? 'root',
                    'pass'     => $_ENV['DB_PASS'] ?? '',
                    'charset'  => 'utf8mb4',
                ];
            }

            $cfg = self::$config;
            $dsn = "mysql:host={$cfg['host']};dbname={$cfg['dbname']};charset={$cfg['charset']}";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$cfg['charset']} COLLATE utf8mb4_unicode_ci",
            ];

            try {
                self::$instance = new PDO($dsn, self::$config['user'], self::$config['pass'], $options);
            } catch (PDOException $e) {
                error_log("DB Connection Error: " . $e->getMessage());
                throw new RuntimeException('Error de conexión a la base de datos');
            }
        }

        return self::$instance;
    }

    public static function close(): void
    {
        self::$instance = null;
    }
}

// Helper function para obtener PDO rápidamente
function db(): PDO
{
    return Database::getInstance();
}