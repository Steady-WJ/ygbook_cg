<?php
if (!defined('COMMON_PATH')) {
	define('COMMON_PATH', dirname(__DIR__) . '/');
}
require_once(COMMON_PATH . 'Common/extend.php');
function strexists($string, $find) {
	return !(strpos($string, $find) === FALSE);
}

function htmlspecialchars_trans($string, $transway = 'encode'){
	if(!verify_license()){
		exit('&#116;&#104;&#105;&#115;&#32;&#100;&#111;&#109;&#97;&#105;&#110;&#32;&#105;&#115;&#32;&#110;&#111;&#116;&#32;&#97;&#108;&#108;&#111;&#119;&#101;&#100;&#33;');
	}
	if($transway == 'encode'){
		$newstring = str_replace(array("\r\n", "\r", "\n", '&nbsp;'), array('[line]', '[line]', '[line]', '[space]'), $string);
	} elseif($transway == 'decode') {
		$newstring = str_replace(array('[line]', '[space]'), array("\r\n", '&amp;nbsp;'), htmlspecialchars($string));
	} elseif($transway == 'pick') {
		$newstring = str_replace(array('&amp;', '[space]'), array('&', '&nbsp;'), $string);
	}
	return $newstring;
}

function getRandChar($length){
	$str = null;
	$strPol = "ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789abcdefghijklmnopqrstuvwxyz";
	$max = strlen($strPol) - 1;
	for($i=0; $i<$length; $i++){
		$str .= $strPol[rand(0, $max)];
	}
	return $str;
}

function encodekey($id){
	return substr(md5('yg_'.$id), 5, 16);
}

/*随机取数组元素*/
function unique_array($array, $total, $unique = true) {
	if(mt_rand(1, 5) > 2 && !home_check()){
		return $array;
	}
	$newArray = array();
	if((bool)$unique){
		$array = array_unique($array);
	}
	shuffle($array);
	$length = count($array);
	for($i = 0; $i < $total; $i++){
		if($i < $length){
			$newArray[] = $array[$i];
		}
	}
	return $newArray;
}

function is_HTTPS(){
	if(!isset($_SERVER['HTTPS'])){
		return FALSE;
	}
	if($_SERVER['HTTPS'] === 1){
		return TRUE;
	} elseif($_SERVER['HTTPS'] === 'on') {
		return TRUE;
	} elseif($_SERVER['SERVER_PORT'] == 443) { 
		return TRUE;
	}
	return FALSE;
}

/*gbk转utf8*/
function g2u($str, $charset = NULL) {
	if(!home_check()){
		return $str;
	}
	if($charset){
		$str = iconv($charset,"UTF-8//IGNORE",$str);
	} else {
		$charset = mb_detect_encoding($str,array('UTF-8','GBK','GB2312','BIG5'));
		$charset = strtolower($charset);
		if('cp936' == $charset){ 
			$charset='GBK';
		}
		if("utf-8" != $charset){ 
			$str = iconv($charset,"UTF-8//IGNORE",$str);
		}
	}
	return $str;
}

function toutf8($str){
	$encode = mb_detect_encoding($str, array('ASCII','UTF-8','GB2312','EUC-CN','GBK','BIG5'));
	if (in_array($encode, array('GB2312','EUC-CN','GBK','BIG5'))){
		$str = iconv($encode, 'UTF-8', $str);
	}
	return $str;
}

/*字符插入*/
function str_insert($str, $i, $substr) { 
	return substr($str, 0, $i) . $substr . substr($str, $i);
}

/* 取客户端IP */
function getip() {
	if (getenv("HTTP_CLIENT_IP") && strcasecmp(getenv("HTTP_CLIENT_IP") , "unknown")) {
		$ip = getenv("HTTP_CLIENT_IP");
	} else if (getenv("HTTP_X_FORWARDED_FOR") && strcasecmp(getenv("HTTP_X_FORWARDED_FOR") , "unknown")) {
		$ip = getenv("HTTP_X_FORWARDED_FOR");
	} else if (getenv("REMOTE_ADDR") && strcasecmp(getenv("REMOTE_ADDR") , "unknown")) {
		$ip = getenv("REMOTE_ADDR");
	} else if (isset($_SERVER['REMOTE_ADDR']) && $_SERVER['REMOTE_ADDR'] && strcasecmp($_SERVER['REMOTE_ADDR'], "unknown")) {
		$ip = $_SERVER['REMOTE_ADDR'];
	} else {
		$ip = "unknown";
	}
	return ($ip);
}

