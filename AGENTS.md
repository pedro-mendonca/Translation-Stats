# Translation Stats: guide for coding agents

WordPress plugin that shows the translation stats of the installed plugins and themes, from [translate.wordpress.org](https://translate.wordpress.org/), in the WordPress admin.

* Requires PHP 7.4 and WordPress 5.9 (see the plugin header in `translation-stats.php`).
* Node.js version in `.nvmrc`.
* Text domain `translation-stats`. Namespace `Translation_Stats`.

## Layout

| Path | Contents |
| --- | --- |
| `translation-stats.php` | Plugin file: headers, constants, PHP version check, class autoloader. |
| `includes/` | One class per file, `Translation_Stats\Class_Name` in `class-class-name.php`, loaded by the autoloader. |
| `assets/src/` | JavaScript and SCSS sources. The Translation Stats block in `blocks/stats/`, with its `block.json` and `render.php`. |
| `assets/build/` | Built assets, **not committed**. Build with `npm run build` after cloning, pulling or changing the sources: the plugin needs them. |
| `assets/lib/` | Third party libraries (GlotPress Locales). |
| `tests/phpunit/` | PHPUnit tests, `includes/test-*.php` for the classes, test themes in `data/`. |
| `tests/js/` | Vitest tests, `*.test.js`. |
| `tests/e2e/` | Playwright end-to-end tests, `specs/*.spec.js`, with the `mu-plugins/` mocks of the WordPress.org APIs and the `plugins/` fixtures, mapped in `.wp-env.json`. |
| `uninstall.php` | Deletes the plugin data, if set in the settings. |

### Main classes

* `Translation_Stats`: initializes the plugin, registers the assets and the REST API routes.
* `Project`, with `Plugin_Project`, `Theme_Project` and `Core_Project`: a translate.WordPress.org project, its subprojects, translate URLs and stats, cached in transients. Themes have no subprojects: their stats are in the project itself. `Core_Project::installed()` is the WordPress core project of the installed version: `wp/dev` if its name starts with the installed version branch ( e.g. '7.2.x - Development' ), or the version branch ( e.g. `wp/7.1.x` ), with the Administration, Network Admin and Continents & Cities subprojects. `is_installed()` tells the installed version project, that follows the WordPress updates, from a fixed version project.
* `Plugins`: the Plugins screen column. `Themes`: the Themes screen data. `Core`: the WordPress core stats widget on the Updates screen, below the available translations, with the `show_core` setting of the WordPress tab. On multisite, the Updates screen is in the Network Admin, with the settings and language of the main site.
* `Stats_Bar` and `Stats_Widget`: the stats widget parts shared by plugins and themes, and the block.
* `Stats_Block`: the Translation Stats block, with the stats of any plugin or theme, or of WordPress, on the frontend. Requires WordPress 6.3. `Stats_Block_Attributes`: its project, language and subprojects. `Stats_Block_Core`: its WordPress project. The WordPress project (type `wp`) is the latest version project, `dev`, by default (empty slug, shown as Latest in the block settings), a version project on translate.WordPress.org (slug `dev` or a version branch, e.g. `7.1.x`), the version branch in development pinned before its version project is created (e.g. `7.2.x` is `dev` while `dev` is "7.2.x - Development", then `wp/7.2.x` once 7.3 development starts), or with the `installed` slug the installed version project, that follows the WordPress updates, resolved from the cached version projects, without requests while rendering: until they load in the background, it has no slug and the installed version name. The version projects are loaded with the stats in the background, for the version project names. An installed version not found on translate.WordPress.org isn't rendered until the cache expires. The block REST API returns the project slug of the cached stats, to set the bars width of the installed version project, and lists the version projects for the block settings.
* `Stats_Block_Cache`: visitors only get the cached stats, the missing stats load in the background with WP-Cron, one project at a time. `Stats_Block_REST_Controller`: the public `translation-stats/v1/block-stats` route, that only reads the cache, to show the stats when loaded (updated with a POST from the block editor), and the `translation-stats/v1/block-projects` route, to search the WordPress.org projects in the block settings, for the users who can edit posts.
* `Projects_REST_Controller`: `translation-stats/v1/(plugins|themes)/<slug>/stats` and `translation-stats/v1/core/stats`, the stats widget content.
* `Settings`, `Settings_Section_*` and `Settings_Field_*`: the settings page tabs, sections and fields.
* `DB_Update`: the settings format migrations.
* `Utils::get_options()`: the settings, typed. Use it instead of `get_option( TRANSLATION_STATS_WP_OPTION )`.

## Commands

| Command | Does |
| --- | --- |
| `composer install`, `npm ci` and `npm run build` | Install the dependencies, and build the assets. |
| `npm run build` | Build the assets with `@wordpress/scripts`. `npm run start` to watch. |
| `composer lint:php` | PHP_CodeSniffer, WordPress coding standards (`phpcs.xml.dist`). `composer format:php` fixes. |
| `composer lint:phpstan` | PHPStan, level 9 (`phpstan.neon.dist`). |
| `composer compat:php` | PHP compatibility from 7.4. |
| `composer lint:phpmd` | PHPMD size and complexity rules, also checked by Codacy. |
| `npm run lint:js` and `npm run lint:css` | ESLint, with the `@wordpress/scripts` default config and its Prettier formatting, and Stylelint. |
| `npm run format:js` | Format the JavaScript with Prettier. |
| `npm run lint:md:docs` | Markdown lint. |
| `composer test` | PHPUnit, single site, with the built assets. `composer test:multisite` for multisite. |
| `composer zip` | Build, and zip the plugin files allowed by `.distignore`, as deployed to WordPress.org. |
| `npm run test:unit` | Vitest. `npm run test:unit:coverage` for the coverage. |
| `npm run wp-env start` and `npm run test:e2e` | Start the wp-env site, on port 8889 (requires Docker), and run the Playwright end-to-end tests, with the built assets. `npm run wp-env stop` to stop it. |

### End-to-end tests

* The tests run in the wp-env site, not in a development site: they change its settings.
* The mu-plugin in `tests/e2e/mu-plugins` mocks the translate.wordpress.org API, the plugins and themes update checks, and the WordPress translations list, and blocks the other WordPress.org requests: the tests don't depend on the network. Add the stats of new fixtures there.
* Set the settings with `setOptions()` from `tests/e2e/utils.js`, before each test.
* Set the translate.wordpress.org errors with `setApi()`: rate limited or unavailable attempts, and projects not found. `setOptions()` resets them.

### PHPUnit setup

* Install the WordPress tests library with `bin/install-wp-tests.sh <db-name> <db-user> <db-pass> <db-host> <wp-version>`, in a **dedicated test database**: the tests empty it.
* Set `WP_TESTS_DIR` to the tests library, and `WP_TESTS_PHPUNIT_POLYFILLS_PATH` to `vendor/yoast/phpunit-polyfills`.
* The tests mock the translate.WordPress.org API. The `wordpress-translate-api` group makes real requests: exclude it with `--exclude-group wordpress-translate-api`, as CI does except in one job.
* Don't depend on the bundled plugins or themes of each WordPress version: their headers change between versions. Use fixtures, like the test themes in `tests/phpunit/data/themes`.

## Conventions

* Follow the WordPress coding standards, and the code around: comment density, naming, docblocks.
* Docblocks with `@since` for the new and changed methods. New code uses the version of the next release, in the plugin header `Version` (`@since 2.2.0` after 2.1.x).
* PHPStan level 9 must pass: check the types instead of casting `mixed`.
* Escape the output, sanitize the input, check the capabilities and nonces.
* Don't print anything before the admin page output: on `plugins_loaded`, in REST and Ajax requests. Show the admin notices on `admin_notices`.
* New settings, or changes to the saved settings format, need a `DB_Update` migration and a new `TRANSLATION_STATS_SETTINGS_VERSION`.
* Transients use `TRANSLATION_STATS_TRANSIENTS_PLUGINS_PREFIX` or `TRANSLATION_STATS_TRANSIENTS_THEMES_PREFIX`, to be cleaned and deleted on uninstall.
* Keep the hooks, the REST API routes and the public methods compatible, or note the change in the changelog.
* New files that aren't part of the plugin go in `.distignore` and `.gitattributes` (`export-ignore`).

## Tests and pull requests

* New and changed code needs tests: the Codecov patch coverage target is 80%. The project coverage is informational.
* Run PHPUnit on the minimum PHP (7.4) and the latest PHP, single site and multisite, before pushing.
* Run the linters and the tests of the changed code. The deploy to WordPress.org builds the assets.
* In the pull request description, separate the test plan in **Locally** and **CI**, and tick CI only after it passes.
