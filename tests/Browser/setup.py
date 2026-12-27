"""Create fresh disposable Playwright fixtures; never reset an existing database."""
import base64
import json
import os
from pathlib import Path
import secrets
import shutil
import sqlite3
import subprocess
import tempfile
import time
import urllib.request

repo = Path(__file__).resolve().parents[2]
root = Path(tempfile.mkdtemp(prefix="clubpilot-visual-", dir="/private/tmp"))
pristine = root / "pristine"
pristine.mkdir()
settings = {
    "APP_ENV": "local", "APP_DEBUG": "false",
    "APP_KEY": "base64:" + base64.b64encode(os.urandom(32)).decode(),
    "APP_URL": "http://127.0.0.1:8770", "DB_CONNECTION": "sqlite",
    "DB_DATABASE": str(pristine / "clubpilot_demo.sqlite"), "DB_URL": "",
    "SESSION_DRIVER": "database", "CACHE_STORE": "array", "QUEUE_CONNECTION": "sync",
    "LARAVEL_STORAGE_PATH": str(pristine / "storage"),
    "CLUBPILOT_DEMO_PASSWORD": secrets.token_urlsafe(24),
    "CLUBPILOT_VISUAL_ACCEPTANCE": "1", "CLUBPILOT_VISUAL_OUTPUT": str(root),
}
for folder in ["app/private", "app/public", "framework/views", "framework/sessions", "framework/cache/data", "logs"]:
    (pristine / "storage" / folder).mkdir(parents=True, exist_ok=True)
Path(settings["DB_DATABASE"]).touch(exist_ok=False)
(root / "settings.json").write_text(json.dumps(settings))
(root / "settings.json").chmod(0o600)
for command in [
    ["php", "artisan", "migrate", "--force", "--no-interaction"],
    ["php", "artisan", "db:seed", "--class=LocalIntegrationDemoSeeder", "--no-interaction"],
    ["php", "tests/Browser/fixtures.php"],
]:
    result = subprocess.run(command, cwd=repo, env={**os.environ, **settings}, capture_output=True, text=True)
    if result.returncode:
        (root / "setup-error.txt").write_text(result.stdout + result.stderr)
        raise RuntimeError("Fixture setup failed; inspect " + str(root / "setup-error.txt"))
servers = []
for label, port in [("desktop", 8770), ("tablet", 8771), ("mobile", 8772)]:
    instance = root / ("accepted-" + label)
    instance.mkdir()
    current = {**settings, "APP_URL": "http://127.0.0.1:" + str(port),
               "DB_DATABASE": str(instance / "clubpilot_demo.sqlite"),
               "LARAVEL_STORAGE_PATH": str(instance / "storage")}
    source = sqlite3.connect(settings["DB_DATABASE"])
    target = sqlite3.connect(current["DB_DATABASE"])
    source.backup(target)
    target.close()
    source.close()
    shutil.copytree(pristine / "storage", instance / "storage")
    (instance / "settings.json").write_text(json.dumps(current))
    (instance / "settings.json").chmod(0o600)
    log = open(instance / "server.log", "w")
    child = subprocess.Popen(["php", "artisan", "serve", "--host=127.0.0.1", "--port=" + str(port), "--no-reload"],
                             cwd=repo, env={**os.environ, **current}, stdout=log, stderr=subprocess.STDOUT, stdin=subprocess.DEVNULL, start_new_session=True)
    servers.append({"pid": child.pid, "port": port})
(root / "server-pids.json").write_text(json.dumps(servers))
for server in servers:
    deadline = time.monotonic() + 15
    while True:
        try:
            with urllib.request.urlopen("http://127.0.0.1:" + str(server["port"]) + "/login", timeout=1) as response:
                if response.status == 200:
                    break
        except OSError:
            pass
        if time.monotonic() >= deadline:
            raise RuntimeError("Local server did not become ready; inspect " + str(root))
        time.sleep(0.1)
print(root)
