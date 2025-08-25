// selector.js

const radios = document.querySelectorAll('input[name="client-type"]');
const form = document.getElementById('miFormulario');
const clientBox = document.getElementById('clienteDatos');

let isSending = false;

// Mostrar/Ocultar sección "Datos del cliente" según tipo
function syncTipoUI(tipo) {
  if (tipo === 'broker') {
    clientBox.style.display = '';
  } else {
    // Ocultar y limpiar campos del cliente
    clientBox.style.display = 'none';
    form.client_name.value = '';
    form.client_phone.value = '';
    form.client_mail.value = '';
  }
}

radios.forEach((r) => {
  r.addEventListener('change', () => syncTipoUI(r.value));
});

// Envío personalizado con Fetch y SweetAlert2
form.addEventListener('submit', async function (e) {
  e.preventDefault();
  if (isSending) return;

  const tipo =
    document.querySelector('input[name="client-type"]:checked')?.value || '';

  // Datos del registrante (siempre)
  const nombre = (form.nombre.value || '').trim();
  const telefono = (form.telefono.value || '').trim();
  const correo = (form.correo.value || '').trim();

  // Datos del cliente (solo si tipo=broker)
  const client_name = (form.client_name?.value || '').trim();
  const client_phone = (form.client_phone?.value || '').trim();
  const client_mail = (form.client_mail?.value || '').trim();

  // Validación básica por flujo
  // 1) Tipo requerido
  if (!tipo) {
    Swal.fire({
      icon: 'warning',
      title: 'Selecciona tu tipo de usuario',
      text: 'Elige si eres Cliente o Bróker.',
    });
    return;
  }

  // 2) Siempre requerimos datos del registrante
  if (!nombre || !telefono || !correo) {
    Swal.fire({
      icon: 'warning',
      title: 'Faltan tus datos',
      text: 'Completa tu nombre, teléfono y correo.',
    });
    return;
  }

  // 3) Si eres bróker, debes registrar AL MENOS un cliente (un set)
  if (tipo === 'broker') {
    if (!client_name || !client_phone || !client_mail) {
      Swal.fire({
        icon: 'warning',
        title: 'Faltan datos del cliente',
        text: 'Como bróker, debes registrar al menos un cliente con nombre, teléfono y correo.',
      });
      return;
    }
  }

  // Armar payload
  const formData = new FormData();
  formData.append('tipo', tipo);
  formData.append('nombre', nombre);
  formData.append('telefono', telefono);
  formData.append('correo', correo);

  if (tipo === 'broker') {
    formData.append('client_name', client_name);
    formData.append('client_phone', client_phone);
    formData.append('client_mail', client_mail);
  }

  // Bloquear UI mientras se envía
  const btn = form.querySelector('button[type="submit"]');
  const originalText = btn.textContent;
  isSending = true;
  btn.disabled = true;
  btn.textContent = 'Enviando...';
  form
    .querySelectorAll('input, button, select, textarea')
    .forEach((el) => (el.disabled = true));
  // Rehabilitamos el botón para que el usuario vea el estado, pero evite doble envío
  btn.disabled = true;

  try {
    const response = await fetch('mailer/enviar.php', {
      method: 'POST',
      body: formData,
    });
    const payload = await response.json().catch(() => ({}));
    if (!response.ok)
      throw new Error(payload?.mensaje || 'Error en el servidor');

    form.reset();
    syncTipoUI(''); // Oculta sección cliente tras reset
    Swal.fire({
      icon: 'success',
      title: 'Registro exitoso.',
      text: 'Ya tienes asegurado tu lugar en nuestro evento.',
    });
  } catch (error) {
    console.error(error);
    Swal.fire({
      icon: 'error',
      title: 'Error en el envío.',
      text: 'Ocurrió un problema al enviar tus datos. Intenta de nuevo más tarde.',
    });
  } finally {
    // Rehabilitar UI
    form
      .querySelectorAll('input, button, select, textarea')
      .forEach((el) => (el.disabled = false));
    btn.textContent = originalText;
    isSending = false;
  }
});
