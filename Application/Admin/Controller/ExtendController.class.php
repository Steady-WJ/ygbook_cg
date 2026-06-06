<?php namespace Admin\Controller;
use Admin\Controller\BaseController;
use Think\Controller;
class ExtendController extends AdminController
{
	public function category()
	{
		$setting = $this->setting;
		$categoryList = $this->category;
		$pickConfig = F('pick');
		$params = I('param.');
		$action = $params['action'];
		if ($action == 'save') {
			$categoryList['default']['dir'] = $params['ddir'];
			$categoryList['default']['name'] = $params['dname'];
			$categoryList['default']['order'] = $params['dorder'];
			foreach ($params['copen'] as $index => $isOpen) {
				$dir = $params['cdir'][$index];
				$name = $params['cname'][$index];
				$order = intval($params['corder'][$index]);
				if (!$isOpen || !$dir || !$name || $isOpen == 'deleted') {
					unset($categoryList[$dir]);
				}
				else {
					$categoryList[$dir]['open'] = $isOpen;
					$categoryList[$dir]['name'] = $name;
					$categoryList[$dir]['dir'] = $dir;
					$categoryList[$dir]['order'] = $order;
				}
			}
			$categoryCount = 0;
			foreach ($categoryList as $key => $val) {
				if (!$val) {
					unset($categoryList[$key]);
				}
				$categoryCount++;
			}
			if (is_array($params['ndir'])) {
				foreach ($params['ndir'] as $index => $newDir) {
					if ($newDir && $categoryList[$newDir]['name'] != '') {
						$this->error('已存在相同dir of栏目！');
					}
					if (!$newDir || !$params['nname'][$index]) {
						unset($categoryList[$newDir]);
					}
					else {
						$categoryList[$newDir] = array(
							'open' => $params['nopen'][$index],
							'name' => $params['nname'][$index],
							'dir' => $newDir,
							'order' => intval($params['norder'][$index])
						);
					}
				}
			}
			$sortParams = array(
				'direction' => 'SORT_DESC',
				'field' => 'order',
			);
			$sortArr = array();
			foreach ($categoryList AS $cKey => $cVal) {
				foreach ($cVal AS $key => $val) {
					$sortArr[$key][$cKey] = $val;
				}
			}
			if ($sortParams['direction']) {
				array_multisort($sortArr[$sortParams['field']], constant($sortParams['direction']),
					$categoryList);
			}
			F('category', $categoryList);
			$this->success('栏目更新成功！');
		}
		elseif ($action == 'edit'){
			$dir = $params['dir'];
			if (I('post.do') == 'save') {
				$newDirKey = $params['dir'] == 'default' ? 'default' : $params['newdir'];
				$categoryList[$newDirKey] = array(
					'open' => $params['open'],
					'name' => $categoryList[$dir]['name'],
					'dir' => $params['newdir'],
					'order' => $categoryList[$dir]['order'],
					'listtitle' => $params['listtitle'],
					'listkw' => $params['listkw'],
					'listdes' => $params['listdes'],
					'viewtitle' => $params['viewtitle'],
					'viewkw' => $params['viewkw'],
					'viewdes' => $params['viewdes'],
					'chaptertitle' => $params['chaptertitle'],
					'chapterkw' => $params['chapterkw'],
					'chapterdes' => $params['chapterdes'],
				);
				F('category', $categoryList);
				$this->success('栏目设置更新成功！');
			}
			else {
				$this->assign('action', $action);
				$this->assign('category', $categoryList);
				$this->assign('dir', $dir);
				$this->display();
			}
		}
		else {
			$this->assign('category', $categoryList);
			$this->assign('setting', $setting);
			$this->display();
		}
	}

