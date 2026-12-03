<?php
include_once 'Core/dataBase.php';
require_once __DIR__ . '/../Core/Cache.php';

class GrupMomentModel{
    private $conn;

    public function __construct(){
        $dataBase = new DataBase();
        $this->conn = $dataBase->getConnection();
    }

    public function getGrupo(){
        // RONDA 46 (QA-202): cache del servidor (casi no cambian).
        $cached = Cache::get('cfg:grupos');
        if ($cached !== null) {
            return $cached;
        }
        $query = "SELECT gm.*, mc.nombre AS momento_nombre,
                         GROUP_CONCAT(c.nombre ORDER BY c.nombre SEPARATOR ', ') AS categorias_nombres,
                         GROUP_CONCAT(c.id_categoria) AS categorias_ids,
                         COUNT(c.id_categoria) AS total_categorias
                  FROM grupo_momento gm
                  INNER JOIN momento_consumo mc ON gm.id_momento = mc.id_momento
                  LEFT JOIN categoria c ON c.id_grupo = gm.id_grupo
                  GROUP BY gm.id_grupo, gm.id_momento, gm.nombre, gm.descripcion, gm.imagen, gm.color, gm.activo, mc.nombre
                  ORDER BY mc.id_momento, gm.nombre";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
        Cache::set('cfg:grupos', $resultado, Cache::TTL_CONFIG);
        return $resultado;
    }


    public function toggleStatus($id, $estado = null) {
        if ($estado !== null) {
            $query = "UPDATE grupo_momento SET activo = :estado WHERE id_grupo = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':estado', $estado, PDO::PARAM_INT);
        } else {
            $query = "UPDATE grupo_momento SET activo = CASE WHEN COALESCE(activo,1) = 1 THEN 0 ELSE 1 END WHERE id_grupo = :id";
            $stmt = $this->conn->prepare($query);
        }
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $ok = $stmt->execute();
        if ($ok) {
            // RONDA 46 (QA-202): activar/desactivar cambia la jerarquia.
            Cache::invalidarJerarquia();
        }
        return $ok;
    }

    public function getGrupoById($id) {
        $query = "SELECT gm.*, mc.nombre AS momento
                  FROM grupo_momento gm
                  INNER JOIN momento_consumo mc ON gm.id_momento = mc.id_momento
                  WHERE gm.id_grupo = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
