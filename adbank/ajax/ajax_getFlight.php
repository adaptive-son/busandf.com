<?php
/**
** DB에서 출국 편명 정보를 가지고 온다.
**/

include(dirname(__DIR__).'/lib.php');
$con = connect_mysql();

## 변수 설정
$d_area   = mysqli_real_escape_string($con, $_GET['d_area'] ?? '');
$d_date   = $_GET['d_date']   ?? '';
$d_time   = $_GET['d_time']   ?? '';
$d_minute = $_GET['d_minute'] ?? '';
$airline  = mysqli_real_escape_string($con, $_GET['airline'] ?? '');

//요일확인
$yoil = date('w', strtotime($d_date));
$yoilYN = "MONYN='T'";

//출발시간
$start = $d_time.$d_minute;

//출발지에 대한 변환
if($d_area=="16"){//인천공항의 경우 동편/서편/탑승동으로 구분
	$add_query = " AND (STRPLC='15' OR STRPLC='16' OR STRPLC='17') ";
}else{
	$add_query = " AND STRPLC='".$d_area."'";
}

//날짜의 요일을 구한다.
$yoil=date('w', strtotime($d_date));

if($yoil==0){
	$yoilYN = "SUNYN='T'";
}else if($yoil==1){
	$yoilYN = "MONYN='T'";
}else if($yoil==2){
	$yoilYN = "TUEYN='T'";
}else if($yoil==3){
	$yoilYN = "WEDYN='T'";
}else if($yoil==4){
	$yoilYN = "TURYN='T'";
}else if($yoil==5){
	$yoilYN = "FRIYN='T'";
}else if($yoil==6){
	$yoilYN = " SATYN='T' ";
}

##설정한 출발 시간에서 30분전에서부터 한시간 사이
$start_time = date("Hi", strtotime($start.' - 30 minutes'));
$end_time = date("Hi", strtotime($start.' + 30 minutes'));

//항공기 정보를 가지고 온다.
if($airline=="BEETLE" || $airline=="AURORA" || $airline=="CAMELL" || $airline=="Ocean Flower" || $airline=="SEONGH" || $airline=="HAMAYU" || $airline=="KOBEE"  || $airline=="NINA" || $airline=="PANSTAR" || $airline=="BLUET"){
	$sql = "SELECT * FROM SPLANEM WHERE UPPER(PLANENM) LIKE '".$airline."%' AND STRTIME >=".$start_time." AND STRTIME <= ".$end_time." AND ".$yoilYN;
	//echo $sql;
}else{
	$sql = "SELECT * FROM SPLANEM WHERE LEFT(PLANENM,2)='".$airline."' AND STRTIME >=".$start_time." AND STRTIME <= ".$end_time." AND ".$yoilYN;
}
//echo $sql;
$sql .= $add_query . " ORDER BY STRTIME ASC";
if($_SERVER['REMOTE_ADDR']=="112.217.216.250"){
	print_R($sql);
}
$res = mysqli_query($con,$sql);

$str = "<table class='list_table_style'>";
$str .= "<colgroup><col width='15%'/><col width='*' /><col width='20%' /><col width='5%'/></colgroup>";
$str .= "<thead><th>편명</th><th>도착지</th><th>출국시간</th><th>선택</th></thead>";
$str .= "<tbody>";
$i=0;
WHILE($row = mysqli_fetch_array($res)){
	//도착지 정보를 가져온다.
	$airlinelen = strlen($row['PLANENM']);
	
	$no = $airlinelen - 2;
	$no = 0-$no;

	$airlineNo = substr($row['PLANENM'],$no);
	$time = substr($row['STRTIME'],0,2);
	$minute = substr($row['STRTIME'],2,2);

	if($airline=="Ocean Flower"){
		$row['PLANENM'] = "OCEAN";
	}


	$departure = mysqli_fetch_array(mysqli_query($con,"SELECT COMM_NAME1 FROM CCOMMON WHERE COMM_CODE='".$row['DESTPLC']."' AND COMM_PART='S036' AND SYS_PART='S'"));
	//echo "SELECT COMM_NAME1 FROM CCOMMON WHERE COMM_CODE='".$row['DESTPLC']."' AND COM_PART='S036' AND SYS_PART='S'";
	$str .= "<tr>";
	$str .= "<td>".$row['PLANENM']."</td>";
	$str .= "<td>".iconv('euckr','utf8',$departure['COMM_NAME1'])."</td>";
	$str .= "<td>".substr($row['STRTIME'],0,2).":".substr($row['STRTIME'],2,2)."</td>";
	$str .= "<td><span class='btnBc2'><a href='javascript:;' onclick=\"selectflight('{$row['PLANENM']}','{$time}','{$minute}','{$row['VIAYN']}')\">선택</a></span></td>";
	$str .= "</tr>";
	$i++;
}
if($i==0){
	$str .= "<tr><td colspan='4' style='text-align:center'>검색된 내용이 없습니다.</td></tr>";
}
$str .= "</tbody></table>";
$str .= "<p class='center mt20'>";
$str .= "<span class='btnBc red'><a href='javascript:;' onclick='searchNew();'>다시 검색</a></span>";
$str .="</p>";
echo $str;
?>