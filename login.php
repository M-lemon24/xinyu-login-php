<?php
session_start();
// 启用错误显示用于调试
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    // 检查 access_control2.php 是否存在
    if (!file_exists('access_control2.php')) {
        throw new Exception('访问控制文件 access_control2.php 不存在');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // 验证输入
        if (empty($username) || empty($password)) {
            header('Location: login.html?login_error=' . urlencode('用户名和密码不能为空'));
            exit;
        }
        
        // 直接连接 xinyu_messages.db 数据库
        $db_file = __DIR__ . '/xinyu_messages.db';
        
        // 确保数据库文件存在
        if (!file_exists($db_file)) {
            throw new Exception('数据库文件不存在');
        }
        
        // 使用 SQLite3 连接数据库
        $db = new SQLite3($db_file);
        $db->enableExceptions(true);
        
        // 查询用户
        $sql = "SELECT id, username, password, is_admin FROM users WHERE username = ?";
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            throw new Exception('SQL准备失败');
        }
        
        $stmt->bindValue(1, $username, SQLITE3_TEXT);
        $result = $stmt->execute();
        $user = $result->fetchArray(SQLITE3_ASSOC);
        
        if ($user) {
            // 验证密码
            if (password_verify($password, $user['password'])) {
                // 登录成功
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['is_admin'] = (bool)$user['is_admin'];
                $_SESSION['login_reference'] = true;
                $_SESSION['login_time'] = time();
                
                // 设置访问控制
                require_once 'access_control2.php';
                if (function_exists('setLoginReference')) {
                    setLoginReference();
                }
                
                // 授予初始访问权限
                $_SESSION['allowed_pages'] = ['show.php'];
                
                // 记录登录日志
                error_log("用户登录成功: " . $user['username'] . " - IP: " . $_SERVER['REMOTE_ADDR']);
                
                // 关闭数据库连接
                $db->close();
                
                header('Location: show.php');
                exit;
            } else {
                // 密码错误
                error_log("密码错误尝试: " . $username . " - IP: " . $_SERVER['REMOTE_ADDR']);
                $db->close();
                header('Location: login.html?login_error=' . urlencode('密码错误'));
                exit;
            }
        } else {
            // 用户不存在
            error_log("用户不存在尝试: " . $username . " - IP: " . $_SERVER['REMOTE_ADDR']);
            $db->close();
            header('Location: login.html?login_error=' . urlencode('用户不存在'));
            exit;
        }
    } else {
        // 非POST请求，重定向到登录页面
        header('Location: login.html');
        exit;
    }
    
} catch (Exception $e) {
    // 记录详细错误信息
    error_log("登录过程错误: " . $e->getMessage());
    
    // 关闭数据库连接（如果存在）
    if (isset($db)) {
        $db->close();
    }
    
    // 显示友好的错误信息或重定向
    header('Location: login.html?login_error=' . urlencode('系统暂时不可用，请稍后重试'));
    exit;
}
?>