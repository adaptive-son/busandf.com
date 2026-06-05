<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/batch/batchUser".EXT);
class _batch extends batchUser {
    function __construct() {        
       parent::__construct();
    }
    /* daily */
    public function daily(){        
        $this->_dailyEtc();
        $this->_dailyMember();
        $this->_dailyGoods();
        $this->_dailyOrder();        
        $this->_dailyAcc();
        $this->_dailyRemind();
        $this->_dailyStats();
    }
    private function _dailyEtc(){       
		$this->config->load('batch'.ucfirst(str_replace('_', '', __FUNCTION__)));        
		$this->batchlib->aExecFunc = $this->config->item('aExecFunc');
		$this->shop_branch();		
	}
    private function _dailyMember(){
        $this->config->load('batch'.ucfirst(str_replace('_', '', __FUNCTION__)));
		$this->batchlib->aExecFunc = $this->config->item('aExecFunc');        
		$this->member_emoney_deduction();
	}
    private function _dailyGoods(){
		$this->config->load('batch'.ucfirst(str_replace('_', '', __FUNCTION__)));        
		$this->batchlib->aExecFunc = $this->config->item('aExecFunc');        
		$this->social_goods_validate();
	}
    private function _dailyOrder(){
		$this->config->load('batch'.ucfirst(str_replace('_', '', __FUNCTION__)));        
		$this->batchlib->aExecFunc = $this->config->item('aExecFunc');
		$this->order_cancel();
	}	
    private function _dailyAcc(){
		$this->config->load('batch'.ucfirst(str_replace('_', '', __FUNCTION__))); 
		$this->batchlib->aExecFunc = $this->config->item('aExecFunc');
		$this->accumul_stats_sales();
	}
    private function _dailyRemind(){
		$this->config->load('batch'.ucfirst(str_replace('_', '', __FUNCTION__)));   
		$this->batchlib->aExecFunc = $this->config->item('aExecFunc');
		$this->remind_coupon();
	}
    private function _dailyStats(){
		$this->config->load('batch'.ucfirst(str_replace('_', '', __FUNCTION__)));        
		$this->batchlib->aExecFunc = $this->config->item('aExecFunc');
		$this->stats_delete();
	}
    /* daily EP */
    public function daily_ep(){
        $this->_dailyEp();
    }
    private function _dailyEp(){
		$this->config->load('batch'.ucfirst(str_replace('_', '', __FUNCTION__)));        
		$this->batchlib->aExecFunc = $this->config->item('aExecFunc');
		$this->createDaumFile();
	}
    /* 20 min */   
	public function cron_send_email(){	
        $this->_exportMsg();
	}    
    private function _exportMsg(){        
		$this->config->load('batch'.ucfirst(str_replace('_', '', __FUNCTION__)));   
		$this->batchlib->aExecFunc = $this->config->item('aExecFunc');
		$this->cron_export_ready();
    }
}

// END
/* End of file _batch.php */
/* Location: ./app/controllers/_batch.php */