<?php
namespace Org\Util;
use QL\QueryList;
class Pick {
	public $setting;
	public $category;
	public $pick;
	public $pickcache;
	public $defaultdir;
	public function __construct() {
		$this->setting=F('setting');
		$this->category=F('category');
		$this->pick=F('pick');
		$this->pickcache=F('pickcache');
		$this->defaultdir=$this->category['default']['dir'];
		$v_1=S('pick_process');
		if(!$v_1) {
			S('pick_process',NOW_TIME);
		}
		elseif(NOW_TIME-$v_1<0x0a) {
			return null;
			die;
		}
		elseif(NOW_TIME-$v_1>=0x0a) {
			S('pick_process',null);
		}
	}
	public function picklist($v_2=null,$v_3=null) {
		$v_4=M('articles');
		if($v_3=='admin') {
			$v_5=!0;
		}
		if(!$v_2|| $v_2=='index') {
			foreach($this->pick as $v_6=>$v_7) {
				if($v_7['open']=='yes' && $v_7['list_url']) {
					$v_8[]=$v_7;
				}
			}
			$v_9=unique_array($v_8,0x001,!1);
			$v_9=$v_9[0];
			$v_10=$v_9['name'];
		}
		else {
			if($v_3=='admin' || $v_3=='test') {
				$v_10=$v_2;
				$v_9=$this->pick[$v_10];
				$v_3=='admin' && $v_3=null;
			}
			else {
				foreach($this->pick as $v_6=>$v_7) {
					if($v_7['open']=='yes' && $v_7['cate']==$v_2) {
						$v_8[]=$v_7;
					}
				}
				$v_9=unique_array($v_8,0x001,!1);
				$v_9=$v_9[0];
				$v_10=$v_9['name'];
			}
		}
		if(!$v_10|| $v_10['open']=='no') {
			return;
		}
		if($v_9['cate']=='multicate') {
			$v_11=mt_rand(0x001,count($v_9['list_cate']));
			foreach($v_9['list_cate'] as $v_6=>$v_7) {
				$v_12++;
				if($v_12==$v_11) {
					$v_13=$v_7['cate'];
					$v_14=$v_7['ocate'];
				}
			}
			$v_15=intval($v_9['list_maxpage'][$v_14]);
		}
		elseif($v_9['cate']=='singlelist') {
			$v_14='default';
		}
		$v_16=$v_14?'nowpage_'.$v_14:'nowpage';
		$v_17=explode('|',$v_9['list_page']);
		if($v_3=='initialize') {
			$this->pickcache[$v_10][$v_16]=null;
		}
		if(!$v_9['list_url_extra']&& !$this->pickcache[$v_10][$v_16]) {
			$this->pickcache[$v_10][$v_16]=$v_17[0]-$v_17[0x001];
		}
		if(is_numeric($this->pickcache[$v_10][$v_16])) {
			$v_18=intval($this->pickcache[$v_10][$v_16])+$v_17[0x001];
			$v_19=$v_17[0x0002]>$v_17[0]?$v_17[0]:$v_17[0x0002];
			$v_20=$v_15?$v_15:($v_17[0x0002]>$v_17[0]?$v_17[0x0002]:$v_17[0]);
			$v_18=($v_18<$v_19|| $v_18>$v_20)?$v_19:$v_18;
			$v_21=str_replace('[page]',$v_18,$v_9['list_url']);
		}
		else {
			$v_22=explode('[line]',$v_9['list_url_extra']);
			if($this->pickcache[$v_10][$v_16]) {
				$v_23=count($v_22);
				if(strpos($this->pickcache[$v_10][$v_16],'extra')) {
					list($v_24,$v_25)=explode('_',$this->pickcache[$v_10][$v_16]);
				}
				if($v_25>=$v_23+0x001) {
					$v_18='extra_'.(intval($v_25)+0x001);
					$v_21=$v_22[intval($v_25)+0x001];
				}
				else {
					$v_18=$v_17[0];
					$v_21=str_replace('[page]',$v_18,$v_9['list_url']);
				}
			}
			else {
				$v_18='extra_0';
				$v_21=$v_22[0];
			}
		}
		$v_21=$v_13?str_replace('[cate]',$v_13,$v_21):$v_21;
		$v_21=htmlspecialchars_trans($v_21,'pick');
		if($v_9['urlreplace']) {
			$v_26=explode('[line]',$v_9['urlreplace']);
			foreach($v_26 as $v_6=>$v_7) {
				$v_27=explode('###',$v_7);
				if($v_27[0]&& $v_27[0x001]) {
					$v_21=str_replace($v_27[0],$v_27[0x001],$v_21);
				}
			}
		}
		if($v_9['breakpick']=='yes') {
			$v_28=$v_9['proxy']=='yes' ?$this->setting['extra']['pick_proxy']:null;
			$v_29=new \Org\Util\Caiji($v_28);
			$v_30=$v_29->get_url($v_21,!0);
		}
		else {
			$v_30=QueryList:: {
				'Query'
			}
			($v_21,array());
			$v_30=$v_30->html;
		}
		if(strtoupper($v_9['charset'])!='UTF-8') {
			$v_30=g2u($v_30);
			$v_30=preg_replace('/<meta([^<>]*)charset=[^\\w]?([-\\w]+)([^<>]*)>/','<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />',$v_30);
			$v_30=str_replace(array('gbk','gb2312','GBK','GB2312'),'utf-8',$v_30);
		}
		if($v_9['list_selector_prefilter']) {
			$v_31=explode('[line]',htmlspecialchars_trans($v_9['list_selector_prefilter'],'pick'));
			foreach($v_31 as $v_32=>$v_33) {
				preg_match('#^\\{filter\\s+replace\\s*=\\s*\'([^\']*)\'\\s*\\}(.*)\\{/filter\\}#',$v_33,$v_34);
				if(isset($v_34[0x0002])&& !empty($v_34[0x0002])) {
					$v_34[0x0002]=str_replace('~','\\~',$v_34[0x0002]);
					$v_34[0x0002]=str_replace('"','\\"',$v_34[0x0002]);
					$v_30=preg_replace('~' .$v_34[0x0002].'~iUs',$v_34[0x001],$v_30);
				}
				else {
					$v_30=str_replace($v_33,'',$v_30);
				}
			}
		}
		$v_35=array('title' =>array($v_9['list_title_selector'],'text'),'url' =>array($v_9['list_selector'],'href'));
		if($v_9['list_thumb_selector']) {
			$v_36=explode('|',$v_9['list_thumb_selector']);
			$v_35['thumb']=array($v_36[0],$v_36[0x001]);
		}
		if($v_9['list_author_selector']) {
			$v_37=explode('|',$v_9['list_author_selector']);
			!$v_37[0x001]&& $v_37[0x001]='text';
			$v_35['author']=array($v_37[0],$v_37[0x001]);
		}
		$v_38=QueryList:: {
			'Query'
		}
		($v_30,$v_35);
		if(!$v_38->data) {
			$v_38=QueryList:: {
				'Query'
			}
			($v_30,$v_35,'','UTF-8','UTF-8',!0);
		}
		$v_38=array_reverse($v_38->data);
		$v_39=$v_14?$v_14:$v_9['cate'];
		$v_40=$this->category[$v_39]['dir'];
		if($v_3!='test') {
			if($this->setting['seo']['blackbooklist']) {
				$v_41=explode('|',$this->setting['seo']['blackbooklist']);
			}
			$v_42=new \Org\Util\PinYin;
			foreach($v_38 as $v_6=>$v_7) {
				if(!$v_7['title']|| !$v_7['url']) {
					break;
				}
				if(count($v_41)>0) {
					foreach($v_41 as $v_43) {
						if(strexists($v_7['title'],$v_43)) {
							break;
						}
					}
				}
				$v_44['url']=(substr($v_7['url'],0,0x000004)!='http')?fillurl($v_21,$v_7['url']):$v_7['url'];
				$v_44['title']=$v_7['title'];
				$v_44['updatetime']=$v_44['posttime']=NOW_TIME+mt_rand(-0x03e8,0x03e8);
				$v_44['cate']=$v_40?$v_40:$this->defaultdir;
				$v_44['pid']=$v_10;
				if($v_7['thumb']) {
					if(strexists($v_7['thumb'],$v_9['nothumb_sign'])) {
						$v_44['thumb']='/Public/images/nocover.jpg';
					}
					else {
						$v_44['thumb']=deimg($v_7['thumb'],mt_rand(0x001,0x00000270f),$v_44['url'],!0,!1);
					}
				}
				if($v_7['author']) {
					$v_44['author']=$v_7['author'];
				}
				$v_45=$v_4->where("title = '$v_44[title]'")->find();
				if(!$v_45['id']) {
					$v_46=$v_4->where("pinyin = '$v_44[pinyin]'")->find();
					if($v_46['id']) {
						$v_44['pinyin'].= '_'.mt_rand(0x03e8,0x00000270f);
					}
					$v_47[]=$v_44;
				}
				else {
					$v_48=M('article_pickers')->where('aid=\'%d\' and pid=\'%s\'',$v_45['id'],$v_10)->Count();
					if($v_48<0x001) {
						$v_49[]=array('aid' =>$v_45['id'],'pid' =>$v_10,'url' =>$v_44['url'],'updatetime' =>NOW_TIME);
					}
				}
				unset($v_44);
				unset($v_48);
			}
			if(count($v_47)>0) {
				$v_4->addAll($v_47);
			}
			if(count($v_49)>0) {
				M('article_pickers')->addAll($v_49);
			}
			S('pick_process',null);
			if($v_3!='initialize') {
				$this->pickcache[$v_10][$v_16]=$v_18;
				F('pickcache',$this->pickcache);
				if($v_5) {
					return $v_18;
				}
			}
		}
		else {
			foreach($v_38 as $v_6=>$v_7) {
				$v_50[$v_6]['url']=(substr($v_7['url'],0,0x000004)!='http')?fillurl($v_21,$v_7['url']):$v_7['url'];
				$v_50[$v_6]['title']=$v_7['title'];
				$v_50[$v_6]['thumb']=$v_7['thumb'];
				$v_50[$v_6]['author']=$v_7['author'];
			}
			$v_50['listurl']=$v_21;
			$v_50['htmlcode']=str_replace('textarea','text',$v_30);
			S('pick_process',null);
			return $v_50;
		}
	}
	public function pickcont($v_51,$v_52) {
		if(!$v_51|| !$v_52) {
			return;
		}
		$v_53=$this->pick[$v_52];
		if(!$v_53['view_selector']) {
			return;
		}
		$v_54=explode('|',$v_53['view_selector']);
		for($v_55=0;
		$v_55<count($v_54);
		$v_55++) {
			$v_55>=0x001&& $v_56.=($v_55==0x001?'' :' ').'-'.$v_54[$v_55];
		}
		$v_57=count($v_54)>0x001?$v_54[0]:$v_53['view_selector'];
		$v_58=(count($v_54)>0x001&& in_array($v_54[0x001],array('html','text','content')))?$v_54[0x001]:'html';
		if(strexists($v_53['viewtitle_selector'],'|')) {
			$v_59=explode('|',$v_53['viewtitle_selector']);
			$v_60=$v_59[0x001];
		}
		else {
			$v_59[0]=$v_53['viewtitle_selector'];
			$v_60='text';
		}
		$v_61=array('title' =>array($v_59[0],$v_60),'content' =>array($v_57,$v_58,$v_56));
		if($v_53['viewauthor_selector']) {
			if(strexists($v_53['viewauthor_selector'],'|')) {
				list($v_62,$v_63)=explode('|',$v_53['viewauthor_selector']);
				$v_61['author']=array($v_62,$v_63);
			}
			else {
				$v_61['author']=array($v_53['viewauthor_selector'],'text');
			}
		}
		if($v_53['viewcate_selector']) {
			if(strexists($v_53['viewcate_selector'],'|')) {
				list($v_64,$v_65)=explode('|',$v_53['viewcate_selector']);
				$v_61['catesign']=array($v_64,$v_65);
			}
			else {
				$v_61['catesign']=array($v_53['viewcate_selector'],'text');
			}
		}
		if($v_53['viewthumb_selector']) {
			if(strexists($v_53['viewthumb_selector'],'|')) {
				list($v_66,$v_67)=explode('|',$v_53['viewthumb_selector']);
				$v_61['thumb']=array($v_66,$v_67);
			}
			else {
				$v_61['thumb']=array($v_53['viewthumb_selector'],'src');
			}
		}
		if(strexists($v_53['viewchapter_selector'],'|')) {
			list($v_68,$v_69)=explode('|',$v_53['viewchapter_selector']);
			$v_61['chapterurl']=array($v_68,$v_69);
		}
		else {
			$v_61['chapterurl']=array($v_53['viewchapter_selector'],'href');
		}
		if(strpos($v_53['view_selector'],'+')) {
			$v_70=explode('*',$v_53['view_selector']);
			$v_71=count($v_70);
			for($v_55=0;
			$v_55<$v_71;
			$v_55++) {
				$v_61['content_'.$v_55]=array($v_70[$v_55],$v_58);
			}
		}
		else {
			$v_61['content']=array($v_57,$v_58,$v_56);
		}
		if($v_53['urlreplace']) {
			$v_72=explode('[line]',$v_53['urlreplace']);
			foreach($v_72 as $v_73=>$v_74) {
				$v_75=explode('###',$v_74);
				if($v_75[0]&& $v_75[0x001]) {
					$v_51=str_replace($v_75[0],$v_75[0x001],$v_51);
				}
			}
		}
		if($v_53['breakpick']=='yes') {
			$v_76=$v_53['proxy']=='yes' ?$this->setting['extra']['pick_proxy']:null;
			$v_77=new \Org\Util\Caiji($v_76);
			$v_78=$v_77->get_url($v_51,!0);
		}
		else {
			$v_78=QueryList:: {
				'Query'
			}
			($v_51,array());
			$v_78=$v_78->html;
		}
		if(strtoupper($v_53['charset'])!='UTF-8') {
			$v_78=g2u($v_78);
			$v_78=preg_replace('/<meta([^<>]*)charset=[^\\w]?([-\\w]+)([^<>]*)>/','<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />',$v_78);
			$v_78=str_replace(array('gbk','gb2312','GBK','GB2312'),'utf-8',$v_78);
		}
		if($v_53['view_selector_prefilter']) {
			$v_79=explode('[line]',htmlspecialchars_trans($v_53['view_selector_prefilter'],'pick'));
			foreach($v_79 as $v_80=>$v_81) {
				preg_match('#^\\{filter\\s+replace\\s*=\\s*\'([^\']*)\'\\s*\\}(.*)\\{/filter\\}#',$v_81,$v_82);
				if(isset($v_82[0x0002])&& !empty($v_82[0x0002])) {
					$v_82[0x0002]=str_replace('~','\\~',$v_82[0x0002]);
					$v_82[0x0002]=str_replace('"','\\"',$v_82[0x0002]);
					$v_78=preg_replace('~' .$v_82[0x0002].'~iUs',$v_82[0x001],$v_78);
				}
				else {
					$v_78=str_replace($v_81,'',$v_78);
				}
			}
		}
		$v_83=QueryList:: {
			'Query'
		}
		($v_78,$v_61);
		if(!$v_83->data) {
			$v_83=QueryList:: {
				'Query'
			}
			($v_78,$v_61,'','UTF-8','UTF-8',!0);
		}
		$v_84=$v_83->data[0];
		if($v_71>0) {
			for($v_55=0;
			$v_55<$v_71;
			$v_55++) {
				list($v_85)=explode(' ',$v_70[$v_55]);
				$v_86=str_replace(array('.','#'),array('<div class="','<div id="'),$v_85).'">';
				$v_86=str_replace(array('class="','id="'),array('class="am-cf ','class="am-cf" id="'),$v_86);
				$v_84['content'].= $v_86.$v_84['content_'.$v_55].'</div>';
			}
		}
		if(!$v_53['viewchapter_selector']) {
			$v_84['chapterdb']=$this->pickchapter($v_51,$v_52,$v_83->html);
		}
		if($v_53['isfull_sign']) {
			if(strexists($v_78,$v_53['isfull_sign'])) {
				$v_84['isfull']='full';
			}
		}
		$v_84['content']=content_filter($v_84['content'],$this->setting['extra']['wlist_domain']);
		$v_84['url']=$v_51;
		$v_84['chapterurl']=$v_53['viewchapter_selector']?fillurl($v_51,$v_84['chapterurl']):$v_51;
		$v_84['author']=mb_substr(cleanHtml($v_84['author']),0,0x0a,'utf-8');
		if($v_84['catesign']) {
			foreach($v_53['list_cate'] as $v_73=>$v_74) {
				if($v_84['catesign']==$v_74['cate']) {
					$v_84['cate']=$v_74['ocate']=='default' ?$this->defaultdir :$v_74['ocate'];
					break;
				}
			}
		}
		$v_84['htmlcode']=str_replace('textarea','text',$v_78);
		S('pick_process',null);
		return $v_84;
	}
	public function pickchapter($v_87,$v_88,$v_89=NULL) {
		if(!$v_87|| !$v_88) {
			return;
		}
		$v_90=$this->pick[$v_88];
		if($v_90['urlreplace']) {
			$v_91=explode('[line]',$v_90['urlreplace']);
			foreach($v_91 as $v_92=>$v_93) {
				$v_94=explode('###',$v_93);
				if($v_94[0]&& $v_94[0x001]) {
					$v_87=str_replace($v_94[0],$v_94[0x001],$v_87);
				}
			}
		}
		if($v_89) {
			$v_95=$v_89;
		}
		else {
			if($v_90['breakpick']=='yes') {
				$v_96=$v_90['proxy']=='yes' ?$this->setting['extra']['pick_proxy']:null;
				$v_97=new \Org\Util\Caiji($v_96);
				$v_95=$v_97->get_url($v_87,!0);
			}
			else {
				$v_95=QueryList:: {
					'Query'
				}
				($v_87,array());
				$v_95=$v_95->html;
			}
		}
		if(strtoupper($v_90['charset'])!='UTF-8' && !$v_89) {
			$v_95=g2u($v_95);
			$v_95=preg_replace('/<meta([^<>]*)charset=[^\\w]?([-\\w]+)([^<>]*)>/','<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />',$v_95);
			$v_95=str_replace(array('gbk','gb2312','GBK','GB2312'),'utf-8',$v_95);
		}
		if($v_90['chapter_selector_prefilter']) {
			$v_98=explode('[line]',htmlspecialchars_trans($v_90['chapter_selector_prefilter'],'pick'));
			foreach($v_98 as $v_99=>$v_100) {
				preg_match('#^\\{filter\\s+replace\\s*=\\s*\'([^\']*)\'\\s*\\}(.*)\\{/filter\\}#',$v_100,$v_101);
				if(isset($v_101[0x0002])&& !empty($v_101[0x0002])) {
					$v_101[0x0002]=str_replace('~','\\~',$v_101[0x0002]);
					$v_101[0x0002]=str_replace('"','\\"',$v_101[0x0002]);
					$v_95=preg_replace('~' .$v_101[0x0002].'~iUs',$v_101[0x001],$v_95);
				}
				else {
					$v_95=str_replace($v_100,'',$v_95);
				}
			}
		}
		if($v_90['chapterarea_selector']) {
			$v_102=QueryList:: {
				'Query'
			}
			($v_95,array('areahtml' =>array($v_90['chapterarea_selector'],'html')));
			$v_95=$v_102->data[0]['areahtml'];
		}
		preg_match_all('/link|title|string/',$v_90['chapter_regx'],$v_103);
		foreach($v_103[0] as $v_92=>$v_93) {
			if($v_93=='link') {
				$v_104=$v_92+0x001;
			}
			elseif($v_93=='title') {
				$v_105=$v_92+0x001;
			}
		}
		$v_106=str_replace(array('[link]','[title]','[string]','?','/','|','+','-','.','[',']','XXXX','CCCC'),array('XXXX','XXXX','CCCC','\\?','\\/','\\|','\\+','\\-','\\.','\\[','\\]','([\\w\\W]*?)','(.*?)'),addslashes($v_90['chapter_regx']));
		preg_match_all('/'.$v_106.'/s',$v_95,$v_107);
		for($v_108=0;
		$v_108<count($v_107[$v_104]);
		$v_108++) {
			$v_109[]=array('link' =>$v_107[$v_104][$v_108],'title' =>$v_107[$v_105][$v_108]);
		}
		$v_110=count($v_109)>0?count($v_109)-0x001:0;
		if($v_90['chapter_order']=='no') {
			$v_111['lastchapter']=$v_109[0];
			$v_111['chapterlist']=array_reverse($v_109);
		}
		else {
			$v_111['chapterlist']=$v_109;
			$v_111['lastchapter']=$v_111['chapterlist'][$v_110];
		}
		if(intval($v_90['chapter_ordernum'])>0) {
			$v_108=0;
			foreach($v_111['chapterlist'] as $v_92=>$v_93) {
				$v_108++;
				if($v_108<=intval($v_90['chapter_ordernum'])&& $v_93['title']!='[seperator]') {
					$v_112[]=$v_93;
				}
				if($v_108==intval($v_90['chapter_ordernum'])|| $v_93['title']=='[seperator]') {
					$v_112=array_reverse($v_112);
					foreach($v_112 as $v_92=>$v_93) {
						$v_113[]=$v_93;
					}
					unset($v_112);
					$v_108=0;
				}
			}
			$v_111['chapterlist']=$v_113;
			$v_110=count($v_113)>0?count($v_113)-0x001:0;
			$v_111['lastchapter']=$v_111['chapterlist'][$v_110];
		}
		$v_111['lastchapter']['cid']=$v_110;
		S('pick_process',null);
		return $v_111;
	}
	public function pickchaptercont($v_114,$v_115) {
		if(!$v_114|| !$v_115) {
			return;
		}
		$v_116=$this->pick[$v_115];
		if(!$v_116['chaptercont_selector']) {
			return;
		}
		$v_117=array('content' =>array($v_116['chaptercont_selector'],'html','-script -a'));
		if($v_116['chaptercont_par']) {
			list($v_118,$v_119)=explode('|',$v_116['chaptercont_par']);
			$v_117['chaptercont_par']=array($v_118,$v_119);
		}
		if($v_116['urlreplace']) {
			$v_120=explode('[line]',$v_116['urlreplace']);
			foreach($v_120 as $v_121=>$v_122) {
				$v_123=explode('###',$v_122);
				if($v_123[0]&& $v_123[0x001]) {
					$v_114=str_replace($v_123[0],$v_123[0x001],$v_114);
				}
			}
		}
		if($v_116['breakpick']=='yes') {
			$v_124=$v_116['proxy']=='yes' ?$this->setting['extra']['pick_proxy']:null;
			$v_125=new \Org\Util\Caiji($v_124);
			$v_126=$v_125->get_url($v_114,!0);
		}
		else {
			$v_126=QueryList:: {
				'Query'
			}
			($v_114,array());
			$v_126=$v_126->html;
		}
		if(strtoupper($v_116['charset'])!='UTF-8') {
			$v_126=g2u($v_126);
			$v_126=preg_replace('/<meta([^<>]*)charset=[^\\w]?([-\\w]+)([^<>]*)>/','<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />',$v_126);
			$v_126=str_replace(array('gbk','gb2312','GBK','GB2312'),'utf-8',$v_126);
		}
		if($v_116['chaptercont_pagesign']&& $v_116['chaptercont_page']) {
			if(strexists($v_126,$v_116['chaptercont_pagesign'])) {
				$v_117['nextpage']=array($v_116['chaptercont_page'],'href');
			}
		}
		if($v_116['chaptercont_prefilter']) {
			$v_127=explode('[line]',htmlspecialchars_trans($v_116['chaptercont_prefilter'],'pick'));
			foreach($v_127 as $v_128=>$v_129) {
				preg_match('#^\\{filter\\s+replace\\s*=\\s*\'([^\']*)\'\\s*\\}(.*)\\{/filter\\}#',$v_129,$v_130);
				if(isset($v_130[0x0002])&& !empty($v_130[0x0002])) {
					$v_130[0x0002]=str_replace('~','\\~',$v_130[0x0002]);
					$v_130[0x0002]=str_replace('"','\\"',$v_130[0x0002]);
					$v_126=preg_replace('~' .$v_130[0x0002].'~iUs',$v_130[0x001],$v_126);
				}
				else {
					$v_126=str_replace($v_129,'',$v_126);
				}
			}
		}
		$v_131=QueryList:: {
			'Query'
		}
		($v_126,$v_117);
		if(!$v_131->html) {
			$v_131=QueryList:: {
				'Query'
			}
			($v_126,$v_117,'','','',!0);
		}
		$v_132=$v_131->data[0];
		S('pick_process',null);
		return $v_132;
	}
}
