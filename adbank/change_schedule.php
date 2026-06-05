<?php
	include('../lib.php');
	include('../ora11g_conn.php');

	$odb = new ora11g();
	$odb->con();

/*
		function PR_SEXCHHI_EXEC
	(
			 V_EXCHNO               IN    VARCHAR2       -- 교환권번호 (KEY)
		 , V_INPUT1               IN    VARCHAR2       -- 고객명
		 , V_INPUT2               IN    VARCHAR2       -- VIP NO
		 , V_INPUT3               IN    VARCHAR2       -- 국적
		 , V_INPUT4               IN    VARCHAR2       -- 생년월일
		 , V_INPUT5               IN    VARCHAR2       -- 전화번호
		 , V_INPUT6               IN    VARCHAR2       -- 항공기편
		 , V_INPUT7               IN    VARCHAR2       -- 출국일
		 , V_INPUT8               IN    VARCHAR2       -- 출국장
		 , V_INPUT9               IN    VARCHAR2       -- 출국시각
		 , V_INPUT10              IN    VARCHAR2       -- 여권번호
		 , V_BYUSER               IN    VARCHAR2       -- 등록자
		 , V_INPUT11              IN    VARCHAR2       -- 성별
		 , O_RESULT_FLAG          OUT   VARCHAR2       -- 에러코드 
		 , O_RESULT_DESC          OUT   VARCHAR2       -- 내용
	)
*/

	$sql = "BEGIN PR_SEXCHHI_EXEC('3019053088880010','이윤정','','KOR','1977-07-08','010-9019-2658','BEETLE','2019-07-30','11','0830','M36373275','admin','FEMALE','',''); END;";
	$stmt = OCIParse($conn,$sql);
	OCIExecute($stmt);

?>