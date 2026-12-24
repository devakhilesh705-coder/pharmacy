<?php
/**
 * Private medicine catalogue and current inventory. No public publication here.
 *
 * @package Aarogya
 */

defined( 'ABSPATH' ) || exit;

const AAROGYA_MEDICINE_SCHEMA = '1';

/** Install once per site. Only mark complete after verifying required indexes. */
function aarogya_install_medicines(): bool {
	global $wpdb;

	if ( AAROGYA_MEDICINE_SCHEMA === get_option( 'aarogya_medicine_schema' ) ) {
		return true;
	}

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$catalogue = $wpdb->prefix . 'aarogya_medicines';
	$inventory = $wpdb->prefix . 'aarogya_inventory';
	$collation = $wpdb->get_charset_collate();

	dbDelta(
		"CREATE TABLE $catalogue (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			sku varchar(64) NOT NULL,
			name varchar(191) NOT NULL,
			generic_name varchar(191) NOT NULL DEFAULT '',
			strength varchar(100) NOT NULL DEFAULT '',
			dosage_form varchar(100) NOT NULL DEFAULT '',
			pack_size varchar(100) NOT NULL DEFAULT '',
			updated_at_gmt datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY sku (sku),
			KEY name (name),
			KEY generic_name (generic_name)
		) ENGINE=InnoDB $collation;"
	);
	dbDelta(
		"CREATE TABLE $inventory (
			medicine_id bigint(20) unsigned NOT NULL,
			quantity int(10) unsigned NOT NULL,
			price_minor bigint(20) unsigned DEFAULT NULL,
			updated_at_gmt datetime NOT NULL,
			PRIMARY KEY  (medicine_id),
			KEY quantity (quantity),
			KEY updated_at_gmt (updated_at_gmt)
		) ENGINE=InnoDB $collation;"
	);

	$expected = array(
		$catalogue => array( 'PRIMARY' => 'id', 'sku' => 'sku', 'name' => 'name', 'generic_name' => 'generic_name' ),
		$inventory => array( 'PRIMARY' => 'medicine_id', 'quantity' => 'quantity', 'updated_at_gmt' => 'updated_at_gmt' ),
	);
	foreach ( $expected as $table => $keys ) {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SHOW INDEX FROM %i', $table ) );
		$indexes = array_column( $rows, null, 'Key_name' );
		foreach ( $keys as $key => $column ) {
			if ( ( $indexes[ $key ]->Column_name ?? null ) !== $column ) {
				return false;
			}
		}
		if ( isset( $keys['sku'] ) && (int) $indexes['sku']->Non_unique ) {
			return false;
		}
	}

	update_option( 'aarogya_medicine_schema', AAROGYA_MEDICINE_SCHEMA, false );
	return AAROGYA_MEDICINE_SCHEMA === get_option( 'aarogya_medicine_schema' );
}

/** Upgrade existing active installs without rerunning page creation. */
function aarogya_upgrade_medicines(): void {
	if ( ! current_user_can( 'manage_options' ) || ( AAROGYA_CORE_VERSION === get_option( 'aarogya_core_version' ) && AAROGYA_MEDICINE_SCHEMA === get_option( 'aarogya_medicine_schema' ) ) ) {
		return;
	}
	if ( aarogya_install_medicines() ) {
		update_option( 'aarogya_core_version', AAROGYA_CORE_VERSION );
	} else {
		add_action( 'admin_notices', 'aarogya_medicine_setup_notice' );
	}
}
add_action( 'admin_init', 'aarogya_upgrade_medicines' );

/** Report a failed migration without disclosing database internals. */
function aarogya_medicine_setup_notice(): void {
	wp_admin_notice( __( 'Medicine storage setup failed. Check database permissions and indexes.', 'aarogya' ), array( 'type' => 'error' ) );
}

/** Return up to 50 private records matching a literal medicine name prefix. */
function aarogya_find_medicines( string $prefix ): array {
	global $wpdb;

	if ( ! current_user_can( 'aarogya_manage' ) || AAROGYA_MEDICINE_SCHEMA !== get_option( 'aarogya_medicine_schema' ) ) {
		return array();
	}

	return $wpdb->get_results(
		$wpdb->prepare(
			'SELECT m.*, i.quantity, i.price_minor, i.updated_at_gmt AS inventory_updated_gmt
			FROM %i AS m LEFT JOIN %i AS i ON i.medicine_id = m.id
			WHERE m.name LIKE %s ORDER BY m.name, m.id LIMIT 50',
			$wpdb->prefix . 'aarogya_medicines',
			$wpdb->prefix . 'aarogya_inventory',
			$wpdb->esc_like( trim( $prefix ) ) . '%'
		)
	);
}

