# Methodology

## Workflow Shape

The workflow is intentionally narrow:

1. Load a checked-in CSV fixture.
2. Validate required fields plus a small set of format-sensitive operational fields.
3. Normalize only the values needed for deterministic packet rendering.
4. Sort sessions into facilitator-packet order.
5. Render one cover page plus one fixed-template session page per row.
6. Write a single merged PDF file to `outputs/sample_workshop_packet.pdf`.

That shape is deliberate. In print-oriented operations workflows, predictability matters more than theoretical flexibility. Reviewers and future maintainers need to see exactly where ordering happens, where format checks fail, where text overflow is constrained, and how optional notes stay visible instead of disappearing silently.

## Schema Assumptions

The checked-in fixture treats the spreadsheet export as a flat session schedule rather than as a registration system snapshot. That is the right fit for a facilitator packet because the printable document needs room setup, sequencing, and run-of-show data, not participant-level records.

Required fields:

- `session_code`
- `title`
- `session_date`
- `start_time`
- `duration_minutes`
- `facilitator`
- `neighborhood`
- `venue`
- `materials`
- `setup_notes`
- `activity_outline`

Optional fields:

- `accessibility_notes`

The generator fails fast if required headers are missing, if required values are blank on a populated row, or if the schedule fields do not match the expected formats. Optional accessibility notes are normalized to a visible placeholder so the packet makes the absence of a note explicit.

## Preprocessing

The preprocessing stage stays deliberately modest:

- Trim leading and trailing whitespace.
- Collapse repeated internal whitespace.
- Skip blank rows.
- Validate `session_code`, `session_date`, `start_time`, and `duration_minutes`.
- Preserve `accessibility_notes` as `null` when blank so the renderer can surface its fallback copy intentionally.
- Sort by `session_date`, then `start_time`, then `neighborhood`, then `title`.

This is enough preprocessing for the problem class because the source fixture is expected to be manually maintained and human-readable. The point is not to build a heavy ETL layer; it is to make the packet build stable and unsurprising when the CSV is refreshed between sessions.

## Layout Logic

The PDF uses a cover page followed by one full session page per workshop. Each session page contains:

- A colored header band keyed to the neighborhood.
- Up to two wrapped title lines.
- A snapshot panel with code, date, time, duration, facilitator, and venue.
- A materials panel.
- A setup-notes panel.
- A facilitation-flow panel.
- An accessibility-and-contingency panel with explicit fallback copy when no note is supplied.

Fixed-height panels are more useful here than fluid layout because they stabilize rerenders. If one setup note grows, only that session page changes internally; later sessions do not slide onto different pages. That makes visual inspection and version comparison much easier for an operational packet that may be rebuilt several times before an event.

## Pagination Rules

- The cover page is always page one.
- Each session row renders onto its own template page in sorted order.
- Titles wrap to a maximum of two lines.
- Materials, setup notes, activity outline, and accessibility notes each have fixed line budgets.
- When a text block exceeds the available line budget, the last visible line is truncated with `...`.

The truncation rule is not just cosmetic. Without it, long setup or activity notes would either collide with adjacent panels or force variable page geometry, both of which make printed facilitator packets harder to scan and harder to rerun safely.

## Error Handling

The builder is strict about source integrity and conservative about optional fields:

- Missing input file: hard failure.
- Missing required headers: hard failure.
- Blank required values on non-empty rows: hard failure with row number.
- Invalid `session_code`: hard failure with row number and slug rule.
- Invalid `session_date`: hard failure with row number and expected `YYYY-MM-DD`.
- Invalid `start_time`: hard failure with row number and expected `HH:MM`.
- Invalid `duration_minutes`: hard failure with row number and positive-integer rule.
- Missing optional accessibility notes: rendered with explicit fallback copy in the PDF.

This split matters because silent failure is expensive in batch-generated operational packets. A missing room or malformed start time should stop the run. An omitted accessibility note should not.

## Batch-Generation Tradeoffs

The implementation uses a small native PDF writer rather than an external rendering dependency. That choice keeps the runnable path self-contained and inspectable in a compact public example, but it also narrows the supported layout surface:

- Good fit: text-first packets, deterministic page templates, stable print proofs, and reviewable overflow logic.
- Not yet covered: embedded maps, branded typography, advanced pagination rules, signature pages, or editable templates maintained by non-developers.

If the workflow later needs those missing features, they would probably justify a dedicated rendering library or a design-to-template workflow. In this repository, the native writer is a better fit because it exposes the non-obvious pagination, validation, and overflow logic directly in the source code.

## Optional Python Preflight

The optional `tools/check_fixture_schema.py` script is intentionally small. Its role is not to compete with the PHP path, but to show where a cross-language automation stack often grows around the main renderer:

- preflight checks on coordinator-maintained CSV exports,
- schema drift detection before the packet build starts,
- lightweight CI feedback without invoking the full renderer.

Keeping that step optional preserves one obvious fixture-to-PDF path while still reflecting a realistic automation boundary for future extension.
