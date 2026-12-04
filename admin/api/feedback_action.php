<?php
require_once __DIR__ . '/../function.php';
require_once __DIR__ . '/../../function.php';
checkLogin();

global $conn;

$response = ['success' => false, 'message' => ''];

// 检查数据库连接
if (DB_CONNECT_ERROR || !$conn) {
    $response['message'] = '数据库连接失败，请检查配置';
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'delete':
            if (isset($_POST['id']) && is_numeric($_POST['id'])) {
                $id = intval($_POST['id']);
                // 同时删除回复记录
                mysqli_query($conn, "DELETE FROM feedback_reply WHERE feedback_id = ?");
                $stmt = mysqli_prepare($conn, "DELETE FROM feedback WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "i", $id);
                if (mysqli_stmt_execute($stmt)) {
                    $response['success'] = true;
                    $response['message'] = '删除成功';
                } else {
                    $response['message'] = '删除失败';
                }
            } else {
                $response['message'] = '参数错误';
            }
            break;
            
        case 'status':
            if (isset($_POST['id']) && is_numeric($_POST['id']) && isset($_POST['status']) && is_numeric($_POST['status'])) {
                $id = intval($_POST['id']);
                $status = intval($_POST['status']);
                $stmt = mysqli_prepare($conn, "UPDATE feedback SET status = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "ii", $status, $id);
                if (mysqli_stmt_execute($stmt)) {
                    $response['success'] = true;
                    $response['message'] = $status == 1 ? '已标记为完成' : '已关闭';
                } else {
                    $response['message'] = '状态修改失败';
                }
            } else {
                $response['message'] = '参数错误';
            }
            break;
            
        case 'reply':
            if (isset($_POST['id']) && is_numeric($_POST['id'])) {
                $id = intval($_POST['id']);
                $reply = trim($_POST['reply'] ?? '');
                
                if (empty($reply)) {
                    $response['message'] = '请填写回复内容';
                } else {
                    $reply_time = date('Y-m-d H:i:s');
                    // 插入回复记录到 feedback_reply 表
                    $stmt = mysqli_prepare($conn, "INSERT INTO feedback_reply (feedback_id, type, content, reply_time) VALUES (?, 1, ?, ?)");
                    mysqli_stmt_bind_param($stmt, "iss", $id, $reply, $reply_time);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        // 同步更新 feedback 表的 reply 和 reply_time（保留兼容旧版显示）
                        $update_stmt = mysqli_prepare($conn, "UPDATE feedback SET reply = ?, reply_time = ? WHERE id = ?");
                        mysqli_stmt_bind_param($update_stmt, "ssi", $reply, $reply_time, $id);
                        mysqli_stmt_execute($update_stmt);
                        
                        $response['success'] = true;
                        $response['message'] = '回复成功';
                    } else {
                        $response['message'] = '回复失败';
                    }
                }
            } else {
                $response['message'] = '参数错误';
            }
            break;
            
        default:
            $response['message'] = '无效操作';
            break;
    }
}

header('Content-Type: application/json');
echo json_encode($response);
?>
