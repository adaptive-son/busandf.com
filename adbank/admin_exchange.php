<?php
header('Content-Type: text/html; charset=UTF-8');
include("./lib.php");

$con = connect_mysql();
$pg=$_GET['pg'];
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="ko" xml:lang="ko">
<head>
	<link rel="stylesheet" type="text/css" href="./style.css?v=<?php echo time()?>" />
	<link rel="stylesheet" type="text/css" href="/admin/skin/default/css/buttons.css?v=<?php echo time()?>" />
	<script src="/app/javascript/jquery/jquery-2.2.4.min.js"></script>
	<style>
	.can{
		background:#f5c1c7;
		color:#fff;
	}
	.com{
		background:#e3e3fb;
		color:#fff;
	}
	td,th{
		height:30px !important;
	}
	th{
		font-weight:bold;
	}
	.paging-navigation{
		width:100%;
		text-align:center;
		font-size:16px;
		color:#000;
	}
	.paging-navigation a{
		margin:10px;
		text-decoration:none;
		color:#000;
		padding:10px 10px;
		display:inline-block;
	}
	.paging-navigation b{
		padding:10px 20px;
	}
	.paging-navigation td{
		border:1px solid #DFDFDF;
		text-align:center;
	}
	.paging-navigation td.on{
		background:#DFDFDF;
	}
	fieldset, img, abbr,acronym { 
		border:0 none; 
	} 
	.blind {
		visibility: hidden;
		overflow: hidden;
		position: absolute;
		top: 0;
		left: 0;
		width: 0;
		height: 0;
		font-size: 0;
		line-height: 0
	}
	/* 로그인 입력 폼 */
	.check-login-area {
		display: none;
		position: fixed;
		top: 0;
		left: 0;
		width: 100%;
		height: 100%;
		z-index: 10000;

		background: url(./bg_01.png) repeat;
		background: -webkit-linear-gradient(transparent, transparent), url(../bg_01@2x.png) repeat;
		background: linear-gradient(transparent, transparent), url(./bg_01@2x.png) repeat;
		background-size: 1px 1px;
	}

	.check-login-box {
		display: none;
		position: absolute;
		top: 50%;
		left: 50%;
		width: 468px;
		min-height: 212px;
		margin-left: -225px;
		margin-top: -107px;
		background: #fff;
		border: 1px solid #333333;
	}

	.check-login-box h2 {
		color: #3c3c3c;
		font-size: 24px;
		line-height: 26px;
		margin-bottom: 10px;
		font-family: "NanumBarunGothicBold", "나눔바른고딕 Bold", NanumBarunGothicBold, "돋움", Dotum, sans-serif;
	}

	.check-login-box p {
		margin-bottom: 30px;
		font-family: "돋움", "dotum", dotum, sans-serif;
		font-size:14px;
	}

	.check-login-box .login-form-box {
		position: relative;
	}

	.check-login-box .login-form-box dl {
		position: relative;
		padding-left: 70px;
		margin-bottom: 5px;
		border: 0px solid red;
	}

	.check-login-box .login-form-box dl dt {
		position: absolute;
		top: 0;
		left: 0;
		height: 25px;
		line-height: 25px;
		color: #333333;
		font-size: 15px;
	}

	.check-login-box .login-form-box dl dd {
		margin: 0;
		padding: 0;
	}

	.check-login-box .login-form-box dl dd input[type="text"],
	.check-login-box .login-form-box dl dd input[type="password"],
	.check-login-box .login-form-box dl dd select{
		width: 90%;
		height: 25px;
		padding: 0 5%;
		font-size: 15px;
		border: 1px solid #dadada;
		font-family: "NanumBarunGothic", "나눔바른고딕", NanumBarunGothic, "돋움", Dotum, sans-serif;
	}


	.check-login-box .login-form-box input[type="submit"],
	.check-login-box .login-form-box input[type="button"] {		
		width: 96px;
		background: #4f68a2;
		border: 1px solid #314982;
		text-align: center;
		color: #fff;
		font-size: 16px;
		font-family: "NanumBarunGothic", "나눔바른고딕", NanumBarunGothic, "돋움", Dotum, sans-serif;
		border-radius: 0;
		-webkit-appearance: none;
		height:30px;
		line-height:30px;
	}

	.check-login-box .btn-close {
		position: absolute;
		top: 17px;
		right: 19px;
	}

	.check-login-box .btn-close img {
		display: block;
		width: 23px;
		height: 23px;
	}
	</style>
	<script>
	<?php if($pg){ ?>
	$(document).ready(function() {
		$('html, body').animate({
		scrollTop: $('#posi').offset().top
		}, 'slow');
	});
	<?php } ?>
	function print_specification(exchNo,page){
		var left = (screen.width-100)/2;
		var top = (screen.height-120)/2;
		window.open("/exchange/print_specification.php?exchNo="+exchNo+"&page="+page,'printS','left='+left+',top='+top+',toolbar=0,scrollbars=0,location=no,status=0,menubar=0,width=420,height=982');
	}

	function print_exchange(exchNo,order_seq){
		var left = (screen.width-100)/2;
		var top = (screen.height-120)/2;
		window.open("/exchange/print_admin_exchange.php?exchNo="+exchNo+"&order_seq="+order_seq,'printS','left='+left+',top='+top+',toolbar=0,scrollbars=0,location=no,status=0,menubar=0,width=480,height=982');
	}
	function showMemberDetail(order_seq,member_seq,user_name,engName,d_area,d_date,d_time,d_minute,d_ship){
		$(".check-login-area").css("display","block");
		$(".check-login-box").css("display","block");
		$("#hidden_order_seq").val(order_seq);
		$("#hidden_member_seq").val(member_seq);
		$("#user_name").val(user_name);
		$("#engName").val(engName);
		$("#d_area").val(d_area).prop("selected",true);
		$("#d_date").val(d_date);
		$("#d_time").val(d_time).prop("selected",true);
		$("#d_minute").val(d_minute).prop("selected",true);
		$("#d_ship").val(d_ship);
	}
	function window_close(){
		$(".check-login-area").css("display","none");
	}
	function check_form(f){
		if(f.user_name.value==""){
			alert("이름(한글)명은 필수 항목 입니다.");
			f.user_name.focus(); return false;
		}
		if(f.engName.value==""){
			alert("이름(영문)명은 필수 항목 입니다.");
			f.engName.focus(); return false;
		}
		if(f.d_date.value==""){
			alert("출발일은 필수 항목 입니다.");
			f.d_date.focus(); return false;
		}
		if(f.d_ship.value==""){
			alert("편명은 필수 항목 입니다.");
			f.d_ship.focus(); return false;
		}
	}
	</script>
