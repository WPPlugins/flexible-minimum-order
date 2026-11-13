<?php
/**
 * URL Transliterator service.
 *
 * Scans site URLs for Cyrillic characters and transliterates them into
 * Latin-safe slugs. Used by both the admin screen and the AJAX layer.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Service class for URL transliteration.
 */
class Flexmior_Url_Transliterator {

	/**
	 * Upper bound for one site-wide scan. The scan runs from cron and used to pull
	 * every post row at once, then call get_permalink() per row — on a large catalogue
	 * that exhausted the time limit part-way through and left the site half-renamed.
	 */
	const SCAN_LIMIT = 2000;

	const CRON_HOOK = 'flexmior_auto_scan_urls';

	/**
	 * Shared instance (lazy initialised).
	 *
	 * @var Flexmior_Url_Transliterator|null
	 */
	private static $instance = null;

	/**
	 * Retrieve the shared instance.
	 *
	 * @return Flexmior_Url_Transliterator
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register WordPress hooks used by the transliterator.
	 */
	public function register() {
		add_action( 'init', array( $this, 'init_auto_scan_schedule' ) );
		add_action( self::CRON_HOOK, array( $this, 'auto_scan_and_transliterate' ) );
	}

	/**
	 * Scan all public posts, pages, and terms for Cyrillic characters.
	 *
	 * @return array List of URLs with their transliterated form.
	 */
	public function scan_site_urls() {
		$found_urls = array();
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin-only bulk scan; results are used immediately and not suitable for object cache.
		$posts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_name, post_title, post_type, post_status
            FROM {$wpdb->posts}
            WHERE post_type NOT IN (
                'revision', 'nav_menu_item', 'custom_css', 'customize_changeset',
                'oembed_cache', 'user_request', 'wp_block', 'wp_template',
                'wp_template_part', 'wp_global_styles', 'wp_navigation',
                'attachment', 'shop_order', 'shop_order_refund', 'shop_coupon',
                'scheduled-action', 'wc_order_coupon', 'wc_order_fee',
                'wc_order_tax', 'wc_order_shipping'
            )
            AND post_status NOT IN ('auto-draft', 'trash')
            AND post_name != ''
            ORDER BY ID ASC
            LIMIT %d",
				self::SCAN_LIMIT
			)
		);

		foreach ( $posts as $post ) {
			if ( in_array( $post->post_status, array( 'draft', 'pending', 'future' ), true ) ) {
				$permalink = get_preview_post_link( $post->ID );
			} else {
				$permalink = get_permalink( $post->ID );
			}

			if ( ! $permalink ) {
				continue;
			}

			if ( ! $this->has_cyrillic_anywhere( $permalink, $post->post_name, $post->post_title ) ) {
				continue;
			}

			$transliterated = $this->transliterate_url( $permalink );
			if ( $transliterated !== $permalink ) {
				$found_urls[] = array(
					'original'       => $permalink,
					'transliterated' => $transliterated,
					'status'         => $post->post_status,
					'type'           => $post->post_type,
				);
			}
		}

		// Scan public taxonomies.
		$taxonomies = get_taxonomies( array( 'public' => true ), 'names' );
		foreach ( $taxonomies as $taxonomy ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
				)
			);
			if ( is_wp_error( $terms ) ) {
				continue;
			}

			foreach ( $terms as $term ) {
				$term_link = get_term_link( $term );
				if ( is_wp_error( $term_link ) ) {
					continue;
				}
				if ( ! $this->has_cyrillic_anywhere( $term_link, $term->slug, isset( $term->name ) ? $term->name : '' ) ) {
					continue;
				}
				$transliterated = $this->transliterate_url( $term_link );
				if ( $transliterated !== $term_link ) {
					$found_urls[] = array(
						'original'       => $term_link,
						'transliterated' => $transliterated,
					);
				}
			}
		}

		// Deduplicate.
		$unique = array();
		$seen   = array();
		foreach ( $found_urls as $data ) {
			if ( ! in_array( $data['original'], $seen, true ) ) {
				$unique[] = $data;
				$seen[]   = $data['original'];
			}
		}
		return $unique;
	}

	/**
	 * Check whether URL, slug, or title contain Cyrillic.
	 *
	 * @param string $url   The URL.
	 * @param string $slug  Slug (post_name or term slug).
	 * @param string $label Title or term name.
	 * @return bool
	 */
	protected function has_cyrillic_anywhere( $url, $slug, $label ) {
		$candidates = array( $url, urldecode( $url ), $slug, urldecode( $slug ), $label );
		$parsed     = wp_parse_url( $url );
		if ( isset( $parsed['path'] ) ) {
			$candidates[] = $parsed['path'];
			$candidates[] = urldecode( $parsed['path'] );
		}
		foreach ( $candidates as $candidate ) {
			if ( '' !== (string) $candidate && preg_match( '/[А-Яа-я]/u', $candidate ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Transliterate a full URL.
	 *
	 * @param string $url The URL to transliterate.
	 * @return string
	 */
	public function transliterate_url( $url ) {
		if ( empty( $url ) ) {
			return $url;
		}

		$parsed = wp_parse_url( $url );
		if ( ! $parsed || ! isset( $parsed['path'] ) ) {
			return $url;
		}

		$decoded_path = urldecode( $parsed['path'] );
		if ( ! preg_match( '/[А-Яа-я]/u', $decoded_path ) ) {
			return $url;
		}

		$segments             = explode( '/', trim( $decoded_path, '/' ) );
		$transliterated_parts = array();
		foreach ( $segments as $segment ) {
			if ( '' === $segment ) {
				continue;
			}
			$t = $this->transliterate_text( $segment );
			$t = preg_replace( '/[^a-zA-Z0-9\-]/', '-', $t );
			$t = preg_replace( '/-+/', '-', $t );
			$t = trim( $t, '-' );
			$t = strtolower( $t );
			if ( '' !== $t ) {
				$transliterated_parts[] = $t;
			}
		}

		$new_path = '/' . implode( '/', $transliterated_parts ) . '/';
		$scheme   = isset( $parsed['scheme'] ) ? $parsed['scheme'] . '://' : '';
		$host     = isset( $parsed['host'] ) ? $parsed['host'] : '';
		$port     = isset( $parsed['port'] ) ? ':' . $parsed['port'] : '';
		$query    = isset( $parsed['query'] ) ? '?' . $parsed['query'] : '';
		$fragment = isset( $parsed['fragment'] ) ? '#' . $parsed['fragment'] : '';

		return $scheme . $host . $port . $new_path . $query . $fragment;
	}

	/**
	 * Transliterate a Cyrillic text string into Latin characters.
	 *
	 * @param string $text Text to transliterate.
	 * @return string
	 */
	public function transliterate_text( $text ) {
		if ( empty( $text ) ) {
			return $text;
		}

		$custom_mappings  = (array) get_option( 'flexmior_custom_mappings', array() );
		$default_mappings = array(
			'А' => 'A',
			'а' => 'a',
			'Б' => 'B',
			'б' => 'b',
			'В' => 'V',
			'в' => 'v',
			'Г' => 'G',
			'г' => 'g',
			'Д' => 'D',
			'д' => 'd',
			'Е' => 'E',
			'е' => 'e',
			'Ж' => 'Zh',
			'ж' => 'zh',
			'З' => 'Z',
			'з' => 'z',
			'И' => 'I',
			'и' => 'i',
			'Й' => 'Y',
			'й' => 'y',
			'К' => 'K',
			'к' => 'k',
			'Л' => 'L',
			'л' => 'l',
			'М' => 'M',
			'м' => 'm',
			'Н' => 'N',
			'н' => 'n',
			'О' => 'O',
			'о' => 'o',
			'П' => 'P',
			'п' => 'p',
			'Р' => 'R',
			'р' => 'r',
			'С' => 'S',
			'с' => 's',
			'Т' => 'T',
			'т' => 't',
			'У' => 'U',
			'у' => 'u',
			'Ф' => 'F',
			'ф' => 'f',
			'Х' => 'H',
			'х' => 'h',
			'Ц' => 'Ts',
			'ц' => 'ts',
			'Ч' => 'Ch',
			'ч' => 'ch',
			'Ш' => 'Sh',
			'ш' => 'sh',
			'Щ' => 'Sht',
			'щ' => 'sht',
			'Ъ' => 'A',
			'ъ' => 'a',
			'Ь' => 'Y',
			'ь' => 'y',
			'Ю' => 'Yu',
			'ю' => 'yu',
			'Я' => 'Ya',
			'я' => 'ya',
		);

		$mappings = array_merge( $default_mappings, $custom_mappings );
		return strtr( $text, $mappings );
	}

	/**
	 * Apply transliteration to a list of URLs (updates post/term slugs).
	 *
	 * @param array $urls Original URLs.
	 * @return int Number of items successfully updated.
	 */
	/**
	 * Record a 301 from the old URL to the new one in the plugin's own Redirects
	 * table, so a transliterated slug does not turn every indexed link into a 404.
	 *
	 * Silently does nothing if the Redirects table is not present.
	 *
	 * @param string $old_url Absolute URL before the rename.
	 * @param string $new_url Absolute URL after the rename.
	 * @return void
	 */
	private function remember_redirect( $old_url, $new_url ) {
		if ( ! $old_url || ! $new_url || $old_url === $new_url ) {
			return;
		}

		$source = wp_parse_url( $old_url, PHP_URL_PATH );
		$target = wp_parse_url( $new_url, PHP_URL_PATH );
		if ( ! $source || ! $target || $source === $target ) {
			return;
		}

		$source = '/' . trim( $source, '/' );
		$target = '/' . trim( $target, '/' );

		global $wpdb;
		$table = esc_sql( $wpdb->prefix . 'flexmior_redirects' );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
			return;
		}

		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `{$table}` WHERE source_url = %s LIMIT 1", $source ) );
		if ( $exists ) {
			return;
		}

		$wpdb->insert(
			$wpdb->prefix . 'flexmior_redirects',
			array(
				'source_url'    => $source,
				'target_url'    => $target,
				'redirect_type' => 301,
				'enabled'       => 1,
			),
			array( '%s', '%s', '%d', '%d' )
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		// The front end serves redirects from a cached map; drop it so the new rule applies.
		delete_transient( 'flexmior_redirect_map' );
	}

	public function apply_manual_transliteration( $urls ) {
		$count = 0;
		foreach ( $urls as $url ) {
			$parsed = wp_parse_url( $url );
			if ( ! $parsed || ! isset( $parsed['path'] ) ) {
				continue;
			}

			$post_id = url_to_postid( $url );
			if ( $post_id ) {
				$transliterated      = $this->transliterate_url( $url );
				$transliterated_path = wp_parse_url( $transliterated, PHP_URL_PATH );
				if ( $transliterated_path ) {
					$slug     = basename( trim( $transliterated_path, '/' ) );
					$old_link = get_permalink( $post_id );
					$result   = wp_update_post(
						array(
							'ID'        => $post_id,
							'post_name' => $slug,
						),
						true
					);

					// wp_update_post() returns 0 or WP_Error on failure, and WordPress
					// silently suffixes "-2" on a slug clash — so re-read the saved slug
					// and only report what actually changed.
					if ( ! is_wp_error( $result ) && $result ) {
						$new_link = get_permalink( $post_id );
						if ( $new_link !== $old_link ) {
							$this->remember_redirect( $old_link, $new_link );
							++$count;
						}
					}
				}
				continue;
			}

			$raw_slug = urldecode( basename( rtrim( $parsed['path'], '/' ) ) );
			if ( empty( $raw_slug ) ) {
				continue;
			}

			$term = false;
			$taxonomies = get_taxonomies( array( 'public' => true ), 'names' );
			foreach ( $taxonomies as $tax ) {
				$term = get_term_by( 'slug', $raw_slug, $tax, ARRAY_A );
				if ( $term ) {
					break;
				}
			}

			if ( $term ) {
				$transliterated      = $this->transliterate_url( $url );
				$transliterated_path = wp_parse_url( $transliterated, PHP_URL_PATH );
				if ( $transliterated_path ) {
					$slug     = basename( trim( $transliterated_path, '/' ) );
					$old_link = get_term_link( (int) $term['term_id'], $term['taxonomy'] );
					$result   = wp_update_term( $term['term_id'], $term['taxonomy'], array( 'slug' => $slug ) );

					// A slug collision makes this a WP_Error and changes nothing; it used
					// to be reported as a successful transliteration anyway.
					if ( ! is_wp_error( $result ) ) {
						$new_link = get_term_link( (int) $term['term_id'], $term['taxonomy'] );
						if ( ! is_wp_error( $old_link ) && ! is_wp_error( $new_link ) && $new_link !== $old_link ) {
							$this->remember_redirect( $old_link, $new_link );
							++$count;
						}
					}
				}
			}
		}
		return $count;
	}

	/**
	 * Manage the scheduled event for automatic scanning.
	 *
	 * @param bool   $enabled  Whether auto-scan is enabled.
	 * @param string $interval Interval key (1hour, 1day, 7days, 15days).
	 */
	public function manage_auto_scan_schedule( $enabled, $interval ) {
		$timestamp = wp_next_scheduled( self::CRON_HOOK );
		while ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::CRON_HOOK );
			$timestamp = wp_next_scheduled( self::CRON_HOOK );
		}

		if ( $enabled ) {
			$seconds = $this->get_interval_seconds( $interval );
			if ( $seconds > 0 ) {
				wp_schedule_single_event( time() + $seconds, self::CRON_HOOK );
			}
		}
	}

	/**
	 * Convert an interval key into seconds.
	 *
	 * @param string $interval Interval key.
	 * @return int
	 */
	public function get_interval_seconds( $interval ) {
		switch ( $interval ) {
			case '1hour':
				return HOUR_IN_SECONDS;
			case '1day':
				return DAY_IN_SECONDS;
			case '7days':
				return WEEK_IN_SECONDS;
			case '15days':
				return 15 * DAY_IN_SECONDS;
			default:
				return HOUR_IN_SECONDS;
		}
	}

	/**
	 * Whether the unattended scan may run.
	 *
	 * Both switches must be on: the feature's master toggle AND its own "Automatic
	 * scanning" setting. Checking only the latter meant a disabled feature still
	 * rewrote slugs across the site from cron.
	 *
	 * @return bool
	 */
	private function auto_scan_allowed() {
		return (bool) get_option( 'flexmior_feature_url_transliteration_enabled', 0 )
			&& (bool) get_option( 'flexmior_auto_scan_enabled', 0 );
	}

	/**
	 * Register the auto-scan cron event on init.
	 */
	public function init_auto_scan_schedule() {
		if ( ! $this->auto_scan_allowed() ) {
			return;
		}
		if ( wp_next_scheduled( self::CRON_HOOK ) ) {
			return;
		}
		$seconds = $this->get_interval_seconds( get_option( 'flexmior_auto_scan_interval', '1hour' ) );
		if ( $seconds > 0 ) {
			wp_schedule_single_event( time() + $seconds, self::CRON_HOOK );
		}
	}

	/**
	 * Run a scan + transliteration pass; also used as the cron callback.
	 *
	 * @return array
	 */
	public function auto_scan_and_transliterate() {
		if ( ! $this->auto_scan_allowed() ) {
			return array(
				'scanned'        => 0,
				'transliterated' => 0,
				'message'        => __( 'Automatic scanning is disabled.', 'flexible-minimum-order' ),
			);
		}

		$urls = $this->scan_site_urls();
		if ( empty( $urls ) ) {
			$this->schedule_next_scan();
			return array(
				'scanned'        => 0,
				'transliterated' => 0,
				'message'        => __( 'No URLs with Bulgarian characters found.', 'flexible-minimum-order' ),
			);
		}

		$originals = wp_list_pluck( $urls, 'original' );
		$count     = $this->apply_manual_transliteration( $originals );
		$this->schedule_next_scan();

		return array(
			'scanned'        => count( $urls ),
			'transliterated' => $count,
			'message'        => sprintf(
				/* translators: 1: Number of URLs scanned. 2: Number of URLs successfully transliterated. */
				__( 'Scanned %1$d URLs and transliterated %2$d successfully.', 'flexible-minimum-order' ),
				count( $urls ),
				$count
			),
		);
	}

	/**
	 * Schedule the next automatic scan.
	 */
	protected function schedule_next_scan() {
		if ( ! get_option( 'flexmior_auto_scan_enabled', 0 ) ) {
			return;
		}
		$timestamp = wp_next_scheduled( self::CRON_HOOK );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::CRON_HOOK );
		}
		$seconds = $this->get_interval_seconds( get_option( 'flexmior_auto_scan_interval', '1hour' ) );
		if ( $seconds > 0 ) {
			wp_schedule_single_event( time() + $seconds, self::CRON_HOOK );
		}
	}

	/**
	 * Manual "Run Scan Now" — always runs regardless of auto_scan_enabled.
	 *
	 * @return array
	 */
	public function run_scan_now() {
		$urls = $this->scan_site_urls();
		if ( empty( $urls ) ) {
			return array(
				'scanned'        => 0,
				'transliterated' => 0,
				'message'        => __( 'No URLs with Bulgarian characters found.', 'flexible-minimum-order' ),
			);
		}

		$originals = wp_list_pluck( $urls, 'original' );
		$count     = $this->apply_manual_transliteration( $originals );

		return array(
			'scanned'        => count( $urls ),
			'transliterated' => $count,
			'message'        => sprintf(
				/* translators: 1: Number of URLs scanned. 2: Number of URLs successfully transliterated. */
				__( 'Scanned %1$d URLs and transliterated %2$d successfully.', 'flexible-minimum-order' ),
				count( $urls ),
				$count
			),
		);
	}

	/**
	 * Scan nav-menu items with custom URLs that contain Cyrillic.
	 *
	 * @return array Each entry: original, transliterated, type='menu_item', menu_item_id, menu_name.
	 */
	public function scan_menu_items() {
		$found = array();

		$menus = wp_get_nav_menus();
		if ( empty( $menus ) ) {
			return $found;
		}

		foreach ( $menus as $menu ) {
			$items = wp_get_nav_menu_items( $menu->term_id, array( 'post_status' => 'any' ) );
			if ( empty( $items ) ) {
				continue;
			}
			foreach ( $items as $item ) {
				if ( 'custom' !== $item->type ) {
					continue;
				}
				$url = $item->url;
				if ( empty( $url ) ) {
					continue;
				}
				$decoded = urldecode( $url );
				if ( ! preg_match( '/[А-Яа-я]/u', $decoded ) ) {
					continue;
				}
				$transliterated = $this->transliterate_url( $url );
				if ( $transliterated !== $url ) {
					$found[] = array(
						'original'       => $url,
						'transliterated' => $transliterated,
						'type'           => 'menu_item',
						'menu_item_id'   => $item->ID,
						'menu_name'      => $menu->name,
						'label'          => $item->title,
					);
				}
			}
		}

		return $found;
	}

	/**
	 * Full health check: posts, terms AND menu items.
	 *
	 * @return array { posts: [...], menu_items: [...], total: int }
	 */
	public function health_check() {
		$posts      = $this->scan_site_urls();
		$menu_items = $this->scan_menu_items();

		return array(
			'posts'      => $posts,
			'menu_items' => $menu_items,
			'total'      => count( $posts ) + count( $menu_items ),
		);
	}

	/**
	 * Fix custom menu item URLs by updating their stored URL to the
	 * transliterated version.
	 *
	 * @param int[] $menu_item_ids IDs of menu items to fix.
	 * @return int Number of items updated.
	 */
	public function fix_menu_item_urls( $menu_item_ids ) {
		$count = 0;
		foreach ( $menu_item_ids as $id ) {
			$id  = absint( $id );
			$url = get_post_meta( $id, '_menu_item_url', true );
			if ( empty( $url ) ) {
				continue;
			}
			$decoded = urldecode( $url );
			if ( ! preg_match( '/[А-Яа-я]/u', $decoded ) ) {
				continue;
			}
			$new_url = $this->transliterate_url( $url );
			if ( $new_url !== $url ) {
				update_post_meta( $id, '_menu_item_url', esc_url_raw( $new_url ) );
				++$count;
			}
		}
		return $count;
	}
}
