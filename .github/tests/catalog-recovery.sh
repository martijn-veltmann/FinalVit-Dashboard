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
extract_segment() {
    local file from last to
    read -r file from <<<"$1"
    read -r last to <<<"$2"
    [[ $file =~ ^t12\.[0-9]+$ && $file == "$last" && $from =~ ^[0-9]+$ && $to =~ ^[0-9]+$ ]]
    (( from < to ))
    docker exec "$source_id" mariadb-binlog --verify-binlog-checksum --start-position="$from" \
        --stop-position="$to" "/var/lib/mysql/$file" >"$work/$3.sql"
    [[ -s $work/$3.sql ]]
}

echo 'T12 starting isolated MariaDB source'
start_server source 1201 --log-bin=t12 --binlog-format=ROW --binlog-row-image=FULL --sync-binlog=1
fixture seed
registry=holomed-sales-channels.json
# The foreground fixture is the only writer. Record both sides of one controlled rotation.
base=$(position)
MYSQL_PWD="$MARIADB_ROOT_PASSWORD" docker exec -e MYSQL_PWD "$source_id" mariadb-dump \
    --protocol=socket -uroot --single-transaction --hex-blob --skip-comments --skip-add-drop-table \
    --skip-lock-tables "$MARIADB_DATABASE" >"$work/base.sql"
cp "$work/source/$registry" "$work/base.channels"
[[ $(position) == "$base" ]]
fixture new-product
first_end=$(position)
sql "$source_id" -e 'FLUSH BINARY LOGS'
second_start=$(position)
read -r first_file _ <<<"$first_end"
read -r second_file _ <<<"$second_start"
[[ $first_file =~ ^t12\.[0-9]+$ && $second_file =~ ^t12\.[0-9]+$ ]]
(( 10#${second_file##*.} == 10#${first_file##*.} + 1 ))
fixture accept
end=$(position)
cp "$work/source/$registry" "$work/end.channels"
[[ $(position) == "$end" ]]
fixture fail-migration
read -r last to <<<"$end"
read -r damaged after <<<"$(position)"
[[ $last == "$damaged" && $to =~ ^[0-9]+$ && $after =~ ^[0-9]+$ && -s $work/base.sql ]]
(( to < after ))
extract_segment "$base" "$first_end" first
extract_segment "$second_start" "$end" second
docker stop "$source_id" >/dev/null
source_id=
echo 'T12 source removed after partial migration, restoring into an empty server'

# Only the restore connection can change the disposable target while validation is pending.
start_server target 1202 --skip-log-bin --read-only=ON
fixture empty
sql "$target_id" <"$work/base.sql"
cp "$work/base.channels" "$work/target/$registry"
fixture checkpoint
sql "$target_id" <"$work/first.sql"
fixture incomplete
sql "$target_id" <"$work/second.sql"
fixture stale-registry
cp "$work/end.channels" "$work/target/$registry"
fixture frozen
sql "$target_id" -e 'SET GLOBAL read_only=OFF'
fixture restored
