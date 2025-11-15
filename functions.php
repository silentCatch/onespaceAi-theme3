<?php

function custom_theme_setup() {
    // Register menu location
    register_nav_menus([
        'primary' => 'Primary Menu'
    ]);

    // Featured images
    add_theme_support('post-thumbnails');
    add_image_size('card-thumb', 360, 200, true);
    add_image_size('hero-large', 1140, 600, true);
    add_image_size('hero-small', 480, 270, true);
}
add_action('after_setup_theme', 'custom_theme_setup');

// Load CSS + JS
function mytheme_scripts() {
    wp_enqueue_style('mytheme-style', get_stylesheet_uri());
    wp_enqueue_script('mytheme-js', get_template_directory_uri() . '/theme.js', array(), false, true);

    wp_localize_script('mytheme-js', 'themeData', [
        'url' => get_template_directory_uri()
    ]);
}
add_action('wp_enqueue_scripts', 'mytheme_scripts');

// Register a primary sidebar for right rail widgets
function mytheme_sidebars() {
    register_sidebar([
        'name'          => __('Primary Sidebar', 'onespaceAI-theme3'),
        'id'            => 'primary-sidebar',
        'description'   => __('Right sidebar on blog pages', 'onespaceAI-theme3'),
        'before_widget' => '<section id="%1$s" class="widget %2$s">',
        'after_widget'  => '</section>',
        'before_title'  => '<h3 class="widget-title">',
        'after_title'   => '</h3>',
    ]);
}
add_action('widgets_init', 'mytheme_sidebars');

/* ======================= DYNAMIC POST META HELPERS ======================= */
// Increment post views with a simple cookie guard to reduce double counts
function onespace_count_post_view($post_id) {
    if (empty($post_id) || is_user_logged_in()) { // optional: skip logged-in to reduce noise
        // You can remove the is_user_logged_in() check if you want to count all
    }

    $cookie_key = 'onespace_viewed_' . $post_id;
    if (isset($_COOKIE[$cookie_key])) {
        return; // already counted in this browser window for a period
    }

    $views = (int) get_post_meta($post_id, 'onespace_post_views', true);
    $views++;
    update_post_meta($post_id, 'onespace_post_views', $views);

    // Set a short-lived cookie to avoid rapid re-counts (12 hours)
    setcookie($cookie_key, '1', time() + 60 * 60 * 12, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true);
}

function onespace_maybe_count_view() {
    if (is_singular('post')) {
        onespace_count_post_view(get_the_ID());
    }
}
add_action('template_redirect', 'onespace_maybe_count_view');

function onespace_get_post_views($post_id = null) {
    $post_id = $post_id ?: get_the_ID();
    return (int) get_post_meta($post_id, 'onespace_post_views', true);
}

function onespace_estimated_reading_time($post_id = null, $wpm = 200) {
    $post_id = $post_id ?: get_the_ID();
    $content = get_post_field('post_content', $post_id);
    $content = wp_strip_all_tags(strip_shortcodes($content));
    $word_count = str_word_count($content);
    $minutes = max(1, ceil($word_count / max(1, (int) $wpm)));
    return $minutes;
}

// Render compact meta block that can be reused (optional)
function onespace_render_post_meta($post_id = null, $args = []) {
    $post_id = $post_id ?: get_the_ID();
    $defaults = [
        'show_author'   => true,
        'show_date'     => true,
        'show_updated'  => false,
        'show_views'    => true,
        'show_read'     => true,
        'show_comments' => false,
        'date_format'   => get_option('date_format')
    ];
    $args = wp_parse_args($args, $defaults);

    $author_id    = get_post_field('post_author', $post_id);
    $avatar_html  = get_avatar($author_id, 34, '', '', ['class' => 'meta-avatar']);
    $author_name  = get_the_author_meta('display_name', $author_id);
    $published    = get_the_date($args['date_format'], $post_id);
    $updated      = get_the_modified_date($args['date_format'], $post_id);
    $views        = onespace_get_post_views($post_id);
    $read_minutes = onespace_estimated_reading_time($post_id);
    $comments     = get_comments_number($post_id);

    $base_uri = esc_url(get_template_directory_uri() . '/assets/images/');

    // Determine if updated date is different
    $show_updated_final = $args['show_updated'] && $updated !== $published;

    ob_start();
    echo '<div class="post-meta" role="list" aria-label="Post metadata">';
    if ($args['show_author']) {
        echo '<span class="meta-item meta-author" role="listitem">'
            . $avatar_html
            . '<span class="meta-text">' . esc_html($author_name) . '</span>'
            . '</span>';
    }
    if ($args['show_date']) {
        echo '<span class="meta-item meta-date" role="listitem">'
            . '<img class="meta-icon" src="' . $base_uri . 'schedule.png" alt="Published date" loading="lazy" />'
            . '<span class="meta-label">Published:</span> '
            . '<time datetime="' . esc_attr(get_the_date('c', $post_id)) . '" class="meta-value">' . esc_html($published) . '</time>'
            . '</span>';
    }
    if ($show_updated_final) {
        echo '<span class="meta-item meta-updated" role="listitem">'
            . '<img class="meta-icon" src="' . $base_uri . 'updated.png" alt="Updated date" loading="lazy" />'
            . '<span class="meta-label">Updated:</span> '
            . '<time datetime="' . esc_attr(get_the_modified_date('c', $post_id)) . '" class="meta-value">' . esc_html($updated) . '</time>'
            . '</span>';
    }
    if ($args['show_views']) {
        echo '<span class="meta-item meta-views" role="listitem">'
            . '<img class="meta-icon" src="' . $base_uri . 'view.png" alt="Views" loading="lazy" />'
            . '<span class="meta-value">' . esc_html(number_format_i18n($views)) . ' Views</span>'
            . '</span>';
    }
    if ($args['show_read']) {
        echo '<span class="meta-item meta-read" role="listitem">'
            . '<img class="meta-icon" src="' . $base_uri . 'stopwatch.png" alt="Estimated reading time" loading="lazy" />'
            . '<span class="meta-value">' . esc_html($read_minutes) . ' min read</span>'
            . '</span>';
    }
    if ($args['show_comments']) {
        echo '<span class="meta-item meta-comments" role="listitem">'
            . '<span class="meta-value">' . esc_html(number_format_i18n($comments)) . ' comments</span>'
            . '</span>';
    }
    echo '</div>';
    return ob_get_clean();
}

