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
# The theme list: Kumo, Kumo Light and Kumo Dark after Default (the list is in the app's code). Does nothing if a new version
# changes that code; the themes then stay out of the list.
for f in $(grep -lF '["","Light","Dark","Abyss"' /app/node_modules/zigbee2mqtt-windfront/dist/assets/*.js 2>/dev/null); do
  [ -w "$f" ] || { echo "kumo-theme: cannot write $f" >&2; continue; }
  sed 's/\["","Light","Dark","Abyss"/["","Kumo","Kumo Light","Kumo Dark","Light","Dark","Abyss"/' "$f" > "$f.kumo-tmp" && cat "$f.kumo-tmp" > "$f" && rm -f "$f.kumo-tmp" "$f.br" "$f.gz"
  echo "kumo-theme: Kumo added to the theme list ($f)"
done
# Dashboard: 3 columns of device tiles up to 2560px wide (WindFront's shared column count gives 4 from 1280px, which squeezes
# the controls). Only the Dashboard's own call is changed: Home, Groups and the device pages keep WindFront's count.
for f in /app/node_modules/zigbee2mqtt-windfront/dist/assets/Dashboard-*.js; do
  [ -f "$f" ] || continue
  grep -q 'innerWidth<2560?3:6' "$f" && continue
  if grep -q 'innerWidth<2048?3:6' "$f"; then   # an earlier patch (cut-off at 2048px) still in the container: move it to 2560px
    sed 's/innerWidth<2048?3:6/innerWidth<2560?3:6/' "$f" > "$f.kumo-tmp" && cat "$f.kumo-tmp" > "$f" && rm -f "$f.kumo-tmp" "$f.br" "$f.gz"
    echo "kumo-theme: Dashboard set to 3 columns ($f)"; continue
  fi
  a=$(grep -oE 'import\{u as [A-Za-z_]+[,}][^;]*useColumnCount' "$f" | sed -E 's/import\{u as ([A-Za-z_]+).*/\1/')
  [ -n "$a" ] && grep -q "=$a()" "$f" || { echo "kumo-theme: Dashboard column count not found in $f, left alone" >&2; continue; }
  [ -w "$f" ] || { echo "kumo-theme: cannot write $f" >&2; continue; }
  sed "s/=$a()/=Math.min($a(),innerWidth<2560?3:6)/" "$f" > "$f.kumo-tmp" && cat "$f.kumo-tmp" > "$f" && rm -f "$f.kumo-tmp" "$f.br" "$f.gz"
  echo "kumo-theme: Dashboard set to 3 columns ($f)"
done
[ $# -gt 0 ] || set -- /sbin/tini -- node index.js
exec docker-entrypoint.sh "$@"
