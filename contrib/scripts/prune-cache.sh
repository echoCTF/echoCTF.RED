#!/bin/bash
# Remove the cache folders of sessions whose bundle has no player or no target.
# usage: prune-cache.sh <cache folder> <bundles folder>
set -eu
cache=${1:?usage: prune-cache.sh <cache folder> <bundles folder>}
bundles=${2:?usage: prune-cache.sh <cache folder> <bundles folder>}
removed=0 kept=0 unknown=0
for d in "$cache"/*/; do
  [ -d "$d" ] || continue
  if [ -e "${d}meta.json" ]; then
    echo "$d is a bundle, not a cache folder" >&2
    exit 1
  fi
  name=$(basename "$d")
  answer=
  for meta in "$bundles/$name/meta.json" "$bundles/.archive/$name/meta.json"; do
    [ -f "$meta" ] || continue
    answer=$(jq -r 'if (.player_id // "") != "" and (.target_id // "") != "" then "keep" else "drop" end' "$meta" 2>/dev/null || true)
    break
  done
  case $answer in
    keep) kept=$((kept + 1)) ;;
    drop) rm -rf -- "${d%/}"; removed=$((removed + 1)); echo "removed $name" ;;
    *) unknown=$((unknown + 1)); echo "kept $name: no readable meta.json" ;;
  esac
done
echo "removed=$removed kept=$kept unknown=$unknown"