	public function chapter()
	{
		$action = I('param.action');
		$articleId = I('param.id', '', 'intval');
		$chapterId = I('param.cid', '', 'intval');
		if (!$articleId) {
			$this->error('小说ID有误');
		}
		$subDir = floor($articleId/1000);
		$this->assign('action', $action);
		$this->assign('id', $articleId);
		$this->assign('cid', $chapterId);
		$chapterList = F('view/chapter/'.$subDir.'/'.$articleId);
		$articleData = M('articles')->where('id=%d', $articleId)->find();
		if (!$chapterList) {
			if ($articleData['original'] == 1) {
				F('view/chapter/'.$subDir.'/'.$articleId, array());
				$bookCache = F('view/book/'.$subDir.'/'.$articleId);
				if (!$bookCache) {
					$this->error('请先编辑小说，填写完善简介信息后才能增加章节', U('article', array(
						'action' => 'edit',
						'id' => $articleId
					)));
				}
			}
			else {
				$this->error('该小说没有章节列表');
			}
		}
		if ($action == 'list') {
			$this->assign('articledb', $articleData);
			$this->assign('chapterlist', $chapterList);
			$this->display();
		}
		elseif ($action == 'edit'){
			$articleData = F('view/book/'.$subDir.'/'.$articleId);
			$chapterDetail = F('view/chaptercont/'.$subDir.'/'.$articleId.'/'.$chapterId);
			if (I('post.step') == 'save') {
				$oldTitle = $chapterDetail['title'];
				$chapterDetail['title'] = I('post.title');
				$chapterDetail['content'] = I('post.content', '', 'htmlspecialchars_decode');
				$chapterDetail['link'] = I('post.link');
				if (!$chapterDetail['nextcid']) {
					$chapterDetail['rewriteurl'] = reurl('chapter', array(
						'id' => $articleId,
						'cate' => $articleData['cate'],
						'cid' => $chapterId
					));
					$chapterDetail['nextcid'] = $chapterId < count($chapterList)-1 ? $chapterId+1 : -1;
					$chapterDetail['prevcid'] = $chapterId > 0 ? $chapterId-1 : -1;
				}
				F('view/chaptercont/'.$subDir.'/'.$articleId.'/'.$chapterId, $chapterDetail);
				if ($oldTitle != $chapterDetail['title']) {
					$chapterList = F('view/chapter/'.$subDir.'/'.$articleId);
					$newChapterList = F('view/newchapter/'.$subDir.'/'.$articleId);
					if (is_array($chapterList[$chapterId])) {
						$chapterList[$chapterId]['title'] = $chapterDetail['title'];
						$chapterList[$chapterId]['link'] = $chapterDetail['link'];
						F('view/chapter/'.$subDir.'/'.$articleId, $chapterList);
					}
					if (is_array($newChapterList[$chapterId])) {
						$newChapterList[$chapterId]['title'] = $chapterDetail['title'];
						$newChapterList[$chapterId]['link'] = $chapterDetail['link'];
						F('view/newchapter/'.$subDir.'/'.$articleId, $newChapterList);
					}
				}
				delchapter($articleId, $chapterId);
				delhtml($articleId);
				$this->success('章节更新成功！');
			}
			else {
				$this->assign('articledb', $articleData);
				$this->assign('chapter', $chapterDetail);
				$this->display();
			}
		}
		elseif ($action == 'delete'){
			unset($chapterList[$chapterId]);
			delchapter($articleId, $chapterId);
			delhtml($articleId);
			$chapterContPath = DATA_PATH.'view/chaptercont/'.$subDir.'/'.$articleId;
			clearfile($chapterContPath);
			F('view/chapter/'.$subDir.'/'.$articleId, $chapterList);
			$this->success('章节删除成功！');
		}
		elseif ($action == 'add'){
			if (I('post.step') == 'save') {
				$chapterId = count($chapterList);
				$chapterDetail['title'] = I('post.title');
				$chapterDetail['content'] = I('post.content', '', 'htmlspecialchars_decode');
				$chapterDetail['link'] = I('post.link');
				$chapterDetail['rewriteurl'] = reurl('chapter', array(
					'id' => $articleId,
					'cate' => $articleData['cate'],
					'cid' => $chapterId
				));
				$chapterDetail['nextcid'] = -1;
				$chapterDetail['prevcid'] = $chapterId-1;
				F('view/chaptercont/'.$subDir.'/'.$articleId.'/'.$chapterId, $chapterDetail);
				$chapterList[] = array(
					'link' => '',
					'title' => $chapterDetail['title'],
					'id' => $articleId,
					'cid' => $chapterId,
					'cate' => $articleData['cate']
				);
				F('view/chapter/'.$subDir.'/'.$articleId, $chapterList);
				foreach (array_reverse($chapterList, true) as $chapKey => $chapInfo) {
					$newChapters[$chapKey] = $tempArr[$loopCount] = $chapInfo;
					$loopCount++;
					if ($loopCount > 11) {
						break;
					}
				}
				if (count($newChapters) > 0) {
					F('view/newchapter/'.$subDir.'/'.$articleId, $newChapters);
				}
				$articleData = F('view/book/'.$subDir.'/'.$articleId);
				$articleData['lastchapter'] = $chapterDetail['title'];
				$articleData['lastcid'] = $chapterId;
				F('view/book/'.$subDir.'/'.$articleId, $articleData);
				M('articles')->where('id=%d', $articleId)->setField(array(
					'lastchapter' => $chapterDetail['title'],
					'lastcid' => $chapterId
				));
				delhtml($articleId);
				$this->success('章节新增成功！');
			}
			else {
				$articleData = F('view/book/'.$subDir.'/'.$articleId);
				$this->assign('articledb', $articleData);
				$this->display();
			}
		}
	}

