<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class history extends admin_base {

	public $aCategory = array(
			11 => "마일리지",
			12 => "포인트",
			13 => "쿠폰",
		);

	public $aState = array(
			0 => "대기중",
			1 => "진행중",
			2 => "완료"
		);

	public function payments(){
		$this->admin_menu();
		$this->tempate_modules();
		
		$this->template->assign('category_list', $this->aCategory);

		$whereStr = "WHERE category IN ('".join("','",array_keys($this->aCategory))."')";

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
		/*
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
		*/
	
		//3. 구분 
		if( empty($_GET['category']) ) {
			$category = 0;
		} else {
			$category = $_GET['category'];
		}
		
		if($category > 0) {
			$whereStr .= " AND category = {$category}";
		}
		$this->template->assign('category', $category);

		//4. 카테고리 별 쿼리
		$type_list = array(
			'search'		=> '검색',
			'select'		=> '선택',
			'search_all'	=> '전체회원',
			'search_group'	=> '회원그룹',
			'search_member' => '회원검색',
			'select_member' => '회원선택'
		);

		//5. 갯수
		$dataDB		= $this->db->query("SELECT COUNT(id) as cnt FROM fm_queue {$whereStr}");
		$dataTotal	= $dataDB->result_array();
		$data_total = $dataTotal[0]['cnt'];
		$this->template->assign('data_total', $data_total);

		//6. 목록
		$dataDB = $this->db->query("SELECT 
					*
				FROM  
					fm_queue 
				{$whereStr}
				ORDER BY id desc
				LIMIT {$page}, {$perpage}");

		$data_list	= $dataDB->result_array();
		
		//7. 정보 매칭
		$no = $data_total - ( ($page/$perpage) * $perpage );
		foreach($data_list as $k => $v)
		{
			$data_list[$k]['no']		= $no;
			$data_list[$k]['category']	= $this->aCategory[$v['category']];
			$data_list[$k]['state']		= $this->aState[$v['state']];
			$data_list[$k]['count']		= $v['count'];
			$data_list[$k]['type']		= $type_list[$v['excel_type']];
			$tmpArr = explode("|", $v['file_name']);
			$data_list[$k]['memo']		= $tmpArr[0];
			$data_list[$k]['amount']	= $tmpArr[1];

			$no--;
		}

		$sc = array();
		$sc['perpage']		= $perpage;
		$sc['provider_seq']	= $provider_seq;

		$this->template->assign('loop', $data_list);
		$paginlay =  pagingtag( $data_total, $perpage, "/admin/history/payments?category=".$category, "&".http_build_query($sc) );
		if( empty($paginlay) )
		{
			$paginlay = '<p><a class="on red">1</a><p>';
		}
		$this->template->assign('pagin',$paginlay);
		$this->template->define(array('tpl'=>'default/history/payments.html'));
		$this->template->print_("tpl");
	}

}