</head>
<div>
	<h3>최근 2일 취소 리스트</h3>
	<table class="bbslist_table_style" cellspacing="0" style="width:100%;">
		<colgroup>
			<col width="8%" />
			<col width="8%" />
			<col width="6%" />
			<col width="6%" />
			<col width="*" />
			<col width="40px" />
			<col width="5%" />
			<col width="5%" />
			<col width="5%" />
			<col width="8%" />
		</colgroup>
		<thead>
			<tr>
				<th>교환권</th>
				<th>구매자</th>
				<th>여권번호</th>
				<th>출국일</th>
				<th>상품명</th>
				<th>수량</th>
				<th>교환권 종류</th>
				<th>명세표<br />출력여부</th>
				<th>교환권<br />출력여부</th>
				<th>취소교환권</th>
			</tr>
		</thead>
		<tbody>
		<?php
		$threedaysago = "30".date("ymd",strtotime("-2 day",time()));
		if($_SERVER['REMOTE_ADDR']=="112.217.216.250"){
		$sql = "SELECT * FROM fm_order_print WHERE cancel_yn='y' AND exchNo IN (SELECT exchangeNo FROM fm_order_item WHERE LEFT(canExchangeNo,8)>=$threedaysago GROUP BY ExchangeNo) ORDER BY exchNo DESC";
		}else{
		$sql = "SELECT * FROM fm_order_print WHERE cancel_yn='y' AND showYN='Y' AND exchNo IN (SELECT exchangeNo FROM fm_order_item WHERE LEFT(canExchangeNo,8)>=$threedaysago GROUP BY ExchangeNo) ORDER BY exchNo DESC";
		}
		$res = mysqli_query($con,$sql);
		WHILE($row=mysqli_fetch_array($res)){
			//구매정보 가져오기
			$order_data = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_order WHERE order_seq='{$row['order_seq']}'"));

			//구매자 정보
			$orderer = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_member WHERE member_seq='{$order_data['member_seq']}'"));

			if($orderer['member_seq']=="1"){
				$cancelYN = "Y";
			}

			//취소여부
			$cancelData = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_order_item WHERE exchangeNo='{$row['exchNo']}' AND canExchangeNo !='' GROUP BY exchangeNo"));
			//echo "SELECT * FROM fm_order_item WHERE exchangeNo='{$row['exchNo']}' AND canExchangeNo !='' GROUP BY exchangeNo";
			if($cancelData['canExchangeNo']){
				$cancelYN = "Y";
			}
		?>
		<tr>
			<td><?php echo $row['exchNo']?></td>
			<td><?php echo iconv("euckr","utf8",$orderer['user_name']);?><br /><?php echo strtoupper($orderer['engName'])?></td>
			<td><?php echo strtoupper($orderer['passportNo']);?></td>
			<td><?php echo $order_data['d_date']?></td>
			<td colspan="2">
				<table style="width:100%">
					<colgroup>
						<col width="*" />
						<col width="40px" />
					</colgroup>
				<?php
					$order_item_sql = "SELECT A.goods_name,A.goods_code,B.ea,C.ref_no FROM fm_order_item A LEFT JOIN fm_order_item_option B ON A.item_seq=B.item_seq LEFT JOIN fm_goods C ON A.goods_seq=C.goods_seq WHERE A.exchangeNo='{$row['exchNo']}'";
					$order_item_res = mysqli_query($con,$order_item_sql);
					$item_cnt=0;
					WHILE($order_item=mysqli_fetch_array($order_item_res)){
						
				?>
					<tr>
						<td style="text-align:left;padding:5px 3px">
						<span style="color:red"><?php echo $order_item['goods_code']?> - <?php echo $order_item['ref_no']?></span><br />
						<span style="font-weight:bold;"><?php echo iconv("euckr","utf8",$order_item['goods_name'])?></span>
						</td>
						<td><?php echo $order_item['ea']?></td>
					</tr>
				<?php
						$item_cnt++;
					}
				?>
				</table>
			</td>
			<td>
			<?php 
			if($row['tosanYN']=="Y") echo "토산";
			else echo "외산";

			if($row['waterTy']=="1")echo "(액체류)";
			?>
			</td>
			<td>
				<?php 
				if($row['print_yn']=="N") echo "미출력";
				else echo "출력완료";
				?>
			</td>
			
			<td>
				<?php 
				if($row['print1_yn']=="N") echo "미출력";
				else echo "출력완료";
				?>
			</td>
			
			<td><?php echo $cancelData['canExchangeNo']?></td>
		</tr>		
		<?php
		}
		?>
		</tbody>
	</table>
	
	<h3 id="posi" style="margin-top:50px;">주문내역</h3>
	<div style="text-align:right;posistion:relative;margin-bottom:10px;">
	<span style="background:#f5c1c7;padding:10px; font-size:11px;">취소</span>&nbsp;&nbsp;
	<span style="background:#e3e3fb;padding:10px; font-size:11px">인도</span>
	</div>
	<table class="bbslist_table_style" cellspacing="0" style="width:100%;">
		<colgroup>
			<col width="8%" />
			<col width="8%" />
			<col width="6%" />
			<col width="6%" />
			<col width="*" />
			<col width="40px" />
			<col width="5%" />
			<col width="5%" />
			<col width="5%" />
			<col width="5%" />
			<col width="5%" />
			<col width="8%" />
		</colgroup>
		<thead>
			<tr>
				<th rowspan="2">교환권</th>
				<th rowspan="2">구매자</th>
				<th rowspan="2">여권번호</th>
				<th rowspan="2">출국일</th>
				<th colspan="2">주문상품</th>
				<th rowspan="2">교환권 종류</th>
				<th colspan="2">명세표</th>
				<th colspan="2">교환권</th>
				<th rowspan="2">취소교환권</th>
			</tr>
			<tr>
				<th style="border-left: 1px solid #e0e0e0;border-top:none;">상품명</th>
				<th>수량</th>
				<th>명세표출력</th>
				<th>출력여부</th>
				<th>교환권출력</th>
				<th>출력여부</th>
			</tr>
		</thead>
		<tbody>
