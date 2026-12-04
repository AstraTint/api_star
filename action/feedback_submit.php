<?php
session_start();
require_once '../function.php';
require_once '../config.php';

global $conn;

$response = ['success' => false, 'message' => ''];

// 检查数据库连接
if (!$conn || (defined('DB_CONNECT_ERROR') && DB_CONNECT_ERROR)) {
    $response['message'] = '数据库连接失败，请检查配置';
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim($_POST['action'] ?? '');

    // 获取QQ号（从session或post）
    $qq = '';
    if (isset($_SESSION['user_qq']) && !empty($_SESSION['user_qq'])) {
        $qq = $_SESSION['user_qq'];
    }
    if (empty($qq)) {
        $qq = trim($_POST['qq'] ?? '');
    }

    // 处理撤回操作
    if ($action === 'withdraw') {
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            $response['message'] = '参数错误';
        } elseif (empty($qq)) {
            $response['message'] = '请先登录';
        } else {
            // 验证这条反馈属于该用户
            $stmt = mysqli_prepare($conn, "UPDATE feedback SET status = 3 WHERE id = ? AND qq = ? AND status = 0");
            mysqli_stmt_bind_param($stmt, "is", $id, $qq);
            if (mysqli_stmt_execute($stmt) && mysqli_affected_rows($conn) > 0) {
                $response['success'] = true;
                $response['message'] = '反馈已撤回';
            } else {
                $response['message'] = '撤回失败，反馈不存在或已被处理';
            }
        }
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }

    // 处理用户追加回复
    if ($action === 'append_reply') {
        $feedback_id = intval($_POST['feedback_id'] ?? 0);
        $content = trim($_POST['content'] ?? '');

        if ($feedback_id <= 0) {
            $response['message'] = '参数错误';
        } elseif (empty($qq)) {
            $response['message'] = '请先登录';
        } elseif (empty($content)) {
            $response['message'] = '请填写回复内容';
        } elseif (mb_strlen($content) < 5) {
            $response['message'] = '回复内容至少需要5个字符';
        } elseif (mb_strlen($content) > 1000) {
            $response['message'] = '回复内容不能超过1000个字符';
        } else {
            // 验证反馈属于该用户且未关闭/撤回
            $check_stmt = mysqli_prepare($conn, "SELECT id, status FROM feedback WHERE id = ? AND qq = ?");
            mysqli_stmt_bind_param($check_stmt, "is", $feedback_id, $qq);
            mysqli_stmt_execute($check_stmt);
            $check_result = mysqli_stmt_get_result($check_stmt);
            $fb = mysqli_fetch_assoc($check_result);
            mysqli_stmt_close($check_stmt);

            if (!$fb) {
                $response['message'] = '反馈不存在';
            } elseif ($fb['status'] == 2 || $fb['status'] == 3) {
                $response['message'] = '该反馈已关闭或已撤回，无法追加回复';
            } else {
                // 插入回复记录
                $reply_time = date('Y-m-d H:i:s');
                $stmt = mysqli_prepare($conn, "INSERT INTO feedback_reply (feedback_id, type, content, reply_time) VALUES (?, 0, ?, ?)");
                mysqli_stmt_bind_param($stmt, "iss", $feedback_id, $content, $reply_time);

                if (mysqli_stmt_execute($stmt)) {
                    // 如果反馈是已完成状态(1)，自动改回待处理(0)
                    if ($fb['status'] == 1) {
                        $update_stmt = mysqli_prepare($conn, "UPDATE feedback SET status = 0 WHERE id = ?");
                        mysqli_stmt_bind_param($update_stmt, "i", $feedback_id);
                        mysqli_stmt_execute($update_stmt);
                    }
                    $response['success'] = true;
                    $response['message'] = '追加回复成功';
                } else {
                    $response['message'] = '回复失败，请稍后再试';
                }
            }
        }
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }

    // 提交新反馈
    $content = trim($_POST['content'] ?? '');

    if (empty($qq)) {
        $response['message'] = '请填写您的QQ号';
    } elseif (!preg_match('/^[1-9][0-9]{4,14}$/', $qq)) {
        $response['message'] = 'QQ号格式不正确';
    } elseif (empty($content)) {
        $response['message'] = '请填写反馈内容';
    } elseif (mb_strlen($content) < 10) {
        $response['message'] = '反馈内容至少需要10个字符';
    } elseif (mb_strlen($content) > 1000) {
        $response['message'] = '反馈内容不能超过1000个字符';
    } else {
        $ip = getClientIp();
        $stmt = mysqli_prepare($conn, "INSERT INTO feedback (qq, content, ip) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sss", $qq, $content, $ip);

        if (mysqli_stmt_execute($stmt)) {
            $response['success'] = true;
            $response['message'] = '反馈提交成功，感谢您的建议！';
        } else {
            $response['message'] = '提交失败，请稍后再试';
        }
    }
}

header('Content-Type: application/json');
echo json_encode($response);
?>
