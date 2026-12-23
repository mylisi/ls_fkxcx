<?php

/* Copyright (c) 2026 灵思.  SPDX-License-Identifier: MIT AND LicenseRef-Commons-Clause */

include('../includes/common.php');
$title = '发卡库存管理';
include('./head.php');
if ($islogin != 1) {
    exit('<script language=\'javascript\'>window.location.href=\'./login.php\';</script>');
}
echo '';
$my = (isset($_GET['my']) ? $_GET['my'] : NULL);
if ($my == 'move') {
    $type = $_POST['type'];
    if (!$type || $type == '批量操作') {
        flash_set('请选择操作类型！', 'warning');
        flash_redirect('./fakalist.php');
    }
    $checkbox = $_POST['checkbox'];
    if (!$checkbox || !is_array($checkbox)) {
        flash_set('请选择要操作的项目！', 'warning');
        flash_redirect('./fakalist.php');
    }

    $success_count = 0;
    $operation_name = '';

    foreach ($checkbox as $cid) {
        $cid = intval($cid); // 安全处理
        if ($type == (-1)) {
            if ($DB->query('update kami_class set active=1 where cid=\'' . $cid . '\' limit 1')) {
                $success_count++;
            }
            $operation_name = '上架';
        } elseif ($type == (-2)) {
            if ($DB->query('update kami_class set active=0 where cid=\'' . $cid . '\' limit 1')) {
                $success_count++;
            }
            $operation_name = '下架';
        } elseif ($type == (-3)) {
            // 删除前先删除相关的卡密
            $DB->query('DELETE FROM kami_faka WHERE cid=\'' . $cid . '\'');
            if ($DB->query('DELETE FROM kami_class WHERE cid=\'' . $cid . '\' limit 1')) {
                $success_count++;
            }
            $operation_name = '删除';
        } elseif ($type == (-4)) {
            // 仅删除该商品的卡密，商品本身保留
            if ($DB->query('DELETE FROM kami_faka WHERE cid=\'' . $cid . '\'')) {
                $success_count++;
            }
            $operation_name = '清空卡密';
        }
    }

    if ($success_count > 0) {
        flash_set('成功' . $operation_name . $success_count . '个商品！', 'success');
    } else {
        flash_set('操作失败，请重试！', 'danger');
    }
    flash_redirect('./fakalist.php');
} else {
    if ($_GET['cid']) {
        $cid = intval($_GET['cid']);
        $numrows = $DB->count('SELECT count(*) from kami_class where cid=\'' . $cid . '\'');
        $sql = ' cid=\'' . $cid . '\'';
    } elseif (isset($_GET['kw']) && $_GET['kw'] !== '') {
        $kw = trim(daddslashes($_GET['kw']));
        $numrows = $DB->count('SELECT count(*) from kami_class where name like \'%' . $kw . '%\'');
        $sql = ' name like \'%' . $kw . '%\'';
    } else {
        $numrows = $DB->count('SELECT count(*) from kami_class where 1 ');
        $sql = ' active=1 or active=0';
    }
    echo '<div class="container page-content">
        <div class="row">
            <div class="col-12">
                <!-- 页面标题 -->
                <div class="glass-card fade-in-up mb-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-warehouse fa-2x text-primary me-3"></i>
                            <div>
                                <h2 class="mb-1">发卡库存管理</h2>
                                <p class="text-muted mb-0">管理卡密商品库存，查看销售情况</p>
                            </div>
                        </div>
                        <a href="./classlist.php" class="btn btn-outline-primary">
                            <i class="fas fa-layer-group me-2"></i>商品管理
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <!-- 库存列表 -->
                <div class="glass-card fade-in-up">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <form name="form1" id="form1" method="post" action="fakalist.php?my=move" class="d-flex align-items-center gap-2 mb-0">
                            <input type="hidden" name="type" value="-4">
                            <button type="submit" name="Submit" class="btn btn-danger btn-sm" disabled>
                                <i class="fas fa-trash me-1"></i>批量删除
                            </button>
                        </form>
                        <form action="fakalist.php" method="GET" class="d-flex align-items-center gap-2 mb-0">
                            <input type="text" name="kw" class="form-control form-control-sm" style="width: 200px;" placeholder="输入商品名称搜索" value="' . (isset($_GET['kw']) ? htmlspecialchars($_GET['kw']) : '') . '">
                            <button type="submit" class="btn btn-primary btn-sm" title="搜索"><i class="fas fa-search"></i></button>
                        </form>
                    </div>
                    <div class="table-responsive">
                            <table class="table table-hover inventory-table">
                                <thead>
                                    <tr>
                                        <th width="80">
                                            <div class="d-flex align-items-center">
                                                <input type="checkbox" class="form-check-input me-2" id="chkAll1">
                                                <span>ID</span>
                                            </div>
                                        </th>
                                        <th>商品名称</th>
                                        <th class="text-center" width="120">剩余卡密</th>
                                        <th class="text-center" width="120">已售出</th>
                                        <th class="text-center" width="120">状态</th>
                                        <th class="text-center" width="200">操作</th>
                                    </tr>
                                </thead>
                                <tbody>
';
    $pagesize = 30;
    $pages = intval($numrows / $pagesize);
    if ($numrows % $pagesize) {
        $pages++;
    }
    if (isset($_GET['page'])) {
        $page = intval($_GET['page']);
    } else {
        $page = 1;
    }

    // 构建分页链接参数
    $link = '';
    if (isset($_GET['cid']) && $_GET['cid']) {
        $link = '&cid=' . intval($_GET['cid']);
    } elseif (isset($_GET['kw']) && $_GET['kw'] !== '') {
        $link = '&kw=' . urlencode($_GET['kw']);
    }
    $offset = $pagesize * ($page - 1);
    $rs = $DB->query('SELECT a.*,(select count(b.cid) from kami_faka as b where b.cid=a.cid and users IS NULL and usetime IS NULL) as leftcount,(select count(b.cid) from kami_faka as b where b.cid=a.cid and users IS NOT NULL) as sellcount FROM kami_class as a WHERE' . $sql . ' order by sort asc limit ' . $offset . ',' . $pagesize);
    while ($res = $DB->fetch($rs)) {
        echo '<tr>
                <td>
                    <div class="d-flex align-items-center gap-3">
                        <input type="checkbox" class="form-check-input" name="checkbox[]" value="' . $res['cid'] . '" form="form1">
                        <span class="id-number fw-bold text-primary">' . $res['cid'] . '</span>
                    </div>
                </td>
                <td>
                    <div class="category-name">
                        <span class="fw-semibold">' . $res['name'] . '</span>
                    </div>
                </td>
                <td class="text-center">
                    <span class="badge bg-info fs-6 px-3 py-2">' . $res['leftcount'] . '</span>
                </td>
                <td class="text-center">
                    <span class="badge bg-success fs-6 px-3 py-2">' . $res['sellcount'] . '</span>
                </td>
                <td class="text-center">
                    ' . ($res['active'] == 1 ?
                        '<span class="badge bg-success status-badge" style="cursor:pointer" onclick="setActive(' . $res['cid'] . ',0)">
                            <i class="fas fa-eye me-1"></i>上架中
                        </span>' :
                        '<span class="badge bg-warning status-badge" style="cursor:pointer" onclick="setActive(' . $res['cid'] . ',1)">
                            <i class="fas fa-eye-slash me-1"></i>已下架
                        </span>') . '
                </td>
                <td class="text-center">
                    <div class="btn-group btn-group-sm" role="group">
                        <a href="./fakakms.php?cid=' . $res['cid'] . '" class="btn btn-outline-info" title="查看卡密">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="./fakakms.php?my=add&cid=' . $res['cid'] . '" class="btn btn-outline-success" title="添加卡密">
                            <i class="fas fa-plus"></i>
                        </a>
                        <a href="./shopedit.php?my=delete&cid=' . $res['cid'] . '" class="btn btn-outline-danger" title="删除商品" onclick="return confirm(\'你确实要删除此商品吗？\');">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
';
    }
}
echo '                  </tbody>
                            </table>
                        </div>
                </div>
            </div>
        </div>
    </div>
