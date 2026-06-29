<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set('memory_limit','512M');

$brand = "0705";

//DB연동
$db_host = "localhost";
$db_user = "bsdf";
$db_password = "1d24D!24hd@D42f";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);


$dir = "/home/waykiki/data/goods/1/2019/07/".$brand;

$handle = opendir($dir);
WHILE(false !== ($filename=readdir($handle))){
 
    // 파일인 경우만 목록에 추가한다.
    if(is_file($dir . "/" . $filename)){
        $files[] = $filename;
    }
}
 
// 핸들 해제 
closedir($handle);

// 정렬, 역순으로 정렬하려면 rsort 사용
sort($files);
 $i=0;
// 파일명을 출력한다.
foreach ($files as $f) {
	//print_R($f);exit;
	//해당 제품 만큼 
	$file_array = explode(".",$f);
	$goods_code_array = explode("_",$file_array[0]);
	$goods_code = $goods_code_array[0];
	$goods_code = str_replace("-","",$goods_code);
	$goods_code = substr($goods_code,0,13);

	//등록된 이미지가 있는지 없는지 체크한다.
	$check_img=mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_goods WHERE goods_code='$goods_code'"));
	//echo $goods_code;

	//if($check_img['goods_view']=='notLook'){
		//해당 상품을 goods_seq를 받아 온다.
		$goods_sql = "SELECT goods_seq FROM fm_goods WHERE goods_code='".$goods_code."'";
		$goods_res = mysqli_query($con,$goods_sql);

		$goods_data = mysqli_fetch_array($goods_res);
		$goods_seq = $goods_data['goods_seq'];
if($goods_seq) $i++;
		mysqli_query($con,"UPDATE fm_goods SET goods_view='look' WHERE goods_seq='".$goods_seq."'");

		//기존에 등록된 이미지가 있는지 찾는다.
		$image_data_sql1 = "SELECT * FROM fm_goods_image WHERE goods_seq='".$goods_seq."' AND image_type='large'";
		$image_data_res1 = mysqli_query($con,$image_data_sql1);
		$image_data1= mysqli_num_rows($image_data_res1);

		$cut_number_large = $image_data1 +1;


		$image_data_sql2 = "SELECT * FROM fm_goods_image WHERE goods_seq='".$goods_seq."' AND image_type='view'";
		$image_data_res2 = mysqli_query($con,$image_data_sql2);
		$image_data2= mysqli_num_rows($image_data_res2);

		$cut_number_view = $image_data2 +1;

		$image_data_sql3 = "SELECT * FROM fm_goods_image WHERE goods_seq='".$goods_seq."' AND image_type='list1'";
		$image_data_res3 = mysqli_query($con,$image_data_sql3);
		$image_data3= mysqli_num_rows($image_data_res3);

		$cut_number_list1 = $image_data3 +1;

		$image_data_sql4 = "SELECT * FROM fm_goods_image WHERE goods_seq='".$goods_seq."' AND image_type='list2'";
		$image_data_res4 = mysqli_query($con,$image_data_sql4);
		$image_data4= mysqli_num_rows($image_data_res4);

		$cut_number_list2 = $image_data4 +1;

		$image_data_sql5 = "SELECT * FROM fm_goods_image WHERE goods_seq='".$goods_seq."' AND image_type='thumbView'";
		$image_data_res5 = mysqli_query($con,$image_data_sql5);
		$image_data5= mysqli_num_rows($image_data_res5);

		$cut_number_thumbView = $image_data5 +1;

		$image_data_sql6 = "SELECT * FROM fm_goods_image WHERE goods_seq='".$goods_seq."' AND image_type='thumbCart'";
		$image_data_res6 = mysqli_query($con,$image_data_sql6);
		$image_data6= mysqli_num_rows($image_data_res6);

		$cut_number_thumbCart = $image_data6 +1;

		$image_data_sql7 = "SELECT * FROM fm_goods_image WHERE goods_seq='".$goods_seq."' AND image_type='thumbScroll'";
		$image_data_res7 = mysqli_query($con,$image_data_sql7);
		$image_data7= mysqli_num_rows($image_data_res7);

		$cut_number_thumbScroll = $image_data7 +1;


		$image = "/data/goods/1/2019/07/".$brand."/".$f;
		$query1 = "INSERT INTO fm_goods_image SET
										goods_seq = '".$goods_seq."',
										cut_number = '".$cut_number_large."',
										image_type = 'large',
										image = '".$image."',
										match_color = '',
										label = NULL
		";
		mysqli_query($con,$query1);
		
		$query2 = "INSERT INTO fm_goods_image SET
										goods_seq = '".$goods_seq."',
										cut_number = '".$cut_number_view."',
										image_type = 'view',
										image = '".$image."',
										match_color = '',
										label = NULL
		";
		mysqli_query($con,$query2);

		$query3 = "INSERT INTO fm_goods_image SET
										goods_seq = '".$goods_seq."',
										cut_number = '".$cut_number_list1."',
										image_type = 'list1',
										image = '".$image."',
										match_color = '',
										label = NULL
		";
		mysqli_query($con,$query3);

		$query4 = "INSERT INTO fm_goods_image SET
										goods_seq = '".$goods_seq."',
										cut_number = '".$cut_number_list2."',
										image_type = 'list2',
										image = '".$image."',
										match_color = '',
										label = NULL
		";
		mysqli_query($con,$query4);

		$query5 = "INSERT INTO fm_goods_image SET
										goods_seq = '".$goods_seq."',
										cut_number = '".$cut_number_thumbView."',
										image_type = 'thumbView',
										image = '".$image."',
										match_color = '',
										label = NULL
		";
		mysqli_query($con,$query5);

		$query6 = "INSERT INTO fm_goods_image SET
										goods_seq = '".$goods_seq."',
										cut_number = '".$cut_number_thumbCart."',
										image_type = 'thumbCart',
										image = '".$image."',
										match_color = '',
										label = NULL
		";
		mysqli_query($con,$query6);

		$query7 = "INSERT INTO fm_goods_image SET
										goods_seq = '".$goods_seq."',
										cut_number = '".$cut_number_thumbScroll."',
										image_type = 'thumbScroll',
										image = '".$image."',
										match_color = '',
										label = NULL
		";
		mysqli_query($con,$query7);
	//}
} 
echo $i;
?>