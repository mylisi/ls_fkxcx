CREATE TABLE IF NOT EXISTS `kami_class` (
  `cid` int(11) NOT NULL COMMENT '分类名ID',
  `sort` int(11) NOT NULL DEFAULT '10' COMMENT '排序',
  `name` varchar(255) NOT NULL COMMENT '分类名称',
  `introduce` text COMMENT '介绍',
  `usetip` text COMMENT '使用提示',
  `video_times` int(11) NOT NULL DEFAULT '1' COMMENT '需要观看的激励视频次数',
  `active` tinyint(2) NOT NULL DEFAULT '0' COMMENT '显示/隐藏',
  `image` varchar(255) DEFAULT NULL COMMENT '商品图片'
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `kami_faka` (
  `kid` int(11) NOT NULL,
  `cid` int(11) NOT NULL,
  `km` varchar(255) DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  `usetime` datetime DEFAULT NULL,
  `users` text,
  `mode` int(255) DEFAULT NULL COMMENT '获取方式'
) ENGINE=InnoDB DEFAULT CHARSET=utf8;


CREATE TABLE IF NOT EXISTS `kami_user` (
  `id` int(255) NOT NULL,
  `openid` text NOT NULL COMMENT '用户openid',
  `gtkid` int(255) NOT NULL COMMENT 'gtk算法id',
  `rate` int(11) DEFAULT '100' COMMENT '率',
  `addtime` datetime NOT NULL COMMENT '创建时间',
  `lasttime` datetime NOT NULL COMMENT '最后登录时间',
  `ip` text COMMENT 'IP'
) ENGINE=InnoDB DEFAULT CHARSET=utf8;


CREATE TABLE IF NOT EXISTS `site_config` (
  `k` varchar(255) NOT NULL,
  `v` text
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

INSERT IGNORE INTO `site_config` (`k`, `v`) VALUES
('admin_pass', 'admin123'),
('admin_user', 'admin'),
('adVideoTip', ''),
('adVideoId', ''),
('examine', '2'),
('xcx_name', '发卡小程序'),
('shareTitle', ''),
('shareImg', ''),
('daily_video_limit', '10'),
('interval_video_limit', '3'),
('interval_minutes', '30');

ALTER TABLE `kami_class`
  ADD PRIMARY KEY (`cid`);

ALTER TABLE `kami_faka`
  ADD PRIMARY KEY (`kid`);

ALTER TABLE `kami_user`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `site_config`
  ADD PRIMARY KEY (`k`);

ALTER TABLE `kami_class`
  MODIFY `cid` int(11) NOT NULL AUTO_INCREMENT COMMENT '分类名ID';

ALTER TABLE `kami_faka`
  MODIFY `kid` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `kami_user`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT;

CREATE TABLE IF NOT EXISTS `kami_video_record` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `openid` text NOT NULL COMMENT '用户openid',
  `cid` int(11) NOT NULL COMMENT '分类ID',
  `watch_times` int(11) NOT NULL DEFAULT '0' COMMENT '已观看次数',
  `last_watch_time` datetime DEFAULT NULL COMMENT '最后观看时间',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否已完成 0未完成 1已完成',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `kami_daily_video` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `openid` text NOT NULL COMMENT '用户openid',
  `watch_date` date NOT NULL COMMENT '观看日期',
  `watch_count` int(11) NOT NULL DEFAULT '0' COMMENT '当日观看次数',
  PRIMARY KEY (`id`),
  UNIQUE KEY `openid_date` (`openid`(32),`watch_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `kami_interval_video` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `openid` text NOT NULL COMMENT '用户openid',
  `start_time` datetime NOT NULL COMMENT '开始时间',
  `watch_count` int(11) NOT NULL DEFAULT '0' COMMENT '时间段内观看次数',
  PRIMARY KEY (`id`),
  UNIQUE KEY `openid` (`openid`(32))
) ENGINE=InnoDB DEFAULT CHARSET=utf8;