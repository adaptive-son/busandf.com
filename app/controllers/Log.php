<?php 
define('BASEPATH') OR exit('no direct script access allowed');

class Log extends CI_Controller {
	public function __construct() {
		parent::__construct();
	}
	public function index() {
		log_message("error", "Error Message");
		log_message("debug", "Debug Message");
		log_message("info", "Infomational Message");
	}
}
