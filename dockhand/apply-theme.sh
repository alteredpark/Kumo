#!/bin/sh
# Kumo theme for Dockhand: compose entrypoint wrapper. Adds kumo.css to the end of the app's stylesheet each time the
# container starts, then starts the app as normal. https://github.com/alteredpark/Kumo
css=/kumo-theme/kumo.css
mark='Kumo theme for Dockhand'
if [ -s "$css" ]; then
  for f in $(find /app/build/client -name '*.css' -exec grep -l 'theme-dark-nord' {} +); do
    [ -w "$f" ] || { echo "kumo-theme: cannot write $f" >&2; continue; }
    [ -f "$f.kumo-orig" ] || cp -p "$f" "$f.kumo-orig"
    { cat "$f.kumo-orig"; echo; cat "$css"; } > "$f"
    rm -f "$f.br" "$f.gz"   # compressed copies would be served instead
    grep -q "$mark" "$f" && echo "kumo-theme: added to $f"
  done
fi
# The theme lists: Kumo after Default in both Light theme and Dark theme (Settings > General > Appearance; the lists are in the
# app's code, once for the browser and once for the server). Each step does nothing if a new version changes that code; Kumo then stays
# out of the lists.
for f in $(find /app/build -name '*.js' -exec grep -lF '{id:"default",name:"Default",preview:"#3b82f6"},{id:"catppuccin"' {} + 2>/dev/null); do
  [ -w "$f" ] || { echo "kumo-theme: cannot write $f" >&2; continue; }
  sed 's/{id:"default",name:"Default",preview:"#3b82f6"},{id:"catppuccin"/{id:"default",name:"Default",preview:"#3b82f6"},{id:"kumo",name:"Kumo",preview:"#0D41AA"},{id:"catppuccin"/g' "$f" > "$f.kumo-tmp" && cat "$f.kumo-tmp" > "$f" && rm -f "$f.kumo-tmp" "$f.br" "$f.gz"
  echo "kumo-theme: Kumo added to the theme lists ($f)"
done
# ... and in the server's list of theme names it accepts when the setting is saved
for f in $(find /app/build/server -name '*.js' -exec grep -lF '["default","catppuccin",' {} + 2>/dev/null); do
  [ -w "$f" ] || { echo "kumo-theme: cannot write $f" >&2; continue; }
  sed 's/\["default","catppuccin",/["default","kumo","catppuccin",/g' "$f" > "$f.kumo-tmp" && cat "$f.kumo-tmp" > "$f" && rm -f "$f.kumo-tmp" "$f.br" "$f.gz"
  echo "kumo-theme: Kumo added to the accepted theme names ($f)"
done
exec /sbin/tini -- /usr/local/bin/docker-entrypoint.sh "$@"
