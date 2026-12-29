<?php
/**
 * Plugin Name: Photo Gallery by Re Gallery: Responsive Image Gallery with AI SEO
 * Description: Photo gallery plugin that writes your image SEO with a built-in AI. Create responsive image galleries in minutes.
 * Version: 1.20.30
 * Requires at least: 5.0
 * Requires PHP: 7.0
 * Author: Re Gallery Team
 * Plugin URI:  https://regallery.team/?utm_source=wordpress_plugin&utm_medium=plugin_uri
 * Author URI:  https://regallery.team/?utm_source=wordpress_plugin&utm_medium=author_uri
 * Text Domain: regallery
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 */

defined('ABSPATH') || die('Access Denied');

final class REACG {
  /**
   * The single instance of the class.
   */
  protected static $_instance = null;

  public $plugin_dir = '';
  public $plugin_url = '';
  public $main_file = '';
  public $version = '1.20.30';
  public $prefix = 'reacg';
  public $shortcode = 'REACG';
  public $nicename = 'Re Gallery';
  public $author = 'Re Gallery Team';
  public $website_url = 'https://regallery.team';
  public $pricing_url = 'https://regallery.team/pricing';
  public $demo_url = 'https://regallery.team/core/demo/';
  public $blog_url = 'https://regallery.team/core/blog/';
  public $wp_plugin_url = "https://wordpress.org/support/plugin/regallery";
  public $core_rest_url_v1 = "https://regallery.team/core/wp-json/reacgcore/v1/";
  public $core_rest_url_v2 = "https://regallery.team/core/wp-json/reacgcore/v2/";
  public $core_rest_url_v3 = "https://regallery.team/core/wp-json/reacgcore/v3/";
  public $nonce = 'reacg_nonce';
  public $rest_root = "";
  public $rest_nonce = "";
  public $no_image = '/assets/images/no_image.png';
  /* $abspath variable is using as defined APSPATH doesn't work in wordpress.com */
  public $abspath = '';

  public $allowed_post_types = [];
  public $woocommerce_is_active = FALSE;

  /**
   * Ensures only one instance is loaded or can be loaded.
   *
   * @return  self|null
   */
  public static function instance() {
    if ( is_null( self::$_instance ) ) {
      self::$_instance = new self();
    }
    return self::$_instance;
  }

  public function __construct() {
    $this->define_constants();
    $this->add_actions();
  }

  private function define_constants() {
    $this->plugin_dir = WP_PLUGIN_DIR . "/" . plugin_basename(dirname(__FILE__));

    require_once $this->plugin_dir . '/framework/REACGLibrary.php';
    require_once $this->plugin_dir . '/builders/class-builders-loader.php';

    $this->abspath = REACGLibrary::get_abspath();
    $this->plugin_url = plugins_url(plugin_basename(dirname(__FILE__)));
    $this->main_file = plugin_basename(__FILE__);

    add_action('init', array($this, 'define_translatable_constants'));

    define('REACG_PLUGIN_DIR', $this->plugin_dir );
    define('REACG_PLUGIN_URL', $this->plugin_url );
    $plugin_assets_base_url = $this->plugin_url;
    // Some hosts inject query tokens before the real path.
    // Remove only that token while keeping the path segment.
    $plugin_assets_base_url = preg_replace('/\?[^\/]+(?=\/)/', '', $plugin_assets_base_url);
    // Also strip any regular trailing query/hash if present.
    $plugin_assets_base_url = preg_replace('/[?#].*$/', '', $plugin_assets_base_url);
    define('REACG_PLUGIN_ASSETS_URL', rtrim($plugin_assets_base_url, '/') . '/assets/js/' );
    define('REACG_CUSTOM_POST_TYPE', 'reacg' );
    define('REACG_CATEGORY_TAXONOMY', 'regallery_category' );
    define('REACG_PREFIX', $this->prefix );
    define('REACG_NICENAME', $this->nicename );
    define('REACG_AUTHOR', $this->author );
    define('REACG_WEBSITE_URL', $this->website_url );
    define('REACG_WEBSITE_URL_UTM', add_query_arg(['utm_source' => 'wordpress_plugin', 'utm_content' => $this->version], $this->website_url) );
    define('REACG_PRICING_URL', $this->pricing_url );
    define('REACG_PRICING_URL_UTM', add_query_arg(['utm_source' => 'wordpress_plugin', 'utm_content' => $this->version], $this->pricing_url) );
    define('REACG_BLOG_URL', $this->blog_url );
    define('REACG_BLOG_URL_UTM', add_query_arg(['utm_source' => 'wordpress_plugin', 'utm_content' => $this->version], $this->blog_url) );
    define('REACG_DEMO_URL', $this->demo_url );
    define('REACG_DEMO_URL_UTM', add_query_arg(['utm_source' => 'wordpress_plugin', 'utm_content' => $this->version], $this->demo_url) );
    define('REACG_VERSION', $this->version );
    define('REACG_NONCE', $this->nonce );
    define('REACG_WP_PLUGIN_URL', $this->wp_plugin_url );
    define('REACG_WP_PLUGIN_SUPPORT_URL', $this->wp_plugin_url . '/#new-topic-0' );
    define('REACG_WP_PLUGIN_REVIEW_URL', $this->wp_plugin_url . '/reviews#new-post' );
    define('REACG_PLAYGROUND', REACGLibrary::is_playground( $this->plugin_url ) );
    define('REACG_FREE_TRIAL_DAYS', 7);
  }

