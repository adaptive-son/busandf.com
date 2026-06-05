<?php
/**
 * @author lgs
 * @version 1.0.0
 * @license copyright by GABIA_lgs
 * @since 12. 2. 1 10:10 ~
 */

// 설정로드
function layout_config_load($skin,$tpl_path=null) {
	$CI =& get_instance();
	if($tpl_path!=null){
		$query = "SELECT `tpl_folder`,`tpl_path`,`tpl_desc`,`value`,`tpl_page` FROM `fm_config_layout` WHERE `skin`=? and `tpl_path`=? order by regist_date,tpl_path";
		$query = $CI->db->query($query,array($skin,$tpl_path));
	}else{
		$query = "SELECT `tpl_folder`,`tpl_path`,`tpl_desc`,`value`,`tpl_page` FROM `fm_config_layout` WHERE `skin`=? order by regist_date,tpl_path";
		$query = $CI->db->query($query,$skin);
	}

	$returnArr = array();

	foreach ($query->result_array() as $row){

		if(preg_match('/a:/',$row['value'])) $row['value'] = unserialize(strip_slashes($row['value']));

		$returnArr[$row['tpl_path']]['tpl_folder'] = $row['tpl_folder'];
		$returnArr[$row['tpl_path']]['tpl_path'] = $row['tpl_path'];
		$returnArr[$row['tpl_path']]['tpl_desc'] = $row['tpl_desc'];
		$returnArr[$row['tpl_path']]['tpl_page'] = $row['tpl_page'];

		if(is_array($row['value'])){
			foreach($row['value'] as $k=>$v){
				$returnArr[$row['tpl_path']][$k] = $v;
			}
		}

		if(!empty($returnArr[$row['tpl_path']]['backgroundImage'])){
			$imagePath = "data/skin/".$skin."/images/design";
			$returnArr[$row['tpl_path']]['backgroundImage'] = "/".$imagePath."/".basename($returnArr[$row['tpl_path']]['backgroundImage']);
		}

		if(!empty($returnArr[$row['tpl_path']]['bodyBackgroundImage'])){
			$imagePath = "data/skin/".$skin."/images/design";
			$returnArr[$row['tpl_path']]['bodyBackgroundImage'] = "/".$imagePath."/".basename($returnArr[$row['tpl_path']]['bodyBackgroundImage']);
		}

	}

	if(!$returnArr && $tpl_path){
		$returnArr[$tpl_path]['tpl_path'] = $tpl_path;
	}

	if(isset($returnArr)) return $returnArr;
}

// 설정자동로드
function layout_config_autoload($skin,$tpl_path){
	$arrLayoutBasic = layout_config_load($skin,'basic');
	$arrLayout = layout_config_load($skin,$tpl_path);

	foreach($arrLayoutBasic['basic'] as $key=>$value){
		if(!in_array($key,array('tpl_folder','tpl_path','tpl_desc','tpl_page'))){
			if(!$arrLayout[$tpl_path][$key]){
				// 개별레이아웃에 bg관련 속성이 지정된 경우 개별레이아웃 우선
				if((in_array($key, array('backgroundColor', 'backgroundImage')) && !$arrLayout[$tpl_path]['backgroundColor'] && !$arrLayout[$tpl_path]['backgroundImage'])
					||!in_array($key, array('backgroundColor', 'backgroundImage'))) {
					$arrLayout[$tpl_path][$key] = $arrLayoutBasic['basic'][$key];
				}
			}
		}
	}

	return $arrLayout;
}

// 폴더별 설정 로드
function layout_config_folder_load($skin,$tpl_folder){
	$CI =& get_instance();

	$returnArr = array();

	$map = directory_map_list(directory_map(ROOTPATH."data/skin/".$skin."/".$tpl_folder,false,false));

	foreach($map as $item){
		$tpl_path = $tpl_folder.$item;
		$returnArr[$tpl_path]['tpl_folder'] = $tpl_folder;
		$returnArr[$tpl_path]['tpl_path'] = $tpl_path;
	}


	$query = "SELECT `tpl_folder`,`tpl_path`,`tpl_desc`,`value`,`tpl_page` FROM `fm_config_layout` WHERE `skin`=? and `tpl_folder`=? order by regist_date,tpl_path";
	$query = $CI->db->query($query,array($skin,$tpl_folder));
	foreach ($query->result_array() as $row){

		if(preg_match('/a:/',$row['value'])) $row['value'] = unserialize(strip_slashes($row['value']));

		$returnArr[$row['tpl_path']]['tpl_folder'] = $row['tpl_folder'];
		$returnArr[$row['tpl_path']]['tpl_path'] = $row['tpl_path'];
		$returnArr[$row['tpl_path']]['tpl_desc'] = $row['tpl_desc'];
		$returnArr[$row['tpl_path']]['tpl_page'] = $row['tpl_page'];

		if(is_array($row['value'])){
			foreach($row['value'] as $k=>$v){
				$returnArr[$row['tpl_path']][$k] = $v;
			}
		}

	}

	/*
	if(!$returnArr && $tpl_path){
		$returnArr[$tpl_path]['tpl_path'] = $tpl_path;
	}
	*/

	if(isset($returnArr)) return $returnArr;
}

