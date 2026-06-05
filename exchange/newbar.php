<?php
/**
** 교환권 출력 화면
**/

include("../adbank/lib.php");
$con = connect_mysql();
$sql = "SELECT * FROM fm_order WHERE order_seq='".$_GET['order_seq']."'";
$res = mysqli_query($con,$sql);
$row = mysqli_fetch_array($res);

//고객 정보 가져오기
$member_data = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_member WHERE member_seq='".$row['member_seq']."'"));

$order_dt = str_replace("-","",substr($row['regist_date'],0,10));

$currencyKRW = mysqli_fetch_array(mysqli_query($con,"SELECT WJUMRATE FROM SEXCHNG WHERE EXCH_DT='$order_dt' AND CURCD='USD'"));
$currencyJPY = mysqli_fetch_array(mysqli_query($con,"SELECT WJUMRATE FROM SEXCHNG WHERE EXCH_DT='$order_dt' AND CURCD='JPY'"));
$currencyEUR = mysqli_fetch_array(mysqli_query($con,"SELECT WJUMRATE FROM SEXCHNG WHERE EXCH_DT='$order_dt' AND CURCD='EUR'"));
$currencyCNY = mysqli_fetch_array(mysqli_query($con,"SELECT WJUMRATE FROM SEXCHNG WHERE EXCH_DT='$order_dt' AND CURCD='CNY'"));

?>
<!doctype html>
<html>
 <head>
  <meta charset="UTF-8">
  <title>부산면세점</title>
	<link href="/data/skin/beauty_nature_gls/css/style.css" rel="stylesheet" type="text/css" >
	<link href="/data/skin/beauty_nature_gls/css/ui_content.css" rel="stylesheet" type="text/css" >
	<style type="text/css">
		#wrap{max-width:750px; margin:10px;font-size:16px;}
		h2.title{font-size:25px; font-weight:700;margin-bottom:20px;}
		.billno{border-top:1px dashed #999;text-align:center;font-size:25px; font-weight:600;height:50px;line-height:50px;}
		p{font-size:16px; font-weight:600}
		table{border-collapse:collapse;}
		th,td{border-top:1px dashed #999;height:30px;line-height:30px;}
	</style>
	<script type="text/javascript" src="/app/javascript/jquery/jquery-2.2.4.min.js"></script>
  <script type="text/javascript" src="./jquery-barcode.js"></script>
</head>
<body>

<div id="bcTarget"></div>
</body>

<script type="text/javascript">
    $("#bcTarget").barcode("3019012988880004", "codabar");

    //    바코드 타입    
    //    codabar
    //    code11 (code 11)
    //    code39 (code 39)
    //    code93 (code 93)
    //    code128 (code 128)
    //    ean8 (ean 8)
    //    ean13 (ean 13)
    //    std25 (standard 2 of 5 - industrial 2 of 5)
    //    int25 (interleaved 2 of 5)
    //    msi
    //    datamatrix (ASCII + extended)
</script>

</html>
