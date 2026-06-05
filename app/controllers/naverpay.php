<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/front_base".EXT);
class naverpay extends front_base {

	# NPay V2.1
	public function __construct()
	{
		parent::__construct();
		error_reporting(E_ERROR|E_PARSE);

		$this->load->helper('order');
		$this->load->helper('shipping');
		$this->load->library('naverpaylib');
		$this->load->model('naverpaymodel');
		$this->load->model('goodsmodel');
		$this->load->model('cartmodel');
		$this->load->model('categorymodel');
		$this->load->model('Goodsfblike');
		$this->load->model('configsalemodel');
		if($_COOKIE['shopReferer']){
			$this->load->model('referermodel');
		}
	}

	# NPay V2.1
	public function buy()
	{
		$this->load->library("sale");
		$this->load->library('shipping');
		$this->load->model('shippingmodel');

		$this->naverpaylib->__construct('buy');
		$navercheckout	= $this->naverpaymodel->cfg_naverpay();
		$skin_version	= $_GET['skin_version'];
		$mode			= $_GET['mode'];

		# step1. cart inert

		# PAYED : 선불
		# ONDELIVERY : 착불
		if($_GET['goodsSeq'] > 0){
			//if($skin_version == "multi"){
			//	$shipping_paytype			= $_POST['shipping_prepay_info'];	# 선불/착불
			///}
		}

		$cart = $this->cartmodel->catalog();	//세번째인자값 : 주문 sale list 받아오기 위함.

		## 유입경로 full url, 유입경로 도메인
		$refererDomain = $_COOKIE['refererDomain'];
		$referer = $_COOKIE['shopReferer'];

		// cart list 정리 : 제외 key
			$excpt_opt = array();
			$excpt_opt['shipping']			= "";
			$excpt_opt['cart_suboptions']	= "";
			$excpt_opt['cart_inputs']		= "";
			$excpt_opt['option1']			= "";
			$excpt_opt['option2']			= "";
			$excpt_opt['option3']			= "";
			$excpt_opt['option4']			= "";
			$excpt_opt['option5']			= "";
			$excpt_opt['title1']			= "";
			$excpt_opt['title2']			= "";
			$excpt_opt['title3']			= "";
			$excpt_opt['title4']			= "";
			$excpt_opt['title5']			= "";
			$excpt_opt['tot_ori_price']		= "";
			$excpt_opt['basic_sale']		= "";
			$excpt_opt['event_sale_target'] = "";
			$excpt_opt['event_sale']		= "";
			$excpt_opt['multi_sale']		= "";
			$excpt_opt['event']				= "";
			$excpt_opt['eventEnd']			= "";
			$excpt_opt['ori_price']			= "";
			$excpt_opt['tot_price']			= "";

		$cart_sort			= array();
		$cart_seq_list		= array();
		$total_sale_price	= array();
		$goods_sales		= array();
		$goods_ea			= array();
		$goods_shipping		= 0;
		$select_goods_cnt	= 0;

		//-------------------------------------------------------------------------------
		// 할인정책 적용 관련(cart_seq)
		$return_cart_seq	= array();

		# 선택한 상품만 골라내기
		$cart_list = array();
		if(!$_GET['goodsSeq']){
			foreach($cart['list'] as $key => $val){

				if(!in_array($val['cart_option_seq'],$_POST['cart_option_seq'])) continue;

				$cart_list[] = $val;
			}
		}else{
			$cart_list = $cart['list'];
		}

		if(count($cart_list) < 1){
			//네이버 페이로 주문할 상품을 먼저 선택해 주세요.
			openDialogAlert(getAlert('os219'), 350, 140, 'parent', '');
			exit;
		}

		# 네이버페이 주문가능 상태 체크
		$goods_arr = array();
		foreach ($cart_list as $row){

			$selected_goods = false;	//선택한 상품 여부
			$_except		= false;	//주문불가여부
			$_except_msg	= "";
			$alert_h		= 170;
			$goods_arr[]	= $row['goods_seq'];

			$return_cart_seq[]				= $row['cart_seq'];
			$goods_ea[$row['goods_seq']]	+= $row['ea'];

			//if($selected_goods) $select_goods_cnt++;	//총 선택상품 갯수

			# 네이버페이 주문 불가 상품 체크 시작
			//if($selected_goods){

			//선택한 옵션의 주문 불가 체크
			$options		= array();
			for($i=1; $i <= 5; $i++){
				if($row["option".$i]) $options[] = array("title" => $row["title".$i],"option" => $row["option".$i]);
			}

			$suboptions		= $row['cart_suboptions'];
			$inputs			= $row['cart_inputs'];
			$not_buy_chk	= $this->goodsmodel->npay_not_buy_check($row,$options,$suboptions,$inputs,$navercheckout);
			$_except		= $not_buy_chk['not_buy_npay'];
			$_except_msg	= $not_buy_chk['not_buy_msg'];

			if($_except == true){

				if(!$_POST['goodsSeq']){
					$_except_msg = "<span class=fx12>[상품명: ".$row['goods_name']."]<br /><span class=red>".$_except_msg."</span></span>";
				}
				$this->naverpaylib->order_except_msg($_except_msg);
			}
			//}
			# 네이버페이 주문 불가 상품 체크 종료.

		}

		// 상품 정보로 return url 지정 :: 2017-03-24 lwh
		$goods_arr	= array_unique($goods_arr);
		$domain		= $_SERVER['HTTP_HOST'];
		if(!strstr("http",$domain)) $domain = "http://".$domain;
		if (count($goods_arr) > 1)
				$this->naverpaylib->return_url = $domain . "/order/cart";
		else	$this->naverpaylib->return_url = $domain . "/goods/view?no=" . $goods_arr[0];

		$idx				= 0;
		$r_shipping_group	= array();

		if($_POST['nation'])	$ship_ini['nation']	= $_POST['nation'];
		$ship_ini				= array('nation' => "KOREA");
		$ini_info				= $this->shipping->set_ini($ship_ini);
		$shipping_group_list	= $this->shipping->get_shipping_groupping($cart_list);

		foreach($shipping_group_list as $shipping_group_id => $shipping_group){

			foreach($shipping_group['goods'] as $k=>$list){

				# 주문자가 선택한 배송방법(배송정책)
				if($skin_version == "multi"){

					/*
					if($_POST['goodsSeq']){
						$selected_shippping_set_seq	= $_POST['shipping_group'];
					}else{
						$selected_shippping_set_seq	= $list['shipping_method'];
					}

					$shipping_set = $this->shippingmodel->load_shipping_set_detail($selected_shippping_set_seq);
					debug($shipping_set);
					exit;
					if($shipping_set['npay_order_possible'] != "Y"){
						$_except_msg = "<span class=fx12>";
						if(!$_POST['goodsSeq']){
							$_except_msg .= "[상품명: ".$list['goods_name']."]<br />";
						}
						$_except_msg .= "<span class=red>선택한 배송방법은 네이버페이 주문이 불가합니다.";
						if($shipping_set['npay_order_impossible_msg']) $_except_msg .= "-".$shipping_set['npay_order_impossible_msg'];
						$_except_msg .= "</span></span>";
						$this->naverpaylib->order_except_msg($_except_msg);
					}
					*/
				}


				# 주문시 선택한 배송정책
				$shipping_set								= $shipping_group['cfg'];
				$shipping_set['shipping_group_id']			= $shipping_group_id;		//새로운 배송정책의 배송그룹
				# 배송그룹 무료배송[묶음배송] 정책 사용시 함께 주문하는 상품 모두 무료.
				$shipping_set['shipping_std_group_free']	= $shipping_group['shipping_std_group_free'];	//기본배송비 무료
				$shipping_set['shipping_add_group_free']	= $shipping_group['shipping_add_group_free'];	//추가배송비 무료

				$goods_seq			= $list['goods_seq'];
				$cart_seq			= $list['cart_seq'];
				$cart_option_seq	= $list['cart_option_seq'];


				// 카테고리정보
				$tmparr2			= array();
				$categorys			= $this->goodsmodel->get_goods_category($goods_seq);
				foreach($categorys as $key => $data){
					$tmparr			= $this->categorymodel->split_category($data['category_code']);
					foreach($tmparr as $cate)	$tmparr2[]	= $cate;
				}
				if($tmparr2){
					$tmparr2			= array_values(array_unique($tmparr2));
					$list['r_category']	= $tmparr2;
				}

				$list['event_seq'] = $list['event']['event_seq'];

				// 옵션 기본 판매가
				$list['default_price'] = floor($this->naverpaymodel->option_default_price($goods_seq));
				if($list['event_seq']) {
					//기본 옵션가를 기준으로 price, consumer_price 계산함
					//이벤트 할인가는 기본할인으로 적용
					$default_option = $this->goodsmodel->get_default_option($goods_seq);
					$eventData = get_event_price($default_option['price'], $goods_seq, $list['r_category'], $default_option['consumer_price']);
					if($eventData['target_sale'] == 1 && $default_option['consumer_price'] > 0 ){//정가기준
						$list['default_price'] = $default_option['consumer_price'] - $eventData['event_sale_unit'];
					} else { // 정가기준 이외에는 판매가에 이벤트 할인가 뺌
						$list['default_price'] -= $eventData['event_sale_unit'];
					}
				}

				// 단일옵션인지 확인.
				// 단일옵션  : 필수옵션 및 입력옵션이 존재하지 않을 때(추가옵션만 존재하거나 모두(필수,입력,추가) 존재하지 않을때)
				$opt_cnt	= 0;
				$inputs_cnt = 0;
				$opt_data = $this->goodsmodel->get_option(array("goods_seq"=>$goods_seq));
				if($list['cart_inputs']){
					foreach($list['cart_inputs'] as $inputs){
						if($inputs['type'] ==  "text" || $inputs['type'] ==  "edit") $inputs_cnt++;
					}
				}
				$opt_cnt = count($opt_data->result_array()) + $inputs_cnt;
				$list['opttype'] = ($opt_cnt > 1)? 'multi':'single';

				$opt_seq		= $list['option_seq'];
				$opt_info		= $this->naverpaymodel->select_option_code(array($goods_seq,$opt_seq));

					//basic,multi 할인은 기본가로 적용됨.
					unset($param, $sales);
					$param['npay']					= true;
					$param['npay_sale']				= array('basic','event','multi','member','like','referer','mobile');
					$param['npay_member_group_seq']	= "0";	//비회원 할인 정책 적용
					$param['option_type']			= 'option';
					$param['consumer_price']		= $list['consumer_price'];
					$param['price']					= $list['org_price'];
					$param['sale_price']			= '';
					$param['ea']					= $list['ea'];
					$param['goods_ea']				= $goods_ea[$goods_seq];
					$param['category_code']			= $list['r_category'];
					$param['goods_seq']				= $goods_seq;
					$param['goods']					= $list;

					$this->sale->set_init($param);
					$sales	= $this->sale->calculate_sale_price('order');

				// options 따로 정리
					$options = array();
					$options['option_seq']			= $opt_seq;
					$options['cart_seq']			= $list['cart_seq'];
					$options['cart_option_seq']		= $list['cart_option_seq'];
					$options['ea']					= $list['ea'];
					$options['type']				= 'single';
					for($i=1; $i<=5; $i++){
						$options['option'.$i]		= $list['option'.$i];
						$options['title'.$i]		= $list['title'.$i];
						$options['optioncode'.$i]	= $opt_info['optioncode'.$i];
						if($options['title'.$i]) $options['type'] = "multi";
					}


					//기본할인액 합계(event,multi,basic)
					//추가할인 적용가(member,like,referer,mobile)
					$sale_price_txt1 = $list['default_price'] - $list['price'];
					$sale_price_txt2 = $list['price'] - $sales['one_result_price'];
					//옵션별 할인액(기본판매액 - 총 할인가)
					$default_sales	= $sales['one_result_price'] - $list['default_price'];

					//옵션 추가 비용=최종할인가(기본할인가-추가할인) - 옵션기본판매가
					$options['opt_add_price']		= $default_sales;
					$options['goods_seq']			= $goods_seq;
					$options['goods_code']			= $list['goods_code'];
					$options['consumer_price']		= $list['consumer_price'];
					$options['supply_price']		= $list['supply_price'];
			
					if($list['commission_type'] == 'SACO' || $list['commission_type'] == ''){
						//수수료 방식 정산
						if($list['price']) {
							## 이벤트 기간 입점사 판매 수수료 계산 leewh 2014-06-16
							if ($list['provider_seq'] > 1 && $list['event']['event_seq']) {
								if ($list['event']['saller_rate_type']==1) {
									$list['commission_rate'] = $list['event']['saller_rate'];
								} else if ($list['event']['saller_rate_type']==2) {
									// 이벤트 기간 입점사 판매 수수료 계산 수정 lgs 2014-12-09
									$list['commission_rate'] = (float) ( $list['commission_rate'] + $list['event']['saller_rate'] );
								}else if ($list['event']['saller_rate_type']==0) {		// 이벤트 수수료 계산 2018-08-06
									if($list['event']['rate_type_saco'] == 'ignore'){
										$list['commission_rate'] = $list['event']['saco_value'];
									}else if($list['event']['rate_type_saco'] == 'plus'){
										$list['commission_rate'] = get_cutting_price( $list['commission_rate'] + $list['event']['saco_value'] );
									}else if($list['event']['rate_type_saco'] == 'minus'){
										$list['commission_rate'] = get_cutting_price( $list['commission_rate'] - $list['event']['saco_value'] );
									}
								}
							}
							$options['commission_price'] = $list['price']*(100-$list['commission_rate'])/100;
						}
					}else{
						//공급가 방식 정산
						if($list['commission_type'] == 'SUPR'){
							$options['commission_price']	= $list['commission_rate'];
						}else{
							$options['commission_price']	= (int) $list['consumer_price'] * $list['commission_rate'] /100;;
						}
					}

					// 정산가 소수점 버림 처리
					$options['commission_price'] = get_cutting_price($options['commission_price']);

					## 쿠폰할인 할인부담금 적용
					$this->load->model('couponmodel');
					$salescost_provider_coupon	= $this->couponmodel->get_salecost_provider($list);
					//$options['salescost_provider_coupon']	= $salescost_provider_coupon;//@2017-01-09
					$options['commission_price']			= $options['commission_price'] - $salescost_provider_coupon;

					## 프로모션 할인부담금 적용
					$this->load->model('promotionmodel');
					$salescost_provider_promotion	= $this->promotionmodel->get_salecost_provider($list);
					//$options['salescost_provider_promotion']	= $salescost_provider_promotion; //@2017-01-09
					$options['commission_price']				= $options['commission_price'] - $salescost_provider_promotion;

					## 유입경로 할인부담금 적용
					$this->load->model('referermodel');
					$salescost_provider_referer	= $this->referermodel->get_salecost_provider($list);
					//$options['salescost_provider_referer']	= $salescost_provider_referer;//@2017-01-09
					$options['commission_price']				= $options['commission_price'] - $salescost_provider_referer;
					
					# 원화기준 정산가 : @2017-01-09 추후 원단위 금액 필드추가
					if($options['commission_price'] > 0){
						//$options['commission_price_krw'] = get_currency_exchange($options['commission_price'],"KRW",$this->config_system['basic_currency']);
					}else{
						//$options['commission_price_krw'] = 0;
					}

					$options['commission_type']		= $list['commission_type'];
					$options['commission_rate']		= $list['commission_rate'];
					$options['org_price']			= $list['org_price'];		//할인전 판매가
					$options['tot_ori_price']		= $list['tot_ori_price'];	//할인전 판매가 * ea
					$options['ori_price']			= $list['ori_price'];		//할인후 판매가
					$options['tot_price']			= $list['tot_price'];		//할인후 판매가 * ea
					$options['basic_sale']			= $list['basic_sale'];
					$options['event_sale_target']	= $list['event_sale_target'];
					$options['event_sale']			= $sales['one_sale_list']['event'];
					$options['multi_sale']			= $sales['one_sale_list']['multi'];
					$options['event']				= $list['event'];
					$options['event_seq']			= $list['event_seq'];
					$options['eventEnd']			= $list['eventEnd'];
					$options['inputs']				= $list['cart_inputs'];
					$options['member_sale']			= $sales['one_sale_list']['member'];	//수량별할인
					$options['like_sale']			= $sales['sale_list']['like'];			//할인*수량
					$options['referer_sale']		= $sales['sale_list']['referer'];
					$options['mobile_sale']			= $sales['sale_list']['mobile'];

					$options['goods_price']			= $list['price'];		//할인미적용 판매가(ori_price / ori_price 변질)
					$options['original_price']		= $sales['one_after_price']['original'];	//할인미적용 정가
					$options['sale_price'] 			= $list['sale_price'];		//할인가격(개당)
					$options['referer_sale_unit']	= $sales['one_sale_list']['referer'];//유입경로할인(개당)
					$options['mobile_sale_unit']	= $sales['one_sale_list']['mobile'];//모바일할인(개당)

					$options['referer_domain']		= $refererDomain;
					$options['referer']				= $referer;
					$options['shipping_store_seq']	= $list['shipping_store_seq'];		# 수령매장 정보
					$options['shipping_charge']		= $shipping_group['shipping_charge'];	# 배송비 수수료
					$options['return_shipping_charge']	= $shipping_group['return_shipping_charge'];	# 반품배송비 수수료

				// 배송 그룹별 저장
				/*
				$shipping_group = $list['shipping_group'];
				$r_shipping_group[$shipping_group]['goods_seq'][]				= $list['goods_seq'];
				$r_shipping_group[$shipping_group]['category_code']				= $list['r_category'];
				$r_shipping_group[$shipping_group]['brand_code']				= $list['r_brand'];
				$r_shipping_group[$shipping_group]['provider_seq']				= $list['provider_seq'];
				$r_shipping_group[$shipping_group]['shipping_policy']			= $list['shipping_policy'];
				$r_shipping_group[$shipping_group]['goods_shipping_policy']		= $list['goods_shipping_policy'];
				$r_shipping_group[$shipping_group]['unlimit_shipping_price']	= $list['unlimit_shipping_price'];
				$r_shipping_group[$shipping_group]['limit_shipping_price']		= $list['limit_shipping_price'];
				$r_shipping_group[$shipping_group]['limit_shipping_ea']			= $list['limit_shipping_ea'];
				$r_shipping_group[$shipping_group]['limit_shipping_subprice']	= $list['limit_shipping_subprice'];
				$r_shipping_group[$shipping_group]['shipping_weight_policy']	= $list['shipping_weight_policy'];
				$r_shipping_group[$shipping_group]['price']						+= $list['tot_price'];
				$r_shipping_group[$shipping_group]['unit_price']				+= $list['price'];
				$r_shipping_group[$shipping_group]['ea']						+= $list['ea'];
				$r_shipping_group[$shipping_group]['tax']						= $list['tax'];
				$r_shipping_group[$shipping_group]['shipping_provider_seq']		= $list['shipping_provider_seq'];
				$r_shipping_group[$shipping_group]['shipping_method']			= $list['shipping_method'];
				*/
				$suboptions = $list['cart_suboptions'];

				if($old_goods_seq != $goods_seq) $sub_sort[$goods_seq] = 0;

				//기본할인, 멤버할인만 적용됨.
				foreach($suboptions as $sub_k=> $subdata){

					$sub_info = $this->naverpaymodel->select_suboption_code(array($goods_seq,$subdata['suboption_seq']));
					$subdata['goods_code']			= $list['goods_code'];
					$subdata['optioncode']			= $sub_info['suboption_code'];

					//----> sale library 적용 ( 정가기준 목록에서는 sale_price를 넘기지 않음 )
					unset($param, $sales);
					$param['option_type']			= 'suboption';
					$param['sub_sale']				= $subdata['sub_sale'];
					$param['consumer_price']		= $subdata['consumer_price'];
					$param['price']					= $subdata['price'];
					$param['sale_price']			= $subdata['price'];
					$param['ea']					= $subdata['ea'];
					$param['goods_ea']				= '';
					$param['category_code']			= $list['r_category'];
					$param['goods_seq']				= $goods_seq;
					$param['goods']					= $list;
					$this->sale->set_init($param);
					$sales								= $this->sale->calculate_sale_price('order');

					if($subdata['commission_type'] == 'SACO' || $subdata['commission_type'] == ''){
						//수수료 방식 정산
						if($subdata['price']) {
							## 이벤트 기간 입점사 판매 수수료 계산 leewh 2014-06-16
							if ($subdata['provider_seq'] > 1 && $subdata['event']['event_seq']) {
								if ($subdata['event']['saller_rate_type']==1) {
									$subdata['commission_rate'] = $subdata['event']['saller_rate'];
								} else if ($subdata['event']['saller_rate_type']==2) {
									// 이벤트 기간 입점사 판매 수수료 계산 수정 lgs 2014-12-09
									$subdata['commission_rate'] = (float) ( $subdata['commission_rate'] + $subdata['event']['saller_rate'] );
								}
							}
							$subdata['commission_price'] = $subdata['price']*(100-$subdata['commission_rate'])/100;
						}
					}else{
						//공급가 방식 정산
						if($subdata['commission_type'] == 'SUPR'){
							$subdata['commission_price']	= $subdata['commission_rate'];
						}else{
							$subdata['commission_price']	= (int)$subdata['consumer_price'] * $subdata['commission_rate'] /100;
						}
					}

					// 정산가 소수점 버림 처리
					$subdata['commission_price'] = get_cutting_price($subdata['commission_price']);

					# 원화기준 정산가 : @2017-01-09 추후 원단위 금액 필드추가
					if($subdata['commission_price'] > 0){
						//$subdata['commission_price_krw'] = get_currency_exchange($subdata['commission_price'],"KRW",$this->config_system['basic_currency']);
					}else{
						//$subdata['commission_price_krw'] = 0;
					}


					$subdata['option_seq']			= $opt_seq;
					$subdata['original_price']		= $sales['one_sale_list']['original'];
					$subdata['basic_sale']			= $sales['one_sale_list']['basic'];
					$subdata['member_sale']			= $sales['one_sale_list']['member'];
					$subdata['referer_domain']		= $refererDomain;
					$subdata['referer']				= $referer;
					$subdata['shipping_charge']		= $shipping_group['shipping_charge'];	# 배송비 수수료
					$subdata['return_shipping_charge']	= $shipping_group['return_shipping_charge'];	# 반품배송비 수수료

					$suboptions[$sub_k] = $subdata;
				}

				$old_goods_seq = $goods_seq;

				$list = array_diff_key($list,$excpt_opt);

				$images = $this->goodsmodel->get_goods_image($goods_seq);
				$list['images'] = $images[1]['list1'];

				if(!$cart_sort[$cart_seq][$goods_seq][$cart_option_seq]){
					//$list['ea']			= $goods[$goods_seq]['ea'];
					$cart_sort[$cart_seq][$goods_seq][$cart_option_seq] = $list;
					//개별배송비 합
					$cart_sort[$cart_seq][$goods_seq][$cart_option_seq]['goods_shipping'] = $cart['shipping_group_price'][$list['shipping_group']]['goods'];
				}

				$cart_sort[$cart_seq][$goods_seq][$cart_option_seq]['options'][]		= $options;
				$cart_sort[$cart_seq][$goods_seq][$cart_option_seq]['shipping_set']		= $shipping_set;

				foreach($suboptions as $sub_k=> $subdata){
					$cart_sort[$cart_seq][$goods_seq][$cart_option_seq]['suboptions'][]	= $subdata;
				}

			}

		}

		//-------------------------------------------------------------------------------
		# step2. cart_sort to XML
		$goods_xml			= $goods_info = array();
		$return_cart_seq	= array_unique($return_cart_seq);
		$return_custom_code = urlencode(implode(",",$return_cart_seq));
		$session_id			= session_id();
		$mktime				= mktime();

		# CPA, 지식쇼핑유입 등의 광고 관련 코드
		$interface_info = array();
		$interface_info['merchantCustomCode1']	= base64_encode($session_id.'_'.$mktime);
		$interface_info['salesCode']			= $salesCode;
		// CPA 스크립트 가이드 설치업체는 해당 값 전달
		$interface_info['cpaInflowCode']		= urlencode($_COOKIE["CPAValidator"]);
		// 네이버마일리지 유입 경로 코드
		$interface_info['mileageInflowCode']	= "";
		// 네이버 서비스 유입 경로 코드
		$interface_info['naverInflowCode']		= urlencode($_COOKIE["NA_CO"]);
		//CTS 네이버검색광고 이용가맹점 중 전환데이터를 원할경우 SA URL파라미터중 NVADID를 입력
		$interface_info['saClickId']			= $_COOKIE['NVADID'];
		$this->naverpaylib->interface_info		= $interface_info;

		$idx = 0;
		foreach($cart_sort as $cart_seq=>$cart_data){

			foreach($cart_data as $goods_seq=>$goods_data){

				foreach($goods_data as $cart_option_seq=>$data){

					$shipping_packageId	= $data['shipping_set']['shipping_group_id'];			//배송그룹 ID
					$shipping_paytype	= $data['shipping_prepay_info'];		//배송비결제방법(선불,착불)

					// fm_partner_order_detail insert (할인내역 저장)
					if($_POST['goodsSeq'] > 0){
						$shipping_method = $shipping_paytype;
					}else{
						$shipping_method = $data['shipping_method'];
					}

					$arr = array("goods_seq"			=> $goods_seq,
								"mode"					=> $mode,
								"session_id"			=> $session_id,
								"mktime"				=> $mktime,
								"shipping_method"		=> $shipping_method,
								"shipping_packageId"	=> $shipping_packageId,
								"shipping_group_policy" => $shipping_group_policy,
								"shipping_paytype"		=> $shipping_paytype,
								"provider_seq"			=> $data['provider_seq'],
								"idx"					=> $idx,
								"shipping_set"			=> $data['shipping_set'],
								"tax"					=> $data['tax']
							);


					foreach($data['options'] as $opt_k=>$option){
						$input_option = array();
						if($option['inputs']){
							foreach($option['inputs'] as $inp_k=>$inp){
								if(trim($inp['input_value']) == ''){
									$inp_value = "입력없음";
								}else{
									$inp_value = $inp['input_value'];
								}
								$data['options'][$opt_k]['inputs'][$inp_k]['input_value'] = $inp_value;
							}
						}
					}

					$this->naverpaymodel->partner_order_detail("option",$data['options'],$arr);
					$this->naverpaymodel->partner_order_detail("suboption",$data['suboptions'],$arr);

					list($goods_xml[],$goods_info_product[]) = $this->naverpaylib->product_xml_data($arr,$data,$total_sale_price);

					$idx++;
				}
			}
		}

		# 배송그룹별 최종 배송비 확인. (배송비가 20만원 이상일 시 주문 불가)
		$return_shipping_price = array();
		foreach($goods_info_product as $k => $product){

			$return_ship_type = explode("@",$product['return_ship_type']);
			$return_shipping_price[$return_ship_type[0]] = $return_ship_type[2];

			unset($goods_info_product[$k]['return_ship_type']);
		}

		foreach($return_shipping_price as $shipp_price){
			if($shipp_price > 200000){
				//배송비 20만원 초과시 네이버페이 주문이 불가합니다.
				openDialogAlert(getAlert('os220'), 450, 140, 'parent', '');
				exit;
			}
		}

		//할인정보 검색용
		// session_id, referer_seq, event_seq
		$xml_data	= array();
		$xml_data[] = $this->naverpaylib->set_header();			// 인증정보 포함
		$xml_data[] = $this->naverpaylib->set_interface();	// 인터페이스정보
		$xml_data[] = implode("\n",$goods_xml);	// 주문상품
		$xml_data[] = $this->naverpaylib->set_footer();		// 인증정보
		$data = implode("\n",$xml_data);
		//debug($data);
		//-------------------------------------------------------------------------------
		//상품정보확인 URL 생성
		$goods_info_url = array();
		$goods_info_url['product'] = $goods_info_product;
		$goods_info_url['supplementSearch']		= "true";
		$goods_info_url['optionSearch']			= "true";
		$goods_info_url['merchantCustomCode1']	= base64_encode($session_id.'_'.$mktime);
		$goods_info = $this->naverpaylib->callback_goods_info($goods_info_url);
		//debug($goods_info);
		//exit;
		//-------------------------------------------------------------------------------
		# step3. navercheckout
		$this->naverpaylib->operation = "npay_buy";
		$param = $this->naverpaylib->send($data);

		if ($param[0] == "SUCCESS") { // 성공일 경우

			$requestParam = "/".$param[1]."/".$param[2];

		}else{

			if(!$param[1]) $message = "[NPay]503 Service Temporarily Unavailable"; else $message = $param[1];
			openDialogAlert($message,400,140,'parent');
			exit;
		}
		// 주문서 URL redirect
		$redirectUrl = $this->naverpaylib->targetLink.$requestParam;
		//-------------------------------------------------------------------------------
		//echo "<script type='text/javascript'>var naver = window.open(); naver.location.href='".$redirectUrl."';</script>";
		//exit;
		echo "<script type='text/javascript'>parent.location.href='".$redirectUrl."';</script>";
		exit;
	}


