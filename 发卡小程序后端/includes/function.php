<?php

/* Copyright (c) 2026 灵思.  SPDX-License-Identifier: MIT AND LicenseRef-Commons-Clause */

function real_ip(){
$ip = $_SERVER['REMOTE_ADDR'];
if (isset($_SERVER['HTTP_CLIENT_IP']) && preg_match('/^([0-9]{1,3}\.){3}[0-9]{1,3}$/', $_SERVER['HTTP_CLIENT_IP'])) {
	$ip = $_SERVER['HTTP_CLIENT_IP'];
} elseif(isset($_SERVER['HTTP_X_FORWARDED_FOR']) AND preg_match_all('#\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}#s', $_SERVER['HTTP_X_FORWARDED_FOR'], $matches)) {
	foreach ($matches[0] AS $xip) {
		if (!preg_match('#^(10|172\.16|192\.168)\.#', $xip)) {
			$ip = $xip;
			break;
		}
	}
}
return $ip;
}
function daddslashes($string, $force = 0, $strip = FALSE) {
	// get_magic_quotes_gpc() 在 PHP 7.4+ 中已弃用，在 PHP 8.0+ 中已移除
	$magic_quotes_gpc = (version_compare(PHP_VERSION, '5.4.0') >= 0) ? false : (function_exists('get_magic_quotes_gpc') ? get_magic_quotes_gpc() : false);
	!defined('MAGIC_QUOTES_GPC') && define('MAGIC_QUOTES_GPC', $magic_quotes_gpc);
	if(!MAGIC_QUOTES_GPC || $force) {
		if(is_array($string)) {
			foreach($string as $key => $val) {
				$string[$key] = daddslashes($val, $force, $strip);
			}
		} else {
			$string = addslashes($strip ? stripslashes($string) : $string);
		}
	}
	return $string;
}
function authcode($string, $operation = 'DECODE', $key = '', $expiry = 0) {
	$ckey_length = 4;
	$key = md5($key ? $key : ENCRYPT_KEY);
	$keya = md5(substr($key, 0, 16));
	$keyb = md5(substr($key, 16, 16));
	$keyc = $ckey_length ? ($operation == 'DECODE' ? substr($string, 0, $ckey_length): substr(md5(microtime()), -$ckey_length)) : '';
	$cryptkey = $keya.md5($keya.$keyc);
	$key_length = strlen($cryptkey);
	$string = $operation == 'DECODE' ? base64_decode(substr($string, $ckey_length)) : sprintf('%010d', $expiry ? $expiry + time() : 0).substr(md5($string.$keyb), 0, 16).$string;
	$string_length = strlen($string);
	$result = '';
	$box = range(0, 255);
	$rndkey = array();
	for($i = 0; $i <= 255; $i++) {
		$rndkey[$i] = ord($cryptkey[$i % $key_length]);
	}
	for($j = $i = 0; $i < 256; $i++) {
		$j = ($j + $box[$i] + $rndkey[$i]) % 256;
		$tmp = $box[$i];
		$box[$i] = $box[$j];
		$box[$j] = $tmp;
	}
	for($a = $j = $i = 0; $i < $string_length; $i++) {
		$a = ($a + 1) % 256;
		$j = ($j + $box[$a]) % 256;
		$tmp = $box[$a];
		$box[$a] = $box[$j];
		$box[$j] = $tmp;
		$result .= chr(ord($string[$i]) ^ ($box[($box[$a] + $box[$j]) % 256]));
	}
	if($operation == 'DECODE') {
		if((substr($result, 0, 10) == 0 || substr($result, 0, 10) - time() > 0) && substr($result, 10, 16) == substr(md5(substr($result, 26).$keyb), 0, 16)) {
			return substr($result, 26);
		} else {
			return '';
		}
	} else {
		return $keyc.str_replace('=', '', base64_encode($result));
	}
}

function flash_set($msg, $type = 'success')
{
    $_SESSION['flash_msg'] = $msg;
    $_SESSION['flash_type'] = $type;
}
function flash_redirect($url)
{
    header('Location: ' . $url);
    exit;
}
function flash_render()
{
    if (empty($_SESSION['flash_msg'])) return;
    $type = isset($_SESSION['flash_type']) && in_array($_SESSION['flash_type'], array('success', 'danger', 'warning', 'info'), true) ? $_SESSION['flash_type'] : 'info';
    $msg = htmlspecialchars($_SESSION['flash_msg'], ENT_QUOTES, 'UTF-8');
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
    echo '<div class="alert alert-' . $type . ' alert-dismissible fade show flash-alert" role="alert" style="position:fixed;top:70px;left:50%;transform:translateX(-50%);z-index:1090;min-width:240px;max-width:90%;text-align:center;">'
        . $msg
        . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>'
        . '<script>setTimeout(function(){var el=document.querySelector(".flash-alert");if(el&&window.bootstrap){bootstrap.Alert.getOrCreateInstance(el).close();}},2500);</script>';
}
function saveSetting($k, $v){
	global $DB;
	$v = daddslashes($v);
	return $DB->query("REPLACE INTO site_config SET v='$v',k='$k'");
}
function ensureUser($openid)
{
	global $DB;
	global $date;
	$myUser = $DB->get_row("select * from kami_user where openid='{$openid}'");
	if (!$myUser) {
		$spl = "insert into `kami_user` (`gtkid`,`openid`,`rate`,`addtime`,`lasttime`,`ip`) values ('" . getGTK($openid) . "','" . $openid . "',100,'" . $date . "','" . $date . "','" . real_ip() . "')";
		if (!$DB->query($spl)) {
			exit('{"code":-1,"msg":"注册失败！"}');
		}
		$myUser = $DB->get_row("select * from kami_user where openid='{$openid}'");
	}
	return $myUser;
}
function ensureClassImageColumn()
{
	global $DB;
	$row = $DB->get_row("SHOW COLUMNS FROM kami_class LIKE 'image'");
	if (!$row) {
		$DB->query("ALTER TABLE kami_class ADD COLUMN `image` varchar(255) DEFAULT NULL COMMENT '商品图片'");
	}
}
function ensureUtf8mb4()
{
	global $DB;
	$row = $DB->get_row("SHOW TABLE STATUS LIKE 'kami_class'");
	if ($row && isset($row['Collation']) && strpos($row['Collation'], 'utf8mb4') === false) {
		// kami_class 没有变长索引，可直接整体转换（含 introduce/usetip/image/name 等）
		$DB->query("ALTER TABLE kami_class CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
		// 其余表仅转换可能含 emoji 的非索引文本列，规避 site_config 主键(varchar255)超长索引问题
		$colsDef = array(
			'kami_faka' => array('km' => 'varchar(255)', 'users' => 'text'),
			'kami_user' => array('openid' => 'text', 'ip' => 'text'),
			'site_config' => array('v' => 'text'),
			'kami_video_record' => array('openid' => 'text'),
			'kami_daily_video' => array('openid' => 'text'),
			'kami_interval_video' => array('openid' => 'text'),
		);
		foreach ($colsDef as $tbl => $cols) {
			$mods = array();
			foreach ($cols as $c => $type) {
				$mods[] = "MODIFY `$c` $type CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
			}
			$DB->query("ALTER TABLE `$tbl` " . implode(', ', $mods));
		}
	}
}
?>