// 설정저장
function layout_config_save($skin,$tpl_path='basic',$ar_data){
	$CI =& get_instance();
	$tmpTime = time();

	$rowData = array();
	$rowData['value'] = array();

	foreach($ar_data as $key=>$value){
		if(in_array($key,array('tpl_folder','tpl_path','tpl_desc','tpl_page','regist_date'))){
			$rowData[$key] = $value;
		}else{
			$rowData['value'][$key] = $value;
		}
	}

	if( is_array($rowData['value']) ) $rowData['value'] = serialize($rowData['value']);

	if( !isset($rowData['tpl_folder']) )
	{
		$tmp = explode('/',$tpl_path);
		$rowData['tpl_folder'] = $tmp[0];
	}

	if( !isset($ar_data['tpl_page']) )
	{
		$rowData['tpl_page'] = '0';
	}

	$rowData['tpl_page'] = (string)$rowData['tpl_page'];

//	$rowData['value'] = addslashes($rowData['value']);
	$date = date('Y-m-d H:i:s',$tmpTime);

	$query = $CI->db->query("select * from `fm_config_layout` where skin=? and tpl_path=?",array($skin,$tpl_path));
	$data = $query->row_array();
	if($data){
		$query = "update `fm_config_layout` set `skin`=?,`tpl_path`=?,`tpl_folder`=?,`tpl_desc`=?,`value`=?,`regist_date`=? where skin=? and tpl_path=?";
		$CI->db->query($query,array($skin,$tpl_path,$rowData['tpl_folder'],$rowData['tpl_desc'],$rowData['value'],$date,$skin,$tpl_path));

	}else{
		$query = "insert into `fm_config_layout` set `skin`=?,`tpl_path`=?,`tpl_folder`=?,`tpl_desc`=?,`value`=?,`tpl_page`=?,`regist_date`=?";
		$CI->db->query($query,array($skin,$tpl_path,$rowData['tpl_folder'],$rowData['tpl_desc'],$rowData['value'],$rowData['tpl_page'],$date));
	}

	// 파일이 없을경우 생성
	$skinPath = APPPATH."../data/skin/";
	$tplFilePath = $skinPath.$skin."/".$tpl_path;
	if(!file_exists($tplFilePath)){
		$CI->load->helper('file');
		write_file($tplFilePath, null);
		@chmod($tplFilePath,0777);
	}

	$tmpTime++;
}

// 설정초기화
function layout_config_delete($skin){
	$CI =& get_instance();
	$query = "DELETE FROM `fm_config_layout` WHERE `skin`=?";
	$query = $CI->db->query($query,array($type));
}

// 파일경로 목록 반환
// directory_map_list(directory_map($skin_path,false,false));
function directory_map_list($array=array(),$path=''){
	$result = array();
	if(is_array($array)){
		foreach($array as $k=>$v){
			if(is_array($v)){
				$childPath = $path.'/'.$k;
				$result[] = $childPath;
			}else{
				$childPath = $path;
			}
			$result = array_merge($result,directory_map_list($v,$childPath));
		}
		return $result;
	}else{
		return array($path.'/'.$array);
	}
}

// 스킨디렉토리의 config 가져오기,저장하기
function skin_configuration($skin, $set_except = array()){
	$CI =& get_instance();
	$skinPath = APPPATH."../data/skin/";
	$configurationPath = $skinPath.$skin."/configuration/skin.ini";
	if	($CI->gl_skin_configuration[$skin]) {
		return $CI->gl_skin_configuration[$skin];
	}else{
		if	(file_exists($configurationPath)) {
			$configuration							= parse_ini_file($configurationPath);
			$configuration['skin']					= $skin;
			$configuration['regdate']				= date('Y-m-d H:i:s',filemtime($configurationPath));

			$design_layout_config					= layout_config_load($skin,'design');
			$col_except								= array('tpl_folder', 'tpl_path', 'tpl_desc');
			foreach($design_layout_config['design'] as $key => $val){
				if	(!empty($val) && !in_array($key,$col_except))
					$configuration[$key]			= $val;
			}

			$configuration							= set_skin_configuration($configuration, $set_except);

			$CI->gl_skin_configuration[$skin]		= $configuration;

			return $configuration;
		} else return array();
	}
}

