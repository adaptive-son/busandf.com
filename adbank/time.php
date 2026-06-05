<?php
$rand_num = sprintf('%05d',rand(00000,99999));

 
$order_seq = date("YmdHis").$rand_num;
echo $order_seq;
?>