<?php
error_reporting(E_ALL);

ini_set("display_errors", 1);
ini_set('memory_limit','512M');
//DB연동
$db_host = "localhost";
$db_user = "bsdf";
$db_password = "1d24D!24hd@D42f";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);

$row = 0; 
$handle = fopen("cosme.csv", "r"); 

while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) { 
	if($row>0){
		$goods_code = str_replace("-","",$data[0]);

		//해당 상품의 번호를 가지고 온다.
		$goods_no = mysqli_fetch_array(mysqli_query($con,"SELECT goods_seq FROM fm_goods WHERE goods_code='".$goods_code."'"));
		$goods_seq = $goods_no['goods_seq'];
		
		$j =1;
		for($i=1;$i<=count($data);$i++){
			
			$link=1;
			$category = $data[$i];

			//해당 카테고리에 등록되어 있는지 확인 한다.
			if($goods_seq){
				$check = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) cnt FROM fm_category_link WHERE goods_seq='".$goods_seq."' AND category_code='".$category."'"));

				if($check['cnt']==0){
					$query = "INSERT INTO fm_category_link SET goods_seq='".$goods_seq."',category_code='".$category."', link='".$link."',sort=0,mobile_sort=0,regist_date=now()";

					mysqli_query($con,$query);
				}
			}
			$j++;
		}
	}
$row++;
}
fclose($handle); 

?>