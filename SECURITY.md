# Security

[Report a vulnerability privately](https://github.com/Imazeohq/imazeo-wordpress/security/advisories/new). Include the plugin, WordPress and PHP versions, the required user permissions, steps using synthetic data and the impact. Keep keys, real documents, form values and passwords out of reports, logs and screenshots.

## Project access

Administrators connect a single project per site and can manage remote originals, outputs, conversions and dynamic QR links. Users with media upload permission can approve jobs against the project's credits. Local inputs also require attachment edit access and visibility checks. Review these permissions before connecting a shared site.

Rotate an exposed key in the [customer portal](https://app.imazeo.com/) and reconnect affected sites. Keys saved through Settings and protected job inputs use separate encryption contexts derived from the site's `AUTH_KEY`. A host administrator with access to both WordPress configuration and stored data can access those values. Rotating `AUTH_KEY` can make saved credentials and queued private inputs unreadable.

## Document privacy

Selecting **Inspect selected PDF** transfers the chosen file immediately. An approved job can also send URLs, passwords, HTML and CSS, form changes and processing settings. Keep secrets out of URLs, generation hints and document metadata.

WordPress uploads may be public. Private results use expiring WordPress transients, which can reside in the database or an object cache. Restrict access to these stores, backups and logs. Private downloads are available to the requester and authorized administrators subject to source access checks. Download expiry does not remove originals or outputs retained by Imazeo. [Privacy notice](https://imazeo.com/legal/privacy/)
