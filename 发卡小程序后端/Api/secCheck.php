<?php
/**
 * 微信小程序内容安全检测接口
 *
 * 文本：security.msgSecCheck（v2）
 * 图片：security.imgSecCheck
 *
 * 调用方式：
 *   POST /Api/secCheck.php?action=text&code=wx.login返回的code
 *   Body(JSON)：{"content":"需要检测的文本"}
 *
 *   POST /Api/secCheck.php?action=image&code=wx.login返回的code
 *   Body(multipart/form-data)：media=图片文件
 *
 * 统一返回：
 *   通过    {"code":1,"msg":"ok"}
 *   违规    {"code":87014,"msg":"您发布的内容含违规信息"}
 *   失败    {"code":-1,"msg":"内容安全检测失败，请稍后重试"}
 */
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

include __DIR__ . '/wechatConfig.php';
include __DIR__ . '/../includes/common.php';
require_once __DIR__ . '/../includes/wxLogin.php';
if (!empty($conf['appid'])) $appid = $conf['appid'];
if (!empty($conf['secret'])) $secret = $conf['secret'];

if (empty($appid) || empty($secret)) {
    sec_out(-1, '内容安全服务未配置');
}

$action = isset($_GET['action']) ? trim($_GET['action']) : '';
$code = isset($_GET['code']) ? trim($_GET['code']) : '';

if ($action !== 'text' && $action !== 'image') {
    sec_out(-1, '缺少检测类型');
}
if ($code === '') {
    sec_out(-1, '缺少用户凭证，请重新进入小程序');
}

// 通过 wx.login 的 code 换取 openid，确保请求来自真实小程序用户
$openid = sec_get_openid($code);
if ($openid === '') {
    sec_out(-1, '用户身份校验失败，请重新进入小程序');
}

$token = sec_access_token($appid, $secret);
if ($token === '') {
    sec_out(-1, '内容安全服务暂不可用，请稍后重试');
}

if ($action === 'text') {
    $raw = file_get_contents('php://input');
    $body = json_decode($raw, true);
    if (!is_array($body) && !empty($_POST)) {
        $body = $_POST;
    }
    $content = isset($body['content']) ? trim((string)$body['content']) : '';
    if ($content === '') {
        sec_out(1, 'ok');
    }
    $result = sec_check_text($token, $appid, $secret, $content, $openid);
} else {
    if (!isset($_FILES['media']) || !is_uploaded_file($_FILES['media']['tmp_name'])) {
        sec_out(-1, '未接收到图片文件');
    }
    $image = sec_prepare_image($_FILES['media']);
    if (!$image) {
        sec_out(-1, '图片读取失败，请重新选择');
    }
    $result = sec_check_image($token, $appid, $secret, $image);
    if (!empty($image['cleanup'])) {
        @unlink($image['path']);
    }
}

if ($result === 87014) {
    sec_out(87014, '您发布的内容含违规信息');
}
if ($result === 0) {
    sec_out(1, 'ok');
}
sec_out(-1, '内容安全检测失败，请稍后重试');

/* ---------------------------------------------------------------- */

function sec_out($code, $msg)
{
    echo json_encode(array('code' => $code, 'msg' => $msg), JSON_UNESCAPED_UNICODE);
    exit;
}

function sec_get_openid($code)
{
    // 同一批图片检测会复用同一个 code，缓存 5 分钟避免重复换取失败
    $cacheFile = sys_get_temp_dir() . '/wx_sec_code_' . md5($code) . '.json';
    if (is_file($cacheFile)) {
        $cache = json_decode(@file_get_contents($cacheFile), true);
        if (is_array($cache) && !empty($cache['openid']) && !empty($cache['expire_at']) && (int)$cache['expire_at'] > time()) {
            return $cache['openid'];
        }
    }

    $login = wxLogin::wx_login($code);
    $data = json_decode($login, true);
    if (is_array($data) && isset($data['code']) && (int)$data['code'] === 200 && !empty($data['openid'])) {
        $cache = array('openid' => $data['openid'], 'expire_at' => time() + 300);
        @file_put_contents($cacheFile, json_encode($cache), LOCK_EX);
        @chmod($cacheFile, 0600);
        return $data['openid'];
    }
    return '';
}

/** 获取并缓存 access_token */
function sec_access_token($appid, $secret, $force = false)
{
    $cacheFile = sys_get_temp_dir() . '/wx_sec_token_' . md5($appid . $secret) . '.json';
    $now = time();

    if (!$force && is_file($cacheFile)) {
        $cache = json_decode(@file_get_contents($cacheFile), true);
        if (is_array($cache) && !empty($cache['access_token']) && !empty($cache['expire_at']) && (int)$cache['expire_at'] > $now + 60) {
            return $cache['access_token'];
        }
    }

    $url = 'https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential'
        . '&appid=' . urlencode($appid) . '&secret=' . urlencode($secret);
    $res = wxLogin::httpGetRequest($url);
    $data = json_decode($res, true);
    if (!is_array($data) || empty($data['access_token'])) {
        return '';
    }

    $cache = array(
        'access_token' => $data['access_token'],
        'expire_at' => $now + (int)$data['expires_in'] - 300,
    );
    @file_put_contents($cacheFile, json_encode($cache), LOCK_EX);
    @chmod($cacheFile, 0600);
    return $data['access_token'];
}

function sec_post_json($url, $payload)
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}

function sec_post_file($url, $filePath, $mime)
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_POSTFIELDS, array(
        'media' => new CURLFile($filePath, $mime, 'media'),
    ));
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}

/**
 * 文本检测
 * @return int 0 通过 / 87014 违规 / -1 失败
 */
