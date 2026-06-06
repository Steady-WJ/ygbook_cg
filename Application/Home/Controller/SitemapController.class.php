<?php
namespace Home\Controller;
use Home\Controller\BaseController;
use Think\Controller;

class SitemapController extends BaseController {
	public $temppath;
	public function sitemap_extend() {
		ob_end_clean();
		header('Content-type:text/xml');
		$this->temppath=TEMP_PATH;
		if(C('NOWHOST')==C('WAPHOST')) {
			$this->temppath .= 'wap/';
		}
		$limit = I('get.limit', '', 'intval') ? I('get.limit', '', 'intval') : 1000;
		$index = '99';
		$cacheKey = 'sitemap_extend_' . $_SERVER['HTTP_HOST'] . '_' . $limit;
		$sitemapData = S($cacheKey, '', array('temp' => $this->temppath));
		if(!$sitemapData) {
			$articleModel = M('articles');
			$articles = $articleModel->alias('a')->join(C('DB_PREFIX') . 'article_views av ON a.id=av.aid')->order('av.monthviews desc,a.id desc')->limit($limit)->select();
			foreach($articles as $key => $article) {
				$articles[$key]['rewriteurl'] = C('NOWHOST') . reurl('view', $article);
			}
			$data['maplist'] = $articles;
			$data['weburl'] = C('NOWHOST') . C('HOME_URL');
			$data['dateline'] = date('Y-m-d');
			$sitemapData['mapinfo'] = $data;
			S($cacheKey, $sitemapData, array('temp' => $this->temppath, 'expire' => 3600 * 5));
		}
		$this->assign('sitemapdata', $sitemapData);
		$this->assign('index', $index);
		$this->display('Extend/sitemapxml');
	}
	public function sitemap_sm() {
		ob_end_clean();
		header('Content-type:text/xml');
		$index = I('get.index', '', 'intval');
		if($index > 0) {
			$cacheKey = 'sitemap_sm_' . $index;
		}
		else {
			$cacheKey = 'sitemap_sm_index';
		}
		$sitemapData = S($cacheKey, '', array('temp' => $this->temppath));
		$setting = F('setting');
		if(!$sitemapData) {
			$articleModel = M('articles');
			$sitemapData['dateline'] = date('Y-m-d');
			$limit = 1000;
			if($index > 0) {
				$startId = ($index - 1) * $limit;
				$endId = $index * $limit + 1;
				$articles = $articleModel->where("thumb is not null and info is not null and id > %d and id < %d", intval($startId), intval($endId))->order('id desc')->select();
				$novels = array();
				foreach($articles as $key => $article) {
					$novels[$key]['rewriteurl'] = reurl('view', $article);
					$novels[$key]['updatetime'] = date('Y-m-d', $article['updatetime'] ? $article['updatetime'] : NOW_TIME);
					$novels[$key]['title'] = utf8_for_xml($article['title']);
					$novels[$key]['author'] = utf8_for_xml($article['author']);
					$novels[$key]['author_encode'] = urlencode($article['author']);
					$novels[$key]['thumb'] = showcover($article['thumb']);
					if(substr($novels[$key]['thumb'], 0, 4) != 'http') {
						$novels[$key]['thumb'] = C('NOWHOST') . $novels[$key]['thumb'];
					}
					$novels[$key]['description'] = utf8_for_xml(cleanHtml($article['info']));
					$article['cates'] = $article['cate'] == $this->category['default']['dir'] ? 'default' : $article['cate'];
					$novels[$key]['catename'] = $this->category[$article['cates']]['name'];
					$novels[$key]['status'] = $article['full'] > 0 ? 2 : 1;
					$novels[$key]['views'] = $article['views'];
					$novels[$key]['lastchapter'] = $article['lastchapter'];
					$novels[$key]['lastchapterurl'] = $article['lastcid'] ? reurl('chapter', array('id' => $article['id'], 'cate' => $article['cate'], 'cid' => $article['lastcid'])) : $novels[$key]['rewriteurl'];
					$novels[$key]['webtitle'] = str_replace(array('{cate}', '{webname}', '{title}', '{author}', '{keyword}'), array($novels[$key]['catename'], $setting['seo']['webname'], $novels[$key]['title'], $novels[$key]['author'], ''), $setting['seo']['viewtitle']);
				}
				$sitemapData['novellist'] = $novels;
				S($cacheKey, $sitemapData, array('temp' => $this->temppath, 'expire' => 3600 * 5));
			}
			else {
				$totalArticles = $articleModel->Count();
				$totalPages = ceil($totalArticles / $limit);
				$mapList = array();
				for($i = 1; $i <= $totalPages; $i++) {
					$mapList[]['listurl'] = '/home/sitemap/sitemap_sm' . '?index=' . $i;
				}
				$sitemapData['maplist'] = $mapList;
				S($cacheKey, $sitemapData, array('temp' => $this->temppath, 'expire' => 3600 * 12));
			}
		}
		$this->assign('setting', $setting);
		$this->assign('sitemapdata', $sitemapData);
		$this->assign('index', $index);
		$this->display('Extend/sitemap_sm');
	}
}
