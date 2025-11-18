<?php
// access_control2.php

// 启动会话
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * 检查用户是否已登录
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * 检查用户是否是管理员
 */
function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

/**
 * 检查页面访问权限
 */
function checkPageAccess($page) {
    // 如果用户已登录，允许访问
    if (isLoggedIn()) {
        return true;
    }
    
    // 如果是登录页面本身，允许访问
    if (strpos($page, 'login.html') !== false || strpos($page, 'login.php') !== false) {
        return true;
    }
    
    return false;
}


/**
 * 设置登录引用（在登录成功后调用）
 */
function setLoginReference() {
    $_SESSION['login_reference'] = true;
    $_SESSION['login_time'] = time();
}

/**
 * 获取当前用户名
 */
function getCurrentUsername() {
    return $_SESSION['username'] ?? '';
}

/**
 * 获取当前用户ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}
?>