';
?>

<script>
// 改进的全选功能
$(document).ready(function() {
    // 全选/取消全选功能
    $('#chkAll1').on('change', function() {
        var isChecked = $(this).is(':checked');
        $('input[name="checkbox[]"]').prop('checked', isChecked);
        updateBatchOperationStatus();
    });

    // 单个复选框变化时更新全选状态
    $(document).on('change', 'input[name="checkbox[]"]', function() {
        var totalCheckboxes = $('input[name="checkbox[]"]').length;
        var checkedCheckboxes = $('input[name="checkbox[]"]:checked').length;

        $('#chkAll1').prop('checked', totalCheckboxes === checkedCheckboxes);
        updateBatchOperationStatus();
    });

    // 更新批量操作状态
    function updateBatchOperationStatus() {
        var checkedCount = $('input[name="checkbox[]"]:checked').length;
        $('form[name="form1"] button[name="Submit"]').prop('disabled', checkedCount === 0);
    }

    // 批量删除表单提交验证
    $('form[name="form1"]').on('submit', function(e) {
        var selectedCount = $('input[name="checkbox[]"]:checked').length;

        if (selectedCount === 0) {
            e.preventDefault();
            alert('请先勾选要删除的商品！');
            return false;
        }

        if (!confirm('确定要删除选中 ' + selectedCount + ' 个商品的卡密吗？\n\n注意：仅清空这些商品下的所有卡密，商品本身不会被删除！')) {
            e.preventDefault();
            return false;
        }

        // 显示加载状态
        var $submitBtn = $('form[name="form1"] button[name="Submit"]');
        $submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>删除中...');
    });

    // 初始化状态
    updateBatchOperationStatus();
});

