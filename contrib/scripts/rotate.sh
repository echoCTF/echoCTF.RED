#!/bin/ksh
LOGSPATH=/home/participantUI/logs
ROTATEPATH=/opt/rotations/nginx
ts=$(date +%Y%m%d)
LOGS="echoctf.red-access.log echoctf.red-php-access.log echoctf.red-error.log modsec_audit.log"

for f in $LOGS; do
  [ -s "$LOGSPATH/$f" ] && mv "$LOGSPATH/$f" "$LOGSPATH/$f.$ts"
done

kill -USR1 "$(cat $LOGSPATH/echoctf.red-nginx.pid)"
sleep 1

for f in $LOGS; do
  [ -f "$LOGSPATH/$f.$ts" ] && mv "$LOGSPATH/$f.$ts" "$ROTATEPATH/$f.$ts" && gzip -f "$ROTATEPATH/$f.$ts"
done
