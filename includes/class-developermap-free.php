<?php
defined('ABSPATH') || exit;

final class Stevedesign_DeveloperMap_Free {
    const VERSION = '1.3.3';
    const TYPE = Stevedesign_DeveloperMap_Storage::TYPE;
    const META = Stevedesign_DeveloperMap_Storage::META;
    const SHORTCODE = 'developermap_plan';

    public static function boot() {
        add_action('init', array(__CLASS__, 'register'));
        add_action('admin_init', array('Stevedesign_DeveloperMap_Storage', 'migrate_legacy_plans'));
        add_action('add_meta_boxes', array(__CLASS__, 'meta_boxes'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'admin_assets'));
        add_action('save_post_' . self::TYPE, array(__CLASS__, 'save'), 10, 2);
        add_action('admin_notices', array(__CLASS__, 'notice'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'register_assets'));
        add_filter('use_block_editor_for_post_type', array(__CLASS__, 'classic_editor'), 10, 2);
        add_filter('manage_' . self::TYPE . '_posts_columns', array(__CLASS__, 'columns'));
        add_action('manage_' . self::TYPE . '_posts_custom_column', array(__CLASS__, 'column'), 10, 2);
    }

    public static function register() {
        $caps = array();
        foreach (array('edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts') as $cap) {
            $caps[$cap] = 'manage_options';
        }
        register_post_type(self::TYPE, array(
            'labels' => array('name' => __('Property plans', 'developermap'), 'singular_name' => __('Property plan', 'developermap'), 'add_new' => __('Add plan', 'developermap'), 'add_new_item' => __('Add new plan', 'developermap'), 'edit_item' => __('Edit plan', 'developermap'), 'new_item' => __('New plan', 'developermap'), 'search_items' => __('Search plans', 'developermap'), 'not_found' => __('No plans yet.', 'developermap'), 'all_items' => __('All plans', 'developermap'), 'menu_name' => 'DeveloperMap Free'),
            'public' => false, 'show_ui' => true, 'show_in_rest' => false,
            'menu_icon' => 'dashicons-layout', 'supports' => array('title'),
            'capabilities' => $caps, 'map_meta_cap' => false,
            'rewrite' => false, 'query_var' => false,
        ));
        add_shortcode(self::SHORTCODE, array(__CLASS__, 'shortcode'));
        // Keep embeds published before DeveloperMap used its current prefix.
        if (!shortcode_exists('plan_lokali')) {
            add_shortcode('plan_lokali', array(__CLASS__, 'shortcode'));
        }
    }

    public static function classic_editor($enabled, $type) {
        return self::TYPE === $type ? false : $enabled;
    }

    public static function defaults() {
        return array(
            'version' => 1, 'image_id' => 0, 'regions' => array(),
            'settings' => array('legend' => true),
            'statuses' => array(
                'available' => array('label' => __('Available', 'developermap'), 'color' => '#e7e7e7', 'opacity' => 0.10, 'disabled' => false),
                'reserved' => array('label' => __('Reserved', 'developermap'), 'color' => '#f2db04', 'opacity' => 0.44, 'disabled' => false),
                'sold' => array('label' => __('Sold', 'developermap'), 'color' => '#f42727', 'opacity' => 0.43, 'disabled' => false),
                'unavailable' => array('label' => __('Unavailable', 'developermap'), 'color' => '#383838', 'opacity' => 0.67, 'disabled' => true),
            ),
        );
    }

    public static function document($id) {
        $data = Stevedesign_DeveloperMap_Storage::document($id);
        $data = is_array($data) ? $data : self::defaults();
        $image_id = isset($data['image_id']) && is_scalar($data['image_id']) ? absint($data['image_id']) : 0;
        // Project stored data without losing areas when an image was deleted.
        $data['image_id'] = 0;
        $result = self::sanitize_document($data);
        if (is_wp_error($result)) {
            return self::defaults();
        }
        $result['image_id'] = $image_id;
        return $result;
    }

    public static function image($id) {
        if (!$id || !in_array(get_post_mime_type($id), array('image/jpeg', 'image/png', 'image/webp'), true)) {
            return null;
        }
        $src = wp_get_attachment_image_src($id, 'full');
        if (!$src) {
            return null;
        }
        return array('id' => (int) $id, 'url' => $src[0], 'width' => (int) $src[1], 'height' => (int) $src[2], 'alt' => get_post_meta($id, '_wp_attachment_image_alt', true));
    }

