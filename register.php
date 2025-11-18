<?php
// ==================== SQLite 数据库配置 ====================
class SQLiteAuthDB {
    private $db;
    
    public function __construct() {
        // 使用 xinyu_messages.db 数据库文件
        $this->db = new SQLite3('xinyu_messages.db');
        $this->createTables();
    }
    
    private function createTables() {
        // 创建用户表（如果不存在）
        $this->db->exec("CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            is_admin BOOLEAN DEFAULT 0,
            join_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        
        // 插入默认管理员用户（如果不存在）
        $result = $this->db->query("SELECT COUNT(*) as count FROM users WHERE username = 'admin'");
        $row = $result->fetchArray();
        
        if ($row['count'] == 0) {
            $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("INSERT INTO users (username, email, password, is_admin) VALUES (?, ?, ?, ?)");
            $stmt->bindValue(1, 'admin', SQLITE3_TEXT);
            $stmt->bindValue(2, 'admin@example.com', SQLITE3_TEXT);
            $stmt->bindValue(3, $hashed_password, SQLITE3_TEXT);
            $stmt->bindValue(4, 1, SQLITE3_INTEGER);
            $stmt->execute();
        }
    }
    
    // 检查用户名是否已存在
    public function usernameExists($username) {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bindValue(1, $username, SQLITE3_TEXT);
        $result = $stmt->execute();
        return $result->fetchArray() !== false;
    }
    
    // 检查邮箱是否已存在
    public function emailExists($email) {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bindValue(1, $email, SQLITE3_TEXT);
        $result = $stmt->execute();
        return $result->fetchArray() !== false;
    }
    
    // 创建新用户
    public function createUser($username, $email, $password) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $this->db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->bindValue(1, $username, SQLITE3_TEXT);
        $stmt->bindValue(2, $email, SQLITE3_TEXT);
        $stmt->bindValue(3, $hashed_password, SQLITE3_TEXT);
        
        return $stmt->execute();
    }
    
    // 验证用户登录
    public function verifyUser($username, $password) {
        $stmt = $this->db->prepare("SELECT id, username, email, password, is_admin FROM users WHERE username = ?");
        $stmt->bindValue(1, $username, SQLITE3_TEXT);
        $result = $stmt->execute();
        $user = $result->fetchArray(SQLITE3_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return false;
    }
    
    public function close() {
        $this->db->close();
    }
}

// 创建数据库实例
$authDB = new SQLiteAuthDB();

// ==================== 注册处理逻辑 ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // 验证输入
    $errors = [];
    
    if (empty($username) || empty($email) || empty($password)) {
        $errors[] = '所有字段都必须填写';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = '两次输入的密码不一致';
    }
    
    if (strlen($password) < 6) {
        $errors[] = '密码长度至少为6位';
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = '邮箱格式不正确';
    }
    
    if (strlen($username) < 3 || strlen($username) > 20) {
        $errors[] = '用户名长度必须在3-20个字符之间';
    }
    
    // 检查用户名和邮箱是否已存在
    if (empty($errors)) {
        if ($authDB->usernameExists($username)) {
            $errors[] = '用户名已存在';
        }
        
        if ($authDB->emailExists($email)) {
            $errors[] = '邮箱已被注册';
        }
    }
    
    // 如果有错误，返回错误信息
    if (!empty($errors)) {
        $error_message = implode('，', $errors);
        header('Location: login.html?register_error=' . urlencode($error_message));
        exit;
    }
    
    // 创建新用户
    if ($authDB->createUser($username, $email, $password)) {
        header('Location: login.html?register_success=' . urlencode('注册成功！请登录'));
    } else {
        header('Location: login.html?register_error=' . urlencode('注册失败，请稍后重试'));
    }
    
    $authDB->close();
    exit;
    
} else {
    header('Location: login.html');
    exit;
}
?>