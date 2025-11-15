<footer class="site-footer">
    <div class="footer-container">
        <div class="footer-content">
            <!-- Left Column: Widget Area -->
            <?php if (get_theme_mod('footer_widget_show', true)): ?>
            <div class="footer-widget-area">
                <h3 class="footer-widget-title"><?php echo esc_html(get_theme_mod('footer_widget_title', 'Widget added Title')); ?></h3>
                <ul class="footer-widget-list">
                    <?php for ($i = 1; $i <= 5; $i++): 
                        $item = get_theme_mod("footer_widget_item_{$i}", "Widget add text {$i}");
                        if (!empty($item)):
                    ?>
                        <li><?php echo esc_html($item); ?></li>
                    <?php endif; endfor; ?>
                </ul>
            </div>
            <?php endif; ?>

            <!-- Center Column: Social Media -->
            <?php if (get_theme_mod('footer_social_show', true)): ?>
            <div class="footer-social-area">
                <h3 class="footer-social-title"><?php echo esc_html(get_theme_mod('footer_social_title', 'Follow Me')); ?></h3>
                <div class="footer-social-icons">
                    <?php 
                    $social_icons = array(
                        'facebook' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M9.198 21.5h4v-8.01h3.604l.396-3.98h-4V7.5a1 1 0 0 1 1-1h3v-4h-3a5 5 0 0 0-5 5v2.01h-2l-.396 3.98h2.396v8.01Z"/></svg>',
                        'youtube' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="m10 15 5.19-3L10 9v6m11.56-7.83c.13.47.22 1.1.28 1.9.07.8.1 1.49.1 2.09L22 12c0 2.19-.16 3.8-.44 4.83-.25.9-.83 1.48-1.73 1.73-.47.13-1.33.22-2.65.28-1.3.07-2.49.1-3.59.1L12 19c-4.19 0-6.8-.16-7.83-.44-.9-.25-1.48-.83-1.73-1.73-.13-.47-.22-1.1-.28-1.9-.07-.8-.1-1.49-.1-2.09L2 12c0-2.19.16-3.8.44-4.83.25-.9.83-1.48 1.73-1.73.47-.13 1.33-.22 2.65-.28 1.3-.07 2.49-.1 3.59-.1L12 5c4.19 0 6.8.16 7.83.44.9.25 1.48.83 1.73 1.73Z"/></svg>',
                        'instagram' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M7.8 2h8.4C19.4 2 22 4.6 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8C4.6 22 2 19.4 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2m-.2 2A3.6 3.6 0 0 0 4 7.6v8.8C4 18.39 5.61 20 7.6 20h8.8a3.6 3.6 0 0 0 3.6-3.6V7.6C20 5.61 18.39 4 16.4 4H7.6m9.65 1.5a1.25 1.25 0 0 1 1.25 1.25A1.25 1.25 0 0 1 17.25 8 1.25 1.25 0 0 1 16 6.75a1.25 1.25 0 0 1 1.25-1.25M12 7a5 5 0 0 1 5 5 5 5 0 0 1-5 5 5 5 0 0 1-5-5 5 5 0 0 1 5-5m0 2a3 3 0 0 0-3 3 3 3 0 0 0 3 3 3 3 0 0 0 3-3 3 3 0 0 0-3-3Z"/></svg>',
                        'linkedin' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.32 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.79M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77Z"/></svg>',
                        'whatsapp' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m.01 1.67c2.2 0 4.26.86 5.82 2.42a8.225 8.225 0 0 1 2.41 5.83c0 4.54-3.7 8.23-8.24 8.23-1.48 0-2.93-.39-4.19-1.15l-.3-.17-3.12.82.83-3.04-.2-.32a8.188 8.188 0 0 1-1.26-4.38c.01-4.54 3.7-8.24 8.25-8.24M8.53 7.33c-.16 0-.43.06-.66.31-.22.25-.87.86-.87 2.07 0 1.22.89 2.39 1 2.56.14.17 1.76 2.67 4.25 3.73.59.27 1.05.42 1.41.53.59.19 1.13.16 1.56.1.48-.07 1.46-.6 1.67-1.18.21-.58.21-1.07.15-1.18-.07-.1-.23-.16-.48-.27-.25-.14-1.47-.74-1.69-.82-.23-.08-.37-.12-.56.12-.16.25-.64.81-.78.97-.15.17-.29.19-.53.07-.26-.13-1.06-.39-2-1.23-.74-.66-1.23-1.47-1.38-1.72-.12-.24-.01-.39.11-.5.11-.11.27-.29.37-.44.13-.14.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.11-.56-1.35-.77-1.84-.2-.48-.4-.42-.56-.43-.14 0-.3-.01-.47-.01Z"/></svg>'
                    );
                    foreach ($social_icons as $network => $icon):
                        if (get_theme_mod("footer_social_{$network}_show", true)):
                            $url = get_theme_mod("footer_social_{$network}_url", '#');
                    ?>
                        <a href="<?php echo esc_url($url); ?>" class="social-icon <?php echo esc_attr($network); ?>" aria-label="<?php echo esc_attr(ucfirst($network)); ?>"><?php echo $icon; ?></a>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Right Column: Newsletter -->
            <?php if (get_theme_mod('footer_newsletter_show', true)): ?>
            <div class="footer-newsletter-area">
                <h3 class="footer-newsletter-title">
                    <span class="newsletter-icon"><?php echo esc_html(get_theme_mod('footer_newsletter_icon', '📧')); ?></span> 
                    <?php echo esc_html(get_theme_mod('footer_newsletter_title', 'Join Our Newsletter')); ?>
                </h3>
                <form class="footer-newsletter-form" action="#" method="post">
                    <input type="email" name="newsletter_email" placeholder="<?php echo esc_attr(get_theme_mod('footer_newsletter_placeholder', 'Enter Your email address')); ?>" required class="newsletter-input" />
                    <button type="submit" class="newsletter-submit"><?php echo esc_html(get_theme_mod('footer_newsletter_button_text', 'Subscribe Now')); ?></button>
                </form>
            </div>
            <?php endif; ?>
        </div>

        <!-- Footer Bottom Links -->
        <div class="footer-bottom">
            <?php if (get_theme_mod('footer_links_show', true)): ?>
            <div class="footer-links">
                <?php for ($i = 1; $i <= 3; $i++): 
                    if (get_theme_mod("footer_link_{$i}_show", true)):
                        $text = get_theme_mod("footer_link_{$i}_text", '');
                        $url = get_theme_mod("footer_link_{$i}_url", '#');
                        if (!empty($text)):
                ?>
                    <a href="<?php echo esc_url($url); ?>"><?php echo esc_html($text); ?></a>
                <?php 
                        endif;
                    endif;
                endfor; ?>
            </div>
            <?php endif; ?>
            
            <?php if (get_theme_mod('footer_copyright_show', true)): ?>
            <div class="footer-copyright">
                <p>&copy; <?php echo date("Y"); ?> <?php echo esc_html(get_theme_mod('footer_copyright_text', 'OneSpace AI • All rights reserved.')); ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
