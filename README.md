# Community Workshop Packet Builder

This repository packages a low-stakes but realistic automation slice: a PHP command-line tool that reads a checked-in CSV of fictional neighborhood workshops and rebuilds a print-ready facilitator packet as a merged PDF. The focus is deterministic batch processing rather than manual document editing, so the repo keeps one obvious input fixture, one obvious build command, and one obvious output artifact for review.

## Problem Statement

Community workshop programs often plan sessions in spreadsheets because coordinators can update dates, rooms, and facilitator notes quickly between events. That spreadsheet is useful for scheduling, but it is not a dependable handoff format for the person opening the room, staging materials, and running the session. The automation target here is a repeatable conversion from structured CSV rows into a facilitator packet that preserves order, exposes missing data early, and keeps each session page stable across reruns.

## Technical Mapping

The implementation keeps the workflow shape narrow and inspectable:

- CSV fixture in `fixtures/workshop_sessions.csv`
- validation and normalization in PHP, with an optional Python preflight validator
- deterministic session ordering before layout
- templated PDF page generation with a native writer
- one merged output artifact at `outputs/sample_workshop_packet.pdf`

That choice is deliberate. This class of workflow usually fails in small operational ways such as malformed dates, truncated notes, or inconsistent packet order. A script-first PHP implementation makes those decisions explicit in source, while the lightweight Python validator shows where teams often add a fast schema gate around the main renderer.

## Data Strategy

The checked-in fixture uses fictional workshops, facilitators, rooms, and neighborhoods. It includes ordinary rows plus realistic variations:

- longer setup and facilitation notes that exercise fixed-height text panels
- one row without `accessibility_notes` so placeholder behavior stays visible
- multiple neighborhoods and facilitators so the packet cover can summarize the schedule mix

No private scheduling exports, participant data, or organization-specific branding are used in the repository.

## Scope Boundaries

This repo stops at the local scheduling-to-packet workflow. It does not cover registrations, live reminders, venue booking integrations, branded print design, remote asset storage, or vendor-facing print packaging. Those concerns depend on the operating environment and belong in a later productionization pass.

## Repository Layout

- `bin/build_packet.php`: primary CLI entry point
- `fixtures/workshop_sessions.csv`: checked-in sample input
- `outputs/sample_workshop_packet.pdf`: sample review artifact generated from the fixture
- `outputs/validation_report.md`: concise validation evidence from the last local run
- `src/`: PHP implementation for loading, validation, ordering, layout, and PDF writing
- `tools/check_fixture_schema.py`: optional Python preflight validator
- `docs/architecture.md`: module boundaries and workflow responsibilities
- `docs/methodology.md`: validation logic, normalization rules, layout choices, and tradeoffs
- `docs/review_traceability.md`: mapping between source fields, rendered packet sections, and future extension points

## Setup

Use the standard Composer setup path with PHP 8.1+:

```bash
composer install
```

The runtime code is dependency-light, so the entry point also works directly with `php` if Composer is not available and the local machine can load `src/bootstrap.php`.

## Run

Primary command:

```bash
composer run build-packet
```

Direct PHP equivalent:

```bash
php bin/build_packet.php fixtures/workshop_sessions.csv outputs/sample_workshop_packet.pdf
```

Optional preflight:

```bash
composer run validate-fixture
```

## How To Review

1. Inspect `fixtures/workshop_sessions.csv` to see the public input contract.
2. Read `docs/methodology.md` for the ordering, validation, panel layout, and truncation rules.
3. Open `outputs/sample_workshop_packet.pdf` to inspect the generated packet.
4. Read `outputs/validation_report.md` for the bounded validation evidence.
5. Re-run `composer run build-packet` to confirm the checked-in PDF can be regenerated from the fixture.

## Validation And Failure Behavior

- Missing required headers or required values stop the build with a row-specific error.
- `session_date` must be `YYYY-MM-DD`.
- `start_time` must be `HH:MM` in 24-hour time.
- `duration_minutes` must be a positive integer.
- `accessibility_notes` is optional and falls back to a visible on-page placeholder.
- Longer text fields are wrapped into fixed-height panels and truncated with an ellipsis when they exceed the page budget.

No authenticated provider or secret-backed live path is needed for this workflow because the capability is fully demonstrated with checked-in inputs and local rendering.