    public static function register_assets() {
        $base = plugin_dir_url(DEVELOPERMAP_FREE_FILE) . 'assets/';
        wp_register_style('developermap-frontend', $base . 'frontend.css', array(), self::VERSION);
        wp_register_script('developermap-frontend', $base . 'frontend.js', array('wp-i18n'), self::VERSION, true);
        wp_set_script_translations('developermap-frontend', 'developermap');
    }

    public static function admin_assets() {
        $screen = get_current_screen();
        if (!$screen || self::TYPE !== $screen->post_type || 'post' !== $screen->base) {
            return;
        }
        self::register_assets();
        wp_enqueue_media();
        wp_enqueue_style('developermap-frontend');
        wp_enqueue_script('developermap-frontend');
        $base = plugin_dir_url(DEVELOPERMAP_FREE_FILE) . 'assets/';
        wp_enqueue_style('developermap-admin', $base . 'admin.css', array('developermap-frontend'), self::VERSION);
        wp_enqueue_script('developermap-model', $base . 'model.js', array(), self::VERSION, true);
        wp_enqueue_script('developermap-admin', $base . 'admin.js', array('developermap-model', 'developermap-frontend', 'media-editor', 'wp-i18n'), self::VERSION, true);
        wp_set_script_translations('developermap-admin', 'developermap');
    }

    public static function meta_boxes() {
        add_meta_box('developermap-editor', __('Plan editor', 'developermap'), array(__CLASS__, 'editor'), self::TYPE, 'normal', 'high');
        add_meta_box('developermap-shortcode', __('Embed this plan', 'developermap'), array(__CLASS__, 'shortcode_box'), self::TYPE, 'side');
    }

    public static function shortcode_box($post) {
        echo '<p>' . esc_html__('Publish the plan and paste this shortcode into a page or a Shortcode block.', 'developermap') . '</p>';
        echo '<input class="widefat" type="text" readonly aria-label="' . esc_attr__('Plan shortcode', 'developermap') . '" value="' . esc_attr('[' . self::SHORTCODE . ' id="' . $post->ID . '"]') . '" onclick="this.select()">';
        echo '<p>' . esc_html__('Data and status changes appear after saving the plan. Clear your page cache after changes if you use caching.', 'developermap') . '</p>';
    }

    private static function json($value) {
        return wp_json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
    }

