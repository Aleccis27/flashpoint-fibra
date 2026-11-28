(() => {
    'use strict';
    const timeFormatter = new Intl.DateTimeFormat('es-EC', {timeZone: 'America/Guayaquil', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false});
    const dateFormatter = new Intl.DateTimeFormat('es-EC', {timeZone: 'America/Guayaquil', weekday: 'short', day: '2-digit', month: 'short', year: 'numeric'});
    function updateClock() {
        const now = new Date();
        const hour = document.querySelector('#hora');
        const date = document.querySelector('#fecha');
        if (hour) hour.textContent = timeFormatter.format(now);
        if (date) date.textContent = dateFormatter.format(now) + ' · Ambato';
    }
    updateClock();
    setInterval(updateClock, 1000);

    // Confirmación antes de acciones destructivas
    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', event => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });
})();
