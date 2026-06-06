<?php
namespace Home\Controller;
use Home\Controller\BaseController;
use Think\Controller;

class ExtendController extends BaseController {
	public function seoword() {
		$id = I('get.id');
		if(is_numeric($id)) {
			$where['id'] = array('eq', $id);
		}
		else {
			$where['ename'] = array('eq', $id);
		}
		$seowordsModel = M('seowords');
		$seoword = $seowordsModel->where($where)->find();
		if(!$seoword) {
			$this->error('出错啦！','/');
		}
		$seowordsModel->where($where)->setInc('views', 1);
		
		$cache = S(array('type' => 'file', 'expire' => 3600, 'prefix' => null, 'length' => 500, 'temp' => $this->temppath . 'index/'));
		$url = reurl('seoword', $seoword);
		$tdk = array(
			'weburl' => C('NOWHOST') . $url,
			'canonicalurl' => C('NOWHOST') . $url,
			'canonicalurl_m' => C('WAPHOST') . $url,
			'webname' => $seoword['sitename'],
			'title' => $seoword['title'],
			'keyword' => $seoword['keywords'],
			'description' => $seoword['description']
		);
		$seowordsList = F('seowords');
		if(!$seowordsList) {
			$seowordsList = $seowordsModel->limit('500')->select();
			F('seowords', $seowordsList);
		}
		$randSeoList = unique_array($seowordsList, 10, false);
		foreach($randSeoList as $key => $val) {
			$randSeoList[$key]['rewriteurl'] = C('NOWHOST') . reurl('seoword', $val);
		}
		$randSeoList[] = array('rewriteurl' => C('NOWHOST') . C('HOME_URL'), 'sitename' => $this->setting['seo']['webname']);
		$this->assign('randseolist', $randSeoList);
		
		$limit = C('NOWHOST') == C('WAPHOST') ? 10 : 20;
		$cacheKey = 'updatelist_' . $limit;
		$updatelist = $cache->$cacheKey;
		$newestlist = $cache->newestlist;
		G('end');
		$tdk['runtime'] = G('begin', 'end');
		$this->assign('TDK', $tdk);
		$this->assign('updatelist', $updatelist);
		$this->assign('newestlist', $newestlist);
		$this->display();
	}

	public function taglist() {
		$cache = S(array('type' => 'file', 'expire' => $this->setting['extra']['listcachetime'], 'prefix' => null, 'length' => 500, 'temp' => $this->temppath . 'tags/'));
		$tagId = I('param.id');
		if(!preg_match('/^([0-9A-Za-z_])+$/', $tagId) || strlen($tagId) > 30) {
			$this->error('出错啦！', U('/home/index'));
		}
		$tagListCacheKey = 'taglist_' . $tagId;
		$taglist = $cache->$tagListCacheKey;
		
		$tagDbCacheKey = 'tagdb_' . $tagId;
		$tagDb = $cache->$tagDbCacheKey;
		
		if(!$taglist || !$tagDb) {
			$tagsModel = M('tags');
			$tagdatasModel = M('tagdatas');
			$articlesModel = M('articles');
			if(is_numeric($tagId)) {
				$tagDb = $tagsModel->where(array('id' => intval($tagId)))->find();
			}
			else {
				$tagDb = $tagsModel->where(array('ename' => $tagId))->find();
			}
			$tid = $tagDb['id'];
			if(!$tid) {
				$this->error('出错啦！', U('/home/index'));
			}
			$tagDatas = $tagdatasModel->where(array('tid' => $tid))->select();
			
			$aids = '';
			foreach($tagDatas as $key => $val) {
				$aids = $aids ? $aids . ',' . $val['aid'] : $val['aid'];
			}
			$where['id'] = array('in', $aids);
			$taglist = $articlesModel->where($where)->order('id desc')->limit(60)->select();
			foreach($taglist as $key => $val) {
				if($val['cate'] == $this->defaultdir || !$val['cate']) {
					$cateDir = 'default';
				}
				else {
					$cateDir = $val['cate'];
				}
				$taglist[$key]['rewriteurl'] = reurl('view', $val);
				$taglist[$key]['thumb'] = showcover($val['thumb']);
				$taglist[$key]['cateurl'] = reurl('cate', $val['cate']);
				$taglist[$key]['author'] = $val['author'] ? $val['author'] : '…';
				$taglist[$key]['catename'] = $this->category[$cateDir]['name'];
				$taglist[$key]['catename_short'] = mb_substr($taglist[$key]['catename'], 0, 2, 'utf-8');
				$taglist[$key]['updatetime'] = date('Y-m-d H:i:s', $val['updatetime'] ? $val['updatetime'] : NOW_TIME);
				$taglist[$key]['description'] = $val['info'] ? mb_substr($val['info'], 0, 50, 'utf-8') : $val['title'] . '是由作者' . $val['author'] . '创作的' . $taglist[$key]['catename'] . '，欢迎您来本站阅读' . $val['title'];
				$taglist[$key]['status'] = $val['full'] > 0 ? '完成' : '连载';
				$taglist[$key]['lastchapter'] = $val['lastchapter'] ? $val['lastchapter'] : '最近更新>>';
				$taglist[$key]['lastchapterurl'] = $val['lastcid'] ? reurl('chapter', array('id' => $val['id'], 'cate' => $val['cate'], 'cid' => $val['lastcid'])) : $taglist[$key]['rewriteurl'];
			}
			$cache->$tagListCacheKey = $taglist;
			$cache->$tagDbCacheKey = $tagDb;
		}
		
		$hotArticles = $cache->hot;
		if(!$hotArticles) {
			$articlesModel = M('articles');
			$hotArticles = $articlesModel->alias('a')->join(C('DB_PREFIX') . 'article_views av ON a.id=av.aid')->order('av.weekviews desc')->limit(20)->select();
			foreach($hotArticles as $key => $val) {
				$hotArticles[$key]['rewriteurl'] = reurl('view', $val);
			}
			$cache->hot = $hotArticles;
		}
		
		$moreTags = $cache->moretag;
		if(!$moreTags) {
			$tagsModel = $tagsModel ? $tagsModel : M('tags');
			$totalTags = $tagsModel->Count();
			$limitOffset = mt_rand(0, ($totalTags > 200 ? $totalTags - 200 : 0)) . ', 200';
			$moreTags = $tagsModel->order('num desc')->limit($limitOffset)->select();
			foreach($moreTags as $key => $val) {
				$moreTags[$key]['tagurl'] = reurl('tag', $val);
			}
			$cache->moretag = $moreTags;
		}
		
		$tdk = array(
			'weburl' => C('NOWHOST') . C('HOME_URL'),
			'webname' => $this->setting['seo']['webname'],
			'title' => str_replace(array('{tagname}', '{webname}'), array($tagDb['tagname'], $this->setting['seo']['webname']), $this->setting['seo']['tagtitle']),
			'keyword' => str_replace(array('{tagname}', '{webname}'), array($tagDb['tagname'], $this->setting['seo']['webname']), $this->setting['seo']['tagkw']),
			'description' => str_replace(array('{tagname}', '{webname}'), array($tagDb['tagname'], $this->setting['seo']['webname']), $this->setting['seo']['tagdes']),
			'canonicalurl' => C('NOWHOST') . reurl('tag', $tagDb),
			'canonicalurl_m' => C('WAPHOST') . reurl('tag', $tagDb)
		);
		G('end');
		$tdk['runtime'] = G('begin', 'end');
		
		$this->assign('tagdbs', $tagDb);
		$this->assign('moretag', $moreTags);
		$this->assign('TDK', $tdk);
		$this->assign('taglist', $taglist);
		$this->assign('hotarticle', $hotArticles);
		$this->display();
	}

