<?php
require_once 'Core/dataBase.php';

class DireccionModel{
    private $conn;

    public function __construct(){
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // QA-55: se devuelven también numero, lote_manzana e id_distrito; sin
    // ellos el checkout y la respuesta AJAX pierden datos de la dirección.
    public function getDireccionesByUsuario($idUsuario): array{
        // RONDA 25 (QA-140/QA-141): sin departamento/provincia ni
        // distrito (texto): el nombre del distrito se resuelve por
        // id_distrito -> distrito_delivery.nombre (mismo alias 'distrito',
        // asi las vistas no cambian).
        $sql = "SELECT d.id_direccion, d.id_usuario, COALESCE(dd.nombre, '') AS distrito, d.calle, d.numero, d.lote_manzana, d.id_distrito, d.referencia, d.es_principal, d.activo
                FROM direccion d LEFT JOIN distrito_delivery dd ON dd.id_distrito = d.id_distrito
                WHERE d.id_usuario = :id_usuario AND d.activo = 1 ORDER BY d.es_principal DESC, d.id_direccion DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDireccionById($idDireccion, $idUsuario) {
        // RONDA 25 (QA-141): el nombre del distrito viene del JOIN.
        $sql = "SELECT d.*, COALESCE(dd.nombre, '') AS distrito FROM direccion d
                  LEFT JOIN distrito_delivery dd ON dd.id_distrito = d.id_distrito
                  WHERE d.id_direccion = :id_direccion
                  AND d.id_usuario = :id_usuario AND d.activo = 1 LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_direccion', $idDireccion, PDO::PARAM_INT);
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // QA-55: ¿el usuario ya tiene una dirección principal? La dirección
    // escrita en una venta solo pasa a ser principal si no tenía ninguna.
    public function tieneDireccionPrincipal($idUsuario): bool {
        $sql = "SELECT 1 FROM direccion WHERE id_usuario = :id_usuario AND es_principal = 1 AND activo = 1 LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        return (bool)$stmt->fetchColumn();
    }

    /**
     * QA-55: resuelve el id de distrito por su nombre (el checkout envia el
     * nombre en el select; el hidden id_distrito puede venir vacio o
     * desactualizado). Nombre canonico usado por controllersPedido.php.
     */
    public function obtenerIdDistritoPorNombre($nombre) {
        $sql = "SELECT id_distrito FROM distrito_delivery WHERE LOWER(TRIM(nombre)) = LOWER(TRIM(:nombre)) AND activo = 1 LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':nombre', trim((string)$nombre));
        $stmt->execute();
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int)$id;
    }

    // RONDA 25 (QA-141): sin $distrito (texto): el distrito queda solo
    // como id_distrito -> distrito_delivery.
    public function crearDireccionCompleta($idUsuario, $calle, $referencia, $esPrincipal, $numero = null, $loteManzana = null, $idDistrito = null) {
        try {
            $this->conn->beginTransaction();

            if ($esPrincipal === 1) {
                $this->quitarPrincipal($idUsuario);
            }

            $sql = "INSERT INTO direccion (id_usuario, calle, numero, lote_manzana, id_distrito, referencia, es_principal, activo)
                    VALUES (:id_usuario, :calle, :numero, :lote_manzana, :id_distrito, :referencia, :es_principal, 1)";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':calle', $calle);
            $stmt->bindValue(':numero', $numero);
            $stmt->bindValue(':lote_manzana', $loteManzana);
            if ($idDistrito) {
                $stmt->bindValue(':id_distrito', (int)$idDistrito, PDO::PARAM_INT);
            } else {
                $stmt->bindValue(':id_distrito', null, PDO::PARAM_NULL);
            }
            $stmt->bindValue(':referencia', $referencia);
            $stmt->bindValue(':es_principal', $esPrincipal, PDO::PARAM_INT);
            
            $stmt->execute();
            $newId = (int)$this->conn->lastInsertId();
            $this->conn->commit();

            return $newId;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            // QA-55: antes fallaba en silencio y el checkout solo decia que
            // faltaba la direccion. El detalle queda en el log del servidor.
            error_log('crearDireccionCompleta fallo para usuario ' . $idUsuario . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * QA-55: busca una direccion activa identica del usuario para reutilizarla
     * y no duplicar filas cuando escribe la misma direccion en cada compra.
     * Devuelve la fila o false.
     */
    // RONDA 25 (QA-141): la igualdad se compara por id_distrito (la
    // columna distrito texto se elimino); <=> compara NULL con NULL.
    public function buscarDireccionIgual($idUsuario, $calle, $numero, $idDistrito, $loteManzana) {
        $sql = "SELECT * FROM direccion WHERE id_usuario = :id_usuario AND activo = 1
                  AND LOWER(TRIM(calle)) = LOWER(TRIM(:calle))
                  AND LOWER(TRIM(COALESCE(numero, ''))) = LOWER(TRIM(:numero))
                  AND id_distrito <=> :id_distrito
                  AND LOWER(TRIM(COALESCE(lote_manzana, ''))) = LOWER(TRIM(:lote))
                ORDER BY id_direccion DESC LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_usuario', (int)$idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':calle', trim((string)$calle));
        $stmt->bindValue(':numero', trim((string)$numero));
        if ($idDistrito) {
            $stmt->bindValue(':id_distrito', (int)$idDistrito, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':id_distrito', null, PDO::PARAM_NULL);
        }
        $stmt->bindValue(':lote', trim((string)$loteManzana));
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * QA-55: ahora devuelve el id de la direccion creada (o false). El unico
     * llamador es ControllerDireccion::crearDireccion, que lo devuelve en la
     * respuesta AJAX para que el checkout fije checkoutDireccionId.
     */
    public function crearDireccion($idUsuario, $calle, $referencia, $esPrincipal) {
        try {
            $this->conn->beginTransaction();

            if ($esPrincipal === 1) {
                $this->quitarPrincipal($idUsuario);
            }

            $sql = "INSERT INTO direccion (id_usuario, calle, referencia, es_principal, activo)
                    VALUES (:id_usuario, :calle, :referencia, :es_principal, 1)";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':calle', $calle);
            $stmt->bindValue(':referencia', $referencia);
            $stmt->bindValue(':es_principal', $esPrincipal, PDO::PARAM_INT);

            $stmt->execute();
            $newId = (int)$this->conn->lastInsertId();
            $this->conn->commit();

            return $newId;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('crearDireccion fallo para usuario ' . $idUsuario . ': ' . $e->getMessage());
            return false;
        }
    }

    // Ronda 3 (formulario único): la edición desde el perfil usa los mismos
    // campos que el checkout, así que también actualiza numero,
    // lote_manzana e id_distrito (antes se perdían al editar: el distrito
    // cambiado no se guardaba y el costo de delivery no se recalculaba).
    // Los 3 parámetros nuevos son opcionales: el único llamador es
    // ControllerDireccion::actualizarDireccion.
    public function actualizarDireccion($idDireccion, $idUsuario, $calle, $referencia, $esPrincipal, $numero = null, $loteManzana = null, $idDistrito = null): bool{
        try {
            $this->conn->beginTransaction();

            if ($esPrincipal === 1) {
                $this->quitarPrincipal($idUsuario);
            }

            $sql = "UPDATE direccion SET
                        calle = :calle,
                        numero = :numero,
                        lote_manzana = :lote_manzana,
                        id_distrito = :id_distrito,
                        referencia = :referencia,
                        es_principal = :es_principal
                    WHERE id_direccion = :id_direccion AND id_usuario = :id_usuario";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':calle', $calle);
            $stmt->bindValue(':numero', $numero);
            $stmt->bindValue(':lote_manzana', $loteManzana);
            if ($idDistrito) {
                $stmt->bindValue(':id_distrito', (int)$idDistrito, PDO::PARAM_INT);
            } else {
                $stmt->bindValue(':id_distrito', null, PDO::PARAM_NULL);
            }
            $stmt->bindValue(':referencia', $referencia);
            $stmt->bindValue(':es_principal', $esPrincipal, PDO::PARAM_INT);
            $stmt->bindValue(':id_direccion', $idDireccion, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);

            $ok = $stmt->execute();

            $this->conn->commit();

            return $ok;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            return false;
        }
    }

    public function marcarComoPrincipal($idDireccion, $idUsuario): bool {
        try {
            $this->conn->beginTransaction();

            $this->quitarPrincipal($idUsuario);

            $sql = "UPDATE direccion
                    SET es_principal = 1
                    WHERE id_direccion = :id_direccion
                      AND id_usuario = :id_usuario
                      AND activo = 1";

            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':id_direccion', $idDireccion, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);

            $ok = $stmt->execute();

            $this->conn->commit();

            return $ok;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            return false;
        }
    }

    public function desactivarDireccion($idDireccion, $idUsuario): bool {
        $sql = "UPDATE direccion
                SET
                    activo = 0,
                    es_principal = 0
                WHERE id_direccion = :id_direccion
                  AND id_usuario = :id_usuario";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_direccion', $idDireccion, PDO::PARAM_INT);
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);

        return $stmt->execute();
    }

    private function quitarPrincipal($idUsuario): bool{
        $sql = "UPDATE direccion
                SET es_principal = 0
                WHERE id_usuario = :id_usuario";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);

        return $stmt->execute();
    }
}