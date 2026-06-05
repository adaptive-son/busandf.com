<?php
class Eventmodel extends CI_Model {
	function __construct() {
		parent::__construct();

	}

	function is_event_template_file($template_path){
		return preg_match("/(.*)\/event[0-9]{7}.html$/",$template_path) ? true : false;
	}

	function is_gift_template_file($template_path){
		return preg_match("/(.*)\/gift[0-9]{7}.html$/",$template_path) ? true : false;
	}

	// 상품의 사은품이벤트 정보 가져오기
	public function get_gift_event_all($goods_seq)
	{
		$today = date('Y-m-d');
		$r_query[] = "
		select b.*,e.title,e.start_date,e.end_date from fm_gift_benefit b left join fm_gift e on b.gift_seq=e.gift_seq where
		e.gift_seq = b.gift_seq and e.goods_rule='all' and e.display='y' and e.start_date <= '$today' and e.end_date >= '$today' ";
		$r_query[] = "
		select b.*,e.title,e.start_date,e.end_date from fm_gift_benefit b left join fm_gift e on b.gift_seq=e.gift_seq where
		e.gift_seq = b.gift_seq and e.goods_rule='category' and e.display='y' and e.start_date <= '$today' and e.end_date >= '$today'
		and	(select count(*) from fm_gift_choice where gift_seq = b.gift_seq and choice_type = 'category' and goods_seq = '$goods_seq') > 0";
		$r_query[] = "
		select b.*,e.title,e.start_date,e.end_date from fm_gift_benefit b left join fm_gift e on b.gift_seq=e.gift_seq where
		e.gift_seq = b.gift_seq and e.goods_rule='goods_view' and e.display='y' and e.start_date <= '$today' and e.end_date >= '$today'
		and	(select count(*) from fm_gift_choice where gift_seq = b.gift_seq and choice_type = 'goods' and goods_seq = '$goods_seq') > 0";
		$query = 'select * from (('.implode(') union (',$r_query).')) t order by t.end_date asc';
		$query = $this->db->query($query);
		$result = $query->result_array();
		foreach($query->result_array() as $row){
			$groups[] = $row;
		}
		return $result;
	}

	public function get($params, $field_str='', $orderbys=''){
		$this->db->where($params);
		if( $orderbys ) foreach($orderbys as $orderby1=>$orderby2){
			$this->db->order_by($orderby1, $orderby2);
		}
		if( $field_str ) $this->db->select($field_str);
		return $this->db->get('fm_event');
	}

	public function get_event($eventSeq){

		$sql	= "select * from fm_event where event_seq = '".$eventSeq."' ";
		$query	= $this->db->query($sql);
		$result	= $query->row_array();

		return $result;
	}

	public function get_solo_event_goods($eventSeq){

		$sql	= "select g.* from
						fm_event_choice as ec
						inner join fm_goods as g on ec.goods_seq = g.goods_seq
					where
						ec.event_seq = '".$eventSeq."' and
						ec.choice_type = 'goods'";
		$query	= $this->db->query($sql);
		$result	= $query->row_array();

		return $result;
	}

	public function update_solo_event_stnum($goods_seq, $st_num){
		if	($goods_seq > 0 && $st_num > 0){
			$sql	= "update fm_goods set event_st_num = '".$st_num."' where goods_seq = '".$goods_seq."' ";
			$this->db->query($sql);
		}
	}

	public function get_event_order_result($event_seq){
		$sql	= "select
					count(*)														 as cnt,
					sum(ifnull(opt.ea,0) + ifnull(sub.ea,0))						as ea,
					sum(ifnull((opt.price*opt.ea),0)+ifnull((sub.price*sub.ea),0))	as price
				from
					fm_order_item						as item
					inner join fm_order					as ord on item.order_seq = ord.order_seq
					inner join fm_order_item_option		as opt on ( item.item_seq = opt.item_seq and opt.step > 15 and opt.step < 80 )
					left join fm_order_item_suboption	as sub on ( opt.item_option_seq = sub.item_option_seq and sub.step > 15 and sub.step < 80 )
				where
					item.event_seq = '".$event_seq."'
				group by item.event_seq ";
		$query	= $this->db->query($sql);
		$result	= $query->row_array();

		return $result;

	}

	public function chk_solo_event_duple($param){
		if	($param['event_seq'])
			$addWhere	= " and evt.event_seq != '".$param['event_seq']."' ";

		$sql	= "select evt.event_seq
					from fm_event as evt
					inner join fm_event_choice	as chc on evt.event_seq = chc.event_seq
					where evt.event_type = 'solo' and ((evt.start_date between '".$param['start_date']."' and '".$param['end_date']."') or (evt.end_date between '".$param['start_date']."' and '".$param['end_date']."')) and chc.goods_seq = '".$param['goods_seq']."' ".$addWhere;
		$query	= $this->db->query($sql);
		$result	= $query->row_array();

		if	($result['event_seq'])	return true;
		else						return false;
	}

