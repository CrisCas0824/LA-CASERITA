<?php
require_once __DIR__ . '/../Core/dataBase.php';
require_once __DIR__ . '/kardexModel.php';

class ProveedorModel {
    private $conn;
    private $kardexModel;

    public function __construct() {
        $db = new DataBase();
        $this->conn = $db->getConnection();
        $this->kardexModel = new KardexModel();
    }

    public function listarProveedores($soloActivos = false) {
        $sql = "SELECT p.*, 
                       (SELECT COUNT(*) FROM reposicion r WHERE r.id_proveedor = p.id_proveedor) as total_compras,
                       (SELECT COALESCE(SUM(r.cantidad * r.costo_unitario), 0) FROM reposicion r WHERE r.id_proveedor = p.id_proveedor) as monto_comprado
                FROM proveedor p";
        if ($soloActivos) {
            $sql .= " WHERE p.activo = 1";
        }
        $sql .= " ORDER BY p.activo DESC, p.razon_social ASC";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerProveedor($id) {
        $sql = "SELECT * FROM proveedor WHERE id_proveedor = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerEstadisticasProveedores() {
        $sql = "SELECT 
                    COUNT(*) as total_proveedores,
                    COALESCE(SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END), 0) as activos,
                    COALESCE(SUM(CASE WHEN activo = 0 THEN 1 ELSE 0 END), 0) as inactivos,
                    (SELECT COUNT(*) FROM reposicion) as total_compras,
                    (SELECT COALESCE(SUM(cantidad * costo_unitario), 0) FROM reposicion) as monto_total_compras
                FROM proveedor";
        $stmt = $this->conn->query($sql);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // RONDA 82 (auditoria): devuelve true si ya existe un proveedor con ese
    // RUC. Es el equivalente de correoExiste() en UserAdminModel; el
    // controlador ya comprobaba el RUC duplicado solo con la excepcion.
    public function rucExiste($ruc) {
        $stmt = $this->conn->prepare("SELECT id_proveedor FROM proveedor WHERE ruc = :ruc");
        $stmt->bindParam(':ruc', $ruc);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function crearProveedor($ruc, $razonSocial, $contacto = '', $telefono = '', $correo = '', $direccion = '') {
        // RONDA 82 (auditoria): antes un RUC duplicado lanzaba la
        // PDOException 1062 (UNIQUE KEY `ruc`) y, si el llamador no la
        // capturaba, el usuario veia un error 500. Ahora se comprueba antes
        // y se devuelve false, y por seguridad la insercion tambien captura
        // el 23000 (carrera: dos altas a la vez). Toma: los datos del
        // proveedor. Devuelve: true si se creo, false si el RUC ya existe.
        if ($this->rucExiste($ruc)) {
            return false;
        }
        $sql = "INSERT INTO proveedor (ruc, razon_social, contacto_nombre, telefono, correo, direccion, activo, fecha_registro)
                VALUES (:ruc, :razon, :contacto, :tel, :correo, :dir, 1, NOW())";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':ruc', $ruc);
        $stmt->bindParam(':razon', $razonSocial);
        $stmt->bindParam(':contacto', $contacto);
        $stmt->bindParam(':tel', $telefono);
        $stmt->bindParam(':correo', $correo);
        $stmt->bindParam(':dir', $direccion);
        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return false;
            }
            throw $e;
        }
    }

