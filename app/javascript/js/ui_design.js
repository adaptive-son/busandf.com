
var common = {
	//카테고리제어
	category : function(){
		var men1Depth = $("#gnb .gnbMenu .menu1 .cateMenu li");
		var men2Depth = $("#gnb .gnbMenu .menu1 .cateMenu li .depthMenu");
		//카테고리 메뉴 이벤트
		men1Depth.on("mouseover focusin",function(){
			men1Depth.removeClass('on');
			men2Depth.hide();
			$(this).addClass('on');
			$('.depthMenu',this).show();
			
		});
		men1Depth.on("mouseleave",function(){
			men1Depth.removeClass('on');
			men2Depth.hide();
		});
		var cateMeBtn = $("#gnb.subGnb .gnbMenu .menu1 .btnCategory button");
		var cateMeList = $("#gnb.subGnb .gnbMenu .menu1 .cateMenu");
		cateMeBtn.on("click",function(){
			cateMeList.show();
			cateMeList.find('li').eq(0).addClass("on");
			cateMeList.find('li').eq(0).find('.depthMenu').show();
			//카테고리 클릭시 브랜드 닫기
			var btnBrand = $("#gnb .menu2 .btnBrand");
			var brd1Depth = $("#gnb .menu2 .depthBrand");
			btnBrand.removeClass('on');
			brd1Depth.hide();
		});
		cateMeList.on("mouseleave",function(){
			cateMeList.hide();
		});
	},
	
	//브랜드 제어
	brand : function(){
		var btnBrand = $("#gnb .menu2 .btnBrand");
		var brd1Depth = $("#gnb .menu2 .depthBrand");
		var brandClose = $("#gnb .menu2 .depthBrand .btnClose .btnClose2");
		//브랜드 버튼 이벤트
		btnBrand.on("click",function(){
			if($(this).hasClass('on')){
				$(this).removeClass('on');
				brd1Depth.hide();
			} else {
				btnBrand.addClass('on');
				brd1Depth.show();
				brandClose.on("click",function(){
					btnBrand.removeClass('on');
					brd1Depth.hide();
				})
			}
		});
		//브랜드 탭버튼 이벤트
		var brdCateTab = $("#gnb .menu2 .depthBrand .branTab li a");
		var brdList = $("#gnb .menu2 .depthBrand .branList");
		brdCateTab.on("click",function(){
			brdList.hide();
			var activeTab = $(this).parent("li").attr("rel");
			brdCateTab.parent("li").removeClass('on');
			$(this).parent("li").addClass('on');
			$("#" + activeTab).show();
		});
		//브랜드 카테고리 메뉴 이벤트
		var brdCateMenu = $("#gnb .menu2 .depthBrand .depth li");
		var brdMenu = $("#gnb .menu2 .depthBrand .depth li ul");
		var brdMenuList = $("#gnb .menu2 .depthBrand .depth li ul li");
		brdCateMenu.eq(0).addClass("on");
		brdCateMenu.eq(0).find('ul').show();
		brdMenuList.eq(0).addClass("on");
		brdCateMenu.on("click",function(){
			brdMenu.hide();
			brdCateMenu.removeClass('on');
			$(this).find('ul').show();
			$(this).addClass("on");
		});
		
	},
	//네비게이션 제어
	naviGator : function(){
		//네비게이션 메뉴 이벤트
		var naviGat = $('.navigator button')
		var naviGatMenu = $('.navigator ul li ul')
		naviGat.on("click",function(){
			if($(this).hasClass('on')){
				naviGatMenu.hide();
				naviGat.removeClass('on');
			} else {
				naviGatMenu.hide();
				naviGat.removeClass('on');
				$(this).next().show();
				$(this).addClass('on');
			}
		});
		$(".navigator").on("mouseleave",function(){
			naviGatMenu.hide();
			naviGat.removeClass('on');
		});
	},
}

