document.addEventListener('DOMContentLoaded', () => {
  // Oculta las contraseñas y restablece el texto accesible de sus botones.
  const ocultarCamposContrasenia = contenedor => {
    contenedor.querySelectorAll('[data-toggle-password]').forEach(button => {
      const input = document.getElementById(button.dataset.togglePassword);
      if (!input) return;

      input.type = 'password';
      button.textContent = 'Mostrar';
      button.setAttribute('aria-label', `Mostrar ${button.dataset.togglePassword.includes('confirmation') ? 'confirmación de contraseña' : 'contraseña'}`);
    });
  };

  // Los botones data-toggle-password muestran u ocultan el campo de contraseña asociado.
  document.querySelectorAll('[data-toggle-password]').forEach(button => {
    button.addEventListener('click', () => {
      const input = document.getElementById(button.dataset.togglePassword);
      if (!input) return;

      const isVisible = input.type === 'text';
      input.type = isVisible ? 'password' : 'text';
      button.textContent = isVisible ? 'Mostrar' : 'Ocultar';
      button.setAttribute('aria-label', `${isVisible ? 'Mostrar' : 'Ocultar'} ${button.dataset.togglePassword.includes('confirmation') ? 'confirmación de contraseña' : 'contraseña'}`);
    });
  });

  // ==========================================
  // 1. MODAL NUEVO USUARIO
  // ==========================================
  const btnAbrirModalUsuario = document.getElementById('btnAbrirNuevoUsuario'); // Botón para abrir el modal principal
  const btnCerrarModalUsuario = document.getElementById('btnCerrarModal');
  const modalUsuario = document.getElementById('modalUsuario');
  const formUsuario = document.getElementById('formUsuario');

  // #btnAbrirNuevoUsuario abre la grilla de alta y reinicia sus campos de contraseña y roles.
  if (btnAbrirModalUsuario && modalUsuario) {
    btnAbrirModalUsuario.addEventListener('click', () => {
      ocultarCamposContrasenia(modalUsuario);
      modalUsuario.classList.remove('hidden');
      actualizarRolesNuevo();
    });
  }

  if (btnCerrarModalUsuario && modalUsuario) {
    btnCerrarModalUsuario.addEventListener('click', () => {
      modalUsuario.classList.add('hidden');
      ocultarCamposContrasenia(modalUsuario);
      if (formUsuario) formUsuario.reset(); // Limpia los campos al cerrar

      // Reinicia el contenedor de roles a un solo select inicial
      const contenedorNuevo = document.getElementById('contenedorCombosNuevo');
      if (contenedorNuevo) {
        const primerCombo = contenedorNuevo.querySelector('.combo-rol-item');
        contenedorNuevo.innerHTML = '';
        if (primerCombo) contenedorNuevo.appendChild(primerCombo);
        actualizarRolesNuevo();
      }
    });
  }

  // ==========================================
  // MODAL Y LISTADO DE ROLES
  // ==========================================
  const btnAbrirModalRoles = document.getElementById('btnAbrirModalRoles');
  const btnCerrarModalRoles = document.getElementById('btnCerrarModalRoles');
  const modalRoles = document.getElementById('modalRoles');
  const listaRoles = document.getElementById('listaRoles');
  const modalEditarRol = document.getElementById('modalEditarRol');
  const btnCerrarEditarRol = document.getElementById('btnCerrarEditarRol');
  const inputEditarRolId = document.getElementById('edit_rol_id');
  const inputEditarRolNombre = document.getElementById('edit_rol_nombre');

  // Obtiene el HTML de la grilla de roles desde la URL configurada en #listaRoles.
  const cargarRoles = async () => {
    if (!listaRoles) return;

    listaRoles.innerHTML = '<p class="cargando-roles">Cargando roles...</p>';

    try {
      const response = await fetch(listaRoles.dataset.url, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      });
      if (!response.ok) throw new Error('No se pudieron cargar los roles.');
      listaRoles.innerHTML = await response.text();
    } catch (error) {
      listaRoles.innerHTML = '<p class="sin-roles">No se pudieron cargar los roles.</p>';
    }
  };

  // #btnAbrirModalRoles abre la grilla y actualiza sus registros desde el servidor.
  if (btnAbrirModalRoles && modalRoles) {
    btnAbrirModalRoles.addEventListener('click', () => {
      modalRoles.classList.remove('hidden');
      cargarRoles();
    });
  }

  if (btnCerrarModalRoles && modalRoles) {
    btnCerrarModalRoles.addEventListener('click', () => {
      modalRoles.classList.add('hidden');
    });
  }

  if (listaRoles) {
    // Los botones .btn-modificar-rol de la grilla abren el formulario del rol seleccionado.
    listaRoles.addEventListener('click', event => {
      const botonEditarRol = event.target.closest('.btn-modificar-rol');
      if (!botonEditarRol) return;

      if (inputEditarRolId) inputEditarRolId.value = botonEditarRol.dataset.id;
      if (inputEditarRolNombre) inputEditarRolNombre.value = botonEditarRol.dataset.nombre;
      if (modalEditarRol) modalEditarRol.classList.remove('hidden');
    });
  }

  if (btnCerrarEditarRol && modalEditarRol) {
    btnCerrarEditarRol.addEventListener('click', () => {
      modalEditarRol.classList.add('hidden');
    });
  }

  // ==========================================
  // FUNCIÓN AUXILIAR PARA CREAR Y ELIMINAR SELECTS
  // ==========================================
  // Construye un selector de rol y su botón para quitarlo del formulario.
  function crearComboRol(valorSeleccionado = '') {
    // Clonamos las opciones del primer select que ya existe en el HTML
    const selectBase = document.querySelector('select[name="roles[]"]') || document.getElementById('id_rol_usuario');

    const div = document.createElement('div');
    div.className = 'combo-rol-item';
    div.style.display = 'flex';
    div.style.gap = '8px';
    div.style.marginBottom = '8px';

    const select = document.createElement('select');
    select.name = 'roles[]';
    select.className = 'select-categoria';
    select.required = true;

    if (selectBase) {
      select.innerHTML = selectBase.innerHTML;
      select.querySelectorAll('option').forEach(option => {
        option.hidden = false;
      });
    }

    if (valorSeleccionado) {
      select.value = valorSeleccionado;
    }

    // Botón con ❌ para eliminar este rol de la lista
    const btnEliminar = document.createElement('button');
    btnEliminar.type = 'button';
    btnEliminar.className = 'btn-accion btn-eliminar';
    btnEliminar.innerText = '❌';
    btnEliminar.title = 'Quitar este rol';
    btnEliminar.onclick = () => div.remove();

    div.appendChild(select);
    div.appendChild(btnEliminar);

    return div;
  }

  // Mantiene las selecciones de roles consistentes y trata al rol administrador como exclusivo.
  function configurarRolesExclusivos(contenedor, btnAgregar) {
    // Revisa los selectores: si hay administrador, elimina los roles adicionales.
    const actualizar = () => {
      const selects = [...contenedor.querySelectorAll('select[name="roles[]"]')];
      const selectAdmin = selects.find(select => {
        const rol = select.selectedOptions[0]?.textContent.trim().toLowerCase();
        return rol?.startsWith('admin');
      });

      if (selectAdmin) {
        const opcionAdmin = selectAdmin.selectedOptions[0];
        selects.forEach(select => {
          if (select !== selectAdmin) {
            select.closest('.combo-rol-item')?.remove();
            return;
          }

          [...select.options].forEach(option => {
            option.hidden = option.value !== '' && option !== opcionAdmin;
          });
        });
      } else {
        contenedor.querySelectorAll('select[name="roles[]"] option').forEach(option => {
          option.hidden = false;
        });
      }

      if (btnAgregar) btnAgregar.hidden = Boolean(selectAdmin);
    };

    contenedor.addEventListener('change', actualizar);
    contenedor.addEventListener('click', event => {
      if (event.target.closest('.btn-eliminar')) actualizar();
    });
    actualizar();

    return actualizar;
  }

  // #btnAgregarComboNuevo agrega un selector a la grilla del formulario de alta.
  const btnAgregarRolNuevo = document.getElementById('btnAgregarComboNuevo');
  const contenedorNuevo = document.getElementById('contenedorCombosNuevo');
  const actualizarRolesNuevo = contenedorNuevo
    ? configurarRolesExclusivos(contenedorNuevo, btnAgregarRolNuevo)
    : () => {};

  if (btnAgregarRolNuevo && contenedorNuevo) {
    btnAgregarRolNuevo.addEventListener('click', () => {
      contenedorNuevo.appendChild(crearComboRol());
      actualizarRolesNuevo();
    });
  }

  // ==========================================
  // 2. MODAL MODIFICAR USUARIO
  // ==========================================
  const modalEditar = document.getElementById('modalEditarUsuario');
  const btnCerrarEditar = document.getElementById('btnCerrarModalEditar');
  const inputEditId = document.getElementById('edit_id');
  const inputEditNombre = document.getElementById('edit_nombre');
  const inputEditGmail = document.getElementById('edit_gmail');
  const contenedorEditar = document.getElementById('contenedorCombosEditar');
  const btnAgregarRolEditar = document.getElementById('btnAgregarComboEditar');
  const actualizarRolesEditar = contenedorEditar
    ? configurarRolesExclusivos(contenedorEditar, btnAgregarRolEditar)
    : () => {};

  // #btnAgregarComboEditar agrega un selector a la grilla de edición.
  if (btnAgregarRolEditar && contenedorEditar) {
    btnAgregarRolEditar.addEventListener('click', () => {
      contenedorEditar.appendChild(crearComboRol());
      actualizarRolesEditar();
    });
  }

  // Los botones .btn-modificar de las tarjetas cargan y abren la grilla de edición de usuario.
  document.querySelectorAll('.btn-modificar').forEach(boton => {
    boton.addEventListener('click', () => {
      const id = boton.getAttribute('data-id');
      const nombre = boton.getAttribute('data-nombre');
      const gmail = boton.getAttribute('data-gmail');

      // Leemos el array de IDs de roles desde el atributo data-roles='@json(...)'
      const rolesData = boton.getAttribute('data-roles');
      let rolesArray = [];

      try {
        rolesArray = rolesData ? JSON.parse(rolesData) : [];
      } catch (e) {
        rolesArray = [];
      }

      // Asignación de datos básicos
      if (inputEditId) inputEditId.value = id;
      if (inputEditNombre) inputEditNombre.value = nombre;
      if (inputEditGmail) inputEditGmail.value = gmail;
      ocultarCamposContrasenia(modalEditar);
      document.getElementById('edit_contrasenia').value = '';

      // Cargar comboboxes por cada rol en el modal de edición
      if (contenedorEditar) {
        contenedorEditar.innerHTML = ''; // Limpiamos combos previos

        if (rolesArray.length > 0) {
          // Crea un combobox por cada rol asignado
          rolesArray.forEach(idRol => {
            contenedorEditar.appendChild(crearComboRol(idRol));
          });
        } else {
          // Si no tiene roles, crea un combobox vacío
          contenedorEditar.appendChild(crearComboRol());
        }

        actualizarRolesEditar();
      }

      if (modalEditar) modalEditar.classList.remove('hidden');
    });
  });

  if (btnCerrarEditar && modalEditar) {
    btnCerrarEditar.addEventListener('click', () => {
      modalEditar.classList.add('hidden');
      ocultarCamposContrasenia(modalEditar);
      document.getElementById('edit_contrasenia').value = '';
    });
  }
});
