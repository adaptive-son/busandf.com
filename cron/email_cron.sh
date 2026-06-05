#!/usr/bin/perl

use strict;

my ($sec, $min, $hour, $mday, $mon, $year, $wday, $yday, $isdst) = localtime;
$year = $year+1900;
$mon = $mon+1;
if($mon<10){ $mon = "0".$mon;}
if($mday<10){ $mday = "0".$mday;}
my $THIS_DATETIME       = $year.$mon.$mday."_".$hour.$min.$sec;
my $THIS_DATE           = $year.$mon.$mday;
my $LOG_FILE            = "/home/waykiki/cron/cron_log/email_".$THIS_DATE.".log";

system('touch '.$LOG_FILE);

system('echo "[......................... '.$THIS_DATETIME.' CRON START ...................]" >> '.$LOG_FILE);
system('echo " " >> '.$LOG_FILE);

my $filename = "/usr/local/apache/conf/extra/httpd-vhosts.conf";
my $whole_file;

open (FILE, "<", $filename)  or  die "Failed to read file $filename : $! \n";
local $/;
$whole_file = <FILE>;
close(FILE);

while ($whole_file =~ m#\<VirtualHost \*:80\>(.*?)ServerName ([^\#]*?)\n([^\#]*?)DocumentRoot ([^\#]*?)\n(.*?)\</VirtualHost\>#sg) {
        my $domain = $2;
        my $document_root = $4;

	 if(-f $document_root."/cron_email.php"){
		print "SHELL => ".$domain."(".$document_root.")"."\n";
		system('echo "SHELL => '.$domain.'('.$document_root.'/cron_email.php)" >> '.$LOG_FILE);
		my  $res = `/usr/local/php/bin/php $document_root/index.php _batch cron_send_email >> $LOG_FILE`;
		print $res;
	}
	else{
		print "WEB => ".$domain."(".$document_root.")"."\n";
		system('echo "WEB => '.$domain.'/_batch/cron_send_email" >> '.$LOG_FILE);
		my  $res = `lynx -dump $domain/_batch/cron_send_email >> $LOG_FILE`;
		print $res;
	}

}

my ($sec, $min, $hour, $mday, $mon, $year, $wday, $yday, $isdst) = localtime;
$year = $year+1900;
$mon = $mon+1;
if($mon<10){ $mon = "0".$mon;}
if($mday<10){ $mday = "0".$mday;}
my $END_DATETIME        = $year.$mon.$mday."_".$hour.$min.$sec;

system('echo "[......................... '.$END_DATETIME.' CRON END ...................]" >> '.$LOG_FILE);
system('echo " " >> '.$LOG_FILE);



