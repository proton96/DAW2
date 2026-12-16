(() => {
  const API_URL = 'muebles_api.php';
  const PRECIO_SIN_LIMITE = 260;

  const estado = {
    title: '',
    company: '',
    price: null,
    page: 1,
    limit: 6,
  };

  const formFiltros = document.getElementById('form-filtros');
  const inputTitulo = document.getElementById('filtro-titulo');
  const listaMarcas = document.getElementById('lista-marcas');
  const inputPrecio = document.getElementById('filtro-precio');
  const valorPrecio = document.getElementById('valor-precio');
  const selectLimite = document.getElementById('filtro-limite');
  const btnLimpiar = document.getElementById('btn-limpiar');
  const gridMuebles = document.getElementById('grid-muebles');
  const paginacionNav = document.getElementById('paginacion');
  const resumenResultados = document.getElementById('resumen-resultados');
  const mensajeEstado = document.getElementById('mensaje-estado');
  const ultimaPeticion = document.getElementById('ultima-peticion');

  const formateadorPrecio = new Intl.NumberFormat('es-ES', {
    style: 'currency',
    currency: 'EUR',
  });

  let temporizadorBusqueda = null;

  function construirUrl() {
    const params = new URLSearchParams();

    if (estado.title.trim() !== '') {
      params.set('title', estado.title.trim());
    }
    if (estado.company !== '') {
      params.set('company', estado.company);
    }
    if (estado.price !== null) {
      params.set('price', String(estado.price));
    }

    params.set('page', String(estado.page));
    params.set('limit', String(estado.limit));

    return `${API_URL}?${params.toString()}`;
  }

  function mostrarMensaje(texto, esError = false) {
    mensajeEstado.textContent = texto;
    mensajeEstado.classList.remove('oculto', 'error');
    if (esError) {
      mensajeEstado.classList.add('error');
    }
  }

  function ocultarMensaje() {
    mensajeEstado.textContent = '';
    mensajeEstado.classList.add('oculto');
    mensajeEstado.classList.remove('error');
  }

  function renderizarMuebles(productos) {
    gridMuebles.innerHTML = '';

    if (productos.length === 0) {
      mostrarMensaje('No se han encontrado muebles con los filtros seleccionados.');
      return;
    }

    ocultarMensaje();

    const fragmento = document.createDocumentFragment();

    productos.forEach((mueble) => {
      const tarjeta = document.createElement('article');
      tarjeta.className = 'tarjeta-mueble';

      const contenedorImg = document.createElement('div');
      contenedorImg.className = 'tarjeta-imagen';

      const img = document.createElement('img');
      img.src = mueble.image;
      img.alt = mueble.title;
      img.loading = 'lazy';
      contenedorImg.appendChild(img);

      const cuerpo = document.createElement('div');
      cuerpo.className = 'tarjeta-cuerpo';

      const marca = document.createElement('span');
      marca.className = 'tarjeta-marca';
      marca.textContent = mueble.company;

      const titulo = document.createElement('h2');
      titulo.className = 'tarjeta-titulo';
      titulo.textContent = mueble.title;

      const pie = document.createElement('div');
      pie.className = 'tarjeta-pie';

      const precio = document.createElement('span');
      precio.className = 'tarjeta-precio';
      precio.textContent = formateadorPrecio.format(mueble.price);

      const idSpan = document.createElement('span');
      idSpan.className = 'tarjeta-id';
      idSpan.textContent = `#${mueble.id}`;

      pie.append(precio, idSpan);
      cuerpo.append(marca, titulo, pie);
      tarjeta.append(contenedorImg, cuerpo);
      fragmento.appendChild(tarjeta);
    });

    gridMuebles.appendChild(fragmento);
  }

  function renderizarPaginacion(paginacion) {
    paginacionNav.innerHTML = '';

    if (!paginacion || paginacion.total_pages <= 1) {
      return;
    }

    const crearBoton = (texto, paginaDestino, deshabilitado = false, activa = false) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'btn-pagina' + (activa ? ' activa' : '');
      btn.textContent = texto;
      btn.disabled = deshabilitado;

      if (!deshabilitado && !activa) {
        btn.addEventListener('click', () => {
          estado.page = paginaDestino;
          cargarMuebles();
        });
      }

      return btn;
    };

    paginacionNav.appendChild(
      crearBoton('Anterior', paginacion.page - 1, !paginacion.has_prev)
    );

    for (let i = 1; i <= paginacion.total_pages; i += 1) {
      paginacionNav.appendChild(crearBoton(String(i), i, false, i === paginacion.page));
    }

    paginacionNav.appendChild(
      crearBoton('Siguiente', paginacion.page + 1, !paginacion.has_next)
    );
  }

  function actualizarResumen(cantidadMostrada, paginacion) {
    if (!paginacion || paginacion.total === 0) {
      resumenResultados.textContent = '0 muebles encontrados';
      return;
    }

    resumenResultados.textContent =
      `Mostrando ${cantidadMostrada} de ${paginacion.total} muebles · Página ${paginacion.page} de ${paginacion.total_pages}`;
  }

  async function cargarMuebles() {
    const url = construirUrl();
    ultimaPeticion.textContent = url;
    resumenResultados.textContent = 'Cargando muebles...';

    try {
      const respuesta = await fetch(url, {
        headers: { Accept: 'application/json' },
      });

      const json = await respuesta.json();

      if (!respuesta.ok) {
        gridMuebles.innerHTML = '';
        paginacionNav.innerHTML = '';
        resumenResultados.textContent = `Error HTTP ${respuesta.status}`;
        const detalle = Array.isArray(json.details) && json.details.length > 0
          ? ' ' + json.details.map((d) => d.reason).join(' ')
          : '';
        mostrarMensaje(`${json.message || 'Error al consultar la API.'}${detalle}`, true);
        return;
      }

      renderizarMuebles(json.data || []);
      renderizarPaginacion(json.pagination);
      actualizarResumen((json.data || []).length, json.pagination);
    } catch (error) {
      gridMuebles.innerHTML = '';
      paginacionNav.innerHTML = '';
      resumenResultados.textContent = 'Sin conexión con la API';
      mostrarMensaje(
        'No se pudo conectar con muebles_api.php. Comprueba que el servidor PHP y MySQL están en marcha.',
        true
      );
    }
  }

  // Eventos de filtros
  formFiltros.addEventListener('submit', (evento) => {
    evento.preventDefault();
    estado.title = inputTitulo.value;
    estado.page = 1;
    cargarMuebles();
  });

  inputTitulo.addEventListener('input', () => {
    clearTimeout(temporizadorBusqueda);
    temporizadorBusqueda = setTimeout(() => {
      estado.title = inputTitulo.value;
      estado.page = 1;
      cargarMuebles();
    }, 300);
  });

  listaMarcas.addEventListener('click', (evento) => {
    const boton = evento.target.closest('.btn-marca');
    if (!boton) return;

    listaMarcas.querySelectorAll('.btn-marca').forEach((b) => b.classList.remove('activa'));
    boton.classList.add('activa');

    estado.company = boton.dataset.company || '';
    estado.page = 1;
    cargarMuebles();
  });

  inputPrecio.addEventListener('input', () => {
    const valor = Number(inputPrecio.value);
    if (valor >= PRECIO_SIN_LIMITE) {
      valorPrecio.textContent = 'Sin límite';
      estado.price = null;
    } else {
      valorPrecio.textContent = `Hasta ${valor} €`;
      estado.price = valor;
    }
  });

  inputPrecio.addEventListener('change', () => {
    estado.page = 1;
    cargarMuebles();
  });

  selectLimite.addEventListener('change', () => {
    estado.limit = Number(selectLimite.value);
    estado.page = 1;
    cargarMuebles();
  });

  btnLimpiar.addEventListener('click', () => {
    estado.title = '';
    estado.company = '';
    estado.price = null;
    estado.page = 1;
    estado.limit = 6;

    inputTitulo.value = '';
    inputPrecio.value = String(PRECIO_SIN_LIMITE);
    valorPrecio.textContent = 'Sin límite';
    selectLimite.value = '6';

    listaMarcas.querySelectorAll('.btn-marca').forEach((b) => {
      b.classList.toggle('activa', (b.dataset.company || '') === '');
    });

    cargarMuebles();
  });

  // Carga inicial
  cargarMuebles();
})();
