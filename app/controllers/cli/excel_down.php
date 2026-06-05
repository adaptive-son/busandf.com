<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH.'controllers/base/admin_base'.EXT);
require_once(APPPATH.'/libraries/Spout/Autoloader/autoload.php'); //excel library

use Box\Spout\Reader\ReaderFactory;
use Box\Spout\Writer\WriterFactory;
use Box\Spout\Common\Type;

class excel_down extends admin_base {

	private $pid;
	private $queueID;
	private $limittotalnum;
	private $params;
	private $fileExe;
	private $writer;
	private $nameDomain;
	private $downPath;
	private $regDate;
	private $logPath;
	private $logFile;
	public $aCategory = array(
		1 => "goods",
		2 => "order",
		3 => "member"
	);

    function __construct(){
        parent::__construct();
		$this->db->db_debug = false;

		//파라미터 셋팅
		$this->pid				= getmypid();
		//$this->queueID			= $_POST['queueID'];
		//$this->limittotalnum	= empty($_POST['limitCount']) ? 10000 : $_POST['limitCount'];
		
		$arrSystem			= ($this->config_system) ? $this->config_system : config_load('system');
		$arr_sub_domain		= explode(".",$arrSystem['subDomain']);
		$this->nameDomain	= sprintf("%s","{$arr_sub_domain['0']}"); //기본 도메인 셋팅

		//category  1:goods, 2:order, 3:member
		//state 0:대기, 1:작업중, 2:완료
		$category	 = end(explode("_", $this->uri->segment(3)));
		$categoryKey = array_search($category, $this->aCategory);

		//로그 남기기용 헬퍼
		$this->load->helper('file');
		$this->regDate = date("Ymd");
		$this->logPath = ROOTPATH."excel_download/log/".$this->regDate."/";
		$this->logFile = "log_".$this->nameDomain."_".$category.".txt";

		if(!is_dir($this->logPath)){
			mkdir($this->logPath);
			chmod($this->logPath, 0777);
			chown($this->logPath, "nobody");
			chgrp($this->logPath, "nobody");
		}

		//진행중 있으면 안함
		$query	 = "SELECT id FROM fm_queue WHERE category = {$categoryKey} AND state = 1";
		$queryDB = $this->db->query($query);
		$res	 = $queryDB->result_array();
		if(!empty($res)){
			write_file($this->logPath . $this->logFile, "[0][".date("Y-m-d H:i:s")."] ".$res[0]['id']." is Processing!\n", 'a');
			exit;
		}
		
		//대기큐 찾기
		$query	 = "SELECT id, context, limit_count FROM fm_queue WHERE category = {$categoryKey} AND state = 0 LIMIT 1";
		$queryDB = $this->db->query($query);
		$res	 = $queryDB->result_array();
		if(empty($res)){
			write_file($this->logPath . $this->logFile, "[0][".date("Y-m-d H:i:s")."] No Datas!\n", 'a');
			exit;
		}

		ini_set("memory_limit",-1);
		set_time_limit(0);

		$this->queueID		 = $res[0]['id'];
		$this->limittotalnum = $res[0]['limit_count'] <= 0 ? 10000 : $res[0]['limit_count'];
		$this->params		 = unserialize($res[0]['context']);
		$this->db->where('id', $this->queueID);
		$this->db->update('fm_queue', array('state' => 1, 'pid' => $this->pid)); //상태 진행중으로 업데이트
		//$this->db->update('fm_queue', array('state' => 0, 'pid' => $this->pid)); //상태 진행중으로 업데이트 테스트

		$this->fileExe	= 'csv';
		$this->writer	= WriterFactory::create(Type::CSV); // for XLSX files

		write_file($this->logPath . $this->logFile, "[".$this->queueID."][".date("Y-m-d H:i:s")."] ----------Start!\n", 'a');
    }
    
