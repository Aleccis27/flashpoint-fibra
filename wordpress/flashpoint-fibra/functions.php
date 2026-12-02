<?php
/**
 * FlashPoint Fibra - Tema corporativo WordPress.
 * - Contenido de páginas versionado (se sincroniza al cambiar FP_CONTENT_VERSION).
 * - Planes leídos desde MariaDB (base `flashpoint`, la misma del Portal PICE).
 * - Formulario de contacto que guarda solicitudes en MariaDB (tabla `contactos`).
 */
if (!defined('ABSPATH')) {
    exit;
}

define('FP_VERSION', '2.0.0');
define('FP_CONTENT_VERSION', '2026-11-28.1');
define('FP_DB_CONFIG', '/etc/flashpoint/db.php');

/* ------------------------------------------------ Acceso por varias redes */

/**
 * El sitio se abre desde la red VMware (10.10.10.128) y desde la VPN Tailscale
 * (100.116.192.53, p. ej. un celular). WordPress usa el host con que se entró,
 * solo si es uno de confianza; cualquier otro conserva la URL configurada.
 */
function fp_host_actual() {
    $permitidos = array('10.10.10.128', '100.116.192.53', 'flashpoint-srv');
    $host = isset($_SERVER['HTTP_HOST']) ? strtolower(preg_replace('/:\d+$/', '', (string) $_SERVER['HTTP_HOST'])) : '';
    return in_array($host, $permitidos, true) ? $host : null;
}

function fp_url_por_host($url) {
    $host = fp_host_actual();
    return $host ? preg_replace('#^https?://[^/]+#', 'http://' . $host, (string) $url) : $url;
}
foreach (array('option_home', 'option_siteurl', 'content_url', 'plugins_url', 'theme_root_uri',
    'template_directory_uri', 'stylesheet_directory_uri', 'stylesheet_uri') as $fp_filtro) {
    add_filter($fp_filtro, 'fp_url_por_host');
}

/* ---------------------------------------------------------------- Básico */

function fp_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('responsive-embeds');
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script'));
    register_nav_menus(array('primary' => 'Navegación principal'));
}
add_action('after_setup_theme', 'fp_setup');

function fp_assets() {
    $uri = get_template_directory_uri();
    wp_enqueue_style('fp-main', $uri . '/assets/css/main.css', array(), FP_VERSION);
    wp_enqueue_style('fp-brand', $uri . '/assets/css/flashpoint.css', array('fp-main'), FP_VERSION);
    wp_enqueue_script('fp-main', $uri . '/assets/js/main.js', array(), FP_VERSION, true);
}
add_action('wp_enqueue_scripts', 'fp_assets');

function fp_body_classes($classes) {
    if (is_page()) {
        $page = get_queried_object();
        if ($page && !empty($page->post_name)) {
            $classes[] = 'page-slug-' . sanitize_html_class($page->post_name);
        }
    }
    return $classes;
}
add_filter('body_class', 'fp_body_classes');

function fp_portal_url() {
    $parts = wp_parse_url(home_url('/'));
    if (empty($parts['host'])) {
        return '/portal/';
    }
    $scheme = !empty($parts['scheme']) ? $parts['scheme'] : (is_ssl() ? 'https' : 'http');
    $port = !empty($parts['port']) ? ':' . (int) $parts['port'] : '';
    return esc_url_raw($scheme . '://' . $parts['host'] . $port . '/portal/');
}

function fp_page_link($slug, $fragment = '') {
    $hash = $fragment ? '#' . ltrim($fragment, '#') : '';
    if ($slug === 'portal-empresarial') {
        return fp_portal_url() . $hash;
    }
    $page = get_page_by_path($slug, OBJECT, 'page');
    return ($page ? get_permalink($page) : home_url('/')) . $hash;
}

/** Reemplaza {{link:slug#fragmento}}, {{portal}} y {{img:archivo}} en el contenido. */
function fp_expand_placeholders($content) {
    $content = preg_replace_callback('/\{\{link:([a-z0-9\-]+)(?:#([a-z0-9\-]+))?\}\}/', function ($m) {
        return esc_url(fp_page_link($m[1], $m[2] ?? ''));
    }, $content);
    $content = str_replace('{{portal}}', esc_url(fp_portal_url()), $content);
    $content = preg_replace_callback('/\{\{img:([a-z0-9\-\.]+)\}\}/', function ($m) {
        return esc_url(get_template_directory_uri() . '/assets/images/' . $m[1]);
    }, $content);
    return fp_whatsapp_links($content);
}

/* ------------------------------------------------------- WhatsApp */

/** Números de contacto (formato internacional sin "+") y a quién pertenecen. */
function fp_whatsapp_contactos() {
    return array('593962866960' => 'Alexis', '593998693955' => 'Andrés');
}

