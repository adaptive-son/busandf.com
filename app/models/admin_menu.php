<?php
class admin_menu extends CI_Model {
	var $arr_menu		= array();
	var $arr_menu2		= array();
	var $arr_setting	= array();

	public function __construct(){
		$arr_menu		= $this->load_menu_ini();
		$arr_setting	= $this->load_setting_ini();

		$this->load->library('servicecheck');
		$this->servicecheck->menu_limit($arr_menu,$arr_setting);

		$this->get_menu_array($arr_menu);
		$this->get_setting_array($arr_setting);
	}

	private function load_menu_ini(){
		if( defined('__SELLERADMIN__') === true ) {
			$arr_menu = parse_ini_file(APPPATH."config/_provider_menu.ini");
		}else{
			$arr_menu = parse_ini_file(APPPATH."config/_pc_menu.ini");
		}

		return $arr_menu;
	}

	private function load_menu_ini2(){
		if( defined('__SELLERADMIN__') === true ) {
			$arr_menu2 = parse_ini_file(APPPATH."config/_provider_menu2.ini", true);
		}else{
			$arr_menu2 = parse_ini_file(APPPATH."config/_pc_menu2.ini", true);
		}

		return $arr_menu2;
	}

	private function load_setting_ini(){
		if( defined('__SELLERADMIN__') === true ) {
			$arr_setting = array();
		}else{
			$arr_setting = parse_ini_file(APPPATH."config/_setting_menu.ini");
		}

		return $arr_setting;
	}

	private function get_menu_array($arr_menu){

		foreach($arr_menu as $k=>$v){
			$this->arr_menu[$k]['folders'] = array();

			foreach($v as $k2=>$v2){
				$tmp = explode(":",$v2);
				/*if($tmp[1] == '../coupon/catalog'){
					$tmp[0] .= '(온라인, 오프라인)';//중괄호문구추가@2012-07-02
				}*/
				$tmp[0] = str_replace(array('<','>'),array('[',']'),$tmp[0]);
				$tmp2 = explode("/",$tmp[1]);

				if ($tmp2[1] == 'market_connector')
					$tmp2[1] = $tmp2[2];

				if(!in_array(trim($tmp2[1]),$this->arr_menu[$k]['folders'])) $this->arr_menu[$k]['folders'][] = trim($tmp2[1]);

				$this->arr_menu[$k]['childs'][] = array('name'=>$tmp[0],'url'=>$tmp[1],'folder'=>$tmp2[1],'limit'=>$tmp[2]);
			}
		}

		
		if (isset($this->arr_menu['market_connector']) == true)
			$this->arr_menu['market_connector']['folders'][] = 'market_connector';
	}

	private function get_menu_array2($arr_menu2){
		foreach($arr_menu2 as $k=>$v){
			foreach($v as $k2=>$v2){
				$v2[0] = str_replace(array('<','>'),array('[',']'),$v2[0]);
				if	($k2 == 0)
					$this->arr_menu2['menu_titles'][$k]	= array('name'=>$v2[0],'url'=>$v2[1],'alt'=>$v2[2], 'required'=>$v2[3], 'etype'=>$v2[4], 'url2'=>$v2[5]);
				else
					$this->arr_menu2[$k][]				= array('name'=>$v2[0],'url'=>$v2[1],'alt'=>$v2[2], 'required'=>$v2[3], 'etype'=>$v2[4], 'url2'=>$v2[5], 'lines'=>$v2[6]);
			}
		}
	}

	private function get_setting_array($arr_setting){
		foreach($arr_setting as $k=>$v){
			$this->arr_setting[$k]['folders'] = array();

			foreach($v as $k2=>$v2){
				$tmp = explode(":",$v2);
				$tmp[0] = str_replace(array('<','>'),array('[',']'),$tmp[0]);
				$tmp2 = explode("/",$tmp[2]);
				if(!in_array(trim($tmp2[2]),$this->arr_setting[$k]['folders'])) $this->arr_setting[$k]['folders'][] = trim($tmp2[2]);

				$this->arr_setting[$k]['childs'][] = array('name'=>$tmp[0],'class'=>$tmp[1],'url'=>$tmp[2],'folder'=>$tmp2[2],'limit'=>$tmp[3]);
			}
		}
	}

	// 물류관리 메뉴 제거
	public function except_scm_menu(){
		if	($this->admin_menu->arr_menu) foreach($this->admin_menu->arr_menu as $name => $data){
			if	(!in_array($name, array('scmbasic', 'scmmanage', 'scmwarehousing'))){
				$re_arr_menu[$name]	= $data;
			}
		}
		$this->admin_menu->arr_menu		= $re_arr_menu;
	}
}
?>