/* ======================= FOOTER CUSTOMIZER SETTINGS ======================= */
function onespace_footer_customizer($wp_customize) {
    
    // Add Footer Settings Panel
    $wp_customize->add_panel('footer_settings', array(
        'title' => __('Footer Settings', 'onespaceai-theme3'),
        'priority' => 130,
    ));

    /* ========== WIDGET AREA SECTION ========== */
    $wp_customize->add_section('footer_widget_section', array(
        'title' => __('Widget Area Settings', 'onespaceai-theme3'),
        'panel' => 'footer_settings',
        'priority' => 10,
    ));

    // Show/Hide Widget Area
    $wp_customize->add_setting('footer_widget_show', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('footer_widget_show', array(
        'label' => __('Show Widget Area', 'onespaceai-theme3'),
        'section' => 'footer_widget_section',
        'type' => 'checkbox',
    ));

    // Widget Area Position
    $wp_customize->add_setting('footer_widget_position', array(
        'default' => 'left',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('footer_widget_position', array(
        'label' => __('Widget Area Text Alignment', 'onespaceai-theme3'),
        'section' => 'footer_widget_section',
        'type' => 'select',
        'choices' => array(
            'left' => __('Left', 'onespaceai-theme3'),
            'center' => __('Center', 'onespaceai-theme3'),
            'right' => __('Right', 'onespaceai-theme3'),
        ),
    ));

    // Widget Title
    $wp_customize->add_setting('footer_widget_title', array(
        'default' => 'Widget added Title',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('footer_widget_title', array(
        'label' => __('Widget Title', 'onespaceai-theme3'),
        'section' => 'footer_widget_section',
        'type' => 'text',
    ));

    // Widget Items (5 items)
    for ($i = 1; $i <= 5; $i++) {
        $wp_customize->add_setting("footer_widget_item_{$i}", array(
            'default' => "Widget add text {$i}",
            'sanitize_callback' => 'sanitize_text_field',
        ));
        $wp_customize->add_control("footer_widget_item_{$i}", array(
            'label' => sprintf(__('Widget Item %d', 'onespaceai-theme3'), $i),
            'section' => 'footer_widget_section',
            'type' => 'text',
        ));
    }

    /* ========== SOCIAL MEDIA SECTION ========== */
    $wp_customize->add_section('footer_social_section', array(
        'title' => __('Social Media Settings', 'onespaceai-theme3'),
        'panel' => 'footer_settings',
        'priority' => 20,
    ));

    // Show/Hide Social Area
    $wp_customize->add_setting('footer_social_show', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('footer_social_show', array(
        'label' => __('Show Social Media Section', 'onespaceai-theme3'),
        'section' => 'footer_social_section',
        'type' => 'checkbox',
    ));

    // Social Area Position
    $wp_customize->add_setting('footer_social_position', array(
        'default' => 'center',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('footer_social_position', array(
        'label' => __('Social Area Text Alignment', 'onespaceai-theme3'),
        'section' => 'footer_social_section',
        'type' => 'select',
        'choices' => array(
            'left' => __('Left', 'onespaceai-theme3'),
            'center' => __('Center', 'onespaceai-theme3'),
            'right' => __('Right', 'onespaceai-theme3'),
        ),
    ));

    // Social Title
    $wp_customize->add_setting('footer_social_title', array(
        'default' => 'Follow Me',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('footer_social_title', array(
        'label' => __('Social Media Title', 'onespaceai-theme3'),
        'section' => 'footer_social_section',
        'type' => 'text',
    ));

    // Social Media Links
    $social_networks = array('facebook', 'youtube', 'instagram', 'linkedin', 'whatsapp');
    foreach ($social_networks as $network) {
        // Show/Hide
        $wp_customize->add_setting("footer_social_{$network}_show", array(
            'default' => true,
            'sanitize_callback' => 'absint',
        ));
        $wp_customize->add_control("footer_social_{$network}_show", array(
            'label' => sprintf(__('Show %s', 'onespaceai-theme3'), ucfirst($network)),
            'section' => 'footer_social_section',
            'type' => 'checkbox',
        ));

        // URL
        $wp_customize->add_setting("footer_social_{$network}_url", array(
            'default' => '#',
            'sanitize_callback' => 'esc_url_raw',
        ));
        $wp_customize->add_control("footer_social_{$network}_url", array(
            'label' => sprintf(__('%s URL', 'onespaceai-theme3'), ucfirst($network)),
            'section' => 'footer_social_section',
            'type' => 'url',
        ));
    }

    /* ========== NEWSLETTER SECTION ========== */
    $wp_customize->add_section('footer_newsletter_section', array(
        'title' => __('Newsletter Settings', 'onespaceai-theme3'),
        'panel' => 'footer_settings',
        'priority' => 30,
    ));

    // Show/Hide Newsletter
    $wp_customize->add_setting('footer_newsletter_show', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('footer_newsletter_show', array(
        'label' => __('Show Newsletter Section', 'onespaceai-theme3'),
        'section' => 'footer_newsletter_section',
        'type' => 'checkbox',
    ));

    // Newsletter Position
    $wp_customize->add_setting('footer_newsletter_position', array(
        'default' => 'center',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('footer_newsletter_position', array(
        'label' => __('Newsletter Text Alignment', 'onespaceai-theme3'),
        'section' => 'footer_newsletter_section',
        'type' => 'select',
        'choices' => array(
            'left' => __('Left', 'onespaceai-theme3'),
            'center' => __('Center', 'onespaceai-theme3'),
            'right' => __('Right', 'onespaceai-theme3'),
        ),
    ));

    // Newsletter Title
    $wp_customize->add_setting('footer_newsletter_title', array(
        'default' => 'Join Our Newsletter',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('footer_newsletter_title', array(
        'label' => __('Newsletter Title', 'onespaceai-theme3'),
        'section' => 'footer_newsletter_section',
        'type' => 'text',
    ));

    // Newsletter Icon
    $wp_customize->add_setting('footer_newsletter_icon', array(
        'default' => '📧',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('footer_newsletter_icon', array(
        'label' => __('Newsletter Icon (Emoji)', 'onespaceai-theme3'),
        'section' => 'footer_newsletter_section',
        'type' => 'text',
    ));

    // Input Placeholder
    $wp_customize->add_setting('footer_newsletter_placeholder', array(
        'default' => 'Enter Your email address',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('footer_newsletter_placeholder', array(
        'label' => __('Input Placeholder', 'onespaceai-theme3'),
        'section' => 'footer_newsletter_section',
        'type' => 'text',
    ));

    // Button Text
    $wp_customize->add_setting('footer_newsletter_button_text', array(
        'default' => 'Subscribe Now',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('footer_newsletter_button_text', array(
        'label' => __('Button Text', 'onespaceai-theme3'),
        'section' => 'footer_newsletter_section',
        'type' => 'text',
    ));

    // Button Background Color
    $wp_customize->add_setting('footer_newsletter_button_bg', array(
        'default' => '#ff4d00',
        'sanitize_callback' => 'sanitize_hex_color',
    ));
    $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, 'footer_newsletter_button_bg', array(
        'label' => __('Button Background Color', 'onespaceai-theme3'),
        'section' => 'footer_newsletter_section',
    )));

    // Button Text Color
    $wp_customize->add_setting('footer_newsletter_button_color', array(
        'default' => '#ffffff',
        'sanitize_callback' => 'sanitize_hex_color',
    ));
    $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, 'footer_newsletter_button_color', array(
        'label' => __('Button Text Color', 'onespaceai-theme3'),
        'section' => 'footer_newsletter_section',
    )));

    // Card Background Color
    $wp_customize->add_setting('footer_newsletter_card_bg_start', array(
        'default' => '#7c3aed',
        'sanitize_callback' => 'sanitize_hex_color',
    ));
    $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, 'footer_newsletter_card_bg_start', array(
        'label' => __('Card Background Gradient Start', 'onespaceai-theme3'),
        'section' => 'footer_newsletter_section',
    )));

    $wp_customize->add_setting('footer_newsletter_card_bg_end', array(
        'default' => '#6d28d9',
        'sanitize_callback' => 'sanitize_hex_color',
    ));
    $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, 'footer_newsletter_card_bg_end', array(
        'label' => __('Card Background Gradient End', 'onespaceai-theme3'),
        'section' => 'footer_newsletter_section',
    )));

    /* ========== FOOTER LINKS SECTION ========== */
    $wp_customize->add_section('footer_links_section', array(
        'title' => __('Footer Links Settings', 'onespaceai-theme3'),
        'panel' => 'footer_settings',
        'priority' => 40,
    ));

    // Show/Hide Footer Links
    $wp_customize->add_setting('footer_links_show', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('footer_links_show', array(
        'label' => __('Show Footer Links', 'onespaceai-theme3'),
        'section' => 'footer_links_section',
        'type' => 'checkbox',
    ));

    // Footer Links Position
    $wp_customize->add_setting('footer_links_position', array(
        'default' => 'center',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('footer_links_position', array(
        'label' => __('Footer Links Alignment', 'onespaceai-theme3'),
        'section' => 'footer_links_section',
        'type' => 'select',
        'choices' => array(
            'left' => __('Left', 'onespaceai-theme3'),
            'center' => __('Center', 'onespaceai-theme3'),
            'right' => __('Right', 'onespaceai-theme3'),
        ),
    ));

    // Footer Links (3 links)
    for ($i = 1; $i <= 3; $i++) {
        $defaults = array('Disclaimer', 'Privacy Policy', 'Terms and Conditions');
        
        // Show/Hide
        $wp_customize->add_setting("footer_link_{$i}_show", array(
            'default' => true,
            'sanitize_callback' => 'absint',
        ));
        $wp_customize->add_control("footer_link_{$i}_show", array(
            'label' => sprintf(__('Show Link %d', 'onespaceai-theme3'), $i),
            'section' => 'footer_links_section',
            'type' => 'checkbox',
        ));

        // Link Text
        $wp_customize->add_setting("footer_link_{$i}_text", array(
            'default' => $defaults[$i-1],
            'sanitize_callback' => 'sanitize_text_field',
        ));
        $wp_customize->add_control("footer_link_{$i}_text", array(
            'label' => sprintf(__('Link %d Text', 'onespaceai-theme3'), $i),
            'section' => 'footer_links_section',
            'type' => 'text',
        ));

        // Link URL
        $wp_customize->add_setting("footer_link_{$i}_url", array(
            'default' => '#',
            'sanitize_callback' => 'esc_url_raw',
        ));
        $wp_customize->add_control("footer_link_{$i}_url", array(
            'label' => sprintf(__('Link %d URL', 'onespaceai-theme3'), $i),
            'section' => 'footer_links_section',
            'type' => 'url',
        ));
    }

    /* ========== COPYRIGHT SECTION ========== */
    $wp_customize->add_section('footer_copyright_section', array(
        'title' => __('Copyright Settings', 'onespaceai-theme3'),
        'panel' => 'footer_settings',
        'priority' => 50,
    ));

    // Show/Hide Copyright
    $wp_customize->add_setting('footer_copyright_show', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('footer_copyright_show', array(
        'label' => __('Show Copyright', 'onespaceai-theme3'),
        'section' => 'footer_copyright_section',
        'type' => 'checkbox',
    ));

    // Copyright Position
    $wp_customize->add_setting('footer_copyright_position', array(
        'default' => 'center',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('footer_copyright_position', array(
        'label' => __('Copyright Text Alignment', 'onespaceai-theme3'),
        'section' => 'footer_copyright_section',
        'type' => 'select',
        'choices' => array(
            'left' => __('Left', 'onespaceai-theme3'),
            'center' => __('Center', 'onespaceai-theme3'),
            'right' => __('Right', 'onespaceai-theme3'),
        ),
    ));

    // Copyright Text
    $wp_customize->add_setting('footer_copyright_text', array(
        'default' => 'OneSpace AI • All rights reserved.',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('footer_copyright_text', array(
        'label' => __('Copyright Text', 'onespaceai-theme3'),
        'description' => __('Year will be added automatically', 'onespaceai-theme3'),
        'section' => 'footer_copyright_section',
        'type' => 'text',
    ));

    /* ========== FOOTER BACKGROUND SECTION ========== */
    $wp_customize->add_section('footer_background_section', array(
        'title' => __('Footer Background Settings', 'onespaceai-theme3'),
        'panel' => 'footer_settings',
        'priority' => 60,
    ));

    // Footer Background Color
    $wp_customize->add_setting('footer_bg_color', array(
        'default' => '#1a1a1a',
        'sanitize_callback' => 'sanitize_hex_color',
    ));
    $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, 'footer_bg_color', array(
        'label' => __('Footer Background Color', 'onespaceai-theme3'),
        'section' => 'footer_background_section',
    )));

    // Footer Text Color
    $wp_customize->add_setting('footer_text_color', array(
        'default' => '#ffffff',
        'sanitize_callback' => 'sanitize_hex_color',
    ));
    $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, 'footer_text_color', array(
        'label' => __('Footer Text Color', 'onespaceai-theme3'),
        'section' => 'footer_background_section',
    )));
}
add_action('customize_register', 'onespace_footer_customizer');

// Output Custom CSS for Footer Settings
function onespace_footer_customizer_css() {
    ?>
    <style type="text/css">
        <?php if (get_theme_mod('footer_bg_color')): ?>
        .site-footer {
            background: <?php echo esc_attr(get_theme_mod('footer_bg_color', '#1a1a1a')); ?> !important;
        }
        <?php endif; ?>

        <?php if (get_theme_mod('footer_text_color')): ?>
        .site-footer,
        .footer-widget-list li,
        .footer-links a {
            color: <?php echo esc_attr(get_theme_mod('footer_text_color', '#ffffff')); ?>;
        }
        <?php endif; ?>

        <?php if (get_theme_mod('footer_widget_position')): ?>
        .footer-widget-area {
            text-align: <?php echo esc_attr(get_theme_mod('footer_widget_position', 'left')); ?>;
        }
        <?php endif; ?>

        <?php if (get_theme_mod('footer_social_position')): ?>
        .footer-social-area {
            text-align: <?php echo esc_attr(get_theme_mod('footer_social_position', 'center')); ?>;
        }
        <?php endif; ?>

        <?php if (get_theme_mod('footer_newsletter_position')): ?>
        .footer-newsletter-area {
            text-align: <?php echo esc_attr(get_theme_mod('footer_newsletter_position', 'center')); ?>;
        }
        <?php endif; ?>

        <?php if (get_theme_mod('footer_links_position')): ?>
        .footer-links {
            justify-content: <?php 
                $pos = get_theme_mod('footer_links_position', 'center');
                echo $pos === 'left' ? 'flex-start' : ($pos === 'right' ? 'flex-end' : 'center');
            ?>;
        }
        <?php endif; ?>

        <?php if (get_theme_mod('footer_copyright_position')): ?>
        .footer-copyright {
            text-align: <?php echo esc_attr(get_theme_mod('footer_copyright_position', 'center')); ?>;
        }
        <?php endif; ?>

        <?php if (get_theme_mod('footer_newsletter_button_bg') || get_theme_mod('footer_newsletter_button_color')): ?>
        .newsletter-submit {
            <?php if (get_theme_mod('footer_newsletter_button_bg')): ?>
            background: <?php echo esc_attr(get_theme_mod('footer_newsletter_button_bg', '#ff4d00')); ?> !important;
            <?php endif; ?>
            <?php if (get_theme_mod('footer_newsletter_button_color')): ?>
            color: <?php echo esc_attr(get_theme_mod('footer_newsletter_button_color', '#ffffff')); ?> !important;
            <?php endif; ?>
        }
        <?php endif; ?>

        <?php if (get_theme_mod('footer_newsletter_card_bg_start') || get_theme_mod('footer_newsletter_card_bg_end')): ?>
        .footer-newsletter-area {
            background: linear-gradient(135deg, 
                <?php echo esc_attr(get_theme_mod('footer_newsletter_card_bg_start', '#7c3aed')); ?> 0%, 
                <?php echo esc_attr(get_theme_mod('footer_newsletter_card_bg_end', '#6d28d9')); ?> 100%) !important;
        }
        <?php endif; ?>

        <?php if (!get_theme_mod('footer_widget_show', true)): ?>
        .footer-widget-area { display: none; }
        <?php endif; ?>

        <?php if (!get_theme_mod('footer_social_show', true)): ?>
        .footer-social-area { display: none; }
        <?php endif; ?>

        <?php if (!get_theme_mod('footer_newsletter_show', true)): ?>
        .footer-newsletter-area { display: none; }
        <?php endif; ?>

        <?php if (!get_theme_mod('footer_links_show', true)): ?>
        .footer-links { display: none; }
        <?php endif; ?>

        <?php if (!get_theme_mod('footer_copyright_show', true)): ?>
        .footer-copyright { display: none; }
        <?php endif; ?>
    </style>
    <?php
}
add_action('wp_head', 'onespace_footer_customizer_css');

/* ======================= HEADER & SITE IDENTITY CUSTOMIZER ======================= */
function onespace_header_customizer($wp_customize) {
    
    /* ========== HEADER SETTINGS PANEL ========== */
    $wp_customize->add_section('header_settings_section', array(
        'title' => __('Header Settings', 'onespaceai-theme3'),
        'priority' => 25,
    ));

    // Header Sticky On/Off
    $wp_customize->add_setting('header_sticky', array(
        'default' => false,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('header_sticky', array(
        'label' => __('Enable Sticky Header', 'onespaceai-theme3'),
        'section' => 'header_settings_section',
        'type' => 'checkbox',
    ));

    // Search Icon Show/Hide
    $wp_customize->add_setting('header_search_show', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('header_search_show', array(
        'label' => __('Show Search Icon', 'onespaceai-theme3'),
        'section' => 'header_settings_section',
        'type' => 'checkbox',
    ));

    // Search Icon Width
    $wp_customize->add_setting('header_search_width', array(
        'default' => 22,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('header_search_width', array(
        'label' => __('Search Icon Width (px)', 'onespaceai-theme3'),
        'section' => 'header_settings_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 10,
            'max' => 50,
            'step' => 1,
        ),
    ));

    // Search Icon Height
    $wp_customize->add_setting('header_search_height', array(
        'default' => 22,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('header_search_height', array(
        'label' => __('Search Icon Height (px)', 'onespaceai-theme3'),
        'section' => 'header_settings_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 10,
            'max' => 50,
            'step' => 1,
        ),
    ));

    // Theme Toggle Show/Hide
    $wp_customize->add_setting('header_toggle_show', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('header_toggle_show', array(
        'label' => __('Show Theme Toggle Icon', 'onespaceai-theme3'),
        'section' => 'header_settings_section',
        'type' => 'checkbox',
    ));

    // Theme Toggle Width
    $wp_customize->add_setting('header_toggle_width', array(
        'default' => 30,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('header_toggle_width', array(
        'label' => __('Theme Toggle Width (px)', 'onespaceai-theme3'),
        'section' => 'header_settings_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 15,
            'max' => 60,
            'step' => 1,
        ),
    ));

    // Theme Toggle Height
    $wp_customize->add_setting('header_toggle_height', array(
        'default' => 30,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('header_toggle_height', array(
        'label' => __('Theme Toggle Height (px)', 'onespaceai-theme3'),
        'section' => 'header_settings_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 15,
            'max' => 60,
            'step' => 1,
        ),
    ));

    // Gap Between Icons
    $wp_customize->add_setting('header_icons_gap', array(
        'default' => 18,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('header_icons_gap', array(
        'label' => __('Gap Between Search & Toggle (px)', 'onespaceai-theme3'),
        'section' => 'header_settings_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 0,
            'max' => 50,
            'step' => 1,
        ),
    ));

    /* ========== SITE IDENTITY ENHANCEMENTS ========== */
    // Get existing Site Identity section
    $wp_customize->get_section('title_tagline')->priority = 20;

    // Custom Logo Upload
    $wp_customize->add_setting('custom_logo_image', array(
        'default' => '',
        'sanitize_callback' => 'esc_url_raw',
    ));
    $wp_customize->add_control(new WP_Customize_Image_Control($wp_customize, 'custom_logo_image', array(
        'label' => __('Upload Logo', 'onespaceai-theme3'),
        'section' => 'title_tagline',
        'settings' => 'custom_logo_image',
        'description' => __('Upload your custom logo or leave empty to use default', 'onespaceai-theme3'),
        'priority' => 3,
    )));

    // Logo Show/Hide
    $wp_customize->add_setting('logo_show', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('logo_show', array(
        'label' => __('Show Logo', 'onespaceai-theme3'),
        'section' => 'title_tagline',
        'type' => 'checkbox',
        'priority' => 5,
    ));

    // Logo Width
    $wp_customize->add_setting('logo_width', array(
        'default' => 50,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('logo_width', array(
        'label' => __('Logo Width (px)', 'onespaceai-theme3'),
        'section' => 'title_tagline',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 20,
            'max' => 200,
            'step' => 1,
        ),
        'priority' => 6,
    ));

    // Logo Height
    $wp_customize->add_setting('logo_height', array(
        'default' => 50,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('logo_height', array(
        'label' => __('Logo Height (px)', 'onespaceai-theme3'),
        'section' => 'title_tagline',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 20,
            'max' => 200,
            'step' => 1,
        ),
        'priority' => 7,
    ));

    // Logo Padding Top
    $wp_customize->add_setting('logo_padding_top', array(
        'default' => 0,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('logo_padding_top', array(
        'label' => __('Logo Padding Top (px)', 'onespaceai-theme3'),
        'section' => 'title_tagline',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 0,
            'max' => 50,
            'step' => 1,
        ),
        'priority' => 8,
    ));

    // Logo Padding Bottom
    $wp_customize->add_setting('logo_padding_bottom', array(
        'default' => 0,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('logo_padding_bottom', array(
        'label' => __('Logo Padding Bottom (px)', 'onespaceai-theme3'),
        'section' => 'title_tagline',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 0,
            'max' => 50,
            'step' => 1,
        ),
        'priority' => 9,
    ));

    // Logo Padding Left
    $wp_customize->add_setting('logo_padding_left', array(
        'default' => 0,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('logo_padding_left', array(
        'label' => __('Logo Padding Left (px)', 'onespaceai-theme3'),
        'section' => 'title_tagline',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 0,
            'max' => 50,
            'step' => 1,
        ),
        'priority' => 10,
    ));

    // Logo Padding Right
    $wp_customize->add_setting('logo_padding_right', array(
        'default' => 0,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('logo_padding_right', array(
        'label' => __('Logo Padding Right (px)', 'onespaceai-theme3'),
        'section' => 'title_tagline',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 0,
            'max' => 50,
            'step' => 1,
        ),
        'priority' => 11,
    ));

    // Logo Position
    $wp_customize->add_setting('logo_position', array(
        'default' => 'left',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('logo_position', array(
        'label' => __('Logo Position in Header', 'onespaceai-theme3'),
        'section' => 'title_tagline',
        'type' => 'select',
        'choices' => array(
            'left' => __('Left', 'onespaceai-theme3'),
            'right' => __('Right', 'onespaceai-theme3'),
        ),
        'priority' => 12,
    ));

    // Custom Brand Name Input
    $wp_customize->add_setting('custom_brand_name', array(
        'default' => '',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('custom_brand_name', array(
        'label' => __('Custom Brand Name', 'onespaceai-theme3'),
        'description' => __('Leave empty to use Site Title from above', 'onespaceai-theme3'),
        'section' => 'title_tagline',
        'type' => 'text',
        'priority' => 13,
    ));

    // Show Site Title
    $wp_customize->add_setting('show_site_title', array(
        'default' => false,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('show_site_title', array(
        'label' => __('Show Brand Name in Header', 'onespaceai-theme3'),
        'section' => 'title_tagline',
        'type' => 'checkbox',
        'priority' => 14,
    ));

    // Custom Tagline Input
    $wp_customize->add_setting('custom_tagline', array(
        'default' => '',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('custom_tagline', array(
        'label' => __('Custom Tagline', 'onespaceai-theme3'),
        'description' => __('Leave empty to use Tagline from above', 'onespaceai-theme3'),
        'section' => 'title_tagline',
        'type' => 'text',
        'priority' => 15,
    ));

    // Show Tagline
    $wp_customize->add_setting('show_tagline', array(
        'default' => false,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('show_tagline', array(
        'label' => __('Show Tagline in Header', 'onespaceai-theme3'),
        'section' => 'title_tagline',
        'type' => 'checkbox',
        'priority' => 16,
    ));
}
add_action('customize_register', 'onespace_header_customizer');

// Output Custom CSS for Header Settings
function onespace_header_customizer_css() {
    ?>
    <style type="text/css">
        /* Header Sticky */
        <?php if (get_theme_mod('header_sticky', false)): ?>
        header.navbar {
            position: sticky !important;
            top: 0 !important;
            z-index: 1000 !important;
        }
        <?php endif; ?>

        /* Search Icon */
        <?php if (!get_theme_mod('header_search_show', true)): ?>
        .search-area { display: none !important; }
        <?php endif; ?>

        <?php if (get_theme_mod('header_search_width') || get_theme_mod('header_search_height')): ?>
        #searchIcon {
            <?php if (get_theme_mod('header_search_width')): ?>
            width: <?php echo esc_attr(get_theme_mod('header_search_width', 22)); ?>px !important;
            <?php endif; ?>
            <?php if (get_theme_mod('header_search_height')): ?>
            height: <?php echo esc_attr(get_theme_mod('header_search_height', 22)); ?>px !important;
            <?php endif; ?>
        }
        <?php endif; ?>

        /* Theme Toggle */
        <?php if (!get_theme_mod('header_toggle_show', true)): ?>
        #themeToggle { display: none !important; }
        <?php endif; ?>

        <?php if (get_theme_mod('header_toggle_width') || get_theme_mod('header_toggle_height')): ?>
        #themeToggle {
            <?php if (get_theme_mod('header_toggle_width')): ?>
            width: <?php echo esc_attr(get_theme_mod('header_toggle_width', 30)); ?>px !important;
            <?php endif; ?>
            <?php if (get_theme_mod('header_toggle_height')): ?>
            height: <?php echo esc_attr(get_theme_mod('header_toggle_height', 30)); ?>px !important;
            <?php endif; ?>
        }
        <?php endif; ?>

        /* Icons Gap */
        <?php if (get_theme_mod('header_icons_gap')): ?>
        .nav-right img {
            margin-left: <?php echo esc_attr(get_theme_mod('header_icons_gap', 18)); ?>px !important;
        }
        <?php endif; ?>

        /* Logo Settings */
        <?php if (!get_theme_mod('logo_show', true)): ?>
        .nav-logo { display: none !important; }
        <?php endif; ?>

        <?php if (get_theme_mod('logo_width') || get_theme_mod('logo_height')): ?>
        .nav-logo img {
            <?php if (get_theme_mod('logo_width')): ?>
            width: <?php echo esc_attr(get_theme_mod('logo_width', 50)); ?>px !important;
            <?php endif; ?>
            <?php if (get_theme_mod('logo_height')): ?>
            height: <?php echo esc_attr(get_theme_mod('logo_height', 50)); ?>px !important;
            <?php endif; ?>
        }
        <?php endif; ?>

        <?php 
        $logo_padding = array(
            'top' => get_theme_mod('logo_padding_top', 0),
            'right' => get_theme_mod('logo_padding_right', 0),
            'bottom' => get_theme_mod('logo_padding_bottom', 0),
            'left' => get_theme_mod('logo_padding_left', 0),
        );
        if (array_sum($logo_padding) > 0): 
        ?>
        .nav-logo {
            padding: <?php echo esc_attr($logo_padding['top']); ?>px <?php echo esc_attr($logo_padding['right']); ?>px <?php echo esc_attr($logo_padding['bottom']); ?>px <?php echo esc_attr($logo_padding['left']); ?>px !important;
        }
        <?php endif; ?>

        /* Logo Position */
        <?php if (get_theme_mod('logo_position') === 'right'): ?>
        header.navbar {
            flex-direction: row-reverse !important;
        }
        <?php endif; ?>

        /* Site Title & Tagline */
        <?php if (get_theme_mod('show_site_title', false)): ?>
        .nav-logo::after {
            content: '<?php echo esc_js(get_bloginfo('name')); ?>';
            display: inline-block;
            margin-left: 12px;
            font-size: 20px;
            font-weight: 700;
            color: var(--text-color);
            vertical-align: middle;
        }
        <?php endif; ?>

        <?php if (get_theme_mod('show_tagline', false)): ?>
        .nav-logo {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }
        .nav-logo::before {
            content: '<?php echo esc_js(get_bloginfo('description')); ?>';
            font-size: 12px;
            color: #666;
            margin-top: 4px;
            order: 2;
        }
        .dark-mode .nav-logo::before {
            color: #aaa;
        }
        <?php endif; ?>
    </style>
    <?php
}
add_action('wp_head', 'onespace_header_customizer_css');

/* ======================= BANNER CUSTOMIZER SETTINGS ======================= */
function onespace_banner_customizer($wp_customize) {
    
    /* ========== BANNER SETTINGS SECTION ========== */
    $wp_customize->add_section('banner_settings_section', array(
        'title' => __('Banner Settings', 'onespaceai-theme3'),
        'priority' => 30,
    ));

    // Banner Number of Posts
    $wp_customize->add_setting('banner_posts_count', array(
        'default' => 5,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('banner_posts_count', array(
        'label' => __('Number of Banner Slides', 'onespaceai-theme3'),
        'section' => 'banner_settings_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 1,
            'max' => 20,
            'step' => 1,
        ),
    ));

    // Banner Content Type
    $wp_customize->add_setting('banner_content_type', array(
        'default' => 'recent',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('banner_content_type', array(
        'label' => __('Banner Content Type', 'onespaceai-theme3'),
        'section' => 'banner_settings_section',
        'type' => 'select',
        'choices' => array(
            'recent' => __('Recent Posts', 'onespaceai-theme3'),
            'most_viewed' => __('Most Viewed Posts', 'onespaceai-theme3'),
            'custom' => __('Custom Posts (Enter IDs below)', 'onespaceai-theme3'),
        ),
    ));

    // Custom Post IDs
    $wp_customize->add_setting('banner_custom_posts', array(
        'default' => '',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('banner_custom_posts', array(
        'label' => __('Custom Post IDs (comma separated)', 'onespaceai-theme3'),
        'description' => __('Example: 12,45,67,89', 'onespaceai-theme3'),
        'section' => 'banner_settings_section',
        'type' => 'text',
    ));

    // Banner Animation Type
    $wp_customize->add_setting('banner_animation', array(
        'default' => 'slide-left',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('banner_animation', array(
        'label' => __('Banner Animation', 'onespaceai-theme3'),
        'section' => 'banner_settings_section',
        'type' => 'select',
        'choices' => array(
            'slide-left' => __('Slide Left to Right', 'onespaceai-theme3'),
            'slide-right' => __('Slide Right to Left', 'onespaceai-theme3'),
            'fade' => __('Fade In/Out', 'onespaceai-theme3'),
            'zoom' => __('Zoom In', 'onespaceai-theme3'),
            'slide-up' => __('Slide Up', 'onespaceai-theme3'),
            'slide-down' => __('Slide Down', 'onespaceai-theme3'),
        ),
    ));

    // Banner Width Desktop
    $wp_customize->add_setting('banner_width_desktop', array(
        'default' => 1250,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('banner_width_desktop', array(
        'label' => __('Banner Max Width - Desktop (px)', 'onespaceai-theme3'),
        'section' => 'banner_settings_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 800,
            'max' => 2000,
            'step' => 10,
        ),
    ));

    // Banner Height Desktop
    $wp_customize->add_setting('banner_height_desktop', array(
        'default' => 360,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('banner_height_desktop', array(
        'label' => __('Banner Min Height - Desktop (px)', 'onespaceai-theme3'),
        'section' => 'banner_settings_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 200,
            'max' => 800,
            'step' => 10,
        ),
    ));

    // Banner Height Tablet
    $wp_customize->add_setting('banner_height_tablet', array(
        'default' => 300,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('banner_height_tablet', array(
        'label' => __('Banner Min Height - Tablet (px)', 'onespaceai-theme3'),
        'section' => 'banner_settings_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 150,
            'max' => 600,
            'step' => 10,
        ),
    ));

    // Banner Height Mobile
    $wp_customize->add_setting('banner_height_mobile', array(
        'default' => 240,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('banner_height_mobile', array(
        'label' => __('Banner Image Height - Mobile (px)', 'onespaceai-theme3'),
        'section' => 'banner_settings_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 100,
            'max' => 500,
            'step' => 10,
        ),
    ));

    // Show/Hide Author Avatar
    $wp_customize->add_setting('banner_show_avatar', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('banner_show_avatar', array(
        'label' => __('Show Author Avatar', 'onespaceai-theme3'),
        'section' => 'banner_settings_section',
        'type' => 'checkbox',
    ));

    // Show/Hide Date
    $wp_customize->add_setting('banner_show_date', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('banner_show_date', array(
        'label' => __('Show Published Date', 'onespaceai-theme3'),
        'section' => 'banner_settings_section',
        'type' => 'checkbox',
    ));

    // Auto Slide Enable
    $wp_customize->add_setting('banner_auto_slide', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('banner_auto_slide', array(
        'label' => __('Enable Auto Slide', 'onespaceai-theme3'),
        'section' => 'banner_settings_section',
        'type' => 'checkbox',
    ));

    // Auto Slide Interval
    $wp_customize->add_setting('banner_slide_interval', array(
        'default' => 5000,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('banner_slide_interval', array(
        'label' => __('Auto Slide Interval (milliseconds)', 'onespaceai-theme3'),
        'description' => __('1000ms = 1 second', 'onespaceai-theme3'),
        'section' => 'banner_settings_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 1000,
            'max' => 10000,
            'step' => 500,
        ),
    ));
}
add_action('customize_register', 'onespace_banner_customizer');

// Output Custom CSS for Banner Settings
function onespace_banner_customizer_css() {
    ?>
    <style type="text/css">
        /* Banner Width Desktop */
        <?php if (get_theme_mod('banner_width_desktop')): ?>
        .banner-container {
            max-width: <?php echo esc_attr(get_theme_mod('banner_width_desktop', 1250)); ?>px;
        }
        <?php endif; ?>

        /* Banner Height Desktop */
        <?php if (get_theme_mod('banner_height_desktop')): ?>
        .banner-aside {
            min-height: <?php echo esc_attr(get_theme_mod('banner_height_desktop', 360)); ?>px;
        }
        .default-banner-image {
            height: <?php echo esc_attr(get_theme_mod('banner_height_desktop', 360)); ?>px;
        }
        <?php endif; ?>

        /* Banner Height Tablet */
        @media (max-width: 1100px) {
            <?php if (get_theme_mod('banner_height_tablet')): ?>
            .banner-media,
            .banner-media img {
                min-height: <?php echo esc_attr(get_theme_mod('banner_height_tablet', 300)); ?>px;
            }
            .default-banner-image {
                min-height: <?php echo esc_attr(get_theme_mod('banner_height_tablet', 300)); ?>px;
                height: <?php echo esc_attr(get_theme_mod('banner_height_tablet', 300)); ?>px;
            }
            <?php endif; ?>
        }

        /* Banner Height Mobile */
        @media (max-width: 768px) {
            <?php if (get_theme_mod('banner_height_mobile')): ?>
            .banner-media,
            .banner-media img {
                min-height: <?php echo esc_attr(get_theme_mod('banner_height_mobile', 240)); ?>px;
            }
            .default-banner-image {
                min-height: <?php echo esc_attr(get_theme_mod('banner_height_mobile', 240)); ?>px;
                height: <?php echo esc_attr(get_theme_mod('banner_height_mobile', 240)); ?>px;
            }
            <?php endif; ?>
        }

        /* Banner Animation Classes */
        <?php 
        $animation = get_theme_mod('banner_animation', 'slide-left');
        ?>
        .banner-slide {
            opacity: 0;
            transition: opacity 0.6s ease-in-out;
        }
        
        .banner-slide.active {
            opacity: 1;
        }

        <?php if ($animation === 'fade'): ?>
        .banner-slide {
            transition: opacity 0.8s ease-in-out;
        }
        <?php elseif ($animation === 'zoom'): ?>
        .banner-slide {
            transform: scale(0.95);
            transition: opacity 0.6s ease-in-out, transform 0.6s ease-in-out;
        }
        .banner-slide.active {
            transform: scale(1);
        }
        <?php elseif ($animation === 'slide-up'): ?>
        .banner-slide {
            transform: translateY(20px);
            transition: opacity 0.6s ease-in-out, transform 0.6s ease-in-out;
        }
        .banner-slide.active {
            transform: translateY(0);
        }
        <?php elseif ($animation === 'slide-down'): ?>
        .banner-slide {
            transform: translateY(-20px);
            transition: opacity 0.6s ease-in-out, transform 0.6s ease-in-out;
        }
        .banner-slide.active {
            transform: translateY(0);
        }
        <?php endif; ?>

        /* Hide Avatar/Date based on settings */
        <?php if (!get_theme_mod('banner_show_avatar', true)): ?>
        .banner-meta .meta-avatar,
        .banner-meta .meta-author img {
            display: none !important;
        }
        <?php endif; ?>

        <?php if (!get_theme_mod('banner_show_date', true)): ?>
        .banner-meta .meta-date,
        .banner-date {
            display: none !important;
        }
        <?php endif; ?>
    </style>
    <?php
}
add_action('wp_head', 'onespace_banner_customizer_css');

// Get Banner Query based on settings
function onespace_get_banner_query() {
    $count = get_theme_mod('banner_posts_count', 5);
    $type = get_theme_mod('banner_content_type', 'recent');
    
    $args = array(
        'posts_per_page' => $count,
        'ignore_sticky_posts' => 1,
        'meta_query' => array(
            array(
                'key' => '_thumbnail_id',
                'compare' => 'EXISTS'
            )
        )
    );
    
    if ($type === 'most_viewed') {
        $args['meta_key'] = 'onespace_post_views';
        $args['orderby'] = 'meta_value_num';
        $args['order'] = 'DESC';
    } elseif ($type === 'custom') {
        $custom_ids = get_theme_mod('banner_custom_posts', '');
        if (!empty($custom_ids)) {
            $ids = array_map('intval', explode(',', $custom_ids));
            $args['post__in'] = $ids;
            $args['orderby'] = 'post__in';
        }
    }
    
    return new WP_Query($args);
}

/* ======================= HOMEPAGE GRID CUSTOMIZER SETTINGS ======================= */
function onespace_homepage_customizer($wp_customize) {
    
    /* ========== HOMEPAGE GRID SETTINGS SECTION ========== */
    $wp_customize->add_section('homepage_grid_section', array(
        'title' => __('Homepage Grid Settings', 'onespaceai-theme3'),
        'priority' => 35,
    ));

    /* ========== CONTAINER PADDING ========== */
    // Container Padding - Desktop
    $wp_customize->add_setting('container_padding_desktop', array(
        'default' => 30,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('container_padding_desktop', array(
        'label' => __('Container Padding - Desktop (px)', 'onespaceai-theme3'),
        'description' => __('Left and right padding for content container on desktop', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 0,
            'max' => 100,
            'step' => 5,
        ),
        'priority' => 5,
    ));

    // Container Padding - Tablet
    $wp_customize->add_setting('container_padding_tablet', array(
        'default' => 20,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('container_padding_tablet', array(
        'label' => __('Container Padding - Tablet (px)', 'onespaceai-theme3'),
        'description' => __('Left and right padding for content container on tablet', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 0,
            'max' => 100,
            'step' => 5,
        ),
        'priority' => 6,
    ));

    // Container Padding - Mobile
    $wp_customize->add_setting('container_padding_mobile', array(
        'default' => 15,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('container_padding_mobile', array(
        'label' => __('Container Padding - Mobile (px)', 'onespaceai-theme3'),
        'description' => __('Left and right padding for content container on mobile', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 0,
            'max' => 100,
            'step' => 5,
        ),
        'priority' => 7,
    ));

    // Number of Posts to Show (this will override the pre_get_posts setting)
    $wp_customize->add_setting('homepage_posts_count', array(
        'default' => 10,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('homepage_posts_count', array(
        'label' => __('Number of Posts Per Page', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 1,
            'max' => 50,
            'step' => 1,
        ),
    ));

    // Grid Columns - Desktop
    $wp_customize->add_setting('grid_columns_desktop', array(
        'default' => 3,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('grid_columns_desktop', array(
        'label' => __('Grid Columns - Desktop', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'select',
        'choices' => array(
            '2' => '2 Columns',
            '3' => '3 Columns',
            '4' => '4 Columns',
            '5' => '5 Columns',
        ),
    ));

    // Grid Columns - Tablet
    $wp_customize->add_setting('grid_columns_tablet', array(
        'default' => 2,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('grid_columns_tablet', array(
        'label' => __('Grid Columns - Tablet', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'select',
        'choices' => array(
            '1' => '1 Column',
            '2' => '2 Columns',
            '3' => '3 Columns',
        ),
    ));

    // Grid Columns - Mobile
    $wp_customize->add_setting('grid_columns_mobile', array(
        'default' => 1,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('grid_columns_mobile', array(
        'label' => __('Grid Columns - Mobile', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'select',
        'choices' => array(
            '1' => '1 Column',
            '2' => '2 Columns',
        ),
    ));

    // Post Card Min Width
    $wp_customize->add_setting('card_min_width', array(
        'default' => 240,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('card_min_width', array(
        'label' => __('Post Card Min Width (px)', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 180,
            'max' => 400,
            'step' => 10,
        ),
    ));

    // Post Card Max Height (optional constraint)
    $wp_customize->add_setting('card_max_height', array(
        'default' => 0,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('card_max_height', array(
        'label' => __('Post Card Max Height (px) - 0 for auto', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 0,
            'max' => 800,
            'step' => 10,
        ),
    ));

    // Post Card Image Height
    $wp_customize->add_setting('card_image_height', array(
        'default' => 200,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('card_image_height', array(
        'label' => __('Post Card Image Height (px)', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 100,
            'max' => 400,
            'step' => 10,
        ),
    ));

    /* ========== POST CARD META VISIBILITY ========== */
    $wp_customize->add_setting('card_show_avatar', array(
        'default' => false,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('card_show_avatar', array(
        'label' => __('Show Author Avatar', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'checkbox',
    ));

    $wp_customize->add_setting('card_show_author_name', array(
        'default' => false,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('card_show_author_name', array(
        'label' => __('Show Author Name', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'checkbox',
    ));

    $wp_customize->add_setting('card_show_date', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('card_show_date', array(
        'label' => __('Show Published Date', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'checkbox',
    ));

    $wp_customize->add_setting('card_show_views', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('card_show_views', array(
        'label' => __('Show View Count', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'checkbox',
    ));

    $wp_customize->add_setting('card_show_read_time', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('card_show_read_time', array(
        'label' => __('Show Reading Time', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'checkbox',
    ));

    $wp_customize->add_setting('card_show_comments', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('card_show_comments', array(
        'label' => __('Show Comment Count', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'checkbox',
    ));

    // Card Gap
    $wp_customize->add_setting('grid_gap', array(
        'default' => 28,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('grid_gap', array(
        'label' => __('Grid Gap Between Cards (px)', 'onespaceai-theme3'),
        'section' => 'homepage_grid_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 10,
            'max' => 60,
            'step' => 2,
        ),
    ));
}
add_action('customize_register', 'onespace_homepage_customizer');

// Update posts per page based on customizer setting
function onespace_custom_posts_per_page($query) {
    if (!is_admin() && $query->is_main_query() && $query->is_home()) {
        $posts_count = get_theme_mod('homepage_posts_count', 10);
        $query->set('posts_per_page', $posts_count);
    }
}
add_action('pre_get_posts', 'onespace_custom_posts_per_page');

// Output Custom CSS for Homepage Grid Settings
function onespace_homepage_customizer_css() {
    ?>
    <style type="text/css">
        <?php 
        $desktop_cols = get_theme_mod('grid_columns_desktop', 3);
        $tablet_cols = get_theme_mod('grid_columns_tablet', 2);
        $mobile_cols = get_theme_mod('grid_columns_mobile', 1);
        $card_min_width = get_theme_mod('card_min_width', 240);
        $card_max_height = get_theme_mod('card_max_height', 0);
        $card_image_height = get_theme_mod('card_image_height', 200);
        $grid_gap = get_theme_mod('grid_gap', 28);
        $padding_desktop = get_theme_mod('container_padding_desktop', 30);
        $padding_tablet = get_theme_mod('container_padding_tablet', 20);
        $padding_mobile = get_theme_mod('container_padding_mobile', 15);
        ?>

        /* Container Padding - Desktop */
        .content-container {
            padding-left: <?php echo esc_attr($padding_desktop); ?>px !important;
            padding-right: <?php echo esc_attr($padding_desktop); ?>px !important;
        }

        /* Grid Columns - Desktop */
        .posts-grid {
            gap: <?php echo esc_attr($grid_gap); ?>px !important;
            grid-template-columns: repeat(<?php echo esc_attr($desktop_cols); ?>, 1fr) !important;
        }

        <?php if ($card_min_width): ?>
        .post-card {
            min-width: <?php echo esc_attr($card_min_width); ?>px;
        }
        <?php endif; ?>

        <?php if ($card_max_height > 0): ?>
        .post-card {
            max-height: <?php echo esc_attr($card_max_height); ?>px;
        }
        <?php endif; ?>

        <?php if ($card_image_height): ?>
        .card-media {
            min-height: <?php echo esc_attr($card_image_height); ?>px !important;
        }
        .card-media img,
        .default-thumbnail {
            height: <?php echo esc_attr($card_image_height); ?>px !important;
            object-fit: cover;
        }
        <?php endif; ?>

        /* Tablet - Container Padding and Grid */
        @media (max-width: 1100px) and (min-width: 681px) {
            .content-container {
                padding-left: <?php echo esc_attr($padding_tablet); ?>px !important;
                padding-right: <?php echo esc_attr($padding_tablet); ?>px !important;
            }
            .posts-grid {
                grid-template-columns: repeat(<?php echo esc_attr($tablet_cols); ?>, 1fr) !important;
            }
        }

        /* Mobile - Container Padding and Grid */
        @media (max-width: 680px) {
            .content-container {
                padding-left: <?php echo esc_attr($padding_mobile); ?>px !important;
                padding-right: <?php echo esc_attr($padding_mobile); ?>px !important;
            }
            .posts-grid {
                grid-template-columns: repeat(<?php echo esc_attr($mobile_cols); ?>, 1fr) !important;
            }
        }

        /* Hide Meta Elements based on settings */
        <?php if (!get_theme_mod('card_show_avatar', false)): ?>
        .posts-grid .post-card .meta-avatar {
            display: none !important;
        }
        <?php endif; ?>

        <?php if (!get_theme_mod('card_show_author_name', false)): ?>
        .posts-grid .post-card .meta-author .meta-text {
            display: none !important;
        }
        .posts-grid .post-card .meta-author {
            display: none !important;
        }
        <?php endif; ?>

        <?php if (!get_theme_mod('card_show_date', true)): ?>
        .posts-grid .post-card .meta-date {
            display: none !important;
        }
        <?php endif; ?>

        <?php if (!get_theme_mod('card_show_views', true)): ?>
        .posts-grid .post-card .meta-views {
            display: none !important;
        }
        <?php endif; ?>

        <?php if (!get_theme_mod('card_show_read_time', true)): ?>
        .posts-grid .post-card .meta-read {
            display: none !important;
        }
        <?php endif; ?>

        <?php if (!get_theme_mod('card_show_comments', true)): ?>
        .posts-grid .post-card .meta-comments {
            display: none !important;
        }
        <?php endif; ?>
    </style>
    <?php
}
add_action('wp_head', 'onespace_homepage_customizer_css');

/* ======================= SIDEBAR CUSTOMIZER SETTINGS ======================= */
function onespace_sidebar_customizer($wp_customize) {
    
    /* ========== SIDEBAR SETTINGS SECTION ========== */
    $wp_customize->add_section('sidebar_settings_section', array(
        'title' => __('Sidebar Settings', 'onespaceai-theme3'),
        'priority' => 40,
    ));

    /* ========== DYNAMIC WIDGETS AREA ========== */
    $wp_customize->add_setting('sidebar_widgets_show', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('sidebar_widgets_show', array(
        'label' => __('Show Dynamic Widgets Area', 'onespaceai-theme3'),
        'description' => __('Controls visibility of widgets added via Appearance > Widgets', 'onespaceai-theme3'),
        'section' => 'sidebar_settings_section',
        'type' => 'checkbox',
        'priority' => 5,
    ));

    /* ========== RECENT POSTS WIDGET ========== */
    $wp_customize->add_setting('sidebar_recent_posts_show', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('sidebar_recent_posts_show', array(
        'label' => __('Show Recent Posts Widget', 'onespaceai-theme3'),
        'section' => 'sidebar_settings_section',
        'type' => 'checkbox',
    ));

    // Recent Posts Title
    $wp_customize->add_setting('sidebar_recent_posts_title', array(
        'default' => 'Recent Posts',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('sidebar_recent_posts_title', array(
        'label' => __('Recent Posts Title', 'onespaceai-theme3'),
        'section' => 'sidebar_settings_section',
        'type' => 'text',
    ));

    // Number of Recent Posts
    $wp_customize->add_setting('sidebar_recent_posts_count', array(
        'default' => 5,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('sidebar_recent_posts_count', array(
        'label' => __('Number of Recent Posts', 'onespaceai-theme3'),
        'section' => 'sidebar_settings_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 1,
            'max' => 20,
            'step' => 1,
        ),
    ));

    // Recent Posts Content Type
    $wp_customize->add_setting('sidebar_recent_posts_type', array(
        'default' => 'latest',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('sidebar_recent_posts_type', array(
        'label' => __('Recent Posts Content Type', 'onespaceai-theme3'),
        'section' => 'sidebar_settings_section',
        'type' => 'select',
        'choices' => array(
            'latest' => __('Latest Posts', 'onespaceai-theme3'),
            'by_date' => __('By Publish Date', 'onespaceai-theme3'),
            'most_viewed' => __('Most Viewed', 'onespaceai-theme3'),
            'custom' => __('Custom Posts (Enter IDs)', 'onespaceai-theme3'),
        ),
    ));

    // Custom Post IDs for Recent Posts
    $wp_customize->add_setting('sidebar_recent_posts_custom', array(
        'default' => '',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('sidebar_recent_posts_custom', array(
        'label' => __('Custom Post IDs (comma separated)', 'onespaceai-theme3'),
        'description' => __('Example: 12,45,67', 'onespaceai-theme3'),
        'section' => 'sidebar_settings_section',
        'type' => 'text',
    ));

    /* ========== RECENT COMMENTS WIDGET ========== */
    $wp_customize->add_setting('sidebar_recent_comments_show', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('sidebar_recent_comments_show', array(
        'label' => __('Show Recent Comments Widget', 'onespaceai-theme3'),
        'section' => 'sidebar_settings_section',
        'type' => 'checkbox',
    ));

    // Recent Comments Title
    $wp_customize->add_setting('sidebar_recent_comments_title', array(
        'default' => 'Recent Comments',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('sidebar_recent_comments_title', array(
        'label' => __('Recent Comments Title', 'onespaceai-theme3'),
        'section' => 'sidebar_settings_section',
        'type' => 'text',
    ));

    // Number of Recent Comments
    $wp_customize->add_setting('sidebar_recent_comments_count', array(
        'default' => 5,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('sidebar_recent_comments_count', array(
        'label' => __('Number of Recent Comments', 'onespaceai-theme3'),
        'section' => 'sidebar_settings_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 1,
            'max' => 20,
            'step' => 1,
        ),
    ));

    /* ========== CATEGORIES WIDGET ========== */
    $wp_customize->add_setting('sidebar_categories_show', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('sidebar_categories_show', array(
        'label' => __('Show Categories Widget', 'onespaceai-theme3'),
        'section' => 'sidebar_settings_section',
        'type' => 'checkbox',
    ));

    // Categories Title
    $wp_customize->add_setting('sidebar_categories_title', array(
        'default' => 'Categories',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('sidebar_categories_title', array(
        'label' => __('Categories Title', 'onespaceai-theme3'),
        'section' => 'sidebar_settings_section',
        'type' => 'text',
    ));

    // Number of Categories
    $wp_customize->add_setting('sidebar_categories_count', array(
        'default' => 0,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('sidebar_categories_count', array(
        'label' => __('Number of Categories (0 for all)', 'onespaceai-theme3'),
        'section' => 'sidebar_settings_section',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 0,
            'max' => 50,
            'step' => 1,
        ),
    ));

    // Show Category Post Count
    $wp_customize->add_setting('sidebar_categories_show_count', array(
        'default' => true,
        'sanitize_callback' => 'absint',
    ));
    $wp_customize->add_control('sidebar_categories_show_count', array(
        'label' => __('Show Post Count in Categories', 'onespaceai-theme3'),
        'section' => 'sidebar_settings_section',
        'type' => 'checkbox',
    ));

    // Categories Order By
    $wp_customize->add_setting('sidebar_categories_orderby', array(
        'default' => 'name',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('sidebar_categories_orderby', array(
        'label' => __('Order Categories By', 'onespaceai-theme3'),
        'section' => 'sidebar_settings_section',
        'type' => 'select',
        'choices' => array(
            'name' => __('Name', 'onespaceai-theme3'),
            'count' => __('Post Count', 'onespaceai-theme3'),
            'ID' => __('ID', 'onespaceai-theme3'),
        ),
    ));
}
add_action('customize_register', 'onespace_sidebar_customizer');

// Get Sidebar Recent Posts Query
function onespace_get_sidebar_posts_query() {
    $count = get_theme_mod('sidebar_recent_posts_count', 5);
    $type = get_theme_mod('sidebar_recent_posts_type', 'latest');
    
    $args = array(
        'posts_per_page' => $count,
        'ignore_sticky_posts' => 1,
    );
    
    if ($type === 'by_date') {
        $args['orderby'] = 'date';
        $args['order'] = 'DESC';
    } elseif ($type === 'most_viewed') {
        $args['meta_key'] = 'onespace_post_views';
        $args['orderby'] = 'meta_value_num';
        $args['order'] = 'DESC';
    } elseif ($type === 'custom') {
        $custom_ids = get_theme_mod('sidebar_recent_posts_custom', '');
        if (!empty($custom_ids)) {
            $ids = array_map('intval', explode(',', $custom_ids));
            $args['post__in'] = $ids;
            $args['orderby'] = 'post__in';
        }
    }
    
    return new WP_Query($args);
}

