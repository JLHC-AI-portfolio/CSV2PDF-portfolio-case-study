# Board Game Club Catalog PDF Builder

This repository is a public case study for a board game club that keeps its lending catalog in CSV form and needs a dependable way to turn that data into a printable PDF booklet. The example stays intentionally small: one checked-in fixture, one command-line build path, and one stable output file that can be regenerated whenever the catalog changes.

## Problem Statement

Community clubs often manage inventory in spreadsheets because volunteers can edit them quickly between events. That format works for data entry, but it is awkward on a busy setup day when a host needs a print-friendly catalog. The useful automation target is a repeatable conversion from a simple CSV export into a readable multi-page PDF with stable ordering, consistent layout, and clear behavior when optional fields are missing.

## Why This Implementation Fits The Problem

This workflow is script-driven and PHP-first because the job is mostly file handling, normalization, and deterministic page layout. The generator uses a fixed card grid instead of free-flowing composition so reruns stay easy to compare and the output location never changes. A small optional Python preflight script sits beside the PHP builder to show how teams often add lightweight input checks around a core renderer without turning a simple document pipeline into a large application.

## Data Strategy

The repository includes a publishable fixture at `fixtures/board_games_catalog.csv`. It uses illustrative board game entries rather than commercial catalog data. Required fields cover the information needed to render each card (`title`, `category`, `player_count`, `age_guidance`, `play_time`, `short_description`), while `image_ref` and `shelf_zone` remain optional so the generator can demonstrate placeholder handling without requiring a full asset pipeline.

## Scope Boundaries

This example stops at the catalog-generation workflow. It does not include image embedding, CMS synchronization, approval steps, print-vendor packaging, localization, accessibility review for branded collateral, or typography tuning for a specific organization. Those decisions depend on the real operating environment and belong in a later production pass.

## Repository Layout

- `bin/build_catalog.php`: primary CLI entry point.
- `fixtures/board_games_catalog.csv`: checked-in sample input.
- `output/board-game-club-catalog.pdf`: sample PDF for quick inspection.
- `src/`: PHP implementation for fixture loading, normalization, layout, and PDF writing.
- `tools/check_fixture_schema.py`: optional CSV preflight validator.
- `docs/methodology.md`: implementation notes and tradeoffs.
- `docs/review_traceability.md`: mapping between source fields, rendered surfaces, and future extension points.
- `docs/validation.md`: executed checks and current runtime gaps.

## Setup

The standard setup path uses Composer, even though the current implementation avoids third-party runtime packages.

```bash
composer install
```

If you only need a quick local run and already have PHP 8.1+ available, the entry point also works without Composer because the repo includes a tiny fallback autoloader.

## Run

Recommended command:

```bash
composer run build-catalog
```

Direct PHP command:

```bash
php bin/build_catalog.php fixtures/board_games_catalog.csv output/board-game-club-catalog.pdf
```

Expected input path:

```text
fixtures/board_games_catalog.csv
```

Expected output path:

```text
output/board-game-club-catalog.pdf
```

## How To Inspect The Example

1. Inspect `fixtures/board_games_catalog.csv` to see the input contract.
2. Read `docs/methodology.md` for the normalization, layout, pagination, and overflow rules.
3. Open `output/board-game-club-catalog.pdf` to inspect the sample result.
4. Run `python3 tools/check_fixture_schema.py fixtures/board_games_catalog.csv` if you want a quick preflight summary before running the PHP builder.
5. Rebuild the PDF with either `composer run build-catalog` or the direct `php` command above.

## Overflow And Missing-Field Behavior

- Titles are wrapped to two lines in the card header.
- Descriptions are wrapped to six lines and truncated with an ellipsis when the fixed-height card would overflow.
- Missing `image_ref` values are rendered as `Image slot: pending`.
- Missing `shelf_zone` values are normalized to `Club shelf to be assigned`.

## Validation Snapshot

Executed checks are listed in [docs/validation.md](docs/validation.md). The fixture validator, `composer.json` parsing, and PDF integrity checks were run locally. Rebuilding the sample PDF from PHP still requires a machine with `php` 8.1+ and `composer` available; that runtime gap is documented in the validation notes.
