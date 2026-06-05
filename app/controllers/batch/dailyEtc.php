<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/batch/exportMsg".EXT);
class dailyEtc extends exportMsg {
    public function __construct() {
        parent::__construct();        
    }
	// 쇼핑몰 분류 업데이트
	public function shop_branch()
	{		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{            
            $this->load->helper('readurl');
            $url = 'http://interface.firstmall.kr/firstmall_plus/setting_branch.xml';
            $result = readurl($url);
            if($result){
                $arr = xml2array($result);
                $shopBranch = $arr['branchlist']['branch'];
            }
            foreach($shopBranch as $data){
                $arrBranch = array();
                $arrItem = array();
                $arrBranch[$data['code']] = $data['value'];
                foreach($data['item'] as $item){
                    if($item['value']){
                        $arrItem[$data['code'].$item['code']] = $item['value'];
                    }
                }
                code_save('shopBranch',$arrBranch);
                code_save('shopBranch'.$data['code'],$arrItem);
            }
		} catch (Exception $e) {            
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}
	// 배송추적주소 업데이트
	public function delivery_url()
	{		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
            $this->load->helper('readurl');

            $deliverylist	= array();
            $arrDelivery	= array();
            $url = 'http://delivery.firstmall.kr/';
            $result = readurl($url);
            if($result){
                $arr = xml2array($result);
                $deliverylist = $arr['deliverylist']['delivery'];
            }

            foreach($deliverylist as $data){
                $code = $data['code'];
                unset($data['code']);
                if( is_numeric($code) ){
                    $arrDelivery['code'.$code] = serialize($data);
                }else{
                    $arrDelivery[$code] = serialize($data);
                }
            }
            config_save('delivery_url',$arrDelivery);

            # 네이버페이 택배사 코드 매핑
            $deliverylist	= array();
            $arrDelivery	= array();
            $url			= 'http://delivery.firstmall.kr/npay_delivery_company_code.php';
            $result			= readurl($url);
            if($result){
                $arr = xml2array($result);
                $deliverylist = $arr['DeliveryCompanyList']['delivery'];
            }

            $this->db->query("delete from fm_config where groupcd='npay_delivery_company'");
            foreach($deliverylist as $data){
                $code = $data['code'];
                unset($data['code']);

                if( is_numeric($code) ){
                    $arrDelivery['code'.$code] = $data['company_code'];
                }else{
                    $arrDelivery[$code]			= $data['company_code'];
                }
            }

            config_save('npay_delivery_company',$arrDelivery);
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}
	// 코드 동기화 :: 2017-10-12 lwh
	public function code_sync(){		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
			$this->load->helper('readurl');
            $url = 'http://interface.firstmall.kr/firstmall_plus/request.php?cmd=codeSync';
            $result = readurl($url);
            if($result){
                $arr = xml2array($result);
                foreach($arr['list']['fm_code'] as $k => $codeVal){
                    $arrfmCode[$codeVal['codecd']] = $codeVal['value'];
                    code_save($codeVal['groupcd'],$arrfmCode);
                }
            }			
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}
	// NPay 택배사 매핑 동기화 @2016-01-25 pjm
	public function npay_delivery_company_code()
	{		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
			$this->load->helper('readurl');
            $url = 'http://delivery.firstmall.kr/npay_delivery_company_code.php';
            $result = readurl($url);
            if($result){
                $arr = xml2array($result);
                $deliverylist = $arr['DeliveryCompanyList']['delivery'];
            }
            foreach($deliverylist as $data){
                $code = $data['code'];
                unset($data['code']);
                if( is_numeric($code) ){
                    $arrDelivery['code'.$code] = $data['company_code'];
                }else{
                    $arrDelivery[$code] = $data['company_code'];
                }
                config_save('npay_delivery_company',$arrDelivery);
            }            
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}
	### 쇼핑몰 분류 업데이트
	public function eximbay()
	{		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
			$this->load->helper('readurl');
            $url = 'http://interface.firstmall.kr/firstmall_plus/request.php?cmd=eximbay';
            $result = readurl($url);

            if($result){
                $arr = xml2array($result);
            }

            foreach($arr['eximbay'] as $groupcd => $ar){
                code_delete('eximbay_'.$groupcd);
                foreach($ar['item'] as $r){
                    $params = $r;
                    unset($params['code']);
                    code_save('eximbay_'.$groupcd,array($r['code']=>$params));
                }
            }
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}
    public function kakaotalk_template(){
        list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
        try{
            $this->load->model('kakaotalkmodel');
            $this->kakaotalkmodel->set_template_default_code();
            $cnt = $this->kakaotalkmodel->set_template_sync();
        } catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');    
    }
    
    ### 부가서비스 이슈 알림
	public function addservice_notify(){		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
			if( empty($this->environment) ) $this->load->helper('environment');
            $this->load->model('usedmodel');
            $cfg_addservie_notify = config_load('addservie_notify');

            /* SMS 건수 */
            $sms = commonCountSMS();
            if($cfg_addservie_notify['sms_message_complete']!='Y' && 1 <= $sms && $sms <= 50){
                $commonSmsData = array();
                $commonSmsData['sms_charge']['params'][] = array('remainSms'=>$sms);
                commonSendSMS($commonSmsData);

                config_save('addservie_notify',array('sms_message_complete'=>'Y'));                
            }

            /* 자동입금확인 */
            $edate = $this->config_system['autodeposit_count'];
            $remain = round((strtotime($edate)-time()) / (3600*24));
            if($cfg_addservie_notify['autodeposit_message_complete']!='Y' && 1 <= $remain && $remain <= 20){
                $commonSmsData = array();
                $commonSmsData['autodeposit_charge']['params'][] = array('remainAutodeposit'=>$edate);
                commonSendSMS($commonSmsData);

                config_save('addservie_notify',array('autodeposit_message_complete'=>'Y'));
            }

            /* 굿스플로 */
            $goodsflow = $this->usedmodel->used_get_service_info('view');
            if($cfg_addservie_notify['goodsflow_message_complete']!='Y' && 1 <= $goodsflow && $goodsflow <= 50){
                $commonSmsData = array();
                $commonSmsData['goodsflow_charge']['params'][] = array('remainGoodsflow'=>$goodsflow);
                commonSendSMS($commonSmsData);

                config_save('addservie_notify',array('goodsflow_message_complete'=>'Y'));
            }
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}
	### 관리자 중요행위 알림 캐시파일 생성
	public function makeCacheActionAert()
	{		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
			$this->load->model('managermodel');
			$this->managermodel->make_action_alert_cache();
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}	
	public function create_alert_file(){		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
			$lang_arr	= array('KR','US','CN','JP');

            $sql		= "select * from fm_alert";
            $result		= $this->db->query($sql);
            $result		= $result->result_array();

            foreach($result as $k => $v){
                foreach($lang_arr as $lang){
                    $lang_temp = str_replace("'","\'",$v[$lang]);
                    $total_lang[$lang][] = "'".$v['code']."' : '".$lang_temp."'";
                }
            }

            foreach($lang_arr as $lang){
                $jsfilename = "data/js/language/L10n_".$lang.".js";
                if( is_file($jsfilename) ){
                    @unlink($jsfilename);
                }
                $fp = fopen($jsfilename, "w") or die("Can't open file ");
                @chmod($jsfilename,0777);
                fwrite($fp, "L10n = {");
                fwrite($fp, implode(',',$total_lang[$lang]));
                fwrite($fp, "};");
                fclose($fp);
            }			
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}    
	// 장바구니 비우기
	public function empty_cart(){		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
			$this->load->helper('basic');

            // 주문설정 로드
            $cfg = config_load('order');

            if(!$cfg['cartDuration']){                
                throw new Exception('NO SETTING');
            }

            // 비울 장바구니 최종변경일
            $end = date('Y-m-d 00:00:00',strtotime("-".$cfg['cartDuration']." day"));

            // 장바구니 비우기
            $query = "delete from fm_cart_option where cart_seq in (select cart_seq from fm_cart where update_date  < ?)";
            $this->db->query($query,array($end));
            $query = "delete from fm_cart_suboption where cart_seq in (select cart_seq from fm_cart where update_date  < ?)";
            $this->db->query($query,array($end));
            $query = "delete from fm_cart_input where cart_seq in (select cart_seq from fm_cart where update_date  < ?)";
            $this->db->query($query,array($end));
            $query = "delete from fm_cart where update_date  < '$end'";
            $this->db->query($query,array($end));

            $query = "delete a from fm_cart a
            left join fm_cart_option b on a.cart_seq=b.cart_seq
            left join fm_cart_suboption c on a.cart_seq=c.cart_seq
            where b.cart_option_seq is null and c.cart_suboption_seq is null";
            $this->db->query($query);
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}		
	public function log_email_delete() {
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
            //3개월전 log 삭제
			$limit_date = date('Y-m-d',strtotime("-3 month"));
            $query	= "delete from fm_log_email where regdate < '".$limit_date."' ";
            $this->db->query($query);
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}
	public function log_captcha_delete() {		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
            //log 삭제
			$this->load->model('Captchamodel');
            // First, delete old captchas
            $expiration = time()-86400; // 1day limit
            $this->Captchamodel->data_delete($expiration);			
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}
	public function log_naverpay_delete(){	//네이버페이 관련 로그 삭제		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
            $limit_date = date('Y-m-d H:i:s',strtotime("-2 month"));
            $query	= "delete from fm_partner_order_detail where regist_date < '".$limit_date."' ";
            $this->db->query($query);

            $tmpPath = ROOTPATH."data/logs/npay";
            if(is_dir($tmpPath)){
                $n	= 7;//40->7일 지난 파일 삭제
                $dh = opendir($tmpPath);
                while($o = readdir($dh)){
                    if(!in_array($o,array('.','..','.svn'))){
                        $filePath	= $tmpPath.'/'.$o;
                        $diffDay	= round((time()-filemtime($filePath))/86400,1);

                        if($diffDay>$n || $o < date("Ymd",strtotime("-".$n." day"))) {
                            $this->batchlib->_sureRemoveDir($filePath,true);
                            echo $filePath," - delete\n";
                        }
                    }
                }
            }
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}		
	##
	public function delete_excel_temp(){
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
			$this->load->model('exceltempmodel');
            $this->exceltempmodel->truncate_excel_temp();	
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}	
	### /data/tmp, /data/logs/shoplinker 오래된 파일 삭제
	public function tmp_file_delete(){		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
			$tmpPath = ROOTPATH."data/tmp";
            $n = 2; // 2일(48시간) 지난 파일 삭제

            $dh = opendir($tmpPath);
            while($o = readdir($dh)){
                if(!in_array($o,array('.','..','.svn'))){
                    $filePath = $tmpPath.'/'.$o;
                    $diffDay = round((time()-filemtime($filePath))/86400,1);
                    if($diffDay>$n){
                        echo $filePath," - delete<br />";
                        unlink($filePath);
                    }
                }
            }

            $tmpPath = ROOTPATH."data/logs/shoplinker";
            if(is_dir($tmpPath)){
                $n = 7;//10->15->7일 지난 파일 삭제

                $dh = opendir($tmpPath);
                while($o = readdir($dh)){
                    if(!in_array($o,array('.','..','.svn'))){
                        $filePath = $tmpPath.'/'.$o;
                        $diffDay = round((time()-filemtime($filePath))/86400,1);
                        if($diffDay>$n){
                            echo $filePath," - delete<br />";
                            unlink($filePath);
                        }
                    }
                }
            }
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}	
	### /data/captcha 오래된 파일 삭제
	public function captcha_file_delete(){		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
			$tmpPath = ROOTPATH."data/captcha";
            $n = 1; // 2일(48시간) 지난 파일 삭제

            $dh = opendir($tmpPath);
            while($o = readdir($dh)){
                if(!in_array($o,array('.','..','.svn'))){
                    $filePath = $tmpPath.'/'.$o;
                    $diffDay = round((time()-filemtime($filePath))/86400,1);
                    if($diffDay>$n){
                        echo $filePath," - delete<br />";
                        unlink($filePath);
                    }
                }
            }
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}
	##
	public function delete_flash_cach(){		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
			$this->load->model('Cachemodel');
            $this->Cachemodel->cache_delete('flash_banner','');
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}	
	public function du_check(){		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
			$this->load->model('usedmodel');
            $this->usedmodel->account_used_space();
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}    
	public function delete_excel_file(){		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
			$aCategory = array( 0 => "log", 1 => "goods", 2 => "order", 3 => "member" );
			$excelFilePath = ROOTPATH."excel_download/";
			$getDate = date("Ymd", strtotime("-8days"));

			foreach($aCategory as $category){
				$filePath = $excelFilePath.$category."/*";
				$dirs = array_filter(glob($filePath), 'is_dir');
				
				foreach($dirs as $folder){
					$folderDate = end(explode("/", $folder));
					if($folderDate < $getDate){
						array_map('unlink', glob($folder."/*.*"));
						rmdir($folder);
					}
				}
			}
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}  
}
// END
/* End of file _gabia.php */
/* Location: ./app/_gabia.php */