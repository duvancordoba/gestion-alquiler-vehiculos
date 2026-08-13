<?php
require_once "config/database.php";

class AdminController {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // Listado de clientes
    public function clientes() {
        $sql = "SELECT c.*, COUNT(r.id) as total_reservas 
                FROM clientes c 
                LEFT JOIN reservas r ON c.id = r.cliente_id 
                GROUP BY c.id 
                ORDER BY c.fecha_registro DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        require_once "views/admin/clientes.php";
    }

    // Detalle de un cliente con sus reservas
    public function detalleCliente() {
        $cliente_id = $_GET['id'];

        $sql = "SELECT * FROM clientes WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":id", $cliente_id);
        $stmt->execute();
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

        $sql2 = "SELECT r.*, a.marca, a.modelo, a.placa, 
                 p.estado as pago_estado, p.monto as pago_monto
                 FROM reservas r
                 JOIN autos a ON r.auto_id = a.id
                 LEFT JOIN pagos p ON p.reserva_id = r.id
                 WHERE r.cliente_id = :cliente_id
                 ORDER BY r.fecha_creacion DESC";
        $stmt2 = $this->db->prepare($sql2);
        $stmt2->bindParam(":cliente_id", $cliente_id);
        $stmt2->execute();
        $reservas = $stmt2->fetchAll(PDO::FETCH_ASSOC);

        require_once "views/admin/detalle_cliente.php";
    }

    // Listado de todas las reservas con filtro
    public function reservas() {
        $estado = isset($_GET['estado']) ? $_GET['estado'] : null;

        $sql = "SELECT r.*, a.marca, a.modelo, a.placa,
                c.nombre as cliente_nombre, c.email as cliente_email,
                p.estado as pago_estado
                FROM reservas r
                JOIN autos a ON r.auto_id = a.id
                JOIN clientes c ON r.cliente_id = c.id
                LEFT JOIN pagos p ON p.reserva_id = r.id";

        if ($estado) $sql .= " WHERE r.estado = :estado";
        $sql .= " ORDER BY r.fecha_creacion DESC";

        $stmt = $this->db->prepare($sql);
        if ($estado) $stmt->bindParam(":estado", $estado);
        $stmt->execute();
        $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        require_once "views/admin/reservas.php";
    }

    // Cambiar estado de reserva
    public function cambiarEstadoReserva() {
        $id     = $_POST['id'];
        $estado = $_POST['estado'];

        $sql = "UPDATE reservas SET estado = :estado WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":estado", $estado);
        $stmt->bindParam(":id", $id);
        $stmt->execute();

        header("Location: index.php?action=admin&sub=reservas&msg=actualizado");
        exit();
    }

    // Cambiar estado de pago
    public function cambiarEstadoPago() {
        $reserva_id = $_POST['reserva_id'];
        $estado     = $_POST['estado'];

        $sql = "UPDATE pagos SET estado = :estado WHERE reserva_id = :reserva_id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":estado", $estado);
        $stmt->bindParam(":reserva_id", $reserva_id);
        $stmt->execute();

        header("Location: index.php?action=admin&sub=reservas&msg=pago_actualizado");
        exit();
    }
}
?>