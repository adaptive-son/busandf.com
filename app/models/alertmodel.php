<?php
class Alertmodel extends CI_Model {

	function __construct() {
		parent::__construct();
	}

	function alert_list($sc,$isPage = false){
		$sc['page']			= (isset($_GET['page'])) ?		intval($_GET['page']):'1';
		$sc['perpage']		= (isset($_GET['perpage'])) ?	intval($_GET['perpage']):'20';
		$sc['gb']			= (isset($_GET['gb'])) ?		$sc['gb'] : 'gv';

		// GET으로 덮어지는 검색 재정의 :: 2017-02-20 lwh
		$sc['gb']			= ($sc['code'])	?				$sc['code'] : $sc['gb'];

		if	($sc['gb'])
			$where_arr[] = "code like '".$sc['gb']."%'";

		if	(count($where_arr) > 0)
			$where = ' where '.implode(' and ',$where_arr);

		$sql	=	" select * from fm_alert ".$where;
		$sql	.=	" order by seq ";		

		if( $isPage ){
			$data = select_page($sc['perpage'],$sc['page'],10,$sql,'');
			$data['page']['querystring'] = get_args_list();
		}else{
			$query = $this->db->query($sql);
			$data = $query->result_array();
		}

		return $data;
	}
}
?>
