<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class excel_spout extends admin_base {

	public $aCategory = array(
			1 => "상품",
			2 => "주문",
			3 => "회원"
		);

	public $aState = array(
			0 => "대기중",
			1 => "진행중",
			2 => "완료"
		);

	public function excel_download(){
		$this->admin_menu();
		$this->tempate_modules();

		$whereStr = "WHERE category IN ('".join("','",array_keys($this->aCategory))."') AND ((com_date > NOW() - INTERVAL 1 WEEK AND state = 2) OR state IN (0, 1))";

		//1. 페이징 
		if(empty($_GET['perpage'])){
			$perpage = 10;
		} else {
			$perpage = $_GET['perpage'];
		}
		$this->template->assign('perpage', $perpage);

		if(empty($_GET['page'])){
			$page = 0;
		} else {
			$page = $_GET['page'];
		}

		//2. 입점사 
		//--> provider 정보 추출
		$provider_name  = trim($_GET['provider_name']);

		$providerDB		= $this->db->query('SELECT * FROM  fm_provider');
		$provider_list  = $providerDB->result_array();
		
		//--> 키 인덱스로 재배열
		$providerData = array();
		foreach($provider_list as $provider)
		{
			$providerData[$provider['provider_seq']]['provider_seq'] = $provider['provider_seq'];
			$providerData[$provider['provider_seq']]['provider_id'] = $provider['provider_id'];
			$providerData[$provider['provider_seq']]['provider_name'] = $provider['provider_name'];

			if( !empty($provider_name) && $provider['provider_name'] == $provider_name )
			{ //--> 입점사 검색일 경우의 입점사 정보 저장
				$provider_seq_search = $provider['provider_seq'];
			}
		}
		$this->template->assign('provider', $providerData);

		if( empty($_GET['provider_seq']) ){
			$provider_seq = 0;
			//--> 입점사 검색일 경우 이름 검색 된 키값으로 셋팅
			if( !empty($provider_name) )
			{
				if( !empty($provider_seq_search) ){
					$provider_seq = $provider_seq_search;
					$whereStr .= " AND provider_seq = {$provider_seq}";
				} else { //--> 검색 했는대 입점사가 없어 검색 결과 0 처리
					$whereStr .= " AND provider_seq = NULL";
				}
			}
		} else {
			$provider_seq = $_GET['provider_seq'];
			$whereStr .= " AND provider_seq = {$provider_seq}";
		}
		$this->template->assign('provider_seq', $provider_seq);
	
		//3. 구분 
		if( empty($_GET['category']) )
		{
			$category = 0;
		} else {
			$category = $_GET['category'];
		}
		
		if($category > 0)
		{
			$whereStr .= " AND category = {$category}";
		}
		$this->template->assign('category', $category);

		//4. 카테고리 별 쿼리
		$excel_type_list = array(
				'search'		=> '검색 다운로드',
				'select'		=> '선택 다운로드',
				'search_order'	=> '주문별 검색',
				'search_item'	=> '아이템별 검색'
			);

		$excelFormDB = $this->db->query("SELECT * FROM fm_exceldownload WHERE gb = 'ORDER' AND provider_seq = 1");
		$res = $excelFormDB->result_array();

		foreach($res as $k => $v){ //--> 키 인덱스로 재배열
			$excel_type_list[$v['seq']] = $v['name'];
		}

		//5. 엑셀 다운로드 전체 갯수
		$excelDB	 = $this->db->query("SELECT COUNT(id) as cnt FROM fm_queue {$whereStr}");

		$excel_count = $excelDB->result_array();
		$excel_total = $excel_count[0]['cnt'];
		$this->template->assign('excel_total', $excel_total);

		//6. 엑셀 다운로드 목록
		$excelDB = $this->db->query("SELECT 
					*
				FROM  
					fm_queue 
				{$whereStr}
				ORDER BY id desc
				LIMIT {$page}, {$perpage}");

		$excel_list	= $excelDB->result_array();
		
		//7. 정보 매칭
		$no = $excel_total - ( ($page/$perpage) * $perpage );
		foreach($excel_list as $excelK => $excelV)
		{
			$excel_list[$excelK]['no']			= $no;
			$excel_list[$excelK]['category']	= $this->aCategory[$excelV['category']];
			$excel_list[$excelK]['state']		= $this->aState[$excelV['state']];
			$excel_list[$excelK]['provider_name'] = $providerData[$excelV['provider_seq']]['provider_name'];
			$excel_list[$excelK]['excel_type']	= $excel_type_list[$excelV['excel_type']];

			$no--;
		}

		$sc = array();
		$sc['perpage']		= $perpage;
		$sc['provider_seq']	= $provider_seq;

		$this->template->assign('loop', $excel_list);
		$paginlay =  pagingtag( $excel_total, $perpage, "/admin/excel/excel_download?category=".$category, "&".http_build_query($sc) );
		if( empty($paginlay) )
		{
			$paginlay = '<p><a class="on red">1</a><p>';
		}
		$this->template->assign('pagin',$paginlay);
		$this->template->define(array('tpl'=>'default/excel/excel_download.html'));
		$this->template->print_("tpl");
	}

	public function file_download(){
		$id			= $_GET['id'];
		$url		= $_GET['url'];
		$type		= $_GET['type'];
		$category	= $_GET['category'];
		$file_path	= ROOTPATH . "excel_download/" . $category;

		if( empty($type) && !empty($url) ){
			$reail_filename = end(explode("/", $url));
			$url = $file_path.$url;

			header('Content-Type: application/x-octetstream');
			header('Content-Length: '.filesize($url));
			header('Content-Disposition: attachment; filename='.$reail_filename);
			header('Content-Transfer-Encoding: binary');

			$fp = fopen($url, "r");
			fpassthru($fp);
			fclose($fp);
		} else if($type == 'list') {
			//다운로드 가능 기간 체크
			$excelDB = $this->db->query("SELECT 
						file_name, 
						expired_date
					FROM  
						fm_queue 
					WHERE id = '{$id}'");
			$excel	 = $excelDB->result_array();
			if($excel[0]['expired_date'] >= date('Y-m-d H:i:s')){
				if( file_exists($file_path."/".$excel[0]['file_name']) ){
					echo $category."/".$excel[0]['file_name'];
				} else {
					echo "[Error] No File.";
					exit;
				}
			} else {
				echo "[Error] Expired File.";
				exit;
			}
		}
	}
}