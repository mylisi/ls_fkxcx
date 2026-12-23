<?php
/* 数据库配置
 * 推荐通过环境变量注入：DB_HOST / DB_PORT / DB_USER / DB_PASSWORD / DB_NAME
 * 也可直接修改下方占位符；安装向导运行时会写入实际配置。
 */
$dbconfig = array(
	'host' => getenv('DB_HOST') ?: 'localhost',
	'port' => getenv('DB_PORT') ? (int)getenv('DB_PORT') : 3306,
	'user' => getenv('DB_USER') ?: 'your_db_user',
	'pwd' => getenv('DB_PASSWORD') ?: 'your_db_password',
	'dbname' => getenv('DB_NAME') ?: 'your_db_name'
);
?>
