#!/bin/sh
# Kumo theme for Chaptarr: compose entrypoint wrapper. Adds kumo.css to the end of the app's stylesheet each time the
# container starts, then starts the app as normal. https://github.com/alteredpark/Kumo
css=/kumo-theme/kumo.css
mark='Kumo theme for Chaptarr'
if [ -s "$css" ]; then
  for f in $(find /app/UI/Content -name '*.css' -exec grep -l 'PageHeader-header' {} +); do
    [ -w "$f" ] || { echo "kumo-theme: cannot write $f" >&2; continue; }
    [ -f "$f.kumo-orig" ] || cp -p "$f" "$f.kumo-orig"
    { cat "$f.kumo-orig"; echo; cat "$css"; } > "$f"
    rm -f "$f.br" "$f.gz"   # compressed copies would be served instead
    grep -q "$mark" "$f" && echo "kumo-theme: added to $f"
  done
fi
[ $# -gt 0 ] || set -- dotnet /app/Chaptarr.dll -nobrowser -data=/config
exec /entrypoint.sh "$@"
