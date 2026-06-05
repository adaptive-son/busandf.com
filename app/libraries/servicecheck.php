<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

// START servicecheck Class
/***********************
P_FREE  => 무료몰
P_PREM  => 프리미엄몰
P_PRSC  => 프리미엄몰 + 재고
P_STOR	=> 홈페이지샵
P_STSC	=> 홈페이지샵 + 재고
P_EXPA  => 독립몰
P_EXSC  => 독립몰 + 재고
P_ADVA  => 입점몰
P_ADSC  => 입점몰 + 재고
P_AREN  => 입점몰 임대몰
P_ARSC  => 입점몰 임대몰 + 재고
************************/
class servicecheck
{
	var $ci						= '';

	public function __construct(){
		$CI		=& get_instance();
		$this->ci	= $CI;
	}

	// 서비스별 메뉴 제한 :: 2016-12-06 lwh
	public function menu_limit(&$menuArr,&$arr_setting){

		if	(strpos(SERVICE_CODE,'SC') === FALSE){ // 재고관리 메뉴제거
			unset($menuArr['scmbasic']);
			unset($menuArr['scmmanage']);
			unset($menuArr['scmwarehousing']);
		}
		if	(strpos(SERVICE_CODE,'P_AD') === FALSE && strpos(SERVICE_CODE,'P_AR') === FALSE ){ // 입점몰 메뉴제거
			unset($menuArr['provider']);
			unset($menuArr['account']);
			unset($menuArr['accountall']);
			unset($menuArr['order']['company_catalog']);
		}
		if	($this->ci->config_system['language'] != 'KR') {
			unset($menuArr['mobile_app']);
		}
		if	($this->ci->config_system['basic_currency'] != 'KRW') {
			unset($menuArr['market_connector']);
		}
		if	($this->ci->config_system['service']['hosting_code'] == 'F_SH_X') {
			unset($menuArr['market_connector']);
		}

		switch(SERVICE_CODE){
			case 'P_FREE' :
				break;
			case 'P_PREM' :
				break;
			case 'P_PRSC' :
				break;
			case 'P_STOR' :
				break;
			case 'P_STSC' :
				break;
			case 'P_EXPA' :
				break;
			case 'P_EXSC' :
				break;
			case 'P_ADVA' :
				break;
			case 'P_ADSC' :
				break;
			case 'P_AREN' :
				break;
			case 'P_ARSC' :
				break;
			default:
				echo 'SERVICE_CODE ERR';
		}
	}

	// 기능 제한 - 코드별 처리법
	public function service_limit($code){

		$this->ci->load->helper('javascript');

		$code = trim($code);
		$LIMIT_TYPE = substr($code,0,1); // CODE 타입 추출

		if			($LIMIT_TYPE == 'A'){
			// 진입차단 -> 클릭형 / TRUE : onclick 으로 업그레이드안내 || FALSE : 통과
			// 해당 함수는 admin/skin/default/_modules/layout/footer.html 에 위치함.

			$res	= $this->upgrade_guide($code);
			$return = "noProvideService('".$res['msg']."','".$res['width']."','".$res['height']."')";
			if($res)	return $return;
			else		return false;
		}else if	($LIMIT_TYPE == 'C'){ // 버튼 비활성화 컬러
			$return = $this->btn_color($code);
			return $return;
		}else if	($LIMIT_TYPE == 'F'){ // 특정설정고정
			$return = $this->fixed_data($code);
			return $return;
		}else if	($LIMIT_TYPE == 'H'){
			// BOOLEAN 형 -> TRUE : 허가 || FALSE : 제한
			$chkType = substr($code,1,1); // 2번째 자리가 _ 인경우 솔루션 타입별 제한
			if	($chkType == '_'){
				return $this->solutionChk($code);
			}else{
				// solutionServiceCheck 으로 체크
				return false;
			}
		}else if	($LIMIT_TYPE == 'S'){ // 서비스 체크 - 기존 솔루션 체크
			$not_type = substr($code,1,1); // not 체크 : 2번째 자리 N
			if	($not_type == 'N'){
				$chkAllowCode	= NULL;
				$chkExceptCode	= substr($code,2);
			}else{
				$chkAllowCode	= substr($code,1);
				$chkExceptCode	= NULL;
			}
			return $this->solutionServiceCheck($chkAllowCode,$chkExceptCode);
		}else{
			echo '<script>alert("[' . $code . '] CODE ERR");</script>';
			exit;
		}
	}

