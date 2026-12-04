<?php
require_once __DIR__ . '/../function.php';
require_once __DIR__ . '/../../function.php';
checkLogin();

global $conn;

$response = ['success' => false, 'message' => ''];

// 检查数据库连接（去掉不存在的常量，只判断真实连接）
if (!$conn || mysqli_connect_errno()) {
    $response['message'] = '数据库连接失败，请检查配置';
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'review':
            if (isset($_POST['id']) && is_numeric($_POST['id']) && isset($_POST['status']) && is_numeric($_POST['status'])) {
                $id = intval($_POST['id']);
                $status = intval($_POST['status']);
                
                $stmt = mysqli_prepare($conn, "UPDATE friend_links SET status = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "ii", $status, $id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $response['success'] = true;
                    $response['message'] = $status === 1 ? '已通过该友链申请' : '已拒绝该友链申请';
                } else {
                    $response['message'] = '审核操作失败：' . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
            } else {
                $response['message'] = '参数错误';
            }
            break;
            
        case 'delete':
            if (isset($_POST['id']) && is_numeric($_POST['id'])) {
                $id = intval($_POST['id']);
                
                $stmt = mysqli_prepare($conn, "DELETE FROM friend_links WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "i", $id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $response['success'] = true;
                    $response['message'] = '删除成功';
                } else {
                    $response['message'] = '删除失败：' . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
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
