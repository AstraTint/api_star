<?php
/**
 * API 限流（2026-12-04 新增）
 *
 * 背景：后台「API 限流」设置项（api_rate_limit / api_rate_limit_window）
 * 一直只被保存到配置里，代码里从未执行 —— 实测连续 80 次请求 0 次限流，
 * 等于这个开关是装饰品。
 *
 * 本文件通过 .user.ini 的 auto_prepend_file 挂载到所有 PHP 请求，
 * 但只对 /API/ 开头的请求生效，管理后台、api_tester、detail.php 都不受影响。
 *
 * 设计原则：**失败一律放行**（fail-open）。
 * 限流器本身出任何问题都不能让站点不可用。
 */

// 只处理 API 目录下的请求
$__rl_script = $_SERVER['SCRIPT_NAME'] ?? '';
if (strpos($__rl_script, '/API/') !== 0) {
    return;
}

// 任何异常都跳过限流
try {
    $__rl_cfg_file = __DIR__ . '/Cache/config.json';
    if (!is_file($__rl_cfg_file)) return;

    $__rl_cfg = @json_decode((string)@file_get_contents($__rl_cfg_file), true);
    if (!is_array($__rl_cfg)) return;

    $__rl_limit  = (int)($__rl_cfg['api_rate_limit'] ?? 0);
    $__rl_window = (int)($__rl_cfg['api_rate_limit_window'] ?? 60);

    // 0 或负数 = 不限流
    if ($__rl_limit <= 0) return;
    if ($__rl_window < 1) $__rl_window = 60;
    if ($__rl_window > 3600) $__rl_window = 3600;

    // 白名单 IP（可在配置里用 anti_crawler_whitelist 复用，逗号分隔）
    $__rl_ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $__rl_white = trim((string)($__rl_cfg['anti_crawler_whitelist'] ?? ''));
    if ($__rl_white !== '' && $__rl_ip !== '') {
        foreach (preg_split('/[,\s]+/', $__rl_white) as $__w) {
            if ($__w !== '' && ($__w === $__rl_ip || fnmatch($__w, $__rl_ip))) {
                return;   // 白名单直接放行
            }
        }
    }

    // 计数文件：每个 IP 一个，按窗口分段
    $__rl_dir = rtrim(sys_get_temp_dir(), '/') . '/api_rate_limit';
    if (!is_dir($__rl_dir)) {
        @mkdir($__rl_dir, 0700, true);
    }
    if (!is_dir($__rl_dir) || !is_writable($__rl_dir)) return;   // 不能写就放行

    $__rl_file = $__rl_dir . '/' . md5($__rl_ip) . '.json';
    $__rl_now  = time();

    // 低开销的读-改-写，加锁避免并发丢计数
    $__rl_fp = @fopen($__rl_file, 'c+');
    if (!$__rl_fp) return;   // 打不开就放行

    $__rl_count = 0;
    $__rl_start = $__rl_now;
    $__rl_blocked = false;

    if (@flock($__rl_fp, LOCK_EX)) {
        $__rl_raw = stream_get_contents($__rl_fp);
        $__rl_data = $__rl_raw ? @json_decode($__rl_raw, true) : null;

        if (is_array($__rl_data) && isset($__rl_data['start'], $__rl_data['count'])) {
            $__rl_start = (int)$__rl_data['start'];
            // 窗口过期则重新计数
            if ($__rl_now - $__rl_start >= $__rl_window) {
                $__rl_start = $__rl_now;
                $__rl_count = 0;
            } else {
                $__rl_count = (int)$__rl_data['count'];
            }
        }

        if ($__rl_count >= $__rl_limit) {
            $__rl_blocked = true;        // 超限：不再自增，直接拦
        } else {
            $__rl_count++;
        }

        @ftruncate($__rl_fp, 0);
        @rewind($__rl_fp);
        @fwrite($__rl_fp, json_encode(['start' => $__rl_start, 'count' => $__rl_count]));
        @fflush($__rl_fp);
        @flock($__rl_fp, LOCK_UN);
    }
    @fclose($__rl_fp);

    // 偶尔清理过期文件（1% 概率，避免每次都扫目录）
    if (mt_rand(1, 100) === 1) {
        $__rl_old = glob($__rl_dir . '/*.json');
        if (is_array($__rl_old)) {
            foreach ($__rl_old as $__f) {
                if (@filemtime($__f) < $__rl_now - 7200) @unlink($__f);
            }
        }
    }

    if ($__rl_blocked) {
        $__rl_retry = max(1, $__rl_window - ($__rl_now - $__rl_start));
        http_response_code(429);
        header('Content-Type: application/json; charset=utf-8');
        header('Retry-After: ' . $__rl_retry);
        echo json_encode([
            'code'    => -429,
            'status'  => 'error',
            'msg'     => '请求过于频繁，请稍后再试',
            'limit'   => $__rl_limit,
            'window'  => $__rl_window,
            'retry_after' => $__rl_retry,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

} catch (\Throwable $__e) {
    // 限流器出错一律放行，不影响接口可用性
    return;
}
