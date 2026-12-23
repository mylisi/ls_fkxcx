<?php

/* Copyright (c) 2026 灵思.  SPDX-License-Identifier: MIT AND LicenseRef-Commons-Clause */

define('IN_CRONLITE', true);
define('SYSTEM_ROOT', dirname(__FILE__).'/');
define('ROOT', dirname(SYSTEM_ROOT).'/');
define('TEMPLATE_ROOT',ROOT.'/template/');
define('SYS_KEY', getenv('SYS_KEY') ?: 'change-me-to-a-random-32-char-string');
date_default_timezone_set("PRC");
$date = date('Y-m-d H:i:s');
session_start();

if(!file_exists('../install/install.lock')){
    header("Location: /install");
}

$scriptpath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
$sitepath = substr($scriptpath, 0, strrpos($scriptpath, '/'));
$scheme = ($_SERVER['SERVER_PORT'] == '443' ? 'https://' : 'http://');
$siteurl = $scheme . $_SERVER['HTTP_HOST'] . $sitepath . '/';
$rootpath = strrpos($sitepath, '/') !== false ? substr($sitepath, 0, strrpos($sitepath, '/')) : '';
$rooturl = $scheme . $_SERVER['HTTP_HOST'] . $rootpath . '/';

require SYSTEM_ROOT.'config.php';
include_once(SYSTEM_ROOT."db.class.php");
$DB=new DB($dbconfig['host'],$dbconfig['user'],$dbconfig['pwd'],$dbconfig['dbname'],$dbconfig['port']);

$sql = $DB->query("select * from site_config");
while($r = $DB->fetch($sql)){
    $conf[$r['k']] = $r['v'];
}
// 关联小程序默认值，仅在该配置项从未保存过时生效（后台清空保存后不再回填）
$defaults = array(
    'gl1' => '灵思工具箱-想你所想',
    'appid1' => 'wx240f889c60ee046c',
    'path1' => '',
    'glimg1' => $rooturl . 'uploads/recommend1.png',
    'gl2' => '广告位-前往记录页面联系客服',
    'appid2' => '',
    'path2' => '',
    'glimg2' => $rooturl . 'uploads/recommend2.png',
);
foreach ($defaults as $k => $v) {
    if (!array_key_exists($k, $conf)) $conf[$k] = $v;
}


$password_hash = getenv('ADMIN_SALT') ?: 'change-me-admin-salt';
include_once(SYSTEM_ROOT."function.php");
include_once(SYSTEM_ROOT."core.func.php");
include_once(SYSTEM_ROOT."member.php");
?>