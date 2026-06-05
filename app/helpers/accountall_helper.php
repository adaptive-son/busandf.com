<?
if ( ! defined('BASEPATH')) exit('No direct script access allowed');


/*
 * 2차원배열 금액비율 기준 내림차순
 * @param 
*/ 
function account_order_sale_desc($x, $y) {
	if ($x['sale_ratio'] == $y['sale_ratio']){
		return 0;
	} else if ($x['sale_ratio'] < $y['sale_ratio']) {
		return 1;
	} else {
		return -1;
	}
}

/*
 * 주문경로 문구처리
 * #param 무통장  PG(inicis)  네이버페이  네이버페이(PG)  카카오페이  11번가  네이버스토어팜  쿠팡
 * @param 
*/ 
function account_order_referer($pg, $params=null){
	$CI =& get_instance();
	if($params['linkage_id'] && $params['linkage_mall_code']){
		$referer	= $params['linkage_mall_code'];
	}elseif($params['npay_order_id'] && $params['order_referer_npay']){
		$referer	= $params['order_referer_npay'];
	}elseif(($pg=='bank' && $params['payment']== 'bank') || (!$pg || $params['payment']== 'bank')){
		$referer	= 'shop';
	}elseif($pg){
		$referer	= $pg;
	}else{
		$referer	= 'pg';
	}
	return $referer;
}

function account_order_referer_title($pg, $params=null){
	$CI =& get_instance();

	$pgArr = array('inicis','lg','allat','kcp','kspay','paypal','eximbay');

	if($pg == 'all'){
		$referer = "전체";
	}elseif($CI->accountallmodel->order_referer_om_ar[$pg] || $params['linkage_mall_code']){
		$openmarket = ($params['linkage_mall_code'])?$params['linkage_mall_code']:$pg;
		$referer	= $CI->accountallmodel->order_referer_om_ar[$openmarket];
	}else{
		if($params['npay_order_id'] && $params['order_referer_npay']){
			$referer	= $CI->accountallmodel->order_referer_ar[$params['order_referer_npay']];
		}elseif($pg=='pg' && $params['pg']){
			$referer	= $CI->accountallmodel->order_referer_ar['pg']."(".$params['pg'].")";
		}elseif($pg == $CI->config_system['pgCompany'] || in_array($pg,$pgArr)){
			$referer	= $CI->accountallmodel->order_referer_ar['shop'];
		}elseif($pg){
			$referer	= $CI->accountallmodel->order_referer_ar[$pg];
		}elseif(!$pg && $params['payment']== 'bank'){
			$referer	= $CI->accountallmodel->order_referer_ar['shop'];
		}else{
			$referer	= $CI->accountallmodel->order_referer_ar['pg']."(".$CI->config_system['pgCompany'].")";
		}
	}
	return $referer;
}

/*
 * 주문경로별 결제수단 처리
 * #param 무통장  PG(inicis)  네이버페이  네이버페이(PG)  카카오페이  11번가  네이버스토어팜  쿠팡
 * @param
*/ 
function account_order_referer_payment($referer){
	switch($referer){
	 case "npay":
	 case "npg":
	 case "open11st":
	 case "coupang":
	 case "naverstorefarm":
		$paymentar	= array($referer.'_card',$referer.'_cellphone',$referer.'_account',$referer.'_virtual',$referer.'_point',$referer.'_account');
		break;
	 case "pg":
		$paymentar	= array('card','cellphone','account','virtual','account');
		break;
	 case "kakaopay":
		$paymentar	= array('kakaopay');//현재는 card 결제만가능
		break;
	 case "shop":
		$paymentar	= array('bank');
		 break;
	}
	return $paymentar;
}

/*
* 정산/매출 필수옵션정보 추출
 * #acinsdata 주문정보
 * #optdata 옵션정보
 * #paycharge 전자결제정보
 * #cal 매출/정산 구분
 * @param 
*/
function account_ins_option_ck($acinsdata, $optdata,$paycharge, $cal=null ) {
	$CI =& get_instance();
	if($optdata['step'] == '95' || $optdata['step'] == '99') return;

	//네이버페이 미입금취소(API)로 옵션상태는 주문무효'95'이면서 주문상태는 결제취소'85'는 예외처리 
	if($acinsdata['npay_order_id'] && ($optdata['step'] == '95' && $optdata['step'] == '85') ) return;
	if($acinsdata['npay_order_id'] && !$acinsdata['deposit_date']) {
		//네이버페이 결제일이 없으면 npay결제일 또는 수집일을 기준으로
		$optdata['deposit_date'] = ($acinsdata['npay_order_pay_date'])?$acinsdata['npay_order_pay_date']:$acinsdata['regist_date'];
	}

	$optdata['account_type']		= "order";
	$optdata['order_type']			= "option";
	$optdata['account_target']		= get_account_target($acinsdata, $optdata);//정산대상(매출/정산)
	
	$optdata['order_type_view'] 	= $CI->accountallmodel->order_type_ar[$optdata['order_type']];
	$optdata['order_form_seq']		= $optdata['item_option_seq'];
	$optdata['provider_name']		= ($optdata['provider_name'])?$optdata['provider_name']:$acinsdata['provider_name'];
	/**
	사용적립금/이머니/에누리
	**/
	$optdata['out_emoney_use']		= ($optdata['emoney_sale_unit']*$optdata['ea'])+$optdata['emoney_sale_rest'];
	$optdata['out_cash_use']		= ($optdata['cash_sale_unit']*$optdata['ea'])+$optdata['cash_sale_rest'];
	$optdata['out_enuri_use']		= ($optdata['enuri_sale_unit']*$optdata['ea'])+$optdata['enuri_sale_rest'];
	$optdata['out_npay_point_use']	= ($optdata['npay_point_sale_unit']*$optdata['ea'])+$optdata['npay_point_sale_rest'];

	/**
	할인항목별 처리시작
	**/
	if($optdata['multi_sale'] && !$optdata['multi_sale_unit'] )		$optdata['multi_sale_unit']	= $optdata['multi_sale'];
	if($optdata['event_sale'] && !$optdata['event_sale_unit'] )		$optdata['event_sale_unit']	= $optdata['event_sale'];
	if($optdata['member_sale'] && !$optdata['member_sale_unit'] )	$optdata['member_sale_unit']	= $optdata['member_sale'];

	acc_promotion_sales_unit('emoney',	$optdata['emoney_sale_unit'],	$optdata['emoney_sale_provider'],		$optdata);
	acc_promotion_sales_unit('cash',	$optdata['cash_sale_unit'],		$optdata['cash_sale_provider'],			$optdata);
	acc_promotion_sales_unit('enuri',	$optdata['enuri_sale_unit'],	$optdata['enuri_sale_provider'],		$optdata);
	acc_promotion_sales_unit('npay_point',$optdata['npay_point_sale_unit'],$optdata['npay_point_sale_provider'],$optdata);

	acc_promotion_sales_unit('multi',	$optdata['multi_sale_unit'],	$optdata['multi_sale_provider'],	$optdata);
	acc_promotion_sales_unit('event',	$optdata['event_sale_unit'],	$optdata['event_sale_provider'],	$optdata);
	acc_promotion_sales_unit('member',	$optdata['member_sale_unit'],	$optdata['member_sale_provider'],	$optdata);
	acc_promotion_sales_unit('coupon',	$optdata['coupon_sale_unit'],	$optdata['coupon_sale_provider'],	$optdata);
	acc_promotion_sales_unit('fblike',	$optdata['fblike_sale_unit'],	$optdata['fblike_sale_provider'],	$optdata);
	acc_promotion_sales_unit('mobile',	$optdata['mobile_sale_unit'],	$optdata['mobile_sale_provider'],	$optdata);
	acc_promotion_sales_unit('code',	$optdata['code_sale_unit'],		$optdata['code_sale_provider'],		$optdata);
	acc_promotion_sales_unit('referer',	$optdata['referer_sale_unit'],	$optdata['referer_sale_provider'],	$optdata);
	/**
	할인항목별 처리끝
	**/

	/**
	** 할인부담금 시작
	$optdata['salescost_admin_sales'] = $optdata['salescost_event'] + $optdata['salescost_event_rest']
	   + $optdata['salescost_multi'] + $optdata['salescost_multi_rest']
	   + 
	$optdata['salescost_provider_sales'] =    $optdata['salescost_event_provider'] + $optdata['salescost_event_provider_rest']
	   + $optdata['salescost_multi_provider'] + $optdata['salescost_multi_provider_rest']
	   + 
	$salescost_sales =   $optdata['multi_sale'] + $optdata['multi_sale_rest']
												   + $optdata['event_sale'] + $optdata['event_sale_rest']
												   + 
	**/
	// 본사 부담금
	$optdata['salescost_admin_promotion']	= $optdata['salescost_emoney'] + $optdata['salescost_emoney_rest']
											   + $optdata['salescost_cash'] + $optdata['salescost_cash_rest']
											   + $optdata['salescost_enuri'] + $optdata['salescost_enuri_rest'];
											  // + $optdata['salescost_npay_point'] + $optdata['salescost_npay_point_rest'];
	$optdata['salescost_admin_sales'] = $optdata['salescost_event'] + $optdata['salescost_event_rest']
											   + $optdata['salescost_multi'] + $optdata['salescost_multi_rest']
											   + $optdata['salescost_member'] + $optdata['salescost_member_rest']
											   + $optdata['salescost_coupon'] + $optdata['salescost_coupon_rest']
											   + $optdata['salescost_fblike'] + $optdata['salescost_fblike_rest']
											   + $optdata['salescost_mobile'] + $optdata['salescost_mobile_rest']
											   + $optdata['salescost_code'] + $optdata['salescost_code_rest']
											   + $optdata['salescost_referer'] + $optdata['salescost_referer_rest'];
	$optdata['salescost_admin']				= $optdata['salescost_admin_promotion'] + $optdata['salescost_admin_sales'];

	//입점사 부담금
	$optdata['salescost_provider_promotion']= $optdata['salescost_emoney_provider'] + $optdata['salescost_emoney_provider_rest']
											   + $optdata['salescost_cash_provider'] + $optdata['salescost_cash_provider_rest']
											   + $optdata['salescost_enuri_provider'] + $optdata['salescost_enuri_provider_rest'];
											  // + $optdata['salescost_npay_point_provider'] + $optdata['salescost_npay_point_provider_rest'];
	$optdata['salescost_provider_sales'] =    $optdata['salescost_event_provider'] + $optdata['salescost_event_provider_rest']
											   + $optdata['salescost_multi_provider'] + $optdata['salescost_multi_provider_rest']
											   + $optdata['salescost_member_provider'] + $optdata['salescost_member_provider_rest']
											   + $optdata['salescost_coupon_provider'] + $optdata['salescost_coupon_provider_rest']
											   + $optdata['salescost_fblike_provider'] + $optdata['salescost_fblike_provider_rest']
											   + $optdata['salescost_mobile_provider'] + $optdata['salescost_mobile_provider_rest']
											   + $optdata['salescost_code_provider'] + $optdata['salescost_code_provider_rest']
											   + $optdata['salescost_referer_provider'] + $optdata['salescost_referer_provider_rest'];
	$optdata['salescost_provider']			= $optdata['salescost_provider_promotion'] + $optdata['salescost_provider_sales'];

	// 부담금 합계
	$optdata['acc_promotion_total']			= ($optdata['salescost_admin_promotion']) + ($optdata['salescost_provider_promotion']); 
	$optdata['acc_sale_total']				= $optdata['salescost_admin_sales'] + $optdata['salescost_provider_sales'];
	$optdata['salescost_total']				= $optdata['acc_promotion_total'] + $optdata['acc_sale_total'];
	/**
	** 할인부담금 끝
	**/

	/**
	정산계산식 수동처리
	**/
	// 기본통화에 맞춰서 cutting 처리 추가 :: 2018-07-24 pjw
	$optdata['price']		= get_cutting_price($optdata['price']);
	$optdata['org_price']	= get_cutting_price($optdata['org_price']);
	$optdata['sales_price']	= get_cutting_price($optdata['price']*$optdata['ea']);		//총 결제금액
	$optdata['sale_price']	= get_cutting_price($optdata['org_price']*$optdata['ea']);	//총 판매금액

	if( $CI->accountallmodel->account_fee_ar['goods'] ) {//상품별 수수료 적용시
		$acc_unit_payprice		= (int)$optdata['price'] - $optdata['salescost_total'];//실결제금액(단가)
		$opt_price_tmp			= (int)$optdata['price'] - $optdata['salescost_provider'];//정산대상금액

		$acc_charge_str = "";
		if($optdata['commission_type'] == 'SACO' || $optdata['commission_type'] == ''){
			$opt_price = $opt_price_tmp;
			//수수료 방식 정산
			if($optdata['price']) {
				## 이벤트 기간 입점사 판매 수수료 계산
				if ($optdata['provider_seq'] > 1 && $optdata['event']['event_seq']) {
					if ($optdata['event']['saller_rate_type']==1) {
						$optdata['commission_rate'] = $optdata['event']['saller_rate'];
					} else if ($optdata['event']['saller_rate_type']==2) {
						// 이벤트 기간 입점사 판매 수수료 계산 수정
						$optdata['commission_rate'] = (float) ( $optdata['commission_rate'] + $optdata['event']['saller_rate'] );
					}
				}elseif ($optdata['provider_seq'] == 1){
					$optdata['commission_rate'] = 100;
				}
				//$commission_price_tmp = $optdata['price']*(100-$optdata['commission_rate'])/100;
				$acc_charge_str			= $optdata['commission_rate']."%";
				if($optdata['commission_rate']) {
					$commission_price_tmp	= $opt_price*(100-$optdata['commission_rate'])/100;
					$sales_unit_feeprice	= $opt_price*($optdata['commission_rate'])/100;//수수료(단가)
				}else{
					$commission_price_tmp	= $optdata['price'];
					$sales_unit_feeprice	= 0;
				}
			}
			//debug_var($sales_unit_feeprice."=>".$acc_unit_payprice." - ".$commission_price_tmp);
		}else{
			$opt_price = $acc_unit_payprice;
			//공급가 방식 정산
			if($optdata['commission_type'] == 'SUPR'){
				$commission_price_tmp	= $optdata['commission_rate'] - $optdata['salescost_provider'];
				$sales_unit_feeprice	= $opt_price - $commission_price_tmp;//수수료단가
			}else{
				$commission_price_tmp	= ((int)$optdata['consumer_price'] * $optdata['commission_rate'] /100) - $optdata['salescost_provider'];
				$sales_unit_feeprice	= $opt_price - $commission_price_tmp;//수수료단가
			}
			//debug_var($sales_unit_feeprice."=>".$acc_unit_payprice." - ".$commission_price_tmp);
		}//commission_rate, commission_type 저장됨

		$commission_price_tmp				= floor($commission_price_tmp);
		$commission_price					= $commission_price_tmp;//단품으로 계산 sales_unit_feeprice
		$sales_unit_minfee					= 0;
		//debug_Var($commission_price);
		if($commission_price < 0) $commission_price = 0;
		$optdata['commission_price']		= $commission_price;									//개당 정산금액
		//$optdata['commission_price_rest']	= $commission_price_rest;								//개당 정산금액-짜투리
		$optdata['sales_unit_feeprice']		= $sales_unit_feeprice;									//정산 수수료금액-개당
		$optdata['sales_unit_minfee']		= $sales_unit_minfee;									//정산 추가수수료 개당(+)
		$optdata['sales_unit_payprice']		= $acc_unit_payprice;									//실 결제액 (개당)

		$optdata['commission_text']			= $opt_price.
												"-".$sales_unit_feeprice.
												"-".$sales_unit_minfee.
												"=".$commission_price." ".$acc_charge_str." ";			//정산계산식 상세설명

	}elseif($CI->accountallmodel->account_fee_ar['pg']){//강원마트전용 결제수수료
		//엑셀그대로 적용되기 때문에 검증용

		$optdata['npay_point_unit_feeprice'] = 0;
		if($optdata['npay_point_sale_unit']){
			$npay_point_unit_feeprice				= acc_string_floor(($optdata['npay_point_sale_unit'] * $CI->accountallmodel->npay_point_paycharge['commission_rate']) / 100,$acinsdata['pg']);
			$optdata['npay_point_unit_feeprice']	= $npay_point_unit_feeprice;
			$npay_point_feeprice_rest				= $optdata['out_npay_point_use']-($npay_point_unit_feeprice*$optdata['ea']);
			$optdata['npay_point_feeprice_rest']	= ($npay_point_feeprice_rest);
		}
		$sales_unit_minfee = 0;
		if($paycharge['min_fee'] > 0){
			$tmp_acc_unit_mincharge = $paycharge['min_fee'] * $optdata['sale_ratio']/100;
			$sales_unit_minfee		= acc_string_floor(($tmp_acc_unit_mincharge / $optdata['ea']), $acinsdata['pg']);
		}
		$acc_unit_payprice			= $optdata['price'] - $optdata['salescost_admin'];//$optdata['salescost_total']
		//$acc_unit_payprice		= $acc_unit_payprice / $optdata['ea']; //■ B 실 결제액 (개당)
		$sales_unit_feeprice		= acc_string_floor(($acc_unit_payprice * $paycharge['commission_rate'] / 100), 'kakaopay'); //■ C 수수료
		$acc_charge_str = "";
		if( $paycharge['commission_rate'] > 0)					$acc_charge_str	.= $paycharge['commission_rate']."%";
		if( $acc_charge_str !='' && $paycharge['min_fee'] > 0)	$acc_charge_str	.= " + ";
		if( $paycharge['min_fee'] > 0)							$acc_charge_str	.= $paycharge['min_fee']."원 (개당 {$sales_unit_minfee}원)";

		$tot_commission_unit				= $sales_unit_feeprice + $sales_unit_minfee;// + $optdata['salescost_provider'];//개당
		$commission_price					= $acc_unit_payprice - $tot_commission_unit;	//개당 임시정산 - 수수료합계
		$commission_price					= floor($commission_price);// 정산가 소수점 버림 처리
		if($commission_price < 0)			$commission_price = 0;
		$optdata['commission_rate']			= $paycharge['commission_rate'];				//수수료율
		$optdata['commission_price']		= $commission_price;							//개당 정산금액
		$optdata['sales_unit_feeprice']		= $sales_unit_feeprice;							//정산 수수료금액-개당
		$optdata['sales_unit_minfee']		= $sales_unit_minfee;							//정산 추가수수료 개당(+)
		$optdata['sales_unit_payprice']		= $acc_unit_payprice;							//실 결제액 (개당)
		
		$optdata['commission_text']			= $optdata['price']." - ".$optdata['salescost_admin'].
												"-".$sales_unit_feeprice.
												"-".$sales_unit_minfee.
												"=".$commission_price." ".$acc_charge_str." ";			//정산계산식 상세설명 
												//"-".$optdata['salescost_provider'].
	}
	/**
	정산계산식 수동처리
	**/
	
	return $optdata;
}

