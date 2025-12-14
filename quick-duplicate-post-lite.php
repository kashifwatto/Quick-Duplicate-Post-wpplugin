<?php
/**
 * Plugin Name: Quick Duplicate Post (Lite)
 * Description: One-click duplicate for posts and pages. Lightweight and no bloat.
 * Version: 1.0.0
 * Requires at least: 5.0
 * Requires PHP: 7.2
 * Author: Kashif Watto
 * Author URI:https://kashifwatto.com/
 * License: GPLv2 or later
 * Text Domain: quick-duplicate-post-lite
 */

if (!defined('ABSPATH'))
    exit;

class QDP_Lite
{

    public function __construct()
    {
        add_filter('post_row_actions', [$this, 'add_duplicate_link'], 10, 2);
        add_filter('page_row_actions', [$this, 'add_duplicate_link'], 10, 2);
        add_action('admin_action_qdp_duplicate_post', [$this, 'duplicate_post']);
        add_action('admin_notices', [$this, 'admin_notice']);

    }

    /**
     * Add "Duplicate" link in post/page row actions
     */
    public function add_duplicate_link($actions, $post)
    {

        if (!current_user_can('edit_posts')) {
            return $actions;
        }

        $url = wp_nonce_url(
            admin_url('admin.php?action=qdp_duplicate_post&post=' . $post->ID),
            'qdp_duplicate_post_' . $post->ID
        );

        $actions['qdp_duplicate'] = '<a href="' . esc_url($url) . '">' .
            __('Duplicate', 'quick-duplicate-post-lite') .
            '</a>';

        return $actions;
    }

    /**
     * Duplicate post logic
     */
    public function duplicate_post()
    {
        if (!current_user_can('publish_posts')) {
            wp_die(__('You do not have permission to publish posts.'));
        }


        if (
            !isset($_GET['post'], $_GET['_wpnonce']) ||
            !wp_verify_nonce($_GET['_wpnonce'], 'qdp_duplicate_post_' . $_GET['post'])
        ) {
            wp_die(__('Security check failed', 'quick-duplicate-post-lite'));
        }

        $post_id = absint($_GET['post']);
        $post = get_post($post_id);

        if (!$post || !current_user_can('edit_post', $post_id)) {
            wp_die(__('Invalid post', 'quick-duplicate-post-lite'));
        }

        // Create new post (PUBLISHED)
        $new_post = [
            'post_title' => $post->post_title . ' (Copy)',
            'post_content' => $post->post_content,
            'post_excerpt' => $post->post_excerpt,
            'post_status' => 'publish', // 🔥 AUTO PUBLISH
            'post_type' => $post->post_type,
            'post_author' => get_current_user_id(),
        ];

        $new_post_id = wp_insert_post($new_post);

        if ($new_post_id) {

            // Copy taxonomies
            $taxonomies = get_object_taxonomies($post->post_type);
            foreach ($taxonomies as $taxonomy) {
                $terms = wp_get_object_terms($post_id, $taxonomy, ['fields' => 'ids']);
                wp_set_object_terms($new_post_id, $terms, $taxonomy);
            }

            // Copy post meta
            $meta = get_post_meta($post_id);
            foreach ($meta as $key => $values) {
                foreach ($values as $value) {
                    add_post_meta($new_post_id, $key, maybe_unserialize($value));
                }
            }
        }

        // Redirect to all posts

        wp_safe_redirect(
            admin_url(
                'edit.php?post_type=' . $post->post_type . '&qdp_duplicated=1'
            )
        );
        exit;

    }
    public function admin_notice()
    {

        if (!isset($_GET['qdp_duplicated'])) {
            return;
        }

        ?>
        <div class="notice notice-success is-dismissible">
            <p><?php _e('Post has been duplicated successfully.', 'quick-duplicate-post-lite'); ?></p>
        </div>
        <?php
    }

}

new QDP_Lite();
