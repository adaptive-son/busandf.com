<?php
/* 상품검색폼 출력*/
function dataInstargram()
{
	$CI =& get_instance();
	$CI->load->helper('readurl');	
	
	$aImgName['150']	= 'thumbnail';
	$aImgName['320']	= 'low_resolution';
	$aImgName['640']	= 'standard_resolution';	
	
	$instargramThumb	= config_load('instargramThumb');
	
	if($instargramThumb['thumSize']=='')	$instargramThumb['thumSize'] = 150;
	if($instargramThumb['thumPdt']=='')		$instargramThumb['thumPdt'] = 0;
	if($instargramThumb['thumPdl']=='')		$instargramThumb['thumPdl'] = 0;
	if($instargramThumb['thumCell']=='')	$instargramThumb['thumCell'] = 1;
	if($instargramThumb['thumRow']=='')		$instargramThumb['thumRow'] = 1;
	if($instargramThumb['thumNumber']=='')	$instargramThumb['thumNumber'] = 1;
	
	if(!$CI->arrSns['accesstoken_i']) return false;
	$sRequestUrl	= 'https://api.instagram.com/v1/users/self/media/recent/';
	$aParams	= array(
		'access_token'	=> $CI->arrSns['accesstoken_i'],
		'count'			=> $instargramThumb['thumNumber']
	);
	$sRequestUrl .= '?' . http_build_query($aParams);	
	$aArticles	= readurl($sRequestUrl, '', false, 3, '', true);
	$aDataJson	= json_decode($aArticles, true);
	
	$sImgName			= $aImgName[$instargramThumb['thumSize']];
	$iLimit				= $instargramThumb['thumCell'] * $instargramThumb['thumRow'];
	$sTag	= '<ul style="clear:both;">';
	foreach($aDataJson['data'] as $key => $data){
		$iNum	= $key + 1;
		if($iNum > $iLimit) continue ;
		$sTag	.= '<li style="float:left; width:'.$instargramThumb['thumSize'].'px; height:'.$instargramThumb['thumSize'].'px;margin-top:'.$instargramThumb['thumPdt'].'px;margin-left:'.$instargramThumb['thumPdl'].'px;"><a href="'.$data['link'].'" target="_blank"><img src="'.$data['images'][$sImgName]['url'].'"></a></li>';			
		if($iNum % $instargramThumb['thumCell'] == 0) $sTag	.= '</ul><ul style="clear:both;">';
	}
	$sTag	.= '</ul>';	
	return $sTag;
}
?>