<?php //https://www.woytu.com/?>
<?php namespace Install\Controller;
use Think\Controller;
class IndexController extends Controller
{
	public function _initialize()
	{
		if (file_exists(CONF_PATH.'install.lock')) {
			$this->error('无法重复安装，请删除/Application/Common/Conf/install.lock才能再次安装！');
		}
	}

	public function index()
	{
		$this->assign('title', '欢迎使用 - YGBOOK安装程序');
		$this->display();
	}

	public function check()
	{
		/* if (!verify_license()) {
			die('&#116;&#104;&#105;&#115;&#32;&#100;&#111;&#109;&#97;&#105;&#110;&#32;&#105;&#115;&#32;&#110;&#111;&#116;&#32;&#97;&#108;&#108;&#111;&#119;&#101;&#100;&#33;');
		} */
		$title = '服务器环境检测 - YGBOOK安装程序';
		$sysInfo['os'] = PHP_OS;
		$sysInfo['web_server'] = $_SERVER['SERVER_SOFTWARE'];
		$sysInfo['php_ver'] = PHP_VERSION;
		$sysInfo['mysql_ver'] = extension_loaded('mysql') ? 'mysql' : (extension_loaded('mysqli') ? 'mysqli' : '否');
		$sysInfo['zlib'] = function_exists('gzclose') ? '是' : '否';
		$sysInfo['timezone'] = function_exists('date_default_timezone_get') ? date_default_timezone_get() : '无需设置';
		$sysInfo['socket'] = function_exists('fsockopen') ? '是' : '否';
		$sysInfo['gd'] = extension_loaded('gd') ? '是' : '否';
		$dirs = array(
			RUNTIME_PATH,
			TEMP_PATH,
			TEMP_PATH.'cate/',
			TEMP_PATH.'chaptercache/',
			TEMP_PATH.'dataarea/',
			TEMP_PATH.'index/',
			TEMP_PATH.'tags/',
			TEMP_PATH.'wap/',
			TEMP_PATH.'wap/cate/',
			TEMP_PATH.'wap/index/',
			TEMP_PATH.'wap/tags/',
			DATA_PATH,
			DATA_PATH.'dataarea/',
			DATA_PATH.'view/book/',
			DATA_PATH.'view/chapter/',
			DATA_PATH.'view/chaptercont/',
			DATA_PATH.'view/newchapter/',
			CACHE_PATH,
			LOG_PATH,
			CONF_PATH
		);
		$noWrite = false;
		foreach ($dirs as $dirPath) {
			$dir = $dirPath;
			if (!file_exists($dir)) {
				mkdir($dir, 0777);
			}
			$install = new \Org\Util\Install;
			$writeState = $install->check_writeable($dir);
			if ($writeState == '1') {
				$writeHtml = "<b class='write'>可写</b>";
			}
			elseif ($writeState == '0'){
				$writeHtml = "<b class='noWrite'>不可写</b>";
				$noWrite = true;
			}
			elseif ($writeState == '2'){
				$writeHtml = "<b class='noWrite'>不存在</b>";
				$noWrite = true;
			}
			$writable[] = array(
				'dir' => $dirPath,
				'if_write' => $writeHtml
			);
		}
		$this->assign('title', $title);
		$this->assign('sys_info', $sysInfo);
		$this->assign('writeable', $writable);
		$this->assign('no_write', $noWrite);
		$this->display();
	}

	public function setting()
	{
		$title = '基本设置 - YGBOOK安装程序';
		$this->assign('title', $title);
		$this->display();
	}

	public function install()
	{
		/* if (!verify_license()) {
			die('&#116;&#104;&#105;&#115;&#32;&#100;&#111;&#109;&#97;&#105;&#110;&#32;&#105;&#115;&#32;&#110;&#111;&#116;&#32;&#97;&#108;&#108;&#111;&#119;&#101;&#100;&#33;');
		} */
		$dbHost = I('post.dbhost');
		$dbPort = I('post.dbport');
		$dbUser = I('post.dbuser');
		$dbPass = I('post.dbpass');
		$dbName = I('post.dbname');
		$dbPrefix = I('post.prefix');
		$adminUser = I('post.username');
		$adminPass = I('post.password');
		$adminPassConfirm = I('post.password_confirm');
		if (!$dbHost || !$dbUser || !$dbPass || !$dbName || !$dbPrefix || !$adminUser
			|| !$adminPass) {
			$this->error('配置信息填写不完整，请重新填写！', U('index/setting'));
		}
		if ($adminPass != $adminPassConfirm) {
			$this->error('两次后台密码输入不一致，请重新输入！', U('index/setting'));
		}
		$link = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
		if (!$link) {
			$this->error('数据库连接失败! 请检查连接参数。', U('index/setting'));
		}
		$dbTpl = file_get_contents(APP_PATH.'Install/Conf/database.tpl');
		$dbConfig = str_replace(array(
			'{dbhost}',
			'{dbname}',
			'{dbuser}',
			'{dbpwd}',
			'{dbport}',
			'{dbpre}'
		), array(
			$dbHost,
			$dbName,
			$dbUser,
			$dbPass,
			$dbPort,
			$dbPrefix
		), $dbTpl);
		file_put_contents(CONF_PATH.'database.php', $dbConfig);
		mysqli_query($link, "CREATE DATABASE IF NOT EXISTS `$dbName` default charset utf8 COLLATE utf8_general_ci");
		mysqli_select_db($link, $dbName);
		$sqlContent = file_get_contents(APP_PATH.'Install/Conf/ygbook_install.tpl');
		$sqlContent = preg_replace('/yg_/Ums', "$dbPrefix", $sqlContent);
		$install = new \Org\Util\Install;
		$install->sql_execute($sqlContent, $link);
		$hashedPass = substr(md5($adminPass), 4, 18);
		$updateSql = "UPDATE {$dbPrefix}

	settingmeta SET meta_value = '$adminUser' WHERE meta_key = 'adminname';"
		. '
'."UPDATE {$dbPrefix}

settingmeta SET meta_value = '$hashedPass' WHERE meta_key = 'adminpwd';";
$install->sql_execute($updateSql, $link);
file_put_contents(CONF_PATH.'install.lock', NOW_TIME);
$this->success('安装成功，1秒后转向后台登录页面！', U('/admin'));
}
}
