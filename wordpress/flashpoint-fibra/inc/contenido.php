<?php
/**
 * FlashPoint Fibra - Contenido de las páginas del sitio corporativo.
 * Al modificar este archivo, incremente FP_CONTENT_VERSION en functions.php.
 * Marcadores: {{link:slug#ancla}}, {{portal}}, {{img:archivo}}.
 */
if (!defined('ABSPATH')) {
    exit;
}

function fp_pages() {
    return array(
        'inicio' => array('title' => 'Inicio', 'menu' => 'Inicio', 'content' => <<<'HTML'
<section class="hero fp-hero section-dark">
  <div class="container hero-grid">
    <div>
      <span class="eyebrow">Fibra óptica 100 % hasta su casa · Ambato</span>
      <h1>Internet que llega<br><span>como un rayo.</span></h1>
      <p class="lead">FlashPoint Fibra lleva fibra óptica GPON hasta su hogar o negocio con velocidades de hasta 1 Gbps, instalación en 48 horas y soporte local de verdad.</p>
      <div class="actions">
        <a class="btn btn-primary" href="{{link:servicios}}">Ver planes</a>
        <a class="btn btn-ghost" href="{{link:cobertura}}">¿Hay cobertura en mi sector?</a>
      </div>
      <ul class="hero-facts">
        <li><strong>1 Gbps</strong><span>velocidad máxima</span></li>
        <li><strong>48 h</strong><span>instalación</span></li>
        <li><strong>24/7</strong><span>monitoreo NOC</span></li>
      </ul>
    </div>
    <div class="fiber-visual" aria-hidden="true">
      <div class="fiber-line l1"></div><div class="fiber-line l2"></div><div class="fiber-line l3"></div>
      <div class="fiber-core"><img src="{{img:flashpoint-mark.svg}}" alt=""></div>
      <span class="fiber-tag t1">OLT</span><span class="fiber-tag t2">NAP</span><span class="fiber-tag t3">ONT</span>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-heading"><span class="eyebrow">Lo que hacemos</span><h2>Conectividad completa para hogares y empresas</h2><p>Somos un proveedor de servicios de internet (ISP) con red de fibra propia. Diseñamos, construimos y operamos cada tramo: desde la OLT hasta el router de su casa.</p></div>
    <div class="cards four">
      <article class="card"><span class="icon">01</span><h3>Internet Hogar</h3><p>Planes de 300 a 1000 Mbps sobre fibra FTTH, con router WiFi 6 y sin cláusula de permanencia.</p><a href="{{link:servicios#hogar}}">Ver planes hogar →</a></article>
      <article class="card"><span class="icon">02</span><h3>Internet Pyme</h3><p>Velocidad simétrica, IP pública fija y soporte prioritario para negocios que no pueden detenerse.</p><a href="{{link:servicios#pyme}}">Ver planes pyme →</a></article>
      <article class="card"><span class="icon">03</span><h3>Internet dedicado</h3><p>Canal 1:1 con acuerdo de nivel de servicio para empresas, colegios e instituciones.</p><a href="{{link:soluciones#dedicado}}">Ver solución →</a></article>
      <article class="card"><span class="icon">04</span><h3>Telefonía IP</h3><p>Centrales IP, extensiones, IVR y comunicación entre sucursales sobre nuestra propia red.</p><a href="{{link:soluciones#telefonia}}">Ver solución →</a></article>
    </div>
  </div>
</section>

<section class="section section-tint">
  <div class="container">
    <div class="section-heading"><span class="eyebrow">Planes vigentes</span><h2>Elija la velocidad que su día necesita</h2></div>
    [fp_planes segmento="hogar"]
  </div>
</section>

<section class="section">
  <div class="container split">
    <div>
      <span class="eyebrow">Propuesta de valor</span>
      <h2>Por qué elegir FlashPoint</h2>
      <p>Los grandes operadores atienden a Ambato desde un call center nacional. Nosotros vivimos aquí: conocemos cada caja NAP, cada poste y a cada técnico.</p>
      <ul class="check-list">
        <li><strong>Fibra real hasta el hogar (FTTH).</strong> Sin tramos de cobre ni antenas.</li>
        <li><strong>Instalación en 48 horas</strong> desde la firma del contrato.</li>
        <li><strong>Centro de operaciones propio</strong> que monitorea la red 24/7.</li>
        <li><strong>Técnico local en sitio</strong> en menos de 24 horas.</li>
        <li><strong>Precios claros</strong>: sin permanencia mínima en planes hogar.</li>
      </ul>
    </div>
    <div class="metric-panel">
      <div><strong>GPON</strong><span>tecnología ITU-T G.984</span></div>
      <div><strong>&lt; 5 ms</strong><span>latencia dentro de la ciudad</span></div>
      <div><strong>99,7 %</strong><span>disponibilidad objetivo de la red</span></div>
    </div>
  </div>
</section>

<section class="cta">
  <div class="container"><div><span class="eyebrow">Conéctese hoy</span><h2>Su fibra puede estar lista pasado mañana.</h2></div><a class="btn btn-light" href="{{link:contacto}}">Solicitar instalación</a></div>
</section>
HTML
        ),

        'nosotros' => array('title' => 'Nosotros', 'menu' => 'Nosotros', 'content' => <<<'HTML'
<section class="page-hero section-dark fp-photo-hero" style="--hero-img:url('{{img:about-team.webp}}')">
  <div class="container"><span class="eyebrow">Quiénes somos</span><h1>Una empresa ambateña que enciende conexiones</h1><p class="lead">FlashPoint Fibra nació en 2026 de la mano de dos ingenieros en Telecomunicaciones con una idea simple: que la fibra óptica de calidad no sea un privilegio de las grandes ciudades.</p></div>
</section>

<section class="section">
  <div class="container split">
    <div>
      <span class="eyebrow">Nuestra historia</span>
      <h2>De un laboratorio universitario a una red de fibra</h2>
      <p>Durante la carrera descubrimos que muchos barrios de Ambato seguían con internet lento por cobre o radioenlaces saturados, mientras la fibra pasaba a pocas cuadras. Diseñamos una red GPON por etapas, empezando por los sectores con más demanda residencial y comercial.</p>
      <p>Hoy operamos nuestra propia infraestructura: servidores Rocky Linux, centrales telefónicas Issabel y un Portal de Operaciones donde monitoreamos la red y gestionamos a cada abonado.</p>
    </div>
    <aside class="quote-card"><p>“Un punto de luz en la fibra puede cambiar cómo estudia, trabaja y se comunica una familia entera.”</p><strong>Equipo FlashPoint</strong></aside>
  </div>
</section>

<section class="section section-tint">
  <div class="container cards three">
    <article class="card"><span class="icon">M</span><h3>Misión</h3><p>Brindar internet por fibra óptica y comunicaciones IP confiables a hogares y empresas de Tungurahua, con atención cercana y precios transparentes.</p></article>
    <article class="card"><span class="icon">V</span><h3>Visión</h3><p>Ser al 2030 el proveedor de fibra óptica de referencia en la zona centro del Ecuador, reconocido por la calidad de su red y de su servicio.</p></article>
    <article class="card"><span class="icon">P</span><h3>Propósito</h3><p>Reducir la brecha digital local llevando fibra a sectores que los grandes operadores aún no priorizan.</p></article>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-heading"><span class="eyebrow">Mercado objetivo</span><h2>A quién servimos</h2></div>
    <div class="values">
      <div><strong>Hogares conectados</strong><span>Familias con teletrabajo, clases en línea y streaming en 4K.</span></div>
      <div><strong>Gamers y creadores</strong><span>Usuarios que necesitan baja latencia y buena subida.</span></div>
      <div><strong>Pymes y comercios</strong><span>Panaderías, consultorios, ferreterías y oficinas que facturan en línea.</span></div>
      <div><strong>Conjuntos y colegios</strong><span>Urbanizaciones, unidades educativas e instituciones que requieren enlaces dedicados.</span></div>
    </div>
  </div>
</section>

<section class="section leadership-section">
  <div class="container">
    <div class="section-heading"><span class="eyebrow">Equipo fundador</span><h2>Quiénes dirigen FlashPoint</h2></div>
    <div class="leadership-grid">
      <article class="leader-card"><span class="leader-initials">AC</span><div><h3>Alexis Campos</h3><p>Gerente general · Infraestructura y red de acceso FTTH</p><a href="tel:+593962866960">0962866960</a></div></article>
      <article class="leader-card"><span class="leader-initials">AC</span><div><h3>Andrés Cisneros</h3><p>Gerente técnico · Comunicaciones unificadas y telefonía IP</p><a href="tel:+593998693955">0998693955</a></div></article>
    </div>
  </div>
</section>
HTML
        ),

        'servicios' => array('title' => 'Servicios', 'menu' => 'Servicios', 'content' => <<<'HTML'
<section class="page-hero section-dark">
  <div class="container"><span class="eyebrow">Servicios</span><h1>Planes de fibra para cada necesidad</h1><p class="lead">Todos nuestros planes viajan por fibra óptica de extremo a extremo. Sin letras pequeñas: lo que contrata es lo que recibe.</p></div>
</section>

<section class="section" id="hogar">
  <div class="container">
    <div class="section-heading"><span class="eyebrow">Hogar</span><h2>Internet Hogar</h2><p>Incluyen router WiFi 6 de doble banda, instalación profesional y soporte local.</p></div>
    [fp_planes segmento="hogar"]
  </div>
</section>

<section class="section section-tint" id="pyme">
  <div class="container">
    <div class="section-heading"><span class="eyebrow">Negocios</span><h2>Internet Pyme y Empresarial</h2><p>Velocidad simétrica, IP pública fija y atención prioritaria para que su negocio venda, facture y atienda sin interrupciones.</p></div>
    [fp_planes segmento="pyme,empresa"]
  </div>
</section>

<section class="section">
  <div class="container service-stack">
    <article class="service-row"><span class="service-number">01</span><div><h2>Instalación FTTH</h2><p>Un técnico certificado tiende la acometida desde la caja NAP más cercana, fusiona la fibra, instala la ONT y mide la potencia óptica recibida para garantizar un enlace dentro de norma.</p><ul class="check-list"><li>Medición de potencia con reporte al cliente</li><li>Acometida con fibra drop G.657A</li><li>Configuración de WiFi y dispositivos</li></ul></div></article>
    <article class="service-row"><span class="service-number">02</span><div><h2>WiFi Mesh para el hogar</h2><p>Cobertura uniforme en casas de varios pisos con nodos mesh administrados por FlashPoint.</p><ul class="check-list"><li>Estudio de cobertura</li><li>Roaming sin cortes entre nodos</li><li>Control parental incluido</li></ul></div></article>
    <article class="service-row"><span class="service-number">03</span><div><h2>Soporte técnico local</h2><p>Atención por teléfono, WhatsApp y visita técnica. Nuestro centro de operaciones detecta muchas fallas antes de que usted las note.</p><ul class="check-list"><li>Diagnóstico remoto de la ONT</li><li>Visita en menos de 24 horas</li><li>Seguimiento de cada caso</li></ul></div></article>
  </div>
</section>
HTML
        ),

        'soluciones' => array('title' => 'Soluciones', 'menu' => 'Soluciones', 'old_slugs' => array('soluciones-iot'), 'content' => <<<'HTML'
<section class="page-hero section-dark">
  <div class="container"><span class="eyebrow">Soluciones empresariales</span><h1>Más que internet: una red para su empresa</h1><p class="lead">Combinamos nuestra red de fibra con servicios de comunicaciones e infraestructura para resolver necesidades completas de conectividad.</p></div>
</section>

<section class="section">
  <div class="container service-stack">
    <article id="dedicado" class="service-row"><span class="service-number">01</span><div><h2>Internet dedicado</h2><p>Un canal exclusivo 1:1, simétrico y con acuerdo de nivel de servicio (SLA). Ideal para empresas con servidores propios, call centers, colegios e instituciones.</p><ul class="check-list"><li>Ancho de banda garantizado sin compartición</li><li>Bloque de IP públicas</li><li>SLA de disponibilidad 99,7 %</li><li>Monitoreo proactivo desde nuestro NOC</li></ul></div></article>
    <article id="telefonia" class="service-row"><span class="service-number">02</span><div><h2>Telefonía IP corporativa</h2><p>Centrales Issabel/Asterisk administradas por FlashPoint, con extensiones por departamento, menú de bienvenida (IVR) y llamadas gratuitas entre matriz y sucursales mediante troncal SIP.</p><ul class="check-list"><li>Extensiones en softphone, teléfono IP o celular</li><li>IVR personalizado con la voz de su empresa</li><li>Interconexión de sucursales sin costo por minuto</li><li>Directorio corporativo centralizado</li></ul></div></article>
    <article id="redes" class="service-row"><span class="service-number">03</span><div><h2>Redes y WiFi empresarial</h2><p>Diseñamos la red interna de su negocio para aprovechar la fibra: cableado estructurado, segmentación y WiFi de alta densidad.</p><ul class="check-list"><li>Cableado categoría 6 certificado</li><li>VLAN para invitados, cajas y administración</li><li>Puntos de acceso con gestión centralizada</li></ul></div></article>
    <article id="noc" class="service-row"><span class="service-number">04</span><div><h2>Monitoreo y soporte NOC</h2><p>Supervisamos su enlace y equipos críticos con alertas y reportes de disponibilidad, de la misma forma en que monitoreamos nuestra propia red.</p><ul class="check-list"><li>Alertas de caída en tiempo real</li><li>Reporte mensual de disponibilidad</li><li>Gestión de incidencias con seguimiento</li></ul></div></article>
  </div>
</section>

<section class="section section-tint">
  <div class="container split">
    <div><span class="eyebrow">Ingeniería que se mide</span><h2>Cada instalación se diseña con presupuesto óptico</h2><p>Antes de conectar a un cliente calculamos la pérdida de la fibra, empalmes, conectores y splitters para asegurar que la potencia en la ONT esté dentro de norma GPON. Ese historial queda registrado en nuestro portal.</p></div>
    <a class="btn btn-primary" href="{{link:contacto}}">Solicitar una propuesta</a>
  </div>
</section>
HTML
        ),

        'cobertura' => array('title' => 'Cobertura', 'menu' => 'Cobertura', 'old_slugs' => array('proyectos'), 'content' => <<<'HTML'
<section class="page-hero section-dark">
  <div class="container"><span class="eyebrow">Cobertura</span><h1>¿Llega FlashPoint a su sector?</h1><p class="lead">Nuestra red de fibra crece por etapas en Ambato. Consulte la disponibilidad actual y, si su barrio aún no aparece, regístrese para priorizarlo.</p></div>
</section>

<section class="section">
  <div class="container">
    <div class="coverage-grid">
      <article class="zone zone-on"><h3>Ficoa</h3><p>Disponible · NAP-AMB-001 a 003</p></article>
      <article class="zone zone-on"><h3>Centro</h3><p>Disponible · NAP-AMB-002</p></article>
      <article class="zone zone-on"><h3>Huachi Chico</h3><p>Disponible · NAP-AMB-004 a 006</p></article>
      <article class="zone zone-on"><h3>Izamba</h3><p>Disponible · NAP-AMB-007</p></article>
      <article class="zone zone-on"><h3>Atocha</h3><p>Disponible · NAP-AMB-009</p></article>
      <article class="zone zone-soon"><h3>Ingahurco</h3><p>En despliegue · primer trimestre</p></article>
      <article class="zone zone-soon"><h3>La Merced</h3><p>En despliegue · segundo trimestre</p></article>
      <article class="zone zone-soon"><h3>Pinllo</h3><p>En estudio de factibilidad</p></article>
    </div>
    <div class="coverage-cta">
      <p>¿No ve su sector? Cuéntenos dónde está y le avisaremos cuando la fibra llegue.</p>
      <a class="btn btn-primary" href="{{link:contacto#contacto-form}}">Consultar cobertura</a>
    </div>
  </div>
</section>

<section class="section section-tint">
  <div class="container">
    <div class="section-heading"><span class="eyebrow">Arquitectura de red</span><h2>Así llega la fibra a su casa</h2></div>
    <div class="process">
      <div><span>1</span><h3>Nodo central</h3><p>Servidores y OLT GPON de FlashPoint conectados a la salida internacional.</p></div>
      <div><span>2</span><h3>Red troncal</h3><p>Cables de fibra multihilo recorren la ciudad hacia los gabinetes de distribución.</p></div>
      <div><span>3</span><h3>Caja NAP</h3><p>Splitters ópticos reparten la señal a 8 o 16 hogares de cada cuadra.</p></div>
      <div><span>4</span><h3>Su hogar</h3><p>La acometida llega a la ONT; desde ahí, WiFi 6 para todos sus equipos.</p></div>
    </div>
  </div>
</section>
HTML
        ),

        'soporte' => array('title' => 'Soporte', 'menu' => 'Soporte', 'content' => <<<'HTML'
<section class="page-hero section-dark">
  <div class="container"><span class="eyebrow">Soporte</span><h1>Estamos cuando su conexión nos necesita</h1><p class="lead">Nuestro centro de operaciones vigila la red las 24 horas. Si algo falla, estos son los canales para reportarlo.</p></div>
</section>

<section class="section">
  <div class="container cards three">
    <article class="card"><span class="icon">01</span><h3>Reportar una falla</h3><p>Indique su código de abonado (FP-000000), el problema y desde cuándo ocurre.</p><a href="{{link:contacto#contacto-form}}">Abrir solicitud →</a></article>
    <article class="card"><span class="icon">02</span><h3>Línea de atención</h3><p>Para cortes totales del servicio, comuníquese directamente con el equipo técnico.</p><a href="tel:+593962866960">0962866960</a></article>
    <article class="card"><span class="icon">03</span><h3>Horario</h3><p>Atención comercial de lunes a sábado, 08:00 a 19:00. Monitoreo de red y averías críticas 24/7.</p></article>
  </div>
</section>

<section class="section section-tint">
  <div class="container split">
    <div><span class="eyebrow">Antes de llamar</span><h2>Tres pasos que resuelven la mayoría de casos</h2></div>
    <ul class="check-list">
      <li>Verifique que la luz <strong>PON</strong> de la ONT esté verde y fija. Si la luz <strong>LOS</strong> está roja, hay un corte de fibra: llámenos.</li>
      <li>Reinicie el router desconectándolo 30 segundos.</li>
      <li>Pruebe con un cable de red para descartar interferencias del WiFi.</li>
      <li>Tenga a mano su código de abonado FP-XXXXXX.</li>
    </ul>
  </div>
</section>
HTML
        ),

        'contacto' => array('title' => 'Contacto', 'menu' => 'Contacto', 'content' => <<<'HTML'
<section class="page-hero section-dark">
  <div class="container"><span class="eyebrow">Contacto</span><h1>Hablemos de su conexión</h1><p class="lead">Solicite una instalación, consulte cobertura o pida una propuesta empresarial. Respondemos en menos de 24 horas.</p></div>
</section>

<section class="section">
  <div class="container contact-grid">
    <div>
      <span class="eyebrow">FlashPoint Fibra</span>
      <h2>Información de contacto</h2>
      <div class="contact-list">
        <p><strong>Correo</strong><a href="mailto:contacto@flashpointfibra.ec">contacto@flashpointfibra.ec</a></p>
        <p><strong>Alexis Campos · Gerencia</strong><a href="tel:+593962866960">0962866960</a></p>
        <p><strong>Andrés Cisneros · Área técnica</strong><a href="tel:+593998693955">0998693955</a></p>
        <p><strong>Ubicación</strong><span>Ambato, Tungurahua, Ecuador</span></p>
        <p><strong>Horario</strong><span>Lunes a sábado, 08:00–19:00</span></p>
      </div>
    </div>
    <div>[fp_contacto]</div>
  </div>
</section>
HTML
        ),

        'portal-empresarial' => array('title' => 'Portal Empresarial', 'menu' => 'Portal', 'content' => <<<'HTML'
<section class="portal section-dark"><div class="container"><span class="eyebrow">Acceso restringido</span><h1>Portal Empresarial FlashPoint</h1><p class="lead">Centro de operaciones de red para el personal de FlashPoint.</p><a class="btn btn-primary" href="{{portal}}">Ir al portal</a></div></section>
HTML
        ),
    );
}
