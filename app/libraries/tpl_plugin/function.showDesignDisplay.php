<?php
/* 상품디스플레이 출력*/
function showDesignDisplay($display_seq, $perpage=null, $kind=null, $iscach=null, $display_ajax_call=null, $hash_paging=null){
    $CI =& get_instance();
    $CI->load->helper('basic');
    $CI->load->helper('javascript');
    $CI->load->model('goodsdisplay');
    $CI->load->model('goodsmodel');
    $remain         = '';
    $tab_count      = '';
    $tabList        = array();
    $displayAllGoodsList   = array();
    $aGetParams     = $CI->input->get();
    $aPostParams    = $CI->input->post();
    $sc_top         = $aGetParams['sc_top']; //페이징이 있는 경우 해당 위치로 스크롤바를 옮겨준다
    if	($aGetParams['userInfo'] && !$CI->userInfo) $CI->userInfo = unserialize(base64_decode($aGetParams['userInfo']));
    $cfg_system     = ($CI->config_system) ? $CI->config_system : config_load('system');
    $template_path  = $CI->__tmp_template_path ? $CI->__tmp_template_path : $CI->template_path;
    $ajax_call      = ($display_ajax_call) ? true : false; //상품디스플레이 ajax 호출시 item 만 가져 오도록
    $display_key    = $CI->goodsdisplay->make_display_key(); // 디스플레이 임시 코드명
    $display        = $CI->goodsdisplay->get_display($display_seq); // 디스플레이 설정 데이터
    
    if($CI->realMobileSkinVersion < 3 && $display['platform']=='mobile' && $display['style']=='newmatrix'){ // 모바일전용 격자형 ver2 이하
        $perpage = $display['count_w'] * $display['count_h'];
        $aGetParams['perpage'] = $perpage;
    }
    if($perpage){
        $perpage = $aGetParams['perpage'] ? $aGetParams['perpage'] : $perpage;
        $perpage = $perpage ? $perpage : 10;
        $perpage_min = $display['count_w']*$display['count_h'];
        if($perpage != $display['count_w']*$display['count_h']){
            $display['count_h'] = ceil($perpage/$display['count_w']);
        }
        if($aGetParams['category_code']){ // 카테고리 정보
            $CI->load->model('categorymodel');
            $CI->categoryData = $categoryData = $CI->categorymodel->get_category_data($code);
        }
    }else{
        $limit = $display['style']=='responsible' ? $display['count_r'] : ($display['count_w'] * $display['count_h']);
        $limit = $limit ? $limit : 4;
        if($aPostParams['page']){
            $start = ($aPostParams['page']-1)*$limit;
            $limit = " {$start}, {$limit}";
        }
    }
    
    if($CI->realMobileSkinVersion >  2 && $display['platform']=='mobile' && ($display['style']=='newswipe' || $display['style']=='sizeswipe')){ // 모바일전용 ver3 이상
        $display['count_w'] = $display['count_w_swipe'];
        $display['count_h'] = $display['count_h_swipe'];
        $limit              = $display['count_max_swipe'];
        $limit              = $limit ? $limit : $display['count_w']*$display['count_h'];
        if($display['style']=='sizeswipe') $limit = 20; //슬라이드(크기고정) 최대 상품 수량 20개로 픽스
        $perpage            = null;
    }
    
    if($CI->realMobileSkinVersion < 3 && $display['platform']=='mobile' && $display['style']=='newswipe'){ // 모바일전용 스와이프형 일때 ver2 이하
        $display['count_w'] = $display['count_w_swipe'];
        $display['count_h'] = $display['count_h_swipe'];
        $limit = $display['count_max_swipe'];
        $limit = $limit ? $limit : $display['count_w']*$display['count_h'];
    }
    
    if($display){
        if($CI->designDisplayTabAjaxIdx){
            $display_tabs = $CI->goodsdisplay->get_display_tab($display_seq,$CI->designDisplayTabAjaxIdx);
            $display_tabs = array($CI->designDisplayTabAjaxIdx=>$display_tabs[0]);
        }else{
			$CI->designDisplayTabAjaxIdx = 0;
            $display_tabs = $CI->goodsdisplay->get_display_tab($display_seq);
        }
        $tab_count = count($display_tabs);
        foreach($display_tabs as $tab_index => $display_tab){
            if($display['tab_design_type']=='displayTabTypeImage' && $display_tab['tab_title_img']){
                $display_tabs[$tab_index]['tab_title'] = "<span class='displayTabItemImage'><img src='/data/icon/goodsdisplay/tabs/{$display_tab['tab_title_img']}' class='displayTabItemImageOff' title='{$display_tab['tab_title']}' /><img src='/data/icon/goodsdisplay/tabs/{$display_tab['tab_title_img_on']}' class='displayTabItemImageOn hide' /></span>";
            }
        }
        
        /**
         * list setting
         **/
        if($iscach){
            $display_tab = $display_tabs[$CI->designDisplayTabAjaxIdx];
            $aParams = array(
                'iTabIndex'     => $CI->designDisplayTabAjaxIdx,
                'display'       => $display,
                'display_tab'   => $display_tab,
                'perpage'       => $perpage,
                'aGetParams'    => $aGetParams,
                'kind'          => $kind,
                'tab_index'     => $CI->designDisplayTabAjaxIdx,
                'iscach'        => $iscach,
                'limit'         => $limit,
                'tabList'       => $tabList,
                'display_seq'   => $display_seq
            );
			$result = _designDisplayTab($aParams);			
            if( ! $result ) return false;
        }
        foreach($display_tabs as $tab_index => $display_tab){
            $iTabIndex  = ($CI->designDisplayTabAjaxIdx) ? $CI->designDisplayTabAjaxIdx : $tab_index;
            if( $tab_index == 0 || $CI->designDisplayTabAjaxIdx ){
                $aParams = array(
                    'iTabIndex'     => $iTabIndex,
                    'display'       => $display,
                    'display_tab'   => $display_tab,
                    'perpage'       => $perpage,
                    'aGetParams'    => $aGetParams,
                    'kind'          => $kind,
                    'tab_index'     => $tab_index,
                    'iscach'        => $iscach,
                    'limit'         => $limit,
                    'tabList'       => $tabList,
                    'display_seq'   => $display_seq
                );
                list($sort, $sc, $tabList, $list) = _designDisplayTab($aParams);
            }else{
                $tabList[$iTabIndex]    = $display_tab;
            }
        }
        if($CI->designDisplayTabAjaxIdx && $tabList[$CI->designDisplayTabAjaxIdx]['contents_type'] != 'text'
            && empty($tabList[$CI->designDisplayTabAjaxIdx]['record']) && !$CI->managerInfo && $tab_count == 1){ // 탭이 2개이상일때에는 노출되어야함 2018-04-23
                return;
        }elseif( $tabList[$CI->designDisplayTabAjaxIdx]['contents_type'] != 'text' && empty($tabList[$CI->designDisplayTabAjaxIdx]['record']) && !$CI->managerInfo && $tab_count == 1 ){
            return;
        }
        if($ajax_call && count($list['record']) < 1){ //ajax로 호출 했을때 데이터가 없을 경우
            echo 'null';
            exit;
        }
        if( $display['kind']== 'designvideo') {
            $CI->load->model('videofiles');
            if($list['record']) {
                foreach($list['record'] as $k => $data) {
                    if( $display['goods_video_type']== 'contents' ){
                        unset($videosc);
                        $videosc['tmpcode'] = $data['videotmpcode'];
                        $videosc['upkind']  = 'goods';
                        $videosc['type']    = 'contents';
                        $videoimage         = $CI->videofiles->get_data($videosc);//debug_var($videoimage);
                        if($videoimage) {
                            $list['record'][$k]['file_key_w'] = $videoimage['file_key_w'];
                            $list['record'][$k]['file_key_i'] = $videoimage['file_key_i'];
                        }else{
                            $list['record'][$k]['file_key_w'] = '';
                            $list['record'][$k]['file_key_i'] = '';
                        }
                        $file_key_i         = $list['record'][$k]['file_key_i'];
                        $file_key_w         = $list['record'][$k]['file_key_w'];
                    }else{
                        $videosc['tmpcode'] = $data['videotmpcode'];
                        $videosc['upkind']  = 'goods';
                        $videosc['type']    = 'image';
                        $videoimage         = $CI->videofiles->get_data($videosc);
                        $file_key_i         = $data['file_key_i'];
                        $file_key_w         = $data['file_key_w'];
                    }
                    if( $CI->session->userdata('setMode')=='mobile' && $file_key_i ){ //모바일이면서 file_key_i 값이 있는 경우
                        $list['record'][$k]['uccdomain_thumbnail']	= uccdomain('thumbnail',    $file_key_i);
                        $list['record'][$k]['uccdomain_fileswf']	= uccdomain('fileswf',      $file_key_i);
                        $list['record'][$k]['uccdomain_fileurl']	= uccdomain('fileurl',      $file_key_i);
                        $list['record'][$k]['videosize_w']          = $videoimage['mobile_width'];
                        $list['record'][$k]['videosize_h']          = $videoimage['mobile_height'];
                    }elseif( uccdomain('thumbnail',$file_key_w) && $file_key_w ) {
                        $list['record'][$k]['uccdomain_thumbnail']  = uccdomain('thumbnail',    $file_key_w);
                        $list['record'][$k]['uccdomain_fileswf']	= uccdomain('fileswf',      $file_key_w);
                        $list['record'][$k]['uccdomain_fileurl']	= uccdomain('fileurl',      $file_key_w);
                        $list['record'][$k]['videosize_w']          = $videoimage['pc_width'];
                        $list['record'][$k]['videosize_h']          = $videoimage['pc_height'];
                    }
                }
            }
            $tabList[0]['record'] = $list['record'];
        }
        if($perpage){
            $tmpGET             = $aGetParams;
            if(!$kind){
                $kind = ($CI->mobileMode || $CI->storemobileMode) ? 'style2' : 'default'; //기본값
            }
            unset($tmpGET['page'], $tmpGET['sort'], $tmpGET['sc_top']);
            $sortUrlQuerystring = getLinkFilter('', array_keys($tmpGET));
            $sc['list_style']	= $aGetParams['display_style'] ? $aGetParams['display_style'] : $display['style'];
            $CI->template->assign(array(
                'categoryData'			=> $categoryData,
                'sortUrlQuerystring'	=> $sortUrlQuerystring,
                'sort'					=> $sort,
                'orders'				=> $CI->goodsdisplay->orders,
                'sc'					=> $sc,
                'perpage_min' 			=> $perpage_min,
                'list_style'			=> $sc['list_style'],
            ));
            if($display['style']=='rolling_h'){
                $display['style'] = "lattice_a";
                if($display['count_w']<=2) $display['count_w'] = 4;
            }
            
            $CI->template->assign($list);
            $CI->template->assign('sc_top',         $sc_top);
            $CI->template->assign('paging_style',   $kind);
            $CI->template->define('paging',         $CI->skin."/_modules/display/display_paging.html");
        }else{
            $sc['list_style']   = $display['style'];
            $CI->template->assign('perpage', null);
        }
        if($display['style']=='rolling_h' && $display['h_rolling_type'] != 'moveSlides'){
            $remain_cnt = $display['count_w']-(count($list['record'])%$display['count_w']);
            if($remain_cnt <= 0 || $remain_cnt >= $display['count_w']){
                $remain_cnt = 0;
            }
            for($r_i=0;$r_i<$remain_cnt;$r_i++){
                $remain     .= '<div class="slide">&nbsp;</div>';
            }
        }
        $img_optimize	=  $display['img_opt_'.$display['style']];
        $img_padding	=  $display['img_padding_'.$display['style']];
        $CI->goodsdisplay->set('remain',            $remain);
        $CI->goodsdisplay->set('h_rolling_type',    $display['h_rolling_type']);
        $CI->goodsdisplay->set('v_rolling_type',    $display['v_rolling_type']);
        $CI->goodsdisplay->set('img_opt_lattice_a', $display['img_opt_lattice_a']);
        foreach($tabList as $row){
            $displayAllGoodsList = array_merge($displayAllGoodsList,(array)$row['record']);
        }
        if(FACEBOOK_TAG_PRINTED!='YES' && strstr($display['info_settings'],"fblike") && ( !$CI->__APP_LIKE_TYPE__ || $CI->__APP_LIKE_TYPE__ == 'API') ) {//라이크포함시
            echo $CI->is_file_facebook_tag;
        }
        if($display['platform']=='mobile' && $sc['list_style']=='newswipe'){
            echo "<script type=\"text/javascript\" src=\"/app/javascript/plugin/custom-mobile-pagination.js\"></script>";
        }
        if($kind){
            $kind_class = 'display_'.$kind; //페이징 상품 디스플레이에서 사용
        }
        if(!$CI->designDisplayTabAjaxIdx && !$iscach){
            echo "<div id='".$display_key."' class='designDisplay ".$kind_class."' designElement='display' templatePath='".$template_path."' displaySeq='".$display_seq."' page='".$aGetParams['page']."' perpage='".$perpage."' count_w='".$display['count_w']."' displayStyle='".$sc['list_style']."'>";
        }
        if(
            $CI->managerInfo || $tab_count > 1 || $tabList[0]['record'] || $tabList[0]['tab_contents'] ||
            ($tabList && $CI->designDisplayTabAjaxIdx)
        ){ // 데이터가 없을 경우 관리자 세션이 있을 경우에만 탭의 영역을 보여준다 2016-02-22 jhr
			$count_h    = ($perpage) ? ceil($perpage/$display['count_w']) : $display['count_h'];
			$CI->goodsdisplay->set('APP_USE',                   $CI->__APP_USE__);
			$CI->goodsdisplay->set('perpage',                   $perpage);
			$CI->goodsdisplay->set('count_h',                   $count_h);
			$CI->goodsdisplay->set('display_key',               $display_key);
			$CI->goodsdisplay->set('displayGoodsList',          $displayAllGoodsList);
			$CI->goodsdisplay->set('displayTabsList',           $tabList);
			$CI->goodsdisplay->set('img_optimize',              $img_optimize);
			$CI->goodsdisplay->set('img_padding',               $img_padding);
			$CI->goodsdisplay->set('paging_style',              $kind);
			$CI->goodsdisplay->set('ajax_call',                 $ajax_call);
			$CI->goodsdisplay->set('hash_paging',               $hash_paging);
			$CI->goodsdisplay->set('style',                     $sc['list_style']);
			$CI->goodsdisplay->set('displayTitle',              $list['display_title']);
			$CI->goodsdisplay->set('title',                     $display['title']);
			$CI->goodsdisplay->set('platform',                  $display['platform']);
			$CI->goodsdisplay->set('count_w',                   $display['count_w']);
			$CI->goodsdisplay->set('count_w_lattice_b',         $display['count_w_lattice_b']);
			$CI->goodsdisplay->set('count_h_lattice_b',         $display['count_h_lattice_b']);
			$CI->goodsdisplay->set('count_h_list',              $display['count_h_list']);
			$CI->goodsdisplay->set('count_w_rolling_v',         $display['count_w_rolling_v']);
			$CI->goodsdisplay->set('kind',                      $display['kind']);
			$CI->goodsdisplay->set('navigation_paging_style',   $display['navigation_paging_style']);
			$CI->goodsdisplay->set('goods_video_type',          $display['goods_video_type']);
			$CI->goodsdisplay->set('videosize_w',               $display['videosize_w']);
			$CI->goodsdisplay->set('videosize_h',               $display['videosize_h']);
			$CI->goodsdisplay->set('image_decorations',         $display['image_decorations']);
			$CI->goodsdisplay->set('image_size',                $display['image_size']);
			$CI->goodsdisplay->set('text_align',                $display['text_align']);
			$CI->goodsdisplay->set('info_settings',             $display['info_settings']);
			$CI->goodsdisplay->set('tab_design_type',           $display['tab_design_type']);
			$CI->goodsdisplay->set('mobile_h',                  $display['mobile_h']);
			$CI->goodsdisplay->set('m_list_use',                $display['m_list_use']);
			$CI->goodsdisplay->print_();
			if(!$CI->designDisplayTabAjaxIdx && !$iscach){
				echo "</div>";
			}
			if($CI->ga_auth_commerce_plus && (!$CI->uri->uri_string || $CI->uri->uri_string == "main/index") && $list['record'] && !$return  && !$iscach){ //GA통계
				$ga_params['item'] = $displayAllGoodsList;
				$ga_params['page'] = "메인페이지";
				echo google_analytics($ga_params,"list_count");
			}
        }
    }
}

