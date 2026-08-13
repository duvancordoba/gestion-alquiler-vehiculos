<?php
session_start();

require_once "controllers/AutoController.php";
require_once "controllers/ClienteController.php";
require_once "controllers/ReservaController.php";
require_once "controllers/DisponibilidadController.php";
require_once "controllers/AdminController.php";
require_once "controllers/ReporteController.php";

$action = isset($_GET['action']) ? $_GET['action'] : 'buscar';
$sub    = isset($_GET['sub'])    ? $_GET['sub']    : 'index';

switch($action) {
    case 'autos':
        $controller = new AutoController();
        if ($sub == 'crear')       $controller->crear();
        else if ($sub == 'editar') $controller->editar();
        else if ($sub == 'baja')   $controller->darDeBaja();
        else                       $controller->index();
        break;

    case 'login':
        $controller = new ClienteController();
        $controller->login();
        break;

    case 'registro':
        $controller = new ClienteController();
        $controller->registro();
        break;

    case 'logout':
        $controller = new ClienteController();
        $controller->logout();
        break;

    case 'buscar':
        $controller = new ReservaController();
        $controller->buscar();
        break;

    case 'detalle':
        $controller = new ReservaController();
        $controller->detalle();
        break;

    case 'confirmar':
        $controller = new ReservaController();
        $controller->confirmar();
        break;

    case 'disponibilidad':
        $controller = new DisponibilidadController();
        $controller->verificar();
        break;

    case 'admin':
        $controller = new AdminController();
        if ($sub == 'clientes')             $controller->clientes();
        else if ($sub == 'detalle_cliente') $controller->detalleCliente();
        else if ($sub == 'reservas')        $controller->reservas();
        else if ($sub == 'cambiar_estado')  $controller->cambiarEstadoReserva();
        else if ($sub == 'cambiar_pago')    $controller->cambiarEstadoPago();
        else                                $controller->reservas();
        break;

    case 'reportes':
        $controller = new ReporteController();
        $controller->index();
        break;

    default:
        $controller = new ReservaController();
        $controller->buscar();
        break;
}
?>