<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class common extends admin_base {

	public function __construct() {
		parent::__construct();
	}

	public function zipcode()
	{
		$loop = "";

		if($_GET['dong']){
			$query = "SELECT * FROM zipcode WHERE DONG LIKE '%".$_GET['dong']."%'";
			$query = $this->db->query($query);
			foreach ($query->result_array() as $row){
				$row['ADDRESS'] = implode(' ',array($row['SIDO'],$row['GUGUN'],$row['DONG']));
				$row['ADDRESSVIEW'] = implode(' ',array($row['SIDO'],$row['GUGUN'],$row['DONG'],$row['BUNJI']));
				$loop[] = $row;
			}

		}

		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->assign("zipcodeFlag",$_GET['zipcodeFlag']);
		$this->template->assign("dong",$_GET['dong']);
		$this->template->assign("loop",$loop);
		$this->template->print_("tpl");
	}

	/* 쿼리로 직접 엑셀 다운로드 */
	public function DirectExcelDownload(){
		$this->load->helper('download');

		$title		= iconv("utf-8","euc-kr",$_POST['title']);
		$excel_type	= $_POST['excel_type'];

		parse_str($_POST['param'], $_GET);

		// 방문통계 유입경로 (통계-방문통계-기본-시간별)
		if($excel_type == 'visitor_referer_table'){
			$_GET['year']	= !empty($_GET['year'])		? $_GET['year']		: date('Y');
			$_GET['month']	= !empty($_GET['month'])	? $_GET['month']	: date('m');
			$_GET['day']	= !empty($_GET['day'])		? $_GET['day']		: date('d');

			$stats_date = $_GET['year'] .'-'. $_GET['month'] .'-'. $_GET['day'];
			$this->db->order_by("count desc");
			$query = $this->db->get_where('fm_stats_visitor_referer',array('stats_date'=>$stats_date));
			$loopData = $query->result_array();

			$contents	= '<table border="1" width="800"><tr>';
			$contents	.= '<td>유입경로</td><td>방문자수</td></tr>';
			if($loopData){
				$refererCountSum	= 0;
				foreach($loopData as $val){
					$refererCountSum	+= $val['count'];
					$referer_url		= ($val['referer']) ? $val['referer'] : '직접입력';
					$contents	.= '<tr>';
					$contents	.= '	<td>'.$referer_url.'</td>';
					$contents	.= '	<td>'.number_format($val['count']).'</font></td>';
					$contents	.= '</tr>';
				}
				$contents	.= '<tr><td>합계</td><td>'.number_format($refererCountSum).'</td></tr>';
			}else{
				$contents	.= '<tr><td colspan="2">데이터가 없습니다.</td></tr>';
			}
		}elseif($excel_type == 'sales_goods_day_table'){
			// 구매 통계 일별 (통계-구매통계-일별)
			$this->load->model('statsmodel');
			$_GET['sdate']			= (trim($_GET['sdate']))	? trim($_GET['sdate'])	: date('Y-m-01');
			$_GET['edate']			= (trim($_GET['edate']))	? trim($_GET['edate'])	: date('Y-m-d');
			$params['sdate']		= $_GET['sdate'];
			$params['edate']		= $_GET['edate'];
			$params['sort']			= (trim($_GET['sort']))		? trim($_GET['sort'])	: "deposit_ymd desc";
			$params['sitetype']		= ($_GET['sitetype'])		? $_GET['sitetype']		: array();
			$params['provider_seq']	= (int)$_GET['provider_seq'];
			$params['category1']	= trim($_GET['category1']);
			$params['category2']	= trim($_GET['category2']);
			$params['category3']	= trim($_GET['category3']);
			$params['category4']	= trim($_GET['category4']);
			$params['brands1']		= trim($_GET['brands1']);
			$params['brands2']		= trim($_GET['brands2']);
			$params['brands3']		= trim($_GET['brands3']);
			$params['brands4']		= trim($_GET['brands4']);
			$params['keyword']		= trim($_GET['keyword']);
			$statsData				= array();
			$statsDataSum			= array();
			$category_code			= max(array($_GET['category1'],$_GET['category2'],$_GET['category3'],$_GET['category4']));
			$brands_code				= max(array($_GET['brands1'],$_GET['brands2'],$_GET['brands3'],$_GET['brands4']));
			$params['category_code']	= $category_code;
			$params['brands_code']		= $brands_code;
			$search_mode				= 'order';
			if($category_code || $brands_code || $_GET['keyword'] || $_GET['provider_seq'] > 0)
				$search_mode = 'item';

			$params['q_type']	= 'list';
			$query	= $this->statsmodel->get_sales_goods_daily_stats($params,'excel');
			foreach($query->result_array() as $row) {
				$statsDataSum['goods_price']			+= $row['goods_price'];
				$statsDataSum['coupon_sale']			+= $row['coupon_sale'];
				$statsDataSum['member_sale']			+= $row['member_sale'];
				$statsDataSum['fblike_sale']			+= $row['fblike_sale'];
				$statsDataSum['mobile_sale']			+= $row['mobile_sale'];
				$statsDataSum['promotion_code_sale']	+= $row['promotion_code_sale'];
				$statsDataSum['referer_sale']			+= $row['referer_sale'];

				$statsData[] = $row;
			}

			// 전체 갯수 :: 2014-08-20 lwh
			$cnt_query	= $this->statsmodel->get_sales_goods_daily_stats($params,'cnt');
			$cntData	= $cnt_query->result_array();
			$listCnt	= count($cntData);

			$params['q_type']	= 'order';
			$query	= $this->statsmodel->get_sales_goods_daily_stats($params);
			list($orderData) = $query->result_array();

			$params['q_type']	= 'refund';
			$query	= $this->statsmodel->get_sales_goods_daily_stats($params);
			list($refundData) = $query->result_array();

			//환불 합
			$refundData['refund_sum']		= $refundData['refund_price_sum'] + $refundData['refund_emoney_sum'] + $refundData['refund_cash_sum'];
			//소계2
			$orderData['sub_price_sum1']	= $orderData['shipping_cost_sum'] + $orderData['goods_shipping_cost_sum'];
			$orderData['sub_price_sum2']	= $orderData['cash_use_sum'] + $orderData['enuri_sum'] + $orderData['emoney_use_sum'] + $refundData['refund_sum'];

			//매출합계
			if( $orderData['sub_price_sum1'] > $orderData['sub_price_sum2'] ) {//배송비합계가 크면 더함
					$orderData['sub_price_sum']	= ($orderData['sub_price_sum1']-$orderData['sub_price_sum2']);
					$orderData['sub_price_sum_txt']	= " + ".number_format($orderData['sub_price_sum']);
				$orderData['sales_sum']		= $statsDataSum['goods_price'] + $orderData['sub_price_sum'] - $statsDataSum['coupon_sale'] - $statsDataSum['member_sale'] - $statsDataSum['fblike_sale'] - $statsDataSum['mobile_sale'] - $statsDataSum['promotion_code_sale'] - $statsDataSum['referer_sale'];
			}else{//차감
				$orderData['sub_price_sum']		= ($orderData['sub_price_sum2']-$orderData['sub_price_sum1']);
				$orderData['sub_price_sum_txt']	= " - ".number_format($orderData['sub_price_sum']);
				$orderData['sales_sum']		= $statsDataSum['goods_price'] - $orderData['sub_price_sum'] - $statsDataSum['coupon_sale'] - $statsDataSum['member_sale'] - $statsDataSum['fblike_sale'] - $statsDataSum['mobile_sale'] - $statsDataSum['promotion_code_sale'] - $statsDataSum['referer_sale'];
			}

			$orderData['sales_sum_txt']	= number_format($statsDataSum['goods_price'])."(소계①)";
			$orderData['sales_sum_txt']	.= $orderData['sub_price_sum_txt']."(소계②)";
			$orderData['sales_sum_txt']	.= ($statsDataSum['coupon_sale'] > 0) ? ' - '.number_format($statsDataSum['coupon_sale']).'(쿠폰)' : '';
			$orderData['sales_sum_txt']	.= ($statsDataSum['member_sale'] > 0) ? ' - '.number_format($statsDataSum['member_sale']).'(등급)' : '';
			$orderData['sales_sum_txt']	.= ($statsDataSum['fblike_sale'] > 0) ? ' - '.number_format($statsDataSum['fblike_sale']).'(좋아요)' : '';
			$orderData['sales_sum_txt']	.= ($statsDataSum['mobile_sale'] > 0) ? ' - '.number_format($statsDataSum['mobile_sale']).'(모바일)' : '';
			$orderData['sales_sum_txt']	.= ($statsDataSum['promotion_code_sale'] > 0) ? ' - '.number_format($statsDataSum['promotion_code_sale']).'(코드)' : '';
			$orderData['sales_sum_txt']	.= ($statsDataSum['referer_sale'] > 0) ? ' - '.number_format($statsDataSum['referer_sale']).'(유입)' : '';

			// 상품 일별 데이터
			$contents = '<table width="100%" style="margin:auto;" border="1" cellpadding="0" cellspacing="0">';
			$contents .= '<tr>';
			$contents .= '	<th rowspan="2" width="40" bgcolor="#F3F3F3">번호</th>';
			$contents .= '	<th rowspan="2" width="80" bgcolor="#F3F3F3">매출일</th>';
			$contents .= '	<th rowspan="2" colspan="2" bgcolor="#F3F3F3">판매상품</th>';
			$contents .= '	<th rowspan="2" width="80" bgcolor="#F3F3F3">매입가</th>';
			$contents .= '	<th rowspan="2" width="80" bgcolor="#F3F3F3">정가</th>';
			$contents .= '	<th rowspan="2" bgcolor="#F3F3F3">할인가</th>';
			$contents .= '	<th rowspan="2" bgcolor="#F3F3F3">수량</th>';
			$contents .= '	<th rowspan="2" bgcolor="#F3F3F3"><b>매출합계</b></th>';
			$contents .= '	<th colspan="6" bgcolor="#F3F3F3">할인</th>';
			$contents .= '</tr>';
			$contents .= '<tr>';
			$contents .= '	<th bgcolor="#F3F3F3">쿠폰</th>';
			$contents .= '	<th bgcolor="#F3F3F3">등급</th>';
			$contents .= '	<th bgcolor="#F3F3F3">좋아요</th>';
			$contents .= '	<th bgcolor="#F3F3F3">모바일</th>';
			$contents .= '	<th bgcolor="#F3F3F3">코드</th>';
			$contents .= '	<th bgcolor="#F3F3F3">유입</th>';
			$contents .= '</tr>';
			$contents .= '<tbody>';
			if($statsData){
				foreach($statsData as $key => $val){
					$contents .= '<tr>';
					$contents .= '	<td align="center">'.((int)$key+1).'</td>';
					$contents .= '	<td align="center">'.$val['deposit_ymd'].'</td>';
					$contents .= '	<td width="180" align="left" >';
					$contents .= '		<div >['.$val['provider_name'].']</div>';
					$contents .= '		'.$val['order_goods_name'];
					$contents .= '	</td>';
					$contents .= '	<td width="70" align="left">';
					if($val['title1'])
						$contents .= '		'.$val['title1'].' : '.$val['option1'].'<br />';
					if($val['title2'])
						$contents .= '		'.$val['title2'].' : '.$val['option2'].'<br />';
					if($val['title3'])
						$contents .= '		'.$val['title3'].' : '.$val['option3'].'<br />';
					if($val['title4'])
						$contents .= '		'.$val['title4'].' : '.$val['option4'].'<br />';
					if($val['title5'])
						$contents .= '		'.$val['title5'].' : '.$val['option5'].'<br />';
					$contents .= '	</td>';
					$contents .= '	<td align="right">'.number_format($val['supply_price']).'</td>';
					$contents .= '	<td align="right">'.number_format($val['consumer_price']).'</td>';
					$contents .= '	<td align="right">'.number_format($val['price']).'</td>';
					$contents .= '	<td align="right">'.number_format($val['ea']).'</td>';
					$contents .= '	<td align="right"><b>'.number_format($val['goods_price']).'</b></td>';
					$contents .= '	<td align="right">'.number_format($val['coupon_sale']).'</td>';
					$contents .= '	<td align="right">'.number_format($val['member_sale']).'</td>';
					$contents .= '	<td align="right">'.number_format($val['fblike_sale']).'</td>';
					$contents .= '	<td align="right">'.number_format($val['mobile_sale']).'</td>';
					$contents .= '	<td align="right">'.number_format($val['promotion_code_sale']).'</td>';
					$contents .= '	<td align="right">'.number_format($val['referer_sale']).'</td>';
					$contents .= '</tr>';
				}
			}else{
				$contents .= '<tr>';
				$contents .= '<td colspan="9" align="center">데이터가 없습니다.</td>';
				$contents .= '<td align="right"></td>';
				$contents .= '<td align="right"></td>';
				$contents .= '<td align="right"></td>';
				$contents .= '<td align="right"></td>';
				$contents .= '<td align="right"></td>';
				$contents .= '<td align="right"></td>';
				$contents .= '</tr>';
			}
			$contents .= '</tbody>';
			$contents .= '</table>';

			// 정산 및 소계
			$contents .= '<table width="100%" style="margin:auto;" border="1" cellpadding="0" cellspacing="0" style="border-top:2px solid black;">';
			$contents .= '<tr>';
			$contents .= '	<td>&nbsp;</td>';
			$contents .= '	<td>&nbsp;</td>';
			$contents .= '	<td>&nbsp;</td>';
			$contents .= '	<td>&nbsp;</td>';
			$contents .= '	<td>&nbsp;</td>';
			$contents .= '	<td>&nbsp;</td>';
			$contents .= '	<td>&nbsp;</td>';
			$contents .= '	<td align="right">소계①</td>';
			$contents .= '	<td align="right"><b>'.number_format($statsDataSum['goods_price']).'</b></td>';
			$contents .= '	<td width="50px" align="right"><b>'.number_format($statsDataSum['coupon_sale']).'</b></td>';
			$contents .= '	<td width="50px"  align="right"><b>'.number_format($statsDataSum['member_sale']).'</b></td>';
			$contents .= '	<td width="50px"  align="right"><b>'.number_format($statsDataSum['fblike_sale']).'</b></td>';
			$contents .= '	<td  width="50px" align="right"><b>'.number_format($statsDataSum['mobile_sale']).'</b></td>';
			$contents .= '	<td  width="50px" align="right"><b>'.number_format($statsDataSum['promotion_code_sale']).'</b></td>';
			$contents .= '	<td  width="50px" align="right"><b>'.number_format($statsDataSum['referer_sale']).'</b></td>';
			$contents .= '</tr>';
			if($search_mode=='order'){
				$contents .= '<tr>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td colspan="2" align="right">(+)기본배송비</td>';
				$contents .= '	<td align="right"><b>'.number_format($orderData['shipping_cost_sum']).'</b></td>';
				$contents .= '	<td colspan="6" rowspan="5"></td>';
				$contents .= '</tr>';
				$contents .= '<tr>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td colspan="2" align="right">(+)개별배송비</td>';
				$contents .= '	<td align="right"><b>'.number_format($orderData['goods_shipping_cost_sum']).'</b></td>';
				$contents .= '</tr>';
				$contents .= '<tr>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td colspan="2" align="right">(-)마일리지사용</td>';
				$contents .= '	<td align="right"><b>'.number_format($orderData['emoney_use_sum']).'</b></td>';
				$contents .= '</tr>';
				$contents .= '<tr>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td colspan="2" align="right">(-)예치금사용</td>';
				$contents .= '	<td align="right"><b>'.number_format($orderData['cash_use_sum']).'</b></td>';
				$contents .= '</tr>';
				$contents .= '<tr>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td colspan="2" align="right">(-)에누리</td>';
				$contents .= '	<td align="right"><b>'.number_format($orderData['enuri_sum']).'</b></td>';
				$contents .= '</tr>';
				$contents .= '<tr>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td colspan="2" align="right">(-)환불 : 현금성</td>';
				$contents .= '	<td align="right"><b>'.number_format($refundData['refund_price_sum']).'</b></td>';
				$contents .= '	<td colspan="6" rowspan="3"></td>';
				$contents .= '</tr>';
				$contents .= '<tr>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td colspan="2" align="right">(-)환불 : 마일리지</td>';
				$contents .= '	<td align="right"><b>'.number_format($refundData['refund_emoney_sum']).'</b></td>';
				$contents .= '</tr>';
				$contents .= '<tr>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td colspan="2" align="right">(-)환불 : 예치금</td>';
				$contents .= '	<td align="right"><b>'.number_format($refundData['refund_cash_sum']).'</b></td>';
				$contents .= '</tr>';
				$contents .= '<tr>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td>&nbsp;</td>';
				$contents .= '	<td colspan="2" align="right">소계②</td>';
				$contents .= '	<td align="right"><b>'.($orderData['sub_price_sum_txt']).'</b></td>';
				$contents .= '	<td colspan="6"></td>';
				$contents .= '</tr>';
				$contents .= '<tr>';
				$contents .= '	<td colspan="15" align="center">'.$orderData['sales_sum_txt'].' = '. number_format($orderData['sales_sum']).' (매출합계)</td>';
				$contents .= '	</tr>';
			}//endif
			$contents .= '	</table>';
		}elseif($excel_type == 'sordwhs'){
			$this->load->model('scmmodel');

			$keyword_type		= array(	'goods_name'	=> '상품명',
											'goods_code'	=> '상품코드',
											'goods_seq'		=> '상품번호',
											'option_name'	=> '옵션명'		);
			if	(!$_GET['sc_month'])	$_GET['sc_month']		= date('n');
			if	(!$_GET['sc_currency'])	$_GET['sc_currency']	= 'KRW';

			unset($_GET['page'], $_GET['perpage']);
			$sc				= $_GET;
			$sType				= array_search(trim($_GET['keyword_sType']), $keyword_type);
			if($sType){
				$sc['src_key']	= $sType;
				$sc['keyword']	= trim($_GET['keyword']);
			}else{
				$sc['keyword']	= trim($_GET['keyword']);
			}

			// 전체 소계 추출
			$sc['sql_type']		= 'total';
			$total		= $this->scmmodel->get_sorder($sc);

			// 발주 내역 추출
			$sc['sql_type']		= 'order';
			$res		= $this->scmmodel->get_sorder($sc);

			// 입고 조정 및 입고 추출
			if	($res['page']['totalcount'] > 0){
				$sc['sql_type']			= 'whs';
				foreach($res['record'] as $data){
					$sc['goods_seq']	= $data['goods_seq'];
					$sc['option_type']	= $data['option_type'];
					$sc['option_seq']	= $data['option_seq'];
					$whsRes				= $this->scmmodel->get_sorder($sc);
					$data['whs']		= $whsRes[0];

					$loop[]				= $data;
				}
			}
			$rno		= count($loop);

			$contents = '<table class="simpledata-table-style" border="1" cellspacing="0">';
			$contents .= '<colgroup>';
			$contents .= '	<col width="50" />';
			$contents .= '	<col width="150" />';
			$contents .= '	<col width="*" />';
			$contents .= '	<col width="70" />';
			$contents .= '	<col width="100" />';
			$contents .= '	<col width="100" />';
			$contents .= '	<col width="100" />';
			$contents .= '	<col width="100" />';
			$contents .= '	<col width="100" />';
			$contents .= '	<col width="100" />';
			$contents .= '	<col width="100" />';
			$contents .= '	<col width="70" />';
			$contents .= '	<col width="100" />';
			$contents .= '	<col width="100" />';
			$contents .= '	<col width="100" />';
			$contents .= '	<col width="100" />';
			$contents .= '	<col width="100" />';
			$contents .= '	<col width="100" />';
			$contents .= '	<col width="100" />';
			$contents .= '</colgroup>';
			$contents .= '<thead class="lth">';
			$contents .= '<tr>';
			$contents .= '	<td align="center" rowspan="4">번호</td>';
			$contents .= '	<td align="center" rowspan="4">상품번호<br/>바코드</td>';
			$contents .= '	<td align="center" rowspan="4">상품/옵션</td>';
			$contents .= '	<td align="center" colspan="8">발주</td>';
			$contents .= '	<td align="center" colspan="8">입고</td>';
			$contents .= '</tr>';
			$contents .= '<tr>';
			$contents .= '	<td align="center" rowspan="3">수량</td>';
			$contents .= '	<td align="center" colspan="6">수입내역</td>';
			$contents .= '	<td align="center" rowspan="3">금액</td>';
			$contents .= '	<td align="center" rowspan="3">수량</td>';
			$contents .= '	<td align="center" colspan="6">수입내역</td>';
			$contents .= '	<td align="center" rowspan="3">금액</td>';
			$contents .= '</tr>';
			$contents .= '<tr>';
			$contents .= '	<td align="center" colspan="3">외화</td>';
			$contents .= '	<td align="center" colspan="3">원화</td>';
			$contents .= '	<td align="center" colspan="3">외화</td>';
			$contents .= '	<td align="center" colspan="3">원화</td>';
			$contents .= '</tr>';
			$contents .= '<tr>';
			$contents .= '	<td align="center">상품</td>';
			$contents .= '	<td align="center">운임</td>';
			$contents .= '	<td align="center">보험</td>';
			$contents .= '	<td align="center">CIF</td>';
			$contents .= '	<td align="center">관세</td>';
			$contents .= '	<td align="center">부대비용</td>';
			$contents .= '	<td align="center">상품</td>';
			$contents .= '	<td align="center">운임</td>';
			$contents .= '	<td align="center">보험</td>';
			$contents .= '	<td align="center">CIF</td>';
			$contents .= '	<td align="center">관세</td>';
			$contents .= '	<td align="center">부대비용</td>';
			$contents .= '</tr>';
			$contents .= '</thead>';
			$contents .= '<tbody class="ltb scm-ajax-list">';
			if($loop){
				foreach($loop as $k => $v){
			$contents .= '<tr class="list-row" style="height:45px;">';
			$contents .= '	<td align="center">' . $rno . '</td>';
			$contents .= '	<td align="left">';
			$contents .= '		<font color="red">' . $v['goods_seq'] . '</font>';
			$contents .= '		' . $v['option_seq'] . '<br/>';
			$contents .= '		' . $v['goods_code'] . '</td>';
			$contents .= '	<td align="left">' . $v['goods_name'] . ' ' . $v['option_name'] . '</td>';
			$contents .= '	<td align="right">' . number_format($v['ea']) . '</td>';
			$contents .= '	<td align="right">' . number_format($v['goods_price'], 2) . '</td>';
			$contents .= '	<td align="right">' . number_format($v['freight_price'], 2) . '</td>';
			$contents .= '	<td align="right">' . number_format($v['insurance_price'], 2) . '</td>';
			$contents .= '	<td align="right">' . number_format($v['cif_price']) . '</td>';
			$contents .= '	<td align="right">' . number_format($v['duty_price']) . '</td>';
			$contents .= '	<td align="right">' . number_format($v['accessorial_price']) . '</td>';
			$contents .= '	<td align="right">' . number_format($v['krw_supply_price']) . '</td>';
			$contents .= '	<td align="right">' . number_format($v['whs']['ea']) . '</td>';
			$contents .= '	<td align="right">' . number_format($v['whs']['goods_price'], 2) . '</td>';
			$contents .= '	<td align="right">' . number_format($v['whs']['freight_price'], 2) . '</td>';
			$contents .= '	<td align="right">' . number_format($v['whs']['insurance_price'], 2) . '</td>';
			$contents .= '	<td align="right">' . number_format($v['whs']['cif_price']) . '</td>';
			$contents .= '	<td align="right">' . number_format($v['whs']['duty_price']) . '</td>';
			$contents .= '	<td align="right">' . number_format($v['whs']['accessorial_price']) . '</td>';
			$contents .= '	<td align="right">' . number_format($v['whs']['krw_supply_price']) . '</td>';
			$contents .= '</tr>';

					$rno--;
				}
			}else{
			$contents .= '<tr class="list-row" style="height:50px;">';
			$contents .= '	<td align="center" colspan="19">검색된 발주입고현황이 없습니다.</td>';
			$contents .= '</tr>';
			}
			$contents .= '</tbody>';
			if($loop){
			$contents .= '<tr class="list-row" style="height:50px; background-color:#DBEEF4;">';
			$contents .= '	<td align="center" colspan="3">소계</td>';
			$contents .= '	<td align="right">' . number_format($total['order']['ea']) . '</td>';
			$contents .= '	<td align="right">' . number_format($total['order']['goods_price'], 2) . '</td>';
			$contents .= '	<td align="right">' . number_format($total['order']['freight_price'], 2) . '</td>';
			$contents .= '	<td align="right">' . number_format($total['order']['insurance_price'], 2) . '</td>';
			$contents .= '	<td align="right">' . number_format($total['order']['cif_price']) . '</td>';
			$contents .= '	<td align="right">' . number_format($total['order']['duty_price']) . '</td>';
			$contents .= '	<td align="right">' . number_format($total['order']['accessorial_price']) . '</td>';
			$contents .= '	<td align="right">' . number_format($total['order']['krw_supply_price']) . '</td>';
			$contents .= '	<td align="right">' . number_format($total['whs']['ea']) . '</td>';
			$contents .= '	<td align="right">' . number_format($total['whs']['goods_price'], 2) . '</td>';
			$contents .= '	<td align="right">' . number_format($total['whs']['freight_price'], 2) . '</td>';
			$contents .= '	<td align="right">' . number_format($total['whs']['insurance_price'], 2) . '</td>';
			$contents .= '	<td align="right">' . number_format($total['whs']['cif_price']) . '</td>';
			$contents .= '	<td align="right">' . number_format($total['whs']['duty_price']) . '</td>';
			$contents .= '	<td align="right">' . number_format($total['whs']['accessorial_price']) . '</td>';
			$contents .= '	<td align="right">' . number_format($total['whs']['krw_supply_price']) . '</td>';
			$contents .= '</tr>';
			$contents .= '<tr class="list-row" style="height:50px; background-color:#DBEEF4;">';
			$contents .= '	<td align="center" colspan="3"></td>';
			$contents .= '	<td align="right"></td>';
				if	(($total['order']['goods_price'] + $total['order']['goods_price'] + $total['order']['goods_price']) > 0){
			$contents .= '	<td align="right" colspan="4">원/' . $_GET['sc_currency']. ' : ' . number_format(($total['order']['cif_price'] / ($total['order']['goods_price'] + $total['order']['freight_price'] + $total['order']['insurance_price'])), 2) . '</td>';
				}else{
			$contents .= '	<td align="right" colspan="4">원/' . $_GET['sc_currency']. ' : 0</td>';
				}
			$contents .= '	<td align="right"></td>';
			$contents .= '	<td align="right"></td>';
			$contents .= '	<td align="right"></td>';
			$contents .= '	<td align="right"></td>';
				if	(($total['whs']['goods_price'] + $total['whs']['goods_price'] + $total['whs']['goods_price']) > 0){
			$contents .= '	<td align="right" colspan="4">원/' . $_GET['sc_currency']. ' : ' . number_format(($total['whs']['cif_price'] / ($total['whs']['goods_price'] + $total['whs']['freight_price'] + $total['whs']['insurance_price'])), 2) . '</td>';
				}else{
			$contents .= '	<td align="right" colspan="4">원/' . $_GET['sc_currency']. ' : 0</td>';
				}
			$contents .= '	<td align="right"></td>';
			$contents .= '	<td align="right"></td>';
			$contents .= '	<td align="right"></td>';
			$contents .= '</tr>';
			}
			$contents .= '</table>';
		}elseif($excel_type == 'sordforwhs'){
			$this->load->model('scmmodel');

			// Default Setting
			$sc				= $_GET;
			$sc['page']		= 1;
			$sc['perpage']	= 60000;
			$sc['whs_type']	= ($_GET['whs_type'])	? $_GET['whs_type']	: 'Y';
			$sc['trader_type'] = ($_GET['trader_type'])? $_GET['trader_type'] : 'all';

			// 발주 내역 추출
			$sc['sql_type']	= 'order';
			$res = $this->scmmodel->get_sorder_statgoods($sc);

			// 입고 추출
			if($res['page']['totalcount']>0){
				$sc['sql_type']	= 'whs';
				$pre_sorder_seq = '';

				foreach($res['record'] as $data){
					// 입고 정보 추출
					unset($sc);
					$sc['sc_year']											= $_GET['sc_year'];
					$sc['sc_month']											= $_GET['sc_month'];
					$sc['sc_currency']										= $_GET['sc_currency'];
					$sc['whs_type']											= $_GET['whs_type'];
					$sc['sorder_seq']										= $data['sorder_seq'];
					$sc['goods_seq']										= $data['goods_seq'];
					$sc['option_type']										= $data['option_type'];
					$sc['option_seq']										= $data['option_seq'];
					$whs													= $this->scmmodel->get_sorder_goods_whs($sc);
					$whs													= $whs[0];
					$data['whs']											= $whs;

					$loop[$data['sorder_seq']]['data'][]					= $data;

					// 발주별 소계
					$loop[$data['sorder_seq']]['order']['ea']				+= $data['ea'];
					$loop[$data['sorder_seq']]['order']['supply_price']		+= $data['supply_price'];
					$loop[$data['sorder_seq']]['order']['goods_price']		+= $data['goods_price'];
					$loop[$data['sorder_seq']]['order']['freight_price']	+= $data['freight_price'];
					$loop[$data['sorder_seq']]['order']['insurance_price']	+= $data['insurance_price'];
					$loop[$data['sorder_seq']]['order']['cif_price']		+= $data['cif_price'];
					$loop[$data['sorder_seq']]['order']['duty_price']		+= $data['duty_price'];
					$loop[$data['sorder_seq']]['order']['accessorial_price']+= $data['accessorial_price'];
					$loop[$data['sorder_seq']]['order']['krw_supply_price']	+= $data['krw_supply_price'];
					$loop[$data['sorder_seq']]['order']['supply_tax']		+= $data['supply_tax'];
					$loop[$data['sorder_seq']]['whs']['ea']					+= $whs['ea'];
					$loop[$data['sorder_seq']]['whs']['supply_price']		+= $whs['supply_price'];
					$loop[$data['sorder_seq']]['whs']['goods_price']		+= $whs['goods_price'];
					$loop[$data['sorder_seq']]['whs']['freight_price']		+= $whs['freight_price'];
					$loop[$data['sorder_seq']]['whs']['insurance_price']	+= $whs['insurance_price'];
					$loop[$data['sorder_seq']]['whs']['cif_price']			+= $whs['cif_price'];
					$loop[$data['sorder_seq']]['whs']['duty_price']			+= $whs['duty_price'];
					$loop[$data['sorder_seq']]['whs']['accessorial_price']	+= $whs['accessorial_price'];
					$loop[$data['sorder_seq']]['whs']['krw_supply_price']	+= $whs['krw_supply_price'];
					$loop[$data['sorder_seq']]['whs']['supply_tax']			+= $whs['supply_tax'];
				}
			}
			$contents = '<table class="simpledata-table-style" width="100%" cellspacing="0" border="1">';
			$contents .= '<colgroup>';
			$contents .= '	<col width="50" />';
			$contents .= '	<col width="150" />';
			$contents .= '	<col width="150" />';
			$contents .= '	<col />';
			if	($currency == 'KRW'){
				$contents .= '	<col width="100" />';
				$contents .= '	<col width="150" />';
				$contents .= '	<col width="100" />';
				$contents .= '	<col width="150" />';
			}else{
				$contents .= '	<col width="70" />';
				$contents .= '	<col width="100" />';
				$contents .= '	<col width="100" />';
				$contents .= '	<col width="100" />';
				$contents .= '	<col width="100" />';
				$contents .= '	<col width="100" />';
				$contents .= '	<col width="100" />';
				$contents .= '	<col width="100" />';
				$contents .= '	<col width="70" />';
				$contents .= '	<col width="100" />';
				$contents .= '	<col width="100" />';
				$contents .= '	<col width="100" />';
				$contents .= '	<col width="100" />';
				$contents .= '	<col width="100" />';
				$contents .= '	<col width="100" />';
				$contents .= '	<col width="100" />';
			}
			$contents .= '</colgroup>';
			$contents .= '<thead class="lth">';
			if	($currency == 'KRW'){
				$contents .= '<tr style="text-align:center; font-weight:bold; background-color:#eee;">';
				$contents .= '	<td rowspan="2">번호</td>';
				$contents .= '	<td rowspan="2">발주서번호<br/>거래처</td>';
				$contents .= '	<td rowspan="2">상품번호<br/>바코드</td>';
				$contents .= '	<td rowspan="2">상품/옵션</td>';
				$contents .= '	<td colspan="2">발주</td>';
				$contents .= '	<td colspan="2">입고</td>';
				$contents .= '</tr>';
				$contents .= '<tr style="text-align:center; font-weight:bold; background-color:#eee;">';
				$contents .= '	<td class="toptitle">수량</td>';
				$contents .= '	<td class="toptitle rbd">금액</td>';
				$contents .= '	<td class="toptitle">수량</td>';
				$contents .= '	<td class="toptitle">금액</td>';
				$contents .= '</tr>';
			}else{
				$contents .= '<tr style="text-align:center; font-weight:bold; background-color:#eee;">';
				$contents .= '	<td rowspan="4">번호</td>';
				$contents .= '	<td rowspan="4">발주서번호<br/>거래처</td>';
				$contents .= '	<td rowspan="4">상품번호<br/>바코드</td>';
				$contents .= '	<td rowspan="4">상품/옵션</td>';
				$contents .= '	<td colspan="8">발주</td>';
				$contents .= '	<td colspan="8">입고</td>';
				$contents .= '</tr>';
				$contents .= '<tr style="text-align:center; font-weight:bold; background-color:#eee;">';
				$contents .= '	<td rowspan="3">수량</td>';
				$contents .= '	<td colspan="6">수입내역</td>';
				$contents .= '	<td rowspan="3">금액</td>';
				$contents .= '	<td rowspan="3">수량</td>';
				$contents .= '	<td colspan="6">수입내역</td>';
				$contents .= '	<td rowspan="3">금액</td>';
				$contents .= '</tr>';
				$contents .= '<tr style="text-align:center; font-weight:bold; background-color:#eee;">';
				$contents .= '	<td colspan="3">외화</td>';
				$contents .= '	<td colspan="3">원화</td>';
				$contents .= '	<td colspan="3">외화</td>';
				$contents .= '	<td colspan="3">원화</td>';
				$contents .= '</tr>';
				$contents .= '<tr style="text-align:center; font-weight:bold; background-color:#eee;">';
				$contents .= '	<td>상품</td>';
				$contents .= '	<td>운임</td>';
				$contents .= '	<td>보험</td>';
				$contents .= '	<td>CIF</td>';
				$contents .= '	<td>관세</td>';
				$contents .= '	<td>부대비용</td>';
				$contents .= '	<td>상품</td>';
				$contents .= '	<td>운임</td>';
				$contents .= '	<td>보험</td>';
				$contents .= '	<td>CIF</td>';
				$contents .= '	<td>관세</td>';
				$contents .= '	<td>부대비용</td>';
				$contents .= '</tr>';
			}
			$contents .= '</thead>';
			$contents .= '<tbody class="ltb scm-ajax-list">';
			if($loop){
				foreach($loop as $sorder_seq => $pv){
					if	($pv['data']){
						foreach($pv['data'] as $gb => $v){
			$contents .= '<tr class="list-row" style="height:45px;">';
			$contents .= '	<td align="center">'.$v['_rno'].'</td>';
							if( $k == 0 ){
			$contents .= '	<td align="left">';
			$contents .= '		<div>'.$v['sorder_code'].'</div>';
			$contents .= '		<div>'.$v['trader_name'].'('.$currency.')</div>';
			$contents .= '	</td>';
							}else{
			$contents .= '	<td align="left">&nbsp;</td>';
							}
			$contents .= '	<td align="left">';
			$contents .= '		<div><span style="color:red;">'.$v['goods_seq'].'</span>'.$v['option_seq'].'</div>';
							if( $v['goods_code'] ){
			$contents .= '		<div>'.$v['goods_code'].'</div>';
							}
			$contents .= '	</td>';
			$contents .= '	<td align="left">';
			$contents .= '		<div>'.$v['goods_name'].'</div>';
			$contents .= '		<div>'.$v['option_name'].'</div>';
			$contents .= '	</td>';
			$contents .= '	<td align="center">'.number_format($v['ea']).'</td>';
							if	($currency != 'KRW'){
			$contents .= '	<td class="right">'.number_format($v['goods_price'], 2).'</td>';
			$contents .= '	<td class="right">'.number_format($v['freight_price'], 2).'</td>';
			$contents .= '	<td class="right">'.number_format($v['insurance_price'], 2).'</td>';
			$contents .= '	<td class="right">'.number_format($v['cif_price']).'</td>';
			$contents .= '	<td class="right">'.number_format($v['duty_price']).'</td>';
			$contents .= '	<td class="right">'.number_format($v['accessorial_price']).'</td>';
							}
			$contents .= '	<td align="right">'.number_format($v['krw_supply_price']).'</td>';
			$contents .= '	<td align="right">'.number_format($v['whs']['ea']).'</td>';
							if	($currency != 'KRW'){
			$contents .= '	<td align="right">'.number_format($v['whs']['goods_price'], 2).'</td>';
			$contents .= '	<td align="right">'.number_format($v['whs']['freight_price'], 2).'</td>';
			$contents .= '	<td align="right">'.number_format($v['whs']['insurance_price'], 2).'</td>';
			$contents .= '	<td align="right">'.number_format($v['whs']['cif_price']).'</td>';
			$contents .= '	<td align="right">'.number_format($v['whs']['duty_price']).'</td>';
			$contents .= '	<td align="right">'.number_format($v['whs']['accessorial_price']).'</td>';
							}
			$contents .= '	<td align="right">'.number_format($v['whs']['krw_supply_price']).'</td>';
			$contents .= '</tr>';
						}
					}
			$contents .= '<tr class="list-row" style="height:50px; background-color:#DBEEF4;" number="0">';
			$contents .= '	<td align="center" colspan="4">소계</td>';
			$contents .= '	<td align="right">'.number_format($pv['order.ea']).'</td>';
					if	($currency != 'KRW'){
			$contents .= '	<td align="right">'.number_format($pv['order.goods_price'], 2).'</td>';
			$contents .= '	<td align="right">'.number_format($pv['order.freight_price'], 2).'</td>';
			$contents .= '	<td align="right">'.number_format($pv['order.insurance_price'], 2).'</td>';
			$contents .= '	<td align="right">'.number_format($pv['order.cif_price']).'</td>';
			$contents .= '	<td align="right">'.number_format($pv['order.duty_price']).'</td>';
			$contents .= '	<td align="right">'.number_format($pv['order.accessorial_price']).'</td>';
					}
			$contents .= '	<td align="right">'.number_format($pv['order.krw_supply_price']).'</td>';
			$contents .= '	<td align="right">'.number_format($pv['whs']['ea']).'</td>';
					if	($currency != 'KRW'){
			$contents .= '	<td align="right">'.number_format($pv['whs']['goods_price'], 2).'</td>';
			$contents .= '	<td align="right">'.number_format($pv['whs']['freight_price'], 2).'</td>';
			$contents .= '	<td align="right">'.number_format($pv['whs']['insurance_price'], 2).'</td>';
			$contents .= '	<td align="right">'.number_format($pv['whs']['cif_price']).'</td>';
			$contents .= '	<td align="right">'.number_format($pv['whs']['duty_price']).'</td>';
			$contents .= '	<td align="right">'.number_format($pv['whs']['accessorial_price']).'</td>';
					}
			$contents .= '	<td align="right">'.number_format($pv['whs']['krw_supply_price']).'</td>';
			$contents .= '</tr>';
				}
			}else{
			$contents .= '<tr class="list-row" style="height:50px;">';
			$contents .= '	<td align="center" colspan="13">검색된 발주대비입고현황이 없습니다.</td>';
			$contents .= '</tr>';
			}
			$contents .= '</tbody>';
			$contents .= '</table>';
		}elseif($excel_type == 'inven'){
			$this->load->model('scmmodel');
			$assign		= $this->scmmodel->ledger_controllers();
			$loop		= $assign['loop'];
			$total		= $assign['total'];
			$unfinished	= $assign['unfinished'];

			$contents = '<table class="simpledata-table-style" width="100%" cellspacing="0" border="1">';
			$contents .= '<colgroup>';
			$contents .= '<col width="40" />';
			$contents .= '<col width="150" />';
			$contents .= '<col />';
			$contents .= '<col />';
			$contents .= '<col width="100" />';
			$contents .= '<col width="100" />';
			$contents .= '<col width="150" />';
			$contents .= '<col width="150" />';
			$contents .= '</colgroup>';
			$contents .= '<thead class="lth">';
			$contents .= '<tr style="text-align:center; font-weight:bold; background-color:#eee;">';
			$contents .= '<td class="toptitle" rowspan="2">번호</td>';
			$contents .= '<td class="toptitle" rowspan="2">상품번호<br/>바코드</td>';
			$contents .= '<td class="toptitle min100" rowspan="2">상품</td>';
			$contents .= '<td class="toptitle min100 rbd" rowspan="2">옵션</td>';
			$contents .= '<td class="toptitle" colspan="4">';
			if	($_GET['sc_wh_seq'] > 0){
			$contents .= $_GET['sc_wh_name'];
			}else{
			$contents .= '전체창고';
			}
			$contents .= '</td>';
			$contents .= '</tr>';
			$contents .= '<tr style="text-align:center; font-weight:bold; background-color:#eee;">';
			$contents .= '<td class="toptitle">로케이션</td>';
			$contents .= '<td class="toptitle">수량</td>';
			$contents .= '<td class="toptitle">단가</td>';
			$contents .= '<td class="toptitle">금액</td>';
			$contents .= '</tr>';
			$contents .= '</thead>';
			$contents .= '<tbody class="ltb scm-ajax-list">';
			if($loop){
				foreach($loop as $k => $v){
					$contents .= '<tr class="list-row" style="height:45px;">';
					$contents .= '<td class="center">' . ($k + 1) . '</td>';
					$contents .= '<td class="left">';
					$contents .= '<font color="red">' . $v['goods_seq'] . '</font>' . $v['option_seq'] . '<br/>' . $v['goods_code'];
					$contents .= '</td>';
					$contents .= '<td class="left">' . $v['goods_name'] . '</td>';
					$contents .= '<td class="left rbd">' . $v['option_name'] . '</td>';
					$contents .= '<td class="center">';
					if	($_GET['sc_wh_seq'] > 0){
					$contents .= $v['location_code'];
					}else{
					$contents .= '창고미선택';
					}
					$contents .= '</td>';
					$contents .= '<td class="right col_td_ea">' . number_format($v['cur_ea']) . '</td>';
					$contents .= '<td class="right col_td">';
					if	($unfinished){
					$contents .= '<span class="desc">미마감</span>';
					}else{
					$contents .= number_format($v['cur_supply_price'], 1);
					}
					$contents .= '</td>';
					$contents .= '<td class="right col_td_sum">';
					if	($unfinished){
					$contents .= '<span class="desc">미마감</span>';
					}else{
					$contents .= number_format($v['cur_price']);
					}
					$contents .= '</td>';
					$contents .= '</tr>';
				}
			}else{
				$contents .= '<tr class="list-row" style="height:50px;">';
				$contents .= '	<td align="center" colspan="13">검색된 재고자산명세서가 없습니다.</td>';
				$contents .= '</tr>';
			}
			$contents .= '</tbody>';
			if($loop){
				$contents .= '<tr class="list-row" style="height:50px; background-color:#DBEEF4;">';
				$contents .= '<td class="center bold rbd" colspan="5">합 계</td>';
				$contents .= '<td class="right col_td_ea">' . number_format($total['cur_ea']) . '</td>';
				$contents .= '<td class="right col_td">';
				if	($unfinished){
				$contents .= '<span class="desc">미마감</span>';
				}else{
				$contents .= number_format($total['cur_supply_price']);
				}
				$contents .= '</td>';
				$contents .= '<td class="right col_td_sum">';
				if	($unfinished){
				$contents .= '<span class="desc">미마감</span>';
				}else{
				$contents .= number_format($total['cur_price']);
				}
				$contents .= '</td>';
				$contents .= '</tr>';
			}
			$contents .= '</table>';
		}elseif($excel_type == 'ledger'){
			$this->load->model('scmmodel');
			$assign		= $this->scmmodel->ledger_controllers();
			$loop		= $assign['loop'];

			$contents = '<table class="simpledata-table-style" width="100%" cellspacing="0" border="1">';
			$contents .= '<thead class="lth">';
			$contents .= '<tr style="text-align:center; font-weight:bold; background-color:#eee;">';
			$contents .= '	<td rowspan="2" width="30">번호</td>';
			$contents .= '	<td rowspan="2" width="30">상품번호</td>';
			$contents .= '	<td rowspan="2" width="130">상품</td>';
			$contents .= '	<td rowspan="2" width="130">옵션</td>	';
			$contents .= '	<td colspan="3">전기(월)재고</td>';
			$contents .= '	<td colspan="3">당기(월)입고</td>';
			$contents .= '	<td colspan="3">당기(월)출고</td>';
			$contents .= '	<td colspan="3">당기(월)재고</td>';
			$contents .= '</tr>';
			$contents .= '<tr style="text-align:center; font-weight:bold; background-color:#eee;">';
			$contents .= '	<td>수량</td>';
			$contents .= '	<td>단가</td>';
			$contents .= '	<td>금액</td>';
			$contents .= '	<td>수량</td>';
			$contents .= '	<td>단가</td>';
			$contents .= '	<td>금액</td>';
			$contents .= '	<td>수량</td>';
			$contents .= '	<td>단가</td>';
			$contents .= '	<td>금액</td>';
			$contents .= '	<td>수량</td>';
			$contents .= '	<td>단가</td>';
			$contents .= '	<td>금액</td>';
			$contents .= '</tr>';
			$contents .= '</thead>';
			$contents .= '<tbody class="ltb scm-ajax-list">';
			if($loop){
				foreach($loop as $k => $v){
			$contents .= '<tr class="list-row" style="height:45px;">';
			$contents .= '	<td align="center" width="30">'.($k+1).'</td>';
			$contents .= '	<td align="center" width="30">'.$v['goods_seq'].'</td>';
			$contents .= '	<td align="center" width="130">'.$v['goods_name'].'</td>';
			$contents .= '	<td align="center" width="130">'.$v['option_name'].'</td>';
			$contents .= '	<td align="center">'.number_format($v['pre_ea']).'</td>';
			$contents .= '	<td align="center" >'.number_format($v['pre_supply_price'],2).'</td>';
			$contents .= '	<td align="center">'.number_format($v['pre_price'],2).'</td>';
			$contents .= '	<td align="center">'.number_format($v['in_ea']).'</td>';
			$contents .= '	<td align="center">'.number_format($v['in_supply_price'],2).'</td>';
			$contents .= '	<td align="center">'.number_format($v['in_price'],2).'</td>';
			$contents .= '	<td align="center">'.number_format($v['out_ea']).'</td>';
			$contents .= '	<td align="center">'.number_format($v['out_supply_price'],2).'</td>';
			$contents .= '	<td align="center">'.number_format($v['out_price'],2).'</td>';
			$contents .= '	<td align="center">'.number_format($v['cur_ea']).'</td>';
			$contents .= '	<td align="center">'.number_format($v['cur_supply_price'],2).'</td>';
			$contents .= '	<td align="center">'.number_format($v['cur_price'],2).'</td>';
			$contents .= '</tr>';
				}
			}else{
			$contents .= '<tr class="list-row" style="height:50px;">';
			$contents .= '	<td align="center" colspan="17">검색된 재고수불부가 없습니다.</td>';
			$contents .= '</tr>';
			}
			$contents .= '</tbody>';
			$contents .= '</table>';
		}else{
			echo "[ERR : The wrong approach.]";
			echo "<script>alert('잘못된 접근입니다.');history.back();</script>";
			exit;
		}

		$contents = '<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />'.$contents;
		$fileName = $title."_".date('YmdHis').".xls";

		force_download($fileName, $contents);
	}

	public function divExcelDownload(){
		$this->load->helper('download');

		$title = iconv("utf-8","euc-kr",$_POST['title']);
		$contents = $_POST['contents'];

		// (숫자) 통계숫자 표시하기로 하여 주석처리함 leewh 2015-03-02
		// $contents = preg_replace("/\(([^\)]*)\)/","",$contents); // 값에 들어간 괄호를 제거하기 위한 코드 :: 상품명의 괄호를 지운다고 해서 임시 삭제 :: 2015-01-19 lwh

		//$contents = strip_tags($contents,"<table><tr><th><td><style>");
		$contents = '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">'.$contents;

		$fileName = "{$title}_".date('YmdHis').".xls";

		force_download($fileName, $contents);
	}

	/* 가비아 출력 패널 (배너,팝업) */
	public function getGabiaPannel(){
		$this->load->helper('readurl');

		$code		= $_GET['code'];
		$version	= $_GET['version'];

		$revision = preg_replace("/[^0-9]/i","",@file_get_contents(ROOTPATH.'revision.txt'));

		$data = array(
			'service_code'	=> SERVICE_CODE,
			'hosting_code'	=> $this->config_system['service']['hosting_code'],
			'subDomain'		=> $this->config_system['subDomain'],
			'domain'		=> $this->config_system['domain'],
			'hostDomain'	=> $_SERVER['HTTP_HOST'],
			'shopSno'		=> $this->config_system['shopSno'],
			'expire_date'	=> $this->config_system['service']['expire_date'],
			'revision'		=> $revision,
			'setting_date'	=> $this->config_system['service']['setting_date'],
			'version'		=> $version
		);

		if($code == 'font_setting' || $code == 'main_right_banner'){
			$data['getdata'] = $_GET['getdata'];
		}

		$res = readurl("http://interface.firstmall.kr/firstmall_plus/request.php?cmd=getGabiaPannel&code={$code}",$data);
		
		if($this->demoFunctionChk){
			
			$res = preg_replace('/\"window.open*.+\)/','"servicedemoalert(\'use_f\')"',$res); //기능제한

			$res = str_replace('<a href="https://www.eximbay.com/kr/member/mjoin_partner.do?pcode=GABIACNS" class="btn_contract" target="_blank">온라인 신청하기</a>','<a href="#none" class="btn_contract" onclick="servicedemoalert(\'use_f\');">온라인 신청하기</a>',$res); //엑심페이 기능제한
		}

		echo $res;
	}
	
	/* 가비아 전자결제 패널 출력 */
	public function getGabiaPannelPay(){
		$this->load->helper('readurl');
		
		$service	= $_GET['service'];
		$group		= $_GET['group'];
		$pageCode	= $_GET['pc'];
		
		if($group == "p"){
			$res = readurl("http://interface.firstmall.kr/static/revised.php?s=".$service."&g=".$group."&pc=".$pageCode."&sc=".SERVICE_CODE."&sn=".$this->config_system['shopSno']);
		}else{
			$res = readurl("http://interface.firstmall.kr/static/revised.php?s=".$service."&g=".$group."&pc=".$pageCode);
		}
		
		echo $res;
	}

	/* 가비아 메뉴얼 패널 */
	public function getGabiaManualPannel(){
		$this->load->helper('readurl');

		$code = $_GET['code'];

		$data = array(
			'service_code'	=> SERVICE_CODE,
			'hosting_code'	=> $this->config_system['service']['hosting_code'],
			'subDomain'		=> $this->config_system['subDomain'],
			'domain'		=> $this->config_system['domain'],
			'hostDomain'	=> $_SERVER['HTTP_HOST'],
			'shopSno'		=> $this->config_system['shopSno'],
			'expire_date'	=> $this->config_system['service']['expire_date'],
		);

		$res = readurl("http://interface.firstmall.kr/firstmall_plus/request.php?cmd=getGabiaManualPannel&code={$code}",$data);

		echo $res;
	}

	/* 상단메뉴별 카운트 반환 */
	public function getIssueCount(){
		$this->load->helper('noticount');
		if	(!$this->scm_cfg)	$this->scm_cfg	= config_load('scm');
		$this->load->model('ordermodel');
		$this->load->model('membermodel');
		$this->load->model('eventmodel');
		$this->load->model('boardmodel');

		$issueCount = array();
		if( $this->providerInfo['provider_seq'] ){
			$wheres['shopSno']			= $this->config_system['shopSno'];
			$wheres['manager_seq']	= $this->providerInfo['provider_seq'];
			$wheres['codecd like']		= '%_priod_%';;
			$orderbys['idx'] 					= 'asc';
			$query_auth	= $this->authmodel->select('*',$wheres,$orderbys);
			foreach($query_auth->result_array() as $data){
				$codecd = str_replace('noti_count_priod_','',$data['codecd']);
				$cfg_priod[$codecd]	= $data['value'];
			}
		}
		if(!$cfg_priod['order']) $cfg_priod['order'] = "6개월";
		if(!$cfg_priod['board']) $cfg_priod['board'] = "6개월";
		if(!$cfg_priod['account']) $cfg_priod['account'] = "6개월";
		if(!$cfg_priod['warehousing']) $cfg_priod['warehousing'] = "6개월";

		## 처리해야할 주문수
		$start_date = str_to_priod_for_noti_count($cfg_priod['order']);
		$query = $this->ordermodel->get_issue_count($start_date);
		$result = $query->result_array();
		foreach($result as $row){
			$issueCount['order']['title'] = "처리해야할 주문";
			$issueCount['order']['total'] += $row['cnt'];
			$issueCount['order'][$row['type']] = $row['cnt'];
		}

		## 미처리 1:1문의, 상품문의
		$union_query = array();
		$start_date = str_to_priod_for_noti_count($cfg_priod['board']);
		$query = $this->boardmodel->get_issue_count($start_date);
		$result = $query->result_array();
		foreach($result as $row){
			$issueCount['board']['title'] = "미처리 1:1문의, 상품문의";
			$issueCount['board']['total'] += $row['cnt'];
			$issueCount['board']['mbqna'] += $row['cnt'];
		}

		## 정산대기수
		if	(serviceLimit('H_AD')){ // 입점몰일 경우
			$this->load->model('accountmodel');
			$start_date = str_to_priod_for_noti_count($cfg_priod['account']);
			$total_account = 0;
			$arr_account_period = array(1,2,4);
			foreach($arr_account_period as $period){
				$query = $this->accountmodel->get_issue_count($period,$start_date);
				$data = $query->row_array();
				$issueCount['account']['period'.$period] = $data['cnt'];
				$total_account += (int) $data['cnt'];
			}
			$issueCount['account']['total'] = $total_account;
		}

		## 입고대기,발주대기 수
		if( $this->scm_cfg['use'] == 'Y' ){ // 올인원일 경우
			$this->load->model('scmmodel');
			$start_date = str_to_priod_for_noti_count($cfg_priod['warehousing']);
			$sc['regist_date>='] = $start_date;
			$sc['sorder_status'] = '0';
			$query = $this->scmmodel->get_sorder_count($sc);
			$data_sorder = $query->row_array();
			unset($sc);
			$sc['regist_date>='] = $start_date;
			$sc['whs_status'] = '0';
			$query = $this->scmmodel->get_warehousing_count($sc);
			$data_warehousing = $query->row_array();
			$issueCount['scmwarehousing']['sorder'] = $data_sorder['cnt'];
			$issueCount['scmwarehousing']['warehousing'] = $data_warehousing['cnt'];
			$issueCount['scmwarehousing']['total'] = $data_sorder['cnt'] + $data_warehousing['cnt'];
		}

		## 신규회원
		$startDate	= date('Y-m-d') . " 00:00:00";
		$endDate	= date('Y-m-d') . " 23:59:59";
		$query = $this->membermodel->get_issue_count($startDate,$endDate);
		$result = $query->result_array();
		$issueCount['member']['title']		= "오늘 신규회원";
		$issueCount['member']['total']		= $result[0]['cnt'];
		$issueCount['member']['member']		= $result[0]['cnt'];

		### 진행중인 이벤트
		$query = $this->eventmodel->get_issue_count();
		$result = $query->result_array();
		foreach($result as $row){
			$issueCount['coupon']['title']		= "진행중인 이벤트";
			$issueCount['coupon']['total']		+= $row['cnt'];
			$issueCount['coupon'][$row['type']]	= $row['cnt'];
		}

		### 설정 일반정보 여부
		$data_basic = ($this->config_basic)?$this->config_basic:config_load('basic');
		if(!$this->config_system['domain']){
			$issueCount['setting']['basic'] = 1;
		}
		if(!$data_basic['shopName']){
			$issueCount['setting']['basic'] = 1;
		}

		### 설정 전자결제 여부
		$data_pg = config_load($this->config_system['pgCompany']);
		if( count($data_pg['payment']) == 0 ){
			if($this->config_system['not_use_kakao']=='y')
				$issueCount['setting']['pg'] = 1;
		}

		### 설정 무통장 여부
		$data_bank = config_load('bank');
		if($data_bank)foreach($data_bank as $bank){
			if($bank['accountUse'] == 'y') $bank_cnt++;
		}
		if(!$bank_cnt) $issueCount['setting']['bank'] = 1;

		### 설정 택배/배송비
		$arr = array('delivery','quick','direct');
		foreach($arr as $code){
			$scode = "shipping".$code;
			$data = config_load($scode);
		 	if($data['useYn']=='y') $shipping_cnt++;
		}

		if(!$shipping_cnt) $issueCount['setting']['shipping'] = 1;

		## 설정 전체 값 체크
		foreach($issueCount['setting'] as $setVal){
			if($setVal)	$issueCount['setting']['total'] = 1;
		}

		echo json_encode($issueCount);
	}

	public function ajax_volume_check(){
		return $this->volume_check();
	}

	public function category2json(){
		$result = array();
		$this->load->model('categorymodel');
		$code = $_GET['categoryCode'];
		$result = $this->categorymodel->get_admin_list($code);
		echo json_encode($result);
	}

	public function brand2json(){
		$result = array();
		$this->load->model('brandmodel');
		$code = $_GET['categoryCode'];
		$result = $this->brandmodel->get_admin_list($code);
		echo json_encode($result);
	}

	public function event2json(){
		$result = array();

		$event_seq = $_GET['event_seq'];

		$query = $this->db->query("select * from fm_event_benefits where event_seq=? order by event_benefits_seq asc",$event_seq);
		$result = $query->result_array();
		foreach($result as $i=>$row){
			$sale_text	= ($row['target_sale'] == '2') ? "원" : '%';
			$result[$i]['title'] = "[경우".($i+1)."] 할인".number_format($row['event_sale']).$sale_text.",적립".number_format($row['event_reserve'])."%";
		}

		echo json_encode($result);
	}

	public function location2json(){
		$result = array();
		$this->load->model('locationmodel');
		$code = $_GET['locationCode'];
		$result = $this->locationmodel->get_admin_list($code);
		echo json_encode($result);
	}

	/* QR 코드 안내*/
	public function qrcode_guide(){
		$this->template->assign(array('key'=>$_GET['key']));
		$this->template->assign(array('value'=>$_GET['value']));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 혜택안내 */
	public function benifit(){
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 상단메뉴 스타일 변경 */
	public function setManagerIconView(){
		$this->db->query("update fm_manager set gnb_icon_view=? where manager_seq=?",array($_GET['val'],$this->managerInfo['manager_seq']));
		$this->managerInfo['gnb_icon_view'] = $_GET['val'];
		$this->session->set_userdata(array('manager'=>$this->managerInfo));
	}

	/* 메뉴얼 레이어 출력 */
	public function showSimpleManual(){
		$this->load->helper('readurl');

		$section = $_GET['section'];

		$data = array(
			'service_code'	=> SERVICE_CODE,
			'hosting_code'	=> $this->config_system['service']['hosting_code'],
			'subDomain'		=> $this->config_system['subDomain'],
			'domain'		=> $this->config_system['domain'],
			'hostDomain'	=> $_SERVER['HTTP_HOST'],
			'shopSno'		=> $this->config_system['shopSno'],
			'expire_date'	=> $this->config_system['service']['expire_date'],
		);

		$res = readurl("http://interface.firstmall.kr/firstmall_plus/request.php?cmd=getGabiaSimpleManualPannel&section={$section}",$data);

		echo $res;

	}

	public function goods_sort_popup(){

		### 이미지 사이즈
		$goodsImageSize = config_load('goodsImageSize');

		$this->template->assign('goodsImageSize',$goodsImageSize);
		$this->template->assign('r_img_size',$r_img_size);
		$this->template->assign($_GET);

		$this->template->define(array('tpl'=>$this->skin.'/common/_goods_sort_popup.html'));
		$this->template->print_("tpl");
	}

	public function goods_sort_popup_process(){
		$this->load->model('goodsmodel');

		$mode = $_GET['mode'];
		$kind = $_GET['kind'];
		$code = $_GET['code'];
		$page = $_GET['page'] ? $_GET['page'] : 1;
		$count_w = $_GET['count_w'] ?  $_GET['count_w'] : 4;
		$count_h = $_GET['count_h'] ? $_GET['count_h'] : 4;
		$perpage = $count_w * $count_h;
		$table = "fm_{$kind}_link";
		$mobile_setting = $_GET['mobile_setting'];

		$mobile_flag	= false;
		$sort_var		= 'sort';
		if($mobile_setting == 'y'){
			$mobile_flag	= true;
			$sort_var		= 'mobile_sort';
		}

		$code_name = 'category_code';
		if($kind == 'location') $code_name = 'location_code';

		// 드래그로 순서변경
		if($mode=='single'){
			$goods_seqs = $_GET['goods_seqs'];
			$goods_sorts = $_GET['goods_sorts'];
			//sort($goods_sorts);
			foreach($goods_seqs as $k=>$goods_seq){
				//$sort = $goods_sorts[$k];
				$sort = $k;
				$this->db->where($code_name,$code);
				$this->db->where("goods_seq",$goods_seq);
				$this->db->update($table,array($sort_var=>$sort));
			}
		}

		// 여러 상품 선택해서 순서변경
		if($mode=='multi' ){
			$goods_seqs = $_GET['goods_seqs'];
			$sort_target_page = $_GET['sort_target_page'];
			$sort_target_location = $_GET['sort_target_location'];

			if($sort_target_page && $sort_target_location){
				$limit_s = (($sort_target_page-1)*$perpage);

				$sql = "select l.* from {$table} as l
				inner join fm_goods g on (l.goods_seq=g.goods_seq and g.goods_view='look' and g.goods_type='goods')
				inner join fm_goods_option o on (g.goods_seq=o.goods_seq and o.default_option='y')
				where l.{$code_name}=? and g.goods_seq not in ('".implode("','",$goods_seqs)."')
				group by g.goods_seq
				order by l.{$sort_var} asc, g.regist_date desc
				limit ".$limit_s.",".$perpage;

				$query = $this->db->query($sql,$code);
				$result = $query->result_array();

				if($result){
					// 타겟페이지 맨 위로
					if($sort_target_location=='first') {
						$newSort = $result[0][$sort_var]>0 ? $result[0][$sort_var] : 0;

						$sql = "select l.* from {$table} as l where l.{$code_name}=? and l.{$sort_var}>=? order by l.{$sort_var} asc";
						$query = $this->db->query($sql,array($code,$result[0][$sort_var]));
						$result = $query->result_array();

						foreach($goods_seqs as $k=>$goods_seq){
							$sort = $newSort;
							$this->db->where($code_name,$code);
							$this->db->where("goods_seq",$goods_seq);
							$this->db->update($table,array($sort_var=>$sort));
							$newSort++;
						}

						foreach($result as $row){
							if(in_array($row['goods_seq'],$goods_seqs)) continue;
							$sort = $newSort;
							$this->db->where($code_name,$code);
							$this->db->where("goods_seq",$row['goods_seq']);
							$this->db->update($table,array($sort_var=>$sort));
							$newSort++;
						}

					}

					// 타겟페이지 맨 아래로
					if($sort_target_location=='last') {
						$newSort = $result[$perpage-count($goods_seqs)] ? $result[$perpage-count($goods_seqs)][$sort_var] : $result[count($result)-1][$sort_var]+1;

						$sql = "select l.* from {$table} as l where l.{$code_name}=? and l.{$sort_var}>=? order by l.{$sort_var} asc";
						$query = $this->db->query($sql,array($code,$newSort));
						$result = $query->result_array();

						foreach($goods_seqs as $k=>$goods_seq){
							$sort = $newSort;
							$this->db->where($code_name,$code);
							$this->db->where("goods_seq",$goods_seq);
							$this->db->update($table,array($sort_var=>$sort));
							$newSort++;
						}

						foreach($result as $row){
							if(in_array($row['goods_seq'],$goods_seqs)) continue;
							$sort = $newSort;
							$this->db->where($code_name,$code);
							$this->db->where("goods_seq",$row['goods_seq']);
							$this->db->update($table,array($sort_var=>$sort));
							$newSort++;
						}
					}
				}else{
					$sql = "select max({$sort_var}) as sort from {$table} as l
					inner join fm_goods g on (l.goods_seq=g.goods_seq and g.goods_view='look' and g.goods_type='goods')
					inner join fm_goods_option o on (g.goods_seq=o.goods_seq and o.default_option='y')
					where l.{$code_name}=? and g.goods_seq not in ('".implode("','",$goods_seqs)."')
					order by l.{$sort_var} desc limit 1;";
					$query = $this->db->query($sql,$code);
					$result = $query->result_array();
					$newSort = $result[0]['sort']+1;

					foreach($goods_seqs as $k=>$goods_seq){
						$sort = $newSort;
						$this->db->where($code_name,$code);
						$this->db->where("goods_seq",$goods_seq);
						$this->db->update($table,array($sort_var=>$sort));
						$newSort++;
					}
				}

			}
		}

		$sc=array();

		switch($kind){
			case 'category': $sc['category'] = $code; break;
			case 'brand': $sc['brand'] = $code; break;
			case 'location': $sc['location'] = $code; break;
		}

		$sc['admin_category']	= true;
		$sc['sort']				= 'popular';
		$sc['page']				= $page;
		$sc['perpage']			= $perpage;
		$sc['image_size']		= 'thumbCart';
		$sc['m_list_use']		= $mobile_setting;
		$list					= $this->goodsmodel->goods_list($sc);
		foreach($list['record'] as $k=>$record){
			$list['record'][$k]['goods_name_chars'] = htmlspecialchars(str_replace(array("'",'"'),'',strip_tags($record['goods_name'])));
			$list['record'][$k]['sort'] = $record[$sort_var];

			if($record['goods_status'] == 'normal'){
				$list['record'][$k]['goods_status_char'] = "<font size='1' color='#1E1EF0'>정상</font>";
			}else if($record['goods_status'] == 'runout'){
				$list['record'][$k]['goods_status_char'] = "<font size='1' color='#F01E1E'>품절</font>";
			}else if($record['goods_status'] == 'unsold'){
				$list['record'][$k]['goods_status_char'] = "<font size='1' color='#F01E1E'>판매중지</font>";
			}else if($record['goods_status'] == 'purchasing'){
				$list['record'][$k]['goods_status_char'] = "<font size='1' color='#F01E1E'>재고확보중</font>";
			}else{
				$list['record'][$k]['goods_status_char'] = "-";
			}
		}

		echo json_encode($list);
	}

	public function manager_alert_history(){
		$this->tempate_modules();
		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	public function manager_alert_history_ajax_lsit(){
		$page = !empty($_POST['page']) ? $_POST['page'] : 1;
		$keyword = !empty($_POST['keyword']) ? $_POST['keyword'] : '';
		$sdate = !empty($_POST['sdate']) ? $_POST['sdate'] : '';
		$edate = !empty($_POST['edate']) ? $_POST['edate'] : '';

		$wheres = array();
		if($keyword){
			$wheres[] = "b.manager_id like ?";
			$bind[]	=	'%'.$keyword.'%';
		}
		if($sdate){
			$wheres[] = "a.regist_date >= ?";
			$bind[]	=	$sdate.' 00:00:00';
		}
		if($edate){
			$wheres[] = "a.regist_date <= ?";
			$bind[]	=	$edate.' 23:59:59';
		}

		$sql = "select a.*,b.mname,b.manager_id from fm_manager_action_history a 
		left join fm_manager b on a.manager_seq=b.manager_seq ";

		if($wheres){
			$sql .= " where ".implode(" and ",$wheres);
		}

		$sql .= " order by a.regist_date desc";
		$result = select_page(6,$page,10,$sql,$bind);

		echo json_encode($result);
	}

	public function scm_select_warehouse(){
		$box		= $_GET['box'];
		if(!$this->scm_cfg)	$this->scm_cfg	= config_load('scm');
		$result['scm_cfg']		= $this->scm_cfg;
		$result['scmOptions']	= array('boxName'	=> $box);
		$this->template->assign( $result );
		$this->template->define( array('tpl'	=> $this->template_path()) );
		$this->template->print_("tpl");
	}
}

/* End of file coupon.php */
/* Location: ./app/controllers/admin/coupon.php */