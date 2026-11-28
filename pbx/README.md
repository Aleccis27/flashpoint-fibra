# Telefonía IP · Centrales Issabel de FlashPoint Fibra

Dos centrales **Issabel 5 (Asterisk 20, IssabelPBX 2.12)** sobre Rocky Linux 8, una por sede,
interconectadas por una **troncal SIP (PJSIP)** que viaja dentro de la VPN **Tailscale (WireGuard)**.

| | PBX 1 · Matriz Ambato | PBX 2 · Sucursal Quito |
|---|---|---|
| Equipo anfitrión | Laptop de Andrés (VMware) | Laptop de Alexis (VMware) |
| IP LAN (VMware NAT) | 10.10.10.130 | 10.10.10.131 |
| IP VPN Tailscale | 100.82.11.33 | 100.127.54.124 |
| Puerto SIP extensiones (PJSIP/UDP) | 5060 | 5066 |
| RTP | UDP 10000-20000 | UDP 10000-20000 |
| Troncal | `TRONCAL_AMBATO` → 100.127.54.124:5066 | `TRONCAL_QUITO` → 100.82.11.33:5060 |
| Ruta saliente | `HACIA_QUITO`: `2XXX`, `021234` | `HACIA_AMBATO`: `1XXX`, `031234` |
| IVR | `FLASHPOINT_AMBATO` (DID **031234**) | `FLASHPOINT_QUITO` (DID **021234**) |

## Plan de numeración

| Ext. | Nombre | Sede | Dispositivo |
|---|---|---|---|
| 1001 | Ventas Ambato | Matriz | Linphone (laptop) |
| 1002 | Soporte Técnico Ambato | Matriz | Linphone (celular, vía Tailscale) |
| 2001 | Ventas Quito | Sucursal | Linphone (laptop) |
| 2002 | Instalaciones Quito | Sucursal | Linphone (celular, vía Tailscale) |

## IVR

- **Ambato (031234):** 1 → Ventas (1001) · 2 → Soporte (1002) · 3 → Oficina Quito (2001, por la troncal) · marcación directa de extensión.
- **Quito (021234):** 1 → Ventas (grupo 6101 → 2001) · 2 → Instalaciones (2002) · 3 → Matriz Ambato (1001, por la troncal) · marcación directa.
- Locuciones en `ivr/` (WAV PCM 8 kHz mono, voz sintetizada en español).

## Flujo de una llamada entre sedes (2001 → 1001)

1. El softphone 2001 envía `INVITE sip:1001` a la PBX Quito (SIP, UDP 5066).
2. La ruta `HACIA_AMBATO` (patrón `1XXX`) entrega la llamada a `TRONCAL_QUITO`.
3. La PBX Quito envía `INVITE` a 100.82.11.33:5060 por el túnel Tailscale (cifrado WireGuard).
4. La PBX Ambato identifica la troncal por IP (`identify match`), entra por `from-pstn` y la ruta entrante `1001` la entrega a la extensión.
5. `100 Trying → 180 Ringing → 200 OK → ACK`; el audio viaja en **RTP (G.711)** por los puertos 10000-20000; `BYE` finaliza.

> **Captura de SIP/RTP:** las llamadas locales se capturan en Windows sobre *VMware Network Adapter VMnet8* (filtro `sip || rtp`).
> Las llamadas entre sedes viajan cifradas por Tailscale; se capturan dentro de la PBX con
> `tcpdump -i tailscale0 -w llamada.pcap udp` y se abren en Wireshark (*Telephony → VoIP Calls*).

## Integración con el Portal PICE

Usuario AMI `fp_portal` de **solo consulta** (ver `config/manager_custom-fp_portal.conf.example`):
acepta conexiones únicamente desde `flashpoint-srv`, sin permisos para originar, colgar ni recargar.
El portal consulta `ExtensionStateList`, `CoreShowChannels`, `CoreSettings` y `CoreStatus`.

## Scripts

| Script | Función |
|---|---|
| `scripts/fp-pbx-config.sh AMBATO\|QUITO` | Nombres de extensiones, locución e IVR FlashPoint, opción 3 entre sedes, fail2ban y aplicación de cambios |
| `scripts/pbx-ami.sh TRONCAL` | Crea el usuario AMI restringido y el *hint* de la troncal |
| `scripts/fp-softphones.sh` | Genera `/root/extensiones-flashpoint.txt` (solo root) con los datos de registro |

Las contraseñas de extensiones, troncales y AMI **no se versionan**.
