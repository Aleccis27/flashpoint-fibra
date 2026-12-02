</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="brand footer-brand" href="<?php echo esc_url(home_url('/')); ?>"><span class="brand-mark"><img src="<?php echo esc_url(get_template_directory_uri() . '/assets/images/flashpoint-mark.svg'); ?>" alt="" width="46" height="46"></span><span><strong>FLASHPOINT</strong><small>FIBRA ÓPTICA</small></span></a>
            <p>Internet por fibra óptica hasta el hogar y la empresa. Red propia FTTH, telefonía IP y soporte local en Ambato, Tungurahua.</p>
        </div>
        <div>
            <h2>Servicios</h2>
            <a href="<?php echo esc_url(fp_page_link('servicios', 'hogar')); ?>">Internet Hogar</a>
            <a href="<?php echo esc_url(fp_page_link('servicios', 'pyme')); ?>">Internet Pyme</a>
            <a href="<?php echo esc_url(fp_page_link('soluciones', 'dedicado')); ?>">Internet dedicado</a>
            <a href="<?php echo esc_url(fp_page_link('soluciones', 'telefonia')); ?>">Telefonía IP</a>
            <a href="<?php echo esc_url(fp_page_link('cobertura')); ?>">Cobertura</a>
        </div>
        <div>
            <h2>Contacto</h2>
            <a href="mailto:contacto@flashpointfibra.ec">contacto@flashpointfibra.ec</a>
            <a <?php echo fp_whatsapp_attrs('593962866960'); ?>>Alexis: 0962866960</a>
            <a <?php echo fp_whatsapp_attrs('593998693955'); ?>>Andrés: 0998693955</a>
            <span>Ambato, Ecuador</span>
            <a href="<?php echo esc_url(fp_portal_url()); ?>">Portal empresarial →</a>
        </div>
    </div>
    <div class="container footer-bottom"><span>© <?php echo esc_html(wp_date('Y')); ?> FlashPoint Fibra.</span><span>Proyecto integrador PICE · Comunicaciones Avanzadas</span></div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