	public function get_event_list(){

		$sc=array();
		$sc['sort']				= $_GET['sort'] ? $_GET['sort'] : 'evt.event_seq desc';
		$sc['page']				= (!empty($_GET['page'])) ?		intval($_GET['page']):'1';
		$sc['keyword']			= $_GET['keyword'];
		$sc['perpage']			= $_GET['perpage'] ? $_GET['perpage'] : 10;

		if( count($_GET) == 0 ){
			$_GET['event_status'] = array('before','ing','end');
		}

		$where = array();

		// 검색어
		if( $_GET['keyword'] ){
			$where[] = "
				CONCAT(
					title
				) LIKE '%" . addslashes($_GET['keyword']) . "%'
			";
		}

		// 일자검색
		if( $_GET['date'] ){
			$date_field = $_GET['date'];
			if($_GET['sdate'] && $_GET['edate']) $where[] = "date_format({$date_field},'%Y-%m-%d') between '{$_GET['sdate']}' and '{$_GET['edate']}'";
			else if($_GET['sdate']) $where[] = "'{$_GET['sdate']}' < date_format({$date_field},'%Y-%m-%d')";
			else if($_GET['edate']) $where[] = "date_format({$date_field},'%Y-%m-%d') < '{$_GET['edate']}'";
		}

		// 이벤트진행상태
		if( $_GET['event_status'] ){
			$arr = array();
			foreach($_GET['event_status'] as $key => $data){

				switch($data){
					case "before":
						$arr[] = "start_date > CURRENT_TIMESTAMP()";
					break;
					case "ing":
						$arr[] = "CURRENT_TIMESTAMP() between start_date and end_date";
					break;
					case "end":
						$arr[] = "end_date < CURRENT_TIMESTAMP()";
					break;
				}
			}
			if($arr) $where[] = "(".implode(' OR ',$arr).")";
		}

		// 단독이벤트 관련 검색
		if	($_GET['sc_event_type'] == 'solo'){
			$where[]	= " evt.event_type = 'solo' ";
			if		(!empty($_GET['sc_start_st']) && !empty($_GET['sc_end_st'])){
				$where[]	= " evt.st_num between '".$_GET['sc_start_st']."' and '".$_GET['sc_end_st']."' ";
			}elseif	(!empty($_GET['sc_start_st']) && empty($_GET['sc_end_st'])){
				$where[]	= " evt.st_num >= '".$_GET['sc_start_st']."' ";
			}elseif	(empty($_GET['sc_start_st']) && !empty($_GET['sc_end_st'])){
				$where[]	= " evt.st_num <= '".$_GET['sc_end_st']."' ";
			}
			if		(!empty($_GET['sc_goods_type'])){
				$where[]	= " g.goods_kind = '".$_GET['sc_goods_type']."' ";
			}
			if		(!empty($_GET['sc_goods_name'])){
				$where[]	= " g.goods_name like '%".$_GET['sc_goods_name']."%' ";
			}
			if		(!empty($_GET['sc_goods_info'])){
				$where[]	= " (g.goods_name like '%".$_GET['sc_goods_info']."%' OR g.goods_seq = '" . $_GET['sc_goods_info'] . "') ";
			}
		}

		//이벤트 > 사용제한
		if( $_GET['use_coupon'] )				$where[] = "( use_coupon = '".$_GET['use_coupon']."' )";
		if( $_GET['use_coupon_shipping'] )	$where[] = "( use_coupon_shipping = '".$_GET['use_coupon_shipping']."' )";
		if( $_GET['use_code'] )					$where[] = "( use_code = '".$_GET['use_code']."' )";
		if( $_GET['use_code_shipping'] )		$where[] = "( use_code_shipping = '".$_GET['use_code_shipping']."' )";

		//사용자 접속 설정
		if(count($_GET['display']) == 1){
			$where[]	= ($_GET['display'][0] == 'n') ? "evt.display = 'n'" : "evt.display = 'y'";
		}

		//전체이벤트페이지 설정
		if(count($_GET['event_view']) == 1){
			$where[]	= ($_GET['event_view'][0] == 'n') ? "evt.event_view = 'n'" : "evt.event_view = 'y'";
		}

		$sqlWhereClause = $where ? " where ".implode(' AND ',$where) : "";
		$query	= "select
					evt.*,
					g.".implode(',g.',get_all_field('fm_goods', array('goods_seq', 'regist_date', 'update_date'))).",
					if(CURRENT_TIMESTAMP() between start_date and end_date,'진행 중',if(end_date < CURRENT_TIMESTAMP(),'종료','시작 전')) as status,
					bft.target_sale as target_sale,
					bft.event_sale as event_sale,
					bft.saller_rate_type,
					bft.saller_rate,
					IFNULL(event_order_cnt,0)		as order_cnt,
					IFNULL(event_order_ea,0)		as order_ea,
					IFNULL(event_order_price,0)		as order_price
				FROM fm_event as evt
					left join fm_event_benefits as bft on ( evt.event_seq = bft.event_seq and bft.event_benefits_seq  = concat(bft.event_seq,'_1') )
					left join fm_goods as g on evt.goods_seq = g.goods_seq
				{$sqlWhereClause}
				ORDER BY {$sc['sort']}";
		$result = select_page($sc['perpage'],$sc['page'],10,$query,array());
		$count['totalcount']	 =$result['total'];

		$query	= "select count(event_seq) as cnt FROM fm_event";
		$data = $this->db->query($query)->row_array();
		$count['total']	 = $data['cnt'];

		$ingeventsql = 'select count(event_seq) as cnt from fm_event where CURRENT_TIMESTAMP() between start_date and end_date';
		$ingeventquery = $this->db->query($ingeventsql);
		$tmp = $ingeventquery->row_array();
		$count['ing'] = $tmp['cnt'];

		$endeventsql = 'select count(event_seq) as cnt from fm_event where end_date < CURRENT_TIMESTAMP()';
		$endeventquery = $this->db->query($endeventsql);
		$tmp = $endeventquery->row_array();
		$count['end'] = $tmp['cnt'];

		return array('result' => $result, 'count' => $count, 'sc' => $sc);
	}