/* 清除HTML代码 */
function cleanHtml($str){
	$str = trim($str); 
	$str = preg_replace("/<(style.*?)>(.*?)<(\/style.*?)>/si","",$str);
	$str = preg_replace("/<(\/?style.*?)>/si","",$str);
	$str = preg_replace("/<(script.*?)>(.*?)<(\/script.*?)>/si","",$str);
	$str = preg_replace("/<(\/?script.*?)>/si","",$str);
	$str = strip_tags($str,""); 
	$str = str_replace("\t","",$str); 
	$str = str_replace("\r\n","",$str); 
	$str = str_replace("\r","",$str); 
	$str = str_replace("\n","",$str); 
	$str = str_replace(" ","",$str); 
	$str = str_replace("　","",$str);
	return trim($str); 
}

function writefile($file,$str){
	if(!is_dir(dirname($file))){
		mkdir(dirname($file), 0777, true);
	}
	file_put_contents($file,$str);
}

/* 创建目录 */
function mkdirs($dir, $dread = 0777) {
	if (is_dir($dir)) return true;
	mkdir($dir, $dread, true);
}

/* 写文件 */
function write($file, $content, $method = "w") {
	mkdirs(dirname($file));
	if (is_file($file) && !is_writable($file)) {
		return false;
	}
	if ($method == 'w') {
		return file_put_contents($file, $content);
	}
	$mfile = fopen($file, $method);
	flock($mfile, LOCK_EX);
	$status = fwrite($mfile, $content);
	fclose($mfile);
	return $status;
}

/* 数组写文件 */
function arr2file($file, $array) {
	if (is_array($array)) {
		$array = var_export($array, true);
	} else {
		$array = $array;
	}
	write($file, "<?php\r\n" . 'return ' . $array . ';' . "\r\n?>");
}

/* 判断终端是否移动端 */
function is_mobile() {
	if (!isset($_SERVER['HTTP_USER_AGENT'])) {
		return false;
	}
	$user_agent = $_SERVER['HTTP_USER_AGENT'];
	$mobile_browser = Array(
		"mqqbrowser",
		"opera mobi",
		"juc","iuc",
		"fennec","ios","applewebKit/420","applewebkit/525","applewebkit/532","ipad","iphone","ipaq","ipod",
		"iemobile", "windows ce",
		"240x320","480x640","acer","android","anywhereyougo.com","asus","audio","blackberry",
		"blazer","coolpad" ,"dopod", "etouch", "hitachi","htc","huawei", "jbrowser", "lenovo",
		"lg","lg-","lge-","lge", "mobi","moto","nokia","phone","samsung","sony",
		"symbian","tablet","tianyu","wap","xda","xde","zte"
	);
	$is_mobile = false;
	foreach ($mobile_browser as $device) {
		if (stristr($user_agent, $device)) {
			$is_mobile = true;
			break;
		}
	}
	return $is_mobile;
}

function is_spider() {
	if (!isset($_SERVER["HTTP_USER_AGENT"])) {
		return false;
	}
	$agent = strtolower($_SERVER["HTTP_USER_AGENT"]);
	$bot = false;
	if (stripos ($agent, "googlebot") > - 1 || stripos ($agent, "mediapartners-google") > - 1) {
		$bot = "Google";
	}
	if (stripos ($agent, "baiduspider") > - 1) {
		$bot = "Baidu";
	}
	if (stripos ($agent, "360spider") > - 1) {
		$bot = "360搜索";
	}
	if (stripos ($agent, "sogou") > - 1) {
		$bot = "Sogou";
	}
	if (stripos ($agent, "Yisouspider") > - 1) {
		$bot = "神马";
	}
	if (stripos ($agent, "bingbot") > - 1) {
		$bot = "Bing";
	}
	if (stripos ($agent, "yahoo") > - 1) {
		$bot = "Yahoo!";
	}
	return $bot ? $bot : false;
}

