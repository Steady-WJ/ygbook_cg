<?php
namespace Admin\Controller;

use Admin\Controller\BaseController;
use Think\Controller;
class IndexController extends AdminController
{
    public function index()
    {
        $localVersion = file_get_contents(CONF_PATH . 'ver.txt');
        if (I('action') == 'getupdate') {
            die;
        }
        $baseStats = basestat();
        $serverInfo = array('ver' => $localVersion, 'os' => explode(' ', php_uname()), 'soft' => $_SERVER['SERVER_SOFTWARE'], 'php' => PHP_VERSION);
        $this->assign('counts', $baseStats);
        $this->assign('serverinfo', $serverInfo);
        $this->display();
    }
    public function logout()
    {
        session('adminname', null);
        session('adminpwd', null);
        $this->success('成功退出，1秒后转向登录页面！', U('login'));
    }
    public function login()
    {
        if (!checkadmin()) {
            $params = I('param.');
            $action = $params['action'];
            if ($action == 'login') {
                $settingCache = F('setting');
                if (strlen($params['adminname']) > 30 || strlen($params['password']) > 30) {
                    $this->error('用户名或密码不能超过30位！');
                }
                if (!$params['password'] || !$params['adminname']) {
                    $this->error('用户名或密码不能为空！');
                }
                $settingmetaModel = M('settingmeta');
                $dbAdminName = $settingmetaModel->where("meta_key='adminname'")->getField('meta_value');
                $dbAdminPwd = $settingmetaModel->where("meta_key='adminpwd'")->getField('meta_value');
                if (substr(md5($params['password']), 4, 18) == $dbAdminPwd && $params['adminname'] == $dbAdminName) {
                    session('adminname', $params['adminname']);
                    session('adminpwd', substr(md5($params['password']), 4, 18));
                    $this->success('成功登录，1秒后转向管理主页！', U('index'));
                } else {
                    $this->error('用户名或密码错误!!!');
                }
            } else {
                C('LAYOUT_ON', false);
                $this->display();
            }
        } else {
            $this->redirect(U('index'));
        }
    }
    public function setting()
    {
        $setting = $this->setting;
        $flink = htmlspecialchars_trans(F('flink'), 'decode');
        $flinkWap = htmlspecialchars_trans(F('flink_wap'), 'decode');
        $this->assign('flink', $flink);
        $this->assign('flink_wap', $flinkWap);
        $params = I('param.');
        $action = $params['action'];
        if (!$action) {
            $settingmetaModel = M('settingmeta');
            $adminName = $settingmetaModel->where("meta_key='adminname'")->getField('meta_value');
            $setting['seo']['weburl'] = $setting['seo']['weburl'] ? $setting['seo']['weburl'] : '/';
            $setting['seo']['core_filter'] = htmlspecialchars_trans($setting['seo']['core_filter'], 'decode');
            $setting['seo']['repick_sign'] = htmlspecialchars_trans($setting['seo']['repick_sign'], 'decode');
            $this->assign('setting', $setting);
            $this->assign('adminname', $adminName);
            $this->display();
        } elseif ($action == 'admin') {
            if (!$params['password'] || !$params['adminname']) {
                $this->error('用户名或密码不能为空！');
            }
            $settingmetaModel = M('settingmeta');
            $adminName = $params['adminname'];
            $adminPwd = substr(md5($params['password']), 4, 18);
            $settingmetaModel->where("meta_key='adminname'")->setField('meta_value', $adminName);
            $settingmetaModel->where("meta_key='adminpwd'")->setField('meta_value', $adminPwd);
            session('adminname', null);
            session('adminpwd', null);
            $this->success('管理员信息更新成功，请重新登录！', U('login'));
        } elseif ($action == 'flink') {
            $encodedFlink = htmlspecialchars_trans($params['flink'], 'encode');
            F('flink', $encodedFlink);
            $encodedFlinkWap = htmlspecialchars_trans($params['flink_wap'], 'encode');
            F('flink_wap', $encodedFlinkWap);
            $this->success('友情链接更新成功！');
        } elseif ($action == 'save') {
            $params['statcode'] = I('post.statcode', '', 'htmlspecialchars_decode');
            $params['core_filter'] = htmlspecialchars_trans(I('post.core_filter', '', 'htmlspecialchars_decode'));
            $params['repick_sign'] = htmlspecialchars_trans(I('post.repick_sign', '', 'htmlspecialchars_decode'));
            $setting['seo'] = array('debug' => $params['debug'], 'webdir' => $params['webdir'], 'pcdomain' => $params['pcdomain'], 'mobiledomain' => $params['mobiledomain'], 'pctheme' => $params['pctheme'], 'waptheme' => $params['waptheme'], 'webname' => $params['webname'], 'disjump' => $params['disjump'], 'piclocal_type' => $params['piclocal_type'], 'indextitle' => $params['indextitle'], 'indexkw' => $params['indexkw'], 'indexdes' => $params['indexdes'], 'sitemap_url' => $params['sitemap_url'], 'virtviews' => $params['virtviews'], 'advertise' => $params['advertise'], 'searchlimit' => intval($params['searchlimit']), 'tag_url' => $params['tag_url'], 'tagtitle' => $params['tagtitle'], 'tagkw' => $params['tagkw'], 'tagdes' => $params['tagdes'], 'author_url' => $params['author_url'], 'authortitle' => $params['authortitle'], 'authorkw' => $params['authorkw'], 'authordes' => $params['authordes'], 'seoword_url' => $params['seoword_url'], 'listtitle' => $params['listtitle'], 'listkw' => $params['listkw'], 'listdes' => $params['listdes'], 'listurl' => $params['listurl'], 'viewtitle' => $params['viewtitle'], 'viewkw' => $params['viewkw'], 'viewdes' => $params['viewdes'], 'viewurl' => $params['viewurl'], 'idrule' => intval($params['idrule']), 'chaptertitle' => $params['chaptertitle'], 'chapterkw' => $params['chapterkw'], 'chapterdes' => $params['chapterdes'], 'chapterurl' => $params['chapterurl'], 'cidrule' => intval($params['cidrule']), 'chapterload' => $params['chapterload'], 'chapterlimit' => intval($params['chapterlimit']), 'toptitle' => $params['toptitle'], 'topurl' => $params['topurl'], 'fulltitle' => $params['fulltitle'], 'fullurl' => $params['fullurl'], 'alltitle' => $params['alltitle'], 'allurl' => $params['allurl'], 'core_filter' => $params['core_filter'], 'repick_sign' => $params['repick_sign'], 'blackiplist' => $params['blackiplist'], 'blackbooklist' => $params['blackbooklist'], 'lazyload' => $params['lazyload'], 'znsearch' => $params['znsearch'], 'znsid' => $params['znsid'], 'pushapi' => $params['pushapi'], 'statcode' => $params['statcode']);
            if ($params['debug'] > 0) {
                cookie('ygbook_debug', 1);
            } else {
                cookie('ygbook_debug', null);
            }
            F('setting', $setting);
            $this->success('参数更新成功！');
        } elseif ($action == 'extra') {
            $setting['extra'] = array(
                'listcachetime' => intval($params['listcachetime']),
                'chaptercachetime' => intval($params['chaptercachetime']),
                'wlist_domain' => $params['wlist_domain'],
                'html_option' => implode($params['html_option'], ','),
                'pick_proxy' => $params['pick_proxy'],
                'qiniu_bucket' => $params['qiniu_bucket'],
                'qiniu_accesskey' => $params['qiniu_accesskey'],
                'qiniu_secretkey' => $params['qiniu_secretkey'],
                'qiniu_domian' => $params['qiniu_domian'],
                'cache_type' => isset($params['cache_type']) ? $params['cache_type'] : 'File',
                'redis_host' => isset($params['redis_host']) ? $params['redis_host'] : '127.0.0.1',
                'redis_port' => isset($params['redis_port']) ? $params['redis_port'] : '6379',
                'redis_password' => isset($params['redis_password']) ? $params['redis_password'] : '',
                'pick_retry' => isset($params['pick_retry']) ? intval($params['pick_retry']) : 3,
                'pick_min_length' => isset($params['pick_min_length']) ? intval($params['pick_min_length']) : 150,
                'pick_bad_keywords' => isset($params['pick_bad_keywords']) ? $params['pick_bad_keywords'] : 'cloudflare,ddos,503 service,403 forbidden,access denied,checking your browser,security challenge,verification required,验证码,机器人,频繁,防盗链'
            );
            F('setting', $setting);
            $this->success('参数更新成功！');
        } elseif ($action == 'test_proxy') {
            header('Content-Type:text/html;charset=utf-8');
            G('begin');
            $proxy = I('proxy');
            $caiji = new \Org\Util\Caiji($proxy);
            $proxyResponse = $caiji->get_url('http://1212.ip138.com/ic.asp', true);
            G('end');
            $caiji = new \Org\Util\Caiji();
            $directResponse = $caiji->get_url('http://1212.ip138.com/ic.asp', true);
            $responseTime = G('begin', 'end');
            echo '使用代理：' . $proxy . '，响应时间: ' . $responseTime . 's，如结果不同，则表明代理成功' . '






真实IP：' . g2u($directResponse) . '






代理IP：' . g2u($proxyResponse);
        } elseif ($action == 'showpush') {
            header('Content-Type:text/html;charset=utf-8');
            if (!$this->setting['seo']['pushapi']) {
                die('请填写百度主动推送API');
            }
            $baseUrl = (is_HTTPS() ? 'https://' : 'http://') . $this->setting['seo']['pcdomain'];
            $pushApiUrl = htmlspecialchars_trans($this->setting['seo']['pushapi'], 'pick');
            $pushResponse = push_curl($pushApiUrl, $baseUrl);
            $pushResult = json_decode($pushResponse, true);
            if ($pushResult['success']) {
                echo '该功能会占用推送名额，请勿频繁使用！！！<br><br><br>今日推送余额：' . $pushResult['remain'] . '，详情：' . $pushResponse;
            } else {
                echo '该功能会占用推送名额，请勿频繁使用！！！<br><br><br>推送出错，可能超额，或者api不对，详情：' . $pushResponse;
            }
        }
    }
    public function pick()
    {
        $articlesModel = M('articles');
        $categories = $this->category;
        $pickConfig = F('pick');
        $params = I('param.');
        $action = $params['action'];
        if ($action == 'edit') {
            $pickerName = $params['name'];
            $pickConfig[$pickerName]['urlreplace'] = htmlspecialchars_trans($pickConfig[$pickerName]['urlreplace'], 'decode');
            $pickConfig[$pickerName]['list_selector_prefilter'] = htmlspecialchars_trans($pickConfig[$pickerName]['list_selector_prefilter'], 'decode');
            $pickConfig[$pickerName]['list_url_extra'] = htmlspecialchars_trans($pickConfig[$pickerName]['list_url_extra'], 'decode');
            $pickConfig[$pickerName]['view_selector_prefilter'] = htmlspecialchars_trans($pickConfig[$pickerName]['view_selector_prefilter'], 'decode');
            $pickConfig[$pickerName]['chapter_selector_prefilter'] = htmlspecialchars_trans($pickConfig[$pickerName]['chapter_selector_prefilter'], 'decode');
            $pickConfig[$pickerName]['chapter_regx'] = htmlspecialchars_trans($pickConfig[$pickerName]['chapter_regx'], 'decode');
            $pickConfig[$pickerName]['chaptercont_prefilter'] = htmlspecialchars_trans($pickConfig[$pickerName]['chaptercont_prefilter'], 'decode');
            $this->assign('name', $pickerName);
            $this->assign('pick', $pickConfig);
            if (I('post.do') == 'save') {
                $params['urlreplace'] = htmlspecialchars_trans(I('post.urlreplace', '', 'htmlspecialchars_decode'));
                $params['list_selector_prefilter'] = htmlspecialchars_trans(I('post.list_selector_prefilter', '', 'htmlspecialchars_decode'));
                $params['list_url_extra'] = htmlspecialchars_trans($params['list_url_extra']);
                $params['view_selector_prefilter'] = htmlspecialchars_trans(I('post.view_selector_prefilter', '', 'htmlspecialchars_decode'));
                $params['chapter_selector_prefilter'] = htmlspecialchars_trans(I('post.chapter_selector_prefilter', '', 'htmlspecialchars_decode'));
                $params['chapter_regx'] = htmlspecialchars_trans(I('post.chapter_regx', '', 'htmlspecialchars_decode'));
                $params['chaptercont_prefilter'] = htmlspecialchars_trans(I('post.chaptercont_prefilter', '', 'htmlspecialchars_decode'));
                foreach ($params['list_cate'] as $key => $cateVal) {
                    if ($cateVal && $params['list_cate'][$key]['list_ocate']) {
                        $maxPage = $params['list_maxpage'][$key] ? $params['list_maxpage'][$key] : 1;
                        $listCateMap['k_' . $cateVal] = array('cate' => $cateVal, 'ocate' => $params['list_ocate'][$key], 'maxpage' => $maxPage);
                    }
                }
                $pickConfig[$pickerName] = array('open' => $params['open'], 'breakpick' => $params['breakpick'], 'proxy' => $params['proxy'], 'piclocal' => $params['piclocal'], 'picattr' => $params['picattr'], 'name' => $pickerName, 'cate' => $params['cate'], 'domain' => $params['domain'], 'urlreplace' => $params['urlreplace'], 'charset' => $params['charset'], 'list_url' => $params['list_url'], 'list_url_extra' => $params['list_url_extra'], 'list_page' => $params['list_page'], 'list_cate' => $listCateMap, 'list_maxpage' => $params['list_maxpage'], 'nothumb_sign' => $params['nothumb_sign'], 'list_selector_prefilter' => $params['list_selector_prefilter'], 'list_selector' => $params['list_selector'], 'list_title_selector' => $params['list_title_selector'], 'list_thumb_selector' => $params['list_thumb_selector'], 'list_author_selector' => $params['list_author_selector'], 'view_selector_prefilter' => $params['view_selector_prefilter'], 'viewtitle_selector' => $params['viewtitle_selector'], 'viewauthor_selector' => $params['viewauthor_selector'], 'viewcate_selector' => $params['viewcate_selector'], 'view_selector' => $params['view_selector'], 'viewthumb_selector' => $params['viewthumb_selector'], 'isfull_sign' => $params['isfull_sign'], 'viewchapter_selector' => $params['viewchapter_selector'], 'chapter_selector_prefilter' => $params['chapter_selector_prefilter'], 'chapterarea_selector' => $params['chapterarea_selector'], 'chapter_regx' => $params['chapter_regx'], 'chapter_order' => $params['chapter_order'], 'chapter_ordernum' => $params['chapter_ordernum'], 'chaptercont_prefilter' => $params['chaptercont_prefilter'], 'chaptercont_selector' => $params['chaptercont_selector'], 'chaptercont_pagesign' => $params['chaptercont_pagesign'], 'chaptercont_page' => $params['chaptercont_page'], 'chaptercont_par' => $params['chaptercont_par']);
                F('pick', $pickConfig);
                $this->success('采集点参数更新成功！', U('pick'));
            } else {
                $this->assign('category', $categories);
                $this->assign('action', $action);
                $this->display();
            }
        } elseif ($action == 'test') {
            $pickerName = I('param.name');
            $step = I('param.step', '1', 'intval');
            if ($step == 1) {
                $listData = pickrun('list', $pickerName, 'test');
            } elseif ($step == 2) {
                $articleUrl = I('param.articleurl');
                $articleData = pickrun('content', $pickerName, $articleUrl);
            } elseif ($step == 3) {
                $chapterUrl = I('param.chapterurl');
                $chapterData = pickrun('chapter', $pickerName, $chapterUrl);
                $firstChapterUrl = fillurl($chapterUrl, $chapterData['chapterlist'][0]['link']);
                $chapterData = serialize($chapterData);
                $this->assign('curl', $firstChapterUrl);
            } else {
                $chapterUrl = I('param.chapterurl');
                $chapterData = pickrun('chaptercontent', $pickerName, $chapterUrl);
                $chapterContent = $chapterData['content'];
                $this->assign('chaptercont', $chapterContent);
            }
            $this->assign('name', $pickerName);
            $this->assign('listdata', $listData);
            $this->assign('articledb', $articleData);
            $this->assign('chapterdb', $chapterData);
            $this->assign('action', $action);
            $this->assign('step', $step);
            $this->display();
        } elseif ($action == 'export') {
            $pickerName = I('param.name');
            $ruleConfig = $pickConfig[$pickerName];
            $exportCode = base64_encode(serialize($ruleConfig));
            $this->assign('action', $action);
            $this->assign('exportcode', $exportCode);
            $this->assign('pname', $pickerName);
            $this->display();
        } elseif ($action == 'import') {
            $importCode = I('param.code');
            $importName = I('param.pickname');
            $cate = I('param.cate');
            if (I('param.do') == 'save') {
                if (!$importCode) {
                    $this->error('请输入规则代码后再进行导入，否则会导致规则清空！');
                }
                $importedRule = unserialize(base64_decode($importCode));
                $importedRule['name'] = $pickerName = $importName ? $importName : ($pickConfig[$importedRule['name']] ? $importedRule['name'] . '_' . mt_rand(100, 999) : $importedRule['name']);
                $importedRule['cate'] = $cate;
                $pickConfig[$pickerName] = $importedRule;
                F('pick', $pickConfig);
                $this->success('采集规则' . $pickerName . '导入成功！', U('pick'));
            } else {
                $this->assign('pick', $pickConfig);
                $this->assign('category', $categories);
                $this->assign('action', $action);
                $this->display();
            }
        } elseif ($action == 'save') {
            foreach ($params['popen'] as $idx => $newName) {
                $cate = $params['pcate'][$idx];
                $pickerName = $params['pname'][$idx];
                if (!$newName || !$cate || !$pickerName || $newName == 'deleted') {
                    unset($pickConfig[$pickerName]);
                } else {
                    $pickConfig[$pickerName]['open'] = $newName;
                    $pickConfig[$pickerName]['name'] = $pickerName;
                    $pickConfig[$pickerName]['cate'] = $params['pcate'][$idx];
                }
            }
            $counter = 0;
            foreach ($pickConfig as $name => $rule) {
                if (!$params['popen'][$counter] || !$rule) {
                    unset($pickConfig[$name]);
                }
                $counter++;
            }
            if (is_array($params['nname'])) {
                foreach ($params['nname'] as $idx => $newName) {
                    if ($newName && $pickConfig[$newName]['cate'] != '') {
                        $this->error('已存在相同名称的采集点！');
                    }
                    if (!$newName || !$params['ncate'][$idx]) {
                        unset($pickConfig[$newName]);
                    } else {
                        $pickConfig[$newName] = array('open' => $params['nopen'][$idx], 'name' => $newName, 'cate' => $params['ncate'][$idx]);
                    }
                }
            }
            F('pick', $pickConfig);
            $this->success('参数更新成功！');
        } elseif ($action == 'runpick') {
            $pickerName = I('param.id');
            $nowNum = I('get.nownum', '', 'intval');
            $maxNum = I('get.maxnum', '', 'intval');
            if ($nowNum > 0 && $nowNum >= $maxNum) {
                $this->success('批量采集完毕！', U('pick'));
                die;
            }
            if ($nowNum > 0) {
                foreach ($pickConfig as $name => $rule) {
                    if ($rule['open'] == 'yes') {
                        $openRules[] = $rule;
                    }
                }
                $selectedRule = unique_array($openRules, 1, false);
                $selectedRule = $selectedRule[0];
                $pickerName = $selectedRule['name'];
            }
            $resultPage = pickrun('list', $pickerName, 'admin');
            $response['status'] = 'success_' . $resultPage;
            if ($nowNum) {
                $this->success('第' . $nowNum . '次采集: 节点' . $pickerName . '，页码' . $resultPage . '，即将进行下一次！', U('pick', array('action' => 'runpick', 'oid' => $pickerName, 'nownum' => $nowNum + 1, 'maxnum' => $maxNum)));
                die;
            } else {
                die(json_encode($response));
            }
        } elseif ($action == 'batchpick') {
            $oid = I('get.oid', 0, 'intval');
            $articlesModel = M('articles');
            $whereQuery = "lastcid = 0 and id>'{$oid}'";
            $article = $articlesModel->where($whereQuery)->order('id asc')->find();
            $articleId = $article['id'];
            if (!$articleId) {
                $this->success('更新完成！', U('pick'));
                die;
            }
            $subDirId = floor($articleId / 1000);
            $bookCache = F('view/book/' . $subDirId . '/' . $articleId);
            if (!isset($bookCache['content']) || !$bookCache['thumb']) {
                $this->pickinfo($article);
            } else {
                $pickConfig = F('pick');
                $ruleConfig = $pickConfig[$article['pid']];
                if ($bookCache['thumb'] && $ruleConfig['piclocal'] == 'yes' && substr($bookCache['thumb'], 0, 9) != '/uploads/') {
                    $updateData['thumb'] = deimg($bookCache['thumb'], $articleId, $bookCache['url'], true, true);
                }
                $bookCache['thumb'] = $updateData['thumb'] ? $updateData['thumb'] : ($bookCache['thumb'] ? $bookCache['thumb'] : '/Public/images/nocover.jpg');
                $articlesModel->where("id = '{$articleId}'")->save($updateData);
                F('view/book/' . $subDirId . '/' . $articleId, $bookCache);
            }
            $this->success('ID为' . $articleId . '的文章信息更新成功，即将更新下一篇！', U('pick', array('action' => 'batchpick', 'oid' => $articleId)));
        } elseif ($action == 'multitoggle') {
            $pickerName = I('get.name');
            $toPickerName = I('get.toname');
            if (!$pickerName || !$toPickerName) {
                $this->error('节点选择有误');
            }
            $oid = I('get.oid', 0, 'intval');
            $article = $articlesModel->where("pid='%s' and id > %d", $pickerName, $oid)->order('id asc')->find();
            $articleId = $article['id'];
            if (!$articleId) {
                $this->success('转换完成！', U('pick'));
                die;
            }
            $pickerRecord = M('article_pickers')->where("aid='%d' and pid='%s'", $articleId, $toPickerName)->find();
            if ($pickerRecord['url']) {
                M('articles')->where('id=%d', $articleId)->setField(array('pid' => $toPickerName, 'url' => $pickerRecord['url'], 'update' => 1));
                delhtml($articleId);
                $this->success('ID为' . $articleId . '的文章转换成功，即将转换下一篇！', U('pick', array('action' => 'multitoggle', 'oid' => $articleId, 'name' => $pickerName, 'toname' => $toPickerName)));
            } else {
                $this->success('ID为' . $articleId . '的文章无对应节点记录，已忽略，您可稍后转换至其他节点！', U('pick', array('action' => 'multitoggle', 'oid' => $articleId, 'name' => $pickerName, 'toname' => $toPickerName)));
            }
        } elseif ($action == 'singletoggle') {
            $articleId = I('get.id', 0, 'intval');
            if (!$articleId) {
                $this->error('ID有误');
            }
            $toPickerName = I('get.toname');
            $pickerRecord = M('article_pickers')->where("aid='%d' and pid='%s'", $articleId, $toPickerName)->find();
            if ($pickerRecord['url']) {
                M('articles')->where('id=%d', $articleId)->setField(array('pid' => $toPickerName, 'url' => $pickerRecord['url'], 'update' => 1));
                $this->success('转换成功！', U('article'));
            } else {
                $this->error('该节点无此小说记录，请更换其他节点');
            }
        } elseif ($action == 'signpick') {
            $signPid = I('post.sign_pid');
            $signUrl = I('post.sign_url');
            $signIdsStr = I('post.sign_ids');
            $signCate = I('post.sign_cate');
            if (!$signIdsStr) {
                $signPickConfig = F('signpick');
                $maxCount = I('get.maxcount');
                $nowIndex = I('get.nowindex');
                $targetId = $signPickConfig['ids'][$nowIndex];
                if (!$targetId) {
                    F('signpick', null);
                    $this->success('采集完毕！', U('pick'));
                    die;
                }
                $subDirId = floor($targetId / 1000);
                $constructedUrl = str_replace(array('[id]', '[subid]'), array($targetId, $subDirId), $signPickConfig['url']);
                $cateDir = $this->category[$signPickConfig['cate']]['dir'];
                if (!M('articles')->where("url='%s'", $constructedUrl)->find()) {
                    $newArticle = array('title' => '[title]', 'url' => $constructedUrl, 'cate' => $signPickConfig['cate'], 'pid' => $signPickConfig['pid'], 'posttime' => NOW_TIME, 'updatetime' => NOW_TIME);
                    $newArticle['id'] = M('articles')->add($newArticle);
                    $this->pickinfo($newArticle, 'signpick');
                    $logMsg = '节点:' . $signPickConfig['pid'] . '，小说ID:' . $targetId . '采集完毕';
                } else {
                    $logMsg = '节点:' . $signPickConfig['pid'] . '，小说ID:' . $targetId . '已存在，跳过采集';
                }
                $this->success($logMsg . '，转入下一本采集', U('pick', array('action' => 'signpick', 'nowindex' => $nowIndex + 1, 'maxcount' => $maxCount)));
            } else {
                if (!$signPid || !$pickConfig[$signPid]) {
                    $this->error('节点ID有误，请重新尝试！');
                }
                $signPickConfig['pid'] = $signPid;
                if (!$signUrl) {
                    $this->error('URL有误，请重新尝试！');
                }
                if (!strexists($signUrl, $pickConfig[$signPid]['domain'])) {
                    $this->error('URL必须包含指定节点的域名！');
                }
                if (strexists($signIdsStr, '-')) {
                    list($startId, $endId) = explode('-', $signIdsStr);
                    if ($startId >= $endId || $endId - $startId > 5000) {
                        $this->error('文章ID有误，请重新尝试！每次批量采集数量不能超过5000');
                    }
                    for ($i = $startId; $i <= $endId; $i++) {
                        $signPickConfig['ids'][] = $i;
                    }
                } elseif (strexists($signIdsStr, ',')) {
                    $signPickConfig['ids'] = explode(',', $signIdsStr);
                } else {
                    $signPickConfig['ids'][0] = $signIdsStr;
                }
                $signPickConfig['url'] = $signUrl;
                $signPickConfig['cate'] = $signCate;
                F('signpick', $signPickConfig);
                $maxCount = count($signPickConfig['ids']);
                $this->success('初始化完毕，开始采集！', U('pick', array('action' => 'signpick', 'nowindex' => 0, 'maxcount' => $maxCount)));
            }
        } elseif ($action == 'picker_list') {
            $articleId = I('get.id', '', 'intval');
            if (!$articleId) {
                $ajaxResult['status'] = 'error';
                $this->ajaxReturn($ajaxResult);
            }
            $ajaxResult['status'] = 'success';
            $ajaxResult['picker_list'] = M('article_pickers')->where('aid=%d', $articleId)->select();
            $this->ajaxReturn($ajaxResult);
        } else {
            $this->assign('pick', $pickConfig);
            $this->assign('category', $categories);
            $this->display();
        }
    }
    public function article()
    {
        $articlesModel = M('articles');
        $action = I('param.action');
        $pickConfig = F('pick');
        if (!$action) {
            $pageSize = 50;
            $page = I('get.p', 1, 'intval');
            $cate = I('get.cate');
            $picker = I('get.picker');
            $cateDir = $cate == 'default' ? $this->defaultdir : $cate;
            $query = I('param.q');
            $_GET['q'] = $query;
            $order = I('get.order', 'id');
            if (!in_array($order, array('id', 'views', 'monthviews', 'weekviews', 'posttime', 'updatetime', 'full', 'original', 'push'))) {
                $this->error('请选择正确排序！');
            }
            foreach ($this->category as $key => $category) {
                $dirListStr .= "'" . $category['dir'] . "',";
            }
            if ($cate) {
                if ($cate == 'nocover') {
                    $where = "a.thumb like '%nocover%'";
                } elseif ($cate == 'nocate') {
                    $where = 'a.cate not in (' . $dirListStr . "'default')";
                } else {
                    $where = "a.cate='{$cateDir}'";
                }
            }
            if ($picker) {
                $where = "a.pid='{$picker}'";
            }
            if (strexists($order, 'views')) {
                if ($order == 'weekviews') {
                    $currentWeek = date('W', NOW_TIME);
                    $where .= ($where ? 'and ' : '') . " av.weekkey='{$currentWeek}'";
                } elseif ($order == 'monthviews') {
                    $currentMonth = date('n', NOW_TIME);
                    $where .= ($where ? 'and ' : '') . " av.monthkey='{$currentMonth}'";
                }
                $orderSql = 'av.' . $order . ' desc';
            } else {
                $orderSql = 'a.' . $order . ' desc';
            }
            if ($query) {
                $where .= ($where ? 'and ' : '') . "(a.title like '%{$query}%' OR a.author like '%{$query}%')";
            }
            $articleList = $articlesModel->alias('a')->join('LEFT JOIN ' . C('DB_PREFIX') . 'article_views av ON a.id=av.aid')->where($where)->order($orderSql)->limit(($page - 1) * $pageSize, $pageSize)->field('a.*,av.views,av.monthviews,av.weekviews')->select();
            foreach ($articleList as $key => $article) {
                $cateKey = $article['cate'] == $this->defaultdir ? 'default' : $article['cate'];
                $articleList[$key]['catename'] = $this->category[$cateKey]['name'];
                $articleList[$key]['posttime'] = date('Y-m-d H:i', $articleList[$key]['posttime']);
                $articleList[$key]['views'] = intval($article['views']);
                $articleList[$key]['monthviews'] = intval($article['monthviews']);
                $articleList[$key]['weekviews'] = intval($article['weekviews']);
                unset($cateKey);
            }
            $count = $articlesModel->alias('a')->join('LEFT JOIN ' . C('DB_PREFIX') . 'article_views av ON a.id=av.aid')->where($where)->Count();
            $pageHtml = pagelist_thinkphp($count, $pageSize);
            $this->assign('articlelist', $articleList);
            $this->assign('cate', $cate);
            $this->assign('picker', $picker);
            $this->assign('q', $query);
            $this->assign('pagehtml', $pageHtml);
            $this->assign('orderby', $order);
        } elseif ($action == 'edit' || $action == 'add') {
            $articleId = I('param.id', '', 'intval');
            if (I('post.do') != 'save') {
                if ($action == 'edit') {
                    if (!$articleId) {
                        $this->error('数据读取出错！');
                    }
                    $bookData = $articlesModel->alias('a')->join('LEFT JOIN ' . C('DB_PREFIX') . 'article_views av ON a.id=av.aid')->where("id='{$articleId}'")->find();
                    $subDirId = floor($articleId / 1000);
                    $bookCache = F('view/book/' . $subDirId . '/' . $articleId);
                    $bookData['description'] = $bookCache['description'];
                    $bookData['content'] = $bookCache['content'];
                    $bookData['seotitle'] = $bookCache['seotitle'];
                    $bookData['seokeyword'] = $bookCache['seokeyword'];
                    $bookData['seodescription'] = $bookCache['seodescription'];
                } else {
                    $bookData = null;
                }
                $this->assign('articledb', $bookData);
            } else {
                if (!I('post.title', '', 'htmlspecialchars')) {
                    $this->error('文章标题不能为空！');
                }
                $pickerId = I('post.pid');
                $cate = I('post.cate', '', 'htmlspecialchars');
                $thumb = I('post.thumb', '', 'htmlspecialchars');
                $articleData = array('title' => I('post.title', '', 'htmlspecialchars'), 'cate' => $cate, 'thumb' => $thumb, 'pid' => $pickerId, 'full' => I('post.full', '', 'intval'), 'update' => I('post.update', '', 'intval'), 'original' => I('post.original', '', 'intval'), 'posttime' => NOW_TIME, 'updatetime' => NOW_TIME);
                $viewsData = array('views' => I('post.views', '', 'intval'), 'weekviews' => I('post.views', '', 'intval'), 'monthviews' => I('post.views', '', 'intval'));
                if ($action == 'add') {
                    $articleData['author'] = I('post.author', '', 'htmlspecialchars');
                    $articleData['url'] = I('post.url');
                    $dupArticle = $articlesModel->where("url = '{$articleData['url']}'")->find();
                    if (!$dupArticle['id']) {
                        $pickerConfig = $pickConfig[$pickerId];
                        $titleCheck = $articlesModel->where("title = '{$articleData['title']}'")->find();
                        if ($titleCheck['id'] && $titleCheck['author'] == $articleData['author']) {
                            $this->error('已存在同名同作者的文章！');
                        }
                        $isLocalPic = $pickerConfig['piclocal'] == 'yes' ? true : false;
                        $articleId = $articlesModel->add($articleData);
                        $thumbSave['thumb'] = deimg($thumb, $articleId, $articleData['url'], true, $isLocalPic);
                        $articlesModel->where("id='{$articleId}'")->save($thumbSave);
                        $viewsData['aid'] = $articleId;
                        if ($viewsData['views'] > 0) {
                            M('article_views')->add($viewsData);
                        }
                        if ($articleData['original'] == 1) {
                            pushapi($articleId);
                        }
                        $this->success('文章添加成功！', U('article'));
                    } else {
                        $this->error('文章已存在，请勿重复添加！如是原创文章，请填写任意不可能重复的url');
                    }
                } else {
                    $oldArticle = $articlesModel->alias('a')->join('LEFT JOIN ' . C('DB_PREFIX') . 'article_views av ON a.id=av.aid')->where("id='{$articleId}'")->find();
                    $articleData['url'] = I('post.url');
                    $articleData['author'] = I('post.author', '', 'htmlspecialchars');
                    $articleData['info'] = mb_substr(cleanHtml(I('post.description', '', 'htmlspecialchars')), 0, 120, 'utf-8');
                    $pickerConfig = $pickConfig[$pickerId];
                    $isLocalPic = $pickerConfig['piclocal'] == 'yes' ? true : false;
                    if (strexists($thumb, '://') && $isLocalPic) {
                        $articleData['thumb'] = deimg($thumb, $articleId, $articleData['url'], true, $isLocalPic);
                    }
                    $articlesModel->where("id='{$articleId}'")->save($articleData);
                    if (!M('article_views')->where("aid='{$articleId}'")->find()) {
                        $viewsData['aid'] = $articleId;
                        M('article_views')->add($viewsData);
                    } else {
                        M('article_views')->where("aid='{$articleId}'")->save($viewsData);
                    }
                    $subDirId = floor($articleId / 1000);
                    $bookCache = F('view/book/' . $subDirId . '/' . $articleId);
                    if ($oldArticle['url'] != $articleData['url']) {
                        S('chaptercache_' . $articleId, null);
                        F('view/book/' . $subDirId . '/' . $articleId, null);
                        F('view/chapter/' . $subDirId . '/' . $articleId, null);
                        F('view/newchapter/' . $subDirId . '/' . $articleId, null);
                    } else {
                        $bookData = array_merge($bookCache, $articleData);
                        if (!I('post.description', '', 'htmlspecialchars')) {
                            $bookData['description'] = mb_substr(cleanHtml(I('post.content', '', 'htmlspecialchars_decode')), 0, 120, 'utf-8');
                        } else {
                            $bookData['description'] = mb_substr(cleanHtml(I('post.description', '', 'htmlspecialchars')), 0, 120, 'utf-8');
                        }
                        $bookData['content'] = I('post.content', '', 'htmlspecialchars_decode');
                        if ($bookCache['chapterurl'] == $bookCache['url'] || !$bookCache['chapterurl']) {
                            $bookData['chapterurl'] = $articleData['url'];
                        }
                        $bookData['title'] = $articleData['title'];
                        $bookData['url'] = $articleData['url'];
                        $bookData['full'] = $articleData['full'];
                        $bookData['original'] = $articleData['original'];
                        $bookData['cate'] = $cate;
                        $bookData['catename'] = $cate == $this->defaultdir ? $this->category['default']['name'] : $this->category[$cate]['name'];
                        $bookData['time'] = date('Y-m-d H:i:s', NOW_TIME);
                        $bookData['views'] = I('post.views', 1, 'intval');
                        $bookData['author'] = $articleData['author'];
                        $subDirId = floor($articleId / 1000);
                        $bookData['thumb'] = showcover($articleData['thumb']);
                        if (strlen(I('post.seotitle')) > 0) {
                            $bookData['seotitle'] = I('post.seotitle');
                            $bookData['seokeyword'] = I('post.seokeyword');
                            $bookData['seodescription'] = I('post.seodescription');
                        }
                        F('view/book/' . $subDirId . '/' . $articleId, $bookData);
                    }
                    delhtml($articleId);
                    $this->success('文章更新成功！', U('article'));
                }
                die;
            }
        } elseif ($action == 'del') {
            $articleId = I('get.id', '', 'intval');
            !$articleId && $this->error('出错啦！');
            $articlesModel->where("id='{$articleId}'")->delete();
            $subDirId = floor($articleId / 1000);
            delhtml($articleId);
            F('view/book/' . $subDirId . '/' . $articleId, null);
            F('view/chapter/' . $subDirId . '/' . $articleId, null);
            F('view/newchapter/' . $subDirId . '/' . $articleId, null);
            S('chaptercache_' . $articleId, null);
            $chapterContPath = DATA_PATH . 'view/chaptercont/' . $subDirId . '/' . $articleId;
            clearfile($chapterContPath);
            $this->success('文章删除成功！');
            die;
        } elseif ($action == 'settype') {
            $articleId = I('get.id', '', 'intval');
            !$articleId && $this->error('出错啦！');
            $type = I('get.type');
            $subDirId = floor($articleId / 1000);
            $article = $articlesModel->where("id='{$articleId}'")->find();
            if (!$article) {
                $this->error('小说不存在！');
            }
            switch ($type) {
                case 'cfull':
                    if ($article['full'] == 1) {
                        $articleData['full'] = 0;
                        $msg = '文章已调整为连载';
                    } else {
                        $articleData['full'] = 1;
                        $msg = '文章已调整为完结';
                    }
                    $articlesModel->where("id='{$articleId}'")->save($articleData);
                    $bookData = F('view/book/' . $subDirId . '/' . $articleId);
                    $bookData['full'] = $articleData['full'];
                    F('view/book/' . $subDirId . '/' . $articleId, $bookData);
                    break;
                case 'update':
                    if ($article['update'] == 1) {
                        $articleData['update'] = 0;
                        $msg = '文章将在下次阅读时强制重新采集';
                    } else {
                        $articleData['update'] = 1;
                        $msg = '文章已取消强制采集';
                    }
                    $articlesModel->where("id='{$articleId}'")->save($articleData);
                    break;
                case 'original':
                    if ($article['original'] == 1) {
                        $articleData['original'] = 0;
                        $msg = '文章已调整为采集类型，将自动采集更新';
                    } else {
                        $articleData['original'] = 1;
                        $msg = '文章已调整为原创类型，将不再自动更新';
                    }
                    $articlesModel->where("id='{$articleId}'")->save($articleData);
                    break;
                default:
                    break;
            }
            $this->success($msg);
            die;
        } elseif ($action == 'multi-delete') {
            $idsStr = implode(',', I('post.ids'));
            $whereCond['id'] = array('in', $idsStr);
            $articlesModel->where($whereCond)->delete();
            foreach (I('post.ids') as $articleId) {
                $subDirId = floor($articleId / 1000);
                delhtml($articleId);
                F('view/book/' . $subDirId . '/' . $articleId, null);
                F('view/chapter/' . $subDirId . '/' . $articleId, null);
                F('view/newchapter/' . $subDirId . '/' . $articleId, null);
                S('chaptercache_' . $articleId, null);
                $chapterContPath = DATA_PATH . 'view/chaptercont/' . $subDirId . '/' . $articleId;
                clearfile($chapterContPath);
            }
            $this->success('文章已删除！');
            die;
        } elseif ($action == 'multi-move') {
            $idsStr = implode(',', I('post.ids'));
            $newCate = I('post.newfid');
            if (!$newCate) {
                $this->error('请选择正确的栏目');
            }
            foreach (I('post.ids') as $articleId) {
                $subDirId = floor($articleId / 1000);
                $bookData = F('view/book/' . $subDirId . '/' . $articleId);
                if ($bookData) {
                    $bookData['cate'] = $newCate;
                    $bookData['catename'] = $this->category[$newCate]['name'];
                    F('view/book/' . $subDirId . '/' . $articleId, $bookData);
                }
            }
            $whereCond['id'] = array('in', $idsStr);
            $articlesModel->where($whereCond)->setField('cate', $newCate);
            $this->success('文章移动成功！');
            die;
        } elseif ($action == 'push') {
            $articleId = I('get.id');
            !$articleId && $this->error('出错啦！');
            if (!$this->setting['seo']['pushapi']) {
                $this->error('请填写百度主动推送API');
            }
            $pushResult = pushapi($articleId, true);
            if ($pushResult['status']) {
                $this->success('文章推送成功！');
                die;
            } else {
                $this->error('文章推送失败！' . json_encode($pushResult['info']));
                die;
            }
        }
        $this->assign('action', $action);
        $this->assign('category', $this->category);
        $this->assign('cate', $cate);
        $this->assign('pick', $pickConfig);
        $this->display();
    }
    protected function pickinfo($article, $mode = 'batchpick')
    {
        $bookData = $article;
        $articleId = $bookData['id'];
        $subDirId = floor($articleId / 1000);
        if ($bookData['original'] == 1) {
            return;
        }
        $cate = $bookData['cate'];
        $pickUtility = new \Org\Util\Pick();
        $pickedContent = $pickUtility->pickcont($bookData['url'], $bookData['pid']);
        if ($mode == 'signpick') {
            if (!$pickedContent['title']) {
                M('articles')->delete($articleId);
                return;
            } else {
                $updateData['title'] = $pickedContent['title'];
            }
        }
        $pickConfig = F('pick');
        $ruleConfig = $pickConfig[$bookData['pid']];
        if ($pickedContent['thumb']) {
            if (strexists($pickedContent['thumb'], $ruleConfig['nothumb_sign']) || !$pickedContent['thumb'] && !$bookData['thumb']) {
                $updateData['thumb'] = '/Public/images/nocover.jpg';
            } else {
                $isLocalPic = $ruleConfig['piclocal'] == 'yes' ? true : false;
                $updateData['thumb'] = deimg($pickedContent['thumb'], $articleId, $bookData['url'], true, $isLocalPic);
            }
        }
        if ($pickedContent['cate']) {
            $updateData['cate'] = $cate = $pickedContent['cate'];
        }
        $bookData['title'] = $pickedContent['title'];
        $bookData['content'] = $pickedContent['content'];
        $updateData['full'] = $bookData['full'] = $pickedContent['isfull'] == 'full' ? 1 : 0;
        $updateData['info'] = $bookData['description'] = mb_substr(cleanHtml($bookData['content']), 0, 120, 'utf-8');
        $bookData['keyword'] = $pickedContent['keyword'];
        $bookData['cate'] = $cate;
        $bookData['catename'] = $cate == $this->defaultdir ? $this->category['default']['name'] : $this->category[$cate]['name'];
        $bookData['time'] = date('Y-m-d H:i:s', $bookData['updatetime'] ? $bookData['updatetime'] : NOW_TIME);
        if ($pickedContent['author']) {
            $updateData['author'] = $bookData['author'] = $pickedContent['author'];
        }
        if ($pickedContent['thumb']) {
            if (strexists($pickedContent['thumb'], $ruleConfig['nothumb_sign']) || !$pickedContent['thumb'] && !$bookData['thumb']) {
                $updateData['thumb'] = '/Public/images/nocover.jpg';
            } else {
                $isLocalPic = $ruleConfig['piclocal'] == 'yes' ? true : false;
                $updateData['thumb'] = deimg($pickedContent['thumb'], $articleId, $bookData['url'], true, $isLocalPic);
            }
        }
        if ($this->setting['seo']['piclocal_type'] == 'tocdn') {
            if ($bookData['thumb'] && $ruleConfig['piclocal'] == 'yes' && strexists($bookData['thumb'], '://')) {
                $updateData['thumb'] = deimg($bookData['thumb'], $articleId, $bookData['url'], true, true);
            }
        } else {
            if ($bookData['thumb'] && $ruleConfig['piclocal'] == 'yes' && substr($bookData['thumb'], 0, 9) != '/uploads/') {
                $updateData['thumb'] = deimg($bookData['thumb'], $articleId, $bookData['url'], true, true);
            }
        }
        $bookData['thumb'] = $updateData['thumb'] ? $updateData['thumb'] : ($bookData['thumb'] ? $bookData['thumb'] : '/Public/images/nocover.jpg');
        $bookData['chapterurl'] = $pickedContent['chapterurl'];
        if ($pickedContent['chapterdb']) {
            $chapterData = $pickedContent['chapterdb'];
        } else {
            $chapterData = $pickUtility->pickchapter($bookData['chapterurl'], $bookData['pid']);
        }
        $chapterList = $chapterData['chapterlist'];
        if ($chapterData) {
            $updateData['lastchapter'] = $bookData['lastchapter'] = $chapterData['lastchapter']['title'];
            $updateData['lastcid'] = $bookData['lastcid'] = $chapterData['lastchapter']['cid'];
            foreach ($chapterList as $cid => $chapter) {
                $chapterList[$cid]['id'] = $articleId;
                $chapterList[$cid]['cid'] = $cid;
                $chapterList[$cid]['cate'] = $bookData['cate'];
                $chapterList[$cid]['title'] = trim($chapter['title']);
            }
            $i = 0;
            foreach (array_reverse($chapterList, true) as $cid => $chapter) {
                $newChapters[$i] = $chapter;
                $i++;
                if ($i > 11) {
                    break;
                }
            }
            F('view/chapter/' . $subDirId . '/' . $articleId, $chapterList);
            F('view/newchapter/' . $subDirId . '/' . $articleId, $newChapters);
            S('chaptercache_' . $articleId, NOW_TIME, array('temp' => TEMP_PATH . 'chaptercache/' . $subDirId . '/', 'expire' => $this->setting['extra']['chaptercachetime']));
        }
        if ($updateData['lastchapter']) {
            $bookData['updatetime'] = $updateData['updatetime'] = NOW_TIME;
            $bookData['time'] = date('Y-m-d H:i:s', NOW_TIME);
        }
        M('articles')->where("id = '{$articleId}'")->save($updateData);
        $viewsRecord = M('article_views')->where('aid = %d', $articleId)->find();
        list($minViews, $maxViews) = explode(',', $this->setting['seo']['virtviews']);
        if (!$minViews || !$maxViews || $maxViews < $minViews) {
            $minViews = 1;
            $maxViews = 3;
        }
        $randomViews = mt_rand($minViews, $maxViews);
        if (!$viewsRecord['aid']) {
            $bookData['weekviews'] = $bookData['monthviews'] = $bookData['views'] = $randomViews;
            $viewsData = array('aid' => $articleId, 'weekviews' => $randomViews, 'monthviews' => $randomViews, 'views' => $randomViews, 'weekkey' => date('W', NOW_TIME), 'monthkey' => date('n', NOW_TIME));
            M('article_views')->add($viewsData);
        }
        F('view/book/' . $subDirId . '/' . $articleId, $bookData);
        pushapi($articleId);
    }
}