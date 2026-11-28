# ⚡ FlashPoint Fibra · Plataforma Inteligente de Comunicaciones Empresariales (PICE)

**FlashPoint Fibra** es un proveedor de internet por fibra óptica **FTTH (GPON)** con sede en Ambato, Ecuador.
Este repositorio contiene la plataforma tecnológica de la empresa, desarrollada como proyecto integrador de
**Comunicaciones Avanzadas** por **Alexis Campos** y **Andrés Cisneros**.

| Producto | Propósito | Tecnología |
|---|---|---|
| **Sitio web corporativo** | Promociona servicios y planes, recibe solicitudes | WordPress + tema propio `flashpoint-fibra` |
| **Portal Empresarial PICE** | Administra la infraestructura: monitoreo, servicios y telefonía | HTML, CSS, JavaScript, PHP 8.2, MariaDB |
| **Aplicación propia** | Gestión de abonados FTTH y presupuesto óptico GPON | PHP + MariaDB (CRUD con validación) |
| **Telefonía IP** | Dos centrales interconectadas, IVR y directorio | Issabel 5 / Asterisk 20, PJSIP, Tailscale |

---

## Arquitectura

```
                          ┌─────────────────────── VPN Tailscale (WireGuard) 100.64.0.0/10 ───────────────────────┐
                          │                                                                                         │
 Clientes (navegador/SSH) │   flashpoint-srv · Rocky Linux 8.10                PBX 1 Matriz Ambato    PBX 2 Sucursal Quito
 10.10.10.0/24 ───────────┼─► 10.10.10.128 · 100.116.192.53                    10.10.10.130           10.10.10.131
                          │   ├─ Apache 2.4 + PHP-FPM 8.2                      100.82.11.33           100.127.54.124
                          │   │   ├─ /wordpress  (sitio corporativo)           Issabel 5 / Ast. 20    Issabel 5 / Ast. 20
                          │   │   └─ /portal     (Portal PICE)  ──── AMI 5038 ──►  ext. 1001, 1002  ◄─ troncal SIP ─►  ext. 2001, 2002
                          │   ├─ MariaDB 10.11 (flashpoint, wordpress_lab)       IVR 031234              IVR 021234
                          │   ├─ Docker (wordpress-web :8080, wordpress-db)
                          │   ├─ OpenSSH / SFTP · Git · Bash (fp-admin)          Softphones Linphone: SIP 5060/5066 · RTP 10000-20000
                          │   └─ flashpoint-servicios (systemd)
                          └─────────────────────────────────────────────────────────────────────────────────────────┘
```

## Estructura del repositorio

```
portal/                    Portal Empresarial PICE (se publica en /var/www/html/portal)
  index.php                Dashboard: CPU, RAM, disco, uptime, red, servicios, Docker, telefonía
  login.php / logout.php   Autenticación (bcrypt, CSRF, bloqueo por intentos, sesión con expiración)
  abonados*.php            Aplicación propia: CRUD de abonados FTTH
  presupuesto.php          Herramienta de ingeniería: presupuesto óptico GPON con historial
  directorio.php           Directorio corporativo con estado en vivo de extensiones
  mensajes.php             Solicitudes recibidas desde el formulario del sitio web
  api/                     status.php (sistema), database.php (negocio), telefonia.php (AMI)
  includes/                bootstrap (sesión/BD/seguridad), layout, validaciones, óptica, cliente AMI
  sql/                     schema.sql, directorio.sql, demo.sql (datos ficticios)
  tools/                   fp-admin.sh, fp-usuario.sh, fp-setup-2.sh, generar-demo.php
wordpress/flashpoint-fibra Tema WordPress (identidad, páginas, planes desde MariaDB, contacto)
servidor/                  Configuración inicial del servidor, recolector de servicios y despliegue
pbx/                       Configuración de las centrales Issabel (sin credenciales) y locuciones IVR
```

## Funcionalidades principales

