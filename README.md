# Minimal Sell

**Contributors:** oneguy
**Tags:** digital downloads, paypal, portfolio, ecommerce, sell
**Requires at least:** 5.8
**Tested up to:** 6.9
**Requires PHP:** 7.4
**Stable tag:** 1.0.0
**License:** GPLv2 or later
**License URI:** https://www.gnu.org/licenses/gpl-2.0.html

Lightweight digital downloads for portfolio items — PayPal checkout, secure download links, no WooCommerce.

## Description

Sell your photos, illustrations, and digital files directly from your WordPress portfolio — no WooCommerce, no bloat. Just PayPal checkout, secure download links, and a clean experience for you and your buyers.

---

## Features

- **PayPal Checkout** — Accept payments via PayPal and debit/credit cards using the PayPal JS SDK
- **Secure Downloads** — Time-limited, token-based download links with configurable expiry and download count limits
- **Post-Payment State** — Buyers see a download button (instead of buy buttons) until their download limit or expiry is reached
- **License File** — Auto-generated license .txt file included with every purchase, fully customisable from settings
- **2-Column Layout** — Purchase details displayed alongside the buy/download section on the frontend
- **Purchase Details Editor** — Rich text area in the post editor to describe what the buyer gets (resolution, format, license info, etc.)
- **Admin Sales Table** — View all sales with thumbnails, buyer info, transaction IDs, and download counts
- **Sandbox Mode** — Test with PayPal sandbox before going live, with a clear warning banner in settings
- **PayPal Button Colour** — Choose from gold, blue, silver, white, or black
- **Dependency Check** — Graceful notice if the required `portfolio` post type is not registered
- **Mobile Responsive** — Frontend layout stacks cleanly on small screens

## Requirements

- **WordPress** 5.8 or higher
- **PHP** 7.4 or higher
- A theme or plugin that registers a `portfolio` custom post type (e.g. Minimalio Portfolio)
- A **PayPal Business account** with a REST API app created at [developer.paypal.com](https://developer.paypal.com/dashboard/applications/live)

## Installation

1. Upload the `minimal-sell` folder to `/wp-content/plugins/`
2. Activate the plugin through the **Plugins** menu in WordPress
3. Go to **Minimal Sell → Settings** and enter your PayPal Client ID
4. Set the mode to **Sandbox** for testing or **Live** for real payments
5. Edit any portfolio post, check **"Sell This Item"** in the sidebar, set a price, and optionally upload a download file

## Configuration

### Settings (Minimal Sell → Settings)

| Setting | Description |
|---|---|
| **PayPal Mode** | Sandbox (testing) or Live (production) |
| **PayPal Client ID** | Your REST API app Client ID from PayPal Developer Dashboard |
| **PayPal Email** | Your PayPal business email (shown in buyer receipts) |
| **Currency** | Payment currency (USD, EUR, GBP, etc.) |
| **Max Downloads** | Maximum number of times a buyer can download the file (default: 3) |
| **Link Expiry** | Hours before the download link expires (default: 48) |
| **Button Colour** | PayPal button colour on the frontend |
| **License** | Editable license text included as a .txt download with every purchase |

### Per-Post Settings (Portfolio Editor → Sidebar)

- **Enable selling** — Toggle sales on/off for each portfolio item
- **Price** — Set the price for the item
- **Download File** — Optionally upload a specific file; falls back to the featured image

### Purchase Details (Portfolio Editor → Below Content)

A text area where you can describe what the buyer gets — resolution, file format, license terms, etc. Supports HTML formatting. Displayed in a second column next to the buy/download section on the frontend.

## How It Works

1. Visitor sees the **price and PayPal button** on a portfolio post
2. They complete payment via PayPal popup
3. The plugin captures the payment server-side and generates a secure download token
4. A **cookie** stores the token so the download button persists across page refreshes
5. The buyer can download the **file** and **license** until the limits are reached
6. All transactions are logged in the **Sales** admin page

## File Structure

```
minimal-sell/
├── minimal-sell.php              # Main plugin file, activation, includes
├── README.md                       # This file
├── LICENSE                         # GNU GPL v2.0
├── js/
│   └── checkout.js                 # Frontend PayPal SDK integration
└── includes/
    ├── class-msell-settings.php    # Admin settings page & sales table
    ├── class-msell-meta-box.php    # Post editor meta boxes
    ├── class-msell-frontend.php    # Frontend display & script loading
    ├── class-msell-download.php    # Secure file & license download handler
    └── class-msell-ajax.php        # AJAX payment capture handler
```

## Frequently Asked Questions

### Does this require WooCommerce?
No. Minimal Sell is completely standalone.

### What post types does it support?
Currently it works with the `portfolio` custom post type. The post type must be registered by your theme or another plugin.

### Can buyers pay with credit/debit cards?
Yes. PayPal's checkout includes a debit/credit card option alongside the PayPal button.

### What happens if the buyer refreshes the page?
The download button persists via a browser cookie until the download limit or time expiry is reached.

### Is the download file protected?
Yes. Files are served through PHP with token validation — there are no direct URLs to the files.

## Screenshots

1. **Settings page** — Configure PayPal mode, Client ID, currency, download limits, button colour, and license text.

![Settings page](assets/screenshot-1.png)

## Changelog

### 1.0.0
- Initial release
- PayPal checkout with sandbox/live modes
- Secure token-based downloads with expiry and count limits
- Post-payment persistent state with cookie
- Admin sales table with thumbnails
- Configurable PayPal button colour
- License file generation and download
- 2-column frontend layout with purchase details
- Dependency check for portfolio post type
- Sandbox mode warning banner

## License

This plugin is licensed under the [GNU General Public License v2.0](https://www.gnu.org/licenses/gpl-2.0.html) or later.

Copyright (C) 2026 Sriram Govindan

This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