	// 업그레이드 안내 코드별 메세지
	public function upgrade_guide($code){
		// SERVICE_CODE

		switch($code){
			case 'A1' : // 일반 형태 - 무료몰만 업그레이드 안내
				if		(SERVICE_CODE == 'P_FREE'){
					$result['msg'] = "<div>사용중이신 서비스에서는 해당기능이 지원되지 않습니다.<br/><strong>프리미엄몰</strong> 또는 <strong>독립몰</strong> 로 업그레이드 하시길 바랍니다.</div><div class=pdt20 style=font-size:15px;font-weight:bold;color:#2b87ad;>[업그레이드 시 지원되는 기능]</div><div class=pdt20><table cellspacing=0 cellpadding=0 width=100% class=info-table-style><thead><tr><th class=its-th-align>항목</th><th class=its-th-align>설명</th></tr></thead><tbody><tr><td class=its-td>티켓상품</td><td class=its-td>티켓 상품을 판매할 수 있습니다.</td></tr><tr><td class=its-td>사은품</td><td class=its-td>주문시 사은품을 선택하게 하여 배송할 수 있습니다.</td></tr><tr><td class=its-td>쿠폰 종류 추가</td><td class=its-td>이달의 등급 쿠폰 등  다양한 종류의 쿠폰을 사용할 수 있습니다.</td></tr></tbody></table></div><div class=pdt10>이 외에도 상품별 결제수단 설정 등 보다 더 강력한 기능을 이용할 수 있습니다.</div>";
					$result['width']	= '550';
					$result['height']	= '440';
				}else{
					$result = false;
				}
				break;
			case 'A2' : // 갯수 제한 형태
				if		(SERVICE_CODE == 'P_FREE'){
					$result['msg'] = "<div>사용중이신 서비스에서는 해당기능에 <strong>갯수제한</strong>이 있습니다.<br/><strong>프리미엄몰</strong> 또는 <strong>독립몰</strong> 로 업그레이드 하시길 바랍니다.</div><div class=pdt20 style=font-size:15px;font-weight:bold;color:#2b87ad;>[업그레이드 시 지원되는 기능]</div><div class=pdt20><table cellspacing=0 cellpadding=0 width=100% class=info-table-style><thead><tr><th class=its-th-align>항목</th><th class=its-th-align>설명</th></tr></thead><tbody><tr><td class=its-td>티켓상품</td><td class=its-td>티켓 상품을 판매할 수 있습니다.</td></tr><tr><td class=its-td>사은품</td><td class=its-td>주문시 사은품을 선택하게 하여 배송할 수 있습니다.</td></tr><tr><td class=its-td>쿠폰 종류 추가</td><td class=its-td>이달의 등급 쿠폰 등  다양한 종류의 쿠폰을 사용할 수 있습니다.</td></tr></tbody></table></div><div class=pdt10>이 외에도 상품별 결제수단 설정 등 보다 더 강력한 기능을 이용할 수 있습니다.</div>";
					$result['width']	= '550';
					$result['height']	= '440';
				}else{
					$result = false;
				}
				break;
			case 'A3' : // 빅데이터 큐레이션 기능 안내
				if		(SERVICE_CODE == 'P_FREE'){
					$result['msg'] = "<div>사용중이신 서비스에서는 해당기능이 지원되지 않습니다.<br/>상위 버전으로 업그레이드 하시길 바랍니다.</div><div class=pdt20 style=font-size:15px;font-weight:bold;color:#2b87ad;>[업그레이드 시 지원되는 기능]</div><div class=pdt20><table class=info-table-style width=100% border=0 cellpadding=0 cellspacing=0><tr><td class=its-th-align style=text-align:center;>구분</td><td class=its-th-align style=text-align:center;>서비스 상품</td><td class=its-th-align style=text-align:center;>빅데이터 큐레이션</td><td class=its-th-align style=text-align:center;>비고</td></tr><tr><td class=its-td-align rowspan=2 style=text-align:center;>오픈마켓</td><td class=its-td-align style=text-align:center;>입점몰 Plus</td><td class=its-td-align style=text-align:center;>모든 기능 제한 없음</td><td class=its-td-align style=text-align:center;>큐레이션당 최대 3개까지 복수 설정 가능</td></tr><tr><td class=its-td-align style=text-align:center;>입점몰 Plus Lite</td><td class=its-td-align style=text-align:center;>모든 기능 제한 없음</td><td class=its-td-align style=text-align:center;>큐레이션당 최대 3개까지 복수 설정 가능</td></tr><tr><td class=its-td-align rowspan=3 style=text-align:center;>일반 쇼핑몰</td><td class=its-td-align style=text-align:center;>독립몰 Plus</td><td class=its-td-align style=text-align:center;>모든 기능 제한 없음</td><td class=its-td-align style=text-align:center;>큐레이션당 최대 3개까지 복수 설정 가능</td></tr><tr><td class=its-td-align style=text-align:center;>프리미엄몰 Plus</td><td class=its-td-align style=text-align:center;>모든 기능 제한 없음</td><td class=its-td-align style=text-align:center;>큐레이션당 최대 3개까지 복수 설정 가능</td></tr><tr><td class=its-td-align style=text-align:center;>무료몰 Plus</td><td class=its-td-align style=text-align:center;>[관리자가 직접 지정]만 사용 가능</td><td class=its-td-align style=text-align:center;>최대 1개 가능. 다른 조건으로 변경불가</td></tr><tr><td class=its-td-align style=text-align:center;>O2O</td><td class=its-td-align style=text-align:center;>홈페이지 Shop</td><td class=its-td-align style=text-align:center;>모든 기능 제한 없음</td><td class=its-td-align style=text-align:center;>큐레이션당 최대 3개까지 복수 설정 가능</td></tr></table></div>";
					$result['width']	= '850';
					$result['height']	= '550';
				}else{
					$result = false;
				}
				break;
			default:
				$result['msg'] = '사용중이신 서비스에서는 해당기능이 지원되지 않습니다.<br/>업그레이드 하시길 바랍니다.';
				$result['width']	= '550';
				$result['height']	= '440';
		}
		return $result;
	}

