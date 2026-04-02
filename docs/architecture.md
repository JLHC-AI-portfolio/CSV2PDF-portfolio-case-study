# Architecture

## Overview

The repository is intentionally small and centered on one runnable path:

1. A checked-in CSV fixture supplies fictional workshop sessions.
2. A PHP loader validates, normalizes, and sorts the rows.
3. A PHP packet builder renders a cover page plus one templated page per session.
4. The packet is written as a merged PDF in `outputs/sample_workshop_packet.pdf`.
5. An optional Python script provides a fast preflight check around the same fixture contract.

## Module Boundaries

- `bin/build_packet.php`
  - CLI boundary for the build command
  - loads the autoloader
  - chooses default input and output paths
  - reports success or validation failures in plain CLI output

- `src/WorkshopSessionLoader.php`
  - owns CSV parsing
  - rejects missing headers, blank required values, and malformed schedule fields
  - normalizes whitespace and optional-note handling
  - returns sorted `WorkshopSession` records

- `src/WorkshopPacketBuilder.php`
  - owns cover-page composition, session-page layout, and text wrapping rules
  - keeps the packet deterministic by using fixed panel geometry
  - makes truncation explicit instead of allowing overlapping text

- `src/SimplePdfDocument.php` and `src/PdfPage.php`
  - provide a minimal text-first PDF writer
  - keep the runnable path dependency-light and easy to inspect
  - avoid hiding layout behavior behind a larger rendering abstraction

- `tools/check_fixture_schema.py`
  - optional preflight helper
  - mirrors the important parts of the fixture contract in a fast local check
  - useful for CI or quick schema feedback without invoking the PDF renderer

## Determinism Strategy

Determinism matters for this kind of workflow because the operational review question is often, "what changed in the packet after we edited the schedule?" The implementation therefore fixes several choices:

- session ordering is derived from date, start time, neighborhood, and title
- each session always renders into the same page template
- optional accessibility notes are displayed with explicit fallback copy
- longer text is wrapped into fixed-height panels and truncated visibly
- the output path remains stable between runs

## Why Native PDF Instead Of A Template Stack

For a larger engagement, a richer PDF or design-template library might be the right choice. In this public slice, the native writer is preferable because the important behavior is not branding polish; it is the validation, ordering, and panel-budget logic. Keeping that logic in a compact codebase makes the repo easier to review and extend.
