<?php
// config.php - SQLite 版本

function getDBConnection() {
    try {
        // SQLite 数据库文件路径
        $db_file = __DIR__ . '/database/users.db';
        
        // 确保数据库目录存在
        $db_dir = dirname($db_file);
        if (!is_dir($db_dir)) {
            mkdir($db_dir, 0755, true);
        }
        
        // 连接 SQLite 数据库
        $conn = new PDO("sqlite:" . $db_file);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        
        // 初始化数据库表（如果不存在）
        initDatabase($conn);
        
        return $conn;
    } catch (PDOException $e) {
        error_log("SQLite 连接失败: " . $e->getMessage());
        return false;
    }
}

function initDatabase($conn) {
    // 创建用户表
    $conn->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            email TEXT,
            is_admin BOOLEAN DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // 创建留言表
    $conn->exec("
        CREATE TABLE IF NOT EXISTS messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL,
            content TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (username) REFERENCES users(username)
        )
    ");
    
    // 检查是否已经有用户，如果没有则创建默认用户
    $stmt = $conn->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch();
    
    if ($result['count'] == 0) {
        // 创建默认用户
        $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
        $user_password = password_hash('user123', PASSWORD_DEFAULT);
        
        $conn->exec("
            INSERT INTO users (username, password, is_admin) 
            VALUES 
            ('admin', '$admin_password', 1),
            ('user', '$user_password', 0)
        ");
        
        // 插入一些示例留言
        $conn->exec("
            INSERT INTO messages (username, content) 
            VALUES 
            ('admin', '欢迎来到留言板！'),
            ('user', '这是我的第一条留言')
        ");
        
        error_log("默认用户和留言已创建");
    }
}

// 数据库备份函数
function backupDatabase() {
    $source = __DIR__ . '/database/users.db';
    $backup_dir = __DIR__ . '/database/backups/';
    
    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }
    
    if (file_exists($source)) {
        $backup_file = $backup_dir . 'users_backup_' . date('Y-m-d_H-i-s') . '.db';
        copy($source, $backup_file);
    }
}
?>