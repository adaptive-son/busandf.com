<?php
/**
** 교환권 출력 화면
**/
include("../adbank/lib.php");

$con = connect_mysql();
mysqli_set_charset($con,"utf8");
$order_seq = $_POST['order_seq'];
if(!$_POST['exchangeNo']){ //mypage에서 넘어온 경우
	$get_exchange_no_sql = "SELECT * FROM fm_order_item WHERE order_seq='".$order_seq."'";
	$get_exchange_no_res = mysqli_query($con,$get_exchange_no_sql);
	WHILE($get_exchange_no = mysqli_fetch_array($get_exchange_no_res)){
		$exchangeNo[] = $get_exchange_no['exchangeNo'];
	}
	$exchangeNoArr = array_unique($exchangeNo);
}else{
	$exchangeNoArr = array_unique($_POST['exchangeNo']);
}
$fm_order = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_order WHERE order_seq='".$order_seq."'"));

$key = "MTExODU2";

//고객 정보 가져오기
$member_data = mysqli_fetch_array(mysqli_query($con,"SELECT *,AES_DECRYPT(UNHEX(email), '".$key."') as emailNew,
					AES_DECRYPT(UNHEX(phone), '$key') as phoneNew,
					AES_DECRYPT(UNHEX(cellphone), '$key') as cellphoneNew FROM fm_member WHERE member_seq='".$fm_order['member_seq']."'"));

$order_dt = str_replace("-","",substr($fm_order['regist_date'],0,10));

$currencyKRW = mysqli_fetch_array(mysqli_query($con,"SELECT WJUMRATE FROM SEXCHNG WHERE EXCH_DT='$order_dt' AND CURCD='USD'"));
$currencyJPY = mysqli_fetch_array(mysqli_query($con,"SELECT WJUMRATE FROM SEXCHNG WHERE EXCH_DT='$order_dt' AND CURCD='JPY'"));
$currencyEUR = mysqli_fetch_array(mysqli_query($con,"SELECT WJUMRATE FROM SEXCHNG WHERE EXCH_DT='$order_dt' AND CURCD='EUR'"));
$currencyCNY = mysqli_fetch_array(mysqli_query($con,"SELECT WJUMRATE FROM SEXCHNG WHERE EXCH_DT='$order_dt' AND CURCD='CNY'"));

if($member_data['sex']=="male"){
	$genDer = "M";
}else if($member_data['sex']=="female"){
	$genDer = "F";
}

?>
<!doctype html>
<html>
 <head>
  <meta charset="UTF-8">
  <title>부산면세점</title>
	<link href="/data/skin/beauty_nature_gls/css/style.css" rel="stylesheet" type="text/css" >
	<link href="/data/skin/beauty_nature_gls/css/ui_content.css" rel="stylesheet" type="text/css" >
	<style type="text/css">
		body{margin:0px auto;padding:0px auto}
		#wrap{max-width:500px; margin:10px;font-size:16px;margin:0px auto}
		h2.title{font-size:25px; font-weight:700;margin-bottom:20px;}
		.billno{border-top:1px dashed #999;text-align:center;font-size:25px; font-weight:600;height:50px;line-height:50px;}
		p{font-size:16px; font-weight:600}
		table{border-collapse:collapse;}
		th,td{border-top:1px dashed #000;height:30px;line-height:30px;}
	</style>
	<script type="text/javascript" src="/app/javascript/jquery/jquery-2.2.4.min.js"></script>
  <script type="text/javascript" src="./jquery-barcode.js"></script>
	<script type="text/javascript">
		//window.print();
	</script>
 </head>
 <body>
<?php
foreach($exchangeNoArr as $exchangeNo){
?>
  <div id="wrap">
		<h2 class="title center">교환권 / 交換券 / BILL OF EXCHANGE</h2>
		<p>SaleDT : <?php echo $fm_order['regist_date']?> SysDT: &nbsp;&nbsp<?php echo substr($fm_order['regist_date'],10)?></p>
		<p class="mb10">CASHIER : 온라인[Online]</p>
		<div class="billno">
			BILL NO <?php echo substr($exchangeNo,0,2)?>-<?php echo substr($exchangeNo,2,6)?>-<?php echo substr($exchangeNo,8,4)?>-<?php echo substr($exchangeNo,12,4)?>
		</div>
		<table width="100%">
			<colgroup>
				<col width="150px" />
				<col width="235px" />
				<col width="150px" />
				<col width="235px" />
			</colgroup>
			<tbody>
				<tr>
					<th>Name</th>
					<td class="bold"><?php echo strtoupper($member_data['engName'])?></td>
					<th>Dob</th>
					<td class="bold"><?php echo $member_data['birthday']?></td>
				</tr>
				<tr>
					<th>Passport No.</th>
					<td class="bold"><?php echo $member_data['nationality']?>-<?php echo strtoupper($member_data['passportNo'])?></td>
					<td>&nbsp;</td>
					<td style="text-align:right"><?php echo $genDer?></span></td>
				</tr>
				<tr>
					<th>Dept.Date</th>
					<td class="bold" colspan="3"><?php echo $fm_order['d_date']." ".$fm_order['d_time'].":".$fm_order['d_minute']?></td>
				</tr>
				<tr>
					<th>Flight No.</th>
					<td class="bold"><?php echo $fm_order['d_ship']?></td>
					<th>AirPort</th>
					<td class="bold">
						<?php 
							echo $fm_order['d_area'];
							$airport = mysqli_fetch_array(mysqli_query($con,"SELECT COMM_NAME1 FROM CCOMMON WHERE COMM_PART='S034' AND COMM_CODE='$fm_order[d_area]'"));
							echo iconv("euckr","utf8",$airport['COMM_NAME1']);
						?>
					</td>
				</tr>
				<tr>
					<th>TEL.</th>
					<td class="bold">
					<?php if($exchNo=="3025123188880001"){?>
							01038784506
						<?php }else{ ?>
							<?php echo $member_data['cellphoneNew']?>
							<?php } ?>
							</td>
					<th>VIP</th>
					<td class="bold">
						
					</td>
				</tr>
				<tr>
					<th style="border-bottom:1px dashed #999">UNIT-PRICE</th>
					<th style="border-bottom:1px dashed #999">DC</th>
					<th style="border-bottom:1px dashed #999">Qty</th>
					<th style="border-bottom:1px dashed #999">AMOUNT</th>
				</tr>
				<?php
				$query = mysqli_query($con,"SELECT * FROM fm_order_item A Left Join fm_order_item_option B On A.item_seq=B.item_seq WHERE A.exchangeNo='".$exchangeNo."'");
				WHILE($item = mysqli_fetch_array($query)){
					$totalPrice = $totalPrcie + $item['price'];
					$totalDC = $totalDC + $item['member_sale'];
					$ref = mysqli_fetch_array(mysqli_query($con,"SELECT ref_no FROM fm_goods WHERE goods_code='{$item['goods_code']}'"));
				?>
				<tr>
					<td style="border-top:none;text-align:center">
					<?php echo $item['goods_code']?>-<?php echo $ref['ref_no']?><br />
					<?php echo $item['goods_name']?><br />
					<?php echo $item['price']/$item['ea']?>
					</td>
					<td style="border-top:none;text-align:center"><?php echo $item['member_sale']?></td>
					<td style="border-top:none;text-align:center"><?php echo $item['ea']?></td>
					<td style="border-top:none;text-align:center"><?php echo $item['price']?></td>
				</tr>
				<?php 
				}
				$settlePrice = $totalPrice-$totalDC;
				?>
				<tr>
					<td></td>
					<td></td>
					<td style="font-size:40px;font-weight:700;line-height:50px;"><?php echo $row['ea']?></td>
					<td></td>
				</tr>
				<tr>
					<th colspan="3" style="border-top:none;height:20px;line-height:20px;text-align:left">Amount</th>
					<td class="bold" style="border-top:none;height:20px;line-height:20px;text-align:right">$<?php echo $totalPrice?></td>
				</tr>
				<tr>
					<th colspan="3" style="border-top:none;height:20px;line-height:20px;text-align:left">D/C</th>
					<td class="bold" style="border-top:none;height:20px;line-height:20px;text-align:right">$<?php echo $totalDC?></td>
				</tr>
				<tr>
					<th colspan="3" style="border-top:none;height:20px;line-height:20px;text-align:left">TOTAL</th>
					<td class="bold" style="border-top:none;height:20px;line-height:20px;text-align:right">$<?php echo $settlePrice?></td>
				</tr>
				<tr>
					<th colspan="3" style="border-bottom:1px dashed #999;text-align:left">CASH(WON)</th>
					<td class="bold" style="text-align:right;border-bottom:1px dashed #999"><?php echo number_format(round($settlePrice*$fm_order['usd_exchange_rate']))?></td>
				</tr>
				<tr>
					<td colspan="4" style="height:100px;" valign="top">
						<span style="font-size:20px; font-weight:bold;700">SIGNATURE:</span>
					</td>
				</tr>
				<tr>
					<td colspan="4">
						<table width="100%">
							<tr>
								<td style="text-align:center">인수자 서명</td>
								<td style="border-right:1px solid #000; border-left:1px solid #000;text-align:center">인도자 서명</td>
								<td style="text-align:center">세관공무원 서명</td>
							</tr>
							<tr>
								<td style="border-top:none;border-bottom:1px dashed #999"></td>
								<td style="border-right:1px solid #000; border-left:1px solid #000;height:50px;border-top:none;border-bottom:1px dashed #999"></td>
								<td style="border-top:none;border-bottom:1px dashed #999"></td>
							</tr>
						</table>
					</td>
				</tr>
				<tr>
					<td colspan="3">인도 일자 : </td>
				</tr>
				<tr>
					<td colspan="2">TODAY'S EXCHANGE RADE </td>
					<td colspan="2" style="text-align:right">[<?php echo date("Y-m-d")>]</td>
				</tr>
				<tr>
					<td style="border-top:none"><?php echo $currencyKRW['WJUMRATE'];?>W</td>
					<td style="border-top:none;"><?php echo $currencyJPY['WJUMRATE'];?>Y</td>
					<td style="border-top:none;"><?php echo $currencyEUR['WJUMRATE'];?>E</td>
					<td style="border-top:none;"><?php echo $currencyCNY['WJUMRATE'];?>C</td>
				</tr>
				<tr><td colspan="4" style="border:none;">&nbsp;</td></tr>
				<tr>
					<td style="border:none;text-align:center;" colspan="4" ><div style="display:inline-block" id="barcode"></div></td>
				</tr>
			</tbody>
		</table>
		<div style="text-align:center;margin-top:30px;"><img src="/data/skin/beauty_nature_gls/img/logo.png" /></div>
	</div>
	 	<script type="text/javascript">
			$("#barcode").barcode("<?php echo $exchangeNo?>", "codabar");
		</script>
<?php
	}
?>
 </body>
</html>
