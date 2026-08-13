<?php
require_once "config/database.php";
require_once "models/Reserva.php";

class DisponibilidadController {
    private $db;
    private $reserva;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->reserva = new Reserva($this->db);
    }

    // Verificar disponibilidad via AJAX
    public function verificar() {
        header('Content-Type: application/json');

        $auto_id      = isset($_GET['auto_id'])      ? $_GET['auto_id']      : null;
        $fecha_inicio = isset($_GET['fecha_inicio'])  ? $_GET['fecha_inicio'] : null;
        $fecha_fin    = isset($_GET['fecha_fin'])      ? $_GET['fecha_fin']    : null;

        if (!$auto_id || !$fecha_inicio || !$fecha_fin) {
            echo json_encode(['disponible' => false, 'mensaje' => 'Faltan datos.']);
            return;
        }

        // Validar que fecha_fin sea mayor que fecha_inicio
        if (strtotime($fecha_fin) <= strtotime($fecha_inicio)) {
            echo json_encode(['disponible' => false, 'mensaje' => 'La fecha de fin debe ser mayor a la de inicio.']);
            return;
        }

        // Validar que fecha_inicio no sea en el pasado
        if (strtotime($fecha_inicio) < strtotime(date('Y-m-d'))) {
            echo json_encode(['disponible' => false, 'mensaje' => 'La fecha de inicio no puede ser en el pasado.']);
            return;
        }

        $this->reserva->auto_id      = $auto_id;
        $this->reserva->fecha_inicio = $fecha_inicio;
        $this->reserva->fecha_fin    = $fecha_fin;

        if ($this->reserva->verificarDisponibilidad()) {
            // Calcular dias y precio
            $sql = "SELECT tarifa_diaria FROM autos WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(":id", $auto_id);
            $stmt->execute();
            $auto = $stmt->fetch(PDO::FETCH_ASSOC);

            $dias  = (strtotime($fecha_fin) - strtotime($fecha_inicio)) / 86400;
            $total = $dias * $auto['tarifa_diaria'];

            echo json_encode([
                'disponible' => true,
                'mensaje'    => '✅ Vehículo disponible para esas fechas.',
                'dias'       => $dias,
                'total'      => number_format($total, 2)
            ]);
        } else {
            echo json_encode([
                'disponible' => false,
                'mensaje'    => '❌ Este vehículo no está disponible en esas fechas.'
            ]);
        }
    }
}
?>