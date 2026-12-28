"""Publish committed cPanel changes to GitHub and the live Mana Clinic site."""

import argparse
import ftplib
import io
import json
import os
from pathlib import Path, PurePosixPath
import re
import ssl
import subprocess
import sys
import tempfile
import urllib.parse
import urllib.request
import uuid


ROOT = Path(__file__).resolve().parents[1]
REPOSITORY = "https://github.com/eshahabian/manaclinic.org.git"
SITE = "https://manaclinic.org"
FTPS_HOST = "cp83p.unitedhost.org"


def git(repo, *args, capture=True):
    return subprocess.run(
        ["git", "-C", str(repo), *args], check=True,
        stdout=subprocess.PIPE if capture else None,
    ).stdout


def changes(repo, base, target):
    fields = git(repo, "diff", "--name-status", "-z", "--no-renames", base, target, "--", "cpanel/").split(b"\0")
    for action, file in zip(fields[::2], fields[1::2]):
        path = PurePosixPath(file.decode("utf-8")).relative_to("cpanel")
        # Reject control characters and paths that could become FTP commands.
        if not re.fullmatch(r"[\w./ -]+", str(path)) or ".." in path.parts or path.is_absolute():
            raise RuntimeError(f"Unsupported deployment path: {str(path)!r}")
        if path.parts[0] == "storage" or path.name in {".gitkeep", "config.php", "config.sms.php", ".env"}:
            continue
        if action not in {b"A", b"M", b"D"}:
            raise RuntimeError(f"Unsupported Git change for {path}")
        old = None if action == b"A" else git(repo, "show", f"{base}:cpanel/{path}")
        new = None if action == b"D" else git(repo, "show", f"{target}:cpanel/{path}")
        yield path, old, new


def lint(files, php):
    with tempfile.TemporaryDirectory(prefix="mana-php-lint-") as directory:
        for path, _, payload in files:
            if path.suffix.lower() == ".php" and payload is not None:
                copy = Path(directory) / path.name
                copy.write_bytes(payload)
                subprocess.run([php, "-l", str(copy)], check=True)


def retrieve(ftp, path):
    data = io.BytesIO()
    try:
        ftp.retrbinary(f"RETR {path}", data.write)
    except ftplib.error_perm as error:
        if str(error).startswith("550") and "no such file" in str(error).lower():
            return None
        raise
    return data.getvalue()


def matches(path, live, expected):
    if live == expected:
        return True
    text = path.suffix.lower() in {".php", ".css", ".js", ".json", ".html", ".txt"} or path.name == ".htaccess"
    return text and live is not None and expected is not None and live.replace(b"\r\n", b"\n") == expected.replace(b"\r\n", b"\n")


def replace(ftp, site_root, staging_root, path, payload):
    destination = site_root / path
    if payload is None:
        ftp.delete(str(destination))
        return
    for directory in reversed(path.parents):
        if directory == PurePosixPath("."):
            continue
        remote = str(site_root / directory)
        try:
            ftp.cwd(remote)
        except ftplib.error_perm:
            ftp.mkd(remote)

    # Stage outside the web root so a partial upload cannot serve PHP source.
    temporary = str(staging_root / f"mana-release-{uuid.uuid4().hex}")
    try:
        ftp.storbinary(f"STOR {temporary}", io.BytesIO(payload))
        if retrieve(ftp, temporary) != payload:
            raise RuntimeError(f"Staged upload did not verify: {path}")
        ftp.rename(temporary, str(destination))
    finally:
        if retrieve(ftp, temporary) is not None:
            ftp.delete(temporary)


def smoke():
    for path in ("/", "/login", "/app", "/app/checklist"):
        with urllib.request.urlopen(SITE + path, timeout=25) as response:
            result = urllib.parse.urlsplit(response.geturl())
            expected = "/login" if path.startswith("/app") else path
            if response.status != 200 or result.hostname != "manaclinic.org" or result.path != expected:
                raise RuntimeError(f"Unexpected live response for {path}")
            print(f"Live check passed: {path}", flush=True)


