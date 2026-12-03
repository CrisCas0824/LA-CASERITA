<?php
include_once 'Core/dataBase.php';
require_once __DIR__ . '/../Core/Cache.php';

class CategoryModel{
    private $conn;

    public function __construct(){
        $database = new DataBase();
        $this->conn = $database->getConnection();
    }

    // RONDA 25 (QA-144): el momento se resuelve por id_grupo ->
    // grupo_momento.id_momento (la columna categoria.id_momento se elimino).
    public function getCategoria(){
        // RONDA 46 (QA-202): cache del servidor (casi no cambian).
        $cached = Cache::get('cfg:categorias');
        if ($cached !== null) {
            return $cached;
        }
        $query = "SELECT c.*, mc.nombre AS momento_nombre, gm.nombre AS grupo_nombre 
                  FROM categoria c
                  LEFT JOIN grupo_momento gm ON c.id_grupo = gm.id_grupo
                  LEFT JOIN momento_consumo mc ON mc.id_momento = gm.id_momento
                  ORDER BY c.id_categoria ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
        Cache::set('cfg:categorias', $resultado, Cache::TTL_CONFIG);
        return $resultado;
    }

    public function createCategory($nombre, $descripcion, $imagen, $id_grupo = null){
        $query = "INSERT INTO categoria (nombre, descripcion, imagen, id_grupo) VALUES (:nombre, :descripcion, :imagen, :id_grupo)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':descripcion', $descripcion);
        $stmt->bindParam(':imagen', $imagen);
        $stmt->bindValue(':id_grupo', $id_grupo ?: null, PDO::PARAM_INT);
        $ok = $stmt->execute();
        if ($ok) {
            // RONDA 46 (QA-202): la categoria nueva cambia la jerarquia.
            Cache::invalidarJerarquia();
        }
        return $ok;
    }

    public function updateCategory($id, $nombre, $descripcion, $imagen, $id_grupo = null){
        if ($imagen !== null) {
            $query = "UPDATE categoria SET nombre = :nombre, descripcion = :descripcion, imagen = :imagen, id_grupo = :id_grupo WHERE id_categoria = :id";
        } else {
            $query = "UPDATE categoria SET nombre = :nombre, descripcion = :descripcion, id_grupo = :id_grupo WHERE id_categoria = :id";
        }
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':descripcion', $descripcion);
        $stmt->bindValue(':id_grupo', $id_grupo ?: null, PDO::PARAM_INT);
        if ($imagen !== null) {
            $stmt->bindParam(':imagen', $imagen);
        }
        $ok = $stmt->execute();
        if ($ok) {
            // RONDA 46 (QA-202): la categoria editada cambia la jerarquia.
            Cache::invalidarJerarquia();
        }
        return $ok;
    }

    public function getCategoryById($id){
        $query = "SELECT * FROM categoria WHERE id_categoria = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    public function toggleStatus($id, $estado = null) {
        if ($estado !== null) {
            $query = "UPDATE categoria SET activo = :estado WHERE id_categoria = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':estado', $estado, PDO::PARAM_INT);
        } else {
            $query = "UPDATE categoria SET activo = CASE WHEN COALESCE(activo,1) = 1 THEN 0 ELSE 1 END WHERE id_categoria = :id";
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
}
?>
