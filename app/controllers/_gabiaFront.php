<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/batch/displayCache".EXT);
class _gabiaFront extends displayCache {
    /*
    상품 디스플레이 캐시 자동 갱신 
    */
    public function create_display_cache()
    {        
        $this->_create_display_cache();
        echo "complete";
    }
}