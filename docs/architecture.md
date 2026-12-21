# WordPress architecture

## Connection and authorization

A site administrator verifies a project API key, approves external service use, and connects one project per site. The connection uses a configuration-supplied key or a value sealed with OpenSSL using the WordPress authentication key. Changing the key or connected project changes the connection generation and fences existing work. The transport uses the WordPress HTTP API at the fixed Imazeo HTTPS origin, with certificate verification, response and time limits, and redirects disabled.

The Media Library and processing queue require the upload capability, with separate attachment-edit and parent visibility checks for local input. Remote project management requires the site administration capability. Nonces and explicit confirmation guard changes and imports. The project's own API permissions and entitlements apply to every call. Customer-session management stays in the customer portal.

## Editor and inspection

The admin screens share permission-aware navigation and load assets on plugin screens. Create groups tools by task. The operation catalog supplies allowed fields and constraints. Server validation checks dependent options, source count, ranges, layout, watermark and form changes before requesting a quote.

The inspection button submits one editable PDF through authenticated WordPress AJAX with a nonce. A fixed mapping selects the source operation. The browser receives metadata, field descriptions, page images or thumbnails. Opening the editor and selecting media do not initiate inspection.

## Processing

Each paid request starts with a quote. The review stores the selected attachment hashes, user, parameters, project generation and ceiling. Approval consumes the review once. A database compare-and-swap protects queue updates and allows one worker lease per site. The worker repeats the permissions and file checks, obtains a fresh quote, and submits only if the price stays within the approved ceiling. Async conversions retain their job ID for status polling. After an uncertain submission, the worker looks up the original idempotency key and retrieves a retained result where available. Paid submissions and uncertain uploads are never retried automatically.

The Media Library workflow transfers up to 5 MiB of verified local bytes per request and accepts up to ten attachments. Bulk images are queued individually. PDF merge and organization preserve multipart order. Upload length includes the separate watermark image. The worker verifies its hash and access again. PDF render supports up to ten pages and reserves the maximum ten units for the capped all-pages option. The API may impose additional plan or operation limits. Responses are capped at 16 MiB, including multi-page JSON. The plugin never fetches the user's public source URL from the WordPress host.

## Protected inputs and results

Passwords, HTML, CSS and form changes are sealed separately from the credential with a site-specific encryption context. The queue discards submitted parameters when processing starts or the job ends. Recovery uses the job identifier and output format. Reviews are single-use and expire with their quotes. The site queue admits up to 25 active jobs and prunes terminal history to 75 jobs and 30 days during writes.

The worker decodes split parts, rendered pages and embedded images in API order. For private downloads it stores the bytes in a transient for up to an hour. The queue lists file types and expiry without loading file contents. A nonce-protected POST checks the viewer's permissions before serving a file. The project has its own retention rules.

## Media

WordPress verifies the permitted MIME type before importing raster and PDF results. Imported media gets a new attachment with native metadata and image sizes where the site's tools support the format. A per-job import marker allows a recovered result to reuse an existing attachment. SVG results are downloaded privately and excluded from the uploads directory. The featured-image workflow compares the selected item's current reference with the reviewed one and retains the previous reference for explicit restoration. It preserves the source and generated media. Inline content and product galleries use the native media pickers.

The `imazeo_media_imported` action receives the new attachment ID, source attachment ID (zero for a source outside the Media Library), and MIME type. The existing `imazeo_webp_imported` action retains its original two arguments for WebP results. Deactivation clears scheduled jobs. Uninstall removes settings, queue data and plugin-owned markers while preserving attachments and their current references.

The [API coverage matrix](api-coverage.md) describes the bundled contract and integration boundaries.
