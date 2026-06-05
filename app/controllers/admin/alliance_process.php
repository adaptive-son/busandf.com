<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class alliance_process extends admin_base {

	public function __construct() {
		parent::__construct();
		$this->load->library('validation');
	}

	public function alliance_reg(){

		/* 관리자 권한 체크 : 시작 */
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('alliance_act');
		if(!$auth){
			$callback = "";
			openDialogAlert($this->auth_msg,400,140,'parent',$callback);
			exit;
		}
		/* 관리자 권한 체크 : 끝 */


		if(!$_POST['alliance_name']){
			$callback = "";
			openDialogAlert("제휴사명은 필수항목입니다.",400,140,'parent',$callback);
			exit;
		}
		if(!$_POST['alliance_code']){
			$callback = "";
			openDialogAlert("제휴사코드는 필수항목입니다.",400,140,'parent',$callback);
			exit;
		}

		$data['updatedt']	= date("Y-m-d H:i:s");
		$data['regdt']		= date("Y-m-d H:i:s");
		$data['alliance_status'] = "Y";
		$data['alliance_name'] = $_POST['alliance_name'];
		$data['alliance_code'] = $_POST['alliance_code'];
		$data['alliance_manager'] = $_POST['alliance_manager'];
		$data['alliance_manager_phone'] = $_POST['alliance_manager_phone'];
		$data['admin_memo'] = $_POST['admin_memo'];

		$result = $this->db->insert('fm_alliance', $data);
		$alliance_seq = $this->db->insert_id();

		if($result){
			$callback = "parent.document.location = '/admin/alliance';";
			openDialogAlert("등록 되었습니다.",400,140,'parent',$callback);
		}
	}

	public function alliance_modify(){

		/* 관리자 권한 체크 : 시작 */
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('alliance_act');
		if(!$auth){
			$callback = "";
			openDialogAlert($this->auth_msg,400,140,'parent',$callback);
			exit;
		}
		/* 관리자 권한 체크 : 끝 */
		
		if(!$_POST['alliance_name']){
			$callback = "";
			openDialogAlert("제휴사명은 필수항목입니다.",400,140,'parent',$callback);
			exit;
		}
		if(!$_POST['alliance_code']){
			$callback = "";
			openDialogAlert("제휴사코드는 필수항목입니다.",400,140,'parent',$callback);
			exit;
		}

		$data['updatedt']	= date("Y-m-d H:i:s");
		$data['alliance_status'] = $_POST['alliance_status'];
		$data['alliance_name'] = $_POST['alliance_name'];
		$data['alliance_code'] = $_POST['alliance_code'];
		$data['alliance_manager'] = $_POST['alliance_manager'];
		$data['alliance_manager_phone'] = $_POST['alliance_manager_phone'];
		$data['admin_memo'] = $_POST['admin_memo'];
		$params['alliance_seq'] = $_POST['alliance_seq'];

		/* 수정내용 로그 */
		$result = $this->db->update('fm_alliance', $data, array('alliance_seq'=>$params['alliance_seq']));

		if($result){

			if($_POST['alliance_status']=="N"){ //제휴를 끝냈기 때문에 회원 등급 변경한다.
				$sql = "SELECT * FROM fm_alliance_log WHERE alliance_seq='".$params['alliance_seq']."'";
				$res = $this->db->query($sql);
				foreach ($res->result_array() as $row){
					$data1['group_seq'] = "4";
					$resl = $this->db->update("fm_member",$data1,array('member_seq'=>$row['member_seq']));
				}
			}else{
				$sql = "SELECT * FROM fm_alliance_log WHERE alliance_seq='".$params['alliance_seq']."'";
				$res = $this->db->query($sql);
				foreach ($res->result_array() as $row){
					$data1['group_seq'] = "5";
					$resl = $this->db->update("fm_member",$data1,array('member_seq'=>$row['member_seq']));
				}
			}

			$callback = "parent.document.location.reload();";
			openDialogAlert("수정 되었습니다.",400,140,'parent',$callback);
		}
	}

	public function alliance_del(){

		/* 관리자 권한 체크 : 시작 */
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('alliance_act');
		if(!$auth){
			$callback = "";
			openDialogAlert($this->auth_msg,400,140,'parent',$callback);
			exit;
		}
		/* 관리자 권한 체크 : 끝 */
		
		
		/* 수정내용 로그 */
		$result = $this->db->query("delete from fm_alliance where alliance_seq = ?",$_POST['del_no']);

		if($result){
				$sql = "SELECT * FROM fm_alliance_log WHERE alliance_seq='".$_POST['del_no']."'";
				$res = $this->db->query($sql);
				foreach ($res->result_array() as $row){
					$data1['group_seq'] = "4";
					$resl = $this->db->update("fm_member",$data1,array('member_seq'=>$row['member_seq']));
				}
			$callback = "parent.document.location.reload();";
			openDialogAlert("삭제 되었습니다.",400,140,'parent',$callback);
		}
	}

}