	public function author() {
		$authorName = I('get.author', '', 'urldecode,g2u');
		if(strlen($authorName) > 30) {
			$this->error('作者不存在');
		}
		$cache = S(array('type' => 'file', 'expire' => $this->setting['extra']['listcachetime'], 'prefix' => null, 'length' => 500, 'temp' => $this->temppath . 'author/'));
		$cacheKey = md5($authorName);
		$authorArticles = $cache->$cacheKey;
		if(!$authorArticles) {
			$authorArticleCount = M('articles')->where(array('author' => $authorName))->count();
			if($authorArticleCount < 1) {
				$this->error('作者不存在');
			}
			$articles = M('articles')->alias('a')->join('LEFT JOIN ' . C('DB_PREFIX') . 'article_views av ON a.id=av.aid')->where(array('a.author' => $authorName))->field('a.id,a.title,a.pinyin,a.thumb,a.cate,a.info,a.posttime,a.updatetime,a.lastchapter,a.lastcid,a.author,a.full,av.views,av.weekviews,av.monthviews')->select();
			foreach($articles as $key => $val) {
				$val['subid'] = floor($val['id'] / 1000);
				$authorArticles[$key]['title'] = $val['title'];
				$authorArticles[$key]['rewriteurl'] = reurl('view', $val);
				$authorArticles[$key]['cateurl'] = reurl('cate', $val['cate']);
				if($val['cate'] == $this->defaultdir || !$val['cate']) {
					$val['cates'] = 'default';
				}
				else {
					$val['cates'] = $val['cate'];
				}
				$authorArticles[$key]['description'] = $val['info'] ? mb_substr($val['info'], 0, 40, 'utf-8') : $val['title'];
				$authorArticles[$key]['catename'] = $this->category[$val['cates']]['name'];
				$authorArticles[$key]['catename_short'] = mb_substr($authorArticles[$key]['catename'], 0, 2, 'utf-8');
				$authorArticles[$key]['thumb'] = showcover($val['thumb']);
				$authorArticles[$key]['posttime'] = date('Y-m-d H:i', $val['posttime']);
				$authorArticles[$key]['updatetime'] = date('Y-m-d H:i', $val['updatetime']);
				$authorArticles[$key]['lastchapter'] = $val['lastchapter'] ? $val['lastchapter'] : '最新一章';
				$authorArticles[$key]['lastchapterurl'] = $val['lastcid'] ? reurl('chapter', array('id' => $val['id'], 'cate' => $val['cate'], 'cid' => $val['lastcid'], 'pinyin' => $val['pinyin'])) : $authorArticles[$key]['rewriteurl'];
				$authorArticles[$key]['author'] = $val['author'];
				$authorArticles[$key]['views'] = intval($val['views']);
				$authorArticles[$key]['weekviews'] = intval($val['weekviews']);
				$authorArticles[$key]['monthviews'] = intval($val['monthviews']);
				$authorArticles[$key]['status'] = $val['full'] > 0 ? '完成' : '连载';
			}
			$cache->$cacheKey = $authorArticles;
		}
		$authorList = $cache->authorlist;
		if(!$authorList) {
			$weekKey = date('W', NOW_TIME);
			$authorList = M('articles')->alias('a')->join('LEFT JOIN ' . C('DB_PREFIX') . 'article_views av ON a.id=av.aid')->where('av.weekkey = \'%d\'', $weekKey)->order('av.weekviews desc')->field('a.author')->limit(50)->select();
			foreach($authorList as $key => $val) {
				$authorList[$key]['rewriteurl'] = reurl('author', $val);
			}
			$cache->authorlist = $authorList;
		}
		$tdk = array(
			'weburl' => C('NOWHOST') . C('HOME_URL'),
			'webname' => $this->setting['seo']['webname'],
			'title' => str_replace(array('{author}', '{webname}'), array($authorName, $this->setting['seo']['webname']), $this->setting['seo']['authortitle']),
			'keyword' => str_replace(array('{author}', '{webname}'), array($authorName, $this->setting['seo']['webname']), $this->setting['seo']['authorkw']),
			'description' => str_replace(array('{author}', '{webname}'), array($authorName, $this->setting['seo']['webname']), $this->setting['seo']['authordes']),
			'canonicalurl' => C('NOWHOST') . reurl('author', array('author' => $authorName)),
			'canonicalurl_m' => C('WAPHOST') . reurl('author', array('author' => $authorName))
		);
		G('end');
		$tdk['runtime'] = G('begin', 'end');
		
		$this->assign('TDK', $tdk);
		$this->assign('articlelist', $authorArticles);
		$this->assign('authorlist', $authorList);
		$this->assign('author', $authorName);
		$this->display();
	}

