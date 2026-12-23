<?php

/* Copyright (c) 2026 灵思.  SPDX-License-Identifier: MIT AND LicenseRef-Commons-Clause */

error_reporting(0);
include __DIR__ . '/../includes/common.php';
require __DIR__ . '/../includes/wxLogin.php';
$code = isset($_GET['code']) && !empty($_GET['code']) ? $_GET['code'] : exit(json_encode(array('code' => -1, 'msg' => '缺失code参数值')));

$wxLogin = wxLogin::wx_login($code);
$wxLogin = json_decode($wxLogin, true);
if ($wxLogin['code'] != 200) {
    exit('{"code":-1,"msg":"' . $wxLogin['msg'] . '！"}');
}
$wxOpenid = $wxLogin['openid'];

$myUser = ensureUser($wxOpenid);

$mode = (int)$conf['examine'];
$datas['code'] = 200;
$datas['userid'] = $myUser['gtkid'];
$datas['examine'] = $mode;
$datas['recordList'] = [];

$sql = "select * from kami_faka where users='{$wxOpenid}' and usetime is not null ORDER BY usetime DESC";

$recordDatas = $DB->query($sql);
if ($recordDatas) {
    while ($item = $DB->fetch($recordDatas)) {
        $name = $DB->get_row("select * from kami_class where cid='{$item['cid']}'");
        if ($name) {
            $datas['recordList'][] = [
                'cid' => $item['cid'],
                'name' => $name['name'],
                'usetip' => $name['usetip'],
                'km' => $item['km'],
                'usetime' => $item['usetime'],
                'mode' => $item['mode'],
            ];
        }
    }
}

exit(json_encode($datas));