	// 솔루션 타입 체크
	public function solutionChk($code){
		// * _ 뒤 인자는 각각 솔루션 타입을 의미
		// * 절대 기존 switch 문의 case 를 삭제나 변경 금지.
		// * 필요시 case를 추가하여 사용.
		/*
			FR  : 무료몰
			PR  : 프리미엄몰
			ST  : 홈페이지샵
			EX  : 독립몰
			NAD : 일반몰
			AD  : 입점몰
			SC  : 재고관리버전
		*/
		$SOLUTION_TYPE = substr($code,2); // 솔루션 타입 추출
		switch($SOLUTION_TYPE){
			case 'FR' : // 무료몰
				if(SERVICE_CODE == 'P_FREE')	$flag = true;
				else							$flag = false;
				break;
			case 'NFR' : // 무료몰 제외
				if(SERVICE_CODE == 'P_FREE')	$flag = false;
				else							$flag = true;
				break;
			case 'PR' : // 프리미엄몰
				if(SERVICE_CODE == 'P_PREM' || SERVICE_CODE == 'P_PRSC')
												$flag = true;
				else							$flag = false;
				break;
			case 'FRPR' : // 무료몰 + 프리미엄몰
				if(SERVICE_CODE == 'P_FREE' || SERVICE_CODE == 'P_PREM' || SERVICE_CODE == 'P_PRSC')
												$flag = true;
				else							$flag = false;
				break;
			case 'FRST' : // 무료몰 + 홈페이지샵
				if(SERVICE_CODE == 'P_FREE' || SERVICE_CODE == 'P_STOR' || SERVICE_CODE == 'P_STSC')
												$flag = true;
				else							$flag = false;
				break;
			case 'ST' : // 홈페이지샵
				if(SERVICE_CODE == 'P_STOR' || SERVICE_CODE == 'P_STSC')
												$flag = true;
				else							$flag = false;
				break;
			case 'PRST' : // 프리미엄몰 + 홈페이지샵 + 입점임대
				if(SERVICE_CODE == 'P_PREM' || SERVICE_CODE == 'P_PRSC' || SERVICE_CODE == 'P_STOR' || SERVICE_CODE == 'P_STSC' || SERVICE_CODE == 'P_AREN' || SERVICE_CODE == 'P_ARSC')
												$flag = true;
				else							$flag = false;
				break;
			case 'EX' : // 독립몰
				if(SERVICE_CODE == 'P_EXPA' || SERVICE_CODE == 'P_EXSC')
												$flag = true;
				else							$flag = false;
				break;
			case 'AD' : // 입점몰
				if(SERVICE_CODE == 'P_ADVA' || SERVICE_CODE == 'P_ADSC' || SERVICE_CODE == 'P_AREN' || SERVICE_CODE == 'P_ARSC')
												$flag = true;
				else							$flag = false;
				break;
			case 'EXAD' : // 독립몰 + 입점몰 -> 호스팅 사용 몰
				if(SERVICE_CODE == 'P_EXPA' || SERVICE_CODE == 'P_EXSC' || SERVICE_CODE == 'P_ADVA' || SERVICE_CODE == 'P_ADSC')
												$flag = true;
				else							$flag = false;
				break;
			case 'BA' : // 유료 임대몰
				if(SERVICE_CODE == 'P_PREM' || SERVICE_CODE == 'P_STOR' || SERVICE_CODE == 'P_EXPA' || SERVICE_CODE == 'P_PRSC' || SERVICE_CODE == 'P_STSC' || SERVICE_CODE == 'P_EXSC' || SERVICE_CODE == 'P_AREN' || SERVICE_CODE == 'P_ARSC')
												$flag = true;
				else							$flag = false;
				break;
			case 'SC' : // 재고관리
				if(strpos(SERVICE_CODE,'SC'))
												$flag = true;
				else							$flag = false;
				break;
			case 'NAD' : // 입점몰 제외
				if(strpos(SERVICE_CODE,'_AD') || strpos(SERVICE_CODE,'_AR'))
												$flag = false;
				else							$flag = true;
				break;
			case 'AR' : // 입점몰 임대형
				if(SERVICE_CODE == 'P_AREN' || SERVICE_CODE == 'P_ARSC')
												$flag = true;
				else							$flag = false;
				break;
			default :
				$flag = 'ERR';
		}

		return $flag;
	}

