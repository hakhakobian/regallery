<?php
defined('ABSPATH') || die('Access Denied');

class REACG_Gallery {
  private $obj;

  private $default_max_dimension = 2304;

  public function __construct($that, $register = TRUE) {
    $this->obj = $that;
    if ( !$register ) {
      return;
    }
    $this->register_post_type();
    $this->register_taxonomy();
    add_action('admin_menu', [ $this, 'add_submenu' ]);
    add_action('admin_head', [ $this, 'modify_external_submenu_url']);
    add_action('admin_head', [ $this, 'add_help_tabs']);
    add_action('admin_footer', [ $this, 'opt_in' ]);

    add_filter('parent_file', [ $this, 'set_taxonomy_parent_menu' ]);
    add_filter('submenu_file', [ $this, 'set_taxonomy_submenu' ], 10, 2);
    add_filter('rest_exposed_cors_headers', [ $this, 'add_exposed_rest_headers' ]);

    add_action( 'wp_dashboard_setup', [ $this, 'register_dashboard_widgets' ] );

    // Add columns to the custom post list.
    add_filter('manage_' . REACG_CUSTOM_POST_TYPE . '_posts_columns' , [ $this, 'custom_columns' ]);
    add_action('manage_' . REACG_CUSTOM_POST_TYPE . '_posts_custom_column', [ $this, 'custom_columns_content' ], 10, 2);
    add_filter('manage_edit-' . REACG_CUSTOM_POST_TYPE . '_sortable_columns', [ $this, 'make_images_count_column_sortable' ]);
    add_action('pre_get_posts', [ $this, 'images_count_column_orderby' ]);

    // Add duplicate link to the list.
    add_filter('post_row_actions', [$this, 'duplicate_link'], 10, 2 );
    add_action('admin_action_reacg_duplicate_gallery', [ $this, 'duplicate_gallery' ]);

    add_action('save_post', [ $this, 'save_post' ], 10, 2);
    add_action('delete_post', [ $this, 'delete_post' ], 10, 2);

    // Register an ajax action to save images to the gallery.
    add_action('wp_ajax_reacg_save_images', [ $this, 'save_images' ]);
    add_action('wp_ajax_reacg_save_thumbnail', [ $this, 'save_thumbnail' ]);
    add_action('wp_ajax_reacg_delete_thumbnail', [ $this, 'delete_thumbnail' ]);
    add_action('wp_ajax_reacg_auto_upload_video_cover', [ $this, 'upload_video_cover' ]);
    add_action('wp_ajax_reacg_get_categories', [ $this, 'ajax_get_categories' ]);
    add_action('wp_ajax_reacg_create_category', [ $this, 'ajax_create_category' ]);
    add_action('wp_ajax_reacg_convert_image', [ $this, 'ajax_convert_image' ]);

    add_filter('wp_generate_attachment_metadata', [ $this, 'generate_attachment_metadata' ], 10, 2);
    // Add custom field to the media uploader.
    add_filter('attachment_fields_to_edit', [ $this, 'attachment_field' ], 10, 2);
    // Save custom field when an image is updated.
    add_filter('attachment_fields_to_save', [ $this, 'save_attachment_field' ], 10, 2);
    add_filter('wp_prepare_attachment_for_js', [ $this, 'prepare_attachment_for_js' ], 10, 3);

    // Register an ajax action to save a gallery (need for builders).
    add_action('wp_ajax_reacg_save_gallery', [ $this, 'save_gallery' ]);
    // Register an ajax action to get the gallery images (need for builders).
    add_action('wp_ajax_reacg_get_images', [ $this, 'meta_box_images' ]);

    // Register a route to make the gallery images data available with the API.
    add_action( 'rest_api_init', function () {
      register_rest_route( $this->obj->prefix . '/v1', '/gallery/(?P<id>-?\d+)/images', array(
        'methods' => WP_REST_Server::READABLE,
        'callback' => [ $this, 'get_images_rout'],
        'args' => array(
          'id' => array(
            'validate_callback' => function($param, $request, $key) {
              return is_numeric( $param );
            }
          ),
        ),
        'permission_callback' => [ $this, 'read_gallery_permission' ],
      ) );

      register_rest_route( $this->obj->prefix . '/v1', '/gallery/(?P<id>-?\d+)/categories', array(
        'methods' => WP_REST_Server::READABLE,
        'callback' => [ $this, 'get_categories_rout'],
        'args' => array(
          'id' => array(
            'validate_callback' => function($param, $request, $key) {
              return is_numeric( $param );
            }
          ),
        ),
        'permission_callback' => [ $this, 'read_gallery_permission' ],
      ) );
    } );

    // Register a route to get custom templates.
    add_action( 'rest_api_init', function () {
      register_rest_route( $this->obj->prefix . '/v1', '/templates', array(
        'methods' => WP_REST_Server::READABLE,
        'callback' => [ $this, 'get_custom_templates'],
        'permission_callback' => [ $this, 'privileged_permission' ],
      ) );
    } );

    // Register a route to get/set/delete options for the gallery with the API.
    add_action( 'rest_api_init', function () {
      require_once REACG()->plugin_dir . "/includes/options.php";
      $options_args = array(
        'gallery_id' => array(
          'validate_callback' => function($param, $request, $key) {
            return is_numeric( $param );
          }
        ),
      );
      $options = new REACG_Options(true);
      register_rest_route( $this->obj->prefix . '/v1', '/options/(?P<gallery_id>-?\d+)', array(
        array(
          'methods' => WP_REST_Server::READABLE,
          'callback' => [ $options, 'options'],
          'args' => $options_args,
          'permission_callback' => [ $this, 'read_gallery_permission' ],
        ),
        array(
          'methods' => WP_REST_Server::DELETABLE . ", " . WP_REST_Server::EDITABLE,
          'callback' => [ $options, 'options'],
          'args' => $options_args,
          'permission_callback' => [$this, 'privileged_permission'],
        ),
      ) );
    } );

    // Register a route to get Google fonts with the API.
    add_action( 'rest_api_init', function () {
      register_rest_route( $this->obj->prefix . '/v1', '/google-fonts', array(
        'methods' => WP_REST_Server::READABLE,
        'callback' => [ 'REACGLibrary', 'get_fonts'],
        'permission_callback' => [$this, 'privileged_permission'],
      ) );
    } );

    // Register a route to import template images into a gallery.
    add_action( 'rest_api_init', function () {
      register_rest_route( $this->obj->prefix . '/v1', '/gallery/(?P<gallery_id>\d+)/import-images', array(
        'methods' => WP_REST_Server::CREATABLE,
        'callback' => [ $this, 'import_template_images' ],
        'args' => array(
          'gallery_id' => array(
            'validate_callback' => function($param, $request, $key) {
              return is_numeric( $param ) && intval( $param ) > 0;
            }
          ),
        ),
        'permission_callback' => [ $this, 'import_images_permission' ],
      ) );
    } );

    add_filter( 'wp_handle_upload_prefilter', [ $this, 'handle_upload_prefilter' ] );
  }

  /**
   * @param $file
   *
   * @return mixed
   */
  public function handle_upload_prefilter( $file ) {
    // Only for gallery uploads.
    if ( !REACGLibrary::verify_nonce() ) {
      return $file;
    }
    if ( empty( $_POST['reacg'] )
      || sanitize_text_field(wp_unslash($_POST['reacg'])) !== 'gallery' ) {
      return $file;
    }
    if ( ! current_user_can( 'upload_files' ) ) {
      return $file;
    }

    $ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
    // Check HEIC/HEIF.
    if ( in_array( $ext, [ 'heic', 'heif' ], TRUE ) ) {
      // Imagick extension missing.
      if ( !extension_loaded( 'imagick' ) || !class_exists( 'Imagick' ) ) {
        $file['error'] = __('HEIC images cannot be uploaded because the Imagick PHP extension is not installed on this server. Please contact your hosting provider.', 'regallery');
        return $file;
      }
      //  HEIC not supported.
      if ( ! in_array( 'HEIC', Imagick::queryFormats(), TRUE ) ) {
        $file['error'] = __('HEIC images are not supported by the server’s ImageMagick configuration. Please contact your hosting provider.', 'regallery');
      }
    }

    return $file;
  }

  public function generate_attachment_metadata($metadata, $attachment_id) {
    $mime = get_post_mime_type($attachment_id);

    if ( strpos($mime, 'image/') === 0 && !empty($metadata['image_meta']) ) {
      $exif = $this->get_exif($metadata['image_meta']);
      if ( !empty($exif) ) {
        update_post_meta($attachment_id, 'exif', sanitize_textarea_field($exif));
      }
    }

    return $metadata;
  }

  /**
   * Build a readable summary of EXIF data.
   *
   * @param $im
   *
   * @return string
   */
  private function get_exif($im) {
    $lines = [];
    if ( !empty($im['camera']) ) {
      $lines[] = 'Camera: ' . $im['camera'];
    }
    if ( !empty($im['lens']) ) {
      $lines[] = 'Lens: ' . $im['lens'];
    }
    if ( !empty($im['focal_length']) ) {
      $lines[] = 'Focal Length: ' . rtrim($im['focal_length'], 'mm') . 'mm';
    }
    if ( !empty($im['aperture']) ) {
      $lines[] = 'Aperture: f/' . $im['aperture'];
    }
    if ( !empty($im['shutter_speed']) ) {
      $lines[] = 'Shutter: ' . $im['shutter_speed'] . 's';
    }
    if ( !empty($im['iso']) ) {
      $lines[] = 'ISO: ' . $im['iso'];
    }
    if ( !empty($im['copyright']) ) {
      $lines[] = 'Copyright: ' . $im['copyright'];
    }

    return implode("\n", $lines);
  }

  /**
   * Add custom field to the media uploader.
   *
   * @param $form_fields
   * @param $post
   *
   * @return mixed
   */
  public function attachment_field($form_fields, $post) {
    $form_fields['action_url'] = [
      'label' => __('Action URL', 'regallery'),
      'input' => 'text',
      'value' => get_post_meta($post->ID, 'action_url', TRUE),
    ];

    $terms = wp_get_object_terms($post->ID, REACG_CATEGORY_TAXONOMY, ['fields' => 'names']);
    $form_fields['regallery_categories'] = [
      'label' => __('Gallery Categories', 'regallery'),
      'input' => 'text',
      'value' => !is_wp_error($terms) && !empty($terms) ? implode(', ', $terms) : '',
      'helps' => __('Comma-separated category names for gallery filtering.', 'regallery'),
    ];

    $exif = get_post_meta($post->ID, 'exif', TRUE);
    if ( empty($exif) ) {
      $metadata = wp_get_attachment_metadata($post->ID);
      if ( !empty($metadata['image_meta']) ) {
        $exif = $this->get_exif($metadata['image_meta']);
      }
    }
    $form_fields['exif'] = [
      'label' => __('Metadata (EXIF)', 'regallery'),
      'input' => 'textarea',
      'value' => $exif,
      'helps' => __('Auto-generated from image metadata on upload. You can edit this text if needed.', 'regallery'),
    ];

    $form_fields['crop_position'] = [
      'label' => __('Crop position', 'regallery'),
      'input' => 'select',
      'value' => $this->get_crop_position($post->ID),
      'options' => $this->get_crop_position_options(),
      'helps' => __('Controls which part of the image is retained when it is cropped to fit a gallery item.', 'regallery'),
    ];

    $form_fields['hover_image_id'] = [
      'label' => __('Hover image ID', 'regallery'),
      'input' => 'text',
      'value' => (int) get_post_meta($post->ID, 'hover_image_id', TRUE) ?: '',
      'helps' => __('Attachment ID of the second image shown on hover.', 'regallery'),
    ];

    return $form_fields;
  }

