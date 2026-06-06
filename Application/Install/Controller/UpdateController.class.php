<?php
namespace Install\Controller;
use Think\Controller;

class UpdateController extends Controller {
	public $setting;
	public $newflink;

	public function _initialize() {
		$unused = isset($_SERVER['s_1']) ? $GLOBALS[$_SERVER['s_1']] : null;
		if(file_exists(CONF_PATH.'update6.1.lock')) {
			$this->success('您已经升级成功！', '/');
		}
	}

	public function index() {
		$unused = isset($_SERVER['s_1']) ? $GLOBALS[$_SERVER['s_1']] : null;
		$this->success('即将升级mysql数据库...', U('update/mysql'), 5);
	}

	public function mysql() {
		$unused = isset($_SERVER['s_1']) ? $GLOBALS[$_SERVER['s_1']] : null;
		$conn = mysqli_connect(C('DB_HOST'), C('DB_USER'), C('DB_PWD'), C('DB_NAME'), C('DB_PORT'));
		if(!$conn) {
			$this->error('数据库连接失败! ', '/', 10);
		}
		mysqli_select_db($conn, C('DB_NAME'));
		$dbPrefix = C('DB_PREFIX');
		$sqlTpl = file_get_contents(APP_PATH . 'Install/Conf/ygbook_update6.1.tpl');
		$sqlTpl = preg_replace('/yg_/Ums', "$dbPrefix", $sqlTpl);
		$install = new \Org\Util\Install;
		$install->sql_execute($sqlTpl, $conn);
		$this->success('数据库升级成功，将升级友情链接', U('update/flink'), 10);
	}

	public function flink() {
		$unused = isset($_SERVER['s_1']) ? $GLOBALS[$_SERVER['s_1']] : null;
		$this->setting = F('setting');
		$this->newflink = F('flink');
		if(count($this->setting['flink']) > 0 && !$this->newflink) {
			$flinkContent = '';
			foreach($this->setting['flink'] as $key => $val) {
				$flinkContent .= $val['name'] . '|' . $val['url'] . '[line]';
			}
			F('flink', $flinkContent);
			$this->success('友情链接升级成功，将更新系统缓存', U('update/setting'), 10);
		}
		else {
			$this->error('友情链接不存在，或已经升级', '/', 10);
		}
	}

	public function setting() {
		$unused = isset($_SERVER['s_1']) ? $GLOBALS[$_SERVER['s_1']] : null;
		$setting = F('setting');
		$setting['seo']['virtviews'] = '3,10';
		$setting['seo']['searchlimit'] = 30;
		$setting['seo']['advertise'] = 1;
		$setting['seo']['tagtitle'] = '{tagname}_{webname}';
		$setting['seo']['tagkw'] = '{tagname},{webname}';
		$setting['seo']['tagdes'] = '{tagname}相关小说由{webname}为您收录';
		$setting['seo']['author_url'] = 'author/{author}';
		$setting['seo']['authortitle'] = '{author}作品集_{author}作品大全_{webname}';
		$setting['seo']['authorkw'] = '{author}作品集,{author}作品大全,{webname}';
		$setting['seo']['authordes'] = '{author}作品集由{webname}为您收录';
		$setting['seo']['seoword_url'] = 'zhuanti/{ename}';
		$setting['seo']['repick_sign'] = "正在手打中[line]转码失败[line]HTTP/1.1 200";
		$setting['seo']['lazyload'] = 0;
		$setting['seo']['znsearch'] = 0;
		$setting['seo']['pushapi'] = '';
		F('setting', $setting);
		file_put_contents(CONF_PATH . 'update6.1.lock', NOW_TIME);
		$this->success('系统缓存更新成功！', U('update/index'), 10);
	}
}