function setActive(cid,active) {
    $.ajax({
        type : 'GET',
        url : 'ajax.php?act=setClass&cid='+cid+'&active='+active,
        dataType : 'json',
        success : function(data) {
            window.location.reload();
        },
        error:function(data){
            alert('操作失败，请重试！');
            return false;
        }
    });
}

var items = $("select[default]");
for (i = 0; i < items.length; i++) {
    $(items[i]).val($(items[i]).attr("default")||0);
}
</script>

<?php
// 分页导航
if ($pages > 1) {
    echo '<div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-center mt-4">
                    <nav aria-label="分页导航">
                        <ul class="pagination pagination-lg">';

    $first = 1;
    $prev = $page - 1;
    $next = $page + 1;
    $last = $pages;

    // 首页和上一页
    if ($page > 1) {
        echo '<li class="page-item">
                <a class="page-link" href="fakalist.php?page=' . $first . $link . '" title="首页">
                    <i class="fas fa-angle-double-left"></i>
                </a>
              </li>';
        echo '<li class="page-item">
                <a class="page-link" href="fakalist.php?page=' . $prev . $link . '" title="上一页">
                    <i class="fas fa-angle-left"></i>
                </a>
              </li>';
    } else {
        echo '<li class="page-item disabled">
                <span class="page-link">
                    <i class="fas fa-angle-double-left"></i>
                </span>
              </li>';
        echo '<li class="page-item disabled">
                <span class="page-link">
                    <i class="fas fa-angle-left"></i>
                </span>
              </li>';
    }

    // 页码显示逻辑
    $start_page = max(1, $page - 2);
    $end_page = min($pages, $page + 2);

    // 如果当前页靠近开始，显示更多后面的页码
    if ($page <= 3) {
        $end_page = min($pages, 5);
    }

    // 如果当前页靠近结束，显示更多前面的页码
    if ($page > $pages - 3) {
        $start_page = max(1, $pages - 4);
    }

    // 显示页码
    for ($i = $start_page; $i <= $end_page; $i++) {
        if ($i == $page) {
            echo '<li class="page-item active">
                    <span class="page-link">' . $i . '</span>
                  </li>';
        } else {
            echo '<li class="page-item">
                    <a class="page-link" href="fakalist.php?page=' . $i . $link . '">' . $i . '</a>
                  </li>';
        }
    }

    // 下一页和尾页
    if ($page < $pages) {
        echo '<li class="page-item">
                <a class="page-link" href="fakalist.php?page=' . $next . $link . '" title="下一页">
                    <i class="fas fa-angle-right"></i>
                </a>
              </li>';
        echo '<li class="page-item">
                <a class="page-link" href="fakalist.php?page=' . $last . $link . '" title="尾页">
                    <i class="fas fa-angle-double-right"></i>
                </a>
              </li>';
    } else {
        echo '<li class="page-item disabled">
                <span class="page-link">
                    <i class="fas fa-angle-right"></i>
                </span>
              </li>';
        echo '<li class="page-item disabled">
                <span class="page-link">
                    <i class="fas fa-angle-double-right"></i>
                </span>
              </li>';
    }

    echo '      </ul>
                </nav>
            </div>
        </div>
    </div>';

    // 分页信息
    echo '<div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-center mt-2">
                    <small class="text-muted">
                        第 ' . $page . ' 页，共 ' . $pages . ' 页，总计 ' . $numrows . ' 条记录
                    </small>
                </div>
            </div>
        </div>';
}
?>

<?php include './footer.php'; ?>
