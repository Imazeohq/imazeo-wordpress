# Publishing Imazeo

The [WordPress.org listing](https://wordpress.org/plugins/imazeo/) and the GitHub repository use separate release workflows. Publish the exact Git tag that passed the checks. Use a new three-part version for each changed build.

## Prepare a version

1. Choose **patch** for fixes, **minor** for compatible features or **major** for breaking changes. Preview the version with confirmation unchecked in [Create WordPress release](https://github.com/Imazeohq/imazeo-wordpress/actions/workflows/release.yml) on `main`. The `current` option uses the version already in the files.
2. Review the preview. For automatic bumps, the script promotes the `## Unreleased` bullets in [CHANGELOG.md](../CHANGELOG.md) to the selected version and copies them into the [plugin readme](../readme.txt). Existing versioned entries take priority. Without written notes, the script summarizes changed components since the previous tag. Fetch tags before running locally. Use **current** only when both files already contain the selected version. Review the minimum WordPress and PHP versions and only raise **Tested up to** after testing the corresponding WordPress series.
3. Check the [contributor tests](../CONTRIBUTING.md), service disclosures and translation template. Capture each changed screen in a real WordPress installation with synthetic data. Match the numbered captions to `.wordpress-org/screenshot-N.png`. Keep keys, project IDs and personal data out of screenshots.
4. Merge the reviewed changes to `main`. For repositories requiring version changes by pull request, run `python scripts/release_version.py minor` to preview a feature version and repeat with `--apply` on the branch before merging. Select **current** for that prepared version.

## Create the GitHub release

Run the release workflow on `main` with the reviewed selection and confirmation enabled. An automatic bump requires write access to `main`. The helper synchronizes the plugin header, stable tag, translation template and both admin asset versions. The checks cover PHP, the WordPress integration matrix and Plugin Check.

Confirm that the annotated Git tag uses the `v` prefix, the ZIP matches `SHA256SUMS` and the release notes describe the build. The installable archive contains the plugin under `imazeo/`. Directory assets ship separately.

## Publish to WordPress.org

The [WordPress.org SVN workflow](https://github.com/Imazeohq/imazeo-wordpress/actions/workflows/wordpress-org.yml) uses the `wordpress-org` GitHub environment and its `SVN_PASSWORD` secret. Use an SVN-specific credential for the authorized plugin committer.

1. On `main`, enter the approved Git tag and leave publishing disabled. Review the dry run, including the plugin files and directory assets.
2. Run again with the same tag and publishing enabled. The numeric SVN tag must match the stable tag.
3. Complete any [release confirmation](https://developer.wordpress.org/plugins/wordpress-org/release-confirmation-emails/) requested by WordPress.org. Verify the directory version, download, screenshots and update path on an isolated site.

[WordPress plugin readme](https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/) · [Directory assets](https://developer.wordpress.org/plugins/wordpress-org/plugin-assets/)