//configuration 기본값 세팅 2017-10-12 jhr
function set_skin_configuration($configuration, $set_except = array()){
	$var_default = array(	'brand_type'						=> 'y_single',
							'brand_navigation_type'				=> 'single',
							'brand_navigation_count_w'			=> '4|4|4|4',
							'category_type'						=> 'y_single',
							'category_navigation_type'			=> 'single',
							'category_navigation_count_w'		=> '4|4|4|4',
							'category_navigation_brand_count_w'	=> '6',
							'location_type'						=> 'y_single',
							'location_navigation_type'			=> 'single',
							'location_navigation_count_w'		=> '4|4|4|4',
							'topbar'							=> 'topBar|1|5|1|1');

	foreach($var_default as $key => $val){
		if	(empty($configuration[$key]) && !in_array($key,$set_except))
			$configuration[$key]			= $val;
	}

	if	(!isset($configuration['platform'])) {
		$configuration['platform']			= 'pc';
		if	(preg_match('/(mobile|storemobile)_/', $configuration['originalSkin']))
			$configuration['platform']		= 'mobile';
	}

	if	(!isset($configuration['mim_skin'])) {
		$configuration['mim_skin']			= '0';
		if	(in_array(SERVICE_CODE,array('P_ADVA', 'P_ADSC', 'P_AREN', 'P_ARSC')) || $configuration['skin_version'] == 'multi')
			$configuration['mim_skin']		= '1';
	}

	if	(!isset($configuration['language'])) {
		switch(substr($configuration['originalSkin'],-2,2)){
			case 'cn':
				$configuration['language']	= 'CN';
				break;
			case 'en':
				$configuration['language']	= 'EN';
				break;
			case 'jp':
				$configuration['language']	= 'JP';
				break;
			case 'gl':
			default:
				$configuration['language']	= 'KR';
		}
	}

	return $configuration;
}

function skin_configuration_save($skin,$key,$value){
	$result			= false;
	$db_save_list	= array('category_type', 'category_navigation_type', 'category_navigation_count_w',											'category_navigation_brand_count_w',
							'brand_type', 'brand_navigation_type', 'brand_navigation_count_w', 'brand_navigation_category_count_w',
							'location_type', 'location_navigation_type', 'location_navigation_count_w', 'location_navigation_category_count_w',
							'themecolor', 'iconcolor', 'skintheme', 'topbar');

	//카테고리, 브랜드, 지역, 모바일 퀵은 db로 저장한다 jhr 2017-10-11
	if	(in_array($key, $db_save_list)) {
		$rowConfigData			= layout_config_load($skin,'design');
		$rowSaveData			= $rowConfigData['design'];
		$rowSaveData['tpl_desc']= '디자인 공용';
		$rowSaveData[$key]		= $value;
		layout_config_save($skin,'design',$rowSaveData);
		$result		= true;
	}else{
		$skinPath	= APPPATH."../data/skin/";
		$configurationPath = $skinPath.$skin."/configuration/skin.ini";

		if	(file_exists($configurationPath)) {
			$skin_configuration = parse_ini_file($configurationPath);

			$skin_configuration['skin'] = $skin;
			$skin_configuration['regdate'] = date('Y-m-d H:i:s',filemtime($configurationPath));

			if	($key && $value) $skin_configuration[$key] = $value;

			//PC,모바일 여부 및 입접형 스킨 여부
			if	(!isset($skin_configuration['platform']) || !isset($skin_configuration['mim_skin']) || !isset($skin_configuration['language'])) {
				$skin_configuration['platform']			= 'pc';
				if	(preg_match('/(mobile|storemobile)_/', $skin_configuration['originalSkin'])) {
					$skin_configuration['platform']		= 'mobile';
				}
				$skin_configuration['mim_skin']			= '0';
				if	(in_array(SERVICE_CODE,array('P_ADVA', 'P_ADSC', 'P_AREN', 'P_ARSC')) || $skin_configuration['skin_version'] == 'multi') {
					$skin_configuration['mim_skin']		= '1';
				}

				switch(substr($skin_configuration['originalSkin'],-2,2)){
					case 'cn':
						$skin_configuration['language']	= 'CN';
						break;
					case 'en':
						$skin_configuration['language']	= 'EN';
						break;
					case 'jp':
						$skin_configuration['language']	= 'JP';
						break;
					case 'gl':
					default:
						$skin_configuration['language']	= 'KR';
				}
			}

			$result = set_ini_file($configurationPath,array('information'=>$skin_configuration),true);
		}
	}

	return $result;
}

