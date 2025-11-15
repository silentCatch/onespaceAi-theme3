<?php get_header(); ?>

<main>
    <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
        
        <!-- CONTENT AREA -->
        <div class="single-content-container">
            <div class="single-content-wrapper">
                <!-- MAIN CONTENT -->
                <article class="single-article">
                    <!-- TITLE -->
                    <h1 class="single-title"><?php the_title(); ?></h1>
                    
                    <!-- FEATURED IMAGE -->
                    <?php if (has_post_thumbnail()) : ?>
                        <div class="single-featured-image">
                            <?php the_post_thumbnail('full'); ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- META INFO -->
                    <div class="single-meta">
                        <?php echo onespace_render_post_meta(get_the_ID(), ['show_author'=>true,'show_date'=>true,'show_updated'=>true,'show_views'=>true,'show_read'=>true]); ?>
                    </div>
                    
                    <!-- ARTICLE CONTENT -->
                    <div class="article-content">
                        <?php the_content(); ?>
                    </div>

                    <!-- TAGS -->
                    <?php if (has_tag()) : ?>
                        <div class="post-tags">
                            <h3 class="tags-title">Tags:</h3>
                            <div class="tags-list">
                                <?php
                                $tags = get_the_tags();
                                foreach ($tags as $tag) {
                                    echo '<a href="' . get_tag_link($tag->term_id) . '" class="tag-badge">#' . $tag->name . '</a>';
                                }
                                ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- ABOUT AUTHOR -->
                    <div class="about-author">
                        <h3 class="about-author-title">About <?php the_author(); ?></h3>
                        <div class="about-author-content">
                            <?php echo get_avatar(get_the_author_meta('ID'), 80); ?>
                            <p class="author-bio"><?php echo get_the_author_meta('description') ?: 'Hi I\'m ' . get_the_author() . ' from West Bengal. Driven by my passion for AI and new technologies, I started this blog. Here, you\'ll find practical tips to earn money from home, honest tool reviews, and easy-to-follow tutorials.'; ?></p>
                        </div>
                    </div>

                    <!-- COMMENT FORM -->
                    <div class="comment-section">
                        <h3 class="comment-title">Leave a Comment</h3>
                        <form action="<?php echo site_url('/wp-comments-post.php'); ?>" method="post" id="commentform" class="comment-form">
                            <p class="comment-form-cookies-consent comment-form-top">
                                <input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes" />
                                <label for="wp-comment-cookies-consent">I agree to the terms and privacy policy.</label>
                            </p>
                            
                            <p class="comment-form-comment">
                                <label for="comment">Comment <span class="required">*</span></label>
                                <textarea id="comment" name="comment" rows="8" required placeholder="Share your thoughts ..."></textarea>
                            </p>
                            
                            <div class="name-email-row">
                                <p class="comment-form-author">
                                    <label for="author">Name <span class="required">*</span></label>
                                    <input id="author" name="author" type="text" required placeholder="Enter your Name" value="<?php echo esc_attr(wp_get_current_user()->display_name); ?>" />
                                </p>
                                
                                <p class="comment-form-email">
                                    <label for="email">Email <span class="required">*</span></label>
                                    <input id="email" name="email" type="email" required placeholder="Enter your email" value="<?php echo esc_attr(wp_get_current_user()->user_email); ?>" />
                                </p>
                            </div>
                            
                            <p class="comment-form-url">
                                <label for="url">Website</label>
                                <input id="url" name="url" type="url" placeholder="If you own a website enter here" value="<?php echo esc_attr(wp_get_current_user()->user_url); ?>" />
                            </p>
                            
                            <p class="comment-form-cookies-consent comment-form-bottom">
                                <input id="wp-comment-cookies-save" name="wp-comment-cookies-save" type="checkbox" value="yes" />
                                <label for="wp-comment-cookies-save">Save my name, email, and website in this browser for the next time I comment.</label>
                            </p>
                            
                            <p class="form-submit">
                                <input name="submit" type="submit" id="submit" class="submit-btn" value="Post Comment" />
                                <input type="hidden" name="comment_post_ID" value="<?php echo get_the_ID(); ?>" id="comment_post_ID" />
                                <input type="hidden" name="comment_parent" id="comment_parent" value="0" />
                            </p>
                            <?php wp_nonce_field('unfiltered-html-comment', '_wp_unfiltered_html_comment', false); ?>
                        </form>
                    </div>

                    <!-- PREV/NEXT POSTS -->
                    <div class="post-navigation">
                        <?php
                        $prev_post = get_previous_post();
                        $next_post = get_next_post();
                        ?>
                        
                        <?php if ($prev_post) : ?>
                            <div class="nav-post nav-prev">
                                <a href="<?php echo get_permalink($prev_post); ?>">
                                    <?php if (has_post_thumbnail($prev_post->ID)) : ?>
                                        <?php echo get_the_post_thumbnail($prev_post->ID, 'thumbnail'); ?>
                                    <?php endif; ?>
                                    <div class="nav-post-content">
                                        <span class="nav-label">←--- Previous Post</span>
                                        <h4 class="nav-post-title"><?php echo get_the_title($prev_post); ?></h4>
                                    </div>
                                </a>
                            </div>
                        <?php endif; ?>

                        <?php if ($next_post) : ?>
                            <div class="nav-post nav-next">
                                <a href="<?php echo get_permalink($next_post); ?>">
                                    <div class="nav-post-content">
                                        <span class="nav-label">Next Post ----></span>
                                        <h4 class="nav-post-title"><?php echo get_the_title($next_post); ?></h4>
                                    </div>
                                    <?php if (has_post_thumbnail($next_post->ID)) : ?>
                                        <?php echo get_the_post_thumbnail($next_post->ID, 'thumbnail'); ?>
                                    <?php endif; ?>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- CTA BUTTON -->
                    <div class="single-cta">
                        <a href="#" class="cta-button">To Experience Powerfull Tools visit cutcompress...</a>
                    </div>

                </article>

                <!-- SIDEBAR -->
                <aside class="single-sidebar">
                    <section class="widget widget_recent_posts">
                        <h3 class="widget-title">Recent Posts</h3>
                        <ul class="widget-list">
                            <?php
                            $rp = new WP_Query(['posts_per_page' => 5]);
                            while ($rp->have_posts()) : $rp->the_post(); ?>
                                <li>
                                    <?php if (has_post_thumbnail()) : ?>
                                        <?php the_post_thumbnail('thumbnail'); ?>
                                    <?php endif; ?>
                                    <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                </li>
                            <?php endwhile; wp_reset_postdata(); ?>
                        </ul>
                    </section>

                    <section class="widget widget_recent_comments">
                        <h3 class="widget-title">Recent Comments</h3>
                        <ul class="widget-list">
                            <?php
                            $comments = get_comments(['number' => 5, 'status' => 'approve']);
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

                    <section class="widget widget_categories">
                        <h3 class="widget-title">Categories</h3>
                        <ul class="widget-list">
                            <?php wp_list_categories(['title_li' => '', 'show_count' => true]); ?>
                        </ul>
                    </section>
                </aside>
            </div>
        </div>

    <?php endwhile; endif; ?>
</main>

<?php get_footer(); ?>