  /**
   * Actions.
   */
  private function add_actions() {
    add_action('init', array($this, 'post_type_gallery'), 9);
    add_action('init', array($this, 'shortcode'));
    add_action('init', array($this, 'deactivation'));
    add_action('init', array($this, 'form'));
    add_action('init', array($this, 'demo'));
    add_action('init', array($this, 'migration'));

    // Register scripts/styles.
    add_action('wp_enqueue_scripts', array($this, 'register_frontend_scripts'));
    add_action('admin_enqueue_scripts', array($this, 'register_admin_scripts'));

    // Keep the main React bundle out of the caching/optimization plugins' minified copies.
    // The bundle holds the hashed chunk names, so a stale copy requests chunks that no longer exist.
    add_filter('script_loader_tag', array($this, 'script_loader_tag'), 10, 2);
    add_filter('rocket_exclude_js', array($this, 'exclude_bundle_from_optimizers'));
    add_filter('litespeed_optimize_js_excludes', array($this, 'exclude_bundle_from_optimizers'));
    add_filter('autoptimize_filter_js_exclude', array($this, 'exclude_bundle_from_optimizers'));
    // Purge the caching plugins once after the plugin is updated.
    add_action('admin_init', array($this, 'maybe_purge_caches_on_update'));

    // Initialize shared builder integrations.
    REACG_Builders_Loader::init();

    // Register Divi module.
    add_action( 'divi_extensions_init', array($this, 'initialize_divi_extension') );
    add_action( 'wp_ajax_reacg_divi_preview', array( $this, 'reacg_divi_preview' ) );

    // Register WP Bakery widget.
    add_action( 'vc_before_init', array($this, 'register_wpbakery_widget') );

    // Actions on the plugin activate/deactivate.
    register_activation_hook(__FILE__, array($this, 'global_activate'));
    add_action('wpmu_new_blog', array($this, 'new_blog_added'), 10, 6);
    register_deactivation_hook( __FILE__, array($this, 'global_deactivate'));

    add_action('init', array($this, 'load_string'), 8);
    add_action('admin_init', array($this, 'do_activation_redirect'));

    add_filter('body_class', [$this, 'add_body_class']);

    require_once ($this->plugin_dir . '/includes/admin-notices.php');
    new REACG_Admin_Notices();
  }

  public function add_body_class($classes) {
    if (defined('REACG_VERSION')) {
      $classes[] = 'reacg';
    }

    return $classes;
  }

  /**
   * Translations should be loaded at the init.
   *
   * @return void
   */
  public function define_translatable_constants() {
    $this->allowed_post_types = [
      'post' => ['title' => __('Posts', 'regallery'), 'class' => 'dashicons-admin-post'],
      'page' => ['title' => __('Pages', 'regallery'), 'class' => 'dashicons-admin-page'],
      'postdynamic' => ['title' => __('Posts', 'regallery'), 'class' => 'dashicons-admin-post reacg-dynamic'],
      'pagedynamic' => ['title' => __('Pages', 'regallery'), 'class' => 'dashicons-admin-page reacg-dynamic'],
    ];
    $this->woocommerce_is_active = class_exists( 'WooCommerce' );
    if ( $this->woocommerce_is_active ) {
      $this->allowed_post_types['product'] = [ 'title' => __('WooCommerce Products', 'regallery'), 'class' => 'dashicons-archive' ];
      $this->allowed_post_types['productdynamic'] = [ 'title' => __('WooCommerce Products', 'regallery'), 'class' => 'dashicons-archive reacg-dynamic' ];
    }

    define('REACG_ALLOWED_POST_TYPES', $this->allowed_post_types);
    define('REACG_BUY_NOW_TEXT', esc_html__('Upgrade to Pro', 'regallery') );
  }

  /**
   * Load translated strings.
   */
  public function load_string() {
    add_filter('load_textdomain_mofile', [ $this, 'prefer_bundled_mofile' ], 10, 2);
    add_filter('load_script_translation_file', [ $this, 'prefer_bundled_script_translation' ], 10, 3);
    load_plugin_textdomain( 'regallery', false, plugin_basename(dirname(__FILE__)) . '/languages' );
  }

