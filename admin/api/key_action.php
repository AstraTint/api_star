<?php
require_once __DIR__ . '/../function.php';
checkLogin();

header('Content-Type: application/json; charset=utf-8');

$action = $_POST['action'] ?? '';
$id = intval($_POST['id'] ?? 0);

if (empty($id) || !in_array($action, ['approve', 'reject', 'delete'])) {
    echo json_encode(['success' => false, 'message' => '参数错误']);
    exit;
}

switch ($action) {
    case 'approve':
        $stmt = mysqli_prepare($conn, "UPDATE api_key SET status = 1 WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true, 'message' => '审核通过', 'status' => 1]);
        } else {
            echo json_encode(['success' => false, 'message' => '审核失败']);
        }
        break;

    case 'reject':
        $stmt = mysqli_prepare($conn, "UPDATE api_key SET status = 2 WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true, 'message' => '已拒绝', 'status' => 2]);
        } else {
            echo json_encode(['success' => false, 'message' => '操作失败']);
        }
        break;

    case 'delete':
        $stmt = mysqli_prepare($conn, "DELETE FROM api_key WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true, 'message' => '删除成功']);
        } else {
            echo json_encode(['success' => false, 'message' => '删除失败']);
        }
        break;
}
