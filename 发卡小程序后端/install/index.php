<?php

/* Copyright (c) 2026 灵思.  SPDX-License-Identifier: MIT AND LicenseRef-Commons-Clause */

error_reporting(0);
session_start();
@header('Content-Type: text/html; charset=UTF-8');
$do=isset($_GET['do'])?$_GET['do']:'0';
if(file_exists('install.lock')){
	$installed=true;
	$do='0';
}

function checkfunc($f,$m = false) {
	if (function_exists($f)) {
		return '<span class="badge-ok"><i class="fas fa-check-circle"></i>可用</span>';
	} else {
		if ($m == false) {
			return '<span class="badge-warn"><i class="fas fa-exclamation-circle"></i>不支持</span>';
		} else {
			return '<span class="badge-no"><i class="fas fa-times-circle"></i>不支持</span>';
		}
	}
}

function step_bar($cur) {
	$names = array('欢迎安装','环境检查','数据库配置','创建数据表','安装完成');
	echo '<div class="install-steps">';
	for($i=0;$i<5;$i++){
		$cls='step';
		if($i<$cur)$cls.=' done';
		if($i==$cur)$cls.=' active';
		$icon = $i<$cur ? '<i class="fas fa-check"></i>' : ($i+1);
		echo '<div class="'.$cls.'"><div class="dot">'.$icon.'</div><div class="step-name">'.$names[$i].'</div></div>';
	}
	echo '</div>';
}

function progress_bar($pct) {
	echo '<div class="progress-wrap">'
		.'<div class="progress-meta"><span class="progress-title"><i class="fas fa-tasks me-2"></i>安装进度</span><span class="progress-pct">'.$pct.'%</span></div>'
		.'<div class="progress"><div class="progress-bar" role="progressbar" aria-valuenow="'.$pct.'" aria-valuemin="0" aria-valuemax="100" style="width: '.$pct.'%"></div></div>'
		.'</div>';
}

function clearpack() {
	$array=glob('../daishua_release_*');
	foreach($array as $dir){
		unlink($dir);
	}
	$array=glob('../daishua_update_*');
	foreach($array as $dir){
		unlink($dir);
	}
}

?>


<!DOCTYPE html>
<html lang="zh-cn">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<meta name="viewport" content="initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0,user-scalable=no,minimal-ui">
<title>灵思发卡安装向导</title>
<link href="../admin/assets/vendor/bootstrap.min.css" rel="stylesheet"/>
<link href="../admin/assets/vendor/fontawesome-all.min.css" rel="stylesheet"/>
<link href="../admin/assets/css/admin-glassmorphism.css" rel="stylesheet"/>
<style>
html, body {
    background: var(--bg-page) !important;
}
body {
    padding-top: 80px !important;
    padding-bottom: 40px;
    color: var(--text-primary);
}
.navbar > .container,
.navbar .container {
    display: flex !important;
    flex-wrap: nowrap !important;
    align-items: center !important;
    justify-content: center !important;
}
.navbar-brand {
    margin-left: auto !important;
    margin-right: auto !important;
    justify-content: center;
}
.install-wrap {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: calc(100vh - 140px);
    padding: 10px 15px 40px;
    position: relative;
}
.install-wrap::before {
    content: '';
    position: fixed;
    top: -180px;
    right: -160px;
    width: 460px;
    height: 460px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(29, 78, 216, 0.07) 0%, transparent 70%);
    pointer-events: none;
    z-index: 0;
}
.install-wrap::after {
    content: '';
    position: fixed;
    bottom: -200px;
    left: -160px;
    width: 480px;
    height: 480px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(59, 130, 246, 0.06) 0%, transparent 70%);
    pointer-events: none;
    z-index: 0;
}
.install-card {
    width: 100%;
    max-width: 720px;
    position: relative;
    z-index: 1;
}

