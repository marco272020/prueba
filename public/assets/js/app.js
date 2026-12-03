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

// Formularios de alta: se muestran solo al tocar el botón.
document.querySelectorAll('.principal .card').forEach((tarjeta) => {
  const titulo = tarjeta.querySelector('h2, h3');
  const form = tarjeta.querySelector('form');
  if (!titulo || !form || !/^Nuev/.test(titulo.textContent.trim()) || tarjeta.closest('.row')) return;
  const boton = document.createElement('button');
  boton.type = 'button';
  boton.className = 'btn btn-primary mb-3';
  boton.setAttribute('aria-expanded', 'false');
  boton.innerHTML = '<i class="bi bi-plus-lg me-2"></i>';
  boton.append(titulo.textContent.trim());
  tarjeta.hidden = true;
  boton.addEventListener('click', () => {
    tarjeta.hidden = !tarjeta.hidden;
    boton.setAttribute('aria-expanded', String(!tarjeta.hidden));
    if (!tarjeta.hidden) form.querySelector('input:not([type=hidden]), select, textarea')?.focus();
  });
  tarjeta.before(boton);
});

// Botón para ver la contraseña.
document.querySelectorAll('input[type=password]').forEach((campo) => {
  const caja = document.createElement('div');
  caja.className = 'clave';
  campo.replaceWith(caja);
  const boton = document.createElement('button');
  boton.type = 'button';
  boton.textContent = 'Mostrar';
  boton.addEventListener('click', () => {
    const oculta = campo.type === 'password';
    campo.type = oculta ? 'text' : 'password';
    boton.textContent = oculta ? 'Ocultar' : 'Mostrar';
  });
  caja.append(campo, boton);
});

// Alumno o docente: muestra solo los campos que le tocan.
const tipo = document.querySelector('select[name=rol]');
const cuota = document.querySelector('input[name=cuota]');
if (tipo && cuota) {
  const ajustar = () => {
    const alumno = tipo.value === 'alumno';
    ['matricula', 'grupo_id', 'carrera_id', 'semestre'].forEach((n) => { document.querySelector(`[name=${n}]`).closest('.col-md-3').hidden = !alumno; });
    cuota.closest('.col-md-3').hidden = alumno;
  };
  tipo.addEventListener('change', ajustar);
  ajustar();
}

// Subir documentos: muestra lo elegido y avisa si pesa de más.
document.querySelectorAll('[data-subir]').forEach((zona) => {
  const campo = zona.querySelector('input');
  const lista = zona.querySelector('.elegidos');
  const maximo = campo.multiple ? 3 : 1;
  campo.addEventListener('change', () => {
    const fs = [...campo.files];
    const grande = fs.find((f) => f.size > 10 * 1024 * 1024);
    const error = grande ? `${grande.name} pesa más de 10 MB.` : fs.length > maximo ? `Elige máximo ${maximo}.` : '';
    campo.setCustomValidity(error);
    lista.classList.toggle('mal', Boolean(error));
    lista.textContent = error || fs.map((f) => f.name).join(', ');
  });
  ['dragover', 'dragleave', 'drop'].forEach((t) => campo.addEventListener(t, () => zona.classList.toggle('encima', t === 'dragover')));
});