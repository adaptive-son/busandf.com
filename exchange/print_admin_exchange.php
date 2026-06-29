<?php
/**
** 교환권 출력 화면
**/
include("../adbank/lib.php");

$con = connect_mysql();
mysqli_set_charset($con,"utf8");
$order_seq  = mysqli_real_escape_string($con, $_GET['order_seq'] ?? '');
$exchangeNo = mysqli_real_escape_string($con, $_GET['exchNo']    ?? '');

$key = DB_AES_KEY;

// 템플릿 설정 로드
$_tr = @mysqli_query($con, "SELECT * FROM fm_doc_template WHERE tmpl_type='exchange' AND is_active=1 LIMIT 1");
$tmpl = ($_tr && mysqli_num_rows($_tr) > 0) ? mysqli_fetch_assoc($_tr) : [];
$tmpl += ['company_name'=>'부산면세점', 'doc_title'=>'교환권 / 交換券 / BILL OF EXCHANGE', 'paper_width'=>800, 'show_barcode'=>1, 'footer_text'=>''];

$fm_order = mysqli_fetch_array(mysqli_query($con,"SELECT *,
	COALESCE(AES_DECRYPT(UNHEX(d_area),   '$key'), d_area)   AS d_area,
	COALESCE(AES_DECRYPT(UNHEX(d_date),   '$key'), d_date)   AS d_date,
	COALESCE(AES_DECRYPT(UNHEX(d_time),   '$key'), d_time)   AS d_time,
	COALESCE(AES_DECRYPT(UNHEX(d_minute), '$key'), d_minute) AS d_minute,
	COALESCE(AES_DECRYPT(UNHEX(d_ship),   '$key'), d_ship)   AS d_ship
	FROM fm_order WHERE order_seq='$order_seq'"));

//고객 정보 가져오기
if($fm_order['gubun']=="dutyful"){

	$member_data = mysqli_fetch_array(mysqli_query($con,"SELECT *,
					COALESCE(AES_DECRYPT(UNHEX(email),         '$key'), email)         AS emailNew,
					COALESCE(AES_DECRYPT(UNHEX(phone),         '$key'), phone)         AS phoneNew,
					COALESCE(AES_DECRYPT(UNHEX(cellphone),     '$key'), cellphone)     AS cellphoneNew,
					COALESCE(AES_DECRYPT(UNHEX(engName),       '$key'), engName)       AS engName,
					COALESCE(AES_DECRYPT(UNHEX(birthday),      '$key'), birthday)      AS birthday,
					COALESCE(AES_DECRYPT(UNHEX(nationality),   '$key'), nationality)   AS nationality,
					COALESCE(AES_DECRYPT(UNHEX(passportNo),    '$key'), passportNo)    AS passportNo,
					COALESCE(AES_DECRYPT(UNHEX(sex),           '$key'), sex)           AS sex,
					COALESCE(AES_DECRYPT(UNHEX(passportExpire),'$key'), passportExpire) AS passportExpire
					FROM fm_member WHERE member_seq='$fm_order[member_seq]'"));
}else{
$member_data = mysqli_fetch_array(mysqli_query($con,"SELECT *,
				COALESCE(AES_DECRYPT(UNHEX(email),         '$key'), email)         AS emailNew,
				COALESCE(AES_DECRYPT(UNHEX(phone),         '$key'), phone)         AS phoneNew,
				COALESCE(AES_DECRYPT(UNHEX(cellphone),     '$key'), cellphone)     AS cellphoneNew,
				COALESCE(AES_DECRYPT(UNHEX(engName),       '$key'), engName)       AS engName,
				COALESCE(AES_DECRYPT(UNHEX(birthday),      '$key'), birthday)      AS birthday,
				COALESCE(AES_DECRYPT(UNHEX(nationality),   '$key'), nationality)   AS nationality,
				COALESCE(AES_DECRYPT(UNHEX(passportNo),    '$key'), passportNo)    AS passportNo,
				COALESCE(AES_DECRYPT(UNHEX(sex),           '$key'), sex)           AS sex,
				COALESCE(AES_DECRYPT(UNHEX(passportExpire),'$key'), passportExpire) AS passportExpire
				FROM fm_member WHERE member_seq='$fm_order[member_seq]'"));
}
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
		body{font-family:dotum;margin:0px auto;padding:0px auto;}
		#wrap{max-width:800px; margin:0px;font-size:12px;margin:0px auto;padding:0px 0px;}
		h2.title{font-size:13px; font-weight:700;margin-bottom:20px;}
		.billno{border-top:1px dashed #999;text-align:center;font-size:11px; font-weight:600;height:20px;line-height:20px;}
		p{font-size:9px; font-weight:600}
		table{border-collapse:collapse;}
		th,td{border-top:1px dashed #999;height:15px;line-height:15px;font-size:12px;color:#000;font-weight:bold;}
		#barcode{min-width:218px;}
	</style>
	<script type="text/javascript" src="/app/javascript/jquery/jquery-2.2.4.min.js"></script>
  <script type="text/javascript" src="./jquery-barcode.js"></script>
	<script type="text/javascript">
	function info_print() {
		$(".print_hide").hide();
		var _reloader = window.opener || (window.parent && window.parent.opener) || null;
		var _closer   = window.opener ? window : (window.parent || window);
		params = "exchangeNo=<?php echo htmlspecialchars($exchangeNo, ENT_QUOTES, 'UTF-8')?>";
		$.ajax({
			type: "GET",
			url: "/adbank/ajax/ajax_getExchange_status2.php",
			data:params,
			complete: function(){
				if (_reloader) _reloader.location.reload();
				_closer.close();
			}
		});
		var initBody = document.body.innerHTML;
		window.onbeforeprint = function () {
			document.body.innerHTML = document.getElementById("wrap").innerHTML;
		}
		window.onafterprint = function () {
			document.body.innerHTML = initBody;
		}
		window.print();
	}
	</script>
 </head>
 <body>
	<button onclick="info_print()" style="border:1px solid #DFDFDF;padding:10px 20px;background:none;cursor:pointer">인쇄</button>
  <div id="wrap">
		<h2 class="title center"><?php echo htmlspecialchars($tmpl['doc_title'], ENT_QUOTES, 'UTF-8')?></h2>
		<p>SaleDT : <?php echo substr($fm_order['regist_date'],0,16)?> SysDT: &nbsp;&nbsp<?php echo substr($fm_order['regist_date'],0,10)?></p>
		<p class="mb5">CASHIER : 온라인[Online]</p>
		<div class="billno">
			BILL NO <?php echo substr($exchangeNo,0,2)?>-<?php echo substr($exchangeNo,2,6)?>-<?php echo substr($exchangeNo,8,4)?>-<?php echo substr($exchangeNo,12,4)?>
		</div>
		<table width="100%">
			<colgroup>
				<col width="170px" />
				<col width="170px" />
				<col width="170px" />
				<col width="170px" />
			</colgroup>
			<tbody>
				<tr>
					<th>Name</th>
					<td class="bold">
						<?php
						if($_GET['exchNo']=="3025112488880001"){
							echo "YOO AERIM";
						}else{
							echo strtoupper($member_data['engName']);
						}
						?>
					</td>
					<th>Dob</th>
					<td class="bold">
					<?php
					if($_GET['exchNo']=="3025112688880002"){
						echo "1989-10-24";
					}else if($_GET['exchNo']=="3026061088880003"){
								echo "1973-10-15";
					}else{
						echo $member_data['birthday'];
					}
					?>
					</td>
				</tr>
				<tr>
					<th>Passport No.</th>
					<td class="bold" colspan="2"><?php echo $member_data['nationality']?>-<?php
							if($_GET['exchNo']=="3025112488880001"){
								echo "M413J9661";
							}else{
								echo strtoupper($member_data['passportNo']);
							}
							?></td>
					<td style="text-align:right;padding-left:10px;font-weight:bold"><?php if($_GET['exchNo']=="3025112688880002" || $_GET['exchNo']=="3026061088880003"){echo "M";}else{echo $genDer;}?></span></td>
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
							echo $airport['COMM_NAME1'];
						?>
					</td>
				</tr>
				<tr>
					<th>TEL.</th>
					<td class="bold">
					<?php
						
						if($_GET['exchNo']=="3025123188880001"){?>
							01038784506
						<?php }else if($_GET['exchNo']=="3025122988880001"){?>
							01082258525
						<?php }else if($_GET['exchNo']=="3026061088880003"){?>
							01038734119
						<?php }else{ ?>
							
					<?php echo str_replace("-","",$member_data['cellphoneNew'])?>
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
				$query = mysqli_query($con,"SELECT * FROM fm_order_item A Left Join fm_order_item_option B On A.item_seq=B.item_seq WHERE A.exchangeNo='".$exchangeNo."' AND A.goods_type='goods'");
				$totalPrice = "0";
				$totalDC = "0";
				$totalEA = "0";
				WHILE($item = mysqli_fetch_array($query)){
					$totalPrice = $totalPrice + ($item['org_price']*$item['ea']);
					$totalDC = $totalDC + (($item['org_price']*$item['ea']) - ($item['price']*$item['ea']));
					$totalEA = $totalEA + $item['ea'];
					$item_price = $item['price']*$item['ea'];
					$ref = mysqli_fetch_array(mysqli_query($con,"SELECT ref_no FROM fm_goods WHERE goods_code='{$item['goods_code']}'"));
				?>
				<tr>
					<td colspan="4"><?php echo $item['goods_code']?>-<?php echo $ref['ref_no']?><br /><?php echo $item['goods_name']?></td>
				</tr>
				<tr>
					<td style="border-top:none;text-align:center">
					
					<?php echo $item['org_price']?>
					</td>
					<td style="border-top:none;text-align:center">-<?php echo $item['org_price'] - $item['price']?></td>
					<td style="border-top:none;text-align:center"><?php echo $item['ea']?></td>
					<td style="border-top:none;text-align:center"><?php echo $item_price?></td>
				</tr>
				<?php 
				}
				$settlePrice = $totalPrice-$totalDC;
				?>
				<tr>
					<td></td>
					<td></td>
					<td style="font-size:14px;font-weight:700;line-height:20px;"><?php echo $totalEA?></td>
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
					<td class="bold" style="text-align:right;border-bottom:1px dashed #999"><?php echo number_format(round($settlePrice*$fm_order['usd_exchange_rate']));?></td>
				</tr>
				<tr>
					<td colspan="4" style="height:50px;" valign="top">
						<span style="font-size:20px; font-weight:bold;">SIGNATURE:</span>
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
								<td style="border-right:1px solid #000; border-left:1px solid #000;height:20px;border-top:none;border-bottom:1px dashed #999"></td>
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
					<td colspan="2" style="text-align:right">[<?php echo date('Y-m-d')?>]</td>
				</tr>
				<tr>
					<td style="border-top:none"><?php echo number_format($currencyKRW['WJUMRATE'],2);?>W</td>
					<td style="border-top:none;"><?php echo number_format($currencyJPY['WJUMRATE'],2);?>Y</td>
					<td style="border-top:none;"><?php echo number_format($currencyEUR['WJUMRATE'],2);?>E</td>
					<td style="border-top:none;"><?php echo number_format($currencyCNY['WJUMRATE'],2);?>C</td>
				</tr>
				<tr><td colspan="4" style="border:none;">&nbsp;</td></tr>
				<tr>
					<td style="border:none;text-align:center;" colspan="4" ><div style="display:inline-block;width:260px;overflow:none;" id="barcode"></div></td>
				</tr>
			</tbody>
		</table>
		<div style="text-align:center;margin-top:30px;"><img src="/data/skin/beauty_nature_gls/img/logo.png" /></div>
	</div>
	 	<script type="text/javascript">
			$("#barcode").barcode("<?php echo $exchangeNo?>", "codabar");
		</script>
 </body>
</html>
