<?php
require_once __DIR__ . '/../Core/Env.php';
Env::load();

class DataBase {
    private static $conexion = null;

    private $driver   = null;
    private $host     = null;
    private $port     = null;
    private $dbname   = null;
    private $user     = null;
    private $password = null;

    public function __construct() {
        // Soporte por defecto para MySQL en XAMPP local
        $this->driver = getenv('DB_DRIVER') ?: 'mysql';
        $this->host = getenv('DB_HOST') ?: 'localhost';
        $this->port = getenv('DB_PORT') ?: '3306'; 
        $this->dbname = getenv('DB_NAME') ?: 'lacaserita_db';
        $this->user = Env::get('DB_USERNAME')
            ?: (getenv('DB_USERNAME')
            ?: (Env::get('DB_USER')
            ?: (getenv('DB_USER') ?: 'root')));

        // Prioriza DB_PASSWORD (Wasmer) y cae a DB_PASS (local/.env) o ''
        $pass = Env::get('DB_PASSWORD');
        if ($pass === null || $pass === false) {
            $pass = getenv('DB_PASSWORD');
        }
        if ($pass === false || $pass === null) {
            $pass = Env::get('DB_PASS');
        }
        if ($pass === false || $pass === null) {
            $pass = getenv('DB_PASS');
        }
        $this->password = ($pass !== false && $pass !== null) ? $pass : '';
    }

    public function getConnection() {
        if (self::$conexion === null) {
            try {
                if ($this->driver === 'pgsql') {
                    $dsn = "pgsql:host={$this->host};port={$this->port};dbname={$this->dbname};sslmode=require";
                } else {
                    $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbname};charset=utf8mb4";
                }

                $opciones = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_TIMEOUT            => 8
                ];

                self::$conexion = new PDO($dsn, $this->user, $this->password, $opciones);

                // la hora de los pedidos es la del Peru
                // (UTC-5, sin horario de verano): la sesion usa -05:00 aunque
                // la zona horaria de la computadora este mal puesta. Sin esto,
                // NOW() guardaba la hora de la maquina.
                if ($this->driver === 'pgsql') {
                    self::$conexion->exec("SET TIME ZONE '-05:00'");
                } else {
                    self::$conexion->exec("SET time_zone = '-05:00'");
                    // Si se editó inventario.stock_actual directamente en la BD, sincronizar producto.stock
                    // (si se editó producto.stock, el trigger trg_sync_producto_stock_to_inventario ya sincronizó inventario).
                    try {
                        self::$conexion->exec("UPDATE producto p JOIN inventario i ON p.id_producto = i.id_producto SET p.stock = i.stock_actual WHERE p.stock <> i.stock_actual");
                    } catch (Throwable $eSync) {
                        // Ignorar si la tabla aún no existe en una migración limpia
                    }
                }
            } catch (PDOException $e) {
                error_log('DB connection error: ' . $e->getMessage());
                if (PHP_SAPI !== 'cli') {
                    http_response_code(500);
                }
                die('No se pudo conectar a la base de datos.');
            }
        }
        return self::$conexion;
    }
}
