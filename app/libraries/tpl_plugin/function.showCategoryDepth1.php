<?php

function showCategoryDepth1($category_code,$parents=array(),$return=false)
{
	$CI =& get_instance();

	if($category_code){
		$CI->load->model('categorymodel');
		
		$categorys['category_code'] = $CI->categorymodel->split_category($category_code);

		if($categorys['category_code'])foreach($categorys['category_code'] as $code){
			$categorys['category'][] = $CI->categorymodel->one_category_name($code);
		}
	}
	
	if ( $return ) return $categorys;

	echo '<ul>';
								echo '<li><a href="#">홈</a></li>';
	foreach($parents as $v){
		echo "		<li class='item'>{$v}";
		echo "		</li>";
	}
	if($categorys){

		foreach($categorys['category'] as $k=>$v){
			echo "		<li id='{$categorys['category_code'][$k]}'><button type='button' onclick=\'location.href=catalog?code={$categorys['category_code'][$k]}\'>{$v}</button>";
			echo "			<ul class='sub_menu1'></ul>";
			echo "		</li>";
		}

	}
	echo "</li>";
	echo '	</ul>';


	if($categorys){
		echo "
			<script>
			$('div.navigator ul li').mouseenter(function(){

				var tag = '';
				var obj = $(this);
				$.getJSON('category?code='+$(this).attr('id'), function(data) {
					if(data && data.length){
						
						for(var i=0;i<data.length;i++){
							tag += \"<li><a href='catalog?code=\"+data[i].category_code+\"'>\"+data[i].title+\"</a></li>\";
						}
						console.log(tag)
						obj.find('ul.sub_menu1').html(tag);
						
						if($('div.navigator ul li').is('.selected')) 
						{
							$('div.navigator ul li').removeClass('selected');
						}else{
							obj.addClass('selected')
						}	
					}
				});
		
			}).mouseleave(function(){				
				$(this).removeClass('selected');				
			});
			</script>
		";
	}
}

function showCategoryThis(){
echo 1;
}
?>

