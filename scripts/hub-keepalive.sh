#!/bin/bash
# Run every minute by an hPanel cron on the host: /bin/bash /home/<user>/talkila-hub/keepalive.sh
# Starts the realtime hub (hub.php, Swoole) if it does not answer on its socket: Hostinger stops background processes
# after about an hour. A hub that answers is never touched. scripts/start-hub.sh installs this file as keepalive.sh beside
# hub.php, and writes the site's socket path into "socket", at every deploy. Tests: tests/ci/hub-keepalive.test.sh
cd "$(dirname "$0")" || exit 1
# One hub start at a time: scripts/start-hub.sh (deploy) holds hub.lock while it starts the hub; this run skips then.
exec 9>> hub.lock
flock --nonblock 9 || { echo "$(date -Is) keepalive: a hub start is running, skipped" >> hub.log; exit 0; }
sock="$(cat socket 2>/dev/null)"
[[ "$sock" == /*/storage/app/hub.sock ]] || { echo "$(date -Is) keepalive: no socket path (run scripts/start-hub.sh)" >> hub.log; exit 1; }
[ "$(curl --silent --max-time 5 --unix-socket "$sock" http://hub/health)" = ok ] && exit 0
[ -f hub.php ] || { echo "$(date -Is) keepalive: hub.php missing" >> hub.log; exit 1; }
echo "$(date -Is) keepalive: hub down, starting" >> hub.log
# A hub process that does not answer is stopped first; the number in hub.pid may belong to another process by now.
old="$(cat hub.pid 2>/dev/null)"
if [[ "$old" =~ ^[0-9]+$ ]] && grep --quiet --text 'hub\.php' "/proc/$old/cmdline" 2>/dev/null; then
	kill "$old" && sleep 1
fi
# 9>&-: the hub must not inherit the lock, or no start could ever take it again.
nohup php hub.php "$sock" >> hub.log 2>&1 < /dev/null 9>&- &
echo $! > hub.pid
