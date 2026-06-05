<%@ page contentType="text/html; charset=euc-kr"%>
<%
	request.setCharacterEncoding("euc-kr"); 
	// 결제 리턴 페이지
	
	
	String TID				= request.getParameter("TID");			// 거래 번호 
	String MID				= request.getParameter("MID");			// 가맹점 ID
	String resultCode		= request.getParameter("ResultCode");	// 결과코드 (성공 : 0000 , 그 외 에러)
	String resultMsg		= request.getParameter("ResultMsg");	// 결과메시지
	String stateCd			= request.getParameter("StateCd");		// 상태코드 (0 : 승인상태 그 외 취소상태 )
	String authDate			= request.getParameter("AuthDate");		// 나이스 승인시간
	String authCode			= request.getParameter("AuthCode");		// 텐페이 인증코드
	String wxPayEdiNo		= request.getParameter("WXPayEdiNo");	// 텐페이 거래번호
	String wxPayAppDate		= request.getParameter("WXPayAppDate");	// 텐페이 승인일자(베이징 기준)
	String wxPayAppTime		= request.getParameter("WXPayAppTime");	// 텐페이 승인일시(베이징 기준)
    String Moid				= request.getParameter("Moid");			// 가맹점 주문번호
	String Amt				= request.getParameter("Amt");			// 승인금액
	
	
	
    try {
		
		
		/* NICE -> 가맹점 승인 결과에 대한 전송 중요 필드 설명
		 resultCode 가 성공("0000") 이고 stateCd 가 ("0") 인 경우에만 거래가 정상 처리 되고 승인 상태 를 의미 합니다. 
		 두가지 조건이 만족 하는 경우에만 지불 완료로 처리 합니다. 
		 back-end 로 응답 되기 전에 가맹점에서 NICE 로 취소 요청 하여 처리 된 경우 취소 상태로 응답(stateCd 가 "0" 이외) 됩니다. 
	
		가맹점 -> NICE 완료 응답 에 대한 설명 
		성공 또는 실패 든 가맹점 DB 처리가 완료 되어 더이상 NOTI 를 받을 필요가 없는 경우 "OK"를 응답하고 다시 응답 받고자 하는 경우  "FAIL" 을 응답 합니다. 
		재 응답 주기는 1-2분 내에 재 전송 합니다. 
		*/
		
        // DB 처리
		//
		// 
		//
		///
		// 완료 후 "OK"를 리턴합니다.
		// html코드나 이외 스트링 삽입 시에 노티 실패로 간주되므로
		// "OK"만 출력하도록 부탁 드립니다.
		//
		
		
        out.println("OK");

    } catch(Exception e) {
		//
        // 처리 중 예외 발생
		// "FAIL" 출력
		//
        out.println("FAIL");
    }

%>