//상단메뉴 고정
$(window).scroll( function() {
	var scrollTop = $(window).scrollTop();
	var conH = $('#header').outerHeight();//Head콘텐츠 높이
	var conT = $('.topNotice').outerHeight();//상단배너 높이
	var conG = $('#gnb').outerHeight();//상단메뉴 높이

	var cateMeBtn = $("#gnb .gnbMenu .menu1 .btnCategory button");
	var cateMeList = $("#gnb .gnbMenu .menu1 .cateMenu");
	var cateMeBtnM = $("#gnb.mainGnb .gnbMenu .menu1 .btnCategory button");
	var cateMeListM = $("#gnb.mainGnb .gnbMenu .menu1 .cateMenu");
	if (scrollTop > (conH + conT - conG)){
		$("#header").addClass("fix");//상단메뉴 고정
		$("#sideArea").addClass("fix");//좌측 배너 고정
		$("#quick").addClass("fix");//우측 퀴메뉴 고정
		cateMeList.hide();
		cateMeBtn.on("click",function(){
			cateMeList.show();
			cateMeList.find('li').eq(0).addClass("on");
			cateMeList.find('li').eq(0).find('.depthMenu').show();
			//카테고리 클릭시 브랜드 닫기
			var btnBrand = $("#gnb .menu2 .btnBrand");
			var brd1Depth = $("#gnb .menu2 .depthBrand");
			btnBrand.removeClass('on');
			brd1Depth.hide();
		});
		cateMeList.on("mouseleave",function(){
			cateMeList.hide();
		});
	} else {
		$("#header").removeClass("fix");
		$("#sideArea").removeClass("fix");
		$("#quick").removeClass("fix");
		cateMeListM.show();
		cateMeBtnM.parent().removeClass('on');
		cateMeListM.on("mouseleave",function(){
			cateMeListM.show();
		});
	}
});

$(document).ready(function(){
	
	common.category();//카테고리 제어
	common.brand();//브렌트 제어
	common.naviGator();//네비게이터 제어
	
	//공통 열고닫힘
	$('.btnAct button').click(function(){
		$('.btnAct .actView').slideToggle('fast');
		$(this).toggleClass('on');
	})
	
	//공통 레이어팝업
	$('a[href^="#"].btnPop').click(function(){
		var $self = $(this);
		var $target = $($(this).attr('href'));
		$target.attr('tabindex', '0').show().focus();
		$target.find(".btnClose,.btnClose2").click(function(){
			$("#inquiryTime-area").hide();
			$target.hide();
			$(this).off('click');
			return false;
		});
	});

	//상단배너 슬라이드(메인사용)
	$('.mainTopBanner ul').bxSlider({
		mode:'fade',
		auto: true,
		//pause: 8000,
		speed: 250,
		easing: 'easeOutCubic',
		autoControls: false,
		controls: false,
		autoHover: true,
		pager : false,
		pagerType : 'short',
		touchEnabled : false
	});
	
	//슬라이드 기본(공통)
	$('.slide_BasicA').bxSlider({
		easing: 'easeOutCubic',
		controls: true,
		pager : true,
		touchEnabled : false
	});
	
	//슬라이드 기본/페이지숫자(공통)
	$('.slide_BasicB').bxSlider({
		easing: 'easeOutCubic',
		controls: true,
		pager : true,
		pagerType : 'short',
		touchEnabled : false
	});
	
	//슬라이드 4칸(제품슬라이드 공통)
	$('.slide_4A').bxSlider({
		easing: 'easeOutCubic',
		controls: true,
		pager : true,
		minSlides: 4,
		maxSlides: 4,
		slideWidth: 255,
		touchEnabled : false
	});
	
	//슬라이드 4칸(메인사용)
	$('.slide_4B').bxSlider({
		easing: 'easeOutCubic',
		controls: true,
		pager : true,
		minSlides: 4,
		maxSlides: 4,
		slideWidth: 120,
		//slideMargin: 20,
		touchEnabled : false
	});
	
	//슬라이드 (제품상세 사용)
	$('.slide_2A').bxSlider({
		easing: 'easeOutCubic',
		controls: true,
		pager : true,
		minSlides: 2,
		maxSlides: 2,
		slideWidth: 83,
		slideMargin: 10,
		touchEnabled : false
	});

	$('.slide_2B').bxSlider({
		easing: 'easeOutCubic',
		controls: true,
		pager : true,
		pagerType : 'short',
		minSlides: 2,
		maxSlides: 2,
		slideWidth: 335,
		touchEnabled : false
	});

	//TOP 이동
	$('.pagTop').click(function(e){
        e.preventDefault();
         $('html,body').stop().animate({scrollTop:0},200);
    });


	//기내반입금지 레이어팝업
	$('a[href^="#"].btnPopcarry').click(function(){
		var $self = $(this);
		var $target = $($(this).attr('href'));
		$target.attr('tabindex', '0').show().focus();
		$target.find(".btnClose,.btnClose2").click(function(){
			$("#inquiryTime-area").hide();
			$target.hide();
			$(this).off('click');
			return false;
		});
	});

	//편명검색 레이어팝업
	$('a[href^="#"].searchFlight').click(function(){

		$("#content-box").show();
		$("#serach-box").hide();
		$("#serach-box02").hide();
		$("#search-box").html('');
		$("#search-box02").html('');

		var d_date = $("#d_date").val();
		var d_time = $("#d_time").val();
		var d_minute = $("#d_minute").val();
		var d_area = $("#d_area").val();
		
		if(d_area=="") {alert("출발지를 선택하세요.");$("d_area").focus(); return false;}
		if(d_date=="") {alert("출국일시를 입력하세요.");$("#d_date").focus(); return false;}
		if(d_time=="") {alert("출국일시를 입력하세요.");$("#d_time").focus(); return false;}
		if(d_minute=="") {alert("출국일시를 입력하세요.");$("#d_minute").focus(); return false;}

		var $self = $(this);
		var $target = $($(this).attr('href'));

		$target.attr('tabindex', '0').show().focus();
		//if(d_area=="11"){
		//	$("#con2").show();
		//	$("#con1").hide();
		//}else{
			$("#con2").hide();
			$("#con1").show();
		//}
		$target.find(".btnClose,.btnClose2").click(function(){
			$target.hide();
			$(this).off('click');
			return false;
		});
	});
	
	$("#domestic").click(function(){
		$(this).attr("class","on");
		$("#international").attr("class","");
		$("#ship").attr("class","");
		$("#flightType01").show();
		$("#flightType02").hide();
		$("#flightType03").hide();
		
	});
	$("#international").click(function(){
		$(this).attr("class","on");
		$("#domestic").attr("class","");
		$("#ship").attr("class","");
		$("#flightType02").show();
		$("#flightType01").hide();
		$("#flightType03").hide();
	});
	
	$("#ship").click(function(){
		$(this).attr("class","on");
		$("#domestic").attr("class","");
		$("#international").attr("class","");
		$("#flightType01").hide();
		$("#flightType02").hide();
		$("#flightType03").show();
		
	});

	$(".tab003>li>a").click(function(){
		
	});


	//$3,000적립금 이벤트 by jhko 2019-02-12
	$("#event3000").click(function(){
		var member_seq = $("#member_seq").val();

		if(member_seq==""){
			alert("로그인 후 이용가능합니다.");
			location.href="/member/login";
			return false;
		}
		params = "member_seq="+member_seq;
		$.ajax({
			type: "GET",
			url : "/adbank/ajax/ajax_event3000.php",
			data: params,
			cache: false, 
			success: function(ret){
				console.log(ret);
				if(ret=="0"){
					alert("적립금 지급이 완료되었습니다.");
				}else if(ret=="100"){
					alert("금일 이벤트에 이미 참가하셨습니다.\n내일 다시 이용하세요.");
				}else if(ret=="900"){
					alert("정상적인 방법으로 이용하세요.");
				}
			},
			error: function(e){
				console.log(e);
			}
		});
	}); 


})

