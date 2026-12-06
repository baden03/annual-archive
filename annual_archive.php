<?php
/*
Plugin Name: Annual Archive
Text Domain: anual-archive
Plugin URI: https://pluginoven.com/plugins/annual-archive/
Description: Display daily, weekly, monthly, yearly, decade, postbypost and alpha archives with a simple shortcode or sidebar widget.
Version: 2.0
Author: Twinpictures
Author URI: https://www.twinpictures.de/
License: GPL2
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_Plugin_Annual_Archive
 * @package WP_plugin
 * @category WordPress Plugins
 */
class WP_Plugin_Annual_Archive {

	/**
	 * Plugin vars
	 * @var string
	 */
	public $plugin_name = 'Annual Archive';
	public $version     = '2.0';
	public $domain      = 'anarch'; // for plugin settings

	/**
	 * Options page
	 * @var string
	 */
	public $plugin_options_page_title = 'Annual Archive Options';
	public $plugin_options_menue_title = 'Annual Archive';
	public $plugin_options_slug       = 'annual-archive-optons';

	/**
	 * Name of the options
	 * @var string
	 */
	public $options_name = 'WP_AnnualArchive_options';

	/**
	 * @var array
	 */
	public $options = array(
		'custom_css'      => '',
		'use_cpt_archive' => '',
	);