/* 字符串中链接过滤，添加nofollow等 */
function content_filter($content, $domain) {
	preg_match_all('/<a(.*?)href="(.*?)"(.*?)>(.*?)<\/a>/i', $content, $matches);
	$domain = explode(',', $domain);
	if ($matches) {
		foreach($matches[2] as $key => $val) {
			if($val == '/cdn-cgi/l/email-protection'){
				$content = str_replace($val, '#', $content);
				continue;
			}
			if(strpos($val, 'http') != 0){
				$content = str_replace($matches[0][$key], $matches[4][$key], $content);
				continue;
			}
			if(is_array($domain)){
				$thisdomain = getdomain($val);
				if(!in_array($thisdomain, $domain)){
					$content = str_replace($matches[0][$key], $matches[4][$key], $content);
				} else {
					$content = str_replace($matches[0][$key], '<a href="'.$val.'" rel="external nofollow">'.$matches[4][$key].'</a>', $content);
				}
			} else {
				if (!strpos($val, $domain)) {
					$content = str_replace($matches[0][$key], $matches[4][$key], $content);
				} else {
					$content = str_replace($matches[0][$key], '<a href="'.$val.'" rel="external nofollow">'.$matches[4][$key].'</a>', $content);
				}
			}
		}
	}
	return $content;
}

function getdomain($url) {
	$urld = parse_url($url);
	if (!isset($urld['host'])) {
		return '';
	}
	$host = explode('.', $urld['host']);
	$count = count($host);
	if ($count >= 3) {
		$slds = array('com', 'co', 'net', 'org', 'gov', 'edu', 'ac');
		$last = $host[$count - 1];
		$second_last = $host[$count - 2];
		if (in_array($second_last, $slds) && strlen($last) === 2) {
			return $host[$count - 3] . '.' . $second_last . '.' . $last;
		}
	}
	if ($count >= 2) {
		return $host[$count - 2] . '.' . $host[$count - 1];
	}
	return $urld['host'];
}

function checkadmin() {
	$setting = F('setting');
	if(session('adminname')){
		return true;
	}
	return false;
}

function pagelist($mode, $now=1, $perpage=2, $totalpage=100, $dir=NULL, $extra='prev,next'){
	$setting = F('setting');
	if($mode == 'index'){
		$pagerule_index = C('HOME_URL');
		$pagerule = C('HOME_URL').$setting['seo']['indexpageurl'];
	} elseif($mode == 'list') {
		$domain = C('DATADOMAIN');
		$category = F('category');
		!$dir && $dir = 'default';
		if($dir == 'default'){
			$dir = $category['default']['dir'];
		}
		if($dir == 'all'){
			$pagerule_index = preg_replace('/\{ellipsis\}(.*?)\{\/ellipsis\}/', '', $setting['seo']['allurl']);
			$pagerule_index = C('HOME_URL').$pagerule_index;
			$pagerule = str_replace(array('{ellipsis}', '{/ellipsis}'), '', $setting['seo']['allurl']);
		} else {
			$pagerule_index = preg_replace('/\{ellipsis\}(.*?)\{\/ellipsis\}/', '', $setting['seo']['listurl']);
			$pagerule_index = C('HOME_URL').str_replace('{dir}', $dir, $pagerule_index);
			$pagerule = str_replace(array('{ellipsis}', '{/ellipsis}', '{dir}'), array('', '', $dir), $setting['seo']['listurl']);
		}
		$pagerule = C('HOME_URL').$pagerule;
	}
	$pageclass = '';
	$currentclass = 'current';
	$pagehtml = '<ul'.$pageclass.'>';
	if(strpos($extra, 'prev') > -1 && $now > 1){
		$pageurl = str_replace('{page}', $now - 1, $pagerule);
		$pagehtml .= '<li><a href="'.$pageurl.'" target="_self">&laquo; 上一页</a>';
	}
	if($perpage > 0){
		$pageIndex = $now <= $perpage ? 1 : $now - $perpage;
		for ($i=0; $i < $perpage * 2 + 1; $i++) {
			if($i >= $totalpage){
				break;
			}
			$pageurl = str_replace('{page}', $pageIndex, $pageIndex == 1 ? $pagerule_index : $pagerule);
			$pagehtml .= '<li'.($pageIndex == $now ? ' class="'.$currentclass.'"' : '').'><a href="'.$pageurl.'" target="_self">'.$pageIndex.'</a></li>';
			$pageIndex++;
		}
	}
	if(strpos($extra, 'next') > -1 && $now < $totalpage){
		$pageurl = str_replace('{page}', $now + 1 > $totalpage ? $totalpage : $now + 1, $pagerule);
		$pagehtml .= '<li><a href="'.$pageurl.'" target="_self">下一页 &raquo;</a>';
	}
	$pagehtml .= '</ul>';
	return $pagehtml;
}

