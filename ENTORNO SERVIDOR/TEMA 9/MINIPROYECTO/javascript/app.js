/*
 * JavaScript del Club Deportivo Atlántida:
 * - Vista previa al elegir una imagen en los formularios.
 * - Confirmación antes de cancelar una cita o eliminar un registro.
 * - Aviso en la zona de contacto informativa de la portada.
 * - Gestión interactiva de Productos con fetch() contra api_productos.php
 *   (CRUD completo para Administrador y catálogo filtrable con modal para Socio).
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Vista previa instantánea de imágenes subidas
    document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
        input.addEventListener('change', () => {
            const idDestino = input.getAttribute('data-preview');
            const imgDestino = idDestino ? document.getElementById(idDestino) : null;
            if (!imgDestino || !input.files || !input.files[0]) {
                return;
            }
            const lector = new FileReader();
            lector.onload = (ev) => {
                imgDestino.src = ev.target.result;
                imgDestino.classList.remove('oculto');
            };
            lector.readAsDataURL(input.files[0]);
        });
    });

    // 2. Confirmación antes de acciones destructivas en formularios clásicos
    document.querySelectorAll('form[data-confirmar]').forEach((form) => {
        form.addEventListener('submit', (ev) => {
            const mensaje = form.getAttribute('data-confirmar') || '¿Confirmas esta acción?';
            if (!window.confirm(mensaje)) {
                ev.preventDefault();
            }
        });
    });

    // 3. Aviso en la zona de contacto de portada
    const botonContacto = document.querySelector('[data-contacto-info]');
    const avisoContacto = document.getElementById('contacto-aviso');
    if (botonContacto && avisoContacto) {
        botonContacto.addEventListener('click', () => {
            avisoContacto.textContent = 'Esta zona de contacto es únicamente informativa; acércate a recepción o llama al 954 123 456.';
            avisoContacto.style.color = '#1b6b4a';
            avisoContacto.style.fontWeight = '600';
        });
    }

    // 4. Módulo asíncrono de Productos (Admin CRUD / Socio Catálogo interactivo)
    const appProductos = document.getElementById('productos-app');
    if (appProductos) {
        inicializarProductos(appProductos);
    }
});

function escapeHtml(texto) {
    return String(texto ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatearPrecioEs(valor) {
    const num = Number(valor) || 0;
    return num.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €';
}

function resumirCliente(texto, limite) {
    const limpio = String(texto ?? '').trim();
    if (limpio.length <= limite) {
        return limpio;
    }
    return limpio.slice(0, limite).trimEnd() + '...';
}

function inicializarProductos(contenedor) {
    const modo = contenedor.dataset.modo;
    const apiUrl = contenedor.dataset.api || 'api_productos.php';
    const prefijo = contenedor.dataset.prefijo || '../';

    const zonaAlertas = document.getElementById('productos-alertas');
    const contadorEl = document.getElementById('productos-contador');
    const filtroQ = document.getElementById('filtro-q');
    const filtroCat = document.getElementById('filtro-categoria');
    const filtroOrden = document.getElementById('filtro-orden');

    let timerBusqueda = null;

    function mostrarAlerta(tipo, mensaje) {
        if (!zonaAlertas) return;
        if (!mensaje) {
            zonaAlertas.innerHTML = '';
            return;
        }
        const clase = tipo === 'error' ? 'alerta-error' : 'alerta-exito';
        zonaAlertas.innerHTML = `<div class="alerta ${clase}" role="status">${escapeHtml(mensaje)}</div>`;
    }

    function actualizarCategoriasSelect(categorias) {
        if (!filtroCat || !Array.isArray(categorias)) return;
        const valorActual = filtroCat.value;
        const opciones = ['<option value="">Todas las categorías</option>'];
        categorias.forEach((cat) => {
            const sel = cat === valorActual ? ' selected' : '';
            opciones.push(`<option value="${escapeHtml(cat)}"${sel}>${escapeHtml(cat)}</option>`);
        });
        filtroCat.innerHTML = opciones.join('');
    }

    async function cargarProductos() {
        const params = new URLSearchParams();
        if (filtroQ && filtroQ.value.trim() !== '') {
            params.set('q', filtroQ.value.trim());
        }
        if (filtroCat && filtroCat.value !== '') {
            params.set('categoria', filtroCat.value);
        }
        if (filtroOrden && filtroOrden.value !== '') {
            params.set('orden', filtroOrden.value);
        }

        const url = params.toString() ? `${apiUrl}?${params.toString()}` : apiUrl;

        try {
            const resp = await fetch(url, { headers: { Accept: 'application/json' } });
            const data = await resp.json();
            if (!resp.ok || !data.ok) {
                mostrarAlerta('error', data.error || 'No se pudieron cargar los productos.');
                return;
            }

            if (contadorEl) {
                contadorEl.textContent = String(data.total);
            }
            actualizarCategoriasSelect(data.categorias);

            if (modo === 'admin') {
                renderTablaAdmin(data.productos);
            } else {
                renderGridSocio(data.productos);
            }
        } catch (err) {
            mostrarAlerta('error', 'Error de conexión con el servidor al cargar productos.');
        }
    }

    // =========================================================================
    // MODO ADMINISTRADOR (CRUD completo vía API REST)
    // =========================================================================
    const tbody = document.getElementById('productos-tbody');
    const formProducto = document.getElementById('form-producto');
    const tituloForm = document.getElementById('form-producto-titulo');
    const btnGuardar = document.getElementById('btn-guardar-producto');
    const btnCancelar = document.getElementById('btn-cancelar-edicion');
    const previewImg = document.getElementById('preview-producto');

    function resetearFormularioAdmin() {
        if (!formProducto) return;
        formProducto.reset();
        document.getElementById('prod-id').value = '';
        if (tituloForm) tituloForm.textContent = 'Nuevo producto';
        if (btnGuardar) btnGuardar.textContent = 'Añadir producto';
        if (btnCancelar) btnCancelar.classList.add('oculto');
        if (previewImg) {
            previewImg.src = '';
            previewImg.classList.add('oculto');
        }
    }

    function renderTablaAdmin(productos) {
        if (!tbody) return;
        if (!productos || productos.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6"><p class="estado-vacio">No se encontraron productos.</p></td></tr>';
            return;
        }

        tbody.innerHTML = productos.map((prod) => `
            <tr>
                <td>
                    <img src="${escapeHtml(prefijo + prod.imagen)}" alt="${escapeHtml(prod.nombre)}" class="miniatura-socio">
                </td>
                <td>
                    <strong>${escapeHtml(prod.nombre)}</strong>
                    <div class="texto-tenue texto-xs">${escapeHtml(resumirCliente(prod.descripcion, 70))}</div>
                </td>
                <td><span class="insignia">${escapeHtml(prod.categoria)}</span></td>
                <td><strong>${escapeHtml(formatearPrecioEs(prod.precio))}</strong></td>
                <td>${Number(prod.stock)} ud.</td>
                <td>
                    <div class="acciones-tabla-inline">
                        <button type="button" class="btn btn-contorno btn-sm" data-editar-producto="${Number(prod.id)}">Editar</button>
                        <button type="button" class="btn btn-peligro btn-sm" data-borrar-producto="${Number(prod.id)}">Eliminar</button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    if (modo === 'admin' && formProducto) {
        formProducto.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            mostrarAlerta(null, '');

            const formData = new FormData(formProducto);
            const idActual = document.getElementById('prod-id').value;
            if (idActual !== '') {
                formData.append('_method', 'PUT');
            }

            try {
                const resp = await fetch(apiUrl, {
                    method: 'POST',
                    body: formData,
                    headers: { Accept: 'application/json' },
                });
                const data = await resp.json();

                if (!resp.ok || !data.ok) {
                    mostrarAlerta('error', data.error || 'No se pudo guardar el producto.');
                    return;
                }

                mostrarAlerta('exito', data.mensaje || 'Producto guardado correctamente.');
                resetearFormularioAdmin();
                await cargarProductos();
            } catch (err) {
                mostrarAlerta('error', 'Error de conexión al guardar el producto.');
            }
        });

        if (btnCancelar) {
            btnCancelar.addEventListener('click', () => {
                resetearFormularioAdmin();
                mostrarAlerta(null, '');
            });
        }

        if (tbody) {
            tbody.addEventListener('click', async (ev) => {
                const btnEditar = ev.target.closest('[data-editar-producto]');
                const btnBorrar = ev.target.closest('[data-borrar-producto]');

                if (btnEditar) {
                    const id = btnEditar.getAttribute('data-editar-producto');
                    try {
                        const resp = await fetch(`${apiUrl}?id=${encodeURIComponent(id)}`, {
                            headers: { Accept: 'application/json' },
                        });
                        const data = await resp.json();
                        if (!resp.ok || !data.ok) {
                            mostrarAlerta('error', data.error || 'No se pudo cargar el producto.');
                            return;
                        }
                        const p = data.producto;
                        document.getElementById('prod-id').value = p.id;
                        document.getElementById('prod-nombre').value = p.nombre;
                        document.getElementById('prod-categoria').value = p.categoria;
                        document.getElementById('prod-precio').value = p.precio;
                        document.getElementById('prod-stock').value = p.stock;
                        document.getElementById('prod-descripcion').value = p.descripcion;
                        if (previewImg && p.imagen) {
                            previewImg.src = prefijo + p.imagen;
                            previewImg.classList.remove('oculto');
                        }
                        if (tituloForm) tituloForm.textContent = `Modificar producto #${p.id}`;
                        if (btnGuardar) btnGuardar.textContent = 'Guardar cambios';
                        if (btnCancelar) btnCancelar.classList.remove('oculto');
                        formProducto.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    } catch (err) {
                        mostrarAlerta('error', 'Error al cargar los datos del producto.');
                    }
                } else if (btnBorrar) {
                    const id = btnBorrar.getAttribute('data-borrar-producto');
                    if (!window.confirm('¿Seguro que deseas eliminar este producto del catálogo?')) {
                        return;
                    }
                    try {
                        const resp = await fetch(`${apiUrl}?id=${encodeURIComponent(id)}`, {
                            method: 'DELETE',
                            headers: { Accept: 'application/json' },
                        });
                        const data = await resp.json();
                        if (!resp.ok || !data.ok) {
                            mostrarAlerta('error', data.error || 'No se pudo eliminar el producto.');
                            return;
                        }
                        mostrarAlerta('exito', data.mensaje || 'Producto eliminado.');
                        if (document.getElementById('prod-id').value === id) {
                            resetearFormularioAdmin();
                        }
                        await cargarProductos();
                    } catch (err) {
                        mostrarAlerta('error', 'Error de conexión al eliminar el producto.');
                    }
                }
            });
        }
    }

    // =========================================================================
    // MODO SOCIO / CLIENTE (Solo lectura interactiva + Modal de detalle)
    // =========================================================================
    const gridSocio = document.getElementById('grid-productos-socio');
    const modal = document.getElementById('modal-producto');
    const modalCerrar = document.getElementById('modal-prod-cerrar');

    function renderGridSocio(productos) {
        if (!gridSocio) return;
        if (!productos || productos.length === 0) {
            gridSocio.innerHTML = '<p class="estado-vacio">No hay productos que coincidan con los filtros seleccionados.</p>';
            return;
        }

        gridSocio.innerHTML = productos.map((prod) => {
            const stock = Number(prod.stock);
            const claseStock = stock > 0 ? 'estado-publicada' : 'estado-programada';
            const textoStock = stock > 0 ? `En stock (${stock})` : 'Agotado';
            return `
                <article class="tarjeta-producto">
                    <div class="tarjeta-imagen">
                        <img src="${escapeHtml(prefijo + prod.imagen)}" alt="${escapeHtml(prod.nombre)}">
                    </div>
                    <div class="tarjeta-cuerpo">
                        <div class="noticia-meta-fila">
                            <span class="insignia">${escapeHtml(prod.categoria)}</span>
                            <span class="estado-publicacion ${claseStock}">${escapeHtml(textoStock)}</span>
                        </div>
                        <h3>${escapeHtml(prod.nombre)}</h3>
                        <p>${escapeHtml(resumirCliente(prod.descripcion, 110))}</p>
                        <div class="producto-pie">
                            <strong class="producto-precio">${escapeHtml(formatearPrecioEs(prod.precio))}</strong>
                            <button type="button" class="btn btn-primario btn-sm" data-ver-producto="${Number(prod.id)}">Ver ficha</button>
                        </div>
                    </div>
                </article>
            `;
        }).join('');
    }

    function cerrarModal() {
        if (modal) {
            modal.classList.add('oculto');
        }
    }

    async function abrirDetalleProducto(id) {
        if (!modal) return;
        try {
            const resp = await fetch(`${apiUrl}?id=${encodeURIComponent(id)}`, {
                headers: { Accept: 'application/json' },
            });
            const data = await resp.json();
            if (!resp.ok || !data.ok) {
                mostrarAlerta('error', data.error || 'No se pudo cargar la ficha del producto.');
                return;
            }
            const p = data.producto;
            document.getElementById('modal-prod-img').src = prefijo + p.imagen;
            document.getElementById('modal-prod-img').alt = p.nombre;
            document.getElementById('modal-prod-categoria').textContent = p.categoria;
            document.getElementById('modal-prod-titulo').textContent = p.nombre;
            document.getElementById('modal-prod-precio').textContent = formatearPrecioEs(p.precio);
            document.getElementById('modal-prod-stock').textContent = Number(p.stock) > 0
                ? `Disponibilidad: ${p.stock} unidades en tienda del club`
                : 'Actualmente agotado';
            document.getElementById('modal-prod-desc').textContent = p.descripcion;
            modal.classList.remove('oculto');
        } catch (err) {
            mostrarAlerta('error', 'Error al obtener los detalles del producto.');
        }
    }

    if (modo === 'socio' && gridSocio) {
        gridSocio.addEventListener('click', (ev) => {
            const btnVer = ev.target.closest('[data-ver-producto]');
            if (btnVer) {
                abrirDetalleProducto(btnVer.getAttribute('data-ver-producto'));
            }
        });

        if (modalCerrar) {
            modalCerrar.addEventListener('click', cerrarModal);
        }
        if (modal) {
            modal.addEventListener('click', (ev) => {
                if (ev.target === modal) {
                    cerrarModal();
                }
            });
            document.addEventListener('keydown', (ev) => {
                if (ev.key === 'Escape' && !modal.classList.contains('oculto')) {
                    cerrarModal();
                }
            });
        }
    }

    // Eventos comunes de búsqueda, categoría y ordenación
    if (filtroQ) {
        filtroQ.addEventListener('input', () => {
            clearTimeout(timerBusqueda);
            timerBusqueda = setTimeout(cargarProductos, 220);
        });
    }
    if (filtroCat) {
        filtroCat.addEventListener('change', cargarProductos);
    }
    if (filtroOrden) {
        filtroOrden.addEventListener('change', cargarProductos);
    }
}