  /**
   * Prefer bundled .mo translations over partial global WordPress.org packs when present.
   *
   * @param string $mofile Path to the MO file.
   * @param string $domain Text domain.
   *
   * @return string
   */
  public function prefer_bundled_mofile($mofile, $domain) {
    if ( $domain !== 'regallery' || !is_string($mofile) || !defined('WP_LANG_DIR') ) {
      return $mofile;
    }

    $global_plugins_dir = wp_normalize_path(WP_LANG_DIR . '/plugins/');
    if ( strpos(wp_normalize_path($mofile), $global_plugins_dir) !== 0 ) {
      return $mofile;
    }

    $bundled = $this->plugin_dir . '/languages/' . basename($mofile);
    if ( file_exists($bundled) ) {
      return $bundled;
    }

    return $mofile;
  }

  /**
   * Prefer bundled script .json translations over partial global WordPress.org packs when present.
   *
   * @param string|false $file   Path to the translation file.
   * @param string       $handle Script handle.
   * @param string       $domain Text domain.
   *
   * @return string|false
   */
  public function prefer_bundled_script_translation($file, $handle, $domain) {
    if ( $domain !== 'regallery' || !is_string($file) || !defined('WP_LANG_DIR') ) {
      return $file;
    }

    $global_plugins_dir = wp_normalize_path(WP_LANG_DIR . '/plugins/');
    if ( strpos(wp_normalize_path($file), $global_plugins_dir) !== 0 ) {
      return $file;
    }

    $bundled = $this->plugin_dir . '/languages/' . basename($file);
    if ( file_exists($bundled) ) {
      return $bundled;
    }

    return $file;
  }


  public function initialize_divi_extension() {
    // Check for Divi 5 support first.
    // ET_Core_PortablePlugin is not always loaded this early on frontend requests,
    // so rely on the version constant here and let the module self-guard later.
    if ( defined( 'ET_CORE_VERSION' ) ) {
      $divi_version = (int) explode('.', ET_CORE_VERSION)[0];
      
      // Load appropriate extension based on Divi version
      if ( $divi_version >= 5 ) {
        // $this->divi5_loaded = TRUE;
        require_once ($this->plugin_dir . '/builders/divi/includes/divi-5.php');
      } else {
        // Divi 4 support
        if ( class_exists( 'ET_Builder_Element' ) ) {
          require_once ($this->plugin_dir . '/builders/divi/includes/divi.php');
        }
      }
    } elseif ( class_exists( 'ET_Builder_Element' ) ) {
      // Fallback for older Divi versions without ET_CORE_VERSION
      require_once ($this->plugin_dir . '/builders/divi/includes/divi.php');
    }
  }

  /**
   * AJAX preview endpoint for the Divi 5 module.
   *
   * Divi's extension bootstrap is not guaranteed to run on admin-ajax requests,
   * so we register the endpoint from the plugin bootstrap and load the module on demand.
   */
  public function reacg_divi_preview() {
    require_once $this->plugin_dir . '/builders/divi/includes/REACGDivi5Module.php';

    if ( class_exists( 'REACG_Divi5Module' ) ) {
      $module = new REACG_Divi5Module();
      $module->preview();
    }

    wp_send_json_error(
      array(
        'message' => esc_html__( 'Unable to load the Divi preview handler.', 'regallery' ),
      ),
      500
    );
  }

  public function register_wpbakery_widget() {
    if ( ! function_exists( 'vc_map' ) ) {
      return;
    }
    REACGLibrary::enqueue_scripts();
    require_once ($this->plugin_dir . '/builders/wpbakery/wpbakery.php');

    new REACG_WPBakery($this);
  }

  /**
   * Create custom post types.
   */
  public function post_type_gallery() {
    $this->rest_root = rest_url() . "reacg/v1/";
    $this->rest_nonce = wp_create_nonce( 'wp_rest' );
    define('REACG_REST_NONCE', $this->rest_nonce );
    require_once($this->plugin_dir . '/includes/gallery.php');
    new REACG_Gallery( $this );
    require_once($this->plugin_dir . '/includes/posts.php');
    new REACG_Posts( $this );
    require_once($this->plugin_dir . '/includes/embed.php');
    new REACG_Embed( $this );
  }

  /**
   * Add a shortcode.
   */
  public function shortcode() {
    require_once($this->plugin_dir . '/includes/shortcode.php');
    new REACG_Shortcode( $this );
  }

  /**
   * Add a functional to the deactivation.
   */
  public function deactivation() {
    require_once($this->plugin_dir . '/includes/deactivate.php');
    new REACG_Deactivate( $this );
  }

  public function form() {
    require_once($this->plugin_dir . '/includes/form.php');
    new REACG_Form( $this, 'support' );
  }

  /**
   * Add a functional to import demo content.
   */
  public function demo($redirect = FALSE) {
    require_once($this->plugin_dir . '/includes/demo.php');
    return new REACG_Demo($redirect);
  }

