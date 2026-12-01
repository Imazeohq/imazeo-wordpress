# Publishing Imazeo

WordPress.org assigned Imazeo the slug `imazeo`. The text domain and contributor
use the same identifier. The listing becomes available after the first SVN
release. Update `Tested up to` when the integration matrix passes on a newer
WordPress release series. [Plugin listing](https://wordpress.org/plugins/imazeo/) ·
[SVN repository](https://plugins.svn.wordpress.org/imazeo/) ·
[Plugin readme handbook](https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/)

1. Keep the version in `imazeo.php`, `readme.txt`, the changelog and the translation template aligned.
2. Run CI and download its installable ZIP. Confirm that it extracts into `imazeo/`, then install it on a disposable site and complete the Media Library workflow with mocks. Check that Plugin Check passes with the final listing metadata before publishing.
3. After maintainer approval, make the Git tag `vX.Y.Z` on the reviewed commit and use that exact ZIP as the GitHub release asset.
4. Open **Actions → WordPress.org SVN → Run workflow** on `main`. Enter the Git release tag and leave **Commit the approved version to WordPress.org SVN** clear for the dry run. Review the staged changes before rerunning for the same tag with the commit checkbox selected.
5. Verify that the SVN tag matches the stable tag in `readme.txt` and that the listing offers that version.

Create an SVN password in the WordPress.org profile for `imazeo` and store it as
`SVN_PASSWORD` in GitHub's `wordpress-org` environment. Use that environment for
the `main` workflow and its authorized release reviewers. The workflow verifies
that the tag is on `main` and matches the plugin version, then stages the same
files included in the ZIP. It publishes Git tag `vX.Y.Z` as SVN tag `X.Y.Z`.
The files in `.wordpress-org` go to SVN's top-level `assets` directory.

For a manual SVN release, copy the staged `build/imazeo/` contents into `trunk/`
and the directory icons from `.wordpress-org/` into `assets/`. Add new files
to SVN, review the diff, run `svn copy trunk tags/X.Y.Z`, and commit with the
assigned account. [WordPress.org SVN guide](https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/) ·
[Directory assets](https://developer.wordpress.org/plugins/wordpress-org/plugin-assets/)
