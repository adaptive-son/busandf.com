<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set('memory_limit','512M');

	include('../lib.php');
	include('../ora11g_conn.php');

	$odb = new ora11g();
	$odb->con();
$goods_cd = array(
 '2150119002215'
);

foreach($goods_cd as $data){

	$sql = "SELECT * FROM SSPMAST WHERE JUMCD='30' AND SPCODE='$data'";

	$rows = $odb->querys($sql);
	$i=0;

	//mysql 연동
	$con = connect_mysql();
	$i=0;
	foreach($rows as $row){
		$price = $row['JS_MAEGA_D'];

		if($row['HS_MAEGA_D']>0){
			$consumer_price = $row['HS_MAEGA_D'];
		}else{
			$consumer_price = $price;
		}
		$goods_code = $row['SPCODE'];

		$goods_seq = mysqli_fetch_array(mysqli_query($con,"SELECT goods_seq FROM fm_goods WHERE goods_code='".$goods_code."'"));
		$goods_seq = $goods_seq['goods_seq'];

		//옵션 상품에 대한 내용을 넣는다.
		$check_option = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_goods_option WHERE goods_seq='$goods_seq'"));

		//업데이트 하기
		$query = "UPDATE fm_goods SET
										default_consumer_price = '".$consumer_price."',
										default_price = '".$price."'
									WHERE goods_code = '".$goods_code."'
		";

		mysqli_query($con,$query) or die(mysqli_error($con));
		
		if($check_option['option_seq']){
			$query2 = "UPDATE fm_goods_option SET
												consumer_price = '".$consumer_price."',
												price = '".$price."'
											WHERE goods_seq = '".$goods_seq."'
		";

		}else{
			$query2 = "INSERT INTO fm_goods_option SET
												goods_seq = '".$goods_seq."',
												default_option = 'Y',
												consumer_price = '".$consumer_price."',
												price = '".$price."',
												reserve_rate='0.00',
												reserve_unit='percent',
												reserve = '0.00',
												commission_rate='100',
												tmpprice = '0,0,0,0,0,',
												coupon_input='0',
												commission_type='SACO',
												package_count='0',
												package_option_seq1='0',
												package_option_seq2='0',
												package_option_seq3='0',
												package_option_seq4='0',
												package_option_seq5='0',
												package_unit_ea1='0',
												package_unit_ea2='0',
												package_unit_ea3='0',
												package_unit_ea4='0',
												package_unit_ea5='0',
												weight='0',
												option_view='Y'
		";
		}
		mysqli_query($con,$query2)or die(mysqli_error($con));
		$i++;
		
	}
}
?>