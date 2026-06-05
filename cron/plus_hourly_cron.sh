#!/usr/bin/perl
use strict;

my ($sec, $min, $hour, $mday, $mon, $year, $wday, $yday, $isdst) = localtime;
$year = $year+1900;
$mon = $mon+1;
if($mon<10){ $mon = "0".$mon;}
if($mday<10){ $mday = "0".$mday;}
my $THIS_DATETIME	= $year.$mon.$mday."_".$hour.$min.$sec;
my $THIS_DATE		= $year.$mon.$mday.$hour;
my $LOG_FILE		= "/home/waykiki/cron/cron_log/cron_hourly_".$THIS_DATE.".log";

# 30일 지난 cron log 삭제 dayliy cron이 지움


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
	if(-f $document_root."/app/controllers/_gabiaFront.php"){
		print "SHELL => ".$domain."(".$document_root.")"."\n";
		my  $res = `/usr/local/php/bin/php $document_root/index.php _gabiaFront create_display_cache >> $LOG_FILE`;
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
