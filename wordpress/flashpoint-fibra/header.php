<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="<?php echo esc_url(get_template_directory_uri() . '/assets/images/flashpoint-mark.svg'); ?>" type="image/svg+xml">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<header class="site-header" id="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="FlashPoint Fibra - Inicio">
            <span class="brand-mark"><img src="<?php echo esc_url(get_template_directory_uri() . '/assets/images/flashpoint-mark.svg'); ?>" alt="" width="46" height="46"></span><span><strong>FLASHPOINT</strong><small>FIBRA ÓPTICA</small></span>
        </a>
        <button class="nav-toggle" aria-expanded="false" aria-controls="primary-nav"><span></span><span></span><span></span><b class="screen-reader-text">Abrir menú</b></button>
        <nav id="primary-nav" class="primary-nav" aria-label="Navegación principal">
            <?php wp_nav_menu(array('theme_location' => 'primary', 'container' => false, 'menu_class' => 'nav-list', 'fallback_cb' => 'fp_fallback_menu')); ?>
        </nav>
    </div>
</header>
<main id="contenido">
