<?php
require_once "config/database.php";
require_once "models/Auto.php";
require_once "models/Reserva.php";

class ReservaController {
    private $db;
    private $reserva;
    private $auto;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->reserva = new Reserva($this->db);
        $this->auto = new Auto($this->db);
    }

    // Buscar autos disponibles
    public function buscar() {
        $autos = [];
        $fecha_inicio   = isset($_GET['fecha_inicio'])  ? $_GET['fecha_inicio']  : null;
        $fecha_fin      = isset($_GET['fecha_fin'])      ? $_GET['fecha_fin']      : null;
        $tipo           = isset($_GET['tipo'])           ? $_GET['tipo']           : null;
        $ubicacion      = isset($_GET['ubicacion'])      ? $_GET['ubicacion']      : null;
        $precio_max     = isset($_GET['precio_max'])     ? $_GET['precio_max']     : null;

        if ($fecha_inicio && $fecha_fin) {
            $autos = $this->reserva->buscarDisponibles(
                $fecha_inicio, $fecha_fin, $tipo, $ubicacion, $precio_max
            );
        }
        require_once "views/reservas/buscar.php";
    }

    // Ver detalle del auto
    public function detalle() {
        $this->auto->id = $_GET['id'];
        $auto = $this->auto->obtenerPorId();
        $fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : null;
        $fecha_fin    = isset($_GET['fecha_fin'])    ? $_GET['fecha_fin']    : null;
        require_once "views/reservas/detalle.php";
    }

    // Confirmar reserva
    public function confirmar() {
        session_start();

        // Verificar si esta autenticado
        if (!isset($_SESSION['cliente_id'])) {
            $_SESSION['redirect_after_login'] = "index.php?action=confirmar&" . http_build_query($_GET);
            header("Location: index.php?action=login");
            exit();
        }

        $auto_id      = $_GET['auto_id'];
        $fecha_inicio = $_GET['fecha_inicio'];
        $fecha_fin    = $_GET['fecha_fin'];

        $this->auto->id = $auto_id;
        $auto = $this->auto->obtenerPorId();

        // Calcular precio total
        $dias = (strtotime($fecha_fin) - strtotime($fecha_inicio)) / 86400;
        $precio_total = $dias * $auto['tarifa_diaria'];

        $error = null;
        $contrato = null;

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->reserva->auto_id            = $auto_id;
            $this->reserva->cliente_id         = $_SESSION['cliente_id'];
            $this->reserva->fecha_inicio       = $fecha_inicio;
            $this->reserva->fecha_fin          = $fecha_fin;
            $this->reserva->ubicacion_recogida = trim($_POST['ubicacion_recogida']);
            $this->reserva->precio_total       = $precio_total;

            if (!$this->reserva->verificarDisponibilidad()) {
                $error = "Lo sentimos, este auto ya no está disponible en esas fechas.";
            } else {
                $contrato = $this->reserva->crear();
                if (!$contrato) {
                    $error = "Error al crear la reserva, intenta de nuevo.";
                }
            }
        }
        require_once "views/reservas/confirmar.php";
    }
}
?>