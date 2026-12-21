#!/bin/sh
# Kumo theme for Zigbee2MQTT: compose entrypoint wrapper. Adds kumo.css to the end of the app's stylesheet each time the
# container starts, then starts the app as normal. https://github.com/alteredpark/Kumo
css=/kumo-theme/kumo.css
mark='Kumo theme for Zigbee2MQTT'
if [ -s "$css" ]; then
  for f in $(ls /app/node_modules/zigbee2mqtt-windfront/dist/assets/*.css 2>/dev/null); do
    [ -w "$f" ] || { echo "kumo-theme: cannot write $f" >&2; continue; }
    [ -f "$f.kumo-orig" ] || cp -p "$f" "$f.kumo-orig"
    { cat "$f.kumo-orig"; echo; cat "$css"; } > "$f"
    rm -f "$f.br" "$f.gz"   # compressed copies would be served instead
    grep -q "$mark" "$f" && echo "kumo-theme: added to $f"
  done
fi
[ $# -gt 0 ] || set -- /sbin/tini -- node index.js
exec docker-entrypoint.sh "$@"
