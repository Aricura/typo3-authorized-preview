# TYPO3 Authorized Preview

Preview hidden TYPO3 pages through time-limited links, without a backend login.

Editors create preview links in the page properties. Anyone holding such a link sees
the page exactly like a logged-in backend user would in the frontend preview.

## Requirements

- TYPO3 14.3
- PHP 8.2 or newer

## Installation

```bash
composer require aricura/typo3-authorized-preview
```

Then update the database schema (Admin Tools → Maintenance → Analyze Database Structure).

## Usage

1. Open the page properties of a hidden page and switch to the tab **Preview links**.
2. Create a new link. Optionally add a note (e.g. who gets the link) and an expiry date.
   Without an expiry date, the link is valid for 7 days.
3. Save. The field **Link** now shows the preview URL with a copy button.

To revoke a link, disable or delete it. Each page can have several links, for example one
per recipient.

### Permissions

Editors need, in their backend user group:

- the excluded field **Pages: Preview links**
- **Tables (modify)**: Preview link

## How it works

- A link looks like `https://example.com/some-page?authorized_preview=<token>`. The token is
  random (256 bit) and belongs to exactly one page. It does not grant access to other pages.
- On the first visit the token is moved into an HttpOnly cookie (`authorized_preview_<page uid>`)
  and the visitor is redirected to the URL without the token.
- With a valid cookie the page is rendered like the core frontend preview for backend users:
  hidden pages are shown, hidden content elements stay hidden, the page cache is bypassed
  and the response carries `Cache-Control: private, no-store` and `X-Robots-Tag: noindex, nofollow`.
- Pages with a start date in the future (or an end date in the past), also through a parent page
  with "extend to subpages", are shown as of that date, like the core preview does with
  `ADMCMD_simTime`. Content elements appear as they will at that time.
- No backend user session is created at any time.

### Reverse proxies and static file caches

Make sure your proxy (Varnish, CDN, staticfilecache, …) does not serve cached pages to
requests with an `authorized_preview_*` cookie or an `authorized_preview` query parameter.
Otherwise the visitor gets the cached 404 page instead of the preview.

### Clean-up

Expired links stop working at once. To delete them from the database, add a scheduler task
**Table garbage collection** for the table `tx_authorizedpreview_links`.

## Limitations

- Pages restricted to frontend user groups are not previewed. The core simulates a user
  group for backend users (`ADMCMD_simUser`), this extension does not.
- Links created in a workspace work only after they are published to live.
- Copying a page copies its links with new tokens.

## Development

```bash
composer install
composer ci:php:cs
composer ci:php:stan
composer ci:tests:functional
```

The functional tests use SQLite (`pdo_sqlite`). Without it locally, run them in the TYPO3
test image:

```bash
docker run --rm -u "$(id -u):$(id -g)" -v "$PWD:$PWD" -w "$PWD" ghcr.io/typo3/core-testing-php82:latest .Build/bin/phpunit -c Build/phpunit/FunctionalTests.xml
```