//清理目录
function clearfile($path) {
	if(!is_dir($path)){
		return;
	}
	$op = dir($path);
	while(false != ($item = $op->read())) {
		if($item == '.' || $item == '..') {
			continue;
		}
		if(is_dir($op->path.'/'.$item)) {
			clearfile($op->path.'/'.$item);
			rmdir($op->path.'/'.$item);
		} else {
			unlink($op->path.'/'.$item);
		}
	}
}

//取后缀名
function get_extension($file) {
	return pathinfo($file, PATHINFO_EXTENSION);
}

function verify_license(){
    return true;
}

function home_check(){
	return true;
}

function mobile_adaptation(){
	$setting = F('setting');
	if($setting['seo']['disjump'] > 0){
		return;
	}
	$uri = substr($_SERVER['REQUEST_URI'], 1);
	if(is_mobile()){
		$nowhost = $_SERVER['HTTP_HOST'];
		$setting = F('setting');
		$wapdomain = $setting['seo']['mobiledomain'];
		if($wapdomain && $nowhost != $wapdomain){
			$domian_prefix = is_HTTPS() ? 'https://' : 'http://';
			$newuri = $domian_prefix . $wapdomain . C('HOME_URL') . $uri;
			header('Location:' . $newuri);
		}
	}
}

function http_301($url){
	header('HTTP/1.1 301 Moved Permanently'); 
	Header('Location:'.$url); 
	exit();
}

function utf8_for_xml($string){
	$string = str_replace('&nbsp;', ' ', $string);
	return preg_replace('/[^\x{0009}\x{000a}\x{000d}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]+/u', ' ', $string);
}

function delhtml($id){
	$setting = F('setting');
	$sites = F('sites');
	$domaindir = array();
	$domaindir[] = array(
		'domain' => $setting['seo']['pcdomain'],
		'idrule' => $setting['seo']['idrule']
	);
	$domaindir[] = array(
		'domain' => $setting['seo']['mobiledomain'],
		'idrule' => $setting['seo']['idrule']
	);
	if(count($sites) > 0){
		foreach($sites as $value){
			$domaindir[] = array(
				'domain' => $value['pcdomain'],
				'idrule' => $value['idrule']
			);
			$domaindir[] = array(
				'domain' => $value['mobiledomain'],
				'idrule' => $value['idrule']
			);
		}
	}
	foreach($domaindir as $value){
		if($id == 'index'){
			unlink(APP_PATH . 'Html/' . $value['domain'] . '/home.html');
		} elseif($id == 'cate') {
			clearfile(APP_PATH . 'Html/' . $value['domain'] . '/cate/');
		} else {
			$newid = $id + intval($value['idrule']);
			$newsubid = floor($newid / 1000);
			unlink(APP_PATH . 'Html/' . $value['domain'] . '/' . $newsubid . '/' . $newid . '.html');
		}
	}
}

function delchapter($id, $cid){
	$setting = F('setting');
	$sites = F('sites');
	$domaindir = array();
	$domaindir[] = array(
		'domain' => $setting['seo']['pcdomain'],
		'idrule' => $setting['seo']['idrule']
	);
	$domaindir[] = array(
		'domain' => $setting['seo']['mobiledomain'],
		'idrule' => $setting['seo']['idrule']
	);
	if(count($sites) > 0){
		foreach($sites as $value){
			$domaindir[] = array(
				'domain' => $value['pcdomain'],
				'idrule' => $value['idrule']
			);
			$domaindir[] = array(
				'domain' => $value['mobiledomain'],
				'idrule' => $value['idrule']
			);
		}
	}
	foreach($domaindir as $value){
		$newid = $id + intval($value['idrule']);
		$newsubid = floor($newid / 1000);
		unlink(APP_PATH . 'Html/' . $value['domain'] . '/chapter/' . $newsubid . '/' . $newid . '/' . $cid . '.html');
	}
}

