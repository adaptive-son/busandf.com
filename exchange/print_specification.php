<?php
/**
**신규 주문 인쇄화면.
**/
include('../adbank/lib.php');

$page = $_GET['page'];

if(!$page) $page=1;

$pCnt= 8;
$limit_start = ($page-1)*$pCnt;
$limit_end = $page*$pCnt;

$con = connect_mysql();
mysqli_set_charset($con,"utf8");
$exchNo = mysqli_real_escape_string($con, $_GET['exchNo'] ?? '');
//해당 상품의 정보를 가지고 온다.
$sql = "SELECT * FROM fm_order_item A left join fm_order_item_option B on A.item_seq=B.item_seq WHERE A.exchangeNo = '$exchNo' AND goods_type='goods'";
$totalitemDatares = mysqli_query($con,$sql);
WHILE($totalitemData = mysqli_fetch_array($totalitemDatares)){
	$item_price = $totalitemData['price'];
	$totQty = $totQty + $totalitemData['ea'];
	$total_price= $total_price + ( $item_price * $totalitemData['ea']);
	$totDc = $totDc + (($totalitemData['ea']*$totalitemData['org_price']) - ($totalitemData['ea'] * $totalitemData['price']));
}

$total_data = mysqli_num_rows(mysqli_query($con,$sql));
$total_page = ceil($total_data/$pCnt);

$sql .= " LIMIT $limit_start,$limit_end";

$res = mysqli_query($con,$sql);
$itemArr = [];
WHILE($itemData = mysqli_fetch_array($res)){
	$itemArr[] = $itemData;
	$order_seq = $itemData['order_seq'];
}


$key = DB_AES_KEY;

// 템플릿 설정 로드
$_tr = @mysqli_query($con, "SELECT * FROM fm_doc_template WHERE tmpl_type='specification' AND is_active=1 LIMIT 1");
$tmpl = ($_tr && mysqli_num_rows($_tr) > 0) ? mysqli_fetch_assoc($_tr) : [];
$tmpl += ['company_name'=>'부산면세점', 'doc_title'=>'면세품 명세표', 'paper_width'=>378, 'show_barcode'=>1, 'footer_text'=>''];

