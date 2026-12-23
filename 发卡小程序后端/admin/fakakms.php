
<?php

/* Copyright (c) 2026 灵思.  SPDX-License-Identifier: MIT AND LicenseRef-Commons-Clause */

include('../includes/common.php');
$title = '卡密列表';
include('./head.php');
if ($islogin != 1) {
    exit('<script language=\'javascript\'>window.location.href=\'./login.php\';</script>');
}
echo '<div class="modal fade" align="left" id="search" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
        <h4 class="modal-title" id="myModalLabel">搜索卡密</h4>
      </div>
      <div class="modal-body">
      <form action="fakakms.php" method="GET">
<input type="hidden" name="cid" value="';;
error_reporting(0);
echo $_GET['cid'];
echo '"><br/>
<input type="text" class="form-control" name="kw" placeholder="请输入卡密"><br/>
<input type="submit" class="btn btn-primary btn-block" value="搜索"></form>
</div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
';
$rs = $DB->query('SELECT * FROM kami_class WHERE active=1 order by sort asc');
$select = '<option value="0">请选择商品</option>';
while ($res = $DB->fetch($rs)) {
    $select .= '<option value="' . $res['cid'] . '">' . $res['name'] . '</option>';
}
$my = (isset($_GET['my']) ? $_GET['my'] : NULL);
if ($my == 'add') {
        if (isset($_GET['cid'])) {            $cid=intval($_GET['cid']);
            $row=$DB->get_row('select * from kami_class where cid=\''.$cid.'\' limit 1');
            $cid=$row['cid'];
        } else {$cid=0;
        }
    echo '<div class="container page-content">
        <div class="row">
            <div class="col-12">
                <!-- 页面标题 -->
                <div class="glass-card fade-in-up mb-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-plus-circle fa-2x text-primary me-3"></i>
                            <div>
                                <h2 class="mb-1">添加卡密</h2>
                                <p class="text-muted mb-0">批量添加卡密到指定商品</p>
                            </div>
                        </div>
                        <a href="' . (isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'fakalist.php') . '" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>返回列表
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8 mx-auto">
                <!-- 添加表单 -->
                <div class="glass-card fade-in-up">
                    <form action="./fakakms.php?my=add_submit" method="POST" onsubmit="return checkAdd()">
                        <input type="hidden" name="backurl" value="' . $_SERVER['HTTP_REFERER'] . '"/>

                        <!-- 选择商品 -->
                        <div class="mb-4">
                            <label class="form-label">
                                <i class="fas fa-layer-group me-2 text-primary"></i>选择商品
                            </label>
                            <select id="cid" name="cid" class="form-control" default="' . $cid . '" required>
                                ' . $select . '
                            </select>
                            <div class="form-text">请选择要添加卡密的商品</div>
                        </div>

                        <!-- 卡密列表 -->
                        <div class="mb-4">
                            <label class="form-label">
                                <i class="fas fa-list me-2 text-success"></i>卡密列表
                            </label>
                            <textarea class="form-control" id="kms" name="kms" rows="12"
                                placeholder="请输入卡密，一行一张卡&#10;&#10;示例：&#10;ABCD-1234-EFGH&#10;WXYZ-5678-IJKL&#10;MNOP-9012-QRST"
                                required></textarea>
                            <div class="form-text">
                                <i class="fas fa-info-circle me-1"></i>
                                每行一张卡密，支持任意格式。建议使用统一的格式便于管理。
                            </div>
                        </div>

                        <!-- 选项设置 -->
                        <div class="mb-4">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">
                                        <i class="fas fa-cogs me-2"></i>添加选项
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="is_check_repeat" name="is_check_repeat" value="1" checked>
                                        <label class="form-check-label" for="is_check_repeat">
                                            <i class="fas fa-shield-alt me-1 text-warning"></i>
                                            检查重复的卡密
                                        </label>
                                        <div class="form-text">开启后会自动检测并跳过重复的卡密</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 操作按钮 -->
                        <div class="row g-3">
                            <div class="col-md-6">
                                <button type="submit" class="btn btn-primary w-100 btn-lg">
                                    <i class="fas fa-check me-2"></i>确认添加
                                </button>
                            </div>
                            <div class="col-md-6">
                                <button type="reset" class="btn btn-outline-secondary w-100 btn-lg">
                                    <i class="fas fa-redo me-2"></i>重新填写
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- 使用说明 -->
                <div class="glass-card fade-in-up mt-4">
                    <h5 class="mb-3">
                        <i class="fas fa-question-circle me-2 text-info"></i>使用说明
                    </h5>
                    <div class="alert alert-info">
                        <h6>卡密格式要求：</h6>
                        <ul class="mb-2">
                            <li>每行一张卡密</li>
                            <li>支持任意字符组合</li>
                            <li>建议使用统一格式，如：XXXX-XXXX-XXXX</li>
                            <li>避免使用特殊字符和空格</li>
                        </ul>
                        <h6>注意事项：</h6>
                        <ul class="mb-0">
                            <li>添加前请确认商品选择正确</li>
                            <li>建议开启重复检查避免重复添加</li>
                            <li>大批量添加时请分批进行</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
';
} else {
    if ($my == 'add_submit') {
        $cid = intval($_POST['cid']);
        $kms = $_POST['kms'];
        $is_check_repeat = $_POST['is_check_repeat'];
        if (($cid == NULL || $kms == NULL)) {
            flash_set('请确保各项不能为空！', 'warning');
            flash_redirect('./fakakms.php?my=add&cid=' . $cid);
        } else {
           $kms = str_replace( "\r\n", '[br]', $kms);
            $match = explode('[br]', $kms);
            $c = 0;
            foreach ($match as $val) {
                $km = trim(daddslashes($val));
                if ($km != '') {
                    if ($is_check_repeat == 1) {
                        if (!$DB->get_row('select * from kami_faka where km=\'' . $km . '\' limit 1')) {
                            $sql = $DB->query('INSERT INTO `kami_faka` (`cid`,`km`,`addtime`) VALUES (\'' . $cid . '\',\'' . $km . '\',NOW())');
                           if($sql){
                                $c++;
                            }
                        }
                    }else{
                        $sql = $DB->query('INSERT INTO `kami_faka` (`cid`,`km`,`addtime`) VALUES (\'' . $cid . '\',\'' . $km . '\',NOW())');
                        if($sql){
                            $c++;
                        }
                    }
                }

            }
            $backurl = !empty($_POST['backurl']) ? $_POST['backurl'] : './fakakms.php?cid=' . $cid;
            flash_set('成功添加' . $c . '张卡密！', 'success');
            flash_redirect($backurl);
        }
    } else {
        if ($my == 'del') {
            $id = $_GET['id'];
            $ok = $DB->query('DELETE FROM kami_faka WHERE kid=\'' . $id . '\'');
            flash_set($ok ? '删除成功！' : '删除失败！', $ok ? 'success' : 'danger');
            flash_redirect(!empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : './fakalist.php');
        } else {
            if ($my == 'qk') {
                $cid = intval($_GET['cid']);
                exit('<script>if(confirm("您确认要清空该商品的所有卡密吗？清空后无法恢复！")){location.href="./fakakms.php?my=qk2&cid=' . $cid . '";}else{history.back();}</script>');
            } else {
                if ($my == 'qk2') {
                    $cid = intval($_GET['cid']);
                    $ok = $DB->query('DELETE FROM kami_faka WHERE cid=\'' . $cid . '\'');
                    flash_set($ok ? '清空成功.' : '清空失败.', $ok ? 'success' : 'danger');
                    flash_redirect('./fakakms.php?cid=' . $cid);
                } else {
                    if ($my == 'qkuse') {
                        $cid = intval($_GET['cid']);
                        exit('<script>if(confirm("您确认要清空所有卡密吗？清空后无法恢复！")){location.href="./fakakms.php?my=qkuse2&cid=' . $cid . '";}else{history.back();}</script>');
                    } else {
                        if ($my == 'qkuse2') {
                            $cid = intval($_GET['cid']);
                            $ok = $DB->query('DELETE FROM kami_faka WHERE cid=\'' . $cid . '\' and users!=0');
                            flash_set($ok ? '清空成功.' : '清空失败.', $ok ? 'success' : 'danger');
                            flash_redirect('./fakakms.php?cid=' . $cid);
                        } else {
                            if ($my == 'del2') {
                                $checkbox = $_POST['checkbox'];
                                $i = 0;
                                foreach ($checkbox as $kid) {
                                    $DB->query('DELETE FROM kami_faka WHERE kid=\'' . $kid . '\' limit 1');
                                    $i = $i + 1;
                                }
                                flash_set('成功删除' . $i . '张卡密！', 'success');
                                flash_redirect(!empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : './fakalist.php');
                            } else {
                                if (isset($_GET['kw'])) {
                                    $sql = ' `cid`=\'' . $_GET['cid'] . '\' and `km`=\'' . $_GET['kw'] . '\' ';
                                    $link = '&cid=' . $_GET['cid'] . '&kw=' . $_GET['kw'];
                                    $row = $DB->get_row('select * from kami_class where cid=\'' . $_GET['cid'] . '\' limit 1');
                                } else {
                                    if (isset($_GET['kid'])) {
                                        $sql = ' `kid`=\'' . $_GET['kid'] . '\'';
                                        $link = '&kid=' . $_GET['kid'];
                                    } else {
                                        if (isset($_GET['users'])) {
                                            $sql = ' `users`=\'' . $_GET['users'] . '\'';
                                            $link = '&users=' . $_GET['users'];
                                        } else {
                                            if (isset($_GET['cid'])) {
                                                $cid = intval($_GET['cid']);
                                                $row = $DB->get_row('select * from kami_class where cid=\'' . $cid . '\' limit 1');
                                                if (!$row) {
                                                    flash_set('商品不存在', 'warning');
                                                    flash_redirect('./fakalist.php');
                                                }
                                                $sql = ' `cid`=\'' . $cid . '\'';
                                                $link = '&cid=' . $cid;
                                            } else {
                                                flash_set('商品不存在', 'warning');
                                                flash_redirect('./fakalist.php');
                                            }
                                        }
                                    }
                                }
                                $numrows = $DB->count('SELECT count(*) from kami_faka WHERE' . $sql);
                                echo '<div class="container page-content">
    <div class="glass-card fade-in-up mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center">
                <i class="fas fa-key fa-2x text-primary me-3"></i>
                <div>
                    <h2 class="mb-1">' . $row['name'] . ' - 卡密库存列表</h2>
                    <p class="text-muted mb-0">共 <b>' . $numrows . '</b> 张卡密，当前第 ' . $page . ' 页</p>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <input type="submit" name="Submit" value="删除选中" id="delSelBtn" form="form1" class="btn btn-secondary align-self-center" disabled onclick="return confirm(\'确认删除选中的卡密吗？\');">
                <a href="fakakms.php?my=add&cid=' . $cid . '" class="btn btn-success"><i class="fas fa-plus me-1"></i>加卡</a>
                <a href="fakakms.php?my=qk&cid=' . $cid . '" class="btn btn-danger"><i class="fas fa-trash me-1"></i>清空</a>
                <a href="fakakms.php?my=qkuse&cid=' . $cid . '" class="btn btn-outline-danger"><i class="fas fa-eraser me-1"></i>清空已使用</a>
                <a href="#" data-toggle="modal" data-target="#search" class="btn btn-primary"><i class="fas fa-search me-1"></i>搜索</a>
            </div>
        </div>
    </div>

    <div class="glass-card fade-in-up">
    <form name="form1" id="form1" method="post" action="fakakms.php?my=del2">
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead><tr><th style="width:32px"><input type="checkbox" name="chkAll1" id="chkAll1" onClick="this.value=check1(this.form.list1)" value="checkbox" title="全选"></th><th>卡密</th><th>状态</th><th>添加时间</th><th>使用时间</th><th style="width:90px">操作</th></tr></thead>
          <tbody>
';
                                $pagesize = 30;
                                $pages = intval($numrows / $pagesize);
                                if ($numrows % $pagesize) {
                                    $pages = $pages + 1;
                                }
                                if (isset($_GET['page'])) {
                                    $page = intval($_GET['page']);
                                } else {
                                    $page = 1;
                                }
                                $offset = $pagesize * ($page - 1);
                                $rs = $DB->query('SELECT * FROM kami_faka WHERE' . $sql . ' order by kid desc limit ' . $offset . ',' . $pagesize);

                                while ($res = $DB->fetch($rs)) {
                                    if ($res['usetime'] == NULL) {
                                        $isuse = '<span class="badge bg-success">未使用</span>';
                                    } else {
                                        $isuse = '<span class="badge bg-secondary">已使用</span> <small class="text-muted">(' . $res['users'] . ')</small>';
                                    }

                                    echo '<tr><td><input type="checkbox" name="checkbox[]" id="list1" value="' . $res['kid'] . '" onClick="unselectall1()"></td><td><code>' . $res['km'] . '</code></td><td>' . $isuse . '</td><td class="text-muted">' . $res['addtime'] . '</td><td class="text-muted">' . $res['usetime'] . '</td><td class="text-nowrap"><a href="./fakakms.php?my=del&id=' . $res['kid'] . '" class="btn btn-xs btn-outline-danger text-nowrap" onclick="return confirm(\'你确实要删除此卡密吗？\');"><i class="fas fa-trash"></i> 删除</a></td></tr>';
                                }
                                if ($numrows == 0) {
                                    echo '<tr><td colspan="6" class="text-center text-muted py-4"><i class="fas fa-inbox me-2"></i>暂无卡密数据</td></tr>';
                                }
                                echo '          </tbody>
        </table>
</div>
</form>
';
                                echo '<nav><ul class="pagination justify-content-center mt-2 mb-0" style="box-shadow:none;">';
                                $first = 1;
                                $prev = $page - 1;
                                $next = $page + 1;
                                $last = $pages;
                                if ($page > 1) {
                                    echo '<li class="page-item"><a class="page-link" href="fakakms.php?page=' . $first . $link . '">首页</a></li>';
                                    echo '<li class="page-item"><a class="page-link" href="fakakms.php?page=' . $prev . $link . '">&laquo;</a></li>';
                                } else {
                                    echo '<li class="page-item disabled"><span class="page-link">首页</span></li>';
                                    echo '<li class="page-item disabled"><span class="page-link">&laquo;</span></li>';
                                }
                                $i = 1;
                                while ($i < $page) {
                                    echo '<li class="page-item"><a class="page-link" href="fakakms.php?page=' . $i . $link . '">' . $i . '</a></li>';
                                    $i = $i + 1;
                                }
                                echo '<li class="page-item active"><span class="page-link">' . $page . '</span></li>';
                                if ($pages >= 10) {
                                    $s = 10;
                                } else {
                                    $s = $pages;
                                }
                                $i = $page + 1;
                                while ($i <= $s) {
                                    echo '<li class="page-item"><a class="page-link" href="fakakms.php?page=' . $i . $link . '">' . $i . '</a></li>';
                                    $i = $i + 1;
                                }
                                if ($page < $pages) {
                                    echo '<li class="page-item"><a class="page-link" href="fakakms.php?page=' . $next . $link . '">&raquo;</a></li>';
                                    echo '<li class="page-item"><a class="page-link" href="fakakms.php?page=' . $last . $link . '">尾页</a></li>';
                                } else {
                                    echo '<li class="page-item disabled"><span class="page-link">&raquo;</span></li>';
                                    echo '<li class="page-item disabled"><span class="page-link">尾页</span></li>';
                                }
                                echo '</ul></nav></div>
';
                            }
                        }
                    }
                }
            }
        }
    }
}
echo '</div>
<script>
var checkflag1 = "false";
function check1(field) {
if (checkflag1 == "false") {
for (i = 0; i < field.length; i++) {
field[i].checked = true;}
checkflag1 = "true";
updateDelBtn();
return "false"; }
else {
for (i = 0; i < field.length; i++) {
field[i].checked = false; }
checkflag1 = "false";
updateDelBtn();
return "true"; }
}