/* 스킨파일 자동 백업 */
function backup_skin_file($skin,$tpl_path){

	$CI =& get_instance();

	$CI->load->helper('directory');
	$CI->load->helper('file');

	$tpl_realpath = "data/skin/".$skin."/".$tpl_path;
	$tpl_fileName = basename($tpl_realpath);

	$skinBackupPath = "data/skin_backup/".$skin."/".$tpl_path.date('.YmdHis');
	$skinBackupFileName = basename($skinBackupPath);
	$skinBackupDir = dirname($skinBackupPath);

	/* 백업파일생성 */
	make_dir($skinBackupPath,ROOTPATH);
	$result = copy(ROOTPATH.$tpl_realpath,ROOTPATH.$skinBackupPath);

	/* 백업파일 개수 초과 삭제 */
	$tpl_fileNameForReg = str_replace('.','\.',$tpl_fileName);
	$backupMax = 5;
	$backupCount = 0;
	$map = directory_map(ROOTPATH.$skinBackupDir,true);
	rsort($map);
	foreach($map as $k=>$v){
		if(is_file(ROOTPATH.$skinBackupDir.'/'.$v) && preg_match("/{$tpl_fileNameForReg}\.[0-9]{14}/",$v)){
			$backupCount++;
			if($backupCount>$backupMax){
				@unlink(ROOTPATH.$skinBackupDir.'/'.$v);
			}
		}
	}

	return $result ? true : false;
}

/* 파일 자동 백업 */
function backup_file($tpl_path){

	$CI =& get_instance();

	$CI->load->helper('directory');
	$CI->load->helper('file');

	$tpl_realpath = $tpl_path;
	$tpl_fileName = basename($tpl_realpath);

	$backupPath = "data/file_backup/".$tpl_path.date('.YmdHis');
	$backupDir = dirname($backupPath);

	/* 백업파일생성 */
	make_dir($backupPath,ROOTPATH);
	$result = copy(ROOTPATH.$tpl_realpath,ROOTPATH.$backupPath);

	/* 백업파일 개수 초과 삭제 */
	$tpl_fileNameForReg = str_replace('.','\.',$tpl_fileName);
	$backupMax = 5;
	$backupCount = 0;
	$map = directory_map(ROOTPATH.$backupDir,true);
	rsort($map);
	foreach($map as $k=>$v){
		if(is_file(ROOTPATH.$backupDir.'/'.$v) && preg_match("/{$tpl_fileNameForReg}\.[0-9]{14}/",$v)){
			$backupCount++;
			if($backupCount>$backupMax){
				@unlink(ROOTPATH.$backupDir.'/'.$v);
			}
		}
	}

	return $result ? true : false;
}

/*
	상품디스플레이 버젼체크
	2차원 배열
	단일 객체 disabled 일 경우 key, value에 해당 class 명 넣어주세요
	특정 select box는 key값에 class명 value에는 1개 disabled시 string 으로 value 값 넣고
	selectbox에서 2개 이상 disabled 시킬 시 배열로 value 값 넣어주세요
*/
function check_display_version($platform, $styles){
	$CI =& get_instance();
	$working_skin	= $CI->designWorkingSkin;
	$mobile			= '';
	if	($platform == 'mobile' || $CI->mobileMode) {
		$working_skin	= $CI->workingMobileSkin;
		$mobile			= 'mobile_';
	}
	$working_skin_path = ROOTPATH."data/skin/".$working_skin;

	$version['20170811'] = array(
		'img_opt_lattice_a'			=>	'img_opt_lattice_a',
		'img_padding_lattice_a'		=>	'img_padding_lattice_a',
		'displayImageIconPopupLimit'=>	'displayImageIconPopupLimit',
		'use_review_option_like'	=>	'use_review_option_like',
		'image_border_type'			=>	'all',
		'info_item_kind'			=>	array('shipping','pageview'),
		'insert_paging_2'			=>	'insert_paging_2',
		'insert_paging_3'			=>	'insert_paging_3',
		'use_image_zoom'			=>	'use_image_zoom',
		'use_image_3d'				=>	'use_image_3d '
	);

	foreach($styles as $key => $val){
		$tpl_path = $working_skin_path.'/_modules/display/goods_display_'.$mobile.$key.'.html';
		$version_bak = $version;
		if	(file_exists($tpl_path)) {
			$line = file($tpl_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
			$get_ver = substr($line[0], strpos($line[0], '[')+1, 8);
			foreach($version_bak as $k => $v){
				if	($k <= $get_ver) unset($version_bak[$k]);
			}
			if	(sizeOf($version_bak) > 0)	$styles[$key]['limit_func'] = base64_encode(json_encode($version_bak));
		}
	}

	return $styles;
}

// END
/* End of file design_helper.php */
/* Location: ./app/helpers/design_helper.php */