    public function actualizarProveedor($id, $ruc, $razonSocial, $contacto = '', $telefono = '', $correo = '', $direccion = '') {
        // Ronda 3 (QA-59): el id debe existir antes de actualizar; si no
        // existe se devuelve false y el controlador muestra el error sin
        // insertar nada. rowCount() === 0 NO sirve como comprobacion:
        // tambien es 0 cuando se guarda sin cambiar ningun valor, por eso
        // se comprueba la existencia con SELECT. Si existe, se devuelve el
        // resultado del UPDATE (con PDO en ERRMODE_EXCEPTION un fallo lanza
        // PDOException, p. ej. RUC duplicado por la UNIQUE KEY `ruc`).
        if (!$this->obtenerProveedor((int)$id)) {
            return false;
        }
        $sql = "UPDATE proveedor SET 
                    ruc = :ruc, 
                    razon_social = :razon, 
                    contacto_nombre = :contacto, 
                    telefono = :tel, 
                    correo = :correo, 
                    direccion = :dir 
                WHERE id_proveedor = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':ruc', $ruc);
        $stmt->bindParam(':razon', $razonSocial);
        $stmt->bindParam(':contacto', $contacto);
        $stmt->bindParam(':tel', $telefono);
        $stmt->bindParam(':correo', $correo);
        $stmt->bindParam(':dir', $direccion);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    // RONDA 76: elimina un proveedor solo si no tiene compras
    // (reposiciones). Con compras, devuelve false y no borra: ese
    // proveedor solo se inactiva. Devuelve true si lo elimino.
    public function eliminarProveedor($id) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM reposicion WHERE id_proveedor = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if ((int)$stmt->fetchColumn() > 0) return false;
        $del = $this->conn->prepare("DELETE FROM proveedor WHERE id_proveedor = :id");
        $del->bindParam(':id', $id, PDO::PARAM_INT);
        $del->execute();
        return $del->rowCount() > 0;
    }

    public function cambiarEstado($id, $activo) {
        $sql = "UPDATE proveedor SET activo = :activo WHERE id_proveedor = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':activo', $activo, PDO::PARAM_INT);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Registra una compra / reposición de mercadería a un proveedor
     * Permite producto existente o creación al vuelo de nuevo producto
     */
    public function registrarCompraReposicion(
        $idProducto,
        $idProveedor,
        $idUsuario,
        $cantidad,
        $costoUnit,
        $precioSugerido = null,
        $comprobante = '',
        $lote = '',
        $vencimiento = null,
        $observacion = '',
        $descontarDeCaja = false,
        $idSesionCaja = null,
        $datosNuevoProducto = null,
        $precioAnterior = null,
        $actualizarOferta = false
    ) {
        require_once __DIR__ . '/entradaMercanciaModel.php';
        $servicio = new EntradaMercanciaModel();
        return $servicio->registrarEntradaMercancia([
            'id_producto' => $idProducto,
            'id_proveedor' => $idProveedor,
            'id_usuario' => $idUsuario,
            'cantidad' => $cantidad,
            'costo_unitario' => $costoUnit,
            'precio_venta_sugerido' => $precioSugerido,
            'nro_comprobante' => $comprobante,
            'lote' => $lote,
            'fecha_vencimiento' => $vencimiento,
            'observacion' => $observacion,
            'tipo' => 'compra',
            'descontar_caja' => $descontarDeCaja,
            'id_sesion_caja' => $idSesionCaja,
            'datos_nuevo_producto' => $datosNuevoProducto,
            'precio_anterior' => $precioAnterior,
            'actualizar_oferta' => $actualizarOferta
        ]);
    }

    public function listarReposiciones($limite = 500) {
        // Ronda 4 (QA-64): el JS de Views/Admin/proveedores_admin.php lee
        // fecha_compra, numero_comprobante, proveedor_nombre y total; la
        // consulta devolvia fecha, nro_comprobante, proveedor_razon_social y
        // ningun total, asi que el historial mostraba 'Reciente', 'S/N',
        // 'Proveedor Desconocido' y 'S/ 0.00' en todas las filas. Los alias
        // son ADITIVOS (r.* y los alias viejos siguen estando) para no romper
        // compras_admin.php, que lee nro_comprobante/proveedor_razon_social.
        // tipo_comprobante y estado NO tienen columna en `reposicion` (el
        // formulario de compra no los persiste: ver
        // entradaMercanciaModel::registrarEntradaMercancia, que solo guarda
        // nro_comprobante), asi que el JS sigue usando sus valores por
        // defecto ('Compra' / 'Procesada').
        $sql = "SELECT r.*, p.titulo as producto_nombre, p.codigo, p.codigo_barras,
                       pv.razon_social as proveedor_razon_social,
                       COALESCE(pv.razon_social, 'Proveedor Desconocido') as proveedor_nombre,
                       u.nombre as usuario_nombre, u.apellido as usuario_apellido,
                       r.fecha as fecha_compra,
                       r.nro_comprobante as numero_comprobante,
                       (r.cantidad * r.costo_unitario) as total
                FROM reposicion r
                JOIN producto p ON r.id_producto = p.id_producto
                LEFT JOIN proveedor pv ON r.id_proveedor = pv.id_proveedor
                JOIN usuario u ON r.id_usuario = u.id_usuario
                ORDER BY r.fecha DESC LIMIT :limite";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limite', (int)$limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
