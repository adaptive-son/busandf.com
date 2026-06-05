<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/batch/dailyGoods".EXT);
class dailyMember extends dailyGoods {
    public function __construct() {
        parent::__construct();
    }
    ### 회원정보 다운로드 로그 기록 삭제(1년전)
	public function log_member_excel_delete() {		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
			$limit_date = date('Y-m-d H:i:s', strtotime("-1 year"));
            $query	= "delete from fm_log_member_download where reg_date < '".$limit_date."' ";
            $this->db->query($query);			
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}
    ## 만료된 마일리지, 예치금 차감
	private function _exec_member_emoney_deduction($type='emoney')
	{
		$table			= "fm_".$type;
		$field			= $type;
		$limitCheckDate = $type."_limitDate";
		$flag			= false;

		$limit_date = date('Y-m-d',strtotime("-1 day"));
		$query = "select
					e.member_seq
					,sum(e.remain) as remain
				from
					{$table} as e
					left join fm_member as m on m.member_seq=e.member_seq
				where
					e.limit_date = '{$limit_date}'
					and e.gb='plus'
					and (m.{$limitCheckDate} != e.limit_date or m.{$limitCheckDate} is null)
				group by e.member_seq";
		$query = mysqli_query($this->db->conn_id,$query);

		if($query) {
			while($data_emoney = mysqli_fetch_array($query)) {
				$query_update = "update
									fm_member
								set
									{$field} = {$field} - {$data_emoney['remain']},
									{$limitCheckDate} = '{$limit_date}'
								where
									member_seq = '{$data_emoney['member_seq']}'
									and ({$limitCheckDate} != '{$limit_date}' or {$limitCheckDate} is null)";
				 mysqli_query($this->db->conn_id,$query_update);
			}
		}	
	}	
	public function member_emoney_deduction()
	{
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
			$this->_exec_member_emoney_deduction('emoney');			
		} catch (Exception $e) {	
			if( $aFunc )	$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aNextFunc['sMsg'] . '(' . $aNextFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}	
	public function member_point_deduction()
	{        
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);		
		try{
			$this->_exec_member_emoney_deduction('point');			
		} catch (Exception $e) {						
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}
    
