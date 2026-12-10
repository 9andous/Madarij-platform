#!/usr/bin/env python3
"""Fail if agent-instruction, agent-settings, pipeline or security-reference files contain
invisible or bidi control characters (baseline section 2.5: checked in a pre-commit hook
and in CI, and a merge is refused if any is found).
"""
import pathlib
import sys

ROOT = pathlib.Path(__file__).resolve().parent.parent

# Files agents read as instructions or settings, the pipeline, and the documents agents must obey.
TARGETS = [
    "AGENTS.md", "CLAUDE.md", "CLAUDE.local.md", ".mcp.json",
    ".claude", ".cursor", ".gemini", ".vscode", ".github", ".githooks", "skills",
    "tools/claude", "scripts", "docs/security-baseline.md", "docs/security",
]

BAD = (
    set(range(0x200B, 0x2010))      # zero-width space/joiners, LRM, RLM
    | {0x061C, 0x00AD, 0x180E, 0xFEFF, 0x2028, 0x2029}  # Arabic letter mark, soft hyphen, MVS, BOM, separators
    | set(range(0x202A, 0x202F))    # bidi embeddings and overrides
    | set(range(0x2060, 0x2070))    # word joiner, invisible operators, bidi isolates, deprecated formats
    | set(range(0xFE00, 0xFE10))    # variation selectors
    | set(range(0xE0000, 0xE0080))  # tag characters
    | set(range(0xE0100, 0xE01F0))  # variation selectors supplement
    | {0x034F, 0x115F, 0x1160, 0x3164, 0xFFA0, 0x17B4, 0x17B5}  # combining grapheme joiner, Hangul and Khmer fillers
    | set(range(0xFFF9, 0xFFFC))    # interlinear annotation controls
    | set(range(0x1D173, 0x1D17B))  # musical formatting controls
)


def files():
    for name in TARGETS:
        path = ROOT / name
        if path.is_file():
            yield path
        elif path.is_dir():
            yield from (p for p in sorted(path.rglob("*")) if p.is_file() and "__pycache__" not in p.parts)


def main() -> int:
    found = 0
    for path in files():
        rel = path.relative_to(ROOT)
        try:
            text = path.read_text(encoding="utf-8")
        except UnicodeDecodeError:
            print(f"{rel}: not valid UTF-8")
            found += 1
            continue
        line, col = 1, 0
        for ch in text:  # whole text, so line/paragraph separators are seen too
            col += 1
            if ord(ch) in BAD:
                print(f"{rel}:{line}:{col}: hidden character U+{ord(ch):04X}")
                found += 1
            if ch == "\n":
                line, col = line + 1, 0
    if found:
        print(f"FAIL: {found} hidden character(s) found")
        return 1
    print("OK: no hidden characters in agent, pipeline or security files")
    return 0


if __name__ == "__main__":
    sys.exit(main())