function updateDelBtn()
{
    var n = 0;
    var boxes = document.getElementsByName(\'checkbox[]\');
    for (var i = 0; i < boxes.length; i++) {
        if (boxes[i].type == \'checkbox\' && boxes[i].checked) { n++; }
    }
    var b = document.getElementById(\'delSelBtn\');
    if (!b) { return; }
    if (n > 0) {
        b.disabled = false;
        b.className = \'btn btn-danger align-self-center\';
    } else {
        b.disabled = true;
        b.className = \'btn btn-secondary align-self-center\';
    }
}

function unselectall1()
{
    if(document.form1.chkAll1.checked){
	document.form1.chkAll1.checked = document.form1.chkAll1.checked&0;
	checkflag1 = "false";
    }
    updateDelBtn();
}
$(function(){ updateDelBtn(); });

function checkAdd(){
	if($("#cid").val()==0||$("#cid").val()==null){
		flashTip(\'请先选择商品\', \'warning\');return false;
	}
	if($("#kms").val()==\'\'){
		flashTip(\'卡密列表不能为空\', \'warning\');return false;
	}
}
    
                var items = $("select[default]");
                for (i = 0; i < items.length; i++) {
                    $(items[i]).val($(items[i]).attr("default") || 0);
                }

</script>';
?>