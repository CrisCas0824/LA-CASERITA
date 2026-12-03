<?php
include_once 'Core/dataBase.php';
require_once __DIR__ . '/../Core/Cache.php';

class MomentConModel{
    private $conn;

    public function __construct(){
        $dataBase = New DataBase();
        $this->conn = $dataBase->getConnection();
    }

    public function getMomento(){
        // RONDA 46 (QA-202): cache del servidor (casi no cambian).
        $cached = Cache::get('cfg:momentos');
        if ($cached !== null) {
            return $cached;
        }
        $query = "SELECT * FROM momento_consumo ORDER BY id_momento ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
        Cache::set('cfg:momentos', $resultado, Cache::TTL_CONFIG);
        return $resultado;
    }

    public function getMomentoById($id){
        $query = "SELECT * FROM momento_consumo WHERE id_momento = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>