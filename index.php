<?php get_header(); ?>

<main>
    <!-- HERO / BANNER (Improved) -->
    <div class="banner-container">
        <section class="banner" data-animation="<?php echo esc_attr(get_theme_mod('banner_animation', 'slide-left')); ?>" data-auto-slide="<?php echo get_theme_mod('banner_auto_slide', true) ? 'true' : 'false'; ?>" data-interval="<?php echo esc_attr(get_theme_mod('banner_slide_interval', 5000)); ?>">
            <div id="bannerSlider" class="banner-slider">
                <?php 
                $banner = onespace_get_banner_query();
                $bIndex = 0;
                $show_avatar = get_theme_mod('banner_show_avatar', true);
                $show_date = get_theme_mod('banner_show_date', true);
                
                if ($banner->have_posts()) : while ($banner->have_posts()) : $banner->the_post(); $bIndex++; ?>
                    <article class="banner-slide<?php echo $bIndex===1 ? ' active' : ''; ?>">
                        <div class="banner-aside">
                            <div class="banner-title-wrap">
                                <h2 class="banner-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                            </div>
                            <div class="banner-meta">
                                <?php echo onespace_render_post_meta(get_the_ID(), [
                                    'show_author'=>$show_avatar,
                                    'show_date'=>$show_date,
                                    'show_updated'=>false,
                                    'show_views'=>false,
                                    'show_read'=>false,
                                    'show_comments'=>false
                                ]); ?>
                            </div>
                        </div>
                        <div class="banner-media">
                            <?php if (has_post_thumbnail()) { 
                                the_post_thumbnail('hero-large'); 
                            } else { ?>
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/images/default-picture.png" alt="Default Banner" class="default-banner-image">
                            <?php } ?>
                        </div>
                    </article>
                <?php endwhile; wp_reset_postdata(); endif; ?>
            </div>
            <button class="banner-arrow prev" aria-label="Previous"></button>
            <button class="banner-arrow next" aria-label="Next"></button>
        </section>
    </div>

    <div class="content-container">
        <div class="content-grid">
        <!-- POSTS GRID -->
        <section class="posts-grid">
            <?php 
            // Get customizer settings for card meta display
            $show_avatar = get_theme_mod('card_show_avatar', false);
            $show_author = get_theme_mod('card_show_author_name', false);
            $show_date = get_theme_mod('card_show_date', true);
            $show_views = get_theme_mod('card_show_views', true);
            $show_read = get_theme_mod('card_show_read_time', true);
            $show_comments = get_theme_mod('card_show_comments', true);
            
            if (have_posts()) : while (have_posts()) : the_post(); ?>
                <article <?php post_class('post-card'); ?>>
                    <a class="card-media" href="<?php the_permalink(); ?>">
                        <?php if (has_post_thumbnail()) { 
                            the_post_thumbnail('card-thumb'); 
                        } else { ?>
                            <img src="<?php echo get_template_directory_uri(); ?>/assets/images/default-picture.png" alt="Default Thumbnail" class="default-thumbnail">
                        <?php } ?>
                    </a>
                    <div class="card-body">
                        <h3 class="card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                        <div class="card-meta">
                            <?php echo onespace_render_post_meta(get_the_ID(), [
                                'show_author'=>$show_author,
                                'show_date'=>$show_date,
                                'show_updated'=>false,
                                'show_views'=>$show_views,
                                'show_read'=>$show_read,
                                'show_comments'=>$show_comments
                            ]); ?>
                        </div>
                        <p class="card-excerpt"><?php echo wp_trim_words(get_the_excerpt(), 24); ?></p>
                        <a class="card-read" href="<?php the_permalink(); ?>">Read More…</a>
                    </div>
                </article>
            <?php endwhile; else: ?>
                <p>No posts found.</p>
            <?php endif; ?>
            
            <!-- PAGINATION -->
            <?php
            $pagination = paginate_links([
                'total'     => $wp_query->max_num_pages,
                'current'   => max(1, get_query_var('paged')),
                'prev_text' => '← Previous',
                'next_text' => 'Next →',
                'type'      => 'array',
                'mid_size'  => 2
            ]);
            
            if ($pagination) {
                echo '<nav class="pagination" aria-label="Pagination">';
                echo '<ul class="pagination-list">';
                foreach ($pagination as $page) {
                    echo '<li>' . $page . '</li>';
                }
                echo '</ul>';
                echo '</nav>';
            }
            ?>
        </section>

        <!-- RIGHT SIDEBAR -->
        <aside class="sidebar">
            <?php if (get_theme_mod('sidebar_widgets_show', true) && is_active_sidebar('primary-sidebar')) { 
                dynamic_sidebar('primary-sidebar'); 
            } ?>

            <?php if (get_theme_mod('sidebar_recent_posts_show', true)): ?>
            <section class="widget widget_recent_posts">
                <h3 class="widget-title"><?php echo esc_html(get_theme_mod('sidebar_recent_posts_title', 'Recent Posts')); ?></h3>
                <ul class="widget-list">
                    <?php
                    $rp = onespace_get_sidebar_posts_query();
                    while ($rp->have_posts()) : $rp->the_post(); ?>
                        <li>
                            <?php if (has_post_thumbnail()) : ?>
                                <?php the_post_thumbnail('thumbnail'); ?>
                            <?php else : ?>
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/images/default-picture.png" alt="Default Thumbnail" class="default-thumbnail-small">
                            <?php endif; ?>
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </li>
                    <?php endwhile; wp_reset_postdata(); ?>
                </ul>
            </section>
            <?php endif; ?>

            <?php if (get_theme_mod('sidebar_recent_comments_show', true)): ?>
            <section class="widget widget_recent_comments">
                <h3 class="widget-title"><?php echo esc_html(get_theme_mod('sidebar_recent_comments_title', 'Recent Comments')); ?></h3>
                <ul class="widget-list">
                    <?php
                    $comments_count = get_theme_mod('sidebar_recent_comments_count', 5);
                    $comments = get_comments(['number' => $comments_count, 'status' => 'approve']);
                    foreach ($comments as $c) {
                        $avatar = get_avatar($c, 40, '', '', ['class' => 'comment-author-avatar']);
                        echo '<li>';
                        echo $avatar;
                        echo '<div class="comment-content">';
                        echo '<div class="comment-author">' . esc_html(get_comment_author($c)) . '</div>';
                        echo '<a href="' . esc_url(get_comment_link($c)) . '">' . get_the_title($c->comment_post_ID) . '</a>';
                        echo '</div>';
                        echo '</li>';
                    }
                    ?>
                </ul>
            </section>
            <?php endif; ?>

            <?php if (get_theme_mod('sidebar_categories_show', true)): ?>
            <section class="widget widget_categories">
                <h3 class="widget-title"><?php echo esc_html(get_theme_mod('sidebar_categories_title', 'Categories')); ?></h3>
                <ul class="widget-list">
                    <?php 
                    $cat_args = array(
                        'title_li' => '', 
                        'show_count' => get_theme_mod('sidebar_categories_show_count', true),
                        'orderby' => get_theme_mod('sidebar_categories_orderby', 'name'),
                        'order' => 'ASC',
                    );
                    
                    $cat_count = get_theme_mod('sidebar_categories_count', 0);
                    if ($cat_count > 0) {
                        $cat_args['number'] = $cat_count;
                    }
                    
                    wp_list_categories($cat_args); 
                    ?>
                </ul>
            </section>
            <?php endif; ?>
        </aside>
        </div>
    </div>
</main>

<?php get_footer(); ?>
