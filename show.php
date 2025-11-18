<?php
// ==================== SQLite 数据库配置 ====================
class SQLiteMessageSystem {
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
            $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("INSERT INTO users (username, password, email, is_admin) VALUES (?, ?, ?, ?)");
            $stmt->bindValue(1, 'admin', SQLITE3_TEXT);
            $stmt->bindValue(2, $hashed_password, SQLITE3_TEXT);
            $stmt->bindValue(3, 'admin@example.com', SQLITE3_TEXT);
            $stmt->bindValue(4, 1, SQLITE3_INTEGER);
            $stmt->execute();
            
            $hashed_password = password_hash('user123', PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("INSERT INTO users (username, password, email, is_admin) VALUES (?, ?, ?, ?)");
            $stmt->bindValue(1, 'user', SQLITE3_TEXT);
            $stmt->bindValue(2, $hashed_password, SQLITE3_TEXT);
            $stmt->bindValue(3, 'user@example.com', SQLITE3_TEXT);
            $stmt->bindValue(4, 0, SQLITE3_INTEGER);
            $stmt->execute();
        }
    }
    
    // 添加留言
    public function addMessage($user_id, $username, $content) {
        $stmt = $this->db->prepare("INSERT INTO messages (user_id, username, content, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->bindValue(1, $user_id, SQLITE3_INTEGER);
        $stmt->bindValue(2, $username, SQLITE3_TEXT);
        $stmt->bindValue(3, $content, SQLITE3_TEXT);
        $stmt->bindValue(4, $_SERVER['REMOTE_ADDR'] ?? 'unknown', SQLITE3_TEXT);
        
        return $stmt->execute();
    }
    
    // 获取留言列表（支持搜索和分页）
    public function getMessages($filters = [], $page = 1, $pageSize = 3) {
        $sql = "SELECT m.id, m.username, m.content, m.created_at, m.user_id 
                FROM messages m WHERE 1=1";
        $params = [];
        
        // 处理搜索条件
        if (!empty($filters['user'])) {
            $sql .= " AND m.username LIKE ?";
            $params[] = "%{$filters['user']}%";
        }
        
        if (!empty($filters['time']) && $filters['time'] != 'xz') {
            $targetTime = date('Y-m-d H:i:s', strtotime($filters['time']));
            $sql .= " AND m.created_at >= ?";
            $params[] = $targetTime;
        }
        
        // 处理排序
        $sort = $filters['sort'] ?? '';
        if ($sort == 'asc') {
            $sql .= " ORDER BY m.created_at ASC";
        } else {
            $sql .= " ORDER BY m.created_at DESC"; // 默认降序
        }
        
        // 获取总数
        $countSql = "SELECT COUNT(*) FROM messages m WHERE 1=1";
        $countParams = [];
        
        if (!empty($filters['user'])) {
            $countSql .= " AND m.username LIKE ?";
            $countParams[] = "%{$filters['user']}%";
        }
        
        if (!empty($filters['time']) && $filters['time'] != 'xz') {
            $countSql .= " AND m.created_at >= ?";
            $countParams[] = $targetTime;
        }
        
        $stmt = $this->db->prepare($countSql);
        if (!empty($countParams)) {
            foreach ($countParams as $index => $param) {
                $stmt->bindValue($index + 1, $param, SQLITE3_TEXT);
            }
        }
        $result = $stmt->execute();
        $total = $result->fetchArray(SQLITE3_NUM)[0];
        
        // 分页
        $offset = ($page - 1) * $pageSize;
        $sql .= " LIMIT $pageSize OFFSET $offset";
        
        // 执行查询
        $stmt = $this->db->prepare($sql);
        if (!empty($params)) {
            foreach ($params as $index => $param) {
                $stmt->bindValue($index + 1, $param, SQLITE3_TEXT);
            }
        }
        $result = $stmt->execute();
        
        $messages = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $messages[] = $row;
        }
        
        return [
            'messages' => $messages,
            'total' => $total,
            'pageAll' => ceil($total / $pageSize)
        ];
    }
    
    // 删除留言
    public function deleteMessage($message_id, $user_id, $is_admin = false) {
        if ($is_admin) {
            // 管理员可以删除任何留言
            $stmt = $this->db->prepare("DELETE FROM messages WHERE id = ?");
        } else {
            // 普通用户只能删除自己的留言
            $stmt = $this->db->prepare("DELETE FROM messages WHERE id = ? AND user_id = ?");
            $stmt->bindValue(2, $user_id, SQLITE3_INTEGER);
        }
        $stmt->bindValue(1, $message_id, SQLITE3_INTEGER);
        
        return $stmt->execute();
    }
    
    // 验证用户
    public function verifyUser($username, $password) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ?");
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
$messageDB = new SQLiteMessageSystem();

// ==================== 会话和访问控制 ====================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 检查是否登录
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    header('Location: login.html?error=' . urlencode('请先登录'));
    exit;
}

