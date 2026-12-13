#!/usr/bin/env bash
# Publish source to the existing running app without rebuilding or modifying Compose.
set -euo pipefail
cd "$(dirname "$0")/.."
container=${NMC_APP_CONTAINER:-nmc-app}
if [[ $(docker inspect -f '{{.State.Running}}' "$container") != true ]]; then echo 'Application container is not running.' >&2; exit 1; fi
if docker inspect -f '{{range .Mounts}}{{println .Destination}}{{end}}' "$container" | grep -Fxq /app; then echo "Whole project mounted at /app; verify its source path manually." >&2; exit 1; fi
for dir in app resources routes config public; do
  mount=$(docker inspect -f '{{range .Mounts}}{{println .Source "|" .Destination}}{{end}}' "$container" | awk -F'|' -v target="/app/$dir" '$2==target{print $1}')
  if [[ -z "$mount" ]]; then docker cp "$dir/." "$container:/app/$dir/"; elif [[ "$mount" == "$(pwd)/$dir" ]]; then echo "Using mounted /app/$dir"; else echo "Unexpected mount for /app/$dir: $mount" >&2; exit 1; fi
done
docker exec "$container" php artisan optimize:clear
echo 'Source published. If app is recreated without bind mounts, run this script again.'
