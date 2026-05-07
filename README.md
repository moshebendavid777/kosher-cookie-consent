# Kosher Cookie Consent

Kosher Cookie Consent is a WordPress plugin for showing a cookie consent banner, saving visitor preferences, blocking optional scripts until consent is granted, and updating Google Consent Mode.

## Features

- Cookie banner with Accept All, Reject All, and Customize actions.
- Privacy preferences modal with required and optional cookie categories.
- Admin controls for banner text, modal text, button labels, and category labels.
- Optional Analytics and Marketing category switches.
- Automatic blocking for common analytics and advertising scripts.
- Google Consent Mode defaults and consent updates.
- Consent proof logging in a custom WordPress database table.
- Floating cookie settings button plus `[kosher_cookie_settings]` shortcode.

## Installation

1. Copy the `kosher-cookie-consent` folder into `wp-content/plugins/`.
2. In WordPress admin, go to **Plugins**.
3. Activate **Kosher Cookie Consent**.
4. Go to **Settings > Kosher Cookie Consent** to configure the banner and category options.

## Admin Settings

The settings page controls the text visitors see:

- **Banner Text**: Main message shown in the cookie banner.
- **Accept Button Text**: Button that enables all optional categories.
- **Reject Button Text**: Button that disables all optional categories.
- **Customize Button Text**: Button that opens the preferences modal.
- **Modal Title** and **Modal Description**: Text shown at the top of the preferences modal.
- **Analytics Label** and **Marketing Label**: Visitor-facing names for the optional categories.
- **Save Preferences Button Text**: Button that saves a visitor's custom choices.

## What The Switches Mean

There are two levels of switches.

**Admin switches** decide which categories your site offers to visitors:

- **Enable Analytics** shows or hides the Analytics option in the visitor preferences modal.
- **Enable Marketing** shows or hides the Marketing option in the visitor preferences modal.
- If an admin switch is off, that category is treated as unavailable and matching scripts stay blocked.

**Visitor switches** decide what one visitor personally allows:

- **Accept All** turns on every optional category you enabled in admin.
- **Reject All** turns off every optional category.
- **Save Preferences** stores the exact switches the visitor selected.

The saved choice is stored for 365 days in the `kosher_consent` cookie and mirrored in local storage.

## Cookie Categories

### Necessary

Necessary cookies are always enabled. They cover things the site needs in order to function, such as remembering the consent choice itself, security behavior, sessions, and core WordPress functionality.

Visitors cannot turn Necessary off because the site needs it to work correctly.

### Analytics

Analytics cookies help you understand how visitors use the site. Typical examples are Google Analytics, Google Tag Manager analytics events, page views, traffic sources, and performance reporting.

If the visitor allows Analytics, matching analytics scripts can run. If they do not allow Analytics, matching analytics scripts stay blocked.

### Marketing

Marketing cookies are for advertising and sales measurement. Typical examples are Google Ads, DoubleClick, AdSense-related scripts, retargeting pixels, Meta/Facebook Pixel, conversion tracking, and ad personalization.

If the visitor allows Marketing, matching advertising and conversion scripts can run. If they do not allow Marketing, matching marketing scripts stay blocked.

## Script Blocking

The plugin scans rendered frontend HTML and converts matching optional scripts to inert script tags:

```html
<script type="text/plain" data-category="analytics">
```

The browser does not run those scripts until the visitor grants consent for the matching category. After consent is granted, the plugin restores and runs the script.

Built-in matching includes common patterns for:

- Google Analytics and Google Tag Manager analytics scripts.
- Google Ads, DoubleClick, Google Syndication, and Meta/Facebook Pixel marketing scripts.

Scripts with `data-kosher-skip-blocking="1"` are ignored by the blocker.

## Google Consent Mode

The plugin sets Google Consent Mode defaults in the page head:

- Ad storage, ad user data, ad personalization, and analytics storage start as denied.
- Functionality and security storage start as granted.

When a visitor saves consent:

- Marketing consent controls Google ad-related consent fields.
- Analytics consent controls `analytics_storage`.

## Shortcode

Use this shortcode to place a cookie settings button anywhere in content:

```text
[kosher_cookie_settings]
```

The plugin also renders a floating settings button automatically on the frontend.

## Consent Logging

On activation, the plugin creates a custom database table:

```text
{wp_prefix}_kosher_consent_logs
```

Each saved consent choice logs:

- IP address, when available.
- User agent.
- Normalized consent data.
- UTC timestamp.

## Developer Hooks

Filter settings:

```php
add_filter( 'kosher_cookie_settings', function ( $settings ) {
	return $settings;
} );
```

Filter categories:

```php
add_filter( 'kosher_consent_categories', function ( $categories ) {
	return $categories;
} );
```

Run code before script loading:

```php
add_action( 'kosher_before_scripts_load', function () {
	// Custom logic before the output buffer starts.
} );
```

Frontend JavaScript events and helpers:

- `kosher:beforeScriptsLoad`
- `kosher:consentApplied`
- `window.kosher_setConsent(consent)`
- `window.kosher_getConsent()`
- `window.kosher_applyConsent(consent)`
- `window.kosher_loadScriptsByCategory(consent)`

## Notes

This plugin helps manage consent behavior, but cookie compliance also depends on your site's actual scripts, privacy policy, region, and legal requirements.
