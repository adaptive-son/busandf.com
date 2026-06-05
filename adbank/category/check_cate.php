<?php
	error_reporting(E_ALL);

	ini_set("display_errors", 1);
	ini_set('memory_limit','512M');
	include('./lib.php');
	$con = connect_mysql();

	$sql = "SELECT * FROM fm_category order By id ASC";
	$res = mysqli_query($con,$sql);
	WHILE($row=mysqli_fetch_array($res)){
		$count = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) as cnt FROM fm_category_link A LEFT JOIN fm_goods B ON A.goods_seq=B.goods_seq WHERE A.category_code='".$row['category_code']."' AND B.goods_view='look'"));

		$check = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) as cnt FROM fm_count WHERE kind='category' AND code='".$row['category_code']."'"));



		if($check['cnt']>0){
			$query = "UPDATE fm_count SET totalcount='".$count['cnt']."' WHERE kind='category' AND code='".$row['category_code']."'";
		}else{
			$query = "INSERT INTO fm_count SET kind='category', code='".$row['category_code']."' , totalcount='".$count['cnt']."'";
		}
		mysqli_query($con,$query) or die(mysqli_error($con));
	}