    // 2014-05-30 입점사 등급 자동 갱신
	public function exec_update_provider_group()
	{
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
			$this->load->model('providermodel');
            $result	= $this->providermodel->provider_group_update();	
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}
	// 2014-03-03 회원등급 업그레이드 : 기존로직 주석(member_grade_setting)
	public function update_member_grade()
	{
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);		
		try{
			$sToday = date("d");
			if($sToday=='01' || $sToday=='15'){
				
                $this->load->model("membermodel");
                $cfg_grade = config_load('grade_clone');

                if(!$cfg_grade['start_month'] || !$cfg_grade['chg_day'] || !$cfg_grade['chg_term'] || !$cfg_grade['chk_term'] || !$cfg_grade['keep_term']){                    
                    throw new Exception('update_member_grade unused');
                }

                $data_grade_date = $this->membermodel->calculate_date($cfg_grade['start_month'],$cfg_grade['chg_day'],$cfg_grade['chg_term'],$cfg_grade['chk_term'],$cfg_grade['keep_term']);

                // 등급 변경
                $today = date("Y-m-d");
                // $today = "2014-04-15";

                if( isset( $chg_key ) ) unset($chg_key);
                foreach($data_grade_date['chg_text'] as $k=>$v)
                {
                    if($v == $today) $chg_key = $k;
                }
                if( !isset( $chg_key ) ) return;

                if(	$data_grade_date['chk_text_start'][$chg_key] && $data_grade_date['chk_text_end'][$chg_key] && $data_grade_date['keep_text_end'][$chg_key] )
                {
                    $chk_start_month = substr(str_replace('-','',$data_grade_date['chk_text_start'][$chg_key]),0,6);
                    $chk_end_month = substr(str_replace('-','',$data_grade_date['chk_text_end'][$chg_key]),0,6);
                    $keep_term_date = $data_grade_date['keep_text_end'][$chg_key];

                    // 회원등급 변경
                    $this->exec_update_member_grade($chk_start_month,$chk_end_month,$keep_term_date,$cfg_grade);
                }
			}			
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}
	// 2014-03-03 회원등급 업그레이드 실행 : 기존로직 주석(member_grade_setting)
	private function _exec_update_member_grade($chk_month,$chk_month2,$keep_term_date,$cfg_grade)
	{	
		$where = array();
		$group_manual = "";
		$group_name = array();
		$yesterday = date("Y-m-d",time()-24*3600);
		// $yesterday = "2014-04-14";
		$sort_num = 0;
		### FM_MEMBER_GROUP
		$sql = "select * from fm_member_group order by order_sum_price asc, order_sum_cnt asc, sale_price asc";
		$query = $this->db->query($sql);
		if($query->num_rows() < 1) return;
		foreach ($query->result_array() as $row){
			$sort_num++;
			if($row['use_type']=='AUTO' || $row['use_type']=='AUTOPART') $group[] = $row;
			else $group_manual[] = $row['group_seq'];

			$group_name[$row['group_seq']] = $row['group_name'];
			$group_sort[$row['group_seq']] = $sort_num;
		}
		//$where[] = "A.group_set_date <= '".$yesterday." 23:59:59'";
		if($group_manual){
			$where[] = "A.group_seq not in (".implode(',',$group_manual).")";
			// 쿼리 추가
			$where[] .= " (B.step75_count>0) ";
		}
		if($where[0]){
			$where_str = 'WHERE '.implode(" AND ",$where);
		}

		### FM_MEMBER_ORDER
		$sql = "
		select
			A.member_seq, A.group_seq, A.group_set_date,A.mtype,
			ifnull(sum(step75_count),0) 75cnt,
			ifnull(sum(refund_count),0) as r_cnt,
			ifnull(sum(step75_ea),0) 75ea,
			ifnull(sum(refund_ea),0) as r_ea,
			ifnull(sum(step75_price),0) 75price,
			ifnull(sum(refund_price),0) as r_price
		from
			fm_member A
			left join fm_member_order B ON A.member_seq = B.member_seq
			and B.month between '{$chk_month}' and '{$chk_month2}'
			and A.mtype = B.mtype
		".$where_str."
		group by A.member_seq";

		// 2018-01-30 dev_min 추가 
		// ,A.mtype, and A.mtype = B.mtype

		$res = mysqli_query($this->db->conn_id,$sql);
		while ($v = mysqli_fetch_array($res)){
			$this->db->queries = array();
			$this->db->query_times = array();
			// 구매건수에서 사은품건수(gift) 제거 2014-05-19
			$sql_gift = "
			SELECT ifnull( sum( gift_ea ) , 0 ) AS gift_ea
			FROM (
				SELECT o.order_seq, o.member_seq, (
				SELECT sum( step75 )
				FROM fm_order_item_option AS opt WHERE opt.item_seq = itm.item_seq
				) gift_ea
				FROM fm_order o
				LEFT JOIN `fm_order_item` AS itm ON o.order_seq = itm.order_seq
				WHERE o.step = '75'
				AND itm.goods_type = 'gift'
				AND o.member_seq =".$v['member_seq']."
				AND substring( replace( o.regist_date, '-', '' ) , 1, 6 ) BETWEEN '".$chk_month."' AND '".$chk_month2."'
			) AS t ";
			$res_gift = mysqli_query($this->db->conn_id,$sql_gift);
			$row_gift = mysqli_fetch_row($res_gift);
			unset($cnt_gift);
			$cnt_gift = $row_gift[0];
			$v['count'] = $v['75cnt']-$v['r_cnt'];
			$v['ea'] = $v['75ea']-$v['r_ea']-$cnt_gift;
			$v['price'] = $v['75price']-$v['r_price'];
			### FM_MEMBER_GROUP
			$chg_group_seq = 0;
			foreach ($group as $row){
				if($v['mtype'] != $row['group_type']){continue;} // 2018-01-30 dev_min 추가 
				$use_chk_cnt = 0;
				$stat_chk_cnt= 0;
				$row['order_sum_arr'] = unserialize($row['order_sum_use']);

				if(in_array('price',$row['order_sum_arr'])){
					$use_chk_cnt++;
					if($row['order_sum_price']<=$v['price']) $stat_chk_cnt++;
				}
				if(in_array('ea',$row['order_sum_arr'])){
					$use_chk_cnt++;
					if($row['order_sum_ea']<=$v['ea']) $stat_chk_cnt++;
				}
				if(in_array('cnt',$row['order_sum_arr'])){
					$use_chk_cnt++;
					if($row['order_sum_cnt']<=$v['count']) $stat_chk_cnt++;
				}
				if($row['use_type']=='AUTO'){
					if($use_chk_cnt==$stat_chk_cnt) $chg_group_seq = $row['group_seq'];
				}else if($row['use_type']=='AUTOPART'){
					if($stat_chk_cnt>=1) $chg_group_seq = $row['group_seq'];
				}
			}
			### 등급이 하향조정됟때 등급유지기간 체크
			$to_datetime = $yesterday.' 23:59:59';
			$change_group = false;
			if( $chg_group_seq!=0 ) {
				if($v['group_seq']!=$chg_group_seq ){
					$change_group = true;
					if( $group_sort[$v['group_seq']] > $group_sort[$chg_group_seq] && $v['group_set_date'] > $to_datetime ) {
						$change_group = false;
					}
					 //변경 등급과 동일하며 등급유지기간이 지났다면 갱신
				}elseif($v['group_seq'] == $chg_group_seq && $v['group_set_date'] != '0000-00-00 00:00:00' && $v['group_set_date'] < $to_datetime) {
						$change_group = true;
				}
			}
			### CHECK
			if($change_group)
			{
				### LOG
				$i_qry = "insert into fm_member_group_log set member_seq = ?, prev_group_seq = ?, chg_group_seq = ?, regist_date=now()";
				$this->db->query($i_qry,array($v['member_seq'],$v['group_seq'],$chg_group_seq));
				### admin LOG
				if( $cfg_grade['keep_term'] )
					$grade_msg = "(".$cfg_grade['keep_term']."개월간 등급 유지)";
				$admin_log = "<div>[자동] ".date("Y-m-d H:i:s")." ".$group_name[$v['group_seq']]." → ".$group_name[$chg_group_seq].$grade_msg."</div>";
				### UPDATE
				$u_qry = "update fm_member set group_seq =?, admin_log =concat(?,ifnull(admin_log,'')), group_set_date = '".$keep_term_date." 23:59:59', grade_update_date = now()  where member_seq = ?";
				$this->db->query($u_qry,array($chg_group_seq,$admin_log,$v['member_seq']));
			}
		}			
	}    
    public function dormancy_request(){		
		list($aFunc, $aNextFunc)	= $this->batchlib->_getNextFunc(__FUNCTION__);
		try{
            $this->load->model("membermodel");
            $sms		= config_load('sms');
            //오늘 기준으로 1년동안 미접속자 휴면처리
            $this->membermodel->dormancy_on();

            //휴면처리 대상고지
            if($sms['dormancy_user_yn'] == "Y"){
                $dormancy_du_date		= date("Y-m-d",strtotime("+1 month"));
                $dormancy_notify_date	= date("Y-m-d",strtotime("-11 month"));

                $result = $this->membermodel->dormancy_notify_list($dormancy_notify_date);
                $dormancy_count = 0;
                foreach($result as $dormancy){
                    if($dormancy['cellphone']){
                        $params['shopName']				= $this->config_basic['shopName'];
                        $params['member_seq']			= $dormancy['member_seq'];
                        $params['user_name']			= $dormancy['user_name'];
                        $params['userid']				= $dormancy['userid'];
                        $params['dormancy_du_date']		= $dormancy_du_date;
                        $arr_params[$dormancy_count]	= $params;
                        $dr_cellphones[$dormancy_count] = $dormancy['cellphone'];
                        $dormancy_count					= $dormancy_count+1;
                    }
                }

                //휴면처리 대상고지 SMS 데이터 생성
                if(count($dr_cellphones) > 0){
                    $commonSmsData['dormancy']['phone'] = $dr_cellphones;
                    $commonSmsData['dormancy']['params'] = $arr_params;
                }

                if(count($commonSmsData) > 0){
                    commonSendSMS($commonSmsData);
                }
            }
		} catch (Exception $e) {			
			if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ') - ' . $e->getMessage());
		}
        if( $aNextFunc )	$this->{$aNextFunc['sFunctionName']}();
        if( $aFunc )		$this->batchlib->_cronFileLog($aFunc['sLogFile'], $aFunc['sMsg'] . '(' . $aFunc['sFunctionName'] . ')');
	}    
}