function _designDisplayTab($aParams)
{

    $CI = & get_instance();
    $CI->load->model('goodsdisplay');
    $CI->load->model('goodsmodel');    
    foreach($aParams as $sKey => $sValue){
        ${$sKey} = $sValue;
    }    
    if( !$iscach && $display_tab['cache_use'] == 'y' && !$CI->userInfo['member_seq'] && !$CI->designMode && !$CI->managerInfo ){
        $sFileName   = $CI->goodsdisplay->checkDesignDisplayCach($display_tab['display_seq'], $iTabIndex, $perpage, $display['kind']);
        if( $sFileName && !$iscach){
            $tabList[$iTabIndex]    = unserialize(file_get_contents($sFileName));
            if($_SERVER['REMOTE_ADDR']=='106.246.242.226') debug("캐쉬됨");
        }
    }
    
    if($display_tab['auto_use']=='y' && $display_tab['auto_condition_use'] != 1){ // 상품 자동노출 조건 파싱
        $sc     = $CI->goodsdisplay->search_condition($display_tab['auto_criteria'], $sc);
        $scSort = $sc['auto_order'];
    }else{
        $scSort = 'display';
    }
    $sc['sort']	= ($perpage && !empty($aGetParams['sort'])) ? $aGetParams['sort'] : $scSort;
    
    $sort                       = $sc['sort'];
    $sc['display_seq']          = $display_seq;
    $sc['admin_category']       = defined('__ISADMIN__') ? true : false;
    $sc['display_tab_index']    = $CI->designDisplayTabAjaxIdx ? $CI->designDisplayTabAjaxIdx : $tab_index;
    $sc['page']                 = (!empty($aGetParams['page'])) ? intval($aGetParams['page']) : '1';
    $sc['perpage']              = $perpage ? $perpage : 1000;
    $sc['image_size']           = $display['image_size'];
    $sc['limit']                = $limit;
    if($perpage){
        $sc['category_code']	= !empty($aGetParams['category_code'])      ? $aGetParams['category_code'] : '';
        $sc['brands']			= !empty($aGetParams['brands'])             ? $aGetParams['brands'] : array();
        $sc['brand_code']		= !empty($aGetParams['brand_code'])         ? $aGetParams['brand_code'] : '';
        $sc['search_text']		= !empty($aGetParams['search_text'])        ? $aGetParams['search_text'] : '';
        $sc['old_search_text']	= !empty($aGetParams['old_search_text'])    ? $aGetParams['old_search_text'] : '';
        $sc['start_price']		= !empty($aGetParams['start_price'])        ? $aGetParams['start_price'] : '';
        $sc['end_price']		= !empty($aGetParams['end_price'])          ? $aGetParams['end_price'] : '';
        $sc['color']			= !empty($aGetParams['color'])              ? $aGetParams['color'] : '';
    }
    if($CI->goodsdisplay->info_settings_have_eventprice($display['info_settings'])){
        $sc['join_event']   = true;
    }
    if($kind == 'style2' || $hash_paging > 0) { // main paging add
        $sc['m_code']       = 'all_item';
    }
    if($display_tab['auto_use']=='y' && $display_tab['auto_condition_use'] == 1){
        if($display_tab['contents_type'] == 'auto_sub'){
            $sc['bigdata']              = 1;
            $sc['goods_seq_exclude']    = $CI->bigdataGoodsSeq;
        }
        if($perpage && !$sort){
            $sort   = 'act';
        }
        $sc     = $CI->goodsdisplay->auto_select_condition($display_tab['auto_criteria'], $sc);
        $list   = $CI->goodsmodel->auto_condition_goods_list($sc);
        $tabList[$iTabIndex]            = $display_tab;
        $tabList[$iTabIndex]['record']  = $list['record'];
    }else if( $display_tab['cache_use'] != 'y' || !$sFileName || $iscach || $CI->userInfo['member_seq'] || $CI->designMode || $CI->managerInfo ) {
        $list   = $CI->goodsmodel->goods_list($sc);
        $tabList[$iTabIndex]            = $display_tab;
        $tabList[$iTabIndex]['record']  = $list['record'];
    }
    if( $iscach ){
        echo serialize($tabList[$tab_index]);
        return false;
    }

    return array($sort, $sc, $tabList, $list);
}
?>