  /**
   * Save custom field when an image is updated.
   *
   * @param $post
   * @param $attachment
   *
   * @return mixed
   */
  public function save_attachment_field($post, $attachment) {
    if ( isset($attachment['action_url']) ) {
      update_post_meta($post['ID'], 'action_url', sanitize_url($attachment['action_url']));
    }
    if (isset($attachment['exif'])) {
      update_post_meta($post['ID'], 'exif', sanitize_textarea_field($attachment['exif']));
    }
    if ( isset($attachment['crop_position']) ) {
      update_post_meta($post['ID'], 'crop_position', $this->sanitize_crop_position($attachment['crop_position']));
    }
    if ( isset($attachment['hover_image_id']) ) {
      $hover_image_id = (int) $attachment['hover_image_id'];
      if ( $hover_image_id > 0 && wp_attachment_is_image($hover_image_id) ) {
        update_post_meta($post['ID'], 'hover_image_id', $hover_image_id);
      } else {
        delete_post_meta($post['ID'], 'hover_image_id');
      }
    }

    $raw_categories = NULL;
    if ( isset($attachment['regallery_categories']) ) {
      $raw_categories = $attachment['regallery_categories'];
    } elseif ( isset($attachment['categories']) ) {
      $raw_categories = $attachment['categories'];
    }

    if ( $raw_categories !== NULL ) {
      if ( is_string($raw_categories) ) {
        $decoded = json_decode($raw_categories, true);
        $raw_categories = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $raw_categories)));
      }
      if ( is_array($raw_categories) ) {
        $term_ids = [];
        foreach ( $raw_categories as $cat_item ) {
          if ( is_numeric($cat_item) ) {
            $term_ids[] = (int) $cat_item;
          } elseif ( is_array($cat_item) && !empty($cat_item['id']) ) {
            $term_ids[] = (int) $cat_item['id'];
          } elseif ( is_array($cat_item) && !empty($cat_item['name']) ) {
            $cat_name = sanitize_text_field($cat_item['name']);
            $existing = term_exists($cat_name, REACG_CATEGORY_TAXONOMY);
            if ( $existing ) {
              $term_ids[] = is_array($existing) ? (int) $existing['term_id'] : (int) $existing;
            } else {
              $created = wp_insert_term($cat_name, REACG_CATEGORY_TAXONOMY);
              if ( !is_wp_error($created) ) {
                $term_ids[] = (int) $created['term_id'];
              }
            }
          } elseif ( is_string($cat_item) && !empty($cat_item) ) {
            $cat_name = sanitize_text_field($cat_item);
            $existing = term_exists($cat_name, REACG_CATEGORY_TAXONOMY);
            if ( $existing ) {
              $term_ids[] = is_array($existing) ? (int) $existing['term_id'] : (int) $existing;
            } else {
              $created = wp_insert_term($cat_name, REACG_CATEGORY_TAXONOMY);
              if ( !is_wp_error($created) ) {
                $term_ids[] = (int) $created['term_id'];
              }
            }
          }
        }
        wp_set_object_terms((int) $post['ID'], array_values(array_unique($term_ids)), REACG_CATEGORY_TAXONOMY);
      }
    }

    return $post;
  }

  /**
   * Add plugin-specific attachment fields to the JS response.
   *
   * @param array $response
   * @param WP_Post $attachment
   * @param array|false $meta
   *
   * @return array
   */
  public function prepare_attachment_for_js($response, $attachment, $meta) {
    if ( empty($response) || !is_array($response) ) {
      return $response;
    }

    $response['action_url'] = esc_url_raw(get_post_meta($attachment->ID, 'action_url', TRUE));

    $exif = get_post_meta($attachment->ID, 'exif', TRUE);
    if ( empty($exif) && !empty($meta['image_meta']) ) {
      $exif = $this->get_exif($meta['image_meta']);
    }

    $response['exif'] = html_entity_decode($exif);
    $response['crop_position'] = $this->get_crop_position($attachment->ID);

    $hover_image_id = (int) get_post_meta($attachment->ID, 'hover_image_id', TRUE);
    if ( $hover_image_id > 0 && wp_attachment_is_image($hover_image_id) ) {
      $response['hover_image_id'] = $hover_image_id;
      $hover_url = wp_get_attachment_image_url($hover_image_id, 'medium');
      if ( empty($hover_url) ) {
        $hover_url = wp_get_attachment_image_url($hover_image_id, 'full');
      }
      $response['hover_image_url'] = $hover_url ? $hover_url : '';
      $hover_file = get_attached_file($hover_image_id, TRUE);
      $hover_ext = !empty($hover_file) ? strtolower((string) pathinfo($hover_file, PATHINFO_EXTENSION)) : '';
      if ( $hover_ext === 'jpeg' ) {
        $hover_ext = 'jpg';
      }
      $response['hover_image_format'] = $hover_ext;
    } else {
      $response['hover_image_id'] = 0;
      $response['hover_image_url'] = '';
      $response['hover_image_format'] = '';
    }

    $type = !empty($response['type']) ? $response['type'] : '';
    $mime = !empty($response['mime']) ? $response['mime'] : '';
    $is_video = ( 'video' === $type || 0 === strpos($mime, 'video/') );

    if ( $is_video ) {
      $thumbnail_id = !empty($meta['thumbnail_id']) ? (int) $meta['thumbnail_id'] : 0;
      if ( empty($thumbnail_id) ) {
        $att_meta = wp_get_attachment_metadata($attachment->ID);
        if ( !empty($att_meta['thumbnail_id']) ) {
          $thumbnail_id = (int) $att_meta['thumbnail_id'];
        }
      }
      if ( empty($thumbnail_id) ) {
        $thumbnail_id = (int) get_post_thumbnail_id($attachment->ID);
      }
      if ( $thumbnail_id ) {
        $cover_url = wp_get_attachment_image_url($thumbnail_id, 'full');
        if ( empty($cover_url) ) {
          $cover_url = wp_get_attachment_url($thumbnail_id);
        }
        if ( !empty($cover_url) ) {
          $response['video_cover_url'] = $cover_url;
          $response['thumbnail_id'] = $thumbnail_id;
          $cover_file = get_attached_file($thumbnail_id, TRUE);
          $ext = !empty($cover_file) ? strtolower((string) pathinfo($cover_file, PATHINFO_EXTENSION)) : '';
          if ( $ext === 'jpeg' ) {
            $ext = 'jpg';
          }
          $response['video_cover_format'] = $ext;
          $response['video_cover_mime'] = get_post_mime_type($thumbnail_id);
        }
      }
    }

    $item_type = $is_video ? 'video' : 'image';
    $response['categories'] = $this->get_item_categories($attachment->ID, $item_type);

    return $response;
  }

  /**
   * Add submenu.
   *
   * @return void
   */
  public function add_submenu() {
    // add_submenu_page('edit.php?post_type=reacg', __('Talk to a Gallery Expert', 'regallery'), __('Talk to a Gallery Expert', 'regallery'), 'manage_options', 'reacg-book-a-call');
    add_submenu_page(
      'edit.php?post_type=' . REACG_CUSTOM_POST_TYPE,
      __('Categories', 'regallery'),
      __('Categories', 'regallery'),
      'manage_categories',
      'edit-tags.php?taxonomy=' . REACG_CATEGORY_TAXONOMY . '&post_type=attachment'
    );
    add_submenu_page('edit.php?post_type=reacg', __('Support', 'regallery'), __('Support', 'regallery'), 'manage_options', 'reacg-support');
    add_submenu_page('edit.php?post_type=reacg', __('About Us', 'regallery'), __('About Us', 'regallery'), 'manage_options', 'reacg-external-link');
    if ( !REACG_PLAYGROUND ) {
      add_submenu_page('edit.php?post_type=reacg', REACG_BUY_NOW_TEXT, REACG_BUY_NOW_TEXT, 'manage_options', 'reacg-upgrade');
    }
  }

  /**
   * Keep Regallery menu active when viewing categories taxonomy screen.
   *
   * @param string $parent_file
   * @return string
   */
  public function set_taxonomy_parent_menu( $parent_file ) {
    global $current_screen;
    if ( !empty($current_screen) && $current_screen->taxonomy === REACG_CATEGORY_TAXONOMY ) {
      return 'edit.php?post_type=' . REACG_CUSTOM_POST_TYPE;
    }
    return $parent_file;
  }

  /**
   * Keep Categories submenu active when viewing categories taxonomy screen.
   *
   * @param string $submenu_file
   * @param string $parent_file
   * @return string
   */
  public function set_taxonomy_submenu( $submenu_file, $parent_file ) {
    global $current_screen;
    if ( !empty($current_screen) && $current_screen->taxonomy === REACG_CATEGORY_TAXONOMY ) {
      return 'edit-tags.php?taxonomy=' . REACG_CATEGORY_TAXONOMY . '&post_type=attachment';
    }
    return $submenu_file;
  }

  /**
   * Expose custom headers for the REST API.
   *
   * @param array $headers
   * @return array
   */
  public function add_exposed_rest_headers( $headers ) {
    $headers[] = 'X-Images-Count';
    $headers[] = 'X-Images-Categories';
    return array_values(array_unique($headers));
  }

  /**
   * Modify external submenu URL.
   *
   * @return void
   */
  public function modify_external_submenu_url() {
    global $submenu;
    $parent_slug = 'edit.php?post_type=reacg';

    if ( isset( $submenu[$parent_slug] ) ) {
      foreach ( $submenu[$parent_slug] as $index => $menu_item ) {
        // Check for the temporary menu slug.
        if ( $menu_item[2] === 'reacg-external-link' ) {
          // Replace with the external URL.
          $submenu[$parent_slug][$index][2] = esc_url(add_query_arg(['utm_medium' => 'submenu', 'utm_campaign' => 'about_us'], REACG_WEBSITE_URL_UTM));
        }
        elseif ( $menu_item[2] === 'reacg-upgrade' ) {
          // Replace with the external URL.
          $submenu[$parent_slug][$index][2] = esc_url(add_query_arg(['utm_medium' => 'submenu', 'utm_campaign' => 'upgrade'], REACG_PRICING_URL_UTM));
          if ( isset( $submenu[ $parent_slug ][ $index ][4] ) ) {
            $submenu[ $parent_slug ][ $index ][4] .= ' reacg-sidebar-upgrade-pro reacg-hidden';
          } else {
            $submenu[ $parent_slug ][ $index ][] = 'reacg-sidebar-upgrade-pro reacg-hidden';
          }
          echo '<script>jQuery(document).ready(function () { if (!JSON.parse(localStorage.getItem("reacg-pro"))) { jQuery(".reacg-sidebar-upgrade-pro").removeClass("reacg-hidden"); } });</script>';
        }
      }
    }
  }

  /**
   * @param WP_REST_Request $request
   *
   * @return bool
   */
  /**
   * Permission check for reading gallery data (images, categories, options).
   *
   * @param WP_REST_Request $request
   *
   * @return bool|WP_Error
   */
  public function read_gallery_permission( WP_REST_Request $request ) {
    $gallery_id = $request->get_param( 'id' );
    if ( is_null( $gallery_id ) ) {
      $gallery_id = $request->get_param( 'gallery_id' );
    }
    $gallery_id = intval( $gallery_id );

    // Special IDs: -1 (All Images), 0 (Default options template).
    if ( $gallery_id === -1 || $gallery_id === 0 ) {
      return TRUE;
    }

    if ( $gallery_id < 0 ) {
      return new WP_Error( 'wrong_gallery', __( 'There is no such a gallery.', 'regallery' ), array( 'status' => 404 ) );
    }

    $post = get_post( $gallery_id );
    if ( !$post || $post->post_type !== REACG_CUSTOM_POST_TYPE ) {
      return new WP_Error( 'wrong_gallery', __( 'There is no such a gallery.', 'regallery' ), array( 'status' => 404 ) );
    }

    if ( post_password_required( $post ) ) {
      return is_user_logged_in() && current_user_can( 'edit_post', $gallery_id );
    }

    if ( $post->post_status === 'publish' ) {
      return TRUE;
    }

    return is_user_logged_in() && ( current_user_can( 'read_post', $gallery_id ) || current_user_can( 'edit_post', $gallery_id ) );
  }

  public function privileged_permission( WP_REST_Request $request ) {
    if ( !is_user_logged_in() ) {
      return FALSE;
    }

    $gallery_id = intval( $request->get_param( 'gallery_id' ) );
    if ( $gallery_id > 0 ) {
      return current_user_can( 'edit_post', $gallery_id );
    }

    return current_user_can( 'edit_posts' );
  }

  /**
   * Permission check for importing template media into a gallery.
   *
   * @param WP_REST_Request $request
   *
   * @return bool
   */
  public function import_images_permission( WP_REST_Request $request ) {
    return $this->privileged_permission( $request ) && current_user_can( 'upload_files' );
  }

  /**
   * Import template media items into a client gallery.
   *
   * @param WP_REST_Request $request
   *
   * @return WP_REST_Response|WP_Error
   */
  public function import_template_images( WP_REST_Request $request ) {
    $gallery_id = intval( $request->get_param( 'gallery_id' ) );
    $gallery_post = get_post( $gallery_id );
    if ( !$gallery_post || $gallery_post->post_type !== REACG_CUSTOM_POST_TYPE ) {
      return new WP_Error( 'invalid_gallery', __( 'Invalid gallery.', 'regallery' ), array( 'status' => 404 ) );
    }

    $body = $request->get_json_params();
    $template_id = isset( $body['template_id'] ) ? intval( $body['template_id'] ) : intval( $request->get_param( 'template_id' ) );
    if ( $template_id <= 0 ) {
      return new WP_Error( 'invalid_template', __( 'Invalid template ID.', 'regallery' ), array( 'status' => 400 ) );
    }

    if ( function_exists( 'set_time_limit' ) ) {
      // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Importing multiple media files can exceed default execution limits.
      @set_time_limit( 300 );
    }

    $images = $this->fetch_core_template_images( $template_id, $request );
    if ( is_wp_error( $images ) ) {
      return $images;
    }

    if ( empty( $images ) ) {
      return new WP_REST_Response( [
        'images_ids' => [],
        'count' => 0,
      ], 200 );
    }

    $imported_ids = [];
    foreach ( $images as $item ) {
      if ( !is_array( $item ) ) {
        continue;
      }
      if ( empty( $item['url'] ) ) {
        if ( !empty( $item['source_url'] ) ) {
          $item['url'] = $item['source_url'];
        } elseif ( !empty( $item['embed_url'] ) ) {
          $item['url'] = $item['embed_url'];
        } elseif ( !empty( $item['original'] ) && is_array( $item['original'] ) && !empty( $item['original']['url'] ) ) {
          $item['url'] = $item['original']['url'];
        } else {
          continue;
        }
      }

      $attachment_id = REACGLibrary::import_media_item( $item );
      if ( !is_wp_error( $attachment_id ) && !empty( $attachment_id ) ) {
        if ( is_string( $attachment_id ) && preg_match( '/^embed\d+$/', $attachment_id ) ) {
          $imported_ids[] = $attachment_id;
        } elseif ( intval( $attachment_id ) > 0 ) {
          $imported_ids[] = (int) $attachment_id;
        }
      }
    }

    if ( empty( $imported_ids ) ) {
      return new WP_Error( 'import_failed', __( 'Failed to import template images.', 'regallery' ), array( 'status' => 502 ) );
    }

    update_post_meta( $gallery_id, 'images_ids', wp_json_encode( $imported_ids ) );
    update_post_meta( $gallery_id, 'images_count', count( $imported_ids ) );
    update_post_meta( $gallery_id, 'additional_data', '' );
    update_post_meta( $gallery_id, 'gallery_timestamp', (string) time() );

    return new WP_REST_Response( [
      'images_ids' => $imported_ids,
      'count' => count( $imported_ids ),
    ], 200 );
  }

  /**
   * Fetch template media items from the core server, forwarding the client's Origin/Referer headers.
   *
   * @param int             $template_id
   * @param WP_REST_Request $request
   *
   * @return array|WP_Error
   */
  private function fetch_core_template_images( $template_id, WP_REST_Request $request ) {
    $core_base = !empty( $this->obj->core_rest_url_v2 )
      ? $this->obj->core_rest_url_v2
      : 'https://regallery.team/core/wp-json/reacgcore/v2/';
    $core_url = add_query_arg(
      [ 'version' => $this->obj->version ],
      rtrim( $core_base, '/' ) . '/template/' . intval( $template_id ) . '/images'
    );

    $admin_url = admin_url();
    $parsed_admin = wp_parse_url( $admin_url );
    $fallback_origin = !empty( $parsed_admin['scheme'] ) && !empty( $parsed_admin['host'] )
      ? $parsed_admin['scheme'] . '://' . $parsed_admin['host'] . ( !empty( $parsed_admin['port'] ) ? ':' . $parsed_admin['port'] : '' )
      : rtrim( home_url(), '/' );

    $origin = $request->get_header( 'origin' );
    $referer = $request->get_header( 'referer' );

    $response = wp_remote_get( $core_url, [
      'timeout' => 30,
      'headers' => [
        'Origin' => !empty( $origin ) ? $origin : $fallback_origin,
        'Referer' => !empty( $referer ) ? $referer : $admin_url,
      ],
    ] );

    if ( is_wp_error( $response ) ) {
      return new WP_Error( 'core_request_failed', $response->get_error_message(), array( 'status' => 502 ) );
    }

    $status_code = (int) wp_remote_retrieve_response_code( $response );
    if ( $status_code === 204 ) {
      return new WP_Error( 'no_permission', __( 'You have no permission to use this template.', 'regallery' ), array( 'status' => 403 ) );
    }

    if ( $status_code !== 200 ) {
      return new WP_Error( 'core_request_failed', __( 'Failed to fetch template images.', 'regallery' ), array( 'status' => 502 ) );
    }

    $decoded = json_decode( wp_remote_retrieve_body( $response ), true );

    return is_array( $decoded ) ? $decoded : [];
  }

  /**
   * Add columns to the custom post list.
   *
   * @param $columns
   *
   * @return array
   */
  public function custom_columns($columns) {
    wp_enqueue_style($this->obj->prefix . '_admin');

    $columns = array_merge(array_slice($columns, 0, 1), array('reacg_thumbnail' => __('Thumbnail', 'regallery')), array_slice($columns, 1));
    $columns = array_merge(array_slice($columns, 0, 3), array('reacg_shortcode' => __('Shortcode', 'regallery'), 'reacg_images_count' => __('Items', 'regallery')), array_slice($columns, 3));

    return $columns;
  }

  /**
   * Maker the Images count columns sortable.
   *
   * @param $columns
   *
   * @return mixed
   */
  public function make_images_count_column_sortable($columns) {
    $columns['reacg_images_count'] = 'reacg_images_count';
    return $columns;
  }

  /**
   * Images count column ordering.
   *
   * @param $query
   *
   * @return void
   */
  public function images_count_column_orderby($query) {
    if ( !is_admin() ) {
      return;
    }

    if ( 'reacg_images_count' === $query->get('orderby') ) {
      $query->set('meta_key', 'images_count');
      $query->set('orderby', 'meta_value_num');
    }
  }

  private function get_smallest_image_url($item) {
    if ( !empty($item['sizes']) && !empty($item['sizes'][0]['url']) ) {
      return $item['sizes'][0]['url'];
    }

    if ( !empty($item['original']) && !empty($item['original']['url']) ) {
      return $item['original']['url'];
    }

    return $this->obj->plugin_url . $this->obj->no_image;
  }

  private function get_preview_url($post_id) {
    $images_ids = get_post_meta( $post_id, 'images_ids', TRUE );
    $images_ids_arr = !empty($images_ids) ? json_decode($images_ids, TRUE) : [];
    $url = "";
    if ( !empty($images_ids_arr) ) {
      $is_deleted_attachment = FALSE;
      foreach ( $images_ids_arr as $key => $images_id ) {
        $item = $this->get_item_data($images_id);
        // The post type is disabled.
        if ( !$item ) {
          // The attachment doesn't exist.
          if ( $item === FALSE ) {
            unset($images_ids_arr[$key]);
            $is_deleted_attachment = TRUE;
          }
        }
        elseif ( $url === "" ) {
          // Get the smallest available image URL.
          $url = $this->get_smallest_image_url($item);
        }
      }

      // Remove attachment ID from the gallery if it doesn't exist anymore.
      if ( $is_deleted_attachment ) {
        update_post_meta($post_id, 'images_ids', json_encode(array_values($images_ids_arr)));
      }
    }

    if ( $url === "" ) {
      $url = $this->obj->plugin_url . $this->obj->no_image;
    }

    return $url;
  }
  /**
   * Add columns content to the custom post list.
   *
   * @param $column_id
   * @param $post_id
   *
   * @return void
   */
  public function custom_columns_content($column_id, $post_id) {
    switch ( $column_id ) {
      case 'reacg_thumbnail': {
        $url = $this->get_preview_url($post_id);
        if ( $url ) {
          ?><div style='background-image: url("<?php echo esc_url($url); ?>")'></div><?php
        }
        else {
          esc_html_e('No image', 'regallery');
        }
        break;
      }
      case 'reacg_images_count': {
        $images_count = get_post_meta( $post_id, 'images_count', TRUE );
        // Count the images ids in case of empty meta.
        if ( empty($images_count) ) {
          $images_ids = get_post_meta( $post_id, 'images_ids', TRUE );
          $images_ids_arr = !empty($images_ids) ? json_decode($images_ids, TRUE) : [];
          $images_count = count($images_ids_arr);
          update_post_meta($post_id, 'images_count', $images_count);
        }
        echo esc_html($images_count);
        break;
      }
      case 'reacg_shortcode': {
        ?><code><?php echo esc_html(REACGLibrary::get_shortcode($this->obj, $post_id)); ?></code><?php
        break;
      }
    }
  }

  /**
   * Add a Duplicate link to the quick actions list.
   *
   * @param $actions
   * @param $post
   *
   * @return mixed
   */
  public function duplicate_link( $actions, $post ) {
    if ( current_user_can( 'edit_posts' ) && $post->post_type === REACG_CUSTOM_POST_TYPE ) {
      $url = wp_nonce_url(
        admin_url( 'admin.php?action=reacg_duplicate_gallery&post=' . $post->ID ),
        REACG_NONCE,
        REACG_NONCE
      );

      /* translators: %s: original post title */
      $title = sprintf(esc_html__('Duplicate “%s”', 'regallery'), empty( $post->post_title ) ? esc_html__('(no title)', 'regallery') : $post->post_title);

      $actions['duplicate'] = '<a href="' . esc_url( $url ) . '" title="' . esc_html($title) . '" aria-label="' . esc_html($title) . '">' . esc_html__('Duplicate', 'regallery') . '</a>';
    }

    return $actions;
  }

  /**
   * Duplicate the gallery.
   *
   * @return void
   */
  public function duplicate_gallery() {
    if ( !REACGLibrary::verify_nonce() ) {
      wp_die(esc_html__('Nonce verification failed!', 'regallery'));
    }

    if ( !isset($_GET['post']) ) {
      wp_die(esc_html__('No gallery to duplicate has been provided!', 'regallery'));
    }

    $post_id = intval($_GET['post']);

    if ( !current_user_can('edit_post', $post_id) ) {
      wp_die(esc_html__('You are not allowed to duplicate this gallery.', 'regallery'));
    }

    $post = get_post($post_id);
    if ( !empty($post) && $post->post_type === REACG_CUSTOM_POST_TYPE ) {
      $new_post = array(
        'post_title' => $post->post_title . ' ' . __('(Copy)', 'regallery'),
        'post_content' => $post->post_content,
        'post_status' => 'draft',
        'post_type' => $post->post_type,
        'post_author' => get_current_user_id(),
      );
      $new_post_id = wp_insert_post($new_post);
      if ( $new_post_id && !is_wp_error($new_post_id) ) {
        // Copy taxonomy terms.
        $taxonomies = get_object_taxonomies($post->post_type);
        foreach ( $taxonomies as $taxonomy ) {
          $post_terms = wp_get_object_terms($post_id, $taxonomy, array( 'fields' => 'slugs' ));
          wp_set_object_terms($new_post_id, $post_terms, $taxonomy, FALSE);
        }

        // Copy post meta.
        $post_meta = get_post_meta($post_id);
        foreach ( $post_meta as $meta_key => $meta_values ) {
          foreach ( $meta_values as $meta_value ) {
            add_post_meta($new_post_id, $meta_key, maybe_unserialize($meta_value));
          }
        }

        // Copy options.
        add_option('reacg_options' . $new_post_id, get_option('reacg_options' . $post_id, FALSE));
      }

      // Redirect to the edit screen.
      wp_safe_redirect(admin_url('edit.php?post_type=' . REACG_CUSTOM_POST_TYPE));
      exit;
    }
    else {
      wp_die('Gallery creation failed, could not find original gallery.');
    }
  }

  /**
   * Get images rout.
   *
   * @param WP_REST_Request $request
   *
   * @return WP_REST_Response
   */
  public function get_images_rout( WP_REST_Request $request ) {
    $data = $this->get_images(REACGLibrary::get_gallery_id($request, 'id'));
    $response = new WP_REST_Response($data['images'], 200);
    $response->header('X-Images-Count', $data['count']);
    if ( !empty($data['categories']) ) {
      $response->header('X-Images-Categories', rawurlencode(wp_json_encode($data['categories'])));
    }

    return $response;
  }

  /**
   * Get images data for the specific gallery.
   *
   * @param $gallery_id
   * @param $gallery_options
   *
   * @return array
   */
  public function get_images( $gallery_id, $gallery_options = FALSE ) {
    $data = [];
    $all_images_count = 0;
    $images_ids_arr = [];

    if ( $gallery_id == -1 ) {
      // To get all galleries images.
      $gallery_ids = REACGLibrary::get_galleries();
      foreach ( $gallery_ids as $galleryId ) {
        $gallery_images_ids = get_post_meta($galleryId, 'images_ids', TRUE);
        if ( !empty($gallery_images_ids) ) {
          $images_ids_arr = array_merge($images_ids_arr, json_decode($gallery_images_ids, TRUE));
        }
      }
    }
    else {
      $images_ids = get_post_meta($gallery_id, 'images_ids', TRUE);
      if ( !empty($images_ids) ) {
        $images_ids_arr = json_decode($images_ids, TRUE);
      }
    }

    if ( !empty($images_ids_arr) ) {
      // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is not required.
      $order_by = !empty($gallery_options['general']['orderBy']) ? sanitize_text_field($gallery_options['general']['orderBy']) : (isset($_GET['order_by']) ? sanitize_text_field(wp_unslash($_GET['order_by'])) : '');
      // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is not required.
      $order = !empty($gallery_options['general']['orderDirection']) ? sanitize_text_field($gallery_options['general']['orderDirection']) : (isset($_GET['order']) ? sanitize_text_field(wp_unslash($_GET['order'])) : 'asc');
      $is_deleted_attachment = FALSE;
      $dynamic_exists = FALSE;
      foreach ( $images_ids_arr as $key => $images_id ) {
        $item = $this->get_item_data($images_id);

        // The attachment doesn't exist or the post type is disabled.
        if ( !$item ) {
          // The attachment doesn't exist.
          if ( $item === FALSE ) {
            unset($images_ids_arr[$key]);
            $is_deleted_attachment = TRUE;
          }
          continue;
        }

        $item['id'] = $gallery_id . $images_id;

        if ( strpos($images_id, "dynamic") !== FALSE ) {
          $dynamic_exists = TRUE;
          $post_type = str_replace('dynamic', '', $images_id);

          $gallery_data = $this->get_posts( $gallery_id, $post_type, $order_by, $order );
          if ( !empty($gallery_data['posts']) ) {
            $exclude_without_image = !empty($gallery_data['additional_data']['exclude_without_image']);
            foreach ( $gallery_data['posts'] as $post ) {
              if ( $exclude_without_image && empty(get_post_thumbnail_id($post->ID)) ) {
                // When some posts have invalid or orphaned _thumbnail_id values.
                continue;
              }
              $item = $this->get_item_data($post_type . $post->ID);
              // The post type is disabled.
              if ( !$item ) {
                continue;
              }
              $item['id'] = $gallery_id . $images_id . $post->ID;
              $item += $this->get_item_extra_data($post_type, $post);
              $item['type'] = 'image'; // Overwrite type to show post as image in the gallery.
              $description = !empty($post->post_excerpt) ? $post->post_excerpt : $post->post_content;
              $item['description'] = html_entity_decode(wp_kses_post(strip_shortcodes(wp_strip_all_tags($description))));
              $item['date'] = $post->post_date;
              $item = $this->add_image_source_metas($item, $post);
              $data[] = $item;
            }
          }
        }
        else {
          if ( preg_match('/^(' . implode('|', array_keys(REACG_ALLOWED_POST_TYPES)) . ')(\d+)$/', $images_id, $matches) ) {
            $images_id = $matches[2];
            $post = get_post($images_id);
            $description = !empty($post->post_excerpt) ? $post->post_excerpt : $post->post_content;
            $item += $this->get_item_extra_data($matches[1], $post);
            $item['type'] = 'image'; // Overwrite type to show post as image in the gallery.
          }
          elseif ( preg_match('/^embed(\d+)$/', (string) $images_id, $matches) ) {
            $images_id = (int) $matches[1];
            $post = get_post($images_id);
            $description = $post ? $post->post_content : '';
            $item += $this->get_item_extra_data('embed', $post);
          }
          else {
            $post = get_post($images_id);
            $description = $post->post_content;
            $item += $this->get_item_extra_data($item['type'], $post);
          }
          $item['description'] = html_entity_decode(wp_kses_post(strip_shortcodes(wp_strip_all_tags($description))));
          $item['date'] = $post->post_date;
          $item = $this->add_image_source_metas($item, $post);
          $data[] = $item;
        }
      }

      $all_images_count = count($data);

      // Update images count if there is selected dynamic posts.
      if ( $dynamic_exists &&
        get_post_meta( $gallery_id, 'images_count', TRUE ) != $all_images_count ) {
        update_post_meta($gallery_id, 'images_count', $all_images_count);
      }

      // Remove attachment ID from the gallery if it doesn't exist anymore.
      if ( $is_deleted_attachment ) {
        update_post_meta($gallery_id, 'images_ids', json_encode(array_values($images_ids_arr)));
      }

      // Collect all categories and counts across the entire gallery before filtering.
      $gallery_categories = [];
      foreach ( $data as $item ) {
        if ( !empty($item['categories']) && is_array($item['categories']) ) {
          foreach ( $item['categories'] as $cat ) {
            $slug = !empty($cat['slug']) ? $cat['slug'] : sanitize_title($cat['name']);
            if ( !isset($gallery_categories[$slug]) ) {
              $gallery_categories[$slug] = [
                'id'    => $cat['id'],
                'name'  => $cat['name'],
                'slug'  => $slug,
                'count' => 0,
              ];
            }
            $gallery_categories[$slug]['count']++;
          }
        }
      }
      $categories_summary = array_values($gallery_categories);

      // Filter the data by title, description, alt and caption.
      // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is not required.
      $filter = !empty($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
      if ( $filter) {
        // Normalize input: lowercase and remove punctuation.
        $normalized = preg_replace('/[^\p{L}\p{N}\s,]/u', '', strtolower($filter));

        // Split by commas or spaces.
        $keywords = preg_split('/[\s,]+/', $normalized, -1, PREG_SPLIT_NO_EMPTY);

        $data = array_values(array_filter($data, function ($item) use ($keywords) {

          // Combine searchable fields.
          $haystack = strtolower(
            (!empty($item['title']) ? $item['title'] : '') . ' ' .
            (!empty($item['description']) ? $item['description'] : '') . ' ' .
            (!empty($item['alt']) ? $item['alt'] : '') . ' ' .
            (!empty($item['caption']) ? $item['caption'] : '') . ' ' .
            (!empty($item['category']) ? $item['category'] : '')
          );

          // ANY keyword can match.
          foreach ($keywords as $keyword) {
            if (preg_match('/\b' . preg_quote($keyword, '/') . '\b/u', $haystack)) {
              return true;
            }
          }

          return false;
        }));
      }

      // Filter the data by category.
      // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is not required.
      $category_filter = !empty($_GET['category']) ? sanitize_text_field(wp_unslash($_GET['category'])) : '';
      if ( $category_filter && $category_filter !== 'all' ) {
        $data = array_values(array_filter($data, function ($item) use ($category_filter) {
          if ( empty($item['categories']) || !is_array($item['categories']) ) {
            return false;
          }
          foreach ( $item['categories'] as $cat ) {
            if ( (string) $cat['id'] === $category_filter || $cat['slug'] === $category_filter || strcasecmp($cat['name'], $category_filter) === 0 ) {
              return true;
            }
          }
          return false;
        }));
      }

      // Images count after filter.
      $all_images_count = count($data);

      // Order the data.
      if ( in_array($order_by, array('title', 'caption', 'description', 'date')) ) {
          // For ascending order.
          usort($data, function($a, $b) use ($order_by) {
            return strtolower($a[$order_by]) <=> strtolower($b[$order_by]);
          });
      }

      // For descending order.
      if ( $order == 'desc' ) {
        $data = array_reverse($data);
      }

      $per_page = '';
      $views_with_pagination = ['thumbnails', 'mosaic', 'masonry', 'justified', 'blog'];
      if ( !empty($gallery_options['general']['itemsPerPage'])
        && in_array($gallery_options['type'], $views_with_pagination)
        && !empty($gallery_options[$gallery_options['type']]['paginationType'])
        && $gallery_options[$gallery_options['type']]['paginationType'] !== 'none' ) {
        $per_page = sanitize_text_field($gallery_options['general']['itemsPerPage']);
      }
      // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is not required.
      elseif ( !empty($_GET['per_page']) ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is not required.
        $per_page = sanitize_text_field(wp_unslash($_GET['per_page']));
      }
      // Run pagination on the data.
      if ( !empty($per_page) ) {
        $per_page = (int) $per_page;
        // We need one of these two parameters (page or offset, where offset is at which element to start).
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is not required.
        if ( isset($_GET['page']) ) {
          // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is not required.
          $page = $_GET['page'] > 1 ? (int) $_GET['page'] : 1;
          $offset = ($page - 1) * $per_page;
        }
        else {
          // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is not required.
          $offset = isset($_GET['offset']) && $_GET['offset'] < count($data) ? (int) $_GET['offset'] : 0;
        }
        $data = array_slice($data, $offset, $per_page);
      }
    }

    return ['images' => $data, 'count' => $all_images_count, 'categories' => isset($categories_summary) ? $categories_summary : []];
  }

  /**
   * Return the product formatted price based on WooCommerce option.
   *
   * @param $product
   *
   * @return string
   */
  private function get_product_price($product) {
    $decimals = wc_get_price_decimals();
    $price = number_format( $product->get_price(), $decimals, wc_get_price_decimal_separator(), wc_get_price_thousand_separator() );
    $currency        = get_woocommerce_currency();
    $currency_symbol = get_woocommerce_currency_symbol( $currency );
    $currency_pos    = get_option( 'woocommerce_currency_pos' );

    // Format price based on position.
    switch ( $currency_pos ) {
      case 'left':
        $formatted_price = $currency_symbol . $price;
        break;
      case 'right':
        $formatted_price = $price . $currency_symbol;
        break;
      case 'left_space':
        $formatted_price = $currency_symbol . ' ' . $price;
        break;
      case 'right_space':
        $formatted_price = $price . ' ' . $currency_symbol;
        break;
      default:
        $formatted_price = $price . ' ' . $currency_symbol;
        break;
    }

    return $formatted_price;
  }

  /**
   * Return the Action URL depends on type.
   *
   * @param $type
   * @param $post
   *
   * @return array
   */
  private function get_item_extra_data($type, $post) {
    $data = [
      'title' => '',
      'caption' => '',
      'author' => '',
      'date_created' => '',
      'exif' => '',
      'action_url' => '',
      'item_url' => '',
      'checkout_url' => '',
      'price' => '',
    ];
    switch ($type) {
      case "image":
      case "video": {
        $data['title'] = html_entity_decode(get_the_title($post->ID));
        $data['caption'] = html_entity_decode(wp_get_attachment_caption($post->ID));
        $data['author'] = html_entity_decode(get_the_author_meta('display_name', get_post_field('post_author', $post->ID)));
        $data['date_created'] = html_entity_decode(get_the_date( '', $post->ID ));
        $data['exif'] = html_entity_decode(get_post_meta($post->ID, 'exif', TRUE));

        if ( $type === 'image' ) {
          $metadata = wp_get_attachment_metadata($post->ID);
          if ( !empty($metadata['image_meta']) ) {
            if ( !empty($metadata['image_meta']['credit']) ) {
              $data['author'] = html_entity_decode($metadata['image_meta']['credit']);
            }
            if ( !empty($metadata['image_meta']['created_timestamp']) ) {
              $data['date_created'] = html_entity_decode(date_i18n(get_option('date_format'), (int) $metadata['image_meta']['created_timestamp']));
            }
            if ( empty($data['exif'])) {
              $data['exif'] = html_entity_decode($this->get_exif($metadata['image_meta']));
            }
          }
        }

        $data['action_url'] = esc_url_raw(get_post_meta($post->ID, 'action_url', TRUE));
        $data['item_url'] = esc_url_raw(get_attachment_link($post->ID));
        break;
      }
      case "embed": {
        $data['title'] = html_entity_decode(get_the_title($post->ID));
        $data['caption'] = html_entity_decode($post->post_excerpt);
        $embed_author = get_post_meta($post->ID, '_reacg_embed_author', TRUE);
        $data['author'] = !empty($embed_author) ? html_entity_decode($embed_author) : html_entity_decode(get_the_author_meta('display_name', get_post_field('post_author', $post->ID)));
        $data['date_created'] = html_entity_decode(get_the_date( '', $post->ID ));
        $data['action_url'] = esc_url_raw((string) get_post_meta($post->ID, 'action_url', TRUE));
        $data['item_url'] = esc_url_raw((string) get_post_meta($post->ID, '_reacg_source_url', TRUE));
        break;
      }
      case "post":
      case "page":
      case "product": {
        $data['title'] = html_entity_decode(get_the_title($post->ID));
        $data['caption'] = html_entity_decode(wp_kses_post(strip_shortcodes(wp_strip_all_tags($post->post_excerpt))));
        $data['author'] = html_entity_decode(get_the_author_meta('display_name', get_post_field('post_author', $post->ID)));
        $data['date_created'] = html_entity_decode(get_the_date( '', $post->ID ));
        $data['action_url'] = esc_url_raw(get_permalink($post->ID));
        $data['item_url'] = $data['action_url'];
        if ( $type === 'product' && $this->obj->woocommerce_is_active ) {
          $product = wc_get_product( $post->ID );
          if ( $product && $product->is_type( 'simple' ) ) {
            $data['checkout_url'] = esc_url_raw(add_query_arg('add-to-cart', $post->ID, wc_get_cart_url()));
            if ( $product->get_price() ) {
              $data['price'] = html_entity_decode($this->get_product_price($product));
            }
          }
        }
        break;
      }
    }

    return $data;
  }

  /**
   * Get posts.
   *
   * @param $gallery_id
   * @param $post_type
   * @param $order_by
   * @param $order
   *
   * @return array
   */
  private function get_posts($gallery_id, $post_type, $order_by, $order) {
    $args = [
      'post_type' => $post_type,
      'posts_per_page' => -1,
    ];

    // To match gallery order by values to posts order by values.
    $args['orderby'] = str_replace(['default', 'caption', 'description'], ['ID', 'name', 'ID'], $order_by);
    $args['order'] = $order;

    $additional_data = get_post_meta( $gallery_id, 'additional_data', TRUE );
    $additional_data_arr = [];
    if ( !empty($additional_data) ) {
      $additional_data_arr = json_decode($additional_data, TRUE);
      $tax_query = [
        'relation' => !empty($additional_data_arr['relation']) && $additional_data_arr['relation'] == "and" ? 'AND' : 'OR',
      ];
      foreach ( $additional_data_arr['taxonomies'] as $taxonomy_string ) {
        $term = explode(':', $taxonomy_string);
        if ( count($term) === 2 ) {
          $tax_query[] = [
            'taxonomy' => $term[0],
            'field' => 'term_id',
            'terms' => [ (int) $term[1] ],
          ];
        }
      }
      if ( count($tax_query) > 1 ) {
        // Make sure at least one condition exists.
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Tax filtering required for gallery feature.
        $args['tax_query'] = $tax_query;
      }
      if ( !empty($additional_data_arr['exclude']) ) {
        // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- Exclusion list provided by user settings.
        $args['post__not_in'] = $additional_data_arr['exclude'];
      }
      if ( !empty($additional_data_arr['exclude_without_image']) ) {
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to filter posts with featured image.
        $args['meta_query'] = [
          'relation' => 'AND',
          [
            'key'     => '_thumbnail_id',
            'value'   => '',
            'compare' => '!=',
          ],
          [
            'key' => '_thumbnail_id',
            'compare' => 'EXISTS',
          ],
        ];
      }
      if ( !empty($additional_data_arr['count']) ) {
        $args['posts_per_page'] = intval($additional_data_arr['count']);
      }
    }

    return ['posts' => get_posts( $args ), 'additional_data' => $additional_data_arr];
  }

  /**
   * Save images.
   *
   * @return void
   */
  public function save_images() {
    if ( !REACGLibrary::verify_nonce() ) {
      wp_die();
    }

    if ( isset($_POST['post_id']) && isset($_POST['images_ids']) ) {
      $post_id = (int) $_POST['post_id'];
      if ( !current_user_can('edit_post', $post_id) ) {
        wp_die();
      }

      $images_ids = sanitize_text_field(wp_unslash($_POST['images_ids']));
      update_post_meta($post_id, 'images_ids', $images_ids);

      if ( isset($_POST['additional_data']) ) {
        $additional_data = sanitize_text_field(wp_unslash($_POST['additional_data']));
        update_post_meta($post_id, 'additional_data', $additional_data);
      }

      /* Update the gallery timestamp on images save to prevent data from being read from the cache.*/
      if ( isset($_POST['gallery_timestamp']) ) {
        $timestamp = sanitize_text_field(wp_unslash($_POST['gallery_timestamp']));
        update_post_meta($post_id, 'gallery_timestamp', $timestamp);
      }

      $images_ids_arr = !empty($images_ids) ? json_decode($images_ids, TRUE) : [];
      $images_count = count($images_ids_arr);
      update_post_meta($post_id, 'images_count', $images_count);
    }

    wp_die();
  }

  /**
   * Save thumbnail.
   *
   * @return void
   */
  public function save_thumbnail() {
    if ( !REACGLibrary::verify_nonce() ) {
      wp_die();
    }

    if ( isset($_POST['id']) && isset($_POST['thumbnail_id']) ) {
      $raw_id = sanitize_text_field(wp_unslash($_POST['id']));
      $thumbnail_id = (int) $_POST['thumbnail_id'];

      if ( preg_match('/^embed(\d+)$/', $raw_id, $matches) ) {
        $embed_post_id = (int) $matches[1];
        if ( $embed_post_id > 0 && get_post_type($embed_post_id) === REACG_Embed::POST_TYPE && current_user_can('edit_post', $embed_post_id) ) {
          set_post_thumbnail($embed_post_id, $thumbnail_id);
        }
        wp_die();
      }

      $id = (int) $raw_id;
      $metadata = wp_get_attachment_metadata($id);
      $metadata['thumbnail_id'] = $thumbnail_id;
      wp_update_attachment_metadata( $id, $metadata );
    }

    wp_die();
  }

  /**
   * Delete thumbnail.
   *
   * @return void
   */
  public function delete_thumbnail() {
    if ( !REACGLibrary::verify_nonce() ) {
      wp_die();
    }

    if ( isset($_POST['id']) ) {
      $raw_id = sanitize_text_field(wp_unslash($_POST['id']));

      if ( preg_match('/^embed(\d+)$/', $raw_id, $matches) ) {
        $embed_post_id = (int) $matches[1];
        if ( $embed_post_id > 0 && get_post_type($embed_post_id) === REACG_Embed::POST_TYPE && current_user_can('edit_post', $embed_post_id) ) {
          delete_post_thumbnail($embed_post_id);
        }
        wp_die();
      }

      $id = (int) $raw_id;
      $metadata = wp_get_attachment_metadata($id);
      unset($metadata['thumbnail_id']);
      wp_update_attachment_metadata( $id, $metadata );
    }

    wp_die();
  }

  /**
   * Upload a browser-generated cover image and assign it to the video attachment.
   *
   * @return void
   */
  public function upload_video_cover() {
    if ( !REACGLibrary::verify_nonce() ) {
      wp_die();
    }

    $video_id = isset($_POST['video_id']) ? (int) $_POST['video_id'] : 0;
    if ( $video_id <= 0 || !wp_attachment_is('video', $video_id) ) {
      wp_send_json_error([ 'message' => __('Invalid video attachment.', 'regallery') ], 400);
    }

    if ( !current_user_can('edit_post', $video_id) || !current_user_can('upload_files') ) {
      wp_send_json_error([ 'message' => __('You are not allowed to upload video covers.', 'regallery') ], 403);
    }

    $metadata = wp_get_attachment_metadata($video_id);
    // If the video already has a thumbnail, return it without uploading a new one.
    if ( !empty($metadata['thumbnail_id']) && get_post((int) $metadata['thumbnail_id']) ) {
      $thumbnail_url = wp_get_attachment_image_url((int) $metadata['thumbnail_id'], 'thumbnail');
      if ( empty($thumbnail_url) ) {
        $thumbnail_url = wp_get_attachment_url((int) $metadata['thumbnail_id']);
      }

      wp_send_json_success([
        'thumbnail_id' => (int) $metadata['thumbnail_id'],
        'thumbnail_url' => $thumbnail_url,
      ]);
    }

    if ( empty($_FILES['cover']) || empty($_FILES['cover']['tmp_name']) ) {
      wp_send_json_error([ 'message' => __('No cover image was uploaded.', 'regallery') ], 400);
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';

    $filename = !empty($_POST['filename'])
      ? sanitize_file_name(wp_unslash($_POST['filename']))
      : 'video-' . $video_id . '-cover.jpg';
    $_FILES['cover']['name'] = $filename;

    $attachment_id = media_handle_upload(
      'cover',
      $video_id,
      [
        'post_title' => sanitize_text_field(pathinfo($filename, PATHINFO_FILENAME)),
        'post_status' => 'inherit',
      ],
      [
        'test_form' => FALSE,
        'mimes' => [
          'jpg|jpeg' => 'image/jpeg',
          'png' => 'image/png',
          'webp' => 'image/webp',
        ],
      ]
    );

    if ( is_wp_error($attachment_id) ) {
      wp_send_json_error([ 'message' => $attachment_id->get_error_message() ], 500);
    }

    if ( !is_array($metadata) ) {
      $metadata = [];
    }
    $metadata['thumbnail_id'] = (int) $attachment_id;
    wp_update_attachment_metadata($video_id, $metadata);

    $thumbnail_url = wp_get_attachment_image_url($attachment_id, 'thumbnail');
    if ( empty($thumbnail_url) ) {
      $thumbnail_url = wp_get_attachment_url($attachment_id);
    }

    wp_send_json_success([
      'thumbnail_id' => (int) $attachment_id,
      'thumbnail_url' => $thumbnail_url,
    ]);
  }

  /**
   * Convert a single image attachment and its generated sizes to WebP or AVIF.
   *
   * @param int    $target_image_id Attachment ID to convert.
   * @param string $target_format   Target extension ('webp' or 'avif').
   * @param string $target_mime     Target MIME type.
   * @param bool   $delete_original Whether to delete old format files.
   * @return array|WP_Error
   */
  private function convert_single_image_attachment($target_image_id, $target_format, $target_mime, $delete_original) {
    $current_file = get_attached_file($target_image_id, TRUE);
    if ( empty($current_file) || !file_exists($current_file) ) {
      return new WP_Error('file_not_found', __('Image file does not exist on the server.', 'regallery'), [ 'status' => 404 ]);
    }

    $old_metadata = wp_get_attachment_metadata($target_image_id);
    $current_mime = strtolower((string) get_post_mime_type($target_image_id));
    $current_ext  = strtolower((string) pathinfo($current_file, PATHINFO_EXTENSION));
    $old_filesize = !empty($old_metadata['filesize']) ? (int) $old_metadata['filesize'] : (int) filesize($current_file);

    if ( $current_mime === $target_mime || $current_ext === $target_format ) {
      $thumbnail_url = wp_get_attachment_image_url($target_image_id, 'thumbnail');
      if ( empty($thumbnail_url) ) {
        $thumbnail_url = wp_get_attachment_url($target_image_id);
      }

      return [
        'skipped'                   => TRUE,
        'filename'                  => wp_basename($current_file),
        'url'                       => wp_get_attachment_url($target_image_id),
        'thumbnail_url'             => $thumbnail_url,
        'filesize'                  => $old_filesize,
        'old_filesize'              => $old_filesize,
      ];
    }

    // Preserve readable EXIF text before converting in case the new format strips raw EXIF headers.
    $existing_exif = get_post_meta($target_image_id, 'exif', TRUE);
    if ( empty($existing_exif) && is_array($old_metadata) && !empty($old_metadata['image_meta']) ) {
      $generated_exif = $this->get_exif($old_metadata['image_meta']);
      if ( !empty($generated_exif) ) {
        update_post_meta($target_image_id, 'exif', sanitize_textarea_field($generated_exif));
        $existing_exif = $generated_exif;
      }
    }

    // Collect old format files on disk in case the user opted to delete them.
    $upload_dir = dirname($current_file);
    $old_files  = [ $current_file ];
    if ( is_array($old_metadata) ) {
      if ( !empty($old_metadata['original_image']) ) {
        $old_files[] = path_join($upload_dir, wp_basename($old_metadata['original_image']));
      }
      if ( !empty($old_metadata['sizes']) && is_array($old_metadata['sizes']) ) {
        foreach ( $old_metadata['sizes'] as $size_data ) {
          if ( !empty($size_data['file']) ) {
            $old_files[] = path_join($upload_dir, wp_basename($size_data['file']));
          }
        }
      }
    }

    require_once ABSPATH . 'wp-admin/includes/image.php';

    $editor = wp_get_image_editor($current_file);
    if ( is_wp_error($editor) ) {
      return new WP_Error($editor->get_error_code(), $editor->get_error_message(), [ 'status' => 500 ]);
    }

    $editor->set_quality(82);

    $base_name = pathinfo($current_file, PATHINFO_FILENAME);
    $base_name = preg_replace('/-scaled$/', '', $base_name);
    $target_filename = wp_unique_filename($upload_dir, $base_name . '.' . $target_format);
    $target_file = path_join($upload_dir, $target_filename);

    $saved = $editor->save($target_file, $target_mime);
    if ( is_wp_error($saved) || empty($saved['path']) || !file_exists($saved['path']) ) {
      $err_msg = is_wp_error($saved) ? $saved->get_error_message() : __('Failed to convert image.', 'regallery');
      return new WP_Error('convert_failed', $err_msg, [ 'status' => 500 ]);
    }

    $new_file = $saved['path'];

    // Ensure all intermediate sub-sizes generated by WordPress also use the target format.
    $output_format_filter = function ( $formats ) use ( $target_mime ) {
      if ( !is_array($formats) ) {
        $formats = [];
      }
      $formats['image/jpeg'] = $target_mime;
      $formats['image/png']  = $target_mime;
      $formats['image/gif']  = $target_mime;
      $formats['image/webp'] = $target_mime;
      $formats['image/avif'] = $target_mime;
      return $formats;
    };

    add_filter('image_editor_output_format', $output_format_filter, 999);
    update_attached_file($target_image_id, $new_file);
    wp_update_post([
      'ID'             => $target_image_id,
      'post_mime_type' => $target_mime,
    ]);
    $new_metadata = wp_generate_attachment_metadata($target_image_id, $new_file);
    remove_filter('image_editor_output_format', $output_format_filter, 999);

    if ( !is_array($new_metadata) ) {
      $new_metadata = [];
    }
    if ( is_array($old_metadata) && empty($new_metadata['image_meta']) && !empty($old_metadata['image_meta']) ) {
      $new_metadata['image_meta'] = $old_metadata['image_meta'];
    }

    $final_attached_file = get_attached_file($target_image_id, TRUE);
    if ( empty($final_attached_file) || !file_exists($final_attached_file) ) {
      $final_attached_file = $new_file;
    }

    $new_filesize = file_exists($final_attached_file) ? (int) filesize($final_attached_file) : 0;
    if ( $new_filesize > 0 ) {
      $new_metadata['filesize'] = $new_filesize;
    }

    wp_update_attachment_metadata($target_image_id, $new_metadata);

    if ( !empty($existing_exif) ) {
      update_post_meta($target_image_id, 'exif', sanitize_textarea_field($existing_exif));
    }

    if ( $delete_original ) {
      $protected_files = [
        wp_normalize_path($new_file),
        wp_normalize_path($final_attached_file),
      ];
      if ( !empty($new_metadata['original_image']) ) {
        $protected_files[] = wp_normalize_path(path_join($upload_dir, wp_basename($new_metadata['original_image'])));
      }
      if ( !empty($new_metadata['sizes']) && is_array($new_metadata['sizes']) ) {
        foreach ( $new_metadata['sizes'] as $size_data ) {
          if ( !empty($size_data['file']) ) {
            $protected_files[] = wp_normalize_path(path_join($upload_dir, wp_basename($size_data['file'])));
          }
        }
      }
      $protected_files = array_unique($protected_files);

      foreach ( array_unique($old_files) as $old_path ) {
        $norm_old = wp_normalize_path($old_path);
        if ( !in_array($norm_old, $protected_files, TRUE) && file_exists($old_path) ) {
          wp_delete_file($old_path);
        }
      }
    }

    clean_post_cache($target_image_id);

    $thumbnail_url = wp_get_attachment_image_url($target_image_id, 'thumbnail');
    if ( empty($thumbnail_url) ) {
      $thumbnail_url = wp_get_attachment_url($target_image_id);
    }

    return [
      'skipped'       => FALSE,
      'filename'      => wp_basename($final_attached_file),
      'url'           => wp_get_attachment_url($target_image_id),
      'thumbnail_url' => $thumbnail_url,
      'filesize'      => $new_filesize,
      'old_filesize'  => $old_filesize,
    ];
  }

  /**
   * AJAX handler to convert an image attachment and its generated sizes to WebP or AVIF.
   *
   * @return void
   */
  public function ajax_convert_image() {
    if ( !REACGLibrary::verify_nonce() ) {
      wp_send_json_error([ 'message' => __('Invalid nonce.', 'regallery') ], 403);
    }

    $raw_attachment_id = isset($_POST['attachment_id']) ? sanitize_text_field(wp_unslash($_POST['attachment_id'])) : '';
    $is_embed = FALSE;
    $embed_post_id = 0;
    if ( preg_match('/^embed(\d+)$/', $raw_attachment_id, $matches) ) {
      $embed_post_id = (int) $matches[1];
      if ( $embed_post_id <= 0 || get_post_type($embed_post_id) !== REACG_Embed::POST_TYPE ) {
        wp_send_json_error([ 'message' => __('Invalid attachment.', 'regallery') ], 400);
      }
      $is_embed = TRUE;
      $attachment_id = $embed_post_id;
    } else {
      $attachment_id = (int) $raw_attachment_id;
      if ( $attachment_id <= 0 || get_post_type($attachment_id) !== 'attachment' ) {
        wp_send_json_error([ 'message' => __('Invalid attachment.', 'regallery') ], 400);
      }
    }

    $is_video = $is_embed || wp_attachment_is('video', $attachment_id);
    $target_image_id = $attachment_id;

    if ( $is_embed ) {
      $cover_id = (int) get_post_thumbnail_id($embed_post_id);
      if ( empty($cover_id) || !wp_attachment_is_image($cover_id) ) {
        wp_send_json_error([ 'message' => __('Video does not have a valid cover image to convert.', 'regallery') ], 400);
      }
      $target_image_id = $cover_id;
    } elseif ( $is_video ) {
      $metadata = wp_get_attachment_metadata($attachment_id);
      $cover_id = !empty($metadata['thumbnail_id']) ? (int) $metadata['thumbnail_id'] : 0;
      if ( empty($cover_id) ) {
        $cover_id = (int) get_post_thumbnail_id($attachment_id);
      }
      if ( empty($cover_id) || !wp_attachment_is_image($cover_id) ) {
        wp_send_json_error([ 'message' => __('Video does not have a valid cover image to convert.', 'regallery') ], 400);
      }
      $target_image_id = $cover_id;
    } elseif ( !wp_attachment_is_image($attachment_id) ) {
      wp_send_json_error([ 'message' => __('Invalid image attachment.', 'regallery') ], 400);
    }

    if ( !current_user_can('edit_post', $attachment_id) || !current_user_can('edit_post', $target_image_id) || !current_user_can('upload_files') ) {
      wp_send_json_error([ 'message' => __('You are not allowed to edit this image.', 'regallery') ], 403);
    }

    $target_format = isset($_POST['target_format']) ? strtolower(sanitize_text_field(wp_unslash($_POST['target_format']))) : '';
    $allowed_formats = [
      'webp' => 'image/webp',
      'avif' => 'image/avif',
    ];

    if ( !isset($allowed_formats[$target_format]) ) {
      wp_send_json_error([ 'message' => __('Invalid target image format.', 'regallery') ], 400);
    }

    $target_mime = $allowed_formats[$target_format];
    if ( !function_exists('wp_image_editor_supports') || !wp_image_editor_supports([ 'mime_type' => $target_mime ]) ) {
      wp_send_json_error([ 'message' => __('The selected image format is not supported by your server.', 'regallery') ], 400);
    }

    $delete_original = !empty($_POST['delete_original']) && $_POST['delete_original'] !== 'false' && $_POST['delete_original'] !== '0';

    $result = $this->convert_single_image_attachment($target_image_id, $target_format, $target_mime, $delete_original);
    if ( is_wp_error($result) ) {
      $err_data = $result->get_error_data();
      $status = is_array($err_data) && !empty($err_data['status']) ? (int) $err_data['status'] : 500;
      wp_send_json_error([ 'message' => $result->get_error_message() ], $status);
    }

    if ( $is_video && !$is_embed && empty($result['skipped']) ) {
      clean_post_cache($attachment_id);
      $video_meta = wp_get_attachment_metadata($attachment_id);
      if ( !is_array($video_meta) ) {
        $video_meta = [];
      }
      $video_meta['thumbnail_id'] = $target_image_id;
      wp_update_attachment_metadata($attachment_id, $video_meta);
    }

    $hover_image_id = (int) get_post_meta($attachment_id, 'hover_image_id', TRUE);
    $hover_image_url = '';
    $hover_image_format = '';
    $hover_converted = FALSE;
    if ( $hover_image_id > 0 && $hover_image_id !== $target_image_id && wp_attachment_is_image($hover_image_id) && current_user_can('edit_post', $hover_image_id) ) {
      $hover_result = $this->convert_single_image_attachment($hover_image_id, $target_format, $target_mime, $delete_original);
      if ( !is_wp_error($hover_result) ) {
        $hover_converted = empty($hover_result['skipped']);
        $hover_medium_url = wp_get_attachment_image_url($hover_image_id, 'medium');
        $hover_image_url = $hover_medium_url ? $hover_medium_url : $hover_result['url'];
        $hover_image_format = $target_format;
      }
    }

    $was_skipped = !empty($result['skipped']) && !$hover_converted;
    if ( !empty($result['skipped']) && $hover_converted ) {
      /* translators: %s: image format name (e.g. WEBP, AVIF) */
      $message = sprintf(__('Hover image converted to %s.', 'regallery'), strtoupper($target_format));
    } elseif ( !empty($result['skipped']) ) {
      /* translators: %s: image format name (e.g. WEBP, AVIF) */
      $message = sprintf(
        $is_video ? __('Video cover is already in %s format.', 'regallery') : __('Already in %s format.', 'regallery'),
        strtoupper($target_format)
      );
    } else {
      /* translators: %s: image format name (e.g. WEBP, AVIF) */
      $message = sprintf(
        $is_video ? __('Video cover converted to %s.', 'regallery') : __('Converted to %s.', 'regallery'),
        strtoupper($target_format)
      );
    }

    wp_send_json_success([
      'skipped'                   => $was_skipped,
      'attachment_id'             => $attachment_id,
      'cover_id'                  => $is_video ? $target_image_id : 0,
      'is_video'                  => $is_video,
      'hover_image_url'           => $hover_image_url,
      'hover_image_format'        => $hover_image_format,
      'filename'                  => $result['filename'],
      'url'                       => $result['url'],
      'thumbnail_url'             => $result['thumbnail_url'],
      'mime'                      => $target_mime,
      'format'                    => strtoupper($target_format),
      'filesize'                  => $result['filesize'],
      'filesizeHumanReadable'     => size_format($result['filesize']),
      'old_filesize'              => $result['old_filesize'],
      'old_filesizeHumanReadable' => $result['old_filesize'] > 0 ? size_format($result['old_filesize']) : '',
      'message'                   => $message,
    ]);
  }

  /**
   * Register an ajax action to save a gallery (need for builders).
   *
   * @return void
   */
  public function save_gallery() {
    if ( !REACGLibrary::verify_nonce() ) {
      wp_die( '', 403 );
    }

    $post_type_obj = get_post_type_object( REACG_CUSTOM_POST_TYPE );
    $create_cap = $post_type_obj && !empty( $post_type_obj->cap->create_posts ) ? $post_type_obj->cap->create_posts : 'edit_posts';
    $publish_cap = $post_type_obj && !empty( $post_type_obj->cap->publish_posts ) ? $post_type_obj->cap->publish_posts : 'publish_posts';

    if ( !current_user_can( $create_cap ) ) {
      wp_die( '', 403 );
    }

    $new_post = [
      'post_title' => !empty($_GET['gallery_title']) ? sanitize_text_field(wp_unslash($_GET['gallery_title'])) : '(no title)',
      'post_status' => current_user_can( $publish_cap ) ? 'publish' : 'draft',
      'post_type' => REACG_CUSTOM_POST_TYPE,
    ];
    $post_id = wp_insert_post($new_post, TRUE);
    if ( $post_id && !is_wp_error($post_id) ) {
      wp_update_post([
                       'ID' => $post_id,
                       'post_content' => REACGLibrary::get_shortcode($this->obj, $post_id),
                     ]);
    }

    echo json_encode($post_id);
    wp_die();
  }

  /**
   * Save the metadata on saving the custom post and insert the shortcode as a content.
   *
   * @param $post_id
   * @param $post
   *
   * @return void
   */
  public function save_post($post_id, $post) {
    if ( is_null($post) || 'reacg' !== $post->post_type ) {
      return;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is not required.
    if ( isset($_POST['images_ids']) ) {
      // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is not required.
      $images_ids = sanitize_text_field(wp_unslash($_POST['images_ids']));
      update_post_meta($post_id, 'images_ids', $images_ids);

      // Save images count as a separate meta to make it possible to order galleries by images count.
      $images_ids_arr = json_decode($images_ids, TRUE);
      $images_count = is_array($images_ids_arr) ? count($images_ids_arr) : 0;
      update_post_meta($post_id, 'images_count', $images_count);
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is not required.
    if ( isset($_POST['additional_data']) ) {
      // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is not required.
      $additional_data = sanitize_text_field(wp_unslash($_POST['additional_data']));
      update_post_meta($post_id, 'additional_data', $additional_data);
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is not required.
    if ( isset($_POST['custom_css']) ) {
      $options = get_option('reacg_options' . $post_id, FALSE);
      if ( !empty($options) ) {
        $data = json_decode($options, TRUE);
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is not required.
        $data['custom_css'] = sanitize_text_field(wp_unslash($_POST['custom_css']));
        $data['custom_css'] = preg_replace('/\s+/', ' ', $data['custom_css']);
        update_option('reacg_options' . $post_id, json_encode($data));
      }
    }

    remove_action( 'save_post', [ $this, 'save_post' ] );
    // Save the shortcode as the post content.
    wp_update_post([
                     'ID' => $post_id,
                     'post_title' => sanitize_text_field($post->post_title),
                     'post_content' => REACGLibrary::get_shortcode($this->obj, $post_id),
                   ]);
    add_action( 'save_post', [ $this, 'save_post' ], 10, 2 );
  }

  /**
   * Delete the post metas and options on the post delete.
   *
   * @param $post_id
   * @param $post
   *
   * @return void
   */
  public function delete_post($post_id, $post) {
    if ( is_null($post) || 'reacg' !== $post->post_type ) {
      return;
    }

    // Delete the post metas.
    delete_post_meta($post_id, 'images_ids');
    delete_post_meta($post_id, 'additional_data');
    delete_post_meta($post_id, 'gallery_timestamp');
    delete_post_meta($post_id, 'options_timestamp');
    delete_post_meta($post_id, 'images_count');

    // Delete all options connected with the gallery.
    require_once REACG()->plugin_dir . "/includes/options.php";
    new REACG_Options(FALSE, $post_id);
  }

  /**
   * Register custom post.
   *
   * @return void
   */
  private function register_post_type() {
    $args = array(
      'label' => $this->obj->nicename,
      'labels' => array(
        'add_new' => __('Add New Gallery', 'regallery'),
        'add_new_item' => __('Add New Gallery', 'regallery'),
        'edit_item' => __('Edit Gallery', 'regallery'),
        'new_item' => __('New Gallery', 'regallery'),
        'view_item' => __('View Gallery', 'regallery'),
        'view_items' => __('View Galleries', 'regallery'),
        'search_items' => __('Search Galleries', 'regallery'),
        'not_found' => __('No galleries found', 'regallery'),
        'not_found_in_trash' => __('No galleries found in Trash', 'regallery'),
        'all_items' => __('All Galleries', 'regallery'),
        'filter_items_list' => __('Filter galleries list', 'regallery'),
        'items_list_navigation' => __('Galleries list navigation', 'regallery'),
        'items_list' => __('Galleries list', 'regallery'),
        'archives' => __('Gallery Archives', 'regallery'),
        'attributes' => __('Gallery Attributes', 'regallery'),
        'insert_into_item' => __('Insert into gallery', 'regallery'),
        'uploaded_to_this_item' => __('Uploaded to this gallery', 'regallery'),
        'item_published' => __('Gallery published.', 'regallery'),
        'item_published_privately' => __('Gallery published privately.', 'regallery'),
        'item_reverted_to_draft' => __('Gallery reverted to draft.', 'regallery'),
        'item_trashed' => __('Gallery trashed.', 'regallery'),
        'item_scheduled' => __('Gallery scheduled.', 'regallery'),
        'item_updated' => __('Gallery updated.', 'regallery'),
        'item_link' => __('Gallery Link', 'regallery'),
        'item_link_description' => __('A link to a gallery', 'regallery'),
      ),
      'public' => TRUE,
      'exclude_from_search' => TRUE,
      'publicly_queryable' => TRUE,
      'show_ui' => TRUE,
      'show_in_menu' => TRUE,
      'show_in_nav_menus' => TRUE,
      'permalink_epmask' => TRUE,
      'rewrite' => TRUE,
      // Editor is not used, but added to avoid a bug connected with preview. It is hidden with CSS (admin.css)
      'supports' => array('title', 'editor'),
    );
    register_post_type( REACG_CUSTOM_POST_TYPE, $args );
    add_action( 'add_meta_boxes_reacg', [ $this, 'add_meta_boxes' ], 1 );
  }

  /**
   * Register custom taxonomy for gallery categories on attachments.
   *
   * @return void
   */
  private function register_taxonomy() {
    $labels = array(
      'name'                       => _x('Categories', 'taxonomy general name', 'regallery'),
      'singular_name'              => _x('Category', 'taxonomy singular name', 'regallery'),
      'search_items'               => __('Search Categories', 'regallery'),
      'all_items'                  => __('All Categories', 'regallery'),
      'parent_item'                => __('Parent Category', 'regallery'),
      'parent_item_colon'          => __('Parent Category:', 'regallery'),
      'edit_item'                  => __('Edit Category', 'regallery'),
      'update_item'                => __('Update Category', 'regallery'),
      'add_new_item'               => __('Add New Category', 'regallery'),
      'new_item_name'              => __('New Category Name', 'regallery'),
      'menu_name'                  => __('Categories', 'regallery'),
      'not_found'                  => __('No categories found.', 'regallery'),
      'back_to_items'              => __('← Back to Categories', 'regallery'),
    );

    $args = array(
      'hierarchical'          => TRUE,
      'labels'                => $labels,
      'show_ui'               => TRUE,
      'show_in_menu'          => FALSE,
      'show_admin_column'     => TRUE,
      'query_var'             => TRUE,
      'rewrite'               => array('slug' => 'gallery-category'),
      'show_in_rest'          => TRUE,
      'rest_base'             => 'regallery_category',
      'update_count_callback' => '_update_generic_term_count',
    );

    register_taxonomy(REACG_CATEGORY_TAXONOMY, array('attachment'), $args);
  }

  /**
   * Get categories for a gallery item (attachment or post).
   *
   * @param int|string $id Object ID.
   * @param string $type Item type (image, video, or post type).
   * @return array Array of categories with id, name, and slug.
   */
  public function get_item_categories($id, $type = 'image') {
    $categories = [];
    $id = (int) $id;
    if ( $id <= 0 ) {
      return $categories;
    }

    if ( $type === 'image' || $type === 'video' || $type === 'embed' ) {
      $terms = wp_get_object_terms($id, REACG_CATEGORY_TAXONOMY, ['fields' => 'all']);
    } elseif ( $type === 'product' && taxonomy_exists('product_cat') ) {
      $terms = wp_get_object_terms($id, 'product_cat', ['fields' => 'all']);
    } else {
      $taxonomy = 'category';
      if ( !taxonomy_exists($taxonomy) ) {
        $taxonomies = get_object_taxonomies($type);
        $taxonomy = !empty($taxonomies) ? $taxonomies[0] : '';
      }
      $terms = !empty($taxonomy) ? wp_get_object_terms($id, $taxonomy, ['fields' => 'all']) : [];
    }

    if ( !is_wp_error($terms) && !empty($terms) ) {
      foreach ( $terms as $term ) {
        $categories[] = [
          'id'    => (int) $term->term_id,
          'name'  => html_entity_decode($term->name, ENT_QUOTES, 'UTF-8'),
          'slug'  => $term->slug,
          'count' => (int) $term->count,
        ];
      }
    }

    return $categories;
  }

  /**
   * AJAX handler to get all available categories.
   */
  public function ajax_get_categories() {
    if ( !REACGLibrary::verify_nonce() ) {
      wp_send_json_error(['message' => __('Invalid nonce', 'regallery')], 403);
    }
    if ( !current_user_can('edit_posts') ) {
      wp_send_json_error(['message' => __('Permission denied', 'regallery')], 403);
    }

    $terms = get_terms([
      'taxonomy'   => REACG_CATEGORY_TAXONOMY,
      'hide_empty' => false,
    ]);

    $categories = [];
    if ( !is_wp_error($terms) && !empty($terms) ) {
      foreach ( $terms as $term ) {
        $categories[] = [
          'id'    => (int) $term->term_id,
          'name'  => html_entity_decode($term->name, ENT_QUOTES, 'UTF-8'),
          'slug'  => $term->slug,
          'count' => (int) $term->count,
        ];
      }
    }

    wp_send_json_success($categories);
  }

  /**
   * AJAX handler to create a new category.
   */
  public function ajax_create_category() {
    if ( !REACGLibrary::verify_nonce() ) {
      wp_send_json_error(['message' => __('Invalid nonce', 'regallery')], 403);
    }
    if ( !current_user_can('manage_categories') && !current_user_can('edit_posts') ) {
      wp_send_json_error(['message' => __('Permission denied', 'regallery')], 403);
    }

    $name = !empty($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
    if ( empty($name) ) {
      wp_send_json_error(['message' => __('Category name cannot be empty', 'regallery')], 400);
    }

    $existing = term_exists($name, REACG_CATEGORY_TAXONOMY);
    if ( $existing ) {
      $term_id = is_array($existing) ? (int) $existing['term_id'] : (int) $existing;
      $term = get_term($term_id, REACG_CATEGORY_TAXONOMY);
      wp_send_json_success([
        'id'    => (int) $term->term_id,
        'name'  => html_entity_decode($term->name, ENT_QUOTES, 'UTF-8'),
        'slug'  => $term->slug,
        'count' => (int) $term->count,
      ]);
    }

    $result = wp_insert_term($name, REACG_CATEGORY_TAXONOMY);
    if ( is_wp_error($result) ) {
      wp_send_json_error(['message' => $result->get_error_message()], 400);
    }

    $term = get_term((int) $result['term_id'], REACG_CATEGORY_TAXONOMY);
    wp_send_json_success([
      'id'    => (int) $term->term_id,
      'name'  => html_entity_decode($term->name, ENT_QUOTES, 'UTF-8'),
      'slug'  => $term->slug,
      'count' => (int) $term->count,
    ]);
  }

  /**
   * REST callback to get categories for a gallery.
   *
   * @param WP_REST_Request $request
   * @return WP_REST_Response
   */
  public function get_categories_rout( WP_REST_Request $request ) {
    $gallery_id = REACGLibrary::get_gallery_id($request, 'id');
    $data = $this->get_images($gallery_id);
    return new WP_REST_Response(isset($data['categories']) ? $data['categories'] : [], 200);
  }

  /**
   * Add metaboxes to the post type.
   *
   * @param $post
   *
   * @return void
   */
  public function add_meta_boxes($post) {
    if ( 'reacg' !== $post->post_type ) {
      return;
    }

    wp_enqueue_media();
    wp_enqueue_script($this->obj->prefix . '_admin');
    wp_enqueue_style($this->obj->prefix . '_admin');

    // Remove all unnecessary metaboxes from the post type screen.
    $this->remove_all_the_metaboxes();

    // Metabox for adding images.
    add_meta_box( 'gallery-images', __( 'Media', 'regallery' ), [ $this, 'meta_box_images' ], 'reacg', 'normal', 'high' );
    add_meta_box( 'gallery-settings', __( 'Settings', 'regallery' ), [ $this, 'meta_box_settings' ], 'reacg', 'normal', 'high' );
    add_meta_box( 'gallery-preview', __( 'Preview', 'regallery' ), [ $this, 'meta_box_preview' ], 'reacg', 'normal', 'low' );

    if ( !REACG_PLAYGROUND ) {
      // Metabox to activate/deactivate pro version.
      add_meta_box('gallery-license', __('License', 'regallery'), [
        $this,
        'meta_box_license'
      ],           'reacg', 'side', 'low');
    }

    // Metabox to display the available publishing methods.
    add_meta_box( 'gallery-help', __( 'Help', 'regallery' ), [ $this, 'meta_box_help' ], 'reacg', 'side', 'low' );

    add_meta_box( 'gallery-custom-css', __('Custom CSS', 'regallery') . wp_kses( REACGLibrary::$pro_icon, REACGLibrary::allowed_svg() ), [$this, 'meta_box_custom_css'], 'reacg', 'side', 'low' );

    add_meta_box( 'reacg-metabox-widget-main-features', __( 'Main features', 'regallery' ), [ $this, 'widget_main_features' ], 'reacg', 'side', 'low' );
    add_meta_box( 'reacg-metabox-widget-why-upgrade', __( 'Why upgrade', 'regallery' ), [ $this, 'render_metabox_widget_why_upgrade' ], 'reacg', 'side', 'low' );

    $this->move_yoast_metabox_to_end();
  }

  /**
   * Move the Yoast SEO metabox to the bottom of the main column.
   *
   * @return void
   */
  private function move_yoast_metabox_to_end() {
    global $wp_meta_boxes;

    if ( empty( $wp_meta_boxes[ REACG_CUSTOM_POST_TYPE ] ) ) {
      return;
    }

    $yoast_metabox = NULL;
    $contexts = [ 'normal', 'advanced', 'side' ];
    $priorities = [ 'high', 'core', 'default', 'low', 'sorted' ];

    foreach ( $contexts as $context ) {
      foreach ( $priorities as $priority ) {
        if ( empty( $wp_meta_boxes[ REACG_CUSTOM_POST_TYPE ][ $context ][ $priority ]['wpseo_meta'] ) ) {
          continue;
        }

        $yoast_metabox = $wp_meta_boxes[ REACG_CUSTOM_POST_TYPE ][ $context ][ $priority ]['wpseo_meta'];
        unset( $wp_meta_boxes[ REACG_CUSTOM_POST_TYPE ][ $context ][ $priority ]['wpseo_meta'] );
      }
    }

    if ( !empty( $yoast_metabox ) ) {
      $wp_meta_boxes[ REACG_CUSTOM_POST_TYPE ]['normal']['low']['wpseo_meta'] = $yoast_metabox;
    }
  }

  public function register_dashboard_widgets() {
    wp_add_dashboard_widget( 'reacg-dashboard-widget-main-features', __( 'Main features', 'regallery' ), [ $this, 'render_dashboard_widget_main_features' ] );
    wp_add_dashboard_widget( 'reacg-dashboard-widget-why-upgrade', __( 'Why upgrade', 'regallery' ), [ $this, 'render_dashboard_widget_why_upgrade' ] );
  }

  public function render_dashboard_widget_main_features() {
    $links = [
      [
        'title' => __('Blog', 'regallery'),
        'url' => add_query_arg(['utm_medium' => 'dashboard', 'utm_campaign' => 'gallery_layouts'], REACG_BLOG_URL_UTM),
      ],
      [
        'title' => __('Gallery layouts', 'regallery'),
        'url' => add_query_arg(['utm_medium' => 'dashboard', 'utm_campaign' => 'gallery_layouts'], REACG_WEBSITE_URL_UTM . '#gallery_layouts'),
      ],
      [
        'title' => __('Support', 'regallery'),
        'url' => REACG_WP_PLUGIN_SUPPORT_URL,
      ],
      [
        'id' => 'reacg-dashboard-upgrade-link',
        'title' => __('Upgrade', 'regallery'),
        'url' => add_query_arg(['utm_medium' => 'dashboard', 'utm_campaign' => 'upgrade'], REACG_PRICING_URL_UTM),
      ],
    ];
    ?>
    <div class="reacg-dashboard-widget">
      <?php $this->widget_main_features(); ?>
      <div class="reacg-dashboard-widget-footer">
        <?php
        foreach ( $links as $link ) {
          ?>
          <a <?php if (!empty($link["id"])) { ?>id="<?php echo esc_attr($link["id"]); ?>"<?php } ?> href="<?php echo esc_url($link['url']); ?>" target="_blank">
            <?php echo esc_html($link['title']); ?>
            <span class="screen-reader-text"> (opens in a new tab)</span>
            <span class="dashicons dashicons-external"></span>
          </a>
          <?php
        }
        ?>
      </div>
    </div>
    <?php
  }

  public function render_metabox_widget_why_upgrade() {
    $this->widget_why_upgrade( 'metabox' );
  }
  public function render_dashboard_widget_why_upgrade() {
    $this->widget_why_upgrade( 'dashboard' );
  }

  public function meta_box_preview($post) {
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intentional output of trusted HTML and JS generated by the plugin.
    echo REACGLibrary::get_rest_routs($post->ID, TRUE);
  }

  /**
   * Get available builders for gallery publishing.
   *
   * @return array
   */
  public function get_available_builders() {
    $available_builders = [];
    if ( function_exists( 'register_block_type' ) ) {
      $available_builders['gutenberg'] = [
        'title' => __( 'Gutenberg Block', 'regallery' ),
        'video' => 'https://www.youtube.com/watch?v=6AVPJ2fjaYs',
      ];
    }
    if ( class_exists( '\Elementor\Plugin' ) ) {
      $available_builders['elementor'] = [
        'title' => __( 'Elementor Widget', 'regallery' ),
        'video' => 'https://www.youtube.com/watch?v=GedxyRxQ02A',
      ];
    }
    if ( class_exists( 'ET_Builder_Module' ) ) {
      $available_builders['divi'] = [
        'title' => __( 'Divi Builder Module', 'regallery' ),
        'video' => 'https://www.youtube.com/watch?v=Z69eZOoWJi0',
      ];
    }
    if ( function_exists( 'vc_map' ) ) {
      $available_builders['wpbakery'] = [
        'title' => __( 'WPBakery Builder Element', 'regallery' ),
        'video' => 'https://www.youtube.com/watch?v=FClpKpREzPQ',
      ];
    }
    if ( class_exists( 'FLBuilder' ) ) {
      $available_builders['beaverbuilder'] = [
        'title' => __( 'Beaver Builder Module', 'regallery' ),
        'video' => 'https://www.youtube.com/watch?v=A5U2ghLKYNg',
      ];
    }
    if ( class_exists( '\Bricks\Elements' ) ) {
      $available_builders['bricks'] = [
        'title' => __( 'Bricks Builder Element', 'regallery' ),
        'video' => 'https://www.youtube.com/watch?v=aiYdYAn1D_8',
      ];
    }

    return $available_builders;
  }

  /**
   * Add contextual help tabs to the gallery edit screen.
   *
   * @return void
   */
  public function add_help_tabs() {
    $screen = get_current_screen();
    if ( ! $screen || $screen->id !== 'reacg' ) {
      return;
    }

    $post_id = 0;
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only access to post ID for contextual help shortcode display.
    if ( isset( $_GET['post'] ) ) {
      // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only access to post ID for contextual help shortcode display.
      $post_id = (int) $_GET['post'];
    } elseif ( isset( $GLOBALS['post']->ID ) ) {
      $post_id = (int) $GLOBALS['post']->ID;
    }
    $shortcode = $post_id > 0 ? REACGLibrary::get_shortcode( $this->obj, $post_id ) : '[REACG id="..."]';

    // 1. Overview Tab
    $overview_content = '<p>' . esc_html__( 'Re Gallery is a fast, responsive, and SEO-friendly photo gallery plugin with built-in AI tools.', 'regallery' ) . '</p>' .
      '<p>' . esc_html__( 'From this screen, you can manage gallery media, configure layout and design settings, and generate image SEO metadata in minutes.', 'regallery' ) . '</p>' .
      '<ul>' .
        '<li><strong>' . esc_html__( 'Media:', 'regallery' ) . '</strong> ' . esc_html__( 'Upload images, upload video, or add products, pages, posts. Drag and drop items to reorder them, edit titles, captions, and alt texts, or use the built-in AI generator.', 'regallery' ) . '</li>' .
        '<li><strong>' . esc_html__( 'Settings & Templates:', 'regallery' ) . '</strong> ' . esc_html__( 'Choose from 11 gallery layouts (Mosaic, Masonry, Grid, Carousel, Slider, and more) or pick a pre-made design from the Template Library. The live preview updates as you adjust settings.', 'regallery' ) . '</li>' .
        '<li><strong>' . esc_html__( 'Publishing:', 'regallery' ) . '</strong> ' . esc_html__( 'Once saved, easily embed your gallery into any page or post using your preferred page builder or the gallery shortcode.', 'regallery' ) . '</li>' .
      '</ul>';

    $screen->add_help_tab( [
      'id'      => 'reacg_help_overview',
      'title'   => esc_html__( 'Overview', 'regallery' ),
      'content' => $overview_content,
    ] );

    // 2. Publishing Tab
    $available_builders = $this->get_available_builders();
    $publishing_content = '<p>' . esc_html__( 'You can display your gallery on any page or post using one of the following methods:', 'regallery' ) . '</p>';

    if ( ! empty( $available_builders ) ) {
      $publishing_content .= '<h3>' . esc_html__( 'Page Builders & Block Editor', 'regallery' ) . '</h3>';
      $publishing_content .= '<ul>';
      foreach ( $available_builders as $builder ) {
        $publishing_content .= '<li>';
        if ( ! empty( $builder['video'] ) ) {
          $publishing_content .= '<a href="' . esc_url( $builder['video'] ) . '" target="_blank" title="' . esc_attr__( 'How to', 'regallery' ) . '">';
        }
        $publishing_content .= '<strong>' . esc_html( $builder['title'] ) . '</strong>';
        if ( ! empty( $builder['video'] ) ) {
          $publishing_content .= ' (' . esc_html__( 'Watch video tutorial', 'regallery' ) . ')</a>';
        }
        $publishing_content .= '</li>';
      }
      $publishing_content .= '</ul>';
      $publishing_content .= '<p>' . esc_html__( 'Or just paste the shortcode into any builder widget:', 'regallery' ) . '</p>';
    } else {
      $publishing_content .= '<p>' . esc_html__( 'Paste the shortcode into a post or page to show the gallery:', 'regallery' ) . '</p>';
    }

    $publishing_content .= '<p><code style="font-size: 14px; padding: 4px 8px;">' . esc_html( $shortcode ) . '</code></p>';
    $publishing_content .= '<p>' . esc_html__( 'For theme template files, use the PHP code:', 'regallery' ) . '</p>';
    $publishing_content .= '<p><code>&lt;?php echo do_shortcode( \'' . esc_html( $shortcode ) . '\' ); ?&gt;</code></p>';

    $screen->add_help_tab( [
      'id'      => 'reacg_help_publishing',
      'title'   => esc_html__( 'Publishing', 'regallery' ),
      'content' => $publishing_content,
    ] );

    // 3. Right Sidebar Links
    $help_sidebar = '<p><strong>' . esc_html__( 'For more information:', 'regallery' ) . '</strong></p>' .
      '<p><a href="https://regallery.team/core/blog/" target="_blank">' . esc_html__( 'Documentation', 'regallery' ) . '</a></p>' .
      '<p><a href="https://www.youtube.com/@ReGalleryteam" target="_blank">' . esc_html__( 'Video Tutorials', 'regallery' ) . '</a></p>' .
      '<p><a href="https://regallery.team/core/demo/" target="_blank">' . esc_html__( 'Pre-Designed Templates', 'regallery' ) . '</a></p>' .
      '<p><a href="https://wordpress.org/support/plugin/regallery/" target="_blank">' . esc_html__( 'WordPress Support Forum', 'regallery' ) . '</a></p>' .
      '<p><a href="https://wordpress.org/support/plugin/regallery/reviews/#new-post" target="_blank">' . esc_html__( 'Leave a Review', 'regallery' ) . '</a></p>';

    $screen->set_help_sidebar( $help_sidebar );
  }

  /**
   * Display the available publishing methods.
   *
   * @param $post
   *
   * @return void
   */
  public function meta_box_help( $post ) {
    $available_builders = $this->get_available_builders();
    if ( !empty($available_builders) ) {
      ?>
    <p>
      <?php esc_html_e( 'You can insert the gallery into a post or page using:', 'regallery' ); ?>
    </p>
    <ul>
      <?php
      foreach ( $available_builders as $builder ) {
        ?>
      <li>
        <?php
        if ( !empty($builder['video']) ) {
        ?>
        <a href="<?php echo esc_url($builder['video']); ?>" target="_blank" title="<?php esc_html_e( 'How to', 'regallery' ); ?>">
        <?php
        }
        ?>
          <strong><?php echo esc_html($builder['title']); ?></strong>
          <?php
        if ( !empty($builder['video']) ) {
        ?>
        </a>
        <?php
        }
        ?>
      </li>
        <?php
      }
      ?>
    </ul>
    <?php esc_html_e( 'Or just paste the shortcode into any builder:', 'regallery' ); ?>
      <?php
    }
    else {
      esc_html_e( 'Paste the shortcode into a post or page to show the gallery:', 'regallery' );
    }
    ?>
    <p class="reacg_shortcode">
      <code><?php echo esc_html(REACGLibrary::get_shortcode($this->obj, $post->ID)); ?></code>
    </p>
    <div class="reacg_help_icon">
      <svg xmlns="http://www.w3.org/2000/svg" fill="#ffffff" viewBox="0 0 24 24">
        <path d="M12,19c-.829,0-1.5-.672-1.5-1.5,0-1.938,1.352-3.709,3.909-5.118,1.905-1.05,2.891-3.131,2.51-5.301-.352-2.003-1.997-3.648-4-4-1.445-.254-2.865,.092-4.001,.974-1.115,.867-1.816,2.164-1.922,3.559-.063,.825-.785,1.445-1.609,1.382-.826-.063-1.445-.783-1.382-1.609,.17-2.237,1.29-4.315,3.073-5.7C8.89,.278,11.149-.275,13.437,.126c3.224,.566,5.871,3.213,6.437,6.437,.597,3.399-1.018,6.794-4.017,8.447-1.476,.813-2.357,1.744-2.357,2.49,0,.828-.671,1.5-1.5,1.5Zm-1.5,3.5c0,.828,.672,1.5,1.5,1.5s1.5-.672,1.5-1.5-.672-1.5-1.5-1.5-1.5,.672-1.5,1.5Z"/>
      </svg>
    </div>
    <?php
  }

  /**
   * Add meta box to activate/deactivate Pro version.
   *
   * @return void
   */
  public function meta_box_license() {
    ?>
    <div class="reacg-pro-not-active" style="display: none;">
      <p>
        <?php
        /* translators: %s: plugin name */
        echo sprintf(esc_html__( "You're using the free version of %s - no license needed. Enjoy!", 'regallery' ), esc_html(REACG_NICENAME));
        ?>
        🙂
      </p>
      <p>
        <?php
        /* translators: %s: HTML link to upgrade to PRO wrapped in strong tags */
        echo sprintf(esc_html__( "To unlock more features consider %s.", 'regallery' ), '<strong><a href="' . esc_url(add_query_arg(['utm_medium' => 'license', 'utm_campaign' => 'upgrade'], REACG_PRICING_URL_UTM)) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('upgrading to PRO', 'regallery') . '</a></strong>');
        ?>
      </p>
      <label for="reacg-license-key">
        <p class="description">
          <?php
          /* translators: %s: plugin name */
          echo sprintf(esc_html__( "Already purchased? Simply enter your license key below to activate %s PRO!", 'regallery' ), esc_html(REACG_NICENAME));
          ?>
        </p>
      </label>
      <input placeholder="<?php esc_html_e( "Paste license key here", 'regallery' ); ?>" type="text" id="reacg-license-key" class="reacg-license-key"  />
      <p class="reacg-error description hidden"></p>
      <div class="reacg-activate-action">
        <span class="spinner"></span>
        <button type="button" class="button button-primary button-large reacg-primary-button reacg-license-activate-button" data-activate="true">
          <?php esc_html_e( "Activate Pro version", 'regallery' ); ?>
        </button>
      </div>
    </div>
    <div class="reacg-pro-active" style="display: none;">
      <p class="reacg-success">
        <?php
        /* translators: %s: plugin name */
        echo sprintf(esc_html__( "%s PRO version is active!", 'regallery' ), esc_html(REACG_NICENAME));
        ?>
      </p>
      <div class="reacg-activate-action">
        <span class="spinner"></span>
        <button type="button" class="button button-secondary button-large reacg-license-activate-button" data-activate="false">
          <?php esc_html_e( "Deactivate Pro version", 'regallery' ); ?>
        </button>
      </div>
    </div>
    <?php
  }

  /**
   * Add meta box for adding Custom CSS.
   *
   * @param $post
   *
   * @return void
   */
  public function meta_box_custom_css($post) {
    $css = "";
    $options = get_option('reacg_options' . $post->ID, FALSE);
    if ( !empty($options) ) {
      $data = json_decode($options, TRUE);
      if ( !empty($data['custom_css']) ) {
        $css = $data['custom_css'];
        $css = preg_replace('/;/', ";\n ", $css); // Add newline after each semicolon
        $css = preg_replace('/{/', " {\n ", $css); // Add newline and indentation after each opening brace
        $css = preg_replace('/ }/', "}\n", $css); // Add newline before and after each closing brace
      }
    }
    ?>
    <textarea name="custom_css" rows="20"><?php echo esc_attr($css); ?></textarea>
    <?php
  }

  /**
   * Return the given image all size URLs.
   *
   * @param $id
   *
   * @return
   */
  private function get_image_urls($id) {
    if ( $id === 0 ) {
      $no_image = [
        'url' => $this->obj->plugin_url . $this->obj->no_image,
        'width' => 700,
        'height' => 700,
      ];
      return [
        'original' => $no_image,
        'sizes' => [$no_image],
      ];

    }

    $url = wp_get_attachment_url($id);
    $meta = wp_get_attachment_metadata($id);

    if ( !$url || !$meta ) {
      return FALSE;
    }

    $basename = basename($url);
    $original = [
      'url' => str_replace($basename, urlencode($basename), $url),
      'width' => !empty($meta['width']) ? $meta['width'] : 0,
      'height' => !empty($meta['height']) ? $meta['height'] : 0,
    ];

    $sizes = [];
    $seen  = [];

    // Get actual generated sizes for this image
    $meta_sizes = !empty($meta['sizes']) ? $meta['sizes'] : [];

    // Loop only through sizes that actually exist
    foreach ($meta_sizes as $size_name => $data) {
        if (empty($data['file']) || empty($data['width']) || empty($data['height'])) {
            continue;
        }

        if ($this->is_cropped_generated_size($data, $original)) {
          continue;
        }

        if ($data['width'] > $this->default_max_dimension
         || $data['height'] > $this->default_max_dimension) {
            continue;
        }

        $data_url = str_replace($basename, urlencode($data['file']), $url);

        // Avoid duplicates
        if (in_array($data_url, $seen, true)) {
            continue;
        }

        $seen[] = $data_url;

        $sizes[] = [
            'url'    => $data_url,
            'width'  => $data['width'],
            'height' => $data['height'],
        ];
    }

    if ( ($original['width'] <= $this->default_max_dimension
      && $original['height'] <= $this->default_max_dimension
      && !in_array($original['url'], $seen, true) ) || empty($sizes) ) {
        // Include original image if it doesn't exceed the default max dimensions and is not already included as a generated size, or if no other sizes are available.
      $sizes[] = $original;
    }

    usort($sizes, function($a, $b) {
      return (int) $a['width'] <=> (int) $b['width'];
    });

    return [
      'original' => $original,
      'sizes' => $sizes,
    ];
  }

  private function is_cropped_generated_size($size, $original) {
    $size_width = !empty($size['width']) ? (int) $size['width'] : 0;
    $size_height = !empty($size['height']) ? (int) $size['height'] : 0;
    $original_width = !empty($original['width']) ? (int) $original['width'] : 0;
    $original_height = !empty($original['height']) ? (int) $original['height'] : 0;

    if ($size_width <= 0 || $size_height <= 0 || $original_width <= 0 || $original_height <= 0) {
      return false;
    }

    $size_ratio = $size_width / $size_height;
    $original_ratio = $original_width / $original_height;

    // Allow a tiny difference to account for WordPress rounding during resize.
    return abs($size_ratio - $original_ratio) > 0.01;
  }

  /**
   * Return the given item data.
   *
   * @param $id
   *
   * @return array|array[]|false
   */
  private function get_item_data($id) {
    if ( strpos($id, "dynamic") !== FALSE ) {
      if ( !array_key_exists($id, REACG_ALLOWED_POST_TYPES) ) {
        // If is post (is not image or video), but the post type is disabled (e.g. deactivated WooCommerce plugin after adding products).
        return "";
      }
      $data = [
        "type" => $id,
        "title" => REACG_ALLOWED_POST_TYPES[$id]['title'],
        'thumbnail' => ['url' => ''],
      ];

      return $data;
    }

    if ( preg_match('/^embed(\d+)$/', (string) $id, $matches) ) {
      $embed_id = (int) $matches[1];
      if ( get_post_type($embed_id) !== REACG_Embed::POST_TYPE || 'publish' !== get_post_status($embed_id) ) {
        return FALSE;
      }

      $thumbnail_id = get_post_thumbnail_id($embed_id);
      $data = $this->get_image_urls($thumbnail_id);
      if ( !$data ) {
        $data = $this->get_image_urls(0);
      }

      $embed_url = esc_url_raw((string) get_post_meta($embed_id, '_reacg_embed_url', TRUE));
      $width     = (int) get_post_meta($embed_id, '_reacg_embed_width', TRUE);
      $height    = (int) get_post_meta($embed_id, '_reacg_embed_height', TRUE);

      $data['original']['url']    = $embed_url;
      $data['original']['width']  = $width > 0 ? $width : 1280;
      $data['original']['height'] = $height > 0 ? $height : 720;
      $data['type']               = 'embed';
      $data['title']              = html_entity_decode(get_the_title($embed_id));
      $embed_alt = (string) get_post_meta($embed_id, '_wp_attachment_image_alt', TRUE);
      $data['alt']                = $embed_alt !== '' ? html_entity_decode($embed_alt) : ($thumbnail_id ? html_entity_decode($this->get_the_alt($thumbnail_id)) : '');
      $embed_crop = (string) get_post_meta($embed_id, 'crop_position', TRUE);
      $data['crop_position']      = $embed_crop !== '' ? $embed_crop : ($thumbnail_id ? $this->get_crop_position($thumbnail_id) : 'center center');
      $embed_hover_id = (int) get_post_meta($embed_id, 'hover_image_id', TRUE);
      $data['hover_image']        = $embed_hover_id > 0 ? $this->get_hover_image_data($embed_id) : ($thumbnail_id ? $this->get_hover_image_data($thumbnail_id) : NULL);
      $data['categories']         = $this->get_item_categories($embed_id, 'embed');
      $data['category']           = !empty($data['categories']) ? implode(', ', array_column($data['categories'], 'name')) : '';

      return $data;
    }

    if ( preg_match('/^(' . implode('|', array_keys(REACG_ALLOWED_POST_TYPES)) . ')(\d+)$/', $id, $matches) ) {
      $id = $matches[2];
      if ( 'publish' !== get_post_status( $id ) ) {
        return FALSE;
      }
      $post_thumbnail_id = get_post_thumbnail_id($id);
      $data = $this->get_image_urls($post_thumbnail_id);
      $data['type'] = $matches[1];
      $data['title'] = html_entity_decode(get_the_title($id));
      // Get the post featured image alt as image alt.
      $data['alt'] = html_entity_decode($this->get_the_alt($post_thumbnail_id));
      $data['crop_position'] = $this->get_crop_position($post_thumbnail_id);
      $data['hover_image'] = $this->get_hover_image_data($post_thumbnail_id);
      if ( empty($data['hover_image']) && $matches[1] === 'product' ) {
        $product_gallery = get_post_meta($id, '_product_image_gallery', TRUE);
        if ( !empty($product_gallery) ) {
          $gallery_ids = array_filter(array_map('intval', explode(',', $product_gallery)));
          if ( !empty($gallery_ids[0]) && wp_attachment_is_image($gallery_ids[0]) ) {
            $data['hover_image'] = $this->get_image_urls($gallery_ids[0]);
          }
        }
      }
      $data['categories'] = $this->get_item_categories($id, $matches[1]);
      $data['category'] = !empty($data['categories']) ? implode(', ', array_column($data['categories'], 'name')) : '';

      return $data;
    }
    elseif ( !is_int($id) ) {
      // If is post (is not image or video), but the post type is disabled (e.g. deactivated WooCommerce plugin after adding products).
      return "";
    }

    $meta = wp_get_attachment_metadata($id);

    if ( isset($meta['mime_type']) && strpos($meta['mime_type'], "video") !== -1 ) {
      $url = wp_get_attachment_url($id);

      // If the attachment doesn't exist.
      if ( !$url ) {
        return FALSE;
      }

      // Get Video URL as an original URL and selected image URL as a thumbnail URL.
      $thumbnail_id = isset($meta['thumbnail_id']) ? $meta['thumbnail_id'] : 0;
      $data = $this->get_image_urls($thumbnail_id);
      if ( !$data ) {
        // If the attachment which is selected as a thumbnail doesn't exist, get no image as a thumbnail.
        $data = $this->get_image_urls(0);
      }

      $basename = basename($url);
      $data['original']['url'] = str_replace($basename, urlencode($basename), $url);
      $data['original']['width'] = !empty($meta['width']) ? $meta['width'] : 0;
      $data['original']['height'] = !empty($meta['height']) ? $meta['height'] : 0;

      $data['type'] = "video";
      $data['title'] = html_entity_decode(get_the_title($id));
      // Get the video cover image alt as video alt if video has no alt of its own.
      $video_alt = $this->get_the_alt($id);
      if ( '' === $video_alt && !empty($thumbnail_id) ) {
        $video_alt = $this->get_the_alt($thumbnail_id);
      }
      $data['alt'] = html_entity_decode($video_alt);
      // The crop position belongs to the video, while its thumbnail remains
      // independently editable as a media image.
      $data['crop_position'] = $this->get_crop_position($id);
      $data['hover_image'] = $this->get_hover_image_data($id);
    }
    else {
      $data = $this->get_image_urls($id);

      // If attachment doesn't exist.
      if ( !$data ) {
        return FALSE;
      }

      $data['type'] = "image";
      $data['alt'] = html_entity_decode($this->get_the_alt($id));
      $data['title'] = html_entity_decode(get_the_title($id));
      $data['crop_position'] = $this->get_crop_position($id);
      $data['hover_image'] = $this->get_hover_image_data($id);
    }

    $data['categories'] = $this->get_item_categories($id, $data['type']);
    $data['category'] = !empty($data['categories']) ? implode(', ', array_column($data['categories'], 'name')) : '';

    return $data;
  }

  /**
   * Return valid crop positions as CSS object-position values.
   *
   * @return array
   */
  private function get_crop_position_options() {
    return REACGLibrary::get_crop_position_options();
  }

  /**
   * Validate a stored crop position, defaulting old images to the current behavior.
   *
   * @param mixed $position Crop position.
   * @return string
   */
  private function sanitize_crop_position($position) {
    return REACGLibrary::sanitize_crop_position($position);
  }

  /**
   * Get an attachment's crop position.
   *
   * @param int $attachment_id Attachment ID.
   * @return string
   */
  private function get_crop_position($attachment_id) {
    return $this->sanitize_crop_position(get_post_meta((int) $attachment_id, 'crop_position', TRUE));
  }

  /**
   * Get an attachment's hover image URLs if configured.
   *
   * @param int $attachment_id Attachment ID.
   * @return array|null
   */
  private function get_hover_image_data($attachment_id) {
    $hover_image_id = (int) get_post_meta((int) $attachment_id, 'hover_image_id', TRUE);
    if ( $hover_image_id > 0 && wp_attachment_is_image($hover_image_id) ) {
      $hover_urls = $this->get_image_urls($hover_image_id);
      if ( $hover_urls ) {
        $hover_urls['id'] = $hover_image_id;
        return $hover_urls;
      }
    }

    return NULL;
  }

  /**
   * Get image ALT text with WPML support.
   *
   * - Retrieves ALT text from the translated attachment when WPML is active.
   * - Falls back to the original attachment ALT if the translated one is empty.
   * - Safe to use even when WPML is not installed.
   *
   * @param int $id Original attachment ID.
   * @return string Image ALT text.
   */
  private function get_the_alt($id) {
    // Get translated attachment ID if WPML is active.
    // If WPML is not installed, this returns the original ID.
    $attachment_id  = apply_filters(
      'wpml_object_id', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- not defining a hook — calling a hook provided by WPML.
      $id,
      'attachment',
      TRUE
    );

    // Try to get ALT text from the translated attachment.
    $alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', TRUE );

    // Fallback: if translated ALT is empty, use the original attachment ALT.
    if ( empty( $alt ) && $attachment_id !== $id ) {
      $alt = get_post_meta( $id, '_wp_attachment_image_alt', TRUE );
    }

    return $alt;
  }

  /**
   * Resolve image-specific source metas (Image title, Image caption, Image alt text, Image description).
   *
   * @param array $item The item array.
   * @param WP_Post $post The post object.
   * @return array The item array with image metadata.
   */
  private function add_image_source_metas($item, $post) {
    if ( !empty($post) && $post->post_type === 'attachment' ) {
      $item['image_title']       = isset($item['title']) ? $item['title'] : '';
      $item['image_caption']     = isset($item['caption']) ? $item['caption'] : '';
      $item['image_alt']         = isset($item['alt']) ? $item['alt'] : '';
      $item['image_description'] = isset($item['description']) ? $item['description'] : '';
    } else {
      $post_thumbnail_id = !empty($post) ? get_post_thumbnail_id($post->ID) : 0;
      if ( !empty($post_thumbnail_id) ) {
        $item['image_title']       = html_entity_decode(get_the_title($post_thumbnail_id));
        $item['image_caption']     = html_entity_decode(wp_get_attachment_caption($post_thumbnail_id));
        $item['image_alt']         = html_entity_decode($this->get_the_alt($post_thumbnail_id));
        $thumbnail_post            = get_post($post_thumbnail_id);
        $thumbnail_description     = !empty($thumbnail_post) ? $thumbnail_post->post_content : '';
        $item['image_description'] = html_entity_decode(wp_kses_post(strip_shortcodes(wp_strip_all_tags($thumbnail_description))));
      } else {
        $item['image_title']       = '';
        $item['image_caption']     = '';
        $item['image_alt']         = '';
        $item['image_description'] = '';
      }
    }
    return $item;
  }

  /**
   * Metabox to show settings separately.
   *
   * @return void
   */
  public function meta_box_settings() {
    ?><div class="reacg-wrapper" id="reacg_settings"></div>
    <?php
  }
  /**
   * Metabox to add and show added images.
   *
   * @param $post
   *
   * @return void
   */
  public function meta_box_images($post) {
    // Verify if the request is an AJAX call and ensure its validity.
    $valid_ajax_call = REACGLibrary::verify_nonce()
      && isset($_GET['id'])
      && isset($_GET['action'])
      && sanitize_text_field(wp_unslash($_GET['action'])) === 'reacg_get_images';

    // Get the ID depending on whether it is called from builder or the gallery edit page.
    $post_id = isset($_GET['id']) ? (int) $_GET['id'] : (!empty($post->ID) ? (int) $post->ID : 0);
    $images_ids = get_post_meta( $post_id, 'images_ids', true );
    $additional_data = get_post_meta( $post_id, 'additional_data', true );

    // Calculate edits count.
    $edit_count = get_post_meta($post_id, 'edit_count', true);
    $edit_count = $edit_count ? (int) $edit_count + 1 : 1;
    update_post_meta($post_id, 'edit_count', $edit_count);

    if ( $valid_ajax_call ) {
      ob_start();
    }
    ?><div class="reacg-media-toolbar">
      <div class="reacg-media-toolbar__left">
        <label class="reacg-select-all-label" title="<?php esc_attr_e('Select all', 'regallery'); ?>">
          <input type="checkbox" class="reacg-select-all-checkbox" />
          <span class="reacg-select-all-text"><?php esc_html_e('Select all', 'regallery'); ?></span>
        </label>
        <span class="reacg-selected-count" style="display:none;"></span>
      </div>
      <div class="reacg-media-toolbar__right">
        <button type="button" class="button reacg-bulk-edit-btn" disabled="disabled">
          <span class="dashicons dashicons-edit"></span>
          <span><?php esc_html_e('Bulk Edit', 'regallery'); ?></span>
        </button>
      </div>
    </div>
    <div class="reacg_items"
         data-post-id="<?php echo esc_attr($post_id); ?>"
         data-edit-count="<?php echo esc_attr($edit_count); ?>"
         data-ajax-url="<?php echo esc_url(wp_nonce_url(admin_url('admin-ajax.php'), REACG_NONCE, REACG_NONCE)); ?>">
      <div class="reacg_item reacg_item_new">
        <div class="reacg_item_image"></div>
      </div><?php
      if ( !empty($images_ids) ) {
        $images_ids_arr = json_decode($images_ids, true);
        foreach ($images_ids_arr as $image_id) {
          $item = $this->get_item_data($image_id);

          // The attachment doesn't exist or the post type is disabled.
          if ( !$item ) {
            continue;
          }

          $embed_url = !empty($item['original']['url']) ? $item['original']['url'] : '';
          $data = [
            "id" => $image_id,
            "type" => $item['type'],
            "provider" => $item['type'] === 'embed' ? (strpos($embed_url, 'vimeo.com') !== FALSE ? 'vimeo' : 'youtube') : '',
            "title" => $item['title'],
            "url" => $this->get_smallest_image_url($item),
          ];
          $this->image_item($data);
        }
      }
      $this->image_item();
      ?><input class="images_ids" id="images_ids" name="images_ids" type="hidden" value="<?php echo esc_attr($images_ids); ?>" />
      <input class="additional_data" id="additional_data" name="additional_data" type="hidden" value="<?php echo esc_attr($additional_data); ?>" />
    </div><?php

    if ( $valid_ajax_call ) {
      echo json_encode(ob_get_clean());
      wp_die();
    }
  }

  private function image_item($data = FALSE) {
    $template = FALSE;
    if ( $data === FALSE ) {
      $data = [
        "id" => 0,
        "title" => '',
        "type" => 'image',
        "url" => '',
      ];
      $template = TRUE;
    }

    $edit_btn = ""; // Available for images and dynamic posts.
    $thumbnail_edit_btn = "reacg-hidden"; // Available for videos.
    $cover_icon = "reacg-hidden"; // Available for all types except for images.
    $select_class = ""; // Available for images and videos.

    if ( $data['type'] === "video" ) {
      $thumbnail_edit_btn = "";
      $cover_icon = "dashicons dashicons-controls-play";
    }
    elseif ( $data['type'] === "embed" ) {
      $thumbnail_edit_btn = "";
      $provider = !empty($data['provider']) ? sanitize_html_class($data['provider']) : 'youtube';
      $cover_icon = "reacg-cover--embed reacg-cover--" . $provider;
    }
    elseif ( array_key_exists($data['type'], REACG_ALLOWED_POST_TYPES) ) {
      $cover_icon = "dashicons " . REACG_ALLOWED_POST_TYPES[$data['type']]['class'];
      $select_class = "reacg-hidden";
      if ( strpos($data['type'], 'dynamic') === FALSE ) {
        $edit_btn = "reacg-hidden";
      }
    }

    ?><div data-id="<?php echo esc_attr($data['id']); ?>"
           data-type="<?php echo esc_attr($data['type']); ?>"
           class="reacg_item <?php echo esc_attr($template ? "reacg-template reacg-hidden" : "reacg-sortable"); ?>">
    <div class="reacg-item-select <?php echo esc_attr($select_class); ?>">
      <input type="checkbox" class="reacg-item-checkbox" />
    </div>
    <div class="reacg_item_image"
         title="<?php echo esc_attr($data['title']); ?>">
      <?php if ( !empty($data['url']) ) : ?>
        <img src="<?php echo esc_url($data['url']); ?>" alt="" />
      <?php endif; ?>
      <div class="reacg-cover <?php echo esc_attr($cover_icon); ?>">
      </div>
      <div class="reacg-overlay">
        <div class="reacg-hover-buttons">
          <span class="reacg-edit-thumbnail dashicons dashicons-cover-image <?php echo esc_attr($thumbnail_edit_btn); ?>" title="<?php esc_html_e('Edit video cover', 'regallery'); ?>"></span>
          <span class="reacg-edit dashicons dashicons-edit <?php echo esc_attr($edit_btn); ?>" title="<?php esc_html_e('Edit', 'regallery'); ?>"></span>
          <span class="reacg-delete dashicons dashicons-trash" title="<?php esc_html_e('Remove', 'regallery'); ?>"></span>
        </div>
      </div>
    </div>
    </div><?php
  }

  /**
   * Remove all unnecessary metaboxes from the post type.
   *
   * @return void
   */
  public function remove_all_the_metaboxes() {
    global $wp_meta_boxes;

    // These are the metabox IDs you want to pass over. They don't have to match exactly. preg_match will be run on them.
    $pass_over = [ 'submitdiv', 'wpseo_meta' ];

    // All the metabox contexts you want to check.
    $contexts = [ 'normal', 'advanced', 'side' ];

    // All the priorities you want to check.
    $priorities = [ 'high', 'core', 'default', 'low' ];

    // Loop through and target each context.
    foreach ( $contexts as $context ) {
      // Now loop through each priority and start the purging process.
      foreach ( $priorities as $priority ) {
        if ( isset( $wp_meta_boxes[ REACG_CUSTOM_POST_TYPE ][ $context ][ $priority ] ) ) {
          foreach ( (array) $wp_meta_boxes[ REACG_CUSTOM_POST_TYPE ][ $context ][ $priority ] as $id => $metabox_data ) {
            // If the metabox ID to pass over matches the ID given, remove it from the array and continue.
            if ( in_array( $id, $pass_over, true ) ) {
              unset( $pass_over[ $id ] );
              continue;
            }

            // Otherwise, loop through the pass_over IDs and if we have a match, continue.
            foreach ( $pass_over as $to_pass ) {
              if ( preg_match( '#^' . $id . '#i', $to_pass ) ) {
                continue;
              }
            }

            // If we reach this point, remove the metabox completely.
            unset( $wp_meta_boxes[ REACG_CUSTOM_POST_TYPE ][ $context ][ $priority ][ $id ] );
          }
        }
      }
    }
  }

  public function get_custom_templates( WP_REST_Request $request ) {
    if ( !is_null($request) ) {
      $posts = get_posts(array(
                           'posts_per_page' => -1,
                           'post_type' => REACG_CUSTOM_POST_TYPE,
                           'post_status' => [ 'publish', 'private', 'draft', 'pending' ],
                         ));
      $data = [];
      foreach ( $posts as $post ) {
        if ( post_password_required( $post ) && !current_user_can( 'edit_post', $post->ID ) ) {
          continue;
        }
        if ( $post->post_status !== 'publish' && !current_user_can( 'read_post', $post->ID ) && !current_user_can( 'edit_post', $post->ID ) ) {
          continue;
        }
        $data[] = [
          'id' => $post->ID,
          'title' => $post->post_title ? $post->post_title : __('(no title)', 'regallery'),
          'thumbnail' => $this->get_preview_url($post->ID),
          'type' => $this->get_gallery_type($post->ID),
        ];
      }
      if (!empty($data)) {
        $data[] = [
          'id'    => -1,
          'title' => __('All Images Template', 'regallery'),
          'thumbnail' => $this->obj->plugin_url . $this->obj->no_image,
          'type' => $this->get_gallery_type(-1),
        ];
      }

      return new WP_REST_Response( wp_send_json($data, 200), 200 );
    }

    return wp_send_json(new WP_Error( 'wrong_template', __( 'There is no such a template.', 'regallery' ), array( 'status' => 400 ) ), 400);
  }

  /**
   * @param $id
   *
   * @return mixed|string
   */
  private function get_gallery_type($id) {
    $options = new REACG_Options(TRUE);
    $gallery_options = $options->get_options($id);

    $type = '';
    if ( !empty($gallery_options['type']) ) {
      if ( $gallery_options['type'] === 'thumbnails' ) {
        $type = 'grid';
      }
      elseif ( $gallery_options['type'] === 'slideshow' ) {
        $type = 'slider';
      }
      else {
        $type = $gallery_options['type'];
      }
    }

    return $type;
  }

  /**
   * Show the opt-in popup to collect email.
   *
   * @return void
   */
  public function opt_in() {
    // Do not show the popup in the playground mode.
    if ( REACG_PLAYGROUND ) {
      return;
    }
    $screen = get_current_screen();
    // Show the popup only on the Re Gallery edit and list screens.
    if ( $screen->id !== 'edit-reacg' && $screen->id !== 'reacg' ) {
      return;
    }
    // If the popup was already shown, do not show it again.
    if ( get_option('reacg_optin_shown', false) ) {
      return;
    }
    $current_user = wp_get_current_user();
    $email = $current_user->exists() ? $current_user->user_email : "";
    ?>
    <div id="reacg-optin-popup-overlay" class="reacg-form-popup-overlay reacg-optin-popup-overlay" style="display: none;">
      <div class="reacg-popup">
        <span class="reacg-popup-close dashicons dashicons-no"></span>
        <div class="reacg-popup-body">
          <div class="reacg-logo"></div>
          <div class="reacg-popup-title">
            <?php esc_html_e("Important updates & improvements", 'regallery'); ?>
          </div>
          <div class="reacg-popup-description">
            <?php esc_html_e("Opt in to receive email notifications about security and feature updates, helpful tips, and occasional offers. Sharing basic WordPress environment info helps us improve compatibility and deliver a better gallery experience.", 'regallery'); ?>
          </div>
        </div>
        <div class="reacg-popup-footer">
          <div class="reacg-email-wrapper">
            <input type="email" name="reacg-email" placeholder="<?php esc_html_e("Please enter your email", 'regallery'); ?>" value="<?php echo esc_attr(sanitize_email($email)); ?>" />
          </div>
          <div class="reacg-buttons-wrapper">
            <a class="button button-primary reacg-submit">
              <?php esc_html_e("Allow & Continue", 'regallery'); ?>
            </a>
            <span class="spinner"></span>
            <a class="button reacg-skip">
              <?php esc_html_e("Skip", 'regallery'); ?>
            </a>
          </div>
        </div>
      </div>
    </div>
    <?php
    // Mark that the popup was shown to avoid showing it again.
    update_option('reacg_optin_shown', true);
  }

  public function widget_main_features() {
    $features = [
      [
        'title' => esc_html__('Responsive & Mobile-Optimized Galleries', 'regallery'),
      ],
      [
        'title' => esc_html__('Multiple Gallery Layouts', 'regallery'),
      ],
      [
        'title' => esc_html__('Live Preview Builder', 'regallery'),
      ],
      [
        'title' => esc_html__('Lightbox Viewing Experience', 'regallery'),
      ],
      [
        'title' => esc_html__('SEO-Friendly & Performance-Focused', 'regallery'),
      ],
      [
        'title' => esc_html__('Drag-and-Drop Simplicity', 'regallery'),
      ],
    ];
    wp_localize_script($this->obj->prefix . '_widget_box', 'reacg_widget_box', [
      'ajax_url' => wp_nonce_url(admin_url('admin-ajax.php'), REACG_NONCE, REACG_NONCE),
    ]);
    wp_enqueue_script($this->obj->prefix . '_widget_box');
    wp_enqueue_style($this->obj->prefix . '_widget_box');
    ?>
    <div class="reacg-widget-main-features reacg-box">
      <div class="reacg-box__logo">
        <img src="<?php echo esc_url(REACG_PLUGIN_URL . "/assets/images/icon.svg"); ?>" />
      </div>
      <div class="reacg-box__heading">
        <?php esc_html_e('Main Features & Solutions', 'regallery'); ?>
      </div>
      <div class="reacg-box__details">
        <?php
        foreach ( $features as $feature ) {
        ?>
        <a <?php if (!empty($feature["url"])) { ?>href="<?php echo esc_url($feature["url"]); ?>"<?php } ?> target="_blank" class="reacg-box__item">
          <span class="dashicons dashicons-yes"></span>
          <span><?php echo esc_html($feature["title"]); ?></span>
        </a>
          <?php
        }
        ?>
      </div>
      <div class="reacg-box__button-wrapper">
        <span class="spinner"></span>
        <a id="reacg-box__create-demo" class="button button-primary button-large reacg-box__button">
          <?php esc_html_e('Create demo gallery', 'regallery'); ?>
        </a>
      </div>
    </div>
    <?php
  }

  public function widget_why_upgrade($utm_medium) {
    $features = [
      [
        'title' => esc_html__('Pre-Built Templates & Template Library', 'regallery'),
      ],
      [
        'title' => esc_html__('AI Automation for Text & Metadata', 'regallery'),
      ],
      [
        'title' => esc_html__('Advanced Lightbox Options', 'regallery'),
      ],
      [
        'title' => esc_html__('eCommerce & Mixed Galleries', 'regallery'),
      ],
      [
        'title' => esc_html__('Branding, Watermarks & White Labeling', 'regallery'),
      ],
      [
        'title' => esc_html__('Advanced Customization & Premium Support', 'regallery'),
      ],
    ];
    wp_enqueue_style($this->obj->prefix . '_widget_box');
    ?>
    <div class="reacg-widget-why-upgrade reacg-box">
      <div class="reacg-box__logo reacg__pro-logo">
        <?php echo wp_kses( REACGLibrary::$pro_icon, REACGLibrary::allowed_svg() ); ?>
      </div>
      <div class="reacg-box__heading">
        <?php
        /* translators: %s: the plugin name */
        echo sprintf(esc_html__('Why upgrade to %s Pro?', 'regallery'), esc_html(REACG_NICENAME));
        ?>
      </div>
      <div class="reacg-box__details">
        <?php
        foreach ( $features as $feature ) {
        ?>
        <a <?php if (!empty($feature["url"])) { ?>href="<?php echo esc_url($feature["url"]); ?>"<?php } ?> target="_blank" class="reacg-box__item">
          <span class="dashicons dashicons-yes"></span>
          <span><?php echo esc_html($feature["title"]); ?></span>
        </a>
          <?php
        }
        ?>
      </div>
      <div class="reacg-box__button-wrapper">
        <a href="<?php echo esc_url(add_query_arg(['utm_medium' => $utm_medium, 'utm_campaign' => 'upgrade'], REACG_PRICING_URL_UTM)); ?>" target="_blank" class="button button-primary button-large reacg-box__button reacg-box__upgrade-button">
          <?php esc_html_e('Upgrade', 'regallery'); ?>
        </a>
      </div>
    </div>
    <?php
  }
}
