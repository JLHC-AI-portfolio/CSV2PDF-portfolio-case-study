#!/usr/bin/env python3
from __future__ import annotations

import argparse
import csv
import sys
from collections import Counter
from pathlib import Path

REQUIRED_HEADERS = [
    "title",
    "category",
    "player_count",
    "age_guidance",
    "play_time",
    "short_description",
]
OPTIONAL_HEADERS = ["image_ref", "shelf_zone"]


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(
        description="Validate the checked-in board game catalog fixture."
    )
    parser.add_argument("csv_path", type=Path, help="Path to the CSV fixture")
    return parser.parse_args()


def main() -> int:
    args = parse_args()

    if not args.csv_path.is_file():
        print(f"Fixture not found: {args.csv_path}", file=sys.stderr)
        return 1

    with args.csv_path.open("r", encoding="utf-8", newline="") as handle:
        reader = csv.DictReader(handle)
        headers = reader.fieldnames or []
        missing_headers = [header for header in REQUIRED_HEADERS if header not in headers]

        if missing_headers:
            print(
                "Fixture is missing required headers: "
                + ", ".join(missing_headers),
                file=sys.stderr,
            )
            return 1

        rows = list(reader)

    if not rows:
        print("Fixture is empty after the header row.", file=sys.stderr)
        return 1

    row_errors: list[str] = []
    categories: Counter[str] = Counter()
    image_refs = 0

    for index, row in enumerate(rows, start=2):
        for header in REQUIRED_HEADERS:
            if not (row.get(header) or "").strip():
                row_errors.append(f"Row {index} is missing required field: {header}")

        categories[(row.get("category") or "").strip() or "General play"] += 1
        if (row.get("image_ref") or "").strip():
            image_refs += 1

    if row_errors:
        print("\n".join(row_errors), file=sys.stderr)
        return 1

    max_description = max(len((row.get("short_description") or "").strip()) for row in rows)

    print(f"Validated {len(rows)} catalog rows from {args.csv_path}.")
    print(f"Required headers present: {', '.join(REQUIRED_HEADERS)}")
    print(f"Optional headers observed: {', '.join(header for header in OPTIONAL_HEADERS if header in headers)}")
    print(f"Distinct categories: {len(categories)}")
    print(f"Rows with image references: {image_refs}")
    print(f"Longest description length: {max_description} characters")

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
