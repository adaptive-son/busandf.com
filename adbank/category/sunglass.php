<?php
error_reporting(E_ALL);

ini_set("display_errors", 1);
ini_set('memory_limit','512M');
//DB����
$db_host = "localhost";
$db_user = "bsdf";
$db_password = "1d24D!24hd@D42f";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);

$sql = "SELECT * FROM fm_goods WHERE BRANDCD='300076'";
$res = mysqli_query($con,$sql);

while ($row=mysqli_fetch_array($res)) { 

		$goods_code = $row['goods_code'];

		//�ش� ��ǰ�� ��ȣ�� ������ �´�.
		$goods_seq = $row['goods_seq'];
		
		$category='0002';

			//�ش� ī�װ���� ��ϵǾ� �ִ��� Ȯ�� �Ѵ�.
			if($goods_seq){
				//$check1 = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) cnt FROM fm_category_link WHERE goods_seq='".$goods_seq."' AND category_code='0003'"));
				//$check2 = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) cnt FROM fm_category_link WHERE goods_seq='".$goods_seq."' AND category_code='00040004'"));
				$check = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) cnt FROM fm_category_link WHERE goods_seq='".$goods_seq."' AND category_code='".$category."'"));
				if($check1['cnt']==0){
					$query = "INSERT INTO fm_category_link SET goods_seq='".$goods_seq."',category_code='0003', link='".$link."',sort=0,mobile_sort=0,regist_date=now()";

					mysqli_query($con,$query);
				}
/*
				if($check2['cnt']==0){
					$query = "INSERT INTO fm_category_link SET goods_seq='".$goods_seq."',category_code='00030001', link='".$link."',sort=0,mobile_sort=0,regist_date=now()";

					mysqli_query($con,$query);
				}
*/
				if($check['cnt']==0){
					$query = "INSERT INTO fm_category_link SET goods_seq='".$goods_seq."',category_code='".$category."', link='".$link."',sort=0,mobile_sort=0,regist_date=now()";

					mysqli_query($con,$query);
				}
			}
		

}


?>