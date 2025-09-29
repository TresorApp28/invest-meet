<?php
class Database {
    private $host = "localhost";
    private $db_name = "invest_meet";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4", 
                $this->username, 
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            echo "Erreur de connexion: " . $exception->getMessage();
            error_log("Database error: " . $exception->getMessage());
        }
        return $this->conn;
    }
}

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier la connexion (pour debug)
try {
    $test_db = new Database();
    $conn = $test_db->getConnection();
    if ($conn) {
        // Connexion réussie
        define('DB_CONNECTED', true);
    }
} catch (Exception $e) {
    define('DB_CONNECTED', false);
    error_log("Database connection failed: " . $e->getMessage());
}

// CRÉATION DE LA VARIABLE $db POUR COMPATIBILITÉ
$database = new Database();
$db = $database->getConnection();

?>