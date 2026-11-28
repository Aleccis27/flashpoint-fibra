(() => {
    'use strict';
    const REFRESH_MS = 3000;
    const HISTORY = 60; // 60 muestras x 3 s = 3 minutos
    const timeFormatter = new Intl.DateTimeFormat('es-EC', {timeZone: 'America/Guayaquil', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false});
    const money = new Intl.NumberFormat('es-EC', {style: 'currency', currency: 'USD'});
    const modal = document.querySelector('#metric-modal');
    const detailGrid = document.querySelector('#metric-detail-grid');
    const history = {cpu: [], ram: []};
    let latestData = null;
    let activeMetric = null;
    let previousNetwork = null;
    let networkRates = {rx: 0, tx: 0};
    let lastTrigger = null;
    let lastRoundTrip = 0;

    const $ = selector => document.querySelector(selector);
    function setText(id, value) { const node = $(id); if (node) node.textContent = value; }
    function setBar(id, value) { const node = $(id); if (node) node.style.width = Math.max(0, Math.min(100, value)) + '%'; }
    function formatBytes(bytes) { if (!Number.isFinite(bytes) || bytes < 0) return '0 B'; const units = ['B', 'KB', 'MB', 'GB', 'TB']; let value = bytes; let unit = 0; while (value >= 1024 && unit < units.length - 1) { value /= 1024; unit++; } return (value >= 10 || unit === 0 ? value.toFixed(0) : value.toFixed(1)) + ' ' + units[unit]; }
    function formatDuration(seconds) { const d = Math.floor(seconds / 86400); const h = Math.floor((seconds % 86400) / 3600); const m = Math.floor((seconds % 3600) / 60); return (d ? d + ' d ' : '') + h + ' h ' + m + ' min'; }
    function detail(label, value) { const w = document.createElement('div'); const t = document.createElement('dt'); const d = document.createElement('dd'); t.textContent = label; d.textContent = value; w.append(t, d); return w; }
    function levelClass(p) { return p >= 85 ? 'level-crit' : p >= 60 ? 'level-warn' : ''; }

    function updateNetworkRate(network, timestamp) {
        const sampleTime = new Date(timestamp).getTime();
        if (previousNetwork && previousNetwork.interface === network.interface) {
            const seconds = Math.max(.001, (sampleTime - previousNetwork.time) / 1000);
            networkRates.rx = Math.max(0, (network.rx_bytes - previousNetwork.rx) / seconds);
            networkRates.tx = Math.max(0, (network.tx_bytes - previousNetwork.tx) / seconds);
        }
        previousNetwork = {interface: network.interface, rx: network.rx_bytes, tx: network.tx_bytes, time: sampleTime};
    }

    /* ---------- Detalle en ventana modal ---------- */
    function renderDetail(type) {
        if (!latestData || !modal || !detailGrid) return;
        const m = latestData.metrics;
        detailGrid.replaceChildren();
        const defs = {
            cpu: {title: 'Procesador', summary: 'Porcentaje de uso calculado con dos lecturas de /proc/stat separadas 300 ms, más el promedio de carga del kernel.', items: [['Uso actual', m.cpu.percent + ' %'], ['Núcleos', String(m.cpu.cores)], ['Carga 1 min', String(m.cpu.load_1)], ['Carga 5 min', String(m.cpu.load_5)], ['Carga 15 min', String(m.cpu.load_15)], ['Pico últimos 3 min', Math.max(...history.cpu, 0).toFixed(1) + ' %']]},
            memory: {title: 'Memoria RAM', summary: 'Uso calculado a partir de MemTotal y MemAvailable en /proc/meminfo.', items: [['Utilización', m.memory.percent + ' %'], ['Total', formatBytes(m.memory.total_bytes)], ['En uso', formatBytes(m.memory.used_bytes)], ['Disponible', formatBytes(m.memory.available_bytes)]]},
            disk: {title: 'Almacenamiento', summary: 'Sistema de archivos donde está instalado el portal.', items: [['Utilización', m.disk.percent + ' %'], ['Capacidad', formatBytes(m.disk.total_bytes)], ['Usado', formatBytes(m.disk.used_bytes)], ['Libre', formatBytes(m.disk.free_bytes)]]},
            uptime: {title: 'Disponibilidad', summary: 'Tiempo de actividad leído desde /proc/uptime.', items: [['Tiempo activo', formatDuration(m.cpu.uptime_seconds)], ['Último arranque', new Date(Date.now() - m.cpu.uptime_seconds * 1000).toLocaleString('es-EC')], ['Servidor', latestData.hostname], ['Respuesta API', lastRoundTrip + ' ms (PHP ' + m.api.processing_ms + ' ms)']]},
            network: {title: 'Red', summary: 'Tráfico de la interfaz principal y velocidad calculada entre consultas.', items: [['Interfaz', m.network.interface], ['IP del servidor', m.network.server_ip], ['Descarga', formatBytes(networkRates.rx) + '/s'], ['Subida', formatBytes(networkRates.tx) + '/s'], ['Total recibido', formatBytes(m.network.rx_bytes)], ['Total enviado', formatBytes(m.network.tx_bytes)]]}
        };
        const sel = defs[type] || defs.cpu;
        setText('#metric-dialog-title', sel.title);
        setText('#metric-dialog-summary', sel.summary);
        sel.items.forEach(([l, v]) => detailGrid.append(detail(l, v)));
        setText('#metric-dialog-update', 'Datos actualizados a las ' + timeFormatter.format(new Date(latestData.timestamp)));
    }
    function openDetail(type, trigger) { if (!latestData) return; activeMetric = type; lastTrigger = trigger; modal.hidden = false; document.body.classList.add('modal-open'); renderDetail(type); modal.querySelector('.modal-close').focus(); }
    function closeDetail() { if (!modal) return; modal.hidden = true; document.body.classList.remove('modal-open'); activeMetric = null; if (lastTrigger) lastTrigger.focus(); }

    /* ---------- Servicios ---------- */
    const stateLabel = {active: 'Operativo', inactive: 'Detenido', failed: 'Falla', activating: 'Iniciando', deactivating: 'Deteniendo', unknown: 'Sin datos'};
    const stateClass = {active: 'online', activating: 'lab', deactivating: 'planned', inactive: 'offline', failed: 'offline', unknown: 'planned'};

    function renderServices(svc) {
        const grid = $('#service-grid');
        if (!grid) return;
        grid.replaceChildren();
        let up = 0;
        svc.services.forEach(s => {
            if (s.state === 'active') up++;
            const card = document.createElement('article');
            card.className = 'service-card' + (s.state !== 'active' ? ' service-down' : '');
            const icon = document.createElement('span'); icon.className = 'service-icon'; icon.textContent = s.icon;
            const body = document.createElement('div');
            const h = document.createElement('h3'); h.textContent = s.name;
            const p = document.createElement('p'); p.textContent = s.description + ' · ' + s.unit + (s.critical ? '' : ' (no crítico)');
            body.append(h, p);
            const badge = document.createElement('b'); badge.className = 'badge ' + (stateClass[s.state] || 'planned'); badge.textContent = stateLabel[s.state] || s.state;
            card.append(icon, body, badge);
            if (s.state !== 'active' && s.state !== 'unknown') {
                const fix = document.createElement('code'); fix.className = 'service-fix'; fix.textContent = 'sudo systemctl start ' + s.unit;
                card.append(fix);
            }
            grid.append(card);
        });
        const total = svc.services.length;
        const summary = $('#services-summary');
        if (summary) {
            summary.textContent = svc.collector_ok ? up + ' de ' + total + ' operativos' : 'Recolector detenido';
            summary.className = 'badge ' + (!svc.collector_ok ? 'planned' : up === total ? 'online' : 'offline');
        }
        const heroStatus = $('#hero-status');
        if (heroStatus) heroStatus.textContent = up === total ? 'Plataforma operativa · ' + up + '/' + total + ' servicios' : 'Atención: ' + (total - up) + ' servicio(s) fuera de línea';
        document.querySelector('.status-pill')?.classList.toggle('pill-alert', up !== total);

        const rows = $('#container-rows');
        if (rows) {
            rows.replaceChildren();
            if (!svc.containers.length) { const tr = document.createElement('tr'); const td = document.createElement('td'); td.colSpan = 4; td.textContent = svc.collector_ok ? 'No hay contenedores' : 'Sin datos del recolector'; tr.append(td); rows.append(tr); }
            svc.containers.forEach(c => {
                const tr = document.createElement('tr');
                [c.name, c.image].forEach(v => { const td = document.createElement('td'); td.textContent = v; tr.append(td); });
                const tdState = document.createElement('td'); const b = document.createElement('span'); b.className = 'table-status ' + (c.state === 'running' ? 'online' : 'offline'); b.textContent = c.state === 'running' ? 'En ejecución' : c.state; tdState.append(b); tr.append(tdState);
                const tdStatus = document.createElement('td'); tdStatus.textContent = c.status; tr.append(tdStatus);
                rows.append(tr);
            });
        }
    }

    /* ---------- Gráfica en tiempo real ---------- */
    function drawChart() {
        const canvas = $('#usage-chart');
        if (!canvas) return;
        const scale = window.devicePixelRatio || 1;
        const width = canvas.clientWidth || 600;
        const height = 200;
        canvas.width = Math.round(width * scale);
        canvas.height = Math.round(height * scale);
        const ctx = canvas.getContext('2d');
        ctx.scale(scale, scale);
        ctx.clearRect(0, 0, width, height);
        const left = 36, right = 10, top = 10, bottom = 22;
        const w = width - left - right, h = height - top - bottom;
        ctx.font = '10px Segoe UI, sans-serif';
        ctx.fillStyle = '#77889d';
        ctx.strokeStyle = '#e3ebf3';
        ctx.lineWidth = 1;
        [0, 25, 50, 75, 100].forEach(v => {
            const y = top + h - (v / 100) * h;
            ctx.beginPath(); ctx.moveTo(left, y); ctx.lineTo(width - right, y); ctx.stroke();
            ctx.fillText(v + '%', 4, y + 3);
        });
        ctx.fillText('−3 min', left, height - 6);
        ctx.fillText('ahora', width - right - 28, height - 6);
        const series = [[history.cpu, '#ff8a00'], [history.ram, '#1677ff']];
        series.forEach(([data, color]) => {
            if (data.length < 2) return;
            ctx.strokeStyle = color; ctx.lineWidth = 2.5; ctx.lineJoin = 'round'; ctx.beginPath();
            data.forEach((v, i) => {
                const x = left + w - (data.length - 1 - i) * (w / (HISTORY - 1));
                const y = top + h - (Math.min(100, v) / 100) * h;
                i === 0 ? ctx.moveTo(x, y) : ctx.lineTo(x, y);
            });
            ctx.stroke();
        });
        if (history.cpu.length) setText('#chart-peak', 'Pico CPU: ' + Math.max(...history.cpu).toFixed(1) + ' %');
    }

    /* ---------- Consultas ---------- */
    async function refreshStatus() {
        const started = performance.now();
        try {
            const response = await fetch('api/status.php', {cache: 'no-store', headers: {Accept: 'application/json'}});
            if (response.status === 401) { window.location.href = 'login.php?expirado=1'; return; }
            if (!response.ok) throw new Error('HTTP ' + response.status);
            const data = await response.json();
            lastRoundTrip = Math.round(performance.now() - started);
            latestData = data;
            const m = data.metrics;
            updateNetworkRate(m.network, data.timestamp);
            setText('#cpu-value', m.cpu.percent.toFixed(1) + ' %');
            setText('#cpu-sub', m.cpu.cores + ' núcleo(s) · carga ' + m.cpu.load_1);
            setBar('#cpu-bar', m.cpu.percent);
            $('#cpu-value')?.setAttribute('class', levelClass(m.cpu.percent));
            setText('#memory-value', m.memory.percent + ' %');
            setText('#memory-sub', formatBytes(m.memory.used_bytes) + ' de ' + formatBytes(m.memory.total_bytes));
            setBar('#memory-bar', m.memory.percent);
            setText('#disk-value', m.disk.percent + ' %');
            setText('#disk-sub', formatBytes(m.disk.free_bytes) + ' libres');
            setBar('#disk-bar', m.disk.percent);
            setText('#uptime-value', formatDuration(m.cpu.uptime_seconds));
            setText('#hero-uptime', formatDuration(m.cpu.uptime_seconds));
            setText('#network-value', formatBytes(networkRates.rx + networkRates.tx) + '/s');
            setText('#network-interface', 'Interfaz ' + m.network.interface + ' · ↓' + formatBytes(networkRates.rx) + '/s ↑' + formatBytes(networkRates.tx) + '/s');
            history.cpu.push(m.cpu.percent); history.ram.push(m.memory.percent);
            if (history.cpu.length > HISTORY) { history.cpu.shift(); history.ram.shift(); }
            drawChart();
            renderServices(data.services);
            setText('#last-update', 'Actualizado ' + timeFormatter.format(new Date()) + ' · ' + lastRoundTrip + ' ms');
            if (activeMetric) renderDetail(activeMetric);
        } catch (error) {
            setText('#last-update', 'Sin conexión con la API del servidor');
            setText('#hero-status', 'Sin respuesta del servidor');
        }
    }

    async function refreshDatabase() {
        try {
            const response = await fetch('api/database.php', {cache: 'no-store', headers: {Accept: 'application/json'}});
            if (!response.ok) throw new Error('HTTP ' + response.status);
            const data = await response.json();
            if (!data.ok) throw new Error('Respuesta no válida');
            const a = data.abonados;
            setText('#subs-value', String(a.activos || 0));
            setText('#subs-sub', 'activos de ' + (a.total || 0) + ' · ' + money.format(data.ingreso_mensual) + '/mes');
            setBar('#subs-bar', a.total ? (a.activos / a.total) * 100 : 0);
        } catch (error) {
            setText('#subs-value', '--');
            setText('#subs-sub', 'No se pudo consultar MariaDB');
        }
    }

    document.querySelectorAll('[data-metric]').forEach(card => card.addEventListener('click', () => openDetail(card.dataset.metric, card)));
    document.querySelectorAll('[data-close-modal]').forEach(c => c.addEventListener('click', closeDetail));
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && modal && !modal.hidden) closeDetail(); });
    window.addEventListener('resize', drawChart);
    refreshStatus(); refreshDatabase();
    setInterval(refreshStatus, REFRESH_MS);
    setInterval(refreshDatabase, 10000);
})();