    public static function editor($post) {
        $data = self::document($post->ID);
        $data['image'] = self::image($data['image_id']);
        wp_nonce_field('developermap_save_' . $post->ID, 'developermap_nonce');
        ?>
        <textarea name="developermap_document" id="pl-document" hidden><?php echo esc_textarea(self::json($data)); ?></textarea>
        <div id="pl-app" class="pl-app">
            <div class="pl-topline"><div><span class="pl-eyebrow">DEVELOPERMAP FREE · STEVEDESIGN</span><h2><?php echo esc_html__('Your image. An interactive plan.', 'developermap'); ?></h2><p><?php echo esc_html__('Upload a JPG, outline the properties and add their details.', 'developermap'); ?></p></div><span id="pl-save-state" class="pl-save-state" role="status"><?php echo esc_html__('Ready to edit', 'developermap'); ?></span></div>
            <div class="pl-toolbar" role="toolbar" aria-label="<?php echo esc_attr__('Plan tools', 'developermap'); ?>">
                <button type="button" class="button" id="pl-image"><?php echo esc_html__('Choose JPG image', 'developermap'); ?></button>
                <span class="pl-divider"></span>
                <button type="button" class="button pl-tool" data-mode="select" aria-pressed="true"><?php echo esc_html__('↖ Edit vertices', 'developermap'); ?></button>
                <button type="button" class="button pl-tool" data-mode="draw" aria-pressed="false"><?php echo esc_html__('＋ Draw area', 'developermap'); ?></button>
                <button type="button" class="button pl-tool" data-mode="preview" aria-pressed="false"><?php echo esc_html__('Preview', 'developermap'); ?></button>
                <span class="pl-toolbar-spacer"></span>
                <button type="button" class="button" id="pl-undo" title="<?php echo esc_attr__('Undo (Ctrl+Z)', 'developermap'); ?>" aria-label="<?php echo esc_attr__('Undo', 'developermap'); ?>">↶</button>
                <button type="button" class="button" id="pl-redo" title="<?php echo esc_attr__('Redo (Ctrl+Shift+Z)', 'developermap'); ?>" aria-label="<?php echo esc_attr__('Redo', 'developermap'); ?>">↷</button>
                <label class="pl-zoom-label"><?php echo esc_html__('Zoom', 'developermap'); ?> <select id="pl-zoom"><option value="1">100%</option><option value="1.5">150%</option><option value="2">200%</option><option value="3">300%</option></select></label>
            </div>
            <div id="pl-feedback" class="pl-feedback" role="status" aria-live="polite"></div>
            <div class="pl-workspace">
                <div class="pl-canvas-column">
                    <div id="pl-viewport" class="pl-viewport">
                        <div id="pl-empty" class="pl-empty"><span class="dashicons dashicons-format-image"></span><h3><?php echo esc_html__('Start with an image of your development', 'developermap'); ?></h3><p><?php echo esc_html__('Choose a JPG from the media library or upload a new image.', 'developermap'); ?><br><?php echo esc_html__('No SVG file or geographic map is needed.', 'developermap'); ?></p><button type="button" class="button button-primary" id="pl-image-empty"><?php echo esc_html__('Choose image', 'developermap'); ?></button></div>
                        <div id="pl-stage" class="pl-stage" hidden><img id="pl-background" alt="<?php echo esc_attr__('Development plan', 'developermap'); ?>" draggable="false"><svg id="pl-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none" aria-label="<?php echo esc_attr__('Area editor', 'developermap'); ?>"></svg></div>
                    </div>
                    <div id="pl-preview" hidden></div>
                    <div class="pl-canvas-footer"><span id="pl-instruction"><?php echo esc_html__('Choose an image to get started.', 'developermap'); ?></span><span id="pl-region-count"><?php echo esc_html__('0 areas', 'developermap'); ?></span></div>
                    <div id="pl-drawing-actions" class="pl-drawing-actions" hidden><button type="button" class="button button-primary" id="pl-finish"><?php echo esc_html__('Close area (Enter)', 'developermap'); ?></button><button type="button" class="button" id="pl-back-point"><?php echo esc_html__('Undo vertex', 'developermap'); ?></button><button type="button" class="button" id="pl-cancel"><?php echo esc_html__('Cancel (Esc)', 'developermap'); ?></button></div>
                </div>
                <aside class="pl-inspector" aria-label="<?php echo esc_attr__('Area details', 'developermap'); ?>">
                    <div class="pl-inspector-heading"><span class="pl-eyebrow"><?php echo esc_html__('SELECTED AREA', 'developermap'); ?></span><h3 id="pl-inspector-title"><?php echo esc_html__('Property details', 'developermap'); ?></h3></div>
                    <p id="pl-no-selection"><?php echo esc_html__('Draw a new area or select an existing one on the image or in the list below.', 'developermap'); ?></p>
                    <div id="pl-fields" hidden>
                        <label><?php echo esc_html__('Property name', 'developermap'); ?><input type="text" data-field="title" maxlength="160" placeholder="<?php echo esc_attr__('e.g. A.3 unit 2', 'developermap'); ?>"></label>
                        <label><?php echo esc_html__('Reference / ID', 'developermap'); ?><input type="text" data-field="code" maxlength="80" placeholder="<?php echo esc_attr__('e.g. A.3.2', 'developermap'); ?>"></label>
                        <label><?php echo esc_html__('Status', 'developermap'); ?><select data-field="status" id="pl-region-status"></select></label>
                        <div class="pl-field-pair"><label><?php echo esc_html__('Price', 'developermap'); ?><input type="text" data-field="price" maxlength="100" placeholder="<?php echo esc_attr__('1,090,000 PLN', 'developermap'); ?>"></label><label><?php echo esc_html__('House / unit (m²)', 'developermap'); ?><input type="text" data-field="home_area" maxlength="100" placeholder="<?php echo esc_attr__('108.47', 'developermap'); ?>"></label></div>
                        <div class="pl-field-pair"><label><?php echo esc_html__('Garden (m²)', 'developermap'); ?><input type="text" data-field="garden_area" maxlength="100" placeholder="<?php echo esc_attr__('176.10', 'developermap'); ?>"></label><label><?php echo esc_html__('Garage', 'developermap'); ?><input type="text" data-field="garage" maxlength="100" placeholder="<?php echo esc_attr__('e.g. 18 m² / 1 space', 'developermap'); ?>"></label></div>
                        <label><?php echo esc_html__('Description', 'developermap'); ?><textarea data-field="description" rows="3" maxlength="3000" placeholder="<?php echo esc_attr__('Additional tooltip information', 'developermap'); ?>"></textarea></label>
                        <p class="pl-help"><?php echo esc_html__('Hover over an area or tap it on a touchscreen to see its details.', 'developermap'); ?></p>
                        <div class="pl-region-actions"><button type="button" class="button" id="pl-delete-point" disabled><?php echo esc_html__('Delete vertex', 'developermap'); ?></button><button type="button" class="button-link-delete" id="pl-delete-region"><?php echo esc_html__('Delete area', 'developermap'); ?></button></div>
                    </div>
                </aside>
            </div>
            <section class="pl-section"><div class="pl-section-title"><div><span class="pl-eyebrow"><?php echo esc_html__('PROPERTY DIRECTORY', 'developermap'); ?></span><h3><?php echo esc_html__('Plan areas', 'developermap'); ?></h3></div><label class="screen-reader-text" for="pl-search"><?php echo esc_html__('Search properties', 'developermap'); ?></label><input type="search" id="pl-search" placeholder="<?php echo esc_attr__('Search by name or reference…', 'developermap'); ?>"></div>
                <div class="pl-table-scroll"><table class="widefat pl-regions-table"><thead><tr><th><?php echo esc_html__('Property / reference', 'developermap'); ?></th><th><?php echo esc_html__('Status', 'developermap'); ?></th><th><?php echo esc_html__('Price', 'developermap'); ?></th><th><?php echo esc_html__('House / unit', 'developermap'); ?></th><th><?php echo esc_html__('Garden', 'developermap'); ?></th><th><span class="screen-reader-text"><?php echo esc_html__('Actions', 'developermap'); ?></span></th></tr></thead><tbody id="pl-region-list"></tbody></table></div>
            </section>
            <details class="pl-section pl-settings"><summary><?php echo esc_html__('Display settings', 'developermap'); ?></summary><div class="pl-display-settings"><label><input type="checkbox" id="pl-legend"> <?php echo esc_html__('Show the legend below the plan', 'developermap'); ?></label></div></details>
            <details class="pl-section pl-help-section"><summary><?php echo esc_html__('How do I use the editor?', 'developermap'); ?></summary><ol><li><?php echo esc_html__('Choose an image and click Draw area. Click each corner of the property or plot.', 'developermap'); ?></li><li><?php echo esc_html__('Click the first vertex, Close area or Enter. An area needs at least 3 vertices.', 'developermap'); ?></li><li><?php echo esc_html__('Fill in the property name, status and details on the right.', 'developermap'); ?></li><li><?php echo esc_html__('Drag vertices in edit mode. Double-click an edge to add a vertex. Select a vertex and click Delete vertex to remove it.', 'developermap'); ?></li><li><?php echo esc_html__('Check the preview, then click the WordPress Publish or Update button.', 'developermap'); ?></li></ol><p><?php echo esc_html__('Ctrl+Z: undo. Ctrl+Shift+Z: redo. Escape: cancel drawing. Use the scrollbars when zoomed in. Keep the image proportions and layout when replacing it so the outlines still match.', 'developermap'); ?></p></details>
            <noscript><p><?php echo esc_html__('The editor requires JavaScript. Enable it before editing a plan.', 'developermap'); ?></p></noscript>
        </div>
        <?php
    }

