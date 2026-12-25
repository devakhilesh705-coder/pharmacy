# Aarogya Pharmacy Core 0.3.0

Local development only. Requires WordPress 6.4+ and PHP 8.2+. Tested on a single site with WordPress 7.2, PHP CLI 8.2.12 and MariaDB 10.4.32.

## Foundation

Activate Aarogya Pharmacy Core and the Aarogya Pharmacy theme. Activation grants pharmacy capabilities to administrators and pharmacy managers. It creates missing pages for home, about, drug licence, pharmacist, medicine stock, prices and contact. It preserves existing pages and homepage settings. The theme renders the site root with front-page.php.

Settings live in aarogya_settings. Licence and pharmacist records use non-public post types. Shortcodes display published records without passwords. Review all fields and media before publication. The plugin sets site-wide noindex while active.

## Medicine storage

Activation or the next administrator visit runs the versioned dbDelta installer. Both tables use the current site prefix.

- aarogya_medicines holds one row per SKU with unique SKU and name and generic name indexes.
- aarogya_inventory holds one current row per medicine ID with quantity and UTC update time indexes. Missing inventory means unknown. Zero means out of stock. Price is nullable and in minor currency units per pack.

aarogya_find_medicines() requires aarogya_manage and returns up to 50 rows by literal name prefix. This is an internal read API.

## Medicine Inventory

Use Pharmacy Management → Medicine Inventory. Each SKU identifies one batch. Quantities and low-stock thresholds count packs. Prices use INR per pack. The low-stock default is 10. Expiry alerts start 30 days before expiry, using the WordPress timezone.

Publishing on save replaces a public snapshot in aarogya_published. Exact quantities, SKUs and batch numbers remain private. Past dates are excluded from both public lists. Unchecking publication withdraws the listing. A blank selling price excludes the entry from the price list.

Run composer install in this plugin directory on a new checkout for Excel support. Export first for the CSV or XLSX template. Keep SKU and batch columns as text and use YYYY-MM-DD dates. Import up to 1,000 rows and 2 MB per file. Matching SKUs are rejected unless replacement is selected. Imports and replacements are private by default. Select Publish reviewed entries to publish eligible batches during import. Expired entries and those missing a batch or expiry stay private. Import uses one transaction.

Run php verify.php from this directory for isolated CLI checks using temporary tables.
