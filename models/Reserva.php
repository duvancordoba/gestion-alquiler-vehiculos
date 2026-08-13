<?php
class Reserva {
    private $conn;
    private $table = "reservas";

    public $id;
    public $numero_contrato;
    public $cliente_id;
    public $auto_id;
    public $fecha_inicio;
    public $fecha_fin;
    public $ubicacion_recogida;
    public $precio_total;
    public $estado;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Verificar disponibilidad
    public function verificarDisponibilidad() {
        $sql = "SELECT COUNT(*) FROM reservas 
                WHERE auto_id = :auto_id 
                AND estado IN ('pendiente','confirmada')
                AND (
                    (fecha_inicio <= :fecha_fin AND fecha_fin >= :fecha_inicio)
                )";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":auto_id", $this->auto_id);
        $stmt->bindParam(":fecha_inicio", $this->fecha_inicio);
        $stmt->bindParam(":fecha_fin", $this->fecha_fin);
        $stmt->execute();
        return $stmt->fetchColumn() == 0;
    }

    // Crear reserva
    public function crear() {
        $this->numero_contrato = "CON-" . strtoupper(uniqid());
        $sql = "INSERT INTO reservas (numero_contrato, cliente_id, auto_id, fecha_inicio, 
                fecha_fin, ubicacion_recogida, precio_total, estado) 
                VALUES (:numero_contrato, :cliente_id, :auto_id, :fecha_inicio, 
                :fecha_fin, :ubicacion_recogida, :precio_total, 'pendiente')";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":numero_contrato", $this->numero_contrato);
        $stmt->bindParam(":cliente_id", $this->cliente_id);
        $stmt->bindParam(":auto_id", $this->auto_id);
        $stmt->bindParam(":fecha_inicio", $this->fecha_inicio);
        $stmt->bindParam(":fecha_fin", $this->fecha_fin);
        $stmt->bindParam(":ubicacion_recogida", $this->ubicacion_recogida);
        $stmt->bindParam(":precio_total", $this->precio_total);

        if ($stmt->execute()) {
            // Crear pago pendiente
            $reserva_id = $this->conn->lastInsertId();
            $sql2 = "INSERT INTO pagos (reserva_id, monto, estado) 
                     VALUES (:reserva_id, :monto, 'pendiente')";
            $stmt2 = $this->conn->prepare($sql2);
            $stmt2->bindParam(":reserva_id", $reserva_id);
            $stmt2->bindParam(":monto", $this->precio_total);
            $stmt2->execute();
            return $this->numero_contrato;
        }
        return false;
    }

    // Buscar autos disponibles
    public function buscarDisponibles($fecha_inicio, $fecha_fin, $tipo = null, $ubicacion = null, $precio_max = null) {
        $sql = "SELECT a.*, GROUP_CONCAT(i.ruta_imagen) as imagenes 
                FROM autos a
                LEFT JOIN auto_imagenes i ON a.id = i.auto_id
                WHERE a.estado = 'activo'
                AND a.id NOT IN (
                    SELECT auto_id FROM reservas 
                    WHERE estado IN ('pendiente','confirmada')
                    AND fecha_inicio <= :fecha_fin 
                    AND fecha_fin >= :fecha_inicio
                )";
        if ($tipo) $sql .= " AND a.tipo = :tipo";
        if ($ubicacion) $sql .= " AND a.ubicacion LIKE :ubicacion";
        if ($precio_max) $sql .= " AND a.tarifa_diaria <= :precio_max";
        $sql .= " GROUP BY a.id ORDER BY a.tarifa_diaria ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":fecha_inicio", $fecha_inicio);
        $stmt->bindParam(":fecha_fin", $fecha_fin);
        if ($tipo) $stmt->bindParam(":tipo", $tipo);
        if ($ubicacion) {
            $ubicacion_like = "%" . $ubicacion . "%";
            $stmt->bindParam(":ubicacion", $ubicacion_like);
        }
        if ($precio_max) $stmt->bindParam(":precio_max", $precio_max);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtener reserva por numero de contrato
    public function obtenerPorContrato($numero) {
        $sql = "SELECT r.*, a.marca, a.modelo, a.placa, a.tipo,
                c.nombre as cliente_nombre, c.email as cliente_email
                FROM reservas r
                JOIN autos a ON r.auto_id = a.id
                JOIN clientes c ON r.cliente_id = c.id
                WHERE r.numero_contrato = :numero";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":numero", $numero);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>