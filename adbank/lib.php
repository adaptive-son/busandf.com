<?php
	$_db_config_path = dirname(__DIR__) . '/db_config.php';
	if (!defined('DB_HOST') && file_exists($_db_config_path)) {
		require_once $_db_config_path;
	}

	function connect_mysql(){
		$con = mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME) or die("MYSQL 연결 실패");
		return $con;
	}

	function pagelisting($cur_page, $total_page, $n, $url) {

		$retValue = "<center><table border='0' cellpadding='0' cellspacing='0' class=p><tr>";
		if ($cur_page > 1) {
			$retValue .= "<td> <a href='" . $url . "1'><<</a></td>";
			$retValue .= "<td> <a href='" . $url . ($cur_page-1) . "'><</a></td>";
		} 
		//$retValue .= "<td>&nbsp;";
		$start_page = ( ( (int)( ($cur_page - 1 ) / 10 ) ) * 10 ) + 1;
		//echo (int)(($cur_page - 1) / 10);
		$end_page = $start_page + 9;
		if ($end_page >= $total_page) $end_page = $total_page;
		//if ($start_page > 1) $retValue .= " <a href='" . $url . ($start_page-1) . "'>...</a> ";
		if ($total_page > 1)
			for ($k=$start_page;$k<=$end_page;$k++)
				if ($cur_page != $k) $retValue .= " <td><a href='$url$k'>$k</a></td>";
				else $retValue .= "<td class='on'><b>$k</b></td>";
		//if ($total_page > $end_page) $retValue .= "<a href='" . $url . ($end_page+1) . "'>...</a> ";
		//$retValue .= "&nbsp&nbsp;&nbsp;</td>";
		if ($cur_page < $total_page) {
			$retValue .= "<td><a href='$url" . ($cur_page+1) . "'>></a></td>";
			$retValue .= "<td><a href='$url$total_page'>>></a> </td>";
		}
		$retValue .= "</tr></table></center>";
		return $retValue;
	}

	function alert_msg($msg){
		echo "<script>alert('".addslashes(htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'))."');history.back();</script>";
	}

?>