/*
* 정산/매출 추가옵션정보 추출
 * #acinsdata 주문정보
 * #subdata 추가옵션정보
 * #paycharge 전자결제정보
 * #cal 매출/정산 구분
 * @param 
*/
function account_ins_suboption_ck($acinsdata, $subdata,$paycharge, $cal=null ) {
	$CI =& get_instance();
	if( $subdata['step'] == '95' || $subdata['step'] == '99' ) return;
	//$subdata = array_merge($acinsdata,$subdata);

	//네이버페이 미입금취소(API)로 옵션상태는 주문무효'95'이면서 주문상태는 결제취소'85'는 예외처리 
	if($acinsdata['npay_order_id'] && ($subdata['step'] == '95' && $subdata['step'] == '85')) return;
	if($acinsdata['npay_order_id'] && !$acinsdata['deposit_date']) {
		//네이버페이 결제일이 없으면 npay결제일 또는 수집일을 기준으로
		$subdata['deposit_date'] = ($acinsdata['npay_order_pay_date'])?$acinsdata['npay_order_pay_date']:$acinsdata['regist_date'];
	}

	$subdata['account_type']		= "order";
	$subdata['order_type']			= "suboption";
	$subdata['account_target']		= get_account_target($acinsdata, $subdata);//정산대상(매출/정산)
	$subdata['order_type_view'] 	= $CI->accountallmodel->order_type_ar[$subdata['order_type']];
	$subdata['order_form_seq']		= $subdata['item_suboption_seq'];
	$subdata['provider_name']		= ($subdata['provider_name'])?$subdata['provider_name']:$acinsdata['provider_name'];

	/**
	사용적립금/이머니/에누리
	**/
	$subdata['out_emoney_use']		= ($subdata['emoney_sale_unit']*$subdata['ea'])+$subdata['emoney_sale_rest'];
	$subdata['out_cash_use']		= ($subdata['cash_sale_unit']*$subdata['ea'])+$subdata['cash_sale_rest'];
	$subdata['out_enuri_use']		= ($subdata['enuri_sale_unit']*$subdata['ea'])+$subdata['enuri_sale_rest'];
	$subdata['out_npay_point_use']	= ($subdata['npay_point_sale_unit']*$subdata['ea'])+$subdata['npay_point_sale_rest'];

	/**
	할인항목별 처리시작
	**/
	if($subdata['member_sale'] && !$subdata['member_sale_unit'] )	$subdata['member_sale_unit']	= $subdata['member_sale'];

	acc_promotion_sales_unit('emoney',	$subdata['emoney_sale_unit'],	$subdata['emoney_sale_provider'],		$subdata);
	acc_promotion_sales_unit('cash',	$subdata['cash_sale_unit'],		$subdata['cash_sale_provider'],			$subdata);
	acc_promotion_sales_unit('enuri',	$subdata['enuri_sale_unit'],	$subdata['enuri_sale_provider'],		$subdata);
	acc_promotion_sales_unit('npay_point',$subdata['npay_point_sale_unit'],$subdata['npay_point_sale_provider'],	$subdata);

	acc_promotion_sales_unit('multi',	$subdata['multi_sale_unit'],	$subdata['multi_sale_provider'],	$subdata);
	acc_promotion_sales_unit('event',	$subdata['event_sale_unit'],	$subdata['event_sale_provider'],	$subdata);
	acc_promotion_sales_unit('member',	$subdata['member_sale_unit'],	$subdata['member_sale_provider'],	$subdata);
	acc_promotion_sales_unit('coupon',	$subdata['coupon_sale_unit'],	$subdata['coupon_sale_provider'],	$subdata);
	acc_promotion_sales_unit('fblike',	$subdata['fblike_sale_unit'],	$subdata['fblike_sale_provider'],	$subdata);
	acc_promotion_sales_unit('mobile',	$subdata['mobile_sale_unit'],	$subdata['mobile_sale_provider'],	$subdata);
	acc_promotion_sales_unit('code',	$subdata['code_sale_unit'],		$subdata['code_sale_provider'],		$subdata);
	acc_promotion_sales_unit('referer',	$subdata['referer_sale_unit'],	$subdata['referer_sale_provider'],	$subdata);

	/**
	할인항목별 처리끝
	**/

	/**
	** 할인부담금 시작
	$subdata['salescost_admin_sales']		= $subdata['salescost_event'] + $subdata['salescost_event_rest']
											   + $subdata['salescost_multi'] + $subdata['salescost_multi_rest']
											   + 
	$subdata['salescost_provider_sales']		= $subdata['salescost_event_provider'] + $subdata['salescost_event_provider_rest']
												   + $subdata['salescost_multi_provider'] + $subdata['salescost_multi_provider_rest']
												   + 
	$salescost_sales		= $subdata['multi_sale'] + $subdata['multi_sale_rest']
													   + $subdata['event_sale'] + $subdata['event_sale_rest']
													   + 
	
	**/
	## 본사 부담금
	$subdata['salescost_admin_promotion']	= $subdata['salescost_emoney'] + $subdata['salescost_emoney_rest']
											   + $subdata['salescost_cash'] + $subdata['salescost_cash_rest']
											   + $subdata['salescost_enuri'] + $subdata['salescost_enuri_rest'];
											   //+ $subdata['salescost_npay_point'] + $subdata['salescost_npay_point_rest'];
	$subdata['salescost_admin_sales']		= $subdata['salescost_event'] + $subdata['salescost_event_rest']
											   + $subdata['salescost_multi'] + $subdata['salescost_multi_rest']
											   + $subdata['salescost_member'] + $subdata['salescost_member_rest']
											   + $subdata['salescost_coupon'] + $subdata['salescost_coupon_rest']
											   + $subdata['salescost_fblike'] + $subdata['salescost_fblike_rest']
											   + $subdata['salescost_mobile'] + $subdata['salescost_mobile_rest']
											   + $subdata['salescost_code'] + $subdata['salescost_code_rest']
											   + $subdata['salescost_referer'] + $subdata['salescost_referer_rest'];
	$subdata['salescost_admin']				= $subdata['salescost_admin_promotion'] + $subdata['salescost_admin_sales'];

	//입점사 부담금
	$subdata['salescost_provider_promotion']	= $subdata['salescost_emoney_provider'] + $subdata['salescost_emoney_provider_rest']
												   + $subdata['salescost_cash_provider'] + $subdata['salescost_cash_provider_rest']
												   + $subdata['salescost_enuri_provider'] + $subdata['salescost_enuri_provider_rest'];
												  // + $subdata['salescost_npay_point_provider'] + $subdata['salescost_npay_point_provider_rest'];
	$subdata['salescost_provider_sales']		= $subdata['salescost_event_provider'] + $subdata['salescost_event_provider_rest']
												   + $subdata['salescost_multi_provider'] + $subdata['salescost_multi_provider_rest']
												   + $subdata['salescost_member_provider'] + $subdata['salescost_member_provider_rest']
												   + $subdata['salescost_coupon_provider'] + $subdata['salescost_coupon_provider_rest']
												   + $subdata['salescost_fblike_provider'] + $subdata['salescost_fblike_provider_rest']
												   + $subdata['salescost_mobile_provider'] + $subdata['salescost_mobile_provider_rest']
												   + $subdata['salescost_code_provider'] + $subdata['salescost_code_provider_rest']
												   + $subdata['salescost_referer_provider'] + $subdata['salescost_referer_provider_rest'];
	$subdata['salescost_provider']				= $subdata['salescost_provider_promotion'] + $subdata['salescost_provider_sales'];

	// 부담금 합계
	$subdata['acc_promotion_total']				= ($subdata['salescost_admin_promotion']) + ($subdata['salescost_provider_promotion']); 
	$subdata['acc_sale_total']					= $subdata['salescost_admin_sales'] + $subdata['salescost_provider_sales'];
	$subdata['salescost_total']					= $subdata['acc_promotion_total'] + $subdata['acc_sale_total'];
	/**
	** 할인부담금 끝
	**/

	/**
	정산계산식 수동처리
	**/
	// 기본통화에 맞춰서 cutting 처리 추가 :: 2018-07-24 pjw
	$subdata['price']		= get_cutting_price($subdata['price']);
	$subdata['org_price']	= get_cutting_price($subdata['org_price']);
	$subdata['sales_price']	= get_cutting_price($subdata['price']*$subdata['ea']);			//총 결제금액
	$subdata['sale_price']	= get_cutting_price($subdata['org_price']*$subdata['ea']);		//총 판매금액

	if( $CI->accountallmodel->account_fee_ar['goods'] ) {//상품별 수수료 적용시
		$acc_unit_payprice		= (int)$subdata['price'] - $subdata['salescost_total'];//실결제금액(단가)
		$subopt_price_tmp		= (int)$subdata['price'] - $subdata['salescost_provider'];

		$acc_charge_str = "";
		if($subdata['commission_type'] == 'SACO' || $subdata['commission_type'] == ''){
			$sub_price = $subopt_price_tmp;
			//수수료 방식 정산
			if($subdata['price']) {
				## 이벤트 기간 입점사 판매 수수료 계산
				if ($subdata['provider_seq'] > 1 && $subdata['event']['event_seq']) {
					if ($subdata['event']['saller_rate_type']==1) {
						$subdata['commission_rate'] = $subdata['event']['saller_rate'];
					} else if ($subdata['event']['saller_rate_type']==2) {
						// 이벤트 기간 입점사 판매 수수료 계산 수정
						$subdata['commission_rate'] = (float) ( $subdata['commission_rate'] + $subdata['event']['saller_rate'] );
					}
				}elseif ($subdata['provider_seq'] == 1){
					$subdata['commission_rate'] = 100;
				}
				//$commission_price_tmp = $subdata['price']*(100-$subdata['commission_rate'])/100;
				$acc_charge_str			= $subdata['commission_rate']."%";
				
				$commission_price_tmp	= $sub_price*(100-$subdata['commission_rate'])/100;
				$sales_unit_feeprice	= $sub_price - $commission_price_tmp;//수수료(단가)
			}
		}else{
			$sub_price = $acc_unit_payprice;
			//공급가 방식 정산
			if($subdata['commission_type'] == 'SUPR'){
				$commission_price_tmp	= $subdata['commission_rate'] - $subdata['salescost_provider'];
				$sales_unit_feeprice	= $sub_price - $commission_price_tmp;//수수료단가
			}else{
				$commission_price_tmp	= ((int)$subdata['consumer_price'] * $subdata['commission_rate'] /100) - $subdata['salescost_provider'];
				$sales_unit_feeprice	= $sub_price - $commission_price_tmp;//수수료단가
			}
		}//commission_rate, commission_type 저장됨

		$commission_price_tmp				= floor($commission_price_tmp);
		$commission_price					= $commission_price_tmp;//단품으로 계산
		$sales_unit_minfee					= 0;
		if($commission_price < 0) $commission_price = 0;
		$subdata['commission_price']		= $commission_price;									//개당 정산금액
		$subdata['sales_unit_feeprice']		= $sales_unit_feeprice;									//정산 수수료금액-개당
		$subdata['sales_unit_minfee']		= $sales_unit_minfee;									//정산 추가수수료 개당(+)
		$subdata['sales_unit_payprice']		= $acc_unit_payprice;									//실 결제액 (개당)

		$subdata['commission_text']			= $sub_price.
												"-".$sales_unit_feeprice.
												"-".$sales_unit_minfee.
												"=".$commission_price." ".$acc_charge_str." ";			//정산계산식 상세설명

	}elseif($CI->accountallmodel->account_fee_ar['pg']){//강원마트전용 결제수수료
		//엑셀그대로 적용되기 때문에 검증용

		$subdata['npay_point_unit_feeprice'] = 0;
		if($subdata['npay_point_sale_unit']){
			$npay_point_unit_feeprice				= acc_string_floor(($subdata['npay_point_sale_unit'] * $CI->accountallmodel->npay_point_paycharge['commission_rate']) / 100, 'kakaopay');
			$subdata['npay_point_unit_feeprice']	= $npay_point_unit_feeprice;
			$npay_point_feeprice_rest				= $subdata['out_npay_point_use']-($npay_point_unit_feeprice*$subdata['ea']);
			$subdata['npay_point_feeprice_rest']	= ($npay_point_feeprice_rest);
		}

		$sales_unit_minfee = 0;
		if($paycharge['min_fee'] > 0){
			$tmp_acc_unit_mincharge = $paycharge['min_fee'] * $subdata['sale_ratio']/100;
			$sales_unit_minfee = acc_string_floor(($tmp_acc_unit_mincharge / $subdata['ea']),$acinsdata['pg']);
		}
		$acc_unit_payprice				= $subdata['price'] - $subdata['salescost_admin'];//$optdata['salescost_total']
		//$acc_unit_payprice			= $acc_unit_payprice / $subdata['ea']; //■ B 실 결제액 (개당)
		$sales_unit_feeprice			= acc_string_floor(($acc_unit_payprice * $paycharge['commission_rate'] / 100), 'kakaopay'); //■ C 수수료
		$acc_charge_str = "";
		if( $paycharge['commission_rate'] > 0)					$acc_charge_str	.= $paycharge['commission_rate']."%";
		if( $acc_charge_str !='' && $paycharge['min_fee'] > 0)	$acc_charge_str	.= " + ";
		if( $paycharge['min_fee'] > 0)							$acc_charge_str	.= $paycharge['min_fee']."원 (개당 {$sales_unit_minfee}원)";

		$tot_commission_unit				= $sales_unit_feeprice + $sales_unit_minfee;// + $subdata['salescost_provider'];//개당
		$commission_price					= $acc_unit_payprice - $tot_commission_unit;	//개당 임시정산 - 수수료합계
		$commission_price					= floor($commission_price);// 정산가 소수점 버림 처리
		if($commission_price < 0)			$commission_price = 0;
		$subdata['commission_rate']			= $paycharge['commission_rate'];			//비율
		$subdata['commission_price']		= $commission_price;						//개당 정산금액
		$subdata['sales_unit_feeprice']		= $sales_unit_feeprice;						//정산 수수료금액-개당
		$subdata['sales_unit_minfee']		= $sales_unit_minfee;						//정산 추가수수료 개당(+)
		$subdata['sales_unit_payprice']		= $acc_unit_payprice;						//실 결제액 (개당)

		$subdata['commission_text']			= $subdata['price']." - ".$subdata['salescost_admin'].
												"-".$sales_unit_feeprice.
												"-".$sales_unit_minfee.
												"=".$commission_price." ".$acc_charge_str." ";				//정산계산식 상세설명
												//"-".$subdata['salescost_provider'].
	}
	/**
	정산계산식 수동처리
	**/
	
	return $subdata;
}
/*
* 정산/매출 배송정보 추출
 * #acinsdata	주문정보
 * #shipping	배송정보
 * #paycharge	전자결제정보
 * #cal			정산 구분
 * @param 
*/
function account_ins_shipping_ck($acinsdata, $shipping, $paycharge, $cal=null ) {
	$CI =& get_instance();

	//$shipping = array_merge($acinsdata,$shipping);
	if($acinsdata['npay_order_id'] && !$acinsdata['deposit_date']) {
		//네이버페이 결제일이 없으면 npay결제일 또는 수집일을 기준으로
		$shipping['deposit_date'] = ($acinsdata['npay_order_pay_date'])?$acinsdata['npay_order_pay_date']:$acinsdata['regist_date'];
	}

	$shipping['account_type']		= "order";
	$shipping['order_type']			= "shipping";
	$shipping['order_goods_kind']	= "shipping";
	$shipping['account_target']		= get_account_target($acinsdata, $shipping);//정산대상(매출/정산)
	$shipping['order_type_view'] 	= $CI->accountallmodel->order_type_ar[$shipping['order_type']];
	$shipping['item_option_seq']	= $shipping['item_option_seq'];
	$shipping['order_form_seq']		= $shipping['shipping_seq'];
	$shipping['order_goods_name']	= "";
	$shipping['goods_code']			= '';
	//$shipping['mstatus'] 			= $CI->arr_step[$acinsdata['step']];
	$shipping['ea']					= 1;
	$shipping['ac_ea']				= 1;
	$shipping['exp_ea']				= 1;
	$shipping['commission_type']	= "SACO";
	$shipping['commission_rate']	= ($shipping['shipping_provider_seq'] == 1) ? 100 : $shipping['shipping_charge'];

	//네이버페이 주문건 prepay_info 값이 없을때 배송방법과 통합 :: 2018-07-16 lkh
	if(!$shipping['prepay_info']) $shipping['prepay_info'] = $shipping['shipping_method'];

	// 배송비합 : 일반 + 개별
	unset($shipping_tot);
	//if($shipping['shipping_method']=='delivery'){
	if($shipping['shipping_method']!='direct_store' && $shipping['prepay_info']=='delivery'){
		$shipping_tot['basic_cost']				= $shipping['shipping_cost'];
		//$shipping_tot['add_shipping_cost']		= $shipping['add_delivery_cost'];
	}

	if(preg_match( '/each_delivery/',$shipping['shipping_method'])){
		$shipping_tot['goods_cost']				= $shipping['delivery_cost'];//$shipping['goods_shipping_cost'];
		$shipping_tot['add_shipping_cost']		= $shipping['add_delivery_cost'];
	}
	$shipping['sales_price'] = $shipping_tot['basic_cost'] + $shipping_tot['goods_cost'] + $shipping_tot['add_shipping_cost'];
	//debug_var($shipping['sales_price']." = ".$shipping_tot['basic_cost']." + ".$shipping_tot['goods_cost']." + ".$shipping_tot['add_shipping_cost']);
	$shipping['sale_price']	= $shipping['sales_price'];

	if($shipping['sales_price']) 
	{
		/**
		사용적립금/이머니/에누리 계산식
		**/
		$shipping['out_emoney_use']		= $shipping['emoney_sale_unit']+$shipping['emoney_sale_rest'];
		$shipping['out_cash_use']		= $shipping['cash_sale_unit']+$shipping['cash_sale_rest'];
		$shipping['out_enuri_use']		= $shipping['enuri_sale_unit']+$shipping['enuri_sale_rest'];
		$shipping['out_npay_point_use']	= $shipping['npay_point_sale_unit']+$shipping['npay_point_sale_rest'];
		
		//네이밍 매칭
		$shipping['coupon_sale_unit']	= $shipping['shipping_coupon_sale'];
		$shipping['code_sale_unit']		= $shipping['shipping_promotion_code_sale'];

		/**
		할인항목별 처리
		**/
		acc_promotion_sales_unit('emoney',		$shipping['emoney_sale_unit'],	$shipping['emoney_sale_provider'],		$shipping);
		acc_promotion_sales_unit('cash',		$shipping['cash_sale_unit'],	$shipping['cash_sale_provider'],		$shipping);
		acc_promotion_sales_unit('enuri',		$shipping['enuri_sale_unit'],	$shipping['enuri_sale_provider'],		$shipping);
		acc_promotion_sales_unit('npay_point',	$shipping['npay_point_sale_unit'],$shipping['npay_point_sale_provider'],$shipping);

		acc_promotion_sales_unit('coupon',		$shipping['shipping_coupon_sale'],			$shipping['coupon_sale_provider'],		$shipping);
		acc_promotion_sales_unit('code',		$shipping['shipping_promotion_code_sale'],	$shipping['code_sale_provider'],		$shipping);
		/**
		할인항목별 처리끝
		**/

		/**
		** 할인부담금 시작
		**/
		// 본사 부담금
		$shipping['salescost_admin_promotion']		= $shipping['salescost_emoney'] + $shipping['salescost_emoney_rest']
													   + $shipping['salescost_cash'] + $shipping['salescost_cash_rest']
													   + $shipping['salescost_enuri'] + $shipping['salescost_enuri_rest'];
		$shipping['salescost_admin_sales']			= $shipping['salescost_coupon'] + $shipping['salescost_coupon_rest']
													   + $shipping['salescost_code'] + $shipping['salescost_code_rest'];
		$shipping['salescost_admin']				= $shipping['salescost_admin_promotion'] + $shipping['salescost_admin_sales'];

		//입점사 부담금
		$shipping['salescost_provider_promotion']	= $shipping['salescost_emoney_provider'] + $shipping['salescost_emoney_provider_rest']
													   + $shipping['salescost_cash_provider'] + $shipping['salescost_cash_provider_rest']
													   + $shipping['salescost_enuri_provider'] + $shipping['salescost_enuri_provider_rest'];
		$shipping['salescost_provider_sales']		= $shipping['salescost_coupon_provider'] + $shipping['salescost_coupon_provider_rest']
													   + $shipping['salescost_code_provider'] + $shipping['salescost_code_provider_rest'];
		$shipping['salescost_provider']				= $shipping['salescost_provider_promotion'] + $shipping['salescost_provider_sales'];
		
		// 부담금 합계
		$shipping['acc_promotion_total']			= ($shipping['salescost_admin_promotion']) + ($shipping['salescost_provider_promotion']);
		$shipping['acc_sale_total']					= $shipping['salescost_admin_sales'] + $shipping['salescost_provider_sales'];
		$shipping['salescost_total']				= $shipping['acc_promotion_total'] + $shipping['acc_sale_total'];
		/**
		** 할인부담금 끝
		**/
		$shipping['npay_point_unit_feeprice'] = 0;
		if($shipping['npay_point_sale_unit']){
			$npay_point_sale_unit					= $shipping['out_npay_point_use'];
			$npay_point_unit_feeprice				= acc_string_floor(($npay_point_sale_unit * $CI->accountallmodel->npay_point_paycharge['commission_rate']) / 100,$acinsdata['pg']);
			$shipping['npay_point_unit_feeprice']	= $npay_point_unit_feeprice;
			$npay_point_feeprice_rest				= $npay_point_sale_unit-($npay_point_unit_feeprice);
			$shipping['npay_point_feeprice_rest']	= ($npay_point_feeprice_rest);
		}

		/**
		정산계산식 수동처리
		**/
		if( $CI->accountallmodel->account_fee_ar['goods']) {//상품별 수수료 적용시
			// 배송비 수수료 추가
			$shipping_price_tmp					= (int)$shipping['sales_price'] - $shipping['salescost_provider'];//정산대상금액
			
			$acc_charge_str						= "";
			$acc_charge_str						= $shipping['commission_rate']."%";

			$shipping['price']					= $shipping['sales_price'];//상품단가
			//$shipping['price']					= $commission_price = $acc_unit_payprice = $shipping['sales_price'] - $shipping['salescost_admin'];//상품단가
			//$commission_price 					= $shipping['sales_price'] - $shipping['salescost_provider']; // 정산금액
			$commission_price_tmp				= $shipping_price_tmp*(100-$shipping['commission_rate'])/100;
			$sales_unit_feeprice				= $shipping_price_tmp*($shipping['commission_rate'])/100;//수수료(단가)

			$acc_unit_payprice					= $shipping['sales_price'] - $shipping['salescost_total']; // 실결제금액
			$sales_unit_minfee					= 0;

			$commission_price_tmp				= floor($commission_price_tmp);
			$commission_price					= $commission_price_tmp;//단품으로 계산 sales_unit_feeprice
			
			$shipping['org_price']				= $shipping['sales_price'];//상품의 판매가
			$shipping['consumer_price']			= $shipping['sales_price'];//개당 정가

			$shipping['commission_price']		= $commission_price;							//개당 정산금액
			$shipping['sales_unit_feeprice']	= $sales_unit_feeprice;							//정산 수수료금액-개당
			$shipping['sales_unit_minfee']		= $sales_unit_minfee;							//정산 추가수수료 개당(+)
			$shipping['sales_unit_payprice']	= $acc_unit_payprice;							//실 결제액 (개당)
			$shipping['commission_text']		= $shipping['sales_price'].
													"-".$sales_unit_feeprice.
													"-".$sales_unit_minfee.
													"=".$commission_price." ".$acc_charge_str."";			//정산계산식 상세설명

		}elseif($CI->accountallmodel->account_fee_ar['pg']){//강원마트전용 결제수수료
			//엑셀그대로 적용되기 때문에 검증용
			$sales_unit_minfee = 0;
			if($paycharge['min_fee'] > 0){
				$tmp_acc_unit_mincharge	= $paycharge['min_fee'] * $shipping['sale_ratio']/100;
				$sales_unit_minfee		= acc_string_floor(($tmp_acc_unit_mincharge / $shipping['ea']),$acinsdata['pg']);
			}
			$acc_unit_payprice			= $shipping['sales_price'] - $shipping['salescost_admin'];
			$acc_unit_payprice			= $acc_unit_payprice; //■ B 실 결제액 (개당) 
			$sales_unit_feeprice		= acc_string_floor(($acc_unit_payprice * $paycharge['commission_rate'] / 100), 'pg'); //■ C 수수료
			$acc_charge_str = "";
			if( $paycharge['commission_rate'] > 0)					$acc_charge_str	.= $paycharge['commission_rate']."%";
			if( $acc_charge_str !='' && $paycharge['min_fee'] > 0)	$acc_charge_str	.= " + ";
			if( $paycharge['min_fee'] > 0)							$acc_charge_str	.= $paycharge['min_fee']."원 (개당 {$sales_unit_minfee}원)";

			$tot_commission_unit			= $sales_unit_feeprice + $sales_unit_minfee;// + $shipping['salescost_provider'];//단
			$commission_price				= $acc_unit_payprice - $tot_commission_unit; //개당  임시정산 - 수수료합계
			$commission_price				= floor($commission_price);
			if($commission_price < 0)			$commission_price = 0;

			$shipping['price']				= $shipping['sales_price'];//상품단가
			$shipping['org_price']			= $shipping['sales_price'];//상품의 판매가
			$shipping['consumer_price']		= $acc_unit_payprice;//개당 정가

			$shipping['commission_rate']		= $paycharge['commission_rate'];				//정산수수료율
			$shipping['commission_price']		= $commission_price;							//개당 정산금액
			$shipping['sales_unit_feeprice']	= $sales_unit_feeprice;							//정산 수수료금액-개당
			$shipping['sales_unit_minfee']		= $sales_unit_minfee;							//정산 추가수수료 개당(+)
			$shipping['sales_unit_payprice']	= $acc_unit_payprice;							//실 결제액 (개당)
			
			$shipping['commission_text']		= $shipping['sales_price']." - ".$shipping['salescost_admin'].
													"-".$sales_unit_feeprice.
													"-".$sales_unit_minfee.
													"=".$commission_price." ".$acc_charge_str."";			//정산계산식 상세설명
													//"-".$shipping['salescost_provider'].
		}
		//$shipping = array_merge($data_order,$shipping);
	}
	return $shipping;
}

