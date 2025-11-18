<?php
// del.php - 删除留言（SQLite版本）
require_once 'access_control2.php';

// 启动会话
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 检查是否登录
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    header('Location: login.html');
    exit;
}

$id = $_GET['id'] ?? 0;

if (!$id) {
    header('Location: show.php?error=' . urlencode('无效的参数'));
    exit;
}

// SQLite 数据库配置
try {
    $db_file = __DIR__ . '/xinyu_messages.db';
    
    // 确保数据库文件存在
    if (!file_exists($db_file)) {
        die("数据库文件不存在，请先初始化系统");
    }
    
    $db = new SQLite3($db_file);
    $db->enableExceptions(true);
    
    // 获取留言信息
    $checkStmt = $db->prepare("SELECT id, user_id, username, content, created_at FROM messages WHERE id = ?");
    $checkStmt->bindValue(1, $id, SQLITE3_INTEGER);
    $result = $checkStmt->execute();
    $message = $result->fetchArray(SQLITE3_ASSOC);
    
    if (!$message) {
        header('Location: show.php?error=' . urlencode('留言不存在'));
        exit;
    }
    
    // 权限检查：管理员或留言作者本人
    $is_admin = $_SESSION['is_admin'] ?? false;
    if (!$is_admin && $message['username'] !== $_SESSION['username']) {
        header('Location: show.php?error=' . urlencode('没有删除权限'));
        exit;
    }
    
    // 处理删除确认
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $confirm = $_POST['confirm'] ?? '';
        if ($confirm === 'yes') {
            // 执行删除
            $deleteStmt = $db->prepare("DELETE FROM messages WHERE id = ?");
            $deleteStmt->bindValue(1, $id, SQLITE3_INTEGER);
            
            if ($deleteStmt->execute()) {
                header('Location: show.php?message=' . urlencode('留言删除成功') . '&type=success');
            } else {
                header('Location: show.php?message=' . urlencode('留言删除失败') . '&type=error');
            }
            exit;
        } else {
            header('Location: show.php');
            exit;
        }
    }
    
} catch(Exception $e) {
    die("数据库错误: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>确认删除留言</title>
    <style>
        body {
            background-color: #e8f5e8;
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
        }
        
        .container {
            max-width: 600px;
            margin: 50px auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            border: 2px solid #c8e6c9;
        }
        
        h1 {
            color: #d32f2f;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .warning-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #ffcdd2;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .message-info {
            background-color: #f9fdf9;
            border: 1px solid #c8e6c9;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .message-content {
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 10px;
        }
        
        .message-meta {
            color: #666;
            font-size: 14px;
            border-top: 1px solid #e0e0e0;
            padding-top: 10px;
        }
        
        .btn-group {
            text-align: center;
            margin-top: 30px;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            margin: 0 10px;
            transition: background-color 0.3s ease;
        }
        
        .btn-danger {
            background-color: #d32f2f;
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #c62828;
        }
        
        .btn-secondary {
            background-color: #757575;
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #616161;
        }
        
        form {
            margin: 0;
        }
        
        .admin-notice {
            background-color: #fff3e0;
            color: #e65100;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            text-align: center;
            border: 1px solid #ffcc80;
        }
        
        .user-info {
            background-color: #4caf50;
            color: white;
            padding: 15px 20px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .user-welcome {
            font-weight: bold;
        }
        
        .user-actions a {
            margin-left: 10px;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            font-weight: bold;
            color: white;
            background-color: #2196F3;
        }
    </style>
</head>
<body>
    <!-- 用户信息栏 -->
    <div class="user-info">
        <div class="user-welcome">
            当前用户：<?php echo htmlspecialchars($_SESSION['username']); ?>
            <?php if ($_SESSION['is_admin'] ?? false): ?>
                <span style="background: #ff9800; padding: 2px 8px; border-radius: 10px; font-size: 12px; margin-left: 10px;">管理员</span>
            <?php endif; ?>
        </div>
        <div class="user-actions">
            <a href="show.php">查看留言</a>
            <a href="message_form.php">发布留言</a>
            <a href="logout.php" onclick="return confirm('确定要退出登录吗？')">退出登录</a>
        </div>
    </div>

    <div class="container">
        <h1>⚠️ 确认删除留言</h1>
        
        <?php if (($_SESSION['is_admin'] ?? false) && $message['username'] !== $_SESSION['username']): ?>
        <div class="admin-notice">
            <strong>管理员操作：</strong> 您正在删除其他用户的留言
        </div>
        <?php endif; ?>
        
        <div class="warning-message">
            <strong>警告：</strong> 此操作不可恢复！确定要删除这条留言吗？
        </div>
        
        <div class="message-info">
            <div class="message-content">
                <strong>留言内容：</strong><br>
                <?php echo nl2br(htmlspecialchars($message['content'])); ?>
            </div>
            <div class="message-meta">
                <strong>作者：</strong> <?php echo htmlspecialchars($message['username']); ?><br>
                <strong>发布时间：</strong> <?php echo $message['created_at']; ?><br>
                <strong>留言ID：</strong> <?php echo $message['id']; ?>
            </div>
        </div>
        
        <div class="btn-group">
            <form method="post" style="display: inline;">
                <input type="hidden" name="confirm" value="yes">
                <button type="submit" class="btn btn-danger">确认删除</button>
            </form>
            <a href="show.php" class="btn btn-secondary">取消返回</a>
        </div>
    </div>
</body>
</html>

<?php
// 关闭数据库连接
if (isset($db)) {
    $db->close();
}
?>