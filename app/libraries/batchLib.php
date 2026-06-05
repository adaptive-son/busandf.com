<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
class batchLib extends CI_Model
{
    public function __construct() {
        parent::__construct();
        $this->aExecFunc = array();       
    }    
    ## 순차별 크론 실행
    public function _getNextFunc($thisFunc)
	{		
		if(!$this->aExecFunc) return false;		 
		foreach($this->aExecFunc as $aFunc){
			if($aFunc['sFunctionName'] == $thisFunc){
                echo chr(10) . $thisFunc . ' - ' .$aFunc['sCfg'];
				return array($aFunc, $this->aExecFunc[$aFunc['sNextIndex']]);
			}
		}
		return array($thisFunc, false);
	}
	## 크론잡 파일로그
	public function _cronFileLog($filename, $content){		
		$logDir = ROOTPATH."/data/cronlog/";
		if(!is_dir($logDir)){
			mkdir($logDir);
			@chmod($logDir,0777);
		}
		$fp = fopen($logDir.$filename,"a+");
		fwrite($fp,"[".date('Y-m-d H:i:s')."] - ");
		fwrite($fp,$content . "\r\n");
		fclose($fp);
		$this->db->queries = array();
		$this->db->query_times = array();			
	}    
    ## 폴더 및 하위 폴더 삭제
    public function _sureRemoveDir($dir,$DeleteMe){		
		if(!$sdh = opendir($dir)) return;
		while(false !== ($obj = readdir($sdh))){
			if(in_array($obj,array('.','..','.svn'))) continue;
			 if(file_exists($dir."/".$obj) && !@unlink($dir."/".$obj)) {
				 $this->_sureRemoveDir($dir.'/'.$obj, true);
			 }
		}
		closedir($sdh);
		if ($DeleteMe){
			@rmdir($dir);
		}
	}
}