<?php
/*
 * Sección de PRODUCTOS (solo usuarios autenticados: Administrador o Socio/Cliente).
 * - Usuario anónimo: bloqueado (redirige a Acceder).
 * - Administrador: gestión completa (CRUD) de productos conectada a la API REST (api_productos.php).
 * - Socio/Cliente: catálogo interactivo de solo lectura con carga/filtrado/ordenación
 *   asíncrona vía fetch() y modal de detalle del producto sin recargar la página.
 */

require_once 'conexion.php';
require_once 'funciones.php';

$prefijoRuta = '../';
requerirAutenticacion($prefijoRuta);

$pdo = obtenerConexion();
$esAdministrador = esAdmin();
$error = obtenerFlash('error');
$exito = obtenerFlash('exito');

$productosIniciales = obtenerProductos($pdo);
$categorias = obtenerCategoriasProductos($pdo);

renderCabecera('Productos', 'productos', $prefijoRuta);
?>

<div class="cabecera-pagina">
    <div>
        <h1><?= $esAdministrador ? 'Gestión de Productos del Club' : 'Catálogo de Productos del Club' ?></h1>
        <p>
            <?php if ($esAdministrador): ?>
                Administra el catálogo de equipamiento deportivo (alta, modificación, eliminación y filtrado en vivo mediante API REST).
            <?php else: ?>
                Explora los productos deportivos disponibles en el club con búsqueda instantánea, filtro por categoría, ordenación y ficha detallada.
            <?php endif; ?>
        </p>
    </div>
</div>

<?php renderAlertas($exito, $error); ?>
<div id="productos-alertas" aria-live="polite"></div>

<?php if ($esAdministrador): ?>
    <!-- VISTA ADMINISTRADOR: CRUD completo sobre API REST -->
    <div class="layout-dos-columnas" id="productos-app" data-modo="admin" data-api="api_productos.php" data-prefijo="../">
        <section class="panel">
            <h2 id="form-producto-titulo">Nuevo producto</h2>
            <form id="form-producto" class="formulario" enctype="multipart/form-data">
                <input type="hidden" id="prod-id" name="id" value="">

                <div class="campo">
                    <label for="prod-nombre">Nombre del producto</label>
                    <input type="text" id="prod-nombre" name="nombre" required maxlength="150"
                           placeholder="Ej: Pala de Pádel Carbon Pro">
                </div>

                <div class="campo">
                    <label for="prod-categoria">Categoría</label>
                    <input type="text" id="prod-categoria" name="categoria" required maxlength="60"
                           list="lista-categorias-sugeridas" placeholder="Ej: Pádel, Natación, Fitness...">
                    <datalist id="lista-categorias-sugeridas">
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= e($cat) ?>"></option>
                        <?php endforeach; ?>
                        <option value="Pádel"></option>
                        <option value="Natación"></option>
                        <option value="Fitness"></option>
                        <option value="Textil"></option>
                        <option value="Accesorios"></option>
                        <option value="Fisioterapia"></option>
                    </datalist>
                </div>

                <div class="fila-campos">
                    <div class="campo">
                        <label for="prod-precio">Precio (&euro;)</label>
                        <input type="number" id="prod-precio" name="precio" required min="0" step="0.01" placeholder="29.90">
                    </div>
                    <div class="campo">
                        <label for="prod-stock">Stock (unidades)</label>
                        <input type="number" id="prod-stock" name="stock" required min="0" step="1" value="10">
                    </div>
                </div>

                <div class="campo">
                    <label for="prod-imagen">Imagen del producto</label>
                    <input type="file" id="prod-imagen" name="imagen" accept="image/*" data-preview="preview-producto">
                    <img id="preview-producto" class="miniatura-preview oculto" alt="Vista previa del producto">
                </div>

                <div class="campo">
                    <label for="prod-descripcion">Descripción</label>
                    <textarea id="prod-descripcion" name="descripcion" rows="4" required
                              placeholder="Características principales, materiales y uso recomendado..."></textarea>
                </div>

                <div class="acciones-formulario">
                    <button type="submit" id="btn-guardar-producto" class="btn btn-primario">Añadir producto</button>
                    <button type="button" id="btn-cancelar-edicion" class="btn btn-contorno oculto">Cancelar edición</button>
                </div>
            </form>
        </section>

        <section class="panel">
            <div class="barra-busqueda-panel">
                <h2>Inventario (<span id="productos-contador"><?= count($productosIniciales) ?></span>)</h2>
                <div class="filtros-productos-inline">
                    <input type="search" id="filtro-q" placeholder="Buscar producto...">
                    <select id="filtro-categoria" aria-label="Filtrar por categoría">
                        <option value="">Todas las categorías</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="tabla-responsiva">
                <table class="tabla" id="tabla-productos-admin">
                    <thead>
                        <tr>
                            <th>Imagen</th>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="productos-tbody">
                        <?php foreach ($productosIniciales as $prod): ?>
                            <tr>
                                <td>
                                    <img src="<?= e($prefijoRuta . $prod['imagen']) ?>" alt="<?= e($prod['nombre']) ?>" class="miniatura-socio">
                                </td>
                                <td>
                                    <strong><?= e($prod['nombre']) ?></strong>
                                    <div class="texto-tenue texto-xs"><?= e(resumirTexto($prod['descripcion'], 70)) ?></div>
                                </td>
                                <td><span class="insignia"><?= e($prod['categoria']) ?></span></td>
                                <td><strong><?= number_format((float) $prod['precio'], 2, ',', '.') ?> &euro;</strong></td>
                                <td><?= (int) $prod['stock'] ?> ud.</td>
                                <td>
                                    <div class="acciones-tabla-inline">
                                        <button type="button" class="btn btn-contorno btn-sm" data-editar-producto="<?= (int) $prod['id'] ?>">Editar</button>
                                        <button type="button" class="btn btn-peligro btn-sm" data-borrar-producto="<?= (int) $prod['id'] ?>">Eliminar</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
