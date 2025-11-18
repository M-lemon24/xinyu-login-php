<?php
// update.php - 修改留言（SQLite版本）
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
$updateSuccess = false;
$error = '';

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
        header('Location: show.php?error=' . urlencode('没有修改权限'));
        exit;
    }
    
    // 处理表单提交修改
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $content = trim($_POST['content'] ?? '');
        
        if (empty($content)) {
            $error = '留言内容不能为空';
        } else {
            // 使用 SQLite3 预处理语句更新
            $updateStmt = $db->prepare("UPDATE messages SET content = ? WHERE id = ?");
            $updateStmt->bindValue(1, $content, SQLITE3_TEXT);
            $updateStmt->bindValue(2, $id, SQLITE3_INTEGER);
            
            if ($updateStmt->execute()) {
                $updateSuccess = true;
                // 更新本地消息内容用于显示
                $message['content'] = $content;
            } else {
                $error = '修改失败，请重试';
            }
        }
    }
    
} catch(Exception $e) {
    $error = '数据库错误: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>修改留言</title>
    <style>
        body {
            background-color: #e8f5e8;
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 30px auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            border: 2px solid #c8e6c9;
        }
        
        h1 {
            color: #1b5e20;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
            text-align: center;
        }
        
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
            text-align: center;
        }
        
        .message-info {
            background-color: #f9fdf9;
            border: 1px solid #c8e6c9;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .message-meta {
            color: #666;
            font-size: 14px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            color: #2e7d32;
            font-weight: bold;
            display: block;
            margin-bottom: 8px;
            font-size: 16px;
        }
        
        textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #b2d8b2;
            border-radius: 5px;
            font-size: 14px;
            box-sizing: border-box;
            background-color: #f9fdf9;
            transition: border-color 0.3s ease;
            outline: none;
            resize: vertical;
            min-height: 150px;
            font-family: Arial, sans-serif;
            line-height: 1.5;
        }
        
        textarea:focus {
            border-color: #4caf50;
            background-color: #ffffff;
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
            min-width: 120px;
        }
        
        .btn-primary {
            background-color: #4caf50;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #45a049;
        }
        
        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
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
        
        .char-count {
            text-align: right;
            color: #666;
            font-size: 14px;
            margin-top: 5px;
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
        <h1>📝 修改留言</h1>
        
        <?php if (($_SESSION['is_admin'] ?? false) && $message['username'] !== $_SESSION['username']): ?>
        <div class="admin-notice">
            <strong>管理员操作：</strong> 您正在修改其他用户的留言
        </div>
        <?php endif; ?>
        
        <?php if ($updateSuccess): ?>
        <div class="success-message">
            ✅ 留言修改成功！<a href="show.php" style="color: #155724; text-decoration: underline; margin-left: 10px;">查看所有留言</a>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="error-message">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="message-info">
            <div class="message-meta">
                <strong>留言ID：</strong> #<?php echo $message['id']; ?><br>
                <strong>作者：</strong> <?php echo htmlspecialchars($message['username']); ?><br>
                <strong>发布时间：</strong> <?php echo $message['created_at']; ?>
            </div>
        </div>
        
        <form method="post" action="">
            <div class="form-group">
                <label for="content">留言内容：</label>
                <textarea id="content" name="content" placeholder="请输入留言内容..." required><?php echo htmlspecialchars($message['content']); ?></textarea>
                <div class="char-count">
                    <span id="charCount">0</span> 字符
                </div>
            </div>
            
            <div class="btn-group">
                <button type="submit" class="btn btn-primary">更新留言</button>
                <a href="show.php" class="btn btn-secondary">取消返回</a>
            </div>
        </form>
    </div>

    <script>
        // 字符计数功能
        const textarea = document.getElementById('content');
        const charCount = document.getElementById('charCount');
        
        // 初始化字符计数
        charCount.textContent = textarea.value.length;
        
        // 实时更新字符计数
        textarea.addEventListener('input', function() {
            charCount.textContent = this.value.length;
        });
        
        // 表单提交前验证
        document.querySelector('form').addEventListener('submit', function(e) {
            const content = textarea.value.trim();
            if (content.length === 0) {
                e.preventDefault();
                alert('留言内容不能为空！');
                textarea.focus();
            }
        });
    </script>
</body>
</html>

<?php
// 关闭数据库连接
if (isset($db)) {
    $db->close();
}
?>