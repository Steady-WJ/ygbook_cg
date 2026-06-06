<?php namespace Admin\Controller;
use Think\Controller;
class AdminController extends Controller
{
	public $setting;
	public $category;
	public $dataarea;
	public $defaultdir;
	public function __construct()
	{
		parent::__construct();
		$actionName = strtolower(ACTION_NAME);
		if (!in_array($actionName, array(
			'login',
			'logout'
		))) {
			if (!checkadmin()) {
				$loginUrl = str_replace(array(
					'extend',
					'Extend'
				), 'index', U('login'));
				header('Location: '.$loginUrl);
				die;
			}
			if (in_array(strtolower(ACTION_NAME), array(
				'article',
				'dataarea',
				'index',
				'searchlog',
				'advertise',
				'spider'
			))) {
				/* if (!verify_license()) {
					die('&#116;&#104;&#105;&#115;&#32;&#100;&#111;&#109;&#97;&#105;&#110;&#32;&#105;&#115;&#32;&#110;&#111;&#116;&#32;&#97;&#108;&#108;&#111;&#119;&#101;&#100;&#33;');
				} */
			}
		}
		$this->setting = F('setting');
		if (isset($this->setting['extra']['cache_type']) && $this->setting['extra']['cache_type'] === 'Redis') {
			C('DATA_CACHE_TYPE', 'Redis');
			C('REDIS_HOST', $this->setting['extra']['redis_host'] ?: '127.0.0.1');
			C('REDIS_PORT', $this->setting['extra']['redis_port'] ?: 6379);
			C('REDIS_PASSWORD', $this->setting['extra']['redis_password'] ?: '');
		}
		$this->category = F('category');
		$this->dataarea = F('dataarea');
		$this->defaultdir = $this->category['default']['dir'];
		$activeList[$actionName] = ' class="am-active"';
		if (in_array(strtolower($actionName), array(
			'category',
			'dataarea',
			'searchlog',
			'tags',
			'advertise',
			'seowords',
			'advertise',
			'pickers'
		))) {
			$aminClass = 'am-in';
			$this->assign('amin', $aminClass);
		}
		$this->assign('active', $activeList);
	}
}