	function doZipFile($zipfile, $zippath, $fileList){
		$this->load->library('pclzip',array('p_zipname' => $zippath));

		//파일 체크
		foreach($fileList as $v){
			$filepath	= $this->downPath . $v;
			if	(file_exists($filepath) && is_file($filepath)){
				$downFileList[]	= $filepath;
			}
		}

		$pclZip = $this->pclzip->create($downFileList,
							PCLZIP_OPT_REMOVE_PATH, 
							$this->downPath);

		// 파일 삭제
		foreach($fileList as $v){
			$filepath	= $this->downPath . $v;
			if	(file_exists($filepath) && is_file($filepath)){
				@unlink($filepath);
			}
		}

		if($pclZip === 0){
			write_file($this->logPath . $this->logFile, "[".$this->queueID."][".date("Y-m-d H:i:s")."] Fail Zipping Files!\n", 'a');
			exit;
		}

		write_file($this->logPath . $this->logFile, "[".$this->queueID."][".date("Y-m-d H:i:s")."] Success Zipping Files!\n", 'a');

		$this->db->where('id', $this->queueID);
		$com_date		= date('Y-m-d H:i:s');
		$expired_date	= date('Y-m-d H:i:s', strtotime('+7 days', strtotime($com_date)));
		$this->db->update('fm_queue', array(
				'state'			=> 2, 
				'file_name'		=> $this->regDate."/".$zipfile, 
				'com_date'		=> $com_date,
				'expired_date'	=> $expired_date
			)
		);

		write_file($this->logPath . $this->logFile, "[".$this->queueID."][".date("Y-m-d H:i:s")."] ----------Done!\n", 'a');
		exit;
	}

    function create_order(){
		$this->downPath = ROOTPATH . 'excel_download/order/' . $this->regDate . "/";
		if(!is_dir($this->downPath)){
			mkdir($this->downPath);
			chmod($this->downPath,0777);
			chown($this->downPath, "nobody");
			chgrp($this->downPath, "nobody");
		}

		$params = $this->params;

		$this->load->model('openmarketmodel');
		$this->load->model('excelmodel');
		$this->load->model('ordermodel');
		$this->load->model('order2exportmodel');
		$this->load->library('itemexcelfilter');

		$this->order2exportmodel->courier_for_provider[1] = $this->providershipping->get_provider_courier(1);

		$provider_data	  = $this->order2exportmodel->provider_data;
		$linkage_malldata = $this->openmarketmodel->get_linkage_support_mall('shoplinker');
		if($linkage_malldata){
			foreach($linkage_malldata as $key => $malldata){
				$linkage_mallnames[$malldata['mall_code']] = $malldata['mall_name'];
			}
		}

		//cell info
		$this->excelmodel->setting_type	= $params['type']; 
		$this->excelmodel->get_exceldownload($params['form_seq']); 
		$this->excelmodel->set_cell();
		$columnInfo = $this->excelmodel->data_exceldownload;

		$libraryName = strtolower($columnInfo['criteria']).'excelfilter';
		$this->load->library($libraryName);
		$this->{$libraryName}->data_linkage		= $linkage_mallnames;
		$this->{$libraryName}->data_paymethod	= code_load('orderexcel_pay_method');
		$this->{$libraryName}->data_tax			= code_load('orderexcel_tax');
		$this->{$libraryName}->data_step		= config_load('step');
		$this->{$libraryName}->data_provider	= $params['provider_data']; 

		$columnNames = array();
		$fields		 = array();
		foreach($columnInfo['item'] as $item){
			$title = $item;
			$field = array();
			foreach($this->excelmodel->all_cells as $code => $data){
				if($item == $data[1]){
					$title = $data[0];
					$field = $data;
				}
			}
			$columnNames[]	= $title;
			$fields[]		= $field;
		}



		$funcName = "create_order_".strtolower($columnInfo['criteria']);
		$this->{$funcName}($params, $columnNames, $fields);
	}