	// 코드별 버튼 비활성화 색상
	public function btn_color($code){
		switch($SOLUTION_TYPE){
			case 'C1' :
				$colorClass = 'gray';
				break;
			case 'C2' :
				$colorClass = 'red';
				break;
			default :
				$colorClass = 'gray';
		}

		return $colorClass;
	}

	// 코드별 특정 값을 리턴
	public function fixed_data($code){
		switch($code){
			case 'F1' : // 게시판 (배열형태 제외값만 리턴)
				/*
				notice				// 공지사항,
				goods_qna			// 상품문의,
				goods_review		// 상품후기,
				mbqna				// 1:1문의,
				faq					// FAQ,
				store_review		// 상점후기,
				bulkorder			// 대량구매,
				gs_seller_qna		// 입점사문의,
				gs_seller_notice	// 입점사공지,
				naverpay_qna		// 네이버페이문의,
				*/

				// 무료몰일 경우 제한
				if($this->solutionChk('H_FR')){
					$boardArr = array('store_review','bulkorder','gs_seller_qna','gs_seller_notice');
				}
				// 유료몰일 경우 제한
				if($this->solutionChk('H_BA')){
					$boardArr = array('gs_seller_qna','gs_seller_notice');
				}
				$return = $boardArr;
				break;
			case 'F2' : // 상품영역 기본 셋팅값

				// 무료몰일 경우 제한
				if($this->solutionChk('H_FR')){
					$defaultArr['connectLocation']		= '';		// 연결지역
					$defaultArr['firstLocation']		= '';		// 지역
					$defaultArr['runout_policy']		= '';		// 상품판매 재고 - 통합세팅
					$defaultArr['tax']					= 'tax';	// 과세여부 - 과세고정
					$defaultArr['possible_pay_type']	= 'shop';	// 결제수단 - 통합세팅
					$defaultArr['possible_pay']			= '';		// 결제수단설정 - P
					$defaultArr['possible_mobile_pay']	= '';		// 결제수단설정 - M
				}
				// 입점형이 아닐때 제한
				if($this->solutionChk('H_NAD')){
					$defaultArr['provider_seq']		= '1';		// 입점사
					$defaultArr['provider_status']	= '1';		// 승인여부
				}
				$return = $defaultArr;
				break;

			default :
				$return = '';
		}

		return $return;
	}

