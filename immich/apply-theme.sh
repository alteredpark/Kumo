#!/bin/sh
# Kumo theme for Immich: compose entrypoint wrapper. Copies kumo.js into the web app and adds it to index.html each time the
# container starts, then starts Immich as normal. The colours stay in Administration > Settings > Theme > Custom CSS.
# https://github.com/alteredpark/Kumo
js=/kumo-theme/kumo.js www=/build/www
if [ -s "$js" ] && [ -f "$www/index.html" ]; then
  cp "$js" "$www/kumo.js"
  [ -f "$www/index.html.kumo-orig" ] || cp -p "$www/index.html" "$www/index.html.kumo-orig"
  sed 's|</head>|<script src="/kumo.js" defer></script></head>|' "$www/index.html.kumo-orig" > "$www/index.html"
  rm -f "$www/index.html.br" "$www/index.html.gz"   # compressed copies would be served instead
  grep -q 'kumo.js' "$www/index.html" && echo "kumo-theme: added kumo.js to $www/index.html"
fi
# Sidebar: the 10 most recently changed albums under Albums (Immich shows 3; the number is in its app code). Does nothing
# if a new Immich version changes that code.
for f in $(grep -rlF 'getTime()).slice(0,3)}' "$www/_app/immutable" 2>/dev/null); do
  sed 's/getTime()).slice(0,3)}/getTime()).slice(0,10)}/' "$f" > "$f.kumo-tmp" && cat "$f.kumo-tmp" > "$f" && rm -f "$f.kumo-tmp"
  # Immich serves the .br/.gz copies and expects them to exist, so they are made again from the changed file, not removed
  node -e 'const z=require("zlib"),fs=require("fs"),f=process.argv[1],b=fs.readFileSync(f);fs.writeFileSync(f+".br",z.brotliCompressSync(b));fs.writeFileSync(f+".gz",z.gzipSync(b,{level:9}))' "$f"
  echo "kumo-theme: 10 recent albums in the sidebar ($f)"
done
exec start.sh "$@"
