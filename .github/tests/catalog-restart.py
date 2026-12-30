"""CI-only MariaDB crash and lost-reply fixture. Never use a configured portal database."""
import os
from pathlib import Path
import re
import secrets
import select
import shutil
import socket
import subprocess
import sys
import tempfile
import time


def require(ok, message):
    if not ok:
        raise RuntimeError(message)


def docker(*args, env=None, probe=False):
    result = subprocess.run(["docker", *args], env=env, stdout=subprocess.PIPE,
                            stderr=subprocess.DEVNULL if probe else None,
                            timeout=5 if probe else 30, check=not probe, text=True)
    return result.stdout.strip() if result.returncode == 0 else None


def start(container, password, previous=None):
    if previous is not None:
        docker("kill", "--signal=KILL", container)
        require(docker("wait", container) == "137", "Expected a hard stop")
    docker("start", container)
    started = docker("inspect", "--format", "{{.State.StartedAt}}", container)
    require(started and started != previous, "Expected a new MariaDB start")
    deadline = time.monotonic() + 75
    while time.monotonic() < deadline:
        # The temporary server during first-time initialization is not PID 1.
        if docker("exec", container, "cat", "/proc/1/comm", probe=True) == "mariadbd":
            ready = docker("exec", "-e", "MYSQL_PWD", container, "mariadb", "--protocol=socket",
                           "--socket=/run/mysqld/mysqld.sock", "--user=as01_fixture", "--batch",
                           "--skip-column-names", "finalvit_test", "-e",
                           "SELECT @@server_id,@@innodb_flush_log_at_trx_commit,DATABASE()",
                           env=dict(os.environ, MYSQL_PWD=password), probe=True)
            if ready == "1301\t1\tfinalvit_test":
                return started
        time.sleep(0.5)
    raise TimeoutError("Isolated MariaDB did not become ready")


def relay(child, listener, backend, restart):
    # Keep the server session alive across a client disconnect. No protocol parsing or data logging.
    commands = b"cut release cut release restart arm release restart".split()
    client = server = None
    armed = False
    pending = b""
    deadline = time.monotonic() + 60
    try:
        while True:
            watch = [child.stdout]
            if server is None:
                watch.append(listener)
            elif client is not None:
                watch.extend([client, server])
            readable, _, _ = select.select(watch, [], [], max(0, deadline - time.monotonic()))
            require(readable and time.monotonic() < deadline, "PHP handshake timed out")
            if listener in readable:
                client, _ = listener.accept()
                server = socket.socket(socket.AF_UNIX)
                client.settimeout(10)
                server.settimeout(10)
                server.connect(str(backend))
            for source, target in ((client, server), (server, client)):
                if source not in readable:
                    continue
                data = source.recv(65536)
                require(data, "Unexpected relay disconnect")
                if armed and source is server:
                    client.close()
                    client = None
                    armed = False
                else:
                    target.sendall(data)
            if child.stdout not in readable:
                continue
            chunk = os.read(child.stdout.fileno(), 8192)
            if not chunk:
                require(not commands and not pending and server is None and not armed,
                        "Incomplete restart protocol")
                require(child.wait(timeout=10) == 0, "PHP restart fixture failed")
                return
            pending += chunk
            require(len(pending) <= 16384, "Oversized PHP message")
            while b"\n" in pending:
                line, pending = pending.split(b"\n", 1)
                if line.startswith(b"AS-01 restart: "):
                    sys.stdout.buffer.write(line + b"\n")
                    sys.stdout.buffer.flush()
                    continue
                require(commands and line == commands.pop(0), "Unexpected restart command")
                if line == b"restart":
                    require(server is None and client is None, "Restart with an active relay")
                    restart()
                elif line == b"release":
                    require(server is not None and client is None and not armed, "No held session")
                    server.close()
                    server = None
                else:
                    require(client is not None and server is not None, "No relay client")
                    if line == b"arm":
                        armed = True
                    else:
                        client.close()
                        client = None
                child.stdin.write(b"ok\n")
                child.stdin.flush()
                deadline = time.monotonic() + 60
    finally:
        for endpoint in (client, server):
            if endpoint is not None:
                endpoint.close()


def main():
    if (len(sys.argv) != 1 or os.getenv("CI") != "true" or os.getenv("GITHUB_ACTIONS") != "true"
            or os.getenv("RUNNER_OS") != "Linux" or sys.platform != "linux"):
        raise SystemExit(1)
    os.umask(0o077)
    work = Path(tempfile.mkdtemp(prefix="holomed-as01-", dir="/tmp"))
    container = None
    try:
        folder = work / "socket"
        folder.mkdir()
        folder.chmod(0o755)
        password = secrets.token_hex(24)
        settings = dict(MARIADB_DATABASE="finalvit_test", MARIADB_USER="as01_fixture",
                        MARIADB_PASSWORD=password, MARIADB_ROOT_PASSWORD=secrets.token_hex(24),
                        MARIADB_ROOT_HOST="localhost")
        tag = secrets.token_hex(16)
        created = docker("create", "--pull=never", "--network", "none", "--label", f"as01fixture={tag}", "--mount",
                         f"type=bind,src={folder},dst=/run/mysqld",
                         *(f"--env={key}" for key in settings), "mariadb:11.4",
                         "--skip-networking", "--socket=/run/mysqld/mysqld.sock", "--server-id=1301",
                         "--innodb-flush-log-at-trx-commit=1", env=dict(os.environ, **settings))
        require(re.fullmatch(r"[a-f0-9]{64}", created), "Invalid new container ID")
        identity = docker("container", "inspect", "--format", "{{.Id}} {{.Config.Labels.as01fixture}} {{.State.Status}}", created)
        require(identity == f"{created} {tag} created", "Unexpected container identity")
        container = created
        started = start(container, password)

        def restart():
            nonlocal started
            started = start(container, password, started)

        env = {key: os.environ[key] for key in ("CI", "GITHUB_ACTIONS", "RUNNER_OS", "PATH")}
        env["MARIADB_PASSWORD"] = password
        with socket.socket(socket.AF_UNIX) as listener:
            listener.bind(str(work / "relay.sock"))
            listener.listen(1)
            with subprocess.Popen(["php", "-d", "zend.exception_ignore_args=1", "-d", "display_errors=stderr",
                                   "catalog-restart.php", str(work)], cwd=Path(__file__).resolve().parent,
                                  env=env, stdin=subprocess.PIPE, stdout=subprocess.PIPE) as child:
                try:
                    relay(child, listener, folder / "mysqld.sock", restart)
                finally:
                    if child.poll() is None:
                        child.kill()
    finally:
        try:
            if container is not None:
                try:
                    docker("stop", "--time=10", container)
                finally:
                    docker("rm", "--force", "--volumes", container)
        finally:
            shutil.rmtree(work)


if __name__ == "__main__":
    main()
