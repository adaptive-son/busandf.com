<?php
/**
**신규 주문 인쇄화면.
**/
include('./lib.php');

$con = connect_mysql();
mysqli_set_charset($con,"utf8");
$exchNo = mysqli_real_escape_string($con, $_GET['exchNo'] ?? '');
//해당 상품의 정보를 가지고 온다.
$sql = "SELECT * FROM fm_order_item A left join fm_order_item_option B on A.item_seq=B.item_seq WHERE A.exchangeNo = '$exchNo' AND goods_type='goods'";

$res = mysqli_query($con,$sql);
WHILE($itemData = mysqli_fetch_array($res)){
	$itemArr[] = $itemData;
	$order_seq = $itemData['order_seq'];
}

$key = DB_AES_KEY;

$order_data = mysqli_fetch_array(mysqli_query($con,"SELECT *,
	COALESCE(AES_DECRYPT(UNHEX(d_area),   '$key'), d_area)   AS d_area,
	COALESCE(AES_DECRYPT(UNHEX(d_date),   '$key'), d_date)   AS d_date,
	COALESCE(AES_DECRYPT(UNHEX(d_time),   '$key'), d_time)   AS d_time,
	COALESCE(AES_DECRYPT(UNHEX(d_minute), '$key'), d_minute) AS d_minute,
	COALESCE(AES_DECRYPT(UNHEX(d_ship),   '$key') , d_ship)  AS d_ship
	FROM fm_order WHERE order_seq='$order_seq'"));

//회원 정보를 받아온다.
$member_data = mysqli_fetch_array(mysqli_query($con,"SELECT *,
				COALESCE(AES_DECRYPT(UNHEX(email),        '$key'), email)        AS emailNew,
				COALESCE(AES_DECRYPT(UNHEX(phone),        '$key'), phone)        AS phoneNew,
				COALESCE(AES_DECRYPT(UNHEX(cellphone),    '$key'), cellphone)    AS cellphoneNew,
				COALESCE(AES_DECRYPT(UNHEX(passportNo),   '$key'), passportNo)   AS passportNo,
				COALESCE(AES_DECRYPT(UNHEX(sex),          '$key'), sex)          AS sex,
				COALESCE(AES_DECRYPT(UNHEX(passportExpire),'$key'), passportExpire) AS passportExpire
				FROM fm_member WHERE member_seq='$order_data[member_seq]'"));

$order_dt = str_replace("-","",substr($order_data['regist_date'],0,10));

$currencyKRW = mysqli_fetch_array(mysqli_query($con,"SELECT WJUMRATE FROM SEXCHNG WHERE EXCH_DT='$order_dt' AND CURCD='USD'"));
$currencyJPY = mysqli_fetch_array(mysqli_query($con,"SELECT WJUMRATE FROM SEXCHNG WHERE EXCH_DT='$order_dt' AND CURCD='JPY'"));
$currencyEUR = mysqli_fetch_array(mysqli_query($con,"SELECT WJUMRATE FROM SEXCHNG WHERE EXCH_DT='$order_dt' AND CURCD='EUR'"));
$currencyCNY = mysqli_fetch_array(mysqli_query($con,"SELECT WJUMRATE FROM SEXCHNG WHERE EXCH_DT='$order_dt' AND CURCD='CNY'"));
?>
<!doctype html>
<html lang="en">
 <head>
  <meta charset="UTF-8">
  <title>프린트</title>
	<style>
		body{margin:0px; padding:0px;	font-size:10pt;font-weight:bold;font-family:sans-serif}
		#content{
			width:378px;
			padding:23px 11px 23px 15px;
		}
		table{
			position:relative;
		}
		#contents-box{
			position:relative;
			padding:0px 8px;
		}
		table tbody tr{
			height:30px;
		}
	</style>
	<script src="/app/javascript/jquery/jquery-2.2.4.min.js" ></script>
	<script type="text/javascript">
	function info_print() {
		$(function(){
			$(".print_hide").hide();
			//인쇄 처리 
			params = "exchangeNo=<?php echo htmlspecialchars($exchNo, ENT_QUOTES, 'UTF-8')?>&order_seq=<?php echo htmlspecialchars($order_seq ?? '', ENT_QUOTES, 'UTF-8')?>";
			$.ajax({
				type: "GET",
				url: "./ajax/ajax_getExchange_status.php",
				data:params,
				success: function(args){
					
					
				},
				error: function(e){
				}
			});
		});
		var initBody = document.body.innerHTML;
		window.onbeforeprint = function () {
			document.body.innerHTML = document.getElementById("content").innerHTML;
		}

		window.onafterprint = function () {
			document.body.innerHTML = initBody;
		}

		window.print();
		opener.location.reload();
		self.close();
	}
	</script>
 </head>

 <body>
	<button onclick="info_print()">인쇄</button>
	<div id="content">
		<div style="height:113px; line-height:113px;"><span class="print_hide">바코드 영역</span></div>
		<div id="contents-box">
			<table style="width:100%">
				<colgroup>
					<col width="20%" /><col width="30%"/><col width="20%"/></col width="30%" />
				</colgroup>
				<tbody>
					<tr>
						<td colspan="4" height="60px"><span class="print_hide">명세표</span></td>
					</tr>
					<tr>
						<td><span class="print_hide">Bill No.</span></td>
						<td colspan="3"><?php echo htmlspecialchars(substr($exchNo,0,2).'–'.substr($exchNo,2,6).'–'.substr($exchNo,8,4).'–'.substr($exchNo,12,4), ENT_QUOTES, 'UTF-8')?></td>
					</tr>
					<tr>
						<td><span class="print_hide">Name</span></td>
						<td><?php echo strtoupper($member_data['engName'])?></td>
						<td><span class="print_hide">DoB</span></td>
						<td><?php echo $member_data['birthday']?></td>
					</tr>
					<tr>
						<td><span class="print_hide">Passport No</span></td>
						<td><?php echo $member_data['passportNo']?></td>
						<td><span class="print_hide">Nationality</span></td>
						<td><?php echo $member_data['nationality']?></td>
					</tr>
					<tr>
						<td><span class="print_hide">Flight No.</span></td>
						<td><?php echo $order_data['d_ship']?></td>
						<td><span class="print_hide">Airport</span></td>
						<td>
						<?php
						$airport = mysqli_fetch_array(mysqli_query($con,"SELECT COMM_NAME1 FROM CCOMMON WHERE COMM_PART='S034' AND COMM_CODE='$order_data[d_area]'"));
							echo $airport['COMM_NAME1'];
						?>
						</td>
					</tr>
					<tr>
						<td><span class="print_hide">Deparute Date</span></td>
						<td colspan="3"><?php echo $order_data['d_date']?> <?php echo $order_data['d_time']?>:<?php echo $order_data['d_minute']?></td>
					</tr>
					<tr>
						<td><span class="print_hide">Tel No.</span></td>
						<td colspan="3"><?php echo $member_data['cellphoneNew']?></td>
					</tr>
					<tr>
						<td><span class="print_hide">Code No.</span></td>
						<td><span class="print_hide">Unit Price</span></td>
						<td><span class="print_hide">Q'ty/<br />DC</span></td>
						<td><span class="print_hide">Amount</span></td>
					</tr>
					<tr>
						<td colspan="4" style="height:244px" valign="top">
							<table width="100%">
							<colgroup>
								<col width="20%" /><col width="30%"/><col width="20%"/></col width="30%" />
							</colgroup>
							<tbody>
							<?php
							foreach(($itemArr ?? []) as $item){
								$item_price = ($item['price']*$item['ea'])-($item['member_sale']*$item['ea']);
								$total_price= $total_price + $item_price;
								$totQty = $totQty + $item['ea'];
								$totDc = $totDc + ($item['member_sale']*$item['ea']);
							?>
								<tr>
									<td><?php echo $item['goods_code']?><br /><?php echo $item['goods_name']?></td>
									<td><?php echo $item['price']/$item['ea']?></td>
									<td>
										<?php echo $item['ea']?><br />
										-<?php echo $item['member_sale']*$item['ea']?>
									</td>
									<td><?php echo $item_price?></td>
								</tr>
							<?php } ?>
							</tbody>
							</table>
						</td>
					</tr>
					<tr>
						<td><span class="print_hide">TOTAL</span></td>
						<td style="font-size:11pt"><?php echo $totQty?></td>
						<td style="font-size:11pt">-<?php echo $totDc?></td>
						<td style="font-size:11pt"><?php echo $total_price?></td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>
 </body>
</html>