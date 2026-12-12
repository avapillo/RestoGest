// Inicializa los modales, formularios y controles cuando el HTML está disponible.
document.addEventListener('DOMContentLoaded', () => {

    // Botones que abren y cierran el modal de registro de producto
  const botonesAbrirModalPedido = document.querySelectorAll('.btn-tomar-pedido');
  const btnCerrarModalPedido = document.getElementById('btnCerrarModal');
  const modalProducto = document.getElementById('modalProducto');
  const avisoCajaPedidos = document.getElementById('avisoCajaPedidos');
  const btnAbrirModalMesa = document.getElementById('btnAbrirModalMesa');
  const btnCerrarModalMesa = document.getElementById('btnCerrarModalMesa');
  const modalMesa = document.getElementById('modalMesa');
  const formPedido = document.getElementById('formProducto');
  const inputSeccion = document.getElementById('fk_id_seccion');
  const inputMesa = document.getElementById('fk_id_mesa');
  const nombreSeccionPedido = document.getElementById('nombreSeccionPedido');
  const numeroMesaPedido = document.getElementById('numeroMesaPedido');
  const listaProductosPedido = document.getElementById('listaProductosPedido');
  let actualizarFilas = () => {};
  let cajaAbierta = false;
  let esPedidoNuevo = true;

  const botonesCobrar = [...document.querySelectorAll('.btn-pedido-cobrar')];

  /**
   * Consulta si la caja está abierta y sincroniza los controles de pedidos y cobros.
   * La URL y la respuesta JSON dependen del elemento HTML `avisoCajaPedidos`
   * (`data-url`) y del contrato del backend, que debe entregar `abierta`.
   *
   * @returns {Promise<boolean>} Indica si la caja está abierta.
   */
  const actualizarEstadoCaja = async () => {
    const botonesDePedido = [...botonesAbrirModalPedido, ...botonesCobrar];
    botonesDePedido.forEach(boton => {
      boton.disabled = true;
    });

    if (avisoCajaPedidos) {
      avisoCajaPedidos.hidden = false;
      avisoCajaPedidos.textContent = 'Verificando el estado de caja...';
    }

    try {
      const response = await fetch(avisoCajaPedidos.dataset.url, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
      });
      if (!response.ok) throw new Error('No se pudo consultar la caja.');

      const estadoCaja = await response.json();
      cajaAbierta = estadoCaja.abierta === true;
      botonesAbrirModalPedido.forEach(boton => {
    boton.disabled = !cajaAbierta;
});

botonesCobrar.forEach(boton => {
    boton.disabled =
        !cajaAbierta || boton.dataset.puedeCobrar === '0';
});

      if (avisoCajaPedidos) {
        avisoCajaPedidos.hidden = cajaAbierta;
        avisoCajaPedidos.textContent = cajaAbierta
          ? ''
          : 'La caja está cerrada. Ábrela para tomar pedidos o registrar cobros.';
      }
    } catch (error) {
      cajaAbierta = false;
      if (avisoCajaPedidos) {
        avisoCajaPedidos.hidden = false;
        avisoCajaPedidos.textContent = 'No se pudo verificar la caja. No se pueden tomar pedidos ni registrar cobros.';
      }
    }

    return cajaAbierta;
  };

  // Comprueba la caja al cargar la grilla de mesas y habilita o bloquea sus acciones.
  actualizarEstadoCaja();

  const btnAbrirModalSecciones = document.getElementById('btnAbrirModalSecciones');
  const btnCerrarModalSecciones = document.getElementById('btnCerrarModalSecciones');
  const modalSecciones = document.getElementById('modalSecciones');
  const listaSecciones = document.getElementById('listaSecciones');
  const modalEditarSeccion = document.getElementById('modalEditarSeccion');
  const btnCerrarEditarSeccion = document.getElementById('btnCerrarEditarSeccion');
  const inputEditarSeccionId = document.getElementById('edit_seccion_id');
  const inputEditarSeccionNombre = document.getElementById('edit_seccion_nombre');

  /**
   * Obtiene y muestra las secciones dentro del modal correspondiente.
   * La URL y el fragmento HTML devuelto dependen del elemento `listaSecciones`
   * y de la respuesta del backend.
   *
   * @returns {Promise<void>}
   */
  const cargarSecciones = async () => {
    if (!listaSecciones) return;

    listaSecciones.innerHTML = '<p class="cargando-secciones">Cargando secciones...</p>';

    try {
      const response = await fetch(listaSecciones.dataset.url, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      });
      if (!response.ok) throw new Error('No se pudieron cargar las secciones.');
      listaSecciones.innerHTML = await response.text();
    } catch (error) {
      listaSecciones.innerHTML = '<p class="sin-secciones">No se pudieron cargar las secciones.</p>';
    }
  };

  if (btnAbrirModalSecciones && modalSecciones) {
    // #btnAbrirModalSecciones abre la grilla de secciones y solicita sus registros.
    btnAbrirModalSecciones.addEventListener('click', () => {
      modalSecciones.classList.remove('hidden');
      cargarSecciones();
    });
  }

  if (btnCerrarModalSecciones && modalSecciones) {
    btnCerrarModalSecciones.addEventListener('click', () => modalSecciones.classList.add('hidden'));
  }

  if (listaSecciones) {
    // .btn-modificar-seccion de la grilla abre el formulario de edición de sección.
    listaSecciones.addEventListener('click', event => {
      const botonEditar = event.target.closest('.btn-modificar-seccion');
      if (!botonEditar) return;

      if (inputEditarSeccionId) inputEditarSeccionId.value = botonEditar.dataset.id;
      if (inputEditarSeccionNombre) inputEditarSeccionNombre.value = botonEditar.dataset.nombre;
      if (modalEditarSeccion) modalEditarSeccion.classList.remove('hidden');
    });
  }

  if (btnCerrarEditarSeccion && modalEditarSeccion) {
    btnCerrarEditarSeccion.addEventListener('click', () => modalEditarSeccion.classList.add('hidden'));
  }

  /**
   * Deja el formulario con una sola fila vacía y restablece sus controles.
   * La fila inicial y sus selectores deben existir en el HTML.
   *
   * @returns {void}
   */
  const limpiarFilasPedido = () => {
    if (!listaProductosPedido) return;

    const filas = [...listaProductosPedido.querySelectorAll('.fila-item-producto')];
    filas.slice(1).forEach(fila => fila.remove());
    const fila = filas[0];
    if (!fila) return;

    fila.querySelector('.selector-categoria').value = '';
    fila.querySelector('.selector-producto').value = '';
    fila.querySelector('.selector-producto').disabled = true;
    fila.querySelector('input[type="number"]').value = '1';
    fila.querySelector('input[type="text"]').value = '';
    [...fila.querySelector('.selector-producto').options].forEach(option => {
      option.hidden = false;
      option.disabled = false;
    });
    actualizarFilas();
  };

  /**
   * Muestra u oculta las acciones para agregar o quitar filas de productos.
   *
   * @param {boolean} visible Indica si las acciones deben mostrarse.
   * @returns {void}
   */
  const configurarAccionesProductosPedido = (visible) => {
    if (!listaProductosPedido) return;
    listaProductosPedido
      .querySelectorAll('.acciones-item-producto')
      .forEach(acciones => {
        acciones.hidden = !visible;
      });
  };

  /**
   * Prepara el formulario y el modal reutilizados para registrar un pedido nuevo.
   * Restablece sus datos y cambia la acción del formulario a la URL de creación
   * definida en el HTML (`data-create-url`).
   *
   * @returns {void}
   */
  const prepararNuevoPedido = () => {
    if (!formPedido) return;

    esPedidoNuevo = true;
    formPedido.reset();
    limpiarFilasPedido();
    configurarAccionesProductosPedido(true);
    formPedido.action = formPedido.dataset.createUrl;
    modalProducto.querySelector('h3').textContent = 'Agregar Pedido';
    const botonGuardarPedido = formPedido.querySelector('button[type="submit"]');
    botonGuardarPedido.textContent = 'Registrar Pedido';
    botonGuardarPedido.hidden = false;
    document.getElementById('btnAgregarPedidoDesdeModificar').hidden = true;
    };
  const btnAgregarPedidoDesdeModificar = document.getElementById('btnAgregarPedidoDesdeModificar');