	//단독이벤트 판매건/주문건/주문금액 실시간업데이트 @2015-09-04 pjm
	public function event_order_stat($event_stats){
		array_unique($event_stats);
		foreach($event_stats as $event_seq){
			$this->event_order($event_seq);
			$this->event_order_batch($event_seq);
		}
	}

	//이벤트 주문통계
	public function event_order($event_seq) {

		if(!$event_seq) return;

		/*
		$query = "select  mon,
					sum(settleprice55) step55_price, step55_count,sum(opt55_ea) opt55_ea,sum(sub55_ea) sub55_ea,
					sum(settleprice) step75_price, step75_count,sum(opt_ea) opt_ea,sum(sub_ea) sub_ea,
					sum(refund_price) refund_price,sum(refund_count) refund_count,sum(refund_ea) refund_ea
				from (
					select
					sum(case when opt.step55>0 or opt.step75>0 then 1 else 0 end) step55_count,
					sum(ifnull((opt.price*(opt.step55+opt.step75)),0)+ifnull((sub.price*(sub.step55+sub.step75)),0))	as settleprice55,
					ifnull(sum(opt.step55+opt.step75),0) opt55_ea,
					ifnull(sum(sub.step55+sub.step75),0) sub55_ea,
					sum(case when opt.step75>0 then 1 else 0 end) step75_count,
					sum(ifnull((opt.price*opt.step75),0)+ifnull((sub.price*sub.step75),0))	as settleprice,
					ifnull(sum(opt.step75),0) opt_ea,
					ifnull(sum(sub.step75),0) sub_ea,
					ifnull((substring(ord.regist_date,1,7)),'') as mon,
					ifnull((select sum(refund_price+refund_emoney) from fm_order_refund_item a,fm_order_refund b where a.refund_code=b.refund_code and a.item_seq = item.item_seq),0) refund_price,
					ifnull((select count(*) from fm_order_refund as  b inner join fm_order_refund_item as a on a.refund_code=b.refund_code  where a.item_seq = item.item_seq),0) refund_count,
					ifnull((select sum(ea) from fm_order_refund_item a,fm_order_refund b where a.refund_code=b.refund_code and a.item_seq = item.item_seq),0) refund_ea
				from
					fm_order_item										as item
					inner join fm_order								as ord on item.order_seq = ord.order_seq
					inner join fm_order_item_option			as opt on item.item_seq = opt.item_seq
						left join fm_order_item_suboption	as sub on opt.item_option_seq = sub.item_option_seq
					where item.event_seq=? and opt.step in('55','75') and ord.regist_date>=?  and ord.regist_date<=?
				) t
				group by t.mon";
		*/

		/* @2015-05-20 pjm 출고이상 통계 추가 step55+step75 */
		/* @2015-09-04 pjm 통계기준 : 판매수량(해당 단독이벤트로 결제된 상품의 수) */
		$query = "select
						mon
						,count(*) step25_count
						,sum( step25_opt_ea + step25_sub_ea) as step25_ea
						,sum( step25_opt_price + step25_sub_price) as step25_price
						,sum(refund_price) refund_price
						,sum(refund_count) refund_count
						,sum(refund_ea) refund_ea
					from (
						select
							ord.order_seq
							,ifnull((substring(ord.deposit_date,1 ,7)), '') as mon
							,sum(ifnull(opt.ea, 0)) as step25_opt_ea
							,sum(ifnull(opt.price ,0)) * ifnull(opt.ea, 0) as step25_opt_price
							,ifnull((select sum(ifnull(ea,0)) from fm_order_item_suboption
									where item_option_seq = opt.item_option_seq),0) as step25_sub_ea
							,ifnull((select sum( ifnull(price ,0)* ifnull(ea ,0)) from fm_order_item_suboption
									where item_option_seq = opt.item_option_seq),0) as step25_sub_price
							,ifnull((select max(refund_price+refund_emoney) from fm_order_refund_item a,fm_order_refund b
									where a.refund_code=b.refund_code and a.item_seq=item.item_seq and b.order_seq=ord.order_seq and b.status='complete'),0) refund_price
							,ifnull((select max('1') from fm_order_refund_item a,fm_order_refund b
									where a.refund_code=b.refund_code and b.order_seq=ord.order_seq and b.status='complete'),0) refund_count
							,ifnull((select sum(ea) from fm_order_refund_item a,fm_order_refund b
									where a.refund_code=b.refund_code and b.order_seq=ord.order_seq and b.status='complete'),0) refund_ea
						from
							fm_order_item as item
							inner join fm_order  as ord on item.order_seq = ord.order_seq
							inner join fm_order_item_option  as opt on item. item_seq = opt.item_seq
						where
							item.event_seq =?
							and ( ord.step >= 25 and ord.step < 85 )
							and ord.deposit_yn= 'y'
							and ord.deposit_date>= ?
							and ord.deposit_date<= ?
						group by ord.order_seq
					) as t group by t.mon;
					";
		$start	= date('Y-').str_pad((date('m')-1),2 ,"0", STR_PAD_LEFT)."-01 00:00:00";
		$end	= date('Y-m')."-".date("t")." 23:59:59";
		$query = $this->db->query($query,array($event_seq,$start,$end));
		if( $query ) {
			foreach($query->result_array() as $row){
				if(!$row['mon']) continue;
				$row['mon'] = str_replace("-","",$row['mon']);
				$param = array();
				$query = "delete from fm_event_order where event_seq=? and month=?";
				$this->db->query($query,array($event_seq,$row['mon']));
				$query = "insert into fm_event_order set
							step25_count=?,step25_price=?,step25_ea=?,
							refund_count=?,refund_price=?,refund_ea=?,
							event_seq=?,month=?";

				$param[] = $row['step25_count'];
				$param[] = $row['step25_price'];
				$param[] = $row['step25_ea'];
				$param[] = $row['refund_count'];
				$param[] = $row['refund_price'];
				$param[] = $row['refund_ea'];
				$param[] = $event_seq;
				$param[] = $row['mon'];
				$this->db->query($query,$param);
			}
		}
	}

