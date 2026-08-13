<?php
require_once "config/database.php";
require_once "models/Auto.php";

class AutoController {
    private $db;
    private $auto;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->auto = new Auto($this->db);
    }

    // Listar autos
    public function index() {
        $estado = isset($_GET['estado']) ? $_GET['estado'] : null;
        $stmt = $this->auto->listar($estado);
        $autos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        require_once "views/autos/index.php";
    }

    // Mostrar formulario crear
    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->auto->placa     = strtoupper(trim($_POST['placa']));
            $this->auto->marca     = trim($_POST['marca']);
            $this->auto->modelo    = trim($_POST['modelo']);
            $this->auto->anio      = $_POST['anio'];
            $this->auto->tipo      = $_POST['tipo'];
            $this->auto->tarifa_diaria = $_POST['tarifa_diaria'];
            $this->auto->estado    = $_POST['estado'];
            $this->auto->ubicacion = trim($_POST['ubicacion']);

            $auto_id = $this->auto->crear();

            if ($auto_id) {
                // Subir imagenes
                if (!empty($_FILES['imagenes']['name'][0])) {
                    $total = count($_FILES['imagenes']['name']);
                    $total = min($total, 5); // maximo 5
                    for ($i = 0; $i < $total; $i++) {
                        $nombre = time() . "_" . $i . "_" . $_FILES['imagenes']['name'][$i];
                        $ruta = "uploads/" . $nombre;
                        move_uploaded_file($_FILES['imagenes']['tmp_name'][$i], $ruta);
                        $this->auto->guardarImagen($auto_id, $ruta);
                    }
                }
                header("Location: index.php?action=autos&msg=creado");
                exit();
            }
        }
        require_once "views/autos/crear.php";
    }

    // Mostrar formulario editar
    public function editar() {
        $this->auto->id = $_GET['id'];
        $auto = $this->auto->obtenerPorId();

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->auto->id        = $_POST['id'];
            $this->auto->marca     = trim($_POST['marca']);
            $this->auto->modelo    = trim($_POST['modelo']);
            $this->auto->anio      = $_POST['anio'];
            $this->auto->tipo      = $_POST['tipo'];
            $this->auto->tarifa_diaria = $_POST['tarifa_diaria'];
            $this->auto->estado    = $_POST['estado'];
            $this->auto->ubicacion = trim($_POST['ubicacion']);

            if ($this->auto->editar()) {
                // Subir imagenes nuevas si las hay
                if (!empty($_FILES['imagenes']['name'][0])) {
                    $total_actuales = $this->auto->contarImagenes($this->auto->id);
                    $espacios = 5 - $total_actuales;
                    if ($espacios > 0) {
                        $total = min(count($_FILES['imagenes']['name']), $espacios);
                        for ($i = 0; $i < $total; $i++) {
                            $nombre = time() . "_" . $i . "_" . $_FILES['imagenes']['name'][$i];
                            $ruta = "uploads/" . $nombre;
                            move_uploaded_file($_FILES['imagenes']['tmp_name'][$i], $ruta);
                            $this->auto->guardarImagen($this->auto->id, $ruta);
                        }
                    }
                }
                header("Location: index.php?action=autos&msg=editado");
                exit();
            }
        }
        require_once "views/autos/editar.php";
    }

    // Dar de baja
    public function darDeBaja() {
        $this->auto->id = $_GET['id'];
        $resultado = $this->auto->darDeBaja();
        if ($resultado == "tiene_reservas") {
            header("Location: index.php?action=autos&msg=tiene_reservas");
        } else if ($resultado == "ok") {
            header("Location: index.php?action=autos&msg=baja");
        } else {
            header("Location: index.php?action=autos&msg=error");
        }
        exit();
    }
}
?>