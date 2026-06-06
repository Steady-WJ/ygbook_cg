<?php
namespace Home\Controller;
use Home\Controller\BaseController;
use Think\Controller;

class SearchController extends BaseController {
	public function index() {
		$unused = isset($_SERVER['s_1']) ? $_SERVER[$_SERVER['s_1']] : null;
		$action = I('post.action');
		$tdk = array(
			'weburl' => C('NOWHOST') . C('HOME_URL'),
			'webname' => $this->setting['seo']['webname'],
			'src' => is_spider() ? 'src' : 'data-original',
			'znsid' => $this->setting['seo']['znsid']
		);
		if($action == 'search') {
			$query = I('post.q', '', 'htmlspecialchars,trim');
			if (function_exists('mysql_escape_string')) {
				$query = mysql_escape_string(addslashes($query));
			} else {
				$query = addslashes($query);
			}
			$page = I('get.page', '1', 'intval');
			$limit = 60;
			if($query) {
				if(cookie('dosearch')) {
					header('Content-type: text/html; charset=utf-8');
					echo '<script>alert("' . $this->setting['seo']['searchlimit'] . '秒内只能搜索一次，请稍后重试！");location.href="/home/search";</script>';
					die;
				}
				$checkQuery = str_replace(array('.', '\'', '/', '\\', ' '), '__INVALIED__', $query);
				if(strexists($checkQuery, '__INVALIED__')) {
					header('Content-type: text/html; charset=utf-8');
					echo '<script>alert("搜索词不允许包含英文符号和空格，请重试！");location.href="/home/search";</script>';
					die;
				}
				if(strlen($query) > 30) {
					header('Content-type: text/html; charset=utf-8');
					echo '<script>alert("搜索词不能超过10个字！");location.href="/home/search";</script>';
					die;
				}
				if($this->setting['seo']['searchlimit'] > 0) {
					cookie('dosearch', NOW_TIME, $this->setting['seo']['searchlimit']);
				}
				$searchlogModel = M('searchlog');
				$searchLog = $searchlogModel->where(array('searchword' => $query))->find();
				if($searchLog['id']) {
					$logId = intval($searchLog['id']);
					$searchlogModel->where(array('id' => $logId))->setField(array('ip' => get_client_ip(), 'dateline' => NOW_TIME));
					$searchlogModel->where(array('id' => $logId))->setInc('num', 1);
				}
				else {
					$newLog = array('searchword' => $query, 'ip' => get_client_ip(), 'dateline' => NOW_TIME);
					$logId = $searchlogModel->add($newLog);
				}
				$articlesModel = M('articles');
				$where = array(
					'title' => array('like', '%' . $query . '%'),
					'author' => array('like', '%' . $query . '%'),
					'_logic' => 'OR'
				);
				$order = 'id desc';
				$articles = $articlesModel->where($where)->order($order)->limit($limit)->select();
				$count = $articlesModel->where($where)->Count();
				if($count > 0 && $logId) {
					$searchlogModel->where(array('id' => $logId))->setField('hasresult', 1);
				}
				G('end');
				$tdk['runtime'] = G('begin', 'end');
				if($count == 1) {
					$viewUrl = reurl('view', $articles[0]);
					$this->redirect($viewUrl);
				}
				elseif($count == 0) {
					header('Content-type: text/html; charset=utf-8');
					echo '<script>alert("没有搜到相关内容，我们已记录并将尽快添加相关内容，请收藏本站明天再来看哦！\n搜索技巧：字数少、不能错字、不能多字，否则可能搜不到哦");location.href="/home/search";</script>';
					die;
				}
				else {
					foreach($articles as $key => $val) {
						$articles[$key]['rewriteurl'] = reurl('view', $val);
						$articles[$key]['thumb'] = showcover($val['thumb']);
						$articles[$key]['cateurl'] = reurl('cate', $val['cate']);
						$articles[$key]['author'] = $val['author'] ? $val['author'] : '—';
						$val['cates'] = $val['cate'] == $this->category['default']['dir'] ? 'default' : $val['cate'];
						$articles[$key]['catename'] = $this->category[$val['cates']]['name'];
						$articles[$key]['updatetime'] = date('Y-m-d H:i:s', $val['updatetime'] ? $val['updatetime'] : NOW_TIME);
						$articles[$key]['description'] = $val['info'] ? mb_substr($val['info'], 0, 50, 'utf-8') : $val['title'] . '是由作者' . $val['author'] . '创作的' . $articles[$key]['catename'] . '，欢迎您来本站阅读' . $val['title'];
						$articles[$key]['status'] = $val['full'] > 0 ? '完成' : '连载';
						$articles[$key]['lastchapter'] = $val['lastchapter'] ? $val['lastchapter'] : '最近更新>>';
						$articles[$key]['lastchapterurl'] = $val['lastcid'] ? reurl('chapter', array('id' => $val['id'], 'cate' => $val['cate'], 'cid' => $val['lastcid'], 'pinyin' => $val['pinyin'])) : $articles[$key]['rewriteurl'];
					}
					$this->assign('TDK', $tdk);
					$this->assign('q', $query);
					$this->assign('articlelist', $articles);
					$this->display('result');
					die;
				}
			}
		}
		G('end');
		$tdk['runtime'] = G('begin', 'end');
		$this->assign('TDK', $tdk);
		$this->display();
	}
}
