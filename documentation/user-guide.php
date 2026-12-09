<?php
/** Built-in setup and user guide. No external requests or settings changes. */
if (!defined('ABSPATH') || !current_user_can('manage_options')) {
    exit;
}
$avir_guide_settings = admin_url('options-general.php?page=avir-twitter-x-autoposter');
?>
<div class="avir-twitter-x-autoposter-card avir-user-guide" style="max-width: 960px; margin-top: 20px;">
<h2>Setup &amp; User Guide</h2>
<p>Use this guide to share WordPress posts on X (formerly Twitter), set up direct API publishing if you have a compatible developer app, and fix common errors. The instructions apply to version 1.4.6. X service requirements and pricing were checked on December 9, 2026.</p>
<p><a href="<?php echo esc_url($avir_guide_settings); ?>">Return to plugin Settings</a></p>
<h3 id="avir-guide-contents">On this page</h3>
<ol>
    <li><a href="#avir-guide-start">Choose how to publish</a></li>
    <li><a href="#avir-guide-install">Install or update the plugin</a></li>
    <li><a href="#avir-guide-manual">Set up free manual sharing</a></li>
    <li><a href="#avir-guide-api">Check direct API publishing requirements</a></li>
    <li><a href="#avir-guide-account">Open your X developer account</a></li>
    <li><a href="#avir-guide-migration">Move an existing app from Free to Pay Per Use</a></li>
    <li><a href="#avir-guide-credentials">Configure permissions and API credentials</a></li>
    <li><a href="#avir-guide-billing">Buy credits and control API spending</a></li>
    <li><a href="#avir-guide-test">Test the connection and publish a first post</a></li>
    <li><a href="#avir-guide-settings">Configure post text and editor settings</a></li>
    <li><a href="#avir-guide-editor">Prepare, preview and publish a post</a></li>
    <li><a href="#avir-guide-length">Character limits and X subscriptions</a></li>
    <li><a href="#avir-guide-images">Featured images and link previews</a></li>
    <li><a href="#avir-guide-status">Drafts, publication status and counts</a></li>
    <li><a href="#avir-guide-troubleshooting">Troubleshooting and error codes</a></li>
    <li><a href="#avir-guide-privacy">Privacy, security and support</a></li>
