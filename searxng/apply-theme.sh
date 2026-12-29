#!/bin/sh
# Kumo theme for SearXNG: compose entrypoint wrapper. Adds kumo.css to the end of the app's stylesheet each time the
# container starts, then starts the app as normal. https://github.com/alteredpark/Kumo
# It also writes SearXNG's version into --kumo-version, which the short footer shows.
css=/kumo-theme/kumo.css
ver=$(sed -n 's/^VERSION_STRING = "\(.*\)"$/\1/p' /usr/local/searxng/searx/version_frozen.py 2>/dev/null)
mark='Kumo theme for SearXNG'
if [ -s "$css" ]; then
  for f in $(ls /usr/local/searxng/searx/static/themes/simple/sxng-ltr.min.css /usr/local/searxng/searx/static/themes/simple/sxng-rtl.min.css 2>/dev/null); do
    [ -w "$f" ] || { echo "kumo-theme: cannot write $f" >&2; continue; }
    [ -f "$f.kumo-orig" ] || cp -p "$f" "$f.kumo-orig"
    { cat "$f.kumo-orig"; echo; cat "$css"; [ -n "$ver" ] && printf ':root { --kumo-version: "%s"; }\n' "$ver"; } > "$f"
    rm -f "$f.br" "$f.gz"   # compressed copies would be served instead
    grep -q "$mark" "$f" && echo "kumo-theme: added to $f"
  done
fi
exec /usr/local/searxng/entrypoint.sh "$@"
