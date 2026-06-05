$(document).ready(function() {
    $("input[name='ssl']").change(function(){
        if($(this).is(":checked")){
            $(".ssl_kind_tbody").hide();
            if($(this).val()){
                $("#ssl_kind_tbody_"+$(this).val()).show();
            }
        }
    }).change();

    /* IP 입력칸 포커싱 처리*/
    $(".ip_input").each(function(){
        var that = this;
        $("input",this).each(function(idx){
            $(this).bind('change keyup',function(event){
                // 쉬프트, 탭키는 무시
                if(event.keyCode==9 || event.keyCode==16) return;

                $(this).val($(this).val().replace(/[^0-9.]/g,""));

                thisInput = this;

                var check_band_ok = function(thisClassValue){
                    thisClassValue = parseInt(thisClassValue);

                    if(thisClassValue<0 || thisClassValue>255){
                        openDialogAlert("0~255 사이의 숫자만 입력해주세요.",400,140,function(){
                            $(thisInput).val('').focus();
                        });
                        return false;
                    }

                    if($(thisInput).val()!='0'){
                        $(thisInput).val($(thisInput).val().replace(/^0*/g,""));
                    }

                    return true;
                };

                if($(this).val().length>=3 || (/[.]/).test($(this).val())){
                    var val = $(this).val();

                    for(var i=0;i<val.length;i++){
                        if(val.substring(i,i+1)=='.'){
                            $(this).val(val.substring(0,i));
                            if(!check_band_ok($(this).val())) return;
                            $("input",that).eq(idx+1).focus().val(val.substring(i+1,val.length)).change();
                            break;
                        }

                        if(val.substring(0,i+1).length>=3){
                            $(this).val(val.substring(0,i+1));
                            if(!check_band_ok($(this).val())) return;
                            if(val.substring(i+1,i+2)=='.'){
                                $("input",that).eq(idx+1).focus().val(val.substring(i+2,val.length)).change();
                            }else{
                                $("input",that).eq(idx+1).focus().val(val.substring(i+1,val.length)).change();
                            }
                            break;

                        }


                    }
                }

                check_band_ok($(this).val());
            });

            $(this).bind('keydown',function(event){

                // 백스페이스 처리
                if(event.keyCode==8 && $(this).val().length==0){
                    if(idx>0){
                        $("input",that).eq(idx-1).focus();
                        $("input",that).eq(idx-1).val($("input",that).eq(idx-1).val().substring(0,2));

                        return false;
                    }
                }

                // 점 처리
                if(event.keyCode==190 || event.keyCode==110){
                    if(idx<4 && $(this).val().length>=1){
                        $("input",that).eq(idx+1).focus();
                    }
                    return false;
                }

            });

        });
    });

    /* 차단IP 추가 버튼 */
    $("#btn_add_banip").click(function(){
        var ip = '';
        var ip_end = false;

        var ipInputSelector = ".new_ip_input input";
        for(var i=0;i<$(ipInputSelector).length;i++){
            $(ipInputSelector).eq(i).val($(ipInputSelector).eq(i).val().replace(/ /,''));
            if($(ipInputSelector).eq(i).val().length){
                if(ip_end){
                    openDialogAlert("아이피 중간을 비워둘 수 없습니다.",400,140,function(){
                        $(ipInputSelector).eq(i-1).focus();
                    });
                    return;
                }
                ip += $(ipInputSelector).eq(i).val();
                if(i<3) ip += '.';
            }else{
                ip_end = true;
            }
        }

        add_banip(ip,'prepend');

    });

    /* 차단IP 검색 버튼*/
    $("#btn_search_banip").click(function(){

        var ip = '';
        $(".search_ip_input input").each(function(idx){
            if($(this).val()){
                if(idx) ip += '.';
                ip += $(this).val();
            }
        });	

        $("#ip_list .ip_item").each(function(){
            if($("input[name='protectIp[]']",this).val().substring(0,ip.length)==ip){
                $(this).show();
            }else{
                $(this).hide();
            }
        });

        $(".search_ip_input input").attr("disabled",true);
        $(this).attr("disabled",true);

    });

    /* 차단IP 검색 초기화 버튼*/
    $("#btn_reset_banip").click(function(){
        $("#btn_search_banip").removeAttr("disabled");
        $(".search_ip_input input").removeAttr("disabled");
        $(".search_ip_input input").val('').eq(0).focus();
        $("#ip_list .ip_item").show();
    });

    /* 추가 IP 입력폼 엔터키 */
    $(".new_ip_input input").bind('keydown',function(event){
        if(event.keyCode=='13'){
            $("#btn_add_banip").click();
            return false;
        }
    });

    /* 검색 IP 입력폼 엔터키 */
    $(".search_ip_input input").bind('keydown',function(event){
        if(event.keyCode=='13'){
            $("#btn_search_banip").click();
            return false;
        }

        if(event.keyCode=='27'){
            $("#btn_reset_banip").click();
            return false;
        }
    });

    /* 보안서버 신청 버튼 */
    $("#btn_ssl_regist").click(function(){
        window.open("https://firstmall.kr/ec_hosting/addservice/ssl.php");
    });

    /* 보안서버 직접입력 체크박스 */
    $("input[name='ssl_external']").change(function(){
        if($(this).is(':checked')){
            $("#ssl_external_area").show();
        }else{
            $("#ssl_external_area").hide();
        }
    }).change();
});