  /**
   * Register universal migration engine.
   */
  public function migration() {
    require_once($this->plugin_dir . '/includes/migration.php');
    new REACG_Migration($this);
  }

  /**
   * Register general scripts/styles.
   */
  public function register_general_scripts() {
    $required_scripts = [];
    $required_styles = [];

    $used_fonts = is_admin() ? REACGLibrary::get_fonts(FALSE) : REACGLibrary::get_used_fonts();
    if ( !empty($used_fonts) ) {
      // Google Fonts CSS API allows a maximum of 120 font families per request.
      // We chunk the font array into groups of 100 to avoid the "403: Too many font families requested" error.
      $chunks = array_chunk($used_fonts, 100);
      foreach ( $chunks as $i => $chunk ) {
        $query = implode("|", str_replace(' ', '+', $chunk));

        $url = 'https://fonts.googleapis.com/css?family=' . $query;
        $url .= '&subset=greek,latin,greek-ext,vietnamese,cyrillic-ext,latin-ext,cyrillic';
        $version = md5( $url ); // Cache bust when fonts change
        $handle = $this->prefix . '_fonts_' . $i;
        wp_register_style($handle, $url, [], $version);
        $required_styles[] = $handle;
      }
    }

    wp_register_style($this->prefix . '_general', $this->plugin_url . '/assets/css/general.css', $required_styles, $this->version);
    wp_register_script($this->prefix . '_thumbnails', $this->plugin_url . '/assets/js/wp-gallery.js', array_merge($required_scripts, ['wp-i18n']), $this->version, TRUE);
    if ( function_exists('wp_set_script_translations') ) {
      wp_set_script_translations($this->prefix . '_thumbnails', 'regallery', $this->plugin_dir . '/languages');
    }
    wp_localize_script( $this->prefix . '_thumbnails', 'reacg_global', array(
      'rest_root' => esc_url_raw( $this->rest_root ),
      'rest_nonce' => $this->rest_nonce,
      'plugin_url' => $this->plugin_url,
      'plugin_assets_url' => REACG_PLUGIN_ASSETS_URL,
      'upgrade' => [
        'text' => REACG_BUY_NOW_TEXT,
        'url' => add_query_arg( ['utm_campaign' => 'upgrade'], REACG_PRICING_URL_UTM ),
        'discount_url' => add_query_arg( ['utm_campaign' => 'upgrade_with_discount'], REACG_PRICING_URL_UTM ),
      ],
      'demo_url' => add_query_arg( ['utm_campaign' => 'view_demo'], REACG_DEMO_URL_UTM ),
      'layout_urls' => [
        'coverflow' => add_query_arg(['utm_campaign' => 'view_layout_demo', 'utm_source' => 'wordpress_plugin', 'utm_content' => $this->version], $this->website_url . '/core/reacg/depthflow/'),
        'justified' => add_query_arg(['utm_campaign' => 'view_layout_demo', 'utm_source' => 'wordpress_plugin', 'utm_content' => $this->version], $this->website_url . '/core/reacg/smart-rows/'),
        'cards' => add_query_arg(['utm_campaign' => 'view_layout_demo', 'utm_source' => 'wordpress_plugin', 'utm_content' => $this->version], $this->website_url . '/core/reacg/spotlight-ad/'),
        'scroller' => add_query_arg(['utm_campaign' => 'view_layout_demo', 'utm_source' => 'wordpress_plugin', 'utm_content' => $this->version], $this->website_url . '/core/reacg/active-drift/'),
      ],
      'compare_plans_url' => add_query_arg( ['utm_campaign' => 'see_all_features'], REACG_PRICING_URL_UTM . '#see-all-features' ),
      'support_url' => REACG_WP_PLUGIN_SUPPORT_URL,
      'trial_days' => REACG_FREE_TRIAL_DAYS,
      'core_rest_url_v1' => $this->core_rest_url_v1,
      'core_rest_url_v2' => $this->core_rest_url_v2,
      'core_rest_url_v3' => $this->core_rest_url_v3,
      'text' => [
        'load_more' => __('Load more', 'regallery'),
        'view_more' => __('View more', 'regallery'),
        'search' => __('Search', 'regallery'),
        'all' => __('All', 'regallery'),
        'no_data' => __('There is not data.', 'regallery'),
      ],
    ) );
    if ( is_user_logged_in() ) {
      wp_add_inline_script(
        $this->prefix . '_thumbnails',
        '(function(){if(window.__reacgRestNonceHooked)return;window.__reacgRestNonceHooked=true;var origOpen=XMLHttpRequest.prototype.open,origSetHeader=XMLHttpRequest.prototype.setRequestHeader,origSend=XMLHttpRequest.prototype.send;XMLHttpRequest.prototype.open=function(m,u){var r=window.reacg_global&&window.reacg_global.rest_root;this._reacgRest=typeof u==="string"&&r&&u.indexOf(r)===0;this._reacgNonceSet=false;return origOpen.apply(this,arguments);};XMLHttpRequest.prototype.setRequestHeader=function(k){if(typeof k==="string"&&k.toLowerCase()==="x-wp-nonce"){this._reacgNonceSet=true;}return origSetHeader.apply(this,arguments);};XMLHttpRequest.prototype.send=function(){if(this._reacgRest&&!this._reacgNonceSet&&window.reacg_global&&window.reacg_global.rest_nonce){origSetHeader.call(this,"X-WP-Nonce",window.reacg_global.rest_nonce);}return origSend.apply(this,arguments);};})();',
        'before'
      );
    }
  }

