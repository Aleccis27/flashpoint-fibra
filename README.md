# Portal Empresarial NOVATECH

Centro de operaciones desarrollado por **Alexis Campos** y **Andrés Cisneros** para la Plataforma de Comunicaciones Empresariales.

## Funciones

- Métricas reales de carga, memoria y almacenamiento del servidor Rocky Linux.
- Tarjetas interactivas con detalle de carga a 1, 5 y 15 minutos, RAM, disco y respuesta HTTP.
- Monitoreo de la interfaz de red con tráfico recibido, enviado y velocidad entre consultas.
- Estado de Apache, WordPress, MariaDB, Git, IoT y Telefonía IP.
- Identificación de rama y commit del repositorio sin ejecutar comandos desde PHP.
- Actualización automática mediante una API JSON local.
- Ventana de detalle accesible al pulsar cada tarjeta de monitoreo.
- Diagrama de infraestructura y registro de actividad.
- Panel demostrativo de Telefonía IP con Asterisk, PJSIP, puertos SIP/RTP, extensiones, llamadas, latencia, jitter, pérdida y códecs.
- Diseño responsivo sin librerías externas.

## Estructura

```text
portal/
├── api/status.php
├── css/estilos.css
├── js/app.js
├── index.php
└── README.md
```

## Instalación

El proyecto debe quedar en `/var/www/html/portal/`.

```bash
sudo chown -R $USER:apache /var/www/html/portal
sudo find /var/www/html/portal -type d -exec chmod 755 {} \;
sudo find /var/www/html/portal -type f -exec chmod 644 {} \;
```

Abra `http://IP_DEL_SERVIDOR/portal/` y vincule el botón Portal Empresarial de WordPress con `/portal/`.

## Verificación Git

```bash
git status
git branch
git log --oneline --all --graph
```

## Telefonía IP

Los parámetros iniciales son un escenario de laboratorio y están identificados como demostrativos. La estructura queda preparada para sustituirlos por datos reales de Asterisk en una práctica posterior.
