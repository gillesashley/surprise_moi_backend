#!/usr/bin/env python3
"""Fail on malicious packages and critical OSV advisories.

Reads osv-scanner JSON. Moderate and high advisories do not fail the build.
shortcut: severity is database_specific.severity. A critical advisory with
no severity label is missed until OSV sends that label.
"""

from __future__ import annotations

import json
import sys
from pathlib import Path


def blocking(data: dict) -> list[str]:
    found: list[str] = []
    seen: set[tuple[str, str, str]] = set()
    for result in data.get("results") or []:
        for pkg in result.get("packages") or []:
            meta = pkg.get("package") or {}
            name = str(meta.get("name") or "unknown")
            version = str(meta.get("version") or "unknown")
            for vuln in pkg.get("vulnerabilities") or []:
                advisory = str(vuln.get("id") or "")
                label = str((vuln.get("database_specific") or {}).get("severity") or "").upper()
                malicious = advisory.startswith("MAL-")
                if not malicious and label != "CRITICAL":
                    continue
                key = (name, version, advisory)
                if key in seen:
                    continue
                seen.add(key)
                kind = "MALICIOUS" if malicious else "CRITICAL"
                found.append(f"{kind}\t{name}@{version}\t{advisory}")
    return sorted(found)


def self_test() -> None:
    sample = {
        "results": [
            {
                "packages": [
                    {
                        "package": {"name": "demo", "version": "1.0.0"},
                        "vulnerabilities": [
                            {
                                "id": "GHSA-aaaa-bbbb-cccc",
                                "database_specific": {"severity": "CRITICAL"},
                            },
                            {
                                "id": "GHSA-aaaa-bbbb-cccc",
                                "database_specific": {"severity": "CRITICAL"},
                            },
                            {
                                "id": "GHSA-dddd-eeee-ffff",
                                "database_specific": {"severity": "MODERATE"},
                            },
                            {
                                "id": "MAL-2026-0001",
                                "database_specific": {"severity": ""},
                            },
                        ],
                    }
                ]
            }
        ]
    }
    hits = blocking(sample)
    expected = [
        "CRITICAL\tdemo@1.0.0\tGHSA-aaaa-bbbb-cccc",
        "MALICIOUS\tdemo@1.0.0\tMAL-2026-0001",
    ]
    if hits != expected:
        raise SystemExit(f"self-test failed: {hits}")
    if blocking({"results": []}):
        raise SystemExit("self-test false positive")


def main() -> int:
    self_test()
    if len(sys.argv) != 2:
        print("usage: scan-advisories.py osv.json")
        return 2
    data = json.loads(Path(sys.argv[1]).read_text(encoding="utf-8"))
    hits = blocking(data)
    if hits:
        print(f"dependency scan failed: {len(hits)} critical or malicious advisory(ies)")
        print("\n".join(hits))
        return 1
    print("dependency scan passed")
    return 0


if __name__ == "__main__":
    sys.exit(main())
