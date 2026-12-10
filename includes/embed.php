<?php
defined('ABSPATH') || die('Access Denied');

class REACG_Embed {
  const POST_TYPE = 'reacg_embed';
  private $obj;

  public function __construct($that) {
    $this->obj = $that;
    $this->register_post_type();

    add_action('wp_ajax_reacg_fetch_embed', [ $this, 'ajax_fetch_embed' ]);
    add_action('wp_ajax_reacg_get_embed_item', [ $this, 'ajax_get_embed_item' ]);
    add_action('wp_ajax_reacg_update_embed_item', [ $this, 'ajax_update_embed_item' ]);
  }

  /**
   * Register private custom post type for YouTube/Vimeo video embeds.
   *
   * @return void
   */
  private function register_post_type() {
    register_post_type(self::POST_TYPE, [
      'label'               => __('Embedded Videos', 'regallery'),
      'public'              => false,
      'exclude_from_search' => true,
      'publicly_queryable'  => false,
      'show_ui'             => false,
      'show_in_menu'        => false,
      'show_in_nav_menus'   => false,
      'show_in_rest'        => false,
      'supports'            => [ 'title', 'editor', 'excerpt', 'thumbnail' ],
      'taxonomies'          => defined('REACG_CATEGORY_TAXONOMY') ? [ REACG_CATEGORY_TAXONOMY ] : [],
    ]);
  }

