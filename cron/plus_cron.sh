#!/usr/bin/perl

use strict;

my ($sec, $min, $hour, $mday, $mon, $year, $wday, $yday, $isdst) = localtime;
$year = $year+1900;
$mon = $mon+1;
if($mon<10){ $mon = "0".$mon;}
if($mday<10){ $mday = "0".$mday;}
my $THIS_DATETIME	= $year.$mon.$mday."_".$hour.$min.$sec;
my $THIS_DATE		= $year.$mon.$mday;
my $LOG_FILE		= "/home/waykiki/cron/cron_log/cron_".$THIS_DATE.".log";

# 30일 지난 cron log 삭제
system('find /home/waykiki/cron/cron_log/ -type f -name \'*.log\' -mtime +30 -exec rm -f {} \;');


# 로그파일 생성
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
	my $domain = $2;	# 도메인
	my $document_root = $4;	# 디렉토리

	# cron 파일이 있으면 쉘호출
	if(-f $document_root."/cron.php"){
		print "SHELL => ".$domain."(".$document_root.")"."\n";
		system('echo "SHELL => '.$domain.'('.$document_root.'/cron.php)" >> '.$LOG_FILE);
		my  $res = `/usr/local/php/bin/php $document_root/index.php _gabia daily_cron_method >> $LOG_FILE`;
		my  $res = `/usr/local/php/bin/php $document_root/index.php _batch daily >> $LOG_FILE`;
		
		print $res;
	}
	# cron 파일이 없으면 웹호출
	else{
		print "WEB => ".$domain."(".$document_root.")"."\n";
		system('echo "WEB => '.$domain.'/_gabia/daily_cron_method" >> '.$LOG_FILE);
		my  $res = `lynx -dump $domain/_gabia/daily_cron_method >> $LOG_FILE`;
		print $res;
	}
}

my ($sec, $min, $hour, $mday, $mon, $year, $wday, $yday, $isdst) = localtime;
$year = $year+1900;
$mon = $mon+1;
if($mon<10){ $mon = "0".$mon;}
if($mday<10){ $mday = "0".$mday;}
my $END_DATETIME	= $year.$mon.$mday."_".$hour.$min.$sec;

system('echo "[......................... '.$END_DATETIME.' CRON END ...................]" >> '.$LOG_FILE);
system('echo " " >> '.$LOG_FILE);
