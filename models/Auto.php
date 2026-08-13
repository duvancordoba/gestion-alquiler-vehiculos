<?php
class Auto {
    private $conn;
    private $table = "autos";

    public $id;
    public $placa;
    public $marca;
    public $modelo;
    public $anio;
    public $tipo;
    public $tarifa_diaria;
    public $estado;
    public $ubicacion;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Listar todos los autos
    public function listar($estado = null) {
        $sql = "SELECT a.*, GROUP_CONCAT(i.ruta_imagen) as imagenes 
                FROM autos a 
                LEFT JOIN auto_imagenes i ON a.id = i.auto_id";
        if ($estado) {
            $sql .= " WHERE a.estado = :estado";
        }
        $sql .= " GROUP BY a.id ORDER BY a.fecha_registro DESC";

        $stmt = $this->conn->prepare($sql);
        if ($estado) {
            $stmt->bindParam(":estado", $estado);
        }
        $stmt->execute();
        return $stmt;
    }

    // Obtener un auto por ID
    public function obtenerPorId() {
        $sql = "SELECT a.*, GROUP_CONCAT(i.ruta_imagen) as imagenes 
                FROM autos a 
                LEFT JOIN auto_imagenes i ON a.id = i.auto_id
                WHERE a.id = :id 
                GROUP BY a.id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Crear auto
    public function crear() {
        $sql = "INSERT INTO autos (placa, marca, modelo, anio, tipo, tarifa_diaria, estado, ubicacion) 
                VALUES (:placa, :marca, :modelo, :anio, :tipo, :tarifa_diaria, :estado, :ubicacion)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":placa", $this->placa);
        $stmt->bindParam(":marca", $this->marca);
        $stmt->bindParam(":modelo", $this->modelo);
        $stmt->bindParam(":anio", $this->anio);
        $stmt->bindParam(":tipo", $this->tipo);
        $stmt->bindParam(":tarifa_diaria", $this->tarifa_diaria);
        $stmt->bindParam(":estado", $this->estado);
        $stmt->bindParam(":ubicacion", $this->ubicacion);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    // Editar auto (sin cambiar placa)
    public function editar() {
        $sql = "UPDATE autos SET marca=:marca, modelo=:modelo, anio=:anio, 
                tipo=:tipo, tarifa_diaria=:tarifa_diaria, estado=:estado, 
                ubicacion=:ubicacion WHERE id=:id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":marca", $this->marca);
        $stmt->bindParam(":modelo", $this->modelo);
        $stmt->bindParam(":anio", $this->anio);
        $stmt->bindParam(":tipo", $this->tipo);
        $stmt->bindParam(":tarifa_diaria", $this->tarifa_diaria);
        $stmt->bindParam(":estado", $this->estado);
        $stmt->bindParam(":ubicacion", $this->ubicacion);
        $stmt->bindParam(":id", $this->id);
        return $stmt->execute();
    }

    // Dar de baja (cambiar estado)
    public function darDeBaja() {
        // Verificar reservas activas
        $sql = "SELECT COUNT(*) FROM reservas WHERE auto_id = :id 
                AND estado IN ('pendiente','confirmada')";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            return "tiene_reservas";
        }

        $sql = "UPDATE autos SET estado = 'inactivo' WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":id", $this->id);
        return $stmt->execute() ? "ok" : "error";
    }

    // Guardar imagen
    public function guardarImagen($auto_id, $ruta) {
        $sql = "INSERT INTO auto_imagenes (auto_id, ruta_imagen) VALUES (:auto_id, :ruta)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":auto_id", $auto_id);
        $stmt->bindParam(":ruta", $ruta);
        return $stmt->execute();
    }

    // Contar imagenes de un auto
    public function contarImagenes($auto_id) {
        $sql = "SELECT COUNT(*) FROM auto_imagenes WHERE auto_id = :auto_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":auto_id", $auto_id);
        $stmt->execute();
        return $stmt->fetchColumn();
    }
}
?>