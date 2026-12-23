<?php

/* Copyright (c) 2026 灵思.  SPDX-License-Identifier: MIT AND LicenseRef-Commons-Clause */

if(!file_exists('install/install.lock')){
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    $installUrl = htmlspecialchars($scheme . '://' . $host . $dir . '/install');
?>
<!DOCTYPE html>
<html lang="zh-cn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>灵思发卡 - 安装引导</title>
    <style>
    * { box-sizing: border-box; }
    body {
        margin: 0;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', 'PingFang SC', 'Microsoft YaHei', sans-serif;
        color: #1a365d;
        background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
        background-attachment: fixed;
    }
    .bg-orb {
        position: fixed;
        border-radius: 50%;
        filter: blur(70px);
        pointer-events: none;
        z-index: 0;
    }
    .orb-1 { width: 320px; height: 320px; top: -80px; left: -60px; background: rgba(147, 197, 253, 0.55); }
    .orb-2 { width: 280px; height: 280px; bottom: -90px; right: -50px; background: rgba(59, 130, 246, 0.35); }
    .tip-card {
        position: relative;
        z-index: 1;
        width: 100%;
        max-width: 440px;
        padding: 40px 34px 32px;
        text-align: center;
        background: rgba(255, 255, 255, 0.55);
        border: 1px solid rgba(255, 255, 255, 0.75);
        border-radius: 24px;
        box-shadow: 0 20px 50px rgba(31, 38, 135, 0.18);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        animation: rise .5s ease both;
    }
    @keyframes rise {
        from { opacity: 0; transform: translateY(16px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .tip-icon {
        width: 64px;
        height: 64px;
        margin: 0 auto 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 18px;
        background: linear-gradient(135deg, #93c5fd, #3b82f6);
        box-shadow: 0 10px 24px rgba(59, 130, 246, 0.35);
    }
    .tip-icon svg { width: 32px; height: 32px; stroke: #fff; }
    .tip-title { margin: 0 0 8px; font-size: 22px; font-weight: 700; letter-spacing: .5px; }
    .tip-sub { margin: 0 0 22px; font-size: 14px; color: #4a6fa5; line-height: 1.7; }
    .tip-url {
        display: block;
        margin: 0 0 22px;
        padding: 12px 14px;
        font-family: 'SFMono-Regular', Consolas, 'Courier New', monospace;
        font-size: 13px;
        color: #2563eb;
        background: rgba(59, 130, 246, 0.08);
        border: 1px dashed rgba(59, 130, 246, 0.35);
        border-radius: 12px;
        word-break: break-all;
    }
    .tip-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        padding: 13px 20px;
        font-size: 15px;
        font-weight: 600;
        color: #fff;
        text-decoration: none;
        border-radius: 14px;
        background: linear-gradient(135deg, #93c5fd, #3b82f6);
        box-shadow: 0 8px 20px rgba(59, 130, 246, 0.35);
        transition: transform .2s ease, box-shadow .2s ease;
    }
    .tip-btn:hover { transform: translateY(-2px); box-shadow: 0 12px 26px rgba(59, 130, 246, 0.45); }
    .tip-btn svg { width: 16px; height: 16px; stroke: #fff; }
    .tip-note { margin: 18px 0 0; font-size: 12px; color: #6b86ad; line-height: 1.6; }
    </style>
</head>
<body>
<div class="bg-orb orb-1"></div>
<div class="bg-orb orb-2"></div>

<div class="tip-card">
    <div class="tip-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="2" y="5" width="20" height="14" rx="3"></rect>
            <line x1="2" y1="10" x2="22" y2="10"></line>
        </svg>
    </div>
    <h1 class="tip-title">灵思发卡</h1>
    <p class="tip-sub">程序还没安装，请访问以下地址完成安装</p>
    <code class="tip-url"><?php echo $installUrl; ?></code>
    <a class="tip-btn" href="install/index.php?do=1">
        <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"></circle>
            <polygon points="10 8 16 12 10 16 10 8" fill="#fff" stroke="none"></polygon>
        </svg>
        进入安装向导
    </a>
    <p class="tip-note">按向导完成环境检查与数据库配置即可使用</p>
</div>
</body>
</html>
<?php
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>灵思发卡</title>
</head>
<body>
    灵思发卡系统已安装 <a href="admin/">进入后台管理</a>
</body>
</html>