  /**
   * Add data attributes to the main bundle so that caching/optimization plugins leave it untouched.
   *
   * data-no-optimize: LiteSpeed Cache, Flying Press, Perfmatters.
   * data-no-minify:   WP Rocket.
   * data-noptimize:   Autoptimize.
   *
   * @param string $tag
   * @param string $handle
   *
   * @return string
   */
  public function script_loader_tag( $tag, $handle ) {
    if ( $handle === $this->prefix . '_thumbnails' && strpos($tag, 'data-no-minify') === FALSE ) {
      $tag = preg_replace('/<script\b/', '<script data-no-optimize="1" data-no-minify="1" data-noptimize="1"', $tag, 1);
    }

    return $tag;
  }

  /**
   * Exclude the main bundle from the JS minification/combination of the optimization plugins.
   *
   * @param array $excluded
   *
   * @return array
   */
  public function exclude_bundle_from_optimizers( $excluded ) {
    $path = rtrim((string) wp_parse_url($this->plugin_url, PHP_URL_PATH), '/') . '/assets/js/wp-gallery.js';
    // Autoptimize passes a comma-separated string, the others pass an array.
    if ( is_string($excluded) ) {
      return strpos($excluded, $path) === FALSE ? trim($excluded . ',' . $path, ',') : $excluded;
    }
    if ( !is_array($excluded) ) {
      $excluded = [];
    }
    $excluded[] = $path;

    return array_values(array_unique($excluded));
  }

  /**
   * Purge the known caching plugins once after the plugin version changes,
   * so that the already generated minified copies of the main bundle are regenerated.
   *
   * @return void
   */
  public function maybe_purge_caches_on_update() {
    if ( wp_doing_ajax() || get_option('reacg_version') === $this->version ) {
      return;
    }
    update_option('reacg_version', $this->version);
    $this->purge_caches();
  }

  /**
   * Purge page and minified assets caches of the popular caching plugins.
   *
   * @return void
   */
  public function purge_caches() {
    // WP Rocket.
    if ( function_exists('rocket_clean_minify') ) {
      rocket_clean_minify();
    }
    if ( function_exists('rocket_clean_domain') ) {
      rocket_clean_domain();
    }
    // LiteSpeed Cache.
    do_action('litespeed_purge_all');
    // Autoptimize.
    if ( class_exists('autoptimizeCache') && method_exists('autoptimizeCache', 'clearall') ) {
      autoptimizeCache::clearall();
    }
    // W3 Total Cache.
    if ( function_exists('w3tc_flush_all') ) {
      w3tc_flush_all();
    }
    // WP Super Cache.
    if ( function_exists('wp_cache_clear_cache') ) {
      wp_cache_clear_cache();
    }
    // WP Fastest Cache.
    if ( isset($GLOBALS['wp_fastest_cache']) && method_exists($GLOBALS['wp_fastest_cache'], 'deleteCache') ) {
      $GLOBALS['wp_fastest_cache']->deleteCache(TRUE);
    }
    // SiteGround Optimizer.
    if ( function_exists('sg_cachepress_purge_cache') ) {
      sg_cachepress_purge_cache();
    }
    // Breeze.
    do_action('breeze_clear_all_cache');
    // Flying Press.
    if ( class_exists('FlyingPress\\Purge') && method_exists('FlyingPress\\Purge', 'purge_everything') ) {
      \FlyingPress\Purge::purge_everything();
    }
    // Hummingbird.
    do_action('wphb_clear_page_cache');
  }

