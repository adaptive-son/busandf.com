<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);

ini_set('memory_limit','512M');

//DB����
$db_host = "localhost";
$db_user = "bsdf";
$db_password = "1d24D!24hd@D42f";
$db_name = "bsdf";

$BRANDCD='500168';

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);
mysqli_set_charset($con,"utf8");
$sql = "SELECT * FROM SSPMAST WHERE BRANDCD='$BRANDCD'";
$res = mysqli_query($con,$sql);
$i =1;
WHILE($row=mysqli_fetch_array($res)){

	$brand_data= mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_brand WHERE erp_code='".$BRANDCD."'"));

	$goods_data = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_goods WHERE goods_code='".$row['SPCODE']."'"));

	//�ش� �귣�尡 �ִ��� ������ Ȯ���Ѵ�.
	$check = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) as cnt FROM fm_brand_link WHERE goods_seq='".$goods_data['goods_seq']."' AND category_code='".$brand_data['category_code']."'"));

	if($check['cnt']==0){
		//�귣�� ���� Ȯ��
		$brand_count=mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_count WHERE kind='brand' AND code='".$brand_data['category_code']."'"));

		if($brand_count['totalcount']){
			$cnt_query = "UPDATE fm_count SET totalcount = totalcount+1 WHERE kind='brand' and code='".$brand_data['category_code']."'";

		}else{
			$cnt_query = "INSERT INTO fm_count SET kind='brand', code='".$brand_data['category_code']."', totalcount=1";
		}
		mysqli_query($con,$cnt_query) or die(mysqli_error($con));


		$query = "INSERT INTO fm_brand_link SET
										goods_seq = '".$goods_data['goods_seq']."',
										category_code = '".$brand_data['category_code']."',
										link=0,
										regist_date=now()
		";
		mysqli_query($con,$query)or die(mysqli_error($con));
		
	}

	$i++;
}
?>