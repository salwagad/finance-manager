<?php
// config/database.php
// Connexion PostgreSQL :
//  - en local : paramètres ci-dessous (ou variables PGHOST, PGPORT, PGDATABASE, PGUSER, PGPASSWORD)
//  - en production (Render + Neon) : variable d'environnement DATABASE_URL
class Database {
    private $host = 'localhost';
    private $db_name = 'smart_finance_manager';
    private $username = 'postgres';
    private $password = 'admin123';
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $url = getenv('DATABASE_URL');
            if ($url) {
                // Ex : postgresql://user:pass@host/db?sslmode=require
                $p = parse_url($url);
                $dsn = "pgsql:host=" . ($p['host'] ?? 'localhost')
                     . ";dbname=" . ltrim($p['path'] ?? '', '/');
                if (!empty($p['port'])) { $dsn .= ";port=" . $p['port']; }
                $query = [];
                if (!empty($p['query'])) { parse_str($p['query'], $query); }
                $dsn .= ";sslmode=" . ($query['sslmode'] ?? 'require');
                $this->conn = new PDO($dsn, urldecode($p['user'] ?? ''), urldecode($p['pass'] ?? ''));
            } else {
                $host = getenv('PGHOST') ?: $this->host;
                $port = getenv('PGPORT') ?: '5432';
                $dbname = getenv('PGDATABASE') ?: $this->db_name;
                $user = getenv('PGUSER') ?: $this->username;
                $pass = getenv('PGPASSWORD') !== false ? getenv('PGPASSWORD') : $this->password;
                $this->conn = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $pass);
            }
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            echo "Erreur de connexion : " . $exception->getMessage();
        }
        return $this->conn;
    }
}
?>
