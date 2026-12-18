#!/usr/bin/env python3
"""Scan a checkout for injected malware. Reads files as text and does not run them.

shortcut: current tree only, not older git commits. CI runs gitleaks on the
full history beside this script. A push that can edit this script can turn
the check off. Require this check in branch protection when the result has
to stick.
"""

from __future__ import annotations

import re
import sys
import tempfile
from pathlib import Path

SKIP_DIRS = {
    ".git",
    "node_modules",
    "vendor",
    ".next",
    "dist",
    "build",
    "coverage",
    ".turbo",
    ".pnpm-store",
}
MAX_BYTES = 5_000_000

# Patterns are split so this file does not contain a literal hit.
MARKER = re.compile(
    "global" + r"\.o\s*=\s*['\"]" + r"\d+-\d+-du['\"]"
)
GLOBAL_V = re.compile(r"global\[\s*['\"]_V['\"]\s*\]")
HIDDEN = re.compile(" {200,}" + r".*(eval\s*\(|atob\s*\(|global\.o)")
EVAL_CALL = re.compile(r"eval\s*\(")
ATOB_CALL = re.compile("at" + r"ob\s*\(")


def scan_text(name: str, text: str) -> list[tuple[str, int, str]]:
    hits: list[tuple[str, int, str]] = []
    for number, line in enumerate(text.splitlines(), 1):
        if MARKER.search(line):
            hits.append((name, number, "polinrider-marker"))
        elif GLOBAL_V.search(line):
            hits.append((name, number, "polinrider-global-v"))
        elif HIDDEN.search(line):
            hits.append((name, number, "hidden-payload"))
        elif EVAL_CALL.search(line) and ATOB_CALL.search(line):
            hits.append((name, number, "eval-atob"))
    return hits


def self_test() -> None:
    marker = "global.o=" + "'9-9-du'"
    hidden = "ok" + (" " * 200) + "eval(1)"
    packed = "eval(" + "at" + "ob('YQ=='))"
    clean = (
        "import { createRequire } from 'module';\n"
        "const require = createRequire(import.meta.url);\n"
    )
    samples = {
        "marker.js": ("polinrider-marker", marker),
        "hidden.js": ("hidden-payload", hidden),
        "packed.js": ("eval-atob", packed),
        "clean.mjs": (None, clean),
    }
    with tempfile.TemporaryDirectory() as tmp:
        root = Path(tmp)
        for filename, (rule, body) in samples.items():
            (root / filename).write_text(body, encoding="utf-8")
            found = scan_text(filename, body)
            if rule is None:
                if found:
                    raise SystemExit(f"self-test false positive in {filename}")
            elif not found or found[0][2] != rule:
                raise SystemExit(f"self-test missed {rule} in {filename}")


def iter_files(root: Path):
    for path in root.rglob("*"):
        if not path.is_file() or path.is_symlink():
            continue
        if any(part in SKIP_DIRS for part in path.relative_to(root).parts):
            continue
        try:
            size = path.stat().st_size
        except OSError:
            continue
        if size == 0 or size > MAX_BYTES:
            continue
        yield path


def scan_tree(root: Path) -> list[tuple[str, int, str]]:
    hits: list[tuple[str, int, str]] = []
    for path in iter_files(root):
        data = path.read_bytes()
        if b"\0" in data:
            continue
        text = data.decode("utf-8", "replace")
        hits.extend(scan_text(str(path.relative_to(root)), text))
    return hits


def main() -> int:
    self_test()
    root = Path(sys.argv[1]).resolve() if len(sys.argv) > 1 else Path.cwd()
    hits = scan_tree(root)
    if hits:
        print(f"malware scan failed: {len(hits)} hit(s)")
        for name, line, rule in hits:
            print(f"{name}:{line}: {rule}")
        return 1
    print("malware scan passed")
    return 0


if __name__ == "__main__":
    sys.exit(main())
