<?php
// ==========================================
// CONFIGURACIÓN DE BASE DE DATOS MARIADB
// ==========================================
$host = 'localhost'; // IP del Servidor MariaDB. Ej: 192.168.1.100
$db   = 'banco_sangre';
$user = 'admin_banco';
$pass = 'password_aqui';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Error crítico: Conexión a la base de datos fallida. Edite el archivo db_config.php con las credenciales correctas. <br><br> Detalle del error: " . $e->getMessage());
}

// ==========================================
// MANEJO DE SESIONES DISTRIBUIDAS (HA)
// ==========================================
// Al estar en un entorno balanceado con HAProxy, aseguramos que la sesión 
// se guarde en MariaDB en vez de archivos locales. Así, no hay conflictos 
// sin importar qué nodo Apache atienda la petición del usuario.

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS sys_sessions (
        id VARCHAR(128) NOT NULL PRIMARY KEY,
        data TEXT NOT NULL,
        timestamp INTEGER NOT NULL
    )");
} catch (\PDOException $e) {
    // Si falla la inicialización de sesiones (ej: permisos insuficientes), evitamos detener la app entera.
}

class DBSessionHandler implements SessionHandlerInterface {
    private $pdo;
    
    public function __construct($pdo) { 
        $this->pdo = $pdo; 
    }
    
    #[\ReturnTypeWillChange]
    public function open($path, $name): bool { return true; }
    
    #[\ReturnTypeWillChange]
    public function close(): bool { return true; }
    
    #[\ReturnTypeWillChange]
    public function read($id): string|false {
        try {
            $stmt = $this->pdo->prepare("SELECT data FROM sys_sessions WHERE id = ?");
            $stmt->execute([$id]);
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                return $row['data'];
            }
        } catch (\PDOException $e) {}
        return "";
    }
    
    #[\ReturnTypeWillChange]
    public function write($id, $data): bool {
        try {
            $stmt = $this->pdo->prepare("REPLACE INTO sys_sessions (id, data, timestamp) VALUES (?, ?, ?)");
            return $stmt->execute([$id, $data, time()]);
        } catch (\PDOException $e) {
            return false;
        }
    }
    
    #[\ReturnTypeWillChange]
    public function destroy($id): bool {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM sys_sessions WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (\PDOException $e) {
            return false;
        }
    }
    
    #[\ReturnTypeWillChange]
    public function gc($max_lifetime): int|false {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM sys_sessions WHERE timestamp < ?");
            $stmt->execute([time() - $max_lifetime]);
            return $stmt->rowCount();
        } catch (\PDOException $e) {
            return false;
        }
    }
}

$handler = new DBSessionHandler($pdo);
session_set_save_handler($handler, true);
session_start();
?>