	public function dataarea()
	{
		$action = I('param.action');
		$dataAreaList = $this->dataarea;
		$params = I('param.');
		$domain = I('param.domain', 'default');
		$this->assign('action', $action);
		$this->assign('nowdomain', $domain);
		if ($action == 'edit') {
			$did = I('param.did');
			if (!$domain) {
				$this->error('没有指定区块domain');
			}
			$dataAreaList = F('dataarea/'.$domain);
			if (I('post.do') == 'save') {
				$dataAreaList[$did] = array(
					'open' => $params['open'],
					'did' => $did,
					'cate' => $params['cate'],
					'ids' => $params['ids'],
					'orderby' => $params['orderby'],
					'orderway' => $params['orderway'],
					'hasthumb' => $params['hasthumb'],
					'hasinfo' => $params['hasinfo'],
					'isfull' => $params['isfull'],
					'limit' => intval($params['limit']),
					'infolen' => intval($params['infolen']),
					'dateformat' => $params['dateformat'],
					'expirehour' => intval($params['expirehour']),
				);
				F('dataarea/'.$domain, $dataAreaList);
				$this->success('区块设置更新成功！', U('dataarea', array(
					'domain' => $domain
				)));
				die;
			}
			else {
				$demoCode = <<<EOT
<foreach name="dataarea_list.{$did}
			" item="v">
<li>
封面：<a href="{&#36;v.rewriteurl}"><img src="{&#36;v.thumb}" /></a><br>
书名：<a href="{&#36;v.rewriteurl}">{&#36;v.title}</a><br>
作者：{&#36;v.author}<br>
分类：<a href="{&#36;v.cateurl}">{&#36;v.catename}</a><br>
发表时间：{&#36;v.posttime}<br>
更新时间：{&#36;v.updatetime}<br>
人气：{&#36;v.views}<br>
连载/完成：{&#36;v.status}<br>
周人气：{&#36;v.weekviews}<br>
月人气：{&#36;v.monthviews}<br>
简介：{&#36;v.description}<br>
最新章节:<a href="{&#36;v.lastchapterurl}">{&#36;v.lastchapter}</a>
</li>
</foreach>
EOT;
			$this->assign('did', $did);
			$this->assign('democode', $demoCode);
			$this->assign('dataarea', $dataAreaList);
			$this->assign('category', $this->category);
		}
		$this->display();
	}

	elseif ($action == 'save'){
		if (!$domain) {
			$this->error('没有指定区块domain');
		}
		$dataAreaConfig = F('dataarea/'.$domain);
		foreach ($params['copen'] as $index => $isOpen) {
			$did = $params['cdid'][$index];
			if (!$isOpen || $isOpen == 'deleted') {
				unset($dataAreaConfig[$did]);
			}
			else {
				$dataAreaConfig[$did]['open'] = $isOpen;
				$dataAreaConfig[$did]['did'] = $did;
			}
		}
		foreach ($dataAreaConfig as $did => $area) {
			if (!$area) {
				unset($dataAreaConfig[$did]);
			}
		}
		if (is_array($params['ndid'])) {
			foreach ($params['ndid'] as $index => $newDid) {
				if ($newDid && $dataAreaConfig[$newDid]['did'] != '') {
					$this->error('已存在相同id的区块！');
				}
				if (!$newDid) {
					unset($dataAreaConfig[$newDid]);
				}
				else {
					$dataAreaConfig[$newDid] = array(
						'open' => $params['nopen'][$index],
						'did' => $newDid
					);
				}
			}
		}
		F('dataarea/'.$domain, $dataAreaConfig);
		$this->success('数据区块更新成功！');
		die;
	}
	elseif ($action == 'initialize'){
		if (!$domain) {
			$this->error('没有指定区块domain');
		}
		if ($domain == 'default' || $domain == 'wap') {
			$mainDomain = 'default';
		}
		$dataAreaList = F('dataarea/'.$domain);
		if (!$mainDomain || !$dataAreaList) {
			$this->error('没有找到主domain或无区块数据');
		}
		$articleModel = M('articles');
		foreach ($dataAreaList as $did => $area) {
			if ($area['open'] != 'yes') {
				continue;
			}
			$cacheKey = 'dataarea_'.$area['did'];
			$orderBy = in_array(strtolower($area['orderby']), array(
				'id',
				'views',
				'weekviews',
				'monthviews',
				'posttime',
				'updatetime'
			)) ? strtolower($area['orderby']) : 'id';
			$orderWay = in_array(strtolower($area['orderway']), array(
				'desc',
				'asc'
			)) ? strtolower($area['orderway']) : 'desc';
			$hasThumb = in_array(strtolower($area['hasthumb']), array(
				'yes',
				'no'
			)) ? strtolower($area['hasthumb']) : 'no';
			$hasInfo = in_array(strtolower($area['hasinfo']), array(
				'yes',
				'no'
			)) ? strtolower($area['hasinfo']) : 'no';
			$isFull = in_array(strtolower($area['isfull']), array(
				'yes',
				'no'
			)) ? strtolower($area['isfull']) : 'no';
			$limit = intval($area['limit']) ? intval($area['limit']) : 10;
			$infoLen = intval($area['infolen']) ? intval($area['infolen']) : 40;
			$expireHour = intval($area['expirehour']) ? intval($area['expirehour']) : 40;
			$dateFormat = $area['dateformat'] ? $area['dateformat'] : 'Y-m-d H:i:s';
			if ($area['ids']) {
				$idList = explode(',', $area['ids']);
				$isSingleId = count($idList) == 1 ? true : false;
				$idList = "'".implode("','", $idList)."'";
				$whereSql = "a.id in($idList)";
			}
			else {
				$area['cate'] = $area['cate'] == 'default' ? $this->defaultdir : $area['cate'];
				$category = $area['cate'] ? $area['cate'] : 'all';
				$whereSql = $category != 'all' ? "a.cate='$category'" : '1';
				if ($hasThumb == 'yes') {
					$whereSql .= ' and a.thumb is not null';
				}
				if ($hasInfo == 'yes') {
					$whereSql .= ' and a.info is not null';
				}
				if ($isFull == 'yes') {
					$whereSql .= ' and a.full=1';
				}
			}
			if (strexists($orderBy, 'views')) {
				if ($orderBy == 'weekviews') {
					$weekKey = date('W', NOW_TIME);
					$whereSql .= " and av.weekkey='$weekKey'";
				}
				elseif ($orderBy == 'monthviews'){
					$monthKey = date('n', NOW_TIME);
					$whereSql .= " and av.monthkey='$monthKey'";
				}
				$orderBy = 'av.'.$orderBy;
			}
			else {
				$orderBy = 'a.'.$orderBy;
			}
			$orderSql = $orderBy.' '.$orderWay;
			$articles = $articleModel->alias('a')->join('LEFT JOIN '.C('DB_PREFIX')
				. 'article_views av ON a.id=av.aid')->field('a.id,a.title,a.thumb,a.cate,a.info,a.posttime,a.updatetime,a.lastchapter,a.lastcid,a.author,a.full,av.views,av.weekviews,av.monthviews')->where($whereSql)->order($orderSql)->limit(0,
				$limit)->select();
			$categories = $this->category;
			foreach ($articles as $i => $article) {
				$article['subid'] = floor($article['id']/1000);
				$formattedList[$i]['title'] = $article['title'];
				$formattedList[$i]['rewriteurl'] = reurl('view', $article,
					$mainDomain);
				$formattedList[$i]['cateurl'] = reurl('cate', $article['cate'],
					$mainDomain);
				if ($article['cate'] == $this->defaultdir || !$article['cate']) {
					$cateKey = 'default';
				}
				else {
					$cateKey = $article['cate'];
				}
				$formattedList[$i]['description'] = $article['info'] ? mb_substr($article['info'],
					0, $infoLen, 'utf-8') : $article['title'];
				$formattedList[$i]['catename'] = $categories[$cateKey]['name'];
				$formattedList[$i]['catename_short'] = mb_substr($formattedList[$i]['catename'],
					0, 2, 'utf-8');
				$formattedList[$i]['thumb'] = showcover($article['thumb']);
				$formattedList[$i]['posttime'] = date($dateFormat,
					$article['posttime']);
				$formattedList[$i]['updatetime'] = date($dateFormat,
					$article['updatetime']);
				$formattedList[$i]['lastchapter'] = $article['lastchapter'] ? $article['lastchapter'] : '最新一章';
				$formattedList[$i]['lastchapterurl'] = $article['lastcid'] ? reurl('chapter',
					array(
					'id' => $article['id'],
					'cate' => $article['cate'],
					'cid' => $article['lastcid']
				), $mainDomain) : $formattedList[$did]['rewriteurl'];
				$formattedList[$i]['author'] = $article['author'];
				$formattedList[$i]['views'] = intval($article['views']);
				$formattedList[$i]['weekviews'] = intval($article['weekviews']);
				$formattedList[$i]['monthviews'] = intval($article['monthviews']);
				$formattedList[$i]['status'] = $article['full'] > 0 ? '完成' : '连载';
				if ($isSingleId) {
					$formattedList[$i]['articledb'] = F('view/book/'.$article['subid']
						. '/'.$article['id']);
					$formattedList[$i]['newchapter'] = F('view/newchapter/'
						. $article['subid'].'/'.$article['id']);
					$isSingleId = false;
					break;
				}
			}
			S($mainDomain.'_'.$cacheKey, NOW_TIME, array(
				'temp' => TEMP_PATH.'dataarea/',
				'expire' => $expireHour * 3600
			));
			F('dataarea/'.$domain.'/'.$cacheKey, $formattedList);
			unset($formattedList);
		}
		$this->success('数据更新成功！', U('dataarea'));
		die;
	}
	elseif ($action == 'export'){
		if (!$domain) {
			$this->error('只允许指定域名');
		}
		$exportData = F('dataarea/'.$domain);
		if (!$exportData) {
			$this->error('无相关数据');
		}
		$exportCode = base64_encode(serialize($exportData));
		$this->assign('action', $action);
		$this->assign('exportcode', $exportCode);
		$this->display();
	}
	elseif ($action == 'import'){
		if (!$domain) {
			$this->error('只允许指定域名');
		}
		if (I('post.do') == 'save') {
			$importData = unserialize(base64_decode(I('post.code')));
			if ($domain) {
				F('dataarea/'.$domain, $importData);
				$this->success('站点：'.$domain.'数据导入成功！', U('dataarea'));
			}
			else {
				$this->error('数据导入失败！');
			}
		}
		else {
			$this->assign('nowdomain', $domain);
			$this->assign('action', $action);
			$this->display();
		}
	}
	else {
		$dataAreaList = $domain ? F('dataarea/'.$domain) : null;
		$this->assign('dataarea', $dataAreaList);
		$this->display();
	}
}

public function tags()
{
	$action = I('param.action');
	if (!$action) {
		$pageSize = 50;
		$page = I('get.p', 1, 'intval');
		$tagModel = M('tags');
		$tagList = $tagModel->limit(($page-1) * $pageSize, $pageSize)->order('num desc')->select();
		foreach ($tagList as $index => $tag) {
			$tagList[$index]['tagurl'] = reurl('tag', $tag);
		}
		$totalTags = $tagModel->Count();
		$pageHtml = pagelist_thinkphp($totalTags, $pageSize);
		$this->assign('taglist', $tagList);
		$this->assign('tagnum', $totalTags);
		$this->assign('pagehtml', $pageHtml);
	}
	elseif ($action == 'view'){
		$tagId = I('get.tid', '', 'intval');
		$tagDataModel = M('tagdatas');
		$articleModel = M('articles');
		$tagDataList = $tagDataModel->where("tid='$tagId'")->select();
		$totalArticles = $tagDataModel->where("tid='$tagId'")->Count();
		foreach ($tagDataList as $index => $tagData) {
			$articleIds = $articleIds ? $articleIds.','.$tagData['aid'] : $tagData['aid'];
		}
		$where['id'] = array('in', $articleIds);
		$articleList = $articleModel->where($where)->order('id desc')->limit(50)->select();
		foreach ($articleList as $index => $article) {
			$cateKey = $article['cate'] == $this->defaultdir ? 'default' : $article['cate'];
			$articleList[$index]['catename'] = $this->category[$cateKey]['name'];
			$articleList[$index]['posttime'] = date('Y-m-d H:i', $article['posttime']);
			$articleList[$index]['rewriteurl'] = reurl('view', $article);
		}
		$this->assign('arclist', $articleList);
		$this->assign('arcnum', $totalArticles);
	}
	$this->assign('action', $action);
	$this->display();
}

public function spider()
{
	$action = I('param.action');
	if ($action == 'clearall') {
		$sql = 'TRUNCATE `'.C('DB_PREFIX').'spiderlogs`';
		M()->execute($sql);
		$this->success('蜘蛛历史记录已清空！', 'Spider');
	}
	else {
		$domain = I('param.domain');
		$spiderLogModel = M('spiderlogs');
		$settingMetaModel = M('settingmeta');
		$whereSql = $domain ? "domain='$domain'" : '1';
		$spiderDayCount = intval($settingMetaModel->where("meta_key='spider_day'")->getField('meta_value'));
		$spiderLastDayCount = intval($settingMetaModel->where("meta_key='spider_lastday'")->getField('meta_value'));
		$pageSize = 100;
		$page = I('get.p', 1, 'intval');
		$spiderLogs = $spiderLogModel->where($whereSql)->order('id desc')->limit(($page-1) * $pageSize,
			$pageSize)->select();
		$totalLogs = $spiderLogModel->where($whereSql)->Count();
		$pageHtml = pagelist_thinkphp($totalLogs, $pageSize);
		$todayStart = strtotime(date('Y-m-d'));
		$spiderStats['google'] = $spiderLogModel->where("spider='Google' and dateline > '$todayStart' and "
			. $whereSql)->Count();
		$spiderStats['baidu'] = $spiderLogModel->where("spider='Baidu' and dateline > '$todayStart' and "
			. $whereSql)->Count();
		$spiderStats['360'] = $spiderLogModel->where("spider='360搜索' and dateline > '$todayStart' and "
			. $whereSql)->Count();
		$spiderStats['sogou'] = $spiderLogModel->where("spider='Sogou' and dateline > '$todayStart' and "
			. $whereSql)->Count();
		$spiderStats['shenma'] = $spiderLogModel->where("spider='神马' and dateline > '$todayStart' and "
			. $whereSql)->Count();
		$this->assign('setting', $this->setting);
		$this->assign('nowdomain', $domain);
		$this->assign('spider_day', $spiderDayCount);
		$this->assign('spider_lastday', $spiderLastDayCount);
		$this->assign('spiderloglist', $spiderLogs);
		$this->assign('spider_stat', $spiderStats);
		$this->assign('pagehtml', $pageHtml);
		$this->display();
	}
}

public function cache()
{
	$params = I('param.');
	$action = $params['action'];
	if ($action == 'clear') {
		if (in_array($params['id'], array(
			'system',
			'index',
			'list',
			'article',
			'pick',
			'sitemap',
			'seodata'
		))) {
			switch ($params['id']) {
			case 'system':
				unlink(RUNTIME_PATH.'common~runtime.php');
				break;
			case 'index':
				$cachePath = $siteDir ? TEMP_PATH.$siteDir.'/index/' : TEMP_PATH
					. 'index/';
				clearfile($cachePath);
				delhtml('index');
				break;
			case 'list':
				$cachePath = $siteDir ? TEMP_PATH.$siteDir.'/cate/' : TEMP_PATH
					. 'cate/';
				clearfile($cachePath);
				delhtml('cate');
				break;
			case 'article':
				$articleId = $params['aid'];
				$subDir = floor($articleId/1000);
				if (!$articleId){
					$this->error('操作有误！');
				}
				delhtml($articleId);
				F('view/book/'.$subDir.'/'.$articleId, null);
				F('view/chapter/'.$subDir.'/'.$articleId, null);
				F('view/newchapter/'.$subDir.'/'.$articleId, null);
				S('chaptercache_'.$articleId, null);
				$cachePath = DATA_PATH.'view/chaptercont/'.$subDir.'/'.$articleId;
				clearfile($cachePath);
				break;
			case 'pick':
				unlink(RUNTIME_PATH.'~crons.php');
				break;
			case 'sitemap':
				$tempDir = $siteDir ? TEMP_PATH.$siteDir : TEMP_PATH;
				S('mapinfo', null, array('temp' => $tempDir));
				break;
			case 'seodata':
				$tempDir = $siteDir ? TEMP_PATH.$siteDir : TEMP_PATH;
				S('seodata', null, array('temp' => $tempDir));
				break;
			default:
				break;
			}
			$this->success('缓存清理成功！');
		}
		else {
			$this->error('操作有误！');
		}
	}
	else {
		$this->display();
	}
}

public function searchlog()
{
	$searchLogModel = M('searchlog');
	$pageSize = 100;
	$page = I('get.p', 1, 'intval');
	$searchLogs = $searchLogModel->order('hasresult asc,num desc,id desc')->limit(($page-1) * $pageSize,
		$pageSize)->select();
	$totalLogs = $searchLogModel->Count();
	$pageHtml = pagelist_thinkphp($totalLogs, $pageSize);
	$this->assign('searchloglist', $searchLogs);
	$this->assign('pagehtml', $pageHtml);
	$this->display();
}

public function seowords()
{
	$params = I('param.');
	$action = $params['action'];
	$this->assign('action', $action);
	$seoWordsModel = M('seowords');
	if ($action == 'add' || $action == 'edit') {
		if ($action == 'edit') {
			$id = intval($params['id']);
			$seoWord = $seoWordsModel->where('id=%d', $id)->find();
		}
		$this->assign('seodb', $seoWord);
		if ($params['do'] == 'save') {
			$ename = $params['ename'];
			if ($action == 'add') {
				$dataList = array();
				$siteNames = explode('
', $params['sitename']);
				$enames = explode('
', $params['ename']);
				if (count($siteNames) != count($enames)) {
					$this->error('站点名称数量和ename数量不一致，必须一一对应');
				}
				if (count($siteNames) > 0) {
					foreach ($siteNames as $index => $siteName) {
						if ($siteName) {
							$enameVal = trim($enames[$index]);
							if (!preg_match('/^[0-9a-zA-Z]{2,50}$/', $enameVal)) {
								$this->error('ename为“'.$enameVal.'”只能包含字母和数字，不支持汉字和符号');
							}
							$existWord = $seoWordsModel->where("ename='%s'", $enameVal)->find();
							if ($existWord) {
								$this->error('已存在“'.$enameVal.'”的关键词');
							}
							$dataList[] = array(
								'sitename' => $siteName,
								'ename' => $enameVal,
								'title' => str_replace('{name}', $siteName,
									$params['title']),
								'keywords' => str_replace('{name}', $siteName,
									$params['keywords']),
								'description' => str_replace('{name}', $siteName,
									$params['description']),
							);
						}
					}
				}
				else {
					$dataList[] = array(
						'sitename' => $params['sitename'],
						'ename' => $params['ename'],
						'title' => str_replace('{name}', $params['sitename'],
							$params['title']),
						'keywords' => str_replace('{name}', $params['sitename'],
							$params['keywords']),
						'description' => str_replace('{name}', $params['sitename'],
							$params['description']),
					);
				}
				$seoWordsModel->addAll($dataList);
			}
			else {
				$updateData = array(
					'sitename' => $params['sitename'],
					'ename' => $params['ename'],
					'title' => str_replace('{name}', $params['sitename'],
						$params['title']),
					'keywords' => str_replace('{name}', $params['sitename'],
						$params['keywords']),
					'description' => str_replace('{name}', $params['sitename'],
						$params['description']),
				);
				$existWord = $seoWordsModel->where('id=%d', $params['id'])->find();
				if (!$existWord) {
					$this->error('出错了，关键词不存在');
				}
				$seoWordsModel->where('id=%d', $params['id'])->save($updateData);
			}
			F('seowords', null);
			$this->success('操作成功', U('seowords'));
		}
		else {
			$this->display();
		}
	}
	elseif ($action == 'del'){
		$id = I('get.id', '', 'intval');
		$seoWordsModel->where('id=%d', $id)->delete();
		$this->success('删除成功', U('seowords'));
	}
	else {
		$pageSize = 100;
		$page = I('get.p', 1, 'intval');
		$seoWordList = $seoWordsModel->order('views desc,id desc')->limit(($page-1) * $pageSize,
			$pageSize)->select();
		$totalWords = $seoWordsModel->Count();
		$pageHtml = pagelist_thinkphp($totalWords, $pageSize);
		$this->assign('seowordlist', $seoWordList);
		$this->assign('pagehtml', $pageHtml);
		$this->display();
	}
}

public function advertise()
{
	$action = I('action');
	$postData = I('post.');
	$advCode = F('advertise');
	$advExtend = F('advertise_extend');
	if (!$action) {
		$this->assign('advcode', $advCode);
		$this->assign('advcode_extend', $advExtend);
		$this->display();
	}
	else {
		foreach ($postData['id'] as $index => $adId) {
			if (!$adId) {
				continue;
			}
			$advCode[$adId] = array(
				'id' => $adId,
				'title' => $postData['title'][$index],
				'code' => htmlspecialchars_decode($postData['code'][$index]),
				'code_wap' => htmlspecialchars_decode($postData['code_wap'][$index])
			);
		}
		if (is_array($postData['eid'])) {
			foreach ($postData['eid'] as $index => $eadId) {
				if (!$eadId) {
					continue;
				}
				if ($postData['edel'][$index]) {
					unset($advExtend[$eadId]);
					continue;
				}
				$advExtend[$eadId] = array(
					'id' => $eadId,
					'title' => $postData['etitle'][$index],
					'code' => htmlspecialchars_decode($postData['ecode'][$index]),
					'code_wap' => htmlspecialchars_decode($postData['ecode_wap'][$index])
				);
			}
		}
		if (is_array($postData['nid'])) {
			foreach ($postData['nid'] as $index => $nadId) {
				if (!$nadId) {
					continue;
				}
				if ($advExtend['extend_'.$nadId]) {
					$this->error('已存在名为：extend_'.$nadId.'的广告位');
				}
				$advExtend['extend_'.$nadId] = array(
					'id' => 'extend_'.$nadId,
					'title' => $postData['ntitle'][$index],
					'code' => htmlspecialchars_decode($postData['ncode'][$index]),
					'code_wap' => htmlspecialchars_decode($postData['ncode_wap'][$index])
				);
			}
		}
		F('advertise', $advCode);
		F('advertise_extend', $advExtend);
		$this->success('操作成功');
	}
}

public function pickers()
{
	$pickerModel = M('article_pickers');
	$pageSize = 100;
	$page = I('get.p', 1, 'intval');
	$pickerList = $pickerModel->alias('p')->join(C('DB_PREFIX').'articles a ON a.id = p.aid')->order('p.id desc')->limit(($page-1) * $pageSize,
		$pageSize)->field('p.url,p.pid,a.title,p.updatetime,p.id')->select();
	$totalPickers = $pickerModel->Count();
	$pageHtml = pagelist_thinkphp($totalPickers, $pageSize);
	$this->assign('pickerlist', $pickerList);
	$this->assign('pagehtml', $pageHtml);
	$this->display();
}
}
