<?
	function defaultScript($source, $tpl){
		return str_replace("</head>","{=defaultScriptFunc()}</head>",$source);
	}
?>