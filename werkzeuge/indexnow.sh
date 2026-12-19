#!/bin/bash
# Usage: indexnow.sh url-path ...   (relative to site root)  or  indexnow.sh --all
K=$(ls /tmp/wt4 | grep -E "^[0-9a-f]{32}\.txt$" | head -1 | sed "s/\.txt$//")
cd /tmp/wt4
if [ "$1" = "--all" ]; then
  mapfile -t U < <(grep -o '<loc>[^<]*</loc>' sitemap.xml | sed 's/<loc>//;s/<\/loc>//')
else
  U=(); for p in "$@"; do case "$p" in *.html) U+=("https://beyond-decay.org/$p");; esac; done
fi
[ ${#U[@]} -eq 0 ] && { echo "keine URLs"; exit 0; }
python3 - "$K" "${U[@]}" <<'P' > /tmp/seo/in.json
import json,sys
k=sys.argv[1]; print(json.dumps({"host":"beyond-decay.org","key":k,"keyLocation":f"https://beyond-decay.org/{k}.txt","urlList":sys.argv[2:]}))
P
curl -s -o /tmp/seo/in.out -w "IndexNow: %{http_code} (${#U[@]} URLs)\n" -H 'Content-Type: application/json; charset=utf-8' --data @/tmp/seo/in.json https://api.indexnow.org/indexnow
