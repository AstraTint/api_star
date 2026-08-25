<?php
require_once '../function.php';
require_once '../../function.php';
checkLogin();

global $conn;

$response = ['success' => false, 'message' => ''];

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
                mysqli_query($conn, "DELETE FROM api_list WHERE id = {$id}");
                mysqli_query($conn, "DELETE FROM api_count WHERE api_id = {$id}");
                mysqli_query($conn, "DELETE FROM api_cache WHERE api_id = {$id}");
                $response['success'] = true;
                $response['message'] = '删除成功';
            } else {
                $response['message'] = '参数错误';
            }
            break;
            
        case 'status':
            if (isset($_POST['id']) && is_numeric($_POST['id']) && isset($_POST['status']) && is_numeric($_POST['status'])) {
                $id = intval($_POST['id']);
                $status = intval($_POST['status']);
                mysqli_query($conn, "UPDATE api_list SET status = {$status} WHERE id = {$id}");
                $response['success'] = true;
                $response['message'] = '状态修改成功';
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