<?php

if($_SERVER['REMOTE_ADDR']=="112.217.216.250"){
	$sql = "SELECT * FROM fm_order_print WHERE exchNo NOT IN (SELECT canExchangeNo FROM fm_order_item WHERE canExchangeNo !='' GROUP BY canExchangeNo ) ORDER BY print_seq DESC";
	}else{
		$sql = "SELECT * FROM fm_order_print WHERE showYN='Y' AND exchNo NOT IN (SELECT canExchangeNo FROM fm_order_item WHERE canExchangeNo !='' GROUP BY canExchangeNo ) ORDER BY print_seq DESC";
	}
//echo $sql;
$cm_nCount = 10;

$result = mysqli_query($con,$sql);
$nTotalCount = mysqli_num_rows($result);

$nPage = ceil($nTotalCount / $cm_nCount);

if ($pg == "") $pg = 1;
$nFrom = ($pg - 1) * $cm_nCount;

$sql .= " limit $nFrom, $cm_nCount";
$res = mysqli_query($con,$sql);


WHILE($row=mysqli_fetch_array($res)){
	//print_R($row);
	$button = "Y";
	$tr_style = "";
	//구매정보 가져오기
	$order_data = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_order WHERE order_seq='{$row['order_seq']}'"));

	//구매자 정보
	$orderer = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_member WHERE member_seq='{$order_data['member_seq']}'"));
/*
	if($orderer['member_seq']=="1"){
		$tr_style = "can";
		$button = "N";
	}
*/	
	//취소여부
	$cancelData = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_order_item WHERE exchangeNo='{$row['exchNo']}' AND canExchangeNo !='' GROUP BY exchangeNo"));
	if($cancelData['canExchangeNo']){
		$tr_style = "can";
		$button = "N";
	}

	if($order_data['step']==75) {
		$tr_style = "com";
		$button = "N";
	}
	
?>
		<tr class="<?php echo $tr_style?>">
			<td>
				<?php echo $row['exchNo']?><br />	
				<span class="btn small gray"><button type="button" onclick="showMemberDetail('<?php echo $row['order_seq']?>','<?php echo $order_data['member_seq']?>', '<?php echo iconv("euckr","utf8",$orderer['user_name']);?>','<?php echo strtoupper($orderer['engName'])?>','<?php echo $order_data['d_area']?>','<?php echo $order_data['d_date']?>','<?php echo $order_data['d_time']?>','<?php echo $order_data['d_minute']?>','<?php echo $order_data['d_ship']?>')">정보수정</button></span>
			</td>
			<td>
			<?php
				if($row['exchNo']=="3025112488880001"){
			?>
				유애림<br />YOO AERIM
			<?php }else{ ?>
			<?php echo iconv("euckr","utf8",$orderer['user_name']);?>
			<br />
			<?php echo strtoupper($orderer['engName'])?>
			<?php } ?>
			</td>
			<td><?php echo strtoupper($orderer['passportNo']);?></td>
			<td><?php echo $order_data['d_date']?></td>
			<td colspan="2">
				<table style="width:100%">
					<colgroup>
						<col width="*" />
						<col width="40px" />
					</colgroup>
				<?php
					$order_item_sql = "SELECT A.goods_name,A.goods_code,B.ea,C.ref_no FROM fm_order_item A LEFT JOIN fm_order_item_option B ON A.item_seq=B.item_seq LEFT JOIN fm_goods C ON A.goods_seq=C.goods_seq WHERE A.exchangeNo='{$row['exchNo']}'";
					$order_item_res = mysqli_query($con,$order_item_sql);
					$item_cnt=0;
					WHILE($order_item=mysqli_fetch_array($order_item_res)){
				?>
					<tr>
						<td style="text-align:left;padding:5px 3px">
						<span style="color:red"><?php echo $order_item['goods_code']?> - <?php echo $order_item['ref_no']?></span><br />
						<span style="font-weight:bold;"><?php echo iconv("euckr","utf8",$order_item['goods_name'])?></span>
						</td>
						<td><?php echo $order_item['ea']?></td>
					</tr>
				<?php
						$item_cnt++;
					}
				?>
				</table>
			</td>
			<td>
			<?php 
			if($row['tosanYN']=="Y") echo "토산";
			else echo "외산";

			if($row['waterTy']=="1")echo "(액체류)";
			?>
			</td>
			<td>
				<?php 
				if($row['print_yn']=="N") echo "미출력";
				else echo "출력완료";
				?>
			</td>
			<td>
			<?php
			//if($button=="Y"){
			$total = ceil($item_cnt/8);
				for($i=1;$i<=$total;$i++){
			?>
			<span class="btn small gray"><button type="button" onclick="print_specification('<?php echo $row['exchNo']?>',<?php echo $i?>)">명세표<?php echo $i?></button></span>
			<?php }
			//} ?>
			</td>
			<td>
				<?php 
				if($row['print1_yn']=="N") echo "미출력";
				else echo "출력완료";
				?>
			</td>
			<td>
			<?php
			//if($button=="Y"){
			?>
			<span class="btn small gray"><button type="button" onclick="print_exchange('<?php echo $row['exchNo'];?>','<?php echo $row['order_seq'];?>')">교환권</button></span>
			<?php
				//}
			?>
			</td>
			<td><?php echo $cancelData['canExchangeNo']?></td>
		</tr>
<?php
}
?>
		</tbody>
	</table>
	<div class="paging-navigation" style="margin: 30px 0px;">
		<?php
		echo " ".pageListing($pg, $nPage, $cm_nCount, '?pg=')." ";
		?>
	</div>
