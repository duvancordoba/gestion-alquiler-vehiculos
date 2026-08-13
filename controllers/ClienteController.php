<?php
require_once "config/database.php";
require_once "models/Cliente.php";

class ClienteController {
    private $db;
    private $cliente;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->cliente = new Cliente($this->db);
    }

    // Mostrar login
    public function login() {
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->cliente->email = trim($_POST['email']);
            $cliente = $this->cliente->login();

            if ($cliente && password_verify($_POST['password'], $cliente['password'])) {
                session_start();
                $_SESSION['cliente_id']     = $cliente['id'];
                $_SESSION['cliente_nombre'] = $cliente['nombre'];
                $_SESSION['cliente_email']  = $cliente['email'];

                // Redirigir a donde estaba
                $redirect = isset($_SESSION['redirect_after_login']) 
                    ? $_SESSION['redirect_after_login'] 
                    : 'index.php?action=buscar';
                unset($_SESSION['redirect_after_login']);
                header("Location: " . $redirect);
                exit();
            } else {
                $error = "Email o contraseña incorrectos.";
            }
        }
        require_once "views/clientes/login.php";
    }

    // Mostrar registro
    public function registro() {
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->cliente->email = trim($_POST['email']);

            if ($this->cliente->emailExiste()) {
                $error = "Este email ya está registrado.";
            } else {
                $this->cliente->nombre    = trim($_POST['nombre']);
                $this->cliente->password  = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $this->cliente->telefono  = trim($_POST['telefono']);
                $this->cliente->direccion = trim($_POST['direccion']);

                if ($this->cliente->registrar()) {
                    header("Location: index.php?action=login&msg=registrado");
                    exit();
                } else {
                    $error = "Error al registrar, intenta de nuevo.";
                }
            }
        }
        require_once "views/clientes/registro.php";
    }

    // Cerrar sesion
    public function logout() {
        session_start();
        session_destroy();
        header("Location: index.php?action=buscar");
        exit();
    }
}
?>