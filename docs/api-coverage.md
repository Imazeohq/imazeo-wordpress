# API coverage

The plugin uses Imazeo API v1 project keys. This matrix describes the [bundled route catalog](../includes/operations.json). The [developer contract](https://imazeo.com/openapi/imazeo-developer.json) defines the API request and response schemas. Paths are relative to `/v1`. Project and resource IDs are UUIDs.

The offline tests check that every route maps to a workflow and every credit quote kind has a Create tool. Access still depends on project permissions, plan and available processing engines.

## Settings

| WordPress action | Method and path | Operation |
| --- | --- | --- |
| Verify the project key | `GET /api-key/context` | `ApiKeyContextController_context` |

## Create with Imazeo

| WordPress action | Method and path | Operation |
| --- | --- | --- |
| Transform images | `POST /projects/{projectId}/transforms` | `TransformsController_create` |
| Inspect a PDF | `POST /projects/{projectId}/tools/pdf/info` | `PdfController_pdfInfo` |
| Render PDF pages | `POST /projects/{projectId}/tools/pdf/render` | `PdfController_pdfRender` |
| Merge PDFs | `POST /projects/{projectId}/tools/pdf/merge` | `PdfController_pdfMerge` |
| Extract PDF pages | `POST /projects/{projectId}/tools/pdf/extract` | `PdfController_pdfExtract` |
| Edit PDF metadata | `POST /projects/{projectId}/tools/pdf/metadata` | `PdfController_pdfMetadata` |
| Fill PDF forms | `POST /projects/{projectId}/tools/pdf/form-fields` | `PdfController_pdfFormFields` |
| Extract text | `POST /projects/{projectId}/tools/pdf/text` | `PdfController_pdfText` |
| Extract embedded images | `POST /projects/{projectId}/tools/pdf/images` | `PdfController_pdfImages` |
| Recognize text (OCR) | `POST /projects/{projectId}/tools/pdf/ocr` | `PdfController_pdfOcr` |
| Convert to PDF/A | `POST /projects/{projectId}/tools/pdf/pdfa` | `PdfController_pdfArchive` |
| Organize and rotate pages | `POST /projects/{projectId}/tools/pdf/organize` | `PdfController_pdfOrganize` |
| Compress a PDF | `POST /projects/{projectId}/tools/pdf/compress` | `PdfController_pdfCompress` |
| Flatten forms and annotations | `POST /projects/{projectId}/tools/pdf/flatten` | `PdfController_pdfFlatten` |
| Repair a PDF | `POST /projects/{projectId}/tools/pdf/repair` | `PdfController_pdfRepair` |
| Add a watermark | `POST /projects/{projectId}/tools/pdf/watermark` | `PdfController_pdfWatermark` |
| Add page numbers | `POST /projects/{projectId}/tools/pdf/page-numbers` | `PdfController_pdfPageNumbers` |
| Split a PDF | `POST /projects/{projectId}/tools/pdf/split` | `PdfController_pdfSplit` |
| Protect with a password | `POST /projects/{projectId}/tools/pdf/protect` | `PdfController_pdfProtect` |
| Unlock a PDF | `POST /projects/{projectId}/tools/pdf/unlock` | `PdfController_pdfUnlock` |
| Redact content | `POST /projects/{projectId}/tools/pdf/redact` | `PdfController_pdfRedact` |
| Crop pages | `POST /projects/{projectId}/tools/pdf/crop` | `PdfController_pdfCrop` |
| Resize pages | `POST /projects/{projectId}/tools/pdf/resize` | `PdfController_pdfResize` |
| Word to PDF | `POST /projects/{projectId}/tools/pdf/docx-to-pdf` | `WebConversionController_docxToPdf` |
| Excel to PDF | `POST /projects/{projectId}/tools/pdf/xlsx-to-pdf` | `WebConversionController_xlsxToPdf` |
| PowerPoint to PDF | `POST /projects/{projectId}/tools/pdf/pptx-to-pdf` | `WebConversionController_pptxToPdf` |
| HTML to PDF | `POST /projects/{projectId}/tools/pdf/html-to-pdf` | `PdfController_htmlToPdf` |
| Website to PDF | `POST /projects/{projectId}/tools/pdf/website-to-pdf` | `PdfController_websiteToPdf` |
| Image to PDF | `POST /projects/{projectId}/transforms/pdf` | `TransformsController_createPdf` |
| HTML to image | `POST /projects/{projectId}/tools/html/capture` | `WebConversionController_htmlToImage` |
| Render a Word document | `POST /projects/{projectId}/conversions/docx` | `ConversionsController_create` |
| Render an Excel sheet | `POST /projects/{projectId}/conversions/xlsx` | `ConversionsController_xlsx` |
| Render a PowerPoint slide | `POST /projects/{projectId}/conversions/pptx` | `ConversionsController_pptx` |
| Capture a website | `POST /projects/{projectId}/conversions/website` | `ConversionsController_website` |
| Generate a QR code | `POST /projects/{projectId}/tools/qr` | `CodesController_qr` |
| Generate a barcode | `POST /projects/{projectId}/tools/barcode` | `CodesController_barcode` |

## PDF source inspection

| WordPress action | Method and path | Operation |
| --- | --- | --- |
| Inspect selected PDF in metadata | `POST /projects/{projectId}/tools/pdf/metadata/source` | `PdfController_pdfMetadataSource` |
| Inspect selected PDF in form fields | `POST /projects/{projectId}/tools/pdf/form-fields/source` | `PdfController_pdfFormFieldsSource` |
| Inspect selected PDF in organize pages | `POST /projects/{projectId}/tools/pdf/organize/thumbnails` | `PdfController_pdfThumbnails` |
| Inspect selected PDF in crop | `POST /projects/{projectId}/tools/pdf/crop/source` | `PdfController_pdfCropSource` |
| Inspect selected PDF in redaction | `POST /projects/{projectId}/tools/pdf/redact/source` | `PdfController_pdfRedactSource` |

## Project Library

| WordPress action | Method and path | Operation |
| --- | --- | --- |
| Browse all project outputs | `GET /projects/{projectId}/outputs` | `OutputsController_list` |
| View output totals | `GET /projects/{projectId}/outputs/summary` | `OutputsController_summary` |
| Find uploaded originals | `GET /projects/{projectId}/images` | `ImagesController_list` |
| Upload an original to the Imazeo project | `POST /projects/{projectId}/images` | `ImagesController_upload` |
| View original details | `GET /projects/{projectId}/images/{id}` | `ImagesController_get` |
| Download or import the original | `GET /projects/{projectId}/images/{id}/content` | `ImagesController_content` |
| Delete the project original | `DELETE /projects/{projectId}/images/{id}` | `ImagesController_remove` |
| Browse image transformations | `GET /projects/{projectId}/transforms` | `TransformsController_list` |
| View transformation details | `GET /projects/{projectId}/transforms/{id}` | `TransformsController_get` |
| Download or import the transformation | `GET /projects/{projectId}/transforms/{id}/content` | `TransformsController_content` |
| Delete the project transformation | `DELETE /projects/{projectId}/transforms/{id}` | `TransformsController_remove` |
| Find saved outputs | `GET /projects/{projectId}/tools/artifacts` | `ToolArtifactsController_list` |
| Save an attachment in the Imazeo project | `POST /projects/{projectId}/tools/artifacts` | `ToolArtifactsController_save` |
| View saved output details | `GET /projects/{projectId}/tools/artifacts/{id}` | `ToolArtifactsController_get` |
| Download or import the saved output | `GET /projects/{projectId}/tools/artifacts/{id}/content` | `ToolArtifactsController_content` |
| Delete the saved project output | `DELETE /projects/{projectId}/tools/artifacts/{id}` | `ToolArtifactsController_remove` |
| View available conversion engines | `GET /projects/{projectId}/conversions/capabilities` | `ConversionsController_capabilities` |
| Browse conversion jobs | `GET /projects/{projectId}/conversions` | `ConversionsController_list` |
| Find a conversion by request key | `GET /projects/{projectId}/conversions/lookup` | `ConversionsController_lookup` |
| View conversion status | `GET /projects/{projectId}/conversions/{id}` | `ConversionsController_get` |
| Save the conversion in the Imazeo project | `POST /projects/{projectId}/conversions/{id}/save` | `ConversionsController_save` |
| Cancel the conversion | `POST /projects/{projectId}/conversions/{id}/cancel` | `ConversionsController_cancel` |
| Download or import the conversion | `GET /projects/{projectId}/conversions/{id}/download` | `ConversionsController_download` |
| Request a processing quote | `POST /projects/{projectId}/credits/quote` | `ProcessingController_quote` |
| Find a processing operation by request key | `POST /projects/{projectId}/operations/lookup` | `ProcessingController_lookup` |
| View processing status by operation ID | `GET /projects/{projectId}/operations/{id}` | `ProcessingController_status` |
| Retrieve the retained result | `GET /projects/{projectId}/operations/{id}/result` | `ProcessingController_result` |
| View dynamic QR availability | `GET /projects/{projectId}/dynamic-codes/capabilities` | `DynamicCodesController_capabilities` |
| Find dynamic QR links | `GET /projects/{projectId}/dynamic-codes` | `DynamicCodesController_list` |
| Create a dynamic QR link | `POST /projects/{projectId}/dynamic-codes` | `DynamicCodesController_create` |
| View dynamic QR details | `GET /projects/{projectId}/dynamic-codes/{id}` | `DynamicCodesController_detail` |
| Edit the dynamic QR link | `PATCH /projects/{projectId}/dynamic-codes/{id}` | `DynamicCodesController_edit` |
| View scan analytics | `GET /projects/{projectId}/dynamic-codes/{id}/analytics` | `DynamicCodesController_analytics` |
| Download scan analytics CSV | `GET /projects/{projectId}/dynamic-codes/{id}/analytics/export` | `DynamicCodesController_csv` |

## Request options

| Workflow | Supported controls |
| --- | --- |
| Image transformation | An editable local image, a public HTTP(S) URL, or a project original chosen by an administrator. Dimensions, fit and focal position, pixel crop, format and quality, rotation and mirroring, optimization, grayscale, negate, blur, sharpen, brightness, saturation, hue, trim threshold, padding and background. Ephemeral, cache and persistent modes with an optional output byte ceiling. Trim threshold 10 corresponds to the API's boolean shorthand. |
| PDF selection | Render page one by default, choose pages or a range, or render up to ten pages with the all-pages control. Extraction requires explicit pages or a range. Split by page or inclusive ranges. Organize accepts up to 100 output entries and ten source slots. |
| PDF editing | Use the inspector to read metadata or editable form fields, select page thumbnails or draw rectangles. Coordinates run from 0 to 1000 from the displayed page's top left. Redaction accepts up to 50 rectangles. Watermarks use text or a separate JPEG, PNG or WebP file. |
| PDF output | Convert images, HTML, websites and Office files to PDF. Office layout settings travel in one JSON multipart field. PDF previews return the PDF and an optional page image. Passwords travel in the request body. |
| Office and website | DOCX, XLSX and PPTX conversion routes with documented engine, page, sheet or image settings as applicable. Website capture supports viewport, full-page, element and clip modes with the documented dimensions, page settings and wait controls. Capability and job queries are available to administrators. |
| QR and barcode | Documented content, formats, sizing, colors, margin, error correction and design controls as applicable. Dynamic QR supports destination, name, status, analytics, optimistic revision checks and saved QR styling. Analytics supports date window and device, browser, country and bot filters plus CSV export. |
| Project outputs and jobs | Catalogued status, type and search filters and pagination, processing quote kind/units/remote flag, idempotency-key lookup, artifact inputs and conditional transformation download with `If-None-Match`. Project API policies control eligibility, replay, and retention. |

## Integration boundaries

- Customer-session account, billing, usage event, project administration and API-key management belong in the customer portal. WordPress uses an individual project's API key and supports project context, output totals and quotes within that credential's scope.
- Dynamic QR analytics show aggregate results, with the project-authorized CSV available to administrators. The WordPress screen leaves recent event details in the service to limit tracking data displayed in wp-admin. Dynamic QR redirect addresses are public by design.
- Imported files require a supported native WordPress MIME type. SVG and other project outputs that cannot be imported can be downloaded privately. The local transfer limit is 5 MiB, the response limit is 16 MiB, and file sources must be local and editable. Offloaded-only files require a local copy before processing.
- Paid processing starts with an explicit per-operation approval. WordPress uses its standard Image and File blocks and media pickers. Replacement and restoration are scoped to a single featured-image reference after an explicit review.
