<?php
namespace Home\Controller;
use Think\Controller;

class BaseController extends Controller {
	public $setting;
	public $category;
	public $temppath;
	public $defaultdir;
	public $redomain;

	public function __construct() {
		parent::__construct();
		if(!home_check()) {
			die('&#116;&#104;&#105;&#115;&#32;&#100;&#111;&#109;&#97;&#105;&#110;&#32;&#105;&#115;&#32;&#110;&#111;&#116;&#32;&#97;&#108;&#108;&#111;&#119;&#101;&#100;&#33;');
		}
		if(!file_exists(CONF_PATH.'install.lock')) {
			redirect(U('/install'));
			die;
		}
		G('begin');
		spiderlog();
		$this->setting = F('setting');
		if (isset($this->setting['extra']['cache_type']) && $this->setting['extra']['cache_type'] === 'Redis') {
			C('DATA_CACHE_TYPE', 'Redis');
			C('REDIS_HOST', $this->setting['extra']['redis_host'] ?: '127.0.0.1');
			C('REDIS_PORT', $this->setting['extra']['redis_port'] ?: 6379);
			C('REDIS_PASSWORD', $this->setting['extra']['redis_password'] ?: '');
		}
		$this->category = F('category');
		$this->temppath = TEMP_PATH;
		$this->redomain = C('DATADOMAIN');
		$domain = C('DATADOMAIN');
		if(C('NOWHOST') == C('WAPHOST')) {
			$this->temppath .= 'wap/';
			if ($this->setting['seo']['lazyload'] == 1) {
				$this->setting['seo']['lazyload'] = 0;
			}
		}
		$dataareaConfig = F('dataarea/' . $domain);
		$dataareaList = array();
		foreach($dataareaConfig as $key => $val) {
			if($val['open'] == 'yes') {
				$dataareaList[$key] = F('dataarea/' . $domain . '/dataarea_' . $val['did']);
			}
		}
		$cateList = array(
			'top' => C('HOME_URL') . $this->setting['seo']['topurl'],
			'full' => C('HOME_URL') . $this->setting['seo']['fullurl'],
			'all' => C('HOME_URL') . substr($this->setting['seo']['allurl'], 0, strpos($this->setting['seo']['allurl'], '{ell'))
		);
		$comset = array(
			'znsid' => ($this->setting['seo']['znsid'] && $this->setting['seo']['znsearch'] > 0) ? $this->setting['seo']['znsid'] : null,
			'src' => $this->setting['seo']['lazyload'] > 0 ? 'rel-class="lazyload" src="/Public/images/nocover.jpg" data-original' : 'src',
			'http' => is_HTTPS() ? 'https://' : 'http://'
		);
		if($this->setting['seo']['advertise'] > 0) {
			if(F('advertise_extend')) {
				$advcode = array_merge(F('advertise'), F('advertise_extend'));
			}
			else {
				$advcode = F('advertise');
			}
		}
		else {
			$advcode = null;
		}
		$version = file_get_contents(CONF_PATH . 'ver.txt');
		$this->defaultdir = $this->category['default']['dir'];
		foreach($this->category as $key => $val) {
			$this->category[$key]['url'] = reurl('cate', $val['dir']);
		}
		$this->assign('dataarea_list', $dataareaList);
		$this->assign('category', $this->category);
		$this->assign('statcode', $this->setting['seo']['statcode']);
		$this->assign('maindomain', $this->redomain);
		$this->assign('theme', C('DEFAULT_THEME'));
		$this->assign('catelist', $cateList);
		$this->assign('comset', $comset);
		$this->assign('version', $version);
		$this->assign('advcode', $advcode);
		$this->assign('nowsetting', $this->setting['seo']);
		S(array('expire' => 3600, 'prefix' => $domain, 'length' => 500, 'temp' => $this->temppath));
	}
}
