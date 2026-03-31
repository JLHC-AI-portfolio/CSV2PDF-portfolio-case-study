# Input And Output Mapping

## Source Field To Rendered Surface Mapping

| CSV field | Used in output | Notes |
| --- | --- | --- |
| `title` | Card header | Wrapped to two lines to keep header height stable. |
| `category` | Card header badge and sort order | Also drives the accent color selection. |
| `player_count` | Metadata row | Rendered verbatim after whitespace normalization. |
| `age_guidance` | Metadata row | Rendered verbatim after whitespace normalization. |
| `play_time` | Metadata row | Rendered verbatim after whitespace normalization. |
| `short_description` | `Club note` block | Wrapped to six lines, then truncated with an ellipsis. |
| `image_ref` | `Image slot` footer line | Remains visible as a placement/reference note. |
| `shelf_zone` | Metadata row | Demonstrates an extra operational field beyond the minimum seed columns. |

## Key Files

- Sample PDF: `output/board-game-club-catalog.pdf`
- Source fixture: `fixtures/board_games_catalog.csv`
- Implementation notes: `docs/methodology.md`
- Validation notes: `docs/validation.md`
- Optional preflight helper: `tools/check_fixture_schema.py`

## Placeholder Resource Strategy

The checked-in fixture includes `image_ref` values, but the repo does not ship binary image assets. That is intentional. For this class of workflow, there is usually an intermediate decision about whether image references point to local files, a DAM export, or a manually curated asset pack. The public case study keeps that dependency visible without pretending that a final asset pipeline already exists.

## Extension Boundary

Reasonable next steps for a fuller implementation would include:

- resolving `image_ref` values against a real asset manifest,
- swapping the native PDF writer for a richer renderer if typography or image placement becomes a requirement,
- adding a CSV diff/preflight step in CI before the catalog build is triggered,
- introducing print-template variants for different event formats.

Those extensions are deliberately left out of the current implementation so the repo stays focused on the fixture-to-PDF workflow rather than drifting into a larger production bundle.