</ol>
<hr>
<section id="avir-guide-start">
<h2>1. Choose how to publish</h2>
<p>You can prepare a post in the WordPress editor and share it on X in either of two ways. Neither mode schedules posts or publishes them automatically when you publish a WordPress article.</p>
<table class="widefat striped"><thead><tr><th scope="col">Feature</th><th scope="col">Manual Sharing (Free)</th><th scope="col">Direct Publishing (Paid X API)</th></tr></thead><tbody>
<tr><th scope="row">What happens</th><td>X opens with your prepared text. You publish on X.</td><td>The plugin sends the post to X when you choose to publish.</td></tr>
<tr><th scope="row">X developer app</th><td>Not required</td><td>OAuth 2.0 app or eligible existing OAuth 1.0a app</td></tr>
<tr><th scope="row">API credits</th><td>Not required</td><td>Required for paid operations</td></tr>
<tr><th scope="row">Featured image</th><td>Attach yourself on X</td><td>Optional API upload, subject to X availability</td></tr>
<tr><th scope="row">Publication record</th><td>You confirm it in WordPress</td><td>Updated after API success</td></tr>
</tbody></table>
<p>Start with <a href="#avir-guide-manual">Manual Sharing</a> if you want to share without API charges or if you have never created an X developer app. If you already have a compatible app, follow sections 4–9 for direct publishing.</p>
<p><a href="#avir-guide-contents">Back to contents</a></p>
</section><hr>
<section id="avir-guide-install">
<h2>2. Install or update the plugin</h2>
<p>You need WordPress 5.8 or later, PHP 7.4 or later, access to an X account and permission to install or configure plugins. Use a supported WordPress and PHP release. A site administrator configures the plugin; a user who can edit an eligible published post can use its publishing controls.</p>
<ol><li>Sign in to your WordPress dashboard.</li><li>Open <strong>Plugins &gt; Add New Plugin</strong> (called Add New on some versions). Search for <strong>AVIR Auto Post to X Ultimate</strong>, or select <strong>Upload Plugin</strong> if you have the ZIP file.</li><li>Install and activate the plugin.</li><li>Open <strong>Settings &gt; AVIR Auto Post to X Ultimate</strong>. You can also use the Settings link on the Plugins page.</li></ol>
<p>When updating, back up your site first and install the new version over the existing plugin. Do not uninstall it to update: uninstalling removes its saved settings and post metadata. Existing credentials, publishing mode, drafts and publication history are retained by a normal update.</p>
<p><a href="#avir-guide-contents">Back to contents</a></p>
</section><hr>
<section id="avir-guide-manual">
<h2>3. Set up free manual sharing</h2>
<ol><li>Open the <a href="<?php echo esc_url($avir_guide_settings); ?>">plugin Settings</a>.</li><li>Under <strong>Publishing Mode</strong>, select <strong>Manual Sharing (Free)</strong>.</li><li>Under <strong>Supported Post Types</strong>, select Post, Page or the other public content types you want to share.</li><li>Set <strong>Character Limit</strong> to 280 for ordinary X posts. Adjust the other content settings if desired.</li><li>Click <strong>Save Changes</strong>.</li><li>Sign in at <a href="https://x.com/" target="_blank" rel="noopener noreferrer">X.com</a> with the account you want to publish from.</li><li>Open a published WordPress article, find the plugin panel and click <strong>+ Create Post</strong>. Follow <a href="#avir-guide-editor">section 11</a> to prepare and share it.</li></ol>
<p>Leave the API credential fields empty if you do not use direct publishing. You do not need to create a developer account, buy API credits or subscribe to X to share an ordinary post. Previously saved credentials may remain in the settings. The API test is disabled in manual mode.</p>
<p><a href="#avir-guide-contents">Back to contents</a></p>
</section><hr>
<section id="avir-guide-api">
<h2>4. Check direct API publishing requirements</h2>
<p>Direct publishing requires an X developer account, an app with API access, authorization to publish on your X account and sufficient credits for billable operations. You can use a standard X account for ordinary posts.</p>
<p><strong>Use OAuth 2.0 for new apps.</strong> Existing OAuth 1.0a credentials remain supported while X allows them. X plans to retire OAuth 1.0a on March 31, 2027. Your current credentials and selected publishing mode are preserved when updating. You may connect OAuth 2.0 before switching away from the legacy method.</p>
<p>OAuth 2.0 requires an HTTPS WordPress admin URL accessible in your browser. It uses a Web App (confidential client), Client ID, Client Secret and an authorization screen on X. Do not use an app-only Bearer Token. See <a href="https://docs.x.com/fundamentals/authentication/oauth-2-0/authorization-code" target="_blank" rel="noopener noreferrer">X OAuth 2.0 requirements</a>.</p>
<p><a href="#avir-guide-contents">Back to contents</a></p>
</section><hr>
<section id="avir-guide-account">
<h2>5. Open your X developer account</h2>
<p>If you have not accessed the developer console, complete these steps. If your app already appears there, skip to section 6 for legacy migration or section 7 for authentication.</p>
<ol><li>Open the <a href="https://console.x.com/" target="_blank" rel="noopener noreferrer">X Developer Console</a> and sign in using the X account that owns your app.</li><li>If X displays an onboarding page, click <strong>Start Building</strong>.</li><li>Choose the use case that actually describes your intended use. For a website publishing tool, business tools may be appropriate. Describe what you plan to do, for example: “Publish my website articles, links, hashtags and optional images to my authorized X account from WordPress.” Adjust the description to match your use.</li><li>Read and accept the developer agreement if you agree to it, then complete the registration prompts.</li><li>Open <strong>Apps</strong> in the console. If you already have an app, select it and match the App ID against your records. Do not delete it. If you are new, create an app using the console’s app creation option and follow its prompts. Ensure the app has Pay Per Use access.</li></ol>
<p>If your app does not appear, check that you signed in with the correct account. If you are new to the developer platform, the <a href="https://docs.x.com/x-api/getting-started/getting-access" target="_blank" rel="noopener noreferrer">official registration guide</a> explains the current process, and section 7 explains how to connect a new OAuth 2.0 app.</p>
<p><a href="#avir-guide-contents">Back to contents</a></p>
</section><hr>
<section id="avir-guide-migration">
<h2>6. Move an existing app from Free to Pay Per Use</h2>
<p>If your app is still connected to the legacy Free plan, you may receive HTTP 403 even if all your credentials are correct. The following migration path was verified on an existing app on December 8, 2026. X may change the console layout.</p>
<p><strong>Before moving:</strong> this disconnects the Free plan. API calls under Pay Per Use can incur charges. If you use the same app in other software, consider how the billing change will affect it. Do not delete your app or regenerate its keys just to migrate it.</p>
<ol><li>Open the <a href="https://console.x.com/" target="_blank" rel="noopener noreferrer">X Developer Console</a>.</li><li>Click <strong>Access</strong> to check which plan your app uses. If Pay Per Use already has your app attached, skip this migration.</li><li>Click <strong>Apps</strong>, then open the existing app you want to use.</li><li>Find <strong>API access</strong>. Under <strong>Pay Per Use</strong>, select the environment that matches your use. The tested setup used <strong>Move here · Development</strong>. Use Production for a live app where appropriate.</li><li>Read the confirmation and click <strong>Move to Pay Per Use</strong> if you agree.</li><li>Confirm the app is connected to Pay Per Use and no longer connected to Free. The app ID, keys and tokens remain unchanged in the tested migration.</li><li>Continue to section 7. You may be able to test the connection with a zero balance, but publishing can fail with HTTP 402 until credits are available.</li></ol>
<p>If the move option is missing, check the app's access settings and your account permissions. Contact X developer support if necessary. See the <a href="https://docs.x.com/fundamentals/developer-portal" target="_blank" rel="noopener noreferrer">Developer Console guide</a>.</p>
<p><a href="#avir-guide-contents">Back to contents</a></p>
</section><hr>
<section id="avir-guide-credentials">
<h2>7. Configure permissions and API credentials</h2>
<h3 id="avir-guide-oauth2">7A. OAuth 2.0 — new and existing apps</h3>
<p>These steps follow X’s published authorization requirements. Authorization and account lookup were successfully tested with an existing developer app in December 2026. Console labels may vary by account. Publishing, media upload and token renewal with OAuth 2.0 still require live testing.</p>
<h4 id="avir-guide-oauth2-callback">Register the callback URL</h4>
<ol><li>In WordPress, open <a href="<?php echo esc_url($avir_guide_settings); ?>#avir-api-configuration">Settings &gt; AVIR Auto Post to X Ultimate &gt; API Configuration</a>. Select <strong>OAuth 2.0 (recommended)</strong>. Click <strong>Copy Callback URL</strong>. It must start with HTTPS. Leave the WordPress page open.</li>
<li>In a new tab, open the <a href="https://console.x.com/" target="_blank" rel="noopener noreferrer">X Developer Console</a>. Click <strong>Apps</strong>, select your existing app (or create one as described in <a href="#avir-guide-account">section 5</a>), then click <strong>Settings</strong> at the top right of the app page. Find the user authentication settings.</li>
<li>Under <strong>Type of app</strong>, select <strong>Web app, automated app or bot</strong> (Confidential client). If legacy App permissions are shown, they control OAuth 1.0a; for legacy publishing use Read and write. OAuth 2.0 asks for its own permissions when you authorize. The plugin does not need direct-message or email access.</li>
<li>Under App info, locate <strong>Callback URI / redirect URL</strong>. If a URL is already registered, click <strong>+ Add another</strong> to keep the existing integration intact. Paste the complete URL copied from WordPress into the new field, including <code>?action=avir_x_oauth2_callback</code>. Do not substitute your home page. Every character must match, including HTTPS, your site path and the query string.</li>
<li>Enter your actual Website URL and complete any other required fields. Save the app settings. Check that the new callback URL appears in the saved list before continuing.</li></ol>
<h4 id="avir-guide-oauth2-keys">Copy the Client ID and Client Secret</h4>
<ol><li>In the same app, open <strong>Keys &amp; Tokens</strong>. Find <strong>OAuth 2.0 keys</strong>.</li>
<li>Copy <strong>Client ID</strong>. Use the eye icon to reveal <strong>Client Secret</strong>, if available, and copy it securely. Do not use the Consumer Key, legacy Access Token or app-only Bearer Token. If an existing secret is inaccessible, check whether rotating it will interrupt other integrations before doing so. Do not click Generate under OAuth 2.0 Access Token; WordPress obtains and renews its own tokens.</li>
<li>Return to WordPress. Select OAuth 2.0 if necessary, paste the two values into their matching fields, and click <strong>Save Changes</strong>. Credentials for both authentication methods remain stored even when their fields are hidden.</li></ol>
<h4 id="avir-guide-oauth2-authorize">Connect and authorize the account</h4>
<ol><li>Under <strong>OAuth 2.0 connection</strong>, below Save Changes, click <strong>Connect to X</strong>. Sign in with the X account that should publish your articles.</li>
<li>Check the app name, account and callback address on the authorization screen. X may display a <strong>Sensitive permissions requested</strong> warning. If this is your own trusted app and the address is correct, select <strong>I trust this app</strong>, then click <strong>Authorize app</strong>. Do not approve an app you do not recognize.</li>
<li>The browser returns to WordPress. Stay signed in as an administrator. Check that the saved status reads <strong>Connected — authorization saved</strong>.</li>
<li>Choose <strong>Direct Publishing (Paid X API)</strong> and <strong>OAuth 2.0 (recommended)</strong>, then save if you have not already done so. Review <a href="#avir-guide-billing">API costs and credits</a>. Click <strong>Test OAuth 2.0 Connection</strong>. The result should explicitly identify OAuth 2.0 and display the correct account name, username and ID.</li></ol>
<p>X requests permission to read posts and accounts (<code>tweet.read</code>, <code>users.read</code>), publish posts (<code>tweet.write</code>), upload media (<code>media</code>) and stay connected (<code>offline.access</code>). X may describe these scopes more broadly on its consent screen. The plugin uses them for account identification, publishing, image uploads and token renewal; it does not read direct messages.</p>
<p>If X displays “Something went wrong” before authorization, first compare the saved callback URL with the WordPress URL character for character. This resolved the error in live testing. If authorization has expired or been revoked, use Reconnect to X. Changing the Client ID or Client Secret removes the stored OAuth 2.0 authorization; save and reconnect. Disconnect from WordPress removes local tokens only. To revoke access on X, visit <a href="https://x.com/settings/connected_apps" target="_blank" rel="noopener noreferrer">Connected apps</a>.</p>
<p>Official references: <a href="https://docs.x.com/fundamentals/authentication/oauth-2-0/authorization-code" target="_blank" rel="noopener noreferrer">OAuth 2.0 configuration</a> · <a href="https://docs.x.com/fundamentals/authentication/oauth-2-0/user-access-token" target="_blank" rel="noopener noreferrer">User authorization and token renewal</a>.</p>
<h3 id="avir-guide-oauth1">7B. OAuth 1.0a — existing apps only</h3>
<p>Use an existing OAuth 1.0a app. If your four credentials already work, keep them. You do not need to regenerate them just because you updated the plugin or migrated the API plan.</p>
<ol><li>Open <a href="https://console.x.com/" target="_blank" rel="noopener noreferrer">X Developer Console</a>, choose <strong>Apps</strong> and select your app.</li><li>Find the app's user authentication settings. Check that OAuth 1.0a is enabled and the permission is <strong>Read and Write</strong> (read-only cannot publish). You do not need direct-message permissions.</li><li>If you change permissions, obtain new user access tokens with the updated permissions. If X asks for app information, use the actual website and use case. Follow the console's required fields.</li><li>In the app's keys and tokens area, locate the OAuth 1.0a credentials. Copy them into a secure password manager. If you cannot retrieve a secret, regenerate only the necessary credentials; this can invalidate old values used by other integrations.</li><li>Open the <a href="<?php echo esc_url($avir_guide_settings); ?>#avir-api-configuration">WordPress API Configuration</a> and enter the four matching values:</li></ol>
<table class="widefat striped"><thead><tr><th scope="col">WordPress field</th><th scope="col">Value from X</th></tr></thead><tbody>
<tr id="avir-guide-legacy-api_key"><th scope="row">API Key</th><td>OAuth 1.0a API Key (consumer key)</td></tr>
<tr id="avir-guide-legacy-api_key_secret"><th scope="row">API Key Secret</th><td>OAuth 1.0a API Key Secret (consumer secret)</td></tr>
<tr id="avir-guide-legacy-access_token"><th scope="row">Access Token</th><td>User Access Token for the X account that will publish</td></tr>
<tr id="avir-guide-legacy-access_token_secret"><th scope="row">Access Token Secret</th><td>Secret paired with that Access Token</td></tr>
</tbody></table>
<ol start="6"><li>Do not enter a Bearer Token, App ID, OAuth 2.0 Client ID or Client Secret into these fields.</li><li>Select <strong>OAuth 1.0a (legacy)</strong> as API authentication method and <strong>Direct Publishing (Paid X API)</strong> under Publishing Mode. Click <strong>Save Changes</strong>. All four legacy fields must be filled when using this method.</li><li>Review costs and test the connection as described below.</li></ol>
<p>For official credential and permission details, see <a href="https://docs.x.com/fundamentals/developer-apps" target="_blank" rel="noopener noreferrer">X app configuration</a> and <a href="https://docs.x.com/fundamentals/authentication/oauth-1-0a/overview" target="_blank" rel="noopener noreferrer">OAuth 1.0a authentication</a>.</p>
<p><a href="#avir-guide-contents">Back to contents</a></p>
</section><hr>
<section id="avir-guide-billing">
<h2>8. Buy credits and control API spending</h2>
<p>API credits pay for requests made by the plugin. An X subscription pays for account features and is not a substitute for API credits. A free X account can publish ordinary posts using a compatible paid API app.</p>
<p>Example API prices in USD, checked December 9, 2026. Check <a href="https://docs.x.com/x-api/getting-started/pricing" target="_blank" rel="noopener noreferrer">X API pricing</a> and the current rate for your app before spending.</p>
<table class="widefat striped"><thead><tr><th scope="col">Operation</th><th scope="col">Listed price</th></tr></thead><tbody><tr><th scope="row">Create a post without a URL</th><td>$0.015</td></tr><tr><th scope="row">Create a post with a URL</th><td>$0.20</td></tr><tr><th scope="row">User information lookup (connection test)</th><td>$0.01 per returned user, subject to X billing rules</td></tr></tbody></table>
<p>For example, 100 link posts cost $20 at the listed rate, excluding other requests, media costs and taxes. X determines actual charges; this plugin does not monitor your balance or enforce a spending cap.</p>
<ol><li>Open the <a href="https://console.x.com/" target="_blank" rel="noopener noreferrer">X Developer Console</a>. Locate <strong>Credits</strong> and check your balance.</li><li>If you need credits, click <strong>Buy credits</strong>. Choose a small amount sufficient for your first test. Review the total and complete the payment only if you accept the cost.</li><li>Leave <strong>Auto recharge</strong> disabled unless you want X to make additional purchases automatically.</li><li>Find the <strong>Spend cap</strong> option in the credits or billing controls, if available. Set a limit appropriate for your budget and check what it covers. Limits are managed by X, not WordPress.</li><li>Confirm the balance has increased. Use <strong>Usage</strong> in the console to review actual costs after publishing.</li></ol>
<p>Promotional credits are not guaranteed. Eligibility, matching amounts and expiration can differ; check the offer shown in your account and <a href="https://docs.x.com/x-api/getting-started/free-credits" target="_blank" rel="noopener noreferrer">X's credit terms</a>. If an expected bonus is missing, check the credit balance and payment history, then contact <a href="https://docs.x.com/forms/billing-support" target="_blank" rel="noopener noreferrer">X billing support</a>. Do not make another purchase just to obtain a missing bonus.</p>
<p><a href="#avir-guide-contents">Back to contents</a></p>
</section><hr>
<section id="avir-guide-test">
<h2>9. Test the connection and publish a first post</h2>
<ol><li>Open the <a href="<?php echo esc_url($avir_guide_settings); ?>#avir-api-test-card">API Connection Test</a> in WordPress. Confirm Direct Publishing and your chosen authentication method are saved and configured.</li><li>Click <strong>Test OAuth 2.0 Connection</strong> or <strong>Test OAuth 1.0a Connection</strong>, according to the saved method. This is an X API request and may incur a charge. The button is disabled until the method and credentials are saved and ready. OAuth 2.0 must be authorized first.</li><li>Check for the success message, authentication method and displayed name, @username and ID. No other method is used as a fallback. Confirm the username is the account you intended to use.</li><li>If the test fails, follow <a href="#avir-guide-troubleshooting">the troubleshooting section</a> before making more requests or buying credits.</li><li>To test publishing, open a published WordPress article and click <strong>+ Create Post</strong>. Replace the generated text with a short message you are willing to publish publicly. Remove the URL and hashtags, and uncheck <strong>Include featured image</strong>.</li><li>Click <strong>Post to X via API</strong>. If the preview is enabled, review it and use its publishing button. This sends a real, potentially billable post.</li><li>Check your X profile for the post and the console's Usage page for charges. Test a link post and an image post separately if you need those features.</li></ol>
<p>A successful connection identifies the account. It does not prove that write permissions, credit balance, long posts or image uploading will work. In the December 2026 migration test, connection testing succeeded with no credits; publishing initially returned HTTP 402 and succeeded after credits were purchased.</p>
<p><a href="#avir-guide-contents">Back to contents</a></p>
</section><hr>
<section id="avir-guide-settings">
<h2>10. Configure post text and editor settings</h2>
<p>Open <a href="<?php echo esc_url($avir_guide_settings); ?>">plugin Settings</a>. These settings control the generated text and editor interface; they do not change the original WordPress article.</p>
<table class="widefat striped"><thead><tr><th scope="col">Setting</th><th scope="col">What to do</th></tr></thead><tbody>
<tr id="avir-guide-setting-types"><th scope="row">Supported Post Types</th><td>Select which public content types should display the plugin panel. Posts and pages are enabled on new installations.</td></tr>
<tr id="avir-guide-setting-limit"><th scope="row">Character Limit</th><td>Set the default local weighted limit (1–25,000) used by the Use settings post format. Start at 280 for a standard X account. This does not change your X account limit.</td></tr>
<tr id="avir-guide-setting-excerpt"><th scope="row">Excerpt Length</th><td>Set the excerpt length for Use settings. The generator also reserves space for the title, article URL and hashtags within the total character limit. Other presets use their own total budget instead.</td></tr>
<tr id="avir-guide-setting-height"><th scope="row">Post Text Area Height</th><td>Choose the initial editor height from 100 to 800 pixels. You can also resize the text area.</td></tr>
<tr id="avir-guide-setting-headers"><th scope="row">Strip Headers</th><td>Enable to omit HTML heading content from generated excerpts.</td></tr>
<tr id="avir-guide-setting-readmore"><th scope="row">Read More Text</th><td>Enter the words introducing the article link, such as “Read more at”.</td></tr>
<tr id="avir-guide-setting-position"><th scope="row">Link Position</th><td>Choose whether the article URL appears on the same line as the read-more text or on the next line.</td></tr>
<tr id="avir-guide-setting-prefix"><th scope="row">Link Prefix</th><td>Enter a symbol or text to place before the article URL, or clear it if not needed.</td></tr>
<tr id="avir-guide-setting-column"><th scope="row">Post List Options</th><td>Enable the X/Twitter status column in the posts/pages list if you want to track sharing there.</td></tr>
</tbody></table>
<p>Click <strong>Save Changes</strong>. Reopen a published article to check the generated text. Saved custom drafts take precedence over newly generated text. Use <a href="#avir-guide-regenerate">Regenerate Post</a> to rebuild the text without reloading.</p>
<p><a href="#avir-guide-contents">Back to contents</a></p>
</section><hr>
<section id="avir-guide-editor">
<h2>11. Prepare, preview and publish a post</h2>
<ol><li>Open a published WordPress post or page for editing. If you have just published it, reopen or reload the editor.</li><li>Find <strong>AVIR Auto Post to X Ultimate</strong> in the editor. Click <strong>+ Create Post</strong>.</li><li>Review <strong>Post Text</strong>. The plugin prepares text using the selected format, article excerpt and link, with the title included if selected. Edit it to fit your audience and check the character counter directly below the text box. It is green within your selected limit and red above it. Any length warning appears below the counter.</li><li>Enter optional <strong>Hashtags</strong> separated by spaces, such as #WordPress #WebDesign. Choose top or bottom in <strong>Hashtag Position</strong>. The current hashtag field keeps Latin letters, digits and underscores.</li><li>Use <strong>Copy</strong> to copy prepared text including normalized hashtags, or <strong>Save Draft</strong> to store your changes without publishing. Use <a href="#avir-guide-regenerate">Regenerate Post</a> to rebuild the text from the article.</li><li>Decide whether to include an image. See <a href="#avir-guide-images">section 13</a>.</li><li>Leave <strong>Preview post before sending</strong> checked to review the prepared post before sending.</li><li>In manual mode click <strong>Share on X (Free)</strong>; in API mode click <strong>Post to X via API</strong>. If a preview appears, review it before continuing.</li></ol>
<h3 id="avir-guide-post-formats">Choose a post format</h3>
<ol><li>Open a published article and click <strong>+ Create Post</strong> in the plugin panel.</li><li>Choose a <strong>Post Format</strong> above Post Text. Use the table below to select a suitable length.</li><li>For Custom Length, enter a value from 1 to 25,000. Select or clear <strong>Include article title</strong> as needed.</li><li>Enter any hashtags before regeneration so the plugin can reserve space for them.</li><li>Click <strong>Regenerate Post</strong> and confirm replacement if prompted. Changing a format does not replace your text automatically.</li><li>Review the text and the weighted counter below it. Click <strong>Save Draft</strong> to keep the text and selected format for this article.</li></ol>
<table class="widefat striped"><thead><tr><th scope="col">Format</th><th scope="col">What it generates</th></tr></thead><tbody>
<tr><th scope="row">Use settings</th><td>Uses your existing Character Limit and Excerpt Length settings. The title is included by default.</td></tr>
<tr><th scope="row">Short Teaser — 280</th><td>Uses an excerpt and the bare article link to leave room for useful text. The title is off by default.</td></tr>
<tr><th scope="row">Extended Summary — 500</th><td>Includes the title, article excerpt and configured link text within a 500-character budget.</td></tr>
<tr><th scope="row">Detailed Excerpt — 1500</th><td>Uses the same structure with a 1500-character budget.</td></tr>
<tr><th scope="row">Custom Length</th><td>Uses your chosen total limit and the configured link text. The title is optional.</td></tr></tbody></table>
<p>These formats extract text from the article; they do not rewrite or summarize it with AI. The generator leaves the article URL intact and may shorten the title or excerpt to fit. If a very small limit or long hashtags leave insufficient space, shorten the hashtags or choose a suitable limit. The settings-based read-more text and prefix are omitted in Short Teaser and may be omitted in other formats when there is insufficient room. Formats above 280 require an X account eligible for longer posts.</p>
<h3>Finish free manual sharing</h3><ol><li>X opens in a new browser tab. Check that the correct X account is signed in and all intended text and hashtags are present.</li><li>Make any adjustments, attach an image if desired, then click <strong>Post</strong> on X. If the full text was not transferred, use Copy in WordPress and paste it into X manually.</li><li>Return to WordPress. Click <strong>I published this on X</strong> only after confirming that the post is visible on X. If you did not publish, choose <strong>Cancel confirmation</strong>.</li></ol>
<h3>Finish direct API publishing</h3><p>The publishing action sends a request using your stored credentials. Review the success or error message. Check your profile before retrying if the request timed out, since X might already have accepted the post. Each publishing attempt may incur charges.</p>
<p><a href="#avir-guide-contents">Back to contents</a></p>
</section><hr>
<section id="avir-guide-length">
<h2>12. Character limits and X subscriptions</h2>
<p>Ordinary X posts have a limit of 280 weighted characters. X offers longer posts to eligible subscribers, with up to 25,000 characters on the website. See <a href="https://help.x.com/en/using-x/types-of-posts" target="_blank" rel="noopener noreferrer">post types</a> and <a href="https://help.x.com/en/using-x/x-premium" target="_blank" rel="noopener noreferrer">subscription features</a>. Check your actual plan before subscribing; long API posts have not been verified with every subscription.</p>
<p>The local counter estimates X's weighted length using the published character-weight ranges. Recognized URLs count as 23, common emoji sequences as two, and many non-Latin characters as two. Hashtags and line breaks are included. Unusual URLs and Unicode sequences may differ from X's own parser; the X composer or API is authoritative. Read <a href="https://docs.x.com/fundamentals/counting-characters" target="_blank" rel="noopener noreferrer">X character counting</a>.</p>
<p>In API mode, the selected local format limit can prevent submission even if X would accept the post. Shorten the text or choose a suitable format only if appropriate for your account. In manual mode the limit is advisory. Increasing it does not enable longer posts on X, and a paid developer balance does not unlock longer account posts.</p>
<p><a href="#avir-guide-contents">Back to contents</a></p>
</section><hr>
<section id="avir-guide-images">
<h2>13. Featured images and link previews</h2>
<p>Set a featured image in WordPress and save the article first. Images placed inside the article body are not automatically attached by the plugin.</p>
<h3>Manual Sharing</h3><ol><li>Click <strong>Open featured image</strong> in the plugin panel, if available.</li><li>Save the image to your device using your browser.</li><li>Open the X composer using <strong>Share on X (Free)</strong> and attach the saved image with the media control on X.</li></ol>
<h3>Direct Publishing</h3><p>Check <strong>Include featured image</strong> before publishing. The plugin needs a readable local image file no larger than 5 MB. OAuth 2.0 uses the v2 media upload API; OAuth 1.0a retains the legacy endpoint, subject to X availability. Its continued operation has not been confirmed in the recent live test. If upload fails, the plugin stops instead of silently posting without the requested image. Try a smaller supported image, publish without the image, or use manual sharing.</p>
<p>When you include an article URL, X may create a link preview based on the website's metadata. This is separate from an attached image and depends on X and the website's availability.</p>
<p><a href="#avir-guide-contents">Back to contents</a></p>
</section><hr>
<section id="avir-guide-status">
<h2>14. Drafts, publication status and counts</h2>
<p><strong>Save Draft</strong> stores text and hashtag preferences in WordPress. It does not publish the article or send the draft to X. Generated excerpts preserve blank lines between HTML paragraphs.</p>
<h3 id="avir-guide-regenerate">Regenerate Post</h3>
<ol><li>Open the plugin panel in the editor of a published article.</li><li>Click <strong>Regenerate Post</strong> below the Copy and Save Draft buttons. Confirm replacement if the current text is not empty. Copy any custom text you want to keep first.</li><li>The plugin rebuilds the text using the selected Post Format, title preference, current hashtags and relevant generation settings. It uses the current editor content when available (including unsaved Classic or block editor edits), otherwise the saved WordPress article. The link is the saved article URL. Hashtags, their position, featured image preference and publication status remain unchanged.</li><li>Review the new text and updated character count. Click <strong>Save Draft</strong> if you want to keep it for later.</li></ol>
<p>Regenerating does not save the WordPress article, overwrite the saved draft or send anything to X. No API credits are used.</p>
<p>The status indicator and optional post-list column show the plugin's local record. Direct API success updates the count; manual sharing updates it after you confirm publication. You can click the status indicator to change it manually. This does not publish, delete or modify anything on X. The count is not a live X activity report and cannot verify whether posts were later deleted.</p>
<p><a href="#avir-guide-contents">Back to contents</a></p>
</section><hr>
<section id="avir-guide-troubleshooting">
<h2>15. Troubleshooting and error codes</h2>
<p>Read the full error message before making changes. An HTTP status code is a category of response from X, not a complete diagnosis.</p>
<table class="widefat striped"><thead><tr><th scope="col">Error or symptom</th><th scope="col">What to check</th></tr></thead><tbody>
<tr><th scope="row">OAuth 2.0 connection or callback fails</th><td>If X shows “Something went wrong”, open Apps &gt; your app &gt; Settings and check Callback URI / redirect URL against the plugin. Use + Add another to register the exact URL without removing other callbacks. Check HTTPS, confidential app type, saved client credentials and administrator login. Start Connect to X again. See <a href="#avir-guide-oauth2">section 7A</a>.</td></tr>
<tr><th scope="row">401 Unauthorized</th><td>For OAuth 2.0, reconnect and check Client ID, Client Secret and callback URL. For OAuth 1.0a, check that the four saved credentials match the same app and user account. Verify app status and server clock. Regenerate only a missing, revoked or invalid credential. A subscription does not fix authentication.</td></tr>
<tr><th scope="row">402 Credits depleted</th><td>Check credit balance, billing limits and app access in the <a href="https://console.x.com/" target="_blank" rel="noopener noreferrer">Developer Console</a>. Buy credits only if you want paid publishing. Otherwise save Manual Sharing (Free) and reopen the editor.</td></tr>
<tr><th scope="row">403 Forbidden: project/app access</th><td>Check whether the app is attached to the legacy Free plan. Follow <a href="#avir-guide-migration">migration instructions</a> for an eligible existing app. Check app status if the error persists.</td></tr>
<tr><th scope="row">403 Forbidden: permissions</th><td>Check Read and Write permissions and that user access tokens were issued with them. Check the full error for any X account or policy restriction.</td></tr>
<tr><th scope="row">Post length rejected</th><td>Shorten the post and remove extra hashtags. X uses weighted counting and account-specific limits. Check whether your account and API support the length you requested. Do not raise the local limit as a substitute for account eligibility.</td></tr>
<tr><th scope="row">429 Too Many Requests</th><td>Stop retrying and check app rate limits and usage in the console. Wait until the applicable limit resets. See <a href="https://docs.x.com/x-api/fundamentals/rate-limits" target="_blank" rel="noopener noreferrer">X API rate limits</a>.</td></tr>
<tr><th scope="row">Network or HTTP error / timeout</th><td>Check that the WordPress server can reach api.x.com and upload.x.com over HTTPS. Ask your host to check DNS, firewall and TLS problems. Check your X profile before retrying a publish request to avoid duplicates.</td></tr>
<tr><th scope="row">Test button disabled</th><td>Save Direct Publishing (Paid X API), the selected method and any changed credentials. For OAuth 2.0, click Connect to X and authorize first. If authorization is no longer usable, reconnect. The test is deliberately disabled in manual mode.</td></tr>
<tr><th scope="row">Plugin panel missing</th><td>Check that the plugin is activated, the content type is enabled in Settings, and the editor has not hidden the panel. In the block editor, check the metabox area below the content. Publishing controls require a published article.</td></tr>
<tr><th scope="row">Composer does not open or text is incomplete</th><td>Allow the new tab, sign in to X, and check the account. For long text, use Copy and paste into the X composer yourself. Opening the composer is not publication.</td></tr>
<tr><th scope="row">Featured image upload failed</th><td>Check that the image is stored locally, readable and within 5 MB. Test without an image or share manually. If using OAuth 1.0a, the legacy upload endpoint may no longer be available for your app. If using OAuth 2.0, reconnect to grant the media permission.</td></tr>
<tr><th scope="row">Settings or text appear unchanged</th><td>Check for a successful Save Changes or Save Draft message. Reload the editor. Existing saved drafts are preserved; regenerate only if you no longer need the custom text.</td></tr>
</tbody></table>
<p>After resolving a problem, test with a short text-only post before adding URLs or images. If you need help, record the plugin, WordPress and PHP versions, publishing mode, full error (with secrets removed) and the steps that led to it.</p>
<p><a href="#avir-guide-contents">Back to contents</a></p>
</section><hr>
<section id="avir-guide-privacy">
<h2>16. Privacy, security and support</h2>
<p>The plugin stores configuration, credentials if supplied, drafts, hashtags, and local publication status, dates and counts in the WordPress database. Protect access to the dashboard and database backups. Users who can edit eligible posts may publish through the configured account; only grant that access to people you trust. Never share API keys, token secrets or screenshots that reveal them. Revoke exposed credentials in X and replace them in WordPress.</p>
<p>Manual sharing sends the prepared text to X through your browser. OAuth 2.0 authorization sends the client ID, callback URL and requested permissions to X in the browser. Server-side token exchange and renewal send the client credentials, authorization code or refresh token to X; the resulting tokens are stored in WordPress. API testing sends authorization information to X; direct publishing also sends the prepared text and, when requested, the featured image. The preview uses WordPress avatar functionality, which may contact the configured avatar service. X processes data under its own terms and privacy policy. Uninstall removes plugin options and post metadata, not posts already published on X.</p>
<p>Official resources: <a href="https://console.x.com/" target="_blank" rel="noopener noreferrer">X Developer Console</a> · <a href="https://docs.x.com/" target="_blank" rel="noopener noreferrer">X API documentation</a> · <a href="https://docs.x.com/forms/billing-support" target="_blank" rel="noopener noreferrer">Billing support</a> · <a href="https://help.x.com/en/using-x/how-to-post" target="_blank" rel="noopener noreferrer">How to post on X</a> · <a href="https://x.com/en/tos" target="_blank" rel="noopener noreferrer">X Terms</a> · <a href="https://x.com/en/privacy" target="_blank" rel="noopener noreferrer">X Privacy Policy</a> · <a href="https://developer.x.com/en/developer-terms/agreement" target="_blank" rel="noopener noreferrer">X Developer Agreement</a>.</p>
<p>For plugin-specific questions, use the <a href="https://wordpress.org/support/plugin/avir-autopost-to-x-ultimate/" target="_blank" rel="noopener noreferrer">WordPress.org plugin support forum</a>. For app approval, billing and account restrictions, contact X.</p>
</section>
</div>
