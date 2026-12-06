# Skill: Release Plugin

Step-by-step release procedure for **NHR Smart Media Manager**.

**A release happens on a tag push, never on a version bump.** Pushing the tag `vX.Y.Z` runs `.github/workflows/deploy.yml`: the 10up deploy to WordPress.org, then the GitHub release for that tag, with this version's `readme.txt` changelog as its notes. Don't create the GitHub release by hand.

## Versioning

- **Minor release:** increment third digit — `1.0.0` → `1.0.1`
- **Feature release:** increment second digit — `1.0.0` → `1.1.0`

## Step 0: Start from `main`

Everything to be released is merged into `main` through pull requests first.

```bash
git checkout main && git pull origin main
git checkout -b release/X.Y.Z
```

## Step 0.4: PHP Compatibility gate
The **PHP Compatibility** workflow (`.github/workflows/php.yml`) must be green on the release PR: PHPCS with PHPCompatibilityWP, and on every PHP version from 7.4 up a syntax check, the unit tests (8.1+) and the runtime smoke test (`wp eval-file .github/ci/smoke.php`). The newest, not yet released PHP version is allowed to fail, but read its log.

## Step 1: Version bump

On the `release/X.Y.Z` branch, update the version in **four places**:

1. `nhrrob-smart-media-manager.php` — `Version:` header line
2. `nhrrob-smart-media-manager.php` — `const VERSION = 'X.Y.Z';`
3. `readme.txt` — `Stable tag: X.Y.Z`
4. `package.json` — `"version"`

Add a changelog entry at the top of `== Changelog ==` in `readme.txt`, following the existing format, and one under `== Upgrade Notice ==`.

## Step 2: Test the zip, then the PR

Run the full release script — it lints, runs the unit and e2e tests, builds, runs Plugin Check, and makes the zip with `wp dist-archive` (which follows `.distignore`):

```bash
npm run release
```

For a quick zip without tests: `npm run build:zip`.

Install the zip over the released version on a local site with sample data: settings kept, the Smart Library and settings screens load in light and dark, no console errors.

Then commit (`Release X.Y.Z`), push the branch and open a pull request into `main`. The PR runs the PHP Compatibility checks plus **Run Plugin Check**, **Semgrep + PHPStan** and **Endpoint authorization probe**. All must be green before merging (`gh pr checks <number> --watch`).

## Step 3: Approval, merge, tag

**Wait for explicit user approval before proceeding.** Do NOT merge until the user says "yes" or "proceed".

Once approved, merge the PR, then:

```bash
git checkout main && git pull origin main
git tag vX.Y.Z
git push origin vX.Y.Z
```

Watch the tag's workflow run: the WordPress.org deploy and the GitHub release must both succeed, and https://wordpress.org/plugins/nhrrob-smart-media-manager/ must show the new version.