<?php else: ?>
    <!-- VISTA SOCIO / CLIENTE: Catálogo interactivo de solo lectura (fetch + filtros + modal) -->
    <section class="panel" id="productos-app" data-modo="socio" data-api="api_productos.php" data-prefijo="../">
        <div class="barra-filtros-catalogo">
            <div class="campo">
                <label for="filtro-q">Buscar producto</label>
                <input type="search" id="filtro-q" placeholder="Nombre, palabra clave o descripción...">
            </div>
            <div class="campo">
                <label for="filtro-categoria">Categoría</label>
                <select id="filtro-categoria">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo">
                <label for="filtro-orden">Ordenar por</label>
                <select id="filtro-orden">
                    <option value="nombre_asc">Nombre (A - Z)</option>
                    <option value="nombre_desc">Nombre (Z - A)</option>
                    <option value="precio_asc">Precio: menor a mayor</option>
                    <option value="precio_desc">Precio: mayor a menor</option>
                    <option value="recientes">Más recientes</option>
                </select>
            </div>
        </div>

        <div class="barra-busqueda-panel">
            <h2>Productos disponibles (<span id="productos-contador"><?= count($productosIniciales) ?></span>)</h2>
            <span class="insignia">Solo consulta para socios</span>
        </div>

        <div class="grid-productos" id="grid-productos-socio">
            <?php foreach ($productosIniciales as $prod): ?>
                <article class="tarjeta-producto">
                    <div class="tarjeta-imagen">
                        <img src="<?= e($prefijoRuta . $prod['imagen']) ?>" alt="<?= e($prod['nombre']) ?>">
                    </div>
                    <div class="tarjeta-cuerpo">
                        <div class="noticia-meta-fila">
                            <span class="insignia"><?= e($prod['categoria']) ?></span>
                            <span class="estado-publicacion <?= (int) $prod['stock'] > 0 ? 'estado-publicada' : 'estado-programada' ?>">
                                <?= (int) $prod['stock'] > 0 ? 'En stock (' . (int) $prod['stock'] . ')' : 'Agotado' ?>
                            </span>
                        </div>
                        <h3><?= e($prod['nombre']) ?></h3>
                        <p><?= e(resumirTexto($prod['descripcion'], 110)) ?></p>
                        <div class="producto-pie">
                            <strong class="producto-precio"><?= number_format((float) $prod['precio'], 2, ',', '.') ?> &euro;</strong>
                            <button type="button" class="btn btn-primario btn-sm" data-ver-producto="<?= (int) $prod['id'] ?>">Ver ficha</button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Modal interactivo de detalle de producto para el socio -->
    <div id="modal-producto" class="modal-fondo oculto" role="dialog" aria-modal="true" aria-labelledby="modal-prod-titulo">
        <div class="modal-caja">
            <button type="button" class="modal-cerrar" id="modal-prod-cerrar" aria-label="Cerrar detalle">&times;</button>
            <div class="modal-contenido-producto">
                <img id="modal-prod-img" src="" alt="" class="modal-prod-imagen">
                <div class="modal-prod-datos">
                    <span id="modal-prod-categoria" class="insignia"></span>
                    <h2 id="modal-prod-titulo"></h2>
                    <p id="modal-prod-precio" class="producto-precio-grande"></p>
                    <p id="modal-prod-stock" class="nota-ayuda"></p>
                    <p id="modal-prod-desc"></p>
                    <p class="nota-ayuda">Disponible para adquisición en recepción del Club Deportivo Atlántida.</p>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
renderPie($prefijoRuta);