def push(repo, target):
    git(repo, "-c", "credential.helper=", "-c", "credential.helper=!gh auth git-credential",
        "push", REPOSITORY, f"{target}:refs/heads/main", capture=False)


def publish(args, base, target, files):
    if not files:
        if args.apply:
            push(args.repo, target)
        return
    config = json.loads((ROOT / ".vscode" / "sftp.json").read_text(encoding="utf-8-sig"))
    with ftplib.FTP_TLS(context=ssl.create_default_context(), timeout=25) as ftp:
        ftp.connect(FTPS_HOST, int(config.get("port", 21)))
        ftp.login(config["username"], config["password"])
        ftp.prot_p()
        staging_root = PurePosixPath(ftp.pwd())
        ftp.cwd("/public_html")
        site_root = PurePosixPath(ftp.pwd())
        if staging_root == site_root or site_root in staging_root.parents:
            raise RuntimeError("The FTP account needs a staging directory outside the web root.")
        pending = []
        drift = []
        for path, old, new in files:
            current = retrieve(ftp, site_root / path)
            if matches(path, current, new):
                print(f"Already live: {path}", flush=True)
            elif matches(path, current, old):
                pending.append((path, current, new))
                print(f"Ready: {path}", flush=True)
            else:
                drift.append(str(path))
        if drift:
            raise RuntimeError("Live content differs from both commits: " + ", ".join(drift))
        if not args.apply:
            return

        backup = Path(tempfile.mkdtemp(prefix="mana-cpanel-backup-"))
        for path, before, _ in pending:
            if before is not None:
                copy = backup / path
                copy.parent.mkdir(parents=True, exist_ok=True)
                copy.write_bytes(before)
        print(f"Live file backups: {backup}", flush=True)
        push(args.repo, target)

        touched = []
        try:
            for path, before, after in pending:
                if retrieve(ftp, site_root / path) != before:
                    raise RuntimeError(f"Live file changed during deployment: {path}")
                touched.append((path, before, after))
                replace(ftp, site_root, staging_root, path, after)
                if retrieve(ftp, site_root / path) != after:
                    raise RuntimeError(f"Live upload did not verify: {path}")
                print(f"Published: {path}", flush=True)
            smoke()
        except Exception:
            for path, before, after in reversed(touched):
                try:
                    current = retrieve(ftp, site_root / path)
                    if current == after:
                        replace(ftp, site_root, staging_root, path, before)
                        if retrieve(ftp, site_root / path) != before:
                            raise RuntimeError(f"Rollback did not verify: {path}")
                    elif current != before:
                        raise RuntimeError(f"Live file changed independently: {path}")
                except Exception as error:
                    print(f"Rollback issue for {path}: {error}", file=sys.stderr)
            raise


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--repo", type=Path, default=ROOT)
    parser.add_argument("--base", required=True, help="GitHub commit immediately before this release")
    parser.add_argument("--target", default="HEAD", help="commit to publish")
    parser.add_argument("--php", default=os.environ.get("PHP_BINARY", "php"))
    parser.add_argument("--apply", action="store_true", help="push and deploy after preflight")
    args = parser.parse_args()
    base = git(args.repo, "rev-parse", "--verify", f"{args.base}^{{commit}}").decode().strip()
    target = git(args.repo, "rev-parse", "--verify", f"{args.target}^{{commit}}").decode().strip()
    git(args.repo, "merge-base", "--is-ancestor", base, target)
    remote = git(args.repo, "ls-remote", REPOSITORY, "refs/heads/main").decode().split()[0]
    if remote not in {base, target}:
        raise RuntimeError("GitHub main changed; integrate the latest commit before publishing.")
    files = list(changes(args.repo, base, target))
    lint(files, args.php)
    publish(args, base, target, files)


if __name__ == "__main__":
    try:
        main()
    except (OSError, RuntimeError, subprocess.CalledProcessError, ftplib.Error) as error:
        print(f"Release stopped: {error}", file=sys.stderr)
        sys.exit(1)
