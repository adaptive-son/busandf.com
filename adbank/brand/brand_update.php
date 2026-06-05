<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);

ini_set('memory_limit','512M');

//DB¿¬µ¿
$db_host = "localhost";
$db_user = "root";
$db_password = "1d24D!24hd@D42f";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);

$sql = "SELECT * FROM SJUMBRD";
$res = mysqli_query($con,$sql);
$i =1;
$left = 9;
$right = 10;
WHILE($row=mysqli_fetch_array($res)){
	$erp_code = $row['BRANDCD'];
	$title = $row['BRANDNM'];
	if($i<10){
		$category_code = "000".$i;
	}else if($i>9 && $i<100){
		$category_code = "00".$i;
	}else{
		$category_code = "0".$i;
	}
	$query = "INSERT into fm_brand SET 
									`parent_id`='2',
									`position` = 0,
									`left` = '".$left."',
									`right` = '".$right."',
									`title` = '".$title."',
									`level` = '2'
									`type`='folder',
									`category_code` = '".$category_code."',
									`catalog_allow` = 'show',
									`hide`=0,
									`hide_in_navigation`=0,
									`hide_in_gnb`=0,
									`hide_in_category`=0,
									`list_use` = 'y',
									`list_count_w` = 0,
									`list_count_w_lattice_b`=2,
									`list_count_h` = 0,
									`regist_date`=now(),
									`update_date`=now(),
									`m_list_use`='n',
									`m_list_count_w`='4',
									`m_list_count_h`='4',
									`m_list_paging_use`='y',
									`m_list_image_size` = 'list1',
									`m_list_text_align`='center',
									`m_list_goods_status` = 'normal|runout|purchasing|unsold',
									`image_decoration_type` = 'quality',
									`m_image_decoration_type` = 'quality',
									`erp_code` = '".$erp_code."'
	";
	//print_R($query);
	mysqli_query($con,$query) or die(mysqli_error($con));
	$left++;
	$right++;
	$i++;
}
?>