.install-steps {
    display: flex;
    margin: 0 0 24px;
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 18px 10px 12px;
    box-shadow: 0 2px 8px 0 var(--glass-shadow);
}
.step {
    flex: 1;
    text-align: center;
    position: relative;
    color: var(--text-muted);
}
.step .dot {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: var(--bg-surface);
    border: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 8px;
    font-weight: 600;
    font-size: .85rem;
    position: relative;
    z-index: 1;
    transition: all .3s ease;
}
.step .step-name {
    font-size: .8rem;
    white-space: nowrap;
}
.step:not(:last-child)::after {
    content: '';
    position: absolute;
    top: 17px;
    left: calc(50% + 26px);
    right: calc(-50% + 26px);
    height: 2px;
    background: var(--border);
}
.step.done:not(:last-child)::after,
.step.active:not(:last-child)::after {
    background: var(--brand-light);
}
.step.active .dot {
    background: var(--brand);
    border-color: var(--brand);
    color: #fff;
    box-shadow: 0 2px 8px 0 rgba(29, 78, 216, 0.3);
}
.step.active .step-name {
    color: var(--brand);
    font-weight: 600;
}
.step.done .dot {
    background: var(--brand-bg);
    border-color: var(--border-strong);
    color: var(--brand);
}
.step.done .step-name {
    color: var(--text-secondary);
}

.install-panel {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    box-shadow: 0 2px 8px 0 var(--glass-shadow);
    overflow: hidden;
}
.install-panel-head {
    background: linear-gradient(135deg, var(--glass-gradient-start), var(--glass-gradient-end));
    color: #fff;
    padding: 18px 24px;
    font-size: 1.05rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}
.install-panel-body {
    padding: 24px;
}

.progress-wrap {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 14px 16px;
    margin: 0 0 20px;
}
.progress-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
}
.progress-title {
    font-size: .85rem;
    font-weight: 600;
    color: var(--text-secondary);
}
.progress-title i {
    color: var(--brand);
}
.progress-pct {
    font-size: .85rem;
    font-weight: 700;
    color: var(--brand);
    font-variant-numeric: tabular-nums;
}
.progress {
    background: var(--bg-zebra);
    border-radius: 999px;
    height: 12px;
    margin: 0;
    overflow: hidden;
}
.progress-bar {
    background: linear-gradient(90deg, var(--glass-gradient-start), var(--glass-gradient-end));
    border-radius: 999px;
    transition: width .6s cubic-bezier(.22, 1, .36, 1);
    position: relative;
    overflow: hidden;
}
/* 流光动画：低进度时也有“正在推进”的生命感 */
.progress-bar::after {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
    animation: progressShimmer 1.8s ease-in-out infinite;
}
@keyframes progressShimmer {
    0%   { left: -100%; }
    60%  { left: 100%; }
    100% { left: 100%; }
}

.check-table {
    width: 100%;
    border-collapse: collapse;
    font-size: .92rem;
}
.check-table th {
    background: var(--brand-bg);
    color: var(--brand-text-dark);
    font-weight: 600;
    padding: 12px 14px;
    text-align: left;
    white-space: nowrap;
}
.check-table th:first-child { border-radius: 10px 0 0 10px; }
.check-table th:last-child { border-radius: 0 10px 10px 0; }
.check-table td {
    padding: 12px 14px;
    border-top: 1px solid var(--border);
    color: var(--text-secondary);
}
.check-table td:first-child { color: var(--text-primary); font-weight: 500; }
.check-table tbody tr:nth-child(even) { background: var(--bg-zebra); }

