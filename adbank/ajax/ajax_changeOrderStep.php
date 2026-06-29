<?php
/**
** 출국이틀전 주문내역 가져오기
**/

include(dirname(__DIR__).'/lib.php');
$con = connect_mysql();


$sql = "SELECT * FROM fm_order where d_date = CURDATE() + INTERVAL 3 DAY AND step = '25'";
$res = mysqli_query($con,$sql);
WHILE($row = mysqli_fetch_array($res)){
	//해당 건 주문 상태 변경처리
	echo $row['order_seq']."/".$row['step'];echo "<br />";
	mysqli_query($con,"UPDATE fm_order SET step='55' WHERE order_seq='".$row['order_seq']."'");
	mysqli_query($con,"UPDATE fm_order_item_option SET step='55' WHERE order_seq='".$row['order_seq']."'");
}

?>