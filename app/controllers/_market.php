<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/common_base".EXT);
class _market extends common_base {
	
	private $_connectorBasic;
	private $beginDate;
	private	$endDate;

	public $supportMarkets		= array();

	public function __construct(){
		date_default_timezone_set('Asia/Seoul');
		parent::__construct();

		$this->load->library('Connector');
		$connector	= $this->connector::getInstance();

		$dateTimeObj	= new DateTime(date('Y-m-d H:i:s'), new DateTimeZone('ASIA/SEOUL'));
		$dateTime		= $dateTimeObj->format("Y-m-d H:i:s T");

		$this->load->model('connectormodel');
		$this->_connectorBasic	= $this->connector::getInstance();
		$this->supportMarkets	= $this->_connectorBasic->getAllMarkets();
		$this->beginDate		= date('Y-m-d', strtotime('-7 Day'));
		$this->endDate			= date('Y-m-d');
	}

	public function getCronOrders(){
        $this->load->library('batchLib');
        echo chr(10) . __FUNCTION__.' - '.str_replace(APPPATH.'controllers/', '', __FILE__);
        $sLogFile   = 'marketGetCronOrders_'.date('Ym').'.log';        
        $this->batchlib->_cronFileLog($sLogFile, 'Market Order Collect cron Start...');
        try {            
            $marketList		= $this->supportMarkets;
            $orderService	= $this->connector::getInstance('order');
            $url			= "Order/getOrderList/{$this->beginDate}/{$this->endDate}";            
            foreach((array)$marketList as $marketKey => $market) {
                foreach((array)$market['sellerList'] as $sellerId) {
                    $orderService->setMarketInfo($marketKey, $sellerId);

                    if(stripos($marketKey,"API") !== false){
                        $MarketLinkage	= config_load('MarketLinkage');
                        $postVal['request']['shoplinkerId'] = $MarketLinkage['shoplinkerId'];
                    }else{
                        $postVal = array();
                    }

                    $response	= $orderService->callConnector($url, $postVal);

                    $sMsg = "{$market['name']}($sellerId) - ";

                    if ($response['success'] == 'Y') {
                        $return	= $orderService->marketOrderInseart($marketKey, $sellerId, $response['resultData']);
                        $orderService->orderMoveToFmOrder($return);                         
                        $this->batchlib->_cronFileLog($sLogFile, $sMsg . $return['message']);
                    } else {
                        throw new Exception($sMsg . '수집된 주문이 없습니다.');
                    }
                }
            }            
        } catch (Exception $e) {	
            $this->batchlib->_cronFileLog($sLogFile, $e->getMessage());
        }
        $this->batchlib->_cronFileLog($sLogFile, 'Market Order Collect cron end...');
	}

	public function getCronClaim() {
        $this->load->library('batchLib');
        echo chr(10) . __FUNCTION__.' - '.str_replace(APPPATH.'controllers/', '', __FILE__);
        $sLogFile   = 'marketgetCronClaim_'.date('Ym').'.log';
        $this->batchlib->_cronFileLog($sLogFile, 'Market Claim Collect cron Start...');
        try {
            $marketList		= $this->supportMarkets;
            $claimService	= $this->connector::getInstance('claim');
            $url			= "Claim/getClaimList/{$this->beginDate}/{$this->endDate}";

            foreach((array)$marketList as $marketKey => $market) {
                foreach((array)$market['sellerList'] as $sellerId) {
                    $claimService->setMarketInfo($marketKey, $sellerId);

                    if(stripos($marketKey,"API") !== false){
                        $MarketLinkage	= config_load('MarketLinkage');
                        $postVal['request']['shoplinkerId'] = $MarketLinkage['shoplinkerId'];
                    }else{
                        $postVal = array();
                    }

                    $response	= $claimService->callConnector($url,$postVal);
                    $sMsg = "{$market['name']}($sellerId) - ";

                    if ($response['success'] == 'Y') {
                        $return	= $claimService->marketClaimInseart($marketKey, $sellerId, $response['resultData']);
                        $this->batchlib->_cronFileLog($sLogFile, $sMsg . $return['message']);
                    } else {                        
                        throw new Exception($sMsg . '수집된 클레임이 없습니다.');
                    }
                }
            }
        } catch (Exception $e) {	
            $this->batchlib->_cronFileLog($sLogFile, $e->getMessage());
        }
        $this->batchlib->_cronFileLog($sLogFile, 'Market Claim Collect cron end...');
	}
}