/*
* 정산/매출 환불(배송비/추가배송)정보 추출
 * #acinsdata 환불상품정보(get_refund_item)
 * #refunddata 배송정보
 * #paycharge 전자결제정보
 * #cal 매출/정산 구분
 * @param 
*/
function account_ins_refund_ck($acinsdata, $refunddata) {
	$CI =& get_instance();

	$refunddata['account_type']		= "refund";	
	$refunddata['order_form_seq']	= $acinsdata['refund_item_seq'];

	/**
	사용적립금/이머니/에누리
	**/
	$refunddata['out_emoney_use']		= ($refunddata['emoney_sale_unit']*$refunddata['ea'])+$refunddata['emoney_sale_rest'];
	$refunddata['out_cash_use']			= ($refunddata['cash_sale_unit']*$refunddata['ea'])+$refunddata['cash_sale_rest'];
	$refunddata['out_enuri_use']		= ($refunddata['enuri_sale_unit']*$refunddata['ea'])+$refunddata['enuri_sale_rest'];
	$refunddata['out_npay_point_use']	= ($refunddata['npay_point_sale_unit']*$refunddata['ea'])+$refunddata['npay_point_sale_rest'];

	/**
	할인항목별 처리시작
	**/
	acc_promotion_sales_unit('emoney',	$refunddata['emoney_sale_unit'],	$refunddata['emoney_sale_provider'],		$refunddata);
	acc_promotion_sales_unit('cash',	$refunddata['cash_sale_unit'],		$refunddata['cash_sale_provider'],			$refunddata);
/* 이미 계산되어 있는 값을 이용하는데 필요없는 부분이라 삭제 처리 :: 2018-07-17 lkh
	acc_promotion_sales_unit('enuri',	$refunddata['enuri_sale_unit'],		$refunddata['enuri_sale_provider'],			$refunddata);
	acc_promotion_sales_unit('npay_point',$refunddata['npay_point_sale_unit'],$refunddata['npay_point_sale_provider'],$refunddata);

	acc_promotion_sales_unit('multi',	$refunddata['multi_sale_unit'],		$refunddata['multi_sale_provider'],		$refunddata);
	acc_promotion_sales_unit('event',	$refunddata['event_sale_unit'],		$refunddata['event_sale_provider'],		$refunddata);
	acc_promotion_sales_unit('member',	$refunddata['member_sale_unit'],	$refunddata['member_sale_provider'],	$refunddata);
	acc_promotion_sales_unit('coupon',	$refunddata['coupon_sale_unit'],	$refunddata['coupon_sale_provider'],	$refunddata);
	acc_promotion_sales_unit('fblike',	$refunddata['fblike_sale_unit'],	$refunddata['fblike_sale_provider'],	$refunddata);
	acc_promotion_sales_unit('mobile',	$refunddata['mobile_sale_unit'],	$refunddata['mobile_sale_provider'],	$refunddata);
	acc_promotion_sales_unit('code',	$refunddata['code_sale_unit'],		$refunddata['code_sale_provider'],		$refunddata);
	acc_promotion_sales_unit('referer',	$refunddata['referer_sale_unit'],	$refunddata['referer_sale_provider'],	$refunddata);
*/
	/**
	할인항목별 처리끝
	**/

	/**
	** 할인부담금 시작
	$refunddata['salescost_admin_sales'] = $refunddata['salescost_event'] + $refunddata['salescost_event_rest']
	   + $refunddata['salescost_multi'] + $refunddata['salescost_multi_rest']
	   + 
	$refunddata['salescost_provider_sales'] =    $refunddata['salescost_event_provider'] + $refunddata['salescost_event_provider_rest']
	   + $refunddata['salescost_multi_provider'] + $refunddata['salescost_multi_provider_rest']
	   + 
	$salescost_sales =   $refunddata['multi_sale'] + $refunddata['multi_sale_rest']
												   + $refunddata['event_sale'] + $refunddata['event_sale_rest']
												   + 
	**/
	## 본사 부담금
	$refunddata['salescost_admin_promotion']	= $refunddata['salescost_emoney'] + $refunddata['salescost_emoney_rest']
											   + $refunddata['salescost_cash'] + $refunddata['salescost_cash_rest']
											   + $refunddata['salescost_enuri'] + $refunddata['salescost_enuri_rest'];
											  // + $refunddata['salescost_npay_point'] + $refunddata['salescost_npay_point_rest'];
	$refunddata['salescost_admin_sales'] = $refunddata['salescost_event'] + $refunddata['salescost_event_rest']
											   + $refunddata['salescost_multi'] + $refunddata['salescost_multi_rest']
											   + $refunddata['salescost_member'] + $refunddata['salescost_member_rest']
											   + $refunddata['salescost_coupon'] + $refunddata['salescost_coupon_rest']
											   + $refunddata['salescost_fblike'] + $refunddata['salescost_fblike_rest']
											   + $refunddata['salescost_mobile'] + $refunddata['salescost_mobile_rest']
											   + $refunddata['salescost_code'] + $refunddata['salescost_code_rest']
											   + $refunddata['salescost_referer'] + $refunddata['salescost_referer_rest'];
	$refunddata['salescost_admin']				= $refunddata['salescost_admin_promotion'] + $refunddata['salescost_admin_sales'];

	//입점사 부담금
	$refunddata['salescost_provider_promotion']= $refunddata['salescost_emoney_provider'] + $refunddata['salescost_emoney_provider_rest']
											   + $refunddata['salescost_cash_provider'] + $refunddata['salescost_cash_provider_rest']
											   + $refunddata['salescost_enuri_provider'] + $refunddata['salescost_enuri_provider_rest'];
											 //  + $refunddata['salescost_npay_point_provider'] + $refunddata['salescost_npay_point_provider_rest'];
	$refunddata['salescost_provider_sales'] =    $refunddata['salescost_event_provider'] + $refunddata['salescost_event_provider_rest']
											   + $refunddata['salescost_multi_provider'] + $refunddata['salescost_multi_provider_rest']
											   + $refunddata['salescost_member_provider'] + $refunddata['salescost_member_provider_rest']
											   + $refunddata['salescost_coupon_provider'] + $refunddata['salescost_coupon_provider_rest']
											   + $refunddata['salescost_fblike_provider'] + $refunddata['salescost_fblike_provider_rest']
											   + $refunddata['salescost_mobile_provider'] + $refunddata['salescost_mobile_provider_rest']
											   + $refunddata['salescost_code_provider'] + $refunddata['salescost_code_provider_rest']
											   + $refunddata['salescost_referer_provider'] + $refunddata['salescost_referer_provider_rest'];
	$refunddata['salescost_provider']			= $refunddata['salescost_provider_promotion'] + $refunddata['salescost_provider_sales'];

	// 부담금 합계
	$refunddata['acc_promotion_total']			= ($refunddata['salescost_admin_promotion']) + ($refunddata['salescost_provider_promotion']); 
	$refunddata['acc_sale_total']				=  $refunddata['salescost_admin_sales'] + $refunddata['salescost_provider_sales'];
	$refunddata['salescost_total']				= $refunddata['acc_promotion_total'] + $refunddata['acc_sale_total'];
	/**
	** 할인부담금 끝
	**/

	/**
	정산계산식 수동처리
	**/
	//동일하게 처리

	$acc_unit_payprice_tmp					= acc_string_floor($refunddata['refund_goods_price'] / $refunddata['ea']); //■ 환불액 (개당)
	//$sales_unit_feeprice					= $acc_unit_payprice_tmp*($refundshipping['commission_rate'])/100;//수수료(단가)
	$refunddata['sales_unit_payprice']		= $acc_unit_payprice_tmp;											//실 결제액 (개당)
	//$refunddata['sales_unit_feeprice']		= $sales_unit_feeprice;												//수수료 단가
	/**
	정산계산식 수동처리
	**/

	return $refunddata;

}

