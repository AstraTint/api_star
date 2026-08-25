<?php
require_once '../function.php';
require_once '../config.php';

global $conn;

$response = ['success' => false, 'message' => ''];

if (mysqli_connect_errno() || !$conn) {
    $response['message'] = '数据库连接失败';
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim($_POST['name'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $avatar = trim($_POST['avatar'] ?? '');
        $ip = getClientIp();

    if (empty($name)) {
        $response['message'] = '请填写网站名称';
    } elseif (mb_strlen($name) > 100) {
        $response['message'] = '网站名称不能超过100个字符';
    } elseif (empty($url)) {
        $response['message'] = '请填写网站地址';
    } elseif (!filter_var($url, FILTER_VALIDATE_URL)) {
        $response['message'] = '网站地址格式不正确';
    } elseif (empty($avatar)) {
        $response['message'] = '请填写网站头像URL';
    } elseif (!filter_var($avatar, FILTER_VALIDATE_URL)) {
        $response['message'] = '网站头像URL格式不正确';
    } elseif (mb_strlen($description) > 500) {
        $response['message'] = '网站描述不能超过500个字符';
    } else {
        $check_stmt = mysqli_prepare($conn, "SELECT id FROM friend_links WHERE url = ?");
        mysqli_stmt_bind_param($check_stmt, "s", $url);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $response['message'] = '该网站已经申请过友链';
        } else {
            $create_time = date('Y-m-d H:i:s');
            $status = 0;
            $sort = 0;

            $stmt = mysqli_prepare($conn, "
                INSERT INTO friend_links 
                (name, url, description, email, avatar, ip, status, sort, create_time) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            mysqli_stmt_bind_param($stmt, "ssssssiss",
                $name,
                $url,
                $description,
                $email,
                $avatar,
                $ip,
                $status,
                $sort,
                $create_time
            );

            if (mysqli_stmt_execute($stmt)) {
                $response['success'] = true;
                $response['message'] = '申请提交成功，等待审核！';
            } else {
                $response['message'] = '提交失败：' . mysqli_error($conn);
            }

            mysqli_stmt_close($stmt);
        }
        mysqli_stmt_close($check_stmt);
    }
}

header('Content-Type: application/json');
echo json_encode($response);
?>