// 设置当前用户信息
$currentUser = [
    'id' => $_SESSION['user_id'],
    'username' => $_SESSION['username'],
    'is_admin' => $_SESSION['is_admin'] ?? false
];

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['content'])) {
    $user_id = $_SESSION['user_id'];
    $content = trim($_POST['content'] ?? '');
    
    if (empty($content)) {
        header("Location: show.php?message=" . urlencode('留言内容不能为空！') . "&type=error");
        exit;
    } else {
        $content = htmlspecialchars($content);
        
        if ($messageDB->addMessage($user_id, $_SESSION['username'], $content)) {
            header("Location: show.php?message=" . urlencode('留言发布成功！') . "&type=success");
        } else {
            header("Location: show.php?message=" . urlencode('留言发布失败，请重试！') . "&type=error");
        }
        exit;
    }
}

// 检查URL参数中的消息
$showAlert = false;
$alertMessage = '';
$alertType = '';

if (isset($_GET['message']) && isset($_GET['type'])) {
    $showAlert = true;
    $alertMessage = $_GET['message'];
    $alertType = $_GET['type'];
}

// 获取搜索参数
$filters = [
    'user' => $_GET['user'] ?? '',
    'time' => $_GET['addtime'] ?? 'xz',
    'sort' => $_GET['sort'] ?? ''
];

$currentPage = $_GET['page'] ?? 1;

// 获取留言数据
$result = $messageDB->getMessages($filters, $currentPage, 3);
$messages = $result['messages'];
$total = $result['total'];
$pageAll = $result['pageAll'];

