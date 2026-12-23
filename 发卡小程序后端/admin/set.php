<?php

/* Copyright (c) 2026 灵思.  SPDX-License-Identifier: MIT AND LicenseRef-Commons-Clause */

error_reporting(0);
include('../includes/common.php');
include_once '../Api/wechatConfig.php';
// 数据库配置优先，兼容旧版本只写在文件里的值
if (!empty($conf['appid'])) $appid = $conf['appid'];
if (!empty($conf['secret'])) $secret = $conf['secret'];
$title = '后台管理';
include('./head.php');
if ($islogin != 1) {
    exit('<script language=\'javascript\'>window.location.href=\'./login.php\';</script>');
}
echo '<div class="container">
    <div class="row">
        <div class="col-12">
            <div class="glass-card fade-in-up mb-4">
                <div class="d-flex align-items-center">
                    <i class="fas fa-cog fa-2x text-primary me-3"></i>
                    <div>
                        <h2 class="mb-1">系统设置</h2>
                        <p class="text-muted mb-0">配置小程序参数和系统设置</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
';
$mod = (isset($_GET['mod']) ? $_GET['mod'] : NULL);
if ($mod == 'site_n' && $_POST['do'] == 'submit') {
    $xcx_name = $_POST['xcx_name'];
    $adVideoId = $_POST['adVideoId'];
    $adVideoTip = $_POST['adVideoTip'];
    $examine = $_POST['examine'];
    $appid = $_POST['appid'];
    $secret = $_POST['secret'];
    $user = $_POST['user'];
    $pwd = $_POST['pwd'];
    $gl1 = $_POST['gl1'];
    $appid1 = $_POST['appid1'];
    $path1 = $_POST['path1'];
    $glimg1 = $_POST['glimg1'];
    $gl2 = $_POST['gl2'];
    $appid2 = $_POST['appid2'];
    $path2 = $_POST['path2'];
    $glimg2 = $_POST['glimg2'];
    $daily_video_limit = $_POST['daily_video_limit'];
    $interval_video_limit = $_POST['interval_video_limit'];
    $interval_minutes = $_POST['interval_minutes'];
    $icp_number = $_POST['icp_number'];
    $tab = (isset($_POST['tab']) && in_array($_POST['tab'], array('basic', 'video', 'admin'), true)) ? $_POST['tab'] : 'basic';

    if ($xcx_name == NULL) {
        flash_set('必填项不能为空！', 'warning');
        flash_redirect('./set.php?mod=site#' . $tab);
    }
    // 微信配置统一保存到数据库，避免把 AppSecret 写入源码目录；
    // Api/wechatConfig.php 仅保留环境变量回退与占位配置
    saveSetting('appid', $appid);
    saveSetting('secret', $secret);
    saveSetting('daily_video_limit', $daily_video_limit);
    saveSetting('interval_video_limit', $interval_video_limit);
    saveSetting('interval_minutes', $interval_minutes);
    saveSetting('icp_number', $icp_number);
    saveSetting('xcx_name', $xcx_name);
    saveSetting('examine', $examine);
    saveSetting('adVideoId', $adVideoId);
    saveSetting('adVideoTip', $adVideoTip);
    saveSetting('admin_user', $user);
    saveSetting('gl1', $gl1);
    saveSetting('appid1', $appid1);
    saveSetting('path1', $path1);
    saveSetting('glimg1', $glimg1);
    saveSetting('gl2', $gl2);
    saveSetting('appid2', $appid2);
    saveSetting('path2', $path2);
    saveSetting('glimg2', $glimg2);
    if (!empty($pwd)) {
        saveSetting('admin_pass', $pwd);
    }
    flash_set('修改成功！', 'success');
    flash_redirect('./set.php?mod=site#' . $tab);
} else {
    if ($mod == 'site') {
        $glimg1_val = isset($conf['glimg1']) ? $conf['glimg1'] : '';
        $glimg2_val = isset($conf['glimg2']) ? $conf['glimg2'] : '';
        $glimg1_esc = htmlspecialchars($glimg1_val, ENT_QUOTES, 'UTF-8');
        $glimg2_esc = htmlspecialchars($glimg2_val, ENT_QUOTES, 'UTF-8');
        echo '<div class="glass-card fade-in-up">
            <form action="./set.php?mod=site_n" method="post">
                <input type="hidden" name="do" value="submit"/>
                <input type="hidden" name="tab" id="activeTab" value="basic"/>

                <ul class="nav nav-tabs mb-4" id="settingTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="basic-tab" data-bs-toggle="tab" data-bs-target="#basic" type="button" role="tab">
                            <i class="fas fa-cog me-2"></i>基础设置
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="video-tab" data-bs-toggle="tab" data-bs-target="#video" type="button" role="tab">
                            <i class="fas fa-video me-2"></i>视频设置
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="admin-tab" data-bs-toggle="tab" data-bs-target="#admin" type="button" role="tab">
                            <i class="fas fa-user-shield me-2"></i>管理员设置
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="settingTabsContent">
                    <div class="tab-pane fade show active" id="basic" role="tabpanel">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">小程序名称</label>
                                <input type="text" name="xcx_name" value="' . $conf['xcx_name'] . '" class="form-control" required/>
                                <div class="form-text">显示在小程序中的名称</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">卡密获取方式</label>
                                <select class="form-control" name="examine">
                                    <option value="1"' . ($conf['examine'] == 1 ? ' selected' : '') . '>观看视频后直接获取</option>
                                    <option value="2"' . ($conf['examine'] == 2 ? ' selected' : '') . '>观看视频后直接获取</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">微信小程序AppID</label>
                                <input type="text" name="appid" value="' . $appid . '" class="form-control no-focus-highlight"/>
                                <div class="form-text">微信小程序的AppID</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">微信小程序Secret</label>
                                <input type="text" name="secret" value="' . $secret . '" class="form-control"/>
                                <div class="form-text">微信小程序的Secret</div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12 mb-3">
                                <label class="form-label">备案号</label>
                                <input type="text" name="icp_number" value="' . (isset($conf['icp_number']) ? $conf['icp_number'] : '') . '" class="form-control" placeholder="请输入网站备案号"/>
                                <div class="form-text">将显示在页面底部</div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="video" role="tabpanel">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">激励视频ID</label>
                                <input type="text" name="adVideoId" value="' . $conf['adVideoId'] . '" class="form-control"/>
                                <div class="form-text">微信小程序激励视频广告ID</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">每日观看限制</label>
                                <input type="number" name="daily_video_limit" value="' . (isset($conf['daily_video_limit']) ? $conf['daily_video_limit'] : '10') . '" class="form-control" min="1"/>
                                <div class="form-text">用户每天最多可观看的次数</div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">时间段观看限制</label>
                                <input type="number" name="interval_video_limit" value="' . (isset($conf['interval_video_limit']) ? $conf['interval_video_limit'] : '3') . '" class="form-control" min="1"/>
                                <div class="form-text">指定时间段内最多观看次数</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">时间段限制（分钟）</label>
                                <input type="number" name="interval_minutes" value="' . (isset($conf['interval_minutes']) ? $conf['interval_minutes'] : '30') . '" class="form-control" min="1"/>
                                <div class="form-text">时间段限制，单位为分钟</div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12 mb-3">
                                <label class="form-label">未观看完视频提示</label>
                                <input type="text" name="adVideoTip" value="' . $conf['adVideoTip'] . '" class="form-control"/>
                                <div class="form-text">用户未观看完视频时的提示内容</div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="admin" role="tabpanel">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">管理员用户名</label>
                                <input type="text" name="user" value="' . $conf['admin_user'] . '" class="form-control"/>
                                <div class="form-text">管理员登录用户名</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">管理员密码</label>
                                <input type="password" name="pwd" class="form-control" placeholder="留空则不修改"/>
                                <div class="form-text">留空则不修改当前密码</div>
                            </div>
                        </div>

                        <h5 class="mb-3">
                            <i class="fas fa-mobile-alt me-2"></i>关联小程序设置
                        </h5>

                        <div class="card mb-3">
                            <div class="card-header">
                                <h6 class="mb-0">推荐小程序 1</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">小程序名称</label>
                                        <input type="text" name="gl1" value="' . $conf['gl1'] . '" class="form-control" placeholder="请输入小程序名称"/>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">AppID</label>
                                        <input type="text" name="appid1" value="' . $conf['appid1'] . '" class="form-control appid-input no-focus-highlight" placeholder="wx1234567890abcdef"/>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">路径</label>
                                        <input type="text" name="path1" value="' . $conf['path1'] . '" class="form-control" placeholder="pages/index/index"/>
                                        <div class="form-text">选填，留空则跳转目标小程序首页</div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">图片</label>
                                        <div class="input-group">
                                            <input type="text" name="glimg1" id="glimg1" value="' . $glimg1_esc . '" class="form-control" placeholder="https://example.com/image.png"/>
                                            <input type="file" id="glimg1_file" accept="image/jpeg,image/jpg,image/png,image/gif" style="display:none;"/>
                                            <button type="button" class="btn btn-outline-primary" id="glimg1_upload">
                                                <i class="fas fa-upload me-1"></i>上传图片
                                            </button>
                                        </div>
                                        <div class="form-text">可直接填写图片URL或点击右侧上传，上传后请点击底部「保存设置」；建议尺寸 1200×400 px</div>
                                        <img id="glimg1_preview" src="' . $glimg1_esc . '" class="img-fluid rounded border mt-2' . ($glimg1_val === '' ? ' d-none' : '') . '" style="max-height:120px;max-width:100%;" alt="推荐小程序1图片预览"/>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card mb-3">
                            <div class="card-header">
                                <h6 class="mb-0">推荐小程序 2</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">小程序名称</label>
                                        <input type="text" name="gl2" value="' . $conf['gl2'] . '" class="form-control" placeholder="请输入小程序名称"/>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">AppID</label>
                                        <input type="text" name="appid2" value="' . $conf['appid2'] . '" class="form-control appid-input no-focus-highlight" placeholder="wx1234567890abcdef"/>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">路径</label>
                                        <input type="text" name="path2" value="' . $conf['path2'] . '" class="form-control" placeholder="pages/index/index"/>
                                        <div class="form-text">选填，留空则跳转目标小程序首页</div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">图片</label>
                                        <div class="input-group">
                                            <input type="text" name="glimg2" id="glimg2" value="' . $glimg2_esc . '" class="form-control" placeholder="https://example.com/image.png"/>
                                            <input type="file" id="glimg2_file" accept="image/jpeg,image/jpg,image/png,image/gif" style="display:none;"/>
                                            <button type="button" class="btn btn-outline-primary" id="glimg2_upload">
                                                <i class="fas fa-upload me-1"></i>上传图片
                                            </button>
                                        </div>
                                        <div class="form-text">可直接填写图片URL或点击右侧上传，上传后请点击底部「保存设置」；建议尺寸 1200×400 px</div>
                                        <img id="glimg2_preview" src="' . $glimg2_esc . '" class="img-fluid rounded border mt-2' . ($glimg2_val === '' ? ' d-none' : '') . '" style="max-height:120px;max-width:100%;" alt="推荐小程序2图片预览"/>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <button type="button" class="btn btn-secondary" onclick="history.back()">
                        <i class="fas fa-arrow-left me-1"></i>返回
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>保存设置
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function bindGlimgUpload(name) {
    var $input = $("#" + name);
    var $file = $("#" + name + "_file");
    var $button = $("#" + name + "_upload");
    var $preview = $("#" + name + "_preview");

    function refreshPreview() {
        var url = $.trim($input.val());
        if (url) {
            $preview.attr("src", url).removeClass("d-none");
        } else {
            $preview.attr("src", "").addClass("d-none");
        }
    }

    $button.on("click", function () {
        $file.trigger("click");
    });

    $input.on("input change", refreshPreview);

    $file.on("change", function () {
        var fileObj = this.files && this.files[0];
        if (!fileObj) return;
        var allowedTypes = ["image/jpeg", "image/jpg", "image/png", "image/gif"];
        if ($.inArray(fileObj.type, allowedTypes) === -1) {
            flashTip("只允许上传图片文件（jpg、png、gif）", "warning");
            $file.val("");
            return;
        }
        if (fileObj.size > 5 * 1024 * 1024) {
            flashTip("图片大小不能超过5MB", "warning");
            $file.val("");
            return;
        }
        var formData = new FormData();
        formData.append("file", fileObj);
        $button.prop("disabled", true).html("<i class=\"fas fa-spinner fa-spin me-1\"></i>上传中");
        $.ajax({
            url: "ajax.php?act=uploadimg",
            data: formData,
            type: "POST",
            dataType: "json",
            cache: false,
            processData: false,
            contentType: false,
            success: function (data) {
                if (data && data.code == 0) {
                    $input.val(data.url).trigger("input");
                    flashTip("上传图片成功", "success");
                } else {
                    flashTip(data && data.msg ? data.msg : "上传失败", "danger");
                }
            },
            error: function () {
                flashTip("服务器错误", "danger");
            },
            complete: function () {
                $button.prop("disabled", false).html("<i class=\"fas fa-upload me-1\"></i>上传图片");
                $file.val("");
            }
        });
    });
}

$(document).ready(function() {
    bindGlimgUpload("glimg1");
    bindGlimgUpload("glimg2");

    var hash = location.hash.substring(1);
    if (/^(basic|video|admin)$/.test(hash)) {
        var tabBtn = $("button[data-bs-toggle=\'tab\'][data-bs-target=\'#" + hash + "\']");
        if (tabBtn.length) new bootstrap.Tab(tabBtn[0]).show();
    }

    $("button[data-bs-toggle=\'tab\']").on("shown.bs.tab", function (e) {
        $(e.target.getAttribute("data-bs-target")).find(".fade-in-up").each(function(index) {
            $(this).css("animation-delay", (index * 0.05) + "s");
        });
    });

    var items = $("select[default]");
    for (i = 0; i < items.length; i++) {
        $(items[i]).val($(items[i]).attr("default") || 0);
    }

    $("form").on("submit", function(e) {
        var activeBtn = $("#settingTabs button[data-bs-toggle=\'tab\'].active");
        $("#activeTab").val(activeBtn.length ? activeBtn.attr("data-bs-target").substring(1) : "basic");
        var requiredFields = $(this).find("[required]");
        var isValid = true;

        requiredFields.each(function() {
            if (!$(this).val()) {
                $(this).addClass("is-invalid");
                isValid = false;
            } else {
                $(this).removeClass("is-invalid");
            }
        });

        if (!isValid) {
            e.preventDefault();
            alert("请填写所有必填项！");
        }
    });
});
</script>

<style>
/* 取消特定输入框的蓝色高亮效果 */
.no-focus-highlight:focus {
    border-color: var(--border) !important;
    box-shadow: none !important;
    outline: none !important;
}

.no-focus-highlight:focus-visible {
    border-color: var(--border) !important;
    box-shadow: none !important;
    outline: none !important;
}

.no-focus-highlight:active,
.no-focus-highlight:focus:active {
    border-color: var(--border) !important;
    box-shadow: none !important;
}
</style>';

        echo '</div>';
    }
}

include './footer.php';
?>