  /**
   * Register admin pages scripts/styles.
   */
  public function register_admin_scripts() {
    $this->register_general_scripts();

    $required_scripts = array(
      'jquery',
      'jquery-ui-sortable',
    );
    $required_styles = array(
      'buttons', // buttons styles
      'media-views', // media uploader styles
    );
    // The full wp-admin stylesheet (forms, common, ...) only belongs to admin
    // screens. Frontend page builders (Bricks, Beaver Builder) load these
    // assets in their own UI document, where wp-admin CSS restyles the builder.
    if ( is_admin() ) {
      array_unshift( $required_styles, 'wp-admin' );
      $required_styles[] = 'wp-auth-check';
    }

    wp_register_style($this->prefix . '_select2', $this->plugin_url . '/assets/css/select2.min.css', [], '4.0.3');
    wp_register_style($this->prefix . '_posts', $this->plugin_url . '/assets/css/posts.css', [$this->prefix . '_select2'], $this->version);
    $required_styles[] = $this->prefix . '_posts';
    wp_register_style($this->prefix . '_embed', $this->plugin_url . '/assets/css/embed.css', [], $this->version);
    $required_styles[] = $this->prefix . '_embed';
    wp_register_style($this->prefix . '_admin', $this->plugin_url . '/assets/css/admin.css', $required_styles, $this->version);
    wp_register_style($this->prefix . '_widget_box', $this->plugin_url . '/assets/css/widget_box.css', [], $this->version);
    wp_register_script($this->prefix . '_widget_box', $this->plugin_url . '/assets/js/widget_box.js', ['jquery'], $this->version, true);

    wp_register_script($this->prefix . '_select2', $this->plugin_url . '/assets/js/select2.min.js', ['jquery'], '4.0.3', TRUE);
    wp_register_script($this->prefix . '_posts', $this->plugin_url . '/assets/js/posts.js', [$this->prefix . '_select2'], $this->version, TRUE);
    $required_scripts[] = $this->prefix . '_posts';
    wp_register_script($this->prefix . '_embed', $this->plugin_url . '/assets/js/embed.js', ['jquery'], $this->version, TRUE);
    $required_scripts[] = $this->prefix . '_embed';
    wp_register_script($this->prefix . '_admin', $this->plugin_url . '/assets/js/admin.js', $required_scripts, $this->version, TRUE);
    wp_localize_script($this->prefix . '_admin', 'reacg', array(
      'insert' => __('Insert', 'regallery'),
      'update' => __('Update', 'regallery'),
      'update_thumbnail' => __('Update video cover', 'regallery'),
      'edit' => __('Edit', 'regallery'),
      'edit_thumbnail' => __('Edit video cover', 'regallery'),
      'attachment_filename' => __('Filename', 'regallery'),
      'attachment_dimensions' => __('Dimensions', 'regallery'),
      'attachment_file_size' => __('File size', 'regallery'),
      'attachment_title' => __('Title', 'regallery'),
      'attachment_caption' => __('Caption', 'regallery'),
      'attachment_alt_text' => __('Alt text', 'regallery'),
      'attachment_description' => __('Description', 'regallery'),
      'attachment_categories' => __('Categories', 'regallery'),
      'attachment_categories_placeholder' => __('Search or add categories...', 'regallery'),
      'attachment_action_url' => __('Action URL', 'regallery'),
      'attachment_url' => __('URL', 'regallery'),
      'hover_image_label' => __('Hover Image', 'regallery'),
      'hover_image_help' => __('Optional second image shown on hover when a Second Image hover effect is selected.', 'regallery'),
      'hover_image_change' => __('Change', 'regallery'),
      'hover_image_select' => __('Select Image', 'regallery'),
      'hover_image_remove' => __('Remove', 'regallery'),
      'hover_image_select_title' => __('Select Hover Image', 'regallery'),
      'hover_image_use_button' => __('Use as Hover Image', 'regallery'),
      'attachment_metadata_exif' => __('Metadata (EXIF)', 'regallery'),
      'attachment_crop_position' => __('Crop position', 'regallery'),
      'attachment_crop_position_description' => __('Choose which part of the image or video cover remains visible when it is cropped to fit a gallery item.', 'regallery'),
      'crop_position_left_top' => __('Left top', 'regallery'),
      'crop_position_center_top' => __('Center top', 'regallery'),
      'crop_position_right_top' => __('Right top', 'regallery'),
      'crop_position_left_center' => __('Left center', 'regallery'),
      'crop_position_center_center' => __('Center center', 'regallery'),
      'crop_position_right_center' => __('Right center', 'regallery'),
      'crop_position_left_bottom' => __('Left bottom', 'regallery'),
      'crop_position_center_bottom' => __('Center bottom', 'regallery'),
      'crop_position_right_bottom' => __('Right bottom', 'regallery'),
      'choose_images' => __('Choose images', 'regallery'),
      'bulk_edit' => __('Bulk Edit', 'regallery'),
      'bulk_all_selected' => __('Selected (%s)', 'regallery'),
      'update_image' => __('Update Image', 'regallery'),
      'update_item' => __('Update Item', 'regallery'),
      'image_updated' => __('Image updated successfully.', 'regallery'),
      'saving' => __('Saving...', 'regallery'),
      'select_all' => __('Select all', 'regallery'),
      'deselect_all' => __('Deselect all', 'regallery'),
      'selected_items' => __('%s items selected', 'regallery'),
      'items_updated' => __('Items updated successfully.', 'regallery'),
      'no_changes' => __('No changes to apply.', 'regallery'),
      'bulk_multiple_values' => __('— Multiple Values —', 'regallery'),
      'bulk_empty' => __('— Empty —', 'regallery'),
      'bulk_will_be_cleared' => __('— Will be cleared —', 'regallery'),
      'clear_field' => __('Clear', 'regallery'),
      'undo' => __('Undo', 'regallery'),
      'categories_mode_add' => __('Add', 'regallery'),
      'categories_mode_replace' => __('Replace', 'regallery'),
      'categories_mode_remove' => __('Remove', 'regallery'),
      'bulk_categories_remove_placeholder' => __('Select categories to remove...', 'regallery'),
      'generate_all_ai' => __('Generate with AI', 'regallery'),
      'generating_content' => __('Generating content...', 'regallery'),
      'updating_items' => __('Updating items...', 'regallery'),
      'generate' => __('Generate', 'regallery'),
      'regenerate' => __('Regenerate', 'regallery'),
      'proceed' => __('Proceed', 'regallery'),
      'only_empty_fields' => __('Only empty fields', 'regallery'),
      'replace_existing' => __('Replace existing content', 'regallery'),
      'overwrite_existing' => __('Overwrite existing content?', 'regallery'),
      'choose_what_to_generate' => __('Choose what to generate for the gallery items', 'regallery'),
      'ai_generate_content' => __('AI Generate Content', 'regallery'),
      'processing' => __('Processing', 'regallery'),
      'content_generated_successfully' => __('Content generated successfully.', 'regallery'),
      'no_fields_to_generate' => __('Nothing to generate for the items. All selected fields already contain content.', 'regallery'),
      'content_generated_based_on_image' => __('The content will be generated based on the image and will be automatically saved.', 'regallery'),
      'save_failed' => __('Unable to save image data.', 'regallery'),
      'convert_format_label' => __('Convert format', 'regallery'),
      'convert_format_description' => __('Convert image, video cover and their generated sizes to a modern, lighter format.', 'regallery'),
      'convert_button' => __('Convert', 'regallery'),
      'converting' => __('Converting...', 'regallery'),
      'delete_original_files' => __('Delete old format files', 'regallery'),
      'converted_successfully' => __('Converted to %s.', 'regallery'),
      'already_in_format' => __('Already in %s format.', 'regallery'),
      'video_cover_converted_successfully' => __('Video cover converted to %s.', 'regallery'),
      'video_cover_already_in_format' => __('Video cover is already in %s format.', 'regallery'),
      'bulk_converted_summary' => __('Converted %1$s of %2$s images to %3$s.', 'regallery'),
      'bulk_all_already_in_format' => __('All selected images are already in %s format.', 'regallery'),
      'convert_failed' => __('Failed to convert image.', 'regallery'),
      'format_not_supported' => __('Not supported by server', 'regallery'),
      'how_to_enable_label' => __('How to enable:', 'regallery'),
      'current_format_suffix' => __('current', 'regallery'),
      'convertible_formats' => REACGLibrary::get_convertible_formats(),
      'ai_popup_additional_notes_label' => __('Additional Notes', 'regallery'),
      'ai_popup_additional_notes_placeholder' => __('You can add additional notes here to help generate a more accurate text.', 'regallery'),
      'ai_popup_title_heading' => __('Generative AI Title', 'regallery'),
      'ai_popup_title_field_label' => __('Generated Title', 'regallery'),
      'ai_popup_title_notice' => __('The title will be generated based on the image.', 'regallery'),
      'ai_popup_caption_heading' => __('Generative AI Caption', 'regallery'),
      'ai_popup_caption_field_label' => __('Generated Caption', 'regallery'),
      'ai_popup_caption_notice' => __('The caption will be generated based on the image.', 'regallery'),
      'ai_popup_description_heading' => __('Generative AI Description', 'regallery'),
      'ai_popup_description_field_label' => __('Generated Description', 'regallery'),
      'ai_popup_description_notice' => __('The description will be generated based on the image.', 'regallery'),
      'ai_popup_alt_heading' => __('Generative AI Alt text', 'regallery'),
      'ai_popup_alt_field_label' => __('Generated Alt text', 'regallery'),
      'ai_popup_alt_notice' => __('The alt text will be generated based on the image.', 'regallery'),
      'ai_highlight' => __('Use our built-in AI tools to instantly generate a Title, Caption, Description, and Alt text. Ideal for better SEO and accessibility.', 'regallery'),
      'enter_license_key' => __('Please enter license key.', 'regallery'),
      'embed_tab_title' => __('Embed Video', 'regallery'),
      'embed_provider' => __('Provider', 'regallery'),
      'embed_url_label' => __('YouTube or Vimeo URL', 'regallery'),
      'embed_fetch_btn' => __('Fetch Video', 'regallery'),
      'embed_url_placeholder' => __('Paste a YouTube or Vimeo video URL to preview and add it to the gallery.', 'regallery'),
      'embed_invalid_url' => __('Please enter a valid YouTube or Vimeo URL.', 'regallery'),
      'embed_fetch_error' => __('Unable to fetch video details. Please check the URL and try again.', 'regallery'),
      'no_image' => $this->plugin_url . $this->no_image,
      'website_language' => get_locale(),
      'user_language' => get_user_locale(),
      'rest_nonce' => $this->rest_nonce,
      'nonce' => wp_create_nonce( $this->nonce ),
      'allowed_post_types' => REACG_ALLOWED_POST_TYPES,
      'ajax_url' => wp_nonce_url(admin_url('admin-ajax.php'), $this->nonce, $this->nonce),
      'core_rest_url_v1' => $this->core_rest_url_v1,
      'core_rest_url_v2' => $this->core_rest_url_v2,
      'core_rest_url_v3' => $this->core_rest_url_v3,
    ));

    // Enqueue common assets.
    $this->enqueue_common_assets();
  }