	function create_order_order($params, $columnNames, $fields){
		$totalCount = $params['searchcount'];
		$loopCount	= ceil($totalCount / $this->limittotalnum);
		$fileList	= array();

		unset($params['query_type']);
		$params['excel_spout'] = true;

//$loopCount = 1;
		for($i=0; $i<$loopCount; $i++) {
			$this->fileExe = 'xlsx';
			$this->writer = WriterFactory::create(Type::XLSX); // for XLSX files

			$filename	= $this->nameDomain."_order_list_".date('YmdHis')."_".str_pad( $i, 4, "0", STR_PAD_LEFT ).".".$this->fileExe;
			$filepath	= $this->downPath . $filename;
			$fileList[]	= $filename;

			$this->writer->openToFile($filepath);
			$this->writer->addRow($columnNames);

			$orders	= array();
			if($params['list'] == 'search'){
				$res = array();
				unset($params['order_seq']);
				$params['limit_e']	= $this->limittotalnum;
				$params['limit_s']	= $i * $this->limittotalnum;

				unset($this->db->queries);
				unset($this->db->query_times);

				$res = $this->ordermodel->get_order_catalog_query_spout($params);
				foreach($res as $v){
					$orders[] = $v['order_seq'];
				}
			} else {
				$orders = array_slice($params['list'], ($i * $this->limittotalnum), $this->limittotalnum);
			}
			
			foreach($orders as $order_seq){
				$res = array();
				$params['order_seq'] = $order_seq; 
				$res = $this->order2exportmodel->get_excel($params);
				$this->orderexcelfilter->data_order = $res;

				$outputs = array();
				foreach($fields as $j => $data_field){
					if( !$data_field[2] ){
						if($data_field[1]){
							$outputs[$data_field[1]] = $res['order'][$data_field[1]];
						}else{
							$outputs[$j] = "";
						}
					}else{
						$data_filter = $this->orderexcelfilter->{$data_field[1]}();
						if( is_array($data_filter) ){
							$outputs[$data_field[1]] = strip_tags(implode("&#10;", $data_filter));
						} else { 
							$outputs[$data_field[1]] = $data_filter;
						}

						$outputs[$data_field[1]] = html_entity_decode($outputs[$data_field[1]], ENT_QUOTES, 'utf-8');
					}
				}
				$this->writer->addRow($outputs);
				unset($res, $outputs);
			}

			$this->writer->close();
			
			write_file($this->logPath . $this->logFile, "[".$this->queueID."][".date("Y-m-d H:i:s")."] ".(($i+1)*$this->limittotalnum)." done...\n", 'a');
		}
		//$this->writer->close();
		unset($orders);

		$this->load->helper('download');
		$zipfile = $this->nameDomain.'_order_list_' . date('YmdHis') . '.zip';
		$zippath = $this->downPath . $zipfile;

		$this->doZipFile($zipfile, $zippath, $fileList);
	}

	function create_order_item($params, $columnNames, $fields){
		$totalCount = $params['searchcount'];
		$loopCount	= ceil($totalCount / $this->limittotalnum);
		$fileList	= array();
		$fileCount	= 0;

		unset($params['query_type']);
		$params['excel_spout'] = true;

//$fileCount = 1;
		$order_count = 0;
		for($i=0; $i<$loopCount; $i++) {
			$orderData	= array();
			$orders		= array();
			if($params['list'] == 'search'){
				$res = array();
				unset($params['order_seq']);
				$params['limit_e']	= $this->limittotalnum;
				$params['limit_s']	= $i * $this->limittotalnum;

				unset($this->db->queries);
				unset($this->db->query_times);

				$res = $this->ordermodel->get_order_catalog_query_spout($params);
				foreach($res as $v){
					$orders[] = $v['order_seq'];
				}
			} else {
				$orders = array_slice($params['list'], ($i * $this->limittotalnum), $this->limittotalnum);
			}

			//start order
			$j = 0;
			foreach($orders as $order_seq) {
				$data_order = array();
				$params['order_seq'] = $order_seq;
				$data_order = $this->order2exportmodel->get_excel($params); //데이터 필터

				$params_order	= array();
				$params_order['data_order']  = $data_order['order'];
				$params_order['data_member'] = $data_order['member'];
				foreach($data_order['ordershipping'] as $data_shipping){
					$params_order['data_shipping']	= $data_shipping;
					$outputs = array();
					foreach($fields as $data_field){
						$item_count	= $order_count;
						foreach($data_shipping['options'] as $data_option){
							unset($params_order['data_package']);
							$params_order['data_option'] = $data_option;
							if( !$data_field[2] ){
								if($data_field[1]){
									$outputs[$item_count][$data_field[1]]	= $data_order['order'][$data_field[1]];
								}else{
									$outputs[$item_count][$j] = "";
									$j++;
								}
							}else{
								$outputs[$item_count][$data_field[1]]	= $this->itemexcelfilter->{$data_field[1]}($params_order);
							}
							$item_count++;

							foreach($data_option['packages'] as $data_package){
								$params_order['data_package'] = $data_package;
								if( !$data_field[2] ){
									if($data_field[1]){
										$outputs[$item_count][$data_field[1]]	= $data_order['order'][$data_field[1]];
									}else{
										$outputs[$item_count][$j] = "";
										$j++;
									}
								}else{
									$outputs[$item_count][$data_field[1]]	= $this->itemexcelfilter->{$data_field[1]}($params_order);
								}
								$item_count++;
							}
							foreach($data_option['suboptions'] as $data_suboption){
								unset($params_order['data_package']);
								$params_order['data_option'] = $data_suboption;
								if( !$data_field[2] ){
									if($data_field[1]){
										$outputs[$item_count][$data_field[1]]	= $data_order['order'][$data_field[1]];
									}else{
										$outputs[$item_count][$j] = "";
										$j++;
									}
								}else{
									$outputs[$item_count][$data_field[1]]	= $this->itemexcelfilter->{$data_field[1]}($params_order);
								}
								$item_count++;
								foreach($data_suboption['packages'] as $data_package){
									$params_order['data_package'] = $data_package;
									if( !$data_field[2] ){
										if($data_field[1]){
											$outputs[$item_count][$data_field[1]]	= $data_order['order'][$data_field[1]];
										}else{
											$outputs[$item_count][$j] = "";
											$j++;
										}
									}else{
										$outputs[$item_count][$data_field[1]] = $this->itemexcelfilter->{$data_field[1]}($params_order);
									}
									$item_count++;
								}
							} // end suboption
						} // end option

					} // end fields
					for($k=$order_count; $k<$item_count; $k++){
						if($k%$this->limittotalnum == 0){
							if($k > 0){
								$this->writer->close();
							}
							
							$this->fileExe = 'xlsx';
							$filename	= $this->nameDomain."_order_list_".date('YmdHis')."_".str_pad( $fileCount, 4, "0", STR_PAD_LEFT ).".".$this->fileExe;
							$filepath	= $this->downPath . $filename;
							$fileList[]	= $filename;
							
							$this->writer  = WriterFactory::create(Type::XLSX); // for XLSX files
							$this->writer->openToFile($filepath);
							$this->writer->addRow($columnNames);

							$fileCount++;
						}
						$this->writer->addRow($outputs[$k]);
					}
					$order_count = $item_count;
				} // end shipping
			} // end order
		}
		$this->writer->close();
		unset($orders);

		$this->load->helper('download');
		$zipfile = $this->nameDomain.'_order_list_' . date('YmdHis') . '.zip';
		$zippath = $this->downPath . $zipfile;

		$this->doZipFile($zipfile, $zippath, $fileList);

	}

