<?php
/**
 * Plugin Name: Siculotech Conta Venduti for WooCommerce
 * Description: Displays real WooCommerce product sales counts on single product pages, shop catalog grids, and Wishlist lists.
 * Version: 1.0.1
 * Author: siculotech
 * License: GPLv2 or later
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 7.0
 * WC tested up to: 9.5
 * Text Domain: siculotech-conta-venduti-for-woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SICUCV_VERSION', '1.0.1' );
define( 'SICUCV_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SICUCV_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Verifica se WooCommerce e le funzioni principali sono disponibili.
 *
 * @return bool
 */
function sicucv_is_wc_ready() {
	return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' );
}

/**
 * Restituisce l'icona SVG della borsa della spesa (inline, leggera e senza dipendenze).
 *
 * @return string
 */
function sicucv_get_bag_icon_svg() {
	return '<svg class="sicucv-icon" width="12" height="12" viewBox="0 0 448 512" fill="currentColor" aria-hidden="true" focusable="false"><path d="M160 112c0-35.3 28.7-64 64-64s64 28.7 64 64v48H160V112zm-48 48H48c-26.5 0-48 21.5-48 48V416c0 53 43 96 96 96H352c53 0 96-43 96-96V208c0-26.5-21.5-48-48-48H336V112C336 50.1 285.9 0 224 0S112 50.1 112 112v48zm24 48a24 24 0 1 1 0 48 24 24 0 1 1 0-48zm152 24a24 24 0 1 1 48 0 24 24 0 1 1 -48 0z"/></svg>';
}

/**
 * Determina se il CSS frontend serve nella pagina corrente.
 *
 * @return bool
 */
function sicucv_should_enqueue_frontend_assets() {
	if ( is_admin() || ! sicucv_is_wc_ready() ) {
		return false;
	}

	if ( is_product() || is_shop() || is_product_taxonomy() ) {
		return true;
	}

	$post = get_post();
	if ( $post instanceof WP_Post && ! empty( $post->post_content ) ) {
		$shortcodes = array(
			'sicuwiba_saved_affiliate_products',
			'sicuwiba_user_wishlist',
			'sicuwiba_saved_affiliate_products_custom',
			'sicuwiba_user_wishlist_custom',
			'sicuwiba_top_wishlist_products',
		);

		foreach ( $shortcodes as $tag ) {
			if ( has_shortcode( $post->post_content, $tag ) ) {
				return true;
			}
		}
	}

	return false;
}

/**
 * Dichiara compatibilità con WooCommerce HPOS (High-Performance Order Storage).
 */
add_action( 'before_woocommerce_init', 'sicucv_declare_hpos_compatibility' );
function sicucv_declare_hpos_compatibility() {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
}

/**
 * Carica il file CSS del plugin (assets/frontend.css) solo dove necessario.
 */
add_action( 'wp_enqueue_scripts', 'sicucv_enqueue_assets' );
function sicucv_enqueue_assets() {
	if ( ! sicucv_should_enqueue_frontend_assets() ) {
		return;
	}

	$css_file = SICUCV_PLUGIN_DIR . 'assets/frontend.css';
	$css_ver  = file_exists( $css_file ) ? (string) filemtime( $css_file ) : SICUCV_VERSION;

	wp_enqueue_style(
		'sicucv-frontend',
		SICUCV_PLUGIN_URL . 'assets/frontend.css',
		array(),
		$css_ver
	);
}

/**
 * Sincronizza total_sales -> _sicucv_contatore_venduti per un singolo prodotto
 * senza alterare o cancellare metadati personalizzati esistenti.
 *
 * @param int $product_id ID del prodotto.
 */
function sicucv_sync_prodotto( $product_id ) {
	if ( ! sicucv_is_wc_ready() ) {
		return;
	}

	$product_id = absint( $product_id );
	if ( ! $product_id || get_post_type( $product_id ) !== 'product' ) {
		return;
	}

	$product = wc_get_product( $product_id );
	if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
		return;
	}

	$total_sales = absint( $product->get_total_sales() );
	update_post_meta( $product_id, '_sicucv_contatore_venduti', $total_sales );
}

