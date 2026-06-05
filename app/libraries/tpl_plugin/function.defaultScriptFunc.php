<?
	function defaultScriptFunc(){
		$CI =& get_instance();
		$GA_config = config_load('GA');
		$ret = "";

		if($GA_config["ga_visit"] == "Y" && !$_GET['popup'] && !$_GET['iframe'] && !preg_match('/admin\//',$CI->uri->uri_string)){
			$send = "ga('send', 'pageview');";
			$ret = "<script>
			(function(i,s,o,g,r,a,m){i['GoogleAnalyticsObject']=r;i[r]=i[r]||function(){
			(i[r].q=i[r].q||[]).push(arguments)},i[r].l=1*new Date();a=s.createElement(o),
			m=s.getElementsByTagName(o)[0];a.async=1;a.src=g;m.parentNode.insertBefore(a,m)
			})(window,document,'script','//www.google-analytics.com/analytics.js','ga');
			ga('create', '{$GA_config['ga_id']}', 'auto');
			ga_require_ec = false;
			".$send."
			</script>";
		}

		// bxslider 필수 스크립트로 PC, 모바일스킨에서 삭제 후 defaultScriptFunc 삽입 2018-07-18
		$ret .= "<script type='text/javascript' src='/app/javascript/plugin/jquery.bxslider.js'></script>";
		return $ret;
	}
?>