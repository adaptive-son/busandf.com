<?php
include("./lib.php");

$con = connect_mysql();

$saleTm = date("Hi");

$xml = '<document><Transaction><header saleDt="20190521" jumCd="30"  posNo="8888" trxn_No="0003" exchNo="3019052188880003" saleTm="1732" sysDt="20190521" exchgAmt="1163.80" tranType="00" TranKind="01" cancAmt="36659" cancAmtd="31.5" saleEmpid="online" orgSaleDt="3019050388880001" orgExchNo="3019050388880001" natnCd="KOR" psptNo="M96545702" cNm="CHOI JOOHEE" grpCd="" grpGb="" birthDT="19940916" genDer="2" ageCd="2" telNo="01073502220" fltNo="TW151" departAirPortCd="03" departDt="20190720" departTm="2150" vipNo="" gateYn="" gateNo="" seatNo="" arriveAirPortCd="DA" arriveAirPortNm="DA NANG" totQty="2" totNetSaleAmtD="31.5"  totNetSaleAmtW="36659" totDcAmtD="73.5" totDcAmtW="85538" onOffFlag="1" giftYn="" inetOrderno="2019050301402017530" inetGiftCd="" inetBrandCd="" dpSpGb="0" waterTy="1" fractionD="" exchStatus="01" ret_Flag="0" prt_Flag="0" upd_Flag="N" pack_Flag="" packNo="" apis_TrxnNo="" fromAirPortCd="03" toAirPortCd="DAD" flightNo="TW151" fltDt="" compCd="" seatNum="" passStat="" air_IfFlag="N"></header><tran><ItemList><item tranFlag="2" seqNo="1" spCd="2150218000021" spNm="LCT LUCKY 8 HANDS KIT" ageCode="00000" spGb="0" pcCd="1001" brandCd="300107" brandName="LOCCITANE(TOP)" cateCd="06" refNo="HKOCVKIT00101" pmCode="1502" hskcode="3304991000" saleQty="1" salePriceD="72.00" netSaleAmtD="21.6" netSaleAmtW="25138" hsCd="00000000000" hsRate1="" hsAmtD="" hsAmtW="" dcTy2="1" dcRsn2="X" dcCd2="190101" dcRate2="0.7" dcAmtD2="50.4" dcAmtW2="58655" dcTy3="" dcRsn3="" dcCd3="" dcRate3="" dcAmtD3="" dcAmtW3="" dcTy4="" dcRsn4="" dcCd4="" dcRate4="" dcAmtD4="" dcAmtW4="" dcTy5="" dcRsn5="" dcCd5="" dcRate5="" dcAmtD5="" dcAmtW5="" totDcAmtD="50.4" totDcAmtW="58655" retQty="1" saleWongaD="" saleWongaW=""></item><item tranFlag="2" seqNo="2" spCd="2150318001264" spNm="B.BROWN BB WATERMELON CRUSHED LIP COLO" ageCode="00000" spGb="0" pcCd="1001" brandCd="300054" brandName="B.BROWN" cateCd="06" refNo="EH2114" pmCode="1503" hskcode="3304992000" saleQty="1" salePriceD="33.00" netSaleAmtD="9.9" netSaleAmtW="11521" hsCd="00000000000" hsRate1="" hsAmtD="" hsAmtW="" dcTy2="1" dcRsn2="X" dcCd2="190101" dcRate2="0.7" dcAmtD2="23.1" dcAmtW2="26883" dcTy3="" dcRsn3="" dcCd3="" dcRate3="" dcAmtD3="" dcAmtW3="" dcTy4="" dcRsn4="" dcCd4="" dcRate4="" dcAmtD4="" dcAmtW4="" dcTy5="" dcRsn5="" dcCd5="" dcRate5="" dcAmtD5="" dcAmtW5="" totDcAmtD="23.1" totDcAmtW="26883" retQty="1" saleWongaD="" saleWongaW=""></item></ItemList><subtotal totalAmt="122197" totalAmtD="105" subTotal="36659" subTotalD="31.5" dcCnt="2" dcTotal="85538" dcTotalD="73.5" itemCnt="2"></subtotal><TenderList><rbank tranFlag="2" seqNo="1" uType="93" payAmt="36659" payAmtD="31.5" tenderName="실시간계좌이체" appTime="1732"></rbank></TenderList></tran></Transaction></document>';

$sql = "INSERT INTO SL050 SET 
														SALE_YMD = '20190521',
														STR_CODE = '30',
														POS_NO = '8888',
														TRXN_NO = '0003',
														SEQ = '0',
														CONTNT = '$xml'
";
//mysqli_query($con,$sql);

$SL051_sql = "INSERT INTO SL051 SET 
														SALE_YMD='20190521',
														STR_CODE='30',
														POS_NO='8888',
														TRXN_NO='0003',
														SEQ='0',
														JOB_FLAG1='0'
";
//mysqli_query($con,$SL051_sql);
?>