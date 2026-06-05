$(document).ready(function() {

	//동영상넣기의 동영상클릭시-> 동영상자동실행설정되어있어야함
	$("#videofiles_tables_images").on("click", ".GDDisplayVideoWrap", function(e){
		$(this).find("img").addClass("hide");
		$(this).find(".gddisplaythumbnailvideo").addClass("hide");
		$(this).find("embed").removeClass("hide");
	});
	
	$("input[name='tax']").on('change', function() {
		if(this.value == 'exempt') {
			$('input[name="tax_chk"]').attr('disabled', false);
		} else {
			$('input[name="tax_chk"]').attr('disabled', true);
			$('input[name="tax_chk"]').attr('checked', false);
		}
	});

	if (gl_tax) {
		$("input[name='tax'][value='" + gl_tax + "']").attr("checked",true);
		$("input[name='tax'][value='" + gl_tax + "']").trigger('change');
	} else {
		$("input[name='tax'][value='tax']").attr("checked",true);
		$("input[name='tax'][value='tax']").trigger('change');
	}

	


	//이미지보기
	$("#goodsImageTable").on("click", '.view', function() {
		var nowImageKey		= $(this).attr('imageType');
		var nowImageName	= goodsObj.goods_image_size[nowImageKey]['name'];
		
		var idx			= $(this).parent().parent().index();
		var imgUrl			= ($("input[name='" + nowImageKey + "GoodsImage[]']").eq(idx).val())?$("input[name='" + nowImageKey + "GoodsImage[]']").eq(idx).val():"";
		var imgWidth	= ($("input[name='" + nowImageKey + "GoodsImageWidth[]']").eq(idx).val())?$("input[name='" + nowImageKey + "GoodsImageWidth[]']").eq(idx).val():"";
		var imgHeight	= ($("input[name='" + nowImageKey + "GoodsImageHeight[]']").eq(idx).val())?$("input[name='" + nowImageKey + "GoodsImageHeight[]']").eq(idx).val():"";
		var imgUrlArray	= imgUrl.split('?');
		var _tmpsrc			= (imgUrlArray[1]) ? imgUrl+ '&' + new Date().getTime():imgUrl+ '?' + new Date().getTime();
		var src				= (imgUrl)?_tmpsrc:"";

		if(!src)
			return;

		var cutname		= "대표컷";
		if(idx > 0){
			cutname		= idx + 1;
			cutname		+= "번째";
		}

		var clone		= $("#goodsImageMake").clone();

		clone.find("th img").attr("src",src);
		clone.find("td div").eq(0).html( cutname + " - " + nowImageName );

		$("#goodsImagePriview").html(clone);
		$("#fileurl").html(src);
		$("input[name='idx']").val(idx);
		$("input[name='imgKind']").val(nowImageKey);

		// 레이블 표시 :: 2016-04-28 lwh
		var label_view	= $("form input[name='" + nowImageKey + "GoodsLabel[]']").eq(idx).val();
		if(label_view)
			label_view	= label_view;
		else
			label_view	= '-';

		$("#goodsImgLabel_view").html(label_view)
		$("#fileOptionAble").attr("data-target", idx);
			
		if (nowImageKey == 'view') {
			$("#FileColorView").show();
			if($(this).closest('tr').find('.fileColorTitle').html())
				$("#filecolor").html($(this).closest('tr').find('.fileColorTitle').clone());
			else
				$("#filecolor").html('<span class="gray">본 이미지에 매칭된 색상 없음</span>');
				
		} else {
			$("#FileColorView").hide();
		}

		//이미지사이즈 체크를 위해 마지막에 위치함
		$("#viewImg").load(function () { //이미지가 로딩이 완료 된 후
			//var sizetxt = $("#viewImg").width() + ' X ' + $("#viewImg").height();
			var sizetxt = imgWidth + ' X ' + imgHeight;
			$("#filesize").html(sizetxt);
		});
		//이미지사이즈 체크를 위해 마지막에 위치함
	});

	openDialog("이미지 업로드 <span class='desc'>이미지 파일을 업로드합니다.</span>", "imageUploadDialog", {"width":500,"height":300,"autoOpen":false,"close":function(){
		$("#imageUploadButton").uploadifyCancel();
		$("#imageUploadButtonQueue").empty();
		$("#imageUploadButton").uploadifyClearQueue();
	}});

	$("#goodsRegist").on("click", '.connectCategory', function(){$(this).parent().parent().find("input[type='radio']").attr("checked",true);});
	$("#goodsRegist").on("click", '.connectBrand', function(){$(this).parent().parent().find("input[type='radio']").attr("checked",true);});
	$("#goodsRegist").on("click", '.connectLocation', function(){$(this).parent().parent().find("input[type='radio']").attr("checked",true);});

	/* 카테고리 연결 팝업*/
	$("#categoryConnectPopup").on("click", function(){

		/* 카테고리 불러오기 */
		category_admin_select_load('','category1','');
		category_admin_select_load('category1','category2','');
		category_admin_select_load('category2','category3','');
		category_admin_select_load('category3','category4','');

		openDialog("카테고리 연결", "categoryPopup", {"width":800,"height":500});
	});

	$("select[name='category1']").on("change", function(){
			category_admin_select_load('category1','category2',$(this).val());
			category_admin_select_load('category2','category3',"");
			category_admin_select_load('category3','category4',"");
	});

	$("select[name='category2']").on("change", function(){
		category_admin_select_load('category2','category3',$(this).val());
		category_admin_select_load('category3','category4',"");
	});

	$("select[name='category3']").on("change", function(){category_admin_select_load('category3','category4',$(this).val());});

	/* 브랜드 연결 팝업*/
	$("#brandConnectPopup").on("click", function(){

		/* 브랜드 불러오기 */
		brand_admin_select_load('','brands1','');
		$("select[name='brands1']").on("change",function(){
			brand_admin_select_load('brands1','brands2',$(this).val());
			brand_admin_select_load('brands2','brands3',"");
			brand_admin_select_load('brands3','brands4',"");
		});
		$("select[name='brands2']").on("change",function(){
			brand_admin_select_load('brands2','brands3',$(this).val());
			brand_admin_select_load('brands3','brands4',"");
		});
		$("select[name='brands3']").on("change",function(){
			brand_admin_select_load('brands3','brands4',$(this).val());
		});

		$("#base_brand_container").show();
		$("#provider_brand_container").hide();
		$("form[name='brandConnectFrm'] input[name='provider_seq']").val('');
		$("input[type='radio'][name='brandInputMethod'][value='select']").attr('checked',true);
		openDialog("브랜드 연결", "brandPopup", {"width":800,"height":500});
	});

	/* 지역 연결 팝업*/
	$("#locationConnectPopup").on("click", function(){

		/* 지역 불러오기 */
		location_admin_select_load('','location1','');
		$("select[name='location1']").on("change",function(){
			location_admin_select_load('location1','location2',$(this).val());
			location_admin_select_load('location2','location3',"");
			location_admin_select_load('location3','location4',"");
		});
		$("select[name='location2']").on("change",function(){
			location_admin_select_load('location2','location3',$(this).val());
			location_admin_select_load('location3','location4',"");
		});
		$("select[name='location3']").on("change",function(){
			location_admin_select_load('location3','location4',$(this).val());
		});

		openDialog("지역 연결", "locationPopup", {"width":800,"height":500});
	});

	/* 연결카테고리 삭제 */
	$("#connectCategoryTable").on("click", ".categoryDelete", function(){
		var cnt		= $("input:[name='connectCategory[]']").length;
		if (cnt > 1) {
			if($(this).parent().parent().parent().parent().find("input[type='radio']").is(":checked")){
				alert("대표 카테고리 변경 후 삭제해 주세요.");
				return;
			}
		}

		var ret		= true;
		var present	= $(this).parent().parent().parent().parent().find("input[name='connectCategory[]']");
		var flag	= present.val();

		$("input:[name='connectCategory[]']").each(function(idx){
			if ($(this).val().substring(0,flag.length) == flag && present.val().length < $(this).val().length)
				ret = false;
		});

		if (!ret) {
			alert("하위 카테고리를 먼저 삭제하셔야 합니다.");
			return;
		}

		$(this).parent().parent().parent().parent().remove();

	});

	/* 연결브랜드 삭제 */
	$("#connectBrandTable").on("click", ".brandDelete", function(){
		var cnt = $("input:[name='connectBrand[]']").length;
		if (cnt > 1) {
			if($(this).parent().parent().parent().parent().find("input[type='radio']").is(":checked")){
				alert("대표 브랜드 변경 후 삭제해 주세요.");
				return;
			}
		}

		var ret		= true;
		var present	= $(this).parent().parent().parent().parent().find("input[name='connectBrand[]']");
		var flag	= present.val();

		$("input:[name='connectBrand[]']").each(function(idx){
			if ($(this).val().substring(0,flag.length) == flag && present.val().length < $(this).val().length)
				ret = false;
		});

		if (!ret) {
			alert("하위 브랜드를 먼저 삭제하셔야 합니다.");
			return;
		}

		$(this).parent().parent().parent().parent().remove();

	});

	/* 연결지역 삭제 */
	$("#connectLocationTable").on("click", ".locationDelete",function(){
		var cnt		= $("input:[name='connectLocation[]']").length;
		
		if (cnt > 1) {
			if($(this).parent().parent().parent().parent().find("input[type='radio']").is(":checked")){
				alert("대표 지역 변경 후 삭제해 주세요.");
				return;
			}
		}

		var ret		= true;
		var present	= $(this).parent().parent().parent().parent().find("input[name='connectLocation[]']");
		var flag	= present.val();

		$("input:[name='connectLocation[]']").each(function(idx){

			if ($(this).val().substring(0,flag.length) == flag && present.val().length < $(this).val().length)
				ret = false;
		});

		if (!ret) {
			alert("하위 지역을 먼저 삭제하셔야 합니다.");
			return;
		}

		$(this).parent().parent().parent().parent().remove();

	});

	var iconClone		= $("#iconViewTable tbody tr").eq(1).clone();
	iconClone.find("input[type='text']").each(function(){$(this).val("");});


	$("#iconViewTable").find("input[name='iconDate[]']").addClass('datepicker');

	setDatepicker($("#iconViewTable").find("input[name='iconDate[]']"));


	iconClone.find("select").each(function(){$(this).find("option").eq(0).attr("selected",true);});

	if (goodsObj.iconCount < 1)
		$("#iconViewTable tbody tr").eq(1).remove();


	/* 아이콘 추가 */
	$("#iconAdd").on("click", function(){
		var newClone = iconClone.clone();
		var trObj = $("#iconViewTable tbody tr");

		newClone.find("input[type='text']").addClass('datepicker');

		trObj.parent().append(newClone);

		apply_input_style(newClone.find("input[type='text']"));
	});

	/* 아이콘 삭제 */
	$("#iconViewTable").on("click", '.iconDel', function(){
		if ($("#iconViewTable tbody tr").length > 1)
			$(this).parent().parent().parent().remove();
	});

	/* 선택된 아이콘 출력 */
	$("#iconViewTable").on("click", ".goodsIcon", function(){
		var trObj	= $("#iconViewTable tbody").children("tr");
		var idx		= trObj.index(trObj.has(this));

		$("input[name='iconIndex']").val(idx);
		set_goods_icon();

		closeDialog("goodsIconPopup");
		openDialog("아이콘 선택  <span class='desc'>아이콘으로 사용할 이미지를 클릭하여 주세요.</span>", "goodsIconPopup", {"width":"570","height":"200","show" : "fade","hide" : "fade"});
	});


	changeFileStyle();

	/* 아이콘 선택 */
	$("#goodsIconPopup").on("click", ".icon", function(){
		var idx = $("input[name='iconIndex']").val();
		$("#iconViewTable tbody tr").eq(idx).children("td").eq(1).find("img").attr("src",$(this).attr("src"));
		var arr = $(this).attr("src").split(".");
		var selectedIndex = arr[0].replace("/data/icon/goods/","");
		$("input[name='goodsIcon[]']").eq(idx-1).val(selectedIndex);
		closeDialog("goodsIconPopup");
	});

	/* 추가정보 추가*/
	var etcClone = $("#etcViewTable tbody tr").eq(1).clone();

	etcClone.find("input[type='text']").each(function(){$(this).val("");});
	etcClone.find("input[type='hidden']").each(function(){$(this).val("model");});
	etcClone.find("select").each(function(){$(this).find("option").eq(0).attr("selected",true);});
	etcClone.find(".etcContent_size").html('0');


	if (goodsObj.additionCount < 1)
		$("#etcViewTable tbody tr").eq(1).remove();


	$("#etcAdd").on("click", function(){
		var trObj = $("#etcViewTable tbody tr");
		trObj.parent().append(etcClone.clone());
	});


	$("#viewGoods").on("click", function(){window.open("/goods/view?no=" + gl_goods_seq,'','');});
	

	$("#possible_pay_button").on("click", function(){

		var possible_pay				= new Array();
		possible_pay["card"]			= "신용카드";
		possible_pay["account"]			= "계좌이체";
		possible_pay["virtual"]			= "가상계좌";
		possible_pay["cellphone"]		= "핸드폰";
		possible_pay["escrow_account"]	= "에스크로 계좌이체";
		possible_pay["escrow_virtual"]	= "에스크로 가상계좌";
		possible_pay["bank"]			= "무통장 입금";
		possible_pay["kakaopay"]		= "카카오페이";
		possible_pay["payco"]			= "페이코";
		possible_pay["paypal"]			= "페이팔";
		possible_pay["alipay"]			= "알리페이";
		possible_pay["axes"]			= "엑시즈";
		possible_pay["eximbay"]			= "엑심베이";

		if ($("input:radio[name=possible_pay_type]:checked").val() == "goods") {
			var pc_text					= "";
			var pc_value				= "";

			for (i=0; i<$("input[name='possible_pay[]']").length; i++) {
				if($("input[name='possible_pay[]']").eq(i).is(":checked")){
					if(pc_text == ""){
						pc_text			= "[개별]" + possible_pay[$("input[name='possible_pay[]']").eq(i).val()];
						pc_value		= $("input[name='possible_pay[]']").eq(i).val();
					}else{
						pc_text			= pc_text + ","+possible_pay[$("input[name='possible_pay[]']").eq(i).val()];
						pc_value		= pc_value+","+$("input[name='possible_pay[]']").eq(i).val();
					}
				}
			}

			possible_pay_text			= pc_text;
		} else if ($("input[name='possible_pay_type']").eq(0).attr("checked") == "checked") {
			possible_pay_text			= '[통합] 설정된 결제수단 <span class="desc">(설정><a href="../setting/pg" target="_blank"><span class=" highlight-link hand">전자결제</span></a> 및 설정><a href="../setting/bank" target="_blank"><span class=" highlight-link hand">무통장</span></a>)</span>';
		}

		$("input[name='possible_pay_type_hidden']").val($("input:radio[name=possible_pay_type]:checked").val());
		$("input[name='possible_pay_hidden']").val(pc_value);
		$("#possible_pay_td").html(possible_pay_text);

		closeDialog("possible_pay");

	});

	$("#possible_pay_setting").trigger("click");

	/* 추가정보 삭제 */
	$("#etcViewTable").on("click", '.etcDel',function(){
		if ($("#etcViewTable tbody tr").length > 1)
			$(this).parent().parent().parent().remove();
	});

	/* 직접입력 선택시 */
	$("#etcViewTable").on("change", "select[name='selectEtcTitle[]']", function(){
		var targetBox	= $(this).parent().parent().find('.etcContents');

		if ($(this).val()=='direct' ) {
			$(this).closest('tr').find('span.linkage-origin').hide();
			$(this).parent().find("span").show();
			targetBox.css('width',"78%");
		} else {
			$(this).parent().find("span").hide();
			if	($(this).val() == 'orgin'){
				$(this).closest('tr').find('span.linkage-origin').show();
				targetBox.css('width',"51%");
			}else{
				$(this).closest('tr').find('span.linkage-origin').hide();
				targetBox.css('width',"78%");
			}
		}

		goodsaddinfocode($(this));//추가정보 >> 추가옵션코드추가
	});

	//추가정보 >> 정보값 선택
	$("#etcViewTable").on("change", ".goodsaddinfo", function(){
		$(this).parent().parent().parent().find(".etcContents").val($(this).val());
		$(this).parent().parent().parent().find(".etcContents_title").val($(this).find("option:selected").text());
	});

	$("#star_select").on("click", function(){

		var status	= "";
		if ($(this).hasClass("checked")) {
			$(this).removeClass("checked");
			status	= "none";
		} else {
			$(this).addClass("checked");
			status	= "checked";
		}

		$.ajax({
			type: "get",
			url: "../goods/set_favorite",
			data: "status="+status+"&goods_seq=" + gl_goods_seq,
			success: function(result){
				//alert(result);
			}
		});

	});

	// 상품사진 일괄등록 :: 2016-05-02 lwh
	$("#goodsImageTable").on("click", ".batchImageRegist", function(){
		if(gl_goods_seq == null) {	//등록 전 이미지 수정할 때 null 방지 (2018-06-04 ldb)
			alert('이미지를 삭제 후 재 등록 해 주시기 바랍니다.');
		}
		else {
			var idx = $(this).parent().parent().parent().index();
			window.open('popup_image?division=all&no=' + gl_goods_seq + '&idx='+idx,'','width=900,height=350,toolbar=no,titlebar=no,scrollbars=no,resizeable');
		}
	});

	// 상품사진 개별등록 :: 2016-05-02 lwh
	var goodsLink		= '';
	if(gl_goods_seq)
		goodsLink	= '?no=' + gl_goods_seq;
	else 
		goodsLink	= '';

	// 상품사진 여러 컷 일괄등록 :: 2016-04-29 lwh
	$("#goodsImageTable").on("click", ".batchImageMultiRegist", function(){
		var idxcnt	= $(".batchImageRegist").length;
		var imgcnt	= goodsObj.imagesCount;

		window.open('popup_image_multi' + goodsLink,'','width=900,height=450,toolbar=no,titlebar=no,scrollbars=yes,resizeable');
	});

	// 순서변경 및 삭제 :: 2016-05-03 lwh
	$("#goodsImageTable").on("click", ".ImageSort", function(){window.open('popup_image_sort' + goodsLink,'','width=500,height=650,toolbar=no,titlebar=no,scrollbars=yes,resizeable');});
	
	//동영상등록폼
	$("#videofiles_tables").on("click",function(){
		var uptype = $(this).attr("uptype");
		if (uptype == 'image') {

			if ( goodsObj.file_key_w && goodsObj.cfg_goods.goods_uccdomain) {
				alert('상품이미지영역의 동영상은 1개까지만 등록가능합니다.\n다시 등록하기 위해서는 [연결해제] 후 재등록해 주세요.');
				 return false;
			}

			var videotrlength = ($("table.videofiles_tables_images tbody").find("tr").length/2);
			if(videotrlength >= 1 ){
				alert('상품이미지영역의 동영상은 1개까지만 등록가능합니다.\n다시 등록하기 위해서는 [연결해제] 후 재등록해 주세요.');
				return false;
			}

		} else {

			if (goodsObj.videototal >= goodsObj.cfg_goods.videototalcut ) {
				alert('상품설명영역의 동영상은 {cfg_goods.videototalcut개}까지만 등록가능합니다.\n다시 등록하기 위해서는 [연결해제] 후 재등록해 주세요.');
				 return false;
			}

			var videotrlength = ($("table.videofiles_tables tbody").find("tr").length/2);
			var videototalcut = '{cfg_goods.videototalcut}';
			if (videotrlength >= videototalcut) {
				alert('상품설명영역의 동영상은 ' + goodsObj.cfg_goods.videototalcut + '개까지만 등록가능합니다.\n다시 등록하기 위해서는 [연결해제] 후 재등록해 주세요.');
				return false;
			}

		}
		window.open('popup_video?no='+gl_goods_seq+'&uptype='+uptype,'','width=550,height=350');
	});


	//동영상 링크태그 보기
	$(".videourlbtn").on("click",function(){
		var htmltype	= $(this).attr("htmltype");
		var htmlurl		= $(this).attr("htmlurl");
		var htmlkey		= $(this).attr("htmlkey");
		var htmlwidth	= '400';
		var htmlheight	= '300';
		var htmltag		= '';

		//copy
		switch (htmltype) {
			case	'embed' :
				htmltag	= '<embed src="'+htmlurl+'" width="'+htmlwidth+'" height="'+htmlheight+'" allowfullscreen="true" flashvars=""  wmode="transparent"></embed>';
				break;
			
			case	'object' :
				htmltag	= '<object classid="clsid:D27CDB6E-AE6D-11cf-96B8-444553540000" id="priden" width="'+htmlwidth+'" height="'+htmlheight+'" codebase="http://fpdownload.macromedia.com/get/flashplayer/current/swflash.cab"><param name="host" value="' + uccDomain + '"/><param name="k" value="'+htmlkey+'"/><param name="allowScriptAccess" value="always"/><param name="allowfullscreen" value="true"/><param name="bgcolor" value="#000000"/><param name="scale" value="noscale"/><param name="menu" value="false"/><param name="wmode" value="transparent"/><param name="movie" value="'+htmlurl+'"/><param name="flashvars" value=""/> <embed src="'+htmlurl+'" width="'+htmlwidth+'" height="'+htmlheight+'" allowfullscreen="true"  flashvars=""  wmode="transparent"></embed></object>';
				break;
			
			case	'page' :
				htmltag	= htmlurl+"&width="+htmlwidth+"&height="+htmlheight;
				break;
			
			default :
				htmltag	= htmlurl;

		}

		$("#realvideourl").val(htmltag);
		openDialog("동영상 URL보기", "realvideourl_dialog", {"width":"450","height":"200"});
	});


	/* 상품상세페이지 상품설명영역 노출 순서변경 */
	$("table.videofiles_tables tbody").sortable({items:'tr'});

	// 상품상세페이지 상품설명영역 선택색상
	$("#videofiles_tables").on("change", '.viewer_uselay', function(){

		if ($(this).is(':checked'))
			$(this).closest('tr').addClass('checked-tr-background');
		else
			$(this).closest('tr').removeClass('checked-tr-background');

	}).change();	

	$("#goodsImageTable").on("click", "#goodsImageAdd", function(){

		var fir_col = $('.firstCol').attr('rowspan');

		if(!fir_col)
			fir_col = 0;

		var img_idx	= Number(fir_col) + 1;
		var tag		= '';

		tag			+= '<tr class="cut-tr cutnum'+img_idx+'">';

		if (!fir_col) {

			tag		+= '<td class="its-td-align left firstCol pdl30" rowspan="1">';
			tag		+= '<span class="btn large"><button type="button" class="batchImageMultiRegist" style="width:120px;">여러 컷 일괄등록</button></span>';
			tag		+= '&nbsp;<span class="helpicon" title="<b>여러 컷 일괄등록이란?</b><br>쇼핑몰에서 상품 사진은 여러 페이지에서 보여지게 되며,<br>각각의 페이지에 알맞은 사이즈로 나타나야 합니다.<br>여러 컷 일괄등록이란 입력된 일괄등록 사이즈 설정값을 기준으로 <br>필요한 사이즈의 상품 여러개의 사진을 한꺼번에 등록합니다.<br><br><b>일괄등록이란?</b><br>일괄등록이란 입력된 일괄등록 사이즈 설정값을 기준으로 <br>필요한 사이즈의 상품 사진을 한 번에 등록합니다.<br><br><b>개별등록이란?</b><br>일괄등록으로 등록된 상품사진을 개별적으로 변경하여 등록합니다."></span>';
			tag		+= '<div class="pdt10"><span class="btn large"><button type="button" class="ImageSort" style="width:120px;">순서변경 및 삭제</button></span></div>';
			tag		+= '</td>';

			$("#multiadd").hide();
			$("#multitxt").show();
			$("#goodsImagePriview").show();
		}

		tag			+= '<td class="its-td-align center"><input type="hidden" name="goodsImageColor[]" value="" /> <span class="fileColorTitle"></span><span class="btn small lightblue"><button type="button" class="batchImageRegist">일괄등록</button></span></td>';
		tag			+= '<td class="its-td-align center"><span class="desc goodslarge view" imageType="large">보기<input type="hidden" name="largeGoodsImage[]" value=""><input type="hidden" name="largeGoodsLabel[]" value=""></span></td>';
		tag			+= '<td class="its-td-align center"><span class="desc goodsview view" imageType="view">보기<input type="hidden" name="viewGoodsImage[]" value=""><input type="hidden" name="viewGoodsLabel[]" value=""></span></td>';
		tag			+= '<td class="its-td-align center"><span class="desc goodslist1 view" imageType="list1">보기<input type="hidden" name="list1GoodsImage[]" value=""><input type="hidden" name="list1GoodsLabel[]" value=""></span></td>';
		tag			+= '<td class="its-td-align center"><span class="desc goodslist2 view" imageType="list2">보기<input type="hidden" name="list2GoodsImage[]" value=""><input type="hidden" name="list2GoodsLabel[]" value=""></span></td>';
		tag			+= '<td class="its-td-align center"><span class="desc goodsthumbView view" imageType="thumbView">보기<input type="hidden" name="thumbViewGoodsImage[]" value=""><input type="hidden" name="thumbViewGoodsLabel[]" value=""></span></td>';
		tag			+= '<td class="its-td-align center"><span class="desc goodsthumbCart view" imageType="thumbCart">보기<input type="hidden" name="thumbCartGoodsImage[]" value=""><input type="hidden" name="thumbCartGoodsLabel[]" value=""></span></td>';
		tag			+= '<td class="its-td-align center"><span class="desc goodsthumbScroll view" imageType="thumbScroll">보기<input type="hidden" name="thumbScrollGoodsImage[]" value=""><input type="hidden" name="thumbScrollGoodsLabel[]" value=""></span></td>';
		tag			+= '</tr>';

		$('#goodsImageTable > tbody').append(tag);

		if(fir_col)
			$('.firstCol').attr('rowspan',img_idx);
		else
			help_tooltip();

	});

	//상품승인 -> 미승인시 판매중지자동
	$("input[name='provider_status']").on("click", function(){

		if ($(this).is(':checked') == true && $(this).val() != '1') {
			alert("해당 상품은 '미승인'처리되어 상품 상태는 '판매중지'가 됩니다.");
			$("form[name='goodsRegist'] input[name='goodsStatus'][value='unsold']").attr("checked",true);
		}

	});

	//상품상태 -> 미승인시 판매중지만가능
	$("input[name='goodsStatus']").on("click", function(){

		if ($("input[name='provider_status']:checked").val() == 0 && $(this).val() != 'unsold') {//미승인시
			alert("해당 상품은 '미승인'처리되어 상품 상태는 '판매중지'가 됩니다.");
			$("form[name='goodsRegist'] input[name='goodsStatus'][value='unsold']").attr("checked",true);
		}

	});

	//수정불가
	$("form").on("keydown change focusin selectstart", ".input-box-default-text-code", function(){
		$(this).blur();
		return false;
	});

	/* 상품코드 코드생성넣기*/
	$("#optionLayer").on("click", "#goodsCodeBtn", function(){openDialog("기본코드 자동생성", "makeGoodsCodLay", {"width":"400"});});

	

	/* 구매자 추가입력 사용 만들기 다이얼로그박스 */
	$("#memberInputMake").on("click", function(){
		if	(!$(this).closest('span').hasClass('gray')){
			if ($("input[name='frequentlytypeinputoptck']:checked").val()) {
				var add_goods_seq	= $("select[name='frequentlytypeinputopt']").find("option:selected").val();

				if (add_goods_seq <= 0) {
					alert("옵션정보를 가져올 상품을 선택해 주세요!");
					return false;
				}

				var goods_name		= $("select[name='frequentlytypeinputopt']").find("option:selected").text();
				openDialogConfirm('['+goods_name+'] 상품의 <br/>추가입력옵션 정보를 가져오시겠습니까?',400,200,function(){
					inputoption_frequently_load(add_goods_seq);
					},function(){
						openDialog("추가입력옵션 만들기", "memberInputDialog", {"width":"700","height":"350","show" : "fade","hide" : "fade"});
					});
			}else{
				openDialog("추가입력옵션 만들기", "memberInputDialog", {"width":"900","height":"350","show" : "fade","hide" : "fade"});
			}
		}
	});

	/* 구매자 추가입력 사용 만들기 */
	$("button#addMemberInputMake").on("click",function(){
		var objTr	= $(this).parent().parent().parent();
		var clone	= objTr.clone();
		clone.attr("id","");
		clone.attr("class","memberInput");
		clone.find("button").attr("id","");
		clone.find("span").removeClass("btn-plus");
		clone.find("button").addClass("delMemberInputMake");
		clone.find("span").addClass("btn-minus");

		$("div#memberInputDialog table tbody").append(clone);
		clone.find(".textLimit").show();
		clone.find("input[name='memberInputMakeName[]']").val('');
		clone.find("input[name='memberInputRequire[]']").attr('checked',false);
		clone.find("input[name='memberInputMakeLimit[]']").val(0);
		$("select[name='memberInputMakeForm[]']").on("change",function(){check_memberInputMakeForm($("select[name='memberInputMakeForm[]']").index(this));});

	});

	$("select[name='memberInputMakeForm[]']").on("change",function(){check_memberInputMakeForm($("select[name='memberInputMakeForm[]']").index(this));});

	/* 구매자 추가입력  만들기삭제 */
	$("div#memberInputDialog").on("click", ".delMemberInputMake", function(){$(this).parent().parent().parent().remove();});


	/* 구매자 추가입력 만들기 적용 */
	$("#memberInputMakeApply").on("click", function(){

		for (i=0; i<$("input[name='memberInputMakeName[]']").length; i++) {
			if ($("input[name='memberInputMakeName[]']").eq(i).val() == "") {
				alert('추가 입력명을 입력해 주세요!');
				return false;
			}
		}

		var tag		= get_memberInput_title();
		var target	= $("form div#memberInputLayer");
		target.html(tag);

		tag			= get_memberInput();
		target.find("table").append(tag);
		changeFileStyle();

		var tmp_frequently	= ($("input[name='frequentlyinpbtn']:checked"))?$("input[name='frequentlyinpbtn']:checked").val():0;
		$("input[name='frequentlyinp']").val(tmp_frequently);
		closeDialog("memberInputDialog");
		set_option_select_layout();
	});

	
	/* 구매자 추가입력 */
	$("input[name='memberInputUse']").on("click", function(){

		if (goodsObj.inputs) {
			if (!confirm("추가입력옵션 사용을 해제 할 경우 기존에 작성한 내용은 사라집니다.\n다만, 추가입력옵션 만들기 클릭시 확인하실 수 있습니다.")) {
				$(this).attr("checked",true);
				return;
			}
		}

		show_memberInputUse();
		set_option_select_layout();
	});
	
	if (goodsObj.view_layout)
		$("form[name='goodsRegist'] input[name='viewLayout'][value='" + goodsObj.view_layout + "']").attr("checked",true);

	
	if (goodsObj.goods_status)
		$("form[name='goodsRegist'] input[name='goodsStatus'][value='" + goodsObj.goods_status +"']").attr("checked",true);

	
	if (gl_goods_seq) {
		if (goodsObj.goods_view)
			$("form[name='goodsRegist'] input[name='goodsView'][value='" + goodsObj.goods_view + "']").attr("checked",true);
		else
			$("form[name='goodsRegist'] input[name='goodsView'][value='notLook']").attr("checked",true);
	}


	if (goodsObj.provider_status)
		$("form[name='goodsRegist'] input[name='provider_status'][value='" + goodsObj.provider_status + "']").attr("checked",true);
	else
		$("form[name='goodsRegist'] input[name='provider_status'][value='0']").attr("checked",true);

	
	if (goodsObj.string_price_use) {
		$("form[name='goodsRegist'] input[name='stringPriceUse']").attr("checked",true);
		show_stringPrice();
	}

	$("input[name='minPurchaseLimit']").on('change', function(){
		if (this.value == 'limit') {
			$('input[name="minPurchaseEa"]').attr('disabled', false);
			var minPurchaseEa	= $('input[name="minPurchaseEa"]').val();
			if (minPurchaseEa < 2)
				$('input[name="minPurchaseEa"]').val(2);

		}else {
			$('input[name="minPurchaseEa"]').attr('disabled', true);
			$('input[name="minPurchaseEa"]').val(1);
		}
	});
	$("input[name='minPurchaseLimit']:checked").trigger('change');


	$("input[name='maxPurchaseLimit']").on('change', function(){
		var minPurchaseEa	= parseInt($('input[name="minPurchaseEa"]').val(), 10);
		var maxPurchaseEa	= parseInt($('input[name="maxPurchaseEa"]').val(), 10);

		if (this.value == 'limit') {
			$('input[name="maxPurchaseEa"]').attr('disabled', false);
			if (minPurchaseEa > maxPurchaseEa)
				$('input[name="maxPurchaseEa"]').val(minPurchaseEa + 1);
		}else {
			$('input[name="maxPurchaseEa"]').attr('disabled', true);
			$('input[name="maxPurchaseEa"]').val(minPurchaseEa + 1);
		}
	});
	$("input[name='maxPurchaseLimit']:checked").trigger('change');


	//if (goodsObj.max_purchase_limit)
	//	$("form[name='goodsRegist'] input[name='maxPurchaseLimit'][value='" + goodsObj.max_purchase_limit + "']").attr("checked",true);

	//if (goodsObj.max_purchase_order_limit)
	//	$("form[name='goodsRegist'] select[name='maxPurchaseOrderLimit'] option[value='" + goodsObj.max_purchase_order_limit + "']").attr("selected",true);

	if (goodsObj.member_input_use == '1') {
		$("form[name='goodsRegist'] input[name='memberInputUse']").attr("checked",true);
		show_memberInputUse();
	}

	if (goodsObj.shipping_policy)
		$("input[name='shippingPolicy'][value='" + goodsObj.shipping_policy + "']").attr("checked",true);


	if (goodsObj.goods_shipping_policy)
		$("input[name='goodsShippingPolicy'][value='" + goodsObj.goods_shipping_policy + "']").attr("checked",true);

	if (goodsObj.shipping_weight_policy)
		$("input[name='shippingWeightPolicy'][value='" + goodsObj.shipping_weight_policy + "']").attr("checked",true);


	if (goodsObj.info_seq) {

		$("form[name='tmpContentsFrm'] select[name='info_select'] option[value='" + goodsObj.info_seq + "']").attr("selected",true);

		if($("form[name='tmpContentsFrm'] select[name='info_select'] option:selected").val())
			$("input[name='info_name']").attr("readonly",true).val($("form[name='tmpContentsFrm'] select[name='info_select'] option:selected").text());

	} else if (!gl_goods_seq && goodsObj.common_info_seq) {

		$("form[name='tmpContentsFrm'] select[name='info_select'] option[value='" + goodsObj.common_info_seq + "']").attr("selected",true);

		if($("form[name='tmpContentsFrm'] select[name='info_select'] option:selected").val())
			$("input[name='info_name']").attr("readonly",true).val($("form[name='tmpContentsFrm'] select[name='info_select'] option:selected").text());

	}
	
	/*
	if (goodsObj.editor_view == 'Y') {
		// 상품관리 기본값 설정 에디터 보기 사용으로 설정시 표시
		// 상품 UI 수정으로 인한 에디터 미사용 고정 :: 2016-04-28 lwh
		$("#goodscontentsbtn > button").trigger("click");
		$("#mobilecontentsbtn > button").trigger("click");
		$("#commoncontentsbtn > button").trigger("click");
	}
	*/

	if (goodsObj.relation_type) {
		$("input[name='relation_type'][value='" + goodsObj.relation_type + "']").attr("checked",true);
		if('{goods.relation_type}'=='MANUAL') $("#relation_btn").show();
	}
	
	if (goodsObj.relation_seller_type)
		$("input[name='relation_seller_type'][value='" + goodsObj.relation_seller_type + "']").attr("checked",true);
	

	default_img();
	
	var individual_refund	= (goodsObj.individual_refund == 1) ? 1 : 0;
	$('#individual_refund_1').hide();
	$('#individual_refund_0').hide();
	$('#individual_refund_' + individual_refund).show();
		
	$("input[name='individual_refund'][value='" + individual_refund + "']").attr("checked",true);



	$("input[name='individualindividual_refund_refund']").on("change", function(){
		if($("input[name=''][value='1']").is(":checked")){
			$("input[name='individual_refund_inherit']").removeAttr("disabled");
		}else{
			$("input[name='individual_refund_inherit']").attr("disabled",true);
		}
	}).change();

	$("input[name='individual_export']").on("change", function(){
		$("input[name='individual_return'][value='"+$("input[name='individual_export']:checked").val()+"']").attr("checked",true);
	});

	$("input[name='individual_return']").on("change", function(){
		$("input[name='individual_export'][value='"+$("input[name='individual_return']:checked").val()+"']").attr("checked",true);
	});

	
	if (goodsObj.individual_refund_inherit == 1) {
		$('#individual_refund_inherit_show').show();
		$("input[name='individual_refund_inherit']").attr("checked", true);
	} else {
		$('#individual_refund_inherit_show').hide();
		$("input[name='individual_refund_inherit']").attr("checked", false);
	}

	
	var individual_export	= (goodsObj.individual_export == 1) ? 1 : 0;
	$('#individual_export_1').hide();
	$('#individual_export_0').hide();
	$('#individual_export_' + individual_export).show();
	$("input[name='individual_export'][value='" + individual_export + "']").attr("checked",true);

	
	var individual_return	= (goodsObj.individual_return == 1) ? 1 : 0;
	$('#individual_return_1').hide();
	$('#individual_return_0').hide();
	$('#individual_return_' + individual_return).show();
	$("input[name='individual_return'][value='" + individual_return + "']").attr("checked",true);


	if (gl_service_code =='P_FREE') {
		$("input[name='individual_refund_inherit']").removeAttr("checked").attr("disabled",true);
		$("input[name='individual_refund'][value='1'],input[name='individual_export'][value='1'],input[name='individual_return'][value='1']").attr("checked",true);
		$("input[name='individual_refund'][value='0'],input[name='individual_export'][value='0'],input[name='individual_return'][value='0']").attr("disabled",true);
	}

	// COMMON INFO
	$("select[name='info_select']").on("change", function(){
		var text = $("select[name='info_select'] option:selected").text();
		if(!$(this).val()){
			$("input[name='info_name']").attr("readonly",false).val('');
			return;
		}
		$("input[name='info_name']").attr("readonly",true).val(text);
		$.get('../goods_process/get_info?seq='+$(this).val(), function(response) {
			var data = eval(response)[0];

			// 팝업에 공용정보 내용 집어넣기 :: 2016-05-09 lwh
			$("#view_textarea").text(data.contents);
			Editor.switchEditor($("#view_textarea").data("initializedId"));
			Editor.modify({"content" : data.contents});
		});
	});

	
	if (goodsObj.imageLabel)
		$("input[name='goodsImgLabel']").val(goodsObj.imageLabel);


	$("#memberInputPreview").on("click", function(){
		var optCnt = $("input:[name='memberInputForm[]']").length;
		var height = 100;
		if(optCnt){
			var html = "<div style='border:1px #aaaaaa solid;background-color:#eeeeee;'><table class=\"goods_option_table\" width=\"100%\" cellpadding=\"0\" cellspacing=\"5\" border=\"0\">";

			for(var i=0;i<optCnt;i++){
				html += "<tr><th style='text-align:left;'>"+$("input:[name='memberInputName[]']").eq(i).val()+"</th></tr>";
				html += "<tr><td>";
				var value = $("input:[name='memberInputForm[]']").eq(i).val();
				if(value=='edit'){
					html += "<textarea style='width:300px;' rows='3'></textarea>";
					height += 80;
				}else if(value=='file'){
					html += "<input type='file' class='line' style='width:300px;'>";
					height += 50;
				}else{
					html += "<input type='text' class='line' style='width:300px;'			 style='width:300px;'>";
					height += 50;
				}
				html += "</td></tr>";
			}

			html += "<tr>";
			html += "</tr>";

			html += "</table></div>";

			$("#popPreviewOpt").html(html);
			openDialog("추가입력 미리보기", "popPreviewOpt", {"width":"370","height":height,"show" : "fade","hide" : "fade"});
		}
	});


	$("input[name='relation_count_w']").on("keyup",function(){relation_count_chk();});
	$("input[name='relation_count_h']").on("keyup",function(){relation_count_chk();});


	$("#manager_copy_btn").on("click", function(){
		var goods_seq = $(this).attr("goods_seq");
		var func = "copy_goods('"+goods_seq+"', 'regist');";
		confirm_first_goods(gl_first_goods_date,gl_basic_currency,gl_basic_currency_hangul,gl_basic_currency_nation,'이 상품을 복사해서 상품을 등록하시겠습니까?',func);
	});


	// GOODS
	$(document).on("keydown", "Ctrl+s", function(){
		goods_save('view');
		return false;
	});

	$("input:text").on("keydown", "Ctrl+s", function(){
		goods_save('view');
		return false;
	});

	// 추가혜택 통합설정
	$("#goods_benefits_btn").on("click", function(event){
		$.ajax({
			type: "get",
			url: "../goods/benefits_info",
			data: "goods_seq={goods.goods_seq}&socialcpuse={socialcpuse}",
			success: function(result){
				$("#popup_benefits").html(result);
			}
		});
		openDialog("추가 혜택  통합 설정", "popup_benefits", {"width":"1000","height":"340","show" : "fade","hide" : "fade"});
		event.preventDefault();
		return false;
	});

	/* 화면보기 버튼 */
	$("#viewGoods").closest("li").on("mouseenter", function(){
		$("ul.gnb-subnb",this).stop(true,true).slideDown('fast');
	}).on("mouseleave", function(){
		$("ul.gnb-subnb",this).stop(true,true).slideUp('fast');
	});

	/* 상품상태 설명색상 */
	$("input[name='goodsStatus']").on("change", function(){
		
		if ($(this).is(":checked")) {
			$(".goodsStatusDesc").css('opacity',0.5);
			$(this).closest('tr').find(".goodsStatusDesc").css('opacity',1);
		}

	}).change();

	/* 상품상태 변경시 가용재고체크 */
	$("input[name='goodsStatus']").on("change", function(){
		var chkStockVal		= chk_stockDesc2();
		var chkStatusVal	= $(this, "checked").val();
		var order_runout	= gl_runout;

		if (chkStatusVal == 'runout') {
			if (chkStockVal){
				if (($("input[name='runout_type']:checked").val() == 'goods' && $("input[name='runout']:checked").val() == 'unlimited') || ($("input[name='runout_type']:checked").val() == 'shop' && order_runout == 'unlimited') )
					openDialogAlert("재고와 상관없이 판매할경우 품절로 변경이 불가능합니다.<br/>판매를 중지하시려면 <b style='color:red;'>'재고 확보중'</b> 또는 <b style='color:red;'>'판매중지'</b>로 변경하시면 됩니다.",600,150);
				else
					openDialogAlert("가용재고가 남아 있는 상품으로 품절이 되지 않습니다.",400,150);

				$("input[name='goodsStatus'][value='normal']").attr('checked',true);
				$(".goodsStatusDesc").css('opacity',0.5);
				$("input[name='goodsStatus'][value='normal']").closest('tr').find(".goodsStatusDesc").css('opacity',1);
			}
		} else {
			if($(this).is(":checked")){
				if(!chkStockVal && chkStatusVal == 'normal' ) {

					if (goodsObj.goods_status)
						$("input[name='goodsStatus'][value='" + goodsObj.goods_status + "']").attr('checked',true);
					else
						$("input[name='goodsStatus'][value='runout']").attr('checked',true);

					return;
				}
			}
		}
	});

	/* 상품상태별 이미지 세팅*/
	$("#goodsStatusImage").on("click",function(e){
		$('#popGoodsStatusImage').empty();

		$.ajax({
			type: "get",
			url: "../goods/goods_status_images_setting",
			success: function(result){
				$("#popGoodsStatusImage").html(result);
			}
		});
		openDialog("상품 상태별 이미지 세팅", "popGoodsStatusImage", {"width":"900","height":"630","show" : "fade","hide" : "fade"});
		e.preventDefault();
		return false;
	});

	/* 선택된 상품상태별이미지 변경창 출력 */
	$(".goodsStatusImage").on("click",function(){
		var codecd = $(this).attr('codecd');
		$("input[name='goodsStatusImageCode']").val(codecd);
		$(".nowGoodsStatusImage").html("<img src='"+$(this).attr('src')+"' />");
		closeDialog("popGoodsStatusImageChoice");
		openDialog("이미지 변경", "popGoodsStatusImageChoice", {"width":"570","height":"250","show" : "fade","hide" : "fade"});
	});

	
	$("input[name='runout_type']").on("change",function(){
		check_runout_type();
		check_runout();
	});

	$("input[name='runout']").on("change",function(){
		check_runout();
	});
	$("input[name='ableStockLimit']").on("blur",function(){
		check_runout();
	});

	check_runout_type();
	check_runout();
	
	if (gl_goods_seq)
		chk_stockDesc();

	

	$("#btn_option_infomation").on("click", function(){
		openDialog("옵션이란?", "option_infomation", {"width":"760","height":"760","show" : "fade","hide" : "fade"});
	});

	//가격 디스플레이
	$('button#popStringPriceBtn').on("click",function(){
		if($('#popStringPrice').html()==''){
			$.ajax({
				type: "get",
				url: "../goods/popup_string_price?no=" + gl_goods_seq,
				success: function(result){
					$("#popStringPrice").html(result);
				}
			});
		}
		check_string_price();
		openDialog("구매자(비회원 또는 회원)별 판매가격 디스플레이 세팅", "popStringPrice", {"width":"1080","show" : "fade","hide" : "fade"});
	});

	$("#popStringPrice").on("change", '.string_link_select', function(){
		if (this.value == 'direct')
			$('input[name="' + this.name + '_url"').attr('disabled', false);
		else
			$('input[name="' + this.name + '_url"').attr('disabled', true);
	});

	$("#popStringPrice").on("click", '.string_use_radio', function(){check_string_price(this);});
	
	print_string_price();

	$("#btnGoodsSubInfoDescrioption").on("click", function(){$("input[name='subInfoDesc[]']").val("상세설명참조");});


	$("input[name='frequentlytypeinputoptck']").on("click", function(){
		if ($(this).attr("checked") == "checked") {
			$("#frequentlytypeinputoptlay").removeAttr("disabled");
			$("#frequentlytypeinputoptlay").removeClass("gray");
		} else {
			$("#frequentlytypeinputoptlay").attr("disabled","disabled");
			$("#frequentlytypeinputoptlay").addClass("gray");
		}
	});


	//상품 기본코드 안내
	$(".goods_code_helper").on("click",function(){openDialog("안내) 상품코드 자동생성", "goods_code_helper_lay", {"width":"1130","height":"355","show" : "fade","hide" : "fade"});});

	// 상품 수정시 자동 미승인 처리 기준 안내
	$(".goods_modify_helper").on("click",function(){openDialog('상품 수정 시 자동 미승인 처리 기준', 'unable_provider_status', {'width':'680','height':'260'});});

	//안내)특수 정보 활용
	$("#btn_goods_special_list").on("click",function(){openDialog("특수 정보 활용 안내", "special_newlist", {"width":"760","height":"826","show" : "fade","hide" : "fade"});});

	//티켓상품 > 유효기간 시작 전 카드결제 자동취소 안내
	$("#btn_socialcp_cancel_card").on("click",function(){openDialog("안내) 카드결제 자동취소", "lay_socialcp_cancel_card", {"width":"320","height":"180","show" : "fade","hide" : "fade"});});


	/* 지역 연결 팝업*/
	$("#locationConnectPopup").on("click",function(){
		$("#base_location_container").show();
		$("#provider_location_container").hide();
		$("form[name='locationConnectFrm'] input[name='provider_seq']").val('');
		$("input[type='radio'][name='locationInputMethod'][value='select']").attr('checked',true);
		openDialog("지역 연결", "locationPopup", {"width":800,"height":500});
	});

	/* 연결지역 삭제 */
	$(".locationDelete").on("click",function(){
		var cnt = $("input:[name='connectLocation[]']").length;
		if(cnt>1){
			if($(this).parent().parent().parent().parent().find("input[type='radio']").is(":checked")){
				alert("대표 지역 변경 후 삭제해 주세요.");
				return;
			}
		}
		var ret = true;
		var present = $(this).parent().parent().parent().parent().find("input[name='connectLocation[]']");
		var flag = present.val();

		$("input:[name='connectLocation[]']").each(function(idx){
			if( $(this).val().substring(0,flag.length) == flag ){
				if( present.val().length < $(this).val().length) ret = false;
			}
		});
		if(!ret){
			alert("하위 지역을 먼저 삭제하셔야 합니다.");
			return;
		}

		$(this).parent().parent().parent().parent().remove();

	});

	
	/* 티켓상품 - 취소(환불) 설정 추가 */
	$("#socialcpcancelViewTable button#socialcpcancelAdd").on("click",function() {

		var socialcp_cancel_type	= $("input[name='socialcp_cancel_type']:checked").val();
		if( socialcp_cancel_type == 'payoption' ) {//결제확인후 100% 취소(환불)
			var newClone	= '<tr class="socialcpcancelViewTabletr" >';
			newClone		+= '<td class="its-td" >';
			newClone		+= '	<input type="text" name="socialcp_cancel_day[]" size="3" value="" class="right line onlynumber_signed1" />일 이전';
			newClone		+= '</td>';
			newClone		+= '<td class="its-td">';
			newClone		+= '	<input type="text" name="socialcp_cancel_percent[]"  size="3" class="right line onlynumber percent" value="" />% <span class="red">공제</span>후 취소(환불) 가능';
			newClone		+= '</td>';
			newClone		+= '<td class="its-td-align center">';
			newClone		+= '	<span class="btn-minus"><button type="button" class="socialcpcancelDel"></button></span>';
			newClone		+= '</td>';
			newClone		+= '</tr>';

			var trObj		= $("#socialcpcancelViewTable tbody");

			if ($("#socialcpcancelViewTable tbody tr").length > 9) {
				alert("최대 10개까지만 가능합니다.");
				return false;
			}

			trObj.append(newClone);
			apply_input_style(".socialcpcancelViewTabletr");
		}

	});

	/* 티켓상품 - 취소(환불) 설정 삭제 */
	$("#socialcpcancelViewTable button.socialcpcancelDel").on("click",function(){
		if ($("#socialcpcancelViewTable tbody tr").length > 1)
			$(this).parents(".socialcpcancelViewTabletr").remove();
	});

	$("input[name='socialcp_input_type']").on("click", function(){
		alert("티켓1장의 값어치 설정변경시 옵션의 티켓1장의 값어치를 다시 설정해 주세요!");
		socialcpinputtype();
	});

	$("input[name='socialcp_use_return']").on("click", function() {

		var socialcp_use_return = $("input[name='socialcp_use_return']:checked").val();

		if (socialcp_use_return == '1') {
			$(".socialcp_use_returnlay").removeAttr('disabled');
		} else {
			$(".socialcp_use_returnlay").attr('disabled', 'disabled');
			$(".socialcp_use_returnlay").val('');
			$(".socialcp_use_returnlay").removeAttr('checked');
		}

	});

	$("input[name='socialcp_cancel_type']").on("click", function() {

		$("tr.socialcpcancelViewTabletr").find("input").attr('disabled', 'disabled');
		$("div.socialcpcancelViewdiv").find("input").attr('disabled', 'disabled');
		$("#socialcp_cancel_day_0").attr('disabled', 'disabled');

		var socialcp_cancel_type = $("input[name='socialcp_cancel_type']:checked").val();
		
		switch (socialcp_cancel_type) {
			case	'pay' :
				//결제확인후 100% 취소(환불)
				$("#socialcp_cancel_day_0").removeAttr('disabled');
				break;

			case	'option' :
				//유효기간 100% 취소(환불)
				break;

			default :
				$("tr.socialcpcancelViewTabletr").find("input").removeAttr('disabled');
				$("div.socialcpcancelViewdiv").find("input").removeAttr('disabled');

				if ($("input[name='socialcp_cancel_payoption']").is(":checked"))
					$("input[name='socialcp_cancel_payoption_percent']").removeAttr('disabled');
				else
					$("input[name='socialcp_cancel_payoption_percent']").attr('disabled', 'disabled');
		}

	});

	$("input[name='socialcp_cancel_payoption']").on("click", function() {

		if ($(this).is(":checked"))
			$("input[name='socialcp_cancel_payoption_percent']").removeAttr('disabled');
		else
			$("input[name='socialcp_cancel_payoption_percent']").attr('disabled', 'disabled');

	})


	$("#socialcp_event_tmp").on("click", function(){
		if ($(this).is(":checked"))
			var socialcpevent	= 1;
		else
			var socialcpevent	= 0;

		$("input[name='socialcp_event']").val(socialcpevent);
	});

	$("input[name='goodsShippingPolicy']").on("change",function(){check_goodsShippingPolicy();});
	//$("select[name='shippingPolicy']").bind("change",function(){check_goodsShippingPolicy();});

	check_goodsShippingPolicy();


	$("input[name='coupon_serial_type']").on("click", function() {check_runout();});

	$("#coupon_serial_upload").on("click", function(){

		if ($("input[name='coupon_serial_type'][value='n']").is(":checked")) 
			openDialog("외부 제휴사 시스템 티켓 등록", "coupon_serial_upload_lay", {"width":430,"height":300});

	});

	$(".sum_number").on("click", function(){
		if ($("input[name='coupon_serial_upload']").val()) {
			var listData	= $("input[name='coupon_serial_upload']").val().split(',');
			var listCnt		= listData.length;
			var data		= '';
			var listHTML	= '';
			for (var i=0; i < listCnt; i++) {
				data	= listData[i].split('|');
				if (data[0]) {
					listHTML	+= '<tr>';
					listHTML	+= '<td class="its-td" align="center">'+data[0]+'</td>';
					if (data[1] == 'a') {

						if (data[2])
							listHTML	+= '<td class="its-td">발송완료</td>';
						else
							listHTML	+= '<td class="its-td">발송대기</td>';

					} else if (data[1] == 'y') {
						listHTML	+= '<td class="its-td">등록가능</td>';
					} else {
						listHTML	+= '<td class="its-td">등록불가</td>';
					}

					listHTML	+= '</tr>';
				}
			}

			$("#coupon_serial_list").html(listHTML);

			openDialog("외부 제휴사 시스템 티켓 목록", "coupon_serial_list_lay", {"width":400,"height":800});
		}
	});

	/* 관련상품 조건 선택 버튼 */
	$("button.relationCriteriaButton").on("click",function(){
		var displayResultId			= $(this).attr('dp_id');
		var auto_condition_use_id	= $(this).attr('use_id');
		var criteria				= $("#"+displayResultId).val();
		var kind					= $(this).attr('kind');
		open_criteria_condition(displayResultId,auto_condition_use_id,criteria,kind);
	});

	/* 상품 검색 버튼 */
	$("button.relationGoodsButton").on("click",function(){
		var displayResultId = $(this).attr('dp_id');
		open_goods_search(displayResultId);
	});
	

	if (socialcpuse_flag) {
		/* 티켓상품그룹 찾기버튼 */
		$("button#coupon_group_search").on("click", function() {
			var group_seq		= ($("#social_goods_group").val())?$("#social_goods_group").val():'0';
			var provider_seq	= $("input[name='provider_seq']").val();
			var provider_name;

			if(provider_seq){
				if(provider_seq == 1){
					provider_name ='본사';
				}else{

					if (gl_goods_seq)
						provider_name = gl_provider_name;
					else
						provider_name =  $("input[name='provider_name']").val();

				}
				addFormDialog('./social_goods_group?type=write&sel_group_seq='+group_seq+'&provider_seq='+provider_seq, '700', '450', '['+provider_name+']티켓상품그룹 찾기 ','false');
			}else{
				openDialogAlert("입점사를 선택해주세요.",400,150,function(){
					$("select[name='provider_seq_selector']").next(".ui-combobox").children("input").eq(0).focus();
				});
				return false;
			}
		});

		//티켓상품그룹 선택시
		$("body").on("click", ".social_goods_group_sel", function(){
			var social_goods_group_seq	= $(this).attr("social_goods_group_seq");
			var social_goods_group_name	= $(this).attr("social_goods_group_name");
			$("#social_goods_group").val(social_goods_group_seq);
			$(".social_goods_group_name").val(social_goods_group_name);
			$('#dlg').dialog('close');
		});

		// 티켓상품 취소(환불) 설명예시화면
		$("button#btn_ticket_goods_refund_helper").on("click", function(){
			openDialog("설명 예시", "ticket_goods_refund_helper", {"width":"590","height":"390"});
		});

		// mapView 기능 추가 :: lwh 2014-03-31
		if (goodsObj.isAddr == 'Y')
			$(".mapView").attr('disabled',false);
		else
			$(".mapView").attr('disabled',true);
	}

	setCriteriaDescription();
	setCriteriaDescription_upgrade();
	

	// 판매마켓 설정
	$(".set-openmarket").on("click", function(){
		$.ajax({
			type: "get",
			url: "../openmarket/set_use_mall",
			data: "openType=div&orgvalinputname=openmarket_send_mall_id[]&resfunc=set_send_mall",
			success: function(result) {
				$("#openmarket_lay").html(result);
				openDialog("판매마켓별 상품정보 전송 여부 설정", "openmarket_lay", {"width":"600","height":"450"});
			}
		});
	});

	// 연동 업체 설정 확인
	$(".chk-linkage-company-mall").on("click", function(){

		var resultHTML	= '';
		$.getJSON('../openmarket/chk_linkagemall_status?goodsSeq=' + gl_goods_seq, function(result) {
			resultHTML	= '<div>해당 상품은 연동 업체 관리환경에서는</div>';
			if (result.status) {
				resultHTML	+= '<div><span class="red">';
				var data	= result.mall;
				var d		= 0;
				for	(var mallcode in data){
					if	(d > 0)	resultHTML	+= ', ';
					resultHTML	+= data[mallcode];
					d++;
				}
				resultHTML	+= '</span>에 판매하겠다고 설정되어 있습니다.</div>';
			}else{
				resultHTML	+= '<div class="red">판매마켓이 설정되어 있지 않습니다.</div>';
				resultHTML	+= '<div>연동 업체 관리환경에서 해당 상품의 판매마켓을 설정해 주십시오.</div>';
			}
			$("#chk_linkagemall_lay").html(resultHTML);
			openDialog("연동 업체 설정 확인하기", "chk_linkagemall_lay", {"width":"500","height":"150"});
		});
	});
	

	/* 이미지 호스팅 일괄 업데이트 팝업*/
	$("#openmarketimghostingftp").bind("click",function(){
		openDialog("설명 이미지를 이미지호스팅으로 변경하기", "openmarketimghostinglay", {"width":650,"height":350});
	});

	//원본이미지 삭제여부
	$("#imagedelete").bind("click",function(){
		if ($("#imagedelete").is(':checked')) {
			openDialogConfirm('원본이미지를 삭제하겠습니까?<br/>삭제된 이미지는 복구 되지 않습니다!',500,160,function(){
				$("#imagedelete").attr("checked",true);
			},function(){
				$("#imagedelete").removeAttr("checked");
			});
		}
	});

	/* 이미지 호스팅 일괄업데이트 */
	$("#imagehostinggoodssave").on("click",function(){
		var hostname = $("#imghostinghostname").val();
		var username	= $("#imghostingusername").val();
		var password	= $("#imghostingpassword").val();
		var hostinguse	= $("#imghostinguse").val();

		if (!hostname || !username || !password) {
			alert("이미지 호스팅 FTP 정보를 정확히 입력해 주세요!");
			return;
		}


		openDialogConfirm('PC/테블릿용 상품설명정보를 변경하겠습니까?<br/>변경된 데이터는 복구 되지 않습니다!',500,160,function(){
			$("#imghostingsavegoods_seq").val(gl_goods_seq);
			$("#imghostingsavemode").val('onlyone');
			var initializedId = $("#goodscontents").data('initializedId');
			Editor.switchEditor(initializedId);
			//var goodscontents = Editor.getContent(); // 에디터미사용 :: 2016-05-04 lwh
			var goodscontents = $("#goodscontents").val();
			if(!goodscontents || goodscontents.toLowerCase() == "<p>&nbsp;</p>"  || goodscontents.toLowerCase() == "<p><br></p>" ){
				alert('PC/테블릿용 설명을 입력해 주세요.');
				$("#goodscontents").focus();
				return false;
			}

			$.ajax({
				type: "post",
				'dataType' : 'json',
				url: "../goods_process/batch_modify_imagehostgin",
				data: "no={goods.goods_seq}&hostname="+hostname+"&username="+username+"&password="+password+"&contents="+encodeURIComponent(goodscontents),
				success: function(result) {
					if( result.result ) {
						var goodscontents	= result.contents;
						$("#goodscontents_view").html(goodscontents);
						$("#goodscontents").html(goodscontents);
						var goodsSeq		= gl_goods_seq;
						// 바로 저장 또는 임시저장
						if(goodsSeq){
							alert('저장되었습니다.');
							$("input[name='goodsSeq']").val(goodsSeq);
							$("input[name='contents_type']").val('goodscontents');
							var newContant = '<input type="hidden" name="mode" val="ftp"/><textarea name="view_textarea" id="view_textarea" class="daumeditor" style="width:100%;height:500px;" contentHeight="500px">'+goodscontents+'</textarea>';
							$(".view_contents_area").html(newContant);
							$("#tmpContentsFrm").submit();
						}else{
							alert('업로드가 완료되었습니다.');
						}
						$("input[name='mobile_contents_copy']").val('N');
						$("#mobile_contents_view").show();
						$("#mobile_contents_desc").hide();
					}else{
						openDialogAlert(result.msg,400,150);
					}
				}
			});
		},function(){
		});
	});

	$("button.px_infomation").on("click", function(){
		$.ajax({
			type: "get",
			url: "../openmarket/notice_pop",
			data: {'type':'info'},
			success: function(result){
				$("#px_infomation").html(result);
				openDialog("다중 판매마켓 - 반드시 정독하셔야 하는 자주하는 질문", "px_infomation", {"width":"80%","height":"870"});
			}
		});
	});

	$("button.goods-name-copy").on("click", function(){
		$("input[name='goodsNameLinkage']").focus();
		$("input[name='goodsNameLinkage']").val($("input[name='goodsName']").val());
	});

	$("button.keyword-copy").on("click", function(){
		$("input[name='keywordLinkage']").focus();
		$("input[name='keywordLinkage']").val($("input[name='keyword']").val());
	});

	$("button.keyword_preview").on("click", function(){
		if($("input[name='keywordLinkage']").val() == "") {
			alert("오픈마켓 검색어를 입력 후 확인해주세요.");
			return false;
		}
		$.ajax({
			type: "post",
			url: "../goods/openmarket_keyword",
			data: {'keyword':$("input[name='keywordLinkage']").val()},
			dataType : 'json',
			success: function(result){
				if(result.shoplinker) {
					$(".keyword_firstmall").hide();
					$(".keyword_shoplinker").show();
					$(".shoplinker_keyword").html(result.shoplinker);
				} else {
					var api = ['storefarm','coupang','open11st'];
					$(".keyword_shoplinker").hide();
					$.each(api, function( i, val) {
						var g = $("."+val);
						if ( typeof result[val] != 'undefined' ) {
							$(g).find('td').eq(1).html(result[val]);
							$(g).show();
						} else {
							$(g).hide();
						}
						
					});
				}
				openDialog('오픈마켓 검색어', 'keyword_linkage_info_dialog', {'width':950,'height':250} );
			}
		});
	});
	
	if (goodsObj.linkage_service) {

		$("input[name='chkGoodsNameLinkage']").on("change", function(){
			if ($(this).is(":checked"))
				$(".divisionGoodsNameLinkage").show();
			else
				$(".divisionGoodsNameLinkage").hide();
		});

		if (goodsObj.linkage_service)
			$("input[name='chkGoodsNameLinkage']").attr('checked',true).trigger('change');

	}
	

	$("button.src_ready_send_goods").on("click", function(){
		$.ajax({
			type: "get",
			url: "../openmarket/src_ready_send_goods",
			data: {},
			success: function(result){
				$("#src_ready_send_goods").html(result);
				openDialog("전송 대기 상품 검색", "src_ready_send_goods", {"width":"80%","height":"600"});
			}
		});
	});

	//동영상 노출안내
	$("#btnVideoGuide").on("click",function(){
		openDialog("상품 상세페이지에서의 상품사진 또는 동영상 노출안내", "#displayVideoGuide", {"width":"900","show" : "fade","hide" : "fade"});
	});

	$(".waterMarkImageSetting").on("click",function(){
		$.ajax({
			type: "get",
			url: "../setting/watermark_setting?layerid=watermark_setting_popup",
			success: function(result){
				$("div#watermark_setting_popup").html(result);
			}
		});
		openDialog("워터마크 설정", "watermark_setting_popup", {"width":"700","height":"510","show" : "fade","hide" : "fade"});
	});

	$(".waterMarkImageApply").on("click",function(){watermark();});
	$(".waterMarkImageCancel").on("click",function(){watermark_recovery();});


	// 빅데이터 PC 안내 화면
	$("button#btn_bigdata_screen_p").on("click", function(){openDialog("안내) 데스크탑 화면", "bigdata_pc_screen", {"width":"1030","height":"780"});});

	// 빅데이터 MOBILE 안내 화면
	$("button#btn_bigdata_screen_m").on("click", function(){openDialog("안내) 모바일 화면", "bigdata_mobile_screen", {"width":"860","height":"750"});});

	//입점 마케팅 상품명 개별설정 선택시
	$("#feed_goods_use").on("change", function() {
		$('#feed_goods_name_view').hide();
		$("#feed_goods_name").attr('disabled', true);

		if (this.value == 'Y') {
			$("#feed_goods_name").attr('disabled', false);
			$('#feed_goods_name_view').show();
			$("#feed_goods_name").val("{"+"product_name"+"}");
		}
	});


	

	// 성인상품 설정여부 체크 :: 2015-03-10 lwh
	$("#adult_goods").on("click", function(){

		if (goodsObj.adult_chk != 'Y') {
			$(this).attr('checked',false);
			if(confirm('성인 쇼핑몰을 운영 하시려면 먼저 휴대폰인증&아이핀 서비스를 설정하셔야 합니다.\n설정>회원>본인확인으로 이동하시겠습니까?'))
				location.href = "/admin/setting/member?gb=realname";
		}

	});

	$('input.cal-len').each(function(){calculate_input_len(this);});

	chgfeedinfo();

	$("button.bigdataCriteriaButton").live("click",function(){
		var displayResultId	= $(this).attr('dp_id');
		var criteria		= $("#"+displayResultId).val();
		var kind			= $(this).attr('kind');

		open_criteria_condition(displayResultId,'',criteria,kind);
	});


	$(".color-check label input").on("click", function(){
		if ($(this).is(':checked'))
			$(this).parents().addClass("active");
		else
			$(this).parents().removeClass("active");
	});

	$( "select[name='provider_seq_selector']" ).combobox().on("change", function(){
		if	($(this).find('option:selected').attr('disabled')){
			openDialogAlert('종료된 입점사입니다.', 400, 150, function(){});
			if	($("input[name='provider_seq']").val()){
				$(this).find("option[value='" + $("input[name='provider_seq']").val() + "']").attr('selected', true).change();
			}else{
				$(this).find('option:selected').attr('selected', false);
			}
			$(this).combobox('destroy').combobox();
		}else{
			$("input[name='provider_seq']").val($(this).val());
			$("input[name='provider_name']").val($("option:selected",this).text());
		}
	});

	$("#nation_all").on("click", function() {
		if (this.checked === true) {
			$('.nations').attr('checked', true);
			$('.hscode_num').attr('disabled', false);
			$('.hscode_tax').attr('disabled', false);
			$('.hscode_type_text').removeClass('disabled');
			$('.hscode_unit_text').removeClass('disabled');
			
		} else {
			$('.nations').attr('checked', false);
			$('.hscode_num').attr('disabled', true);
			$('.hscode_tax').attr('disabled', true);
			$('.hscode_type_text').attr('disabled', true);
			$('.hscode_type_text').addClass('disabled');
			$('.hscode_unit_text').removeClass('disabled');
		}

	});

	$('.nations').on("change", function() {
		var nationKey	= this.value;
		$("#nation_all").attr('checked', false);
		
		if (this.checked === true) {
			$('input[name="hscode_num[' + nationKey + ']"').attr('disabled', false);
			$('input[name="hscode_tax[' + nationKey + ']"').attr('disabled', false);
			$('.' + nationKey + '_type_text').removeClass('disabled');
			$('.' + nationKey + '_unit_text').removeClass('disabled');
		} else {
			$('input[name="hscode_num[' + nationKey + ']"').attr('disabled', true);
			$('input[name="hscode_tax[' + nationKey + ']"').attr('disabled', true);
			$('.' + nationKey + '_type_text').addClass('disabled');
			$('.' + nationKey + '_unit_text').addClass('disabled');
		}
	});


	$('.hscode_all_btn').on("click", function() {
		var target			= $(this).attr('target');
		var targetName		= $(this).attr('target_name');
		var targetValue		= $.trim($('#' + target + '_all').val());
		var targetValueInt	= parseInt(targetValue,10);
		var targetText		= targetValue;

		if (targetValueInt < 1)
			targetText		= '';
		else if (targetValueInt < 10)
			targetText		= '0' + targetValueInt;
		else
			targetText		= targetValueInt;
		
		switch (target) {
			case	'hscode_type' :
				if (targetValueInt > 0 && typeof hscodeTypeList[targetValueInt] != 'string') {
					$('#hscode_type_all').val('')
					alert("유효하지 않는 '류' 코드입니다. 다시 확인해 주세요");
					return;
				}
				
				targetText	= (targetValueInt > 0) ? '제' + targetText + '류' : '';

			case	'hscode_unit' :
				$('.' + target + '_text:not(.disabled)').html(targetText);


			default :
				$('.' + target + ':enabled').val(targetValue);
		}
			
	});
	

	$('input[name="possible_pay_type"]').on("change", function() { payMethodChange(this.value) });
	$('input[name="display_terms_set"]').on("change", function() { displayTermsChange(this.value) });
	$('#display_terms_type').on("change", function() {
		if (this.value == "LAYAWAY")
			$('.ableShippingDateLay').show();
		else
			$('.ableShippingDateLay').hide();
	});
	$('#display_terms').on("click", function() { openDialog("노출 설정", "display_terms_lay", {"width":"950","show" : "fade","hide" : "fade"}); });
	$('input[name="display_terms_set"]').on("change", function() {
		$('#display_terms_type').val('LAYAWAY').trigger('change');
	});

	
	$(".colorpicker").customColorPicker();

	$('#display_terms_begin, #display_terms_end').on("change", function() {
		var target			= this.id;
		var selectDate		= this.value;
		var splitDate		= selectDate.split('-');

		if (splitDate.length < 3)
			return;
		
		var dateObj			= new Date(selectDate);
		
		if (isNaN(dateObj.getTime()))
			return;

		if (target == 'display_terms_begin') {
			var toMsTime	= dateObj.getTime() - 86400000;
			var toDisplay	= '#display_terms_begin_before';
		} else {
			var toMsTime	= dateObj.getTime() + 86400000;
			var toDisplay	= '#display_terms_end_after';
		}

		dateObj.setTime(toMsTime);
		
		var toDate			= dateObj.toISOString().substring(0,10);
		$(toDisplay).html(toDate);

	});

	$('#display_terms_type').on("change", function() {
		if (this.value == 'LAYAWAY')
			$('#display_terms_text').val('[예약판매]');
		else
			$('#display_terms_text').val('');
	});

	displayTermsChange(goodsObj.display_terms);
	$('#display_terms_begin, #display_terms_end').trigger('change');

	$('#subOptionProcessBtn').on("click", function(){openDialog("추가구성옵션 상황별 처리", "subOptionProcessSet", {"width":"1050","show" : "fade","hide" : "fade"});});




	//대량구매 설정 ↓
	$('#promotionViewSet').on("click", "#multiDiscountSet", function() {openDialog("대량구매", "multiDiscountDialog", {"width":"500","show" : "fade","hide" : "fade"});});

	$('select[name="multi_discount_unit"]').on('change', function(){
		
		var unitText	= $('select[name="multi_discount_unit"] option:selected').text();

		if (unitText == '%')
			$('.discount_unit').text(unitText);
		else
			$('.discount_unit').text(unitText + ' / 1개');
	});
	
	$('#multiDiscountTable').on("blur", 'input[name="discount_over_qty[]"]:eq(0)', function(){
		var nowOver		= parseInt(this.value, 10);
		var nowUnder	= parseInt($('input[name="discount_under_qty[]"]').eq(0).val(),10);
		
		if (isNaN(nowOver) || nowOver < 2) {
			alert('시작 수량이 2 보다작습니다.');
			this.value	= 2;
		}

		if (nowOver >= nowUnder) {
			alert('미만 수량이 ' + nowOver + '보다 같거나 작습니다.');
			$('input[name="discount_under_qty[]"]').eq(0).val(nowOver + 1);
			$('input[name="discount_under_qty[]"]').eq(0).trigger('blur');
		}
	});

	$('#multiDiscountTable').on("blur", 'input[name="discount_under_qty[]"]', function(){
		var nowIndex	= $('input[name="discount_under_qty[]"]').index(this);		
		var nowOver		= parseInt($('input[name="discount_over_qty[]"]').eq(nowIndex).val(),10);
		var nowUnder	= parseInt(this.value, 10);

		if (nowIndex == 0 && (isNaN(nowOver) || nowOver < 2)) {
			nowOver		= 2;
			$('input[name="discount_over_qty[]"]').eq(0).val(2);
		}

		if (nowOver >= nowUnder) {
			alert('미만 수량이 ' + nowOver + '보다 같거나 작습니다.');
			$('input[name="discount_under_qty[]"]').eq(nowIndex).val(nowOver + 1);
		}

		changeDiscountSet(nowIndex + 1)
	});


	$('.addDiscountSet').on("click", function(){
		
		var unitText	= $('select[name="multi_discount_unit"] option:selected').text();
		unitText		= (unitText == '%') ? unitText : unitText + ' / 1개';

		var baseTr	 = '<tr>';
		baseTr		+= '<td class="its-td-align pd10 center"><span class="btn-minus"><button type="button" class="delDiscountSet"></button></span></td>';
		baseTr		+= '<td class="its-td-align pd10">';
		baseTr		+= '<input type="text" name="discount_over_qty[]" value="0" class="line onlynumber" size="4" maxlength="5"/> 개 이상';
		baseTr		+= '<span class="discount_under_qty">';
		baseTr		+= ' <input type="text" name="discount_under_qty[]" value="0" class="line onlynumber" size="4" maxlength="5"/> 개 미만';
		baseTr		+= '</span>';
		baseTr		+= '</td>';
		baseTr		+= '<td class="its-td-align pd10">';
		baseTr		+= '<input type="text" name="discount_amount[]" value="0" class="line onlynumber" size="7" maxlength="10"/>';
		baseTr		+= '<span class="discount_unit">' + unitText + '</span>';
		baseTr		+= '</td>';
		baseTr		+= '</tr>';

		var lastOver	= parseInt($('input[name="discount_over_qty[]"]:last').val(),10);
		var lastUnder	= parseInt($('input[name="discount_under_qty[]"]:last').val(),10);
		var totalSetCnt	= $("#multiDiscountTable tbody tr").length;

		lastOver		= (isNaN(lastOver)) ? 0 : lastOver;
		lastUnder		= (isNaN(lastUnder)) ? 0 : lastUnder;
		
		if (lastOver >= lastUnder && totalSetCnt > 0) {
			alert('수량을 확인해주세요');
			return;
		}
		
		if (totalSetCnt == 0) {
			var targetElement	= $(baseTr);
			var lastUnder		= 2;
			$('.max_qty_set').show();
		} else {
			var targetElement	= $("#multiDiscountTable tbody tr:last").clone();
		}
		
	
		if (totalSetCnt == 1) {
			$("#multiDiscountTable tbody tr:first").find('.btn-minus').hide();
			$(targetElement).find('.btn-minus').show();
			$(targetElement).find('input[name="discount_over_qty[]"]').attr('readonly', true).addClass('readonly-color');
		}
	
				
		targetElement.find('input[name="discount_over_qty[]"').val(lastUnder);
		targetElement.find('input[name="discount_under_qty[]"').val(lastUnder + 1);
		targetElement.find('input[name="discount_amount[]"').val(0);

		$("#multiDiscountTable tbody").append(targetElement);

		$('input[name="discount_under_qty[]"]:last').trigger('change');
		checkDiscountSet();
	});


	$('#multiDiscountTable').on("change", "input[name='discount_under_qty[]']:last", function(){$('input[name="discount_max_over_qty"]').val(this.value);});

	$('#multiDiscountTable').on("click", ".delDiscountSet", function(){
		var targetTr	= $(this).parents('tr');
		var trIndex		= $('.delDiscountSet').index(this) + 1;

		targetTr.remove();

		var totalSetCnt	= $("#multiDiscountTable tbody tr").length;
		if (totalSetCnt == 0)
			$('.max_qty_set').hide();
		else if (totalSetCnt == 1)
			$("#multiDiscountTable tbody tr:first").find('.btn-minus').show();

		
		changeDiscountSet(trIndex - 1);
		checkDiscountSet();
	});
	
	// "대량구매" 라인추가
	$('#applyMultiDiscountBtn').on('click', function() {
		var trEm = $('.row-multi-discount').first(), rowspan = 1;
		var toHTML1 = '', toHTML2 = '';

		var discountSetCnt	= $('input[name="discount_over_qty[]"]').length;
		var discountBtn		= '<th class="its-th-align center">대량 구매</th><th class="its-th-align left cyanblue" style="border-left:0"><span class="btn small gray"><button id="multiDiscountSet" type="button">설정</button></span></th>';
		var unitText		= $('select[name="multi_discount_unit"] option:selected').text();
		var unitValue		= $('select[name="multi_discount_unit"]').val();

		unitText			= (unitText == '%') ? unitText : unitText + ' / 1개';

		// row-remove
		$('.info-table-style .row-multi-discount').not(':first').remove();

		if (discountSetCnt == 0) {
			$('td:eq(0)', trEm).html('<span class="gray">미설정</span>');
			$('td:eq(1)', trEm).html('');
			// set-rowspan
			rowspan = $('.info-table-style .row-multi-discount').length;
			$('th:eq(0), th:eq(1)', trEm).attr('rowspan', rowspan);
			
			closeDialog("multiDiscountDialog");
			return true;
		}

		var multiDiscountList	= [];
		var discountSet			= {};

		for (i = 0; i < discountSetCnt; i++) {
			
			overCnt		= parseInt($('input[name="discount_over_qty[]"]').eq(i).val(),10);
			underCnt	= parseInt($('input[name="discount_under_qty[]"]').eq(i).val(),10);
			amount		= parseInt($('input[name="discount_amount[]"]').eq(i).val(),10);

			overCnt		= (isNaN(overCnt)) ? 0 : overCnt;
			underCnt	= (isNaN(underCnt)) ? 0 : underCnt;
			amount		= (isNaN(amount)) ? 0 : amount;
			rowCnt		= i + 1;


			if (overCnt >= underCnt) {
				alert(rowCnt + '번째 상품수량을 확인해주세요');
				return false;
			}


			discountSet				= {};
			discountSet.overCnt		= overCnt;
			discountSet.underCnt	= underCnt;
			discountSet.amount		= amount;
			
			multiDiscountList.push(discountSet);
		}

		for (i = 0; i < discountSetCnt; i++) {
			row		= multiDiscountList[i];
			toHTML1 = ''
			+'<div style="margin:5px 0;">'
			+row.overCnt + '개 이상'
			+ '<input type="hidden" name="discountOverQty[]" value="' + row.overCnt + '"/>';	
			if(discountSetCnt > 1){
				toHTML1 += ' ~ ' + row.underCnt + '개 미만' + '<input type="hidden" name="discountUnderQty[]" value="' + row.underCnt + '"/>';
			}
			toHTML1 += '</div>';
			toHTML2 = ''
			+row.amount + ' ' + unitText
			+'<input type="hidden" name="discountAmount[]" value="' + row.amount + '"/>';
			if(i==0) {
				$('td:eq(0)', trEm).html(toHTML1);
				$('td:eq(1)', trEm).html(toHTML2);
			} else if( discountSetCnt > 1){
				$('tr.row-multi-discount').last().after('<tr class="row-multi-discount"><td class="its-td">'+toHTML1+'</td><td class="its-td">'+toHTML2+'</td></tr>');
			}
		}

		var maxOverQty	= parseInt($('input[name="discount_max_over_qty"]').val(), 10);
		var maxAmount	= parseInt($('input[name="discount_max_amount"]').val(), 10);

		maxOverQty	= (isNaN(maxOverQty)) ? 0 : maxOverQty;
		maxAmount		= (isNaN(maxAmount)) ? 0 : maxAmount;


		toHTML1 = ''
		+'<div style="margin:5px 0;">'+maxOverQty + '개 이상'+'</div>'
		+'<input type="hidden" name="discountMaxOverQty" value="' + maxOverQty + '"/>';

		toHTML2 = ''
		+maxAmount + ' ' + unitText
		+'<input type="hidden" name="discountMaxAmount" value="' + maxAmount + '"/>';

		if( discountSetCnt > 1) $('tr.row-multi-discount').last().after('<tr class="row-multi-discount"><td class="its-td discount_qty_td">'+toHTML1+'</td><td class="its-td discount_amount_td">'+toHTML2+'</td></tr>');

		$("#discountUnit").val(unitValue);		

		// set-rowspan
		rowspan = $('.info-table-style .row-multi-discount').length;
		$('th:eq(0), th:eq(1)', trEm).attr('rowspan', rowspan);

		closeDialog("multiDiscountDialog");
	});
	
	
	$('.open_new_popup').click(function() {
		var openLink	= $(this).attr('href');
		window.open(openLink);
	});

	setOptionStockSetText();


	$('.shipping_group_tb').on('DOMSubtreeModified', function(){
		if ($('.direct_store_use').val() == '1')
			$('.shopPickUp').show();
		else
			$('.shopPickUp').hide();
	});
	
	$('#colorMultiCheck').on('click', function(){
		if ($('input[name="color_pick[]"]:not(:checked)').length < 1) {
			$('input[name="color_pick[]"]').attr('checked', false);
			$('input[name="color_pick[]"]').parent().removeClass('active');
		} else {
			$('input[name="color_pick[]"]').attr('checked', true);
			$('input[name="color_pick[]"]').parent().addClass('active');
		}
	});

	$('#optionLayer').on('blur', 'input[name="goodsCode"]' , function(){$('.goodsCode').html(this.value)});
	
	// HSCODE관련
	$("select[name='hscode_selector']").css({'width': '150px'}).combobox()
		.change(function(){

			var selectedHSCode	= $(this).val();

			console.log(selectedHSCode);
			if( selectedHSCode != 0 ){
				$("input[name='hscode']").val(selectedHSCode);
				$("input[name='hscode_name']").val($("option:selected",this).text());

				$.ajax({
					'type'		: "get",
					'url'		: '../goods/hscode_setting_regist',
					'data'		: {'hscode_common':selectedHSCode,'mode':'json'},
					'dataType'	: 'json',
					'global'	: false,
					'success'	: function(res){

						$("#hscode_view").find("thead tr:last-child").remove();
						$("#hscode_view").find("tbody tr").remove();

						/* title 재정의*/
						var titleHtml = "<tr>";
						titleHtml = titleHtml + '<th class="its-th-align center nation">수입국가</th>';
						titleHtml = titleHtml + '<th class="its-th-align center nation_code">수입국가코드</th>';
						for(var j=0; j< res.hscode_items[0].export_nation_name.length; j++){
							titleHtml = titleHtml + '<th class="its-th-align center tax">'+res.hscode_items[0].export_nation_name[j]+'</th>';
						}

						$("#hscode_view thead .rate").attr("colspan",res.hscode_items[0].export_nation_name.length);
						$("#hscode_view").find("thead").append(titleHtml);
			
						/* 선택한 hscode데이터 그리기 */
						var row_cnt		= res.hscode_items.length;
						var sectionHtml = "<tr>";

						sectionHtml = sectionHtml + '<td class="its-td center pd10" rowspan="'+row_cnt+'">'+res.hscode_name+'</td>';
						sectionHtml = sectionHtml + '<td class="its-td center pd10" rowspan="'+row_cnt+'">'+res.hscode_common+'</td>';
							
						for(var i=0; i < row_cnt; i++){

							if(i > 0){ sectionHtml = sectionHtml + '<tr>'; }

							sectionHtml = sectionHtml + '<td class="its-td center pd10">'+res.hscode_items[i].nation_name+'</td>';
							sectionHtml = sectionHtml + '<td class="its-td center pd10">'+res.hscode_items[i].hscode_nation+'</td>';

							for(var j=0; j< res.hscode_items[i].customs_tax.length; j++){
								sectionHtml = sectionHtml + '<td class="its-td center pd10">'+res.hscode_items[i].customs_tax[j]+'%</td>';
							}
							if(i > 0){ sectionHtml = sectionHtml + '</tr>'; }
						}

						sectionHtml = sectionHtml + '</tr>';

						$("#hscode_view").show();
						$("#hscode_view").find("tbody").append(sectionHtml);
					},
					'error': function(e){
					}
				});

			}else{
				$("input[name='hscode']").val('');
				$("input[name='hscode_name']").val('');
				
				$("#hscode_view").find("thead tr:last-child").remove();
				$("#hscode_view").find("tbody tr").remove();

				/* title 재정의*/
				var titleHtml = "<tr>";
				titleHtml = titleHtml + '<th class="its-th-align center nation">수입국가</th>';
				titleHtml = titleHtml + '<th class="its-th-align center nation_code">수입국가코드</th>';
				titleHtml = titleHtml + '<th class="its-th-align center tax"></th>';

				$("#hscode_view thead .rate").attr("colspan",1);
				$("#hscode_view").find("thead").append(titleHtml);

			}


		}).next(".ui-combobox").children("input").css({'width': '150px'})
		.bind('focus',function(){
			if($(this).val()==$( "select[name='hscode_selector'] option:first-child" ).text()){
				$(this).val('');
			}
		})
		.bind('mouseup',function(){
			if($(this).val()==''){
				$( "select[name='hscode_selector']").next(".ui-combobox").children("a.ui-combobox-toggle").click();
			}
	});

	$("#hscode_detail").bind("click",function(){
		window.open("about:blank").location.href="https://unipass.customs.go.kr/clip/index.do";
	});
	$("#hscode_set").bind("click",function(){
		window.open("about:blank").location.href="../goods/hscode_setting";
	});
	$("table tbody#subInfoTable").sortable({items:'tr'});

	// EP 노출 배송비 설정 :: 2017-02-22 lwh
	$("input[name='feed_pay_type']").on('change', function(){
		ep_market_set();
	});

	// 추가 배송비 텍스트 체크 :: 2017-02-22 lwh
	$("#feed_add_txt").on('keyup', function(){
		ep_addtxt_chk();
	});

	// 배송 변경시 마켓팅정보 :: 2017-02-23 lwh
	$("#shipping_group_seq").on('change', function(){
		feed_ship_chk();
	});

	// 전달 데이터 체크 :: 2017-02-23 lwh
	feed_ship_chk();
});

