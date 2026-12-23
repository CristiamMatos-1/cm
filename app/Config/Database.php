<?php

namespace app\Config;

use Config\Database as CoreDatabase;
use PDO;

/**
 * Wrapper de compatibilidade para os Models legados reutilizarem a conexão PDO Singleton de Config\Database.
 */
class Database
{
    public $conn;

    public function getConnection(): PDO
    {
        $this->conn = CoreDatabase::connection();
        return $this->conn;
    }
}
