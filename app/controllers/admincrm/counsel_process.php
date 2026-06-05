<?php
/**
 * 상담 관련 관리자 process
 * @author gabia
 * @since version 2.0 - 2012.06.29
 */
 if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/crm_base".EXT);

class counsel_process extends crm_base {

	public function __construct() {
		parent::__construct();
		$this->load->library('validation');

	}
	
	public function counsel_write(){


		$counsel_act_auth = $this->authmodel->manager_limit_act('counsel_act');
		
		if(!$counsel_act_auth){
			alert("권한이 없습니다.");
			exit;
		}

		$this->validation->set_rules('counsel_contents', '상담내용','trim|required|xss_clean');

		if($this->validation->exec()===false){
			$err = $this->validation->error_array;
			$callback = "if(parent.document.getElementsByName('{$err['key']}')[0]) parent.document.getElementsByName('{$err['key']}')[0].focus();".$callback_default;
			openDialogAlert($err['value'],400,140,'parent',$callback);
			exit;
		}
		$data['manager_seq'] = $_POST['manager_seq'];
		$data['manager_name'] = $_POST['manager_name'];
		$data['counsel_category'] = $_POST['counsel_category'];
		$data['order_seq'] = $_POST['order_seq'];
		$data['export_code'] = $_POST['export_code'];
		$data['return_code'] = $_POST['return_code'];
		$data['refund_code'] = $_POST['refund_code'];
		$data['goods_qna_seq'] = $_POST['goods_qna_seq'];
		$data['goods_review_seq'] = $_POST['goods_review_seq'];
		$data['parent_counsel_seq'] = $_POST['parent_counsel_seq'];
		$data['counsel_status'] = $_POST['counsel_status'];
		$data['counsel_contents'] = $_POST['counsel_contents'];
		$data['counsel_regdate'] = date("Y-m-d H:i:s");
		$data['member_seq'] = $this->mdata['member_seq'];

		if($_POST['counsel_status'] == "complete"){
			$data['counsel_complete_date'] = date("Y-m-d H:i:s");
		}
	
		$result = $this->db->insert('fm_counsel', $data);
		
		$msg = "상담이 등록되었습니다.";
		$callback = "parent.location.reload()";
		openDialogAlert($msg,400,140,'parent',$callback);

	}

	public function counsel_modify(){

		$counsel_act_auth = $this->authmodel->manager_limit_act('counsel_act');
		
		if(!$counsel_act_auth){
			alert("권한이 없습니다.");
			exit;
		}

		$this->validation->set_rules('counsel_contents', '상담내용','trim|required|xss_clean');

		if($this->validation->exec()===false){
			$err = $this->validation->error_array;
			$callback = "if(parent.document.getElementsByName('{$err['key']}')[0]) parent.document.getElementsByName('{$err['key']}')[0].focus();".$callback_default;
			openDialogAlert($err['value'],400,140,'parent',$callback);
			exit;
		}
		$data['order_seq'] = $_POST['order_seq'];
		$data['export_code'] = $_POST['export_code'];
		$data['return_code'] = $_POST['return_code'];
		$data['refund_code'] = $_POST['refund_code'];
		$data['goods_qna_seq'] = $_POST['goods_qna_seq'];
		$data['goods_review_seq'] = $_POST['goods_review_seq'];
		$data['parent_counsel_seq'] = $_POST['parent_counsel_seq'];
		$data['counsel_status'] = $_POST['counsel_status'];
		$data['counsel_contents'] = $_POST['counsel_contents'];
		$data['counsel_regdate'] = date("Y-m-d H:i:s");

		if($_POST['counsel_status'] == "complete"){
			$data['counsel_complete_date'] = date("Y-m-d H:i:s");
		}else{
			$data['counsel_complete_date'] = Null;
		}

		$this->db->where('counsel_seq', $_POST['counsel_seq']);
		$result = $this->db->update('fm_counsel', $data);

		$msg = "상담이 수정되었습니다.";
		$callback = "parent.location.reload()";
		openDialogAlert($msg,400,140,'parent',$callback);

	}

	public function counsel_view(){
		$sql = "select * from fm_counsel where counsel_seq = '".$_POST['seq']."'";
		$query = $this->db->query($sql);
		$result = $query->row_array();

		echo json_encode($result);
	}

	public function blacklist_add(){

		$data['blacklist_level'] = $_POST['blacklist_level'];
		$data['blacklist_contents'] = $_POST['blacklist_contents'];
		$data['member_seq'] = $this->mdata['member_seq'];
		$data['order_seq'] = $_POST['order_seq'];
		$data['blacklist_regist_date'] = date("Y-m-d H:i:s");
		$data['blacklist_regist_manager_seq'] = $this->managerInfo['manager_seq'];
		$data['blacklist_regist_manager'] = $this->managerInfo['mname'];
		
		$result = $this->db->insert('fm_member_blacklist', $data);

		if($this->mdata['member_seq']){
			$sqlWhere = " where member_seq = '".$this->mdata['member_seq']."'";
			$sql = "select count(*) as cnt, sum(blacklist_level) as lvSum from fm_member_blacklist".$sqlWhere;
			$query = $this->db->query($sql);
			$result = $query->row_array();
			
			$blackListLevel = 0;
			if($result['cnt'] > 0) $blackListLevel = $result['lvSum'] / $result['cnt'];
			$upData['blacklist'] = $blackListLevel;

			$this->db->where('member_seq', $this->mdata['member_seq']);
			$this->db->update('fm_member', $upData);
		}else if($_POST['order_seq']){
			$sqlWhere = " where order_seq = '".$_POST['order_seq']."'";
			$sql = "select count(*) as cnt, sum(blacklist_level) as lvSum from fm_member_blacklist".$sqlWhere;
			$query = $this->db->query($sql);
			$result = $query->row_array();
			
			$blackListLevel = 0;
			if($result['cnt'] > 0) $blackListLevel = $result['lvSum'] / $result['cnt'];
			$upData['blacklist'] = $blackListLevel;

			$this->db->where('order_seq', $_POST['order_seq']);
			$this->db->update('fm_order', $upData);			
		}

		

		$msg = "블랙커스터머 정보가 등록되었습니다.";
		$callback = "parent.location.reload()";
		openDialogAlert($msg,400,140,'parent',$callback);

	}
}