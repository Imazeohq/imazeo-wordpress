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
2. Open **Create WordPress release → Run workflow** on branch `main`. Select
   **current** and leave confirmation unchecked. The run summary should show
   plugin version `1.1.0`, Git tag `v1.1.0`, and SVN tag `1.1.0`.
   [Create WordPress release](https://github.com/Imazeohq/imazeo-wordpress/actions/workflows/release.yml)
3. Start another run with **current** and confirmation checked. The workflow
   runs unit tests, the WordPress integration matrix and Plugin Check. After
   the checks pass, it creates Git tag `v1.1.0` and GitHub Release
   **Imazeo 1.1.0** with `imazeo-1.1.0.zip` and `SHA256SUMS`. Use the ZIP
   to confirm activation on a disposable site. The run summary links to the
   GitHub Release. If the tag push succeeded and the GitHub Release job
   failed, use **Re-run failed jobs** from the same run.
   [GitHub releases](https://github.com/Imazeohq/imazeo-wordpress/releases)
4. Open **WordPress.org SVN → Run workflow**. Select branch `main`, enter
   `v1.1.0` in **Git release tag on main**, and leave **Commit the approved
   version to WordPress.org SVN** unchecked for the dry run. Review the log.
   Start a fresh run with the same branch and tag and check the commit box
   when ready to publish. The action stages the installable files in SVN
   `trunk/` and `tags/1.1.0/`. The banners, icons, and screenshots in
   `.wordpress-org/` go to SVN `assets/`. [WordPress.org SVN workflow](https://github.com/Imazeohq/imazeo-wordpress/actions/workflows/wordpress-org.yml)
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

Choose **patch**, **minor** or **major** in **Create WordPress release** with
confirmation unchecked to preview the version. Add release notes for that
version to `CHANGELOG.md` and the `readme.txt` changelog and merge them into
`main`. Run the same option with confirmation checked. The workflow updates
the plugin header, readme stable tag, translation template and media picker
script version. After the checks pass, it commits the version on `main`,
creates the annotated tag, and attaches the checked ZIP to the GitHub Release.
GitHub branch rules must allow the release workflow to write the bump commit to
`main`. For branches that require version changes through PRs, prepare the
version on the feature branch and select **current** after merging.

To prepare a patch version locally, preview and then apply it with the same
helper the workflow uses.

~~~sh
python scripts/release_version.py patch
python scripts/release_version.py patch --apply
~~~

Add the release notes under the selected version in both changelogs. For a
patch after `1.1.0`, check the ZIP with `python scripts/package.py --tag v1.1.1`.
Run **WordPress.org SVN** with the new Git tag when ready to publish. Update
`Tested up to` after the integration matrix passes on a newer WordPress
release series.
[Plugin readme handbook](https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/)

## Directory assets

Keep the numbered captions in `readme.txt` aligned with the `screenshot-N.png`
files in `.wordpress-org/`. Check the banners and screenshot captions on the
live listing after release. The directory assets ship through SVN `assets/`.

## Manual SVN release

Copy the staged `build/imazeo/` contents into `trunk/`
and the directory assets from `.wordpress-org/` into `assets/`. Add new files
to SVN, review the diff, run `svn copy trunk tags/X.Y.Z`, and commit with the
assigned account. [WordPress.org SVN guide](https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/) ·
[Directory assets](https://developer.wordpress.org/plugins/wordpress-org/plugin-assets/)