	/**
	 * PHP5 constructor
	 */
	public function __construct() {
		// set option values
		$this->_set_options();

		// add actions
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'plugin_actions' ) );
		add_action( 'admin_init', array( $this, 'admin_init' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'archive_admin_js_scripts' ) );
		add_action( 'wp_head', array( $this, 'plugin_head_inject' ) );
		add_action( 'plugins_loaded', array( $this, 'annual_archive_load_textdomain' ) );

		// add shortcode
		add_shortcode( 'archives', array( $this, 'shortcode' ) );
		add_shortcode( 'arcpromat', array( $this, 'shortcode' ) );

		// add filters
		add_filter( 'widget_text', 'do_shortcode' );
		add_filter( 'query_vars', array( $this, 'annual_archive_query_vars' ) );
		add_filter( 'pre_get_posts', array( $this, 'annual_archive_decade_filter' ) );
		add_filter( 'get_the_archive_title', array( $this, 'annual_archive_decade_title' ) );
	}

	// load text domain for translations
	public function annual_archive_load_textdomain() {
		load_plugin_textdomain( 'anual-archive' );
	}

	// Add decade to the query args
	public function annual_archive_query_vars( $vars ) {
		$vars[] = 'decade';
		return $vars;
	}

	// check for decade query var
	public function annual_archive_decade_filter( $query ) {
		if ( $query->is_main_query() && $query->is_archive() ) {
			$decade = absint( get_query_var( 'decade' ) );
			if ( $decade > 0 ) {
				$start = sprintf( '%04d-01-01', $decade );
				$end   = sprintf( '%04d-12-31', $decade + 9 );
				$query->set( 'year', '' );
				$query->set(
					'date_query',
					array(
						'after'     => $start,
						'before'    => $end,
						'inclusive' => true,
					)
				);
			}
		}
	}

	// modify the title
	public function annual_archive_decade_title( $title ) {
		$decade = absint( get_query_var( 'decade' ) );
		if ( $decade > 0 ) {
			/* translators: %d: 4-digit decade start year */
			$title = sprintf( __( 'The %d\'s', 'anual-archive' ), $decade );
		}
		return esc_html( $title );
	}

	// plugin header inject
	public function plugin_head_inject() {
		if ( ! empty( $this->options['custom_css'] ) ) {
			$clean_css = wp_strip_all_tags( (string) $this->options['custom_css'] );
			$clean_css = str_ireplace( array( '</style', '<script', '</script' ), '', $clean_css );
			if ( $clean_css !== '' ) {
				echo "\n<style>\n" . $clean_css . "\n</style>\n";
			}
		}
	}

	/**
	 * Callback admin_menu
	 */
	public function admin_menu() {
		if ( function_exists( 'add_options_page' ) && current_user_can( 'manage_options' ) ) {
			add_options_page(
				$this->plugin_options_page_title,
				$this->plugin_options_menue_title,
				'manage_options',
				$this->plugin_options_slug,
				array( $this, 'options_page' )
			);
		}
	}

	/**
	 * Callback admin_init
	 */
	public function admin_init() {
		register_setting(
			$this->domain,
			$this->options_name,
			array( $this, 'sanitize_options' )
		);
	}

	//load scripts on the widget admin page
	function archive_admin_js_scripts($hook){
		global $pagenow;
		if( $hook == 'widgets.php' && $pagenow != 'customize.php'){
			$plugin_url = plugins_url() .'/'. dirname( plugin_basename(__FILE__) );
			wp_register_script('archive-admin-script', $plugin_url.'/js/widget_form.js', array ('jquery'), '0.2', true);
			wp_enqueue_script('archive-admin-script');
		}
	}

	/**
	* Advaned wp_get_archives
	* adds the ability to order alpha and postbypost Archives
	* adds archive by decade
	**/
	static function wp_get_archives_advanced( $args = '' ) {
		global $wpdb, $wp_locale;

		$defaults = array(
			'type'            => 'yearly',
			'limit'           => '',
			'format'          => 'html',
			'before'          => '',
			'after'           => '',
			'show_post_count' => false,
			'showcount' 	  => false,
			'echo'            => 1,
			'order'           => 'DESC',
	    	'alpha_order'     => 'ASC',
	    	'post_order'      => 'DESC',
			'post_type'       => 'post',
			'use_cpt_archive' => '',
		);

		$r = wp_parse_args( $args, $defaults );

		$post_type_object = get_post_type_object( $r['post_type'] );
		if ( ! is_post_type_viewable( $post_type_object ) ) {
			return;
		}
		$r['post_type'] = $post_type_object->name;

		if ( '' == $r['type'] ) {
			$r['type'] = 'yearly';
		}

		if ( ! empty( $r['limit'] ) ) {
			$r['limit'] = absint( $r['limit'] );
			$r['limit'] = ' LIMIT ' . $r['limit'];
		}

		$order = strtoupper( $r['order'] );
		if ( $order !== 'ASC' ) {
			$order = 'DESC';
		}

		if(empty($show_post_count) && !empty($showcount)){
			$show_post_count = $showcount;
		}

		// this is what will separate dates on weekly archive links
		$archive_week_separator = '&#8211;';

		$sql_where = $wpdb->prepare( "WHERE post_type = %s AND post_status = 'publish'", $r['post_type'] );

		/**
		 * Filters the SQL WHERE clause for retrieving archives.
		 *
		 * @since 2.2.0
		 *
		 * @param string $sql_where Portion of SQL query containing the WHERE clause.
		 * @param array  $r         An array of default arguments.
		 */
		$where = apply_filters( 'getarchives_where', $sql_where, $r );

		/**
		 * Filters the SQL JOIN clause for retrieving archives.
		 *
		 * @since 2.2.0
		 *
		 * @param string $sql_join Portion of SQL query containing JOIN clause.
		 * @param array  $r        An array of default arguments.
		 */
		$join = apply_filters( 'getarchives_join', '', $r );

		$output = '';

		$last_changed = wp_cache_get_last_changed( 'posts' );

		$limit = $r['limit'];

		if ( 'monthly' == $r['type'] ) {
			$query = "SELECT YEAR(post_date) AS `year`, MONTH(post_date) AS `month`, count(ID) as posts FROM $wpdb->posts $join $where GROUP BY YEAR(post_date), MONTH(post_date) ORDER BY post_date $order $limit";
			$key   = md5( $query );
			$key   = "wp_get_archives_advanced:$key:$last_changed";
			if ( ! $results = wp_cache_get( $key, 'posts' ) ) {
				$results = $wpdb->get_results( $query );
				wp_cache_set( $key, $results, 'posts' );
			}
			if ( $results ) {
				$after = $r['after'];
				foreach ( (array) $results as $result ) {
					$url = get_month_link( $result->year, $result->month );
					if ( 'post' !== $r['post_type'] ) {
						if( !empty( $r['use_cpt_archive'] ) ){
							$url = get_post_type_archive_link( $r['post_type'] );
							$url = add_query_arg(
								array(
									'year' => $result->year,
									'month' => $result->month,
								), $url
							);		
						}
						else{
							$url = add_query_arg( 'post_type', $r['post_type'], $url );
						}		
					}
					/* translators: 1: month name, 2: 4-digit year */
					$text = sprintf( __( '%1$s %2$d' ), $wp_locale->get_month( $result->month ), $result->year );
					if ( $r['show_post_count'] ) {
						$r['after'] = '&nbsp;(' . $result->posts . ')' . $after;
					}
					$output .= get_archives_link( $url, $text, $r['format'], $r['before'], $r['after'] );
				}
			}
		} elseif ( 'yearly' == $r['type'] ) {
			$query = "SELECT YEAR(post_date) AS `year`, count(ID) as posts FROM $wpdb->posts $join $where GROUP BY YEAR(post_date) ORDER BY post_date $order $limit";
			$key   = md5( $query );
			$key   = "wp_get_archives_advanced:$key:$last_changed";

			if ( ! $results = wp_cache_get( $key, 'posts' ) ) {
				$results = $wpdb->get_results( $query );
				wp_cache_set( $key, $results, 'posts' );
			}

			if ( $results ) {
				$after = $r['after'];
				foreach ( (array) $results as $result ) {
					$url = get_year_link( $result->year );
					if ( 'post' !== $r['post_type'] ) {
						if( !empty( $r['use_cpt_archive'] ) ){
							$url = get_post_type_archive_link( $r['post_type'] );
							$url = add_query_arg( 'year', $result->year, $url );
						}
						else{
							$url = add_query_arg( 'post_type', $r['post_type'], $url );
						}
					}
					$text = sprintf( '%d', $result->year );
					if ( $r['show_post_count'] ) {
						$r['after'] = '&nbsp;(' . $result->posts . ')' . $after;
					}
					//hey dude what if we want to select current year?
					$output .= get_archives_link( $url, $text, $r['format'], $r['before'], $r['after'] );
				}
			}
		} elseif ( 'daily' == $r['type'] ) {
			$query = "SELECT YEAR(post_date) AS `year`, MONTH(post_date) AS `month`, DAYOFMONTH(post_date) AS `dayofmonth`, count(ID) as posts FROM $wpdb->posts $join $where GROUP BY YEAR(post_date), MONTH(post_date), DAYOFMONTH(post_date) ORDER BY post_date $order $limit";
			$key   = md5( $query );
			$key   = "wp_get_archives_advanced:$key:$last_changed";
			if ( ! $results = wp_cache_get( $key, 'posts' ) ) {
				$results = $wpdb->get_results( $query );
				wp_cache_set( $key, $results, 'posts' );
			}
			if ( $results ) {
				$after = $r['after'];
				foreach ( (array) $results as $result ) {
					$url = get_day_link( $result->year, $result->month, $result->dayofmonth );
					if ( 'post' !== $r['post_type'] ) {
						$url = add_query_arg( 'post_type', $r['post_type'], $url );
					}
					$date = sprintf( '%1$d-%2$02d-%3$02d 00:00:00', $result->year, $result->month, $result->dayofmonth );
					$text = mysql2date( get_option( 'date_format' ), $date );
					if ( $r['show_post_count'] ) {
						$r['after'] = '&nbsp;(' . $result->posts . ')' . $after;
					}
					$output .= get_archives_link( $url, $text, $r['format'], $r['before'], $r['after'] );
				}
			}
		} elseif ( 'weekly' == $r['type'] ) {
			$week  = _wp_mysql_week( '`post_date`' );
			$query = "SELECT DISTINCT $week AS `week`, YEAR( `post_date` ) AS `yr`, DATE_FORMAT( `post_date`, '%Y-%m-%d' ) AS `yyyymmdd`, count( `ID` ) AS `posts` FROM `$wpdb->posts` $join $where GROUP BY $week, YEAR( `post_date` ) ORDER BY `post_date` $order $limit";
			$key   = md5( $query );
			$key   = "wp_get_archives_advanced:$key:$last_changed";
			if ( ! $results = wp_cache_get( $key, 'posts' ) ) {
				$results = $wpdb->get_results( $query );
				wp_cache_set( $key, $results, 'posts' );
			}
			$arc_w_last = '';
			if ( $results ) {
				$after = $r['after'];
				foreach ( (array) $results as $result ) {
					if ( $result->week != $arc_w_last ) {
						$arc_year       = $result->yr;
						$arc_w_last     = $result->week;
						$arc_week       = get_weekstartend( $result->yyyymmdd, get_option( 'start_of_week' ) );
						$arc_week_start = date_i18n( get_option( 'date_format' ), $arc_week['start'] );
						$arc_week_end   = date_i18n( get_option( 'date_format' ), $arc_week['end'] );
						$url            = add_query_arg(
							array(
								'm' => $arc_year,
								'w' => $result->week,
							), home_url( '/' )
						);
						if ( 'post' !== $r['post_type'] ) {
							$url = add_query_arg( 'post_type', $r['post_type'], $url );
						}
						$text = $arc_week_start . $archive_week_separator . $arc_week_end;
						if ( $r['show_post_count'] ) {
							$r['after'] = '&nbsp;(' . $result->posts . ')' . $after;
						}
						$output .= get_archives_link( $url, $text, $r['format'], $r['before'], $r['after'] );
					}
				}
			}
		} elseif ( 'decade' == $r['type'] ) {
			$query = "SELECT count(*), decade, decade + 9 FROM (SELECT FLOOR(YEAR(post_date) / 10) * 10 AS decade FROM $wpdb->posts $join $where) t GROUP BY decade $order $limit";
	        $key   = md5( $query );
			$key   = "wp_get_archives_advanced:$key:$last_changed";
			if ( ! $results = wp_cache_get( $key, 'posts' ) ) {
				$results = $wpdb->get_results( $query );
				wp_cache_set( $key, $results, 'posts' );
			}
			if ( $results ) {
				$after = $r['after'];
				foreach ( (array) $results as $result ) {
					$url = get_year_link($result->decade).'?decade='.$result->decade;
					if ( 'post' !== $r['post_type'] ) {
						$url = add_query_arg( 'post_type', $r['post_type'], $url );
					}
					$text = sprintf( '%d\'s', $result->decade );
					if ( $r['show_post_count'] ) {
						$r['after'] = '&nbsp;(' . $result->posts . ')' . $after;
					}
					$output .= get_archives_link( $url, $text, $r['format'], $r['before'], $r['after'] );
				}
			}
		} elseif ( ( 'postbypost' == $r['type'] ) || ( 'alpha' == $r['type'] ) ) {
	        $alpha_order = strtoupper( $r['alpha_order'] );
	        if ( $alpha_order !== 'ASC' ) {
	    		$alpha_order = 'DESC';
	    	}
	        $post_order = strtoupper( $r['post_order'] );
	        if ( $post_order !== 'DESC' ) {
	    		$post_order = 'ASC';
	    	}
	        $orderby = ( 'alpha' == $r['type'] ) ? 'post_title '.$alpha_order. ' ' : 'post_date '.$post_order.', ID DESC ';
			$query   = "SELECT * FROM $wpdb->posts $join $where ORDER BY $orderby $limit";
			$key     = md5( $query );
			$key     = "wp_get_archives_advanced:$key:$last_changed";
			if ( ! $results = wp_cache_get( $key, 'posts' ) ) {
				$results = $wpdb->get_results( $query );
				wp_cache_set( $key, $results, 'posts' );
			}
			if ( $results ) {
				foreach ( (array) $results as $result ) {
					if ( $result->post_date != '0000-00-00 00:00:00' ) {
						$url = get_permalink( $result );
						if ( $result->post_title ) {
							/** This filter is documented in wp-includes/post-template.php */
							$text = strip_tags( apply_filters( 'the_title', $result->post_title, $result->ID ) );
						} else {
							$text = $result->ID;
						}
						$output .= get_archives_link( $url, $text, $r['format'], $r['before'], $r['after'] );
					}
				}
			}
		}
		if ( $r['echo'] ) {
			echo $output;
		} else {
			return $output;
		}
	}

	/**
	 * Sanitize options callback
	 */
	public function sanitize_options( $input ) {
		$sanitized = array(
			'custom_css'      => '',
			'use_cpt_archive' => '',
		);

		if ( is_array( $input ) ) {
			if ( isset( $input['custom_css'] ) ) {
				$css                     = wp_strip_all_tags( (string) $input['custom_css'] );
				$sanitized['custom_css'] = str_ireplace( array( '</style', '<script', '</script' ), '', $css );
			}
			$sanitized['use_cpt_archive'] = ! empty( $input['use_cpt_archive'] ) ? '1' : '';
		}

		return $sanitized;
	}

	// load scripts on the widget admin page
	public function archive_admin_js_scripts( $hook ) {
		global $pagenow;
		if ( $hook === 'widgets.php' && $pagenow !== 'customize.php' ) {
			$plugin_url = plugins_url() . '/' . dirname( plugin_basename( __FILE__ ) );
			wp_register_script( 'archive-admin-script', $plugin_url . '/js/widget_form.js', array( 'jquery' ), '0.2', true );
			wp_enqueue_script( 'archive-admin-script' );
		}
	}

	/**
	 * Advanced wp_get_archives
	 * adds the ability to order alpha and postbypost Archives
	 * adds archive by decade
	 */
	public static function wp_get_archives_advanced( $args = '' ) {
		global $wpdb, $wp_locale;

		$defaults = array(
			'type'            => 'yearly',
			'limit'           => '',
			'format'          => 'html',
			'before'          => '',
			'after'           => '',
			'show_post_count' => false,
			'showcount'       => false,
			'echo'            => 1,
			'order'           => 'DESC',
			'alpha_order'     => 'ASC',
			'post_order'      => 'DESC',
			'post_type'       => 'post',
			'use_cpt_archive' => '',
		);

		$r = wp_parse_args( $args, $defaults );

		$post_type_key    = sanitize_key( $r['post_type'] );
		$post_type_object = get_post_type_object( $post_type_key ? $post_type_key : 'post' );
		if ( ! $post_type_object || ! is_post_type_viewable( $post_type_object ) ) {
			return '';
		}
		$r['post_type'] = $post_type_object->name;

		$allowed_types = array( 'daily', 'weekly', 'monthly', 'yearly', 'decade', 'alpha', 'postbypost' );
		$type          = in_array( $r['type'], $allowed_types, true ) ? $r['type'] : 'yearly';

		$limit_sql = '';
		if ( $r['limit'] !== '' && $r['limit'] !== null ) {
			$limit_int = absint( $r['limit'] );
			if ( $limit_int > 0 ) {
				$limit_sql = ' LIMIT ' . $limit_int;
			}
		}

		$order = ( strtoupper( (string) $r['order'] ) === 'ASC' ) ? 'ASC' : 'DESC';

		$show_post_count = ( empty( $r['show_post_count'] ) && ! empty( $r['showcount'] ) )
			? (bool) $r['showcount']
			: (bool) $r['show_post_count'];

		$before = wp_kses_post( $r['before'] );
		$after  = wp_kses_post( $r['after'] );
		$format = in_array( $r['format'], array( 'html', 'option', 'link', 'custom' ), true ) ? $r['format'] : 'html';

		// this is what will separate dates on weekly archive links
		$archive_week_separator = '&#8211;';

		$sql_where = $wpdb->prepare( "WHERE post_type = %s AND post_status = 'publish'", $r['post_type'] );

		$where = apply_filters( 'getarchives_where', $sql_where, $r );
		$join  = apply_filters( 'getarchives_join', '', $r );

		if ( ! is_string( $where ) || preg_match( '/(--|\/\*|;\s*drop|;\s*delete|;\s*update|;\s*insert)/i', $where ) ) {
			$where = $sql_where;
		}
		if ( ! is_string( $join ) || preg_match( '/(--|\/\*|;\s*drop|;\s*delete|;\s*update|;\s*insert)/i', $join ) ) {
			$join = '';
		}

		$output       = '';
		$last_changed = wp_cache_get_last_changed( 'posts' );

		if ( 'monthly' === $type ) {
			$query   = "SELECT YEAR(post_date) AS `year`, MONTH(post_date) AS `month`, COUNT(ID) AS posts FROM {$wpdb->posts} {$join} {$where} GROUP BY YEAR(post_date), MONTH(post_date) ORDER BY post_date {$order}{$limit_sql}";
			$key     = 'wp_get_archives_advanced:' . md5( $query ) . ':' . $last_changed;
			$results = wp_cache_get( $key, 'posts' );
			if ( false === $results ) {
				$results = $wpdb->get_results( $query );
				wp_cache_set( $key, $results, 'posts' );
			}
			if ( $results ) {
				foreach ( (array) $results as $result ) {
					$year  = absint( $result->year );
					$month = absint( $result->month );
					$url   = get_month_link( $year, $month );
					if ( 'post' !== $r['post_type'] ) {
						if ( ! empty( $r['use_cpt_archive'] ) ) {
							$url = add_query_arg(
								array(
									'year'  => $year,
									'month' => $month,
								),
								get_post_type_archive_link( $r['post_type'] )
							);
						} else {
							$url = add_query_arg( 'post_type', $r['post_type'], $url );
						}
					}
					/* translators: 1: month name, 2: 4-digit year */
					$text       = sprintf( __( '%1$s %2$d' ), $wp_locale->get_month( $month ), $year );
					$item_after = $show_post_count ? '&nbsp;(' . absint( $result->posts ) . ')' . $after : $after;
					$output    .= get_archives_link( $url, esc_html( $text ), $format, $before, $item_after );
				}
			}
		} elseif ( 'yearly' === $type ) {
			$query   = "SELECT YEAR(post_date) AS `year`, COUNT(ID) AS posts FROM {$wpdb->posts} {$join} {$where} GROUP BY YEAR(post_date) ORDER BY post_date {$order}{$limit_sql}";
			$key     = 'wp_get_archives_advanced:' . md5( $query ) . ':' . $last_changed;
			$results = wp_cache_get( $key, 'posts' );
			if ( false === $results ) {
				$results = $wpdb->get_results( $query );
				wp_cache_set( $key, $results, 'posts' );
			}
			if ( $results ) {
				foreach ( (array) $results as $result ) {
					$year = absint( $result->year );
					$url  = get_year_link( $year );
					if ( 'post' !== $r['post_type'] ) {
						if ( ! empty( $r['use_cpt_archive'] ) ) {
							$url = add_query_arg( 'year', $year, get_post_type_archive_link( $r['post_type'] ) );
						} else {
							$url = add_query_arg( 'post_type', $r['post_type'], $url );
						}
					}
					$text       = sprintf( '%d', $year );
					$item_after = $show_post_count ? '&nbsp;(' . absint( $result->posts ) . ')' . $after : $after;
					$output    .= get_archives_link( $url, esc_html( $text ), $format, $before, $item_after );
				}
			}
		} elseif ( 'daily' === $type ) {
			$query   = "SELECT YEAR(post_date) AS `year`, MONTH(post_date) AS `month`, DAYOFMONTH(post_date) AS `dayofmonth`, COUNT(ID) AS posts FROM {$wpdb->posts} {$join} {$where} GROUP BY YEAR(post_date), MONTH(post_date), DAYOFMONTH(post_date) ORDER BY post_date {$order}{$limit_sql}";
			$key     = 'wp_get_archives_advanced:' . md5( $query ) . ':' . $last_changed;
			$results = wp_cache_get( $key, 'posts' );
			if ( false === $results ) {
				$results = $wpdb->get_results( $query );
				wp_cache_set( $key, $results, 'posts' );
			}
			if ( $results ) {
				foreach ( (array) $results as $result ) {
					$year  = absint( $result->year );
					$month = absint( $result->month );
					$day   = absint( $result->dayofmonth );
					$url   = get_day_link( $year, $month, $day );
					if ( 'post' !== $r['post_type'] ) {
						$url = add_query_arg( 'post_type', $r['post_type'], $url );
					}
					$date       = sprintf( '%04d-%02d-%02d 00:00:00', $year, $month, $day );
					$text       = mysql2date( get_option( 'date_format' ), $date );
					$item_after = $show_post_count ? '&nbsp;(' . absint( $result->posts ) . ')' . $after : $after;
					$output    .= get_archives_link( $url, esc_html( $text ), $format, $before, $item_after );
				}
			}
		} elseif ( 'weekly' === $type ) {
			$week    = _wp_mysql_week( '`post_date`' );
			$query   = "SELECT DISTINCT {$week} AS `week`, YEAR( `post_date` ) AS `yr`, DATE_FORMAT( `post_date`, '%Y-%m-%d' ) AS `yyyymmdd`, COUNT( `ID` ) AS `posts` FROM `{$wpdb->posts}` {$join} {$where} GROUP BY {$week}, YEAR( `post_date` ) ORDER BY `post_date` {$order}{$limit_sql}";
			$key     = 'wp_get_archives_advanced:' . md5( $query ) . ':' . $last_changed;
			$results = wp_cache_get( $key, 'posts' );
			if ( false === $results ) {
				$results = $wpdb->get_results( $query );
				wp_cache_set( $key, $results, 'posts' );
			}
			$arc_w_last = '';
			if ( $results ) {
				foreach ( (array) $results as $result ) {
					if ( $result->week !== $arc_w_last ) {
						$arc_year       = absint( $result->yr );
						$arc_w_last     = $result->week;
						$arc_week       = get_weekstartend( $result->yyyymmdd, get_option( 'start_of_week' ) );
						$arc_week_start = date_i18n( get_option( 'date_format' ), $arc_week['start'] );
						$arc_week_end   = date_i18n( get_option( 'date_format' ), $arc_week['end'] );
						$url            = add_query_arg(
							array(
								'm' => $arc_year,
								'w' => absint( $result->week ),
							),
							home_url( '/' )
						);
						if ( 'post' !== $r['post_type'] ) {
							$url = add_query_arg( 'post_type', $r['post_type'], $url );
						}
						$text       = esc_html( $arc_week_start ) . $archive_week_separator . esc_html( $arc_week_end );
						$item_after = $show_post_count ? '&nbsp;(' . absint( $result->posts ) . ')' . $after : $after;
						$output    .= get_archives_link( $url, $text, $format, $before, $item_after );
					}
				}
			}
		} elseif ( 'decade' === $type ) {
			$query   = "SELECT COUNT(*) AS posts, decade FROM (SELECT FLOOR(YEAR(post_date) / 10) * 10 AS decade FROM {$wpdb->posts} {$join} {$where}) t GROUP BY decade ORDER BY decade {$order}{$limit_sql}";
			$key     = 'wp_get_archives_advanced:' . md5( $query ) . ':' . $last_changed;
			$results = wp_cache_get( $key, 'posts' );
			if ( false === $results ) {
				$results = $wpdb->get_results( $query );
				wp_cache_set( $key, $results, 'posts' );
			}
			if ( $results ) {
				foreach ( (array) $results as $result ) {
					$decade = absint( $result->decade );
					$url    = add_query_arg( 'decade', $decade, get_year_link( $decade ) );
					if ( 'post' !== $r['post_type'] ) {
						$url = add_query_arg( 'post_type', $r['post_type'], $url );
					}
					$text       = sprintf( '%d\'s', $decade );
					$item_after = $show_post_count ? '&nbsp;(' . absint( $result->posts ) . ')' . $after : $after;
					$output    .= get_archives_link( $url, esc_html( $text ), $format, $before, $item_after );
				}
			}
		} elseif ( 'postbypost' === $type || 'alpha' === $type ) {
			$alpha_order = ( strtoupper( (string) $r['alpha_order'] ) === 'DESC' ) ? 'DESC' : 'ASC';
			$post_order  = ( strtoupper( (string) $r['post_order'] ) === 'ASC' ) ? 'ASC' : 'DESC';
			$orderby     = ( 'alpha' === $type )
				? "post_title {$alpha_order}"
				: "post_date {$post_order}, ID DESC";

			$query   = "SELECT * FROM {$wpdb->posts} {$join} {$where} ORDER BY {$orderby}{$limit_sql}";
			$key     = 'wp_get_archives_advanced:' . md5( $query ) . ':' . $last_changed;
			$results = wp_cache_get( $key, 'posts' );
			if ( false === $results ) {
				$results = $wpdb->get_results( $query );
				wp_cache_set( $key, $results, 'posts' );
			}
			if ( $results ) {
				foreach ( (array) $results as $result ) {
					if ( '0000-00-00 00:00:00' !== $result->post_date ) {
						$url     = get_permalink( $result );
						$title   = $result->post_title ? wp_strip_all_tags( apply_filters( 'the_title', $result->post_title, $result->ID ) ) : (string) absint( $result->ID );
						$output .= get_archives_link( $url, esc_html( $title ), $format, $before, $after );
					}
				}
			}
		}

		if ( ! empty( $r['echo'] ) ) {
			echo $output;
			return '';
		}
		return $output;
	}

	/**
	 * Callback shortcode
	 */
	public function shortcode( $atts, $content = null ) {
		$options = $this->options;
		$atts    = shortcode_atts(
			array(
				'type'            => 'yearly',
				'limit'           => '',
				'format'          => 'html',
				'before'          => '',
				'after'           => '',
				'show_post_count' => '0',
				'showcount'       => '0',
				'tag'             => 'ul',
				'order'           => 'DESC',
				'alpha_order'     => 'ASC',
				'post_order'      => 'DESC',
				'select_text'     => '',
				'post_type'       => 'post',
				'use_cpt_archive' => $options['use_cpt_archive'],
			),
			$atts,
			'archives'
		);

		$show_post_count = ( empty( $atts['show_post_count'] ) && ! empty( $atts['showcount'] ) )
			? absint( $atts['showcount'] )
			: absint( $atts['show_post_count'] );

		$allowed_tags = array( 'ul', 'ol', 'div', 'span', 'p' );
		$tag          = in_array( strtolower( (string) $atts['tag'] ), $allowed_tags, true ) ? strtolower( (string) $atts['tag'] ) : 'ul';

		$allowed_types = array( 'daily', 'weekly', 'monthly', 'yearly', 'decade', 'alpha', 'postbypost' );
		$type          = in_array( $atts['type'], $allowed_types, true ) ? $atts['type'] : 'yearly';

		$limit = ( $atts['limit'] !== '' ) ? absint( $atts['limit'] ) : '';

		if ( $atts['format'] === 'option' ) {
			if ( ! empty( $atts['select_text'] ) ) {
				$dtitle = $atts['select_text'];
			} else {
				$dtitle = __( 'Select Year', 'anual-archive' );
				if ( $type === 'monthly' ) {
					$dtitle = __( 'Select Month', 'anual-archive' );
				} elseif ( $type === 'weekly' ) {
					$dtitle = __( 'Select Week', 'anual-archive' );
				} elseif ( $type === 'daily' ) {
					$dtitle = __( 'Select Day', 'anual-archive' );
				} elseif ( $type === 'postbypost' || $type === 'alpha' ) {
					$dtitle = __( 'Select Post', 'anual-archive' );
				}
			}

			$arc  = '<select name="archive-dropdown" onchange="if(this.value){document.location.href=this.value;}"><option value="">' . esc_html( $dtitle ) . '</option>';
			$arc .= self::wp_get_archives_advanced(
				array(
					'type'            => $type,
					'limit'           => $limit,
					'format'          => 'option',
					'show_post_count' => $show_post_count,
					'post_type'       => sanitize_key( $atts['post_type'] ),
					'order'           => $atts['order'],
					'alpha_order'     => $atts['alpha_order'],
					'post_order'      => $atts['post_order'],
					'echo'            => 0,
				)
			);
			$arc .= '</select>';
			return $arc;
		}

		$allowed_formats = array( 'html', 'option', 'link', 'custom' );
		$format          = in_array( $atts['format'], $allowed_formats, true ) ? $atts['format'] : 'html';

		$arc  = '<' . $tag . '>';
		$arc .= self::wp_get_archives_advanced(
			array(
				'type'            => $type,
				'limit'           => $limit,
				'format'          => $format,
				'before'          => wp_kses_post( $atts['before'] ),
				'after'           => wp_kses_post( $atts['after'] ),
				'show_post_count' => $show_post_count,
				'post_type'       => sanitize_key( $atts['post_type'] ),
				'order'           => $atts['order'],
				'alpha_order'     => $atts['alpha_order'],
				'post_order'      => $atts['post_order'],
				'use_cpt_archive' => ! empty( $atts['use_cpt_archive'] ) ? '1' : '',
				'echo'            => 0,
			)
		);
		$arc .= '</' . $tag . '>';

		return $arc;
	}

	// Add link to options page from plugin list
	public function plugin_actions( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=' . $this->plugin_options_slug ) ) . '">' . esc_html__( 'Settings', 'anual-archive' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Admin options page
	 */
	public function options_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'anual-archive' ) );
		}

		$allowed_links = array(
			'a' => array(
				'href'   => array(),
				'target' => array(),
				'rel'    => array(),
			),
		);

		$like_it_arr = array(
			__( 'really tied the room together', 'anual-archive' ),
			__( 'made you feel all warm and fuzzy on the inside', 'anual-archive' ),
			__( 'restored your faith in humanity... even if only for a fleeting second', 'anual-archive' ),
			__( 'rocked your world', 'anual-archive' ),
			__( 'inspired you to commit a random act of kindness', 'anual-archive' ),
			__( 'encouraged more regular flossing of the teeth', 'anual-archive' ),
			__( 'helped organize your life in the small ways that matter', 'anual-archive' ),
			__( 'saved your minutes--if not tens of minutes--writing your own solution', 'anual-archive' ),
			__( 'brightened your day... or darkened if you are trying to sleep in', 'anual-archive' ),
			__( 'caused you to dance a little jig of joy and joyousness', 'anual-archive' ),
			__( 'inspired you to tweet a little @twinpictues social love', 'anual-archive' ),
			__( 'helped you keep the funk alive', 'anual-archive' ),
			sprintf(
				/* translators: %s: opening anchor tag */
				__( '%ssoften hands while you do dishes</a>', 'anual-archive' ),
				'<a href="https://www.youtube.com/watch?v=dvQ28F5fOdU" target="_blank" rel="noopener noreferrer">'
			),
			sprintf(
				/* translators: %s: opening anchor tag */
				__( '%shelped that little old lady find the beef</a>', 'anual-archive' ),
				'<a href="https://www.youtube.com/watch?v=Ug75diEyiA0" target="_blank" rel="noopener noreferrer">'
			),
		);

		$like_it = $like_it_arr[ array_rand( $like_it_arr ) ];

		$this->_set_options();
		$options = $this->options;
		?>
		<div class="wrap">
			<h2><?php echo esc_html( $this->plugin_name ); ?></h2>
		</div>

		<div class="postbox-container metabox-holder meta-box-sortables" style="width: 69%">
			<div style="margin:0 5px;">
				<div class="postbox">
					<h3 class="handle"><?php esc_html_e( 'Annual Archive Settings', 'anual-archive' ); ?></h3>
					<div class="inside">
						<form method="post" action="options.php">
							<?php settings_fields( $this->domain ); ?>

							<fieldset class="options">
								<table class="form-table">
									<tr>
										<th>
											<label for="<?php echo esc_attr( $this->options_name . '_custom_css' ); ?>">
												<?php esc_html_e( 'Custom Style', 'anual-archive' ); ?>:
											</label>
										</th>
										<td>
											<textarea id="<?php echo esc_attr( $this->options_name . '_custom_css' ); ?>" name="<?php echo esc_attr( $this->options_name ); ?>[custom_css]" style="width: 100%; height: 150px;"><?php echo esc_textarea( $options['custom_css'] ); ?></textarea>
											<br />
											<span class="description"><?php esc_html_e( 'Custom CSS style for ultimate flexibility', 'anual-archive' ); ?></span>
										</td>
									</tr>

									<tr>
										<th><?php esc_html_e( 'CPT Archive Permalinks', 'anual-archive' ); ?>:</th>
										<td>
											<label for="use_cpt_archive">
												<input type="checkbox" id="use_cpt_archive" name="<?php echo esc_attr( $this->options_name ); ?>[use_cpt_archive]" value="1" <?php checked( $options['use_cpt_archive'], '1' ); ?> />
												<?php esc_html_e( 'Use CPT Archive Permalinks', 'anual-archive' ); ?>
											</label>
											<br />
											<span class="description">
												<?php
												echo wp_kses(
													sprintf(
														/* translators: 1: opening link tag, 2: closing link tag */
														__( 'Use %1$sget_post_type_archive_link%2$s to generate the permalink for custom post type archives.', 'anual-archive' ),
														'<a href="https://developer.wordpress.org/reference/functions/get_post_type_archive_link/" target="_blank" rel="noopener noreferrer">',
														'</a>'
													),
													$allowed_links
												);
												?>
											</span>
										</td>
									</tr>

									<tr>
										<th><?php esc_html_e( 'Level Up!', 'anual-archive' ); ?>:</th>
										<td>
											<p>
												<?php
												echo wp_kses(
													sprintf(
														/* translators: 1: opening pro link, 2: closing link, 3: opening support link, 4: closing link */
														__( '%1$sArchive-Pro-Matic%2$s offers advanced features such as archives by quarter, season, single and multiple categories. Included is a %3$svery high level of personal support%4$s.', 'anual-archive' ),
														'<a href="https://pluginoven.com/premium-plugins/archive-pro-matic/?utm_source=annual-archive&utm_medium=plugin-settings-page&utm_content=archive-pro-matic&utm_campaign=archive-pro-level-up" target="_blank" rel="noopener noreferrer">',
														'</a>',
														'<a href="https://pluginoven.com/premium-plugins/archive-pro-matic/testimonials/?utm_source=annual-archive&utm_medium=plugin-settings-page&utm_content=archive-pro-matic&utm_campaign=archive-pro-support" target="_blank" rel="noopener noreferrer">',
														'</a>'
													),
													$allowed_links
												);
												?>
											</p>
										</td>
									</tr>
								</table>
							</fieldset>

							<p class="submit" style="margin-bottom: 20px;">
								<?php submit_button( __( 'Save Changes', 'anual-archive' ), 'primary', 'submit', false ); ?>
							</p>
						</form>
					</div>
				</div>
			</div>
		</div>

		<div class="postbox-container side metabox-holder meta-box-sortables" style="width:29%;">
			<div style="margin:0 5px;">
				<div class="postbox">
					<h3 class="handle"><?php esc_html_e( 'About', 'anual-archive' ); ?></h3>
					<div class="inside">
						<h4><?php echo esc_html( $this->plugin_name . ' ' . __( 'Version', 'anual-archive' ) . ' ' . $this->version ); ?></h4>
						<p>
							<?php
							echo wp_kses(
								sprintf(
									/* translators: 1: docs link open, 2: link close, 3: support link open, 4: link close, 5: translate link open, 6: link close */
									__( 'A %1$scomplete listing of shortcode options and attribute demos%2$s are available, as well as %3$sfree, open-source community support%4$s. Translate Annual Archive into any language using the WordPress %5$scommunity translation tool%6$s.', 'anual-archive' ),
									'<a href="https://pluginoven.com/plugins/annual-archive/documentation/" target="_blank" rel="noopener noreferrer">',
									'</a>',
									'<a href="https://wordpress.org/support/plugin/anual-archive" target="_blank" rel="noopener noreferrer">',
									'</a>',
									'<a href="https://translate.wordpress.org/projects/wp-plugins/anual-archive" target="_blank" rel="noopener noreferrer">',
									'</a>'
								),
								$allowed_links
							);
							?>
						</p>
						<ul>
							<li>
								<?php
								echo wp_kses(
									sprintf(
										/* translators: 1: link open, 2: link close */
										__( '%1$sDetailed documentation%2$s, complete with working demonstrations of all shortcode attributes, is available for your instructional enjoyment.', 'anual-archive' ),
										'<a href="https://pluginoven.com/plugins/annual-archive/documentation/" target="_blank" rel="noopener noreferrer">',
										'</a>'
									),
									$allowed_links
								);
								?>
							</li>
							<li>
								<?php
								echo wp_kses(
									sprintf(
										/* translators: 1: random compliment, 2: review link open, 3: link close */
										__( 'If this plugin %1$s, please consider %2$ssharing your story%3$s with others.', 'anual-archive' ),
										$like_it,
										'<a href="https://wordpress.org/support/plugin/anual-archive/reviews/" target="_blank" rel="noopener noreferrer">',
										'</a>'
									),
									$allowed_links
								);
								?>
							</li>
							<li>
								<?php
								echo wp_kses(
									sprintf(
										/* translators: 1: reviews open, 2: close, 3: support open, 4: close, 5: social open, 6: close */
										__( 'Your %1$sreviews%2$s, %3$sbug-reports, feedback%4$s and %5$scocktail recipes%6$s are always welcomed.', 'anual-archive' ),
										'<a href="https://wordpress.org/support/plugin/anual-archive/reviews/" target="_blank" rel="noopener noreferrer">',
										'</a>',
										'<a href="https://wordpress.org/support/plugin/anual-archive/" target="_blank" rel="noopener noreferrer">',
										'</a>',
										'<a href="https://www.facebook.com/twinpictures" target="_blank" rel="noopener noreferrer">',
										'</a>'
									),
									$allowed_links
								);
								?>
							</li>
						</ul>
					</div>
				</div>
			</div>
			<div class="clear"></div>
		</div>
		<?php
	}

	/**
	 * Set options from save values or defaults
	 */
	public function _set_options() {
		$saved_options = get_option( $this->options_name );

		// backwards compatible (old values)
		if ( empty( $saved_options ) ) {
			$saved_options = get_option( $this->domain . 'options' );
		}

		if ( ! empty( $saved_options ) && is_array( $saved_options ) ) {
			foreach ( $this->options as $key => $option ) {
				$this->options[ $key ] = empty( $saved_options[ $key ] ) ? '' : $saved_options[ $key ];
			}
		}
	}
}

