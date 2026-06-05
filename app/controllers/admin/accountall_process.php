<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class accountall_process extends admin_base {

	public function __construct()
	{
		parent::__construct();
		$this->load->library('validation');
	}

	public function accountall_setting()
	{
		$this->load->model('providermodel');
		$this->load->model('accountallmodel');

		$sellerAccCycle = $this->accountallmodel->get_provider_calcu_cnt();

		$callback = "parent.document.location.reload();";

		$this->validation->set_rules('accountall_confirm', '정산마감일','trim|required|xss_clean');

		if($this->validation->exec()===false){
			$err = $this->validation->error_array;
			$callback = "if(parent.document.getElementsByName('{$err['key']}')[0]) parent.document.getElementsByName('{$err['key']}')[0].focus();";
			openDialogAlert($err['value'],400,140,'parent',$callback);
			exit;
		}

		$managerSeq		= $this->managerInfo['manager_seq'];
		$accountallConfirm	= $this->input->post('accountall_confirm');

		$confirmArr = array(1,8,11);
		if( !in_array($accountallConfirm,$confirmArr) ){
			openDialogAlert("잘못된 접근입니다.",400,140,'parent',$callback);
			exit;
		}

		if( $accountallConfirm > 1 && $sellerAccCycle > 0 ){
			openDialogAlert("입점사별 정산주기가 다를 경우 정산마감일은 1일 확정만 선택이 가능합니다.",400,160,'parent',$callback);
			exit;
		}

		$result = $this->accountallmodel->insert_account_setting($managerSeq,$accountallConfirm);

		if($result == false){
			openDialogAlert("설정시 오류가 있습니다.",400,140,'parent',$callback);
			exit;
		}
		openDialogAlert("설정이 저장 되었습니다.",400,140,'parent',$callback);
	}
}

/* End of file returns_process.php */
/* Location: ./app/controllers/admin/returns_process.php */