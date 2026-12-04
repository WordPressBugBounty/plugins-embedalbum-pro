<?php
/**
 * Fetches, sanitises and caches the text fragment of an EmbedSocial widget.
 *
 * @package EmbedSocial
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'EmbedSocial_Fragment_Client' ) ) {
	return;
}

/**
 * Stale-while-revalidate client for GET https://embedsocial.com/api/widgets/{ref}/fragment.
 */
class EmbedSocial_Fragment_Client {

	const API_BASE                  = 'https://embedsocial.com/api';
	const USER_AGENT                = 'EmbedSocialWordPressPlugin';
	const WIDGET_REF_PATTERN        = '/^[0-9a-f]{40}\z/';
	const FRESH_SECONDS             = 300;
	const HARD_STALE_SECONDS        = 3600;
	const ENTRY_TTL_SECONDS         = 604800;
	const EMPTY_ENTRY_TTL_SECONDS   = 3600;
	const LOCK_SECONDS              = 30;
	const LOCK_CACHE_GROUP          = 'embedsocial_fragment';
	const MISSES_BEFORE_CLEARING    = 3;
	const NO_CACHE_WINDOW_SECONDS   = 600;
	const REQUEST_TIMEOUT_SECONDS   = 2;
	const RESPONSE_SIZE_LIMIT_BYTES = 262144;
	const SANITIZED_SIZE_LIMIT      = 131072;
	const TAG_OPENERS_LIMIT         = 4000;
	const STRIP_PASSES_LIMIT        = 10;
	const BLOCKING_FETCHES_LIMIT    = 1;
	const QUEUED_REFRESHES_LIMIT    = 5;
	const INLINE_REFRESHES_LIMIT    = 1;
	const REFRESH_HOOK              = 'embedsocial_fragment_refresh';
	const ENTRY_KEY_PREFIX          = 'embedsocial_fragment_entry_';
	const LOCK_KEY_PREFIX           = 'embedsocial_fragment_lock_';
	const SECTION_CLASS             = 'es-text-version';
	const INNER_CLASS_PATTERN       = '/^es-[a-z0-9-]+\z/i';
	const UTF8_BOM                  = "\xEF\xBB\xBF";
	const LINK_REL                  = 'nofollow noopener noreferrer';
	const RAW_TEXT_ELEMENTS         = 'script|style|noscript|template|textarea|title|iframe|noembed|noframes|xmp|plaintext|svg|math|object';
	const HIDING_STYLE              = 'position:absolute!important;width:1px!important;height:1px!important;margin:-1px!important;padding:0!important;border:0!important;overflow:hidden!important;white-space:nowrap!important;clip:rect(0 0 0 0)!important;clip-path:inset(50%)!important';
	const ALLOWED_HTML              = array(
		'section'    => array(
			'class'      => true,
			'data-ref'   => true,
			'aria-label' => true,
		),
		'h3'         => array( 'class' => true ),
		'h4'         => array( 'class' => true ),
		'p'          => array( 'class' => true ),
		'article'    => array( 'class' => true ),
		'blockquote' => array( 'class' => true ),
		'strong'     => array(),
		'br'         => array(),
		'time'       => array( 'datetime' => true ),
		'a'          => array(
			'href'   => true,
			'rel'    => true,
			'target' => true,
		),
	);

	/**
	 * Refs whose entries are refreshed on shutdown.
	 *
	 * @var array<string, true>
	 */
	private static $pending_refresh_refs = array();

	/**
	 * Fetches that delayed the current response.
	 *
	 * @var int
	 */
	private static $blocking_fetch_count = 0;

	/**
	 * Hooks the scheduled refresh handler.
	 */
	public static function register() {
		add_action( self::REFRESH_HOOK, array( __CLASS__, 'refresh' ) );
	}