/*
* 정산/매출 환불 추가배송정보 추출
 * #acinsdata 환불정보(get_refund)
 * #refundshipping 배송정보
 * #paycharge 전자결제정보
 * #cal 매출/정산 구분
 * @param 
*/
function account_ins_refundshipping_ck($acinsdata, $refundshipping) {
	$CI =& get_instance();

	$refundshipping['account_type']			= "refund";
	$refundshipping['order_form_seq']		= $acinsdata['refund_seq'];
	//$refundshipping['sales_price']			= $refundshipping['refund_delivery_price'];
	if($refundshipping['sales_price'] || $acinsdata['cancel_type'] == 'full') 
	{
		/**
		할인항목별 처리
		**/
		acc_promotion_sales_unit('emoney',		$refundshipping['emoney_sale_unit'],	$refundshipping['emoney_sale_provider'],	$refundshipping);
		acc_promotion_sales_unit('cash',		$refundshipping['cash_sale_unit'],		$refundshipping['cash_sale_provider'],		$refundshipping);
		acc_promotion_sales_unit('enuri',		$refundshipping['enuri_sale_unit'],		$refundshipping['enuri_sale_provider'],		$refundshipping);
/* 이미 계산되어 있는 값을 이용하는데 필요없는 부분이라 삭제 처리 :: 2018-07-17 lkh
		acc_promotion_sales_unit('npay_point',	$refundshipping['npay_point_sale_unit'],$refundshipping['npay_point_sale_provider'],$refundshipping);

		acc_promotion_sales_unit('coupon',		$refundshipping['shipping_coupon_sale'],		$refundshipping['coupon_sale_provider'],$refundshipping);
		acc_promotion_sales_unit('code',		$refundshipping['shipping_promotion_code_sale'],$refundshipping['code_sale_provider'],	$refundshipping);
*/
		/**
		할인항목별 처리끝
		**/

		/**
		** 할인부담금 시작
		**/
		## 본사 부담금
		$refundshipping['salescost_admin_promotion']	= $refundshipping['salescost_emoney'] + $refundshipping['salescost_emoney_rest']
														   + $refundshipping['salescost_cash'] + $refundshipping['salescost_cash_rest']
														   + $refundshipping['salescost_enuri'] + $refundshipping['salescost_enuri_rest'];
		$refundshipping['salescost_admin_sales']		= $refundshipping['salescost_coupon'] + $refundshipping['salescost_coupon_rest']
														   + $refundshipping['salescost_code'] + $refundshipping['salescost_code_rest'];
		$refundshipping['salescost_admin']				= $refundshipping['salescost_admin_promotion'] + $refundshipping['salescost_admin_sales'];

		//입점사 부담금
		$refundshipping['salescost_provider_promotion']	= $refundshipping['salescost_emoney_provider'] + $refundshipping['salescost_emoney_provider_rest']
														   + $refundshipping['salescost_cash_provider'] + $refundshipping['salescost_cash_provider_rest']
														   + $refundshipping['salescost_enuri_provider'] + $refundshipping['salescost_enuri_provider_rest'];
		$refundshipping['salescost_provider_sales']		= $refundshipping['salescost_coupon_provider'] + $refundshipping['salescost_coupon_provider_rest']
														   + $refundshipping['salescost_code_provider'] + $refundshipping['salescost_code_provider_rest'];
		$refundshipping['salescost_provider']			= $refundshipping['salescost_provider_promotion'] + $refundshipping['salescost_provider_sales'];

		// 부담금 합계
		$refundshipping['acc_promotion_total']			= ($refundshipping['salescost_admin_promotion']) + ($refundshipping['salescost_provider_promotion']);
		$refundshipping['acc_sale_total']				= $refundshipping['salescost_admin_sales'] + $refundshipping['salescost_provider_sales'];
		$refundshipping['salescost_total']				= $refundshipping['acc_promotion_total'] + $refundshipping['acc_sale_total'];
		/**
		** 할인부담금 끝
		**/

		/**
		정산계산식 수동처리
		**/
		if( $CI->accountallmodel->account_fee_ar['goods'] || ($acinsdata['shipping_provider_seq']==1 && $acinsdata['provider_seq'] != 1) ) {//상품별 수수료 적용시
			//현재 퍼스트몰기준으로 배송비에는 수수료 미적용되어 동일
			//정산시 위탁배송은 상품가만 처리되기 때문에 입점사 본사배송일 경우 위탁배송은 수수료 0원처리
/* 환불시에도 정상 계산되어 등록되도록 수정 :: 2018-05-30 lkh , 환불시 등록된 금액 그대로 등록되도록 수정 :: 2018-08-01 lkh
			$acc_unit_payprice_tmp					= $refundshipping['sales_price'];
			$acc_unit_payprice						= $acc_unit_payprice_tmp - $refundshipping['acc_promotion_total'];//환불적립금/환불이머니 차감
			$refundshipping['sale_price']			= $refundshipping['sales_price'];
			$refundshipping['price']				= $acc_unit_payprice_tmp;//상품단가
			$refundshipping['org_price']			= $acc_unit_payprice_tmp;//상품의 판매가
			$refundshipping['consumer_price']		= $acc_unit_payprice_tmp;//개당 정가
			$refundshipping['commission_price']		= $acc_unit_payprice;	//개당 정산금액
			//$refundshipping['commission_price_rest']= 0;					//개당 정산금액-짜투리
			$refundshipping['sales_unit_payprice']	= $acc_unit_payprice_tmp;//실 결제액 (개당)
			// 배송비 수수료 추가
			$refundshipping_price_tmp			= (int)$refundshipping['sales_price'] - $refundshipping['salescost_provider'];//정산대상금액
			if($acinsdata['shipping_provider_seq']==1){
				$refundshipping['commission_rate'] = 100;
			}
			
			$acc_charge_str						= "";
			$acc_charge_str						= $refundshipping['commission_rate']."%";

			$refundshipping['price']			= $refundshipping['sales_price'];//상품단가
			//$refundshipping['price']					= $commission_price = $acc_unit_payprice = $refundshipping['sales_price'] - $refundshipping['salescost_admin'];//상품단가
			//$commission_price 					= $refundshipping['sales_price'] - $refundshipping['salescost_provider']; // 정산금액
			$commission_price_tmp				= $refundshipping_price_tmp*(100-$refundshipping['commission_rate'])/100;
			$sales_unit_feeprice				= $refundshipping_price_tmp*($refundshipping['commission_rate'])/100;//수수료(단가)

			$acc_unit_payprice					= $refundshipping['sales_price'] - $refundshipping['salescost_total']; // 실결제금액
			$sales_unit_minfee					= 0;

			$commission_price_tmp				= floor($commission_price_tmp);
			$commission_price					= $commission_price_tmp;//단품으로 계산 sales_unit_feeprice
			
			$refundshipping['org_price']			= $refundshipping['sales_price'];//상품의 판매가
			$refundshipping['consumer_price']		= $refundshipping['sales_price'];//개당 정가

			$refundshipping['commission_price']		= $commission_price;							//개당 정산금액
			$refundshipping['sales_unit_feeprice']	= $sales_unit_feeprice;							//정산 수수료금액-개당
			$refundshipping['sales_unit_minfee']	= $sales_unit_minfee;							//정산 추가수수료 개당(+)
			$refundshipping['sales_unit_payprice']	= $acc_unit_payprice;							//실 결제액 (개당)
			$refundshipping['commission_text']		= $refundshipping['sales_price'].
														"-".$sales_unit_feeprice.
														"-".$sales_unit_minfee.
														"=".$commission_price." ".$acc_charge_str."";			//정산계산식 상세설명
*/
			$acc_unit_payprice_tmp					= acc_string_floor($refundshipping['refund_delivery_price'] / $refundshipping['ea']); //■ 환불액 (개당)
			//$sales_unit_feeprice					= $acc_unit_payprice_tmp*($refundshipping['commission_rate'])/100;//수수료(단가)
			$refundshipping['sales_unit_payprice']	= $acc_unit_payprice_tmp;											//실 결제액 (개당)
			//$refunddata['sales_unit_feeprice']		= $sales_unit_feeprice;												//수수료 단가
		}elseif($CI->accountallmodel->account_fee_ar['pg']){//강원마트전용 결제수수료
			//엑셀그대로 적용되기 때문에 검증용
		$acc_unit_payprice							= $refundshipping['sales_price'];
		$refundshipping['sale_price']				= $acc_unit_payprice;
		$refundshipping['sales_price']				= $acc_unit_payprice;//상품단가
		$refundshipping['price']					= $acc_unit_payprice;//상품단가
		$refundshipping['org_price']				= $acc_unit_payprice;//상품의 판매가
		$refundshipping['consumer_price']			= $acc_unit_payprice;//개당 정가
		$refundshipping['sales_unit_payprice']		= $acc_unit_payprice;//실 결제액 (개당)

		$commission_price							= $refundshipping['sales_price']-($refundshipping['salescost_admin']+$refundshipping['sales_unit_feeprice']+$refundshipping['sales_unit_minfee']);
		$refundshipping['commission_price']			= $commission_price;//개당 정산금액
		//$refundshipping['commission_price_rest']	= $refundshipping['commission_price_rest'];//개당 정산금액-짜투리
		//$refundshipping['sales_unit_feeprice']	= $refundshipping['sales_unit_feeprice'];//PG수수료금액-개당
		//$refundshipping['sales_unit_minfee']		= $refundshipping['sales_unit_minfee'];//PG수단별-추가수수료 개당(+)	
		$acc_charge_str = "";
		if( $acc_charge_str !='' && $refundshipping['sales_unit_minfee'] > 0)	$acc_charge_str	.= " + ";
		if( $refundshipping['sales_unit_minfee'] > 0)							$acc_charge_str	.= $refundshipping['sales_unit_minfee']."원 (개당 {$sales_unit_minfee}원)";
		$refundshipping['commission_text']			= $refundshipping['sales_price']." - ".$refundshipping['salescost_admin'].
														"-".$refundshipping['sales_unit_feeprice'].
														"-".$refundshipping['sales_unit_minfee'].
														"=".$commission_price." ".$acc_charge_str."";			//정산계산식 상세설명
														//"-".$shipping['salescost_provider'].
		}
	}
	return $refundshipping;
}

