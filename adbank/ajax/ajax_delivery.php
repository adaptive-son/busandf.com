<?php
header("Content-Type:application/json");

$memberData['zipcode'] = '48950';
$memberData['address'] = '부산광역시 중구 용두산길 37-55';
$memberData['address_etc'] = '(광복동2가,용두산공원)';
//print_R($memberData);
echo json_encode($memberData);
?>