	function create_goods(){
		$this->load->model('goodsmodel');
		$this->load->model('goodsexcel');

		$this->goodsexcel->set_cell_list(); //cellinfo 셋팅
		$this->goodsexcel->set_multiRow_cell();

		$this->downPath = ROOTPATH . 'excel_download/goods/' . $this->regDate . "/";
		if(!is_dir($this->downPath)){
			mkdir($this->downPath);
			chmod($this->downPath,0777);
			chown($this->downPath, "nobody");
			chgrp($this->downPath, "nobody");
		}

		$params = $this->params;

		// 다운로드 양식 데이터 추출 ( 추후 양식을 여러개 제공 시 seq 검색을 추가해야 한다. )
		$sc['gb']			= 'GOODS';
		$sc['provider_seq']	= 1;
		if	($this->m_sGoodsKind == 'C')	$sc['gb']			= 'COUPON';
		if	($this->m_nProviderSeq > 1)		$sc['provider_seq']	= $this->m_nProviderSeq;
		$forms		= $this->goodsexcel->get_excel_form_data($sc);
		$excelForm	= $forms[0];
		if	(!$excelForm['form_seq'] || count($excelForm['item_arr']) < 1){
			echo '다운로드 양식 정보가 없습니다.<br/>다운로드 항목설정에서 양식을 생성해 주세요.';
			exit;
		}

		$cellNames	 = array();
		$columnNames = array();
		foreach($excelForm['item_arr'] as $k => $v){
			if	( isset($this->goodsexcel->m_aCellList[$v]) ) {
				$columnNames[]	= $this->goodsexcel->m_aCellList[$v];	
			}
			if($this->goodsexcel->m_aTableInfo[$v] == 'fm_goods'){
				$cellNames[]	= "C.".$this->goodsexcel->m_aFieldInfo[$v];
			}
		}

		$totalCount = $params['searchcount'];
		$loopCount	= ceil($totalCount / $this->limittotalnum);
		$fileList	= array();

		// 상품 기본 정보 추출
		//$limitStart = $i * $this->limittotalnum;
		$params['excel_spout']	= true;
		$params['goods_type']	= 'goods';

		for( $c = 1; $c <= 4; $c++){
			if($params['category'.$c]){
				$params['category']	= $params['category'.$c];
			}
		}

		/*
		if($params['orderby'] == 'desc_goods_seq') $params['orderby']	= 'goods_seq';
		$orderbyTmp = explode("_",$params['orderby']);
		if(in_array($orderbyTmp[0],array("asc","desc"))){
			foreach($orderbyTmp as $orderK=>$orderV) if($orderK > 0) $orderbyTmp2[] = $orderV;
			$params['orderby']	= implode("_",$orderbyTmp2);
			$params['sort']		= $orderbyTmp[0];
		} else {
			$params['orderby'];
		}
		*/

//$loopCount = 1;
		for($i=0; $i<$loopCount; $i++) {
			$this->fileExe = 'csv';
			$this->writer = WriterFactory::create(Type::CSV); // for XLSX files

			$filename	= $this->nameDomain."_goods_list_".date('YmdHis')."_".str_pad( $i, 4, "0", STR_PAD_LEFT ).".".$this->fileExe;
			$filepath	= $this->downPath . $filename;
			$fileList[] = $filename;

			$this->writer->openToFile($filepath);
			$this->writer->addRow($columnNames);

			$params['page']		= $i * $params['perpage'];
			//$params['perpage']	= 1;

			$sql = $this->goodsmodel->admin_goods_list($params);
			$queryDB = mysqli_query($this->db->conn_id, "SELECT ".implode(",", $cellNames).",
						CASE WHEN C.goods_status = 'unsold' THEN '판매중지'
						WHEN C.goods_status = 'purchasing' THEN '재고확보중'
						WHEN C.goods_status = 'runout' THEN '품절'
						ELSE '정상' END AS goods_status_text
					,D.consumer_price,D.price
			FROM (SELECT * ".$sql." LIMIT {$params['page']}, {$params['perpage']}) as C
			LEFT JOIN fm_goods_option as D ON C.goods_seq=D.goods_seq AND D.default_option='y'");

			while($goods = mysqli_fetch_array($queryDB)) {
				unset($this->db->queries);
				unset($this->db->query_times);

				$goodsRow = array();
				if($this->goodsexcel->m_sServiceType == 'A'){
					$goods['provider_seq'] = $goods['provider_seq'];
				}
				$this->goodsexcel->m_sReservePolicy = $goods['reserve_policy'];
				if($goods){
					foreach($goods as $fld => $val){
						if($fld != 'provider_status'){
							$this->goodsexcel->get_download_goods_change_val($fld, $goods);
						}
					}
				}

				// 승인여부 처리는 마지막에 한다.
				if($goods['provider_status']){
					$this->goodsexcel->get_download_goods_change_val('provider_status', $goods);
				}
				
				$addGoodsData = $this->goodsexcel->get_excel_add_goods($goods['goods_seq'], $excelForm['item_arr']);
				if($addGoodsData) {	
					$goods = array_merge($goods, $addGoodsData);
					unset($addGoodsData);
				}

				foreach($excelForm['item_arr'] as $x => $cellCode){
					if	( !isset($this->goodsexcel->m_aFieldInfo[$cellCode]) ) {
						continue;
					}

					$goodsRow[] = html_entity_decode($goods[$this->goodsexcel->m_aFieldInfo[$cellCode]], ENT_QUOTES, 'utf-8');
				}
				$this->writer->addRow($goodsRow);
				unset($goods, $result, $goodsRow);
			}

			$this->writer->close();
		} //파일 쓰기 종료


		$this->load->helper('download');
		$zipfile = $this->nameDomain.'_goods_list_' . date('YmdHis') . '.zip';
		$zippath = $this->downPath . $zipfile;

		$this->doZipFile($zipfile, $zippath, $fileList);
	}

	
    function create_member(){
		$this->downPath = ROOTPATH . "excel_download/member/" . $this->regDate . "/";

		if(!is_dir($this->downPath)){
			mkdir($this->downPath);
			chmod($this->downPath,0777);
			chown($this->downPath, "nobody");
			chgrp($this->downPath, "nobody");
		}

		$this->load->model('snsmember');
		$this->load->model('membermodel');
		$this->load->model('excelmembermodel');
		$this->load->model('couponmodel');
		$this->load->model('Goodsreview','Boardmodel');//리뷰건

		$title_items = array();
		$datasDB = $this->db->query('SELECT item FROM  `fm_exceldownload` WHERE  `gb` =  "MEMBER"');
		$datas	 = $datasDB->result_array();
		if (!$datas) {
			echo '항목 설정을 해 주세요.';
			exit;
		}
		$title_items = explode("|",$datas[0]['item']);
		
		//항목 쓰기
		$columnNames = array();
		foreach($title_items as $name){
			if( is_null($this->itemList[$name]) ){
				$columnNames[] = $name;
			} else {
				$columnNames[] = $this->itemList[$name];
			}
		}

		$params = $this->params;

		if($params['header_search_keyword']) $params['keyword'] = $params['header_search_keyword'];

		if ($params['keyword']=="이름, 아이디, 이메일, 전화번호, 핸드폰(뒷자리4), 주소, 닉네임") {
			unset($params['keyword']);
		}

		$sc = $params;

		// 판매환경
		if( $params['sitetype'] ){
			$sc['sitetype'] = implode('\',\'',$params['sitetype']);
		}

		// 가입방법
		if( $params['snsrute'] ) {
			foreach($params['snsrute'] as $key=>$val){$sc[$val] = 1;}
		}

		//등급 & 방문경로 매핑
		$groupDB	= $this->db->query("SELECT group_seq, group_name FROM fm_member_group");
		$groupArr	= $groupDB->result_array();
		$groupInfo	= array();
		foreach($groupArr as $k => $v){
			$groupInfo[$v['group_seq']] = $v['group_name'];
		}

		$refereDB	= $this->db->query("SELECT referer_group_name, referer_group_url FROM fm_referer_group");
		$refereArr	= $refereDB->result_array();
		$refereInfo = array();
		foreach($refereArr as $k => $v){
			$refereInfo[$v['referer_group_url']] = $v['referer_group_name'];
		}

		//기업회원 정보
		$busDB = $this->db->query("SELECT * FROM fm_member_business");
		foreach($busDB->result_array() as $v){
			$busInfo[$v['member_seq']] = $v;
		}
		
		$totalCount = $params['searchcount'];
		//$loopCount	= ceil($totalCount / $this->limittotalnum);

		$fileList	= array();
		$filename	= $this->nameDomain."_member_list_".date('YmdHis').".".$this->fileExe;
		$filepath	= $this->downPath . $filename;
		$fileList[] = $filename;

		$this->writer->openToFile($filepath);
		$this->writer->addRow($columnNames);

//$loopCount = 1;
		$k = 1;
		//for($i=0; $i<$loopCount; $i++) {
			//$sc['page']		= $i * $this->limittotalnum;
			//$sc['perpage']	= $this->limittotalnum;
			$sc['nolimit']			 = 'y';
			$sc['excel_spout_query'] = true;

			$query	 = $this->membermodel->admin_member_list_spout($sc);
			$queryDB = mysqli_query($this->db->conn_id, $query);

			while($v = mysqli_fetch_array($queryDB)){
				unset($this->db->queries);
				unset($this->db->query_times);

				if( !$v['member_seq'] ) continue;
				
				//등급 & 방문경로 매핑 kmj
				$v['group_name']	= $groupInfo[$v['group_seq']];
				$v['referer_name']	= $refereInfo[$v['referer_domain']];
				
				if($v['referer_name'] === NULL){
					if($v['referer_domain'] === NULL){
						$v['referer_name'] = "직접입력";
					} else {
						$v['referer_name'] = "기타";
					}
				}

				//기업회원 매핑
				if($busInfo[$v['member_seq']]){
					$v = array_merge($v, $busInfo[$v['member_seq']]);
				}

				$writeData = array();
				$thisNum = $k++;
				$writeData = $this->excelmembermodel->excel_write_spout($title_items, $v, $thisNum);
				$this->writer->addRow($writeData);
				unset($writeData);
			}
		//} //파일 쓰기 종료

		$this->writer->close();

		$this->load->helper('download');
		$zipfile = $this->nameDomain.'_member_list_' . date('YmdHis') . '.zip';
		$zippath = $this->downPath . $zipfile;

		$this->doZipFile($zipfile, $zippath, $fileList);
    }

}