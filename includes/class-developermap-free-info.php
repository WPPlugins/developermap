<?php
defined('ABSPATH') || exit;

final class Stevedesign_DeveloperMap_Free_Info {
    public static function boot() {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_filter('plugin_action_links_' . plugin_basename(DEVELOPERMAP_FREE_FILE), array(__CLASS__, 'links'));
    }

    public static function menu() {
        add_submenu_page('edit.php?post_type=' . Stevedesign_DeveloperMap_Free::TYPE, __('DeveloperMap settings', 'developermap'), __('Settings', 'developermap'), 'manage_options', 'developermap-free-settings', array(__CLASS__, 'page'));
    }

    public static function links($links) {
        array_unshift($links, '<a href="' . esc_url(admin_url('edit.php?post_type=' . Stevedesign_DeveloperMap_Free::TYPE . '&page=developermap-free-settings')) . '">' . esc_html__('Settings', 'developermap') . '</a>');
        return $links;
    }

    public static function page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('DeveloperMap Free — settings', 'developermap'); ?></h1>
            <p><?php esc_html_e('The legend is configured in each plan editor. The Free edition uses predefined status colors.', 'developermap'); ?></p>
            <p><a class="button" href="<?php echo esc_url(admin_url('edit.php?post_type=' . Stevedesign_DeveloperMap_Free::TYPE)); ?>"><?php esc_html_e('Open plan list', 'developermap'); ?></a></p>
            <p><a href="https://stevedesign.com.pl/developermap/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Publisher website — Stevedesign', 'developermap'); ?></a></p>
        </div>
        <?php
    }
}
