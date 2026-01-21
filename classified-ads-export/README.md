# Classified Ads Export System

A complete WordPress plugin for managing classified ads with weekly exports to RTF format for print publishing.

## Features

### User Submission
- Frontend form for submitting classified ads
- Category selection (single category per ad)
- Formatting options: Bold, Border, Highlight with color
- Cost calculation based on weeks and formatting
- Email and website contact information (optional)
- Automatic email notifications to admin

### Admin Management
- Approval queue for pending ads
- Preview functionality before approval
- Edit ad details and meta information
- Payment status tracking
- Automatic date and cost calculations

### Export System
- Generate RTF exports for print publishing
- Filter by date and category
- Random ordering of ads in export
- Formatting markers for InDesign processing:
  - Bold text support
  - Border marker (ß character)
  - Highlight marker (<c> with color)
- Export history with download archive
- One-click download from history

### Automation
- Daily cron job to expire old ads
- Automatic status updates
- Scheduled ad publication based on date ranges

## Installation

1. Upload the `classified-ads-export` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Default categories will be created automatically
4. Visit the "Classified Ads" menu to start managing ads

## Usage

### Frontend Submission

Add the submission form to any page using the shortcode:

```
[classified_ad_form]
```

### Admin Workflow

1. **Review Pending Ads**: Go to Classified Ads > Pending Approval
2. **Preview Ad**: Click preview to see formatted ad
3. **Edit if Needed**: Click edit to modify details
4. **Mark as Paid**: Update payment status
5. **Approve**: Click approve to publish the ad

### Generating Exports

1. Go to **Classified Ads > Export Ads**
2. Select the **Issue Date** (ads active on this date will be included)
3. Choose a **Category** or select "All Categories"
4. Click **Generate & Download RTF Export**
5. The RTF file will download and be saved to export history

### Export History

All exports are automatically archived and can be re-downloaded from the Export History table.

Files are stored in: `/wp-content/uploads/classified-exports/`

## Pricing Structure

- **Base Rate**: $20 per week
- **Bold Text**: +$2 (applies to entire ad)
- **Border**: +$3 (marked with ß in export)
- **Highlight**: +$5 (marked with <c> in export, includes color)

## Categories

Default categories included:
- 4-Footers, Feed, Fowl & Farm
- Deals On Wheels
- Garage Sales
- Help Wanted
- Homes, Parcels & Property
- Miscellaneous
- Rentals
- Services
- Sports & Recreation
- Tools & Equipment

You can add/edit categories at: Classified Ads > Categories

## Post Meta Fields

Each classified ad stores the following meta data:

### Contact Information
- `ad_email` - Contact email (optional)
- `ad_website` - Website URL (optional)

### Formatting Options
- `ad_bold` - Bold text (boolean)
- `ad_border` - Add border (boolean)
- `ad_highlight` - Highlight ad (boolean)
- `ad_highlight_color` - Highlight color (string)

### Scheduling
- `ad_weeks_purchased` - Number of weeks (1-20)
- `ad_start_date` - Start date (Y-m-d)
- `ad_end_date` - End date (calculated)

### Status
- `ad_status` - pending | approved | expired
- `ad_payment_status` - pending | paid

### Financial
- `ad_total_cost` - Total cost (calculated)

## RTF Export Format

The RTF export includes:

```
TITLE: Content text. Email: email@example.com. Website: https://site.com. ß <c> yellow
```

- **Bold**: Entire ad wrapped in `\b` tags if bold option selected
- **Border**: ß character (Unicode 223) appended
- **Highlight**: `<c>` marker with color name appended

These markers are designed for InDesign processing scripts.

## Cron Jobs

The plugin schedules a daily cron job (`cae_check_expired_ads`) that:
- Runs once per day
- Finds ads where `ad_end_date < today`
- Changes `ad_status` to 'expired'
- Changes `post_status` to 'draft'

## Developer Notes

### Custom Post Type
- Type: `classified_ad`
- Public: Yes
- Supports: title, editor
- REST API: Enabled

### Taxonomy
- Name: `ad_category`
- Hierarchical: No
- Attached to: `classified_ad`

### Hooks Available

```php
// Modify ads query for export
add_filter('cae_export_query_args', function($args, $issue_date, $category) {
    // Modify $args
    return $args;
}, 10, 3);

// Modify RTF output
add_filter('cae_rtf_content', function($rtf, $ads) {
    // Modify $rtf
    return $rtf;
}, 10, 2);

// After export generated
add_action('cae_export_generated', function($export_data) {
    // Do something with export data
}, 10, 1);
```

### Functions

- `cae_get_ads_for_export($issue_date, $category)` - Get ads for export
- `cae_generate_rtf_export($ads)` - Generate RTF from ads array
- `cae_escape_rtf($text)` - Escape RTF special characters

## File Structure

```
classified-ads-export/
├── classified-ads-export.php (Main plugin file)
├── includes/
│   ├── post-types.php (CPT & taxonomy registration)
│   ├── admin-pages.php (Admin interfaces)
│   ├── export-handler.php (Export logic)
│   └── form-handler.php (Frontend submission)
├── assets/
│   ├── css/
│   │   └── admin-styles.css
│   └── js/
│       ├── admin-scripts.js
│       └── frontend-scripts.js
├── templates/
│   └── submission-form.php
└── README.md
```

## Requirements

- WordPress 5.0 or higher
- PHP 7.2 or higher
- MySQL 5.6 or higher

## Support

For issues, feature requests, or questions, please contact support or create an issue in the project repository.

## License

GPL v2 or later

## Changelog

### Version 1.0.0
- Initial release
- Frontend submission form
- Admin approval system
- RTF export with formatting
- Export history and archive
- Automatic expiration cron
- Payment tracking
- 10 default categories