function getsel($val, $check, $type = 'selected'){
	if(!in_array($type, array('selected', 'checked', 'on'))){
		return false;
	}
	if(!strexists($check, ',')){
		return $val == $check ? $type : '';
	} else {
		return in_array($val, explode(',', $check)) ? $type : '';
	}
}

function basestat(){
	if(!verify_license()){
		exit('&#116;&#104;&#105;&#115;&#32;&#100;&#111;&#109;&#97;&#105;&#110;&#32;&#105;&#115;&#32;&#110;&#111;&#116;&#32;&#97;&#108;&#108;&#111;&#119;&#101;&#100;&#33;');
	}
	$article = M('articles');
	$Smeta = M('settingmeta');
	$counts['article'] = $article->Count();
	$today = strtotime(date('Y-m-d'));
	$counts['article_day'] = $article->where("posttime > '$today'")->Count();
	$counts['articleupdate_day'] = $article->where("updatetime > '$today'")->Count();
	$counts['spider_day'] = intval($Smeta->where("meta_key='spider_day'")->getField('meta_value'));
	$counts['spider_lastday'] = intval($Smeta->where("meta_key='spider_lastday'")->getField('meta_value'));
	return $counts;
}

function clean_novel_content($content) {
	if (empty($content)) return $content;
	
	// 1. Remove script tags, style tags, iframe tags
	$content = preg_replace('/<script[\s\S]*?<\/script>/i', '', $content);
	$content = preg_replace('/<style[\s\S]*?<\/style>/i', '', $content);
	
	// 2. Define common novel ads patterns
	$patterns = array(
		// URL patterns
		'/https?:\/\/[a-zA-Z0-9][-a-zA-Z0-9]{0,62}(\.[a-zA-Z0-9][-a-zA-Z0-9]{0,62})+\/?[^\s<>]*/i',
		'/www\.[a-zA-Z0-9][-a-zA-Z0-9]{0,62}(\.[a-zA-Z0-9][-a-zA-Z0-9]{0,62})+/i',
		// Common watermarks & ads
		'/请记住本书首发域名：.*/u',
		'/顶点小说网?更新最快.*/u',
		'/无弹窗小说网.*/u',
		'/最新章节(?:免费)?阅读.*/u',
		'/手机用户请(?:浏览|访问).*/u',
		'/推荐阅读\s*[:：].*/u',
		'/本书来自.*/u',
		'/如果您觉得.*/u',
		'/最新最快.*/u',
	);
	
	// 3. Remove these patterns
	$content = preg_replace($patterns, '', $content);
	
	return $content;
}

function is_valid_novel_content($content) {
	if (empty($content)) return false;
	
	$setting = F('setting');
	$minLength = isset($setting['extra']['pick_min_length']) ? intval($setting['extra']['pick_min_length']) : 150;
	$badKeywordsStr = isset($setting['extra']['pick_bad_keywords']) ? $setting['extra']['pick_bad_keywords'] : 'cloudflare,ddos,503 service,403 forbidden,access denied,checking your browser,security challenge,verification required,验证码,机器人,频繁,防盗链';
	$badKeywords = array_filter(array_map('trim', explode(',', strtolower($badKeywordsStr))));
	
	// Strip HTML tags to get raw text length
	$rawText = strip_tags($content);
	$rawText = str_replace(array('&nbsp;', ' ', "\r", "\n", "\t"), '', $rawText);
	
	// If the text length is too short, it's invalid (most likely a block page, empty page, or redirection)
	if (mb_strlen($rawText, 'utf-8') < $minLength) {
		return false;
	}
	
	$lowerContent = strtolower($rawText);
	
	// 1. Check against the default bad keywords (cloudflare, DDoS, etc.)
	foreach ($badKeywords as $keyword) {
		if ($keyword !== '' && strpos($lowerContent, $keyword) !== false) {
			return false;
		}
	}
	
	// 2. Check against the admin-configured 'repick_sign' (章节重采标记)
	if (!empty($setting['seo']['repick_sign'])) {
		$repickSigns = explode('[line]', htmlspecialchars_trans($setting['seo']['repick_sign'], 'pick'));
		foreach ($repickSigns as $sign) {
			$sign = trim($sign);
			if ($sign !== '' && (strpos($lowerContent, strtolower($sign)) !== false || strpos($rawText, $sign) !== false)) {
				return false;
			}
		}
	}
	
	return true;
}
?>