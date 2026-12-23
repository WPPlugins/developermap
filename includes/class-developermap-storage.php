<?php
defined('ABSPATH') || exit;

final class Stevedesign_DeveloperMap_Storage {
    const TYPE = 'developermap_plan';
    const META = '_developermap_document';
    const LEGACY_TYPE = 'pl_plan';
    const LEGACY_META = '_pl_document';
    const SCHEMA_OPTION = 'developermap_plan_schema';

    public static function document($post_id) {
        $document = get_post_meta($post_id, self::META, true);
        return is_array($document) ? $document : get_post_meta($post_id, self::LEGACY_META, true);
    }

    public static function is_plan($post_id) {
        $type = get_post_type($post_id);
        return self::TYPE === $type || (self::LEGACY_TYPE === $type && is_array(self::document($post_id)));
    }

    public static function migrate_legacy_plans() {
        if (!current_user_can('manage_options') || post_type_exists(self::LEGACY_TYPE) || get_option(self::SCHEMA_OPTION)) {
            return;
        }

        do {
            $ids = get_posts(array(
                'post_type' => self::LEGACY_TYPE,
                'post_status' => array_keys(get_post_stati()),
                'meta_key' => self::LEGACY_META,
                'posts_per_page' => 100,
                'fields' => 'ids',
                'orderby' => 'ID',
                'order' => 'ASC',
            ));

            foreach ($ids as $post_id) {
                // Change only the post type. The original ID and saved data stay on the post.
                if (false === set_post_type($post_id, self::TYPE)) {
                    return;
                }
            }
        } while (100 === count($ids));

        update_option(self::SCHEMA_OPTION, 1, false);
    }
}