/**
 * Create instance
 */
$WP_Plugin_Annual_Archive = new WP_Plugin_Annual_Archive();

/**
 * Widget
 */
class Annual_Archive_Widget extends WP_Widget {

	public function __construct() {
		$widget_ops = array(
			'classname'   => 'Annual_Archive_Widget',
			'description' => __( 'Display daily, weekly, monthly or annual archives with a sidebar widget or shortcode', 'anual-archive' ),
		);

		parent::__construct( 'Annual_Archive_Widget', __( 'Annual Archive', 'anual-archive' ), $widget_ops );
	}

	public function widget( $args, $instance ) {
		$before_widget = isset( $args['before_widget'] ) ? $args['before_widget'] : '';
		$after_widget  = isset( $args['after_widget'] ) ? $args['after_widget'] : '';
		$before_title  = isset( $args['before_title'] ) ? $args['before_title'] : '';
		$after_title   = isset( $args['after_title'] ) ? $args['after_title'] : '';

		$format          = empty( $instance['format'] ) ? 'html' : apply_filters( 'widget_format', $instance['format'] );
		$type            = empty( $instance['type'] ) ? 'yearly' : apply_filters( 'widget_type', $instance['type'] );
		$before          = empty( $instance['before'] ) ? '' : apply_filters( 'widget_before', $instance['before'] );
		$after           = empty( $instance['after'] ) ? '' : apply_filters( 'widget_after', $instance['after'] );
		$limit           = isset( $instance['limit'] ) ? apply_filters( 'widget_limit', $instance['limit'] ) : '';
		$raw_title       = empty( $instance['title'] ) ? '' : $instance['title'];
		$title           = apply_filters( 'widget_title', $raw_title, $instance, $this->id_base );
		$show_post_count = empty( $instance['show_post_count'] ) ? 0 : absint( $instance['show_post_count'] );
		$order           = empty( $instance['order'] ) ? 'DESC' : apply_filters( 'widget_order', $instance['order'] );
		$alpha_order     = empty( $instance['alpha_order'] ) ? 'ASC' : apply_filters( 'widget_alpha_order', $instance['alpha_order'] );
		$post_order      = empty( $instance['post_order'] ) ? 'DESC' : apply_filters( 'widget_post_order', $instance['post_order'] );
		$select_text     = empty( $instance['select_text'] ) ? '' : apply_filters( 'widget_slelect_text', $instance['select_text'] );
		$post_type       = empty( $instance['post_type'] ) ? 'post' : apply_filters( 'widget_post_type', $instance['post_type'] );

		if ( empty( $show_post_count ) && ! empty( $instance['showcount'] ) ) {
			$show_post_count = absint( $instance['showcount'] );
		}

		echo $before_widget;
		if ( ! empty( $title ) ) {
			echo $before_title . esc_html( $title ) . $after_title;
		}

		if ( $format === 'option' ) {
			if ( $select_text ) {
				$dtitle = $select_text;
			} else {
				$dtitle = __( 'Select Year', 'anual-archive' );
				if ( $type === 'monthly' ) {
					$dtitle = __( 'Select Month', 'anual-archive' );
				} elseif ( $type === 'weekly' ) {
					$dtitle = __( 'Select Week', 'anual-archive' );
				} elseif ( $type === 'daily' ) {
					$dtitle = __( 'Select Day', 'anual-archive' );
				} elseif ( $type === 'postbypost' || $type === 'alpha' ) {
					$dtitle = __( 'Select Post', 'anual-archive' );
				}
			}
			?>
			<select name="archive-dropdown" onchange="if(this.value){document.location.href=this.value;}">
				<option value=""><?php echo esc_html( $dtitle ); ?></option>
				<?php
				WP_Plugin_Annual_Archive::wp_get_archives_advanced(
					apply_filters(
						'widget_archive_dropdown_args',
						array(
							'type'            => $type,
							'format'          => 'option',
							'show_post_count' => $show_post_count,
							'limit'           => $limit,
							'order'           => $order,
							'alpha_order'     => $alpha_order,
							'post_order'      => $post_order,
						)
					)
				);
				?>
			</select>
			<?php
		} else {
			?>
			<ul>
				<?php
				WP_Plugin_Annual_Archive::wp_get_archives_advanced(
					apply_filters(
						'widget_archive_args',
						array(
							'type'            => $type,
							'limit'           => $limit,
							'format'          => $format,
							'before'          => wp_kses_post( $before ),
							'after'           => wp_kses_post( $after ),
							'show_post_count' => $show_post_count,
							'post_type'       => sanitize_key( $post_type ),
							'order'           => $order,
							'alpha_order'     => $alpha_order,
							'post_order'      => $post_order,
							'select_text'     => $select_text,
						)
					)
				);
				?>
			</ul>
			<?php
		}

		echo $after_widget;
	}