	/* 단독이벤트의 판매수량/주문건수/주문금액 일괄 업데이트 업데이트 @2013-11-15 */
	public function event_order_batch($event_seq) {
		if(!$event_seq) return;

		/*
		$eventupquery = "select
			( select sum( CONVERT(step75_ea * 1, SIGNED) - CONVERT(refund_ea * 1, SIGNED)  ) from fm_event_order where event_seq=A.event_seq ) event_order_ea,
			( select sum( step75_count ) from fm_event_order where event_seq=A.event_seq ) event_order_cnt,
			( select sum( CONVERT(step75_price * 1, SIGNED) - CONVERT(refund_price * 1, SIGNED) ) from fm_event_order where event_seq=A.event_seq ) event_order_price
		from fm_event A
		where A.event_seq =?";
		*/
		/* @2015-05-20 pjm 단독이벤트 현재 구매갯수 노출용 필드 업데이트 : 배송완료->출고완료로 변경 */
		/* @2015-09-04 pjm 통계기준 : 판매수량(해당 단독이벤트로 결제된 상품의 수) */
		$eventupquery = "select
							( select sum(CONVERT(step25_ea*1,SIGNED)-CONVERT(refund_ea*1, SIGNED))
								from fm_event_order where event_seq=A.event_seq) event_order_ea,
							( select sum(CONVERT(step25_count*1,SIGNED)-CONVERT(refund_count*1, SIGNED))
								from fm_event_order where event_seq=A.event_seq) event_order_cnt,
							( select sum( CONVERT(step25_price * 1, SIGNED) - CONVERT(refund_price * 1, SIGNED))
								from fm_event_order where event_seq=A.event_seq ) event_order_price
						from fm_event as A
						where A.event_seq =?";
		$eventup = $this->db->query($eventupquery,array($event_seq));
		$member_cnt = $eventup->row_array();
		$member_cnt['event_order_cnt']	= ($member_cnt['event_order_cnt']>0)?$member_cnt['event_order_cnt']:0;		//주문건수
		$member_cnt['event_order_ea']	= ($member_cnt['event_order_ea']>0)?$member_cnt['event_order_ea']:0;		//판매수량
		$member_cnt['event_order_price']= ($member_cnt['event_order_price']>0)?$member_cnt['event_order_price']:0;	//주문금액

		$this->db->where('event_seq', $event_seq);
		$result = $this->db->update('fm_event', array('event_order_ea'=>$member_cnt['event_order_ea'],'event_order_cnt'=>$member_cnt['event_order_cnt'],'event_order_price'=>$member_cnt['event_order_price']));
		return $result;
	}

