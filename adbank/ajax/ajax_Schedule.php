<?php
	$departure_area = $_GET['departure_area'];
	$board_date = $_GET['board_date'];
	$board_time = $_GET['board_time'];
	$board_minute = $_GET['board_minute'];
	$boarding = $board_date." ".$board_time.":".$board_minute;

	if($departure_area=="D01" || $departure_area=="50"){//인천국제공항
		/*
		if($board_time >= '00' && $board_time < '07'){ //전날 10시까지 주문 가능
			$AbleDay = date("Y-m-d", strtotime($boarding." -2 day"))." 10:00";
		}else if($board_time >=07 && $board_time < 23){ //전날 17시까지 주문 가능
			$AbleDay = date("Y-m-d", strtotime($boarding." -2 day"))." 17:00";
		}else if($board_time >=23 && $board_time < 24){ //전날 17시까지 주문 가능
			$AbleDay = $board_date." 10:00";
		}
		*/
		
		$AbleDay = date("Y-m-d", strtotime($boarding." -  day"))." 17:00";
		
	}else if($departure_area=="D02"){//김포국제공항
		if($board_time >='00' && $board_time < '08'){ //전전날 17시까지 주문 가능
			$AbleDay = date("Y-m-d", strtotime($boarding." -2 day"))." 17:00";
		}else if($board_time >= '08' && $board_time < '24'){ //전날 17시까지 주문 가능
			$AbleDay = date("Y-m-d", strtotime($boarding." -2 day"))." 17:00";
		}
	}else if($departure_area=="D03" || $departure_area=="D05"){//김해(부산)국제공항
		$AbleDay = date("Y-m-d", strtotime($boarding." -2 day"))." 17:00";
		/*
		if($board_time >= '00' && $board_time < '12'){ //전날 17시까지 주문 가능
			$AbleDay = date("Y-m-d", strtotime($boarding." -1 day"))." 17:00";
		}else if($board_time >='12' && $board_time < '13'){ //09시까지 주문 가능
			$AbleDay = $board_date." 09:00";
		}else if($board_time >='13' && $board_time < '14'){ //10시까지 주문 가능
			$AbleDay = $board_date." 10:00";
		}else if($board_time >='14' && $board_time < '15'){ //11시까지 주문 가능
			$AbleDay = $board_da4e." 11:00";
		}else if($board_time >='15' && $board_time < '16'){ //12시까지 주문 가능
			$AbleDay = $board_date." 12:00";
		}else if($board_time >='16' && $board_time < '17'){ //13시까지 주문 가능
			$AbleDay = $board_date." 13:00";
		}else if($board_time >='17' && $board_time < '19'){ //14시까지 주문 가능
			$AbleDay = $board_date." 14:00";
		}else if($board_time >='19' && $board_time < '24'){ //15시까지 주문 가능
			$AbleDay = $board_date." 15:00";
		}
		*/
	}else if($departure_area=="D04" || $departure_area=="D15" || $departure_area=="D16" || $departure_area=="D25"){//제주,청주,양양,무안 국제공항
		$AbleDay = date("Y-m-d", strtotime($boarding." -2 day"))." 17:00";
	}else if($departure_area=="D12"){//대구국제공항
		if($board_time >=00 && $board_time < 12){ //전전날 17시까지 주문 가능
			$AbleDay = date("Y-m-d", strtotime($boarding." -2 day"))." 17:00";
		}else if($board_time >=12 && $board_time < 24){ //전날 17시까지 주문 가능
			$AbleDay = date("Y-m-d", strtotime($boarding." -2 day"))." 17:00";
		}
	}else{
		$AbleDay = date("Y-m-d", strtotime($boarding." -2 day"))." 17:00";
	}


	//현재 날짜와 비교하여 구매 가능 여부 체크
	$AbleDaytotime = strtotime($AbleDay);
	$today = time();

	if($AbleDaytotime>$today){
		$buyAble = "Y";
	}else{
		$buyAble = "N";
	}

	$returnData = $AbleDay."|".$buyAble;

	echo $returnData;
?>