/** Enlace de WhatsApp con el mensaje de interés ya escrito. */
function fp_whatsapp_url($numero) {
    $contactos = fp_whatsapp_contactos();
    $nombre = $contactos[$numero] ?? '';
    $mensaje = 'Hola' . ($nombre ? ' ' . $nombre : '') . ', estoy interesado en los servicios de FlashPoint Fibra. '
        . '¿Me puede dar más información sobre los planes de internet por fibra óptica y la cobertura en mi sector?';
    return 'https://wa.me/' . $numero . '?text=' . rawurlencode($mensaje);
}

/** Atributos completos del enlace: abre WhatsApp en otra pestaña. */
function fp_whatsapp_attrs($numero) {
    return 'href="' . esc_url(fp_whatsapp_url($numero)) . '" target="_blank" rel="noopener" class="fp-wa" title="Escribir por WhatsApp"';
}

/** Convierte los enlaces tel: de los números de contacto en enlaces de WhatsApp. */
function fp_whatsapp_links($html) {
    return preg_replace_callback('/href="tel:\+(\d+)"/', function ($m) {
        return isset(fp_whatsapp_contactos()[$m[1]]) ? fp_whatsapp_attrs($m[1]) : $m[0];
    }, $html);
}
add_filter('the_content', 'fp_expand_placeholders', 9);
// Las páginas se escriben como HTML completo: sin párrafos automáticos.
remove_filter('the_content', 'wpautop');

function fp_menu_portal_class($items) {
    foreach ($items as $item) {
        if ($item->object === 'page' && get_post_field('post_name', (int) $item->object_id) === 'portal-empresarial') {
            $item->url = fp_portal_url();
            $item->classes[] = 'menu-portal';
        }
    }
    return $items;
}
add_filter('wp_nav_menu_objects', 'fp_menu_portal_class');

function fp_redirect_portal_page() {
    if (is_page('portal-empresarial')) {
        wp_redirect(fp_portal_url());
        exit;
    }
}
add_action('template_redirect', 'fp_redirect_portal_page');

function fp_fallback_menu() {
    echo '<ul class="nav-list">';
    foreach (fp_pages() as $slug => $page) {
        $class = $slug === 'portal-empresarial' ? ' class="menu-portal"' : '';
        echo '<li' . $class . '><a href="' . esc_url(fp_page_link($slug)) . '">' . esc_html($page['menu']) . '</a></li>';
    }
    echo '</ul>';
}

/* ------------------------------------------------------- Base de datos */

function fp_db() {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (!is_readable(FP_DB_CONFIG)) {
        return null;
    }
    try {
        $c = require FP_DB_CONFIG;
        $pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ));
    } catch (Throwable $e) {
        $pdo = null;
    }
    return $pdo;
}

/* ------------------------------------------------- Shortcode: planes */

function fp_planes_shortcode($atts) {
    $atts = shortcode_atts(array('segmento' => ''), $atts);
    $planes = array();
    $pdo = fp_db();
    if ($pdo) {
        try {
            $sql = 'SELECT nombre, bajada_mbps, subida_mbps, precio, segmento FROM planes WHERE activo = 1';
            $params = array();
            if ($atts['segmento'] !== '') {
                $segs = array_filter(array_map('trim', explode(',', $atts['segmento'])));
                $sql .= ' AND segmento IN (' . implode(',', array_fill(0, count($segs), '?')) . ')';
                $params = array_values($segs);
            }
            $stmt = $pdo->prepare($sql . ' ORDER BY precio');
            $stmt->execute($params);
            $planes = $stmt->fetchAll();
        } catch (Throwable $e) {
            $planes = array();
        }
    }
    if (!$planes) {
        return '<p class="notice error">Los planes no están disponibles en este momento. <a href="' . esc_url(fp_page_link('contacto')) . '">Contáctenos</a>.</p>';
    }
    $extras = array(
        'hogar' => array('Router WiFi 6 incluido', 'Instalación en 48 h', 'Sin cláusula de permanencia'),
        'pyme' => array('Velocidad simétrica', 'IP pública fija', '2 extensiones de telefonía IP', 'Soporte prioritario'),
        'empresa' => array('Canal dedicado 1:1', 'SLA 99,7 %', 'Monitoreo NOC 24/7', 'Troncal SIP opcional'),
    );
    $mejor = 'Destello';
    ob_start();
    echo '<div class="plans">';
    foreach ($planes as $p) {
        $featured = stripos($p['nombre'], $mejor) !== false;
        echo '<article class="plan' . ($featured ? ' plan-featured' : '') . '">';
        if ($featured) {
            echo '<span class="plan-badge">Más elegido</span>';
        }
        echo '<span class="plan-seg">' . esc_html(ucfirst($p['segmento'])) . '</span>';
        echo '<h3>' . esc_html($p['nombre']) . '</h3>';
        echo '<p class="plan-speed"><strong>' . (int) $p['bajada_mbps'] . '</strong> Mbps<small>Subida ' . (int) $p['subida_mbps'] . ' Mbps</small></p>';
        echo '<p class="plan-price">$' . esc_html(number_format((float) $p['precio'], 2)) . '<small>/mes + IVA</small></p>';
        echo '<ul class="check-list">';
        foreach ($extras[$p['segmento']] ?? array() as $x) {
            echo '<li>' . esc_html($x) . '</li>';
        }
        echo '</ul>';
        echo '<a class="btn ' . ($featured ? 'btn-primary' : 'btn-outline') . '" href="' . esc_url(add_query_arg('plan', rawurlencode($p['nombre']), fp_page_link('contacto')) . '#contacto-form') . '">Lo quiero</a>';
        echo '</article>';
    }
    echo '</div><p class="plans-note">Precios y velocidades consultados en tiempo real desde la base de datos de FlashPoint (MariaDB).</p>';
    return ob_get_clean();
}
add_shortcode('fp_planes', 'fp_planes_shortcode');

