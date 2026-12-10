#!/usr/bin/env python3
"""PreToolUse hook (security baseline 2.4 and 2.9): hard blocks that apply whatever the model decides.

Installed root-owned at /etc/claude-code/hooks/pretooluse.py and registered in managed settings,
so neither the agent nor the repository can change or disable it. Exit 2 blocks the tool call.
"""
import json
import re
import sys

SECRET = re.compile(
    r"(?:^|[\s/\"'=:(])\.env(?!\.example\b)(?:\.[\w-]+)?(?=$|[\s\"'/;|&)])"
    r"|(?:^|[\s/\"'])secrets/"
    r"|\.ssh(?:/|\b)|\bid_(?:rsa|ed25519|ecdsa)\b|\.aws/|\.config/gh\b|\bauth\.json\b|~/\.npmrc\b|\$HOME/\.npmrc\b"
)
GIT = r"\bgit(?:\s+(?:-C|-c)\s+\S+)*\s+"
DANGEROUS = [
    (re.compile(GIT + r"push\b[^\n;|&]*(?:\s--force(?:-with-lease|-if-includes)?\b|\s-[a-zA-Z]*f[a-zA-Z]*\b|\s\+\S)"), "force push"),
    (re.compile(r"\bgit\b[^\n;|&]*(?:\s--no-verify\b|\scommit\b[^\n;|&]*\s-[a-zA-Z]*n[a-zA-Z]*\b)"), "skipping git hooks"),
    (re.compile(r"\bcore\.hookspath\b", re.IGNORECASE), "changing the git hooks path"),
    (re.compile(GIT + r"(?:filter-branch|filter-repo)\b"), "rewriting history"),
    (re.compile(r"\b(?:curl|wget)\b[^\n;]*\|\s*(?:sudo\s+)?(?:ba|z|da)?sh\b"), "piping a download into a shell"),
    (re.compile(r"\brm\s+(?:-[a-zA-Z]+\s+)*(?:/|~|~/|\$HOME/?)(?:\s|$)"), "recursive delete of / or home"),
]


def block(reason: str) -> None:
    print(f"Blocked by security hook (baseline 2.4/2.9): {reason}", file=sys.stderr)
    sys.exit(2)


def main() -> None:
    try:
        data = json.load(sys.stdin)
    except ValueError:
        block("unreadable hook input")
    tool_input = data.get("tool_input") or {}
    fields = [str(tool_input.get(k, "")) for k in ("command", "file_path", "path", "pattern", "glob", "url")]
    text = "\n".join(f for f in fields if f)
    if SECRET.search(text):
        block("access to environment files, keys or credentials")
    command = str(tool_input.get("command", ""))
    for pattern, label in DANGEROUS:
        if pattern.search(command):
            block(label)
    sys.exit(0)


if __name__ == "__main__":
    main()
