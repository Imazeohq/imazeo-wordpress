=== Imazeo ===
Contributors: imazeo
Tags: image optimization, webp, pdf, qr code, media library
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 1.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Resize and convert images, process PDFs and Office documents, capture websites, and create QR codes and barcodes in WordPress.

== Description ==

Connect an Imazeo project to WordPress to process media from your dashboard. Start with an attachment in the Media Library or choose a tool under **Media → Create with Imazeo**. Review the maximum credit cost before approving a job, then track its progress in the processing queue.

* **Images.** Resize, crop, optimize, and convert one image or a batch. Import JPEG, PNG, WebP, AVIF or GIF results when the site's image editor supports the format.
* **PDF pages.** Merge, split, crop, resize, reorder, rotate and number pages. Render pages as images or extract text and embedded images.
* **PDF editing.** Inspect and update metadata and form fields, add watermarks, redact areas, protect or unlock documents, and run OCR. Compress, flatten, repair or convert a document to PDF/A.
* **Document conversion.** Create PDFs from images, HTML, websites, DOCX, XLSX and PPTX. Render a Word page, worksheet, slide or HTML as an image.
* **Website screenshots.** Capture a public web page and use the result as a WordPress attachment.
* **QR codes and barcodes.** Create code images for pages, products, or print. Manage dynamic QR destinations and view scan analytics when enabled for your project.
* **Results and featured images.** Import supported results into the Media Library or download available files privately. Use the Image and File blocks to insert imported images and PDFs. Preview and replace a featured image on a post, page, or product, with the option to restore the previous image.

The plugin is free and open source. Processing runs on the Imazeo service, subject to your project's plan, credits, and storage limits. A project API key is required. [WordPress guide](https://imazeo.com/docs/wordpress/) · [API documentation](https://imazeo.com/docs/)

== Installation ==

1. In **Plugins → Add New**, search for **Imazeo**, install the plugin, and activate it.
2. Get a project API key from the Imazeo customer portal. In **Settings → Imazeo**, enter the key, review the authorization, and select **Connect project**. [Imazeo customer portal](https://app.imazeo.com/)
3. Choose **Process with Imazeo** from the Media Library list, or open **Media → Create with Imazeo** to select a workflow.
4. Review the maximum credit cost and approve the request. Open **Media → Imazeo Processing Queue** to track the job and open its result.
5. Administrators can open **Media → Imazeo Project Library** to manage outputs, conversions, and dynamic QR links.

Local source files must be available in the WordPress uploads directory. A transfer can contain up to 5 MiB of source files, and a selection can contain up to 10 attachments. Image processing and imports depend on allowed MIME types and support from GD or Imagick. Background jobs use WP-Cron.

== Frequently Asked Questions ==

= Why can't WordPress connect my project? =

Confirm that the project API key is active and that your WordPress server can reach `api.imazeo.com` over HTTPS. If WordPress Playground blocks the request, connect from a hosted or local WordPress installation with outbound HTTPS access.

= What happens to my source attachments? =

Results imported into WordPress get their own attachment IDs and URLs. The featured image workflow changes only the selected item's featured reference and can restore it while both attachments are available. Use the WordPress editor for existing content blocks or galleries.

= How do I embed a QR code or document preview? =

Choose an image output for the QR code or rendered page, then select it in a WordPress Image block. Use a File block to link an imported PDF. SVG results are available as time-limited private downloads.

= Can I keep a result out of the Media Library? =

Choose private download before reviewing credits. Text extractions, unlocked PDFs, SVGs, PDF preview bundles and sets over ten files use private downloads automatically. Download from the queue within one hour. The site cache can evict a result earlier. This choice applies to the WordPress copy. Project storage is managed separately.

= How do I check my site's configuration? =

In Settings, review Site readiness for key storage, encryption, scheduled work and import formats. A host can supply the project key through `IMAZEO_API_KEY` in `wp-config.php`. Saving a key through Settings or queuing passwords, form changes, HTML or CSS requires OpenSSL and a unique WordPress `AUTH_KEY`. Responses are limited to 16 MiB.

= Why is my job queued or marked as needing attention? =

WordPress schedules work through WP-Cron. Check **Tools → Site Health** if a job stays queued. For an interrupted request, check the processing queue and Imazeo Project Library before approving another attempt. The plugin looks for a retained result when the project supports recovery.

= What does disconnecting or removing Imazeo do? =

Disconnecting stops new work through this connection. Removing the plugin clears its settings, queue, and restoration pointers. Media already imported into WordPress remain ordinary attachments. Use the Imazeo Project Library or customer portal to manage remote files and dynamic QR links.

== External services ==

Imazeo sends the project API key to api.imazeo.com when verifying a connection or making a project request. Quotes send the operation, unit count and whether a remote source is used. Choosing **Inspect selected PDF** sends the selected file immediately to retrieve metadata, form fields, thumbnails or a page image. Approved jobs can send attachments, public URLs, HTML and CSS, form values, PDF passwords, QR or barcode text and processing options. Project Library requests can transfer selected files, project identifiers, generation hints and dynamic QR settings. Remote originals and saved outputs can remain in the project. Dynamic QR redirects are served by Imazeo and may collect scan analytics when enabled. Importing an output places it in the WordPress uploads directory, where the site's existing access rules apply.

[Service terms](https://imazeo.com/legal/terms/) · [Privacy notice](https://imazeo.com/legal/privacy/)

== Screenshots ==

1. Select **Process with Imazeo** on an attachment in the Media Library list.
2. Choose the content, format, and size for a QR code in **Create with Imazeo**.
3. Review the requested output and maximum credit cost before approving an image transformation.
4. Track a completed image transformation and open the imported attachment from the processing queue.
5. Browse saved images, QR codes, and document outputs in the Imazeo Project Library.
6. Connect an Imazeo project from WordPress settings with a project API key.

== Changelog ==

= 1.3.1 =
* Updated components: admin interface, Media Library integration, Project Library.

= 1.3.0 =
* Create PDFs from images, HTML and websites, and organize pages from multiple PDFs.
* Inspect PDF pages, edit form fields and metadata, apply redactions and watermarks, and run OCR.
* Download sensitive results such as unlocked PDFs and extracted text privately from the queue.

= 1.2.0 =
* Added a browser for saved project outputs in the Imazeo Project Library, with options to download and import supported files.
* Updated Word document (DOCX) preview processing.
* Added connection guidance when WordPress Playground blocks a request to Imazeo.
* Refreshed the WordPress.org listing with setup guidance, screenshots, and banners.

= 1.1.0 =
* Expanded Imazeo to image transformations, PDF and Office workflows, website screenshots, and static and dynamic codes.
* Added a project library, approval-based processing queue, Media Library selection, and featured-image replacement and restoration.
* Set the WordPress and PHP minimums to 6.5 and 8.2.

= 1.0.0 =
* Added credit-reviewed WebP copies from eligible Media Library images.