	public function navercheckout_add($shipping_method)
	{
		$member_seq = "";
		$pre_cart_seqs = "";
		$mode = "direct";

		$this->load->model('cartmodel');
		$this->load->model('Goodsfblike');

		if( !isset($_POST['option']) ){
			//옵션을 선택해 주세요.
			openDialogAlert(getAlert('os221'),400,140,'parent',"");
			exit;
		}

		$goods_seq = (int) $_POST['goodsSeq'];
		$this->load->model('goodsmodel');
		$inputs = $this->goodsmodel->get_goods_input($goods_seq);
		$inputs_required = false;
		$file_num = 0;
		foreach($inputs as $key_input => $data_input){

			$_POST['inputsValue'][$key_input] = trim( $_POST['inputsValue'][$key_input] );
			if( $data_input['input_require'] == 1 && !$_POST['inputsValue'][$key_input] && $data_input['input_form'] != 'file' ){
				//옵션은 필수입니다.
				openDialogAlert(addslashes($data_input['input_name']) . " ".getAlert('os222'),400,140,'parent',"");
				exit;
			}else if( $data_input['input_require'] == 1 && $data_input['input_form'] == 'file' && !$_FILES['inputsValue']['tmp_name'][$file_num] ){
				openDialogAlert(addslashes($data_input['input_name']) . " ".getAlert('os222'),400,140,'parent',"");
				exit;
			}elseif($data_input['input_require'] == 1){
				$inputs_required = true;
			}

			if( $data_input['input_form'] == 'file' ){
				$file_num++;
			}
		}

		if(!$_POST['suboptionTitle']) $_POST['suboptionTitle'] = array();
		$suboption_required = false;
		foreach($_POST['suboption_title_required'] as $required_title){
			if( !in_array($required_title,$_POST['suboptionTitle']) ){
				openDialogAlert(addslashes($required_title) . " ".getAlert('os222'),400,140,'parent',"");
				exit;
			}
			$suboption_required = true;
		}

		foreach($_POST['optionEa'] as $k1 => $ea){
			for($i=1;$i<=5;$i++){
				if(!isset($_POST['option'][$i][$k1])){
					$_POST['option'][$i][$k1] = "";
					$_POST['optionTitle'][$i][$k1] = "";
				}
			}
		}

		$session_id = session_id();
		if($this->userInfo['member_seq']) $member_seq = $this->userInfo['member_seq'];

		if($mode != "cart"){
			// 바로구매 시
			$this->cartmodel->delete_mode($mode);
		}

		$insert_data['goods_seq'] 	= $goods_seq;
		$insert_data['session_id'] 	= $session_id;
		$insert_data['member_seq'] 	= $member_seq;
		$insert_data['distribution'] = $mode;
		$insert_data['regist_date '] = $insert_data['update_date'] = date('Y-m-d H:i:s',time());

		$fb_data = $this->Goodsfblike->get_data(array("select"=>"like_seq","whereis"=>"AND (session_id='$session_id' OR member_seq='$member_seq')"));
		$insert_data['fblike'] = 'N';
		if(  $fb_data['like_seq'] ) $insert_data['fblike'] = 'Y';


		$this->db->insert('fm_cart', $insert_data);
		$cart_seq = $this->db->insert_id();

		$path = ROOTPATH."data/order/";
		if(!is_dir($path)){
			@mkdir($path);
			@chmod($path,0777);
		}

		unset($insert_data);
		foreach($_POST['optionEa'] as $k1 => $ea){
			for($i=0;$i<5;$i++){
				if( !isset($_POST['option'][$i][$k1]) || !$_POST['option'][$i][$k1] ) $_POST['option'][$i][$k1] = "";
				if( !isset($_POST['optionTitle'][$i][$k1]) || !$_POST['optionTitle'][$i][$k1] ) $_POST['optionTitle'][$i][$k1] = null;
			}
			$insert_data['option1']		= $_POST['option'][0][$k1];
			$insert_data['title1']		= $_POST['optionTitle'][0][$k1];
			$insert_data['option2']		= $_POST['option'][1][$k1];
			$insert_data['title2']		= $_POST['optionTitle'][1][$k1];
			$insert_data['option3']		= $_POST['option'][2][$k1];
			$insert_data['title3']		= $_POST['optionTitle'][2][$k1];
			$insert_data['option4']		= $_POST['option'][3][$k1];
			$insert_data['title4']		= $_POST['optionTitle'][3][$k1];
			$insert_data['option5']		= $_POST['option'][4][$k1];
			$insert_data['title5']		= $_POST['optionTitle'][4][$k1];
			$insert_data['ea'] 			= $ea;
			$insert_data['cart_seq']	= $cart_seq;
			$insert_data['shipping_method']	= $shipping_method; // 택배선불 고정
			$this->db->insert('fm_cart_option', $insert_data);
			if($k1 == 0 )	$cart_option_seq = $this->db->insert_id();
		}

		unset($insert_data);
		if( isset($_POST['suboption']) ){
			foreach($_POST['suboption'] as $k1 => $suboption){
				if($_POST['suboptionEa'][$k1]){
					$insert_data['ea']				= $_POST['suboptionEa'][$k1];
					$insert_data['suboption_title']	= $_POST['suboptionTitle'][$k1];
					$insert_data['suboption']		= $suboption;
					$insert_data['cart_seq'] 		= $cart_seq;
					$insert_data['cart_option_seq'] = $cart_option_seq;
					$this->db->insert('fm_cart_suboption', $insert_data);
				}
			}
		}

		unset($insert_data);
		if( isset($_POST['inputsValue']) ){
			$i = 0;
			$j = 0;
			foreach($inputs as $key_input => $data_input){
				unset($insert_data);
				if($data_input['input_form']=='file'){
					if($_FILES['inputsValue']['name'][$j]){
						$tmp = explode(".",$_FILES['inputsValue']['name'][$j]);
						$fileName = "input_".$cart_seq."_".date('YmdHis')."_".$j.".".$tmp[count($tmp)-1];
						move_uploaded_file($_FILES['inputsValue']['tmp_name'][$j], $path.$fileName);
						$insert_data['type'] 		= 'file';
						$insert_data['input_title'] = $data_input['input_name'];
						$insert_data['input_value'] = $fileName;
					}
					$j++;
				}else{
					$insert_data['type'] 		= 'text';
					$insert_data['input_title'] = $data_input['input_name'];
					if( $_POST['viewInputs'][$i] ) {
						$insert_data['input_value'] = $_POST['viewInputs'][$i];
					}else{
						$insert_data['input_value'] = (is_array($_POST['inputsValue'][$key_input]))?$_POST['inputsValue'][$key_input][$i]:$_POST['inputsValue'][$key_input];
					}
					$i++;
				}
				if($insert_data){
					$insert_data['cart_seq'] 	= $cart_seq;
					$insert_data['cart_option_seq'] = $cart_option_seq;
					$this->db->insert('fm_cart_input', $insert_data);
				}

			}
		}
	}

