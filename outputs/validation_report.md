# Validation Report

## Runtime Snapshot

- `PHP 8.5.4 (cli)`
- `Composer 2.9.5`
- `Python 3.14.3`

## Commands Executed

```bash
composer install --no-interaction
composer validate --no-check-publish
composer run validate-fixture
composer run build-packet
file outputs/sample_workshop_packet.pdf
python3 - <<'PY'
from pathlib import Path
pdf_path = Path("outputs/sample_workshop_packet.pdf")
payload = pdf_path.read_bytes()
print(payload.startswith(b"%PDF-1.4"))
print(payload.count(b"/Type /Page /Parent"))
print(len(payload))
PY
python3 - <<'PY'
import csv
import subprocess
import tempfile
from pathlib import Path
source = Path("fixtures/workshop_sessions.csv")
with source.open(newline="", encoding="utf-8") as handle:
    rows = list(csv.DictReader(handle))
fieldnames = rows[0].keys()
rows[1]["duration_minutes"] = "oops"
with tempfile.TemporaryDirectory() as tmpdir:
    bad_csv = Path(tmpdir) / "invalid_workshop_sessions.csv"
    with bad_csv.open("w", newline="", encoding="utf-8") as handle:
        writer = csv.DictWriter(handle, fieldnames=fieldnames)
        writer.writeheader()
        writer.writerows(rows)
    failed_pdf = Path(tmpdir) / "should_not_exist.pdf"
    result = subprocess.run(
        ["php", "bin/build_packet.php", str(bad_csv), str(failed_pdf)],
        capture_output=True,
        text=True,
    )
    print(result.returncode)
    print(result.stdout.strip())
    print(result.stderr.strip())
    print(failed_pdf.exists())
PY
```

## Result Summary

- Composer metadata validated cleanly and produced a tracked `composer.lock` for a reproducible setup path.
- The Python preflight validator accepted the checked-in fixture with 4 workshop rows, all required headers present, 4 distinct neighborhoods, and 3 rows with accessibility notes.
- The primary build command regenerated `outputs/sample_workshop_packet.pdf` without warnings or deprecation notices.
- `file outputs/sample_workshop_packet.pdf` reported a PDF 1.4 document.
- The binary integrity probe confirmed a valid `%PDF-1.4` header, a 5-page document structure, and a 20,264-byte payload.
- A negative-path run against a temporary malformed CSV failed with `Row 3 has an invalid "duration_minutes". Expected a positive integer.` and did not create an output PDF.

## Remaining Limits

- The packet writer is intentionally text-first. Venue maps, branded templates, embedded imagery, and richer typography are outside the scope of this public slice.
- The negative-path validation uses a temporary local CSV mutation rather than a second checked-in invalid fixture so the public repo stays centered on one canonical runnable input.