	// fm_event 정보 추출
	public function get_today_event(){
		$ndate			= date('Ymd');
		$nweek			= date('w');
		if(  $nweek == 0 ) $nweek = 7;

		$sql			= "select * from fm_event
							where DATE_FORMAT(start_date, '%Y%m%d') <= '".$ndate."'
							and DATE_FORMAT(end_date, '%Y%m%d') >= '".$ndate."'
							and (app_week is null or app_week = '' or app_week like '%".$nweek."%') order by event_type='solo' desc";
		$query			= $this->db->query($sql);
		$result			= $query->result_array();
		return $result;
	}

	// fm_event_benefit 정보 추출
	public function get_event_benefit($event_seq){
		$sql		= "select * from fm_event_benefits where event_seq = '".$event_seq."' ";
		$query		= $this->db->query($sql);
		$result		= $query->result_array();

		return $result;
	}

	public function get_all_type_event($sc = array()){

		$today		= date('Y-m-d');
		$time		= date('H:i:s');

		$where_arr	= array("1");
		$start		= ($sc['page'] - 1) * $sc['limit'];
		$limit		= $sc['limit'];
		//관리자는 전체/진행중 이벤트 모두 볼수 있도록 개선 @2016-11-18
		switch($sc['target']){
			case	'end' ://종료
				$where_arr[]	= "end_date < '{$today} {$time}'";
				break;
			case	'all' ://전체
				if(!$this->managerInfo) $where_arr[]	= "start_date <= '{$today} {$time}'";
				break;
			default ://진행중
				$where_arr[]	= ($this->managerInfo)?"end_date > '{$today} {$time}'":"CURRENT_TIMESTAMP() between start_date and end_date";
				break;
		}

		if(!$this->managerInfo) $where_arr[]	= " display= 'y' ";

		$where	= implode(' AND ', $where_arr);

		$sql	= "
			SELECT	SQL_CALC_FOUND_ROWS * FROM(
				SELECT	 gift_seq						AS event_seq
						,title							AS event_title
						,event_introduce				AS event_introduce
						,event_introduce_color			AS event_introduce_color
						,m_event_introduce				AS m_event_introduce
						,m_event_introduce_color		AS m_event_introduce_color
						,event_banner					AS event_banner
						,m_event_banner					AS m_event_banner
						,banner_filename				AS banner_file
						,start_date						AS start_date
						,concat(end_date,' 23:59:59')	AS end_date
						,'gift'							AS event_type
						,tpl_path						AS tpl_path
						,event_move						AS event_move
				FROM	fm_gift
				WHERE	{$where} AND event_view = 'y'

				UNION

				SELECT	 event_seq						AS event_seq
						,title							AS title
						,event_introduce				AS event_introduce
						,event_introduce_color			AS event_introduce_color
						,m_event_introduce				AS m_event_introduce
						,m_event_introduce_color		AS m_event_introduce_color
						,event_banner					AS event_banner
						,m_event_banner					AS m_event_banner
						,banner_filename				AS banner_file
						,start_date						AS start_date
						,end_date						AS end_date
						,event_type						AS event_type
						,tpl_path						AS tpl_path
						,event_move						AS event_move
				FROM	fm_event
				WHERE	{$where} AND event_view = 'y'
			)event
			ORDER by event.start_date DESC
			LIMIT {$start}, {$limit}";

		$query				= $this->db->query($sql);
		$result				= $query->result_array();

		//총건수
		$sql				= "SELECT FOUND_ROWS() AS COUNT";
		$query_count		= $this->db->query($sql);
		$res_count			= $query_count->row_array();
		$return['count']	= $res_count['COUNT'];

		$nowtime		= mktime();
		$view_info		= config_load('event');
		$set_close_day	= $view_info['display']['close_icon_day'];

		foreach((array)$result as $key => $val){
			preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2}) ([0-9]{2}):([0-9]{2}):([0-9]{2})$/', $val['end_date'], $end_date_tmp);
			preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2}) ([0-9]{2}):([0-9]{2}):([0-9]{2})$/', $val['start_date'], $start_date_tmp);


			$end_time_stamp	= mktime($end_date_tmp[4], $end_date_tmp[5], $end_date_tmp[6], $end_date_tmp[2], $end_date_tmp[3], $end_date_tmp[1]);
			$d_day_stamp	= $end_time_stamp - $nowtime;

			$result[$key]['tpl_path']	= urlencode($val['tpl_path']);


			if($start_date_tmp[1] == $end_date_tmp[1])	$result[$key]['period']		= "{$start_date_tmp[1]}-{$start_date_tmp[2]}-{$start_date_tmp[3]} ~ {$end_date_tmp[2]}-{$end_date_tmp[3]}";
			else										$result[$key]['period']		= "{$start_date_tmp[1]}-{$start_date_tmp[2]}-{$start_date_tmp[3]} ~ {$end_date_tmp[1]}-{$end_date_tmp[2]}-{$end_date_tmp[3]}";


			if($d_day_stamp < 0){
				$result[$key]['timestamp']	= 0;
				$result[$key]['status']		= 'end';
				$result[$key]['d_day']		= '00일 00:00:00';
			}else{
				$day		= ($d_day_stamp > 86400) ? floor($d_day_stamp / 86400) : 0;
				$day_c		= ($day > 0) ? $d_day_stamp % 86400 : $d_day_stamp;
				$day_t		= str_pad($day, 2, '0', STR_PAD_LEFT);

				$hour		= ($day_c > 3600) ? floor($day_c / 3600) : 0;
				$hour_c		= ($hour > 0) ? $day_ch % 3600 : $day_c;
				$hour_t		= str_pad($hour, 2, '0', STR_PAD_LEFT);

				$hour		= floor($day_c / 3600);
				$hour_c		= $day_c % 3600;
				$hour_t		= str_pad($hour, 2, '0', STR_PAD_LEFT);

				$minit		= floor($hour_c / 60);
				$minit_t	= str_pad($minit, 2, '0', STR_PAD_LEFT);

				$sec		= $hour_c % 60;
				$sec_t		= str_pad($sec, 2, '0', STR_PAD_LEFT);

				$result[$key]['timestamp']	= $d_day_stamp;
				$result[$key]['d_day']		= "{$day_t}일 {$hour_t}:{$minit_t}:{$sec_t}";
				$result[$key]['status']		= ($set_close_day >= $day) ? 'close' : 'ing';
			}

			if($val['event_banner']){
				$banner_img		= getimagesize(ROOTPATH."/data/event/{$val['event_banner']}");
				$result[$key]['banner_width']		= $banner_img[0];
				$result[$key]['banner_height']		= $banner_img[0];
			}

			if($val['m_event_banner']){
				$banner_img		= getimagesize(ROOTPATH."/data/event/{$val['m_event_banner']}");
				$result[$key]['m_banner_width']		= $banner_img[0];
				$result[$key]['m_banner_height']	= $banner_img[0];
			}

			if	( $val['event_type'] == 'solo' ) {
				$solo_event = $this->get(array('event_seq'=>$val['event_seq']));
				$solo_event = $solo_event->row_array();
				$result[$key]['goods_seq'] = $solo_event['goods_seq'];
			}
		}

		$return['list']	= $result;
		return $return;
	}


	public function get_event_set(){
		$view_info	= config_load('event');
		$disp		= $view_info['display'];

		$event_view_set['disp_target']	= ($disp['disp_target']) ? $disp['disp_target'] : 'ing';

		if($this->_is_mobile_agent == 'mobile' || $_GET['setMode'] == 'mobile'){
			$event_view_set['count_w']				= ($disp['m_count_w']) ? $disp['m_count_w'] : 1;
			$event_view_set['count_h']				= ($disp['m_count_h']) ? $disp['m_count_h'] : 9;
			$event_view_set['size_w']				= ($disp['m_size_w']) ? $disp['m_size_w'] : 220;
			$event_view_set['size_h']				= ($disp['m_size_h']) ? $disp['m_size_h'] : 100;
			$event_view_set['over_line_use']		= ($disp['m_over_line_use']) ? $disp['m_over_line_use'] : 'n';
			$event_view_set['non_line_color']		= ($disp['m_non_line_color']) ? $disp['m_non_line_color'] : '#000000';
			$event_view_set['non_line_px']			= ($disp['m_non_line_px']) ? $disp['m_non_line_px'] : 0;
			$event_view_set['over_line_color']		= ($disp['m_over_line_color']) ? $disp['m_over_line_color'] : '#000000';
			$event_view_set['over_line_px']			= ($disp['m_over_line_px']) ? $disp['m_over_line_px'] : 0;
			$event_view_set['over_opacity_use']		= ($disp['m_over_opacity_use']) ? $disp['m_over_opacity_use'] : 'n';
			$event_view_set['over_opacity_per']		= ($disp['m_over_opacity_per']) ? 100 - $disp['m_over_opacity_per'] : 100;
			$event_view_set['end_lay_use']			= ($disp['m_end_lay_use']) ? $disp['m_end_lay_use'] : 0;
			$event_view_set['close_lay_use']		= ($disp['m_close_lay_use']) ? $disp['m_close_lay_use'] : 'n';
			$event_view_set['close_icon_day']		= ($disp['m_close_icon_day']) ? $disp['m_close_icon_day'] : 'n';
			$event_view_set['event_intorduce_use']	= ($disp['m_event_intorduce_use']) ? $disp['m_event_intorduce_use'] : 'n';
			$event_view_set['event_period_use']		= ($disp['m_event_period_use']) ? $disp['m_event_period_use'] : 'n';
			$event_view_set['event_end_icon_use']	= ($disp['m_event_end_icon_use']) ? $disp['m_event_end_icon_use'] : 'n';
			$event_view_set['event_until_use']		= ($disp['m_event_until_use']) ? $disp['m_event_until_use'] : 'n';
			$event_view_set['end_icon']				= (is_file(ROOTPATH.$disp['m_end_icon']) === true) ? $disp['m_end_icon'] : '/data/icon/event/evnet_icon02.png';
			$event_view_set['close_icon']			= (is_file(ROOTPATH.$disp['m_close_icon']) === true) ? $disp['m_close_icon'] : '/data/icon/event/evnet_icon01.png';
		}else{
			$event_view_set['count_w']				= ($disp['count_w']) ? $disp['count_w'] : 4;
			$event_view_set['count_h']				= ($disp['count_h']) ? $disp['count_h'] : 4;
			$event_view_set['size_w']				= ($disp['size_w']) ? $disp['size_w'] : 222;
			$event_view_set['size_h']				= ($disp['size_h']) ? $disp['size_h'] : 302;
			$event_view_set['over_line_use']		= ($disp['over_line_use']) ? $disp['over_line_use'] : 'n';
			$event_view_set['non_line_color']		= ($disp['non_line_color']) ? $disp['non_line_color'] : '#000000';
			$event_view_set['non_line_px']			= ($disp['non_line_px']) ? $disp['non_line_px'] : 0;
			$event_view_set['over_line_color']		= ($disp['over_line_color']) ? $disp['over_line_color'] : '#000000';
			$event_view_set['over_line_px']			= ($disp['over_line_px']) ? $disp['over_line_px'] : 0;
			$event_view_set['over_opacity_use']		= ($disp['over_opacity_use']) ? $disp['over_opacity_use'] : 'n';
			$event_view_set['over_opacity_per']		= ($disp['over_opacity_per']) ? 100 - $disp['over_opacity_per'] : 100;
			$event_view_set['end_lay_use']			= ($disp['end_lay_use']) ? $disp['end_lay_use'] : 0;
			$event_view_set['close_lay_use']		= ($disp['close_lay_use']) ? $disp['close_lay_use'] : 'n';
			$event_view_set['close_icon_day']		= ($disp['close_icon_day']) ? $disp['close_icon_day'] : 'n';
			$event_view_set['event_intorduce_use']	= ($disp['event_intorduce_use']) ? $disp['event_intorduce_use'] : 'n';
			$event_view_set['event_period_use']		= ($disp['event_period_use']) ? $disp['event_period_use'] : 'n';
			$event_view_set['event_end_icon_use']	= ($disp['event_end_icon_use']) ? $disp['event_end_icon_use'] : 'n';
			$event_view_set['event_until_use']		= ($disp['event_until_use']) ? $disp['event_until_use'] : 'n';
			$event_view_set['end_icon']				= (is_file(ROOTPATH.$disp['end_icon']) === true) ? $disp['end_icon'] : '/data/icon/event/evnet_icon02.png';
			$event_view_set['close_icon']			= (is_file(ROOTPATH.$disp['close_icon']) === true) ? $disp['close_icon'] : '/data/icon/event/evnet_icon01.png';
		}

		//$this->skin->file : body_width 체크 @2016-05-30
		$body_width = ($this->layoutconfevent['body_width'])?$this->layoutconfevent['body_width']:920;
		$event_view_set['event_li_width']		= $body_width / $event_view_set['count_w'];
		$event_view_set['event_li_width_per']	= 100 / $event_view_set['count_w'];

		$end_img	= getimagesize(ROOTPATH.$event_view_set['end_icon']);
		$event_view_set['end_icon_width']		= $end_img[0];
		$event_view_set['end_icon_height']		= $end_img[1];

		$close_img	= getimagesize(ROOTPATH.$event_view_set['close_icon']);
		$event_view_set['close_icon_width']		= $close_img[0];
		$event_view_set['close_icon_height']	= $close_img[1];

		if($event_view_set['over_line_use'] == 'y'){
			$event_view_set['size_w_non']	= $event_view_set['size_w'] - $event_view_set['non_line_px'] * 2;
			$event_view_set['size_h_non']	= $event_view_set['size_h'] - $event_view_set['non_line_px'] * 2;
			$event_view_set['size_w_over']	= $event_view_set['size_w'] - $event_view_set['over_line_px'] * 2;
			$event_view_set['size_h_over']	= $event_view_set['size_h'] - $event_view_set['over_line_px'] * 2;
		}else{
			$event_view_set['size_w_non']	= $event_view_set['size_w'];
			$event_view_set['size_h_non']	= $event_view_set['size_h'];
			$event_view_set['size_w_over']	= $event_view_set['size_w'];
			$event_view_set['size_h_over']	= $event_view_set['size_h'];
		}

		return $event_view_set;
	}

	// fm_event_choice 정보 추출
	public function get_event_choice($event_seq, $event_benefits_seq = ''){

		if	($event_benefits_seq)
			$addWhere	= " and event_benefits_seq = '".$event_benefits_seq."'";

		$sql	= "select * from fm_event_choice
					where event_seq = '".$event_seq."' ".$addWhere;
		$query	= $this->db->query($sql);
		$result	= $query->result_array();

		return $result;
	}


	# 진행중인 이벤트
	public function get_event_ing_list(){
		$ingeventsql = 'SELECT event_seq, title, start_date, end_date FROM fm_event WHERE CURRENT_TIMESTAMP() BETWEEN start_date AND end_date';
		$ingeventquery = $this->db->query($ingeventsql);
		$event_list = array();
		foreach($ingeventquery->result_array() as $event_row){
			$event_row['event_title'] = sprintf("%s (%s ~ %s)", $event_row['title'], substr($event_row['start_date'],0,10), substr($event_row['end_date'],0,10));
			$event_list[] = $event_row;
		}
		return $event_list;
	}

	public function get_issue_count(){
		$union_query = array();

		// 할인이벤트
		$union_query[] = "
			SELECT count(*) AS cnt, 'event' as 'type'
			FROM fm_event
			WHERE CURRENT_TIMESTAMP( )
			BETWEEN start_date
			AND end_date
		";

		// 사은품 이벤트
		$union_query[] = "
			SELECT count( * ) AS cnt, 'gift' AS 'type'
			FROM fm_gift
			WHERE CURRENT_DATE( )
			BETWEEN start_date
			AND end_date
		";

		// 출석체크
		$union_query[] = "
			SELECT count( * ) AS cnt, 'joincheck' AS 'type'
			FROM fm_joincheck
			WHERE CURRENT_TIMESTAMP( )
			BETWEEN start_date
			AND end_date
		";

		$sql = "
		SELECT *
		FROM (
			".implode(' union ',$union_query)."
		) as a
		";

		return $this->db->query($sql);
	}

	public function get_discount_event_list($goods_seq='', $category_codes=array()) {
		# reset
		$buff = array();

		#
		$sql	= ""
		."SELECT "
		."A.event_benefits_seq, "
		."A.target_sale, "
		."A.event_sale, "
		."A.event_reserve, "
		."A.event_point, "
		."B.event_choice_seq, "
		."B.choice_type, "
		."B.goods_seq item_goods_seq, "
		."B.category_code item_category_code, "
		."C.* "
		."FROM fm_event_benefits A "
		."LEFT JOIN fm_event_choice B ON A.event_seq = B.event_seq "
		."LEFT JOIN fm_event C ON A.event_seq = C.event_seq "
		."WHERE CURRENT_TIMESTAMP() BETWEEN C.start_date AND C.end_date ";

		if($goods_seq || gettype($category_codes) == 'array') {
			$sql	.= ""
			."AND C.event_seq NOT IN(	"
			."	SELECT D.event_seq "
			."	FROM fm_event_choice D "
			."	WHERE 1";

			if($goods_seq) {
				$sql	.= " AND (D.choice_type='except_goods' AND D.goods_seq='".$goods_seq."') ";
			}

			if(sizeof($category_codes)) {
				$sql	.= " OR (D.choice_type='except_category' AND (1";

				foreach($category_codes as $category_code) {
					$sql	.= " OR D.category_code LIKE '".$category_code."%'";
				}

				$sql	.= "))";
			}

			$sql	.= ")";
		}

		$query	= $this->db->query($sql);
		$rows	= $query->result_array();

		if(is_array($rows)) {
			foreach($rows as $row) {
				$event_seq = $row['event_seq'];
				$event_benefits_seq = $row['event_benefits_seq'];


				if(($row['choice_type']=='except_goods' || $row['choice_type']=='except_category') # 제외
					||($row['item_goods_seq'] == $goods_seq) # 포함
					||($row['choice_type']=='category' && !$row['item_goods_seq']) # 포함
					||$row['goods_rule']=='all' # 전체
				) {
					if(!is_array($buff[$event_seq]['common'])) {
						$buff[$event_seq]['common'] = array(
							'event_seq' => $row['event_seq'],
							'event_type' => $row['event_type'],
							'title' => $row['title'],
							'start_date'			=> $row['start_date'],
							'end_date'			=> $row['end_date'],
							'weekday'			=> $row['app_week'],
							'app_start_time'	=> $row['app_start_time'],
							'app_end_time'	=> $row['app_end_time'],
						);
					}

					$buff[$event_seq][$event_benefits_seq] = array(
						'event_benefits_seq' => $event_benefits_seq,
						'target_sale' => $row['target_sale'],
						'event_sale' => $row['event_sale'],
						'event_reserve' => $row['event_reserve'],
						'event_point' => $row['event_point'],
					);
				}
			}
		}

		return array_values($buff);
	}

	public function get_event_choices($aEventSeq){
		$query	= "select * from fm_event_choice where event_seq in (".implode(',', $aEventSeq).")";
		$query	= $this->db->query($query);
		foreach($query->result_array() as $data){
			$result[$data['event_seq']][]	= $data;
		}
		return $result;
	}

	public function get_event_benefits($aEventSeq){
		$query		= "select * from fm_event_benefits where event_seq in (".implode(',', $aEventSeq).")";
		$query	= $this->db->query($query);
		foreach($query->result_array() as $data){
			$result[$data['event_seq']][]	= $data;
		}
		return $result;
	}
}

/* End of file eventmodel.php */
/* Location: ./app/models/eventmodel.php */