/* ----------------------------------------- Shortcode: formulario contacto */

function fp_contact_services() {
    return array(
        'Internet Hogar', 'Internet Pyme', 'Internet dedicado empresarial', 'Telefonía IP',
        'Redes y WiFi empresarial', 'Consulta de cobertura', 'Soporte técnico', 'Otro',
    );
}

function fp_contact_form() {
    $state = isset($_GET['contacto']) ? sanitize_key(wp_unslash($_GET['contacto'])) : '';
    $messages = array(
        'enviado' => array('success', '¡Gracias! Recibimos su solicitud. Un asesor de FlashPoint le contactará en menos de 24 horas.'),
        'datos' => array('error', 'Revise los datos: nombre, correo válido y un mensaje de al menos 10 caracteres son obligatorios. El teléfono debe tener formato ecuatoriano.'),
        'limite' => array('error', 'Ha enviado varias solicitudes en poco tiempo. Intente nuevamente en unos minutos.'),
        'error' => array('error', 'No se pudo registrar su solicitud. Escríbanos a contacto@flashpointfibra.ec.'),
    );
    $plan = isset($_GET['plan']) ? sanitize_text_field(wp_unslash($_GET['plan'])) : '';
    ob_start();
    if (isset($messages[$state])) {
        printf('<div class="notice %s" role="status">%s</div>', esc_attr($messages[$state][0]), esc_html($messages[$state][1]));
    }
    ?>
    <form id="contacto-form" class="contact-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="fp_contact">
        <?php wp_nonce_field('fp_contact_submit', 'fp_nonce'); ?>
        <div class="hp-field" aria-hidden="true"><label>Sitio web<input name="website" type="text" tabindex="-1" autocomplete="off"></label></div>
        <label>Nombre completo<input name="nombre" type="text" required minlength="3" maxlength="100" autocomplete="name"></label>
        <label>Correo electrónico<input name="email" type="email" required maxlength="120" autocomplete="email"></label>
        <label>Teléfono<input name="telefono" type="tel" maxlength="10" pattern="0[2-9][0-9]{7,8}" placeholder="09XXXXXXXX" autocomplete="tel"></label>
        <label>Sector / barrio<input name="sector" type="text" maxlength="80" placeholder="Ej. Ficoa, Huachi Chico"></label>
        <label class="full">Servicio de interés
            <select name="servicio">
                <?php foreach (fp_contact_services() as $s) : ?>
                    <option <?php selected($plan !== '' && $s === 'Internet Hogar'); ?>><?php echo esc_html($s); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="full">Mensaje<textarea name="mensaje" rows="5" required minlength="10" maxlength="2000"><?php echo $plan !== '' ? esc_textarea('Me interesa el plan ' . $plan . '. ') : ''; ?></textarea></label>
        <button class="btn btn-primary" type="submit">Enviar solicitud</button>
    </form>
    <?php
    return ob_get_clean();
}
add_shortcode('fp_contacto', 'fp_contact_form');

