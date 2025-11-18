<?php
// profile.php - 个人主页 (SQLite版本)

require_once 'access_control2.php';

// 启动会话
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 严格的访问控制
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    header('Location: login.html?error=' . urlencode('请先登录以访问个人主页'));
    exit;
}

// 令牌验证 - 防止直接URL访问
$expected_token = $_SESSION['profile_access_token'] ?? '';
$received_token = $_GET['token'] ?? '';

if (empty($expected_token) || $expected_token !== $received_token) {
    error_log("安全警告: 直接URL访问尝试 - profile.php - 用户: " . $_SESSION['username']);
    header('Location: show.php?error=' . urlencode('请通过页面上的"个人主页"按钮访问'));
    exit;
}

// 清除已使用的令牌
unset($_SESSION['profile_access_token']);

// 获取要查看的用户名
$profileUser = $_GET['user'] ?? ($_SESSION['username'] ?? '');

if (empty($profileUser)) {
    header('Location: login.html');
    exit;
}

// SQLite 数据库配置
try {
    // 改为使用 xinyu_messages.db
    $db_file = __DIR__ . '/xinyu_messages.db';
    
    // 确保数据库文件存在
    if (!file_exists($db_file)) {
        die("数据库文件不存在，请先初始化系统");
    }
    
    $pdo = new PDO("sqlite:" . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // 获取用户的所有留言
    $sql = "SELECT * FROM messages WHERE username = ? ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$profileUser]);
    $userMessages = $stmt->fetchAll();
    
    // 统计留言数量
    $messageCount = count($userMessages);
    
    // 获取用户邮箱
    $emailSql = "SELECT email FROM users WHERE username = ?";
    $emailStmt = $pdo->prepare($emailSql);
    $emailStmt->execute([$profileUser]);
    $userEmail = $emailStmt->fetchColumn();
    
} catch(PDOException $e) {
    die("数据库错误: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($profileUser); ?>的个人主页</title>
    <style>
        body {
            background-color: #e8f5e8;
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            border: 2px solid #c8e6c9;
        }
        
        .profile-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #c8e6c9;
        }
        
        .profile-stats {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin: 20px 0;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
            background-color: #e8f5e8;
            border-radius: 8px;
            min-width: 100px;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #50a756ff;
        }
        
        .message-item {
            background-color: #f9fdf9;
            border: 1px solid #c8e6c9;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .message-time {
            color: #666;
            font-size: 14px;
            margin-top: 10px;
        }
        
        .btn {
            display: inline-block;
            background-color: #5bac5eff;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            margin: 5px;
            font-weight: bold;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn:hover {
            background-color: #5ba25eff;
        }
        
        .btn-admin {
            background-color: #ff9800;
        }
        
        .btn-admin:hover {
            background-color: #f57c00;
        }
        
        .logout-btn {
            background-color: #ff5722;
        }
        
        .logout-btn:hover {
            background-color: #e64a19;
        }
        
        .user-actions {
            margin-top: 15px;
        }
        
        .success-message {
            background-color: #d4edda;
            color: #425145ff;
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
            text-align: center;
        }
        
        /* 新增：用户信息样式 */
        .user-info-item {
            margin: 5px 0;
            font-size: 16px;
        }
        
        .user-email {
            color: #1976d2;
            font-weight: bold;
        }
        
        .admin-section {
            margin: 20px 0;
            padding: 15px;
            background-color: #fff3e0;
            border: 1px solid #ffcc80;
            border-radius: 8px;
        }
        
        .admin-section h3 {
            color: #e65100;
            margin-top: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- 用户信息栏 -->
        <?php if (isLoggedIn()): ?>
<div style="background-color: #4caf50; color: white; padding: 15px 20px; border-radius: 5px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
    <div style="font-weight: bold;">
        当前用户：<?php echo htmlspecialchars($_SESSION['username']); ?>
        <?php if (isAdmin()): ?>
            <span style="background: #ff9800; padding: 2px 8px; border-radius: 10px; font-size: 12px; margin-left: 10px;">管理员</span>
        <?php endif; ?>
    </div>
    <div>
        <a href="message_form.php" class="btn" style="background-color: #2196F3;">发布留言</a>
        <a href="show.php" class="btn" style="background-color: #FF9800;">查看所有留言</a>
        <a href="logout.php" class="btn" style="background-color: #ff3c00ff;" onclick="return confirm('确定要退出登录吗？')">退出登录</a>
    </div>
</div>
<?php endif; ?>
        
        <div class="profile-header">
            <h1><?php echo htmlspecialchars($profileUser); ?>的个人主页</h1>
            
            <!-- 显示用户邮箱 -->
            <div style="margin: 15px 0; padding: 10px; background-color: #e3f2fd; border-radius: 5px; border: 1px solid #bbdefb;">
                <div class="user-info-item">
                    <strong>用户名：</strong> <?php echo htmlspecialchars($profileUser); ?>
                </div>
                <?php if ($userEmail): ?>
                <div class="user-info-item">
                    <strong>邮箱：</strong> <span class="user-email"><?php echo htmlspecialchars($userEmail); ?></span>
                </div>
                <?php else: ?>
                <div class="user-info-item">
                    <strong>邮箱：</strong> <span style="color: #666;">未设置</span>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="profile-stats">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $messageCount; ?></div>
                    <div>留言数量</div>
                </div>
            </div>
            
            <!-- 管理员功能区 -->
            <?php if (isAdmin()): ?>
            <div class="admin-section">
                <h3>👑 管理员功能</h3>
                <div class="user-actions">
                    <a href="user_manager.php" class="btn btn-admin">用户管理</a>
                    <a href="show.php" class="btn">查看所有留言</a>
                    <?php if ($_SESSION['username'] === $profileUser): ?>
                        <a href="message_form.php" class="btn">发布新留言</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="user-actions">
                <a href="show.php" class="btn">查看所有留言</a>
                <?php if ($_SESSION['username'] === $profileUser): ?>
                    <a href="message_form.php" class="btn">发布新留言</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <h2>留言记录</h2>
        
        <?php if ($messageCount > 0): ?>
            <?php foreach ($userMessages as $message): ?>
                <div class="message-item">
                    <p><?php echo nl2br(htmlspecialchars($message['content'])); ?></p>
                    <div class="message-time">
                        发布于：<?php echo $message['created_at']; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align: center; color: #666; padding: 40px;">
                该用户还没有发布任何留言
            </p>
        <?php endif; ?>
    </div>
</body>
</html>