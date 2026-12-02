#!/usr/bin/env bash
# HTTP benchmark: requests/second through nginx + PHP-FPM (opcache on). Usage: http/run.sh [seconds] [connections]
set -u
SECONDS_PER_RUN=${1:-10}
CONNECTIONS=${2:-8}
URL=http://127.0.0.1:8090
run() {
    curl -s -o /dev/null "$URL/$1"; curl -s -o /dev/null "$URL/$1"           # warm opcache / APCu / caches
    out=$(wrk -t2 -c"$CONNECTIONS" -d"${SECONDS_PER_RUN}s" --latency "$URL/$1")
    rps=$(echo "$out" | awk '/Requests\/sec/ {print $2}')
    p50=$(echo "$out" | awk '$1=="50%" {print $2}')
    p99=$(echo "$out" | awk '$1=="99%" {print $2}')
    printf '%s\t%s\t%s\t%s\n' "$2" "$rps" "$p50" "$p99"
}
SECTION=${3:-all}
[ "$SECTION" = stores ] || for s in hello blog table; do
    for e in phpxe-native phpxe php twig blade latte smarty; do run "?e=$e&s=$s" "$s/$e"; done
done
for store in "native%20(opcache)" "opcache%20(.php)" "disk%20(.pxe)" apcu memcached "memcached%2Bigbinary" redis "redis%2Bigbinary"; do
    run "?store=$store&s=blog" "store/$(printf '%b' "${store//%/\\x}")"
done
