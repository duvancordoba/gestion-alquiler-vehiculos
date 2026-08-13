<?php
class Cliente {
    private $conn;
    private $table = "clientes";

    public $id;
    public $nombre;
    public $email;
    public $password;
    public $telefono;
    public $direccion;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Registrar cliente
    public function registrar() {
        $sql = "INSERT INTO clientes (nombre, email, password, telefono, direccion) 
                VALUES (:nombre, :email, :password, :telefono, :direccion)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":password", $this->password);
        $stmt->bindParam(":telefono", $this->telefono);
        $stmt->bindParam(":direccion", $this->direccion);
        return $stmt->execute();
    }

    // Login
    public function login() {
        $sql = "SELECT * FROM clientes WHERE email = :email LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":email", $this->email);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Verificar si email ya existe
    public function emailExiste() {
        $sql = "SELECT COUNT(*) FROM clientes WHERE email = :email";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":email", $this->email);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    // Obtener cliente por ID
    public function obtenerPorId() {
        $sql = "SELECT * FROM clientes WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>