	public function sitemapxml() {
		ob_end_clean();
		header('Content-type:text/xml');
		$index = I('get.index', 0, 'intval');
		if ($index > 100) {
			die;
		}
		$host = $_SERVER['HTTP_HOST'];
		$limit = 9900;
		if($index > 0) {
			$cacheKey = 'sitemap_' . $host . '_' . $index;
		}
		else {
			$cacheKey = 'sitemap_' . $host . '_index';
		}
		$sitemapData = S($cacheKey, '', array('temp' => $this->temppath));
		if(!$sitemapData) {
			$articlesModel = M('articles');
			if($index == 0) {
				$totalArticles = $articlesModel->Count();
				$totalPages = ceil($totalArticles / $limit);
				$mapList = array();
				for($i = 1; $i <= $totalPages + 1; $i++) {
					$mapList[]['listurl'] = C('HOME_URL') . $this->setting['seo']['sitemap_url'] . '?index=' . $i;
				}
				$sitemapData['maplist'] = $mapList;
				$sitemapData['mapinfo']['dateline'] = date('Y-m-d');
				S($cacheKey, $sitemapData, array('temp' => $this->temppath, 'expire' => 3600 * 12));
			}
			elseif($index == 1) {
				$tagsModel = M('tags');
				$tags = $tagsModel->order('num desc')->limit(5000)->select();
				foreach($tags as $key => $val) {
					$tags[$key]['rewriteurl'] = C('NOWHOST') . reurl('tag', $val);
				}
				$sitemapData['taginfo'] = $tags;
				foreach($this->category as $key => $val) {
					$this->category[$key]['url'] = C('NOWHOST') . $val['url'];
				}
				$sitemapData['category'] = $this->category;
				$mapInfo['weburl'] = C('NOWHOST') . C('HOME_URL');
				$mapInfo['dateline'] = date('Y-m-d');
				$sitemapData['mapinfo'] = $mapInfo;
				S($cacheKey, $sitemapData, array('temp' => $this->temppath, 'expire' => 3600 * 5));
			}
			else {
				$limitOffset = ($index - 2) * $limit . ', ' . $limit;
				$mapList = $articlesModel->order('id desc')->limit($limitOffset)->select();
				foreach($mapList as $key => $val) {
					$mapList[$key]['rewriteurl'] = C('NOWHOST') . reurl('view', $val);
				}
				$sitemapData['maplist'] = $mapList;
				$mapInfo['weburl'] = C('NOWHOST') . C('HOME_URL');
				$mapInfo['dateline'] = date('Y-m-d');
				$sitemapData['mapinfo'] = $mapInfo;
				S($cacheKey, $sitemapData, array('temp' => $this->temppath, 'expire' => 3600 * 5));
			}
		}
		$this->assign('sitemapdata', $sitemapData);
		$this->assign('index', $index);
		$this->display();
	}
}
