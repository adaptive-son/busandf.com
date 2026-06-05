<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class alliance extends admin_base {
	public function __construct() {
		parent::__construct();
	}

	public function index(){
		redirect("/admin/alliance/catalog");
	}

	/* 제휴사 */
	public function catalog(){

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('alliance');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$this->admin_menu();
		$this->tempate_modules();
		$this->load->model('membermodel');
		$this->load->model('alliancemodel');


		### SEARCH
		$sc					= $_GET;
		$sc['orderby']		= (isset($_GET['orderby']))	? $_GET['orderby']	: 'regdt';
		if($sc['orderby'] == 'regdt')	$sc['sort']	= 'desc';
		else								$sc['sort']	= (isset($_GET['sort'])) ? $_GET['sort'] : 'asc';
		$sc['page']			= (isset($_GET['page'])) ?		intval($_GET['page']):'0';
		$sc['perpage']		= (isset($_GET['perpage'])) ?	intval($_GET['perpage']):'20';
		$sc['get_mshop']	= 'y';
		$data	= $this->alliancemodel->alliance_list($sc);

		### PAGE & DATA
		$sc['searchcount']	= $data['count'];
		$sc['total_page']	= ceil($sc['searchcount'] / $sc['perpage']);
		$sc['totalcount']	= get_rows('fm_provider');
		$idx				= 0;
		foreach($data['result'] as $datarow){
			$idx++;
			$datarow['number']		= $sc['searchcount'] - ( ($sc['page'] -1 ) * 1 + $idx + 1) + 1;
			$dataloop[] = $datarow;
		}

		###
		if(isset($data)) $this->template->assign('loop',$dataloop);
		$paginlay = pagingtag($sc['searchcount'],$sc['perpage'],$this->membermodel->admin_member_url($file_path).'?', getLinkFilter('',array_keys($sc)) );
		if(empty($paginlay))$paginlay = '<p><a class="on red">1</a><p>';

		/* 입점사명 정렬 추가(가나다abc) leewh 2014-11-10 */
		$alliance			= $this->alliancemodel->alliance_goods_list_sort();

		### 등급리스트

		$this->template->assign('alliance',$alliance);
		$this->template->assign('pagin',$paginlay);
		$this->template->assign('perpage',$sc['perpage']);
		$this->template->assign('sc',$sc);

		$filePath	= $this->template_path();
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	public function alliance_reg(){

		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();
		$this->load->model('alliancemodel');
		
			
		### MODIFY
		if(isset($_GET['no'])){
			$sql = "select * from fm_alliance fa left join fm_alliance_log al on fa.alliance_seq=al.alliance_seq where fa.alliance_seq = '{$_GET['no']}'";
			$query = $this->db->query($sql);
			$data = $query->result_array();
			
			$this->template->assign($data[0]);

			//회원정보 확인
			$member_sql = "select * from fm_member where member_seq='".$data[0]['member_seq']."'";
			$member_qry = $this->db->query($member_sql);
			$member = $member_qry->result_array();

		}
		$this->template->assign('member',$member[0]);
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	
}