	public function update( $new_instance, $old_instance ) {
		$allowed_types   = array( 'daily', 'weekly', 'monthly', 'yearly', 'decade', 'alpha', 'postbypost' );
		$allowed_formats = array( 'html', 'option', 'link', 'custom' );
		$allowed_dir     = array( 'ASC', 'DESC' );

		$instance                    = array();
		$instance['title']           = isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '';
		$instance['show_post_count'] = ! empty( $new_instance['show_post_count'] ) ? 1 : 0;

		$raw_type         = isset( $new_instance['type'] ) ? sanitize_key( $new_instance['type'] ) : 'yearly';
		$instance['type'] = in_array( $raw_type, $allowed_types, true ) ? $raw_type : 'yearly';

		$raw_format         = isset( $new_instance['format'] ) ? sanitize_key( $new_instance['format'] ) : 'html';
		$instance['format'] = in_array( $raw_format, $allowed_formats, true ) ? $raw_format : 'html';

		$instance['before']      = isset( $new_instance['before'] ) ? wp_kses_post( $new_instance['before'] ) : '';
		$instance['after']       = isset( $new_instance['after'] ) ? wp_kses_post( $new_instance['after'] ) : '';
		$instance['limit']       = ( isset( $new_instance['limit'] ) && $new_instance['limit'] !== '' ) ? absint( $new_instance['limit'] ) : '';
		$instance['post_type']   = ! empty( $new_instance['post_type'] ) ? sanitize_key( $new_instance['post_type'] ) : 'post';

		$raw_order         = isset( $new_instance['order'] ) ? strtoupper( sanitize_text_field( $new_instance['order'] ) ) : 'DESC';
		$instance['order'] = in_array( $raw_order, $allowed_dir, true ) ? $raw_order : 'DESC';

		$raw_alpha               = isset( $new_instance['alpha_order'] ) ? strtoupper( sanitize_text_field( $new_instance['alpha_order'] ) ) : 'ASC';
		$instance['alpha_order'] = in_array( $raw_alpha, $allowed_dir, true ) ? $raw_alpha : 'ASC';

		$raw_post               = isset( $new_instance['post_order'] ) ? strtoupper( sanitize_text_field( $new_instance['post_order'] ) ) : 'DESC';
		$instance['post_order'] = in_array( $raw_post, $allowed_dir, true ) ? $raw_post : 'DESC';

		$instance['select_text'] = isset( $new_instance['select_text'] ) ? sanitize_text_field( $new_instance['select_text'] ) : '';

		return $instance;
	}

