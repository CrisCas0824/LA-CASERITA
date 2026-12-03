<?php
include_once 'Core/dataBase.php';

class UserModel{
    private $conn;

    public function __construct(){
        $dataBase = new DataBase();
        $this->conn = $dataBase->getConnection();
    }

    
    public function registrarUsuario($nombre, $correo, $password): void{
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $fecha_registro = date('Y-m-d H:i:s');

        // QA-05: el registro publico SIEMPRE crea 'cliente'. El primer admin
        // se crea por seed/CLI con contrasena temporal de cambio obligatorio;
        // jamas por este formulario.
        $rol = 'cliente';

        $query = "INSERT INTO usuario(nombre, correo, password, rol, fecha_registro, activo) 
                    VALUES (:nombre, :correo, :password, :rol, :fecha_registro, 1)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':correo', $correo);
        $stmt->bindParam(':password', $passwordHash);
        $stmt->bindParam(':rol', $rol);
        $stmt->bindParam(':fecha_registro', $fecha_registro);
        $stmt->execute();
    }

    public function getUserByEmail($correo){
        $query = "SELECT * FROM usuario WHERE correo = :correo";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':correo', $correo);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function buscarPorGoogleId($googleId){
        $query = "SELECT * FROM usuario WHERE google_id = :google_id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':google_id', $googleId);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function crearUsuarioGoogle($correo, $googleId, $nombre, $apellido = '', $avatar = null){
        // QA-05: tambien por Google el alta publica es siempre 'cliente'.
        $rol = 'cliente';
        $fecha = date('Y-m-d H:i:s');

        $query = "INSERT INTO usuario (nombre, apellido, correo, rol, auth_provider, google_id, avatar_url, fecha_registro, activo) 
                  VALUES (:nombre, :apellido, :correo, :rol, 'google', :google_id, :avatar, :fecha, 1)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':apellido', $apellido);
        $stmt->bindParam(':correo', $correo);
        $stmt->bindParam(':rol', $rol);
        $stmt->bindParam(':google_id', $googleId);
        $stmt->bindParam(':avatar', $avatar);
        $stmt->bindParam(':fecha', $fecha);
        $stmt->execute();

        return $this->getUserById($this->conn->lastInsertId());
    }

    /**
     * QA-06: registra el google_id al vincular una cuenta existente.
     * Solo se llama cuando la vinculacion ya fue autorizada; no cambia el rol.
     */
    public function vincularGoogleId($idUsuario, $googleId): bool{
        $query = "UPDATE usuario SET google_id = :google_id, auth_provider = 'google' WHERE id_usuario = :id AND (google_id IS NULL OR google_id = :google_id2)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':google_id', $googleId);
        $stmt->bindParam(':google_id2', $googleId);
        $stmt->bindParam(':id', $idUsuario, PDO::PARAM_INT);
        return $stmt->execute() && $stmt->rowCount() === 1;
    }

    public function getUserById($id){
        $query = "SELECT * FROM usuario WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function actualizarPassword($correo, $password): void{
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $query = "UPDATE usuario SET password = :password WHERE correo = :correo";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':password', $passwordHash);
        $stmt->bindParam(':correo', $correo);
        $stmt->execute();
    }

    public function setLock($userId, $bloqueoHasta) {
        $stmt = $this->conn->prepare(
            "UPDATE usuario SET intentos_fallidos = 0, bloqueo_until = :bloqueo WHERE id_usuario = :id"
        );
        $stmt->bindParam(':bloqueo', $bloqueoHasta);
        $stmt->bindParam(':id', $userId);
        $stmt->execute();
    }

    public function setAttempts($userId, $attempts) {
        $stmt = $this->conn->prepare(
            "UPDATE usuario SET intentos_fallidos = :intentos WHERE id_usuario = :id"
        );
        $stmt->bindParam(':intentos', $attempts);
        $stmt->bindParam(':id', $userId);
        $stmt->execute();
    }

    public function resetFailedAttempts($userId) {
        $stmt = $this->conn->prepare(
            "UPDATE usuario SET intentos_fallidos = 0, bloqueo_until = NULL WHERE id_usuario = :id"
        );
        $stmt->bindParam(':id', $userId);
        $stmt->execute();
    }
}
?>
