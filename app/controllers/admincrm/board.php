<?php
/**
 * 게시판/게시물 관련 관리자
 * @author gabia
 * @since version 2.0 - 2012.06.29
 */
if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/crm_base".EXT);

class Board extends crm_base {

	public function __construct() {
		parent::__construct();
		$this->load->helper(array('text','board','file','download','cookie'));
		$this->load->model('Boardmanager');

		$emoneyform = dirname($this->template_path())."/_emoney.html";
		$this->template->define(array('emoneyform'=>$emoneyform)); 
	}

	public function review_catalog(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();
		define('BOARDID',"goods_review");
		$managersql['whereis']	= ' and id= "'.BOARDID.'" ';
		$managersql['select']		= ' * ';
		$this->manager = $this->Boardmanager->managerdataidck($managersql);//게시판정보
		
		$sc["perpage"] = $_GET['perpage'] ? $_GET['perpage'] : 15;
		$sc["page"] = $_GET['page'] ? $_GET['page'] : 1;

		
		$whereSql = "where mseq = '".$this->mdata['member_seq']."'";

		if($_GET['sdate']){
			$whereSql .= " and r_date >= '".$_GET['sdate']." 00:00:00'";
		}

		if($_GET['edate']){
			$whereSql .= " and r_date <= '".$_GET['edate']." 23:59:59'";
		}

		if($_GET['search_text']){
				$whereSql .= " and (
					REPLACE(B.goods_name,' ','') like '%{$_GET['search_text']}%'
					or A.subject like '%{$_GET['search_text']}%'
					or A.contents like '%{$_GET['search_text']}%'
				)";
			
		}

		if(in_array("buyed", $_GET['gb']) && in_array("unbuyed", $_GET['gb'])){
		}else if(in_array("buyed", $_GET['gb'])){
			$whereSql .= " and (A.order_seq is not null and A.order_seq != '')";
		}else if(in_array("unbuyed", $_GET['gb'])){
			$whereSql .= " and (A.order_seq is null or A.order_seq = '')";
		}
		if(in_array("best", $_GET['gb'])) $whereSql .= " and A.best = 'checked'";

		$sql = "select * from fm_goods_review A left join fm_goods B on A.goods_seq = B.goods_seq {$whereSql} order by gid asc";
		$result = select_page($sc['perpage'],$sc['page'],10,$sql,array());

		foreach($result['record'] as $k=>$datarow){
			$result['record'][$k]['scorelay'] = getGoodsScore($datarow['score'], $this->manager);
			$result['record'][$k]['autoemoneylay'] =  getBoardEmoneyAutotxt($datarow, $reviewless);//상품후기 삭제시 회수정보
			$result['record'][$k]['buyertitle']	= ($datarow['order_seq'])?'구매':'미구매';
			$result['record'][$k]['scorelay'] = getGoodsScore($datarow['score'], $this->manager);
			$result['record'][$k]['emoneylay']	 =  getBoardEmoneybtn($datarow, $this->manager);//마일리지

			$result['record'][$k]['modifybtn'] = '<span class="btn small valign-middle"><input type="button"  name="boad_modify_btn" board_seq="'.$result['record'][$k]['seq'].'"  board_id="'.BOARDID.'" value="수정" /></span>';
			if($this->manager['auth_reply_use'] == 'Y') $result['record'][$k]['replaybtn'] = '<span class="btn small valign-middle"><input type="button" name="boad_reply_btn" board_seq="'.$result['record'][$k]['seq'].'"  board_id="'.BOARDID.'" value="답변" /></span>';
			$result['record'][$k]['deletebtn'] = '<span class="btn small valign-middle"><input type="button" name="boad_delete_btn" board_seq="'.$result['record'][$k]['seq'].'"  board_id="'.BOARDID.'" value="삭제" /></span>';
		
		}