/*
* 정산/매출 반품배송비 입점사에게 지불시 정보추출
 * #acinsdata 주문정보
 * #returnshipping 반품배송비정보
 * #paycharge 전자결제정보
 * #cal 매출/정산 구분
 * @param 
*/
function account_ins_returnshipping_ck($returnshipping) {
	$CI =& get_instance();
	if($returnshipping['return_shipping_gubun'] != 'company' || $returnshipping['status'] != 'complete' || !$returnshipping['return_shipping_price'] ) return;

	$returnshipping['account_type']			= "return";
	$returnshipping['order_type']			= "shipping";//returnshipping
	$returnshipping['order_goods_kind']		= "shipping";
	$returnshipping['order_type_view'] 		= $CI->accountallmodel->order_type_ar[$returnshipping['order_type']];
	$returnshipping['goods_code']			= '';
	$returnshipping['order_form_seq']		= $returnshipping['return_seq'];
	$returnshipping['return_code']			= $returnshipping['return_code'];
	$returnshipping['refund_code']			= $returnshipping['refund_code'];
	$returnshipping['refund_type']			= 'return';
	$returnshipping['ea']					= 1;
	$returnshipping['exp_ea']				= 1;
	$returnshipping['ac_ea']				= 1;
	$returnshipping['order_goods_name']		= "";
	$returnshipping['step']					= 85;
	// 반품배송비 수수료
	$returnshipping['commission_type']		= "SACO";//수수료방식 수수료율
	$returnshipping['commission_rate']		= $returnshipping['return_shipping_charge'];//수수료율

	/**
	빈값으로 등록되어야 해서 초기화
	**/
	// 할인금액 초기화
	$returnshipping['emoney_sale_unit']				= 0;
	$returnshipping['cash_sale_unit']				= 0;
	$returnshipping['enuri_sale_unit']				= 0;
	$returnshipping['npay_point_sale_unit']			= 0;

	$returnshipping['multi_sale_unit']				= 0;
	$returnshipping['event_sale_unit']				= 0;
	$returnshipping['member_sale_unit']				= 0;
	$returnshipping['coupon_sale_unit']				= 0;
	$returnshipping['fblike_sale_unit']				= 0;
	$returnshipping['mobile_sale_unit']				= 0;
	$returnshipping['code_sale_unit']				= 0;
	$returnshipping['referer_sale_unit']			= 0;
	
	$returnshipping['emoney_sale_rest']				= 0;
	$returnshipping['cash_sale_rest']				= 0;
	$returnshipping['enuri_sale_rest']				= 0;
	$returnshipping['npay_point_sale_rest']			= 0;

	$returnshipping['multi_sale_rest']				= 0;
	$returnshipping['event_sale_rest']				= 0;
	$returnshipping['member_sale_rest']				= 0;
	$returnshipping['coupon_sale_rest']				= 0;
	$returnshipping['fblike_sale_rest']				= 0;
	$returnshipping['mobile_sale_rest']				= 0;
	$returnshipping['code_sale_rest']				= 0;
	$returnshipping['referer_sale_rest']			= 0;

	$returnshipping['shipping_coupon_sale']			= 0;
	$returnshipping['shipping_promotion_code_sale']	= 0;

	$returnshipping['emoney_sale_provider']			= 0;
	$returnshipping['cash_sale_provider']			= 0;
	$returnshipping['enuri_sale_provider']			= 0;
	$returnshipping['npay_point_sale_provider']		= 0;

	$returnshipping['multi_sale_provider']			= 0;
	$returnshipping['event_sale_provider']			= 0;
	$returnshipping['member_sale_provider']			= 0;
	$returnshipping['coupon_sale_provider']			= 0;
	$returnshipping['fblike_sale_provider']			= 0;
	$returnshipping['mobile_sale_provider']			= 0;
	$returnshipping['code_sale_provider']			= 0;
	$returnshipping['referer_sale_provider']		= 0;

	$returnshipping['coupon_sale_provider']			= 0;
	$returnshipping['code_sale_provider']			= 0;
	/**
	빈값으로 등록되어야 해서 초기화끝
	**/

	/**
	할인항목별 처리
	**/
	acc_promotion_sales_unit('emoney',		$returnshipping['emoney_sale_unit'],			$returnshipping['emoney_sale_provider'],	$returnshipping);
	acc_promotion_sales_unit('cash',		$returnshipping['cash_sale_unit'],				$returnshipping['cash_sale_provider'],		$returnshipping);
	acc_promotion_sales_unit('enuri',		$returnshipping['enuri_sale_unit'],				$returnshipping['enuri_sale_provider'],		$returnshipping);
	acc_promotion_sales_unit('npay_point',	$returnshipping['npay_point_sale_unit'],		$returnshipping['npay_point_sale_provider'],$returnshipping);
	
	acc_promotion_sales_unit('multi',		$returnshipping['multi_sale_unit'],				$returnshipping['multi_sale_provider'],		$returnshipping);
	acc_promotion_sales_unit('event',		$returnshipping['event_sale_unit'],				$returnshipping['event_sale_provider'],		$returnshipping);
	acc_promotion_sales_unit('member',		$returnshipping['member_sale_unit'],			$returnshipping['member_sale_provider'],	$returnshipping);
	acc_promotion_sales_unit('coupon',		$returnshipping['coupon_sale_unit'],			$returnshipping['coupon_sale_provider'],	$returnshipping);
	acc_promotion_sales_unit('fblike',		$returnshipping['fblike_sale_unit'],			$returnshipping['fblike_sale_provider'],	$returnshipping);
	acc_promotion_sales_unit('mobile',		$returnshipping['mobile_sale_unit'],			$returnshipping['mobile_sale_provider'],	$returnshipping);
	acc_promotion_sales_unit('code',		$returnshipping['code_sale_unit'],				$returnshipping['code_sale_provider'],		$returnshipping);
	acc_promotion_sales_unit('referer',		$returnshipping['referer_sale_unit'],			$returnshipping['referer_sale_provider'],	$returnshipping);

	acc_promotion_sales_unit('coupon',		$returnshipping['shipping_coupon_sale'],		$returnshipping['coupon_sale_provider'],	$returnshipping);
	acc_promotion_sales_unit('code',		$returnshipping['shipping_promotion_code_sale'],$returnshipping['code_sale_provider'],		$returnshipping);
	/**
	할인항목별 처리끝
	**/

	/**
	** 할인부담금 시작
	**/
	## 본사 부담금
	$returnshipping['salescost_admin_promotion']	= $returnshipping['salescost_emoney'] + $returnshipping['salescost_emoney_rest']
													   + $returnshipping['salescost_cash'] + $returnshipping['salescost_cash_rest']
													   + $returnshipping['salescost_enuri'] + $returnshipping['salescost_enuri_rest'];
	$returnshipping['salescost_admin_sales']		= $returnshipping['salescost_coupon'] + $returnshipping['salescost_coupon_rest']
													   + $returnshipping['salescost_code'] + $returnshipping['salescost_code_rest'];
	$returnshipping['salescost_admin']				= $returnshipping['salescost_admin_promotion'] + $returnshipping['salescost_admin_sales'];

	//입점사 부담금
	$returnshipping['salescost_provider_promotion']	= $returnshipping['salescost_emoney_provider'] + $returnshipping['salescost_emoney_provider_rest']
													   + $returnshipping['salescost_cash_provider'] + $returnshipping['salescost_cash_provider_rest']
													   + $returnshipping['salescost_enuri_provider'] + $returnshipping['salescost_enuri_provider_rest'];
	$returnshipping['salescost_provider_sales']		= $returnshipping['salescost_coupon_provider'] + $returnshipping['salescost_coupon_provider_rest']
													   + $returnshipping['salescost_code_provider'] + $returnshipping['salescost_code_provider_rest'];
	$returnshipping['salescost_provider']			= $returnshipping['salescost_provider_promotion'] + $returnshipping['salescost_provider_sales'];
	$returnshipping['acc_promotion_total']			= ($returnshipping['salescost_admin_promotion']) + ($returnshipping['salescost_provider_promotion']);
	$returnshipping['acc_sale_total']				= $returnshipping['salescost_admin_sales'] + $returnshipping['salescost_provider_sales'];
	$returnshipping['salescost_total']				= $returnshipping['acc_promotion_total'] + $returnshipping['acc_sale_total'];
	/**
	** 할인부담금 끝
	**/

	/**
	정산계산식 수동처리
	**/
	if( $CI->accountallmodel->account_fee_ar['goods'] ) {//상품별 수수료 적용시
		// 배송비 수수료 추가
		// 할인이 없기 때문에 등록된 가격으로 처리
		//$return_shipping_price_tmp					= (int)$returnshipping['return_shipping_price'] - $returnshipping['salescost_provider'];//정산대상금액
		$return_shipping_price_tmp					= (int)$returnshipping['return_shipping_price'];//정산대상금액
		
		$acc_charge_str								= "";
		$acc_charge_str								= $returnshipping['commission_rate']."%";

		$returnshipping['price']					= $returnshipping['return_shipping_price'];//상품단가
		$returnshipping['sale_price']				= $returnshipping['return_shipping_price'];//상품단가
		$returnshipping['sales_price']				= $returnshipping['return_shipping_price'];//상품단가
		//$shipping['price']						= $commission_price = $acc_unit_payprice = $shipping['sales_price'] - $shipping['salescost_admin'];//상품단가
		//$commission_price 						= $shipping['sales_price'] - $shipping['salescost_provider']; // 정산금액
		$commission_price_tmp						= $return_shipping_price_tmp*(100-$returnshipping['commission_rate'])/100;
		$sales_unit_feeprice						= $return_shipping_price_tmp*($returnshipping['commission_rate'])/100;//수수료(단가)

		// 할인이 없기 때문에 등록된 가격으로 처리
		//$acc_unit_payprice							= $returnshipping['return_shipping_price'] - $returnshipping['salescost_total']; // 실결제금액
		$acc_unit_payprice							= $returnshipping['return_shipping_price']; // 실결제금액
		$sales_unit_minfee							= 0;

		$commission_price_tmp						= floor($commission_price_tmp);
		$commission_price							= $commission_price_tmp;//단품으로 계산 sales_unit_feeprice
		
		$returnshipping['org_price']				= $returnshipping['return_shipping_price'];//상품의 판매가
		$returnshipping['original_price']			= $returnshipping['return_shipping_price'];//상품의 판매가
		$returnshipping['consumer_price']			= $returnshipping['return_shipping_price'];//개당 정가
		
		$returnshipping['api_pg_sale_price']		= 0;//PG정산 결제금액
		$returnshipping['api_pg_commission_price']	= 0;//PG정산 정산금액 (개당)

		$returnshipping['commission_price']			= $commission_price;							//개당 정산금액
		$returnshipping['sales_unit_feeprice']		= $sales_unit_feeprice;							//정산 수수료금액-개당
		$returnshipping['sales_unit_minfee']		= $sales_unit_minfee;							//정산 추가수수료 개당(+)
		$returnshipping['sales_unit_payprice']		= $acc_unit_payprice;							//실 결제액 (개당)
		$returnshipping['commission_text']			= $returnshipping['return_shipping_price'].
													"-".$sales_unit_feeprice.
													"-".$sales_unit_minfee.
													"=".$commission_price." ".$acc_charge_str."";			//정산계산식 상세설명
/*
		//현재 퍼스트몰기준으로 배송비에는 수수료 미적용
		$acc_unit_payprice_tmp						= $returnshipping['return_shipping_price'];
		$acc_unit_payprice							= $acc_unit_payprice_tmp - $returnshipping['acc_promotion_total'];//환불적립금/환불이머니 차감
		$returnshipping['sale_price']				= $acc_unit_payprice;
		$returnshipping['sales_price']				= $acc_unit_payprice;//상품단가
		$returnshipping['price']					= $acc_unit_payprice;//상품단가
		$returnshipping['org_price']				= $acc_unit_payprice;//상품의 판매가
		$returnshipping['original_price']			= $acc_unit_payprice;//상품의 판매가
		$returnshipping['consumer_price']			= $acc_unit_payprice;//개당 정가
		$returnshipping['sales_unit_payprice']		= $acc_unit_payprice;//실 결제액 (개당)
		$returnshipping['commission_price']			= $acc_unit_payprice;//개당 정산금액
		$returnshipping['api_pg_sale_price']		= 0;//PG정산 결제금액
		$returnshipping['api_pg_commission_price']	= 0;//PG정산 정산금액 (개당)

		$returnshipping['commission_price_rest']	= 0;//개당 정산금액-짜투리
		$returnshipping['sales_unit_feeprice']		= 0;//PG수수료금액-개당
		$returnshipping['sales_unit_minfee']		= 0;//PG수단별-추가수수료 개당(+)	
		$returnshipping['commission_text']			= "";
*/
	}elseif($CI->accountallmodel->account_fee_ar['pg']){//강원마트전용 결제수수료
		//엑셀그대로 적용되기 때문에 검증용
		$acc_unit_payprice							= $returnshipping['return_shipping_price'];
		$returnshipping['sale_price']				= $acc_unit_payprice;
		$returnshipping['sales_price']				= $acc_unit_payprice;//상품단가
		$returnshipping['price']					= $acc_unit_payprice;//상품단가
		$returnshipping['org_price']				= $acc_unit_payprice;//상품의 판매가
		$returnshipping['consumer_price']			= $acc_unit_payprice;//개당 정가
		$returnshipping['sales_unit_payprice']		= $acc_unit_payprice;//실 결제액 (개당)

		$commission_price							= $returnshipping['return_shipping_price']-($returnshipping['salescost_admin']+$returnshipping['sales_unit_feeprice']+$returnshipping['sales_unit_minfee']);
		$returnshipping['commission_price']			= $commission_price;//개당 정산금액
		//$returnshipping['commission_price_rest']	= $returnshipping['commission_price_rest'];//개당 정산금액-짜투리
		//$returnshipping['sales_unit_feeprice']	= $returnshipping['sales_unit_feeprice'];//PG수수료금액-개당
		//$returnshipping['sales_unit_minfee']		= $returnshipping['sales_unit_minfee'];//PG수단별-추가수수료 개당(+)	
		$acc_charge_str = "";
		if( $acc_charge_str !='' && $returnshipping['sales_unit_minfee'] > 0)	$acc_charge_str	.= " + ";
		if( $returnshipping['sales_unit_minfee'] > 0)							$acc_charge_str	.= $returnshipping['sales_unit_minfee']."원 (개당 {$sales_unit_minfee}원)";
		$returnshipping['commission_text']			= $returnshipping['sales_price']." - ".$returnshipping['salescost_admin'].
														"-".$returnshipping['sales_unit_feeprice'].
														"-".$returnshipping['sales_unit_minfee'].
														"=".$commission_price." ".$acc_charge_str."";			//정산계산식 상세설명
														//"-".$shipping['salescost_provider'].
														
		$returnshipping['api_pg_price']				= $acc_unit_payprice;
		$returnshipping['api_pg_support_price']		= 0;
		
		$returnshipping['api_pg_commission_price']			= $returnshipping['commission_price'];
		$returnshipping['api_pg_commission_price_rest']		= 0;
		$returnshipping['api_pg_sales_unit_feeprice']		= 0;
		$returnshipping['api_pg_sales_feeprice_rest']		= 0;
	}

	/**
	정산계산식 수동처리
	**/
	return $returnshipping;
}


