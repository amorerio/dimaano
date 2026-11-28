<?php
// Error handling for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

set_exception_handler(function ($e) {
    http_response_code(500);
    echo '<div style="font-family:sans-serif; padding:30px; background:#fff0f0; border-left:6px solid red; margin:20px;">'
       . '<h2 style="color:red; margin-top:0;">Database/PHP Error Encountered:</h2>'
       . '<p><b>Error Message:</b> ' . htmlspecialchars($e->getMessage()) . '</p>'
       . '<p><b>File:</b> ' . htmlspecialchars($e->getFile()) . ' on line ' . $e->getLine() . '</p>'
       . '<p><a href="dashboard.php">⬅ Back to dashboard</a></p></div>';
});

// Supabase PostgreSQL Connection Credentials
$host     = 'aws-0-ap-northeast-2.pooler.supabase.com';
$port     = '5432';
$dbname   = 'postgres';
$user     = 'postgres.jofmkqfbrgxgxxssfhgm';
$password = 'Daniah27dimaano_';

if (!extension_loaded('pdo_pgsql')) {
    die("Database Connection Error: the PDO PostgreSQL driver (pdo_pgsql) is not enabled. "
      . "Enable php_pdo_pgsql in php.ini (XAMPP) or run the app in an environment that provides it.");
}

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname;sslmode=require";
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => true,
    ]);
} catch (PDOException $e) {
    die("Database Connection Error: " . $e->getMessage());
}

// Function to auto-convert MySQL LIMIT offset, count to PostgreSQL LIMIT count OFFSET offset
function sanitize_pg_sql($sql) {
    // Converts: LIMIT '0', '10' or LIMIT 0, 10 -> LIMIT 10 OFFSET 0
    return preg_replace_callback('/LIMIT\s+[\'"]?(\d+)[\'"]?\s*,\s*[\'"]?(\d+)[\'"]?/i', function($m) {
        return 'LIMIT ' . (int)$m[2] . ' OFFSET ' . (int)$m[1];
    }, $sql);
}

// Global helper para sa mga legacy files
class SupabaseMysqliCompat {
    public $pdo;
    public $affected_rows = 0;
    public $insert_id = 0;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function set_charset($charset) {
        return true;
    }

    public function prepare($sql) {
        $sql = sanitize_pg_sql($sql);
        return new SupabaseStmtCompat($this->pdo->prepare($sql));
    }

    public function query($sql) {
        $sql = sanitize_pg_sql($sql);
        $stmt = $this->pdo->query($sql);
        if ($stmt) {
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return new SupabaseResultCompat($rows);
        }
        return false;
    }

    public function begin_transaction() {
        return $this->pdo->beginTransaction();
    }

    public function commit() {
        return $this->pdo->commit();
    }

    public function rollback() {
        return $this->pdo->rollBack();
    }
}

class SupabaseStmtCompat {
    private $stmt;
    private $params = [];
    public $affected_rows = 0;

    public function __construct($stmt) {
        $this->stmt = $stmt;
    }

    public function bind_param($types, ...$params) {
        $this->params = $params;
    }

    public function execute($params = null) {
        $execParams = $params ?? ($this->params ?? []);
        $res = $this->stmt->execute($execParams);
        $this->affected_rows = $this->stmt->rowCount();
        return $res;
    }

    public function get_result() {
        $rows = $this->stmt->fetchAll(PDO::FETCH_ASSOC);
        return new SupabaseResultCompat($rows);
    }

    public function close() {
        return true;
    }
}

class SupabaseResultCompat {
    private $rows;
    private $pos = 0;

    public function __construct($rows) {
        $this->rows = $rows ?: [];
    }

    public function fetch_all($mode = null) {
        return $this->rows;
    }

    public function fetch_assoc() {
        if ($this->pos < count($this->rows)) {
            return $this->rows[$this->pos++];
        }
        return null;
    }

    public function num_rows() {
        return count($this->rows);
    }

    public function data_seek($offset) {
        $this->pos = $offset;
    }
}

// Initialize $conn object para magamit sa lahat ng files
$conn = new SupabaseMysqliCompat($pdo);

// Functions compatibility for procedural mysqli_*
if (!function_exists('mysqli_query')) {
    function mysqli_query($conn, $sql) {
        try {
            $sql = sanitize_pg_sql($sql);
            $stmt = $conn->pdo->query($sql);
            if ($stmt) {
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                return new SupabaseResultCompat($rows);
            }
            return false;
        } catch (Exception $e) {
            throw $e;
        }
    }
}

if (!function_exists('mysqli_fetch_assoc')) {
    function mysqli_fetch_assoc($result) {
        if ($result instanceof SupabaseResultCompat) {
            return $result->fetch_assoc();
        }
        return null;
    }
}

if (!function_exists('mysqli_num_rows')) {
    function mysqli_num_rows($result) {
        if ($result instanceof SupabaseResultCompat) {
            return $result->num_rows();
        }
        return 0;
    }
}

if (!function_exists('mysqli_data_seek')) {
    function mysqli_data_seek($result, $offset) {
        if ($result instanceof SupabaseResultCompat) {
            $result->data_seek($offset);
        }
    }
}

if (!function_exists('mysqli_real_escape_string')) {
    function mysqli_real_escape_string($conn, $string) {
        return addslashes($string);
    }
}

if (!function_exists('mysqli_report')) {
    function mysqli_report($flags) {
        return true;
    }
}

if (!defined('MYSQLI_ASSOC')) define('MYSQLI_ASSOC', 1);
if (!defined('MYSQLI_REPORT_ERROR')) define('MYSQLI_REPORT_ERROR', 1);
if (!defined('MYSQLI_REPORT_STRICT')) define('MYSQLI_REPORT_STRICT', 2);
if (!class_exists('mysqli_sql_exception')) {
    class mysqli_sql_exception extends Exception {}
}
?>