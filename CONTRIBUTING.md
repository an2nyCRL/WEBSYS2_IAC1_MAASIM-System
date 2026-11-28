# Contributing to MAASIM

## Workflow

1. Create a branch from `main`: `git checkout -b feat/short-description`
2. Make one focused change per commit.
3. Run the tests: `composer test`
4. If you changed Blade views or Tailwind classes, run `npm run build` and check the page in the browser.
5. Push the branch and open a pull request. The template lists what to check.

## Commit messages

Use a short prefix: `feat:`, `fix:`, `docs:`, `test:`, `chore:`.

## Code rules

- Authorization goes through Gates and Policies (`AppServiceProvider`, `app/Policies`). Do not check roles directly in controllers or views.
- Web and API controllers stay separate (`Web/` and `Api/`).
- Anything that shows or downloads an asset must respect `Asset::visibleTo()` and the `download` policy so unapproved or expired files stay blocked.
- Uploads are validated by type and size and stored with the `Storage` facade on the private disk.
- Add a test with each behaviour change: unit tests for isolated rules, feature tests for routes, permissions, uploads, and API structure.

## Never commit

`.env`, `vendor/`, `node_modules/`, `public/build/`, or uploaded media files.
