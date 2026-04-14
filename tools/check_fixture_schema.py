#!/usr/bin/env python3
from __future__ import annotations

import argparse
import csv
import datetime as dt
import re
import sys
from collections import Counter
from pathlib import Path

REQUIRED_HEADERS = [
    "session_code",
    "title",
    "session_date",
    "start_time",
    "duration_minutes",
    "facilitator",
    "neighborhood",
    "venue",
    "materials",
    "setup_notes",
    "activity_outline",
]
OPTIONAL_HEADERS = ["accessibility_notes"]
SESSION_CODE_PATTERN = re.compile(r"^[a-z0-9]+(?:-[a-z0-9]+)*$")


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(
        description="Validate the checked-in community workshop fixture."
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
    neighborhoods: Counter[str] = Counter()
    accessibility_notes = 0

    for index, row in enumerate(rows, start=2):
        for header in REQUIRED_HEADERS:
            if not (row.get(header) or "").strip():
                row_errors.append(f"Row {index} is missing required field: {header}")

        session_code = (row.get("session_code") or "").strip()
        if session_code and not SESSION_CODE_PATTERN.match(session_code):
            row_errors.append(
                f"Row {index} has an invalid session_code; use lowercase letters, digits, and hyphens only."
            )

        session_date = (row.get("session_date") or "").strip()
        if session_date:
            try:
                dt.datetime.strptime(session_date, "%Y-%m-%d")
            except ValueError:
                row_errors.append(
                    f"Row {index} has an invalid session_date; expected YYYY-MM-DD."
                )

        start_time = (row.get("start_time") or "").strip()
        if start_time and not re.fullmatch(r"(?:[01]\d|2[0-3]):[0-5]\d", start_time):
            row_errors.append(
                f"Row {index} has an invalid start_time; expected HH:MM in 24-hour time."
            )

        duration_minutes = (row.get("duration_minutes") or "").strip()
        if duration_minutes:
            try:
                if int(duration_minutes) <= 0:
                    raise ValueError
            except ValueError:
                row_errors.append(
                    f"Row {index} has an invalid duration_minutes; expected a positive integer."
                )

        neighborhoods[(row.get("neighborhood") or "").strip() or "Unassigned neighborhood"] += 1
        if (row.get("accessibility_notes") or "").strip():
            accessibility_notes += 1

    if row_errors:
        print("\n".join(row_errors), file=sys.stderr)
        return 1

    max_outline_length = max(len((row.get("activity_outline") or "").strip()) for row in rows)

    print(f"Validated {len(rows)} workshop rows from {args.csv_path}.")
    print(f"Required headers present: {', '.join(REQUIRED_HEADERS)}")
    print(
        "Optional headers observed: "
        + ", ".join(header for header in OPTIONAL_HEADERS if header in headers)
    )
    print(f"Distinct neighborhoods: {len(neighborhoods)}")
    print(f"Rows with accessibility notes: {accessibility_notes}")
    print(f"Longest activity outline length: {max_outline_length} characters")

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
