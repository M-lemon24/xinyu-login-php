<?php
session_start();

// 获取用户名用于显示退出消息
$username = $_SESSION['username'] ?? '用户';

// 销毁所有会话数据
session_unset();
session_destroy();

// 重定向到登录页面并显示退出成功消息
header('Location: login.html?logout=success&user=' . urlencode($username));
exit();
?>