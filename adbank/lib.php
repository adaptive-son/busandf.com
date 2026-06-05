<?php
	function connect_mysql(){
		//DB연동
		$db_host = "localhost";
		$db_user = "root";
		$db_password = "1d24D!24hd@D42f!";
		$db_name = "bsdf";

		$con = mysqli_connect($db_host,$db_user,$db_password,$db_name) or die("MYSQL 연결 실패");
		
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
		echo "<script>alert('".$msg."');history.back();</script>";
	}

?>