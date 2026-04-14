# Input And Output Mapping

## Source Field To Rendered Surface Mapping

| CSV field | Used in output | Notes |
| --- | --- | --- |
| `session_code` | Session snapshot panel and page header | Validated as a lowercase slug so the packet can reference the session consistently. |
| `title` | Session page title | Wrapped to two lines to keep the header height stable. |
| `session_date` | Header metadata and session snapshot | Also drives primary packet sort order. |
| `start_time` | Header metadata and session snapshot | Validated as `HH:MM` in 24-hour time. |
| `duration_minutes` | Header metadata and session snapshot | Kept numeric so invalid values fail before rendering. |
| `facilitator` | Session snapshot and subtitle line | Rendered verbatim after whitespace normalization. |
| `neighborhood` | Session subtitle and accent color selection | Also participates in the deterministic sort order. |
| `venue` | Session subtitle and session snapshot | Keeps room assignment visible in two places for quicker scanability. |
| `materials` | `Materials Checklist` panel | Wrapped to a fixed line budget. |
| `setup_notes` | `Setup Notes` panel | Wrapped to a fixed line budget and truncated if needed. |
| `activity_outline` | `Facilitation Flow` panel | Wrapped to a larger fixed line budget and truncated if needed. |
| `accessibility_notes` | `Accessibility And Contingency` panel | Optional. Falls back to a visible placeholder when blank. |

## Key Files

- Sample PDF: `outputs/sample_workshop_packet.pdf`
- Source fixture: `fixtures/workshop_sessions.csv`
- Architecture notes: `docs/architecture.md`
- Implementation notes: `docs/methodology.md`
- Validation notes: `outputs/validation_report.md`
- Optional preflight helper: `tools/check_fixture_schema.py`

## Packet Layout Strategy

The checked-in fixture stays purely text-first. That is intentional. For this class of facilitator workflow, the operational risk is usually around sequencing, room setup, and note visibility rather than rich media. The public case study keeps those decisions visible without pretending that branded templates, venue maps, or asset pipelines are already solved.

## Extension Boundary

Reasonable next steps for a fuller implementation would include:

- resolving venue maps, handout references, or signage assets against a real resource manifest,
- swapping the native PDF writer for a richer renderer if typography or branded templates become a requirement,
- adding a CSV diff/preflight step in CI before the packet build is triggered,
- introducing packet variants for volunteer briefings, facilitator packets, or front-desk handoff sheets.

Those extensions are deliberately left out of the current implementation so the repo stays focused on the CSV-to-packet workflow rather than drifting into a larger production bundle.
