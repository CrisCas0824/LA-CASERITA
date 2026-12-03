<?php
/**
 * ProductoHelper — lógica compartida de presentación de productos (Ronda 4).
 *
 * La vista de productos del admin (Views/Inventario/inventario.php, acción
 * productos_admin/inventario) y la del cajero (Views/Cajero/productos.php,
 * acción productos_cajero) mostraban la misma mercancía con reglas distintas
 * calculadas en cada vista. Este helper es la única fuente de esas reglas:
 *
 *  - nombre: producto.nombre si tiene valor, si no producto.titulo.
 *    En BD ambos se escriben iguales al crear/editar; solo difieren en
 *    filas antiguas (p. ej. id 19: nombre correcto, titulo 'Black Out').
 *  - SKU: el codigo tal cual; 'Sin SKU' cuando es NULL/vacío (verdad de BD).
 *    Antes el admin inventaba 'PROD-0002' en pantalla y el cajero decía
 *    'Sin SKU' para el mismo producto.
 *  - stock: inventario.stock_actual si hay fila, si no producto.stock;
 *    stock_minimo con defecto 5. Es el mismo COALESCE de las consultas.
 *  - estado de stock (3 niveles): Agotado (stock <= 0), Poco stock
 *    (stock <= stock_minimo), Disponible (resto). Antes el admin solo
 *    distinguía 2 niveles en código muerto y el cajero 3.
 *  - descuento: precio_anterior > precio (y precio > 0); % redondeado.
 *  - texto de búsqueda: nombre + SKU + código de barras + marca +
 *    subcategoría + categoría, en minúsculas (igual en ambas vistas).
 *
 * Las COLUMNAS siguen siendo distintas a propósito (admin: precio de compra
 * y última actualización; cajero: subcategoría y estado de stock). Lo que se
 * unifica aquí es el cálculo, no la presentación.
 *
 * No expone precio_costo ni ningún dato sensible: solo formatea lo que la
 * consulta ya devuelve.
 */
class ProductoHelper {

    /** Nombre a mostrar: nombre, y titulo solo como respaldo. */
    public static function nombre(array $p): string {
        $nombre = trim((string)($p['nombre'] ?? ''));
        if ($nombre !== '') {
            return $nombre;
        }
        return trim((string)($p['titulo'] ?? ''));
    }

    /** SKU a mostrar: el codigo de BD, o 'Sin SKU' si no tiene. */
    public static function skuTexto(array $p): string {
        $codigo = trim((string)($p['codigo'] ?? ''));
        return $codigo !== '' ? $codigo : 'Sin SKU';
    }

    /**
     * Unidad tal cual está en BD, en minúsculas, con la forma genérica
     * normalizada a 'und.' (antes el admin colapsaba TODO lo que no era KG
     * a 'und.' — 'Bolsa 1kg' se veía como 'und.' — y el cajero dejaba 'und'
     * sin punto; ahora ambos muestran 'bolsa 1kg', 'botella', 'lata', 'kg'
     * o 'und.' según el dato real).
     */
    public static function unidad(array $p): string {
        $unidad = strtolower(trim((string)($p['unidad_medida'] ?? '')));
        if ($unidad === '' || $unidad === 'und' || $unidad === 'unidad' || $unidad === 'unidades') {
            return 'und.';
        }
        if ($unidad === 'kg' || $unidad === 'kilogramo' || $unidad === 'kilogramos') {
            return 'kg';
        }
        return $unidad;
    }

    /** Stock actual: inventario.stock_actual, si no producto.stock. */
    public static function stockActual(array $p): float {
        if (isset($p['stock_actual']) && $p['stock_actual'] !== '' && $p['stock_actual'] !== null) {
            return (float)$p['stock_actual'];
        }
        return (float)($p['stock'] ?? 0);
    }

    /** Stock mínimo, con defecto 5 (mismo que en las consultas). */
    public static function stockMinimo(array $p): float {
        if (isset($p['stock_minimo']) && $p['stock_minimo'] !== '' && $p['stock_minimo'] !== null) {
            return (float)$p['stock_minimo'];
        }
        return 5.0;
    }

    /**
     * Estado de stock. Devuelve ['clave' => 'out'|'low'|'ok', 'texto' => ...].
     * Umbral único: stock <= 0 agotado; stock <= mínimo poco stock.
     */
    public static function estadoStock($stock, $stockMinimo): array {
        $stock = (float)$stock;
        $stockMinimo = (float)$stockMinimo;
        if ($stock <= 0) {
            return ['clave' => 'out', 'texto' => 'Agotado'];
        }
        if ($stock <= $stockMinimo) {
            return ['clave' => 'low', 'texto' => 'Poco stock'];
        }
        return ['clave' => 'ok', 'texto' => 'Disponible'];
    }

    /** Descuento por precio_anterior. Devuelve ['tiene' => bool, 'pct' => int]. */
    public static function descuento($precio, $precioAnterior): array {
        $precio = (float)$precio;
        $precioAnterior = (float)($precioAnterior ?? 0);
        if ($precioAnterior > $precio && $precio > 0) {
            return ['tiene' => true, 'pct' => (int)round((($precioAnterior - $precio) / $precioAnterior) * 100)];
        }
        return ['tiene' => false, 'pct' => 0];
    }

    /** Texto (minúsculas) sobre el que busca el JS en ambas vistas. */
    public static function textoBusqueda(array $p): string {
        $partes = [
            self::nombre($p),
            trim((string)($p['codigo'] ?? '')),
            trim((string)($p['codigo_barras'] ?? '')),
            trim((string)($p['marca'] ?? '')),
            trim((string)($p['categoria_nombre'] ?? '')),
            trim((string)($p['grupo_nombre'] ?? '')),
        ];
        return strtolower(implode(' ', array_filter($partes, function ($v) { return $v !== ''; })));
    }
}