**Portal PICE**
- Inicio y cierre de sesión con roles **admin** y **técnico**, contraseñas `bcrypt`, protección CSRF y bloqueo tras 5 intentos fallidos.
- Monitoreo **real** (sin valores simulados): CPU % (`/proc/stat`), RAM, disco, tiempo de actividad, tráfico de red y gráfica en vivo cada 3 s.
- Estado de servicios (`systemd`) y contenedores Docker actualizado cada 5 s; si un servicio se detiene, el portal lo marca y sugiere el comando para restaurarlo.
- Telefonía IP en vivo desde ambas centrales vía AMI: extensiones registradas, troncal, llamadas activas y directorio corporativo.

**Aplicación propia: Abonados FTTH + Presupuesto óptico**
- Registro, consulta, modificación y eliminación de abonados (la eliminación está reservada al rol administrador).
- Validación de cédula y RUC ecuatorianos (dígito verificador), teléfono, correo, serial GPON de la ONT, IP privada, caja NAP y unicidad del puerto NAP.
- Cálculo del balance de potencia OLT→ONT: `P_Rx = P_Tx − (L·α + Ne·Le + Nc·Lc + L_split1 + L_split2 + M)`, clasificado en Óptimo, Aceptable, No apto o Saturación según la norma ITU-T G.984 (clase B+), con historial persistente en MariaDB.

**Sitio web**
- Páginas Inicio, Nosotros, Servicios, Soluciones, Cobertura, Soporte, Contacto y acceso al Portal.
- Planes y precios leídos en tiempo real desde MariaDB; formulario de contacto validado, con anti-spam y límite de envíos, que guarda en MariaDB y se gestiona desde el portal.

## Instalación (resumen)

```bash
# 1. Servidor (una vez, como root): identidad, permisos, base de datos, recolector de servicios
sudo bash servidor/flashpoint-setup.sh
# 2. Esquema y datos
mysql flashpoint < portal/sql/schema.sql
mysql flashpoint < portal/sql/directorio.sql
php portal/tools/generar-demo.php > /tmp/demo.sql && mysql flashpoint < /tmp/demo.sql   # opcional
# 3. Publicar código
bash servidor/fp-deploy.sh
# 4. SELinux, usuarios Linux diferenciados, fp-admin y stress-ng
sudo bash portal/tools/fp-setup-2.sh
# 5. Usuarios del portal (la contraseña se pide de forma oculta)
portal/tools/fp-usuario.sh crear alexis admin "Alexis Campos"
```

Activar el tema **FlashPoint Fibra** en WordPress; al cargar, el tema sincroniza páginas, menú y datos del sitio.

## Administración: `fp-admin`

```
fp-admin estado              Servicios, recursos, contenedores, centrales y portal
fp-admin respaldo            Respaldo de MariaDB con rotación (7 copias)
fp-admin carga 60 2          Carga de CPU controlada para la demostración
fp-admin servicio detener docker   |   fp-admin servicio iniciar docker
fp-admin red | logs | usuarios
```

## Seguridad

- **Ninguna credencial está versionada.** La base de datos usa `/etc/flashpoint/db.php` (fuera del webroot), AMI usa `portal/includes/ami.local.php` (ignorado por Git) y las extensiones guardan sus contraseñas solo en las centrales.
- Consultas preparadas (PDO), escape de salida, cabeceras de seguridad, SELinux en modo *Enforcing*.
- Usuarios Linux diferenciados: `aleccis` (administrador), `tecnico` (grupo `fp-noc`: logs y servicios no críticos), `webdev` (grupo `fp-web`: edición del portal y del tema, sin sudo).
- AMI de solo lectura limitado por IP; fail2ban en las centrales con redes de confianza.

## Equipo

| Integrante | Rol en FlashPoint |
|---|---|
| **Alexis Campos** | Gerente general · infraestructura y red de acceso FTTH |
| **Andrés Cisneros** | Gerente técnico · comunicaciones unificadas y telefonía IP |
