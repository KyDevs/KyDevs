# Classified Ads Export Plugin

A WordPress plugin that allows you to export classified ads with custom fields to RTF format with special formatting codes.

## Features

- **Custom Fields for Posts**: Add classified ad specific fields to regular WordPress posts:
  - `ad_total_price` - Price of the ad
  - `ad_email` - Contact email
  - `ad_website` - Website URL
  - `ad_categories` - Custom ad categories
  - `ad_options` - Formatting options (Bold, Border, Color)

- **RTF Export with Formatting**:
  - Border: Marked with `ß` symbol
  - Color: Marked with `<c>` tag
  - Bold: Applied using RTF bold formatting

- **Admin Export Interface**:
  - Date range picker for filtering posts
  - Category filter dropdown
  - One-click download button

## Installation

1. Upload the `classified-ads-export` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to 'Ads Export' in the admin menu to start exporting

## Usage

### Adding Classified Ad Details to Posts

1. Create or edit a regular WordPress post
2. Scroll down to the "Classified Ad Details" meta box
3. Fill in the custom fields:
   - **Total Price**: Enter the price (numeric value)
   - **Email**: Enter contact email
   - **Website**: Enter website URL
   - **Ad Categories**: Enter custom categories (comma-separated)
   - **Ad Options**: Check any combination of:
     - Bold - Makes the ad title bold in export
     - Border - Adds ß symbol before the ad
     - Color - Adds <c> marker before the ad

4. Assign the post to WordPress categories as needed
5. Publish or update the post

### Exporting Ads to RTF

1. Go to **Ads Export** in the WordPress admin menu
2. Set filter options (optional):
   - **Start Date**: Filter ads from this date onwards
   - **End Date**: Filter ads up to this date
   - **Category**: Select a specific WordPress category
3. Click **Download RTF Export**
4. The RTF file will be downloaded to your computer

## RTF Format Specifications

The exported RTF file includes:

- Header with export date and total ad count
- Each ad contains:
  - Title (with bold if Bold option is checked)
  - Publication date
  - WordPress categories
  - Price, email, website (if provided)
  - Custom ad categories
  - Selected formatting options
  - Post content

**Formatting Codes:**
- `ß` - Indicates the ad has a border
- `<c>` - Indicates the ad uses color
- RTF bold tags - Applied when Bold option is selected

## Technical Details

- **Post Type**: Regular WordPress posts
- **Categories**: Standard WordPress categories
- **Compatible**: WordPress 5.0+
- **PHP Version**: 7.0+

## File Structure

```
classified-ads-export/
├── classified-ads-export.php  # Main plugin file
└── README.md                  # This file
```

## Developer Notes

The plugin uses WordPress standard practices:
- Custom meta boxes for post fields
- Proper nonce verification
- Data sanitization and validation
- Action and filter hooks
- jQuery UI Datepicker for date selection

## Support

For issues or feature requests, please contact the development team.

## License

GPL2 License