  /**
   * Enqueue common assets for admin.
   */
  private function enqueue_common_assets() {
    wp_enqueue_style( $this->prefix . '_common_admin', $this->plugin_url . '/assets/css/common.css', [], $this->version );
  }

  /**
   * Register frontend scripts and styles.
   */
  public function register_frontend_scripts() {
    $this->register_general_scripts();
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is not required.
    if ( isset($_GET['bricks']) && $_GET['bricks'] === 'run' ) {
      wp_enqueue_style($this->prefix . '_bricks', $this->plugin_url . '/builders/bricks/bricks.css', [], '1.0');
    }
  }

  /**
   * Global activate.
   *
   * @param $networkwide
   */
  public function global_activate($networkwide) {
    if ( function_exists('is_multisite') && is_multisite() ) {
      // Run the activation function for each blog, if it is a network activation.
      if ( $networkwide ) {
        $sites = get_sites( [
                              'fields' => 'ids',
                            ] );
        if ( !empty( $sites ) ) {
          foreach ( $sites as $blog_id ) {
            switch_to_blog($blog_id);
            $this->activate();
            restore_current_blog();
          }
        }

        return;
      }
    }
    $this->activate();
  }

  public function new_blog_added( $blog_id, $user_id, $domain, $path, $site_id, $meta ) {
    if ( is_plugin_active_for_network('gallery/gallery.php') ) {
      switch_to_blog($blog_id);
      $this->activate();
      restore_current_blog();
    }
  }

