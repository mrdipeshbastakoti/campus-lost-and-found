# Search and filters

Owner: Dipesh. Branch: feature/search-and-filters.

`ReportSearch` implements item-name search (FR-04) and report-type/status filters. It uses the existing schema and `Database::connect()`. The public `search.php` page displays the form, thumbnails, and links to item details. It uses the shared `escape()` helper for user text.

## Using the search class

```php
require_once __DIR__ . '/src/ReportSearch.php';
$reports = ReportSearch::search('wallet', 'found', 'open');
```

Arguments are keyword, report type, and report status. Each defaults to an empty string, meaning no restriction. Types: lost or found. Statuses: open, reserved, returned, or resolved. Invalid types, statuses, malformed UTF-8 keywords, and keywords longer than 150 characters throw InvalidArgumentException.

The name search is a literal substring search: % and _ have no wildcard meaning. Matching uses the schema's utf8mb4_unicode_ci collation. Results are ordered by created_at descending, then report_id descending. An empty result is an empty array.

Only report_id, item_name, location, event_date, report_type, status, photo_path, and created_at are returned. The query does not join users or claims. User values are bound through PDO prepared statements.

`ReportSearch` owns search queries. `ReportService` handles report creation, details, and recovery. Dipesh handled search and integration; Surya handled reports and photos; Shiva handled claims and returns. The search page displays validation errors and a general message when the database is unavailable.

The first version returns all matching rows for a small course-project database. Pagination is a future improvement if the number of reports grows.

## Run the checks

Keep MySQL running in XAMPP and use the existing config/config.php. No additional schema import is needed. From the VS Code terminal in the project folder:

```bash
C:/xampp/php/php.exe scripts/check-search.php
```

The script creates a temporary test account and five reports inside an InnoDB transaction, runs the checks, and rolls back the inserted rows. It also rolls back if a check fails. Auto-increment counters may advance. It does not delete or modify existing records. The script runs only from the terminal, not localhost.

## Browser checks

Try an item name, combine the type and status filters, and search for a name that has no matches. Check that opening a result shows the correct item and photo. Record your actual results using [testing.md](testing.md). The earlier assisted review is recorded separately in [review-notes.md](review-notes.md).

## Open in the browser

Update your local `main` branch, start Apache and MySQL in XAMPP, and open http://localhost/campus-lost-and-found/search.php. Search is read-only and does not require login. If no reports have been posted, the empty-results message is expected. The CLI check uses temporary records and rolls them back, so it will not populate the browser list. Post a report through the website to check its thumbnail and detail link.