/*
 * 임시매출/미정산/당월출고정산/당월매출 데이타 체크
 * $cal 정산/매출 구분
 * @param
*/ 
function ins_calculate_ck($params, $cal=null) {
	$CI =& get_instance();
	//매출 관련 정보
	$regist_date_ck		= str_replace("-","",substr($params['regist_date'],0,7));//Y-m-d			=>Ym
	$deposit_date_ck	= str_replace("-","",substr($params['deposit_date'],0,7));//Y-m-d H:i:s		=>Ym
	$shipping_date_ck	= str_replace("-","",substr($params['shipping_date'],0,7));//Y-m-d			=>Ym
	$confirm_date_ck	= str_replace("-","",substr($params['confirm_date'],0,7));//Y-m-d			=>Ym
	$refund_date_ck		= str_replace("-","",substr($params['refund_date'],0,7));//Y-m-d			=>Ym	
	if($params['order_step'] == '95' || $params['order_step'] == '99' ) return;//주문무효/결제실패 처리 불가

	if($cal){//정산데이타 검증
		if($params['account_type'] == 'refund'){//환불완료시점으로 
			$insdata['acc_table']				= $refund_date_ck;
			$insdata['status']					= ($deposit_date_ck==$refund_date_ck)?"complete":"carryover";//정산상태(이월/당월)
		}else{
			$insdata['acc_table']				= $confirm_date_ck;
			$insdata['status']					= ($deposit_date_ck==$confirm_date_ck)?"complete":"carryover";//정산상태(이월/당월)
		}

		$insdata['acc_date']						= $params['shipping_date'];	//구매확정일과 동일함
	}else{
		$insdata['acc_table']					= ($deposit_date_ck)?$deposit_date_ck:$shipping_date_ck;
		$insdata['status']						= "overdraw";//($deposit_date_ck==$shipping_date_ck)?"complete":"overdraw";//매출상태(당월/차월)
	}

	$insdata['account_type']					= $params['account_type'];	//주문유형(주문/환불/반품배송비/되돌리기)
	$insdata['order_type']						= $params['order_type'];	//주문구분(필수옵션/추가옵션/배송비)
	$insdata['order_referer']					= ($params['order_referer'])?$params['order_referer']:'shop';

	$insdata['regist_date']						= date('Y-m-d H:i:s');
	$insdata['up_date']							= ($params['up_date'])?$params['up_date']:date('Y-m-d H:i:s');
	$insdata['memo']							= $params['ac_memo'];

	$insdata['pg_ordernum']						= ($params['pg_ordernum'])?$params['pg_ordernum']:$params['pg_transaction_number'];//PG거래번호
	$insdata['pg_ordernum_approval']			= ($params['pg_ordernum_approval'])?$params['pg_ordernum_approval']:$params['pg_approval_number'];//PG승인번호

	//엑셀정산 정보(강원마트별) 검증데이타테이블로 개발 

	//외부마켓 정보
	if($params['npay_order_id']){
		$linkage_order_id		= $params['npay_order_id'];
		$linkage_mall_order_id	= $params['npay_product_order_id'];
	}else{
		$linkage_order_id		= $params['linkage_order_id'];
		$linkage_mall_order_id	= $params['linkage_mall_order_id'];
	}
	$insdata['linkage_order_id']				= $linkage_order_id;//연동업체 주문번호(npay 주문번호,openmarket)
	$insdata['linkage_mall_order_id']			= $linkage_mall_order_id;//연동마켓 주문번호(npay 상품 주문 번호,openmarket)
	$insdata['market_option_code']				= $params['market_option_code'];//연동마켓 주문상품옵션코드(coupang)
	$insdata['market_order_seq']				= $params['market_order_seq'];//연동마켓 주문상품번호

	//네이버페이 정보
	$insdata['npay_point']						= $params['npay_point'];
	$insdata['npay_point_unit_feeprice']		= $params['npay_point_unit_feeprice'];
	$insdata['npay_point_feeprice_rest']		= $params['npay_point_feeprice_rest'];

	$insdata['npay_sale_seller']				= $params['npay_sale_seller'];
	$insdata['npay_sale_npay']					= $params['npay_sale_npay'];

	//주문 기본정보
	$insdata['order_seq']						= $params['order_seq'];
	$insdata['api_pg_add1']						= $params['top_orign_order_seq'];//맞교환주문의 원주문번호
	$insdata['api_pg_add2']						= $params['orign_order_seq'];//현주문의 최상단
	$insdata['item_seq']						= ($params['item_seq'])?$params['item_seq']:0;
	//각 옵션/추가옵션/배송그룹/환불/반품 고유번호(item_option_seq/item_suboption_seq/shipping_seq/refund_seq/return_seq)
	$insdata['order_form_seq']					= $params['order_form_seq'];
	$insdata['shipping_group_seq']				= ($params['shipping_seq'])?$params['shipping_seq']:$params['shipping_group_seq'];
	$insdata['shipping_provider_seq']			= $params['shipping_provider_seq'];
	$insdata['shipping_seq']					= $params['shipping_seq'];

	$insdata['pg']								= ($params['pg'])?$params['pg']:$CI->config_system['pgCompany'];//PG업체 order_referer
	$insdata['payment_type']					= ($params['payment_type'])?$params['payment_type']:$params['order_referer'];		//결제구분(shop/pg/오픈마켓/kakaopay 외)
	$insdata['payment']							= ($params['payment'])?$params['payment']:'bank';			//결제수단

	$insdata['order_goods_seq']					= ($params['order_goods_seq'])?$params['order_goods_seq']:$params['goods_seq'];
	$insdata['order_member_seq']				= ($params['order_member_seq'])?$params['order_member_seq']:$params['member_seq'];
	$insdata['order_user_name']					= ($params['order_user_name'])?$params['order_user_name']:$params['user_name'];
	$insdata['order_goods_name']				= ($params['order_goods_name'])?$params['order_goods_name']:$params['goods_name'];
	$insdata['order_goods_kind']				= ($params['order_goods_kind'])?$params['order_goods_kind']:$params['goods_kind'];
	$insdata['account_target']					= ($params['account_target'])?$params['account_target']:'sales';//정산대상(매출/정산)
	
	$insdata['step']							= $params['step'];
	$insdata['provider_seq']					= $params['provider_seq'];
	$insdata['goods_code']						= $params['goods_code'];

	$insdata['order_regist_date']				= $params['order_regist_date'];	//최초주문일
	$insdata['deposit_date']					= $params['deposit_date'];		//결제확인-매출
	$insdata['confirm_date']					= $params['confirm_date'];		//구매확정-정산
	$insdata['shipping_date']					= $params['shipping_date'];		//배송완료-정산

	//상품/배송비 상세정보
	$insdata['export_code']						= ($params['export_code'])?$params['export_code']:'';	//구매확정시 출고정보
	$insdata['refund_code']						= ($params['refund_code'])?$params['refund_code']:'';	//환불완료시 환불정보
	$insdata['return_code']						= ($params['return_code'])?$params['return_code']:'';	//반품배송비 완료시 반품정보
	$insdata['refund_type']						= ($params['refund_type'])?$params['refund_type']:'';	//환불타입

	$insdata['ea']								= $params['ea'];										//수량
	$insdata['exp_ea']							= ($params['exp_ea'])?$params['exp_ea']:$params['ea'];	//정산가능수량
	$insdata['ac_ea']							= ($params['ac_ea'])?$params['ac_ea']:$params['ea'];	//정산수량

	$insdata['price']							= ($params['price'])?$params['price']:0;				//상품단가
	$insdata['org_price']						= ($params['goods_price'])?$params['goods_price']:0;	//상품의 판매가
	$insdata['consumer_price']					= ($params['consumer_price'])?$params['consumer_price']:0;	//개당 정가
	$insdata['supply_price']					= ($params['supply_price'])?$params['supply_price']:0;		//개당 매입가

	$insdata['commission_type']					= ($params['commission_type'])?$params['commission_type']:'';			//임시매출데이타전용 수수료율
	$insdata['commission_rate']					= ($params['commission_rate'])?$params['commission_rate']:0;			//임시매출데이타전용 수수료율
	$insdata['commission_price']				= ($params['commission_price'])?$params['commission_price']:0;			//개당 정산금액
	$insdata['commission_price_rest']			= $params['commission_price_rest'];//개당 정산금액-짜투리
	$insdata['commission_text']					= $params['commission_text'];		//정산계산식 상세설명
	
	/**
	*무통장 api 정산 필드 정의
	**/
	if( $params['order_referer'] = 'npg' || $params['order_referer'] = 'kakaopay'  || $params['order_referer'] = 'pg' || $params['pg'] = 'bank' ) {
		$insdata['api_pg_price']					= $insdata['price']*$insdata['ea'];
	}
	//11번가/쿠팡 판매마켓할인과 제휴사할인
	if( $params['api_pg_sale_price'] )		$insdata['api_pg_sale_price']			= $params['api_pg_sale_price'];
	if( $params['api_pg_support_price'] )	$insdata['api_pg_support_price']		= $params['api_pg_support_price'];

	if( $params['order_referer'] == 'shop' && $params['payment'] == 'bank' ) {
		$insdata['api_pg_commission_price']			= $insdata['commission_price'];
		$insdata['api_pg_commission_price_rest']	= $insdata['commission_price_rest'];
		$insdata['api_pg_sales_unit_feeprice']		= $insdata['sales_unit_feeprice'];
		$insdata['api_pg_sales_feeprice_rest']		= $insdata['sales_feeprice_rest'];
	}

	$insdata['sales_price']						= ($params['sales_price'])?$params['sales_price']:$params['sale_price'];//총 결제금액-개당

	$insdata['sales_unit_feeprice']				= ($params['sales_unit_feeprice'])?$params['sales_unit_feeprice']:0;//수수료금액-개당
	$insdata['sales_feeprice_rest']				= $params['sales_feeprice_rest'];//수수료-짜투리
	$insdata['sales_unit_minfee']				= ($params['sales_unit_minfee'])?$params['sales_unit_minfee']:0;	//수단별-추가수수료 개당(+)
	$insdata['sales_unit_payprice']				= ($params['sales_unit_payprice'])?$params['sales_unit_payprice']:0;//실 결제액 (개당)
	$insdata['settleprice']						= ($params['settleprice'])?$params['settleprice']:0;				//총 결제액

	$insdata['title1']							= ($insdata['order_type']=='suboption' && $params['title'])?$params['title']:$params['title1'];
	$insdata['option1']							= ($insdata['order_type']=='suboption' && $params['suboption'])?$params['suboption']:$params['option1'];
	if($params['title2']) $insdata['title2']	= $params['title2'];
	if($params['option2']) $insdata['option2']	= $params['option2'];
	if($params['title3']) $insdata['title3']	= $params['title3'];
	if($params['option3']) $insdata['option3']	= $params['option3'];
	if($params['title4']) $insdata['title4']	= $params['title4'];
	if($params['option4']) $insdata['option4']	= $params['option4'];
	if($params['title5']) $insdata['title5']	= $params['title5'];
	if($params['option5']) $insdata['option5']	= $params['option5'];
	$insdata['optioncode1']						= ($insdata['order_type']=='suboption')?$params['suboption_code']:$params['optioncode1'];
	$insdata['optioncode2']						= $params['optioncode2'];
	$insdata['optioncode3']						= $params['optioncode3'];
	$insdata['optioncode4']						= $params['optioncode4'];
	$insdata['optioncode5']						= $params['optioncode5'];

	$insdata['original_price']					= ($params['original_price'])?$params['original_price']:0;			//할인미적용정가
	$insdata['event_sale_target']				= ($params['event_sale_target'])?$params['event_sale_target']:0;	//이벤트할인 기준(판매가/정가)
	$insdata['sales_basic']						= ($params['basic_sale'])?$params['basic_sale']:0;					//0. 기본할인(개당)
	$insdata['event_sale_unit']					= ($params['event_sale_unit'])?$params['event_sale_unit']:0;		//1 이벤트할인(개당)
	$insdata['multi_sale_unit']					= ($params['multi_sale_unit'])?$params['multi_sale_unit']:0;		//2 복수구매할인(개당)

	$insdata['coupon_sale_unit']				= ($params['coupon_sale_unit'])?$params['coupon_sale_unit']:0;		//3 쿠폰할인(개당)
	$insdata['code_sale_unit']					= ($params['code_sale_unit'])?$params['code_sale_unit']:0;			//4 코드할인(개당)
	$insdata['member_sale_unit']				= ($params['member_sale_unit'])?$params['member_sale_unit']:0;		//5 등급할인(개당)
	$insdata['fblike_sale_unit']				= ($params['fblike_sale_unit'])?$params['fblike_sale_unit']:0;		//6 좋아요할인(개당)
	$insdata['mobile_sale_unit']				= ($params['mobile_sale_unit'])?$params['mobile_sale_unit']:0;		//7 모바일할인(개당)
	$insdata['referer_sale_unit']				= ($params['referer_sale_unit'])?$params['referer_sale_unit']:0;	//8 유입경로할인(개당)
	
	$insdata['coupon_sale_rest']				= ($params['coupon_sale_rest'])?$params['coupon_sale_rest']:0;		//3 쿠폰할인-짜투리
	$insdata['code_sale_rest']					= ($params['code_sale_rest'])?$params['code_sale_rest']:0;			//4 코드할인-짜투리
	$insdata['member_sale_rest']				= ($params['member_sale_rest'])?$params['member_sale_rest']:0;		//5 등급할인-짜투리
	$insdata['fblike_sale_rest']				= ($params['fblike_sale_rest'])?$params['fblike_sale_rest']:0;		//6 좋아요할인-짜투리
	$insdata['mobile_sale_rest']				= ($params['mobile_sale_rest'])?$params['mobile_sale_rest']:0;		//7 모바일할인-짜투리
	$insdata['referer_sale_rest']				= ($params['referer_sale_rest'])?$params['referer_sale_rest']:0;	//8 유입경로할인-짜투리
	
	/*
	* 8가지 할인 할인부담금-통신판매중계자와 짜투리
	*/
	$insdata['salescost_event']		= ($params['salescost_event'])?$params['salescost_event']:0;		//1 이벤트할인
	$insdata['salescost_multi']		= ($params['salescost_multi'])?$params['salescost_multi']:0;		//2 복수구매할인
	$insdata['salescost_coupon']	= ($params['salescost_coupon'])?$params['salescost_coupon']:0;		//3 쿠폰할인
	$insdata['salescost_code']		= ($params['salescost_code'])?$params['salescost_code']:0;			//4 코드할인
	$insdata['salescost_member']	= ($params['salescost_member'])?$params['salescost_member']:0;		//5 등급할인
	$insdata['salescost_fblike']	= ($params['salescost_fblike'])?$params['salescost_fblike']:0;		//6 좋아요할인
	$insdata['salescost_mobile']	= ($params['salescost_mobile'])?$params['salescost_mobile']:0;		//7 모바일할인
	$insdata['salescost_referer']	= ($params['salescost_referer'])?$params['salescost_referer']:0;	//8 유입경로할인

	$insdata['salescost_event_rest']	= ($params['salescost_event_rest'])?$params['salescost_event_rest']:0;
	$insdata['salescost_multi_rest']	= ($params['salescost_multi_rest'])?$params['salescost_multi_rest']:0;
	$insdata['salescost_coupon_rest']	= ($params['salescost_coupon_rest'])?$params['salescost_coupon_rest']:0;
	$insdata['salescost_code_rest']		= ($params['salescost_code_rest'])?$params['salescost_code_rest']:0;
	$insdata['salescost_member_rest']	= ($params['salescost_member_rest'])?$params['salescost_member_rest']:0;
	$insdata['salescost_fblike_rest']	= ($params['salescost_fblike_rest'])?$params['salescost_fblike_rest']:0;
	$insdata['salescost_mobile_rest']	= ($params['salescost_mobile_rest'])?$params['salescost_mobile_rest']:0;
	$insdata['salescost_referer_rest']	= ($params['salescost_referer_rest'])?$params['salescost_referer_rest']:0;

	/*
	* 8가지 할인 할인부담금-입점사와 짜투리
	*/
	$insdata['salescost_event_provider']		= ($params['salescost_event_provider'])?$params['salescost_event_provider']:0;		//1 이벤트할인-입점사
	$insdata['salescost_multi_provider']		= ($params['salescost_multi_provider'])?$params['salescost_multi_provider']:0;		//2 복수구매할인-입점사
	$insdata['salescost_coupon_provider']		= ($params['salescost_coupon_provider'])?$params['salescost_coupon_provider']:0;	//3 쿠폰할인-입점사
	$insdata['salescost_code_provider']			= ($params['salescost_code_provider'])?$params['salescost_code_provider']:0;		//4 코드할인-입점사	
	$insdata['salescost_member_provider']		= ($params['salescost_member_provider'])?$params['salescost_member_provider']:0;	//5 등급할인-입점사
	$insdata['salescost_fblike_provider']		= ($params['salescost_fblike_provider'])?$params['salescost_fblike_provider']:0;	//6 좋아요할인-입점사
	$insdata['salescost_mobile_provider']		= ($params['salescost_mobile_provider'])?$params['salescost_mobile_provider']:0;	//7 모바일할인-입점사
	$insdata['salescost_referer_provider']		= ($params['salescost_referer_provider'])?$params['salescost_referer_provider']:0;	//8 유입경로할인-입점사
	$insdata['salescost_event_provider_rest']	= ($params['salescost_event_provider_rest'])?$params['salescost_event_provider_rest']:0;
	$insdata['salescost_multi_provider_rest']	= ($params['salescost_multi_provider_rest'])?$params['salescost_multi_provider_rest']:0;
	$insdata['salescost_coupon_provider_rest']	= ($params['salescost_coupon_provider_rest'])?$params['salescost_coupon_provider_rest']:0;
	$insdata['salescost_code_provider_rest']	= ($params['salescost_code_provider_rest'])?$params['salescost_code_provider_rest']:0;
	$insdata['salescost_member_provider_rest']	= ($params['salescost_member_provider_rest'])?$params['salescost_member_provider_rest']:0;
	$insdata['salescost_fblike_provider_rest']	= ($params['salescost_fblike_provider_rest'])?$params['salescost_fblike_provider_rest']:0;
	$insdata['salescost_mobile_provider_rest']	= ($params['salescost_mobile_provider_rest'])?$params['salescost_mobile_provider_rest']:0;
	$insdata['salescost_referer_provider_rest']	= ($params['salescost_referer_provider_rest'])?$params['salescost_referer_provider_rest']:0;

	/*
	* 4가지 사용 프로모션과 짜투리
	*/
	$insdata['emoney_sale_unit']				= ($params['emoney_sale_unit'])?$params['emoney_sale_unit']:0;	//9. 적립금할인(개당)
	$insdata['cash_sale_unit']					= ($params['cash_sale_unit'])?$params['cash_sale_unit']:0;		//10 이머니할인(개당)
	$insdata['enuri_sale_unit']					= ($params['enuri_sale_unit'])?$params['enuri_sale_unit']:0;	//11 에누리할인(개당)
	$insdata['npay_point_sale_unit']			= ($params['npay_point_sale_unit'])?$params['npay_point_sale_unit']:0;	//Npay포인트사용(개당)

	$insdata['emoney_sale_rest']				= ($params['emoney_sale_rest'])?$params['emoney_sale_rest']:0;
	$insdata['cash_sale_rest']					= ($params['cash_sale_rest'])?$params['cash_sale_rest']:0;
	$insdata['enuri_sale_rest']					= ($params['enuri_sale_rest'])?$params['enuri_sale_rest']:0;
	$insdata['npay_point_sale_rest']			= ($params['npay_point_sale_rest'])?$params['npay_point_sale_rest']:0;

	$insdata['salescost_emoney']				= ($params['salescost_emoney'])?$params['salescost_emoney']:0;		//1 이벤트할인
	$insdata['salescost_cash']					= ($params['salescost_cash'])?$params['salescost_cash']:0;		//2 복수구매할인
	$insdata['salescost_enuri']					= ($params['salescost_enuri'])?$params['salescost_enuri']:0;		//3 쿠폰할인
	$insdata['salescost_npay_point']			= ($params['salescost_npay_point'])?$params['salescost_npay_point']:0;			//4 코드할인

	$insdata['salescost_emoney_rest']			= ($params['salescost_emoney_rest'])?$params['salescost_emoney_rest']:0;
	$insdata['salescost_cash_rest']				= ($params['salescost_cash_rest'])?$params['salescost_cash_rest']:0;
	$insdata['salescost_enuri_rest']			= ($params['salescost_enuri_rest'])?$params['salescost_enuri_rest']:0;
	$insdata['salescost_npay_point_rest']		= ($params['salescost_npay_point_rest'])?$params['salescost_npay_point_rest']:0;
	
	$insdata['salescost_emoney_provider_rest']	= ($params['salescost_emoney_provider_rest'])?$params['salescost_emoney_provider_rest']:0;
	$insdata['salescost_cash_provider_rest']	= ($params['salescost_cash_provider_rest'])?$params['salescost_cash_provider_rest']:0;
	$insdata['salescost_enuri_provider_rest']	= ($params['salescost_enuri_provider_rest'])?$params['salescost_enuri_provider_rest']:0;
	$insdata['salescost_npay_point_provider_rest']	= ($params['salescost_npay_point_provider_rest'])?$params['salescost_npay_point_provider_rest']:0;
	
	//debug_var("accountallmodel->ins_calculate_ck() > loop ".__LINE__);
	//debug_var($params);
	//debug_var($insdata);
	return $insdata;
}

