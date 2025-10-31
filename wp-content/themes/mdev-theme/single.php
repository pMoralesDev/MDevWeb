<?php
get_header();

if (have_posts()) :
    while (have_posts()) :
        the_post();
        ?>
        <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
            <header class="entry-header">
                <h1 class="entry-title"><?php the_title(); ?></h1>
                <p class="entry-meta">
                    <?php esc_html_e('Publicado el', 'mdev-theme'); ?>
                    <?php echo esc_html(get_the_date()); ?>
                </p>
            </header>
            <div class="entry-content">
                <?php the_content(); ?>
            </div>
            <footer class="entry-footer">
                <?php the_tags('<span class="tags-links">', ', ', '</span>'); ?>
            </footer>
        </article>
        <?php

        the_post_navigation();
    endwhile;
else :
    ?>
    <p><?php esc_html_e('La publicación no está disponible.', 'mdev-theme'); ?></p>
    <?php
endif;

get_footer();
