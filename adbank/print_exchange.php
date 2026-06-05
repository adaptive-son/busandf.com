<?php
/**
**신규 주문건이 있는지 확인 한다.
**/
include('./lib.php');
?>
<script src="/app/javascript/jquery/jquery-2.2.4.min.js" ></script>
<script type="text/javascript">
	function Update_Order(val){
		$.ajax({
			type: "GET",
			url: "./ajax/ajax_getOrder.php",
			success: function(args){
				var threadData = args.threadData;
				for(i=0;i<threadData.length;i++){
					//console.log(order_seq);
					var order_seq = threadData[i].order_seq;
					var item_seq = threadData[i].item_seq;
					open_new_order(order_seq,item_seq);
				}
			},
			error: function(e){
			}
		});
	}
	setInterval(function() {
		 Update_Order();
	}, 50000);
	Update_Order();

	function open_new_order(order_seq,item_seq){
		var left = (screen.width-100)/2;
		var top = (screen.height-120)/2;
		window.open("./newOrderPop.php?order_seq="+order_seq+"&item_seq="+item_seq,'neworder'+order_seq,'left='+left+',top='+top+',toolbar=0,scrollbars=0,location=no,status=0,menubar=0,width=380,height=982');
	}
</script>