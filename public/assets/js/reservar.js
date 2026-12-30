// Reserva paso a paso: servicios, profesional, día y hora, datos.
jQuery(function ($) {
  'use strict';
  const $pasos = $('#steps');
  if (!$pasos.length) return;
  const cita = { servicios: null, profesional: null, fecha: null, inicio: null };
  const texto = { servicios: '', profesional: '', fecha: '', inicio: '' };
  let elegidos = [], confirmado = false, paso = 0, consulta = 0;

  const marcar = ($grupo, $boton) => { $grupo.attr('aria-pressed', false); $boton.attr('aria-pressed', true); };
  const siguiente = () => !cita.servicios || !confirmado ? 0 : cita.profesional === null ? 1 : cita.inicio === null ? 2 : 3;

  function mostrar(n) {
    paso = n;
    $pasos.find('[data-paso]').each(function () { this.hidden = Number($(this).data('paso')) !== n; });
    $pasos.find('.prog').attr('aria-label', `Paso ${n + 1} de 4`).find('i').each(function (i) { $(this).toggleClass('on', i <= n); });
    const elegido = [['Servicios', texto.servicios], ['Te atiende', texto.profesional], ['Día y hora', `${texto.fecha}, ${texto.inicio}`]].slice(0, n);
    $('#elegido').prop('hidden', !n).empty().append(elegido.map(([que, valor], i) =>
      $('<button type="button">').attr('data-ir', i).append($('<span>').append($('<small>').text(que), $('<b>').text(valor)), '<u>Cambiar</u>')));
    $pasos.find('.err').text('');
    const $dia = $('.day[aria-pressed=true]');
    if (n === 2 && $dia.length) $('.days').scrollLeft($dia[0].offsetLeft - $('.days')[0].offsetLeft - 90);
    $pasos.find(`[data-paso=${n}] h2`)[0].focus({ preventScroll: true });
    if ($pasos[0].getBoundingClientRect().top < 0) $pasos[0].scrollIntoView();
  }

  function cargarHoras() {
    const n = ++consulta;
    $('#horas').html('<p class="mute">Buscando horas libres…</p>');
    return $.getJSON($pasos.data('url') + '/horas', { servicios: cita.servicios, profesional: cita.profesional, fecha: cita.fecha })
      .done(r => {
        if (n !== consulta) return; // ya se eligió otro día
        let sigue = false;
        const $s = $('<div class="slots">');
        $.each(r.grupos, (nombre, horas) => {
          $s.append($('<h3>').text(nombre), horas.map(h => {
            const igual = h.inicio === cita.inicio;
            sigue = sigue || igual;
            return $('<button type="button" class="slot">').attr({ 'data-inicio': h.inicio, 'aria-pressed': igual }).text(h.texto);
          }));
        });
        if (!sigue) cita.inicio = null;
        $('#horas').html($s.children().length ? $s : '<p>No quedan horas libres ese día. Prueba con otro día o con otra persona del equipo.</p>');
      })
      .fail(x => { if (n === consulta) { cita.inicio = null; $('#horas').html($('<p class="err">').text(Sitio.error(x))); } });
  }
  // Tras cambiar algo ya elegido, conserva la hora si sigue libre.
  function continuar() {
    if (!confirmado || cita.profesional === null || !cita.fecha) { mostrar(siguiente()); return; }
    if (cita.inicio === null) mostrar(2);
    cargarHoras().always(() => mostrar(siguiente()));
  }

  $pasos
    .on('click', '[data-servicio]', function () {
      const $b = $(this), id = $b.attr('data-servicio'), ya = elegidos.includes(id);
      if (!ya && elegidos.length >= $pasos.data('max')) { $('#barra .err').text(`Elige máximo ${$pasos.data('max')} servicios por cita.`); return; }
      elegidos = ya ? elegidos.filter(x => x !== id) : [...elegidos, id];
      $b.attr('aria-pressed', !ya);
      sumar();
    })
    .on('click', '#seguir', () => { confirmado = true; continuar(); })
    .on('click', '[data-profesional]', function () {
      marcar($('[data-profesional]'), $(this));
      cita.profesional = $(this).attr('data-profesional');
      texto.profesional = $(this).data('resumen');
      if (!cita.fecha) elegirDia($('.day:not(:disabled)').first());
      if (cita.fecha) continuar(); else mostrar(2);
    })
    .on('click', '.day', function () { elegirDia($(this)); cita.inicio = null; cargarHoras(); })
    .on('click', '.slot', function () {
      marcar($('.slot'), $(this));
      cita.inicio = Number($(this).attr('data-inicio'));
      texto.inicio = $(this).text();
      mostrar(3);
    })
    .on('click', '[data-ir]', function () {
      const n = Number($(this).attr('data-ir'));
      mostrar(n);
      if (n === 2) cargarHoras();
    });

  const horas = m => m < 60 ? `${m} min` : `${Math.floor(m / 60)} h${m % 60 ? ` ${m % 60} min` : ''}`;
  // Suma lo elegido y deja solo a quienes hacen todos esos servicios.
  function sumar() {
    const $s = elegidos.map(id => $(`[data-servicio="${id}"]`)), total = k => $s.reduce((t, $x) => t + Number($x.attr(k)), 0);
    const precio = (total('data-desde') ? 'Desde ' : '') + Sitio.dinero(total('data-precio')), dura = horas(total('data-duracion'));
    confirmado = false;
    cita.servicios = elegidos.join(',');
    texto.servicios = `${$s.map($x => $x.attr('data-nombre')).join(', ')} (${dura})`;
    $('#precio, #suma').text(precio);
    $('#cuantos').text(`${elegidos.length === 1 ? '1 servicio' : `${elegidos.length} servicios`}, ${dura}`);
    const $equipo = $('[data-profesional]').each(function () {
      const hace = $(this).attr('data-hace');
      this.hidden = hace !== 'todos' && !elegidos.every(id => hace.includes(`,${id},`));
    });
    const hay = $equipo.filter('[data-profesional!=""]').filter(function () { return !this.hidden; }).length > 0;
    if ($equipo.filter('[aria-pressed=true]').prop('hidden')) { cita.profesional = null; $equipo.attr('aria-pressed', false); }
    $('#barra').prop('hidden', !elegidos.length);
    $('#barra .err').text(hay ? '' : 'Nadie del equipo hace todos esos servicios. Quita alguno y agéndalo en otra cita.');
    $('#seguir').prop('disabled', !hay);
  }

  function elegirDia($d) {
    if (!$d.length) return;
    marcar($('.day'), $d);
    cita.fecha = $d.attr('data-fecha');
    texto.fecha = $d.data('resumen');
    $('.day').closest('section').find('.err').text('');
  }

  $('#bookf')
    // Se copia la elección antes de que el envío general lea el formulario.
    .on('submit', function () { $.each(cita, (k, v) => { this.elements[k].value = v; }); })
    // Si otra persona tomó la hora, vuelve a las horas libres y dice por qué.
    .on('sitio:fallo', (e, mensaje) => cargarHoras().always(() => {
      if (siguiente() !== paso) mostrar(siguiente());
      $pasos.find(`[data-paso=${paso}] .err`).first().text(mensaje);
    }));
});
