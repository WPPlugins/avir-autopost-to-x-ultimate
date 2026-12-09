=== AVIR Auto Post to X Ultimate ===
Contributors: avirmedia
Tags: twitter, post to x, twitter sharing, social media publishing, social sharing
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.6
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Share WordPress posts to X (Twitter) for free without API keys, or publish via the X API with your own developer app.

== Description ==

Share WordPress posts and pages on X (formerly Twitter) without leaving your article editor to prepare the text. AVIR Auto Post to X Ultimate generates editable text from your article title, excerpt and URL. Add hashtags, preview the post, copy the text or save a draft.

Choose free manual sharing or direct API publishing. Both modes require you to initiate publishing from the editor. The plugin does not schedule posts or publish automatically when you publish a WordPress article.

= Free manual sharing without API credentials =

* Share articles on X without an X developer account, API keys or API credits. An ordinary X account is sufficient for standard-length posts.
* Open the X composer with your prepared text and hashtags. Review and publish there yourself.
* Open your WordPress featured image, save it and attach it in X if desired. X may also generate its own article link preview.
* Return to WordPress and confirm publication to update the local status and count. Opening the composer alone does not mark a post as published.

= Direct publishing through the X API =

Publish directly from the WordPress editor using your own compatible developer app, including optional featured image uploads. Use OAuth 2.0 with a new or existing developer app, or legacy OAuth 1.0a with an eligible existing app. You need user authorization, write permissions and active API access. X charges for paid API operations.

