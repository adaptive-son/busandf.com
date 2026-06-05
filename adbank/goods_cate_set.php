<?php
error_reporting(E_ALL);

ini_set("display_errors", 1);
ini_set('memory_limit','512M');
//DB연동
$db_host = "localhost";
$db_user = "root";
$db_password = "1d24D!24hd@D42f!";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);
/*
$sql = "SELECT * FROM fm_goods WHERE goods_seq !='21' or goods_seq !='25489' or goods_seq !='25488' or goods_seq !='25487' or goods_seq !='25490' or goods_seq !='24154' or goods_seq !='25486' or goods_seq !='25484' or goods_seq !='25485' or goods_seq !='25483' or goods_seq !='25482' or goods_seq !='1'";
//print_R($sql);
$res = mysqli_query($con,$sql);

WHILE($row = mysqli_fetch_array($res)){
	
	$query = "INSERT INTO fm_goods_option SET
									goods_seq = '".$row['goods_seq']."',
									code_seq = '',
									default_option='y',
									option_type='direct',
									option_title = NULL,
									option1='',
									option2='',
									option3='',
									option4='',
									option5='',
									optioncode1='',
									optioncode2='',
									optioncode3='',
									optioncode4='',
									optioncode5='',
									infomation=NULL,
									consumer_price='0.00',
									price='0.00',
									reserve_rate='0.00',
									reserve_unit='percent',
									reserve = '0.00',
									commission_rate = '100',
									tmpprice='0,0,0,0,0',
									newtype=NULL,
									color=NULL,
									zipcode=NULL,
									address_type=NULL,
									address_street=NULL,
									addressdetail=NULL,
									codedate=NULL,
									sdayinput=NULL,
									fdayinput=NULL,
									dayauto_type=NULL,
									sdayauto=NULL,
									dayauto_day=NULL,
									biztel=NULL,
									coupon_input=0,
									option_code=NULL,
									address_commission=NULL,
									fix_option_seq = NULL,
									commission_type='SACO',
									package_count=0,
									package_goods_name1='',
									package_goods_name2='',
									package_goods_name3='',
									package_goods_name4='',
									package_goods_name5='',
									package_option_seq1='0',
									package_option_seq2='0',
									package_option_seq3='0',
									package_option_seq4='0',
									package_option_seq5='0',
									package_option1='',
									package_option2='',
									package_option3='',
									package_option4='',
									package_option5='',
									package_unit_ea1='0',
									package_unit_ea2='0',
									package_unit_ea3='0',
									package_unit_ea4='0',
									package_unit_ea5='0',
									weight='0',
									option_view='Y'
	";
	//print_R($query);exit;
	//mysqli_query($con,$query);
	
}
*/


$row = 0; 
$handle = fopen("category0221.csv", "r"); 

while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) { 
	$goods_code = str_replace("-","",$data[0]);

	//해당 상품의 번호를 가지고 온다.
	$goods_no = mysqli_fetch_array(mysqli_query($con,"SELECT goods_seq FROM fm_goods WHERE goods_code='".$goods_code."'"));
	$goods_seq = $goods_no['goods_seq'];
	
	$j =1;
	for($i=1;$i<=count($data);$i++){
		if($j>1){$link=1;}
		else{$link = 0;}
		$category = $data[$i];
		//해당 카테고리에 등록되어 있는지 확인 한다.
		if($goods_seq){
			$check = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) cnt FROM fm_category_link WHERE goods_seq='".$goods_seq."' AND category='".$category."'"));
			if($check['cnt']==0){
				$query = "INSERT INTO fm_category_link SET goods_seq='".$goods_seq."',category_code='".$category."', link='".$link."',sort=0,mobile_sort=0,regist_date=now()";

				mysqli_query($con,$query);
			}
		}
		$j++;
	}

}
fclose($handle); 

?>