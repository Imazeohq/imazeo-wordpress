# Imazeo for WordPress

[![WordPress.org release](https://img.shields.io/wordpress/plugin/v/imazeo)](https://wordpress.org/plugins/imazeo/)
[![PHP required by the directory release](https://img.shields.io/wordpress/plugin/required-php/imazeo)](https://wordpress.org/plugins/imazeo/)
[![WordPress plugin checks](https://github.com/Imazeohq/imazeo-wordpress/actions/workflows/ci.yml/badge.svg)](https://github.com/Imazeohq/imazeo-wordpress/actions/workflows/ci.yml)
[![License](https://img.shields.io/github/license/Imazeohq/imazeo-wordpress)](LICENSE)

Process images, PDFs and Office files from the WordPress Media Library. Capture web pages, create codes and manage project outputs without leaving the dashboard. The plugin preserves original attachments and shows the maximum credit cost before you approve a job.

[WordPress guide](https://imazeo.com/docs/wordpress/) · [Install from WordPress.org](https://wordpress.org/plugins/imazeo/) · [Get a project key](https://app.imazeo.com/) · [Read the API documentation](https://imazeo.com/docs/)

## Set up your site

1. Go to **Plugins → Add New**, search for **Imazeo**, and install and activate it. The directory listing describes the published plugin. The workflows below follow the source in this repository.
2. In **Settings → Imazeo**, enter a project API key, read the service disclosure and select **Connect project**. Administrators can also supply the key through `IMAZEO_API_KEY` in `wp-config.php`. Keep secrets out of themes, browser scripts and version control.
3. Open the Media Library in list view. Choose **Process with Imazeo** on an image, set the output format to WebP and select **Review processing credits**. Check the cost, source and destination, then select **Approve and queue**.
4. Open **Media → Imazeo Processing Queue**. Follow the new attachment link to use it in an Image block or review it as a featured image. Existing posts and galleries keep their original references until you change them.

Requires WordPress 6.5+, PHP 8.2+, outbound HTTPS and working WP-Cron. The plugin has no Composer or npm runtime dependencies. OpenSSL and a unique WordPress `AUTH_KEY` are needed to save a key through Settings and to queue passwords, HTML, CSS or PDF form values. Check **Site readiness** for encryption, queue scheduling and supported imports.

## Choose a workflow

Open **Media → Create with Imazeo** and search for a task. Availability and credit costs depend on the connected project.

| Goal | How to do it |
| --- | --- |
| Prepare product images | Select up to ten editable images. Adjust crop, size, background, format and quality. Each image runs as a separate job. |
| Make a PDF | Start with an image, DOCX, XLSX, PPTX, HTML or a public website. Choose paper, orientation and margins where offered. For Office files, expand **PDF output settings**. |
| Rearrange a document | Choose **Organize and rotate pages**, order the files and inspect each file's thumbnails. Select pages in output order. The layout `3:0,2/1:90` uses page three of the first file, then page one of the second rotated 90° clockwise. |
| Extract or split | Extract pages into one PDF, split into individual PDFs, or use ranges such as `1-3,5` for separate parts. Choose text extraction for a text file or OCR for a searchable PDF. |
| Edit a PDF | Inspect metadata or editable form fields, draw a crop or redaction area, add a text or image watermark, or number pages. Check the resulting file before sharing it. Cropping changes the visible area. Use redaction to remove sensitive content. |
| Publish a preview | Render a PDF page, Word page, worksheet or slide to an image. Use a WordPress File block for an imported PDF. |
| Capture a page | Supply a public URL or HTML and CSS. Choose a supported capture mode, size and format for the image. |
| Create a code | Generate a QR code or barcode. Administrators can manage dynamic QR destinations and view available scan analytics in **Media → Imazeo Project Library**. |

Use **Use as featured image** on a generated raster attachment to compare it with a post, page or product's current image. Restore the previous selection from **Media → Imazeo Featured Image** while both attachments remain available.

## File access and costs

- Users with `upload_files` can approve jobs that spend project credits. Local files must be editable, accessible in the uploads directory and eligible under the parent post's visibility rules. Administrators manage the shared project and its remote files.
- **Inspect selected PDF** sends the selected file to Imazeo immediately. Processing the edit requires separate review. Quotes send the processing kind, unit count and remote-source flag where applicable.
- A Media Library import can be publicly accessible. Choose a private download to keep the result out of uploads. SVGs, extracted text, unlocked PDFs, PDF preview bundles and sets of over ten files are private downloads. Download promptly. WordPress can evict cached files before their one-hour expiry.
- Imazeo can retain project originals and outputs independently of WordPress. Review the [service disclosure](readme.txt), [terms](https://imazeo.com/legal/terms/) and [privacy notice](https://imazeo.com/legal/privacy/).

## Troubleshooting

| Symptom | What to check |
| --- | --- |
| Connection fails | Verify the active key source and outbound HTTPS to `api.imazeo.com`. Reconnect after changing credentials. |
| Queue stays idle | Check the next scheduled run in Settings and cron or loopback errors under **Tools → Site Health**. Low-traffic sites may need a host-managed cron trigger. |
| File is rejected | Check the local file and its permissions. Source files total at most 5 MiB per request. Raster inputs are limited to 16 megapixels. For a watermark, include both files in the size calculation. |
| Response exceeds 16 MiB | Reduce the number of pages, capture scale or output dimensions. Multi-file responses include encoding overhead. |
| Job needs attention | Check the project operation or conversion before approving another request. Use Project Library to retrieve a retained result when available. |

[API coverage](docs/api-coverage.md) · [Architecture](docs/architecture.md) · [Contributing](CONTRIBUTING.md) · [Security](SECURITY.md) · [Releases](docs/releasing.md) · [Changelog](CHANGELOG.md)
