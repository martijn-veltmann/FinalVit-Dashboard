#!/usr/bin/env bash
# AS-01/T12. Disposable servers only. No configured endpoint or existing backup is accepted.
set -euo pipefail
[[ ${CI:-} == true && ${GITHUB_ACTIONS:-} == true && ${RUNNER_OS:-} == Linux && $# == 0 ]] || exit 1
umask 077
cd "$(dirname "$0")"
work=$(mktemp -d /tmp/holomed-t12.XXXXXXXX)
source_id=
target_id=
cleanup() {
    for container in "$source_id" "$target_id"; do
        if [[ -n $container ]]; then docker stop "$container" >/dev/null || true; fi
    done
    rm -rf -- "$work"
}
trap cleanup EXIT
trap 'exit 1' INT TERM
trap 'echo "T12 failed at line $LINENO" >&2' ERR

# Use the same image as the auth service, with no network and no shared data volume.
export MARIADB_DATABASE=holomed_recovery MARIADB_USER=t12_fixture MARIADB_ROOT_HOST=localhost
export MARIADB_PASSWORD MARIADB_ROOT_PASSWORD
sql() {
    MYSQL_PWD="$MARIADB_ROOT_PASSWORD" docker exec -i -e MYSQL_PWD "$1" mariadb \
        --protocol=socket -uroot --batch --skip-column-names --binary-mode "$MARIADB_DATABASE" "${@:2}"
}
start_server() {
    local side=$1 id=$2 container
    shift 2
    mkdir "$work/$side"
    mkdir -m 755 "$work/$side/socket"
    MARIADB_PASSWORD=$(openssl rand -hex 24)
    MARIADB_ROOT_PASSWORD=$(openssl rand -hex 24)
    container=$(docker run --rm -d --pull=never --network none \
        --mount "type=bind,src=$work/$side/socket,dst=/run/mysqld" \
        -e MARIADB_DATABASE -e MARIADB_USER -e MARIADB_PASSWORD -e MARIADB_ROOT_PASSWORD -e MARIADB_ROOT_HOST \
        mariadb:11.4 --skip-networking --socket=/run/mysqld/mysqld.sock --server-id="$id" "$@")
    printf -v "${side}_id" '%s' "$container"
    for ((attempt=0;attempt<60;attempt++)); do
        # Do not mistake the temporary initialization server for the running database.
        if [[ $(docker exec "$container" cat /proc/1/comm) == mariadbd ]] &&
            [[ $(sql "$container" -e 'SELECT @@server_id' 2>/dev/null) == "$id" ]]; then return; fi
        sleep 1
    done
    echo "T12 $side startup failed" >&2
    return 1
}
fixture() {
    HOLOMED_NATIVE_DRAFTS=0 php -d zend.exception_ignore_args=1 catalog-recovery.php "$work" "$1"
}
position() {
    sql "$source_id" -e 'SHOW MASTER STATUS' | cut -f1,2
}

echo 'T12 starting isolated MariaDB source'
start_server source 1201 --log-bin=t12 --binlog-format=ROW --binlog-row-image=FULL --sync-binlog=1
fixture seed
registry=holomed-sales-channels.json
# The only writer is the foreground fixture. Refuse drift or rotation across either boundary.
base=$(position)
MYSQL_PWD="$MARIADB_ROOT_PASSWORD" docker exec -e MYSQL_PWD "$source_id" mariadb-dump \
    --protocol=socket -uroot --single-transaction --hex-blob --skip-comments --skip-add-drop-table \
    --skip-lock-tables "$MARIADB_DATABASE" >"$work/base.sql"
cp "$work/source/$registry" "$work/base.channels"
[[ $(position) == "$base" ]]
fixture accept
end=$(position)
cp "$work/source/$registry" "$work/end.channels"
[[ $(position) == "$end" ]]
fixture fail-migration
read -r file from <<<"$base"
read -r last to <<<"$end"
read -r damaged after <<<"$(position)"
[[ $file =~ ^t12\.[0-9]+$ && $file == "$last" && $file == "$damaged" ]]
[[ $from =~ ^[0-9]+$ && $to =~ ^[0-9]+$ && $after =~ ^[0-9]+$ ]]
(( from < to && to < after ))
docker exec "$source_id" mariadb-binlog --verify-binlog-checksum --start-position="$from" \
    --stop-position="$to" "/var/lib/mysql/$file" >"$work/accepted.sql"
[[ -s $work/base.sql && -s $work/accepted.sql ]]
docker stop "$source_id" >/dev/null
source_id=
echo 'T12 source removed after partial migration, restoring into an empty server'

start_server target 1202 --skip-log-bin
fixture empty
sql "$target_id" <"$work/base.sql"
cp "$work/base.channels" "$work/target/$registry"
fixture checkpoint
sql "$target_id" <"$work/accepted.sql"
fixture stale-registry
cp "$work/end.channels" "$work/target/$registry"
fixture restored
