<?php
// message_form.php - 只用于发布留言

// ==================== SQLite 数据库配置 ====================
class SQLiteMessageDB {
    private $db;
    
    public function __construct() {
        // 创建 SQLite 数据库文件
        $this->db = new SQLite3('xinyu_messages.db');
        $this->createTables();
    }
    
    private function createTables() {
        // 创建留言表
        $this->db->exec("CREATE TABLE IF NOT EXISTS messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            username VARCHAR(50) NOT NULL,
            content TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            ip_address VARCHAR(45)
        )");
        
        // 创建用户表（如果不存在）
        $this->db->exec("CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            email VARCHAR(100),
            is_admin BOOLEAN DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        
        // 插入默认用户（如果不存在）
        $result = $this->db->query("SELECT COUNT(*) as count FROM users");
        $row = $result->fetchArray();
        
        if ($row['count'] == 0) {
            $this->db->exec("INSERT INTO users (username, password, email, is_admin) 
                           VALUES ('admin', 'admin123', 'admin@example.com', 1)");
            $this->db->exec("INSERT INTO users (username, password, email, is_admin) 
                           VALUES ('user', 'user123', 'user@example.com', 0)");
            $this->db->exec("INSERT INTO users (username, password, email, is_admin) 
                           VALUES ('test', 'test123', 'test@example.com', 0)");
        }
    }
    
    // 添加留言
    public function addMessage($user_id, $username, $content) {
        $stmt = $this->db->prepare("INSERT INTO messages (user_id, username, content, ip_address) 
                                   VALUES (:user_id, :username, :content, :ip)");
        $stmt->bindValue(':user_id', $user_id, SQLITE3_INTEGER);
        $stmt->bindValue(':username', $username, SQLITE3_TEXT);
        $stmt->bindValue(':content', $content, SQLITE3_TEXT);
        $stmt->bindValue(':ip', $_SERVER['REMOTE_ADDR'] ?? 'unknown', SQLITE3_TEXT);
        
        return $stmt->execute();
    }
    
    public function close() {
        $this->db->close();
    }
}

// ==================== 会话和访问控制 ====================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 检查用户是否已登录
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html?error=' . urlencode('请先登录以发布留言'));
    exit;
}

// 创建数据库实例
$messageDB = new SQLiteMessageDB();

// 处理留言发布
$message_success = '';
$message_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $content = trim($_POST['content'] ?? '');
    if (empty($content)) {
        $message_error = '留言内容不能为空！';
    } else {
        if ($messageDB->addMessage($_SESSION['user_id'], $_SESSION['username'], $content)) {
            $message_success = '留言发布成功！';
            // 清空表单内容
            $_POST['content'] = '';
        } else {
            $message_error = '留言发布失败，请重试！';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>发布留言 - 心语宝阁</title>
    <style>
        body {
            font-family: 'Microsoft YaHei', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .user-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .user-welcome {
            font-size: 16px;
            color: #333;
        }
        .user-actions a {
            margin-left: 10px;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            font-weight: bold;
            color: white;
        }
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
        }
        label {
            display: block;
            margin: 10px 0 5px;
            font-weight: bold;
            color: #333;
        }
        textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Microsoft YaHei';
            box-sizing: border-box;
            resize: vertical;
            min-height: 150px;
        }
        textarea:focus {
            border-color: #667eea;
            outline: none;
        }
        input[type="submit"] {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            width: 100%;
            margin-top: 10px;
        }
        input[type="submit"]:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .alert {
            padding: 12px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .btn {
            display: inline-block;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            text-align: center;
            flex: 1;
            transition: all 0.3s ease;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-secondary {
            background: #94ebb8;
            color: white;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- 用户信息栏 -->
        <div class="user-info">
            <div class="user-welcome">
                欢迎，<?php echo htmlspecialchars($_SESSION['username']); ?>！
                <?php if ($_SESSION['is_admin'] ?? false): ?>
                    <span style="background: #ff9800; color: white; padding: 2px 8px; border-radius: 10px; font-size: 12px; margin-left: 10px;">管理员</span>
                <?php endif; ?>
            </div>
            <div class="user-actions">
                <a href="logout.php" style="background-color: #fe906f;" onclick="return confirm('确定要退出登录吗？')">退出登录</a>
            </div>
        </div>

        <!-- 发布留言表单 -->
        <h1>📝 发布留言</h1>
        
        <?php if ($message_success): ?>
            <div class="alert alert-success"><?php echo $message_success; ?></div>
        <?php endif; ?>
        
        <?php if ($message_error): ?>
            <div class="alert alert-error"><?php echo $message_error; ?></div>
        <?php endif; ?>
        
        <form method="post">
            <label>当前用户：</label>
            <div style="padding: 10px; background-color: #e8f5e8; border-radius: 5px; margin-bottom: 15px; font-weight: bold;">
                <?php echo htmlspecialchars($_SESSION['username']); ?>
            </div>
            
            <label for="content">留言内容：</label>
            <textarea id="content" name="content" placeholder="请输入您的留言内容（最多500字）" required maxlength="500"><?php echo htmlspecialchars($_POST['content'] ?? ''); ?></textarea>
            
            <input type="submit" value="发布留言"/>
        </form>
        
        <!-- 操作按钮 -->
        <div class="action-buttons">
            <a href="show.php" class="btn btn-secondary">📋 查看全部留言</a>
            <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-primary">🔄 刷新页面</a>
        </div>
    </div>
</body>
</html>

<?php
// 关闭数据库连接
$messageDB->close();
?>