    private static function text($data, $key, $length = 160) {
        $value = isset($data[$key]) && is_scalar($data[$key]) ? sanitize_text_field((string) $data[$key]) : '';
        return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
    }

    public static function sanitize_document($input) {
        if (!is_array($input) || !isset($input['regions']) || !is_array($input['regions']) || count($input['regions']) > 500) {
            return new WP_Error('developermap_data', __('Invalid plan data or more than 500 areas.', 'developermap'));
        }
        $out = self::defaults();
        $out['image_id'] = isset($input['image_id']) && is_scalar($input['image_id']) ? absint($input['image_id']) : 0;
        if ($out['image_id'] && !self::image($out['image_id'])) {
            return new WP_Error('developermap_image', __('Choose a valid JPG, PNG or WebP image from the media library.', 'developermap'));
        }
        if (isset($input['settings']) && is_array($input['settings'])) {
            foreach ($out['settings'] as $key => $default) {
                $out['settings'][$key] = !empty($input['settings'][$key]);
            }
        }
        $ids = array();
        $point_count = 0;
        foreach ($input['regions'] as $region) {
            if (!is_array($region) || !isset($region['points']) || !is_array($region['points']) || count($region['points']) < 3 || count($region['points']) > 500) {
                return new WP_Error('developermap_points', __('Each area must have between 3 and 500 vertices.', 'developermap'));
            }
            $point_count += count($region['points']);
            if ($point_count > 15000) {
                return new WP_Error('developermap_limit', __('A plan can contain at most 15,000 vertices in total.', 'developermap'));
            }
            $clean = array();
            $id = self::text($region, 'id', 80);
            $clean['id'] = $id && !isset($ids[$id]) ? $id : wp_generate_uuid4();
            $ids[$clean['id']] = true;
            $clean['title'] = self::text($region, 'title') ?: __('Unit', 'developermap');
            $clean['code'] = self::text($region, 'code', 80);
            $status = self::text($region, 'status', 30);
            $clean['status'] = isset($out['statuses'][$status]) ? $status : 'available';
            foreach (array('price', 'home_area', 'garden_area', 'garage') as $field) {
                $clean[$field] = self::text($region, $field, 100);
            }
            $description = isset($region['description']) && is_scalar($region['description']) ? (string) $region['description'] : '';
            $description = function_exists('mb_substr') ? mb_substr($description, 0, 3000) : substr($description, 0, 3000);
            $clean['description'] = sanitize_textarea_field($description);
            $clean['points'] = array();
            foreach ($region['points'] as $point) {
                if (!is_array($point) || !isset($point['x'], $point['y']) || !is_numeric($point['x']) || !is_numeric($point['y']) || !is_finite((float) $point['x']) || !is_finite((float) $point['y'])) {
                    return new WP_Error('developermap_point', __('Vertex coordinates must be numbers.', 'developermap'));
                }
                $clean['points'][] = array('x' => round(max(0, min(100, (float) $point['x'])), 4), 'y' => round(max(0, min(100, (float) $point['y'])), 4));
            }
            $area = 0;
            $n = count($clean['points']);
            for ($i = 0; $i < $n; $i++) {
                $a = $clean['points'][$i];
                $b = $clean['points'][($i + 1) % $n];
                $area += $a['x'] * $b['y'] - $b['x'] * $a['y'];
            }
            if (abs($area) < 0.00001) {
                return new WP_Error('developermap_area', __('An area cannot consist only of vertices on a single line.', 'developermap'));
            }
            $out['regions'][] = $clean;
        }
        return $out;
    }

