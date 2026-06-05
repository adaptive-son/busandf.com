<?php
$xmlString = '<document><Transaction><header saleDt="20250603" jumCd="30"  posNo="8888" trxn_No="0006" exchNo="3025060388880006" saleTm="2229" sysDt="20250603" exchgAmt="1375.70" tranType="00" TranKind="00" cancAmt="" cancAmtd="" saleEmpid="online" orgSaleDt="" orgExchNo="" natnCd="KOR" psptNo="M54915489" cNm="PARK JOOYOUNG" grpCd="" grpGb="" birthDT="19910828" genDer="1" ageCd="3" telNo="01099408344" fltNo="LJ375" departAirPortCd="03" departDt="20250606" departTm="0840" vipNo="" gateYn="" gateNo="" seatNo="" arriveAirPortCd="NG" arriveAirPortNm="NAGOYA" totQty="1" totNetSaleAmtD="97"  totNetSaleAmtW="133442" totDcAmtD="53" totDcAmtW="72912" onOffFlag="1" giftYn="" inetOrderno="2025060322295417541" inetGiftCd="" inetBrandCd="" dpSpGb="0" waterTy="1" fractionD="" exchStatus="01" ret_Flag="0" prt_Flag="0" upd_Flag="N" pack_Flag="" packNo="" apis_TrxnNo="" fromAirPortCd="03" toAirPortCd="NGO" flightNo="LJ375" fltDt="" compCd="" seatNum="" passStat="" air_IfFlag="N"></header><tran><ItemList><item tranFlag="0" seqNo="1" spCd="2310124000138" spNm="YAMAZAKI DISTILLERS RESERVE" ageCode="00000" spGb="0" pcCd="1001" brandCd="100022" brandName="이스턴마린" cateCd="21" refNo="YAMAZAKI DISTILLERS" pmCode="3101" hskcode="2208302000" saleQty="1" salePriceD="150.00" netSaleAmtD="97" netSaleAmtW="133442" hsCd="00000000000" hsRate1="" hsAmtD="" hsAmtW="" dcTy2="1" dcRsn2="X" dcCd2="190101" dcRate2="35.3333" dcAmtD2="53" dcAmtW2="72912" dcTy3="" dcRsn3="" dcCd3="" dcRate3="" dcAmtD3="" dcAmtW3="" dcTy4="" dcRsn4="" dcCd4="" dcRate4="" dcAmtD4="" dcAmtW4="" dcTy5="" dcRsn5="" dcCd5="" dcRate5="" dcAmtD5="" dcAmtW5="" totDcAmtD="53" totDcAmtW="72912" retQty="" saleWongaD="" saleWongaW=""></item></ItemList><subtotal totalAmt="206354" totalAmtD="97" subTotal="133442" subTotalD="97" dcCnt="1" dcTotal="72912" dcTotalD="53" itemCnt="1"></subtotal><TenderList><card tranFlag="0" seqNo="1" uType="61" payAmt="133442" payAmtD="97" tenderName="신용카드"  cardNo="53614890****6415"  cdType=""  allowYm=""  divMonth="05" wCc="" appNo="51233894" appDate="20250603" appTime="2230" passWd="" balCdcd="04 " balCdnm="" cdCocd="04 " cdConm="" regNo="" rtnToday="" oldDate="" oldAppno="" hostIp="122.47.200.242" retCode="" van="" vanTid="" brandCd="" ></card></TenderList>';

libxml_use_internal_errors(true); // 내부 에러를 잡기 위해 설정

$xml = simplexml_load_string($xmlString);

if ($xml === false) {
    echo "XML 파싱 실패:\n";
    foreach(libxml_get_errors() as $error) {
        echo "\t", $error->message;
    }
} else {
    echo "XML 정상입니다.";
}

libxml_clear_errors();