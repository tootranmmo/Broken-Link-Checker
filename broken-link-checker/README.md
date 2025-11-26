# Broken Link Checker

Automatically monitor your WordPress site for broken links and missing images, so you can fix them proactively and protect your SEO.

## Description

Broken Link Checker is a powerful WordPress plugin that automatically scans your website for broken links and missing images. It runs locally on your server, checking all internal and external links in posts, pages, comments, and more. When broken links are detected, you can quickly edit, unlink, or dismiss them directly from the WordPress admin interface.

## Key Features

### Automatic Link Monitoring
- **Comprehensive Scanning**: Scans posts, pages, comments, and custom fields
- **Background Processing**: Runs quietly in the background without slowing down your site
- **Scheduled Checks**: Automatically rechecks links at configurable intervals
- **Real-time Updates**: Immediately scans new or updated content

### Broken Link Detection
- **HTTP Status Monitoring**: Detects 404s, 500s, timeouts, and other error codes
- **Image Validation**: Checks if images exist and are actually images
- **Redirect Detection**: Identifies redirects and warns about redirect chains
- **External & Internal Links**: Monitors both local and external URLs

### Quick Fixes
- **Inline Editing**: Edit broken links directly from the admin interface
- **Bulk Actions**: Fix multiple links at once with bulk edit, dismiss, or delete
- **Unlink Feature**: Remove broken links while keeping the anchor text
- **Dismiss Links**: Mark false positives to exclude them from reports

### Comprehensive Reports
- **Dashboard Widget**: Quick overview of link status on your WordPress dashboard
- **Detailed Link List**: View all links with status, location, and last check time
- **Search & Filter**: Find specific links by URL, status, or type
- **Where Used**: See exactly where each link appears on your site

### Email Notifications
- **Automated Alerts**: Get notified when broken links are detected
- **Customizable Schedule**: Choose daily or weekly notification frequency
- **Configurable Recipients**: Send notifications to any email address

### Advanced Settings
- **Content Type Selection**: Choose which content types to monitor (posts, pages, comments)
- **Exclusion List**: Exclude specific URLs or domains from checking
- **Connection Timeout**: Configure timeout settings for link checking
- **Check Interval**: Set how often links should be rechecked
- **Custom Fields**: Monitor links in custom post meta fields

### SEO Protection
- **Visual Highlighting**: Broken links are highlighted for logged-in editors
- **Nofollow Option**: Automatically add rel="nofollow" to broken links
- **Custom CSS**: Style broken links however you want

### Multisite Support
- **Network Activation**: Activate across all sites in a multisite network
- **Per-Site Management**: Each site maintains its own link database
- **Auto-Activation**: Automatically activates on new sites in the network

### Export & Reporting
- **CSV Export**: Export broken links to CSV format
- **Excel Export**: Generate Excel-compatible spreadsheets
- **PDF Reports**: Create professional PDF reports with statistics
- **Custom Filters**: Export only specific link types or statuses

### WP-CLI Support
- **Command Line Interface**: Manage broken links via WP-CLI
- **Automated Scanning**: `wp blc scan` - Scan content for links
- **Link Checking**: `wp blc check` - Check links for broken status
- **Generate Reports**: `wp blc report --format=csv`
- **Get Statistics**: `wp blc stats` - View link statistics
- **Fix Links**: `wp blc fix <link-id> <new-url>` - Update broken links
- **Bulk Operations**: Perfect for automation and cron jobs

### Webhook Integrations
- **Slack Notifications**: Get alerts in Slack channels
- **Discord Integration**: Receive notifications in Discord
- **Telegram Bot**: Send alerts to Telegram chats
- **Custom Webhooks**: Connect to any webhook-enabled service
- **Daily Summaries**: Automated daily/weekly status reports
- **Real-time Alerts**: Instant notifications when links break

### REST API
- **RESTful Endpoints**: Full REST API for external integrations
- **Get Links**: `GET /wp-json/blc/v1/links`
- **Check Link**: `POST /wp-json/blc/v1/links/{id}/check`
- **Update Link**: `PUT /wp-json/blc/v1/links/{id}`
- **Get Statistics**: `GET /wp-json/blc/v1/stats`
- **Authentication**: WordPress REST API authentication
- **Third-party Integration**: Connect with external monitoring tools

### Internationalization
- **Multi-language Support**: Fully translatable
- **Vietnamese Translation**: Built-in Vietnamese language pack
- **Translation Ready**: POT files included for easy translation
- **RTL Support**: Right-to-left language compatible

## Installation

1. Download the plugin files
2. Upload the `broken-link-checker` folder to `/wp-content/plugins/`
3. Activate the plugin through the 'Plugins' menu in WordPress
4. Go to **Link Checker** > **Settings** to configure the plugin

## Usage

### Viewing Broken Links

1. Navigate to **Link Checker** in the WordPress admin menu
2. View broken links, sorted by status
3. Use filters to show all links, broken links, or dismissed links
4. Search for specific URLs using the search box

### Fixing Broken Links

**Edit a Link:**
1. Click the "Edit" button next to a broken link
2. Enter the new URL
3. Click "Save" to update all instances of that link

**Unlink:**
1. Click the "Unlink" button to remove the link while keeping the text
2. Confirm the action

**Dismiss:**
1. Click "Dismiss" to mark a link as false positive
2. Dismissed links won't appear in broken link reports

**Bulk Actions:**
1. Select multiple links using checkboxes
2. Choose an action (Recheck, Dismiss, Delete)
3. Click "Apply"

### Configuring Settings

Navigate to **Link Checker** > **Settings** to configure:

**General Settings:**
- Enable/disable link checking
- Set check interval (hours between checks)

**Content Types:**
- Choose which content to scan (posts, pages, comments)
- Enable image checking