	# NPay V2.1
	public function npay_zzim_makeQueryString($data) {
		$ret .= 'ITEM_ID=' . urlencode($data['id']);
		$ret .= '&ITEM_NAME=' . urlencode($data['name']);
		$ret .= '&ITEM_DESC=' . urlencode($data['desc']);
		$ret .= '&ITEM_UPRICE=' . floor($data['uprice']);	// 네이버페이는 한화만 지원.
		$ret .= '&ITEM_IMAGE=' . urlencode($data['image']);
		$ret .= '&ITEM_THUMB=' . urlencode($data['thumb']);
		$ret .= '&ITEM_URL=' . urlencode($data['url']);
		return $ret;
	}

	# NPay V2.1
	# 네이버페이 찜 : 가이드상 상품 2개이상 가능하다 되어있으나 실제 1개 밖에 안됨.
	# 상품상세 : 사용
	# 장바구니 : 사용안함
	public function zzim()
	{

		$navercheckout	= config_load('navercheckout');
		$shopId			= $navercheckout['shop_id'];
		$certiKey		= $navercheckout['certi_key'];
		$queryString	= 'SHOP_ID='.urlencode($shopId);
		$queryString	.= '&CERTI_KEY='.urlencode($certiKey);
		$queryString	.= '&RESERVE1=&RESERVE2=&RESERVE3=&RESERVE4=&RESERVE5=';

		$goods = array();
		if($_POST['cart_option_seq']){

			$cart = $this->cartmodel->catalog('','','order');	//세번째인자값 : 주문 sale list 받아오기 위함.
			foreach($cart['list'] as $data){
				if(in_array($data['cart_option_seq'],$_POST['cart_option_seq'])){
					$goods[] = $data['goods_seq'];
				}
			}
		}else{
			$goods[]		= $_POST['goodsSeq'];
		}

		$domain = preg_replace("/^m\./","",$_SERVER['HTTP_HOST']);

		foreach($goods as $goods_seq){

			$data_goods		= $this->goodsmodel->get_goods($goods_seq);
			$data_images	= $this->goodsmodel->get_goods_image($goods_seq);
			$data_options	= $this->goodsmodel->get_goods_option($goods_seq);
			if($data_options)foreach($data_options as $k => $opt){
				if($k == 0) $uprice = $opt['price'];
				if($opt['default_option'] == 'y'){
					$data_goods['price'] = $opt['price'];
				}
			}

			$zzimgoods			= array();
			$zzimgoods['id']	= $data_goods["goods_seq"];
			$zzimgoods['name']	= strip_tags($data_goods['goods_name']);
			if($data_goods['summary']) $zzimgoods['desc']	= strip_tags($data_goods['summary']);
			if($data_goods['price'])	$zzimgoods['uprice'] = $data_goods['price'];
			//
			//$data_goods['goods_name']	= strip_tags($data_goods['goods_name']);
			//$name = $data_goods["goods_name"];

			if(strstr($data_images[1]['view']['image'],"http")){
				$zzimgoods['image']	= $data_images[1]['view']['image'];
			}else{
				$zzimgoods['image']	= "http://".$domain.$data_images[1]['view']['image'];
			}

			if(strstr($data_images[1]['list1']['image'],"http")){
				$zzimgoods['thumb']	= $data_images[1]['list1']['image'];
			}else{
				$zzimgoods['thumb']	= "http://".$domain.$data_images[1]['list1']['image'];
			}

			if(!preg_match("/http/",$data_images[1]['view']['image']))$image = "http://".$domain.$data_images[1]['view']['image'];
			if(!preg_match("/http/",$data_images[1]['list1']['image']))$thumb = "http://".$domain.$data_images[1]['list1']['image'];
			$zzimgoods['url'] = "http://".$domain."/goods/view?no=".$goods_seq;
			$queryString = $queryString.'&'.$this->npay_zzim_makeQueryString($zzimgoods);

			if($navercheckout['use']=='test'){
				$zzimUrl = 'https://test-pay.naver.com/customer/api/wishlist.nhn';
			}else{
				$zzimUrl = 'https://pay.naver.com/customer/api/wishlist.nhn';
			}

		}

		$cu = curl_init();
		curl_setopt($cu, CURLOPT_URL,$zzimUrl); // 데이터를 보낼 URL 설정
		curl_setopt($cu, CURLOPT_HEADER, FALSE);
		curl_setopt($cu, CURLOPT_FAILONERROR, TRUE);
		curl_setopt($cu, CURLOPT_HTTPHEADER, array('Content-type: application/x-www-form-urlencoded;charset=UTF-8'));
		curl_setopt($cu, CURLOPT_POST, 1); // 데이터를 get/post 로 보낼지 설정.
		curl_setopt($cu, CURLOPT_POSTFIELDS, $queryString); // 보낼 데이터를 설정. 형식은 GET 방식으로설정
		curl_setopt($cu, CURLOPT_RETURNTRANSFER, 1); // REQUEST 에 대한 결과값을 받을 것인지 체크.#Resource ID 형태로 넘어옴 :: 내장 함수 curl_errno 로 체크
		curl_setopt($cu, CURLOPT_TIMEOUT,60); // REQUEST 에 대한 결과값을 받는 시간 설정.
		curl_setopt($cu, CURLOPT_SSL_VERIFYPEER, 0); //
		curl_setopt($cu, CURLOPT_SSL_VERIFYHOST, 1); //
		$itemId = curl_exec($cu); // 실행

		//exit;
		if (curl_getinfo($cu, CURLINFO_HTTP_CODE) == 200) {
			$resultCode = 200;
			curl_close($cu);
		} else {
			echo('Response = '.curl_error($cu)."\n");
			curl_close($cu);
			exit(-1);
		}

		if($navercheckout['use']=='test'){
			if($this->_is_mobile_agent)
				$wishlistPopupUrl = "https://test-m.pay.naver.com/mobile/customer/wishList.nhn";
			else
				$wishlistPopupUrl = "https://test-pay.naver.com/customer/wishlistPopup.nhn";
		}else{
			if($this->_is_mobile_agent)
				$wishlistPopupUrl = "https://m.pay.naver.com/mobile/customer/wishList.nhn";
			else
				$wishlistPopupUrl = "https://pay.naver.com/customer/wishlistPopup.nhn";
		}

		$itemList = explode(",",$itemId);
		echo("<html>
		<body>
		<form name='frm' method='get' action='".$wishlistPopupUrl."'>
		<input type='hidden' name='SHOP_ID' value='".$shopId."'>
		");

		foreach($itemList as $itemId){
			echo "<input type='hidden' name='ITEM_ID' value='".$itemId."'>";
		}
		echo "
		</form>
		</body>
		";
		if ($resultCode == 200) {
		echo("<script>document.frm.target = '_top'; document.frm.submit();</script>
			");
		}
		echo("</html>");

	}

	## 중계서버로부터 주문 받기
	public function set_npay_order(){

		$contents = unserialize(base64_decode($_POST['npay_cont']));

		$orderdata = $contents['ProductOrderResponse'];
		$order_etc = $contents['OrderEtcInfo'];

		$this->naverpaylib->result_message_log("npay_get_order",$_POST);
		$this->naverpaylib->result_message_log("npay_get_order",$contents);

		//대용량처리 이슈로 DB 재연결 추가 @2017-03-09
		//$this->db->close();
		//$this->db->reconnect();
		$result = $this->naverpaymodel->set_order('',$orderdata,$order_etc);

		if($result){
			print_r(serialize($result));
		}else{
			print_r('error\n');
			print_r($this->db->last_query());
		}
	}

	## 중계서버로부터 상품리뷰 받기
	public function set_npay_goodsreview(){

		$contents = unserialize(base64_decode($_POST['npay_cont']));
		$result = $this->naverpaymodel->set_goods_review($contents);

		$this->naverpaylib->result_message_log("set_npay_goodsreview",$contents);

		if($result){
			$result = serialize($result);
		}

		echo $result;

	}

	## 중계서버로부터 판매자 QNA 받기
	public function set_npay_inquiry(){

		$contents = unserialize(base64_decode($_POST['npay_cont']));
		$this->naverpaylib->result_message_log("set_npay_inquiry",$contents);
		$result = $this->naverpaymodel->set_customer_inquiry($contents);
		if($result){ $result = serialize($result); }
		echo $result;
	}


	//NPay 상품주문조회(특정 주문건)
	public function get_product_order_info(){

		if($_GET['product_order_id']){
			$product_order_id = explode(",",$_GET['product_order_id']);

			if(!is_array($product_order_id)){
				$product_order_id = array($_GET['product_order_id']);
			}

		}
		$sc = array(
				'operation'			=>'GetProductOrderInfoList',
				'product_order_id'	=> $product_order_id,
		);
		//주문상세 XML Request
		if($product_order_id){
			$xml_data	= $this->naverpaylib->get_product_orderinfo($sc);
			//주문상세 조회
			$inforesult	= $this->naverpaylib->send($xml_data['request'],'order');
			if($inforesult['ResponseType']){
				// 조회 실패 주문
				if($inforesult['FailedProductOrderIDList']){
					$this->naverpaylib->result_message_log('GetProductOrderInfoList_Fail',$inforesult['FailedProductOrderIDList']);
				//조회 성공 주문
				}elseif($inforesult['ProductOrderInfoList']){
					$result = $this->naverpaymodel->set_order($xml_data['timestamp'],$inforesult,$order_list);
					debug($result);
				}
			}else{
				debug("nothing");
			}
		}

		debug("order update end");
	}

	# NPay 주문조회(전체 - 수동)
	public function exec_order_receive($status='',$startdt='',$extradata=''){

		$status			= $_GET['TYPE'];
		$search_date	= $_GET['search_date'];
		$search_type	= $_GET['search_type'];

		if(!$search_date) $search_date = date("Y-m-d");

		$search_timestamp = mktime();

		$startdt	= $this->naverpaymodel->getLocaltimeToGMT(date("Y-m-d H:i:s",$search_timestamp-(60*60*3)));
		$enddt		= $this->naverpaymodel->getLocaltimeToGMT();

		if(!$status) $status = "";
		$sc = array(
				'startdt'		=>$startdt,
				'enddt'			=>$enddt,
				'extradata'		=>$extradata,
				'operation'		=>'GetChangedProductOrderList',
				'status'		=>$status,
		);

		// 주문리스트 XML Request 생성
		$xml_data = $this->naverpaylib->get_product_orderlist($sc);

		//Request 원문보기
		if($_GET){if($_GET['xml']){
			$this->naverpaylib->print_xml($xml_data);
			exit;
		}}

		// soap 통신 결과수신
		$listresult = $this->naverpaylib->send($xml_data,'order');

		if($listresult){

			// 전체 건수가 1000건이 넘을때.
			$returned_data_count	= $listresult['ReturnedDataCount'];		//한번에 조회한 건수(최대 1000건)
			$hasmoredata			= $listresult['HasMoreData'];			//조회건수가 1000건 이상일때 true
			$more_data_timefrom		= $listresult['MoreDataTimeFrom'];		//다음 데이터 주문시각
			$InquiryExtraData		= $listresult['InquiryExtraData'];		//다음 데이터 주문번호

			if($listresult['ResponseType'] == "SUCCESS"){

				//주문상세
				$orderlist = $product_order_id = array();
				if($listresult['ChangedProductOrderInfoList']['LastChangedDate']){
					$orderlist[] = $listresult['ChangedProductOrderInfoList'];
				}else{
					$orderlist	= $listresult['ChangedProductOrderInfoList'];
				}

				if($orderlist){

					$order_desc = array();

					foreach($orderlist as $data){

						//해당 주문 정보 update 여부(shop, npay 주문 상태 배교)
						$update_order	= false;
						$update_order	= $this->naverpaymodel->get_product_update_use($data,'','update_order');

						//주문(배송,취소,반품,교환 포함)상태가 다르거나, 배송지가 변경되었을때 주문 정보 업데이트
						if($data['OrderID'] == "2016022411144410"){
							//$data['IsReceiverAddressChanged'] = "true";
						}

						$update_use = false;
						if($update_order['order'] != 'non') $update_use = true;
						if($update_order['delivery'] != 'non') $update_use = true;
						if($update_order['cancel'] != 'non') $update_use = true;
						if($update_order['return'] != 'non') $update_use = true;
						if($update_order['refund'] != 'non') $update_use = true;
						if($update_order['exchange'] != 'non') $update_use = true;

						if($update_use || $data['IsReceiverAddressChanged'] == 'true'){
							$order_desc[$data['ProductOrderID']]['is_receiver_changed'] = $data['IsReceiverAddressChanged'];
							$order_desc[$data['ProductOrderID']]['last_change_date'] = substr(str_replace("T"," ",$data['LastChangedDate']),0,19);;
							$product_order_id[] = $data['ProductOrderID'];
						}
					}

					//주문상세 XML Request
					if($product_order_id){

						$sc = array(
								'operation'			=>'GetProductOrderInfoList',
								'product_order_id'	=> $product_order_id,
						);
						$xml_data	= $this->naverpaylib->get_product_orderinfo($sc);
						//주문상세 조회
						$inforesult	= $this->naverpaylib->send($xml_data['request'],'order');

						if($inforesult['ResponseType']){
							// 조회 실패 주문
							if($inforesult['FailedProductOrderIDList']){
								$this->naverpaylib->result_message_log('GetProductOrderInfoList_Fail',$inforesult['FailedProductOrderIDList']);
							//조회 성공 주문
							}elseif($inforesult['ProductOrderInfoList']){
								$res = $this->naverpaymodel->set_order($xml_data['timestamp'],$inforesult,$order_desc);
								debug($res);
							}
						}
					}

				}

			}

			//주문데이터가 1000건 이상 더 존재한다면 추가 주문건 재귀호출
			if($hasmoredata == "true" && $InquiryExtraData){
				echo "추가호출 ";
				$this->exec_order_receive($more_data_timefrom,$InquiryExtraData);
			}
			//echo $result;
		}
	}

	# 주문수집 : 중계서버로부터 수동 수집
	public function get_order_receive(){

		# 중계서버에서 주문 가져오기 시작 -----
		if($this->naverpaylib->cfg_naverpay['use'] == "y"){
			$server_info = "ec";
		}elseif($this->naverpaylib->cfg_naverpay['use'] == "test"){
			$server_info = "sendbox";
		}else{
			exit;
		}

		$storeid = $this->naverpaylib->cfg_naverpay['shop_id'];

		$this->naverpaylib->operation = "manual_order_receive";

		$params = array("mode"			=> "order_receive",
						"server_info"	=> $server_info,
						"storeid"		=> $storeid
						);
		$result		= $this->naverpaylib->send($params,"get_order");
		$contents	= unserialize($result);
		$return_orderdata = $result;
		# 중계서버에서 주문 가져오기 종료 -----

		# 주문 처리 시작 -----
		if(!$contents || $contents['result'] == "error"){

			$message = ($contents['message'])?$contents['message']:"네이버페이 주문 수집 오류입니다.";
			openDialogAlert("<span class=fx12>".$message.'</span>',400,140,'parent',"parent.npay_order_receive_undisabled()");
			exit;

		}else{

			$orderdata	= $contents['ProductOrderResponse'];
			$order_etc	= $contents['OrderEtcInfo'];

			$result		= $this->naverpaymodel->set_order('',$orderdata,$order_etc);
			# 주문 처리 종료 -----

			# 주문번호 기준 총 건수
			$order_logs = $order_new = array();
			$log = array();
			foreach($result as $key => $data){

				if($key === "order_shipping_cost") continue;

				$log[] = $key . " : ".$data['order_seq'] ." :: ".$data['order_insert'];
				if($data['order_insert']){ $order_new[$data['order_seq']] = $data['order_seq']; }

				$order_logs[$data['order_seq']] = $data['order_seq'];
			}

			$order_cnt		= count($order_logs);
			$order_new_cnt	= count($order_new);

			# 중계서버에 상태 변경 시작 -----
			$this->naverpaylib->operation = "manual_order_receive";

			if($result){
				$result = serialize($result);
			}else{
				$result	= "";
			}
			$params = array("mode"			=> "order_receive_result",
							"server_info"	=> $server_info,
							"storeid"		=> $storeid,
							"result"		=> $result,
							"orderdata"		=> $return_orderdata,
							);
			$result		= $this->naverpaylib->send($params,"get_order");
			if($result == "ok"){
				$message = "총 ".number_format($order_cnt)."건";
				if(number_format($order_new_cnt) > 0){
					$message .= "(신규:".number_format($order_new_cnt)."건)";
				}
				$message .= "의 주문이 수집되었습니다.";
				openDialogAlert("<span class=fx12>".$message."</span>",400,140,'parent',"parent.location.reload()");
			}else{
				openDialogAlert("<span class=fx12>주문수집 실패하였습니다.</span>",400,140,'parent',"parent.location.reload()");
			}
			# 중계서버에 상태 변경 종료 -----
		}
	}

	public function get_order_use(){

		$orderid = $_POST['orderid'];
		$sql = "select  order_seq from fm_order where npay_order_id='".$orderid."'";
		$que = $this->db->query($sql);
		$res = $que->row_array();

		echo $res['order_seq'];



	}

}