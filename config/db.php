<?php
// ============================================================
// Database Configuration — Cars E-Commerce System
// ============================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'cars_ecommerce');
define('UPLOAD_DIR',  __DIR__ . '/../uploads/cars/');
define('AVATAR_DIR',  __DIR__ . '/../uploads/avatars/');
define('UPLOAD_URL',  '../uploads/cars/');
define('BASE_URL',    'http://localhost/cars-ecommerce');
define('MAX_FILE_SIZE', 5 * 1024 * 1024);
define('ALLOWED_TYPES', ['image/jpeg','image/png','image/webp','image/jpg']);

class Database {
    private static $instance = null;
    private $conn;

    private function __construct() {
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($this->conn->connect_error) {
            die(json_encode(['success'=>false,'message'=>'DB Error: '.$this->conn->connect_error]));
        }
        $this->conn->set_charset('utf8mb4');
    }

    public static function getInstance() {
        if (!self::$instance) self::$instance = new self();
        return self::$instance;
    }
    public function getConn()  { return $this->conn; }
    public function esc($v)    { return $this->conn->real_escape_string($v); }
    public function query($sql){ return $this->conn->query($sql); }
    public function prepare($s){ return $this->conn->prepare($s); }
    public function lastId()   { return $this->conn->insert_id; }
    public function affected() { return $this->conn->affected_rows; }
}

function jsonRes($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET,POST,PUT,DELETE,OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type,X-Requested-With');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getSetting($key) {
    $db  = Database::getInstance();
    $key = $db->esc($key);
    $r   = $db->query("SELECT setting_val FROM site_settings WHERE setting_key='$key' LIMIT 1");
    if ($r && $r->num_rows) return $r->fetch_assoc()['setting_val'];
    return '';
}