**Display & SEO:**
- Enable broken link highlighting for editors
- Customize CSS for broken links
- Add nofollow to broken links

**Email Notifications:**
- Enable email notifications
- Set notification email address
- Choose notification frequency

**Advanced:**
- Set connection timeout
- Add URLs to exclusion list (one per line)
- Use wildcards (*) for pattern matching

## Database Structure

The plugin creates three tables:

- `wp_blc_links`: Stores unique links and their status
- `wp_blc_instances`: Tracks where each link appears
- `wp_blc_synch`: Records which content has been scanned

## Local Engine

The plugin runs entirely on your server:
- No external services or API calls required
- All data stays on your server
- Uses WordPress HTTP API for link checking
- Respects WordPress proxy settings

## Performance

The plugin is designed to be lightweight:
- Background scanning spreads load over time
- Small batches processed on each page load
- Configurable limits to prevent server overload
- Efficient database queries with proper indexing

## WP-CLI Commands

The plugin provides comprehensive WP-CLI support for automation:

```bash
# Scan content for links
wp blc scan
wp blc scan --limit=50
wp blc scan --type=post

# Check links for broken status
wp blc check
wp blc check --limit=100
wp blc check --recheck-broken

# Generate reports
wp blc report
wp blc report --format=csv
wp blc report --format=csv --output=broken-links.csv
wp blc report --format=json --output=report.json

# View statistics
wp blc stats

# Fix broken links
wp blc fix <link-id> <new-url>
wp blc fix 123 https://example.com/new-page

# Unlink broken links
wp blc unlink <link-id>

# Clear all data
wp blc clear --yes
```

## REST API Endpoints

Access broken link data via REST API:

```bash
# Get all links
GET /wp-json/blc/v1/links
GET /wp-json/blc/v1/links?broken=1&limit=50

# Get single link
GET /wp-json/blc/v1/links/123

# Check a link
POST /wp-json/blc/v1/links/123/check

# Update a link
PUT /wp-json/blc/v1/links/123
{
  "url": "https://example.com/new-url"
}

# Delete a link
DELETE /wp-json/blc/v1/links/123

# Get statistics
GET /wp-json/blc/v1/stats

# Start scan
POST /wp-json/blc/v1/scan
{
  "limit": 10
}
```

**Authentication:**
All REST API endpoints require WordPress authentication. You can use:
- Application Passwords
- OAuth tokens
- Cookie authentication (for same-site requests)

## Webhook Configuration

Configure webhooks in Settings to receive real-time notifications:

**Slack:**
1. Create an incoming webhook in your Slack workspace
2. Copy the webhook URL
3. Paste it in Settings > Webhooks > Slack Webhook URL

**Discord:**
1. Go to your Discord server settings
2. Create a webhook in the desired channel
3. Copy the webhook URL
4. Paste it in Settings > Webhooks > Discord Webhook URL

**Telegram:**
1. Create a bot using @BotFather
2. Get your bot token
3. Get your chat ID (use @userinfobot)
4. Enter both in Settings > Webhooks

**Custom Webhooks:**
Send JSON payloads to any webhook endpoint. Payload format:
```json
{
  "event": "broken_link_detected",
  "timestamp": "2024-01-01T00:00:00Z",
  "site": {
    "name": "Your Site Name",
    "url": "https://yoursite.com"
  },
  "link": {
    "url": "https://broken-url.com",
    "http_code": 404,
    "status_text": "Not Found"
  },
  "found_in": [...]
}
```

## Requirements

- WordPress 5.0 or higher
- PHP 7.2 or higher
- MySQL 5.6 or higher
- WP-CLI (optional, for CLI commands)

## Frequently Asked Questions

**Q: Will this plugin slow down my site?**
A: No, the plugin performs checks in the background and processes links in small batches to avoid impacting site performance.

**Q: How often are links checked?**
A: By default, links are rechecked every 72 hours. You can adjust this in the settings.

**Q: Can I exclude certain URLs from being checked?**
A: Yes, you can add URLs or patterns to the exclusion list in the Advanced Settings.

**Q: Does it work with custom post types?**
A: Yes, the plugin scans all public post types by default.

**Q: Is it compatible with page builders?**
A: Yes, the plugin scans the final rendered HTML content, so it works with most page builders.

**Q: Can I check links manually?**
A: Yes, you can recheck individual links or use bulk actions to recheck multiple links at once.

**Q: Does it support multisite?**
A: Yes, the plugin fully supports WordPress multisite installations.

## Changelog

### 1.0.0
- Initial release
- Automatic link monitoring for posts, pages, and comments
- Broken link detection with HTTP status codes
- Image validation and broken image alerts
- Inline link editing, unlinking, and dismissing
- Dashboard widget for quick overview
- Email notification system
- Multisite support with network-wide activation
- Comprehensive admin interface
- Search and filter capabilities
- Bulk actions
- Customizable settings with extensive options
- **Export & Reporting**: CSV, Excel, and PDF export functionality
- **WP-CLI Commands**: Full command-line interface support
- **Webhook Integrations**: Slack, Discord, Telegram, and custom webhooks
- **REST API**: Complete RESTful API endpoints
- **Internationalization**: Vietnamese translation included
- **Performance Dashboard**: Advanced statistics and analytics
- **SEO Protection**: Custom CSS and nofollow options

## Support

For bug reports and feature requests, please visit:
https://github.com/tootranmmo/Broken-Link-Checker/issues

## License

This plugin is licensed under the GPL v2 or later.

## Credits

Developed by TooTranMMO

## Privacy

This plugin:
- Does not collect any user data
- Does not send data to external servers
- Stores link data only in your WordPress database
- Makes HTTP requests only to check the links found on your site
