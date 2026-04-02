@echo off
setlocal

set ZIP="c:\Program Files\7-Zip\7z.exe"
set ARCHIVE=deploy_%date:~6,4%%date:~3,2%%date:~0,2%_%time:~0,2%%time:~3,2%%time:~6,2%.zip
set ARCHIVE=%ARCHIVE: =0%

echo Creating %ARCHIVE%...

%ZIP% a -tzip %ARCHIVE% ^
  amocrm ^
  wp-content ^
  wp-config.php ^
  robots.txt ^
  favicon.ico ^
  mailru-domain1ybxTxq9U8IpK4vG.html ^
  -xr!*.bat ^
  -xr!*.zip ^
  -xr!*debug.txt ^
  -xr!*amo_log.txt ^
  -xr!wp-content\cache ^
  -xr!wp-content\backups-dup-lite ^
  -xr!wp-content\backups-dup-pro ^
  -xr!wp-content\docket-cache-data ^
  -xr!wp-content\wpo-cache ^
  -xr!wp-content\upgrade ^
  -xr!wp-content\upgrade-temp-backup

echo Done: %ARCHIVE%
pause