  /**
   * Activate.
   *
   * @param $activate
   *
   * @return void
   */
  public function activate($activate = TRUE) {
    // Register the custom post type on activate also to affect recreation of rewrite rules.
    $this->post_type_gallery();
    // Recreate rewrite rules after registering the new custom post type to ensure the new post permalinks work.
    global $wp_rewrite;
    $wp_rewrite->init();
    $wp_rewrite->flush_rules();

    if ( $activate ) {
      add_option( 'reacg_do_activation_redirect', true );
      // Set installation time.
      REACGLibrary::installed_time();

      if ( REACGLibrary::is_playground( $this->plugin_url ) ) {
        update_option( 'reacg_optin_shown', true );
      }

      // Add default options.
      require_once REACG()->plugin_dir . "/includes/options.php";
      new REACG_Options(TRUE);
    }
    else {
      delete_option('reacg_optin_shown');
    }
  }

  public function do_activation_redirect() {
    if ( get_option( 'reacg_do_activation_redirect', FALSE ) ) {
      delete_option( 'reacg_do_activation_redirect' );

      // Avoid redirect on bulk activation
      // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is not required.
      if ( !isset( $_GET['activate-multi'] ) ) {
        if ( REACG_PLAYGROUND ) {
          update_option( 'reacg_optin_shown', true );
          $demo = $this->demo(TRUE);
          $link = $demo->import_data(FALSE);
          if ( !empty($link) ) {
            wp_safe_redirect($link);
            exit;
          }
        }
        wp_safe_redirect( admin_url( 'edit.php?post_type=' . REACG_CUSTOM_POST_TYPE ) );
        exit;
      }
    }
  }

  /**
   * Global deactivate.
   *
   * @param $networkwide
   */
  public function global_deactivate($networkwide) {
    if ( function_exists('is_multisite') && is_multisite() ) {
      // Run the deactivation function for each blog, if it is a network deactivation.
      if ( $networkwide ) {
        $sites = get_sites( [
                              'fields' => 'ids',
                            ] );
        if ( !empty( $sites ) ) {
          foreach ( $sites as $blog_id ) {
            switch_to_blog( $blog_id );
            $this->activate( false );
            restore_current_blog();
          }
        }

        return;
      }
    }
    $this->activate(false);
  }
}

/**
 * Main instance of REACG.
 *
 * @return REACG The main instance to prevent the need to use globals.
 */
function REACG() {
  return REACG::instance();
}

REACG();