// 构建搜索URL
$searchUrl = '';
if (!empty($filters['user'])) {
    $searchUrl .= '&user=' . urlencode($filters['user']);
}
if (!empty($filters['time']) && $filters['time'] != 'xz') {
    $searchUrl .= '&addtime=' . urlencode($filters['time']);
}
if (!empty($filters['sort'])) {
    $searchUrl .= '&sort=' . urlencode($filters['sort']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>留言板 - SQLite版本</title>
    <link rel="stylesheet" href="./global.css">
    <style>
    /* 保持你原有的所有CSS样式不变 */
    .alert-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 1000;
    }

    .alert-box {
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        text-align: center;
        min-width: 300px;
    }

    .alert-success {
        border-left: 5px solid #4caf87ff;
    }

    .alert-error {
        border-left: 5px solid #f44336;
    }

    .alert-message {
        font-size: 16px;
        margin-bottom: 20px;
        color: #333;
    }

    .alert-close {
        background: #4caf7cff;
        color: white;
        border: none;
        padding: 8px 20px;
        border-radius: 5px;
        cursor: pointer;
        font-size: 14px;
    }

    .alert-error .alert-close {
        background: #f44336;
    }
    
    a {
        color: #90EE90;
        text-decoration: none;
    }
    a:hover {
        color: #7CFC00;
        text-decoration: underline;
    }

    table {
        border-collapse: collapse;
        font-family: Arial, sans-serif;
        background-color: #e8f5e8;
    }

    .even-row{
        color: #e0f2e0;
    }
    .odd-row{
        background-color:#e8f5e8;
    }

    tr:hover{
        background-color: #d4edd4!important;
    }
    
    thead tr{
         background-color: #c8e6c9!important;
    }
    
    tfoot tr {
        background-color: #d8edd8 !important;
    }
            
    th, td {
        padding: 10px;
        border: 1px solid #b2d8b2;
        text-align: left;
    }
            
    th {
        color: #1b5e20;
    }
            
    td a {
        color: #2e7d32;
        margin: 0 5px;
        font-weight: bold;
    }
            
    td a:hover {
        color: #1b5e20;
        text-decoration: underline;
    }
            
    caption h2 {
        color: #1b5e20;
        padding: 10px;
    }
            
    td[colspan="5"] {
        background-color: #d8edd8;
        padding: 15px;
    }
            
    input[type="search"], select {
        border: 1px solid #b2d8b2;
        padding: 5px;
        border-radius: 3px;
    }
            
    input[type="submit"], input[type="button"] {
        background-color: #4caf50;
        color: white;
        border: none;
        padding: 5px 10px;
        border-radius: 3px;
        cursor: pointer;
    }
            
    input[type="submit"]:hover, input[type="button"]:hover {
        background-color: #45a049;
    }
            
    tfoot a {
        color: #2e7d32;
        font-weight: bold;
    }
            
    tfoot a:hover {
        color: #1b5e20;
        text-decoration: underline;
    }
    
    .profile-btn {
        background-color: #4caf50;
        color: white;
        border: none;
        padding: 8px 15px;
        border-radius: 5px;
        cursor: pointer;
        font-size: 14px;
        font-weight: bold;
        text-decoration: none;
        display: inline-block;
        margin-left: 10px;
    }
    
    .profile-btn:hover {
        background-color: #45a049;
        text-decoration: none;
        color: white;
    }
    
    .message {
        padding: 10px;
        margin: 10px 0;
        border-radius: 5px;
        text-align: center;
        font-weight: bold;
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
    </style>
</head>
<body>
    <div id="one">
        <table border="1" width="800" align="center">
            <caption><h2>查看留言 (SQLite版本)</h2></caption>
            <thead>
                <tr align="left">
                    <td colspan="5">
                        <form method="get" action="">
                            <input type="search" name="user" placeholder="用户名" value="<?php echo htmlspecialchars($filters['user']); ?>">&nbsp;&nbsp;
                            留言时间
                            <select name="addtime">
                                <?php
                                $timeOptions = [
                                    'xz' => '--请选择--',
                                    '-1 day' => '一天内',
                                    '-1 week' => '一周内',
                                    '-1 month' => '一月内'
                                ];
                                foreach($timeOptions as $value => $label) {
                                    $selected = ($filters['time'] == $value) ? 'selected' : '';
                                    echo '<option value="'.$value.'" '.$selected.'>'.$label.'</option>';
                                }
                                ?>
                            </select>&nbsp;&nbsp;
                            <input type="submit" value="查询"/>&nbsp;&nbsp;
                            <a href="?"><input type="button" value="重置"></a>&nbsp;&nbsp;
                            <a href="?sort=desc<?php echo $searchUrl; ?>"><input type="button" value="↑"></a>&nbsp;&nbsp;
                            <a href="?sort=asc<?php echo $searchUrl; ?>"><input type="button" value="↓"></a>
                        </form>
                    </td>
                </tr>
                <tr>
                    <th>编号</th>
                    <th>用户名</th>
                    <th>留言内容</th>
                    <th>留言时间</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($messages) > 0): ?>
                    <?php $startNumber = ($currentPage - 1) * 3 + 1; ?>
                    <?php foreach($messages as $index => $message): ?>
                        <tr>
                            <td><?php echo $startNumber + $index; ?></td>
                            <td><?php echo htmlspecialchars($message['username']); ?></td>
                            <td><?php echo htmlspecialchars($message['content']); ?></td>
                            <td><?php echo $message['created_at']; ?></td>
                            <td>
                                <?php if ($currentUser['is_admin'] || $message['username'] === $currentUser['username']): ?>
                                    <a href="./del.php?id=<?php echo $message['id']; ?>" class="action-link" onclick="return confirm('确定要删除这条留言吗？')">删除</a>|
                                    <a href="update.php?id=<?php echo $message['id']; ?>" class="action-link">修改</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align: center;">暂无留言</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" align="center">
                        <?php
                        $_SESSION['form_access_token'] = bin2hex(random_bytes(16));
                        echo '<a href="message_form.php?token=' . $_SESSION['form_access_token'] . '">继续添加留言</a>';
                        
                        $_SESSION['profile_access_token'] = bin2hex(random_bytes(16));
                        echo '<a href="profile.php?token=' . $_SESSION['profile_access_token'] . '" class="profile-btn">个人主页</a>';
                        ?>
                    </td>
                    <td colspan="3" align="right">
                        <?php echo $total.'条/当前'.$currentPage.'页/共'.$pageAll.'页&nbsp;'; ?>
                        <a href="?page=1<?php echo $searchUrl; ?>">首页</a>&nbsp;&nbsp;
                        <a href="?page=<?php echo max(1, $currentPage-1).$searchUrl; ?>">上一页</a>&nbsp;&nbsp;
                        <a href="?page=<?php echo min($pageAll, $currentPage+1).$searchUrl; ?>">下一页</a>&nbsp;&nbsp;
                        <a href="?page=<?php echo $pageAll.$searchUrl; ?>">尾页</a>
                    </td>
                </tr>
            </tfoot>
        </table>

        <script>
        // 显示弹窗函数
        function showAlert(message, type) {
            const overlay = document.createElement('div');
            overlay.className = 'alert-overlay';
            
            const alertBox = document.createElement('div');
            alertBox.className = `alert-box ${type === 'success' ? 'alert-success' : 'alert-error'}`;
            
            alertBox.innerHTML = `
                <div class="alert-message">${message}</div>
                <button class="alert-close" onclick="closeAlert()">确定</button>
            `;
            
            overlay.appendChild(alertBox);
            document.body.appendChild(overlay);
            
            setTimeout(closeAlert, 3000);
        }

        function closeAlert() {
            const overlay = document.querySelector('.alert-overlay');
            if (overlay) {
                overlay.remove();
            }
        }

        // 页面加载完成后检查是否需要显示弹窗
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($showAlert): ?>
                showAlert('<?php echo $alertMessage; ?>', '<?php echo $alertType; ?>');
                
                <?php if ($alertType === 'success'): ?>
                    const contentTextarea = document.getElementById('content');
                    if (contentTextarea) {
                        contentTextarea.value = '';
                    }
                <?php endif; ?>
            <?php endif; ?>
        });
        </script>
    </div>
</body>
</html>

<?php
// 关闭数据库连接
$messageDB->close();
?>