<?php
session_start();

// 检查管理员权限
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    die('权限不足');
}

$message = '';

try {
    // 直接连接 xinyu_messages.db 数据库
    $db_file = __DIR__ . '/xinyu_messages.db';
    
    // 确保数据库文件存在
    if (!file_exists($db_file)) {
        die("数据库文件不存在");
    }
    
    $db = new SQLite3($db_file);
    $db->enableExceptions(true);
    
    // 添加用户
    if (isset($_POST['add_user'])) {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $is_admin = isset($_POST['is_admin']) ? 1 : 0;
        
        if (!empty($username) && !empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $db->prepare("INSERT INTO users (username, password, is_admin) VALUES (?, ?, ?)");
            $stmt->bindValue(1, $username, SQLITE3_TEXT);
            $stmt->bindValue(2, $hashed_password, SQLITE3_TEXT);
            $stmt->bindValue(3, $is_admin, SQLITE3_INTEGER);
            
            if ($stmt->execute()) {
                $message = "用户添加成功";
            } else {
                $message = "添加失败";
            }
        }
    }
    
    // 删除用户
    if (isset($_GET['delete'])) {
        $user_id = (int)$_GET['delete'];
        if ($user_id != $_SESSION['user_id']) { // 不能删除自己
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bindValue(1, $user_id, SQLITE3_INTEGER);
            
            if ($stmt->execute()) {
                $message = "用户删除成功";
            } else {
                $message = "删除失败";
            }
        } else {
            $message = "不能删除当前登录用户";
        }
    }
    
    // 获取所有用户
    $result = $db->query("SELECT id, username, is_admin, created_at FROM users ORDER BY id");
    $users = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $users[] = $row;
    }
    
} catch (Exception $e) {
    $message = "数据库错误: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>用户管理</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        table { 
            border-collapse: collapse; 
            width: 100%; 
            margin: 20px 0;
        }
        th, td { 
            border: 1px solid #ddd; 
            padding: 12px; 
            text-align: left; 
        }
        th { 
            background-color: #4caf50; 
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        tr:hover {
            background-color: #f1f1f1;
        }
        .form-group {
            margin: 15px 0;
        }
        input[type="text"], input[type="password"] {
            padding: 8px;
            margin: 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
            width: 200px;
        }
        button {
            background-color: #4caf50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin: 5px;
        }
        button:hover {
            background-color: #45a049;
        }
        .message {
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .admin-badge {
            background-color: #ff9800;
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
            margin-left: 5px;
        }
        .current-user {
            background-color: #e3f2fd;
            font-weight: bold;
        }
        .actions a {
            color: #d32f2f;
            text-decoration: none;
            margin: 0 5px;
        }
        .actions a:hover {
            text-decoration: underline;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 15px;
            background-color: #2196F3;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .back-link:hover {
            background-color: #1976D2;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>👥 用户管理</h2>
        
        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, '成功') !== false ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <div class="form-group">
            <h3>➕ 添加用户</h3>
            <form method="post">
                <input type="text" name="username" placeholder="用户名" required>
                <input type="password" name="password" placeholder="密码" required>
                <label>
                    <input type="checkbox" name="is_admin" style="margin-left: 10px;"> 管理员权限
                </label>
                <button type="submit" name="add_user">添加用户</button>
            </form>
        </div>
        
        <h3>📋 用户列表 (共 <?php echo count($users); ?> 个用户)</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>用户名</th>
                    <th>角色</th>
                    <th>创建时间</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr class="<?php echo $user['id'] == $_SESSION['user_id'] ? 'current-user' : ''; ?>">
                    <td><?php echo $user['id']; ?></td>
                    <td>
                        <?php echo htmlspecialchars($user['username']); ?>
                        <?php if ($user['id'] == $_SESSION['user_id']): ?>
                            <span style="color: #2196F3; margin-left: 5px;">(当前用户)</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($user['is_admin']): ?>
                            <span class="admin-badge">管理员</span>
                        <?php else: ?>
                            普通用户
                        <?php endif; ?>
                    </td>
                    <td><?php echo $user['created_at']; ?></td>
                    <td class="actions">
                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                            <a href="?delete=<?php echo $user['id']; ?>" onclick="return confirm('确定要删除用户 <?php echo htmlspecialchars($user['username']); ?> 吗？此操作不可恢复！')">
                                删除
                            </a>
                        <?php else: ?>
                            <span style="color: #666;">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <a href="show.php" class="back-link">← 返回主页面</a>
    </div>
</body>
</html>

<?php
// 关闭数据库连接
if (isset($db)) {
    $db->close();
}
?>