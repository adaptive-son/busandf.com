<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/crm_base".EXT);

class member_process extends crm_base {

	public function __construct() {
		parent::__construct();
		$this->load->library('validation');


	}

	public function save_memo(){

		$memberData['admin_memo'] = $_POST['admin_memo'];

		$this->db->where('member_seq', $this->mdata['member_seq']);
		$result = $this->db->update('fm_member', $memberData);

		$msg = "메모가 수정되었습니다.";
		$callback = "parent.location.reload()";
		openDialogAlert($msg,400,140,'parent',$callback);
		

	}

	public function member_withdrawal(){
		### Validation
		$this->validation->set_rules('reason', '탈퇴사유','trim|required|xss_clean');
		$this->validation->set_rules('memo', '내용','trim|required|xss_clean');
		if($this->validation->exec()===false){
			$err = $this->validation->error_array;
			$callback = "if(parent.document.getElementsByName('{$err['key']}')[0]) parent.document.getElementsByName('{$err['key']}')[0].focus();";
			openDialogAlert($err['value'],400,140,'parent',$callback);
			exit;
		}
		###
		$params	= $_POST;
		$params['regist_date']	= date('Y-m-d H:i:s');
		$params['regist_ip']	= $_SERVER['REMOTE_ADDR'];
		//$this->load->model('membermodel');

		$member = $this->membermodel->get_member_data($_POST['member_seq']);

		if( $this->isdemo['isdemo'] && $member['userid'] == $this->isdemo['isdemoid'] ){
			openDialogAlert($this->isdemo['msg'],500,140,'parent',$callback);
			exit;
		}

		$result = $this->membermodel->set_withdrawal_admin($params);
		$callback = "parent.location.reload();";
		openDialogAlert("정상적으로 회원 탈퇴가 이뤄졌습니다.",400,140,'parent',$callback);
	}

}