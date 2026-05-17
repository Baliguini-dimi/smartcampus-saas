<?php
/**
 * SmartCampus — Connexion PDO Singleton
 * Une seule connexion BDD par requête
 */

namespace App\Models;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            try {
                $dsn = sprintf(
                    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                    env('DB_HOST', 'localhost'),
                    env('DB_PORT', '3306'),
                    env('DB_NAME', 'smartcampus_saas')
                );

                self::$instance = new PDO($dsn, env('DB_USER', 'root'), env('DB_PASS', ''), [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
                ]);
            } catch (PDOException $e) {
                $msg = env('APP_DEBUG') === 'true'
                    ? $e->getMessage()
                    : 'Impossible de se connecter à la base de données.';
                die("<h2>Erreur de connexion BDD</h2><p>$msg</p>");
            }
        }

        return self::$instance;
    }

    // Empêcher clone et désérialisation
    private function __clone() {}
    public function __wakeup() { throw new \RuntimeException("Cannot unserialize singleton."); }
}
