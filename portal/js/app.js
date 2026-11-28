(() => {
    'use strict';
    const timeFormatter = new Intl.DateTimeFormat('es-EC', {timeZone:'America/Guayaquil',hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:false});
    const dateFormatter = new Intl.DateTimeFormat('es-EC', {timeZone:'America/Guayaquil',weekday:'short',day:'2-digit',month:'short',year:'numeric'});
    const modal = document.querySelector('#metric-modal');
    const detailGrid = document.querySelector('#metric-detail-grid');
    let latestData = null;
    let activeMetric = null;
    let previousNetwork = null;
    let networkRates = {rx:0, tx:0};
    let lastTrigger = null;

    function updateClock(){const now=new Date();const hour=document.querySelector('#hora');const date=document.querySelector('#fecha');if(hour)hour.textContent=timeFormatter.format(now);if(date)date.textContent=dateFormatter.format(now)+' · Ambato';}
    function setMetric(id,value){const node=document.querySelector(id);if(node)node.textContent=value;}
    function setBar(id,value){const node=document.querySelector(id);if(node)node.style.width=Math.max(0,Math.min(100,value))+'%';}
    function formatBytes(bytes){if(!Number.isFinite(bytes)||bytes<0)return '0 B';const units=['B','KB','MB','GB','TB'];let value=bytes;let unit=0;while(value>=1024&&unit<units.length-1){value/=1024;unit++;}return (value>=10||unit===0?value.toFixed(0):value.toFixed(1))+' '+units[unit];}
    function formatDuration(seconds){const days=Math.floor(seconds/86400);const hours=Math.floor((seconds%86400)/3600);const minutes=Math.floor((seconds%3600)/60);return (days?days+' d ':'')+hours+' h '+minutes+' min';}
    function detail(label,value){const wrapper=document.createElement('div');const term=document.createElement('dt');const description=document.createElement('dd');term.textContent=label;description.textContent=value;wrapper.append(term,description);return wrapper;}

    function updateNetworkRate(network, timestamp){
        const sampleTime = new Date(timestamp).getTime();
        if(previousNetwork && previousNetwork.interface===network.interface){
            const seconds=Math.max(.001,(sampleTime-previousNetwork.time)/1000);
            networkRates.rx=Math.max(0,(network.rx_bytes-previousNetwork.rx)/seconds);
            networkRates.tx=Math.max(0,(network.tx_bytes-previousNetwork.tx)/seconds);
        }
        previousNetwork={interface:network.interface,rx:network.rx_bytes,tx:network.tx_bytes,time:sampleTime};
    }

    function renderDetail(type){
        if(!latestData||!modal||!detailGrid)return;
        const metrics=latestData.metrics;
        const title=document.querySelector('#metric-dialog-title');
        const summary=document.querySelector('#metric-dialog-summary');
        detailGrid.replaceChildren();
        const definitions={
            cpu:{title:'Carga del sistema',summary:'Promedios de trabajo pendiente del servidor; no representan un porcentaje directo de CPU.',items:[['Último minuto',String(metrics.cpu.load_1)],['Últimos 5 minutos',String(metrics.cpu.load_5)],['Últimos 15 minutos',String(metrics.cpu.load_15)],['Núcleos detectados',String(metrics.cpu.cores||'No disponible')],['Tiempo encendido',formatDuration(metrics.cpu.uptime_seconds)]]},
            memory:{title:'Memoria RAM',summary:'Uso calculado a partir de MemTotal y MemAvailable en /proc/meminfo.',items:[['Utilización',metrics.memory.percent+'%'],['Total',formatBytes(metrics.memory.total_bytes)],['En uso',formatBytes(metrics.memory.used_bytes)],['Disponible',formatBytes(metrics.memory.available_bytes)]]},
            disk:{title:'Almacenamiento',summary:'Espacio del sistema de archivos donde se encuentra instalado el portal.',items:[['Utilización',metrics.disk.percent+'%'],['Capacidad total',formatBytes(metrics.disk.total_bytes)],['Espacio usado',formatBytes(metrics.disk.used_bytes)],['Espacio libre',formatBytes(metrics.disk.free_bytes)]]},
            response:{title:'Respuesta HTTP',summary:'Tiempo de ida y vuelta medido por el navegador y tiempo interno de generación de la API.',items:[['Respuesta navegador',document.querySelector('#response-value')?.textContent||'--'],['Procesamiento PHP',metrics.api.processing_ms+' ms'],['Estado de la API',latestData.ok?'Disponible':'No disponible'],['Última respuesta',timeFormatter.format(new Date(latestData.timestamp))]]},
            network:{title:'Monitoreo de red',summary:'Tráfico acumulado de la interfaz activa y velocidad calculada entre las dos últimas consultas.',items:[['Interfaz',metrics.network.interface],['Dirección del servidor',metrics.network.server_ip],['Descarga actual',formatBytes(networkRates.rx)+'/s'],['Subida actual',formatBytes(networkRates.tx)+'/s'],['Total recibido',formatBytes(metrics.network.rx_bytes)],['Total enviado',formatBytes(metrics.network.tx_bytes)]]}
        };
        const selected=definitions[type]||definitions.cpu;
        title.textContent=selected.title;summary.textContent=selected.summary;
        selected.items.forEach(([label,value])=>detailGrid.append(detail(label,value)));
        document.querySelector('#metric-dialog-update').textContent='Datos actualizados a las '+timeFormatter.format(new Date(latestData.timestamp));
    }

    function openDetail(type, trigger){if(!latestData)return;activeMetric=type;lastTrigger=trigger;modal.hidden=false;document.body.classList.add('modal-open');renderDetail(type);modal.querySelector('.modal-close').focus();}
    function closeDetail(){if(!modal)return;modal.hidden=true;document.body.classList.remove('modal-open');activeMetric=null;if(lastTrigger)lastTrigger.focus();}

    async function refreshStatus(){
        const started=performance.now();
        try{
            const response=await fetch('api/status.php',{cache:'no-store',headers:{Accept:'application/json'}});
            if(!response.ok)throw new Error('Estado HTTP '+response.status);
            const data=await response.json();
            latestData=data;
            updateNetworkRate(data.metrics.network,data.timestamp);
            setMetric('#cpu-value',String(data.metrics.cpu.load_1));
            setMetric('#memory-value',data.metrics.memory.percent+'%');
            setMetric('#disk-value',data.metrics.disk.percent+'%');
            setMetric('#response-value',Math.round(performance.now()-started)+' ms');
            setMetric('#network-value',formatBytes(networkRates.rx+networkRates.tx)+'/s');
            setMetric('#network-interface','Interfaz '+data.metrics.network.interface+' · tráfico total');
            setBar('#memory-bar',data.metrics.memory.percent);
            setBar('#disk-bar',data.metrics.disk.percent);
            const updated=document.querySelector('#last-update');if(updated)updated.textContent='Actualizado '+timeFormatter.format(new Date());
            if(activeMetric)renderDetail(activeMetric);
        }catch(error){
            const updated=document.querySelector('#last-update');if(updated)updated.textContent='Sin actualización automática';
            setMetric('#network-interface','No fue posible consultar la red');
        }
    }

    function drawCallsChart(){const canvas=document.querySelector('#calls-chart');if(!canvas)return;const rect=canvas.getBoundingClientRect();const scale=window.devicePixelRatio||1;canvas.width=Math.max(540,Math.round(rect.width*scale));canvas.height=Math.round(180*scale);const ctx=canvas.getContext('2d');ctx.scale(scale,scale);const width=canvas.width/scale;const height=canvas.height/scale;const incoming=[2,3,5,8,11,7,4,2];const outgoing=[1,2,4,5,6,8,5,3];const max=12;ctx.clearRect(0,0,width,height);ctx.strokeStyle='#e0e9f2';ctx.lineWidth=1;for(let i=0;i<4;i++){const y=15+i*45;ctx.beginPath();ctx.moveTo(30,y);ctx.lineTo(width-10,y);ctx.stroke();}const draw=(values,color)=>{ctx.strokeStyle=color;ctx.lineWidth=3;ctx.lineJoin='round';ctx.lineCap='round';ctx.beginPath();values.forEach((value,index)=>{const x=30+index*((width-50)/(values.length-1));const y=height-18-(value/max)*(height-35);if(index===0)ctx.moveTo(x,y);else ctx.lineTo(x,y);});ctx.stroke();values.forEach((value,index)=>{const x=30+index*((width-50)/(values.length-1));const y=height-18-(value/max)*(height-35);ctx.fillStyle='#fff';ctx.strokeStyle=color;ctx.lineWidth=2;ctx.beginPath();ctx.arc(x,y,3.5,0,Math.PI*2);ctx.fill();ctx.stroke();});};draw(incoming,'#157cff');draw(outgoing,'#20cadc');ctx.fillStyle='#77889d';ctx.font='9px Segoe UI, sans-serif';['08','10','12','14','16','18','20','22'].forEach((label,index)=>{const x=30+index*((width-50)/7);ctx.fillText(label+':00',x-11,height-3);});}

    document.querySelectorAll('[data-metric]').forEach(card=>card.addEventListener('click',()=>openDetail(card.dataset.metric,card)));
    document.querySelectorAll('[data-close-modal]').forEach(control=>control.addEventListener('click',closeDetail));
    document.addEventListener('keydown',event=>{if(event.key==='Escape'&&modal&&!modal.hidden)closeDetail();});
    updateClock();drawCallsChart();setInterval(updateClock,1000);setTimeout(refreshStatus,250);setInterval(refreshStatus,10000);window.addEventListener('resize',drawCallsChart);
})();