		$this->template->assign($result);

		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
		
	}

	public function qna_catalog(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();
		define('BOARDID',"goods_qna");
		$managersql['whereis']	= ' and id= "'.BOARDID.'" ';
		$managersql['select']		= ' * ';
		$this->manager = $this->Boardmanager->managerdataidck($managersql);//게시판정보
		
		$sc["perpage"] = $_GET['perpage'] ? $_GET['perpage'] : 15;
		$sc["page"] = $_GET['page'] ? $_GET['page'] : 1;

		
		$whereSql = "where mseq = '".$this->mdata['member_seq']."'";

		if($_GET['sdate']){
			$whereSql .= " and r_date >= '".$_GET['sdate']." 00:00:00'";
		}

		if($_GET['edate']){
			$whereSql .= " and r_date <= '".$_GET['edate']." 23:59:59'";
		}

		if($_GET['search_text']){
				$whereSql .= " and (
					REPLACE(B.goods_name,' ','') like '%{$_GET['search_text']}%'
					or A.subject like '%{$_GET['search_text']}%'
					or A.contents like '%{$_GET['search_text']}%'
				)";
			
		}

		$sql = "select * from fm_goods_qna A left join fm_goods B on A.goods_seq = B.goods_seq {$whereSql} order by gid asc";

		$result = select_page($sc['perpage'],$sc['page'],10,$sql,array());

		foreach($result['record'] as $k=>$datarow){
			$result['record'][$k]['scorelay'] = getGoodsScore($datarow['score'], $this->manager);
			$result['record'][$k]['autoemoneylay'] =  getBoardEmoneyAutotxt($datarow, $reviewless);//상품후기 삭제시 회수정보
			$result['record'][$k]['buyertitle']	= ($datarow['order_seq'])?'구매':'미구매';
			$result['record'][$k]['scorelay'] = getGoodsScore($datarow['score'], $this->manager);
			$result['record'][$k]['emoneylay']	 =  getBoardEmoneybtn($datarow, $this->manager);//마일리지

			$result['record'][$k]['modifybtn'] = '<span class="btn small valign-middle"><input type="button"  name="boad_modify_btn" board_seq="'.$result['record'][$k]['seq'].'"  board_id="'.BOARDID.'" value="수정" /></span>';
			if($this->manager['auth_reply_use'] == 'Y') $result['record'][$k]['replaybtn'] = '<span class="btn small valign-middle"><input type="button" name="boad_reply_btn" board_seq="'.$result['record'][$k]['seq'].'"  board_id="'.BOARDID.'" value="답변" /></span>';
			$result['record'][$k]['deletebtn'] = '<span class="btn small valign-middle"><input type="button" name="boad_delete_btn" board_seq="'.$result['record'][$k]['seq'].'"  board_id="'.BOARDID.'" value="삭제" /></span>';
		
		}

		$this->template->assign($result);

		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
		
	}

	public function mbqna_catalog(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();
		define('BOARDID',"mbqna");
		$managersql['whereis']	= ' and id= "'.BOARDID.'" ';
		$managersql['select']		= ' * ';
		$this->manager = $this->Boardmanager->managerdataidck($managersql);//게시판정보
		
		$sc["perpage"] = $_GET['perpage'] ? $_GET['perpage'] : 15;
		$sc["page"] = $_GET['page'] ? $_GET['page'] : 1;

		
		$whereSql = "where boardid = 'mbqna' and mseq = '".$this->mdata['member_seq']."'";

		if($_GET['sdate']){
			$whereSql .= " and r_date >= '".$_GET['sdate']." 00:00:00'";
		}

		if($_GET['edate']){
			$whereSql .= " and r_date <= '".$_GET['edate']." 23:59:59'";
		}

		if($_GET['search_text']){
				$whereSql .= " and (
					subject like '%{$_GET['search_text']}%'
					or contents like '%{$_GET['search_text']}%'
				)";
			
		}

		$sql = "select * from fm_boarddata {$whereSql} order by gid asc";

		$result = select_page($sc['perpage'],$sc['page'],10,$sql,array());
		
		foreach($result['record'] as $k=>$datarow){
			$result['record'][$k]['scorelay'] = getGoodsScore($datarow['score'], $this->manager);
			$result['record'][$k]['autoemoneylay'] =  getBoardEmoneyAutotxt($datarow, $reviewless);//상품후기 삭제시 회수정보
			$result['record'][$k]['buyertitle']	= ($datarow['order_seq'])?'구매':'미구매';
			$result['record'][$k]['scorelay'] = getGoodsScore($datarow['score'], $this->manager);
			$result['record'][$k]['emoneylay']	 =  getBoardEmoneybtn($datarow, $this->manager);//마일리지

			$result['record'][$k]['modifybtn'] = '<span class="btn small valign-middle"><input type="button"  name="boad_modify_btn" board_seq="'.$result['record'][$k]['seq'].'"  board_id="'.BOARDID.'" value="수정" /></span>';
			$result['record'][$k]['replaybtn'] = ($result['record'][$k]['re_contents'])?'<span class="btn small valign-middle"><input type="button" name="boad_reply_btn" board_seq="'.$result['record'][$k]['seq'].'"  board_id="'.BOARDID.'" value="답변수정" /></span>':'<span class="btn small valign-middle"><input type="button" name="boad_reply_btn" board_seq="'.$datarow['seq'].'"  board_id="'.BOARDID.'" value="답변등록" /></span>';//관리자만가능
			$result['record'][$k]['deletebtn'] = '<span class="btn small valign-middle"><input type="button" name="boad_delete_btn" board_seq="'.$result['record'][$k]['seq'].'"  board_id="'.BOARDID.'" value="삭제" /></span>';
		
		}

		$this->template->assign($result);

		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
		
	}

	public function counsel_catalog(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();

		$counsel_act_auth = $this->authmodel->manager_limit_act('counsel_act');
		$this->template->assign("counsel_act_auth", $counsel_act_auth);


		$data['category'] = array("주문","배송","반품","환불");
		$sc["perpage"] = $_GET['perpage'] ? $_GET['perpage'] : 15;
		$sc["page"] = $_GET['page'] ? $_GET['page'] : 1;
		if(!$_GET['dateType']) $_GET['dateType'] = "counsel_regdate";

		if($_SESSION['order_seq']){
			$whereSql = "where order_seq = '".$_SESSION['order_seq']."'";
		}else{
			$whereSql = "where member_seq = '".$this->mdata['member_seq']."'";
		}

		if($_GET['sdate']){
			$whereSql .= " and ".$_GET['dateType']." >= '".$_GET['sdate']." 00:00:00'";
		}

		if($_GET['edate']){
			$whereSql .= " and ".$_GET['dateType']." <= '".$_GET['edate']." 23:59:59'";
		}

		if($_GET['search_text']){
				$whereSql .= " and (
					counsel_contents like '%{$_GET['search_text']}%'
				)";
			
		}

		if($_GET['manager_name']){
			$whereSql .= " and manager_name = '".$_GET['manager_name']."'";			
		}

		if($_GET['relationCode']){
			$whereSql .= " and ".$_GET['relationType']." = '".$_GET['relationCode']."'";			
		}

		
		$counselStatus = "'".join("','", $_GET['counsel_status'])."'";
		if($_GET['counsel_status']){
			$whereSql .= " and counsel_status in (".$counselStatus.")";			
		}

		$sql = "select * from fm_counsel {$whereSql} order by counsel_seq desc";
		$result = select_page($sc['perpage'],$sc['page'],10,$sql,array());
		foreach($result['record'] as $key=>$data){
			if($data['counsel_relation_no']){
				if($data['counsel_relation'] == "주문"){
					$result['record'][$key]['counsel_relation_no'] = "<a href='/admin/order/view?no=".$data['counsel_relation_no']."' target='_blank' style='color:#0796ec; font-weight:bold;'>".$data['counsel_relation_no']."</a>";
				}else if($data['counsel_relation'] == "출고"){
					$result['record'][$key]['counsel_relation_no'] = "<a href='/admin/export/view?no=".$data['counsel_relation_no']."' target='_blank' style='color:#0796ec; font-weight:bold;'>".$data['counsel_relation_no']."</a>";

				}else if($data['counsel_relation'] == "반품"){
					$result['record'][$key]['counsel_relation_no'] = "<a href='/admin/returns/view?no=".$data['counsel_relation_no']."' target='_blank' style='color:#0796ec; font-weight:bold;'>".$data['counsel_relation_no']."</a>";

				}else if($data['counsel_relation'] == "환불"){
					$result['record'][$key]['counsel_relation_no'] = "<a href='/admin/refund/view?no=".$data['counsel_relation_no']."' target='_blank' style='color:#0796ec; font-weight:bold;'>".$data['counsel_relation_no']."</a>";

				}
			}
		}
		$this->template->assign($result);

		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	
	}

	public function get_blacklist(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();

		$params = $_POST;
		if(!$params['page']) $params['page'] = 1;

		if($_SESSION['member_seq']){
			$blackSql = "select * from fm_member_blacklist where member_seq = '".$_SESSION['member_seq']."' order by blacklist_seq desc";
		}else if($_SESSION['order_seq']){
			$blackSql = "select * from fm_member_blacklist where order_seq = '".$_SESSION['order_seq']."' order by blacklist_seq desc";
		}
		$blackList = select_page(5,$params['page'],5,$blackSql,array());
		$this->template->assign('blackList',$blackList['record']);
		$this->template->assign('blackListpage',$blackList['page']);

		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");

	}
	
}