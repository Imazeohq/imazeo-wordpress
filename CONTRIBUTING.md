# Contributing

Use PHP 8.2 or later with OpenSSL for the offline checks. Node checks the admin script and Python 3.10 or later builds the ZIP. The installed plugin runs without Composer or npm packages.

~~~sh
php tests/unit.php
php tests/screens.php
node --check assets/media-picker.js
python scripts/package.py
~~~

The PHP fixtures intercept HTTP. They check the operation catalog, input validation, multipart requests, credit ceilings, queue recovery, private results and Create screens under two permission levels. Use synthetic keys and documents. Never submit a paid job from an automated test.

## Changing the API integration

Save a reviewed copy of the [developer OpenAPI contract](https://imazeo.com/openapi/imazeo-developer.json) as `contract.json` outside the files you commit. Compare it with the bundled catalog.

~~~sh
python scripts/sync-contract.py contract.json --check
~~~

Omit `--check` to regenerate the catalog. Review the diff and update [API coverage](docs/api-coverage.md). Map new operations to Create, a source inspector, Settings or an administrator command. Verify the quote kind, units, request encoding and actual result shape. Add tests for failed and successful responses. Keep [readme.txt](readme.txt), service disclosures and `languages/imazeo.pot` aligned with the UI.

## WordPress checks

CI runs PHP compatibility and coding checks, packages the plugin, exercises disposable WordPress sites and runs Plugin Check. The integration test changes site data and tests uninstall. Use a fresh test site with the built ZIP activated, then run `wp eval-file tests/wordpress.php` with WP-CLI configured for that site.

For changes to the editor, check keyboard navigation, narrow screens, source changes, private downloads and the credit confirmation screen. Verify that opening a form sends no files. Check [release preparation](docs/releasing.md) before changing version fields.