function set_flight(airline){ //편명검색
	var d_date = $("#d_date").val();
	var d_time = $("#d_time").val();
	var d_minute = $("#d_minute").val();
	var d_area = $("#d_area").val();

	if(airline=="none"){ //직접 입력
		$("#flightBox").hide();	
		$("#d_ship").focus();
	}else{
		$("#content-box").hide();
		$("#search-box").show();

		params = "airline="+airline+"&d_area="+d_area+"&d_date="+d_date+"&d_time="+d_time+"&d_minute="+d_minute;
			
		$.ajax({
			type: "GET",
			url: "/adbank/ajax/ajax_getFlight.php",
			data: params,
			cache : false, 
			success: function(args){
				console.log(args);
				$("#search-box").html(args);
			},
			error: function(e){
			}
		});
	}
}
function set_ship(shipname){
	$("#d_ship").val(shipname);
	$("#flightBox").hide();
}

function selectflight(airline,time,minute,viayn){
	var $self = $(this);
	var $target = $($(this).attr('href'));
	$("#d_ship").val(airline);
	$("#d_time").val(time);
	$("#d_minute").val(minute);

	if(viayn=="Y"){
		$("#direct1").attr("checked",true);
	}else{
		$("#direct").attr("checked",true);
	}
	$("#flightBox").hide();	
}

function searchSelf(){
	$("#flightBox").hide();	
	$("#d_ship").focus();
}

function searchNew(){
	$("#content-box").show();
	$("#serach-box").hide();
	$("#serach-box02").hide();
	$("#search-box").html('');
	$("#search-box02").html('');
}

function check_alliance(f){
	/*
	if(f.alliance_name.value==""){
		alert("회원사명을 입력하세요.");f.alliance_name.focus();return false;
	}
	*/
	if(f.user_id.value==""){
		alert("아이디를 입력하세요.");f.user_id.focus();return false;
	}
	if(f.alliance_code.value==""){
		alert("제휴코드를 입력하세요.");f.alliance_code.focus();return false;
	}
}

function selectcompany(name,no){
	var $self = $(this);
	var $target = $($(this).attr('href'));
	$("#alliance_name").val(name);
	$("#alliance_seq").val(no);
	$("#search_alliance").hide();	
}