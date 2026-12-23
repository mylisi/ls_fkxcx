<?php
/* 微信小程序校验配置
 * 推荐通过环境变量注入：WECHAT_APPID / WECHAT_SECRET
 * 也可在后台「系统设置」中保存（保存后会写入本文件）。
 */
$appid = getenv('WECHAT_APPID') ?: '';
$secret = getenv('WECHAT_SECRET') ?: '';
?>