function fp_handle_contact() {
    $back = function ($state) {
        wp_redirect(add_query_arg('contacto', $state, fp_page_link('contacto')) . '#contacto-form');
        exit;
    };
    if (!isset($_POST['fp_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['fp_nonce'])), 'fp_contact_submit')) {
        $back('error');
    }
    // Trampa anti-spam: los bots suelen llenar el campo oculto
    if (!empty($_POST['website'])) {
        $back('enviado');
    }
    $nombre = sanitize_text_field(wp_unslash($_POST['nombre'] ?? ''));
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    $telefono = preg_replace('/\D/', '', (string) wp_unslash($_POST['telefono'] ?? ''));
    $sector = sanitize_text_field(wp_unslash($_POST['sector'] ?? ''));
    $servicio = sanitize_text_field(wp_unslash($_POST['servicio'] ?? ''));
    $mensaje = sanitize_textarea_field(wp_unslash($_POST['mensaje'] ?? ''));

    $valido = mb_strlen($nombre) >= 3 && mb_strlen($nombre) <= 100
        && is_email($email)
        && ($telefono === '' || preg_match('/^(09\d{8}|0[2-7]\d{7})$/', $telefono))
        && in_array($servicio, fp_contact_services(), true)
        && mb_strlen($mensaje) >= 10 && mb_strlen($mensaje) <= 2000
        && mb_strlen($sector) <= 80;
    if (!$valido) {
        $back('datos');
    }

    $pdo = fp_db();
    if (!$pdo) {
        $back('error');
    }
    $ip = substr(sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? '')), 0, 45);
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM contactos WHERE ip = ? AND creado > NOW() - INTERVAL 10 MINUTE');
        $stmt->execute(array($ip));
        if ((int) $stmt->fetchColumn() >= 5) {
            $back('limite');
        }
        $stmt = $pdo->prepare('INSERT INTO contactos (nombre, email, telefono, sector, servicio, mensaje, ip) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute(array($nombre, $email, $telefono ?: null, $sector ?: null, $servicio, $mensaje, $ip));
    } catch (Throwable $e) {
        $back('error');
    }
    $back('enviado');
}
add_action('admin_post_nopriv_fp_contact', 'fp_handle_contact');
add_action('admin_post_fp_contact', 'fp_handle_contact');

/* ------------------------------------------------------- Contenido */

require get_template_directory() . '/inc/contenido.php';

/**
 * Sincroniza páginas, menú y datos del sitio cuando cambia FP_CONTENT_VERSION.
 * Reutiliza las páginas existentes (renombra slugs antiguos) para no romper enlaces.
 */
function fp_sync_site() {
    if (get_option('fp_content_version') === FP_CONTENT_VERSION) {
        return;
    }
    // El contenido es del propio tema (confiable): se guarda sin el filtro kses de visitantes.
    kses_remove_filters();
    $ids = array();
    foreach (fp_pages() as $slug => $page) {
        $existing = null;
        foreach (array_merge(array($slug), $page['old_slugs'] ?? array()) as $candidate) {
            $existing = get_page_by_path($candidate, OBJECT, 'page');
            if ($existing) break;
        }
        $data = array(
            'post_title' => $page['title'],
            'post_name' => $slug,
            'post_type' => 'page',
            'post_status' => 'publish',
            'post_content' => $page['content'],
            'menu_order' => count($ids),
        );
        if ($existing) {
            $data['ID'] = $existing->ID;
            $id = wp_update_post(wp_slash($data), true);
        } else {
            $id = wp_insert_post(wp_slash($data), true);
        }
        if (!is_wp_error($id)) {
            $ids[$slug] = (int) $id;
        }
    }
    // Páginas heredadas que ya no forman parte del sitio
    foreach (array('soluciones-iot', 'proyectos') as $legacy) {
        $old = get_page_by_path($legacy, OBJECT, 'page');
        if ($old && !in_array((int) $old->ID, $ids, true)) {
            wp_trash_post($old->ID);
        }
    }
    if (!empty($ids['inicio'])) {
        update_option('show_on_front', 'page');
        update_option('page_on_front', $ids['inicio']);
    }
    update_option('blogname', 'FlashPoint Fibra');
    update_option('blogdescription', 'Internet de fibra óptica en Ambato');

    // Menú principal
    $menu_name = 'Menú principal FlashPoint';
    $menu = wp_get_nav_menu_object($menu_name) ?: wp_get_nav_menu_object('Menú principal NOVATECH');
    $menu_id = $menu ? (int) $menu->term_id : wp_create_nav_menu($menu_name);
    if (!is_wp_error($menu_id)) {
        wp_update_nav_menu_object($menu_id, array('menu-name' => $menu_name));
        foreach ((array) wp_get_nav_menu_items($menu_id) as $item) {
            wp_delete_post($item->ID, true);
        }
        $pos = 1;
        foreach (fp_pages() as $slug => $page) {
            if (!empty($ids[$slug])) {
                wp_update_nav_menu_item($menu_id, 0, array(
                    'menu-item-title' => $page['menu'],
                    'menu-item-object' => 'page',
                    'menu-item-object-id' => $ids[$slug],
                    'menu-item-type' => 'post_type',
                    'menu-item-status' => 'publish',
                    'menu-item-position' => $pos++,
                ));
            }
        }
        $locations = get_theme_mod('nav_menu_locations', array());
        $locations['primary'] = (int) $menu_id;
        set_theme_mod('nav_menu_locations', $locations);
    }
    update_option('fp_content_version', FP_CONTENT_VERSION);
    kses_init();
}
add_action('init', 'fp_sync_site', 20);