.badge-ok, .badge-no, .badge-warn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 12px;
    border-radius: 999px;
    font-size: .8rem;
    font-weight: 600;
}
.badge-ok { color: #16A34A; background: #ECFDF5; }
.badge-no { color: var(--danger); background: var(--danger-bg); }
.badge-warn { color: var(--warning-text); background: #FEF3C7; }

.install-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 20px;
    gap: 12px;
}
.install-actions.btn-center { justify-content: center; }

.form-label {
    font-weight: 500;
    color: var(--text-secondary);
    margin-bottom: 6px;
}
.panel-body .form-label {
    margin-top: 0;
}
@media (max-width: 768px) {
    .container { padding-top: 15px !important; }
    .step .step-name { display: none; }
    .step.active .step-name { display: block; }
}
</style>
</head>
<body class="admin-page">
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="./">
            <i class="fas fa-credit-card me-2"></i>
            <span>灵思发卡安装向导</span>
        </a>
    </div>
</nav>
<div class="install-wrap">
    <div class="install-card fade-in-up">

<?php if($do=='0'){
$_SESSION['checksession']=1;
step_bar(0);
?>
<div class="install-panel">
	<div class="install-panel-head"><i class="fas fa-credit-card"></i>灵思发卡</div>
	<div class="install-panel-body text-center">
		<div class="my-4"><i class="fas fa-rocket" style="font-size:3rem;color:var(--brand);"></i></div>
		<p class="mb-1" style="color: var(--text-secondary);">欢迎使用灵思发卡安装向导，点击下方按钮开始安装。</p>
		<?php if($installed){ ?>
		<div class="alert alert-warning mt-3 mb-0"><i class="fas fa-exclamation-triangle me-2"></i>您已经安装过，如需重新安装请删除 <code>install/install.lock</code> 文件后再安装！</div>
		<?php }else{?>
		<p class="mt-4 mb-0"><a class="btn btn-primary px-4" href="index.php?do=1"><i class="fas fa-play me-2"></i>开始安装</a></p>
		<?php }?>
	</div>
</div>

<?php }elseif($do=='1'){
$_SESSION['checksession']=1;
$php_ok = version_compare(PHP_VERSION, '5.2.0', '>=');
step_bar(1);
?>
<div class="install-panel">
	<div class="install-panel-head"><i class="fas fa-shield-alt"></i>环境检查</div>
	<div class="install-panel-body">
<?php progress_bar(10); ?>
<table class="check-table">
	<thead>
		<tr>
			<th style="width:28%">检测项目</th>
			<th style="width:14%">需求</th>
			<th style="width:20%">当前状态</th>
			<th style="width:38%">用途</th>
		</tr>
	</thead>
	<tbody>
		<tr>
			<td><i class="fab fa-php me-2" style="color:var(--brand);"></i>PHP 5.2+</td>
			<td>必须</td>
			<td><?php echo $php_ok ? '<span class="badge-ok"><i class="fas fa-check-circle"></i>'.phpversion().'</span>' : '<span class="badge-no"><i class="fas fa-times-circle"></i>'.phpversion().'</span>'; ?></td>
			<td>PHP版本支持</td>
		</tr>
		<tr>
			<td><i class="fas fa-exchange-alt me-2" style="color:var(--brand);"></i>curl_exec()</td>
			<td>必须</td>
			<td><?php echo checkfunc('curl_exec',true); ?></td>
			<td>抓取网页</td>
		</tr>
		<tr>
			<td><i class="fas fa-file-alt me-2" style="color:var(--brand);"></i>file_get_contents()</td>
			<td>必须</td>
			<td><?php echo checkfunc('file_get_contents',true); ?></td>
			<td>读取文件</td>
		</tr>
		<tr>
			<td><i class="fas fa-server me-2" style="color:var(--brand);"></i>session</td>
			<td>必须</td>
			<td><?php echo $_SESSION['checksession']==1?'<span class="badge-ok"><i class="fas fa-check-circle"></i>可用</span>':'<span class="badge-no"><i class="fas fa-times-circle"></i>不支持</span>'; ?></td>
			<td>PHP必备功能</td>
		</tr>
	</tbody>
</table>
<div class="install-actions">
<a class="btn btn-secondary" href="index.php?do=0"><i class="fas fa-arrow-left me-2"></i>上一步</a>
<a class="btn btn-primary" href="index.php?do=2">下一步<i class="fas fa-arrow-right ms-2"></i></a>
</div>
</div>
</div>

<?php }elseif($do=='2'){step_bar(2);?>
<div class="install-panel">
	<div class="install-panel-head"><i class="fas fa-database"></i>数据库配置</div>
	<div class="install-panel-body">
<?php progress_bar(30); ?>
	<?php
if(defined("SAE_ACCESSKEY"))
echo <<<HTML
<div class="alert alert-info">检测到您使用的是SAE空间，支持一键安装，请点击 <a href="?do=3">下一步</a></div>
HTML;
else
echo <<<HTML
		<form action="?do=3" class="form-sign" method="post">
		<div class="row g-3">
			<div class="col-md-6">
				<label for="db_host" class="form-label">数据库地址</label>
				<input type="text" class="form-control" id="db_host" name="db_host" value="localhost">
			</div>
			<div class="col-md-6">
				<label for="db_port" class="form-label">数据库端口</label>
				<input type="text" class="form-control" id="db_port" name="db_port" value="3306">
			</div>
			<div class="col-md-6">
				<label for="db_user" class="form-label">数据库用户名</label>
				<input type="text" class="form-control" id="db_user" name="db_user">
			</div>
			<div class="col-md-6">
				<label for="db_pwd" class="form-label">数据库密码</label>
				<input type="password" class="form-control" id="db_pwd" name="db_pwd">
			</div>
			<div class="col-12">
				<label for="db_name" class="form-label">数据库名</label>
				<input type="text" class="form-control" id="db_name" name="db_name">
			</div>
		</div>
		<input type="submit" class="btn btn-primary w-100 mt-4" name="submit" value="保存配置">
		</form>
		<p class="text-center text-muted mt-3 mb-0" style="font-size:.9rem;">（如果已事先填写好 <code>../includes/config.php</code> 相关数据库配置，请 <a href="?do=3&jump=1">点击此处</a> 跳过这一步！）</p>
HTML;
?>
	</div>
</div>

<?php }elseif($do=='3'){
step_bar(2);
?>
<div class="install-panel">
	<div class="install-panel-head"><i class="fas fa-save"></i>保存数据库</div>
	<div class="install-panel-body">
<?php progress_bar(50); ?>
<?php
require './db.class.php';
if(defined("SAE_ACCESSKEY") || $_GET['jump']==1){
	include_once '../includes/config.php';
	if(!$dbconfig['user']||!$dbconfig['pwd']||!$dbconfig['dbname']) {
		echo '<div class="alert alert-danger mb-0">请先填写好数据库并保存后再安装！<hr/><a href="javascript:history.back(-1)"><< 返回上一页</a></div>';
	} else {
		if(!$con=DB::connect($dbconfig['host'],$dbconfig['user'],$dbconfig['pwd'],$dbconfig['dbname'],$dbconfig['port'])){
			if(DB::connect_errno()==2002)
				echo '<div class="alert alert-warning mb-0">连接数据库失败，数据库地址填写错误！</div>';
			elseif(DB::connect_errno()==1045)
				echo '<div class="alert alert-warning mb-0">连接数据库失败，数据库用户名或密码填写错误！</div>';
			elseif(DB::connect_errno()==1049)
				echo '<div class="alert alert-warning mb-0">连接数据库失败，数据库名不存在！</div>';
			else
				echo '<div class="alert alert-warning mb-0">连接数据库失败，['.DB::connect_errno().']'.DB::connect_error().'</div>';
		}else{
			echo '<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>数据库配置文件保存成功！</div>';
			if(DB::query("select * from ".$dbconfig['dbqz']."_config where 1")==FALSE)
				echo '<div class="install-actions btn-center mb-0"><a class="btn btn-primary px-4" href="?do=4">创建数据表<i class="fas fa-arrow-right ms-2"></i></a></div>';
			else
				echo '<div class="list-group">
					<div class="list-group-item list-group-item-info">系统检测到你已安装过卡密系统</div>
					<div class="list-group-item">
						<a href="?do=6" class="btn btn-info w-100">跳过安装</a>
					</div>
					<div class="list-group-item">
						<a href="?do=4&force=1" onclick="if(!confirm(\'强制全新安装将会重置管理员账号和密码为初始值，是否继续？\')){return false;}" class="btn btn-warning w-100">强制全新安装</a>
					</div>
				</div>';
		}
	}
}else{
	$db_host=isset($_POST['db_host'])?$_POST['db_host']:NULL;
	$db_port=isset($_POST['db_port'])?$_POST['db_port']:NULL;
	$db_user=isset($_POST['db_user'])?$_POST['db_user']:NULL;
	$db_pwd=isset($_POST['db_pwd'])?$_POST['db_pwd']:NULL;
	$db_name=isset($_POST['db_name'])?$_POST['db_name']:NULL;

	if($db_host==null || $db_port==null || $db_user==null || $db_pwd==null || $db_name==null){
		echo '<div class="alert alert-danger mb-0">保存错误,请确保每项都不为空<hr/><a href="javascript:history.back(-1)"><< 返回上一页</a></div>';
	} else {
		$config="<?php
\$dbconfig=array(
	'host' => '{$db_host}',
	'port' => {$db_port},
	'user' => '{$db_user}',
	'pwd' => '{$db_pwd}',
	'dbname' => '{$db_name}'
);
?>";

		if(!$con=DB::connect($db_host,$db_user,$db_pwd,$db_name,$db_port)){
			if(DB::connect_errno()==2002)
				echo '<div class="alert alert-warning mb-0">连接数据库失败，数据库地址填写错误！</div>';
			elseif(DB::connect_errno()==1045)
				echo '<div class="alert alert-warning mb-0">连接数据库失败，数据库用户名或密码填写错误！</div>';
			elseif(DB::connect_errno()==1049)
				echo '<div class="alert alert-warning mb-0">连接数据库失败，数据库名不存在！</div>';
			else
				echo '<div class="alert alert-warning mb-0">连接数据库失败，['.DB::connect_errno().']'.DB::connect_error().'</div>';
		}elseif(file_put_contents('../includes/config.php',$config)){
			echo '<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>数据库配置文件保存成功！</div>';
			if(DB::query("select * from site_config where 1")==FALSE)
				echo '<div class="install-actions btn-center mb-0"><a class="btn btn-primary px-4" href="?do=4">创建数据表<i class="fas fa-arrow-right ms-2"></i></a></div>';
			else
				echo '<div class="list-group">
					<div class="list-group-item list-group-item-info">系统检测到你已安装过卡密系统</div>
					<div class="list-group-item">
						<a href="?do=6" class="btn btn-info w-100">跳过安装</a>
					</div>
					<div class="list-group-item">
						<a href="?do=4&force=1" onclick="if(!confirm(\'强制全新安装将会重置管理员账号和密码为初始值，是否继续？\')){return false;}" class="btn btn-warning w-100">强制全新安装</a>
					</div>
				</div>';
		}else
			echo '<div class="alert alert-danger mb-0">保存失败，请确保网站根目录有写入权限<hr/><a href="javascript:history.back(-1)"><< 返回上一页</a></div>';
	}
}
?>
	</div>
</div>
<?php }elseif($do=='4'){step_bar(3);?>
<div class="install-panel">
	<div class="install-panel-head"><i class="fas fa-table"></i>创建数据表</div>
	<div class="install-panel-body">
<?php progress_bar(70); ?>
<?php
$force = isset($_GET['force']) && $_GET['force'] == '1';
include_once '../includes/config.php';
if(!$dbconfig['user']||!$dbconfig['pwd']||!$dbconfig['dbname']) {
	echo '<div class="alert alert-danger mb-0">请先填写好数据库并保存后再安装！<hr/><a href="javascript:history.back(-1)"><< 返回上一页</a></div>';
} else {
	require './db.class.php';
	$sql=file_get_contents("install.sql");
	$sql=explode(';',$sql);
	$cn = DB::connect($dbconfig['host'],$dbconfig['user'],$dbconfig['pwd'],$dbconfig['dbname'],$dbconfig['port']);
	if (!$cn) die('err:'.DB::connect_error());
	DB::query("set sql_mode = ''");
	DB::query("set names utf8");
	$t=0; $e=0; $error='';
	for($i=0;$i<count($sql);$i++) {
		$s = trim($sql[$i]);
		if ($s=='')continue;
		if (preg_match('/^ALTER\s+TABLE\s+`?(\w+)`?\s+ADD\s+PRIMARY\s+KEY/i', $s, $m)) {
			$haspk = DB::count("SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='".DB::escape($m[1])."' AND CONSTRAINT_NAME='PRIMARY'");
			if ($haspk > 0) { ++$t; continue; }
		}
		if(DB::query($s)) {
			++$t;
		} else {
			++$e;
			$error.=DB::error().'<br/>';
		}
	}
	if ($force && $e == 0) {
		// 强制全新安装时重置管理员账号密码，避免旧库残留的 admin_pass 导致 admin123 登录失败
		if (!DB::query("DELETE FROM site_config WHERE `k` IN ('admin_user','admin_pass')") || !DB::query("INSERT INTO site_config (`k`,`v`) VALUES ('admin_user','admin'),('admin_pass','admin123')")) {
			++$e;
			$error.=DB::error().'<br/>';
		}
	}
}
if($e==0) {
	$resetTip = $force ? '，管理员账号和密码已重置为 admin / admin123' : '';
	echo '<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>安装成功！SQL成功'.$t.'句/失败'.$e.'句'.$resetTip.'</div><div class="install-actions btn-center mb-0"><a class="btn btn-primary px-4" href="index.php?do=5">下一步<i class="fas fa-arrow-right ms-2"></i></a></div>';
} else {
	$retryUrl = 'index.php?do=4' . ($force ? '&force=1' : '');
	echo '<div class="alert alert-danger">安装失败<br/>SQL成功'.$t.'句/失败'.$e.'句<br/>错误信息：'.$error.'</div><div class="install-actions btn-center mb-0"><a class="btn btn-primary px-4" href="'.$retryUrl.'"><i class="fas fa-redo me-2"></i>点此进行重试</a></div>';
}
?>
	</div>
</div>

<?php }elseif($do=='5'){step_bar(4);?>
<div class="install-panel">
	<div class="install-panel-head"><i class="fas fa-check-circle"></i>安装完成</div>
	<div class="install-panel-body">
<?php progress_bar(100); ?>
<?php
	@file_put_contents("install.lock",'installed');
	clearpack();
	echo '<div class="text-center my-3"><i class="fas fa-check-circle" style="font-size:3rem;color:#16A34A;"></i></div>';
	echo '<div class="alert alert-success text-center"><strong>安装完成！</strong>初始管理员账号：admin，初始密码：admin123，请登录后立即在「系统设置」中修改密码</div>';
	echo '<div class="install-actions btn-center"><a class="btn btn-secondary" href="../"><i class="fas fa-home me-2"></i>网站首页</a><a class="btn btn-primary" href="../admin/"><i class="fas fa-lock me-2"></i>后台管理</a></div>';
	echo '<hr/><p class="text-muted text-center mb-0" style="font-size:.9rem;">更多设置选项请登录后台管理进行修改。<br/>如果你的空间不支持本地文件读写，请自行在 <code>install/</code> 目录建立 <code>install.lock</code> 文件！</p>';
?>
	</div>
</div>

<?php }elseif($do=='6'){step_bar(4);?>
<div class="install-panel">
	<div class="install-panel-head"><i class="fas fa-check-circle"></i>安装完成</div>
	<div class="install-panel-body">
<?php progress_bar(100); ?>
<?php
	@file_put_contents("install.lock",'installed');
	clearpack();
	echo '<div class="text-center my-3"><i class="fas fa-check-circle" style="font-size:3rem;color:#16A34A;"></i></div>';
	echo '<div class="alert alert-success text-center"><strong>安装完成！</strong>初始管理员账号：admin，初始密码：admin123，请登录后立即在「系统设置」中修改密码</div>';
	echo '<div class="install-actions btn-center"><a class="btn btn-secondary" href="../"><i class="fas fa-home me-2"></i>网站首页</a><a class="btn btn-primary" href="../admin/"><i class="fas fa-lock me-2"></i>后台管理</a></div>';
	echo '<hr/><p class="text-muted text-center mb-0" style="font-size:.9rem;">更多设置选项请登录后台管理进行修改。<br/>如果你的空间不支持本地文件读写，请自行在 <code>install/</code> 目录建立 <code>install.lock</code> 文件！</p>';
?>
	</div>
</div>

<?php }?>

    </div>
</div>
</body>
</html>
