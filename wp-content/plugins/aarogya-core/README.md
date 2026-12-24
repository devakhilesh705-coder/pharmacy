# Aarogya Pharmacy Core 0.2.0

Local development only. Requires WordPress 6.4+ and PHP 8.2+. Tested on a single site with WordPress 7.2, PHP CLI 8.2.12 and MariaDB 10.4.32.

## Foundation

Activate Aarogya Pharmacy Core and the Aarogya Pharmacy theme. Activation grants pharmacy capabilities to administrators and pharmacy managers. It creates missing pages for home, about, drug licence, pharmacist, medicine stock, prices and contact. It preserves existing pages and homepage settings. The theme renders the site root with front-page.php.

Settings live in aarogya_settings. Licence and pharmacist records use non-public post types. Shortcodes display published records without passwords. Review all fields and media before publication. The plugin sets site-wide noindex while active.

## Medicine storage

Activation or the next administrator visit runs the versioned dbDelta installer. Both tables use the current site prefix.

- aarogya_medicines holds one row per SKU with unique SKU and name and generic name indexes.
- aarogya_inventory holds one current row per medicine ID with quantity and UTC update time indexes. Missing inventory means unknown. Zero means out of stock. Price is nullable and in minor currency units per pack.

aarogya_find_medicines() requires aarogya_manage and returns up to 50 rows by literal name prefix. This is an internal read API. Public stock and prices remain unpublished. No entries are seeded.

## Next module

Build capability and nonce protected editing with validation, SKU uniqueness handling and transactional inventory updates. Enforce medicine references in the write service. Confirm currency and quantity units before importing. Keep reviewed public snapshots separate from working inventory.
