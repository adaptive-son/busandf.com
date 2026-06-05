<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/front_base".EXT);

class alliance_process extends front_base {

	public function __construct() {
		parent::__construct();
		$this->load->library('validation');
	}

	/**
	*
	* @
	*/
	public function register(){

		$this->load->model('ssl');
		$this->ssl->decode();

		//넘어온 아이디가 가입된 아이디인지 확인
		$query = "SELECT * FROM fm_member WHERE userid=?";
		$query = $this->db->query($query,array($_POST['user_id']));
		$Memdata = $query->row_array();

		if(!$Memdata['userid']){
			openDialogAlert("가입된 아이디가 없습니다.",400,140,'parent',"parent.location.href='/member/agreement';");exit;
		}

		//제휴코드 확인
		$query = "SELECT * FROM fm_alliance WHERE alliance_code=?";
		$query = $this->db->query($query,array($_POST['alliance_code']));
		$data = $query->row_array();

		if(!$data['alliance_name']){
			openDialogAlert("제휴코드가 올바르지 않습니다.",400,140,'parent',"");exit;
		}

		if($data['use_yn']=="Y"){
			openDialogAlert("등록된 제휴코드 입니다.",400,140,'parent',"");exit;
		}

		//업로드 여부
		$check_sql = $this->db->query("SELECT * FROM fm_alliance_log WHERE member_seq='$Memdata[member_seq]'");
		$check = $check_sql->row_array();
		if($check['alliance_log_seq']){
			openDialogAlert("이미 인증하셨습니다.",400,140,'parent',"");exit;
		}


		//올바른 코드 이면 회원등급 업그레이드
		$sql = "UPDATE fm_member SET group_seq = '5' WHERE userid=?";
		$result = $this->db->query($sql,array($_POST['user_id']));

		if($result){
			//로그를 남긴다.
			$this->db->query("UPDATE fm_alliance SET use_yn='Y' WHERE alliance_seq='$data[alliance_seq]'");
			$query = "INSERT INTO fm_alliance_log SET alliance_seq='$data[alliance_seq]',member_seq='$Memdata[member_seq]',regdt=now()";
			$this->db->query($query);
			$callback = "parent.document.location.replace('/');";
			openDialogAlert("인증되었습니다.",400,140,'parent.parent',$callback);
		}else{
			openDialogAlert("인증 중 오류가 발생하였습니다. 잠시후 이용하세요.",400,140,'parent',"");
		}
	}
}
/* End of file login_process.php */
/* Location: ./app/controllers/login_process.php */