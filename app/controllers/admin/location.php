<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class location extends admin_base {

	public function __construct() {
		parent::__construct();
		$auth = $this->authmodel->manager_limit_act('goods_view');
		if(!$auth){
			pageBack("권한이 없습니다.");
			exit;
		}
	}

	public function index()
	{
		redirect("/admin/location/catalog");
	}

	public function catalog()
	{
		serviceLimit('H_FR','process');

		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();
		$design_ex = "1. EYE-DESIGN 환경으로 이동하세요.<br/>2. EYE-DESIGN을 ON하세요.<br/>3. 지역 영역을 클릭하세요.<br/>4. 지역 디자인 스타일(가로형, 세로형)을 선택하세요.<br/>※ HTML편집으로 세부 디자인을 수정할 수도 있습니다.";
		$this->template->assign(array('location_design_ex'=>$design_ex));
		$this->template->define(array('tpl'=>$file_path));

		// 웹FTP 템플릿 define
		$this->template->define(array('webftp'=>$this->skin.'/webftp/_webftp.html'));
		$this->template->define(array('mini_webftp'=>$this->skin.'/webftp/_mini_webftp.html'));


		$this->template->print_("tpl");
	}

	public function ifrm_location_info(){
		$this->tempate_modules();
		$this->load->model('locationmodel');

		$locationCode = $_GET['locationCode'];

		$locationData = $this->locationmodel->get_location_data($locationCode);

		$this->template->assign(array('locationCode'=>$locationCode));
		$this->template->assign(array('locationData'=>$locationData));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	public function ifrm_location_design(){
		$this->tempate_modules();
		$this->load->model('goodsdisplay');
		$this->load->model('locationmodel');
		$locationCode = $_GET['locationCode'];

		$locationData = $this->locationmodel->get_location_data($locationCode);

		$this->template->assign(array(
			'locationData'					=> $locationData,
			'locationCode'					=> $locationCode
		));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	public function tree(){
		set_time_limit(0);
		error_reporting(E_ERROR|E_PARSE);

		header("HTTP/1.0 200 OK");
		header('Content-type: application/json; charset=utf-8');
		header("Cache-Control: no-cache, must-revalidate");
		header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
		header("Pragma: no-cache");

		$aDisplaySeqs	= array();
		$db_config = array(
			"servername"=> $this->db->hostname,
			"username"	=> $this->db->username,
			"password"	=> $this->db->password,
			"database"	=> $this->db->database
		);

		require_once(APPPATH."/javascript/plugin/jstree/_tree/_inc/class._database.php");
		require_once(APPPATH."/javascript/plugin/jstree/_tree/_inc/class.tree.php");

		$jstree = new json_tree('fm_location', array('location_code'=>'location_code'));
		$jstree->jstreedb = new _database($db_config);

		if(isset($_POST['operation'])){
			$operation	= $_POST['operation'];
			$params		= $_POST;
		}else if(isset($_GET['operation'])){
			$operation	= $_GET['operation'];
			$params		= $_GET;
		}

		/* 관리자 권한 체크 : 시작 */
		if($operation != 'get_children'){
			$auth = $this->authmodel->manager_limit_act('goods_act');
			if( !$auth ){
				echo "{ \"status\" : 0, \"msg\" : \"관리자 권한이 없습니다.\" }";
				die();
			}
		}
		/* 관리자 권한 체크 : 끝 */

		$result	= false;
		$jstree->jstreedb->trans_begin();
		if( $operation=='remove_node' || ($operation=='move_node' && $params['copy']==0) ){
			$data_ori				= $jstree->_get_node($params['id']);
			$sOriLocationCode		= $data_ori['location_code'];
		}
		if( $operation=='move_node' && $params['copy']==0 ){
			$aOriLocationCodes	= $jstree->_get_child_code($sOriLocationCode);
			if(!$aOriLocationCodes){
				$jstree->jstreedb->trans_rollback();
				die();
			}
		}
		if( $operation=='remove_node' ){
			$aDisplaySeqs	= $jstree->get_display_seq($sOriLocationCode);
		}
		if( isset($operation) && strpos($operation, "_") !== 0 && method_exists($jstree, $operation) ) {
			$result			= $jstree->{$operation}($params);
		}
		$result_etc	= true;
		if( $result && $operation=='move_node' && $params['copy']==0 ){
			$obj	= json_decode($result);
			if( $obj->location_code && $obj->location_code != $sOriLocationCode  ){
				$link_cnt	= $jstree->_get_link_cnt($sOriLocationCode);
				if( $link_cnt > 10000 ){
					$jstree->jstreedb->trans_rollback();
					echo "{ \"status\" : 0, \"msg\" : \"연결한 상품수 10,000개 이상 입니다.. \\n이동하시려면 고객센터로 연락하시기 바랍니다.\" }";
					die();
				}
				$aNewLocationCodes			= $jstree->_get_child_code($obj->location_code);
				$result_etc					= $jstree->etc_move_node($aOriLocationCodes, $aNewLocationCodes);
			}
		}
		if( $operation=='remove_node' && !empty($sOriLocationCode) ){
			$result_etc					= $jstree->etc_remove_node($sOriLocationCode, $aDisplaySeqs);
		}
		if( $result && $result_etc ){
			$jstree->jstreedb->trans_commit();
			echo $result;
		}else{
			$jstree->jstreedb->trans_rollback();
			echo "{ \"status\" : 0, \"msg\" : \"".$jstree->m_sMsg."\" }";
		}
	}

	public function view(){

		$location = $_POST['location'];
		for($i=4;$i<=strlen($location);$i++){
			$arr[] = substr($location,0,$i);
		}
		$inStr = "'".implode("','",$arr)."'";

		$query = "select count(*) cnt from (
			select a.* from fm_location_link as a inner join fm_goods as b on a.goods_seq = b.goods_seq
			where a.location_code like '$location%' group by a.goods_seq
		) as a";
		$query = $this->db->query($query);
		$tmp = $query->result_array();
		$cnt = $tmp[0]['cnt'];

		$query = "select * from fm_location where location_code ='{$location}'";
		$query = $this->db->query($query);
		foreach($query->result_array() as $row){
			$row['goodsCnt'] = $cnt;
			$result[] = $row;
		}

		echo json_encode($result);
	}

	/* 지역페이지 한꺼번에 꾸미기 */
	public function batch_design_setting(){
		$this->admin_menu();
		$this->tempate_modules();

		$this->load->model('goodsdisplay');
		$this->load->model('locationmodel');
		$this->load->helper('design');

		$skinConfiguration = skin_configuration($this->designWorkingSkin);

		/* 샘플 상품 정보 */
		$sampleGoodsInfo = array(
			'goods_seq' => '',
			'goods_name' => '샘플 상품',
			'price' => '19800',
			'consumer_price' => '24800',
			'image_cnt' => 2,
			'image2' => '/admin/skin/default/images/design/img_effect_sample2.gif',
		);

		$styles				= $this->goodsdisplay->styles;
		$mobilestyles_list	= $this->goodsdisplay->mobilestyles_list;

		//상품디스플레이영역의 노출심벌 통화단위 @2017-02-10
		$this->template->assign('currency_symbol_list',get_currency_symbol_list());

		$this->template->assign(array(
			'styles'						=> $styles,
			'mobilestyles_list'				=> $mobilestyles_list,
			'auto_orders'					=> $this->goodsdisplay->auto_orders,
			'orders'						=> $this->goodsdisplay->orders,
			'goodsImageSizes'				=> config_load('goodsImageSize'),
			'sampleGoodsInfo'				=> $sampleGoodsInfo,
			'skinConfiguration'				=> $skinConfiguration,
			'skinVersion'					=> $this->workingMobileSkinVersion
		));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}
}

/* End of file location.php */
/* Location: ./app/controllers/admin/location.php */