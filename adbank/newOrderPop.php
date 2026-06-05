<?php
/**
**신규 주문 인쇄화면.
**/
include('./lib.php');

$con = connect_mysql();

//해당 상품의 정보를 가지고 온다.
$sql = "SELECT * FROM fm_order_item A left join fm_order_item_option B on A.item_seq=B.item_seq WHERE A.order_seq = '$_GET[order_seq]' AND A.item_seq='$_GET[item_seq]'";
$res = mysqli_query($con,$sql);
$row = mysqli_fetch_array($res);

$order_data = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_order WHERE order_seq='".$_GET['order_seq']."'"));

//회원 정보를 받아온다.
$member_data = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_member WHERE member_seq='$order_data[member_seq]'"));

$order_dt = str_replace("-","",substr($row['regist_date'],0,10));

$currencyKRW = mysqli_fetch_array(mysqli_query($con,"SELECT WJUMRATE FROM SEXCHNG WHERE EXCH_DT='$order_dt' AND CURCD='USD'"));
$currencyJPY = mysqli_fetch_array(mysqli_query($con,"SELECT WJUMRATE FROM SEXCHNG WHERE EXCH_DT='$order_dt' AND CURCD='JPY'"));
$currencyEUR = mysqli_fetch_array(mysqli_query($con,"SELECT WJUMRATE FROM SEXCHNG WHERE EXCH_DT='$order_dt' AND CURCD='EUR'"));
$currencyCNY = mysqli_fetch_array(mysqli_query($con,"SELECT WJUMRATE FROM SEXCHNG WHERE EXCH_DT='$order_dt' AND CURCD='CNY'"));
?>
<!doctype html>
<html lang="en">
 <head>
  <meta charset="UTF-8">
  <meta name="Generator" content="EditPlus®">
  <meta name="Author" content="">
  <meta name="Keywords" content="">
  <meta name="Description" content="">
  <title>Document</title>
	<style>
		body{margin:0px; padding:0px;	font-size:10px;}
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

			params = "exchangeNo=<?php echo $_GET['exchNo']?>&order_seq=<?php echo $order_seq?>";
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
		self.close();
	}
	</script>
 </head>

 <body>
	<button onclick="info_print()">인쇄</button>
	<div id="content">
		<div style="height:113px; line-height:113px;"><span class="print_hide">바코드 영역</span></div>
		<div id="contents-box">
			<table style="100%">
				<colgroup>
					<col width="20%" /><col width="30%"/><col width="20%"/></col width="30%" />
				</colgroup>
				<tbody>
					<tr>
						<td colspan="4" height="75px"><span class="print_hide">명세표</span></td>
					</tr>
					<tr>
						<td><span class="print_hide">Bill No.</span></td>
						<td colspan="3"><?php echo substr($row['exChangeNo'],"0","2")?>-<?php echo substr($row['exChangeNo'],"2","6")?>-<?php echo substr($row['exChangeNo'],"8","4")?>-<?php echo substr($row['exChangeNo'],"12","4")?></td>
					</tr>
					<tr>
						<td><span class="print_hide">Name</span></td>
						<td><?php echo iconv("euckr","utf8",$member_data['user_name'])?></td>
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
						<td><?php echo $row['d_ship']?></td>
						<td><span class="print_hide">Airport</span></td>
						<td>
						<?php
						$airport = mysqli_fetch_array(mysqli_query($con,"SELECT COMM_NAME1 FROM CCOMMON WHERE COMM_PART='S034' AND COMM_CODE='$row[d_area]'"));
							echo iconv("euckr","utf8",$airport['COMM_NAME1']);
						?>
						</td>
					</tr>
					<tr>
						<td><span class="print_hide">Deparute Date</span></td>
						<td colspan="3"><?php echo $row['d_date']?> <?php echo $row['d_timte']?>:<?php echo $row['d_minute']?></td>
					</tr>
					<tr>
						<td><span class="print_hide">Tel No.</span></td>
						<td colspan="3"><?php echo $member_data['celphone']?></td>
					</tr>
					<tr>
						<td><span class="print_hide">Code No.</span></td>
						<td><span class="print_hide">Unit Price</span></td>
						<td><span class="print_hide">Q'ty</span></td>
						<td><span class="print_hide">Amount</span></td>
					</tr>
					<tr>
						<td colspan="4" style="height:264px">
							<table>
					<?php
					$item_sql = "SELECT * FROM fm_order_item A LEFT JOIN fm_order_item_option B ON A.item_seq=B.item_seq WHERE A.order_seq = '$_GET[order_seq]'";

					$item_res = mysqli_query($con,$item_sql) or die (mysqli_error($con));
					WHILE($item = mysqli_fetch_array($item_res)){
					?>
						<tr>
							<td><?php echo $item['goods_code']?></td>
							<td><?php echo $item['price']/$item['ea']?></td>
							<td><?php echo $item['ea']?></td>
							<td><?php echo $item['price']?></td>
						</tr>
					<?php } ?>
							</table>
						</td>
					</tr>
					<tr>
						<td><span class="print_hide">TOTAL</span></td>
						<td colspan="3"><?php echo $row['original_settleprice']?></td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>
 </body>
</html>