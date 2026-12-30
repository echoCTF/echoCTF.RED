#!/bin/sh
# Remove the bundles that have no player or no target, the archived ones too, and their cache folders.
# usage: prune-cache.sh <cache folder> <bundles folder>
# requires: jq
set -eu
cache=${1:?usage: prune-cache.sh <cache folder> <bundles folder>}
bundles=${2:?usage: prune-cache.sh <cache folder> <bundles folder>}
removed=0 kept=0 unknown=0
for d in "$bundles"/*/ "$bundles"/.archive/*/; do
  [ -d "$d" ] || continue
  name=$(basename "$d")
  answer=$(jq -r 'if type != "object" then empty elif (.player_id // "") != "" and (.target_id // "") != "" then "keep" else "drop" end' "${d}meta.json" 2>/dev/null) || answer=
  case $answer in
    keep) kept=$((kept + 1)) ;;
    drop)
      rm -rf -- "${d%/}"
      # the cache is shared with another copy of the bundle, live or archived
      [ -d "$bundles/$name" ] || [ -d "$bundles/.archive/$name" ] || rm -rf -- "$cache/$name"
      removed=$((removed + 1)); echo "removed $name" ;;
    *) unknown=$((unknown + 1)); echo "kept $name: no readable meta.json" ;;
  esac
done
echo "removed=$removed kept=$kept unknown=$unknown"