if (btnAgregarPedidoDesdeModificar) {
// Este botón prepara una nueva grilla de pedido conservando la mesa y sección actuales.
  btnAgregarPedidoDesdeModificar.addEventListener('click', () => {
    const seccionId = inputSeccion.value;
    const mesaId = inputMesa.value;
    const seccionNombre = nombreSeccionPedido.textContent;
    const mesaNumero = numeroMesaPedido.textContent;

    prepararNuevoPedido();

    inputSeccion.value = seccionId;
    inputMesa.value = mesaId;
    nombreSeccionPedido.textContent = seccionNombre;
    numeroMesaPedido.textContent = mesaNumero;
  });
}

  if (modalProducto) {
    // .btn-tomar-pedido abre la grilla para cargar productos en el pedido de esa mesa.
    botonesAbrirModalPedido.forEach(boton => boton.addEventListener('click', async () => {
      if (!await actualizarEstadoCaja()) return;

      prepararNuevoPedido();
      inputSeccion.value = boton.dataset.seccionId;
      inputMesa.value = boton.dataset.mesaId;
      nombreSeccionPedido.textContent = boton.dataset.seccionNombre;
      numeroMesaPedido.textContent = `Mesa N° ${boton.dataset.mesaNumero}`;
      modalProducto.classList.remove('hidden');
    }));
  }


  if (btnCerrarModalPedido && modalProducto) {
    btnCerrarModalPedido.addEventListener('click', () => {
      modalProducto.classList.add('hidden');
     // if (formProducto) formProducto.reset(); // Limpia los campos al cerrar
    });
  }

  if (btnAbrirModalMesa && modalMesa) {
    // #btnAbrirModalMesa muestra la grilla/formulario para registrar una mesa.
    btnAbrirModalMesa.addEventListener('click', () => modalMesa.classList.remove('hidden'));
  }

  if (btnCerrarModalMesa && modalMesa) {
    btnCerrarModalMesa.addEventListener('click', () => modalMesa.classList.add('hidden'));
  }

  if (listaProductosPedido) {
    // Mantiene consecutivos los índices enviados como items[n] y los IDs asociados
    // después de agregar, quitar o reconstruir filas.
    actualizarFilas = () => {
      const filas = [...listaProductosPedido.querySelectorAll('.fila-item-producto')];

      filas.forEach((fila, indice) => {
        fila.querySelectorAll('[name]').forEach(campo => {
          campo.name = campo.name.replace(/items\[\d+\]/, `items[${indice}]`);
        });
        fila.querySelectorAll('[id]').forEach(campo => {
          campo.id = campo.id.replace(/-item-\d+$/, `-item-${indice}`);
        });
        fila.querySelectorAll('label[for]').forEach(label => {
          label.htmlFor = label.htmlFor.replace(/-item-\d+$/, `-item-${indice}`);
        });
        fila.querySelector('[data-accion="quitar"]').disabled = filas.length === 1;
      });
    };

    listaProductosPedido.addEventListener('change', event => {
      if (!event.target.matches('.selector-categoria')) return;

      // Solo habilita y muestra productos cuya categoría coincide con la elegida.
      // La relación categoría-producto proviene de los atributos data-categoria del HTML.
      const fila = event.target.closest('.fila-item-producto');
      const selectProducto = fila.querySelector('.selector-producto');
      const categoriaId = event.target.value;

      selectProducto.value = '';
      selectProducto.disabled = !categoriaId;
      [...selectProducto.options].forEach(option => {
        if (!option.value) return;
        option.hidden = option.dataset.categoria !== categoriaId;
        option.disabled = option.dataset.categoria !== categoriaId;
      });
    });

    // Los botones data-accion agregan o quitan filas en la grilla de productos del pedido.
    listaProductosPedido.addEventListener('click', event => {
      const boton = event.target.closest('[data-accion]');
      if (!boton) return;

      const fila = boton.closest('.fila-item-producto');
      if (boton.dataset.accion === 'agregar') {
        const nuevaFila = fila.cloneNode(true);
        nuevaFila.querySelector('.selector-categoria').value = '';
        nuevaFila.querySelector('.selector-producto').value = '';
        nuevaFila.querySelector('.selector-producto').disabled = true;
        nuevaFila.querySelector('input[type="number"]').value = '1';
        nuevaFila.querySelector('input[type="text"]').value = '';
        [...nuevaFila.querySelector('.selector-producto').options].forEach(option => {
          option.hidden = false;
          option.disabled = false;
        });
        fila.after(nuevaFila);
      } else if (boton.dataset.accion === 'quitar' && listaProductosPedido.children.length > 1) {
        fila.remove();
      }

      actualizarFilas();
    });

    actualizarFilas();
  }

  if (formPedido) {
    formPedido.addEventListener('submit', event => {
      // Segunda validación local para impedir el envío si la caja se cerró
      // después de habilitar o abrir el formulario.
      if (esPedidoNuevo && !cajaAbierta) {
        event.preventDefault();
        if (avisoCajaPedidos) {
          avisoCajaPedidos.hidden = false;
          avisoCajaPedidos.textContent = 'La caja está cerrada. Ábrela antes de tomar un pedido.';
        }
      }
    });
  }

  // .btn-pedido-modificar abre la grilla del pedido con sus productos para editarlo.
  document.querySelectorAll('.btn-pedido-modificar:not(:disabled)').forEach(boton => {
    boton.addEventListener('click', () => {
      // El modal de creación se reutiliza para editar: se carga el pedido y se
      // ajustan la URL, el título y las acciones para representar ese modo.
      prepararNuevoPedido();
      esPedidoNuevo = false;
      formPedido.action = boton.dataset.updateUrl;
      inputSeccion.value = boton.dataset.seccionId;
      inputMesa.value = boton.dataset.mesaId;
      document.getElementById('es_para_llevar').value = boton.dataset.paraLlevar;

      const items = JSON.parse(boton.dataset.items);
      const filaBase = listaProductosPedido.querySelector('.fila-item-producto');

      items.forEach((item, indice) => {
        const fila = indice === 0 ? filaBase : filaBase.cloneNode(true);
        if (indice > 0) listaProductosPedido.append(fila);

        const categoria = fila.querySelector('.selector-categoria');
        const producto = fila.querySelector('.selector-producto');
        categoria.value = item.fk_id_categoria;
        categoria.dispatchEvent(new Event('change', { bubbles: true }));
        producto.value = item.fk_id_producto;
        fila.querySelector('input[type="number"]').value = item.cantidad;
        fila.querySelector('input[type="text"]').value = item.descripcion || '';
      });

      actualizarFilas();
      modalProducto.querySelector('h3').textContent = 'Modificar Pedido';
      const botonGuardarPedido = formPedido.querySelector('button[type="submit"]');
      botonGuardarPedido.textContent = 'Guardar cambios';
      botonGuardarPedido.hidden = true;
      document.getElementById('btnAgregarPedidoDesdeModificar').hidden = false;
      configurarAccionesProductosPedido(false);
      modalProducto.classList.remove('hidden');
    });
  });

  const modalCobrar = document.getElementById('modalCobrar');
  const formCobrar = document.getElementById('formCobrar');
  const cerrarModalCobro = document.getElementById('btnCerrarModalCobro');
  const tipoPagoSelect = document.getElementById('fk_tipo_pago');
  const datosClientePendiente = document.getElementById('datosClientePendiente');
  const nombreClientePendiente = document.getElementById('pagoNombreCliente');
  const modalMensajePedidoIncompleto = document.getElementById('modalMensajePedidoIncompleto');
  const btnCerrarErrorPedido = document.getElementById('btnCerrarErrorPedido');

  const actualizarCamposPendiente = () => {
    const esPendiente = tipoPagoSelect.value === String(window.tipoPagoPendienteId);
    datosClientePendiente.hidden = !esPendiente;
    nombreClientePendiente.required = esPendiente;
  };

  // Al elegir "Cobro Pendiente" muestra los campos del cliente en el modal de pago.
  tipoPagoSelect?.addEventListener('change', actualizarCamposPendiente);

  btnCerrarErrorPedido?.addEventListener('click', () => modalMensajePedidoIncompleto.remove());

  modalMensajePedidoIncompleto?.addEventListener('click', evento => {
    if (evento.target === modalMensajePedidoIncompleto) {
      modalMensajePedidoIncompleto.remove();
    }
  });

   // .btn-pedido-cobrar abre la grilla de cobro para un pedido o para el consumo de mesa.
   botonesCobrar.forEach(boton => {
    boton.addEventListener('click', async () => {
      if (!await actualizarEstadoCaja()) return;
      if (boton.dataset.puedeCobrar === '0') return;

      const esCobroMesa = boton.dataset.tipoCobro === 'mesa';

      formCobrar.reset();
      actualizarCamposPendiente();

      document.getElementById('pagoIdPedido').value =
        esCobroMesa ? '' : boton.dataset.orderId;

      document.getElementById('pagoIdMesa').value =
        esCobroMesa ? boton.dataset.mesaId : '';

      document.getElementById('totalCobroPedido').textContent =
        `$${Number(boton.dataset.total).toLocaleString('es-CL')}`;

      modalCobrar.querySelector('h3').textContent =
        esCobroMesa ? 'Cobrar consumo de mesa' : 'Cobrar bebida';

      modalCobrar.classList.remove('hidden');
    });
  });

  if (cerrarModalCobro && modalCobrar) {
    cerrarModalCobro.addEventListener('click', () => modalCobrar.classList.add('hidden'));
  }

  if (formCobrar) {
    // Impide enviar la grilla de cobro si la caja se cerró mientras estaba abierta.
    formCobrar.addEventListener('submit', event => {
      // Se vuelve a validar el estado justo antes de enviar el cobro.
      if (!cajaAbierta) {
        event.preventDefault();
        if (avisoCajaPedidos) {
          avisoCajaPedidos.hidden = false;
          avisoCajaPedidos.textContent = 'La caja está cerrada. Ábrela antes de registrar un cobro.';
        }
      }
    });
  }

  // .btn-filtro navega a la grilla de mesas de la sección seleccionada.
  document.querySelectorAll('.btn-filtro').forEach(boton => {
    boton.addEventListener('click', () => {
      const seccionId = boton.getAttribute('data-id');
      window.location.href = `/Mesas?fk_id_seccion=${seccionId}`;
    });
  });

  /*
   * Resumen de bloques:
   * - Estado de caja: consulta al backend y bloquea pedidos/cobros cuando no está abierta.
   * - Secciones: carga su contenido y permite abrir/cerrar los modales de administración.
   * - Pedidos: prepara el formulario reutilizable para crear o modificar y conserva
   *   la sección y mesa seleccionadas al iniciar un pedido nuevo desde la edición.
   * - Productos: filtra opciones por categoría, administra filas y reindexa items[n]
   *   para que el formulario envíe nombres e IDs coherentes.
   * - Cobros: configura el modal para consumo de mesa o bebida y valida la caja antes
   *   de mostrar o enviar el cobro.
   * - Filtro de mesas: navega a la sección seleccionada.
   *
   * Antes de modificarlo, considerar que los selectores, IDs, clases y atributos
   * data-* dependen del HTML; las URL, el JSON de estado de caja y el contenido
   * de secciones dependen del backend. Los nombres items[n] también deben coincidir
   * con lo que espera el servidor.
   */
});