	// 서비스 체크 (허용과 제외에 동일한 코드를 넣을경우 제외 기준으로 처리됨 )
	// codeVal	1, 2, 4, 8, 16, 32, 64, 128, 256, 512, 1024, ...  2배수로 증가
	// 값이 추가되도 기존값을 수정할 필요가 없음
	// chmod Algorithm을 이용
	// ex) 무료몰, 홈페이지샵만 허용 : chkAllowCode = 5, chkExceptCode = NULL
	// ex) 무료몰만 제외 : chkAllowCode = NULL, chkExceptCode = 1
	public function solutionServiceCheck($chkAllowCode = NULL, $chkExceptCode = NULL, $service_code = SERVICE_CODE){
		$result			= false;
		$allChkCodeArr	= array(
			'1' => 'P_FREE',
			'2' => 'P_PREM',
			'4' => 'P_STOR',
			'8' => 'P_EXPA',
			'16' => 'P_ADVA',
			'32' => 'P_FAMM',
			'64' => 'P_ADVL',
			'128' => 'P_PRSC',
			'256' => 'P_EXSC',
			'512' => 'P_STSC',
			'1024' => 'P_ADSC',
			'2048' => 'P_AREN',
			'4096' => 'P_ARSC'
		);
		$chkCodeArr		= array_values($allChkCodeArr);
		$chkCnt			= count($chkCodeArr);

		// 현재 사이트 코드 추출
		if	($chkAllowCode || $chkExceptCode){
			$result		= true;
			if	(!$service_code){
				$CI =& get_instance();
				if	($CI->config_system)	$cfg_system	= $CI->config_system;
				else						$cfg_system	= config_load('system');

				$service_code	= $cfg_system['service']['code'];
			}

			// 허용 코드 체크 (우성)
			if	($chkAllowCode){
				$result	= false;
				//$binVal	= strrev(sprintf('%0' . $chkCnt . 'd', decbin( $chkAllowCode )));
				$binVal	= strrev(str_pad(decbin($chkAllowCode), $chkCnt, "0", STR_PAD_LEFT));//1000이상 코드오류 @2016-08-03 ysm
				for	($i = 0; $i < $chkCnt; $i++){
					$s	= substr($binVal, $i, 1);
					if	($s == 1)	$allowArr[]		= $chkCodeArr[$i];
				}
				if	(in_array($service_code, $allowArr))		$result		= true;
			}

			// 제외 코드 체크 (열성)
			if	($chkExceptCode && $result){
				$binVal	= strrev(sprintf('%0' . $chkCnt . 'd', decbin( $chkExceptCode )));
				for	($i = 0; $i < $chkCnt; $i++){
					$s	= substr($binVal, $i, 1);
					if	($s == 1)	$exceptArr[]		= $chkCodeArr[$i];
				}
				if	(in_array($service_code, $exceptArr))		$result		= false;
			}
		}

		return $result;
	}
}

// END service Class

/* End of file service.php */
/* Location: ./app/libraries/service.php */
