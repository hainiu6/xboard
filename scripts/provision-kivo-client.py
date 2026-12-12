#!/usr/bin/env python3
"""Provision the 126 desktop site in Kivo on the shared production host."""
import datetime
import grp
import json
import os
from pathlib import Path
import secrets
import sqlite3
import sys
import tempfile
import uuid

SITE_NAME = "126 加速器客户端"
ORIGIN = "https://cc.2222255.xyz"
SITE_ID = str(uuid.uuid5(uuid.NAMESPACE_URL, ORIGIN + "/126-desktop-support"))

def provision(database: Path, output: Path, group: str):
    os.umask(0o077)
    gid = grp.getgrnam(group).gr_gid
    if not database.is_file():
        raise RuntimeError("Kivo database not found")

    with sqlite3.connect(database, timeout=15) as db:
        exists = db.execute(
            "SELECT name FROM sites WHERE id = ?", (SITE_ID,)
        ).fetchone()
        if exists is None:
            backup = database.parent.parent / "backups"
            backup.mkdir(mode=0o700, exist_ok=True)
            stamp = datetime.datetime.now(datetime.timezone.utc).strftime("%Y%m%d-%H%M%S")
            path = backup / f"kivo-before-126-desktop-{stamp}.sqlite"
            with sqlite3.connect(path) as copy:
                db.backup(copy)
            print(f"Kivo backup: {path}")
        elif exists[0] != SITE_NAME:
            raise RuntimeError("Kivo site ID is already in use")

        if output.exists():
            configured = json.loads(output.read_text())
            if configured.get("siteId") != SITE_ID:
                raise RuntimeError("XBoard already has a different Kivo site")

        db.execute("PRAGMA foreign_keys = ON")
        db.execute("BEGIN IMMEDIATE")
        db.execute(
            "INSERT OR IGNORE INTO sites(id,name,origins,color,greeting,created_at) VALUES(?,?,?,?,?,?)",
            (SITE_ID, SITE_NAME, json.dumps([ORIGIN]), "#5a43c5",
             "你好，有什么可以帮你？", int(datetime.datetime.now().timestamp() * 1000)),
        )
        db.execute(
            "INSERT OR IGNORE INTO site_profiles(site_id,support_name,avatar_id) VALUES(?,?,NULL)",
            (SITE_ID, "126 在线客服"),
        )
        db.execute(
            "INSERT OR IGNORE INTO site_identity(site_id,secret) VALUES(?,?)",
            (SITE_ID, secrets.token_hex(32)),
        )
        secret, = db.execute("SELECT secret FROM site_identity WHERE site_id = ?", (SITE_ID,)).fetchone()
        if len(secret) != 64:
            raise RuntimeError("Kivo site identity is disabled")

    if not output.parent.exists():
        output.parent.mkdir(mode=0o750)
        os.chown(output.parent, -1, gid)
        output.parent.chmod(0o750)
    fd, name = tempfile.mkstemp(prefix=".kivo-client-", dir=output.parent)
    try:
        with os.fdopen(fd, "w") as file:
            json.dump({"siteId": SITE_ID, "secret": secret}, file)
            file.write("\n")
            os.fchown(file.fileno(), -1, gid)
            os.fchmod(file.fileno(), 0o640)
        os.replace(name, output)
    finally:
        if os.path.exists(name):
            os.unlink(name)
    print("Kivo desktop site and XBoard credentials configured.")

if __name__ == "__main__":
    if len(sys.argv) != 4:
        sys.exit("Usage: provision-kivo-client.py KIVO_DB XBOARD_PRIVATE_CONFIG WEB_GROUP")
    provision(Path(sys.argv[1]), Path(sys.argv[2]), sys.argv[3])
