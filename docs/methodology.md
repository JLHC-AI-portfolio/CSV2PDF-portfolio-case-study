# Methodology

## Workflow Shape

The workflow is intentionally narrow:

1. Load a checked-in CSV fixture.
2. Normalize only the fields needed for print rendering.
3. Sort entries into a deterministic catalog order.
4. Render a cover page plus fixed-height entry cards.
5. Write a single PDF file to `output/board-game-club-catalog.pdf`.

That narrow shape is a deliberate design decision. In print-oriented automation, predictability often matters more than theoretical flexibility. Future maintainers need to see where ordering happens, where text overflow is constrained, and where optional metadata becomes visible in the output instead of disappearing silently.

## Schema Assumptions

The checked-in fixture treats the spreadsheet export as a flat row model rather than as a relational inventory snapshot. That is a good fit for a club catalog because the printable document cares about presentation-ready summaries, not transactional borrowing history.

Required fields:

- `title`
- `category`
- `player_count`
- `age_guidance`
- `play_time`
- `short_description`

Optional fields:

- `image_ref`
- `shelf_zone`

The generator fails fast if required headers are missing or if a required value is blank on a populated row. Optional fields are normalized to visible placeholders so the output makes missing source data obvious instead of silently collapsing the field away.

## Preprocessing

The preprocessing stage stays deliberately modest:

- Trim leading and trailing whitespace.
- Collapse repeated internal whitespace.
- Skip blank rows.
- Normalize fallback values for optional fields.
- Sort by `category`, then `title`.

This is enough preprocessing for the problem class because the source fixture is already expected to be manually maintained and human-readable. The point is not to build a heavy ETL layer; it is to make the catalog build stable and unsurprising when the CSV is refreshed between events.

## Layout Logic

The PDF uses a cover page followed by three fixed-height cards per page. Each card contains:

- A colored header band keyed to the category.
- Up to two wrapped title lines.
- Four short metadata rows.
- A `Club note` block for the description.
- An explicit `Image slot` line for optional asset references.

Fixed-height cards are more useful here than fluid vertical layout because they stabilize re-renders. If one description grows, only that entry changes internally; later entries do not slide onto different pages unless the card count changes. That makes visual inspection and version comparison much easier.

## Pagination Rules

- The cover page is always page one.
- Catalog entries are chunked into groups of three per page.
- Titles wrap to a maximum of two lines.
- Descriptions wrap to a maximum of six lines.
- When a description exceeds the available line budget, the last visible line is truncated with `...`.

The truncation rule is not just cosmetic. Without it, long descriptions would either collide with footer metadata or force variable card heights, both of which make printed catalogs harder to scan and harder to rerun safely.

## Error Handling

The builder is strict about source integrity and conservative about optional fields.

- Missing input file: hard failure.
- Missing required headers: hard failure.
- Blank required values on non-empty rows: hard failure with row number.
- Missing optional fields: normalized to explicit placeholders in the PDF.

This split matters because silent failure is expensive in batch-generated print documents. A missing required title should stop the run. A missing image reference should not.

## Batch-Generation Tradeoffs

The implementation uses a small native PDF writer rather than an external rendering dependency. That choice keeps the runnable path self-contained and inspectable in a compact public example, but it also narrows the supported layout surface:

- Good fit: simple text-first catalogs, deterministic card grids, stable print proofs.
- Not yet covered: embedded images, custom font metrics, bleed-sensitive print production, or template systems managed by non-developers.

If the workflow later needs those missing features, they would probably justify a dedicated rendering library or a design-to-template workflow. In this repository, the native writer is a better fit because it exposes the non-obvious pagination and overflow logic directly in the source code.

## Optional Python Preflight

The optional `tools/check_fixture_schema.py` script is intentionally small. Its role is not to compete with the PHP path, but to show where a cross-language automation stack often grows around the main renderer:

- preflight checks on supplier or volunteer-maintained CSV exports,
- schema drift detection before the print build starts,
- lightweight CI feedback without invoking the full renderer.

Keeping that step optional preserves one obvious fixture-to-PDF path while still reflecting a realistic automation boundary for future extension.
