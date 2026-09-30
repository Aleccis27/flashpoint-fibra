(() => {
    'use strict';
    const timeFormatter = new Intl.DateTimeFormat('es-EC', {timeZone:'America/Guayaquil',hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:false});
    const dateFormatter = new Intl.DateTimeFormat('es-EC', {timeZone:'America/Guayaquil',weekday:'short',day:'2-digit',month:'short',year:'numeric'});
    function updateClock(){const now=new Date();const hour=document.querySelector('#hora');const date=document.querySelector('#fecha');if(hour)hour.textContent=timeFormatter.format(now);if(date)date.textContent=dateFormatter.format(now)+' · Ambato';}
    function setMetric(id,value){const node=document.querySelector(id);if(node)node.textContent=value;}
    function setBar(id,value){const node=document.querySelector(id);if(node)node.style.width=Math.max(0,Math.min(100,value))+'%';}
    async function refreshStatus(){const started=performance.now();try{const response=await fetch('api/status.php',{cache:'no-store',headers:{Accept:'application/json'}});if(!response.ok)throw new Error('Estado HTTP '+response.status);const data=await response.json();setMetric('#cpu-value',String(data.metrics.load));setMetric('#memory-value',data.metrics.memory+'%');setMetric('#disk-value',data.metrics.disk+'%');setMetric('#response-value',Math.round(performance.now()-started)+' ms');setBar('#memory-bar',data.metrics.memory);setBar('#disk-bar',data.metrics.disk);const updated=document.querySelector('#last-update');if(updated)updated.textContent='Actualizado '+timeFormatter.format(new Date());}catch(error){const updated=document.querySelector('#last-update');if(updated)updated.textContent='Sin actualización automática';}}
    updateClock();setInterval(updateClock,1000);setTimeout(refreshStatus,900);setInterval(refreshStatus,10000);
})();
