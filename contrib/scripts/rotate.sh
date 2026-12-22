#!/bin/ksh
LOGSPATH=/home/participantUI/logs
ROTATEPATH=/opt/rotations/nginx
APPLOG=/home/participantUI/{{domain_name}}/frontend/runtime/logs/app.log
ts=$(date +%Y%m%d-%H%M%S)
LOGS="{{domain_name}}-access.log {{domain_name}}-php-access.log {{domain_name}}-error.log"

pid=$(cat "$LOGSPATH/{{domain_name}}-nginx.pid")
[ "$(ps -o comm= -p "$pid")" = nginx ] || { echo "nginx not running, not rotating" >&2; exit 1; }

for f in $LOGS; do
  [ -s "$LOGSPATH/$f" ] && mv "$LOGSPATH/$f" "$LOGSPATH/$f.$ts"
done

kill -USR1 "$pid"
sleep 1

[ -s "$APPLOG" ] && mv "$APPLOG" "$ROTATEPATH/app.log.$ts" && gzip -f "$ROTATEPATH/app.log.$ts"

# ModSecurity keeps this file open: copy, then truncate in place
f=modsec_audit.log
[ -s "$LOGSPATH/$f" ] && cp "$LOGSPATH/$f" "$ROTATEPATH/$f.$ts" && : > "$LOGSPATH/$f" && gzip -f "$ROTATEPATH/$f.$ts"

for f in $LOGS; do
  [ -f "$LOGSPATH/$f.$ts" ] && mv "$LOGSPATH/$f.$ts" "$ROTATEPATH/$f.$ts" && gzip -f "$ROTATEPATH/$f.$ts"
done