$order_data = mysqli_fetch_array(mysqli_query($con,"SELECT *,
	COALESCE(AES_DECRYPT(UNHEX(d_area),   '$key'), d_area)   AS d_area,
	COALESCE(AES_DECRYPT(UNHEX(d_date),   '$key'), d_date)   AS d_date,
	COALESCE(AES_DECRYPT(UNHEX(d_time),   '$key'), d_time)   AS d_time,
	COALESCE(AES_DECRYPT(UNHEX(d_minute), '$key'), d_minute) AS d_minute,
	COALESCE(AES_DECRYPT(UNHEX(d_ship),   '$key'), d_ship)   AS d_ship
	FROM fm_order WHERE order_seq='$order_seq'"));

//회원 정보를 받아온다.
if($order_data['gubun']=="dutyful"){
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
					FROM fm_member WHERE member_seq='$order_data[member_seq]'"));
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
				FROM fm_member WHERE member_seq='$order_data[member_seq]'"));
}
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
  <title><?php echo htmlspecialchars($tmpl['doc_title'], ENT_QUOTES, 'UTF-8')?></title>
	<style>
		@font-face {
			font-family: epson1; 
			src: url('/data/skin/beauty_nature_gls/fonts/dot/epson1.TTF') format('ttf')
		}
		body{
			font-family:"명조";
			margin:0px; padding:0px;	font-size:14px;
		}
		#content{
			width:<?php echo (int)$tmpl['paper_width']?>px;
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
		console.log('[spec] info_print() 시작');
		$(".print_hide").hide();
		var _reloader = window.opener || (window.parent && window.parent.opener) || null;
		var exchNo    = "<?php echo htmlspecialchars($exchNo, ENT_QUOTES, 'UTF-8')?>";
		console.log('[spec] exchNo:', exchNo, '| _reloader:', _reloader);
		var params = "exchangeNo=" + exchNo;
		console.log('[spec] AJAX 요청 → /adbank/ajax/ajax_getExchange_status.php?' + params);
		$.ajax({
			type: "GET",
			url: "/adbank/ajax/ajax_getExchange_status.php",
			data: params,
			success: function(res) {
				console.log('[spec] AJAX 성공 응답:', res);
			},
			error: function(xhr, status, err) {
				console.error('[spec] AJAX 오류:', status, err, xhr.responseText);
			},
			complete: function(){
				console.log('[spec] AJAX complete → 부모창 새로고침');
				if (_reloader) _reloader.location.reload();
			}
		});
		var initBody = document.body.innerHTML;
		window.onbeforeprint = function () {
			document.body.innerHTML = document.getElementById("content").innerHTML;
		}
		window.onafterprint = function () {
			document.body.innerHTML = initBody;
			window.close();
		}
		window.print();
	}
	</script>
 </head>

 <body>
	<button onclick="info_print()" style="border:1px solid #DFDFDF;padding:10px 20px;background:none;cursor:pointer">인쇄</button>
	<div id="content">
		<div style="height:90px; line-height:90px;"><span style="display:block;border:2px solid blue;text-align:center;font-family:dotum" class="print_hide">바코드 영역</span></div>
		<div id="contents-box">
			<table style="100%">
				<colgroup>
					<col width="20%" /><col width="30%"/><col width="20%"/></col width="30%" />
				</colgroup>
				<tbody>
					<tr>
						<td colspan="4" height="65px"><span class="print_hide">명세표</span></td>
					</tr>
					<tr>
						<td><span class="print_hide">Bill No.</span></td>
						<td colspan="3"><?php echo htmlspecialchars(substr($exchNo,0,2).'–'.substr($exchNo,2,6).'–'.substr($exchNo,8,4).'–'.substr($exchNo,12,4), ENT_QUOTES, 'UTF-8')?></td>
					</tr>
					<tr>
						<td><span class="print_hide">Name</span></td>
						<td style="font-size:10px">
							<?php
							if($_GET['exchNo']=="3025112488880001"){
								echo "YOO AERIM";
							}else{
								echo strtoupper($member_data['engName']);
							}
							?>
						</td>
						<td><span class="print_hide">DoB</span></td>
						<td>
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
						<td><span class="print_hide">Passport No</span></td>
						<td>
							<?php
							if($_GET['exchNo']=="3025112488880001"){
								echo "M413J9661";
							}else{
								echo strtoupper($member_data['passportNo']);
							}
							?>
						</td>
						<td><span class="print_hide">Nationality</span></td>
						<td><?php echo $member_data['nationality']?>&nbsp;&nbsp;<?php if($_GET['exchNo']=="3025112688880002" || $_GET['exchNo']=="3026061088880003"){echo "MALE";}else{echo strtoupper($member_data['sex']);}?></td>
					</tr>
					<tr>
						<td><span class="print_hide">Flight No.</span></td>
						<td><?php echo $order_data['d_ship']?></td>
						<td style="font-size:10px"><span class="print_hide">Airport</span></td>
						<td>
						<?php
						$airport = mysqli_fetch_array(mysqli_query($con,"SELECT COMM_NAME1 FROM CCOMMON WHERE COMM_PART='S034' AND COMM_CODE='$order_data[d_area]'"));
							echo $airport['COMM_NAME1'];
						?>
						</td>
					</tr>
					<tr>
						<td><span class="print_hide">Deparute Date</span></td>
						<td colspan="3">
							<?php echo $order_data['d_date']?>
							(<?php
							$week = array("일","월","화","수","목","금","토");
							$weekend = $week[date('w',strtotime($order_data['d_date']))];
							$yoil = date('w',strtotime($order_data['d_date']));
							echo $weekend;
							?>)
							<?php echo $order_data['d_time']?>:<?php echo $order_data['d_minute']?></td>
					</tr>
					<tr>
						<td><span class="print_hide">Tel No.</span></td>
						<td colspan="3">
						<?php
						
						if($_GET['exchNo']=="3025123188880001"){?>
							01038784506&nbsp;&nbsp;&nbsp;
							[23:35:39]&nbsp;&nbsp;&nbsp;
						<?php }else if($_GET['exchNo']=="3025122988880001"){?>
							01082258525&nbsp;&nbsp;&nbsp;
							[17:07:41]&nbsp;&nbsp;&nbsp;
						<?php }else if($_GET['exchNo']=="3026061088880003"){?>
							01038734119&nbsp;&nbsp;&nbsp;
							[14:05:00]&nbsp;&nbsp;&nbsp;
						<?php }else{ ?>
						<?php echo str_replace("-","",$member_data['cellphoneNew'])?>
							&nbsp;&nbsp;&nbsp;[<?php echo substr($order_data['regist_date'],-8)?>]&nbsp;&nbsp;&nbsp;
						<?php } ?>
						
						<?php
						//도착지 정보 확인 
						$arrival = mysqli_fetch_array(mysqli_query($con,"SELECT CC.COMM_NAME1 FROM SPLANEM SP LEFT JOIN CCOMMON CC ON SP.DESTPLC=CC.COMM_CODE  WHERE PLANENM='".$order_data['d_ship']."' AND STRPLC='".$order_data['d_area']."' AND STRTIME='".$order_data['d_time'].$order_data['d_minute']."'"));
						
						echo $arrival['COMM_NAME1'];
						?>
						</td>
					</tr>
					
					<tr>
						<td style="height:60px;"><span class="print_hide">Code No.</span></td>
						<td><span class="print_hide">Unit Price</span></td>
						<td><span class="print_hide">Q'ty/<br />DC</span></td>
						<td><span class="print_hide">Amount</span></td>
					</tr>
					<tr>
						<td colspan="4" style="height:200px" valign="top">
							<table width="100%" style="border-spacing:0">
							<colgroup>
								<col width="25%" /><col width="25%"/><col width="25%"/></col width="25%" />
							</colgroup>
							<tbody>
							<?php
							foreach($itemArr as $item){
								$ref = mysqli_fetch_array(mysqli_query($con,"SELECT ref_no FROM fm_goods WHERE goods_code='{$item['goods_code']}'"));
								
								$item_price = $item['price']*$item['ea'];
								
							?>
								<tr style="height:12px">
									<td style="font-size:13px;height:12px;"><?php echo $item['goods_code']?></td>
									<td style="text-align:right;font-size:13px"><?php echo $item['org_price']?>  </td>
									<td style="text-align:right;font-size:13px">
										<?php echo $item['ea']?> / <?php echo ($item['org_price']*$item['ea']) - ($item['price']*$item['ea']) ?>
										
									</td>
									<td style="text-align:right;font-size:13px"><?php echo $item_price?></td>
								</tr>
								<tr style="height:12px;">
									<td colspan="4" style="height:12px;"><div style="font-size:15px"><?php echo $item['goods_name']?></div></td>
								</tr>
							<?php } ?>
							</tbody>
							</table>
						</td>
					</tr>
					<?php
					if($page==$total_page){ 
					?>
					<tr>
						<td></td>
						<td style="font-size:11pt;"><?php echo $totQty?></td>
						<td style="font-size:11pt;"><?php echo $totDc?></td>
						<td style="font-size:11pt;"><?php echo $total_price?></td>
					</tr>
					<?php } ?>
				</tbody>
			</table>
		</div>
	</div>
 </body>
</html>