New apps use OAuth 2.0. The plugin supports a confidential Web App with Client ID, Client Secret, an HTTPS callback URL and user authorization. It renews access tokens as needed. Existing OAuth 1.0a credentials are preserved; X plans to retire that method on March 31, 2027. See [X authentication requirements](https://docs.x.com/fundamentals/authentication/oauth-2-0/authorization-code). OAuth 2.0 authorization and account lookup have been tested live with an existing app.

= Post formatting and editor controls =

* Choose which public post types display the publishing panel.
* Set excerpt length, character limit, read-more text, link position and prefix. Choose a per-post format: Short Teaser (280), Extended Summary (500), Detailed Excerpt (1500), Custom Length or Use settings.
* Include or omit the article title. The weighted counter estimates X character usage, including links, emojis and hashtags.
* Preserve paragraph breaks in generated excerpts and optionally omit headings.
* Edit post text, add hashtags at the top or bottom, adjust editor height, preview, copy, save a draft or regenerate the text without reloading the editor.
* Track local publication status and counts in the editor and optional posts/pages list column.

= Built-in setup and user guide =

Open Settings > AVIR Auto Post to X Ultimate > Setup & User Guide. It contains complete instructions for free sharing, new and existing app setup, legacy Free plan migration, API credentials, billing, settings, character limits, featured images, troubleshooting and privacy. Links to official X resources are included at the relevant steps.

= X API costs and subscriptions =

Manual sharing does not consume API credits. Direct publishing uses X's pay-per-use developer billing, separate from an X subscription. As checked December 9, 2026, X lists $0.015 for a standard create-post request and $0.20 for a post with a URL. User lookups and other operations may also incur charges. Prices can change; see [current X API pricing](https://docs.x.com/x-api/getting-started/pricing). The plugin does not sell API credits or enforce a spending cap.

== Installation ==

1. In WordPress, go to Plugins > Add New Plugin. Search for AVIR Auto Post to X Ultimate, or upload the plugin ZIP.
2. Install and activate the plugin. To update an existing installation, replace the existing plugin without uninstalling it.
3. Open Settings > AVIR Auto Post to X Ultimate. Select the publishing mode and supported post types. Save Changes.
4. Open the Setup & User Guide tab for the complete instructions.

= Quick start: free manual sharing =

1. Select Manual Sharing (Free) and save changes. No API configuration is required.
2. Sign in to the X account you want to publish from at [X.com](https://x.com/).
3. Open a published WordPress post or page. Find the plugin panel and click + Create Post.
4. Review the text and optional hashtags. Click Share on X (Free), and confirm the preview if enabled.
5. Review and publish on X. Return to WordPress and click I published this on X to record publication.

= Quick start: direct API publishing =

1. Open the [X Developer Console](https://console.x.com/) and create or select your developer app. Verify Pay Per Use access. For legacy Free apps, follow the built-in migration instructions if access fails.
2. In WordPress Settings > AVIR Auto Post to X Ultimate, copy the OAuth 2.0 Callback URL. It must use HTTPS.
3. In the X app authentication settings, select Web app, automated app or bot (Confidential client). Under Callback URI / redirect URL, click + Add another if a URL already exists, paste the exact plugin URL (including its query string), and save. Copy Client ID and Client Secret from Keys & Tokens > OAuth 2.0 keys.
4. Paste both values into the matching WordPress fields and click Save Changes. Click Connect to X, verify the intended X account and app, select I trust this app if prompted and click Authorize app. Return to WordPress.
5. Select OAuth 2.0 (recommended) and Direct Publishing (Paid X API). Save Changes. For an existing working OAuth 1.0a app, you can instead retain OAuth 1.0a (legacy) and its four credentials.
6. Review [API pricing](https://docs.x.com/x-api/getting-started/pricing) and the developer balance. API tests and publishing may be billable. Click Test OAuth 2.0 Connection or Test OAuth 1.0a Connection, as appropriate. Verify the authentication method and username.
7. Open a published WordPress article and prepare a short text-only test without a URL or image. Click Post to X via API. Check your X profile and developer Usage page.

The Setup & User Guide tab provides detailed steps, permissions, billing safeguards, migration and troubleshooting. OAuth 2.0 authorization and account lookup have been verified with an existing app. Publishing, image uploads and token renewal still require live verification.

== Frequently Asked Questions ==

= Can I post to Twitter (X) for free? =

Yes. Manual Sharing opens the native X composer with prepared text. You must click Post on X yourself. No developer API credentials or credits are required.

= Does the plugin publish automatically or schedule posts? =

No. Both modes require a user action from the editor of an already published WordPress post or page.

= Does an X Premium subscription include API publishing credits? =

No. X subscriptions and developer API billing are separate. You do not need a paid X subscription to publish ordinary posts through an eligible API app, but paid API requests require credits. Longer posts may require an eligible X subscription.

= Can I connect a newly created X developer app? =

The OAuth 2.0 option is designed for new and existing developer apps. Use a confidential Web App, its Client ID and Client Secret, and Connect to X. Do not enter an app-only Bearer Token. OAuth 1.0a remains available for eligible existing apps until X retires it. OAuth 2.0 authorization and account lookup have been tested live with an existing app.

= Why do I get HTTP 401, 402, 403 or 429? =

401 usually indicates an authentication issue. 402 may indicate insufficient credits or a billing restriction. 403 may indicate app access, permissions or account restrictions. If an old Free app returns 403, follow the migration instructions in the built-in Setup & User Guide. 429 indicates a usage or rate limit. Read the complete error before changing credentials or buying credits.

= Can I include a featured image? =

In manual mode, use Open featured image and attach the saved image on X. In API mode, select Include featured image. The file must be stored locally, readable and no larger than 5 MB. OAuth 2.0 uses the v2 media endpoint; OAuth 1.0a retains the legacy media endpoint, subject to X availability. If upload fails, no post is sent. You can publish without the image or use manual sharing.

= Can I publish more than 280 characters? =

Choose a post format in the editor or set a custom limit up to 25,000. The counter estimates X's weighted length: recognized URLs use 23 characters, common emoji sequences use two, and some languages use two per character. Unusual URLs and Unicode sequences may differ from X's count. The local setting does not unlock longer posts. For long manual posts, check the complete text in X or use Copy and paste. See [X post types](https://help.x.com/en/using-x/types-of-posts) and [character counting](https://docs.x.com/fundamentals/counting-characters).

= Can I save a draft without publishing? =

Yes. Save Draft stores the prepared text and hashtag preferences in WordPress. It does not send a post to X. Choose a Post Format and whether to include the title, then click Regenerate Post to rebuild text from the article without reloading. The Short Teaser preset uses a compact article excerpt and bare URL. No AI rewriting is used. Confirm replacement if needed, then use Save Draft to keep the regenerated text. Regeneration does not contact X or overwrite the saved draft.

= Does the status column verify that a post still exists on X? =

No. It tracks local publication records. Direct API success or your manual confirmation updates the record; manual status changes do not change posts on X.

= Where can I find full configuration and troubleshooting instructions? =

Open Settings > AVIR Auto Post to X Ultimate > Setup & User Guide. For plugin support, use the [WordPress.org support forum](https://wordpress.org/support/plugin/avir-autopost-to-x-ultimate/). For billing problems, contact [X billing support](https://docs.x.com/forms/billing-support).

== Changelog ==

= 1.4.6 =
* Update the tested-version declaration to WordPress 7.2 following maintainer testing of version 1.4.5. No change to plugin functionality.

= 1.4.5 =
* Review WordPress 7.0–7.2 developer changes. No change to publishing behavior or stored settings.
* Retain the previous tested-version declaration pending testing on WordPress installations.

= 1.4.4 =
* Add per-post format presets, custom length and optional title inclusion.
* Estimate weighted X characters, including recognized URLs, common emoji sequences and hashtags.
* Fit generated text to the selected budget while preserving the article URL and existing drafts.

= 1.4.3 =
* Move the character counter directly below Post Text, above warnings and action buttons.
* Align the counter with the text area and use green within the configured limit and red above it.

= 1.4.2 =
* Show only the selected authentication method while preserving both credential sets.
* Identify the saved authentication method in connection test controls and results; disable tests until authorization and saved configuration are ready.
* Add a Copy Callback URL button and detailed contextual guide links that open in a new tab.
* Document the live-verified OAuth 2.0 callback registration and authorization workflow.
* Add Regenerate Post to rebuild text without reloading, with confirmation before replacing existing text.
* Restyle Copy, Save Draft and Regenerate Post buttons.

= 1.4.1 =
* Added OAuth 2.0 user authorization with PKCE, automatic token renewal, connection and local disconnection.
* Added v2 media upload for OAuth 2.0.
* Preserved legacy credentials, publishing mode, drafts and settings.
* Updated the setup guide, troubleshooting and external service disclosures.

= 1.4.0 =
* Added a built-in Setup & User Guide with detailed manual sharing, legacy API migration, billing, configuration, publishing and troubleshooting instructions.
* Added contextual help links and updated X terminology and repository search metadata.
* Documented the limitations of existing OAuth 1.0a apps and the planned retirement of that authentication method.
* Retained all existing publishing behavior, settings, credentials, drafts and post metadata.

= 1.3.10 =
* Preserve a blank line between HTML paragraphs in generated X post text, including paragraphs beginning with inline images.
* Preserve line breaks when applying excerpt length limits. Existing saved drafts remain unchanged.

= 1.3.9 =
* Restored always-visible API configuration, connection test and setup instructions in both publishing modes.
* Credentials remain optional in manual mode; API testing requires saved Direct Publishing mode to avoid accidental charges.

= 1.3.8 =
* Added free manual sharing using X Web Intent, enabled by default on new and existing installations.
* Retained optional direct API publishing, existing content settings and post metadata.
* Removed mandatory API credentials from manual mode.
* Added explicit user confirmation of manually published posts and manual featured image workflow.
* Updated X API hosts and error guidance; no silent text-only post if requested media upload fails.
* Improved safe preview and API-response rendering.
* Updated external service and billing documentation.

= 1.3.7 =
* Repository update

= 1.3.6 =
* Provisional code tweaks
* Fixed invalid post column display icon definition
* Fixed SAVE DRAFT issue that flagged post as posted
* Updated X.com post size definitions

= 1.3.5 =
* Added option to copy editor contents into clipboard
* Added option to save editor DRAFT without posting to X
* Added a post counter displaying how many times each post has been published
* Repost count is now visible on the post list and editor status panels

= 1.3.4 =
* WordPress 6.8.2 compliance update

= 1.3.3 =
* Various interface tweaks

= 1.3.2 =
* Various feature enhancements
* Optimizations for WP compliance
* Improved GUI
* Added FAQ information

= 1.3.1 =
* Added support for WordPress 6.8
* Enhanced error handling
* Improved API connection stability
* Updated X API integration
* Fixed minor UI issues

= 1.3.0 =
* Initial release with core features
* X API integration
* Custom post formatting
* Media support
* Preview functionality

== Upgrade Notice ==

= 1.4.6 =
Updates the WordPress compatibility declaration to 7.2. Existing settings, credentials and drafts are retained.

= 1.4.5 =
Compatibility review release. Existing settings, credentials and drafts are retained.

= 1.4.4 =
Adds optional per-post formatting and weighted character counting. Existing credentials, saved drafts and settings are retained.

= 1.4.3 =
Keeps the character counter directly below the post text. Settings, drafts and publishing behavior are unchanged.

= 1.4.2 =
Adds Regenerate Post, clearer authentication setup and method-specific connection tests. Both credential sets and existing saved drafts are retained.

= 1.4.1 =
Adds OAuth 2.0 for new apps. Existing working OAuth 1.0a configurations are preserved. See Setup & User Guide for connection instructions.

= 1.4.0 =
Update over the existing plugin to retain settings and drafts. Open Settings > AVIR Auto Post to X Ultimate > Setup & User Guide for updated instructions. New X developer apps require OAuth 2.0, which this version does not implement. Manual sharing remains available.

= 1.3.10 =
Newly generated excerpts preserve paragraph spacing. To regenerate an existing saved draft, copy any custom text you wish to retain, clear the post text, click Save Draft and reload the editor.

= 1.3.9 =
API settings are visible in both publishing modes. To run a connection test, select Direct Publishing (Paid X API) and save your credentials and settings.

= 1.3.8 =
Free manual sharing is now the default, including on upgrades. Existing credentials, drafts, settings and post status remain stored. Select Direct Publishing (Paid X API) in settings and save to restore direct API publishing.

== External Services ==

This plugin integrates with X Corp. (formerly Twitter).

* Manual sharing: when you choose to share, your browser opens https://x.com/intent/tweet with the prepared text, links and hashtags. X receives that text and handles account authentication and publication. No X API credentials are transmitted by this mode.
* Direct API publishing: on user request, the plugin sends authenticated requests to https://api.x.com/2/users/me for connection testing, https://api.x.com/2/tweets for publishing, and https://api.x.com/2/media/upload (OAuth 2.0) or https://upload.x.com/1.1/media/upload.json (legacy) for optional media upload. Data includes account identifiers, OAuth authorization information, post content and requested featured image. These operations may incur developer API charges.
* OAuth 2.0: Connect to X opens https://x.com/i/oauth2/authorize with the client ID, callback URL, requested scopes, state and PKCE challenge. WordPress exchanges the authorization code and renews tokens through https://api.x.com/2/oauth2/token using the client credentials and code or refresh token. Tokens remain on the WordPress server and are used for authorized API requests. Disconnect removes local tokens; revoke access separately at https://x.com/settings/connected_apps.
* Preview uses WordPress avatar functionality, which may use the configured avatar service.

X Terms: https://x.com/en/tos
X Privacy Policy: https://x.com/en/privacy
X Developer Agreement: https://developer.x.com/en/developer-terms/agreement
X API pricing: https://docs.x.com/x-api/getting-started/pricing
X Developer Console: https://console.x.com/

== Privacy ==

The plugin stores optional API credentials and OAuth 2.0 user tokens, content settings, saved draft text, hashtags, manual or API publication status, dates and counts in the WordPress database. The manual confirmation records a user's assertion and does not verify publication on X. Uninstalling the plugin removes its options and post metadata.
