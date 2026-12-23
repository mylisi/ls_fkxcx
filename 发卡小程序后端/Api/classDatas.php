<?php

/* Copyright (c) 2026 灵思.  SPDX-License-Identifier: MIT AND LicenseRef-Commons-Clause */

error_reporting(0);
include __DIR__ . '/../includes/common.php';
$old_err = error_reporting(0);
ensureUtf8mb4();
error_reporting($old_err);
require __DIR__ . '/../includes/wxLogin.php';
$code = isset($_REQUEST['code']) && !empty($_REQUEST['code']) ? $_REQUEST['code'] : exit('{"code":-1,"msg":"参数补齐！"}');
$wxLogin = wxLogin::wx_login($code);
$wxLogin = json_decode($wxLogin, true);
if ($wxLogin['code'] != 200) {
    exit('{"code":-1,"msg":"' . $wxLogin['msg'] . '！"}');
}
$wxOpenid = $wxLogin['openid'];

ensureUser($wxOpenid);
$DB->query("update kami_user set lasttime='$date' where openid='{$wxOpenid}'");

$daily_limit = isset($conf['daily_video_limit']) ? intval($conf['daily_video_limit']) : 10;
$today = date('Y-m-d');
$daily_record = $DB->get_row("select * from kami_daily_video where openid='{$wxOpenid}' and watch_date='{$today}'");
$daily_watch_count = $daily_record ? $daily_record['watch_count'] : 0;
$interval_limit = isset($conf['interval_video_limit']) ? intval($conf['interval_video_limit']) : 3;
$interval_minutes = isset($conf['interval_minutes']) ? intval($conf['interval_minutes']) : 30;

// 当前时间段内的观看状态，供前端在播放广告前拦截
$interval_record = $DB->get_row("select * from kami_interval_video where openid='{$wxOpenid}'");
$interval_watch_count = 0;
$interval_remaining_seconds = 0;
if ($interval_record) {
    $interval_start = strtotime($interval_record['start_time']);
    $now_ts = strtotime($date);
    if (($now_ts - $interval_start) < $interval_minutes * 60) {
        $interval_watch_count = intval($interval_record['watch_count']);
        $interval_remaining_seconds = max(0, $interval_start + $interval_minutes * 60 - $now_ts);
    }
}

$classDatas['code'] = 200;
$class = $DB->query('select * from kami_class where active=1 order by sort asc');
foreach ($class as $item) {
    $video_record = $DB->get_row("select * from kami_video_record where openid='{$wxOpenid}' and cid='{$item['cid']}'");
    $video_times = intval($item['video_times']);
    $raw_watched = $video_record ? intval($video_record['watch_times']) : 0;
    // 后台调整观看次数后，展示进度不得超过当前要求的次数
    $watched_times = ($video_times > 0) ? min($raw_watched, $video_times) : 0;
    $video_status = ($video_times > 0 && $raw_watched >= $video_times) ? 1 : 0;
    
    $classDatas['class'][] = [
        'cid' => $item['cid'],
        'name' => $item['name'],
        'introduce' => $item['introduce'],
        'usetip' => $item['usetip'],
        'video_times' => $video_times,
        'watched_times' => $watched_times,
        'video_status' => $video_status,
        'image' => $item['image'] ? $item['image'] : '',
    ];
}
$classDatas['data']['xcx_name'] = $conf['xcx_name'];
$classDatas['data']['adVideoId'] = $conf['adVideoId'];
$classDatas['data']['adVideoTip'] = $conf['adVideoTip'];
$classDatas['data']['examine'] = (int)$conf['examine'];
$classDatas['data']['gl1'] = $conf['gl1'];
$classDatas['data']['appid1'] = $conf['appid1'];
$classDatas['data']['path1'] = $conf['path1'];
$classDatas['data']['glimg1'] = $conf['glimg1'];
$classDatas['data']['gl2'] = $conf['gl2'];
$classDatas['data']['appid2'] = $conf['appid2'];
$classDatas['data']['path2'] = $conf['path2'];
$classDatas['data']['glimg2'] = $conf['glimg2'];
$classDatas['data']['daily_video_limit'] = $daily_limit;
$classDatas['data']['daily_watch_count'] = $daily_watch_count;
$classDatas['data']['daily_remaining'] = max(0, $daily_limit - $daily_watch_count);
$classDatas['data']['interval_video_limit'] = $interval_limit;
$classDatas['data']['interval_minutes'] = $interval_minutes;
$classDatas['data']['interval_watch_count'] = $interval_watch_count;
$classDatas['data']['interval_remaining_seconds'] = $interval_remaining_seconds;

exit(json_encode($classDatas));