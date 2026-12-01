# Shared layout

The homepage uses Arial, a white background, and a single-column layout. Header, footer, and CSS are shared so the feature pages can use the same appearance.

## Run locally

Start Apache in XAMPP and open http://localhost/campus-lost-and-found/.

Check that the stylesheet loads, the navigation links work, and the page fits a narrow mobile window. Tab through the links to check keyboard focus.

## Adding a page

Keep public PHP pages in the project root for this version. Set `$pageTitle` and `$activePage` before including `includes/header.php`. Include `includes/footer.php` after the page content. The header escapes the page title. New pages must escape their own user-provided content.

For example, the login page sets `$activePage = 'login'`. Session handling and redirects run before the header outputs HTML.

The homepage introduces the project and explains the report, claim, and return process. Browsing is handled by `search.php`. The shared header shows the account, report, and claim links that apply to the signed-in user.

## Verification

Use the local checks above after changing the shared layout. The team leader confirmed the main workflow on Windows XAMPP; see [testing.md](testing.md) for the scope of that confirmation and how to record new checks.
