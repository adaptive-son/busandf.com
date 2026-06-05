$(document).ready(function() {

	$('#page-global-btn').css('top', 67);
	$('.page-manual-btn').css('top', 67);

	$('#page-title-bar').on('classChange', function(){console.log('a');
		if ($(this).hasClass('flyingMode')) {
			$('#page-global-btn').css('top', 77);
			$('.page-manual-btn').css('top', 77);
		} else {
			$('#page-global-btn').css('top', 67);
			$('.page-manual-btn').css('top', 67);
		}
	});

	$('input.cal-len').each(function(){calculate_input_len(this);});

	//이미지보기
	$("#goodsImageTable").on("click", '.view', function() {
		var nowImageKey		= $(this).attr('imageType');
		var nowImageName	= goodsObj.goods_image_size[nowImageKey]['name'];
		
		var idx			= $(this).parent().parent().index();
		var src			= $("input[name='" + nowImageKey + "GoodsImage[]']").eq(idx).val()+ '?' + new Date().getTime();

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
			$("#viewImgtmp").attr("src",$(this).attr("src"));
			var sizetxt = $("#viewImgtmp").width() + ' X ' + $("#viewImgtmp").height();
			$("#filesize").html(sizetxt);
		});
		//이미지사이즈 체크를 위해 마지막에 위치함
	});

	openDialog("이미지 업로드 <span class='desc'>이미지 파일을 업로드합니다.</span>", "imageUploadDialog", {"width":500,"height":300,"autoOpen":false,"close":function(){
		$("#imageUploadButton").uploadifyCancel();
		$("#imageUploadButtonQueue").empty();
		$("#imageUploadButton").uploadifyClearQueue();
	}});


	// 상품사진 일괄등록 :: 2016-05-02 lwh
	$("#goodsImageTable").on("click", ".batchImageRegist", function(){
		var idx = $(this).parent().parent().parent().index();
		window.open('popup_image?division=all&no=' + gl_goods_seq + '&idx='+idx,'','width=900,height=350,toolbar=no,titlebar=no,scrollbars=no,resizeable');
	});

	// 상품사진 개별등록 :: 2016-05-02 lwh
	var goodsLink		= '';
	$("#goodsImageTable").on("click", '#eachImageRegist', function(){
		var division = $("input[name='imgKind']").val();
		var divisionIdx = $("input[name='idx']").val();
		var height = 280;
		if(division == 'view') height = 430;
		
		if(gl_goods_seq)
			goodsLink	= '&no=' + gl_goods_seq;
		else 
			goodsLink	= '';

		window.open('popup_image?division=' + division + goodsLink + '&idx='+divisionIdx,'','width=550,height='+height);
	});

	if(gl_goods_seq)
		goodsLink	= '?no=' + gl_goods_seq;
	else 
		goodsLink	= '';

	// 상품사진 멀티일괄등록 :: 2016-04-29 lwh
	$("#goodsImageTable").on("click", ".batchImageMultiRegist", function(){
		var idxcnt	= $(".batchImageRegist").length;
		var imgcnt	= goodsObj.imagesCount;

		window.open('popup_image_multi' + goodsLink,'','width=900,height=450,toolbar=no,titlebar=no,scrollbars=yes,resizeable');
	});

	// 순서변경 및 삭제 :: 2016-05-03 lwh
	$("#goodsImageTable").on("click", ".ImageSort", function(){window.open('popup_image_sort' + goodsLink,'','width=500,height=650,toolbar=no,titlebar=no,scrollbars=yes,resizeable');});
	

	$("#goodsImageTable").on("click", "#imgDownload", function(){
		var src	= $("#viewImg").attr("src");
		src		= src.split('?');

		actionFrame.location.href = "../../common/download?downfile="+escape(src[0]);
	});

	$("#goodsImageTable").on("click", "#goodsImageAdd", function(){

		var fir_col = $('.firstCol').attr('rowspan');

		if(!fir_col)
			fir_col = 0;

		var img_idx	= Number(fir_col) + 1;
		var tag		= '';

		tag			+= '<tr class="cut-tr cutnum'+img_idx+'">';

		if (!fir_col) {

			tag		+= '<td class="its-td-align left firstCol pdl30" rowspan="1">';
			tag		+= '<span class="btn large cyanblue"><button type="button" class="batchImageMultiRegist" style="width:120px;">멀티일괄등록</button></span>';
			tag		+= '&nbsp;<span class="helpicon" title="<b>멀티일괄등록이란?</b><br>쇼핑몰에서 상품 사진은 여러 페이지에서 보여지게 되며,<br>각각의 페이지에 알맞은 사이즈로 나타나야 합니다.<br>멀티일괄등록이란 입력된 일괄등록 사이즈 설정값을 기준으로 <br>필요한 사이즈의 상품 여러개의 사진을 한꺼번에 등록합니다.<br><br><b>일괄등록이란?</b><br>일괄등록이란 입력된 일괄등록 사이즈 설정값을 기준으로 <br>필요한 사이즈의 상품 사진을 한 번에 등록합니다.<br><br><b>개별등록이란?</b><br>일괄등록으로 등록된 상품사진을 개별적으로 변경하여 등록합니다."></span>';
			tag		+= '<div class="pdt10"><span class="btn large cyanblue"><button type="button" class="ImageSort" style="width:120px;">순서변경 및 삭제</button></span></div>';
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

	if (goodsObj.imageLabel)
		$("input[name='goodsImgLabel']").val(goodsObj.imageLabel);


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

					if (goodsObj.goods_status) {
						$("input[name='goodsStatus'][value='" + goodsObj.goods_status + "']").attr('checked',true);
					} else {
						$("input[name='goodsStatus'][value='runout']").attr('checked',true);
					}

					return;
				}
			}
		}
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


	check_runout_type();
	check_runout();


	// default
	if (goodsObj.provider_status)
		$("form[name='goodsRegist'] input[name='provider_status'][value='" + goodsObj.provider_status + "']").attr("checked",true);
	else
		$("form[name='goodsRegist'] input[name='provider_status'][value='0']").attr("checked",true);



	/* 상품코드 코드생성넣기*/
	$("#optionLayer").on("click", "#goodsCodeBtn", function(){openDialog("기본코드 자동생성", "makeGoodsCodLay", {"width":"400"});});

	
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

	if (gl_goods_seq)
		chk_stockDesc();
});

