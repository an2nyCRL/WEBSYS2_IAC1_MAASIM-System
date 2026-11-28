# Changelog

## Unreleased

### Added
- Reports can be exported as CSV (admins and account managers). Names that start with a spreadsheet formula character are neutralised.
- Asset library can be sorted by newest, oldest, or title, and shows how many filters are applied.
- Asset cards warn when an approved asset expires within 14 days.
- Branded 403, 404, 419, and 429 error pages.
- Page-specific browser titles and meta descriptions.
- GitHub Actions workflow that builds assets and runs the test suite.
- Pull request and issue templates, `CONTRIBUTING.md`, and `docs/DATABASE.md`.
- Tests for report export, library sorting, error pages, page titles, and the Client to Project to Asset relationship.

### Removed
- Default Laravel example tests.
