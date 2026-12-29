#!/usr/bin/env bash
set -euo pipefail
TOKEN=$(curl --noproxy '*' -fsS --max-time 4 -X PUT -H 'X-aws-ec2-metadata-token-ttl-seconds: 60' http://169.254.169.254/latest/api/token)
INSTANCE=$(curl --noproxy '*' -fsS --max-time 4 -H "X-aws-ec2-metadata-token: $TOKEN" http://169.254.169.254/latest/meta-data/instance-id)
unset TOKEN
test "$INSTANCE" = 'i-03d4b80131e6be6cc'
test "$(uname -m)" = aarch64
BASE=/srv/logigate-cpaas
test -L "$BASE/current"
test -f "$BASE/current/handover/checksums.json"
install -d -m 0750 "$BASE/logs" "$BASE/shared"
if ! test -f /swap-logigate-cpaas; then
    fallocate -l 1G /swap-logigate-cpaas
    chmod 0600 /swap-logigate-cpaas
    mkswap -L logigate-cpaas /swap-logigate-cpaas > "$BASE/logs/swap.log"
fi
if ! swapon --noheadings --show=NAME | grep -Fxq /swap-logigate-cpaas; then swapon /swap-logigate-cpaas; fi
if ! grep -Fq '/swap-logigate-cpaas none swap sw 0 0' /etc/fstab; then printf '\n/swap-logigate-cpaas none swap sw 0 0\n' >> /etc/fstab; fi
POLICY_CREATED=0
if ! test -e /usr/sbin/policy-rc.d; then
    printf '#!/bin/sh\nexit 101\n' > /usr/sbin/policy-rc.d
    chmod 0755 /usr/sbin/policy-rc.d
    POLICY_CREATED=1
fi
cleanup_policy() { if test "$POLICY_CREATED" = 1; then rm -f /usr/sbin/policy-rc.d; fi; }
trap cleanup_policy EXIT
echo 'Installing runtime packages from Ubuntu repositories...'
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq > "$BASE/logs/apt-update.log" 2>&1
apt-get install -y --no-install-recommends docker.io nginx unzip > "$BASE/logs/apt-install.log" 2>&1
cleanup_policy
trap - EXIT
systemctl enable --now docker > "$BASE/logs/docker-service.log" 2>&1
install -d -o 33 -g 33 -m 0750 "$BASE/shared/storage" "$BASE/shared/bootstrap-cache" "$BASE/shared/database" "$BASE/run"
for path in app/private framework/cache/data framework/sessions framework/views logs; do install -d -o 33 -g 33 -m 0750 "$BASE/shared/storage/$path"; done
install -d -m 0755 "$BASE/current/storage" "$BASE/current/bootstrap/cache" "$BASE/current/database/runtime"
if ! test -f "$BASE/current/.env"; then touch "$BASE/current/.env"; fi
if ! test -f "$BASE/shared/database/enterprise-test.sqlite"; then install -o 33 -g 33 -m 0600 /dev/null "$BASE/shared/database/enterprise-test.sqlite"; fi
if ! docker image inspect logigate-cpaas-php:8.4 >/dev/null 2>&1; then
    echo 'Building isolated PHP 8.4 ARM runtime...'
    DOCKER_BUILDKIT=0 docker build --memory 512m --cpu-period 100000 --cpu-quota 100000 -t logigate-cpaas-php:8.4 "$BASE/runtime" > "$BASE/logs/image-build.log" 2>&1
fi
# Dependencies are fetched before any staging key or configuration is generated.
if ! test -f "$BASE/current/vendor/autoload.php"; then
    echo 'Installing locked application dependencies, without scripts or plugins...'
    test ! -f "$BASE/shared/staging.env"
    docker run --rm --memory 512m --cpus 1 -v "$BASE/current:/app" -w /app logigate-cpaas-php:8.4 composer install --no-dev --no-scripts --no-plugins --prefer-dist --optimize-autoloader --no-interaction > "$BASE/logs/composer-install.log" 2>&1
fi
python3 - <<'PY'
import base64,os
from pathlib import Path
path=Path('/srv/logigate-cpaas/shared/staging.env')
if not path.exists():
    values={'APP_NAME':'"Logigate WhatsApp Enterprise Test"','APP_ENV':'staging','APP_KEY':'base64:'+base64.b64encode(os.urandom(32)).decode(),'APP_DEBUG':'false','APP_URL':'http://127.0.0.1:8013','APP_LOCALE':'pt_AO','APP_FALLBACK_LOCALE':'en','DB_CONNECTION':'sqlite','DB_DATABASE':'/app/database/runtime/enterprise-test.sqlite','DB_URL':'','SESSION_DRIVER':'file','SESSION_ENCRYPT':'true','SESSION_SECURE_COOKIE':'false','SESSION_COOKIE':'wae_ec2_test_session','SESSION_DOMAIN':'null','CACHE_STORE':'file','CACHE_PREFIX':'wae_ec2_test_','QUEUE_CONNECTION':'null','OUTBOUND_HTTP_ENABLED':'false','MAIL_MAILER':'array','BROADCAST_CONNECTION':'null','HONGA_AUTH_ENABLED':'false','HONGA_AUTH_URL':'','HONGA_AUTH_CLIENT_ID':'','HONGA_AUTH_CLIENT_SECRET':'','HONGA_WEBHOOK_SECRET':'','LOG_CHANNEL':'single','LOG_LEVEL':'warning'}
    descriptor=os.open(path,os.O_WRONLY|os.O_CREAT|os.O_EXCL,0o640)
    with os.fdopen(descriptor,'w') as handle:handle.write(''.join(key+'='+value+'\n' for key,value in values.items()))
    os.chown(path,0,33)
PY
MOUNTS=(-v "$BASE/current:/app:ro" -v "$BASE/shared/staging.env:/app/.env:ro" -v "$BASE/shared/storage:/app/storage" -v "$BASE/shared/bootstrap-cache:/app/bootstrap/cache" -v "$BASE/shared/database:/app/database/runtime" -v "$BASE/runtime:/opt/wae-runtime:ro")
echo 'Preparing the new isolated database with network disabled...'
docker run --rm --network none --user 33:33 --read-only --cap-drop ALL --security-opt no-new-privileges --memory 256m --tmpfs /tmp:rw,noexec,nosuid,size=32m "${MOUNTS[@]}" logigate-cpaas-php:8.4 php artisan package:discover --no-interaction > "$BASE/logs/package-discovery.log" 2>&1
docker run --rm --network none --user 33:33 --read-only --cap-drop ALL --security-opt no-new-privileges --memory 256m --tmpfs /tmp:rw,noexec,nosuid,size=32m "${MOUNTS[@]}" logigate-cpaas-php:8.4 php /opt/wae-runtime/migrate-staging.php > "$BASE/logs/migrations.log" 2>&1
if ! docker container inspect logigate-cpaas-php >/dev/null 2>&1; then
    docker run -d --name logigate-cpaas-php --restart unless-stopped --network none --user 33:33 --read-only --cap-drop ALL --security-opt no-new-privileges --pids-limit 96 --memory 384m --memory-swap 768m --cpus 1 --tmpfs /tmp:rw,noexec,nosuid,size=32m "${MOUNTS[@]}" -v "$BASE/run:/run/logigate-cpaas" -v "$BASE/runtime/php-fpm.conf:/usr/local/etc/php-fpm.d/zzzz-logigate.conf:ro" -v "$BASE/runtime/php.ini:/usr/local/etc/php/conf.d/zzzz-logigate.ini:ro" logigate-cpaas-php:8.4 php-fpm -F > "$BASE/logs/php-container-id.txt"
fi
install -m 0644 "$BASE/runtime/nginx-private.conf" /etc/nginx/sites-available/logigate-cpaas-test
if test -L /etc/nginx/sites-enabled/default; then
    test "$(readlink /etc/nginx/sites-enabled/default)" = /etc/nginx/sites-available/default
    unlink /etc/nginx/sites-enabled/default
fi
if ! test -e /etc/nginx/sites-enabled/logigate-cpaas-test; then ln -s /etc/nginx/sites-available/logigate-cpaas-test /etc/nginx/sites-enabled/logigate-cpaas-test; fi
nginx -t
systemctl enable --now nginx > "$BASE/logs/nginx-service.log" 2>&1
systemctl reload nginx
echo 'Private staging runtime ready. No DNS or Meta changes performed.'
docker inspect --format 'PHP network={{.HostConfig.NetworkMode}}, readonly={{.HostConfig.ReadonlyRootfs}}, user={{.Config.User}}, memory={{.HostConfig.Memory}}' logigate-cpaas-php
curl --fail --silent --show-error --max-time 15 -o /dev/null -w 'Private health HTTP %{http_code}\n' http://127.0.0.1:8080/up
