# Board Game Club Catalog PDF Builder

This repository is a public case study for a club-operations workflow: turning a checked-in CSV catalog of board games into a printable PDF that hosts can hand to new members, lending-table volunteers, and event coordinators. The published slice stays narrow on purpose: one input fixture, one command-line build path, one stable PDF output, and enough technical detail to show how the workflow would be reviewed and extended.

## Problem Statement

Community clubs often keep their lending inventory in a spreadsheet because it is easy to edit between events, but that format is awkward when a volunteer needs a printable catalog on a busy setup day. The useful deliverable is not a richer spreadsheet; it is a repeatable way to convert a small catalog export into a readable multi-page PDF with stable ordering, consistent layout, and predictable failure behavior when optional fields are missing.

## Why This Implementation Fits The Problem

The runnable path is intentionally script-driven and PHP-first because this class of task benefits from low-friction CLI execution, portable file handling, and deterministic layout decisions. The generator uses a fixed card grid instead of free-flowing page composition so that reruns remain easy to diff, the output path stays stable, and a reviewer can inspect exactly how pagination reacts to longer descriptions or missing optional image references. A small optional Python validator is included as a secondary review artifact to reflect the cross-language automation shape often used around this kind of workflow, while keeping the primary catalog build path in PHP.

## Data Strategy

The repo ships with a checked-in fixture at `fixtures/board_games_catalog.csv`. The fixture is deliberately low-stakes and fully illustrative: no commercial catalogs, no copied source material, and no hidden attachments. Required fields cover the minimum needed to render each card (`title`, `category`, `player_count`, `age_guidance`, `play_time`, `short_description`), while `image_ref` and `shelf_zone` stay optional so the generator can demonstrate placeholder handling without requiring a full asset pipeline.

## Scope Boundaries

This case study stops at the reviewable workflow boundary. It does not include image embedding, CMS sync, approval steps, print-vendor packaging, localization, accessibility review for branded materials, or stakeholder-specific tuning of typography and paper stock. Those are the kinds of productionization concerns that depend on the real operating environment and should be addressed after the core catalog-generation path is accepted.

## Repository Layout

- `bin/build_catalog.php`: primary CLI entry point.
- `fixtures/board_games_catalog.csv`: checked-in sample input.
- `output/board-game-club-catalog.pdf`: sample output artifact for quick review.
- `src/`: PHP implementation for fixture loading, normalization, layout, and PDF writing.
- `tools/check_fixture_schema.py`: optional fixture validator used as a secondary review aid.
- `docs/methodology.md`: detailed implementation notes and tradeoffs.
- `docs/review_traceability.md`: mapping between source fields, rendered surfaces, and future extension points.
- `docs/validation.md`: bounded validation record for this repo state.

## Setup

The canonical setup path uses Composer, even though the current implementation avoids third-party runtime packages.

```bash
composer install
```

If you only need a quick local run and already have PHP 8.1+ available, the entry point also works without Composer because the repo includes a tiny fallback autoloader.

## Run

Canonical command:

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

## Review Path

1. Inspect `fixtures/board_games_catalog.csv` for the input contract.
2. Read `docs/methodology.md` for the normalization, layout, pagination, and overflow rules.
3. Open `output/board-game-club-catalog.pdf` to review the stable artifact.
4. Run `python3 tools/check_fixture_schema.py fixtures/board_games_catalog.csv` if you want a quick preflight summary before running the PHP builder.
5. Rebuild the PDF with either `composer run build-catalog` or the direct `php` command above.

## Overflow And Missing-Field Behavior

- Titles are wrapped to two lines in the card header.
- Descriptions are wrapped to six lines and truncated with an ellipsis when the fixed-height card would overflow.
- Missing `image_ref` values are rendered as `Image slot: pending`.
- Missing `shelf_zone` values are normalized to `Club shelf to be assigned`.

## Validation Snapshot

Validation notes for this round are tracked in [docs/validation.md](/Users/jherrera/Dropbox/Work/Internal/jlhc-ai-dev/portfolio-representative-portfolio-case-study-61c731/docs/validation.md). The short version: the optional Python validator, `composer.json`, and the checked-in PDF artifact were verified locally. The canonical PHP CLI remains ready for reviewer execution, but it was not run on this machine because the host does not expose `php` or `composer`, and a bounded Docker pull did not complete in this round.