	public function form( $instance ) {
		$title           = empty( $instance['title'] ) ? '' : $instance['title'];
		$show_post_count = empty( $instance['show_post_count'] ) ? 0 : absint( $instance['show_post_count'] );
		$format          = empty( $instance['format'] ) ? 'html' : $instance['format'];
		$type            = empty( $instance['type'] ) ? 'yearly' : $instance['type'];
		$limit           = empty( $instance['limit'] ) ? '' : absint( $instance['limit'] );
		$post_type       = empty( $instance['post_type'] ) ? 'post' : $instance['post_type'];
		$before          = empty( $instance['before'] ) ? '' : $instance['before'];
		$after           = empty( $instance['after'] ) ? '' : $instance['after'];
		$order           = empty( $instance['order'] ) ? 'DESC' : strtoupper( (string) $instance['order'] );
		$alpha_order     = empty( $instance['alpha_order'] ) ? 'ASC' : strtoupper( (string) $instance['alpha_order'] );
		$post_order      = empty( $instance['post_order'] ) ? 'DESC' : strtoupper( (string) $instance['post_order'] );
		$select_text     = empty( $instance['select_text'] ) ? '' : $instance['select_text'];

		if ( empty( $show_post_count ) && ! empty( $instance['showcount'] ) ) {
			$show_post_count = absint( $instance['showcount'] );
		}
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">
				<?php esc_html_e( 'Title:', 'anual-archive' ); ?>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
			</label>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'show_post_count' ) ); ?>">
				<input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'show_post_count' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'show_post_count' ) ); ?>" value="1" <?php checked( $show_post_count, 1 ); ?> />
				&nbsp;&nbsp;<?php esc_html_e( 'Show post counts', 'anual-archive' ); ?>
			</label>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'type' ) ); ?>">
				<?php esc_html_e( 'Archive type:', 'anual-archive' ); ?>
				<select name="<?php echo esc_attr( $this->get_field_name( 'type' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'type' ) ); ?>" class="annual_archive_type_select">
					<?php
					$types_arr = array(
						'daily'      => __( 'Daily', 'anual-archive' ),
						'weekly'     => __( 'Weekly', 'anual-archive' ),
						'monthly'    => __( 'Monthly', 'anual-archive' ),
						'yearly'     => __( 'Yearly', 'anual-archive' ),
						'decade'     => __( 'Decade', 'anual-archive' ),
						'alpha'      => __( 'Alpha', 'anual-archive' ),
						'postbypost' => __( 'Post By Post', 'anual-archive' ),
					);
					foreach ( $types_arr as $key => $value ) {
						echo '<option value="' . esc_attr( $key ) . '" ' . selected( $type, $key, false ) . '>' . esc_html( $value ) . '</option>';
					}
					?>
				</select>
			</label>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'format' ) ); ?>">
				<?php esc_html_e( 'Format:', 'anual-archive' ); ?>
				<select name="<?php echo esc_attr( $this->get_field_name( 'format' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'format' ) ); ?>">
					<?php
					$format_arr = array(
						'html'   => __( 'HTML', 'anual-archive' ),
						'option' => __( 'Option', 'anual-archive' ),
						'link'   => __( 'Link', 'anual-archive' ),
						'custom' => __( 'Custom', 'anual-archive' ),
					);
					foreach ( $format_arr as $key => $value ) {
						echo '<option value="' . esc_attr( $key ) . '" ' . selected( $format, $key, false ) . '>' . esc_html( $value ) . '</option>';
					}
					?>
				</select>
			</label>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'post_type' ) ); ?>">
				<?php esc_html_e( 'Post Type:', 'anual-archive' ); ?>
				<select name="<?php echo esc_attr( $this->get_field_name( 'post_type' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'post_type' ) ); ?>">
					<?php
					$post_types = get_post_types( array( 'public' => true ), 'objects' );
					foreach ( $post_types as $pt_key => $pt_obj ) {
						echo '<option value="' . esc_attr( $pt_key ) . '" ' . selected( $post_type, $pt_key, false ) . '>' . esc_html( $pt_obj->labels->singular_name ) . '</option>';
					}
					?>
				</select>
			</label>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>">
				<?php esc_html_e( 'Limit:', 'anual-archive' ); ?>
				<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'limit' ) ); ?>" type="number" min="1" step="1" value="<?php echo esc_attr( $limit ); ?>" />
			</label>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'before' ) ); ?>">
				<?php esc_html_e( 'Before:', 'anual-archive' ); ?>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'before' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'before' ) ); ?>" type="text" value="<?php echo esc_attr( $before ); ?>" />
			</label>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'after' ) ); ?>">
				<?php esc_html_e( 'After:', 'anual-archive' ); ?>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'after' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'after' ) ); ?>" type="text" value="<?php echo esc_attr( $after ); ?>" />
			</label>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'order' ) ); ?>">
				<?php esc_html_e( 'Order:', 'anual-archive' ); ?>
				<select name="<?php echo esc_attr( $this->get_field_name( 'order' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'order' ) ); ?>">
					<option value="DESC" <?php selected( $order, 'DESC' ); ?>><?php esc_html_e( 'DESC', 'anual-archive' ); ?></option>
					<option value="ASC" <?php selected( $order, 'ASC' ); ?>><?php esc_html_e( 'ASC', 'anual-archive' ); ?></option>
				</select>
			</label>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'alpha_order' ) ); ?>">
				<?php esc_html_e( 'Alpha Order:', 'anual-archive' ); ?>
				<select name="<?php echo esc_attr( $this->get_field_name( 'alpha_order' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'alpha_order' ) ); ?>">
					<option value="ASC" <?php selected( $alpha_order, 'ASC' ); ?>><?php esc_html_e( 'ASC', 'anual-archive' ); ?></option>
					<option value="DESC" <?php selected( $alpha_order, 'DESC' ); ?>><?php esc_html_e( 'DESC', 'anual-archive' ); ?></option>
				</select>
			</label>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'post_order' ) ); ?>">
				<?php esc_html_e( 'Post Order:', 'anual-archive' ); ?>
				<select name="<?php echo esc_attr( $this->get_field_name( 'post_order' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'post_order' ) ); ?>">
					<option value="DESC" <?php selected( $post_order, 'DESC' ); ?>><?php esc_html_e( 'DESC', 'anual-archive' ); ?></option>
					<option value="ASC" <?php selected( $post_order, 'ASC' ); ?>><?php esc_html_e( 'ASC', 'anual-archive' ); ?></option>
				</select>
			</label>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'select_text' ) ); ?>">
				<?php esc_html_e( 'Dropdown Default Text:', 'anual-archive' ); ?>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'select_text' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'select_text' ) ); ?>" type="text" value="<?php echo esc_attr( $select_text ); ?>" />
			</label>
		</p>
		<?php
	}
}

add_action( 'widgets_init', 'annual_archive_register_widget' );
function annual_archive_register_widget() {
	if ( class_exists( 'Annual_Archive_Widget' ) ) {
		register_widget( 'Annual_Archive_Widget' );
	}
}