function sec_check_text($token, $appid, $secret, $content, $openid)
{
    $chunks = sec_split_text($content, 2000);
    $retried = false;

    foreach ($chunks as $chunk) {
        $result = sec_msg_check_once($token, $chunk, $openid);

        if ($result === 0) {
            continue;
        }
        if ($result === 87014) {
            return 87014;
        }
        // token 失效时刷新一次并重试
        if ($result === -2 && !$retried) {
            $retried = true;
            $token = sec_access_token($appid, $secret, true);
            if ($token === '') {
                return -1;
            }
            $result = sec_msg_check_once($token, $chunk, $openid);
            if ($result === 0) {
                continue;
            }
            if ($result === 87014) {
                return 87014;
            }
        }
        return -1;
    }

    return 0;
}

/**
 * 单次文本检测
 * msgSecCheck v2 违规时 errcode 仍为 0，需要读取 result.suggest
 * @return int 0 通过 / 87014 违规 / -2 token 失效 / -1 失败
 */
function sec_msg_check_once($token, $content, $openid)
{
    $url = 'https://api.weixin.qq.com/wxa/msg_sec_check?access_token=' . urlencode($token);
    $res = sec_post_json($url, array(
        'content' => $content,
        'version' => 2,
        'scene' => 2,
        'openid' => $openid,
    ));
    $data = json_decode($res, true);
    if (!is_array($data) || !isset($data['errcode'])) {
        return -1;
    }

    $errcode = (int)$data['errcode'];
    if ($errcode === 0) {
        if (isset($data['result']['suggest'])) {
            $suggest = $data['result']['suggest'];
            if ($suggest === 'risky' || $suggest === 'review') {
                return 87014;
            }
        }
        return 0;
    }
    if ($errcode === 87014) {
        return 87014;
    }
    if (in_array($errcode, array(40001, 40014, 42001), true)) {
        return -2;
    }
    return -1;
}

/** 按字符数切分文本，避免单次超过 2500 字 */
function sec_split_text($text, $size)
{
    $out = array();
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        $len = mb_strlen($text, 'UTF-8');
        for ($i = 0; $i < $len; $i += $size) {
            $out[] = mb_substr($text, $i, $size, 'UTF-8');
        }
    } else {
        $len = strlen($text);
        for ($i = 0; $i < $len; $i += $size) {
            $out[] = substr($text, $i, $size);
        }
    }
    return $out;
}

/**
 * 图片检测
 * @return int 0 通过 / 87014 违规 / -1 失败
 */
function sec_check_image($token, $appid, $secret, $image)
{
    $url = 'https://api.weixin.qq.com/wxa/img_sec_check?access_token=' . urlencode($token);
    $res = sec_post_file($url, $image['path'], $image['mime']);
    $data = json_decode($res, true);

    if (is_array($data) && isset($data['errcode'])
        && in_array((int)$data['errcode'], array(40001, 42001, 40014), true)) {
        $token = sec_access_token($appid, $secret, true);
        if ($token === '') {
            return -1;
        }
        $url = 'https://api.weixin.qq.com/wxa/img_sec_check?access_token=' . urlencode($token);
        $res = sec_post_file($url, $image['path'], $image['mime']);
        $data = json_decode($res, true);
    }

    if (!is_array($data) || !isset($data['errcode'])) {
        return -1;
    }
    $errcode = (int)$data['errcode'];
    if ($errcode === 0) {
        if (isset($data['result']['suggest'])) {
            $suggest = $data['result']['suggest'];
            if ($suggest === 'risky' || $suggest === 'review') {
                return 87014;
            }
        }
        return 0;
    }
    if ($errcode === 87014) {
        return 87014;
    }
    return -1;
}

/**
 * 压缩图片：微信要求图片不超过 750x1334、1MB
 * 返回 array('path' => 本地路径, 'mime' => MIME, 'cleanup' => 是否临时文件)
 */
function sec_prepare_image($file)
{
    $tmp = $file['tmp_name'];
    $mime = isset($file['type']) && $file['type'] ? $file['type'] : 'image/jpeg';
    $info = @getimagesize($tmp);
    if (is_array($info) && !empty($info['mime'])) {
        $mime = $info['mime'];
    }
    $fallback = array('path' => $tmp, 'mime' => $mime, 'cleanup' => false);

    if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
        return $fallback;
    }

    $raw = @file_get_contents($tmp);
    if ($raw === false || $raw === '') {
        return $fallback;
    }
    $src = @imagecreatefromstring($raw);
    if (!$src) {
        return $fallback;
    }

    $w = imagesx($src);
    $h = imagesy($src);
    if ($w < 1 || $h < 1) {
        imagedestroy($src);
        return $fallback;
    }

    $scale = max($w / 750, $h / 1334, 1);
    $nw = max(1, (int)round($w / $scale));
    $nh = max(1, (int)round($h / $scale));

    $dst = imagecreatetruecolor($nw, $nh);
    $white = imagecolorallocate($dst, 255, 255, 255);
    imagefilledrectangle($dst, 0, 0, $nw, $nh, $white);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

    $base = tempnam(sys_get_temp_dir(), 'wxsec_');
    @unlink($base);
    $out = $base . '.jpg';

    $quality = 85;
    imagejpeg($dst, $out, $quality);
    // 仍超过 1MB 时降低质量重新导出
    if (is_file($out) && filesize($out) > 1048576) {
        imagejpeg($dst, $out, 65);
    }

    imagedestroy($src);
    imagedestroy($dst);

    if (!is_file($out)) {
        return $fallback;
    }
    return array('path' => $out, 'mime' => 'image/jpeg', 'cleanup' => true);
}
