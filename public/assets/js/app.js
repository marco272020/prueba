// Pide confirmación antes de acciones delicadas.
document.addEventListener('submit', (ev) => {
  const texto = ev.target.dataset.confirmar;
  if (texto && !confirm(texto)) ev.preventDefault();
});

// Listas que filtran al elegir.
document.querySelectorAll('[data-auto]').forEach((s) => s.addEventListener('change', () => s.form.submit()));

// Carrito: agrega productos sin recargar la página.
document.querySelectorAll('[data-carrito]').forEach((form) => {
  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const boton = form.querySelector('button');
    boton.disabled = true;
    try {
      const r = await fetch(form.getAttribute('action'), {
        method: 'POST', body: new FormData(form),
      });
      const d = await r.json();
      boton.textContent = d.ok ? 'Agregado ✓' : d.mensaje;
      if (d.ok) document.getElementById('total-carrito').textContent = d.cantidad;
    } catch {
      boton.textContent = 'Error, intenta otra vez';
    }
    setTimeout(() => { boton.textContent = 'Agregar'; boton.disabled = false; }, 1500);
  });
});

// Calendario escolar: lista en celular, mes completo en PC.
const cal = document.getElementById('calendario');
if (cal && window.FullCalendar) {
  new FullCalendar.Calendar(cal, {
    locale: 'es', firstDay: 1, height: 'auto',
    initialView: window.innerWidth < 768 ? 'listMonth' : 'dayGridMonth',
    buttonText: { today: 'Hoy', month: 'Mes', list: 'Lista' },
    allDayText: 'Todo el día',
    noEventsText: 'No hay eventos este mes',
    headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,listMonth' },
    events: 'index.php?p=api_eventos',
  }).render();
}