    /** Preserve previously stored extension data without exposing or editing it. */
    public static function preserve_extension_data($clean, $previous) {
        $merged = array_replace($previous, $clean);
        $old_settings = isset($previous['settings']) && is_array($previous['settings']) ? $previous['settings'] : array();
        $merged['settings'] = array_replace($old_settings, $clean['settings']);
        if (isset($previous['statuses']) && is_array($previous['statuses'])) {
            $merged['statuses'] = $previous['statuses'];
        }
        $old_regions = array();
        if (isset($previous['regions']) && is_array($previous['regions'])) {
            foreach ($previous['regions'] as $item) {
                if (is_array($item) && isset($item['id']) && is_scalar($item['id'])) {
                    $old_regions[(string) $item['id']] = $item;
                }
            }
        }
        $merged['regions'] = array();
        foreach ($clean['regions'] as $item) {
            $old = isset($old_regions[$item['id']]) ? $old_regions[$item['id']] : array();
            $merged['regions'][] = array_replace($old, $item);
        }
        return $merged;
    }

    public static function save($post_id, $post) {
        if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id) || !current_user_can('manage_options') || !current_user_can('edit_post', $post_id)) {
            return;
        }
        if (!isset($_POST['developermap_nonce'], $_POST['developermap_document']) || !is_string($_POST['developermap_nonce']) || !is_string($_POST['developermap_document']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['developermap_nonce'])), 'developermap_save_' . $post_id)) {
            return;
        }
        // Decode the JSON before sanitizing individual fields so JSON escapes are preserved.
        $result = filter_var(
            wp_unslash($_POST['developermap_document']),
            FILTER_CALLBACK,
            array(
                'options' => static function ($raw) {
                    if (strlen($raw) > 2 * 1024 * 1024) {
                        return new WP_Error('developermap_size', __('Plan data exceeds the 2 MB limit.', 'developermap'));
                    }
                    return self::sanitize_document(json_decode($raw, true));
                },
            )
        );
        if (is_wp_error($result)) {
            set_transient('developermap_save_error_' . get_current_user_id() . '_' . $post_id, $result->get_error_message(), 120);
            return;
        }
        // WordPress removes slashes from metadata; compensate to preserve quotes in text.
        $previous = Stevedesign_DeveloperMap_Storage::document($post_id);
        $result = self::preserve_extension_data($result, is_array($previous) ? $previous : array());
        update_post_meta($post_id, self::META, wp_slash($result));
    }

    public static function notice() {
        $screen = get_current_screen();
        $post = get_post();
        if (!$screen || 'post' !== $screen->base || self::TYPE !== $screen->post_type || !$post || !current_user_can('edit_post', $post->ID)) {
            return;
        }
        $key = 'developermap_save_error_' . get_current_user_id() . '_' . $post->ID;
        $message = get_transient($key);
        if ($message) {
            delete_transient($key);
            echo '<div class="notice notice-error">' . '<p>' . '<strong>' . esc_html__('DeveloperMap: plan data was not saved.', 'developermap') . '</strong>' . ' ' . esc_html($message) . ' ' . esc_html__('The previous plan data was retained.', 'developermap') . '</p>' . '</div>';
        }
    }

    public static function columns($columns) {
        $columns['developermap_shortcode'] = __('Shortcode', 'developermap');
        $columns['developermap_regions'] = __('Areas', 'developermap');
        return $columns;
    }

    public static function column($column, $post_id) {
        if ('developermap_shortcode' === $column) {
            echo '<code>' . esc_html('[' . self::SHORTCODE . ' id="' . $post_id . '"]') . '</code>';
        } elseif ('developermap_regions' === $column) {
            echo esc_html((string) count(self::document($post_id)['regions']));
        }
    }

    public static function shortcode($atts, $content = null, $tag = self::SHORTCODE) {
        $atts = shortcode_atts(array('id' => 0), $atts, $tag);
        $id = absint($atts['id']);
        if (!$id || !Stevedesign_DeveloperMap_Storage::is_plan($id) || 'publish' !== get_post_status($id) || post_password_required($id)) {
            return '';
        }
        $data = self::document($id);
        $data['image'] = self::image($data['image_id']);
        if (!$data['image']) {
            return '';
        }
        $data['title'] = get_the_title($id);
        self::register_assets();
        wp_enqueue_style('developermap-frontend');
        wp_enqueue_script('developermap-frontend');
        // Shortcodes may be rendered after wp_head (including in page builders).
        // Print the registered stylesheet here if WordPress has not printed it yet.
        $styles = '';
        if (!wp_style_is('developermap-frontend', 'done')) {
            ob_start();
            wp_print_styles('developermap-frontend');
            $styles = ob_get_clean();
        }
        $label = $data['image']['alt'] ?: $data['title'];
        return $styles . '<div class="pl-map" data-plan-lokali><img class="pl-fallback" src="' . esc_url($data['image']['url']) . '" alt="' . esc_attr($label) . '" width="' . esc_attr($data['image']['width']) . '" height="' . esc_attr($data['image']['height']) . '"><script type="application/json" class="pl-map-data">' . self::json($data) . '</script>' . '<noscript>' . '<p>' . esc_html__('Enable JavaScript to see areas and property details.', 'developermap') . '</p>' . '</noscript>' . '</div>';
    }
}