add_action( 'woocommerce_update_product', 'sicucv_sync_prodotto', 10, 1 );
add_action( 'woocommerce_new_product', 'sicucv_sync_prodotto', 10, 1 );

/**
 * Aggiorna il contatore al cambio di stato di un ordine.
 *
 * @param int      $order_id   ID ordine.
 * @param string   $old_status Vecchio stato.
 * @param string   $new_status Nuovo stato.
 * @param WC_Order $order      Oggetto ordine.
 */
add_action( 'woocommerce_order_status_changed', 'sicucv_sync_su_ordine', 10, 4 );
function sicucv_sync_su_ordine( $order_id, $old_status, $new_status, $order ) {
	if ( ! sicucv_is_wc_ready() || ! $order || ! is_a( $order, 'WC_Order' ) ) {
		return;
	}

	$paid     = array( 'processing', 'completed' );
	$was_paid = in_array( $old_status, $paid, true );
	$is_paid  = in_array( $new_status, $paid, true );

	if ( $was_paid === $is_paid ) {
		return;
	}

	foreach ( $order->get_items() as $item ) {
		if ( is_callable( array( $item, 'get_product_id' ) ) ) {
			$pid = absint( $item->get_product_id() );
			if ( $pid ) {
				sicucv_sync_prodotto( $pid );
			}
		}
	}
}

/**
 * Recupera il numero di vendite reali di un prodotto.
 *
 * @param int $product_id ID prodotto.
 * @return int
 */
function sicucv_get_venduti_count( $product_id ) {
	$product_id = absint( $product_id );
	if ( ! $product_id ) {
		return 0;
	}

	$venduti = absint( get_post_meta( $product_id, '_sicucv_contatore_venduti', true ) );

	if ( 0 === $venduti && sicucv_is_wc_ready() ) {
		$product = wc_get_product( $product_id );
		if ( $product && is_a( $product, 'WC_Product' ) ) {
			$venduti = absint( $product->get_total_sales() );
		}
	}

	return $venduti;
}

/**
 * Mostra il contatore nella pagina singola del prodotto.
 */
add_action( 'woocommerce_single_product_summary', 'sicucv_mostra_singolo', 31 );
function sicucv_mostra_singolo() {
	if ( ! sicucv_is_wc_ready() ) {
		return;
	}

	global $product;
	if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
		return;
	}

	$venduti = sicucv_get_venduti_count( $product->get_id() );
	if ( $venduti <= 0 ) {
		return;
	}

	$classe = $product->is_type( 'variable' ) ? 'sicucv-venduti-variable' : 'sicucv-venduti-simple';

	printf(
		'<div class="sicucv-venduti %1$s"><span class="sicucv-venduti-item"><strong>%2$s %3$s <span class="sicucv-venduti-num">%4$s</span></strong></span></div>',
		esc_attr( $classe ),
		sicucv_get_bag_icon_svg(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static trusted SVG markup.
		esc_html__( 'Venduti', 'siculotech-conta-venduti-for-woocommerce' ),
		esc_html( number_format_i18n( $venduti ) )
	);
}

/**
 * Mostra il contatore nella griglia prodotti del catalogo.
 */
add_action( 'woocommerce_after_shop_loop_item_title', 'sicucv_mostra_griglia', 15 );
function sicucv_mostra_griglia() {
	if ( ! sicucv_is_wc_ready() ) {
		return;
	}

	global $product;
	if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
		return;
	}

	$venduti = sicucv_get_venduti_count( $product->get_id() );
	if ( $venduti <= 0 ) {
		return;
	}

	printf(
		'<div class="sicucv-venduti-griglia"><span class="sicucv-venduti-griglia-text">%1$s %2$s %3$s</span></div>',
		sicucv_get_bag_icon_svg(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static trusted SVG markup.
		esc_html__( 'Venduti', 'siculotech-conta-venduti-for-woocommerce' ),
		esc_html( number_format_i18n( $venduti ) )
	);
}

/**
 * Inietta il contatore venduti negli shortcode delle liste Wishlist.
 *
 * @param string $output Output HTML dello shortcode.
 * @param string $tag    Nome dello shortcode.
 * @param array  $attr   Attributi dello shortcode.
 * @param array  $m      Match regex.
 * @return string
 */
