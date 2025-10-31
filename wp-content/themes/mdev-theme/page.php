<?php
get_header();

if (have_posts()) :
    while (have_posts()) :
        the_post();
        ?>
        <article id="page-<?php the_ID(); ?>" <?php post_class(); ?>>
            <header class="entry-header">
                <h1 class="entry-title"><?php the_title(); ?></h1>
            </header>
            <div class="entry-content">
                <?php the_content(); ?>
            </div>
        </article>
        <?php
    endwhile;
else :
    ?>
    <p><?php esc_html_e('No se encontró el contenido solicitado.', 'mdev-theme'); ?></p>
    <?php
endif;

get_footer();
