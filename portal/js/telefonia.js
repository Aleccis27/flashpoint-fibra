(() => {
    'use strict';
    // FlashPoint - Telefonía IP en vivo (dashboard y directorio)
    const REFRESH_MS = 5000;
    const time = new Intl.DateTimeFormat('es-EC', {timeZone: 'America/Guayaquil', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false});
    const $ = s => document.querySelector(s);
    const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined) n.textContent = text; return n; };
    const dur = s => { s = Number(s) || 0; const d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60); return (d ? d + ' d ' : '') + h + ' h ' + m + ' min'; };
    const fmtDuration = v => { if (!v) return '—'; if (/^\d+$/.test(v)) { const s = Number(v); return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0'); } return v; };

    function renderCentrales(list) {
        const grid = $('#pbx-grid');
        if (!grid) return;
        grid.replaceChildren();
        list.forEach(c => {
            const card = el('article', 'pbx-card' + (c.online ? '' : ' pbx-down'));
            const head = el('header');
            const title = el('div');
            title.append(el('strong', '', c.nombre), el('small', '', 'Issabel · LAN ' + c.ip_lan + ' · VPN ' + c.ip_tailscale));
            head.append(title, el('b', 'badge ' + (c.online ? 'online' : 'offline'), c.online ? 'En línea' : 'Sin respuesta'));
            const dl = el('dl');
            const add = (k, v) => { const d = el('div'); d.append(el('dt', '', k), el('dd', '', v)); dl.append(d); };
            if (c.online) {
                add('Extensiones', c.registradas + ' / ' + c.total + ' registradas');
                add('Troncal ' + c.troncal.nombre, c.troncal.estado);
                add('Canales activos', String(c.canales));
                add('AMI', c.latencia_ms + ' ms');
                add('Asterisk', c.version || '—');
                add('Activa desde hace', c.uptime_s !== null ? dur(c.uptime_s) : '—');
            } else {
                add('Error', c.error || 'Sin datos');
            }
            card.append(head, dl);
            grid.append(card);
        });
    }

    function statusChip(e) { return el('span', 'table-status ' + e.clase, e.estado); }

    function renderExtensiones(list) {
        const rows = $('#ext-rows');
        if (rows) {
            rows.replaceChildren();
            list.forEach(e => {
                const tr = el('tr');
                const tdS = el('td'); tdS.append(statusChip(e));
                tr.append(el('td', '', e.extension), el('td', '', e.nombre), el('td', '', e.sede), tdS);
                rows.append(tr);
            });
            if (!list.length) { const tr = el('tr'); const td = el('td', '', 'Sin datos de las centrales'); td.colSpan = 4; tr.append(td); rows.append(tr); }
            const reg = list.filter(e => e.clase !== 'offline' && e.clase !== 'muted').length;
            const s = $('#ext-summary'); if (s) s.textContent = reg + ' / ' + list.length + ' registradas';
        }
        // Directorio: las extensiones de una central que no respondió quedan "Central sin respuesta"
        document.querySelectorAll('[data-estado-ext]').forEach(cell => {
            if (!list.some(e => e.extension === cell.dataset.estadoExt)) {
                cell.replaceChildren(statusChip({clase: 'offline', estado: 'Central sin respuesta'}));
            }
        });
        list.forEach(e => {
            const cell = document.querySelector('[data-estado-ext="' + e.extension + '"]');
            if (cell) cell.replaceChildren(statusChip(e));
        });
    }

    function renderLlamadas(list) {
        const rows = $('#call-rows');
        const s = $('#call-summary'); if (s) s.textContent = String(list.length);
        if (!rows) return;
        rows.replaceChildren();
        if (!list.length) { const tr = el('tr'); const td = el('td', '', 'Sin llamadas en curso'); td.colSpan = 4; tr.append(td); rows.append(tr); return; }
        list.forEach(c => {
            const tr = el('tr');
            tr.append(el('td', '', c.central), el('td', '', c.origen + ' → ' + c.destino), el('td', '', c.tipo), el('td', '', fmtDuration(c.duracion)));
            rows.append(tr);
        });
    }

    async function refresh() {
        const badge = $('#tel-update');
        try {
            const r = await fetch('api/telefonia.php', {cache: 'no-store', headers: {Accept: 'application/json'}});
            if (r.status === 401) { location.href = 'login.php?expirado=1'; return; }
            if (!r.ok) throw new Error('HTTP ' + r.status);
            const data = await r.json();
            renderCentrales(data.centrales);
            renderExtensiones(data.extensiones);
            renderLlamadas(data.llamadas);
            const online = data.centrales.filter(c => c.online).length;
            if (badge) { badge.textContent = online + '/' + data.centrales.length + ' centrales · ' + time.format(new Date()); badge.className = 'badge ' + (online === data.centrales.length ? 'online' : 'offline'); }
        } catch (e) {
            if (badge) { badge.textContent = 'Sin conexión con la API de telefonía'; badge.className = 'badge offline'; }
        }
    }
    refresh();
    setInterval(refresh, REFRESH_MS);
})();
