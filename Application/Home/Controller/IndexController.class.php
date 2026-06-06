<?php
namespace Home\Controller;
use Home\Controller\BaseController;
use Think\Controller;
class IndexController extends BaseController
 {
	public function index()
	 {
		$cache = S(array('type' => 'file', 'expire' => 3600, 'prefix' => $cachePrefix, 'length' => 500, 'temp' => $this->temppath . 'index/'));
		$flinkLines = C('NOWHOST') == C('WAPHOST') ? explode('[line]', F('flink_wap')) : explode('[line]', F('flink'));
		foreach ($flinkLines as $key => $row)  {
			if (strexists($row, '|'))  {
				list($linkName, $linkUrl) = explode('|', $row);
				$friendlyLinks[] = array('name' => $linkName, 'url' => $linkUrl);
			}
		}
		$tdk = array('weburl' => C('NOWHOST') . C('HOME_URL'), 'canonicalurl' => C('NOWHOST') . C('HOME_URL'), 'canonicalurl_m' => C('WAPHOST') . C('HOME_URL'), 'webname' => $this->setting['seo']['webname'], 'title' => $this->setting['seo']['indextitle'], 'keyword' => $this->setting['seo']['indexkw'], 'description' => $this->setting['seo']['indexdes'], 'flink' => $friendlyLinks);
		$limit = C('NOWHOST') == C('WAPHOST') ? 10 : 20;
		$cacheKey = 'updatelist_' . $limit;
		$updateList = $cache->  {
			$cacheKey
		};
		if (!$updateList)  {
			$articleModel = M('articles');
			$whereCondition = 'lastchapter is not null and thumb is not null';
			$updateList = $articleModel->where($whereCondition)->order('updatetime desc')->limit($limit)->select();
			foreach ($updateList as $key => $row)  {
				if ($row['cate'] == $this->defaultdir || !$row['cate'])  {
					$cateDir = 'default';
				}
				else  {
					$cateDir = $row['cate'];
				}
				$updateList[$key]['thumb'] = showcover($row['thumb']);
				$updateList[$key]['rewriteurl'] = reurl('view', $row);
				$updateList[$key]['catename'] = $this->category[$cateDir]['name'];
				$updateList[$key]['cateurl'] = reurl('cate', $row['cate']);
				$updateList[$key]['updatetime'] = date('m-d', $row['updatetime']);
				$updateList[$key]['lastchapterurl'] = $row['lastcid'] ? reurl('chapter', array('id' => $row['id'], 'cate' => $row['cate'], 'cid' => $row['lastcid'])) : $updateList[$key]['rewriteurl'];
			}
			$cache->  {
				$cacheKey
			}
			= $updateList;
		}
		$cacheKey = 'newestlist';
		$newestList = $cache->  {
			$cacheKey
		};
		if (!$newestList)  {
			$articleModel = M('articles');
			$newestList = $articleModel->order('id desc')->limit(20)->select();
			foreach ($newestList as $key => $row)  {
				if ($row['cate'] == $this->defaultdir || !$row['cate'])  {
					$cateDir = 'default';
				}
				else  {
					$cateDir = $row['cate'];
				}
				$newestList[$key]['rewriteurl'] = reurl('view', $row);
				$newestList[$key]['posttime'] = date('m-d', $row['posttime']);
				$newestList[$key]['catename'] = $this->category[$cateDir]['name'];
				$newestList[$key]['cateurl'] = reurl('cate', $cateDir);
				$newestList[$key]['catename_short'] = mb_substr($newestList[$key]['catename'], 0, 2, 'utf-8');
			}
			$cache->  {
				$cacheKey
			}
			= $newestList;
		}
		G('end');
		$tdk['runtime'] = G('begin', 'end');
		$this->assign('TDK', $tdk);
		$this->assign('updatelist', $updateList);
		$this->assign('newestlist', $newestList);
		$this->display();
	}
	public function showlist()
	 {
		$cache = S(array('type' => 'file', 'expire' => $this->setting['extra']['listcachetime'], 'prefix' => $cachePrefix, 'length' => 500, 'temp' => $this->temppath . 'cate/'));
		$page = I('get.page', '1', 'intval');
		$cate = I('get.cate', $this->defaultdir);
		$pageSize = 30;
		if ($cate == 'all' || $cate == 'top' || $cate == 'full')  {
			$pageSize = 60;
			$cateName = $cate == 'all' ? '书库' : ($cate == 'full' ? '全本小说' : '排行榜');
		}
		else  {
			$cateName = $cate == $this->defaultdir ? $this->category['default']['name'] : $this->category[$cate]['name'];
			$cateNameShort = mb_substr($cateName, 0, 2, 'utf-8');
		}
		$categoryKey = $cate == $this->defaultdir ? 'default' : $cate;
		if ($this->category[$categoryKey]['listtitle'])  {
			$this->setting['seo']['listtitle'] = $this->category[$categoryKey]['listtitle'];
			$this->setting['seo']['listkw'] = $this->category[$categoryKey]['listkw'];
			$this->setting['seo']['listdes'] = $this->category[$categoryKey]['listdes'];
		}
		$tdk = array('weburl' => C('NOWHOST') . C('HOME_URL'), 'webname' => $this->setting['seo']['webname'], 'catename' => $cateName, 'catename_short' => $cateNameShort, 'canonicalurl' => C('NOWHOST') . reurl('cate', $cate), 'canonicalurl_m' => C('WAPHOST') . reurl('cate', $cate), 'title' => str_replace(array('{cate}', '{webname}'), array($cateName, $this->setting['seo']['webname']), $seoSetting['listtitle'] ? $seoSetting['listtitle'] : $this->setting['seo']['listtitle']), 'keyword' => str_replace(array('{cate}', '{webname}'), array($cateName, $this->setting['seo']['webname']), $seoSetting['listkw'] ? $seoSetting['listkw'] : $this->setting['seo']['listkw']), 'description' => str_replace(array('{cate}', '{webname}'), array($cateName, $this->setting['seo']['webname']), $seoSetting['listdes'] ? $seoSetting['listdes'] : $this->setting['seo']['listdes']));
		if ($cate == 'all' || $cate == 'top' || $cate == 'full')  {
			$tdk['keyword'] = $tdk['description'] = $cateName . $tdk['webname'];
			$tdk['title'] = str_replace('{webname}', $this->setting['seo']['webname'], $this->setting['seo'][$cate . 'title']);
		}
		if ($cate != 'top' && $cate != 'full')  {
			$cacheKey = $cate . '_' . $page;
			$articleList = $cache->  {
				$cacheKey
			};
			if ($cate == 'all')  {
				$whereCondition = '1>0';
			}
			else  {
				$whereCondition = "a.cate='{$cate
			}
			'";
		}
		$orderBy = 'a.updatetime desc';
		$articleModel = M('articles');
		if (!$articleList)  {
			$articleList = $articleModel->alias('a')->join(C('DB_PREFIX') . 'article_views av ON a.id=av.aid')->where($whereCondition)->order($orderBy)->limit($pageSize * ($page - 1), $pageSize)->select();
			foreach ($articleList as $key => $row)  {
				if ($row['cate'] == $this->defaultdir || !$row['cate'])  {
					$cateDir = 'default';
				}
				else  {
					$cateDir = $row['cate'];
				}
				$articleList[$key]['rewriteurl'] = reurl('view', $row);
				$articleList[$key]['thumb'] = showcover($row['thumb']);
				$articleList[$key]['cateurl'] = reurl('cate', $row['cate']);
				$articleList[$key]['author'] = $row['author'] ? $row['author'] : '…';
				$articleList[$key]['catename'] = $this->category[$cateDir]['name'];
				$articleList[$key]['catename_short'] = mb_substr($articleList[$key]['catename'], 0, 2, 'utf-8');
				$articleList[$key]['updatetime'] = date('Y-m-d H:i:s', $row['updatetime'] ? $row['updatetime'] : NOW_TIME);
				$articleList[$key]['description'] = $row['info'] ? mb_substr($row['info'], 0, '50', 'utf-8') : $row['title'] . '是由作者' . $row['author'] . '创作的' . $articleList[$key]['catename'] . '，欢迎您来本站阅读' . $row['title'];
				$articleList[$key]['status'] = $row['full'] > 0 ? '完成' : '连载';
				$articleList[$key]['lastchapter'] = $row['lastchapter'] ? $row['lastchapter'] : '最近更新>>';
				$articleList[$key]['lastchapterurl'] = $row['lastcid'] ? reurl('chapter', array('id' => $row['id'], 'cate' => $row['cate'], 'cid' => $row['lastcid'])) : $articleList[$key]['rewriteurl'];
			}
			$cache->  {
				$cacheKey
			}
			= $articleList;
		}
		$totalCount = $articleModel->alias('a')->where($whereCondition)->Count();
		$totalPages = ceil($totalCount / $pageSize);
		$totalCount > $pageSize && ($pageHtml = pagelist('list', $page, 2, $totalPages, $cate));
		$cacheKey = $cate . '_newest';
		$newestList = $cache->  {
			$cacheKey
		};
		if (!$newestList)  {
			$articleModel = M('articles');
			$orderBy = 'id desc';
			$newestList = $articleModel->alias('a')->where($whereCondition)->order($orderBy)->limit($pageSize)->select();
			foreach ($newestList as $key => $row)  {
				if ($row['cate'] == $this->defaultdir || !$row['cate'])  {
					$cateDir = 'default';
				}
				else  {
					$cateDir = $row['cate'];
				}
				$newestList[$key]['rewriteurl'] = reurl('view', $row);
				$newestList[$key]['thumb'] = showcover($row['thumb']);
				$newestList[$key]['cateurl'] = reurl('cate', $row['cate']);
				$newestList[$key]['author'] = $row['author'] ? $row['author'] : '…';
				$newestList[$key]['catename'] = $this->category[$cateDir]['name'];
				$newestList[$key]['catename_short'] = mb_substr($newestList[$key]['catename'], 0, 2, 'utf-8');
				$newestList[$key]['updatetime'] = date('Y-m-d H:i:s', $row['updatetime'] ? $row['updatetime'] : NOW_TIME);
				$newestList[$key]['description'] = $row['info'] ? mb_substr($row['info'], 0, '50', 'utf-8') : $row['title'] . '是由作者' . $row['author'] . '创作的' . $newestList[$key]['catename'] . '，欢迎您来本站阅读' . $row['title'];
				$newestList[$key]['status'] = $row['full'] > 0 ? '完成' : '连载';
				$newestList[$key]['lastchapter'] = $row['lastchapter'] ? $row['lastchapter'] : '最近更新>>';
				$newestList[$key]['lastchapterurl'] = $row['lastcid'] ? reurl('chapter', array('id' => $row['id'], 'cate' => $row['cate'], 'cid' => $row['lastcid'])) : $newestList[$key]['rewriteurl'];
			}
			$cache->  {
				$cacheKey
			}
			= $newestList;
		}
	}
	$cacheKey = 'hot_' . $cate;
	$hotList = $cache->  {
		$cacheKey
	};
	if (!$hotList)  {
		$articleModel = M('articles');
		if ($cate == 'all' || $cate == 'top' || $cate == 'full')  {
			$whereCondition = 'a.thumb is not null and a.info is not null';
		}
		else  {
			$whereCondition = "a.thumb is not null and a.info is not null and cate='{$cate
		}
		'";
	}
	$hotList = $articleModel->alias('a')->join('LEFT JOIN ' . C('DB_PREFIX') . 'article_views av ON a.id=av.aid')->where($whereCondition)->order('av.monthviews desc')->limit(6)->select();
	foreach ($hotList as $key => $row)  {
		$hotList[$key]['rewriteurl'] = reurl('view', $row);
		$hotList[$key]['thumb'] = showcover($row['thumb']);
		$hotList[$key]['description'] = mb_substr($row['info'], 0, 70, 'utf-8');
	}
	$cache->  {
		$cacheKey
	}
	= $hotList;
}
G('end');
$tdk['runtime'] = G('begin', 'end');
$this->assign('hotlist', $hotList);
$this->assign('articlelist', $articleList);
$this->assign('newestlist', $newestList);
$this->assign('TDK', $tdk);
$this->assign('pagehtml', $pageHtml);
$this->assign('cate', $cate);
$this->assign('page', $page);
if ($cate == 'all' || $cate == 'top' || $cate == 'full')  {
	$this->display('showlist_' . $cate);
}
else  {
	$this->display();
}
}
public function view()
 {
	$id = I('get.id');
	$cate = I('get.cate');
	if (is_numeric($id))  {
		$realId = $id - $this->setting['seo']['idrule'];
		$where['id'] = array('eq', $realId);
	}
	else  {
		$this->error('文章不存在！', U('/home/index'));
	}
	$articleModel = M('articles');
	$article = $articleModel->where($where)->find();
	$realId = $article['id'];
	if (!isset($article))  {
		$this->error('文章不存在！', U('/home/index'));
	}
	if ($this->setting['seo']['blackbooklist'])  {
		$blackList = explode('|', $this->setting['seo']['blackbooklist']);
		foreach ($blackList as $key => $val)  {
			if (strexists($article['title'], $val))  {
				$this->error('文章不存在！', U('/home/index'));
			}
		}
	}
	if (strexists(C('VIEW_RULE'), '{subid}'))  {
		$subId = floor($realId / 1000);
		if ($cate != $subId)  {
			$this->error('文章不存在！', U('/home/index'));
		}
	}
	elseif (strexists(C('VIEW_RULE'), '{dir}'))  {
		if ($cate != $article['cate'] && $article['cate'])  {
			$redirectUrl = reurl('view', array('id' => $realId, 'cate' => $article['cate'], 'posttime' => $article['posttime']));
			http_301($redirectUrl);
		}
	}
	$subId = floor($realId / 1000);
	$bookData = F('view/book/' . $subId . '/' . $realId);
	$cateDir = $article['cate'] ? $article['cate'] : $this->defaultdir;
	if (!isset($bookData['content']) || !$bookData['thumb'] || $article['update'] > 0)  {
		$bookData = $article;
		$pickData = pickrun('content', $bookData['pid'], $bookData['url']);
		$pickConfig = F('pick');
		$currentPickConfig = $pickConfig[$bookData['pid']];
		if (!$bookData['thumb'] && $article['thumb'])  {
			$bookData['thumb'] = $article['thumb'];
		}
		$tempThumb = $pickData['thumb'] ? $pickData['thumb'] : $article['thumb'];
		if (strexists($tempThumb, $currentPickConfig['nothumb_sign']) || !$tempThumb && !$bookData['thumb'])  {
			$bookData['thumb'] = '/Public/images/nocover.jpg';
		}
		else  {
			$picLocal = $currentPickConfig['piclocal'] == 'yes' ? true : false;
			$bookData['thumb'] = deimg($tempThumb, $realId, $bookData['url'], true, $picLocal);
		}
		$bookData['thumb'] = $bookData['thumb'] ? $bookData['thumb'] : '/Public/images/nocover.jpg';
		$updateData['thumb'] = $bookData['thumb'];
		if (strexists($bookData['thumb'], '/Public') && $article['thumb'] && !strexists($article['thumb'], 'http'))  {
			$updateData['thumb'] = $bookData['thumb'] = $article['thumb'];
		}
		if ($pickData['cate'])  {
			$updateData['cate'] = $cateDir = $pickData['cate'];
		}
		$bookData['content'] = $pickData['content'];
		$updateData['full'] = $bookData['full'] = $pickData['isfull'] == 'full' ? 1 : 0;
		$updateData['info'] = $bookData['description'] = mb_substr(cleanHtml($bookData['content']), 0, 120, 'utf-8');
		$bookData['keyword'] = $pickData['keyword'];
		$bookData['cate'] = $cateDir;
		$bookData['catename'] = $cateDir == $this->defaultdir ? $this->category['default']['name'] : $this->category[$cateDir]['name'];
		$bookData['time'] = date('Y-m-d H:i:s', $bookData['updatetime'] ? $bookData['updatetime'] : NOW_TIME);
		if ($pickData['author'])  {
			$updateData['author'] = $bookData['author'] = $pickData['author'];
		}
		$bookData['chapterurl'] = $pickData['chapterurl'];
		if ($pickData['chapterdb'])  {
			$chapterDb = $pickData['chapterdb'];
			$chapterList = $chapterDb['chapterlist'];
			$updateData['lastchapter'] = $bookData['lastchapter'] = $chapterDb['lastchapter']['title'];
			$updateData['lastcid'] = $bookData['lastcid'] = $chapterDb['lastchapter']['cid'];
			foreach ($chapterList as $key => $val)  {
				$chapterList[$key]['id'] = $realId;
				$chapterList[$key]['cid'] = $key;
				$chapterList[$key]['cate'] = $bookData['cate'];
			}
			$newChapterCount = 0;
			foreach (array_reverse($chapterList, true) as $key => $val)  {
				$newChapters[$newChapterCount] = $val;
				$newChapterCount++;
				if ($newChapterCount > 11)  {
					break;
				}
			}
			F('view/chapter/' . $subId . '/' . $realId, $chapterList);
			F('view/newchapter/' . $subId . '/' . $realId, $newChapters);
			S('chaptercache_' . $realId, NOW_TIME, array('temp' => TEMP_PATH . 'chaptercache/' . $subId . '/', 'expire' => $this->setting['extra']['chaptercachetime']));
		}
		$updateData['update'] = 0;
		F('view/book/' . $subId . '/' . $realId, $bookData);
		pushapi($realId);
	}
	else  {
		if (!$bookData['tags'])  {
			$tagObj = new \Org\Util\Tag();
			$tagText = preg_replace('/<\\/?[^>]+>/i', '', $bookData['content']);
			$tagText = preg_replace('/\\s{2,}/i', '', $tagText);
			$tagText = str_replace(array('', '', '&nbsp;'), '', $tagText);
			$tagText = mb_strcut($tagText, 0, 480, 'utf-8');
			$tagText = rawurldecode(str_replace('%C2%A0', '', rawurlencode($tagText)));
			$bookData['tags'] = $tagObj->relatekw($bookData['title'], $tagText, $realId);
			F('view/book/' . $subId . '/' . $realId, $bookData);
			delhtml($realId);
		}
		$bookData['thumb'] = $article['thumb'];
		$chapterList = F('view/chapter/' . $subId . '/' . $realId);
		$newChapters = F('view/newchapter/' . $subId . '/' . $realId);
	}
	if (!$bookData['catename'])  {
		$bookData['catename'] = $cateDir == $this->defaultdir ? $this->category['default']['name'] : $this->category[$cateDir]['name'];
	}
	if ($bookData['tags'])  {
		$tagsArray = explode('	', $bookData['tags']);
		if (count($tagsArray) > 0)  {
			foreach ($tagsArray as $key => $tagItem)  {
				if (!strexists($tagItem, ','))  {
					continue;
				}
				$tagParts = explode(',', $tagItem);
				if (count($tagParts) == 3)  {
					$bookData['taglist'][$key] = array('id' => $tagParts[0], 'tagname' => $tagParts[1], 'ename' => $tagParts[2]);
				}
				$bookData['taglist'][$key]['tagurl'] = reurl('tag', $bookData['taglist'][$key]);
			}
		}
	}
	if (!$cateDir)  {
		$cateDir = $updateData['cate'] = $bookData['cate'] = $this->defaultdir;
		$bookData['catename'] = $this->category['default']['name'];
	}
	$viewsRow = M('article_views')->where('aid = %d', $realId)->find();
	list($minVirtViews, $maxVirtViews) = explode(',', $this->setting['seo']['virtviews']);
	if (!$minVirtViews || !$maxVirtViews || $maxVirtViews < $minVirtViews)  {
		$minVirtViews = 1;
		$maxVirtViews = 3;
	}
	$virtViews = mt_rand($minVirtViews, $maxVirtViews);
	if (!$viewsRow)  {
		$bookData['weekviews'] = $bookData['monthviews'] = $bookData['views'] = $virtViews;
		$viewsUpdateData = array('aid' => $realId, 'weekviews' => $virtViews, 'monthviews' => $virtViews, 'views' => $virtViews, 'weekkey' => date('W', NOW_TIME), 'monthkey' => date('n', NOW_TIME));
		M('article_views')->add($viewsUpdateData);
	}
	else  {
		$viewsUpdateData = array();
		$bookData['views'] = $viewsUpdateData['views'] = $viewsRow['views'] + $virtViews;
		if ($viewsRow['weekkey'] != date('W', NOW_TIME))  {
			$bookData['weekviews'] = $viewsUpdateData['weekviews'] = $virtViews;
			$viewsUpdateData['weekkey'] = date('W', NOW_TIME);
		}
		else  {
			$bookData['weekviews'] = $viewsUpdateData['weekviews'] = $viewsRow['weekviews'] + $virtViews;
		}
		if ($viewsRow['monthkey'] != date('n', NOW_TIME))  {
			$bookData['monthviews'] = $viewsUpdateData['monthviews'] = $virtViews;
			$viewsUpdateData['monthkey'] = date('n', NOW_TIME);
		}
		else  {
			$bookData['monthviews'] = $viewsUpdateData['monthviews'] = $viewsRow['monthviews'] + $virtViews;
		}
		if (count($viewsUpdateData) > 0)  {
			M('article_views')->where('aid = %d', $realId)->save($viewsUpdateData);
		}
	}
	if ($updateData['lastchapter'])  {
		$bookData['updatetime'] = $updateData['updatetime'] = NOW_TIME;
		$bookData['time'] = date('Y-m-d H:i:s', NOW_TIME);
	}
	$articleModel->where(array('id' => intval($realId)))->save($updateData);
F('view/book/' . $subId . '/' . $realId, $bookData);
$bookData['thumb'] = showcover($bookData['thumb']);
$bookData['lastchapterurl'] = reurl('chapter', array('id' => $realId, 'cate' => $cateDir, 'cid' => $bookData['lastcid']));
$bookData['firstchapterurl'] = reurl('chapter', array('id' => $realId, 'cate' => $cateDir, 'cid' => 0));
if ($updateData['cate'] && $updateData['cate'] != $this->defaultdir && strexists(C('VIEW_RULE'), '{dir}'))  {
	$redirectUrl = reurl('view', array('id' => $realId, 'cate' => $updateData['cate'], 'posttime' => $bookData['posttime']));
	http_301($redirectUrl);
}
$categoryKey = $cateDir == $this->defaultdir ? 'default' : $cateDir;
if ($this->category[$cateDir]['viewtitle'])  {
	$this->setting['seo']['viewtitle'] = $this->category[$cateDir]['viewtitle'];
	$this->setting['seo']['viewkw'] = $this->category[$cateDir]['viewkw'];
	$this->setting['seo']['viewdes'] = $this->category[$cateDir]['viewdes'];
}
$tdk = array('weburl' => C('NOWHOST') . C('HOME_URL'), 'webname' => $this->setting['seo']['webname'], 'title' => $bookData['seotitle'] ? $bookData['seotitle'] : str_replace(array('{cate}', '{webname}', '{title}', '{author}', '{keyword}'), array($bookData['catename'], $this->setting['seo']['webname'], $bookData['title'], $bookData['author'], $bookData['keyword']), $cateSeoSetting['viewtitle'] ? $cateSeoSetting['viewtitle'] : $this->setting['seo']['viewtitle']), 'keyword' => $bookData['seokeyword'] ? $bookData['seokeyword'] : str_replace(array('{cate}', '{webname}', '{title}', '{author}', '{keyword}'), array($bookData['catename'], $this->setting['seo']['webname'], $bookData['title'], $bookData['author'], $bookData['keyword']), $cateSeoSetting['viewkw'] ? $cateSeoSetting['viewkw'] : $this->setting['seo']['viewkw']), 'description' => $bookData['seodescription'] ? $bookData['seodescription'] : str_replace(array('{cate}', '{webname}', '{title}', '{author}', '{intro}', '{keyword}'), array($bookData['catename'], $this->setting['seo']['webname'], $bookData['title'], $bookData['author'], $bookData['description'], $bookData['keyword']), $cateSeoSetting['viewdes'] ? $cateSeoSetting['viewdes'] : $this->setting['seo']['viewdes']), 'canonicalurl' => C('NOWHOST') . reurl('view', $bookData), 'canonicalurl_m' => C('WAPHOST') . reurl('view', $bookData), 'oid' => $id, 'subid' => strexists(C('CHAPTER_RULE'), '{dir}') ? $cateDir : $subId, 'hash' => encodekey('book_' . $id), 'cateurl' => reurl('cate', $cateDir));
$seoWords = F('seowords');
$randSeoList = unique_array($seoWords, 5, false);
foreach ($randSeoList as $key => $val)  {
	$randSeoList[$key]['rewriteurl'] = reurl('seoword', $val);
}
$this->assign('randseolist', $randSeoList);
G('end');
$tdk['runtime'] = G('begin', 'end');
$this->assign('articledb', $bookData);
$this->assign('TDK', $tdk);
$this->assign('cate', $cateDir);
$this->assign('chapterdb', $chapterList);
$this->assign('newchaperlist', $newChapters);
$this->display();
}
public function showchapter()
 {
	$id = I('get.id');
	$cid = I('get.cid');
	if (strexists($cid, '_'))  {
		$cidParts = explode('_', $cid);
		$baseCid = $cidParts[0];
		$subPage = $cidParts[1];
	}
	else  {
		$baseCid = intval($cid);
		$subPage = 0;
	}
	$cate = I('get.cate');
	if (is_numeric($id))  {
		$realId = $id - $this->setting['seo']['idrule'];
		$where['id'] = array('eq', $realId);
	}
	else  {
		$this->error('文章不存在！', U('/home/index'));
	}
	$realCid = $baseCid - $this->setting['seo']['cidrule'];
	$articleModel = M('articles');
	$article = $articleModel->where($where)->find();
	$realId = $article['id'];
	if (!isset($article))  {
		$this->error('文章不存在！', U('/home/index'));
	}
	if (strexists(C('CHAPTER_RULE'), '{subid}'))  {
		$subId = floor($realId / 1000);
		if ($cate != $subId)  {
			$this->error('文章不存在！', U('/home/index'));
		}
	}
	$subId = floor($realId / 1000);
	$chapterList = F('view/chapter/' . $subId . '/' . $realId);
	if (!$chapterList)  {
		$redirectUrl = reurl('view', array('id' => $realId, 'cate' => $article['cate'], 'posttime' => $article['posttime']));
		http_301($redirectUrl);
	}
	$cateDir = $article['cate'];
	$bookData = F('view/book/' . $subId . '/' . $realId);
	$viewsRow = M('article_views')->where('aid = %d', $realId)->find();
	list($minVirtViews, $maxVirtViews) = explode(',', $this->setting['seo']['virtviews']);
	if (!$minVirtViews || !$maxVirtViews || $maxVirtViews < $minVirtViews)  {
		$minVirtViews = 1;
		$maxVirtViews = 3;
	}
	$virtViews = mt_rand($minVirtViews, $maxVirtViews);
	$viewsUpdateData['views'] = $bookData['views'] = $viewsRow['views'] + $virtViews;
	$viewsUpdateData['weekviews'] = $bookData['weekviews'] = $viewsRow['weekviews'] + $virtViews;
	$viewsUpdateData['monthviews'] = $bookData['monthviews'] = $viewsRow['monthviews'] + $virtViews;
	if ($viewsUpdateData && count($viewsUpdateData) > 0)  {
		M('article_views')->where(array('aid' => intval($realId)))->save($viewsUpdateData);
	F('view/book/' . $subId . '/' . $realId, $bookData);
}
$chapterInfo = $chapterList[$realCid];
$chapterUrlParams = array('id' => $realId, 'cate' => $cateDir, 'cid' => $realCid);
$categoryKey = $cateDir == $this->defaultdir ? 'default' : $cateDir;
if ($this->category[$cateDir]['chaptertitle'])  {
	$this->setting['seo']['chaptertitle'] = $this->category[$cateDir]['chaptertitle'];
	$this->setting['seo']['chapterkw'] = $this->category[$cateDir]['chapterkw'];
	$this->setting['seo']['chapterdes'] = $this->category[$cateDir]['chapterdes'];
}
$tdk = array('weburl' => C('NOWHOST') . C('HOME_URL'), 'webname' => $this->setting['seo']['webname'], 'title' => str_replace(array('{cate}', '{webname}', '{title}', '{author}', '{ctitle}'), array($bookData['catename'], $this->setting['seo']['webname'], $bookData['title'], $bookData['author'], $chapterInfo['title']), $this->setting['seo']['chaptertitle']), 'keyword' => str_replace(array('{cate}', '{webname}', '{title}', '{author}', '{ctitle}'), array($bookData['catename'], $this->setting['seo']['webname'], $bookData['title'], $bookData['author'], $chapterInfo['title']), $this->setting['seo']['chapterkw']), 'description' => str_replace(array('{cate}', '{webname}', '{title}', '{author}', '{ctitle}'), array($bookData['catename'], $this->setting['seo']['webname'], $bookData['title'], $bookData['author'], $chapterInfo['title']), $this->setting['seo']['chapterdes']), 'canonicalurl' => C('NOWHOST') . reurl('chapter', $chapterUrlParams), 'canonicalurl_m' => C('WAPHOST') . reurl('chapter', $chapterUrlParams), 'oid' => $id, 'ocid' => $baseCid, 'subid' => strexists(C('CHAPTER_RULE'), '{dir}') ? $cate : $subId, 'articletitle' => $article['title'], 'articleurl' => reurl('view', $article), 'author' => $article['author'], 'catename' => $bookData['catename'], 'cateurl' => reurl('cate', $cateDir), 'cate' => $cateDir, 'eKey' => encodekey('id-' . $realId . '+cid-' . $realCid));
$chapterCache = F('view/chaptercont/' . $subId . '/' . $realId . '/' . $realCid);
$repickSigns = explode('[line]', htmlspecialchars_trans($this->setting['seo']['repick_sign'], 'pick'));
foreach ($repickSigns as $signIndex => $signValue)  {
	if (strexists($chapterCache['content'], $signValue))  {
		$chapterCache['content'] = null;
		break;
	}
}
if ($this->setting['seo']['chapterload'] > 0 && $article['original'] != 1)  {
	$chapterCache['content'] = null;
}
if (strlen($chapterCache['content']) < 3 || !strexists($chapterCache['link'], $chapterInfo['link']) && $article['original'] == 0)  {
	$chapterCache = null;
}
else  {
	$chapterCache['content'] = clean_novel_content($chapterCache['content']);
	if ($this->setting['seo']['core_filter'])  {
		$coreFilters = explode('[line]', htmlspecialchars_trans($this->setting['seo']['core_filter'], 'pick'));
		foreach ($coreFilters as $filterKey => $filterVal)  {
			preg_match("#^\\{filter\\s+replace\\s*=\\s*'([^']*)'\\s*\\}(.*)\\{/filter\\}#", $filterVal, $filterMatches);
			if (isset($filterMatches[2]) && !empty($filterMatches[2]))  {
				$filterMatches[2] = str_replace('~', '\\~', $filterMatches[2]);
				$filterMatches[2] = str_replace('"', '\\"', $filterMatches[2]);
				$chapterCache['content'] = preg_replace('~' . $filterMatches[2] . '~iUs', $filterMatches[1], $chapterCache['content']);
			}
			else  {
				$chapterCache['content'] = str_replace($filterVal, '', $chapterCache['content']);
			}
		}
	}
	$chapterLimit = $this->setting['seo']['chapterlimit'];
	if ($chapterLimit > 0 && ($subPage > 0 || mb_strlen($chapterCache['content']) > ($subPage + 1) * $chapterLimit))  {
		$totalSubPages = ceil(mb_strlen($chapterCache['content']) / $chapterLimit);
		$chapterCache['content'] = mb_substr($chapterCache['content'], $subPage * $chapterLimit, $chapterLimit);
		$nextSubPage = $subPage + 1 >= $totalSubPages ? NULL : $subPage + 1;
	}
}
$myChapterDb = array('title' => $chapterInfo['title'], 'rewriteurl' => $chapterInfo['rewriteurl'], 'sourceurl' => fillurl($article['url'], $chapterInfo['link']), 'prev' => $realCid > 0 ? $chapterList[$realCid - 1] : null, 'prevcid' => $realCid > 0 ? $realCid - 1 + $this->setting['seo']['cidrule'] : -1, 'next' => $realCid < count($chapterList) - 1 ? $chapterList[$realCid + 1] : null, 'nextcid' => $realCid < count($chapterList) - 1 ? $realCid + 1 + $this->setting['seo']['cidrule'] : -1, 'cache' => $chapterCache, 'nextpage' => $chapterCache['nextpage'], 'hash' => encodekey('id-' . $realId . '+cid-' . $realCid . '*page-' . $chapterCache['nextpage']), 'allsub' => $totalSubPages, 'nowsub' => $subPage + 1);
if (isset($subPage) && $chapterCache)  {
	if (!is_null($myChapterDb['prev']))  {
		$myChapterDb['prev']['cid'] = $subPage > 0 ? $myChapterDb['prev']['cid'] + 1 : $myChapterDb['prev']['cid'];
		$myChapterDb['prev']['sub'] = $subPage > 0 ? $subPage - 1 : NULL;
	}
	if (($subPage != 0 || $totalSubPages > 0) && !is_null($myChapterDb['next']))  {
		$myChapterDb['next']['cid'] = $subPage + 1 == $totalSubPages ? $myChapterDb['next']['cid'] : $myChapterDb['next']['cid'] - 1;
		$myChapterDb['next']['sub'] = $nextSubPage;
	}
	if ($subPage + 1 < $totalSubPages && !$myChapterDb['next'])  {
		$myChapterDb['next'] = $chapterList[$realCid];
		$myChapterDb['next']['sub'] = $nextSubPage;
	}
}
G('end');
$tdk['runtime'] = G('begin', 'end');
$this->assign('TDK', $tdk);
$this->assign('cate', $cateDir);
$this->assign('mychapterdb', $myChapterDb);
$this->display();
}
public function bookcase()
 {
	$tdk = array('weburl' => C('NOWHOST') . C('HOME_URL'), 'webname' => $this->setting['seo']['webname']);
	$this->assign('TDK', $tdk);
	$this->display();
}
public function updatecache()
 {
	$id = I('get.id');
	$hash = I('get.hash');
	if (is_numeric($id))  {
		$realId = $id - $this->setting['seo']['idrule'];
		$where['id'] = array('eq', $realId);
	}
	else  {
		$response['status'] = 'error';
		$response['content'] = 'unavailable id';
		echo json_encode($response);
		die;
	}
	if (!$realId || !$hash || $hash !== encodekey('book_' . $id))  {
		$response['status'] = 'error';
		$response['content'] = 'not match data';
		die(json_encode($response));
	}
	$articleModel = M('articles');
	$article = $articleModel->where($where)->find();
	$realId = $article['id'];
	if (!isset($article))  {
		$response['status'] = 'error';
		$response['content'] = 'unavailable id';
		echo json_encode($response);
		die;
	}
	$subId = floor($realId / 1000);
	$cacheData = S('chaptercache_' . $realId, '', array('temp' => TEMP_PATH . 'chaptercache/' . $subId . '/'));
	$bookData = F('view/book/' . $subId . '/' . $realId);
	$viewsRow = M('article_views')->where('aid = %d', $realId)->find();
	list($minVirtViews, $maxVirtViews) = explode(',', $this->setting['seo']['virtviews']);
	if (!$minVirtViews || !$maxVirtViews || $maxVirtViews < $minVirtViews)  {
		$minVirtViews = 1;
		$maxVirtViews = 3;
	}
	$virtViews = mt_rand($minVirtViews, $maxVirtViews);
	$viewsUpdateData['views'] = $bookData['views'] = $viewsRow['views'] + $virtViews;
	$viewsUpdateData['weekviews'] = $bookData['weekviews'] = $viewsRow['weekviews'] + $virtViews;
	$viewsUpdateData['monthviews'] = $bookData['monthviews'] = $viewsRow['monthviews'] + $virtViews;
	M('article_views')->where(array('aid' => intval($realId)))->save($viewsUpdateData);
F('view/book/' . $subId . '/' . $realId, $bookData);
$needUpdate = true;
if ($article['full'] == 1 || $cacheData || $article['original'] == 1)  {
	$needUpdate = false;
}
if (F('view/chapter/' . $subId . '/' . $realId) && !$needUpdate)  {
	$response['status'] = 'error';
	$response['content'] = 'the cache dont need update';
	die(json_encode($response));
}
else  {
	unset($cacheData);
	$cacheData = pickrun('chapter', $bookData['pid'], $bookData['chapterurl']);
	$chapterList = $cacheData['chapterlist'];
	if ($cacheData['lastchapter']['title'] && $cacheData['lastchapter']['title'] != $bookData['lastchapter'])  {
		$updateData['lastchapter'] = $bookData['lastchapter'] = $cacheData['lastchapter']['title'];
		$updateData['lastcid'] = $bookData['lastcid'] = $cacheData['lastchapter']['cid'];
		$articleModel = M('articles');
		$bookData['updatetime'] = $updateData['updatetime'] = NOW_TIME;
		$bookData['time'] = date('Y-m-d H:i:s', NOW_TIME);
		$articleModel->where(array('id' => intval($realId)))->save($updateData);
	F('view/book/' . $subId . '/' . $realId, $bookData);
}
foreach ($chapterList as $key => $val)  {
	$chapterList[$key]['id'] = $realId;
	$chapterList[$key]['cid'] = $key;
	$chapterList[$key]['cate'] = $bookData['cate'];
	$chapterList[$key]['title'] = trim($val['title']);
}
$newChapterCount = 0;
foreach (array_reverse($chapterList, true) as $key => $val)  {
	$newChaptersKeyed[$key] = $newChaptersList[$newChapterCount] = $val;
	$newChapterCount++;
	if ($newChapterCount > 11)  {
		break;
	}
}
if (count($chapterList) > 0 && count($newChaptersKeyed) > 0)  {
	$cacheData = 'view/chapter/' . $subId . '/' . $realId;
	$newChaptersCachePath = 'view/newchapter/' . $subId . '/' . $realId;
	F($cacheData, $chapterList);
	F($newChaptersCachePath, $newChaptersKeyed);
	S('chaptercache_' . $realId, NOW_TIME, array('temp' => TEMP_PATH . 'chaptercache/' . $subId . '/', 'expire' => $this->setting['extra']['chaptercachetime']));
	delhtml($realId);
}
$response['status'] = 'success';
$response['content'] = $newChaptersList;
die(json_encode($response));
}
}
public function ajaxchapter()
 {
	$id = I('param.id');
	$nextPage = I('param.nextpage');
	$pageHash = I('param.pagehash');
	$cid = I('param.cid', '', 'intval');
	$baseCid = I('param.basecid', '', 'intval');
	$eKey = I('param.eKey');
	if (is_numeric($id))  {
		$realId = $id - $this->setting['seo']['idrule'];
		$where['id'] = array('eq', $realId);
	}
	else  {
		$response['status'] = 'unavailable id';
		echo json_encode($response);
		die;
	}
	$realCid = $cid - $this->setting['seo']['cidrule'];
	$articleModel = M('articles');
	$article = $articleModel->where($where)->find();
	$realId = $article['id'];
	if (!isset($article))  {
		$response['status'] = 'unavailable id';
		echo json_encode($response);
		die;
	}
	else  {
		if (!$eKey || $eKey != encodekey('id-' . $realId . '+cid-' . $realCid) && $eKey != encodekey('id-' . $realId . '+cid-' . $baseCid))  {
			$response['status'] = 'unavailable hash';
			echo json_encode($response);
			die;
		}
	}
	if ($article['original'] == 1)  {
		$response['status'] = 'original book';
		echo json_encode($response);
		die;
	}
	$subId = floor($realId / 1000);
	$chapterData = F('view/chaptercont/' . $subId . '/' . $realId . '/' . $realCid);
	$repickSigns = explode('[line]', htmlspecialchars_trans($this->setting['seo']['repick_sign'], 'pick'));
	foreach ($repickSigns as $signIndex => $signValue)  {
		if (strexists($chapterData['content'], $signValue))  {
			$chapterData = null;
			break;
		}
	}
	if (strlen($nextPage) > 3)  {
		if ($pageHash != encodekey('id-' . $realId . '+cid-' . $realCid . '*page-' . $nextPage))  {
			$response['status'] = 'unavailable pagehash';
			echo json_encode($response);
			die;
		}
		else  {
			$pageParam = $nextPage;
		}
	}
	$chapterList = F('view/chapter/' . $subId . '/' . $realId);
	if (!strexists($chapterData['link'], $chapterList[$realCid]['link']))  {
		$chapterData = null;
	}
	if (!$chapterList[$realCid]['link'] && !$chapterData)  {
		die;
	}
	if (!$chapterData || strlen($chapterData['content']) <= 3 || $article['update'] > 0 || $pageParam)  {
		$bookData = F('view/book/' . $subId . '/' . $realId);
		if ($pageParam)  {
			$targetUrl = fillurl(fillurl($bookData['chapterurl'], $chapterList[$realCid]['link']), $pageParam);
			$prevContent = $chapterData['content'];
		}
		else  {
			$targetUrl = fillurl($bookData['chapterurl'], $chapterList[$realCid]['link']);
		}
		
		$retryCount = 0;
		$maxRetries = isset($this->setting['extra']['pick_retry']) ? intval($this->setting['extra']['pick_retry']) : 3;
		$isValid = false;
		while ($retryCount < $maxRetries) {
			$chapterData = pickrun('chaptercontent', $article['pid'], $targetUrl);
			$chapterData['title'] = $chapterList[$realCid]['title'];
			$chapterData['link'] = $chapterList[$realCid]['link'];
			$chapterData['rewriteurl'] = reurl('chapter', array('id' => $realId, 'cate' => $article['cate'], 'cid' => $realCid));
			$chapterData['nextcid'] = $realCid < count($chapterList) - 1 ? $realCid + 1 : -1;
			$chapterData['prevcid'] = $realCid > 0 ? $realCid - 1 : -1;
			
			$cleanedContent = clean_novel_content($chapterData['content']);
			if (is_valid_novel_content($cleanedContent)) {
				$isValid = true;
				break;
			}
			$retryCount++;
			if ($retryCount < $maxRetries) {
				usleep(300000); // 0.3秒重试延迟
			}
		}

		if ($pageParam && $chapterData)  {
			$chapterData['content'] = $prevContent . $chapterData['content'];
		}

		$hasRepickSign = false;
		if ($chapterData) {
			foreach ($repickSigns as $signIndex => $signValue)  {
				if (strexists($chapterData['content'], $signValue))  {
					$hasRepickSign = true;
					break;
				}
			}
		}

		if ($isValid) {
			if (!$hasRepickSign && $chapterData) {
				F('view/chaptercont/' . $subId . '/' . $realId . '/' . $realCid, $chapterData);
			}
		} else {
			$chapterData = null;
		}
	}
	if (strlen($chapterData['content']) > 3)  {
		$chapterData['content'] = clean_novel_content($chapterData['content']);
		if ($this->setting['seo']['core_filter'])  {
			$coreFilters = explode('[line]', htmlspecialchars_trans($this->setting['seo']['core_filter'], 'pick'));
			foreach ($coreFilters as $filterKey => $filterVal)  {
				preg_match("#^\\{filter\\s+replace\\s*=\\s*'([^']*)'\\s*\\}(.*)\\{/filter\\}#", $filterVal, $filterMatches);
				if (isset($filterMatches[2]) && !empty($filterMatches[2]))  {
					$filterMatches[2] = str_replace('~', '\\~', $filterMatches[2]);
					$filterMatches[2] = str_replace('"', '\\"', $filterMatches[2]);
					$chapterData['content'] = preg_replace('~' . $filterMatches[2] . '~iUs', $filterMatches[1], $chapterData['content']);
				}
				else  {
					$chapterData['content'] = str_replace($filterVal, '', $chapterData['content']);
				}
			}
		}
		$response['status'] = 'success';
		$response['info'] = $chapterData;
		if ($chapterData['nextpage'])  {
			$response['nextpage'] = $chapterData['nextpage'];
			$response['hash'] = encodekey('id-' . $realId . '+cid-' . $realCid . '*page-' . $chapterData['nextpage']);
		}
		delchapter($realId, $cid);
		echo json_encode($response);
		die;
	}
	else  {
		$response['status'] = 'network error';
		echo json_encode($response);
		die;
	}
}
public function sitemapfix()
 {
	ob_end_clean();
	header('Content-type:text/xml');
	$index = I('get.index', '', 'intval');
	$index > '1000' && die;
	if ($index > 0)  {
		$cacheKey = 'sitemapfix_' . $index;
	}
	else  {
		$cacheKey = 'sitemapfix_index';
	}
	$sitemapData = S($cacheKey, '', array('temp' => $this->temppath));
	if (!$sitemapData)  {
		$articleModel = M('articles');
		$sitemapData['dateline'] = date('Y-m-d');
		$sitemapData['znsid'] = $this->setting['seo']['znsid'];
		$limit = 1000;
		if ($index > 0)  {
			$startId = ($index - 1) * $limit;
			$endId = $index * $limit + 1;
			$articleList = $articleModel->where("thumb is not null and info is not null and id > %d and id < %d", intval($startId), intval($endId))->order('id desc')->select();
	foreach ($articleList as $key => $row)  {
		$novelList[$key]['rewriteurl'] = reurl('view', $row);
		$novelList[$key]['updatetime'] = date('Y-m-d', $row['updatetime'] ? $row['updatetime'] : NOW_TIME);
		$novelList[$key]['title'] = utf8_for_xml($row['title']);
		$novelList[$key]['author'] = utf8_for_xml($row['author']);
		$novelList[$key]['author_encode'] = urlencode($row['author']);
		$novelList[$key]['thumb'] = showcover($row['thumb']);
		if (substr($novelList[$key]['thumb'], 0, 4) != 'http')  {
			$novelList[$key]['thumb'] = C('NOWHOST') . C('HOME_URL') . $novelList[$key]['thumb'];
		}
		$novelList[$key]['description'] = utf8_for_xml(cleanHtml($row['info']));
		$row['cates'] = $row['cate'] == $this->category['default']['dir'] ? 'default' : $row['cate'];
		$novelList[$key]['catename'] = $this->category[$row['cates']]['name'];
		$novelList[$key]['status'] = $row['full'] > 0 ? '已完成' : '连载中';
		$novelList[$key]['views'] = $row['views'];
		$novelList[$key]['lastchapter'] = $row['lastchapter'];
		$novelList[$key]['lastchapterurl'] = $row['lastcid'] ? reurl('chapter', array('id' => $row['id'], 'cate' => $row['cate'], 'cid' => $row['lastcid'])) : $novelList[$key]['rewriteurl'];
	}
	$sitemapData['novellist'] = $novelList;
	S($cacheKey, $sitemapData, array('temp' => $this->temppath, 'expire' => 3600 * 5));
}
else  {
	$totalCount = $articleModel->Count();
	$totalPages = ceil($totalCount / $limit);
	for ($page = 1;
	$page <= $totalPages;
	$page++)  {
		$mapList[]['listurl'] = '/home/index/sitemapfix' . '?index=' . $page;
	}
	$sitemapData['maplist'] = $mapList;
	S($cacheKey, $sitemapData, array('temp' => $this->temppath, 'expire' => 3600 * 12));
}
}
$this->assign('sitemapdata', $sitemapData);
$this->assign('index', $index);
$this->display();
}
}