</div>

<div class="check-login-area">
	<div class="check-login-box">
		<form action="./updateMember.php" method="post" id="f1" name="f1" onsubmit="return check_form(this)">
		<input type="hidden" name="order_seq" id="hidden_order_seq" value="" />
		<input type="hidden" name="member_seq" id="hidden_member_seq" value="" />
		<input type="hidden" name="pg" id="pg" value="<?php echo $pg?>" />
			<fieldset>
				<legend class="blind">정보수정</legend>
				<h2>
					정보수정
				</h2>
				<!-- 로그인 입력 폼 -->
				<div class="login-form-box">
					<dl>
						<dt>
							<label for="user_name">
								이름(한글)
							</label>
						</dt>
						<dd>
							<input type="text" id="user_name" name="user_name">
						</dd>
					</dl>
					<dl>
						<dt>
							<label for="engName">
								이름(영문)
							</label>
						</dt>
						<dd>
							<input type="text" id="engName" name="engName">
						</dd>
					</dl>
					<dl>
						<dt>
							<label for="d_area">
								출발지
							</label>
						</dt>
						<dd>
							<select name="d_area" id="d_area">
								<option value="03">김해공항</option>
								<option value="16">인천국제공항(T1 서편)</option>
								<option value="50">인천국제공항(T2)</option>
							</select>
						</dd>
					</dl>
					<dl>
						<dt>
							<label for="d_date">
								출국일시
							</label>
						</dt>
						<dd>
							<input type="text" style="width:110px" id="d_date" name="d_date" class="datepicker hasDatepicker" value="">
							<select id="d_time" name="d_time" style="width:100px">
								<option value="00">00시</option>
								<option value="01">01시</option>
								<option value="02">02시</option>
								<option value="03">03시</option>
								<option value="04">04시</option>
								<option value="05">05시</option>
								<option value="06">06시</option>
								<option value="07">07시</option>
								<option value="08">08시</option>
								<option value="09">09시</option>
								<option value="10">10시</option>
								<option value="11">11시</option>
								<option value="12">12시</option>
								<option value="13">13시</option>
								<option value="14">14시</option>
								<option value="15">15시</option>
								<option value="16">16시</option>
								<option value="17">17시</option>
								<option value="18">18시</option>
								<option value="19">19시</option>
								<option value="20">20시</option>
								<option value="21">21시</option>
								<option value="22">22시</option>
								<option value="23">23시</option>
							</select>
							<select id="d_minute" name="d_minute" style="width:100px">
								<option value="00">00분</option>
								<option value="05">05분</option>
								<option value="10">10분</option>
								<option value="15">15분</option>
								<option value="20">20분</option>
								<option value="25">25분</option>
								<option value="30">30분</option>
								<option value="35">35분</option>
								<option value="40">40분</option>
								<option value="45">45분</option>
								<option value="50">50분</option>
								<option value="55">55분</option>
							</select>
						</dd>
					</dl>
					<dl>
						<dt>
							<label for="d_ship">
								편명
							</label>
						</dt>
						<dd>
							<input type="text" id="d_ship" name="d_ship">
						</dd>
					</dl>
					<div style="padding: 0 auto; text-align:center">
						<input type="submit" id="btns-list-login" name="" title="수정" value="수정" >
					</div>
				</div>
			</fieldset>
		</form>
		<a href="#none" onclick="javascript:window_close();" class="btn-close">
			<img src="./btn_close@2x.gif" alt="로그인 창 닫기">
		</a>
	</div>
</div>