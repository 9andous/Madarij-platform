#!/usr/bin/env python3
"""Check the release age of every locked package (baseline sections 2.2 and 4.11).

- Fails if a lock file is missing, or a locked version has no publish time.
- Fails if a version was published less than 1 day ago (MIN_DAYS may raise this, never lower it).
- Warns below WARN_DAYS (default 7). Written cooldown exceptions live in composer.json under
  config.policy.cooldown.ignore; each reason must contain "until YYYY-MM-DD", and an
  expired exception fails the check.
Composer ages use "published-time" (set by Packagist), not "time" (publisher-controlled).
"""
import concurrent.futures
import datetime as dt
import fnmatch
import json
import os
import pathlib
import re
import sys
import urllib.parse
import urllib.request

ROOT = pathlib.Path(__file__).resolve().parent.parent
MIN_DAYS = max(1.0, float(os.environ.get("MIN_DAYS", "1")))
WARN_DAYS = float(os.environ.get("WARN_DAYS", "7"))
NOW = dt.datetime.now(dt.timezone.utc)


def parse(ts: str) -> dt.datetime:
    return dt.datetime.fromisoformat(ts.replace("Z", "+00:00"))


def composer_packages(lock: pathlib.Path):
    data = json.loads(lock.read_text())
    for pkg in data.get("packages", []) + data.get("packages-dev", []):
        yield "composer", pkg["name"], pkg["version"], pkg.get("published-time")


def npm_time(name: str, version: str):
    url = "https://registry.npmjs.org/" + urllib.parse.quote(name, safe="@")
    with urllib.request.urlopen(url, timeout=30) as resp:
        return json.load(resp).get("time", {}).get(version)


def npm_packages(lock: pathlib.Path):
    data = json.loads(lock.read_text())
    items = []
    for path, meta in data.get("packages", {}).items():
        if not path or meta.get("link") or meta.get("inBundle") or "version" not in meta:
            continue
        name = meta.get("name") or path.split("node_modules/")[-1]
        items.append((name, meta["version"]))
    with concurrent.futures.ThreadPoolExecutor(max_workers=8) as pool:
        for (name, version), ts in zip(items, pool.map(lambda nv: npm_time(*nv), items)):
            yield "npm", name, version, ts


def main() -> int:
    failed = warned = checked = 0
    composer = json.loads((ROOT / "composer.json").read_text())
    ignored = composer.get("config", {}).get("policy", {}).get("cooldown", {}).get("ignore", {})

    for pattern, reason in ignored.items():
        match = re.search(r"until (\d{4}-\d{2}-\d{2})", str(reason))
        if not match:
            print(f"FAIL exception {pattern}: reason has no 'until YYYY-MM-DD'")
            failed += 1
        elif NOW.date() > dt.date.fromisoformat(match.group(1)):
            print(f"FAIL exception {pattern}: expired on {match.group(1)}")
            failed += 1

    sources = []
    for name, reader in (("composer.lock", composer_packages), ("package-lock.json", npm_packages)):
        lock = ROOT / name
        if lock.exists():
            sources.append(reader(lock))
        else:
            print(f"FAIL {name}: missing")
            failed += 1

    for source in sources:
        for eco, name, version, ts in source:
            checked += 1
            if not ts:
                print(f"FAIL {eco} {name}@{version}: no publish time")
                failed += 1
                continue
            age = (NOW - parse(ts)).total_seconds() / 86400
            if age < MIN_DAYS:  # the floor has no exceptions
                print(f"FAIL {eco} {name}@{version}: {age:.2f} days old (minimum {MIN_DAYS:g})")
                failed += 1
            elif age < WARN_DAYS:
                exempt = any(fnmatch.fnmatch(name, pat) for pat in ignored)
                print(f"WARN {eco} {name}@{version}: {age:.2f} days old{' (written exception)' if exempt else ''}")
                warned += 1

    print(f"checked {checked} locked packages: {failed} failed, {warned} under {WARN_DAYS:g} days")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