add_filter( 'do_shortcode_tag', 'sicucv_inietta_venduti_nelle_liste', 10, 4 );
function sicucv_inietta_venduti_nelle_liste( $output, $tag, $attr, $m ) {
	if ( ! is_string( $output ) || '' === $output ) {
		return $output;
	}

	$target_tags = array(
		'sicuwiba_saved_affiliate_products',
		'sicuwiba_user_wishlist',
		'sicuwiba_saved_affiliate_products_custom',
		'sicuwiba_user_wishlist_custom',
		'sicuwiba_top_wishlist_products',
	);

	if ( ! in_array( $tag, $target_tags, true ) ) {
		return $output;
	}

	if ( false === strpos( $output, 'top-wishlist-item' ) ) {
		return $output;
	}

	$updated = preg_replace_callback(
		'/<li class="top-wishlist-item"[^>]*data-product-id="(\d+)"[^>]*>.*?<\/li>/s',
		function ( $matches ) {
			$full_li = $matches[0];
			$pid     = absint( $matches[1] );
			$venduti = sicucv_get_venduti_count( $pid );

			if ( $venduti <= 0 || false !== strpos( $full_li, 'top-wishlist-sold' ) ) {
				return $full_li;
			}

			$sold_html = sprintf(
				'<div class="sicucv-wishlist-sold-count top-wishlist-sold-count">%1$s %2$s %3$s</div>',
				sicucv_get_bag_icon_svg(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static trusted SVG markup.
				esc_html__( 'Venduti', 'siculotech-conta-venduti-for-woocommerce' ),
				esc_html( number_format_i18n( $venduti ) )
			);

			if ( false !== strpos( $full_li, 'top-wishlist-meta' ) ) {
				$replaced = preg_replace(
					'/<\/div>\s*<\/div>\s*<\/li>/s',
					'</div>' . $sold_html . '</div></li>',
					$full_li,
					1
				);
				return is_string( $replaced ) ? $replaced : $full_li;
			}

			$replaced = preg_replace(
				'/(<\/a>)(\s*)(<\/div>)/s',
				'$1' . $sold_html . '$3',
				$full_li,
				1
			);
			return is_string( $replaced ) ? $replaced : $full_li;
		},
		$output
	);

	return is_string( $updated ) ? $updated : $output;
}

/**
 * Inizializza il contatore per un prodotto duplicato senza cancellare dati manuali.
 *
 * @param WC_Product $dup  Prodotto duplicato.
 * @param WC_Product $orig Prodotto originale.
 */
add_action( 'woocommerce_product_duplicate', 'sicucv_reset_copia', 10, 2 );
function sicucv_reset_copia( $dup, $orig ) {
	if ( is_a( $dup, 'WC_Product' ) ) {
		update_post_meta( $dup->get_id(), '_sicucv_contatore_venduti', 0 );
	}
}

/**
 * Sincronizzazione iniziale a lotti (batch da 100) per evitare sovraccarico su cataloghi grandi.
 */
add_action( 'admin_init', 'sicucv_sync_iniziale_batch' );
function sicucv_sync_iniziale_batch() {
	if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() || ! sicucv_is_wc_ready() ) {
		return;
	}

	if ( '1' === get_option( 'sicucv_sync_fatto' ) ) {
		return;
	}

	$offset = absint( get_option( 'sicucv_sync_offset', 0 ) );
	$batch  = 100;

	$ids = get_posts(
		array(
			'post_type'      => 'product',
			'posts_per_page' => $batch,
			'offset'         => $offset,
			'fields'         => 'ids',
			'post_status'    => 'any',
			'orderby'        => 'ID',
			'order'          => 'ASC',
		)
	);

	if ( empty( $ids ) ) {
		update_option( 'sicucv_sync_fatto', '1' );
		delete_option( 'sicucv_sync_offset' );
		return;
	}

	foreach ( $ids as $pid ) {
		sicucv_sync_prodotto( $pid );
	}

	update_option( 'sicucv_sync_offset', $offset + count( $ids ) );
}