//4만원의 3.135%를 계산하면 1254인데 floor 을 거치면 1253이 된다.원인불명. string 처리하면 이상없음
function acc_string_floor($val,$pg=null){
	if( $pg == 'kakaopay'){//카카오페이(kakaopay) 소수점 첫째자리 반올림
		$return =  round($val);
	}else{
		$return =  floor( (string) $val);
	}
	return $return;
}

/**
* 8가지 할인항목의 할인부담금 계산식
* type : 'event', 'multi', 'member', 'mobile','like', 'coupon', 'code', 'referer'
* sale_unit : 할인별 개당
* sale_provider : 할인별 할인금액 부담 비율
* @
**/
function acc_promotion_sales_unit($type, $sale_unit, $sale_provider, &$promotiondata) {

	$salescost_total = ($sale_unit*$promotiondata['ea'])+$promotiondata[$type.'_sale_rest'];

	$salescost_provider			= 0;
	$salescost_provider_rest	= 0;
	$salescost_type				= 0;
	$salescost_type_rest		= 0;
	if( $sale_unit > 0 ) {
		if( $sale_provider > 0) {//입점사 할인금액 부담율이 있으면(입점사상품의 복수구매할인/쿠폰/코드/유입경로할인 설정에 따름)
			//입점사비율
			$tmp_salescost_provider		= $salescost_total*($sale_provider/100);
			$salescost_provider			= acc_string_floor($tmp_salescost_provider / $promotiondata['ea']);
			$salescost_provider_rest	= $tmp_salescost_provider-($salescost_provider * $promotiondata['ea']);
			
			//본사
			$tmp_salescost_type		= $salescost_total - $tmp_salescost_provider;
			$salescost_type			= acc_string_floor($tmp_salescost_type / $promotiondata['ea']);
			$salescost_type_rest	= $tmp_salescost_type-($salescost_type * $promotiondata['ea']);
		}else{//본사부담 100%(본사상품의 복수구매할인/이벤트/등급/좋아요/모바일/마일리지/예치금/에누리/
			$salescost_type			= acc_string_floor($salescost_total / $promotiondata['ea']);
			$salescost_type_rest	= $salescost_total-($salescost_type * $promotiondata['ea']);
		}
	}

	$salescost_type_total	= $salescost_type + $salescost_type_rest + $salescost_provider+ $salescost_provider_rest;
	$promotiondata['salescost_'.$type.'_provider']		= $salescost_provider;
	$promotiondata['salescost_'.$type.'_provider_rest']	= $salescost_provider_rest;
	$promotiondata['salescost_'.$type]					= $salescost_type;
	$promotiondata['salescost_'.$type.'_rest']			= $salescost_type_rest;
	$promotiondata['salescost_'.$type.'_total']			= $salescost_type_total;
}

/**
* 8가지 할인항목의 할인부담금 정산페이지 노출
* type : 'event', 'multi', 'member', 'mobile','like', 'coupon', 'code', 'referer'
* @
**/
function acc_promotion_sales_viewr($type, &$acinsdata) {
	$salescost_admin		= $acinsdata['salescost_'.$type]* $acinsdata['ea']+$acinsdata['salescost_'.$type.'_rest'];
	$salescost_provider		= $acinsdata['salescost_'.$type.'_provider']* $acinsdata['ea']+$acinsdata['salescost_'.$type.'_provider_rest'];
	$salescost_type_total	= $salescost_admin + $salescost_provider;
	
	$ac_salescost_admin			= $acinsdata['salescost_'.$type]* $acinsdata['exp_ea']+$acinsdata['salescost_'.$type.'_rest'];
	$ac_salescost_provider		= $acinsdata['salescost_'.$type.'_provider']* $acinsdata['exp_ea']+$acinsdata['salescost_'.$type.'_provider_rest'];
	$ac_salescost_type_total	= $ac_salescost_admin + $ac_salescost_provider;

	$out_salescost_use			= (($acinsdata[$type.'_sale_unit']*$acinsdata['ea'])+$acinsdata[$type.'_sale_rest']);
	$out_ac_salescost_use		= (($acinsdata[$type.'_sale_unit']*$acinsdata['exp_ea'])+$acinsdata[$type.'_sale_rest']);
	
	$acinsdata['out_'.$type.'_use']		= $out_salescost_use;
	$acinsdata['out_ac_'.$type.'_use']	= $out_ac_salescost_use;

	$acinsdata[$type.'_admin']			= $salescost_admin;
	$acinsdata[$type.'_provider']		= $salescost_provider;
	$acinsdata['ac_'.$type.'_admin']	= $ac_salescost_admin;
	$acinsdata['ac_'.$type.'_provider']	= $ac_salescost_provider;
	$acinsdata['salescost_'.$type.'_admin']			= $salescost_admin;
	$acinsdata['salescost_'.$type.'_provider']		= $salescost_provider;
	$acinsdata['salescost_ac_'.$type.'_admin']		= $ac_salescost_admin;
	$acinsdata['salescost_ac_'.$type.'_provider']	= $ac_salescost_provider;
	$acinsdata['salescost_'.$type.'_total']			= $salescost_type_total;
	$acinsdata['out_'.$type.'_sale']	= $salescost_type_total;
	$acinsdata['out_ac_'.$type.'_sale']	= $ac_salescost_type_total;
	//$acinsdata['salescost_'.$type.'_admin_rest']	= $salescost_admin_rest;
	//$acinsdata['salescost_'.$type.'_provider_rest']	= $salescost_provider_rest;
}


/**
* 8가지 할인항목의 할인부담금 정산페이지  본사/정산대상금액의 본사 추출
* type : 'event', 'multi', 'member', 'mobile','like', 'coupon', 'code', 'referer'
* @
**/
function acc_promotion_sales_total(&$acinsdata) {
	## 매출 본사 부담금
	$acinsdata['salescost_admin_promotion']		= $acinsdata['salescost_emoney_admin']
													+ $acinsdata['salescost_cash_admin']
													+ $acinsdata['salescost_enuri_admin'];
	
	$acinsdata['salescost_admin_sales']			= $acinsdata['salescost_event_admin'] 
													+ $acinsdata['salescost_multi_admin'] 
													+ $acinsdata['salescost_member_admin'] 
													+ $acinsdata['salescost_coupon_admin'] 
													+ $acinsdata['salescost_fblike_admin']
													+ $acinsdata['salescost_mobile_admin'] 
													+ $acinsdata['salescost_code_admin'] 
													+ $acinsdata['salescost_referer_admin'];
	$acinsdata['salescost_admin']				= $acinsdata['salescost_admin_promotion'] + $acinsdata['salescost_admin_sales'];

	// 매출 입점사 부담금
	$acinsdata['salescost_provider_promotion']	= $acinsdata['salescost_emoney_provider']
													+ $acinsdata['salescost_cash_provider']
													+ $acinsdata['salescost_enuri_provider'];
	$acinsdata['salescost_provider_sales']		= $acinsdata['salescost_event_provider']
													+ $acinsdata['salescost_multi_provider']
													+ $acinsdata['salescost_member_provider']
													+ $acinsdata['salescost_coupon_provider']
													+ $acinsdata['salescost_fblike_provider']
													+ $acinsdata['salescost_mobile_provider']
													+ $acinsdata['salescost_code_provider']
													+ $acinsdata['salescost_referer_provider'];
	$acinsdata['salescost_provider']			= $acinsdata['salescost_provider_promotion'] + $acinsdata['salescost_provider_sales'];
	$acinsdata['acc_promotion_total']			= ($acinsdata['salescost_admin_promotion']) + ($acinsdata['salescost_provider_promotion']);
	$acinsdata['acc_sale_total']				= $acinsdata['salescost_admin_sales'] + $acinsdata['salescost_provider_sales'];
	$acinsdata['salescost_total']				= $acinsdata['acc_promotion_total'] + $acinsdata['acc_sale_total'];
	
	## 정산 본사 부담금
	$acinsdata['ac_salescost_admin_promotion']	= $acinsdata['salescost_ac_emoney_admin']
													+ $acinsdata['salescost_ac_cash_admin']
													+ $acinsdata['salescost_ac_enuri_admin'];
	
	$acinsdata['ac_salescost_admin_sales']		= $acinsdata['salescost_ac_event_admin'] 
													+ $acinsdata['salescost_ac_multi_admin'] 
													+ $acinsdata['salescost_ac_member_admin'] 
													+ $acinsdata['salescost_ac_coupon_admin'] 
													+ $acinsdata['salescost_ac_fblike_admin']
													+ $acinsdata['salescost_ac_mobile_admin'] 
													+ $acinsdata['salescost_ac_code_admin'] 
													+ $acinsdata['salescost_ac_referer_admin'];
	$acinsdata['ac_salescost_admin']			= $acinsdata['ac_salescost_admin_promotion'] + $acinsdata['ac_salescost_admin_sales'];

	// 정산 입점사 부담금
	$acinsdata['ac_salescost_provider_promotion']= $acinsdata['salescost_ac_emoney_provider']
													+ $acinsdata['salescost_ac_cash_provider']
													+ $acinsdata['salescost_ac_enuri_provider'];
	$acinsdata['ac_salescost_provider_sales']	= $acinsdata['salescost_ac_event_provider'] 
													+ $acinsdata['salescost_ac_multi_provider'] 
													+ $acinsdata['salescost_ac_member_provider'] 
													+ $acinsdata['salescost_ac_coupon_provider']
													+ $acinsdata['salescost_ac_fblike_provider']
													+ $acinsdata['salescost_ac_mobile_provider']
													+ $acinsdata['salescost_ac_code_provider']
													+ $acinsdata['salescost_ac_referer_provider'];
	$acinsdata['ac_salescost_provider']			= $acinsdata['ac_salescost_provider_promotion'] + $acinsdata['ac_salescost_provider_sales'];
	$acinsdata['acc_ac_promotion_total']		= ($acinsdata['salescost_admin_promotion']) + ($acinsdata['ac_salescost_provider_promotion']);
	$acinsdata['acc_ac_sale_total']				= $acinsdata['ac_salescost_admin_sales'] + $acinsdata['ac_salescost_provider_sales'];
	$acinsdata['ac_salescost_total']			= $acinsdata['acc_ac_promotion_total'] + $acinsdata['acc_ac_sale_total'];
}

