<?php

/* Copyright (c) 2026 灵思.  SPDX-License-Identifier: MIT AND LicenseRef-Commons-Clause */

ob_start();
@header('Content-Type: text/html; charset=UTF-8');
?>
    <!DOCTYPE html>
    <html lang="zh-cn">
    <head>
        <meta charset="utf-8"/>
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no"/>
        <meta name="description" content="灵思发卡小程序管理后台"/>
        <meta name="author" content="灵思"/>
        <title><?php echo $title ?> - 灵思发卡系统管理后台</title>

        <script>document.documentElement.dataset.theme = localStorage.getItem('fkxcx_theme') || 'light';</script>

        <link href="./assets/vendor/bootstrap.min.css" rel="stylesheet"/>

        <link href="./assets/vendor/fontawesome-all.min.css" rel="stylesheet"/>

        <link href="./assets/css/admin-glassmorphism.css?v=20261218a" rel="stylesheet"/>

        <script src="./assets/vendor/jquery.min.js"></script>
        <script src="./assets/vendor/bootstrap.bundle.min.js"></script>

        <script>
            $(document).ready(function() {
                $('.fade-in-up').each(function(index) {
                    $(this).css('animation-delay', (index * 0.1) + 's');
                });

                function applyThemeIcon() {
                    var dark = document.documentElement.dataset.theme === 'dark';
                    $('#themeToggle i').removeClass('fa-moon fa-sun').addClass(dark ? 'fa-sun' : 'fa-moon');
                }
                $('#themeToggle').on('click', function() {
                    var next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
                    document.documentElement.dataset.theme = next;
                    try { localStorage.setItem('fkxcx_theme', next); } catch(e) {}
                    applyThemeIcon();
                });
                applyThemeIcon();
            });

            // 统一提示条：Ajax 操作结果与 Flash 提示共用同一套样式
            function flashTip(msg, type) {
                type = type || 'info';
                var wrap = document.getElementById('flashTipWrap');
                if (!wrap) {
                    wrap = document.createElement('div');
                    wrap.id = 'flashTipWrap';
                    wrap.style.cssText = 'position:fixed;top:70px;left:50%;transform:translateX(-50%);z-index:9999;display:flex;flex-direction:column;gap:8px;min-width:260px;max-width:90%;';
                    document.body.appendChild(wrap);
                }
                var el = document.createElement('div');
                el.className = 'alert alert-' + type + ' flash-alert alert-dismissible';
                el.setAttribute('role', 'alert');
                el.textContent = msg;
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn-close';
                btn.setAttribute('data-bs-dismiss', 'alert');
                el.appendChild(btn);
                wrap.appendChild(el);
                setTimeout(function() {
                    if (window.bootstrap) bootstrap.Alert.getOrCreateInstance(el).close();
                }, 2500);
            }
        </script>
    </head>
<body class="admin-page">
<?php if ($islogin == 1) { $cur = basename($_SERVER['PHP_SELF']); ?>
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="./">
                <i class="fas fa-credit-card me-2"></i>
                <span>灵思发卡系统管理中心</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                    aria-controls="navbarNav" aria-expanded="false" aria-label="切换导航">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link<?php echo $cur == 'index.php' ? ' active' : ''; ?>" href="./">
                            <i class="fas fa-home me-1"></i>平台首页
                        </a>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle<?php echo in_array($cur, array('classlist.php', 'fakalist.php', 'fakakms.php')) ? ' active' : ''; ?>" href="#" id="cardManageDropdown" role="button"
                           data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-th-large me-1"></i>卡密管理
                        </a>
                        <ul class="dropdown-menu glass-card">
                            <li><a class="dropdown-item" href="./classlist.php">
                                <i class="fas fa-list me-2"></i>卡密商品
                            </a></li>
                            <li><a class="dropdown-item" href="./fakalist.php">
                                <i class="fas fa-warehouse me-2"></i>库存管理
                            </a></li>
                            <li><a class="dropdown-item" href="./fakakms.php?my=add">
                                <i class="fas fa-plus me-2"></i>添加卡密
                            </a></li>
                        </ul>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link<?php echo $cur == 'ulist.php' ? ' active' : ''; ?>" href="./ulist.php">
                            <i class="fas fa-users me-1"></i>用户信息
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link<?php echo $cur == 'set.php' ? ' active' : ''; ?>" href="./set.php?mod=site">
                            <i class="fas fa-cog me-1"></i>系统设置
                        </a>
                    </li>

                    <li class="nav-item">
                        <button type="button" class="nav-link theme-toggle" id="themeToggle" title="切换暗/白模式" aria-label="切换暗/白模式">
                            <i class="fas fa-moon"></i>
                        </button>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link text-danger" href="./login.php?logout">
                            <i class="fas fa-sign-out-alt me-1"></i>退出登录
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
<?php flash_render(); } ?>
