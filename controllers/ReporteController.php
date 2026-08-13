<?php
require_once "config/database.php";

class ReporteController {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function index() {
        // Total autos activos
        $stmt = $this->db->query("SELECT COUNT(*) FROM autos WHERE estado = 'activo'");
        $total_autos_activos = $stmt->fetchColumn();

        // Total autos
        $stmt = $this->db->query("SELECT COUNT(*) FROM autos");
        $total_autos = $stmt->fetchColumn();

        // Reservas del dia
        $stmt = $this->db->query("SELECT COUNT(*) FROM reservas WHERE DATE(fecha_creacion) = CURDATE()");
        $reservas_hoy = $stmt->fetchColumn();

        // Ingresos del mes
        $stmt = $this->db->query("SELECT COALESCE(SUM(precio_total), 0) FROM reservas 
                WHERE MONTH(fecha_creacion) = MONTH(CURDATE()) 
                AND YEAR(fecha_creacion) = YEAR(CURDATE())
                AND estado != 'cancelada'");
        $ingresos_mes = $stmt->fetchColumn();

        // Autos alquilados ahora
        $stmt = $this->db->query("SELECT COUNT(DISTINCT auto_id) FROM reservas 
                WHERE estado IN ('pendiente','confirmada') 
                AND fecha_inicio <= CURDATE() 
                AND fecha_fin >= CURDATE()");
        $autos_alquilados = $stmt->fetchColumn();

        // Porcentaje ocupacion
        $ocupacion = $total_autos > 0 ? round(($autos_alquilados / $total_autos) * 100) : 0;

        // Ingresos por mes (ultimos 6 meses)
        $stmt = $this->db->query("SELECT 
                DATE_FORMAT(fecha_creacion, '%M %Y') as mes,
                MONTH(fecha_creacion) as num_mes,
                COALESCE(SUM(precio_total), 0) as total
                FROM reservas 
                WHERE estado != 'cancelada'
                AND fecha_creacion >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                GROUP BY YEAR(fecha_creacion), MONTH(fecha_creacion)
                ORDER BY YEAR(fecha_creacion), MONTH(fecha_creacion)");
        $ingresos_por_mes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Ingresos por dia (ultimos 7 dias)
        $stmt = $this->db->query("SELECT 
                DATE_FORMAT(fecha_creacion, '%d/%m') as dia,
                COALESCE(SUM(precio_total), 0) as total
                FROM reservas 
                WHERE estado != 'cancelada'
                AND fecha_creacion >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                GROUP BY DATE(fecha_creacion)
                ORDER BY DATE(fecha_creacion)");
        $ingresos_por_dia = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Reservas por estado
        $stmt = $this->db->query("SELECT estado, COUNT(*) as total FROM reservas GROUP BY estado");
        $reservas_por_estado = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Autos mas alquilados
        $stmt = $this->db->query("SELECT a.marca, a.modelo, a.placa, COUNT(r.id) as total_reservas,
                COALESCE(SUM(r.precio_total), 0) as ingresos
                FROM autos a
                LEFT JOIN reservas r ON a.id = r.auto_id AND r.estado != 'cancelada'
                GROUP BY a.id
                ORDER BY total_reservas DESC
                LIMIT 5");
        $autos_mas_alquilados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Ingresos totales por año
        $stmt = $this->db->query("SELECT COALESCE(SUM(precio_total), 0) FROM reservas 
                WHERE YEAR(fecha_creacion) = YEAR(CURDATE())
                AND estado != 'cancelada'");
        $ingresos_anio = $stmt->fetchColumn();

        require_once "views/admin/reportes.php";
    }
}
?>