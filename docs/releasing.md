# Publishing Imazeo

## First public release

Use the reviewed version **1.1.0** for Imazeo's first WordPress.org release.
Merge the reviewed `dev` changes into `main` and wait for the main-branch
checks to pass before making the release tag.

| Setting | Value |
| --- | --- |
| GitHub repository | `Imazeohq/imazeo-wordpress` |
| Workflow branch | `main` |
| Plugin slug and SVN username | `imazeo` |
| GitHub environment | `wordpress-org` |
| Environment secret | `SVN_PASSWORD` |
| Git tag | `v1.1.0` |
| Plugin version, stable tag and SVN tag | `1.1.0` |
| GitHub release title | `Imazeo 1.1.0` |
| Installable ZIP | `imazeo-1.1.0.zip` |

1. Sign into WordPress.org as `imazeo` and create an SVN-specific password.
   In GitHub, open **Settings → Environments**, create or open
   **wordpress-org**, and add an **environment secret** called `SVN_PASSWORD`
   with that password. Configure the environment's deployment branch rule for
   **Branch** `main`. [WordPress.org SVN password](https://profiles.wordpress.org/me/profile/edit/group/3/?screen=svn-password) ·
   [GitHub environments](https://github.com/Imazeohq/imazeo-wordpress/settings/environments)
2. From a clean checkout of the WordPress repository, confirm the version and
   publish the Git tag after reviewing the merged commit on `main`.

   ~~~sh
   git switch main
   git pull --ff-only origin main
   python scripts/release_version.py current
   git log -1 --oneline
   git tag -a v1.1.0 -m "Imazeo WordPress 1.1.0"
   git push origin refs/tags/v1.1.0
   ~~~

3. Wait for **WordPress plugin checks** on tag `v1.1.0`. The run tests the
   plugin, runs Plugin Check and provides the `imazeo-wordpress` artifact.
   Download and extract the artifact. Use its `imazeo-1.1.0.zip` to confirm
   activation on a disposable site. If creating a GitHub Release, select the
   existing tag `v1.1.0` and attach the checked ZIP and `SHA256SUMS`.
   [WordPress plugin checks](https://github.com/Imazeohq/imazeo-wordpress/actions/workflows/ci.yml)
4. Open **WordPress.org SVN → Run workflow**. Select branch `main`, enter
   `v1.1.0` in **Git release tag on main**, and leave **Commit the approved
   version to WordPress.org SVN** unchecked for the dry run. Review the log.
   Start a fresh run with the same branch and tag and check the commit box
   when ready to publish. The action stages the installable files in SVN
   `trunk/` and `tags/1.1.0/`. The icons in `.wordpress-org/` go to SVN
   `assets/`. [WordPress.org SVN workflow](https://github.com/Imazeohq/imazeo-wordpress/actions/workflows/wordpress-org.yml)
5. Verify `tags/1.1.0/` exists and that the WordPress.org listing offers
   version `1.1.0`. If WordPress.org sends a release confirmation email,
   confirm from the link in the email and check the listing again. Install
   Imazeo from **Plugins → Add New** on a test site to confirm directory
   installation. [SVN repository](https://plugins.svn.wordpress.org/imazeo/) ·
   [Plugin listing](https://wordpress.org/plugins/imazeo/) ·
   [Release confirmation](https://developer.wordpress.org/plugins/wordpress-org/release-confirmation-emails/)

## Choose a version for a later release

Version the WordPress plugin independently of the backend, SDKs, n8n and MCP.
Use three-number stable versions. After `1.1.0`, a patch fix is `1.1.1`, a
compatible feature release is `1.2.0`, and a breaking change is `2.0.0`. A
breaking change can include raising the minimum WordPress or PHP requirement.
Use the `v` prefix for Git tags. The plugin version and SVN tag use the
numeric version without that prefix.

Run the helper on the feature or release branch before merging. The first
command previews the patch version. The second synchronizes the plugin
header, readme stable tag, translation template and media picker script
version. Substitute `minor` or `major` if that matches the changes.

~~~sh
python scripts/release_version.py patch
python scripts/release_version.py patch --apply
~~~

Add the release notes under the new version in `CHANGELOG.md` and the
`readme.txt` changelog, then preview the tagged package. For a patch after
`1.1.0`, use `python scripts/package.py --tag v1.1.1`. Apply the same
tag, CI, dry run and release steps as the first release. Update `Tested up to`
after the integration matrix passes on a newer WordPress release series.
[Plugin readme handbook](https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/)

## Manual SVN release

Copy the staged `build/imazeo/` contents into `trunk/`
and the directory icons from `.wordpress-org/` into `assets/`. Add new files
to SVN, review the diff, run `svn copy trunk tags/X.Y.Z`, and commit with the
assigned account. [WordPress.org SVN guide](https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/) ·
[Directory assets](https://developer.wordpress.org/plugins/wordpress-org/plugin-assets/)