//네이버페이 결제방식 구분
function acc_npay_referer($data_order) {
	$CI =& get_instance(); 
	if($data_order['payment_type']) {
	  if(!preg_match('/네이버결제/',$data_order['payment_type'])){
	   $data_order['order_referer_npay']	= 'npg';
	  }else{
	   $data_order['order_referer_npay']	= 'npay';
	  }
	}else{
	  $npay_log = $CI->ordermodel->get_log($data_order['order_seq'],'pay',array("add_info"=>"npay"));
	  if(!preg_match('/간편결제/',$npay_log[0]['title']) && $npay_log[0]['title']){
		 $data_order['order_referer_npay'] = "npg";
	  }
	  if(!$data_order['order_referer_npay']) $data_order['order_referer_npay'] = 'npay';
	}
	return $data_order['order_referer_npay'];
}


/**
* 정산대상 구분
* 매출 : 본사/위탁상품 주문은 미정산처리 대상으로 매출까지만 처리(미정산-당월)
* 정산 : 입점사상품/입점사반품배송비 주무은 정산대상
@
**/
function get_account_target($acinsdata, $optdata) {
	$account_target = 'sales';//미정산대상
	
	if( $optdata['order_type'] == 'shipping' ) {//배송비
		// 본사 또는 위탁배송 체크
		if($optdata['shipping_provider_seq'] > 1 && $optdata['provider_seq'] > 1) {//입점사상품 > 입점사배송일때
			$account_target = 'calculate';//정산대상
		}
	}else{//옵션
		if($optdata['provider_seq'] > 1) {//입점사상품
			$account_target = 'calculate';//정산대상
		}
	}
	return $account_target;
}

function acc_payment($payment) {
	$CI =& get_instance(); 
	if( $payment == 'point' ){
		$paymentstr = "N포인트";
	}else{
		$paymentstr = $CI->arr_payment[$payment];
	}
	return $paymentstr;
}

/**
* PG수수료방식과 상품수수료(퍼스트몰) 구문 분리
@
**/
function acc_seller_stats_query_str() {
	$CI =& get_instance(); 
	//PG수수료방식
	if($CI->accountallmodel->account_fee_ar['pg']){// (IFNULL(caltb.salescost_event,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_event_rest,0))
		$CalSelectSql	= "SELECT 
							p.provider_seq as provider_seq, p.provider_id as provider_id, p.provider_name as provider_name, p.calcu_count as calcu_count,
							sum( 
								IFNULL(
									if( caltb.account_type in ('refund','rollback') and caltb.order_goods_kind!='shipping',
										(caltb.exp_ea)
									,0)
								,0) 
							)
								AS refund_sum_ea,
							sum( 
								IFNULL(
									if( caltb.account_type in ('refund','rollback'), 
									(IFNULL(caltb.price,0) * IFNULL(caltb.exp_ea,0))
									,0)
								,0)
							) 
								AS refund_sum_price,
							sum( 
								IFNULL(
									if( (caltb.account_type in ('refund','rollback')), 
									( 
									
									 (IFNULL(caltb.salescost_code,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_code_rest,0))
									 +
									 (IFNULL(caltb.salescost_member,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_member_rest,0))
									 +
									 (IFNULL(caltb.salescost_fblike,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_fblike_rest,0))
									 +
									 (IFNULL(caltb.salescost_mobile,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_mobile_rest,0))
									 +
									 (IFNULL(caltb.salescost_referer,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_referer_rest,0))
									 +
									 (IFNULL(caltb.salescost_enuri,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_enuri_rest,0))
									 +
									 (IFNULL(caltb.salescost_emoney,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_emoney_rest,0))
									 +
									 (IFNULL(caltb.salescost_cash,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_cash_rest,0))
									)
									,0)
								,0)
							) 
								AS refund_sum_sales_admin_total,
							sum( 
								IFNULL(
									if( ( caltb.account_type in ('refund','rollback')), 
									( (IFNULL(caltb.npay_point_sale_unit,0)*IFNULL(caltb.exp_ea,0))+IFNULL(caltb.npay_point_sale_rest,0) )
									,0)
								,0)
							) 
								AS refund_sum_all_npay_point,
							sum( 
								IFNULL(
									if( caltb.account_type in ('refund','rollback'), 
										(IFNULL(caltb.api_pg_commission_price,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.api_pg_commission_price_rest,0))
									,0)
								,0)
							)
								AS refund_sum_commission_price,
								
							sum( 
								IFNULL(
									if( caltb.account_type in ('refund','rollback'), 
										(IFNULL(caltb.api_pg_sales_unit_feeprice,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.api_pg_sales_feeprice_rest,0))
									,0)
								,0)
							)
								AS refund_sum_feeprice,
							sum( 
								IFNULL(
									if( caltb.account_type not in ('refund','rollback') and caltb.order_goods_kind!='shipping',
										(caltb.exp_ea)
									,0)
								,0) 
							)
								AS sum_ea,
							sum( 
								IFNULL(
									if( caltb.account_type not in ('refund','rollback') AND (!(caltb.order_referer ='npay' and caltb.payment ='point')) , 
									(IFNULL(caltb.price,0) * IFNULL(caltb.exp_ea,0))
									,0)
								,0)
							) 
								AS sum_price,
							sum( 
								IFNULL(
									if( ( caltb.account_type not in ('refund','rollback') and caltb.order_referer ='npay' and caltb.payment ='point' ), 
									(IFNULL(caltb.price,0))
									,0)
								,0)
							) 
								AS sum_npay_point,
							sum( 
								IFNULL(
									if( ( caltb.account_type not in ('refund','rollback') and caltb.order_referer ='npg'), 
									( (IFNULL(caltb.npay_point_sale_unit,0)*IFNULL(caltb.exp_ea,0))+IFNULL(caltb.npay_point_sale_rest,0) )
									,0)
								,0)
							) 
								AS sum_all_npay_point,
							sum( 
								IFNULL(
									if( (caltb.account_type not in ('refund','rollback')), 
									(  
									 (IFNULL(caltb.salescost_code,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_code_rest,0))
									 +
									 (IFNULL(caltb.salescost_member,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_member_rest,0))
									 +
									 (IFNULL(caltb.salescost_fblike,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_fblike_rest,0))
									 +
									 (IFNULL(caltb.salescost_mobile,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_mobile_rest,0))
									 +
									 (IFNULL(caltb.salescost_referer,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_referer_rest,0))
									 +
									 (IFNULL(caltb.salescost_enuri,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_enuri_rest,0))
									 +
									 (IFNULL(caltb.salescost_emoney,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_emoney_rest,0))
									 +
									 (IFNULL(caltb.salescost_cash,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_cash_rest,0))
									)
									,0)
								,0)
							) 
								AS sum_sales_admin_total,
							sum( 
								IFNULL(
									if( caltb.account_type not in ('refund','rollback'), 
										(IFNULL(caltb.api_pg_commission_price,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.api_pg_commission_price_rest,0))
									,0)
								,0)
							)
								AS sum_commission_price,
							sum( 
								IFNULL(
									if( caltb.account_type not  in ('refund','rollback'), 
										(IFNULL(caltb.api_pg_sales_unit_feeprice,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.api_pg_sales_feeprice_rest,0))
									,0)
								,0)
							)
								AS sum_feeprice
						";
	}else{
		$CalSelectSql	= "SELECT 
						IFNULL(
							if( caltb.account_type in ('refund','rollback') and caltb.order_goods_kind!='shipping',
								(caltb.exp_ea)
							,0)
						,0) 
						AS refund_ea,
						IFNULL(
							if( caltb.account_type in ('refund','rollback'), 
							(IFNULL(caltb.price,0) * IFNULL(caltb.exp_ea,0))
							,0)
						,0)
						AS refund_price,
						IFNULL(
							if( (caltb.account_type in ('refund','rollback')), 
							( 
							 (IFNULL(caltb.salescost_event_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_event_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_multi_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_multi_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_code_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_code_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_member_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_member_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_fblike_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_fblike_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_mobile_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_mobile_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_referer_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_referer_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_enuri_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_enuri_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_emoney_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_emoney_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_cash_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_cash_provider_rest,0))
							)
							,0)
						,0)
						AS refund_sales_provider_total,
						IFNULL(
							if( caltb.account_type in ('refund','rollback'), 
								(
									case caltb.order_referer
										when 'storefarm' then IFNULL(((caltb.api_pg_sale_price - caltb.api_pg_support_price) + caltb.api_pg_support_price),0)
										when 'open11st' then IFNULL((caltb.api_pg_sale_price + caltb.api_pg_support_price),0)
										when 'coupang' then IFNULL((caltb.api_pg_sale_price + caltb.api_pg_support_price),0)
									else 0
									end
								)
							,0)
						,0)
						AS refund_pg_sale_price,
						IFNULL(
							if( caltb.account_type in ('refund','rollback'), 
								(IFNULL(caltb.cash_sale_unit,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.cash_sale_rest,0))
							,0)
						,0)
						AS refund_cash_use,
						IFNULL(
							if( caltb.account_type in ('refund','rollback'), 
								(IFNULL(caltb.commission_price,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.commission_price_rest,0))
							,0)
						,0)
						AS refund_commission_price,
						IFNULL(
							if( caltb.account_type in ('refund','rollback'), 
								(IFNULL(caltb.sales_unit_feeprice,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.sales_feeprice_rest,0))
							,0)
						,0)
						AS refund_feeprice,
						IFNULL(
							if( caltb.account_type not in ('refund','rollback') and caltb.order_goods_kind!='shipping',
								(caltb.exp_ea)
							,0)
						,0)
						AS ea,
						IFNULL(
							if( caltb.account_type not in ('refund','rollback'), 
							(IFNULL(caltb.price,0) * IFNULL(caltb.exp_ea,0))
							,0)
						,0)
						AS price,
						IFNULL(
							if( (caltb.account_type not in ('refund','rollback')), 
							( 
							 (IFNULL(caltb.salescost_event_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_event_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_multi_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_multi_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_code_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_code_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_member_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_member_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_fblike_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_fblike_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_mobile_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_mobile_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_referer_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_referer_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_enuri_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_enuri_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_emoney_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_emoney_provider_rest,0))
							 +
							 (IFNULL(caltb.salescost_cash_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_cash_provider_rest,0))
							)
							,0)
						,0)
						AS sales_provider_total,
						IFNULL(
							if( caltb.account_type not in ('refund','rollback'), 
								(
									case caltb.order_referer
										when 'storefarm' then IFNULL(((caltb.api_pg_sale_price - caltb.api_pg_support_price) + caltb.api_pg_support_price),0)
										when 'open11st' then IFNULL((caltb.api_pg_sale_price + caltb.api_pg_support_price),0)
										when 'coupang' then IFNULL((caltb.api_pg_sale_price + caltb.api_pg_support_price),0)
									else 0
									end
								)
							,0)
						,0)
						AS pg_sale_price,
						IFNULL(
							if( caltb.account_type not in ('refund','rollback'), 
								(IFNULL(caltb.cash_sale_unit,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.cash_sale_rest,0))
							,0)
						,0)
						AS cash_use,
						IFNULL(
							if( caltb.account_type not in ('refund','rollback'), 
								(IFNULL(caltb.commission_price,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.commission_price_rest,0))
							,0)
						,0)
						AS commission_price,
						IFNULL(
							if( caltb.account_type not  in ('refund','rollback'), 
								(IFNULL(caltb.sales_unit_feeprice,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.sales_feeprice_rest,0))
							,0)
						,0)
						AS feeprice,
						confirm_date
						";
/* 구버전
		$CalSelectSql	= "SELECT 
						p.provider_seq as provider_seq, p.provider_id as provider_id, p.provider_name as provider_name, p.calcu_count as calcu_count,
						sum( 
							IFNULL(
								if( caltb.account_type in ('refund','rollback') and caltb.order_goods_kind!='shipping',
									(caltb.exp_ea)
								,0)
							,0) 
						)
							AS refund_sum_ea,
						sum( 
							IFNULL(
								if( caltb.account_type in ('refund','rollback'), 
								(IFNULL(caltb.price,0) * IFNULL(caltb.exp_ea,0))
								,0)
							,0)
						) 
							AS refund_sum_price,
						sum( 
							IFNULL(
								if( caltb.account_type in ('refund','rollback'), 
									(IFNULL(caltb.commission_price,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.commission_price_rest,0))
								,0)
							,0)
						)
							AS refund_sum_commission_price,
							
						sum( 
							IFNULL(
								if( caltb.account_type in ('refund','rollback'), 
									(IFNULL(caltb.sales_unit_feeprice,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.sales_feeprice_rest,0))
								,0)
							,0)
						)
							AS refund_sum_feeprice,
						sum( 
							IFNULL(
								if( caltb.account_type not in ('refund','rollback') and caltb.order_goods_kind!='shipping',
									(caltb.exp_ea)
								,0)
							,0) 
						)
							AS sum_ea,
						sum( 
							IFNULL(
								if( caltb.account_type not in ('refund','rollback'), 
								(IFNULL(caltb.price,0) * IFNULL(caltb.exp_ea,0))
								,0)
							,0)
						) 
							AS sum_price,
						sum( 
							IFNULL(
								if( caltb.account_type not in ('refund','rollback'), 
									(IFNULL(caltb.commission_price,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.commission_price_rest,0))
								,0)
							,0)
						)
							AS sum_commission_price,
						sum( 
							IFNULL(
								if( caltb.account_type not  in ('refund','rollback'), 
									(IFNULL(caltb.sales_unit_feeprice,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.sales_feeprice_rest,0))
								,0)
							,0)
						)
							AS sum_feeprice
						";
*/
	}
return $CalSelectSql;
}
?>