	/**
	 * Deletes the cached fragments, fetch locks and scheduled refreshes of the current site.
	 */
	public static function clear_cache() {
		global $wpdb;

		wp_unschedule_hook( self::REFRESH_HOOK );

		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( self::LOCK_KEY_PREFIX ) . '%',
				$wpdb->esc_like( '_transient_' . self::ENTRY_KEY_PREFIX ) . '%',
				$wpdb->esc_like( '_transient_timeout_' . self::ENTRY_KEY_PREFIX ) . '%'
			)
		);

		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'notoptions', 'options' );
	}

	/**
	 * Whether this WordPress version has the HTML API the sanitiser needs (6.2+).
	 *
	 * @return bool
	 */
	public static function is_supported() {
		return class_exists( 'WP_HTML_Tag_Processor' );
	}

	/**
	 * Whether a widget ref has the expected 40 lowercase hex characters.
	 *
	 * @param string $ref Widget ref.
	 * @return bool
	 */
	public static function is_valid_ref( $ref ) {
		return is_string( $ref ) && 1 === preg_match( self::WIDGET_REF_PATTERN, $ref );
	}

	/**
	 * Returns the sanitised, visually hidden fragment HTML for a widget, or an empty string.
	 *
	 * @param string $ref Widget ref.
	 * @return string
	 */
	public static function get( $ref ) {
		if ( ! self::is_supported() || ! self::is_valid_ref( $ref ) || self::is_syndicated_request() ) {
			return '';
		}

		$entry     = self::read_entry( $ref );
		$can_fetch = self::is_visitor_page_view();

		if ( null === $entry ) {
			if ( ! $can_fetch ) {
				return '';
			}

			$entry = self::fetch_blocking( $ref, null );

			if ( null === $entry ) {
				self::queue_refresh( $ref );
				self::prevent_page_caching();
				return '';
			}
		} elseif ( $can_fetch && self::is_stale( $entry ) ) {
			$refreshed_entry = time() - $entry['fetched_at'] >= self::HARD_STALE_SECONDS ? self::fetch_blocking( $ref, $entry ) : null;

			if ( null === $refreshed_entry ) {
				self::queue_refresh( $ref );
			} else {
				$entry = $refreshed_entry;
			}
		}

		if ( '' === $entry['html'] ) {
			if ( $can_fetch && time() - $entry['no_html_since'] < self::NO_CACHE_WINDOW_SECONDS ) {
				self::prevent_page_caching();
			}

			return '';
		}

		return self::sanitize_fragment( $entry['html'], $ref );
	}

	/**
	 * Refreshes one widget's entry under the fetch lock, unless another request already did.
	 *
	 * @param string $ref Widget ref.
	 */
	public static function refresh( $ref ) {
		if ( ! self::is_supported() || ! self::is_valid_ref( $ref ) || ! self::acquire_lock( $ref ) ) {
			return;
		}

		$entry = self::read_entry( $ref );

		if ( null === $entry || self::is_stale( $entry ) ) {
			self::fetch_and_store( $ref, $entry );
		}

		self::release_lock( $ref );
	}

	/**
	 * Refreshes the entries collected during this request: one inline after the response is sent, the rest via WP-Cron.
	 */
	public static function run_pending_refreshes() {
		$refs                       = array_keys( self::$pending_refresh_refs );
		self::$pending_refresh_refs = array();

		if ( empty( $refs ) ) {
			return;
		}

		if ( self::finish_request() ) {
			foreach ( array_splice( $refs, 0, self::INLINE_REFRESHES_LIMIT ) as $ref ) {
				self::refresh( $ref );
			}
		}

		foreach ( $refs as $ref ) {
			self::schedule_refresh( $ref );
		}
	}

	/**
	 * Reduces fragment HTML to one allowlisted, visually hidden section; returns an empty string when it can't.
	 *
	 * @param string $html Fragment HTML.
	 * @param string $ref  Widget ref the fragment belongs to.
	 * @return string
	 */
	public static function sanitize_fragment( $html, $ref ) {
		$html = (string) $html;

		if ( strlen( $html ) > self::RESPONSE_SIZE_LIMIT_BYTES || substr_count( $html, '<' ) > self::TAG_OPENERS_LIMIT ) {
			return '';
		}

		$element_html = self::strip_non_element_markup( $html );

		if ( null === $element_html ) {
			return '';
		}

		$allowed_html = force_balance_tags( wp_kses( $element_html, self::ALLOWED_HTML, array( 'http', 'https' ) ) );
		$section_html = self::extract_first_section( $allowed_html );

		if ( '' === $section_html || false !== strpos( $section_html, '<!' ) || strlen( $section_html ) > self::SANITIZED_SIZE_LIMIT ) {
			return '';
		}

		$processor        = new WP_HTML_Tag_Processor( $section_html );
		$section_depth    = 0;
		$is_outer_section = true;
		$is_outer_closed  = false;

		while ( $processor->next_tag( array( 'tag_closers' => 'visit' ) ) ) {
			if ( $is_outer_closed ) {
				return '';
			}

			$tag_name = $processor->get_tag();

			if ( $processor->is_tag_closer() ) {
				if ( 'SECTION' === $tag_name ) {
					--$section_depth;
					$is_outer_closed = 0 === $section_depth;
				}

				continue;
			}

			if ( $is_outer_section ) {
				if ( 'SECTION' !== $tag_name ) {
					return '';
				}

				$processor->set_attribute( 'class', self::SECTION_CLASS );
				$processor->set_attribute( 'data-ref', $ref );
				$processor->set_attribute( 'style', self::HIDING_STYLE );
				$is_outer_section = false;
			} else {
				self::keep_only_widget_classes( $processor );
				$processor->remove_attribute( 'data-ref' );
			}

			if ( 'SECTION' === $tag_name ) {
				++$section_depth;
			}

			if ( 'A' === $tag_name ) {
				$href = $processor->get_attribute( 'href' );

				if ( ! is_string( $href ) || 1 !== preg_match( '#^https?://#i', $href ) ) {
					$processor->remove_attribute( 'href' );
				}

				$processor->set_attribute( 'rel', self::LINK_REL );
				$processor->set_attribute( 'target', '_blank' );
				$processor->set_attribute( 'tabindex', '-1' );
			}
		}

		if ( ! $is_outer_closed ) {
			return '';
		}

		return str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), $processor->get_updated_html() );
	}

	/**
	 * Removes comments, declarations, processing instructions and raw-text elements, which wp_kses would keep or half-keep.
	 *
	 * @param string $html Fragment HTML.
	 * @return string|null Null when the markup is still changing after the allowed number of passes.
	 */
	private static function strip_non_element_markup( $html ) {
		$patterns = array(
			'#<!--.*?(?:-->|$)#s',
			'#<![^>]*(?:>|$)#',
			'#</[^a-zA-Z][^>]*(?:>|$)#',
			'#<\?[^>]*(?:>|$)#',
			'#<(' . self::RAW_TEXT_ELEMENTS . ')\b[^>]*>.*?</\1\s*>#is',
			'#<(' . self::RAW_TEXT_ELEMENTS . ')\b.*$#is',
		);

		for ( $pass = 0; $pass < self::STRIP_PASSES_LIMIT; $pass++ ) {
			$previous_html = $html;
			$html          = (string) preg_replace( $patterns, '', $html );

			if ( $html === $previous_html ) {
				return $html;
			}
		}

		return null;
	}

	/**
	 * Drops every class that isn't one of the widget's own es- classes.
	 *
	 * @param WP_HTML_Tag_Processor $processor Processor positioned on an opening tag.
	 */
	private static function keep_only_widget_classes( $processor ) {
		$class_attribute = $processor->get_attribute( 'class' );

		if ( null === $class_attribute ) {
			return;
		}

		$class_names        = is_string( $class_attribute ) ? preg_split( '/\s+/', $class_attribute, -1, PREG_SPLIT_NO_EMPTY ) : array();
		$widget_class_names = preg_grep( self::INNER_CLASS_PATTERN, $class_names );

		if ( empty( $widget_class_names ) ) {
			$processor->remove_attribute( 'class' );
			return;
		}

		$processor->set_attribute( 'class', implode( ' ', $widget_class_names ) );
	}

	/**
	 * Returns the first top-level <section>…</section> of balanced, comment-free HTML, or an empty string.
	 *
	 * @param string $html Balanced HTML.
	 * @return string
	 */
	private static function extract_first_section( $html ) {
		if ( ! preg_match_all( '#<(/?)section\b[^>]*>#i', $html, $section_tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			return '';
		}

		$start_offset = null;
		$depth        = 0;

		foreach ( $section_tags as $section_tag ) {
			$is_closing_tag = '/' === $section_tag[1][0];

			if ( null === $start_offset ) {
				if ( $is_closing_tag ) {
					continue;
				}

				$start_offset = $section_tag[0][1];
			}

			$depth += $is_closing_tag ? -1 : 1;

			if ( 0 === $depth ) {
				$end_offset = $section_tag[0][1] + strlen( $section_tag[0][0] );

				return substr( $html, $start_offset, $end_offset - $start_offset );
			}
		}

		return '';
	}

	/**
	 * Fetches while the visitor waits, within the per-request limit and under the lock; null when it didn't fetch.
	 *
	 * @param string                                                                         $ref            Widget ref.
	 * @param array{html: string, fetched_at: int, miss_count: int, no_html_since: int}|null $previous_entry Entry being refreshed.
	 * @return array{html: string, fetched_at: int, miss_count: int, no_html_since: int}|null
	 */
	private static function fetch_blocking( $ref, $previous_entry ) {
		if ( self::$blocking_fetch_count >= self::BLOCKING_FETCHES_LIMIT || ! self::acquire_lock( $ref ) ) {
			return null;
		}

		$current_entry = self::read_entry( $ref );

		if ( null !== $current_entry && ! self::is_stale( $current_entry ) ) {
			self::release_lock( $ref );

			return $current_entry;
		}

		++self::$blocking_fetch_count;
		$entry = self::fetch_and_store( $ref, null === $current_entry ? $previous_entry : $current_entry );
		self::release_lock( $ref );

		return $entry;
	}

	/**
	 * Fetches the fragment, stores the resulting entry and returns it.
	 *
	 * @param string                                                                         $ref            Widget ref.
	 * @param array{html: string, fetched_at: int, miss_count: int, no_html_since: int}|null $previous_entry Entry being refreshed.
	 * @return array{html: string, fetched_at: int, miss_count: int, no_html_since: int}
	 */
	private static function fetch_and_store( $ref, $previous_entry ) {
		$html       = null === $previous_entry ? '' : $previous_entry['html'];
		$miss_count = null === $previous_entry ? 0 : $previous_entry['miss_count'];

		$response = wp_safe_remote_get(
			self::API_BASE . '/widgets/' . $ref . '/fragment',
			array(
				'timeout'             => self::REQUEST_TIMEOUT_SECONDS,
				'redirection'         => 0,
				'limit_response_size' => self::RESPONSE_SIZE_LIMIT_BYTES,
				'user-agent'          => self::USER_AGENT,
			)
		);

		$status_code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		$body        = is_wp_error( $response ) ? '' : self::trim_leading_bom_and_whitespace( (string) wp_remote_retrieve_body( $response ) );
		$fetched     = 200 === $status_code && 0 === stripos( $body, '<section' ) ? self::sanitize_fragment( $body, $ref ) : '';

		if ( '' !== $fetched ) {
			$html       = $fetched;
			$miss_count = 0;
		} elseif ( 404 === $status_code ) {
			++$miss_count;
			$html = $miss_count >= self::MISSES_BEFORE_CLEARING ? '' : $html;
		}

		$no_html_since = 0;

		if ( '' === $html ) {
			$had_no_html   = null !== $previous_entry && '' === $previous_entry['html'] && $previous_entry['no_html_since'] > 0;
			$no_html_since = $had_no_html ? $previous_entry['no_html_since'] : time();
		}

		$entry = self::build_entry( $html, $miss_count, $no_html_since );

		set_transient( self::entry_key( $ref ), $entry, '' === $html ? self::EMPTY_ENTRY_TTL_SECONDS : self::ENTRY_TTL_SECONDS );

		return $entry;
	}

	/**
	 * Removes a leading UTF-8 BOM and whitespace.
	 *
	 * @param string $body Response body.
	 * @return string
	 */
	private static function trim_leading_bom_and_whitespace( $body ) {
		$body = ltrim( $body );

		if ( 0 === strpos( $body, self::UTF8_BOM ) ) {
			$body = substr( $body, strlen( self::UTF8_BOM ) );
		}

		return ltrim( $body );
	}

	/**
	 * Reads a cached entry, or null when absent or malformed.
	 *
	 * @param string $ref Widget ref.
	 * @return array{html: string, fetched_at: int, miss_count: int, no_html_since: int}|null
	 */
	private static function read_entry( $ref ) {
		$entry = get_transient( self::entry_key( $ref ) );

		if ( ! is_array( $entry ) || ! isset( $entry['html'], $entry['fetched_at'], $entry['miss_count'], $entry['no_html_since'] ) ) {
			return null;
		}

		return self::build_entry( (string) $entry['html'], (int) $entry['miss_count'], (int) $entry['no_html_since'], (int) $entry['fetched_at'] );
	}

	/**
	 * Builds a cache entry.
	 *
	 * @param string   $html          Sanitised fragment HTML.
	 * @param int      $miss_count    Consecutive 404 responses.
	 * @param int      $no_html_since Unix time since which the entry has had no HTML, 0 when it has HTML.
	 * @param int|null $fetched_at    Unix time of the last fetch attempt, now when null.
	 * @return array{html: string, fetched_at: int, miss_count: int, no_html_since: int}
	 */
	private static function build_entry( $html, $miss_count, $no_html_since, $fetched_at = null ) {
		return array(
			'html'          => $html,
			'fetched_at'    => null === $fetched_at ? time() : $fetched_at,
			'miss_count'    => $miss_count,
			'no_html_since' => $no_html_since,
		);
	}

	/**
	 * Whether an entry is older than the fresh window.
	 *
	 * @param array{html: string, fetched_at: int, miss_count: int, no_html_since: int} $entry Cache entry.
	 * @return bool
	 */
	private static function is_stale( $entry ) {
		return time() - $entry['fetched_at'] >= self::FRESH_SECONDS;
	}

	/**
	 * Whether the render goes to a feed or the REST API, where the hiding style is usually stripped.
	 *
	 * @return bool
	 */
	private static function is_syndicated_request() {
		$is_rest_request = defined( 'REST_REQUEST' ) && REST_REQUEST;
		$is_feed_request = isset( $GLOBALS['wp_query'] ) && is_feed();

		return $is_rest_request || $is_feed_request;
	}

	/**
	 * Whether this is a visitor page view, where fetches and refreshes are allowed.
	 *
	 * @return bool
	 */
	private static function is_visitor_page_view() {
		$is_cron_request = defined( 'DOING_CRON' ) && DOING_CRON;
		$is_cli_request  = defined( 'WP_CLI' ) && WP_CLI;

		return ! ( is_admin() || wp_doing_ajax() || $is_cron_request || $is_cli_request );
	}

	/**
	 * Keeps page caches from storing a render that lacks the fragment.
	 */
	private static function prevent_page_caching() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			// Standard page-cache opt-out constant; cache plugins require this exact name.
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
		}

		if ( ! headers_sent() ) {
			nocache_headers();
		}
	}

	/**
	 * Queues a refresh for the end of the request, up to the per-request limit.
	 *
	 * @param string $ref Widget ref.
	 */
	private static function queue_refresh( $ref ) {
		if ( isset( self::$pending_refresh_refs[ $ref ] ) || count( self::$pending_refresh_refs ) >= self::QUEUED_REFRESHES_LIMIT ) {
			return;
		}

		if ( empty( self::$pending_refresh_refs ) ) {
			add_action( 'shutdown', array( __CLASS__, 'run_pending_refreshes' ), 100 );
		}

		self::$pending_refresh_refs[ $ref ] = true;
	}

	/**
	 * Schedules a WP-Cron refresh unless one is already pending.
	 *
	 * @param string $ref Widget ref.
	 */
	private static function schedule_refresh( $ref ) {
		if ( false === wp_next_scheduled( self::REFRESH_HOOK, array( $ref ) ) ) {
			wp_schedule_single_event( time(), self::REFRESH_HOOK, array( $ref ) );
		}
	}

	/**
	 * Sends the response to the visitor when the server supports it.
	 *
	 * @return bool Whether the response was sent.
	 */
	private static function finish_request() {
		if ( function_exists( 'litespeed_finish_request' ) ) {
			return (bool) litespeed_finish_request();
		}

		if ( function_exists( 'fastcgi_finish_request' ) ) {
			return (bool) fastcgi_finish_request();
		}

		return false;
	}

	/**
	 * Takes the per-ref fetch lock.
	 *
	 * @param string $ref Widget ref.
	 * @return bool False when another request holds it.
	 */
	private static function acquire_lock( $ref ) {
		$lock_key = self::lock_key( $ref );

		if ( wp_using_ext_object_cache() ) {
			return wp_cache_add( $lock_key, 1, self::LOCK_CACHE_GROUP, self::LOCK_SECONDS );
		}

		if ( add_option( $lock_key, time(), '', false ) ) {
			return true;
		}

		if ( time() - (int) get_option( $lock_key, 0 ) < self::LOCK_SECONDS ) {
			return false;
		}

		delete_option( $lock_key );

		return add_option( $lock_key, time(), '', false );
	}

	/**
	 * Releases the per-ref fetch lock.
	 *
	 * @param string $ref Widget ref.
	 */
	private static function release_lock( $ref ) {
		if ( wp_using_ext_object_cache() ) {
			wp_cache_delete( self::lock_key( $ref ), self::LOCK_CACHE_GROUP );
			return;
		}

		delete_option( self::lock_key( $ref ) );
	}

	/**
	 * Transient name of the cache entry.
	 *
	 * @param string $ref Widget ref.
	 * @return string
	 */
	private static function entry_key( $ref ) {
		return self::ENTRY_KEY_PREFIX . $ref;
	}

	/**
	 * Option or object cache key of the fetch lock.
	 *
	 * @param string $ref Widget ref.
	 * @return string
	 */
	private static function lock_key( $ref ) {
		return self::LOCK_KEY_PREFIX . $ref;
	}
}
