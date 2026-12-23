<?php
declare(strict_types=1);

namespace Config;

use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * Gerenciador Singleton de conexão PDO (utf8mb4, prepared statements nativos e suporte a transações).
 */
final class Database
{
    private static ?PDO $instance = null;

    public static function connection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $host = Env::get('DB_HOST', 'localhost') ?: 'localhost';
        $port = Env::get('DB_PORT', '3306') ?: '3306';
        $dbName = Env::get('DB_NAME', '') ?: (Env::get('DB_DATABASE', '') ?: '');
        $user = Env::get('DB_USER', '') ?: (Env::get('DB_USERNAME', '') ?: '');
        $pass = Env::get('DB_PASSWORD', null);
        if ($pass === null || $pass === '') {
            $pass = Env::get('DB_PASS', '') ?? '';
        }

        if ($dbName === '' || $user === '') {
            throw new RuntimeException('[CONFIG_DB_MISSING] Crie o arquivo .env em /cm/.env com DB_HOST, DB_NAME, DB_USER e DB_PASSWORD (use .env.example como modelo).');
        }

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $dbName);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ];

        try {
            self::$instance = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            error_log('[DB] Falha na conexão PDO: ' . $e->getMessage());
            throw new RuntimeException('Não foi possível conectar ao banco de dados no momento.');
        }

        return self::$instance;
    }

    /**
     * Executa um callback dentro de uma transação PDO segura (suporta aninhamento sem quebrar).
     *
     * @template T
     * @param callable(PDO): T $callback
     * @return T
     */
    public static function transaction(callable $callback)
    {
        $pdo = self::connection();
        $startedHere = !$pdo->inTransaction();

        if ($startedHere) {
            $pdo->beginTransaction();
        }

        try {
            $result = $callback($pdo);
            if ($startedHere && $pdo->inTransaction()) {
                $pdo->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if ($startedHere && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function reset(): void
    {
        self::$instance = null;
    }
}
