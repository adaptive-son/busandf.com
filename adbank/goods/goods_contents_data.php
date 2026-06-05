<?php
error_reporting(E_ALL);

ini_set("display_errors", 1);
ini_set('memory_limit','512M');

include("../lib.php");
$con=connect_mysql();

$row = 0; 
$handle = fopen("goods_data.csv", "r"); 

while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
	if($row>0){
	$goods_code = str_replace("-","",$data[0]);

	//해당 상품의 번호를 가지고 온다.
	$goods_no = mysqli_fetch_array(mysqli_query($con,"SELECT goods_seq FROM fm_goods WHERE goods_code='".$goods_code."'"));

	$goods_seq = $goods_no['goods_seq'];
	//echo $goods_seq."|".$goods_code;echo "<br />";

	$contents = "<table class=\'listTypeA\'>";
	$contents .= "<colgroup><col widht=\'20%\' /><col width=\'80%\' /></colgroup>";
	$contents .= "<tbody>";
	for($i=0;$i<count($data);$i++){

		if($i>0){
			$contents_data = addslashes(str_replace("||",",",$data[$i]));
			$contents .= "<tr><th>".$title[$i]."</th><td class=\'left\'>".$contents_data."</td></tr>"; 

		}
	}
	$contents .= "</tbody></table>";
	$contents .= "<div class=\'mt20\'></div>";
	

	//상세 이미지 가져오기
	$qry = "SELECT * FROM view_image WHERE goods_code='".$goods_code."'";

	$res = mysqli_query($con,$qry);
	$contents .= "<div class=\'view_image\'>";
	WHILE($view_img = mysqli_fetch_array($res)){
		$contents .= "<img src=\'/data/editor/goods/1/2019/04/0425/".$view_img['file_name']."\' />";
	}
	$contents .= "</div>";

	$query = "UPDATE fm_goods SET contents = '".$contents."' where goods_seq='$goods_seq'";

		if($goods_seq){
			mysqli_query($con,$query) or die(mysqli_error($con));
		}

	}else{
		for($i=0;$i<count($data);$i++){

			$title[] = $data[$i];
			
		}
		
	}
	$row++;
	//echo $goods_code;echo "<br />";
}
//print_R($row);
fclose($handle); 

?>