  /**
   * Parse a YouTube or Vimeo URL into normalized provider, video_id, source_url, and embed_url.
   *
   * @param string $raw_url Raw URL submitted by the user.
   *
   * @return array|WP_Error
   */
  public static function parse_video_url($raw_url) {
    $url = esc_url_raw(trim((string) $raw_url));
    if ( empty($url) ) {
      return new WP_Error('invalid_url', __('Please enter a valid YouTube or Vimeo URL.', 'regallery'));
    }

    $parsed = wp_parse_url($url);
    $scheme = isset($parsed['scheme']) ? strtolower($parsed['scheme']) : '';
    $host   = isset($parsed['host']) ? strtolower($parsed['host']) : '';
    if ( !in_array($scheme, [ 'http', 'https' ], true) || empty($host) ) {
      return new WP_Error('invalid_url', __('Please enter a valid HTTP or HTTPS URL.', 'regallery'));
    }

    $host = preg_replace('/^www\./', '', $host);
    $path = isset($parsed['path']) ? trim($parsed['path'], '/') : '';
    $query = [];
    if ( !empty($parsed['query']) ) {
      parse_str($parsed['query'], $query);
    }

    // YouTube formats: youtube.com/watch?v=ID, youtu.be/ID, youtube.com/shorts/ID, youtube.com/embed/ID, youtube.com/live/ID
    if ( in_array($host, [ 'youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'youtu.be' ], true) ) {
      $video_id = '';
      if ( $host === 'youtu.be' ) {
        $segments = explode('/', $path);
        $video_id = !empty($segments[0]) ? $segments[0] : '';
      } elseif ( !empty($query['v']) ) {
        $video_id = (string) $query['v'];
      } elseif ( preg_match('#^(?:embed|shorts|live|v)/([A-Za-z0-9_-]{6,20})#', $path, $matches) ) {
        $video_id = $matches[1];
      }

      $video_id = preg_replace('/[^A-Za-z0-9_-]/', '', $video_id);
      if ( empty($video_id) ) {
        return new WP_Error('invalid_youtube_url', __('Could not extract a YouTube video ID from this URL.', 'regallery'));
      }

      return [
        'provider'   => 'youtube',
        'video_id'   => $video_id,
        'source_url' => 'https://www.youtube.com/watch?v=' . $video_id,
        'embed_url'  => 'https://www.youtube.com/embed/' . $video_id,
      ];
    }

    // Vimeo formats: vimeo.com/ID, vimeo.com/channels/.../ID, player.vimeo.com/video/ID
    if ( in_array($host, [ 'vimeo.com', 'player.vimeo.com' ], true) ) {
      $video_id = '';
      if ( preg_match('#(?:^|/)(\d{5,15})(?:$|/)#', $path, $matches) ) {
        $video_id = $matches[1];
      }

      if ( empty($video_id) ) {
        return new WP_Error('invalid_vimeo_url', __('Could not extract a Vimeo video ID from this URL.', 'regallery'));
      }

      return [
        'provider'   => 'vimeo',
        'video_id'   => $video_id,
        'source_url' => 'https://vimeo.com/' . $video_id,
        'embed_url'  => 'https://player.vimeo.com/video/' . $video_id,
      ];
    }

    return new WP_Error('unsupported_provider', __('Only YouTube and Vimeo URLs are supported.', 'regallery'));
  }

  /**
   * Fetch oEmbed metadata for a YouTube or Vimeo video.
   *
   * @param array $parsed Parsed video descriptor.
   *
   * @return array
   */
  private static function fetch_oembed_metadata($parsed) {
    $meta = [
      'title'         => '',
      'description'   => '',
      'author'        => '',
      'thumbnail_url' => '',
      'width'         => 1280,
      'height'        => 720,
    ];

    if ( !function_exists('_wp_oembed_get_object') ) {
      require_once ABSPATH . WPINC . '/class-wp-oembed.php';
    }

    $oembed = _wp_oembed_get_object();
    $data = $oembed->get_data($parsed['source_url'], [
      'discover' => false,
      'width'    => 1280,
      'height'   => 720,
    ]);

    if ( is_object($data) ) {
      if ( !empty($data->title) ) {
        $meta['title'] = sanitize_text_field($data->title);
      }
      if ( !empty($data->description) ) {
        $meta['description'] = sanitize_textarea_field($data->description);
      }
      if ( !empty($data->author_name) ) {
        $meta['author'] = sanitize_text_field($data->author_name);
      }
      if ( !empty($data->thumbnail_url) ) {
        $meta['thumbnail_url'] = esc_url_raw($data->thumbnail_url);
      }
      if ( !empty($data->width) && (int) $data->width > 0 ) {
        $meta['width'] = (int) $data->width;
      }
      if ( !empty($data->height) && (int) $data->height > 0 ) {
        $meta['height'] = (int) $data->height;
      }
    }

    // Fallback for YouTube thumbnail & title if oEmbed was blocked or rate-limited.
    if ( $parsed['provider'] === 'youtube' && empty($meta['thumbnail_url']) ) {
      $meta['thumbnail_url'] = 'https://i.ytimg.com/vi/' . $parsed['video_id'] . '/hqdefault.jpg';
    }

    if ( empty($meta['title']) ) {
      $meta['title'] = ucfirst($parsed['provider']) . ' Video (' . $parsed['video_id'] . ')';
    }

    return $meta;
  }

  /**
   * Import a remote thumbnail URL into the WordPress Media Library.
   *
   * @param string $thumbnail_url Remote thumbnail URL.
   * @param string $title         Title for the attachment.
   * @param string $fallback_name Filename base if URL path has no extension.
   *
   * @return int Attachment ID or 0 on failure.
   */
  private static function import_thumbnail($thumbnail_url, $title, $fallback_name) {
    if ( empty($thumbnail_url) ) {
      return 0;
    }

    $imported = REACGLibrary::import_media_item([
      'url'   => $thumbnail_url,
      'type'  => 'image',
      'title' => $title,
    ]);

    if ( !is_wp_error($imported) && (int) $imported > 0 ) {
      return (int) $imported;
    }

    // Fallback for extensionless thumbnail URLs (common on Vimeo CDN).
    $response = wp_remote_get($thumbnail_url, [ 'timeout' => 20 ]);
    if ( is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200 ) {
      return 0;
    }

    $body = wp_remote_retrieve_body($response);
    if ( $body === '' ) {
      return 0;
    }

    $content_type = wp_remote_retrieve_header($response, 'content-type');
    $ext = 'jpg';
    if ( is_string($content_type) ) {
      if ( strpos($content_type, 'png') !== false ) {
        $ext = 'png';
      } elseif ( strpos($content_type, 'webp') !== false ) {
        $ext = 'webp';
      }
    }

    $filename = sanitize_file_name($fallback_name . '.' . $ext);
    $upload = wp_upload_bits($filename, null, $body);
    if ( !empty($upload['error']) || empty($upload['file']) ) {
      return 0;
    }

    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';

    $filetype = wp_check_filetype($upload['file'], null);
    $attachment_id = wp_insert_attachment([
      'post_mime_type' => !empty($filetype['type']) ? $filetype['type'] : 'image/jpeg',
      'post_title'     => sanitize_text_field($title),
      'post_content'   => '',
      'post_status'    => 'inherit',
    ], $upload['file']);

    if ( is_wp_error($attachment_id) || !$attachment_id ) {
      return 0;
    }

    $attach_data = wp_generate_attachment_metadata($attachment_id, $upload['file']);
    wp_update_attachment_metadata($attachment_id, $attach_data);

    return (int) $attachment_id;
  }

  /**
   * Find an existing embed post for the same provider and video ID.
   *
   * @param string $provider Provider slug.
   * @param string $video_id Video ID.
   *
   * @return int Post ID or 0.
   */
  private static function find_existing_embed($provider, $video_id) {
    $existing = get_posts([
      'post_type'      => self::POST_TYPE,
      'post_status'    => 'publish',
      'posts_per_page' => 1,
      'fields'         => 'ids',
      'meta_query'     => [
        [
          'key'   => '_reacg_embed_provider',
          'value' => $provider,
        ],
        [
          'key'   => '_reacg_embed_video_id',
          'value' => $video_id,
        ],
      ],
    ]);

    return !empty($existing[0]) ? (int) $existing[0] : 0;
  }

  /**
   * Build the JSON payload for an embed post.
   *
   * @param int $post_id Embed post ID.
   *
   * @return array
   */
  private function format_embed_response($post_id) {
    $post = get_post($post_id);
    $thumb_id = get_post_thumbnail_id($post_id);
    $thumb_url = $thumb_id ? wp_get_attachment_image_url($thumb_id, 'medium') : '';
    if ( empty($thumb_url) ) {
      $thumb_url = $this->obj->plugin_url . $this->obj->no_image;
    }

    $crop_position = (string) get_post_meta($post_id, 'crop_position', true);
    if ( empty($crop_position) && $thumb_id ) {
      $crop_position = (string) get_post_meta($thumb_id, 'crop_position', true);
    }
    if ( empty($crop_position) ) {
      $crop_position = 'center center';
    }

    $hover_image_id = (int) get_post_meta($post_id, 'hover_image_id', true);
    if ( $hover_image_id <= 0 && $thumb_id ) {
      $hover_image_id = (int) get_post_meta($thumb_id, 'hover_image_id', true);
    }
    $hover_image_url = $hover_image_id > 0 ? wp_get_attachment_image_url($hover_image_id, 'thumbnail') : '';

    $alt = (string) get_post_meta($post_id, '_wp_attachment_image_alt', true);
    if ( $alt === '' && $thumb_id ) {
      $alt = (string) get_post_meta($thumb_id, '_wp_attachment_image_alt', true);
    }

    $categories = [];
    if ( defined('REACG_CATEGORY_TAXONOMY') ) {
      $terms = wp_get_object_terms($post_id, REACG_CATEGORY_TAXONOMY, [ 'fields' => 'all' ]);
      if ( !is_wp_error($terms) && !empty($terms) ) {
        foreach ( $terms as $term ) {
          $categories[] = [
            'id'   => (int) $term->term_id,
            'name' => html_entity_decode($term->name, ENT_QUOTES, 'UTF-8'),
          ];
        }
      }
    }

    $video_cover_format = '';
    $video_cover_mime   = '';
    if ( $thumb_id ) {
      $cover_file = get_attached_file($thumb_id);
      $ext = $cover_file ? strtolower((string) pathinfo($cover_file, PATHINFO_EXTENSION)) : '';
      if ( $ext === 'jpeg' ) {
        $ext = 'jpg';
      }
      $video_cover_format = $ext;
      $video_cover_mime   = (string) get_post_mime_type($thumb_id);
    }

    $hover_image_format = '';
    if ( $hover_image_id > 0 ) {
      $hover_file = get_attached_file($hover_image_id);
      $hover_ext = $hover_file ? strtolower((string) pathinfo($hover_file, PATHINFO_EXTENSION)) : '';
      if ( $hover_ext === 'jpeg' ) {
        $hover_ext = 'jpg';
      }
      $hover_image_format = $hover_ext;
    }

    return [
      'id'                 => 'embed' . $post_id,
      'post_id'            => $post_id,
      'type'               => 'embed',
      'title'              => html_entity_decode($post ? $post->post_title : ''),
      'caption'            => html_entity_decode($post ? $post->post_excerpt : ''),
      'alt'                => html_entity_decode($alt),
      'description'        => html_entity_decode($post ? $post->post_content : ''),
      'action_url'         => esc_url_raw((string) get_post_meta($post_id, 'action_url', true)),
      'author'             => html_entity_decode((string) get_post_meta($post_id, '_reacg_embed_author', true)),
      'provider'           => (string) get_post_meta($post_id, '_reacg_embed_provider', true),
      'video_id'           => (string) get_post_meta($post_id, '_reacg_embed_video_id', true),
      'source_url'         => esc_url_raw((string) get_post_meta($post_id, '_reacg_source_url', true)),
      'embed_url'          => esc_url_raw((string) get_post_meta($post_id, '_reacg_embed_url', true)),
      'width'              => (int) get_post_meta($post_id, '_reacg_embed_width', true) ?: 1280,
      'height'             => (int) get_post_meta($post_id, '_reacg_embed_height', true) ?: 720,
      'crop_position'      => $crop_position,
      'hover_image_id'     => $hover_image_id,
      'hover_image_url'    => esc_url_raw((string) $hover_image_url),
      'hover_image_format' => $hover_image_format,
      'categories'         => $categories,
      'thumbnail_id'       => (int) $thumb_id,
      'thumbnail_url'      => esc_url_raw($thumb_url),
      'video_cover_url'    => esc_url_raw($thumb_url),
      'video_cover_format' => $video_cover_format,
      'video_cover_mime'   => $video_cover_mime,
    ];
  }

  /**
   * AJAX: Fetch metadata for a YouTube/Vimeo URL and create or reuse a reacg_embed post.
   *
   * @return void
   */
  /**
   * Import or reuse an embed item from a URL or template payload.
   *
   * @param array $item Item payload containing 'url' and optional metadata.
   *
   * @return int|WP_Error Embed post ID on success, WP_Error on failure.
   */
  public static function import_embed_item($item) {
    if ( !is_array($item) || empty($item['url']) ) {
      return new WP_Error('invalid_embed_item', __('Invalid embedded video URL.', 'regallery'));
    }

    $parsed = self::parse_video_url((string) $item['url']);
    if ( is_wp_error($parsed) ) {
      return $parsed;
    }

    $post_id = self::find_existing_embed($parsed['provider'], $parsed['video_id']);
    if ( $post_id <= 0 ) {
      $meta = self::fetch_oembed_metadata($parsed);
      $post_title = isset($item['title']) && $item['title'] !== ''
        ? sanitize_text_field((string) $item['title'])
        : $meta['title'];
      $post_content = isset($item['description']) && $item['description'] !== ''
        ? sanitize_textarea_field((string) $item['description'])
        : $meta['description'];
      $post_excerpt = isset($item['caption'])
        ? sanitize_textarea_field((string) $item['caption'])
        : '';

      $post_id = wp_insert_post([
        'post_type'    => self::POST_TYPE,
        'post_status'  => 'publish',
        'post_title'   => $post_title,
        'post_content' => $post_content,
        'post_excerpt' => $post_excerpt,
      ], true);

      if ( is_wp_error($post_id) || !$post_id ) {
        return is_wp_error($post_id)
          ? $post_id
          : new WP_Error('embed_save_failed', __('Failed to save embedded video.', 'regallery'));
      }

      $width = !empty($item['width']) ? intval($item['width']) : $meta['width'];
      $height = !empty($item['height']) ? intval($item['height']) : $meta['height'];
      $action_url = !empty($item['action_url'])
        ? esc_url_raw((string) $item['action_url'])
        : $parsed['source_url'];
      $alt_text = isset($item['alt']) && $item['alt'] !== ''
        ? sanitize_text_field((string) $item['alt'])
        : $post_title;
      $author = isset($item['author']) && $item['author'] !== ''
        ? sanitize_text_field((string) $item['author'])
        : $meta['author'];

      update_post_meta($post_id, '_reacg_embed_provider', $parsed['provider']);
      update_post_meta($post_id, '_reacg_embed_video_id', $parsed['video_id']);
      update_post_meta($post_id, '_reacg_source_url', $parsed['source_url']);
      update_post_meta($post_id, '_reacg_embed_url', $parsed['embed_url']);
      update_post_meta($post_id, '_reacg_embed_width', $width > 0 ? $width : 1280);
      update_post_meta($post_id, '_reacg_embed_height', $height > 0 ? $height : 720);
      update_post_meta($post_id, 'action_url', $action_url);
      update_post_meta($post_id, '_wp_attachment_image_alt', $alt_text);
      if ( !empty($author) ) {
        update_post_meta($post_id, '_reacg_embed_author', $author);
      }
      if ( !empty($item['exif']) ) {
        update_post_meta($post_id, 'exif', sanitize_textarea_field((string) $item['exif']));
      }
      if ( !empty($item['crop_position']) ) {
        update_post_meta($post_id, 'crop_position', REACGLibrary::sanitize_crop_position($item['crop_position']));
      }

      $thumb_id = 0;
      if ( !empty($item['thumbnail']) && is_array($item['thumbnail']) && !empty($item['thumbnail']['url']) ) {
        $imported_thumb = REACGLibrary::import_media_item(array_merge($item['thumbnail'], [ 'type' => 'image' ]));
        if ( !is_wp_error($imported_thumb) && intval($imported_thumb) > 0 ) {
          $thumb_id = (int) $imported_thumb;
        }
      }
      if ( $thumb_id <= 0 ) {
        $thumb_id = self::import_thumbnail(
          $meta['thumbnail_url'],
          $post_title,
          $parsed['provider'] . '-' . $parsed['video_id']
        );
      }
      if ( $thumb_id > 0 ) {
        set_post_thumbnail($post_id, $thumb_id);
        update_post_meta($thumb_id, '_wp_attachment_image_alt', $alt_text);
      }

      if ( !empty($item['hover_image']) && is_array($item['hover_image']) && !empty($item['hover_image']['url']) ) {
        $hover_id = REACGLibrary::import_media_item(array_merge($item['hover_image'], [ 'type' => 'image' ]));
        if ( !is_wp_error($hover_id) && intval($hover_id) > 0 ) {
          update_post_meta($post_id, 'hover_image_id', (int) $hover_id);
        }
      }
    } else {
      $existing_action = (string) get_post_meta($post_id, 'action_url', true);
      if ( $existing_action === '' ) {
        update_post_meta(
          $post_id,
          'action_url',
          !empty($item['action_url']) ? esc_url_raw((string) $item['action_url']) : $parsed['source_url']
        );
      }
      $existing_author = (string) get_post_meta($post_id, '_reacg_embed_author', true);
      if ( $existing_author === '' ) {
        $meta = self::fetch_oembed_metadata($parsed);
        $author = isset($item['author']) && $item['author'] !== ''
          ? sanitize_text_field((string) $item['author'])
          : $meta['author'];
        if ( !empty($author) ) {
          update_post_meta($post_id, '_reacg_embed_author', $author);
        }
        $existing_post = get_post($post_id);
        if ( $existing_post && $existing_post->post_content === '' && !empty($meta['description']) ) {
          wp_update_post([
            'ID'           => $post_id,
            'post_content' => $meta['description'],
          ]);
        }
      }
      if ( !has_post_thumbnail($post_id) ) {
        $thumb_id = 0;
        if ( !empty($item['thumbnail']) && is_array($item['thumbnail']) && !empty($item['thumbnail']['url']) ) {
          $imported_thumb = REACGLibrary::import_media_item(array_merge($item['thumbnail'], [ 'type' => 'image' ]));
          if ( !is_wp_error($imported_thumb) && intval($imported_thumb) > 0 ) {
            $thumb_id = (int) $imported_thumb;
          }
        }
        if ( $thumb_id <= 0 ) {
          $meta = isset($meta) ? $meta : self::fetch_oembed_metadata($parsed);
          $thumb_id = self::import_thumbnail(
            $meta['thumbnail_url'],
            get_the_title($post_id),
            $parsed['provider'] . '-' . $parsed['video_id']
          );
        }
        if ( $thumb_id > 0 ) {
          set_post_thumbnail($post_id, $thumb_id);
        }
      }
      if ( !empty($item['hover_image']) && is_array($item['hover_image']) && !empty($item['hover_image']['url']) ) {
        $existing_hover_id = (int) get_post_meta($post_id, 'hover_image_id', true);
        if ( $existing_hover_id <= 0 || !get_post($existing_hover_id) ) {
          $hover_id = REACGLibrary::import_media_item(array_merge($item['hover_image'], [ 'type' => 'image' ]));
          if ( !is_wp_error($hover_id) && intval($hover_id) > 0 ) {
            update_post_meta($post_id, 'hover_image_id', (int) $hover_id);
          }
        }
      }
    }

    return (int) $post_id;
  }

  public function ajax_fetch_embed() {
    if ( !REACGLibrary::verify_nonce() ) {
      wp_send_json_error([ 'message' => __('Invalid security token.', 'regallery') ], 403);
    }

    if ( !current_user_can('upload_files') ) {
      wp_send_json_error([ 'message' => __('You do not have permission to add embedded videos.', 'regallery') ], 403);
    }

    $raw_url = isset($_POST['url']) ? wp_unslash($_POST['url']) : '';
    $post_id = self::import_embed_item([ 'url' => $raw_url ]);
    if ( is_wp_error($post_id) ) {
      $status = $post_id->get_error_code() === 'embed_save_failed' ? 500 : 400;
      wp_send_json_error([ 'message' => $post_id->get_error_message() ], $status);
    }

    wp_send_json_success($this->format_embed_response($post_id));
  }

  /**
   * AJAX: Get embed item details for the edit modal.
   *
   * @return void
   */
  public function ajax_get_embed_item() {
    if ( !REACGLibrary::verify_nonce() ) {
      wp_send_json_error([ 'message' => __('Invalid security token.', 'regallery') ], 403);
    }

    $raw_id = isset($_POST['id']) ? sanitize_text_field(wp_unslash($_POST['id'])) : '';
    $post_id = (int) preg_replace('/^embed/', '', $raw_id);
    if ( $post_id <= 0 || get_post_type($post_id) !== self::POST_TYPE || !current_user_can('edit_post', $post_id) ) {
      wp_send_json_error([ 'message' => __('Embedded video not found.', 'regallery') ], 404);
    }

    wp_send_json_success($this->format_embed_response($post_id));
  }

  /**
   * AJAX: Update embed item title, caption, description, action_url, or video URL.
   *
   * @return void
   */
  public function ajax_update_embed_item() {
    if ( !REACGLibrary::verify_nonce() ) {
      wp_send_json_error([ 'message' => __('Invalid security token.', 'regallery') ], 403);
    }

    $raw_id = isset($_POST['id']) ? sanitize_text_field(wp_unslash($_POST['id'])) : '';
    $post_id = (int) preg_replace('/^embed/', '', $raw_id);
    if ( $post_id <= 0 || get_post_type($post_id) !== self::POST_TYPE || !current_user_can('edit_post', $post_id) ) {
      wp_send_json_error([ 'message' => __('Embedded video not found.', 'regallery') ], 404);
    }

    $post_update = [ 'ID' => $post_id ];
    if ( isset($_POST['title']) ) {
      $post_update['post_title'] = sanitize_text_field(wp_unslash($_POST['title']));
    }
    if ( isset($_POST['caption']) ) {
      $post_update['post_excerpt'] = sanitize_textarea_field(wp_unslash($_POST['caption']));
    }
    if ( isset($_POST['description']) ) {
      $post_update['post_content'] = sanitize_textarea_field(wp_unslash($_POST['description']));
    }
    if ( count($post_update) > 1 ) {
      wp_update_post($post_update);
    }

    if ( isset($_POST['source_url']) ) {
      $source_url = trim((string) wp_unslash($_POST['source_url']));
      if ( !empty($source_url) ) {
        $current_source = (string) get_post_meta($post_id, '_reacg_source_url', true);
        if ( $source_url !== $current_source ) {
          $parsed = self::parse_video_url($source_url);
          if ( is_wp_error($parsed) ) {
            wp_send_json_error([ 'message' => $parsed->get_error_message() ], 400);
          }
          update_post_meta($post_id, '_reacg_embed_provider', $parsed['provider']);
          update_post_meta($post_id, '_reacg_embed_video_id', $parsed['video_id']);
          update_post_meta($post_id, '_reacg_source_url', $parsed['source_url']);
          update_post_meta($post_id, '_reacg_embed_url', $parsed['embed_url']);
        }
      }
    }

    if ( isset($_POST['action_url']) ) {
      update_post_meta($post_id, 'action_url', esc_url_raw(wp_unslash($_POST['action_url'])));
    }
    if ( isset($_POST['alt']) ) {
      update_post_meta($post_id, '_wp_attachment_image_alt', sanitize_text_field(wp_unslash($_POST['alt'])));
    }
    if ( isset($_POST['crop_position']) ) {
      update_post_meta($post_id, 'crop_position', sanitize_text_field(wp_unslash($_POST['crop_position'])));
    }
    if ( isset($_POST['hover_image_id']) ) {
      $hover_image_id = (int) $_POST['hover_image_id'];
      if ( $hover_image_id > 0 ) {
        update_post_meta($post_id, 'hover_image_id', $hover_image_id);
      } else {
        delete_post_meta($post_id, 'hover_image_id');
      }
    }

    if ( isset($_POST['categories']) && defined('REACG_CATEGORY_TAXONOMY') ) {
      $raw_categories = (array) wp_unslash($_POST['categories']);
      $term_ids = [];
      foreach ( $raw_categories as $cat_val ) {
        $cat_val = sanitize_text_field((string) $cat_val);
        if ( $cat_val === '' ) {
          continue;
        }
        if ( ctype_digit($cat_val) ) {
          $term = get_term((int) $cat_val, REACG_CATEGORY_TAXONOMY);
          if ( $term && !is_wp_error($term) ) {
            $term_ids[] = (int) $term->term_id;
          }
        } else {
          $existing_term = get_term_by('name', $cat_val, REACG_CATEGORY_TAXONOMY);
          if ( $existing_term ) {
            $term_ids[] = (int) $existing_term->term_id;
          } else {
            $inserted = wp_insert_term($cat_val, REACG_CATEGORY_TAXONOMY);
            if ( !is_wp_error($inserted) && !empty($inserted['term_id']) ) {
              $term_ids[] = (int) $inserted['term_id'];
            }
          }
        }
      }
      wp_set_object_terms($post_id, $term_ids, REACG_CATEGORY_TAXONOMY);
    }

    wp_send_json_success($this->format_embed_response($post_id));
  }
}
