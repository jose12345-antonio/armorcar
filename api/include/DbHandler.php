<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

class DbHandler
{
    private $conn;
    private $basePointUploadImageAdmin = "https://armorcar.bonsai.com.ec/api/upload/images/admin";
    private $basePointUploadImageApp = "https://armorcar.bonsai.com.ec/api/upload/images/app";

    function __construct()
    {
        require_once dirname(__FILE__) . '/DbConnect.php';
        $db = new DbConnect();
        $this->conn = $db->connect();
    }

    private function generateRandomString($length = 10)
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        return $randomString;
    }

    private function normalizeUtf8Text($value)
    {
        if (!is_string($value) || $value === '') {
            return $value;
        }

        if (strpos($value, 'Ã') === false && strpos($value, 'Â') === false && strpos($value, 'â') === false) {
            return $value;
        }

        $decoded = @utf8_decode($value);
        if (!is_string($decoded) || $decoded === '') {
            return $value;
        }

        $reencoded = @utf8_encode($decoded);
        return $reencoded !== '' ? $reencoded : $value;
    }

    public function getTime()
    {
        date_default_timezone_set('America/Guayaquil');
        $time = date('H:i:s');
        date_default_timezone_set('America/Guayaquil');
        $date = date('Y-m-d');
        return $date . " " . $time;
    }

    public function ecuadorDateTime()
    {
        $dt = new DateTime('NOW', new DateTimeZone('America/Guayaquil'));
        return $dt;
    }

    private function deleteRecord($tabla, $campo, $id)
    {
        $sql_statement = "UPDATE " . $tabla . " SET estado = 'E' WHERE " . $campo . " = ?";
        $stmt = $this->conn->prepare($sql_statement);
        $stmt->bind_param("s", $id);
        $result = $stmt->execute();
        $stmt->close();
        if ($result) {
            // record successfully deactivated
            return TRUE;
        } else {
            // Failed to deactivate record
            return FALSE;
        }
    }

    /*ADMINISTRADORES*/
    public function createAdmin($usuario, $clave, $correo, $sesion, $responsable)
    {
        require_once 'PassHash.php';
        if (!$this->isAdminExists($usuario)) {
            $hoy = $this->getTime();
            $password_hash = PassHash::hash($clave);
            $stmt = $this->conn->prepare("INSERT INTO administradores(usuario, clave, correo, fecha_creacion, sesion, responsable) values(?,?,?,?,?,?)");
            $stmt->bind_param("ssssss", $usuario, $password_hash, $correo, $hoy, $sesion, $responsable);
            $result = $stmt->execute();
            $stmt->close();
            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            return RECORD_ALREADY_EXISTED;
        }
    }
    public function isAdminExists($usuario)
    {
        $stmt = $this->conn->prepare("SELECT usuario from administradores WHERE usuario = ? AND estado = 'A'");
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $stmt->store_result();
        $num_rows = $stmt->num_rows;
        $stmt->close();
        return $num_rows > 0;
    }

    public function isAdminIdExists($id_admin)
    {
        $stmt = $this->conn->prepare("SELECT usuario from administradores WHERE id_admin = ? AND estado = 'A'");
        $stmt->bind_param("s", $id_admin);
        $stmt->execute();
        $stmt->store_result();
        $num_rows = $stmt->num_rows;
        $stmt->close();
        return $num_rows > 0;
    }

    public function getLastAdmin()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_admin from administradores order by id_admin desc limit 1");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            return $this->getAdminById($row['id_admin']);
        } else return RECORD_DOES_NOT_EXIST;
    }


    public function getAdministradores()
    {
        $response = array();

        $sql = "SELECT usuario, correo, estado, fecha_creacion
            FROM administradores WHERE estado = 'A'
            ORDER BY fecha_creacion DESC";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $this->conn->error);
        }

        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }

        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = array(
                "usuario" => $row["usuario"],
                "correo" => $row["correo"],
                "estado" => $row["estado"],            // 'A' o 'I'
                "fecha_creacion" => $row["fecha_creacion"]
            );
        }

        $stmt->close();
        return $response;
    }

    public function getAdminById($id)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * from administradores where id_admin = ?");
        $stmt->bind_param("s", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                'id_admin' => $row['id_admin'],
                'usuario' => utf8_encode($row['usuario']),
                'correo' => $row["correo"],
                'fecha_creacion' => date('d-m-Y', strtotime($row["fecha_creacion"])),
                'sesion' => $row["sesion"],
                'responsable' => $row["responsable"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getAdminByUsuario($usuario)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * from administradores where usuario = ?");
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                'id_admin' => $row['id_admin'],
                'usuario' => utf8_encode($row['usuario']),
                'correo' => ($row['correo']),
                //'id_tipo_usuario' => $row['id_tipo_usuario'],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getAdmin($estado)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_admin FROM administradores where estado = ? order by id_admin");
        $stmt->bind_param("s", $estado);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getAdminById($row["id_admin"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function adminlogin($usuario, $clave)
    {
        $stmt = $this->conn->prepare("SELECT clave FROM administradores WHERE usuario = ? AND estado = 'A' AND sesion = 'TRUE'");
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $stmt->bind_result($password_hash);
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $stmt->fetch();
            $stmt->close();
            if (PassHash::check_password($password_hash, $clave)) {
                return 2;
            } else {
                return 1;
            }
        } else {
            $stmt->close();
            return 0;
        }
    }

    public function deleteAdmin($id)
    {
        return $this->deleteRecord("administradores", "id_admin", $id);
    }

    public function updateAdminPassword($id_admin, $usuario, $password, $sesion, $responsable)
    {
        if ($this->isAdminIdExists($id_admin)) {
            $password_hash = PassHash::hash($password);
            $stmt = $this->conn->prepare("UPDATE administradores SET usuario = ?, clave = ?, sesion = ?, responsable = ? WHERE id_admin = ?");
            $stmt->bind_param("sssss", $usuario, $password_hash, $sesion, $responsable, $id_admin);
            $result = $stmt->execute();
            $stmt->close();
            // Check for successful update
            if ($result) {
                // record successfully updated
                return TRUE;
            } else {
                // Failed to update record
                return FALSE;
            }
        } else return FALSE;
    }
    /*ADMINISTRADORES*/
    /*ADMINISTRADORES*/
    /*ADMINISTRADORES*/
    /*ADMINISTRADORES*/

    /* CLIENTES */
    /* CLIENTES */
    /* CLIENTES */
    /* CLIENTES */
    public function createCliente($nombre, $direccion, $telefono, $celular, $correo, $clave, $dispositivo)
    {
        require_once 'PassHash.php';
        $nombre = utf8_encode($nombre);
        $direccion = utf8_encode($direccion);
        $correo = utf8_encode($correo);
        $fecha = $this->getTime();
        $password_hash = PassHash::hash($clave);

        if (!$this->isClienteExists($correo)) {
            $stmt = $this->conn->prepare("INSERT INTO clientes(nombre, direccion, telefono, celular, correo, clave, fecha_creacion) VALUES(?,?,?,?,?,?,?)");
            $stmt->bind_param("sssssss", $nombre, $direccion, $telefono, $celular, $correo, $password_hash, $fecha);
            $result = $stmt->execute();
            $id_cliente = $stmt->insert_id;

            if ($result) {
                $stmt2 = $this->conn->prepare("UPDATE clientes SET dispositivo = ? WHERE id_cliente = ?");
                $stmt2->bind_param("ss", $dispositivo, $id_cliente);
                $stmt2->execute();
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            return RECORD_ALREADY_EXISTED;
        }
    }

    private function isClienteExists($correo)
    {
        $stmt = $this->conn->prepare("SELECT correo FROM clientes WHERE correo = ? AND estado = 'A'");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $stmt->store_result();
        $num_rows = $stmt->num_rows;
        $stmt->close();
        return $num_rows > 0;
    }

    public function createClienteInapp($correo, $clave, $dispositivo)
    {
        require_once 'PassHash.php';
        $correo = utf8_encode($correo);
        $fecha = $this->getTime();
        $password_hash = PassHash::hash($clave);

        if (!$this->isClienteExists($correo)) {
            $stmt = $this->conn->prepare("INSERT INTO clientes(correo, clave, fecha_creacion, completed) VALUES(?,?,?,0)");
            $stmt->bind_param("sss", $correo, $password_hash, $fecha);
            $result = $stmt->execute();
            $id_cliente = $stmt->insert_id;

            if ($result) {
                $stmt2 = $this->conn->prepare("UPDATE clientes SET dispositivo = ? WHERE id_cliente = ?");
                $stmt2->bind_param("ss", $dispositivo, $id_cliente);
                $stmt2->execute();
                $this->sendEmailWelcome($correo);
                return ['error' => false, 'id_cliente' => $id_cliente, 'cliente' => $correo, 'msg' => 'Creado con éxito'];
            } else {
                return ['error' => true, 'msg' => 'Hubo un error en la creación. Por favor vuelva a verificar en otro momento.'];
            }
        } else {
            return ['error' => true, 'msg' => 'El usuario ya existe. Use otro correo electrónico'];
        }
    }
    public function createCliente1($correo, $clave, $nombre, $cedula, $direccion, $telefono, $celular = "")
    {
        require_once 'PassHash.php';
        $correo = utf8_encode($correo);
        $nombre = utf8_encode($nombre);
        $direccion = utf8_encode($direccion);
        $fecha = $this->getTime();
        $password_hash = PassHash::hash($clave);


        if (!$this->isClienteExists($correo)) {
            $stmt = $this->conn->prepare("INSERT INTO clientes(correo, clave, telefono, celular, direccion, cedula, nombre, fecha_creacion, completed, estado) VALUES(?,?,?,?,?,?,?,?,1,'A')");
            $stmt->bind_param("ssssssss", $correo, $password_hash, $telefono, $celular, $direccion, $cedula, $nombre, $fecha);
            $result = $stmt->execute();
            //$id_cliente = $stmt->insert_id;

            if ($result) {

                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            return RECORD_ALREADY_EXISTED;
        }
    }

    public function clienteDatos($id_cliente, $nombre, $direccion, $telefono, $celular, $cedula, $ruc, $razon)
    {
        $nombre = utf8_encode($nombre);
        $direccion = utf8_encode($direccion);
        $razon = utf8_encode($razon);
        $cliente_data = $this->getClienteById($id_cliente);
        $correo = $cliente_data["correo"];
        $stmt = $this->conn->prepare("UPDATE clientes SET nombre = ?, direccion = ?, telefono = ?, celular = ?, cedula = ?, ruc = ?, razon_social = ?, completed = 1 WHERE id_cliente = ?");
        $stmt->bind_param("ssssssss", $nombre, $direccion, $telefono, $celular, $cedula, $ruc, $razon, $id_cliente);
        $result = $stmt->execute();

        if ($result) {
            //$this->notifyAdmin($id_cliente, $correo, $nombre, $direccion, $telefono, $celular);
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function getClienteById($id_cliente)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * from clientes where id_cliente = ?");
        $stmt->bind_param("s", $id_cliente);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                'id_cliente' => $row['id_cliente'],
                'nombre' => $row['nombre'],
                'direccion' => $row["direccion"],
                'telefono' => $row["telefono"],
                'celular' => ($row["celular"] == null) ? "N/A" : $row["celular"],
                'correo' => $row["correo"],
                'dispositivo' => $row["dispositivo"],
            );
            return $response;
        } else {
            return RECORD_DOES_NOT_EXIST;
        }
    }

    public function getCategorias()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_categoria FROM categorias WHERE estado = 'A'");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getCategoriaById($row["id_categoria"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function editCliente($id_cliente, $nombre, $direccion, $telefono, $celular, $correo, $clave)
    {
        require_once 'PassHash.php';
        $nombre = utf8_encode($nombre);
        $direccion = utf8_encode($direccion);
        $correo = utf8_encode($correo);
        $password_hash = PassHash::hash($clave);
        $fecha_modificacion = $this->getTime();
        if ($clave == "") {
            $stmt = $this->conn->prepare("UPDATE clientes SET nombre = ?, direccion = ?, telefono = ?, celular = ?, correo = ?, fecha_modificado = ? WHERE id_cliente = ?");
            $stmt->bind_param("sssssss", $nombre, $direccion, $telefono, $celular, $correo, $fecha_modificacion, $id_cliente);
            $result = $stmt->execute();

            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            $stmt = $this->conn->prepare("UPDATE clientes SET nombre = ?, direccion = ?, telefono = ?, celular = ?, correo = ?, clave = ?, fecha_modificado = ? WHERE id_cliente = ?");
            $stmt->bind_param("ssssssss", $nombre, $direccion, $telefono, $celular, $correo, $password_hash, $fecha_modificacion, $id_cliente);
            $result = $stmt->execute();

            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        }
    }
    public function editCliente1($id_cliente, $nombre, $direccion, $telefono, $celular, $correo)
    {
        require_once 'PassHash.php';
        $nombre = utf8_encode($nombre);
        $direccion = utf8_encode($direccion);
        $correo = utf8_encode($correo);

        $fecha_modificacion = $this->getTime();

        $stmt = $this->conn->prepare("UPDATE clientes SET nombre = ?, direccion = ?, telefono = ?, celular = ?, correo = ?, fecha_modificado = ? WHERE id_cliente = ?");
        $stmt->bind_param("sssssss", $nombre, $direccion, $telefono, $celular, $correo, $fecha_modificacion, $id_cliente);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function clienteLogin($usuario, $clave, $dispositivo)
    {
        $stmt = $this->conn->prepare("SELECT clave FROM clientes WHERE correo = ? AND estado = 'A'");
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $stmt->bind_result($password_hash);
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $stmt->fetch();
            $stmt->close();
            if (PassHash::check_password($password_hash, $clave)) {
                $stmt2 = $this->conn->prepare("UPDATE clientes SET dispositivo = ? WHERE correo = ?");
                $stmt2->bind_param("ss", $dispositivo, $usuario);
                $stmt2->execute();
                return 2;
            } else {
                return 1;
            }
        } else {
            $stmt->close();
            return 0;
        }
    }

    public function getClienteByCorreo($correo)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * from clientes where correo = ? AND estado = 'A'");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                'id_cliente' => $row['id_cliente'],
                'usuario' => utf8_encode($row['correo']),
                'reset' => $row['reset'],
                'completed' => $row['completed'],
                'nombre' => $row["nombre"],
                'direccion' => $row["direccion"],
                'telefono' => $row["telefono"],
                'celular' => ($row["celular"] == null) ? "N/A" : $row["celular"],
                'autos' => $this->checkClienteVehiculos($row['id_cliente']),
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function setTemporaryPassword($correo)
    {
        if ($this->isClienteExists($correo)) {
            require_once 'PassHash.php';
            $randomString = $this->generateRandomString();
            $password_hash = PassHash::hash($randomString);
            $stmt = $this->conn->prepare("UPDATE clientes SET clave = ?, reset = 'Y' WHERE correo = ?");
            $stmt->bind_param("ss", $password_hash, $correo);
            $result = $stmt->execute();

            if ($result) {
                $this->sendEmailPassChange($correo, $randomString);
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            return RECORD_DOES_NOT_EXIST;
        }
    }

    public function setTemporaryPasswordAsistente($correo)
    {
        if ($this->isAsistenteExists($correo)) {
            require_once 'PassHash.php';
            $randomString = $this->generateRandomString();
            $password_hash = PassHash::hash($randomString);
            $stmt = $this->conn->prepare("UPDATE asistentes SET clave = ? WHERE correo = ?");
            $stmt->bind_param("ss", $password_hash, $correo);
            $result = $stmt->execute();

            if ($result) {
                $this->sendEmailPassChange(
                    $correo,
                    $randomString,
                    "Recuperacion de acceso Asistente Armorcar",
                    "Has solicitado recuperar el acceso del portal de asistentes de Armorcar.",
                    "Tu nueva contrasena temporal es:"
                );
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            return RECORD_DOES_NOT_EXIST;
        }
    }

    public function updateClientePassword($correo, $clave)
    {
        require_once 'PassHash.php';
        $reset = "N";
        $correo = utf8_encode($correo);
        $password_hash = PassHash::hash($clave);
        $fecha_modificacion = $this->getTime();
        $stmt = $this->conn->prepare("UPDATE clientes SET clave = ?, reset = ?, fecha_modificado = ? WHERE correo = ?");
        $stmt->bind_param("ssss", $password_hash, $reset, $fecha_modificacion, $correo);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function getClientes()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_cliente FROM clientes WHERE estado = 'A'");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getClienteById($row["id_cliente"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }
    public function getVehiculos2($id_cliente)
    {

        $response = array();
        $stmt = $this->conn->prepare("SELECT id_vehiculo FROM vehiculos WHERE id_cliente=$id_cliente");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getVehiculoById2($row["id_vehiculo"]);

            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }
    /* CLIENTES */
    /* CLIENTES */
    /* CLIENTES */
    /* CLIENTES */

    /* TALLERES */
    /* TALLERES */
    /* TALLERES */
    /* TALLERES */
    public function createTaller($nombre, $direccion, $telefono)
    {
        $nombre = utf8_encode($nombre);
        $direccion = utf8_encode($direccion);
        $fecha = $this->getTime();

        if (!$this->isTallerExists($nombre)) {
            $stmt = $this->conn->prepare("INSERT INTO talleres(nombre, direccion, telefono, fecha_creacion) VALUES(?,?,?,?)");
            $stmt->bind_param("ssss", $nombre, $direccion, $telefono, $fecha);
            $result = $stmt->execute();

            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            return RECORD_ALREADY_EXISTED;
        }
    }
    public function createBlindaje($nombre, $direccion)
    {
        $nombre = utf8_encode($nombre);
        $direccion = utf8_encode($direccion);
        $fecha = $this->getTime();

        if (!$this->isTallerExists($nombre)) {
            $stmt = $this->conn->prepare("INSERT INTO tipo_blindaje (tipo_blindaje, descripcion,fecha_creacion,estado) VALUES(?,?,?,'A')");
            $stmt->bind_param("sss", $nombre, $direccion, $fecha);
            $result = $stmt->execute();

            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            return RECORD_ALREADY_EXISTED;
        }
    }

    private function isTallerExists($nombre)
    {
        $stmt = $this->conn->prepare("SELECT nombre FROM talleres WHERE nombre = ? AND estado = 'A'");
        $stmt->bind_param("s", $nombre);
        $stmt->execute();
        $stmt->store_result();
        $num_rows = $stmt->num_rows;
        $stmt->close();
        return $num_rows > 0;
    }

    public function getTallerById($id_taller)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM talleres WHERE id_taller = ?");
        $stmt->bind_param("i", $id_taller);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_taller" => $row["id_taller"],
                "nombre" => $row["nombre"],
                "direccion" => $row["direccion"],
                "telefono" => $row["telefono"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }
    public function getBlindajeById($id_taller)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM tipo_blindaje WHERE id_blindaje = ?");
        $stmt->bind_param("i", $id_taller);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_blindaje" => $row["id_blindaje"],
                "tipo_blindaje" => $row["tipo_blindaje"],
                "descripcion" => $row["descripcion"],

            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getTallerByNombre($nombre)
    {
        $nombre = utf8_encode($nombre);
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM talleres WHERE nombre = ?");
        $stmt->bind_param("s", $nombre);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_taller" => $row["id_taller"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getTalleres()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_taller FROM talleres WHERE estado = 'A' ORDER BY nombre");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getTallerById($row["id_taller"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }
    public function getBlindaje()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_blindaje FROM tipo_blindaje WHERE estado = 'A' ");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getBlindajeById($row["id_blindaje"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function createMarcaVehiculo($marca)
    {
        $marca = utf8_encode($marca);

        $stmt = $this->conn->prepare("INSERT INTO marca_vehiculo (descripcion,estado) VALUES(?,'A')");
        $stmt->bind_param("s", $marca);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }
    public function createModeloVehiculo($marca, $modelo)
    {
        $marca = utf8_encode($marca);
        $modelo = utf8_encode($modelo);

        $stmt = $this->conn->prepare("INSERT INTO modelo_vehiculo (descripcion,id_marca,estado) VALUES(?,?,'A')");
        $stmt->bind_param("si", $modelo, $marca);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }
    public function getMarcaVehiculo()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id FROM marca_vehiculo WHERE estado = 'A' ");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getMarcaVehiculoById($row["id"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function getMarcaVehiculoById($id_marca)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM marca_vehiculo WHERE id = ?");
        $stmt->bind_param("i", $id_marca);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id" => $row["id"],
                "descripcion" => $row["descripcion"]
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getModeloVehiculo($id_marca)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id FROM modelo_vehiculo WHERE estado = 'A' and id_marca = ?");
        $stmt->bind_param("i", $id_marca);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getModeloVehiculoById($row["id"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function getModelosVehiculo()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id FROM modelo_vehiculo WHERE estado = 'A' ");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getModeloVehiculoById($row["id"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function getModeloVehiculoById($id_modelo)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM modelo_vehiculo WHERE id = ?");
        $stmt->bind_param("i", $id_modelo);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id" => $row["id"],
                "marca" => $this->getMarcaById($row["id_marca"]),
                "descripcion" => $row["descripcion"]
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function editTaller($nombre, $direccion, $telefono, $id_taller)
    {
        $nombre = utf8_encode($nombre);
        $direccion = utf8_encode($direccion);

        $stmt = $this->conn->prepare("UPDATE talleres SET nombre = ?, direccion = ?, telefono = ? WHERE id_taller = ?");
        $stmt->bind_param("ssss", $nombre, $direccion, $telefono, $id_taller);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }
    public function editBlindaje($nombre, $direccion, $id_taller)
    {
        $nombre = utf8_encode($nombre);
        $direccion = utf8_encode($direccion);

        $stmt = $this->conn->prepare("UPDATE tipo_blindaje SET tipo_blindaje = ?, descripcion = ? WHERE id_blindaje = ?");
        $stmt->bind_param("ssss", $nombre, $direccion, $id_taller);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function deleteTaller($id_taller)
    {
        return $this->deleteRecord("talleres", "id_taller", $id_taller);
    }
    public function deleteBlindaje($id_taller)
    {
        return $this->deleteRecord("tipo_blindaje", "id_blindaje", $id_taller);
    }
    /* TALLERES */
    /* TALLERES */
    /* TALLERES */
    /* TALLERES */

    /* FERIADOS */
    /* FERIADOS */
    /* FERIADOS */
    /* FERIADOS */
    public function createHoliday($descripcion, $fecha)
    {
        $fecha_creacion = $this->getTime();
        $query = "INSERT INTO feriados(descripcion, fecha, fecha_creacion) VALUES(?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sss", $descripcion, $fecha, $fecha_creacion);
        $result = $stmt->execute();
        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }
    private function fetchHoliday($row)
    {
        return [
            "fecha" => $row["fecha"],
            "id_feriados" => $row["id_feriados"],
            "descripcion" => utf8_encode($row["descripcion"]),
        ];
    }
    public function getHolidays()
    {
        $response = array();
        $query = "SELECT id_feriados, descripcion, fecha FROM feriados WHERE estado = 'A' ORDER BY fecha asc";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = [
                'id_holiday' => $row['id_feriados'],
                'description' => $row['descripcion'],
                'date' => $row['fecha']
            ];
        }
        return $response;
    }
    public function getHolidayById($id_feriado)
    {
        $response = array();
        $query = "SELECT id_feriados, descripcion, fecha FROM feriados WHERE id_feriados = ? AND estado = 'A'";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", intval($id_feriado));
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = [
                'id_holiday' => $row['id_feriados'],
                'description' => $row['descripcion'],
                'date' => $row['fecha']
            ];
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function editHoliday($idHoliday, $description, $date)
    {
        $stmt = $this->conn->prepare("UPDATE feriados SET descripcion = ?, fecha = ? WHERE id_feriados = ?");
        $stmt->bind_param("sss", $description, $date, $idHoliday);
        $result = $stmt->execute();
        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function deleteHoliday($idHoliday)
    {
        return $this->deleteRecord("feriados", "id_feriados", $idHoliday);
    }
    /* FERIADOS */
    /* FERIADOS */
    /* FERIADOS */
    /* FERIADOS */

    /* CORREOS */
    /* CORREOS */
    /* CORREOS */
    /* CORREOS */
    private function buildEmailModuleMailer($defaultFromName = 'ARMORCAR')
    {
        $settings = $this->getEmailSettingsAdmin();

        $smtpHost = trim((string)($settings['smtp_host'] ?? 'smtp.gmail.com'));
        $smtpPort = (int)($settings['smtp_port'] ?? 465);
        $smtpSecure = trim((string)($settings['smtp_secure'] ?? 'ssl'));
        $smtpUsername = trim((string)($settings['smtp_username'] ?? 'bonsaidev@bonsai.com.ec'));
        $smtpPassword = trim((string)($settings['smtp_password'] ?? 'ykdvtvcizzgjyfhy'));
        $fromName = trim((string)($settings['from_name'] ?? ''));
        $fromEmail = trim((string)($settings['from_email'] ?? ''));
        $replyTo = trim((string)($settings['reply_to'] ?? ''));

        if ($smtpHost === '') {
            $smtpHost = 'smtp.gmail.com';
        }

        if ($smtpPort <= 0) {
            $smtpPort = 465;
        }

        if ($smtpUsername === '') {
            $smtpUsername = 'bonsaidev@bonsai.com.ec';
        }

        if ($smtpPassword === '') {
            $smtpPassword = 'ykdvtvcizzgjyfhy';
        }

        if ($fromEmail === '') {
            $fromEmail = $smtpUsername;
        }

        if ($fromName === '') {
            $fromName = $defaultFromName;
        }

        $email = new PHPMailer();
        $email->isSMTP();
        $email->SMTPAuth = true;
        $email->Host = $smtpHost;
        $email->Port = $smtpPort;
        $email->Username = $smtpUsername;
        $email->Password = $smtpPassword;
        if ($smtpSecure !== '') {
            $email->SMTPSecure = $smtpSecure;
        }
        $email->setFrom($fromEmail, $fromName);
        if ($replyTo !== '') {
            $email->addReplyTo($replyTo, $fromName);
        }
        $email->isHTML(true);
        $email->addBCC("jacarrasco@bonsai.com.ec");

        return $email;
    }

    private function sendEmailPassChange($correo, $codigo, $title = "Cambio de clave Armorcar App", $intro = "Ha solicitado el cambio de clave en Armorcar app", $highlight = "Este es su codigo:")
    {
        $end_string = utf8_decode("Escríbalo como contraseña para reestablecer su cuenta");
        $title = utf8_decode($title);
        $intro = utf8_decode($intro);
        $highlight = utf8_decode($highlight);
        $email = $this->buildEmailModuleMailer('Solicitud de cambio de clave');
        $email->Subject = $title;
        $email->addAddress($correo);

        $email->Body    = '
		<html style="background:#ffffff;font-family:Tahoma;"><head><meta name="viewport" content="width=device-width, initial-scale=1.0">
        </head>
        <body style="margin:0px;">
        <center>
            <p style="font-size: x-large;">' . $intro . '</p>
            <p style="font-size: large;">' . $highlight . ' <br><br>' . $codigo . '</p>
            <p style="font-size: medium; margin-top: 20px;">' . $end_string . '</p>
        </center></body></html>';
        return $email->send();
    }

    private function sendEmailWelcome($correo, $title = "Bienvenido a Armorcar")
    {
        $title = utf8_decode($title);
        $email = $this->buildEmailModuleMailer('Bienvenido a Armorcar');
        $email->Subject = $title;
        $email->addAddress($correo);
        $email->Body    = '
		<html style="background:#ffffff;font-family:Tahoma;"><head><meta name="viewport" content="width=device-width, initial-scale=1.0">
        </head>
        <body style="margin:0px;">
        <center>
            <p style="font-size: x-large;">Te damos la bienvenida a Armorcar</p>
            <p style="font-size: large;">¡Gracias por registrarse!</p>
        </center></body></html>';
        return $email->send();
    }

    private function sendEmailPaymentez($monto, $correo, $vehiculo, $transaction_id, $auth_code_mail, $title = "Validación de proforma realizada correctamente")
    {
        $title = utf8_decode($title);
        $email = $this->buildEmailModuleMailer('Validación Proforma');
        $email->Subject = $title;
        $email->addAddress($correo);
        //$email->AddCC("dyagual@induauto.com");
        //$email->AddCC("jromero@induwagen.com");
        //$email->AddCC("caja-ab@induwagen.com");
        //$email->AddCC("citas@induwagen.com");
        //$email->AddAddress("nestor.cruz@bonsai.com.ec");

        $email->Body = '
		<html style="background:#ffffff;font-family:Tahoma;"><head><meta name="viewport" content="width=device-width, initial-scale=1.0">
        </head>
        <body style="margin:0px;">
        <center>
            <p style="font-size: x-large;">Se ha validado su proforma exitosamente</p>
            <p style="font-size: large;">Modelo del Vehiculo: <br><br>' . $vehiculo . '</p>
            <p style="font-size: large;">Valor de la proforma: <br><br>' . $monto . '</p>
            <p style="font-size: large;">Transaccion: <br><br>' . $transaction_id . '</p>
        </center></body></html>';
        return $email->send();
    }

    public function  selectResponsable()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM administradores WHERE estado = 'A' AND responsable = 'true'");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getAdminById($row["id_admin"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }
    private function getBody($asesor, $nombre, $fecha, $hora)
    {
        # code...
        return '<!DOCTYPE html>
        <html>
            <head>
                <meta charset="UTF-8">
                <meta http-equiv="X-UA-Compatible" content="IE=edge">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
            </head>
            <body style="margin:0px;background:#ffffff;font-family:Tahoma;">
                <center>
                    <p style="font-size: x-large;">' . utf8_decode("Notificación del sistema") . '</p>
                    <p style="font-size: large;">Detalles de la cita:</p>
                    <p style="font-size: large;">El asesor ' . utf8_decode($asesor) . ' fue asignado al cliente ' . utf8_decode($nombre) . '</p>
                    <p style="font-size: large;">con la siguiente fecha  ' . $fecha . ' y hora ' . $hora . '</p>
                </center>
            </body>
        </html>';
    }
    private function notifyResponsable($nombre, $correo, $fecha, $hora, $asesor, $title = "Notificación registro")
    {
        $title = utf8_decode($title);
        $responsable = $this->selectResponsable();

        $email = $this->buildEmailModuleMailer('Notificación registro');
        $email->Subject = $title;

        foreach ($responsable as $data) {
            $correo = $data["correo"];
            $email->addAddress($correo);
        }

        $email->Body = $this->getBody($asesor, $nombre, $fecha, $hora);

        return $email->send();
    }
    /* CORREOS */
    /* CORREOS */
    /* CORREOS */
    /* CORREOS */

    /* VEHICULOS */
    /* VEHICULOS */
    /* VEHICULOS */
    /* VEHICULOS */
    public function createVehiculo($id_cliente, $placa, $modelo, $chasis, $anio, $color, $foto, $ruc, $razon, $isEmpresa)
    {
        $modelo = utf8_encode($modelo);
        $color = utf8_encode($color);
        $placa = str_replace("-", "", $placa);
        $placa_letras = strtoupper(substr($placa, 0, 3));
        $placa_numeros = substr($placa, 3);
        $placa = $placa_letras . "-" . $placa_numeros;
        if (!$this->isVehiculoExists($id_cliente, $placa)) {
            if ($isEmpresa == false) {
                $fecha_actual = $this->getTime();
                $stmt = $this->conn->prepare("INSERT INTO vehiculos(id_cliente, placa, modelo, chasis, anio, color, fecha_creacion, foto) VALUES(?,?,?,?,?,?,?,?)");
                $stmt->bind_param("isssssss", $id_cliente, $placa, $modelo, $chasis, $anio, $color, $fecha_actual, $foto);
                $result = $stmt->execute();

                if ($result) {
                    return RECORD_CREATED_SUCCESSFULLY;
                } else {
                    return RECORD_CREATION_FAILED;
                }
            } else {
                $razon = utf8_encode($razon);
                $fecha_actual = $this->getTime();
                $stmt = $this->conn->prepare("INSERT INTO vehiculos(id_cliente, placa, modelo, chasis, anio, color, fecha_creacion, foto, ruc, razon) VALUES(?,?,?,?,?,?,?,?,?,?)");
                $stmt->bind_param("isssssssss", $id_cliente, $placa, $modelo, $chasis, $anio, $color, $fecha_actual, $foto, $ruc, $razon);
                $result = $stmt->execute();

                if ($result) {
                    return RECORD_CREATED_SUCCESSFULLY;
                } else {
                    return RECORD_CREATION_FAILED;
                }
            }
        } else {
            return RECORD_ALREADY_EXISTED;
        }
    }

    public function editVehiculo($id_cliente, $modelo, $placa, $chasis, $anio, $color, $foto, $ruc, $razon, $isEmpresa, $id_vehiculo)
    {
        $fecha_actual = $this->getTime();
        /* echo "ID CLIENTE = " . $id_cliente;
        echo "MODELO = " . $modelo;
        echo "PLACA = " . $placa;
        echo "CHASIS = " . $chasis; */
        /*echo "ANIO = " . $anio;
        echo "FOTO = " . $foto;
        echo "RUC = " . $ruc;
        echo "RAZON = " . $razon;
        echo "ID VEHICULO = " . $id_vehiculo; */
        if ($isEmpresa == false) {
            $stmt = $this->conn->prepare("UPDATE vehiculos SET placa = ?, modelo = ?, chasis = ?, anio = ?, color = ?, foto = ? WHERE id_vehiculo = ? AND id_cliente = ?");
            $stmt->bind_param("ssssssss", $placa, $modelo, $chasis, $anio, $color, $foto, $id_vehiculo, $id_cliente);
            $result = $stmt->execute();

            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            $razon = utf8_encode($razon);
            $stmt = $this->conn->prepare("UPDATE vehiculos SET placa = ?, modelo = ?, chasis = ?, anio = ?, color = ?, foto = ?, ruc = ?, razon = ? WHERE id_vehiculo = ? AND id_cliente = ?");
            $stmt->bind_param("ssssssssss", $placa, $modelo, $chasis, $anio, $color, $foto, $ruc, $razon, $id_vehiculo, $id_cliente);
            $result = $stmt->execute();

            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        }
    }

    private function isVehiculoExists($id_cliente, $placa)
    {
        $stmt = $this->conn->prepare("SELECT id_cliente, placa FROM vehiculos WHERE id_cliente = ? AND placa = ? AND estado = 'A'");
        $stmt->bind_param("is", $id_cliente, $placa);
        $stmt->execute();
        $stmt->store_result();
        $num_rows = $stmt->num_rows;
        $stmt->close();
        return $num_rows > 0;
    }

    public function getVehiculoById2($id_cliente)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM vehiculos WHERE id_vehiculo = ?");
        $stmt->bind_param("i", $id_cliente);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {


            $response = array(
                "id_vehiculo" => $row["id_vehiculo"],
                "agendado" => $row["agendado"],
                "modelo" => $this->getModeloById($row["modelo"]),

            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }
    public function getVehiculoById($id_vehiculo)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM vehiculos WHERE id_vehiculo = ?");
        $stmt->bind_param("i", $id_vehiculo);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $cita_data = $this->getCitaActivaVehiculo($row["id_vehiculo"]);
            if ($cita_data == 3) {
                $cita_data = array(
                    "id_citas" => 0,
                    "fecha" => "N/A",
                    "direccion" => "N/A",
                    "hora" => "N/A",
                    "id_vehiculo" => 0,
                    "id_cliente" => 0,
                );
            }
            $id_cita = $cita_data["id_citas"];
            $response = array(
                "id_vehiculo" => $row["id_vehiculo"],
                "cliente" => $this->getClienteById($row["id_cliente"]),
                "placa" => $row["placa"],
                "modelo" => $this->getModeloById($row["modelo"]),
                "chasis" => $row["chasis"],
                "anio" => $row["anio"],
                "color" => $row["color"],
                "foto" => $row["foto"],
                "ruc" => $row["ruc"],
                "razon" => $row["razon"],
                "estado" => $row["estado"],
                "enTaller" => $row["enTaller"],
                "agendado" => $row["agendado"],
                "transmitiendo" => $row["transmitiendo"],
                "cita" => $this->getCitaActivaVehiculo($row["id_vehiculo"]),
                "id_cita" => $id_cita,
                "codigo_armorcar" => $row["codigo_armorcar"], //
                "fecha_entrega" => $row["fecha_entrega"],
                "garantia" =>   $row["garantia"],
                "marca" => $this->getMarcaById($row["marca"]),
                "nivel_blindaje" => $this->getNivelBlindajeById($row["nivel_blindaje"]),
                "tonalidad" =>  $row["tonalidad"],
                "compania" => $this->getcompaniasById($row["id_compania"]),
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getNivelBlindajeById($nivel_blindaje)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM tipo_blindaje WHERE id_blindaje = ?");
        $stmt->bind_param("i", $nivel_blindaje);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {

            $response = array(
                "id" => $row["id_blindaje"],
                "descripcion" => $row["descripcion"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getModeloById($id_modelo)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM modelo_vehiculo WHERE id = ?");
        $stmt->bind_param("i", $id_modelo);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {

            $response = array(
                "id" => $row["id"],
                "descripcion" => $row["descripcion"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getMarcaById($id_marca)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM marca_vehiculo WHERE id = ?");
        $stmt->bind_param("i", $id_marca);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {

            $response = array(
                "id" => $row["id"],
                "descripcion" => $row["descripcion"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }
    public function getVehiculoById1($id_vehiculo)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT c.nombre,c.id_cliente,vc.id_vehiculo,vc.placa,vc.modelo,vc.anio,vc.color,vc.tipo_lamina,vc.tonalidad_lamina,vc.estado FROM vehiculos_clientes vc
        inner join clientes c on c.id_cliente=vc.id_cliente
        WHERE id_vehiculo = ?");
        $stmt->bind_param("i", $id_vehiculo);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {

            $response = array(
                "id_vehiculo" => $row["id_vehiculo"],

                "cliente" => $row["nombre"],
                "placa" => $row["placa"],
                "modelo" => $row["modelo"],
                "anio" => $row["anio"],
                "color" => $row["color"],
                "tipo_lamina" => $row["tipo_lamina"],
                "tonalidad_lamina" => $row["tonalidad_lamina"],
                "estado" => $row["estado"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getVehiculoByNombreAndCliente($modelo, $id_cliente)
    {
        $modelo = utf8_encode($modelo);
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM vehiculos WHERE modelo = ? AND id_cliente = ?");
        $stmt->bind_param("ss", $modelo, $id_cliente);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_vehiculo" => $row["id_vehiculo"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getVehiculosByCliente($id_cliente)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM vehiculos WHERE id_cliente = ? AND estado = 'A'");
        $stmt->bind_param("i", $id_cliente);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getVehiculoById($row["id_vehiculo"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function getCitaByVehiculo($id_vehiculo)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_citas FROM citas WHERE id_vehiculo = ? AND estado = 'A' ORDER BY id_citas DESC LIMIT 1");
        $stmt->bind_param("i", $id_vehiculo);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getCitasById($row["id_citas"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function getVehiculosByClienteNotInTaller($id_cliente)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM vehiculos WHERE id_cliente = ? AND enTaller = 0 AND agendado = 0 AND estado = 'A'");
        $stmt->bind_param("i", $id_cliente);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getVehiculoById($row["id_vehiculo"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function getVehiculosInTallerByCliente($id_cliente)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM vehiculos WHERE id_cliente = ? AND estado = 'A' AND enTaller = 1");
        $stmt->bind_param("i", $id_cliente);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getVehiculoById($row["id_vehiculo"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    private function setVehiculoInTaller($id_cita)
    {
        $cita_data = $this->getCitasById($id_cita);
        $id_vehiculo = $cita_data["id_vehiculo"]["id_vehiculo"];
        $stmt = $this->conn->prepare("UPDATE vehiculos SET enTaller = 1, transmitiendo = 0 WHERE id_vehiculo = ?");
        $stmt->bind_param("i", $id_vehiculo);
        $stmt->execute();
        $stmt2 = $this->conn->prepare("UPDATE citas SET enTaller = 1 WHERE id_citas = ?");
        $stmt2->bind_param("i", $id_cita);
        $stmt2->execute();
    }

    private function setVehiculoAgendado($id_vehiculo)
    {
        $stmt = $this->conn->prepare("UPDATE vehiculos SET agendado = 1 WHERE id_vehiculo = ?");
        $stmt->bind_param("i", $id_vehiculo);
        $stmt->execute();
    }

    private function setVehiculoOutTaller($id_vehiculo)
    {
        $stmt = $this->conn->prepare("UPDATE vehiculos SET enTaller = 0 WHERE id_vehiculo = ?");
        $stmt->bind_param("i", $id_vehiculo);
        $stmt->execute();
    }

    private function setVehiculoNotAgendado($id_vehiculo)
    {
        $stmt = $this->conn->prepare("UPDATE vehiculos SET agendado = 0 WHERE id_vehiculo = ?");
        $stmt->bind_param("i", $id_vehiculo);
        $stmt->execute();
    }

    private function checkClienteVehiculos($id_cliente)
    {
        $stmt = $this->conn->prepare("SELECT COUNT(id_cliente) FROM vehiculos WHERE id_cliente = ? AND estado = 'A'");
        $stmt->bind_param("s", $id_cliente);
        $result = $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        return $count;
    }
    /*  public function deleteVehiculo_clientes($id_vehiculo) {
        return $this->deleteRecord("vehiculos_clientes", "id_vehiculo", $id_vehiculo);
    } */
    public function deleteVehiculo($id_vehiculo)
    {
        return $this->deleteRecord("vehiculos", "id_vehiculo", $id_vehiculo);
    }

    public function deleteModeloVehiculo($id_modelo)
    {
        return $this->deleteRecord("modelo_vehiculo", "id", $id_modelo);
    }
    public function deleteMarcaVehiculo($id_marca)
    {
        return $this->deleteRecord("marca_vehiculo", "id", $id_marca);
    }
    /* VEHICULOS */
    /* VEHICULOS */
    /* VEHICULOS */
    /* VEHICULOS */


    /* CONDUCTOR */
    /* CONDUCTOR */
    /* CONDUCTOR */
    /* CONDUCTOR */

    public function createConductor($nombre, $correo, $clave, $imagen)
    {
        $nombre = utf8_encode($nombre);
        $correo = utf8_encode($correo);
        $imagen = utf8_encode($imagen);
        $password_hash = PassHash::hash($clave);
        $fecha = $this->getTime();

        if (!$this->isConductorExists($correo)) {
            $stmt = $this->conn->prepare("INSERT INTO conductores(nombre, correo, clave, imagen, fecha_creacion) VALUES(?,?,?,?,?)");
            $stmt->bind_param("sssss", $nombre, $correo, $password_hash, $imagen, $fecha);
            $result = $stmt->execute();

            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            return RECORD_ALREADY_EXISTED;
        }
    }

    private function isVehiculoArmorcarExists($codigo_armorcar)
    {
        $stmt = $this->conn->prepare("SELECT codigo_armorcar FROM vehiculos WHERE codigo_armorcar = ? AND estado = 'A'");
        $stmt->bind_param("s", $codigo_armorcar);
        $stmt->execute();
        $stmt->store_result();
        $num_rows = $stmt->num_rows;
        $stmt->close();
        return $num_rows > 0;
    }

    public function createVehiculo1($imagen_vehiculo, $cliente, $codigo_armorcar, $fecha_entregado, $garantia, $placa, $chasis, $marca_vehiculo, $modelo_vehiculo, $compania_vehiculo, $anio, $color, $tonalidad, $nivel_blindaje)
    {


        $fecha = $this->getTime();

        if (!$this->isVehiculoArmorcarExists($codigo_armorcar)) {

            if (!$this->isVehiculoExists($cliente, $placa)) {
                $stmt = $this->conn->prepare("INSERT INTO vehiculos (id_cliente,foto,codigo_armorcar,fecha_entrega,garantia,placa,chasis,marca,modelo,anio,color,tonalidad,nivel_blindaje,fecha_creacion,id_compania) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->bind_param("sssssssssssssss", $cliente, $imagen_vehiculo, $codigo_armorcar, $fecha_entregado, $garantia, $placa, $chasis, $marca_vehiculo, $modelo_vehiculo, $anio, $color, $tonalidad, $nivel_blindaje, $fecha, $compania_vehiculo);
                //$stmt->bind_param("isssssssssss", '750','123','2022-07-25','3','123','123','1','1','2020','rojo','gris','1');

                $result = $stmt->execute();

                if ($result) {
                    return RECORD_CREATED_SUCCESSFULLY;
                } else {
                    return RECORD_CREATION_FAILED;
                }
            } else {
                return RECORD_ALREADY_EXISTED;
            }
        } else {
            return CODIGO_ARMORCAR_EXISTE;
        }
    }
    public function asignarConductor($id_conductor, $id_cita)
    {
        $cita_data = $this->getCitasByIdShort($id_cita);
        $dispositivo_cliente = $cita_data["id_cliente"]["dispositivo"];
        $conductor_data = $this->getConductorById($id_conductor);
        $conductor = $conductor_data["nombre"];
        $dispositivo_conductor = $conductor_data["dispositivo"];
        $cliente = $cita_data["id_cliente"]["nombre"];
        $stmt = $this->conn->prepare("UPDATE citas SET id_conductor = ? WHERE id_citas = ?");
        $stmt->bind_param("ss", $id_conductor, $id_cita);
        $result = $stmt->execute();

        if ($result) {
            $this->sendNotificacionConductorAsignado($dispositivo_cliente, $conductor);
            $this->sendNotificacionConductorCitaAsignada($dispositivo_conductor, $cliente);
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    private function isConductorExists($correo)
    {
        $stmt = $this->conn->prepare("SELECT correo FROM conductores WHERE correo = ? AND estado = 'A'");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $stmt->store_result();
        $num_rows = $stmt->num_rows;
        $stmt->close();
        return $num_rows > 0;
    }

    public function getConductorById($id_conductor)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM conductores WHERE id_conductor = ?");
        $stmt->bind_param("i", $id_conductor);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_conductor" => $row["id_conductor"],
                "nombre" => $row["nombre"],
                "correo" => $row["correo"],
                "imagen" => $this->basePointUploadImageAdmin . '/' . $row["imagen"],
                "dispositivo" => $row["dispositivo"],
                "latitud" => $row["latitud"],
                "longitud" => $row["longitud"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }
    public function getVehiculo1ById($id_conductor)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT vc.id_vehiculo,c.nombre,vc.placa,vc.modelo,vc.anio,vc.color FROM vehiculos vc 
        inner join clientes c on c.id_cliente=vc.id_cliente
        WHERE id_vehiculo = ?");
        $stmt->bind_param("i", $id_conductor);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_vehiculo" => $row["id_vehiculo"],
                "nombre" => $row["nombre"],
                "placa" => $row["placa"],
                "modelo" => $row["modelo"],
                "anio" => $row["anio"],
                "color" => $row["color"],
                //"tipo_lamina" => $row["tipo_lamina"],
                //"tonalidad_lamina" => $row["tonalidad_lamina"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getConductores()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_conductor FROM conductores WHERE estado = 'A' ORDER BY nombre");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getConductorById($row["id_conductor"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }
    public function getVehiculos()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_vehiculo FROM vehiculos WHERE estado = 'A' ");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getVehiculoById($row["id_vehiculo"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function editConductor($nombre, $correo, $clave, $imagen, $id_conductor)
    {
        $nombre = utf8_encode($nombre);
        $correo = utf8_encode($correo);
        $imagen = utf8_encode($imagen);
        $password_hash = PassHash::hash($clave);

        $stmt = $this->conn->prepare("UPDATE conductores SET nombre = ?, correo = ?, clave = ?, imagen = ? WHERE id_conductor = ?");
        $stmt->bind_param("sssss", $nombre, $correo, $password_hash, $imagen, $id_conductor);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }
    public function getidClient($nombre)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_cliente from clientes where nombre = '%?%' AND estado = 'A'");
        $stmt->bind_param("s", $nombre);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                'id_cliente' => $row['id_cliente'],

            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }
    public function editVehiculos1($imagen_vehiculo, $cliente, $codigo_armorcar, $fecha_entregado, $garantia, $placa, $chasis, $marca_vehiculo, $modelo_vehiculo, $compania_vehiculo, $anio, $color, $tonalidad, $nivel_blindaje, $id_vehiculo)
    {

        //var_dump($imagen_vehiculo,$cliente,$codigo_armorcar,$fecha_entregado,$garantia,$placa,$chasis,$marca_vehiculo,$modelo_vehiculo,$compania_vehiculo,$anio,$color,$tonalidad,$nivel_blindaje,$id_vehiculo);
        $fecha = $this->getTime();





        $stmt = $this->conn->prepare("UPDATE vehiculos SET id_cliente = ?,foto = ?,codigo_armorcar = ?,fecha_entrega = ?,garantia = ?,placa = ?,chasis = ?,marca = ?,modelo = ?,anio = ?,color = ?,tonalidad = ?,nivel_blindaje = ?,fecha_creacion = ?,id_compania = ? WHERE id_vehiculo = ?");

        //$stmt = $this->conn->prepare("UPDATE vehiculos SET id_cliente = 750,foto = 'asdsad',codigo_armorcar = 'asdsad',fecha_entrega = '2022-11-02',garantia = 5,placa = 'asdsa',chasis = 'adsdad',marca = 1,modelo = 4,anio = 'asdsada',color = 'asdsad',tonalidad = 'asdsad',nivel_blindaje = 1,fecha_creacion = '2022-11-02',id_compania = 1 WHERE id_vehiculo = 255");
        $stmt->bind_param("sssssssssssssssi", $cliente, $imagen_vehiculo, $codigo_armorcar, $fecha_entregado, $garantia, $placa, $chasis, $marca_vehiculo, $modelo_vehiculo, $anio, $color, $tonalidad, $nivel_blindaje, $fecha, $compania_vehiculo, $id_vehiculo);
        //$stmt->bind_param("isssssssssss", '750','123','2022-07-25','3','123','123','1','1','2020','rojo','gris','1');

        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function deleteConductor($id_conductor)
    {
        return $this->deleteRecord("conductores", "id_conductor", $id_conductor);
    }

    public function getConductorByCorreo($correo)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * from conductores where correo = ? AND estado = 'A'");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                'id_conductor' => $row['id_conductor'],
                'usuario' => $row['correo'],
                'nombre' => $row["nombre"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function conductorLogin($usuario, $clave, $dispositivo)
    {
        $stmt = $this->conn->prepare("SELECT clave FROM conductores WHERE correo = ? AND estado = 'A'");
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $stmt->bind_result($password_hash);
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $stmt->fetch();
            $stmt->close();
            if (PassHash::check_password($password_hash, $clave)) {
                $stmt2 = $this->conn->prepare("UPDATE conductores SET dispositivo = ? WHERE correo = ?");
                $stmt2->bind_param("ss", $dispositivo, $usuario);
                $stmt2->execute();
                return 2;
            } else {
                return 1;
            }
        } else {
            $stmt->close();
            return 0;
        }
    }

    public function getCitasByConductor($id_conductor)
    {
        $response = array();
        $stmt = $this->conn->prepare('SELECT id_citas FROM citas WHERE id_conductor = ? AND estado = "A" AND status != "RECIBIDO"  AND status != "TRABAJANDO" AND status != "CONFIRMAR PAGO" AND status != "PAGADO" AND status != "ENTREGADO" ORDER BY fecha');
        $stmt->bind_param("i", $id_conductor);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getCitasById($row["id_citas"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function updateConductorPosition($id_conductor, $latitud, $longitud)
    {
        $stmt = $this->conn->prepare("UPDATE conductores SET latitud = ?, longitud = ? WHERE id_conductor = ?");
        $stmt->bind_param("sss", $latitud, $longitud, $id_conductor);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    /* CONDUCTOR */
    /* CONDUCTOR */
    /* CONDUCTOR */
    /* CONDUCTOR */


    /* METODOS DE PAGO */
    /* METODOS DE PAGO */
    /* METODOS DE PAGO */
    /* METODOS DE PAGO */

    public function createMetodoPago($nombre)
    {
        $nombre = utf8_encode($nombre);
        $fecha = $this->getTime();

        if (!$this->isMetodoPagoExists($nombre)) {
            $stmt = $this->conn->prepare("INSERT INTO metodospago(nombre, fecha_creacion) VALUES(?,?)");
            $stmt->bind_param("ss", $nombre, $fecha);
            $result = $stmt->execute();

            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            return RECORD_ALREADY_EXISTED;
        }
    }

    public function getMetodoPagoByNombre($nombre)
    {
        $nombre = utf8_encode($nombre);
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM metodospago WHERE nombre = ?");
        $stmt->bind_param("s", $nombre);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_pagos" => $row["id_pagos"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    private function isMetodoPagoExists($nombre)
    {
        $stmt = $this->conn->prepare("SELECT nombre FROM metodospago WHERE nombre = ? AND estado = 'A'");
        $stmt->bind_param("s", $nombre);
        $stmt->execute();
        $stmt->store_result();
        $num_rows = $stmt->num_rows;
        $stmt->close();
        return $num_rows > 0;
    }

    public function getMetodosPagoById($id_pagos)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM metodospago WHERE id_pagos = ?");
        $stmt->bind_param("i", $id_pagos);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_pagos" => $row["id_pagos"],
                "nombre" => $row["nombre"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getMetodosPago()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_pagos FROM metodospago WHERE estado = 'A' ORDER BY nombre");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getMetodosPagoById($row["id_pagos"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function editMetodoPago($nombre, $id_pagos)
    {
        $nombre = utf8_encode($nombre);

        $stmt = $this->conn->prepare("UPDATE metodospago SET nombre = ? WHERE id_pagos = ?");
        $stmt->bind_param("ss", $nombre, $id_pagos);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function deleteMetodoPago($id_pagos)
    {
        return $this->deleteRecord("metodospago", "id_pagos", $id_pagos);
    }

    /* METODOS DE PAGO */
    /* METODOS DE PAGO */
    /* METODOS DE PAGO */
    /* METODOS DE PAGO */

    /* ASISTENTES */
    /* ASISTENTES */
    /* ASISTENTES */
    /* ASISTENTES */

    public function createAsistente($nombre, $correo, $clave, $imagen)
    {
        require_once 'PassHash.php';
        if (!$this->isAsistenteExists($correo)) {
            $nombre = trim($this->normalizeUtf8Text($nombre));
            $correo = trim($correo);
            $imagen = trim($imagen);
            $hoy = $this->getTime();
            $password_hash = PassHash::hash($clave);
            $stmt = $this->conn->prepare("INSERT INTO asistentes(nombre, correo, clave, imagen, fecha_creacion) values(?,?,?,?,?)");
            $stmt->bind_param("sssss", $nombre, $correo, $password_hash, $imagen, $hoy);
            $result = $stmt->execute();
            $stmt->close();
            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            return RECORD_ALREADY_EXISTED;
        }
    }
    public function isAsistenteExists($correo)
    {
        $stmt = $this->conn->prepare("SELECT correo from asistentes WHERE correo = ? AND estado = 'A'");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $stmt->store_result();
        $num_rows = $stmt->num_rows;
        $stmt->close();
        return $num_rows > 0;
    }

    public function getAsistenteById($id_asistente)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM asistentes WHERE id_asistente = ?");
        $stmt->bind_param("i", $id_asistente);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_asistente" => $row["id_asistente"],
                "nombre" => $this->normalizeUtf8Text($row["nombre"]),
                "correo" => trim($row["correo"]),
                "clave" => $row["clave"],
                "imagen" => $this->basePointUploadImageAdmin . '/' . $row["imagen"],
                "latitud" => $row["latitud"],
                "longitud" => $row["longitud"],
                "dispositivo" => $row["dispositivo"],
                "estado" => $row["estado"],
                "fecha_creacion" => $row["fecha_creacion"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getAsistenteByCorreo($correo)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * from asistentes where correo = ? AND estado = 'A'");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $nombre = $this->normalizeUtf8Text($row["nombre"]);
            $response = array(
                'id_asistente' => $row['id_asistente'],
                'id_usuario' => $row['id_asistente'],
                'usuario' => $row['correo'],
                'correo' => trim($row['correo']),
                'nombre' => $nombre,
                'nombres' => $nombre,
                'apellidos' => '',
                'imagen' => $row["imagen"] != '' ? $this->basePointUploadImageAdmin . '/' . $row["imagen"] : '',
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function asistenteLogin($usuario, $clave, $dispositivo)
    {
        $stmt = $this->conn->prepare("SELECT clave FROM asistentes WHERE correo = ? AND estado = 'A'");
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $stmt->bind_result($password_hash);
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $stmt->fetch();
            $stmt->close();
            if (PassHash::check_password($password_hash, $clave)) {
                $stmt2 = $this->conn->prepare("UPDATE asistentes SET dispositivo = ? WHERE correo = ?");
                $stmt2->bind_param("ss", $dispositivo, $usuario);
                $stmt2->execute();
                return 2;
            } else {
                return 1;
            }
        } else {
            $stmt->close();
            return 0;
        }
    }

    public function getAsistente()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_asistente FROM asistentes WHERE estado = 'A' ORDER BY nombre");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getAsistenteById($row["id_asistente"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function getAsistenteByNombre($nombre)
    {
        $nombre = trim($this->normalizeUtf8Text($nombre));
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM asistentes WHERE nombre = ?");
        $stmt->bind_param("s", $nombre);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_asistente" => $row["id_asistente"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getCitaActivaVehiculo($id_vehiculo)
    {
        $response = array();
        $last_estado = $this->getLastEstado();
        $last_estado = $last_estado[0]["nombre"];
        $stmt = $this->conn->prepare("SELECT * FROM citas WHERE id_vehiculo = ? AND status != ? AND estado = 'A'");
        $stmt->bind_param("is", $id_vehiculo, $last_estado);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $asistente = $this->getAsistenteById($row["id_asistente"]);
            $conductor = $this->getConductorById($row["id_conductor"]);
            if ($asistente == 3) {
                $asistente = array(
                    "nombre" => "Por asignar",
                );
            }
            $response = array(
                "id_citas" => $row["id_citas"],
                "fecha" => date('d-m-Y', strtotime($row["fecha"])),
                "hora" => date('H:i', strtotime($row["hora"])),
                "asistente" => $asistente,
                "conductor" => $conductor,
            );
        } else return RECORD_DOES_NOT_EXIST;
        return $response;
    }

    public function updateAsistente($id_asistente, $nombre, $correo, $password, $imagen)
    {
        $nombre = trim($this->normalizeUtf8Text($nombre));
        $correo = trim($correo);
        $imagen = trim($imagen);
        $password_hash = PassHash::hash($password);
        $stmt = $this->conn->prepare("UPDATE asistentes SET nombre = ?, correo = ?, clave = ?, imagen = ? WHERE id_asistente = ?");
        $stmt->bind_param("sssss", $nombre, $correo, $password_hash, $imagen, $id_asistente);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function updateAsistenteData($id_asistente, $nombre, $correo, $password = null, $imagen = null)
    {
        $nombre = trim($this->normalizeUtf8Text($nombre));
        $correo = trim($correo);
        $updates = array("nombre = ?", "correo = ?");
        $types = "ss";
        $params = array($nombre, $correo);

        if ($password !== null && $password !== '') {
            require_once 'PassHash.php';
            $updates[] = "clave = ?";
            $types .= "s";
            $params[] = PassHash::hash($password);
        }

        if ($imagen !== null) {
            $updates[] = "imagen = ?";
            $types .= "s";
            $params[] = trim($imagen);
        }

        $types .= "i";
        $params[] = (int) $id_asistente;

        $sql = "UPDATE asistentes SET " . implode(", ", $updates) . " WHERE id_asistente = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $result = $stmt->execute();
        $stmt->close();

        return $result ? RECORD_CREATED_SUCCESSFULLY : RECORD_CREATION_FAILED;
    }

    public function updateAsistenteProfile($id_asistente, $nombre, $correo)
    {
        $nombre = trim($this->normalizeUtf8Text($nombre));
        $correo = trim($correo);
        $stmt = $this->conn->prepare("UPDATE asistentes SET nombre = ?, correo = ? WHERE id_asistente = ?");
        $stmt->bind_param("ssi", $nombre, $correo, $id_asistente);
        $result = $stmt->execute();
        $stmt->close();

        return $result ? RECORD_CREATED_SUCCESSFULLY : RECORD_CREATION_FAILED;
    }

    public function checkAsistentePassword($id_asistente, $password)
    {
        require_once 'PassHash.php';

        $stmt = $this->conn->prepare("SELECT clave FROM asistentes WHERE id_asistente = ? AND estado = 'A'");
        $stmt->bind_param("i", $id_asistente);
        $stmt->execute();
        $stmt->bind_result($password_hash);
        $stmt->store_result();

        if ($stmt->num_rows <= 0) {
            $stmt->close();
            return false;
        }

        $stmt->fetch();
        $stmt->close();

        return PassHash::check_password($password_hash, $password);
    }

    public function updateAsistentePasswordOnly($id_asistente, $password)
    {
        require_once 'PassHash.php';

        $password_hash = PassHash::hash($password);
        $stmt = $this->conn->prepare("UPDATE asistentes SET clave = ? WHERE id_asistente = ?");
        $stmt->bind_param("si", $password_hash, $id_asistente);
        $result = $stmt->execute();
        $stmt->close();

        return $result ? RECORD_CREATED_SUCCESSFULLY : RECORD_CREATION_FAILED;
    }

    public function getCitasByAsistente($id_asistente)
    {
        $response = array();
        $last_estado = $this->getLastEstado();
        $last_estado = $last_estado[0]["nombre"];
        $stmt = $this->conn->prepare('SELECT id_citas FROM citas WHERE id_asistente = ? AND estado = "A" AND status != ? ORDER BY fecha');
        $stmt->bind_param("is", $id_asistente, $last_estado);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getCitasById($row["id_citas"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function updateAsistentePosition($id_asistente, $latitud, $longitud)
    {
        $stmt = $this->conn->prepare("UPDATE asistentes SET latitud = ?, longitud = ? WHERE id_asistente = ?");
        $stmt->bind_param("sss", $latitud, $longitud, $id_asistente);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function deleteAsistente($id_asistente)
    {
        return $this->deleteRecord("asistentes", "id_asistente", $id_asistente);
    }

    /* ASISTENTES */
    /* ASISTENTES */
    /* ASISTENTES */
    /* ASISTENTES */

    /* AGENDAR CITAS */
    /* AGENDAR CITAS */
    /* AGENDAR CITAS */
    /* AGENDAR CITAS */
    public function createCita($id_cliente, $taller, $vehiculo, $fecha, $hora, $direccion, $motivo_cita, $latitud, $longitud, $id_plan, $coffe, $sugar, $motivo_preventivo)
    {
        $fecha_creacion = $this->getTime();
        $taller_data = $this->getTallerByNombre($taller);
        $id_taller = $taller_data["id_taller"];
        $citas_hoy = $this->getCitasByFecha($fecha, $hora);
        $hora = date("H:i:s", strtotime($hora));
        $fin_semana = date("l", strtotime($fecha));

        if ($fin_semana == "Saturday" || $fin_semana == "Sunday") {
            return INVALID;
        } else {
            if ($this->isHoliday($fecha)) {
                return -10;
            }
            $count_asesores = $this->countAsesores();
            if ($direccion != "") {
                $horas_necesarias = strtotime('+48 hour', strtotime($fecha_creacion));
                $horas_necesarias = date('Y-m-d H:i:s', $horas_necesarias);
                $fecha_hora_concat = $fecha . " " . $hora;
                if ($fecha_hora_concat < $horas_necesarias) {
                    // return [
                    //     "cod_err" => OUT_OF_RANGE,
                    //     "data" => [
                    //         "horas_necesarias" => $horas_necesarias,
                    //         "fecha_hora_concat" => $fecha_hora_concat
                    //     ]
                    // ];
                    return OUT_OF_RANGE;
                } else {
                    if ($id_plan == 1 || $id_plan == 2) {
                        if ($hora > "10:30") { // 
                            return ACCESS_DENIED;
                        } else {
                            if (count($citas_hoy) < $count_asesores) {
                                $id_asistente = 3;
                                $stmt = $this->conn->prepare("INSERT INTO citas(id_cliente, id_taller, id_vehiculo, id_plan, fecha, hora, direccion, motivo_cita, latitud, longitud, fecha_creacion,motivo_preventivo,id_asistente) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)");
                                $stmt->bind_param("ssssssssssss", $id_cliente, $id_taller, $vehiculo, $id_plan, $fecha, $hora, $direccion, $motivo_cita, $latitud, $longitud, $fecha_creacion, $motivo_preventivo, $id_asistente);
                                $result = $stmt->execute();
                                $id_cita = $stmt->insert_id;

                                $cita_data = $this->getCitasById($id_cita);
                                $nombre = $cita_data["id_cliente"]["nombre"];
                                $correo = $cita_data["id_cliente"]["correo"];
                                $fecha = $cita_data["fecha"];
                                $hora = $cita_data["hora"];

                                $asistente_data = $this->getAsistenteById($id_asistente);
                                $asesor = $asistente_data["nombre"];
                                $this->notifyResponsable($nombre, $correo, $fecha, $hora, $asesor);
                                if ($result) {
                                    $this->setVehiculoAgendado($vehiculo);
                                    $this->createCitaTimeLine($id_cita, $id_cliente, $vehiculo);
                                    $dataClient = $this->getDataClientForEmail($id_cliente, $vehiculo);

                                    $dataEmail = [
                                        'title' => utf8_decode('Nueva cita agendada'),
                                        'subject' => utf8_decode('Nueva cita agendada'),
                                        'set_from' => 'Cita Armorcar',
                                        'message' => utf8_decode($this->getEmailMsg($dataClient)), //la agendo
                                        'emails' => [
                                            'oswaldomero@armorcar.com',
                                            'danielchavarria@armorcar.com',
                                            'alfonso.mora@bonsai.com.ec'
                                        ]
                                    ];
                                    return $this->notificationEmail($dataEmail);
                                    // return RECORD_CREATED_SUCCESSFULLY;
                                } else {
                                    return RECORD_CREATION_FAILED;
                                }
                            } else {
                                return RECORD_DOES_NOT_APPLY;
                            }
                        }
                    }
                    if ($id_plan == 3 || $id_plan == 4) {
                        if ($hora > "10:30") {
                            return OPERATION_FULL;
                        } else {
                            if (count($citas_hoy) < $count_asesores) {
                                $stmt = $this->conn->prepare("INSERT INTO citas(id_cliente, id_taller, id_vehiculo, id_plan, fecha, hora, direccion, motivo_cita, latitud, longitud, fecha_creacion,motivo_preventivo) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)");
                                $stmt->bind_param("ssssssssssss", $id_cliente, $id_taller, $vehiculo, $id_plan, $fecha, $hora, $direccion, $motivo_cita, $latitud, $longitud, $fecha_creacion, $motivo_preventivo);
                                $result = $stmt->execute();
                                $id_cita = $stmt->insert_id;

                                if ($result) {
                                    $this->setVehiculoAgendado($vehiculo);
                                    $this->createCitaTimeLine($id_cita, $id_cliente, $vehiculo);
                                    return RECORD_CREATED_SUCCESSFULLY;
                                } else {
                                    return RECORD_CREATION_FAILED;
                                }
                            } else {
                                return RECORD_DOES_NOT_APPLY;
                            }
                        }
                    }
                }
            } else {
                if ($id_plan == 1 || $id_plan == 2) {
                    if ($hora > "10:30") {
                        return ACCESS_DENIED;
                    }
                    $horas_necesarias = strtotime('+48 hour', strtotime($fecha_creacion));
                    $horas_necesarias = date('Y-m-d H:i:s', $horas_necesarias);
                    $fecha_hora_concat = $fecha . " " . $hora;
                    if ($fecha_hora_concat < $horas_necesarias) {
                        // return [
                        //     "cod_err" => OUT_OF_RANGE,
                        //     "data" => [
                        //         "horas_necesarias" => $horas_necesarias,
                        //         "fecha_hora_concat" => $fecha_hora_concat
                        //     ]
                        // ];
                        return OUT_OF_RANGE;
                    } else {
                        if (count($citas_hoy) < $count_asesores) {
                            $stmt = $this->conn->prepare("INSERT INTO citas(id_cliente, id_taller, id_vehiculo, id_plan, fecha, hora, direccion, motivo_cita, latitud, longitud, coffe, sugar, fecha_creacion,motivo_preventivo) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                            $stmt->bind_param("ssssssssssssss", $id_cliente, $id_taller, $vehiculo, $id_plan, $fecha, $hora, $direccion, $motivo_cita, $latitud, $longitud, $coffe, $sugar, $fecha_creacion, $motivo_preventivo);
                            $result = $stmt->execute();
                            $id_cita = $stmt->insert_id;

                            if ($result) {
                                $this->setVehiculoAgendado($vehiculo);
                                $this->createCitaTimeLine($id_cita, $id_cliente, $vehiculo);
                                $dataClient = $this->getDataClientForEmail($id_cliente, $vehiculo);
                                $dataEmail = [
                                    'title' => utf8_decode('Nueva cita agendada'),
                                    'subject' => utf8_decode('Nueva cita agendada'),
                                    'set_from' => 'Cita Armorcar',
                                    'message' => utf8_decode($this->getEmailMsg($dataClient)), //la agendo
                                    'emails' => [
                                        'oswaldomero@armorcar.com',
                                        'danielchavarria@armorcar.com',
                                        'alfonso.mora@bonsai.com.ec'
                                    ]
                                ];
                                return $this->notificationEmail($dataEmail);
                                // return RECORD_CREATED_SUCCESSFULLY;
                            } else {
                                return RECORD_CREATION_FAILED;
                            }
                        } else {
                            return RECORD_DOES_NOT_APPLY;
                        }
                    }
                }


                if ($id_plan == 3 || $id_plan == 4) {
                    if ($hora != "08:15:00" && $hora != "08:45:00" && $hora != "09:15:00" && $hora != "09:45:00") {
                        return -11;
                    }

                    if (count($citas_hoy) == 0) {
                        $horas_necesarias = strtotime('+24 hour', strtotime($fecha_creacion));
                        $horas_necesarias = date('Y-m-d H:i:s', $horas_necesarias);
                        $fecha_hora_concat = $fecha . " " . $hora;

                        if ($fecha_hora_concat < $horas_necesarias && $id_plan == 3) {
                            return OUT_OF_RANGE;
                        } else {
                            if (count($citas_hoy) < $count_asesores) {
                                $stmt = $this->conn->prepare("INSERT INTO citas(id_cliente, id_taller, id_vehiculo, id_plan, fecha, hora, direccion, motivo_cita, latitud, longitud, coffe, sugar, fecha_creacion,motivo_preventivo) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                                $stmt->bind_param("ssssssssssssss", $id_cliente, $id_taller, $vehiculo, $id_plan, $fecha, $hora, $direccion, $motivo_cita, $latitud, $longitud, $coffe, $sugar, $fecha_creacion, $motivo_preventivo);
                                $result = $stmt->execute();
                                $id_cita = $stmt->insert_id;
                                if ($result) {
                                    $this->setVehiculoAgendado($vehiculo);
                                    $this->createCitaTimeLine($id_cita, $id_cliente, $vehiculo);
                                    $dataClient = $this->getDataClientForEmail($id_cliente, $vehiculo);
                                    $dataEmail = [
                                        'title' => utf8_decode('Nueva cita agendada'),
                                        'subject' => utf8_decode('Nueva cita agendada'),
                                        'set_from' => 'Cita Armorcar',
                                        'message' => utf8_decode($this->getEmailMsg($dataClient)), //la agendo
                                        'emails' => [
                                            'oswaldomero@armorcar.com',
                                            'danielchavarria@armorcar.com',
                                            'alfonso.mora@bonsai.com.ec'
                                        ]
                                    ];
                                    return $this->notificationEmail($dataEmail);
                                } else {
                                    return RECORD_CREATION_FAILED;
                                }
                            } else {
                                return RECORD_DOES_NOT_APPLY;
                            }
                        }
                    } else {
                        return RECORD_DOES_NOT_APPLY;
                    }
                }
            }
        }
    }

    private function isHoliday($date)
    {
        try {
            $query = "SELECT id_feriados FROM feriados WHERE fecha = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("s", $date);
            $stmt->execute();
            $stmt->store_result();
            $num_rows = $stmt->num_rows;
            $stmt->close();
            return $num_rows > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    private function getEmailMsg($dataClient)
    {
        # code...
        return "
            <p>Nombre: " . $dataClient["nombre"] . "</p>
            <p>Celular: " . $dataClient["celular"] . "</p>
            <p> Cédula: " . $dataClient["cedula"] . "</p>
           
            <p>Correo: " . $dataClient["correo"] . "</p>
            <p>Dirección: " . $dataClient["direccion"] . "</p>
            <hr/>
            <p>Modelo de vehículo: {$dataClient["vehiculo"]["modelo"]}</p>
            <p>Año: {$dataClient["vehiculo"]["anio"]}</p>
            <p>Placa: {$dataClient["vehiculo"]["placa"]}</p>
            <p>Motivo cita: {$dataClient["vehiculo"]["motivo_cita"]}</p>
            <p>Codigo Armorcar: {$dataClient["vehiculo"]["codigo_armorcar"]}</p>
            <p>Fecha Cita: {$dataClient["vehiculo"]["fecha_cita"]}</p>
            <p>Status Cita: {$dataClient["vehiculo"]["status"]}</p>
           
        ";
    }
    private function fetchEmailData($row)
    {
        return [
            'nombre' => utf8_decode($row['nombre']),
            'celular' => ($row["celular"] == null) ? "N/A" : $row["celular"],
            'cedula' => $row['cedula'],
            'correo' => utf8_decode($row['correo']),
            'direccion' => utf8_decode($row['direccion']),
            'vehiculo' => [
                'modelo' => utf8_decode($row['modelo']),
                'codigo_armorcar' => utf8_decode($row['codigo_armorcar']),
                'motivo_cita' => utf8_decode($row['motivo_cita']),
                'fecha_cita' => utf8_decode($row['fecha_cita']),
                'status' => utf8_decode($row['status']),
                'anio' => utf8_decode($row['anio']),
                'placa' => utf8_decode($row['placa']),
            ]
        ];
    }
    private function getDataClientForEmail($idClient, $vehiculo)
    {
        try {
            $sql = "SELECT c.nombre, c.celular, c.correo, c.direccion, c.cedula, v.modelo,c2.status , v.anio, v.placa,c2.motivo_cita,v.codigo_armorcar,c2.fecha as fecha_cita
            FROM clientes c 
            INNER JOIN vehiculos v ON v.id_cliente = c.id_cliente
            join citas c2 on c.id_cliente =c2.id_cliente 
                WHERE c.id_cliente = ? AND v.id_vehiculo = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ss", $idClient, $vehiculo);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
            if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
                $response = $this->fetchEmailData($row);
                return $response;
            }

            return ['nombre' => ''];
        } catch (Exception $th) {
            return [];
        }
    }

    private function notificationEmail($data)
    {
        try {
            $email = $this->buildEmailModuleMailer($data["set_from"]);
            $email->Subject = $data['subject'];

            foreach ($data['emails'] as $correo) {
                $email->addAddress($correo);
            }
            $email->Body = '
            <html style="background:#ffffff; font-family:Tahoma;">
            <head>
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
            </head>
            <body style="margin:0px;">
                <center>
                    <h3 style="font-size: x-large;">' . $data['title'] . '</h3>
                    <h5 style="font-size: large;">Datos del cliente:</h5>
                    ' . $data["message"] . '
                </center>
            </body>
            </html>';
            $email->send();
            return RECORD_CREATED_SUCCESSFULLY;
        } catch (Exception $e) {
            return RECORD_CREATION_FAILED;
        }
    }
    public function reagendarCitas($id_cliente, $taller, $vehiculo, $fecha, $hora, $direccion, $latitud, $longitud, $id_plan, $id_cita)
    {
        $fecha_creacion = $this->getTime();
        $taller_data = $this->getTallerByNombre($taller);
        $id_taller = $taller_data["id_taller"];
        $citas_hoy = $this->getCitasByFecha($fecha, $hora);
        $hora = date("H:i:s", strtotime($hora));
        $fin_semana = date("l", strtotime($fecha));

        if ($fin_semana == "Saturday" || $fin_semana == "Sunday") {
            return INVALID;
        } else {
            $count_asesores = $this->countAsesores();
            if ($direccion != "") {
                $horas_necesarias = strtotime('+48 hour', strtotime($fecha_creacion));
                $horas_necesarias = date('Y-m-d H:i:s', $horas_necesarias);
                $fecha_hora_concat = $fecha . " " . $hora;
                if ($fecha_hora_concat < $horas_necesarias) {
                    return OUT_OF_RANGE;
                } else {
                    if ($id_plan == 1 || $id_plan == 2) {
                        if ($hora > "10:30") { // Cambiar si se presenta problemas a 11:00 
                            return ACCESS_DENIED;
                        } else {
                            if (count($citas_hoy) < $count_asesores) {
                                $stmt = $this->conn->prepare("UPDATE citas SET id_cliente = ?, id_vehiculo = ?, id_plan = ?, fecha = ?, hora = ?, direccion = ?, latitud = ?, longitud = ?, fecha_creacion = ? WHERE id_citas = ?");
                                $stmt->bind_param("ssssssssss", $id_cliente, $vehiculo, $id_plan, $fecha, $hora, $direccion, $latitud, $longitud, $fecha_creacion, $id_cita);
                                $result = $stmt->execute();

                                if ($result) {
                                    $this->setVehiculoAgendado($vehiculo);
                                    $this->createCitaTimeLineReagendada($id_cita, $id_cliente, $vehiculo);
                                    return RECORD_CREATED_SUCCESSFULLY;
                                } else {
                                    return RECORD_CREATION_FAILED;
                                }
                            } else {
                                return RECORD_DOES_NOT_APPLY;
                            }
                        }
                    }
                    if ($id_plan == 3) {
                        if ($hora > "10:30") {
                            return NO_PUEDE;
                        } else {
                            if (count($citas_hoy) < $count_asesores) {
                                $stmt = $this->conn->prepare("UPDATE citas SET id_cliente = ?, id_vehiculo = ?, id_plan = ?, fecha = ?, hora = ?, direccion = ?, latitud = ?, longitud = ?, fecha_creacion = ? WHERE id_citas = ?");
                                $stmt->bind_param("ssssssssss", $id_cliente, $vehiculo, $id_plan, $fecha, $hora, $direccion, $latitud, $longitud, $fecha_creacion, $id_cita);
                                $result = $stmt->execute();

                                if ($result) {
                                    $this->setVehiculoAgendado($vehiculo);
                                    $this->createCitaTimeLineReagendada($id_cita, $id_cliente, $vehiculo);
                                    return RECORD_CREATED_SUCCESSFULLY;
                                } else {
                                    return RECORD_CREATION_FAILED;
                                }
                            } else {
                                return RECORD_DOES_NOT_APPLY;
                            }
                        }
                    }
                }
            } else {
                if ($id_plan == 1 || $id_plan == 2) {
                    if ($hora > "10:30") { // Si se daña volver al 11:00
                        return ACCESS_DENIED;
                    } else {
                        if (count($citas_hoy) < $count_asesores) {
                            $stmt = $this->conn->prepare("UPDATE citas SET id_cliente = ?, id_taller = ?, id_vehiculo = ?, id_plan = ?, fecha = ?, hora = ? WHERE id_citas = ?");
                            $stmt->bind_param("sssssss", $id_cliente, $id_taller, $vehiculo, $id_plan, $fecha, $hora, $id_cita);
                            $result = $stmt->execute();

                            if ($result) {
                                $this->setVehiculoAgendado($vehiculo);
                                $this->createCitaTimeLineReagendada($id_cita, $id_cliente, $vehiculo);
                                return RECORD_CREATED_SUCCESSFULLY;
                            } else {
                                return RECORD_CREATION_FAILED;
                            }
                        } else {
                            return RECORD_DOES_NOT_APPLY;
                        }
                    }
                }
                if ($id_plan == 3) {
                    if ($hora > "10:30") {
                        return NO_PUEDE;
                    } else {
                        if (count($citas_hoy) < $count_asesores) {
                            $stmt = $this->conn->prepare("UPDATE citas SET id_cliente = ?, id_taller = ?, id_vehiculo = ?, id_plan = ?, fecha = ?, hora = ? WHERE id_citas = ?");
                            $stmt->bind_param("sssssss", $id_cliente, $id_taller, $vehiculo, $id_plan, $fecha, $hora, $id_cita);
                            $result = $stmt->execute();

                            if ($result) {
                                $this->setVehiculoAgendado($vehiculo);
                                $this->createCitaTimeLineReagendada($id_cita, $id_cliente, $vehiculo);
                                return RECORD_CREATED_SUCCESSFULLY;
                            } else {
                                return RECORD_CREATION_FAILED;
                            }
                        } else {
                            return RECORD_DOES_NOT_APPLY;
                        }
                    }
                }
            }
        }
    }

    public function reagendarCitas2($id_cliente, $taller, $vehiculo, $fecha, $hora, $direccion, $motivo_cita, $latitud, $longitud, $id_plan, $id_cita, $coffe, $sugar)
    {
        $fecha_creacion = $this->getTime();
        $taller_data = $this->getTallerByNombre($taller);
        $id_taller = $taller_data["id_taller"];
        $citas_hoy = $this->getCitasByFecha($fecha, $hora);
        $hora = date("H:i:s", strtotime($hora));
        $fin_semana = date("l", strtotime($fecha));

        if ($fin_semana == "Saturday" || $fin_semana == "Sunday") {
            return INVALID;
        } else {
            $count_asesores = $this->countAsesores();

            if ($direccion != "") {
                $horas_necesarias = strtotime('+48 hour', strtotime($fecha_creacion));
                $horas_necesarias = date('Y-m-d H:i:s', $horas_necesarias);
                $fecha_hora_concat = $fecha . " " . $hora;

                if ($fecha_hora_concat < $horas_necesarias) {
                    return OUT_OF_RANGE;
                } else {
                    if ($id_plan == 1 || $id_plan == 2) {
                        if ($hora > "10:30") { // Si hay problemas, cambiar a 11:00
                            return ACCESS_DENIED;
                        } else {
                            if (count($citas_hoy) < $count_asesores) {
                                $taller_aux = null;
                                $stmt = $this->conn->prepare("UPDATE citas SET id_cliente = ?, id_vehiculo = ?, id_plan = ?, fecha = ?, hora = ?, direccion = ?, motivo_cita = ?, latitud = ?, longitud = ?, fecha_creacion = ?, id_taller = ? WHERE id_citas = ?");
                                $stmt->bind_param("ssssssssssss", $id_cliente, $vehiculo, $id_plan, $fecha, $hora, $direccion, $motivo_cita, $latitud, $longitud, $fecha_creacion, $taller_aux, $id_cita);
                                $result = $stmt->execute();

                                if ($result) {
                                    $this->setVehiculoAgendado($vehiculo);
                                    $this->createCitaTimeLineReagendada($id_cita, $id_cliente, $vehiculo);
                                    return RECORD_CREATED_SUCCESSFULLY;
                                } else {
                                    return RECORD_CREATION_FAILED;
                                }
                            } else {
                                return RECORD_DOES_NOT_APPLY;
                            }
                        }
                    }
                    if ($id_plan == 3) {
                        if ($hora > "10:30") {
                            return NO_PUEDE;
                        } else {
                            if (count($citas_hoy) < $count_asesores) {
                                $stmt = $this->conn->prepare("UPDATE citas SET id_cliente = ?, id_vehiculo = ?, id_plan = ?, fecha = ?, hora = ?, direccion = ?, motivo_cita = ?, latitud = ?, longitud = ?, fecha_creacion = ? WHERE id_citas = ?");
                                $stmt->bind_param("sssssssssss", $id_cliente, $vehiculo, $id_plan, $fecha, $hora, $direccion, $motivo_cita, $latitud, $longitud, $fecha_creacion, $id_cita);
                                $result = $stmt->execute();

                                if ($result) {
                                    $this->setVehiculoAgendado($vehiculo);
                                    $this->createCitaTimeLineReagendada($id_cita, $id_cliente, $vehiculo);
                                    return RECORD_CREATED_SUCCESSFULLY;
                                } else {
                                    return RECORD_CREATION_FAILED;
                                }
                            } else {
                                return RECORD_DOES_NOT_APPLY;
                            }
                        }
                    }
                }
            } else {
                if ($id_plan == 1 || $id_plan == 2) {
                    if ($hora > "10:30") { // Regresar si se daña a: 11:00
                        return ACCESS_DENIED;
                    }
                    $horas_necesarias = strtotime('+48 hour', strtotime($fecha_creacion));
                    $horas_necesarias = date('Y-m-d H:i:s', $horas_necesarias);
                    $fecha_hora_concat = $fecha . " " . $hora;
                    if ($fecha_hora_concat < $horas_necesarias) {
                        return OUT_OF_RANGE;
                    } else {
                        if (count($citas_hoy) < $count_asesores) {
                            $latitud_aux = null;
                            $longitud_aux = null;
                            $direccion_aux = null;
                            $stmt = $this->conn->prepare("UPDATE citas SET id_cliente = ?, id_taller = ?, id_vehiculo = ?, id_plan = ?, fecha = ?, hora = ?, motivo_cita = ?, latitud = ?, longitud = ?, direccion = ?, coffe = ?, sugar = ? WHERE id_citas = ?");
                            $stmt->bind_param("sssssssssssss", $id_cliente, $id_taller, $vehiculo, $id_plan, $fecha, $hora, $motivo_cita, $latitud_aux, $longitud_aux, $direccion_aux, $coffe, $sugar, $id_cita);
                            $result = $stmt->execute();

                            if ($result) {
                                $this->setVehiculoAgendado($vehiculo);
                                $this->createCitaTimeLineReagendada($id_cita, $id_cliente, $vehiculo);
                                return RECORD_CREATED_SUCCESSFULLY;
                            } else {
                                return RECORD_CREATION_FAILED;
                            }
                        } else {
                            return RECORD_DOES_NOT_APPLY;
                        }
                    }
                }
                if ($id_plan == 3 || $id_plan == 4) {
                    if ($hora != "08:15:00" && $hora != "08:45:00" && $hora != "09:15:00" && $hora != "09:45:00") {
                        return -11;
                    }
                    if (count($citas_hoy) == 0) {
                        $horas_necesarias = strtotime('+24 hour', strtotime($fecha_creacion));
                        $horas_necesarias = date('Y-m-d H:i:s', $horas_necesarias);
                        $fecha_hora_concat = $fecha . " " . $hora;

                        if ($fecha_hora_concat < $horas_necesarias && $id_plan == 3) {
                            return OUT_OF_RANGE;
                        } else {
                            if (count($citas_hoy) < $count_asesores) {
                                $latitud_aux = null;
                                $longitud_aux = null;
                                $direccion_aux = null;
                                $stmt = $this->conn->prepare("UPDATE citas SET id_cliente = ?, id_taller = ?, id_vehiculo = ?, id_plan = ?, fecha = ?, hora = ?, motivo_cita = ?, latitud = ?, longitud = ?, direccion = ?, coffe = ?, sugar = ? WHERE id_citas = ?");
                                $stmt->bind_param("sssssssssssss", $id_cliente, $id_taller, $vehiculo, $id_plan, $fecha, $hora, $motivo_cita, $latitud_aux, $longitud_aux, $direccion_aux, $coffe, $sugar, $id_cita);
                                $result = $stmt->execute();

                                if ($result) {
                                    $this->setVehiculoAgendado($vehiculo);
                                    $this->createCitaTimeLineReagendada($id_cita, $id_cliente, $vehiculo);
                                    $dataClient = $this->getDataClientForEmail($id_cliente, $vehiculo);
                                    $dataEmail = [
                                        'title' => utf8_decode('Cita Reagendada'),
                                        'subject' => utf8_decode('Cita Reagendada'),
                                        'set_from' => 'Cita Armorcar',
                                        'message' => utf8_decode($this->getEmailMsg($dataClient)), //la agendo
                                        'emails' => [
                                            'oswaldomero@armorcar.com',
                                            'danielchavarria@armorcar.com',
                                            'alfonso.mora@bonsai.com.ec'
                                        ]
                                    ];
                                    return $this->notificationEmail($dataEmail);
                                } else {
                                    return RECORD_CREATION_FAILED;
                                }
                            } else {
                                return RECORD_DOES_NOT_APPLY;
                            }
                        }
                    } else {
                        return RECORD_DOES_NOT_APPLY;
                    }
                }
            }
        }
    }

    private function countAsesores()
    {
        $stmt = $this->conn->prepare("SELECT COUNT(id_asistente) FROM asistentes WHERE estado = 'A'");
        $result = $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        return $count;
    }

    public function getCitasById($id_citas)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM citas WHERE id_citas = ?");
        $stmt->bind_param("s", $id_citas);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $conductor_data = $this->getConductorById($row["id_conductor"]);
            $form_data = $this->getFormByCitas($row["id_citas"]);
            if ($conductor_data == 3) {
                $conductor_data = array(
                    "id_conductor" => 0,
                    "nombre" => "Sin Asignar",
                    "correo" => "N/A",
                    "dispositivo" => "N/A",
                    "latitud" => "0.00",
                    "longitud" => "0.00",
                );
            }

            if ($form_data == 3) {
                $form_data = array(
                    "id_form" => 0,
                    "id_cita" => $row["id_citas"],
                    "cita_registrada"  => "N/A",
                    "prueba_ruta"  => "N/A",
                    "lavada_especial"  => "N/A",
                    "servicio_movilidad"  => "N/A",
                    "metodo_pago"  => $this->getMetodosPagoById(1),
                    "fecha_actual" => "N/A",
                    "numero_cono" => "N/A",
                    "fecha_actual" => "N/A",
                    "telefono_oficina" => "N/A",
                    "motor" => "N/A",
                    "kilometraje" => "N/A",
                    "fecha_venta" => "N/A",
                    "fecha_entrega" => "N/A",
                    "hora_entrega" => "N/A",
                    "precio_mantenimiento" => "N/A",
                    "observaciones" => "N/A",
                    "antena" => "N/A",
                    "encendedor" => "N/A",
                    "llanta" => "N/A",
                    "radio" => "N/A",
                    "moquetas" => "N/A",
                    "gata" => "N/A",
                    "plumas" => "N/A",
                    "espejo" => "N/A",
                    "herman" => "N/A",
                    "vidrio_electrico" => "N/A",
                    "extinguidor" => "N/A",
                    "triangulos" => "N/A",
                    "llaves_ruedas" => "N/A",
                    "seguro_aros" => "N/A",
                    "cd" => "N/A",
                    "botiquin" => "N/A",
                    "signos" => "N/A",
                    "tapacubos" => "N/A",
                    "tapagas" => "N/A",
                    "combustible" => "N/A",
                    "abc_motor" => "N/A",
                    "abc_precio" => "N/A",
                    "cambio_aceite" => "N/A",
                    "precio_cambio_aceite" => "N/A",
                    "problemas_clientes" => "N/A",
                    "imagen_vehiculo" => "N/A",
                );
            }

            $terminado = $this->checkIfWorkFinished($row["id_citas"]);
            $pagado = $this->checkIfWorkPaid($row["id_citas"]);
            $recibido = $this->checkIfRecibido($row["id_citas"]);
            $retiroAsistente = $this->checkIfRetirado($row["id_citas"]);
            $response = array(
                "id_cita" => $row["id_citas"],
                "id_cliente" => $this->getClienteById($row["id_cliente"]),
                "id_taller" => $this->getTallerById($row["id_taller"]),
                "id_vehiculo" => $this->getVehiculoById($row["id_vehiculo"]),
                "id_asistente" => $this->getAsistenteById($row["id_asistente"]),
                "id_conductor" => $conductor_data,
                "fecha" => date('d-m-Y', strtotime($row["fecha"])),
                "hora" => date('H:i', strtotime($row["hora"])),
                "direccion" => $row["direccion"],
                "latitud" => $row["latitud"],
                "longitud" => $row["longitud"],
                "status" => $row["status"],
                "terminado" => $terminado,
                "pagado" => $pagado,
                "recibido" => $recibido,
                "retiro_asistente" => $retiroAsistente,
                "formulario" => $form_data,
                "motivo" => $row["motivo_cancelacion"] != null ? $row["motivo_cancelacion"] : "null",
                "coffe" => $row["coffe"],
                "sugar" => $row["sugar"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getCitasByIdShort($id_citas)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM citas WHERE id_citas = ?");
        $stmt->bind_param("s", $id_citas);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_cita" => $row["id_citas"],
                "id_cliente" => $this->getClienteById($row["id_cliente"]),
                "asistente" => $this->getAsistenteById($row["id_asistente"]),
                "fecha" => date('d-m-Y', strtotime($row["fecha"])),
                "hora" => date('H:i', strtotime($row["hora"])),
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getCitasByIdShort2($id_citas)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM citas WHERE id_citas = ?");
        $stmt->bind_param("s", $id_citas);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_cita" => $row["id_citas"],
                "id_cliente" => $this->getClienteById($row["id_cliente"]),
                "asistente" => $this->getAsistenteById($row["id_asistente"]),
                "conductor" => $this->getConductorById($row["id_conductor"]),
                "fecha" => date('d-m-Y', strtotime($row["fecha"])),
                "hora" => date('H:i', strtotime($row["hora"])),
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getCitasByIdVehiculoData($id_citas)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_citas, id_vehiculo, id_cliente FROM citas WHERE id_citas = ?");
        $stmt->bind_param("s", $id_citas);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_cita" => $row["id_citas"],
                "cliente" => $this->getClienteById($row["id_cliente"]),
                "vehiculo" => $this->getVehiculoById($row["id_vehiculo"]),
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getCitas()
    {
        $response = array();
        $last_estado = $this->getLastEstado();
        $last_estado = $last_estado[0]["nombre"];
        $stmt = $this->conn->prepare("SELECT id_citas FROM citas WHERE estado = 'A' AND status != ? AND enTaller != 1 ORDER BY fecha");
        $stmt->bind_param("s", $last_estado);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getCitasById($row["id_citas"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function getCitasByFecha($fecha, $hora)
    {
        $response = array();
        $hora = date("H:i:s", strtotime($hora));
        $fecha_hoy = $fecha . " " . $hora;
        //echo $hora;
        //$fecha_actual = $this->getTime();
        $stmt = $this->conn->prepare("SELECT id_citas FROM citas WHERE estado = 'A' AND fecha = ? AND hora = ?");
        $stmt->bind_param("ss", $fecha, $hora);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getCitasById($row["id_citas"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function getCitasCompletadas()
    {
        $response = array();
        $last_estado = $this->getLastEstado();
        $last_estado = $last_estado[0]["nombre"];
        $stmt = $this->conn->prepare("SELECT id_citas FROM citas WHERE estado = 'A' AND status = ? ORDER BY fecha");
        $stmt->bind_param("s", $last_estado);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getCitasById($row["id_citas"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function getCitasCompletadasByCliente($id_cliente)
    {
        $response = array();
        $last_estado = $this->getLastEstado();
        $last_estado = $last_estado[0]["nombre"];
        $stmt = $this->conn->prepare("SELECT id_citas FROM citas WHERE id_cliente = ? AND status = ? AND estado = 'A'");
        $stmt->bind_param("ss", $id_cliente, $last_estado);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getCitasById($row["id_citas"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function getCitasCanceladas()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_citas FROM citas WHERE estado = 'C' ORDER BY fecha");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getCitasById($row["id_citas"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function updateCita($id_cita, $id_asistente)
    {
        $cita_data = $this->getCitasById($id_cita);
        $nombre = $cita_data["id_cliente"]["nombre"];
        $correo = $cita_data["id_cliente"]["correo"];
        $fecha = $cita_data["fecha"];
        $hora = $cita_data["hora"];
        $asistente_data = $this->getAsistenteById($id_asistente);
        $asesor = $asistente_data["nombre"];
        $stmt = $this->conn->prepare("UPDATE citas SET id_asistente = ? WHERE id_citas = ?");
        $stmt->bind_param("ss", $id_asistente, $id_cita);
        $result = $stmt->execute();
        $this->notifyResponsable($nombre, $correo, $fecha, $hora, $asesor);

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function finishMeeting($idMeeting)
    {
        try {
            $dataStatus = $this->canBeFinished($idMeeting);
            if ($dataStatus) {
                $mettingData = $this->getDataMeeting($idMeeting);
                if ($mettingData['status'] == 'success') {
                    $updateData = [
                        'id_cita' => $idMeeting,
                        'id_cliente' => $mettingData['data']['id_cliente'],
                        'id_vehiculo' => $mettingData['data']['id_vehiculo'],
                        'actividad' => utf8_encode("Se validó la proforma del vehículo, esperando retiro del vehículo"),
                        'status' => 6,
                        'pagado' => 1
                    ];
                    $result = $this->insertMeetingTimeline($updateData);
                    if ($result) {
                        $updateData['actividad'] = utf8_encode("El vehículo fue retirado por el cliente");
                        $updateData['status'] = 7;
                        $this->insertMeetingTimeline($updateData);
                        $this->markPickup($idMeeting);
                        $this->setInTaller($updateData['id_cliente'], $updateData['id_vehiculo']);
                        return ['status' => 'success', 'msg' => 'La cita fue finalizada con éxito'];
                    }
                    return ['status' => 'fail', 'msg' => 'Ha ocurrido un error al intentar finalizar la cita'];
                }
            }
            return ['status' => 'fail', 'msg' => "No es posible finalizar la cita"];
        } catch (Exception $e) {
            return ['status' => 'fail', 'msg' => 'Error al finalizar la cita'];
        }
    }

    public function canBeFinished($idMeeting)
    {
        try {
            $sql = "SELECT ct.id_time
                    FROM citas_timeline as ct
                    WHERE ct.id_cita = ? AND ct.status = 5";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $idMeeting);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();

            if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
                if ($row["id_time"] != "" && $row['id_time'] != null) {
                    return true;
                }
            }
            return false;
        } catch (Exception $e) {
            return false;
        }
    }

    public function getDataMeeting($idMeeting)
    {
        try {
            $sql = "SELECT c.id_cliente, c.id_vehiculo
                    FROM citas as c
                    WHERE c.id_citas = ? AND c.estado = 'A' ";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $idMeeting);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
                $response = ['id_cliente' => $row["id_cliente"], 'id_vehiculo' => $row['id_vehiculo']];
                return ['status' => 'success', 'data' => $response];
            }
            return ['status' => 'fail', 'msg' => 'No se encontró el registro'];
        } catch (Exception $e) {
            return ['status' => 'fail', 'msg' => 'Error al consultar el registro'];
        }
    }

    public function insertMeetingTimeline($data)
    {
        try {
            $dt = $this->ecuadorDateTime();
            $creationDate = $dt->format('Y-m-d H:i:s');

            $sql = "INSERT INTO citas_timeline(id_cita, id_cliente, id_vehiculo, actividad, status, pagado, fecha_creacion)
                    values(?,?,?,?,?,?,?)";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("sssssss", $data['id_cita'], $data['id_cliente'], $data['id_vehiculo'], $data['actividad'], $data['status'], $data['pagado'], $creationDate);
            $result = $stmt->execute();
            $stmt->close();
            if ($result) return true;
            return false;
        } catch (Exception $e) {
            return false;
        }
    }

    private function markPickup($idMeeting)
    {
        try {
            $dt = $this->ecuadorDateTime();
            $creationDate = $dt->format('Y-m-d H:i:s');

            $sql = "UPDATE citas SET status = 'ENTREGADO', enTaller = 0 WHERE id_citas = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $idMeeting);
            $result = $stmt->execute();
            $stmt->close();
            if ($result) return true;
            return false;
        } catch (Exception $th) {
            return false;
        }
    }

    private function setInTaller($idClient, $idVehicle)
    {
        try {
            $dt = $this->ecuadorDateTime();
            $creationDate = $dt->format('Y-m-d H:i:s');

            $sql = "UPDATE vehiculos SET  enTaller = 0, agendado = 0 WHERE id_cliente = ? AND id_vehiculo = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ss", $idClient, $idVehicle);
            $result = $stmt->execute();
            $stmt->close();
            if ($result) return true;
            return false;
        } catch (Exception $th) {
            return false;
        }
    }

    public function statusEnCamino($id_cita)
    {

        $cita_data = $this->getCitasById($id_cita);
        $id_vehiculo = $cita_data["id_vehiculo"]["id_vehiculo"];
        $id_cliente = $cita_data["id_cliente"]["id_cliente"];
        $string_actividad = utf8_encode("El conductor salío a retirar el vehículo");
        $fecha_actual = $this->getTime();
        $stmt = $this->conn->prepare("UPDATE citas SET status = 'EN CAMINO' WHERE id_citas = ?");
        $stmt->bind_param("s", $id_cita);
        $result = $stmt->execute();

        if ($result) {
            //STATUS 8 = EN CAMINO
            $stmt2 = $this->conn->prepare("INSERT INTO citas_timeline(id_cita, id_vehiculo, id_cliente, actividad, status, fecha_creacion) VALUES(?,?,?,?,8,?)");
            $stmt2->bind_param("sssss", $id_cita, $id_vehiculo, $id_cliente, $string_actividad, $fecha_actual);
            $stmt2->execute();
            $this->transmitir($id_vehiculo);
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function statusllegoDomicilio($id_cita)
    {

        $cita_data = $this->getCitasById($id_cita);
        $id_vehiculo = $cita_data["id_vehiculo"]["id_vehiculo"];
        $id_cliente = $cita_data["id_cliente"]["id_cliente"];
        $string_actividad = utf8_encode("El conductor llego al punto de retiro del vehículo");
        $fecha_actual = $this->getTime();
        $stmt = $this->conn->prepare("UPDATE citas SET status = 'LLEGO AL DESTINO' WHERE id_citas = ?");
        $stmt->bind_param("s", $id_cita);
        $result = $stmt->execute();

        if ($result) {
            $stmt2 = $this->conn->prepare("INSERT INTO citas_timeline(id_cita, id_vehiculo, id_cliente, actividad, status, fecha_creacion) VALUES(?,?,?,?,9,?)");
            $stmt2->bind_param("sssss", $id_cita, $id_vehiculo, $id_cliente, $string_actividad, $fecha_actual);
            $stmt2->execute();
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function statusllegoTaller($id_cita)
    {

        $stmt = $this->conn->prepare("UPDATE citas SET status = 'RECIBIDO' WHERE id_citas = ?");
        $stmt->bind_param("s", $id_cita);
        $result = $stmt->execute();

        if ($result) {
            $this->recepcionTimeLine($id_cita);
            $this->setVehiculoInTaller($id_cita);
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function reagendarCita($id_cita, $fecha, $hora)
    {
        $stmt = $this->conn->prepare("UPDATE citas SET fecha = ?, hora = ? WHERE id_citas = ?");
        $stmt->bind_param("sss", $fecha, $hora, $id_cita);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function cancelarCita($id_cita, $id_vehiculo, $motivo)
    {
        $motivo = utf8_encode($motivo);
        if ($motivo == "") {
            $motivo = "No especificado";
        }
        $stmt = $this->conn->prepare("UPDATE citas SET estado = 'C', motivo_cancelacion = ? WHERE id_citas = ?");
        $stmt->bind_param("ss", $motivo, $id_cita);
        $result = $stmt->execute();

        if ($result) {
            $stmt2 = $this->conn->prepare("UPDATE vehiculos SET agendado = 0 WHERE id_vehiculo = ?");
            $stmt2->bind_param("i", $id_vehiculo);
            $stmt2->execute();
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function finishCita($id_cita, $id_cliente, $id_vehiculo)
    {
        $last_estado = $this->getLastEstado();
        $last_estado = $last_estado[0]["nombre"];
        $fecha_actual = $this->getTime();
        $stmt = $this->conn->prepare("UPDATE citas SET status = ?, fecha_entregado = ? WHERE id_citas = ?");
        $stmt->bind_param("sss", $last_estado, $fecha_actual, $id_cita);
        $result = $stmt->execute();

        if ($result) {
            $this->finishTimeLine($id_cita, $id_cliente, $id_vehiculo);
            $this->setVehiculoOutTaller($id_vehiculo);
            $this->setVehiculoNotAgendado($id_vehiculo);
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function deleteCita($id_cita)
    {
        return $this->deleteRecord("citas", "id_citas", $id_cita);
    }

    /* AGENDAR CITAS */
    /* AGENDAR CITAS */
    /* AGENDAR CITAS */
    /* AGENDAR CITAS */

    /* TIMELINE CITAS */
    /* TIMELINE CITAS */
    /* TIMELINE CITAS */
    /* TIMELINE CITAS */
    private function createCitaTimeLine($id_cita, $id_cliente, $id_vehiculo)
    {
        $fecha_actual = $this->getTime();
        $stmt = $this->conn->prepare("INSERT INTO citas_timeline(id_cita, id_cliente, id_vehiculo, actividad, status, fecha_creacion) VALUES(?,?,?,'Se agendo la cita',1,?)");
        $stmt->bind_param("iiis", $id_cita, $id_cliente, $id_vehiculo, $fecha_actual);
        $stmt->execute();
    }

    private function createCitaTimeLineReagendada($id_cita, $id_cliente, $id_vehiculo)
    {
        $fecha_actual = $this->getTime();
        $stmt = $this->conn->prepare("INSERT INTO citas_timeline(id_cita, id_cliente, id_vehiculo, actividad, status, fecha_creacion) VALUES(?,?,?,'Se reagendo la cita',1,?)");
        $stmt->bind_param("iiis", $id_cita, $id_cliente, $id_vehiculo, $fecha_actual);
        $stmt->execute();
    }

    private function pagadoCitaTimeLine($id_cita, $id_cliente, $id_vehiculo)
    {
        $fecha_actual = $this->getTime();
        $string = utf8_encode("Se realizó la validación de la proforma, esperando retiro del vehículo");
        $stmt = $this->conn->prepare("INSERT INTO citas_timeline(id_cita, id_cliente, id_vehiculo, actividad, status, fecha_creacion) VALUES(?,?,?,?,6,?)");
        $stmt->bind_param("iiiss", $id_cita, $id_cliente, $id_vehiculo, $string, $fecha_actual);
        $stmt->execute();
        $stmt2 = $this->conn->prepare("UPDATE citas_timeline SET pagado = 1 WHERE id_cita = ?");
        $stmt2->bind_param("i", $id_cita);
        $stmt2->execute();
    }

    public function getCitaTimeLine($id_vehiculo)
    {
        $response = array();
        $last_estado = $this->getLastEstado();
        $last_estado = $last_estado[0]["id_estado"];
        $last_cita = $this->getLastActiveCita($id_vehiculo);
        $id_cita = $last_cita["id_cita"];
        $stmt = $this->conn->prepare("SELECT id_time, id_cita, actividad, status, valor_mantenimiento, pagado, archivo, fecha_creacion, TIME(fecha_creacion) as hora FROM citas_timeline WHERE id_vehiculo = ? AND status != ? AND id_cita = ? AND estado = 'A'");
        $stmt->bind_param("isi", $id_vehiculo, $last_estado, $id_cita);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $object_status = $this->getEstadoById($row["status"]);

            if ($object_status == 3) {
                if ($row["status"] == 8) {
                    $object_status = array(
                        "id_estado" => 8,
                        "nombre" => "EN CAMINO",
                    );
                } elseif ($row["status"] == 9) {
                    $object_status = array(
                        "id_estado" => 9,
                        "nombre" => "LLEGO AL DESTINO",
                    );
                } elseif ($row["status"] == 10) {
                    $string_recepcion = utf8_encode("RECEPCIÓN REGISTRADA");
                    $string_recepcion = $string_recepcion;
                    $object_status = array(
                        "id_estado" => 10,
                        "nombre" => $string_recepcion,
                    );
                }
            }


            $response[] = array(
                "id_time" => $row["id_time"],
                "cita" => $this->getCitasById($row["id_cita"]),
                //"cliente" => $this->getClienteById($row["id_cliente"]),
                //"vehiculo" => $this->getVehiculoById($row["id_vehiculo"]),
                "actividad" => $row["actividad"],
                "status" => $object_status,
                "precio" => $row["valor_mantenimiento"],
                "pagado" => $row["pagado"],
                "archivo" => $row["archivo"],
                "fecha" => date('d-m-Y', strtotime($row["fecha_creacion"])),
                "hora" => date('H:i', strtotime($row["hora"])),
            );
        }

        return $response;
    }

    public function getCitaTimeLineCita($id_cita)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_time, id_cita, actividad, status, valor_mantenimiento, pagado, archivo, fecha_creacion, TIME(fecha_creacion) as hora FROM citas_timeline WHERE id_cita = ? AND estado = 'A'");
        $stmt->bind_param("i", $id_cita);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $object_status = $this->getEstadoById($row["status"]);
            if ($object_status == 3) {
                if ($row["status"] == 8) {
                    $object_status = array(
                        "id_estado" => 8,
                        "nombre" => "EN CAMINO",
                    );
                } elseif ($row["status"] == 9) {
                    $object_status = array(
                        "id_estado" => 9,
                        "nombre" => "LLEGO AL DESTINO",
                    );
                } elseif ($row["status"] == 10) {
                    $string_recepcion = utf8_encode("RECEPCIÓN REGISTRADA");
                    $string_recepcion = $string_recepcion;
                    $object_status = array(
                        "id_estado" => 10,
                        "nombre" => $string_recepcion,
                    );
                }
            }
            $response[] = array(
                "id_time" => $row["id_time"],
                "cita" => $this->getCitasById($row["id_cita"]),
                //"cliente" => $this->getClienteById($row["id_cliente"]),
                //"vehiculo" => $this->getVehiculoById($row["id_vehiculo"]),
                "actividad" => $row["actividad"],
                "status" => $object_status,
                "precio" => $row["valor_mantenimiento"],
                "pagado" => $row["pagado"],
                "archivo" => $row["archivo"],
                "fecha" => date('d-m-Y', strtotime($row["fecha_creacion"])),
                "hora" => date('H:i', strtotime($row["hora"])),
            );
        }
        return $response;
    }

    private function getLastActiveCita($id_vehiculo)
    {
        $response = array();
        $last_estado = $this->getLastEstado();
        $last_estado = $last_estado[0]["nombre"];
        $stmt = $this->conn->prepare("SELECT * FROM citas WHERE id_vehiculo = ? AND status != ? AND estado = 'A'");
        $stmt->bind_param("is", $id_vehiculo, $last_estado);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_cita" => $row["id_citas"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getTimeLineById($id_time)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM citas_timeline WHERE id_time = ?");
        $stmt->bind_param("s", $id_time);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_time" => $row["id_time"],
                "archivo" => $row["archivo"],
                "valor_mantenimiento" => $row["valor_mantenimiento"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    private function recepcionTimeLine($id_cita)
    {
        $data_cita = $this->getCitasById($id_cita);
        $id_vehiculo = $data_cita["id_vehiculo"]["id_vehiculo"];
        $id_cliente = $data_cita["id_cliente"]["id_cliente"];
        $string_trabajo = utf8_encode("El vehículo fue recibido en el taller");
        $fecha_actual = $this->getTime();

        $stmt = $this->conn->prepare("INSERT INTO citas_timeline(id_cita, id_cliente, id_vehiculo, actividad, status, fecha_creacion) VALUES(?,?,?,?,3,?)");
        $stmt->bind_param("sssss", $id_cita, $id_cliente, $id_vehiculo, $string_trabajo, $fecha_actual);
        $stmt->execute();
    }

    private function checkIfWorkFinished($id_cita)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_cita FROM citas_timeline WHERE id_cita = ? AND status = 5 AND estado = 'A'");
        $stmt->bind_param("i", $id_cita);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_cita" => $row["id_cita"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    private function checkIfWorkPaid($id_cita)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_cita FROM citas_timeline WHERE id_cita = ? AND status = 6 AND estado = 'A'");
        $stmt->bind_param("i", $id_cita);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_cita" => $row["id_cita"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    private function checkIfRecibido($id_cita)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_cita FROM citas_timeline WHERE id_cita = ? AND status = 3 AND estado = 'A'");
        $stmt->bind_param("i", $id_cita);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_cita" => $row["id_cita"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    private function checkIfRetirado($id_cita)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_cita FROM citas_timeline WHERE id_cita = ? AND status = 2 AND estado = 'A'");
        $stmt->bind_param("i", $id_cita);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_cita" => $row["id_cita"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function recibirVehiculo($id_cita)
    {
        $cita_data = $this->getCitasById($id_cita);
        $id_vehiculo = $cita_data["id_vehiculo"]["id_vehiculo"];
        $id_cliente = $cita_data["id_cliente"]["id_cliente"];
        $nombre_asistente = $cita_data["id_asistente"]["nombre"];
        $fecha_actual = $this->getTime();
        $string_actividad = utf8_encode("El asistente $nombre_asistente salió a retirar el vehículo");
        $stmt = $this->conn->prepare("INSERT INTO citas_timeline(id_cita, id_cliente, id_vehiculo, actividad, status, fecha_creacion) VALUES(?,?,?,?,2,?)");
        $stmt->bind_param("iiiss", $id_cita, $id_cliente, $id_vehiculo, $string_actividad, $fecha_actual);
        $result = $stmt->execute();

        if ($result) {
            $this->transmitir($id_vehiculo);
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function transmitir($id_vehiculo)
    {
        $fecha_actual = $this->getTime();
        $stmt = $this->conn->prepare("UPDATE vehiculos SET transmitiendo = 1 WHERE id_vehiculo = ?");
        $stmt->bind_param("i", $id_vehiculo);
        $stmt->execute();
    }

    public function finishTimeLine($id_cita, $id_cliente, $id_vehiculo)
    {
        $fecha_actual = $this->getTime();
        $string_actividad = utf8_encode("El vehículo fue retirado por el cliente");
        $stmt = $this->conn->prepare("INSERT INTO citas_timeline(id_cita, id_cliente, id_vehiculo, actividad, status, fecha_creacion) VALUES(?,?,?,?,7,?)");
        $stmt->bind_param("iiiss", $id_cita, $id_cliente, $id_vehiculo, $string_actividad, $fecha_actual);
        $stmt->execute();
    }
    /* TIMELINE CITAS */
    /* TIMELINE CITAS */
    /* TIMELINE CITAS */
    /* TIMELINE CITAS */

    /* FORMULARIO INGRESO VEHÍCULO */
    /* FORMULARIO INGRESO VEHÍCULO */
    /* FORMULARIO INGRESO VEHÍCULO */
    /* FORMULARIO INGRESO VEHÍCULO */

    public function createFormIngresoVehiculo(
        $id_cliente,
        $id_cita,
        $citas_registradas,
        $prueba_ruta,
        $lavada_especial,
        $servicio_movilidad,
        $id_metodo_pago,
        $fecha_actual,
        $numero_cono,
        $cliente,
        $direccion,
        $telefono_oficina,
        $telefono_casa,
        $telefono_celular,
        $correo,
        $modelo_auto,
        $chasis,
        $motor,
        $kilometraje,
        $color,
        $numero_placa,
        $fecha_venta,
        $asistente,
        $fecha_entrega,
        $hora_entrega,
        $precio_mantenimiento,
        $observaciones,
        $antena,
        $encendedor,
        $llanta,
        $radio,
        $moquetas,
        $gata,
        $plumas,
        $espejo,
        $herman,
        $vidrio_electrico,
        $extinguidor,
        $triangulos,
        $llaves_ruedas,
        $seguro_aros,
        $cd,
        $botiquin,
        $signos,
        $tapacubos,
        $tapagas,
        $combustible,
        $abc_motor,
        $abc_precio,
        $cambio_aceite,
        $precio_cambio_aceite,
        $problemas_clientes,
        $imagen_vehiculo,
        $firma
    ) {

        $cliente = utf8_encode($cliente);
        $direccion = utf8_encode($direccion);
        $correo = utf8_encode($correo);
        $modelo_auto = utf8_encode($modelo_auto);
        $motor = utf8_encode($motor);
        $color = utf8_encode($color);
        $observaciones = utf8_encode($observaciones);
        $problemas_clientes = utf8_encode($problemas_clientes);
        $pago_data = $this->getMetodoPagoByNombre($id_metodo_pago);
        $id_pagos = $pago_data["id_pagos"];
        $asistente_data = $this->getAsistenteByNombre($asistente);
        $id_asistente = $asistente_data["id_asistente"];
        //$imagen_vehiculo = utf8_encode($imagen_vehiculo);
        $fecha = $this->getTime();


        $stmt = $this->conn->prepare("INSERT INTO form_ing_vehiculos(id_cliente, id_citas, cita_registrada, prueba_ruta, lavada_especial, servicio_movilidad, id_metodo_pago, 
            fecha_actual, numero_cono, cliente, direccion, telefono_oficina, telefono_casa, telefono_celular, correo, modelo_auto, chasis, motor, 
            kilometraje, color, numero_placa, fecha_venta, id_asistente, fecha_entrega, hora_entrega, precio_mantenimiento, observaciones, antena, 
            encendedor, llanta, radio, moquetas, gata, plumas, espejo, herman, vidrio_electrico, extinguidor, triangulos, llaves_ruedas, seguro_aros, 
            cd, botiquin, signos, tapacubos, tapagas, combustible, abc_motor, abc_precio, cambio_aceite, precio_cambio_aceite, problemas_clientes, fecha_creacion, imagen_vehiculo,imagen_firma) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

        $stmt->bind_param(
            "iisssssssssssssssssssssssssssssssssssssssssssssssssssss",
            $id_cliente,
            $id_cita,
            $citas_registradas,
            $prueba_ruta,
            $lavada_especial,
            $servicio_movilidad,
            $id_pagos,
            $fecha_actual,
            $numero_cono,
            $cliente,
            $direccion,
            $telefono_oficina,
            $telefono_casa,
            $telefono_celular,
            $correo,
            $modelo_auto,
            $chasis,
            $motor,
            $kilometraje,
            $color,
            $numero_placa,
            $fecha_venta,
            $id_asistente,
            $fecha_entrega,
            $hora_entrega,
            $precio_mantenimiento,
            $observaciones,
            $antena,
            $encendedor,
            $llanta,
            $radio,
            $moquetas,
            $gata,
            $plumas,
            $espejo,
            $herman,
            $vidrio_electrico,
            $extinguidor,
            $triangulos,
            $llaves_ruedas,
            $seguro_aros,
            $cd,
            $botiquin,
            $signos,
            $tapacubos,
            $tapagas,
            $combustible,
            $abc_motor,
            $abc_precio,
            $cambio_aceite,
            $precio_cambio_aceite,
            $problemas_clientes,
            $fecha,
            $imagen_vehiculo,
            $firma
        );
        $result = $stmt->execute();

        if ($result) {
            $this->recepcionTimeLine($id_cita);
            $this->setVehiculoInTaller($id_cita);
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function createFormIngresoVehiculoV2($id_cliente, $id_cita, $citas_registradas, $prueba_ruta, $servicio_movilidad, $id_metodo_pago, $fecha_actual, $cliente, $direccion, $telefono_oficina, $telefono_casa, $telefono_celular, $correo, $modelo_auto, $chasis, $motor, $kilometraje, $color, $numero_placa, $fecha_venta, $asistente, $fecha_entrega, $hora_entrega, $precio_mantenimiento, $observaciones, $antena, $parachoque_delantero, $capo, $guardafango_delanteroderecho, $retrovisor_derecho, $puerta_delanteraderecha, $puerta_traseraderecha, $guardafango_traseroderecho, $parachoque_trasero, $tapa_portamaletas, $guardafango_traseroizquierdo, $guardafango_delanteroizquierdo, $retrovisor_izquierdo, $retrovisor_interior, $puerta_delanteraizquierda, $puerta_traseraizquierda, $techo, $aros, $operacion_controlllaves, $parasoles, $cortinas_puertas, $cortina_posterior, $techo_interior, $panel, $luces_panel, $palanca_cambios, $volante, $bocina, $limpia_parabrisas, $luces_freno, $direccionales, $faros_delanteros, $faros_traseros, $acondicionador_aire, $bateria, $alarma, $antena_celular, $cinturones_seguridad, $luces_estribo, $luces_puerta, $telefono_celularconexion, $herramientas, $sunroof, $parasol_derecho, $parasol_izquierdo, $freno_mano, $luces_interiores, $perno_seguridad, $parlantes, $mascarilla, $asiento_conductor, $asiento_copiloto, $asiento_traseroderecho, $asiento_traseroizquierdo, $sensorparqueo_trasero, $sensorparqueo_delantero, $pernos_llantas, $vidrios, $botiquin_generico, $botiquin_original, $manual_vehiculo, $parrilla_techo, $emblema_delantero, $emblema_trasero, $tapiceria_adelante, $tapiceria_atras, $alfombras, $combustible, $problemas_clientes, $imagen_vehiculo, $firma)
    {

        $cliente = utf8_encode($cliente);
        $direccion = utf8_encode($direccion);
        $correo = utf8_encode($correo);
        $modelo_auto = utf8_encode($modelo_auto);
        $motor = utf8_encode($motor);
        $color = utf8_encode($color);
        $observaciones = utf8_encode($observaciones);
        $problemas_clientes = utf8_encode($problemas_clientes);
        $pago_data = $this->getMetodoPagoByNombre($id_metodo_pago);
        $id_pagos = $pago_data["id_pagos"];
        $asistente_data = $this->getAsistenteByNombre($asistente);
        $id_asistente = $asistente_data["id_asistente"];
        //$imagen_vehiculo = utf8_encode($imagen_vehiculo);
        $fecha = $this->getTime();


        $stmt = $this->conn->prepare("INSERT INTO form_ing_vehiculos(id_cliente,id_citas,cita_registrada,prueba_ruta,servicio_movilidad,id_metodo_pago,fecha_actual,cliente,direccion,telefono_oficina,telefono_casa,telefono_celular,correo,modelo_auto,chasis,motor,kilometraje,color,numero_placa,fecha_venta,id_asistente,fecha_entrega,hora_entrega,precio_mantenimiento,observaciones,antena,parachoque_delantero,capo,guardafango_delanteroderecho,retrovisor_derecho,puerta_delanteraderecha,puerta_traseraderecha,guardafango_traseroderecho,parachoque_trasero,tapa_portamaletas,guardafango_traseroizquierdo,guardafango_delanteroizquierdo,retrovisor_izquierdo,retrovisor_interior,puerta_delanteraizquierda,puerta_traseraizquierda,techo,aros,operacion_controlllaves,parasoles,cortinas_puertas,cortina_posterior,techo_interior,panel,luces_panel,palanca_cambios,volante,bocina,limpia_parabrisas,luces_freno,direccionales,faros_delanteros,faros_traseros,acondicionador_aire,bateria,alarma,antena_celular,cinturones_seguridad,luces_estribo,luces_puerta,telefono_celularconexion,herramientas,sunroof,parasol_derecho,parasol_izquierdo,freno_mano,luces_interiores,perno_seguridad,parlantes,mascarilla,asiento_conductor,asiento_copiloto,asiento_traseroderecho,asiento_traseroizquierdo,sensorparqueo_trasero,sensorparqueo_delantero,pernos_llantas,vidrios,botiquin_generico,botiquin_original,manual_vehiculo,parrilla_techo,emblema_delantero,emblema_trasero,tapiceria_adelante,tapiceria_atras,alfombras,combustible,problemas_clientes,imagen_vehiculo,imagen_firma,fecha_creacion) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

        $stmt->bind_param("iisssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssss", $id_cliente, $id_cita, $citas_registradas, $prueba_ruta, $servicio_movilidad, $id_pagos, $fecha_actual, $cliente, $direccion, $telefono_oficina, $telefono_casa, $telefono_celular, $correo, $modelo_auto, $chasis, $motor, $kilometraje, $color, $numero_placa, $fecha_venta, $id_asistente, $fecha_entrega, $hora_entrega, $precio_mantenimiento, $observaciones, $antena, $parachoque_delantero, $capo, $guardafango_delanteroderecho, $retrovisor_derecho, $puerta_delanteraderecha, $puerta_traseraderecha, $guardafango_traseroderecho, $parachoque_trasero, $tapa_portamaletas, $guardafango_traseroizquierdo, $guardafango_delanteroizquierdo, $retrovisor_izquierdo, $retrovisor_interior, $puerta_delanteraizquierda, $puerta_traseraizquierda, $techo, $aros, $operacion_controlllaves, $parasoles, $cortinas_puertas, $cortina_posterior, $techo_interior, $panel, $luces_panel, $palanca_cambios, $volante, $bocina, $limpia_parabrisas, $luces_freno, $direccionales, $faros_delanteros, $faros_traseros, $acondicionador_aire, $bateria, $alarma, $antena_celular, $cinturones_seguridad, $luces_estribo, $luces_puerta, $telefono_celularconexion, $herramientas, $sunroof, $parasol_derecho, $parasol_izquierdo, $freno_mano, $luces_interiores, $perno_seguridad, $parlantes, $mascarilla, $asiento_conductor, $asiento_copiloto, $asiento_traseroderecho, $asiento_traseroizquierdo, $sensorparqueo_trasero, $sensorparqueo_delantero, $pernos_llantas, $vidrios, $botiquin_generico, $botiquin_original, $manual_vehiculo, $parrilla_techo, $emblema_delantero, $emblema_trasero, $tapiceria_adelante, $tapiceria_atras, $alfombras, $combustible, $problemas_clientes, $imagen_vehiculo, $firma, $fecha);
        $result = $stmt->execute();

        if ($result) {
            $this->recepcionTimeLine($id_cita);
            $this->setVehiculoInTaller($id_cita);
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function createFormIngresoVehiculo2(
        $id_cliente,
        $id_cita,
        $citas_registradas,
        $prueba_ruta,
        $lavada_especial,
        $servicio_movilidad,
        $id_metodo_pago,
        $fecha_actual,
        $numero_cono,
        $cliente,
        $direccion,
        $telefono_oficina,
        $telefono_casa,
        $telefono_celular,
        $correo,
        $modelo_auto,
        $chasis,
        $motor,
        $kilometraje,
        $color,
        $numero_placa,
        $fecha_venta,
        $asistente,
        $fecha_entrega,
        $hora_entrega,
        $precio_mantenimiento,
        $observaciones,
        $antena,
        $encendedor,
        $llanta,
        $radio,
        $moquetas,
        $gata,
        $plumas,
        $espejo,
        $herman,
        $vidrio_electrico,
        $extinguidor,
        $triangulos,
        $llaves_ruedas,
        $seguro_aros,
        $cd,
        $botiquin,
        $signos,
        $tapacubos,
        $tapagas,
        $combustible,
        $abc_motor,
        $abc_precio,
        $cambio_aceite,
        $precio_cambio_aceite,
        $problemas_clientes,
        $imagen_vehiculo
    ) {

        $cliente = utf8_encode($cliente);
        $direccion = utf8_encode($direccion);
        $correo = utf8_encode($correo);
        $modelo_auto = utf8_encode($modelo_auto);
        $motor = utf8_encode($motor);
        $color = utf8_encode($color);
        $observaciones = utf8_encode($observaciones);
        $problemas_clientes = utf8_encode($problemas_clientes);
        $pago_data = $this->getMetodoPagoByNombre($id_metodo_pago);
        $id_pagos = $pago_data["id_pagos"];
        $asistente_data = $this->getAsistenteByNombre($asistente);
        $id_asistente = $asistente_data["id_asistente"];
        $fecha = $this->getTime();
        $cita_data = $this->getCitasById($id_cita);
        $id_vehiculo = $cita_data["id_vehiculo"]["id_vehiculo"];
        $string_actividad = utf8_encode("Se lleno la orden de recepción");
        $motor = utf8_encode($motor);
        //$imagen_vehiculo = utf8_encode($imagen_vehiculo);

        $stmt = $this->conn->prepare("INSERT INTO form_ing_vehiculos(id_cliente, id_citas, cita_registrada, prueba_ruta, lavada_especial, servicio_movilidad, id_metodo_pago, 
            fecha_actual, numero_cono, cliente, direccion, telefono_oficina, telefono_casa, telefono_celular, correo, modelo_auto, chasis, motor, 
            kilometraje, color, numero_placa, fecha_venta, id_asistente, fecha_entrega, hora_entrega, precio_mantenimiento, observaciones, antena, 
            encendedor, llanta, radio, moquetas, gata, plumas, espejo, herman, vidrio_electrico, extinguidor, triangulos, llaves_ruedas, seguro_aros, 
            cd, botiquin, signos, tapacubos, tapagas, combustible, abc_motor, abc_precio, cambio_aceite, precio_cambio_aceite, problemas_clientes, fecha_creacion, imagen_vehiculo) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

        $stmt->bind_param(
            "iissssssssssssssssssssssssssssssssssssssssssssssssssss",
            $id_cliente,
            $id_cita,
            $citas_registradas,
            $prueba_ruta,
            $lavada_especial,
            $servicio_movilidad,
            $id_pagos,
            $fecha_actual,
            $numero_cono,
            $cliente,
            $direccion,
            $telefono_oficina,
            $telefono_casa,
            $telefono_celular,
            $correo,
            $modelo_auto,
            $chasis,
            $motor,
            $kilometraje,
            $color,
            $numero_placa,
            $fecha_venta,
            $id_asistente,
            $fecha_entrega,
            $hora_entrega,
            $precio_mantenimiento,
            $observaciones,
            $antena,
            $encendedor,
            $llanta,
            $radio,
            $moquetas,
            $gata,
            $plumas,
            $espejo,
            $herman,
            $vidrio_electrico,
            $extinguidor,
            $triangulos,
            $llaves_ruedas,
            $seguro_aros,
            $cd,
            $botiquin,
            $signos,
            $tapacubos,
            $tapagas,
            $combustible,
            $abc_motor,
            $abc_precio,
            $cambio_aceite,
            $precio_cambio_aceite,
            $problemas_clientes,
            $fecha,
            $imagen_vehiculo
        );
        $result = $stmt->execute();

        $stmt2 = $this->conn->prepare("UPDATE citas SET status = 'RECEPCION REGISTRADA' WHERE id_citas = ?");
        $stmt2->bind_param("s", $id_cita);
        $stmt2->execute();

        if ($result) {
            //STATUS 10 = SE LLENO EL FORMULARIO DE RECEPCION
            $stmt3 = $this->conn->prepare("INSERT INTO citas_timeline(id_cita, id_vehiculo, id_cliente, actividad, status, fecha_creacion) VALUES(?,?,?,?,10,?)");
            $stmt3->bind_param("sssss", $id_cita, $id_vehiculo, $id_cliente, $string_actividad, $fecha);
            $stmt3->execute();
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function getFormVehiculosById($id_form)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM form_ing_vehiculos WHERE id_form = ?");
        $stmt->bind_param("s", $id_form);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_form" => $row["id_form"],
                "id_cliente" => $this->getClienteById($row["id_cliente"]),
                //"id_cita" => $this->getCitasById($row["id_citas"]),
                "id_cita" => $row["id_citas"],
                "asistente" => $this->getAsistenteById($row["id_asistente"]),
                "cita_registrada"  => $row["cita_registrada"],
                "prueba_ruta"  => $row["prueba_ruta"],
                "lavada_especial"  => $row["lavada_especial"],
                "servicio_movilidad"  => $row["servicio_movilidad"],
                "metodo_pago"  => $this->getMetodosPagoById($row["id_metodo_pago"]),
                "fecha_actual" => $row["fecha_actual"],
                "numero_cono" => $row["numero_cono"],
                "fecha_actual" => $row["fecha_actual"],
                "telefono_oficina" => $row["telefono_oficina"],
                "motor" => $row["motor"],
                "kilometraje" => $row["kilometraje"],
                "fecha_venta" => $row["fecha_venta"],
                "fecha_entrega" => $row["fecha_entrega"],
                "hora_entrega" => $row["hora_entrega"],
                "precio_mantenimiento" => $row["precio_mantenimiento"],
                "observaciones" => $row["observaciones"],
                "antena" => $row["antena"],
                "encendedor" => $row["encendedor"],
                "llanta" => $row["llanta"],
                "radio" => $row["radio"],
                "moquetas" => $row["moquetas"],
                "gata" => $row["gata"],
                "plumas" => $row["plumas"],
                "espejo" => $row["espejo"],
                "herman" => $row["herman"],
                "vidrio_electrico" => $row["vidrio_electrico"],
                "extinguidor" => $row["extinguidor"],
                "triangulos" => $row["triangulos"],
                "llaves_ruedas" => $row["llaves_ruedas"],
                "seguro_aros" => $row["seguro_aros"],
                "cd" => $row["cd"],
                "botiquin" => $row["botiquin"],
                "signos" => $row["signos"],
                "tapacubos" => $row["tapacubos"],
                "tapagas" => $row["tapagas"],
                "combustible" => $row["combustible"],
                "abc_motor" => $row["abc_motor"],
                "abc_precio" => $row["abc_precio"],
                "cambio_aceite" => $row["cambio_aceite"],
                "precio_cambio_aceite" => $row["precio_cambio_aceite"],
                "problemas_clientes" => $row["problemas_clientes"],
                "imagen_vehiculo" => $row["imagen_vehiculo"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getFormVehiculosByIdShorter($id_form)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM form_ing_vehiculos WHERE id_form = ?");
        $stmt->bind_param("s", $id_form);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $imagen = "null";
            if ($row["imagen_vehiculo"] != null) {
                $imagen = $this->basePointUploadImageApp . "/" . "diagnostico_vehiculos/" . $row["imagen_vehiculo"];
            }
            $imagenfirma = "null";
            if ($row["imagen_firma"] != null) {
                $imagenfirma = $this->basePointUploadImageApp . "/" . "firmas_recepcion/" . $row["imagen_firma"];
            }
            $response = array(
                "id_form" => $row["id_form"],
                "vehiculo" => $this->getVehiculoByCita($row["id_citas"]),
                "asistente" => $this->getAsistenteByCita($row["id_citas"]),
                "cliente" => $this->getClienteById($row["id_cliente"]),
                "cita_registrada"  => $row["cita_registrada"],
                "prueba_ruta"  => $row["prueba_ruta"],
                "lavada_especial"  => $row["lavada_especial"],
                "servicio_movilidad"  => $row["servicio_movilidad"],
                "metodo_pago"  => $this->getMetodosPagoById($row["id_metodo_pago"]),
                "fecha_actual" => $row["fecha_actual"],
                "numero_cono" => $row["numero_cono"],
                "fecha_actual" => $row["fecha_actual"],
                "telefono_oficina" => $row["telefono_oficina"],
                "telefono_casa" => $row["telefono_casa"],
                "motor" => $row["motor"],
                "kilometraje" => $row["kilometraje"],
                "fecha_venta" => $row["fecha_venta"],
                "fecha_entrega" => $row["fecha_entrega"],
                "hora_entrega" => $row["hora_entrega"],
                "precio_mantenimiento" => $row["precio_mantenimiento"],
                "observaciones" => $row["observaciones"],
                "antena" => $row["antena"],
                "encendedor" => $row["encendedor"],
                "llanta" => $row["llanta"],
                "radio" => $row["radio"],
                "moquetas" => $row["moquetas"],
                "gata" => $row["gata"],
                "plumas" => $row["plumas"],
                "espejo" => $row["espejo"],
                "herman" => $row["herman"],
                "vidrio_electrico" => $row["vidrio_electrico"],
                "extinguidor" => $row["extinguidor"],
                "triangulos" => $row["triangulos"],
                "llaves_ruedas" => $row["llaves_ruedas"],
                "seguro_aros" => $row["seguro_aros"],
                "cd" => $row["cd"],
                "botiquin" => $row["botiquin"],
                "signos" => $row["signos"],
                "tapacubos" => $row["tapacubos"],
                "tapagas" => $row["tapagas"],
                "combustible" => $row["combustible"],
                "abc_motor" => $row["abc_motor"],
                "abc_precio" => $row["abc_precio"],
                "cambio_aceite" => $row["cambio_aceite"],
                "precio_cambio_aceite" => $row["precio_cambio_aceite"],
                "problemas_clientes" => $row["problemas_clientes"],
                "imagen_vehiculo" => $imagen,
                "imagen_firma" => $imagenfirma,
                "revisado" => $row["revisado"],
                "parachoque_delantero" => $row["parachoque_delantero"],
                "capo" => $row["capo"],
                "guardafango_traseroderecho" => $row["guardafango_traseroderecho"],
                "guardafango_delanteroderecho" => $row["guardafango_delanteroderecho"],
                "retrovisor_derecho" => $row["retrovisor_derecho"],
                "puerta_delanteraderecha" => $row["puerta_delanteraderecha"],
                "puerta_traseraderecha" => $row["puerta_traseraderecha"],
                "parachoque_delantero" => $row["parachoque_delantero"],
                "parachoque_trasero" => $row["parachoque_trasero"],
                "tapa_portamaletas" => $row["tapa_portamaletas"],
                "guardafango_traseroizquierdo" => $row["guardafango_traseroizquierdo"],
                "puerta_traseraizquierda" => $row["puerta_traseraizquierda"],
                "puerta_delanteraizquierda" => $row["puerta_delanteraizquierda"],
                "retrovisor_izquierdo" => $row["retrovisor_izquierdo"],
                "techo" => $row["techo"],
                "operacion_controlllaves" => $row["operacion_controlllaves"],
                "parasoles" => $row["parasoles"],
                "cortinas_puertas" => $row["cortinas_puertas"],
                "techo_interior" => $row["techo_interior"],
                "panel" => $row["panel"],
                "luces_panel" => $row["luces_panel"],
                "palanca_cambios" => $row["palanca_cambios"],
                "retrovisor_interior" => $row["retrovisor_interior"],
                "volante" => $row["volante"],
                "bocina" => $row["bocina"],
                "limpia_parabrisas" => $row["limpia_parabrisas"],
                "luces_freno" => $row["luces_freno"],
                "direccionales" => $row["direccionales"],
                "faros_delanteros" => $row["faros_delanteros"],
                "faros_traseros" => $row["faros_traseros"],
                "acondicionador_aire" => $row["acondicionador_aire"],
                "bateria" => $row["bateria"],
                "alarma" => $row["alarma"],
                "antena_celular" => $row["antena_celular"],
                "cortina_posterior" => $row["cortina_posterior"],
                "cinturones_seguridad" => $row["cinturones_seguridad"],
                "luces_puerta" => $row["luces_puerta"],
                "luces_estribo" => $row["luces_estribo"],
                "telefono_celularconexion" => $row["telefono_celularconexion"],
                "herramientas" => $row["herramientas"],
                "sunroof" => $row["sunroof"],
                "parasol_derecho" => $row["parasol_derecho"],
                "parasol_izquierdo" => $row["parasol_izquierdo"],
                "freno_mano" => $row["freno_mano"],
                "luces_interiores" => $row["luces_interiores"],
                "perno_seguridad" => $row["perno_seguridad"],
                "parlantes" => $row["parlantes"],
                "mascarilla" => $row["mascarilla"],
                "asiento_conductor" => $row["asiento_conductor"],
                "asiento_copiloto" => $row["asiento_copiloto"],
                "asiento_traseroderecho" => $row["asiento_traseroderecho"],
                "asiento_traseroizquierdo" => $row["asiento_traseroizquierdo"],
                "sensorparqueo_delantero" => $row["sensorparqueo_delantero"],
                "sensorparqueo_trasero" => $row["sensorparqueo_trasero"],
                "pernos_llantas" => $row["pernos_llantas"],
                "vidrios" => $row["vidrios"],
                "botiquin_original" => $row["botiquin_original"],
                "botiquin_generico" => $row["botiquin_generico"],
                "manual_vehiculo" => $row["manual_vehiculo"],
                "parrilla_techo" => $row["parrilla_techo"],
                "emblema_delantero" => $row["emblema_delantero"],
                "emblema_trasero" => $row["emblema_trasero"],
                "tapiceria_atras" => $row["tapiceria_atras"],
                "tapiceria_adelante" => $row["tapiceria_adelante"],
                "alfombras" => $row["alfombras"],
                "aros" => $row["aros"],


            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getFormVehiculosByIdShorter2($id_form)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM form_ing_vehiculos WHERE id_form = ?");
        $stmt->bind_param("s", $id_form);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_form" => $row["id_form"],
                "vehiculo" => $this->getVehiculoByCita($row["id_citas"]),
                "asistente" => $this->getAsistenteByCita($row["id_citas"]),
                "cliente" => $this->getClienteById($row["id_cliente"]),
                "cita_registrada"  => $row["cita_registrada"],
                "prueba_ruta"  => $row["prueba_ruta"],
                "lavada_especial"  => $row["lavada_especial"],
                "servicio_movilidad"  => $row["servicio_movilidad"],
                "metodo_pago"  => $this->getMetodosPagoById($row["id_metodo_pago"]),
                "fecha_actual" => $row["fecha_actual"],
                "numero_cono" => $row["numero_cono"],
                "fecha_actual" => $row["fecha_actual"],
                "telefono_oficina" => $row["telefono_oficina"],
                "telefono_casa" => $row["telefono_casa"],
                "motor" => $row["motor"],
                "kilometraje" => $row["kilometraje"],
                "fecha_venta" => $row["fecha_venta"],
                "fecha_entrega" => $row["fecha_entrega"],
                "hora_entrega" => $row["hora_entrega"],
                "precio_mantenimiento" => $row["precio_mantenimiento"],
                "observaciones" => $row["observaciones"],
                "antena" => $row["antena"],
                "encendedor" => $row["encendedor"],
                "llanta" => $row["llanta"],
                "radio" => $row["radio"],
                "moquetas" => $row["moquetas"],
                "gata" => $row["gata"],
                "plumas" => $row["plumas"],
                "espejo" => $row["espejo"],
                "herman" => $row["herman"],
                "vidrio_electrico" => $row["vidrio_electrico"],
                "extinguidor" => $row["extinguidor"],
                "triangulos" => $row["triangulos"],
                "llaves_ruedas" => $row["llaves_ruedas"],
                "seguro_aros" => $row["seguro_aros"],
                "cd" => $row["cd"],
                "botiquin" => $row["botiquin"],
                "signos" => $row["signos"],
                "tapacubos" => $row["tapacubos"],
                "tapagas" => $row["tapagas"],
                "combustible" => $row["combustible"],
                "abc_motor" => $row["abc_motor"],
                "abc_precio" => $row["abc_precio"],
                "cambio_aceite" => $row["cambio_aceite"],
                "precio_cambio_aceite" => $row["precio_cambio_aceite"],
                "problemas_clientes" => $row["problemas_clientes"],
                "imagen_vehiculo" => $row["imagen_vehiculo"],
                "revisado" => $row["revisado"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }


    public function getVehiculoByCita($id_cita)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_vehiculo FROM citas WHERE id_citas = ?");
        $stmt->bind_param("s", $id_cita);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getVehiculoById($row["id_vehiculo"]);
            $response = $res;
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getAsistenteByCita($id_cita)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_asistente FROM citas WHERE id_citas = ?");
        $stmt->bind_param("s", $id_cita);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getAsistenteById($row["id_asistente"]);
            $response = $res;
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getFormVehiculos()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_form FROM form_ing_vehiculos WHERE estado = 'A' ORDER BY fecha_actual");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "formulario" => $this->getFormVehiculosById($row["id_form"]),
            );
        }
        return $response;
    }

    public function getAllForms()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_form FROM form_ing_vehiculos WHERE estado = 'A' ORDER BY fecha_actual");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getFormById($row["id_form"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function getFormById($id_form)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM form_ing_vehiculos WHERE id_form = ?");
        $stmt->bind_param("s", $id_form);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_form" => $row["id_form"],
                "id_cliente" => $this->getClienteById($row["id_cliente"]),
                "id_cita" => $this->getCitasById($row["id_citas"]),
                "asistente" => $this->getAsistenteById($row["id_asistente"]),
                "cita_registrada"  => $row["cita_registrada"],
                "prueba_ruta"  => $row["prueba_ruta"],
                "lavada_especial"  => $row["lavada_especial"],
                "servicio_movilidad"  => $row["servicio_movilidad"],
                "metodo_pago"  => $this->getMetodosPagoById($row["id_metodo_pago"]),
                "fecha_actual" => $row["fecha_actual"],
                "numero_cono" => $row["numero_cono"],
                "fecha_actual" => $row["fecha_actual"],
                "telefono_oficina" => $row["telefono_oficina"],
                "motor" => $row["motor"],
                "kilometraje" => $row["kilometraje"],
                "fecha_venta" => $row["fecha_venta"],
                "fecha_entrega" => $row["fecha_entrega"],
                "hora_entrega" => $row["hora_entrega"],
                "precio_mantenimiento" => $row["precio_mantenimiento"],
                "observaciones" => $row["observaciones"],
                "antena" => $row["antena"],
                "encendedor" => $row["encendedor"],
                "llanta" => $row["llanta"],
                "radio" => $row["radio"],
                "moquetas" => $row["moquetas"],
                "gata" => $row["gata"],
                "plumas" => $row["plumas"],
                "espejo" => $row["espejo"],
                "herman" => $row["herman"],
                "vidrio_electrico" => $row["vidrio_electrico"],
                "extinguidor" => $row["extinguidor"],
                "triangulos" => $row["triangulos"],
                "llaves_ruedas" => $row["llaves_ruedas"],
                "seguro_aros" => $row["seguro_aros"],
                "cd" => $row["cd"],
                "botiquin" => $row["botiquin"],
                "signos" => $row["signos"],
                "tapacubos" => $row["tapacubos"],
                "tapagas" => $row["tapagas"],
                "combustible" => $row["combustible"],
                "abc_motor" => $row["abc_motor"],
                "abc_precio" => $row["abc_precio"],
                "cambio_aceite" => $row["cambio_aceite"],
                "precio_cambio_aceite" => $row["precio_cambio_aceite"],
                "problemas_clientes" => $row["problemas_clientes"],
                "imagen_vehiculo" => $row["imagen_vehiculo"],
                "revisado" => $row["revisado"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getFormByCitas($id_cita)
    {
        $response = array();
        $stmt = $this->conn->prepare('SELECT id_form FROM form_ing_vehiculos WHERE id_citas = ? AND estado = "A"');
        $stmt->bind_param("i", $id_cita);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = $this->getFormVehiculosByIdShorter($row["id_form"]);
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }


    public function getFormByCitas2($id_cita)
    {
        $response = array();
        $stmt = $this->conn->prepare('SELECT id_form FROM form_ing_vehiculos WHERE id_citas = ? AND estado = "A"');
        $stmt->bind_param("i", $id_cita);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = $this->getFormVehiculosByIdShorter2($row["id_form"]);
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function updateFormIngreso(
        $id_cliente,
        $id_cita,
        $citas_registradas,
        $prueba_ruta,
        $lavada_especial,
        $servicio_movilidad,
        $id_metodo_pago,
        $fecha_actual,
        $numero_cono,
        $cliente,
        $direccion,
        $telefono_oficina,
        $telefono_casa,
        $telefono_celular,
        $correo,
        $modelo_auto,
        $chasis,
        $motor,
        $kilometraje,
        $color,
        $numero_placa,
        $fecha_venta,
        $asistente,
        $fecha_entrega,
        $hora_entrega,
        $precio_mantenimiento,
        $observaciones,
        $antena,
        $encendedor,
        $llanta,
        $radio,
        $moquetas,
        $gata,
        $plumas,
        $espejo,
        $herman,
        $vidrio_electrico,
        $extinguidor,
        $triangulos,
        $llaves_ruedas,
        $seguro_aros,
        $cd,
        $botiquin,
        $signos,
        $tapacubos,
        $tapagas,
        $combustible,
        $abc_motor,
        $abc_precio,
        $cambio_aceite,
        $precio_cambio_aceite,
        $problemas_clientes,
        $imagen_vehiculo,
        $id_form
    ) {

        $cliente = utf8_encode($cliente);
        $direccion = utf8_encode($direccion);
        $correo = utf8_encode($correo);
        $modelo_auto = utf8_encode($modelo_auto);
        $motor = utf8_encode($motor);
        $color = utf8_encode($color);
        $observaciones = utf8_encode($observaciones);
        $problemas_clientes = utf8_encode($problemas_clientes);
        $pago_data = $this->getMetodoPagoByNombre($id_metodo_pago);
        $id_pagos = $pago_data["id_pagos"];
        $asistente_data = $this->getAsistenteByNombre($asistente);
        $id_asistente = $asistente_data["id_asistente"];
        $imagen_vehiculo = utf8_encode($imagen_vehiculo);

        $stmt = $this->conn->prepare("UPDATE form_ing_vehiculos SET id_cliente = ?, id_citas = ?, id_asistente = ?, id_metodo_pago = ?, cita_registrada = ?, prueba_ruta = ?, lavada_especial = ?, servicio_movilidad = ?, 
            fecha_actual = ?, numero_cono = ?, cliente = ?, direccion = ?, telefono_oficina = ?, telefono_casa = ?, telefono_celular = ?, correo = ?, modelo_auto = ?, chasis = ?, motor = ?, 
            kilometraje = ?, color = ?, numero_placa = ?, fecha_venta = ?, fecha_entrega = ?, hora_entrega = ?, precio_mantenimiento = ?, observaciones = ?, antena = ?, 
            encendedor = ?, llanta = ?, radio = ?, moquetas = ?, gata = ?, plumas = ?, espejo = ?, herman = ?, vidrio_electrico = ?, extinguidor = ?, triangulos = ?, llaves_ruedas = ?, seguro_aros = ?, 
            cd = ?, botiquin = ?, signos = ?, tapacubos = ?, tapagas = ?, combustible = ?, abc_motor = ?, abc_precio = ?, cambio_aceite = ?, precio_cambio_aceite = ?, problemas_clientes = ?, imagen_vehiculo = ? WHERE id_form = ?");

        $stmt->bind_param(
            "ssssssssssssssssssssssssssssssssssssssssssssssssssssss",
            $id_cliente,
            $id_cita,
            $id_asistente,
            $id_pagos,
            $citas_registradas,
            $prueba_ruta,
            $lavada_especial,
            $servicio_movilidad,
            $fecha_actual,
            $numero_cono,
            $cliente,
            $direccion,
            $telefono_oficina,
            $telefono_casa,
            $telefono_celular,
            $correo,
            $modelo_auto,
            $chasis,
            $motor,
            $kilometraje,
            $color,
            $numero_placa,
            $fecha_venta,
            $fecha_entrega,
            $hora_entrega,
            $precio_mantenimiento,
            $observaciones,
            $antena,
            $encendedor,
            $llanta,
            $radio,
            $moquetas,
            $gata,
            $plumas,
            $espejo,
            $herman,
            $vidrio_electrico,
            $extinguidor,
            $triangulos,
            $llaves_ruedas,
            $seguro_aros,
            $cd,
            $botiquin,
            $signos,
            $tapacubos,
            $tapagas,
            $combustible,
            $abc_motor,
            $abc_precio,
            $cambio_aceite,
            $precio_cambio_aceite,
            $problemas_clientes,
            $imagen_vehiculo,
            $id_form
        );
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function setRevisado($id_cita)
    {
        $stmt = $this->conn->prepare("UPDATE citas set revisado = 1 WHERE id_citas = ?");
        $stmt->bind_param("i", $id_cita);
        $stmt->execute();
        $stmt2 = $this->conn->prepare("UPDATE form_ing_vehiculos set revisado = 1 WHERE id_citas = ?");
        $stmt2->bind_param("i", $id_cita);
        $stmt2->execute();
    }

    public function saveObservaciones($id_cita, $observaciones)
    {
        $stmt = $this->conn->prepare("UPDATE form_ing_vehiculos set observacion_cliente = ? WHERE id_citas = ?");
        $stmt->bind_param("si", $observaciones, $id_cita);
        $stmt->execute();
    }

    public function saveFirma($id_cita, $imagen_firma)
    {
        $stmt = $this->conn->prepare("UPDATE form_ing_vehiculos set imagen_firmacliente = ? WHERE id_citas = ?");
        $stmt->bind_param("si", $imagen_firma, $id_cita);
        $stmt->execute();
    }

    public function saveImagenProforma($id_cita, $linkimagen)
    {
        $fecha_actual = $this->getTime();

        $stmt = $this->conn->prepare("INSERT INTO imagen_form_ing_vehiculos(id_cita, link,fecha) VALUES(?,?,?)");
        $stmt->bind_param("iss", $id_cita, $linkimagen, $fecha_actual);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function deleteForm($id_form)
    {
        return $this->deleteRecord("form_ing_vehiculos", "id_form", $id_form);
    }

    /* FORMULARIO INGRESO VEHÍCULO */
    /* FORMULARIO INGRESO VEHÍCULO */
    /* FORMULARIO INGRESO VEHÍCULO */
    /* FORMULARIO INGRESO VEHÍCULO */

    /* FORMULARIO MANTENIMIENTO */
    /* FORMULARIO MANTENIMIENTO */
    /* FORMULARIO MANTENIMIENTO */
    /* FORMULARIO MANTENIMIENTO */
    public function createTrabajo($id_cita, $tipo_mantenimiento, $descripcion_trabajo, $intervalo_mantenimiento, $archivo, $precio)
    {
        $cita_data =  $this->getCitasById($id_cita);
        $id_cliente = $cita_data["id_cliente"]["id_cliente"];
        $id_vehiculo =  $cita_data["id_vehiculo"]["id_vehiculo"];
        $tipo_mantenimiento = utf8_encode($tipo_mantenimiento);
        $descripcion_trabajo = utf8_encode($descripcion_trabajo);
        $fecha_creacion = $this->getTime();
        if ($precio != "") {
            $cita_data = $this->getCitasByIdVehiculoData($id_cita);
            $dispositivo_cliente = $cita_data["cliente"]["dispositivo"];
            $vehiculo = $cita_data["vehiculo"]["modelo"];
            //$this->sendNotificacionWorkDone($dispositivo_cliente, $vehiculo);
            $string_final = "Trabajo finalizado esperando que el cliente apruebe la proforma";
            $stmt = $this->conn->prepare("INSERT INTO citas_timeline(id_cita, id_cliente, id_vehiculo, actividad, status, tipo, intervalo_km, fecha_creacion) VALUES(?,?,?,?,4,?,?,?)");
            $stmt->bind_param("sssssss", $id_cita, $id_cliente, $id_vehiculo, $descripcion_trabajo, $tipo_mantenimiento, $intervalo_mantenimiento, $fecha_creacion);
            $result = $stmt->execute();
            $stmt2 = $this->conn->prepare("INSERT INTO citas_timeline(id_cita, id_cliente, id_vehiculo, actividad, status, valor_mantenimiento, archivo, fecha_creacion) VALUES(?,?,?,?,5,?,?,?)");
            $stmt2->bind_param("sssssss", $id_cita, $id_cliente, $id_vehiculo, $string_final, $precio, $archivo, $fecha_creacion);
            $result2 = $stmt2->execute();
            if ($result && $result2) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            $stmt = $this->conn->prepare("INSERT INTO citas_timeline(id_cita, id_cliente, id_vehiculo, actividad, status, tipo, intervalo_km, fecha_creacion) VALUES(?,?,?,?,4,?,?,?)");
            $stmt->bind_param("sssssss", $id_cita, $id_cliente, $id_vehiculo, $descripcion_trabajo, $tipo_mantenimiento, $intervalo_mantenimiento, $fecha_creacion);
            $result = $stmt->execute();

            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        }
    }

    /* FORMULARIO MANTENIMIENTO */
    /* FORMULARIO MANTENIMIENTO */
    /* FORMULARIO MANTENIMIENTO */
    /* FORMULARIO MANTENIMIENTO */

    /* ESTADOS */
    /* ESTADOS */
    /* ESTADOS */
    /* ESTADOS */
    public function getEstadoById($id_estado)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM estados WHERE id_estado = ?");
        $stmt->bind_param("i", $id_estado);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_estado" => $row["id_estado"],
                "nombre" => $row["nombre"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getEstados()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_estado FROM estados WHERE estado = 'A' ORDER BY id_estado");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getEstadoById($row["id_estado"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function getFirstEstado()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_estado FROM estados WHERE estado = 'A' ORDER BY id_estado LIMIT 1");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getEstadoById($row["id_estado"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }


    public function getLastEstado()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_estado FROM estados WHERE estado = 'A' ORDER BY id_estado desc LIMIT 1");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getEstadoById($row["id_estado"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function updateEstado($id_estado, $nombre)
    {
        $stmt = $this->conn->prepare("UPDATE estados SET nombre = ? WHERE id_estado = ?");
        $stmt->bind_param("si", $nombre, $id_estado);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }
    /* ESTADOS */
    /* ESTADOS */
    /* ESTADOS */
    /* ESTADOS */

    /* PAGOS */
    /* PAGOS */
    /* PAGOS */
    /* PAGOS */
    public function createPago($id_cita, $id_cliente, $id_vehiculo, $monto, $correo, $vehiculo, $transaction_id, $auth_code_mail)
    {
        $fecha_actual = $this->getTime();
        $transaction_id = utf8_decode($transaction_id);
        $stmt = $this->conn->prepare("INSERT INTO pagos(id_cita, id_transaccion, monto, fecha_pago) VALUES(?,?,?,?)");
        $stmt->bind_param("isss", $id_cita, $transaction_id, $monto, $fecha_actual);
        $result = $stmt->execute();

        if ($result) {
            $this->pagadoCitaTimeLine($id_cita, $id_cliente, $id_vehiculo);
            $this->sendEmailPaymentez($monto, $correo, $vehiculo, $transaction_id, $auth_code_mail);
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function insertPaymentError($data)
    {
        try {
            $dt = $this->ecuadorDateTime();
            $creationDate = $dt->format('Y-m-d H:i:s');
            $transaction_id = $data['transaction_id'];

            $stmt = $this->conn->prepare("INSERT INTO pagos_errores(id_cita, id_transaccion, code_status_detail, text_status_detail, fecha_creacion) VALUES(?,?,?,?,?)");
            $stmt->bind_param("sssss", $data['id_cita'], $transaction_id, $data['code_status_detail'], $data['text_status_detail'], $creationDate);
            $result = $stmt->execute();
            //echo $stmt->error;
            $stmt->close();

            if ($result) return ['status' => 'success', 'msg' => 'El error fue guardado'];
            return ['status' => 'fail', 'msg' => 'No se pudo insertar el registro'];
        } catch (Exception $e) {
            return ['status' => 'fail', 'Ha ocurrido un error. Inténtelo más tarde'];
        }
    }
    /* PAGOS */
    /* PAGOS */
    /* PAGOS */
    /* PAGOS */


    /* CONTACTOS */
    /* CONTACTOS */
    /* CONTACTOS */
    /* CONTACTOS */

    public function createContacto($correo, $telefono, $mensaje)
    {
        $correo = utf8_encode($correo);
        $mensaje = utf8_encode($mensaje);
        $fecha = $this->getTime();

        if (!$this->isContactoExists($correo)) {
            $stmt = $this->conn->prepare("INSERT INTO contactos(correo, telefono, mensaje, fecha_creacion) VALUES(?,?,?,?)");
            $stmt->bind_param("ssss", $correo, $telefono, $mensaje, $fecha);
            $result = $stmt->execute();

            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            return RECORD_ALREADY_EXISTED;
        }
    }

    private function isContactoExists($correo)
    {
        $stmt = $this->conn->prepare("SELECT correo FROM contactos WHERE correo = ? AND estado = 'A'");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $stmt->store_result();
        $num_rows = $stmt->num_rows;
        $stmt->close();
        return $num_rows > 0;
    }

    public function getContactosById($id_contacto)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM contactos WHERE id_contacto = ?");
        $stmt->bind_param("i", $id_contacto);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_contacto" => $row["id_contacto"],
                "correo" => $row["correo"],
                "telefono" => $row["telefono"],
                "mensaje" => $row["mensaje"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getContactos()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_contacto FROM contactos WHERE estado = 'A' ORDER BY correo");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getContactosById($row["id_contacto"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function editContacto($correo, $telefono, $mensaje, $id_contacto)
    {
        $correo = utf8_encode($correo);
        $mensaje = utf8_encode($mensaje);

        $stmt = $this->conn->prepare("UPDATE contactos SET correo = ?, telefono = ?, mensaje = ? WHERE id_contacto = ?");
        $stmt->bind_param("ssss", $correo, $telefono, $mensaje, $id_contacto);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function deleteContacto($id_contacto)
    {
        return $this->deleteRecord("contactos", "id_contacto", $id_contacto);
    }

    /* CONTACTOS */
    /* CONTACTOS */
    /* CONTACTOS */
    /* CONTACTOS */

    /* CONTACTOS */
    /* CONTACTOS */
    /* CONTACTOS */
    /* CONTACTOS */

    public function createPlanMantenimiento($nombre, $caracteristicas, $tiempo, $imagen)
    {
        $nombre = utf8_encode($nombre);
        $caracteristicas = utf8_encode($caracteristicas);
        $tiempo = utf8_encode($tiempo);
        $fecha = $this->getTime();

        if (!$this->isPlanExists($nombre)) {
            $stmt = $this->conn->prepare("INSERT INTO planes_mantenimiento(nombre, caracteristicas, tiempo, imagen, fecha_creacion) VALUES(?,?,?,?,?)");
            $stmt->bind_param("sssss", $nombre, $caracteristicas, $tiempo, $imagen, $fecha);
            $result = $stmt->execute();

            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            return RECORD_ALREADY_EXISTED;
        }
    }

    private function isPlanExists($nombre)
    {
        $stmt = $this->conn->prepare("SELECT nombre FROM planes_mantenimiento WHERE nombre = ? AND estado = 'A'");
        $stmt->bind_param("s", $nombre);
        $stmt->execute();
        $stmt->store_result();
        $num_rows = $stmt->num_rows;
        $stmt->close();
        return $num_rows > 0;
    }

    public function getPlanMantenimientoById($id_plan)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM planes_mantenimiento WHERE id_plan = ?");
        $stmt->bind_param("i", $id_plan);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $string_img = $this->basePointUploadImageApp;
            $response = array(
                "id_plan" => $row["id_plan"],
                "nombre" => $row["nombre"],
                "caracteristicas" => $row["caracteristicas"],
                "tiempo" => $row["tiempo"],
                "web" => $row["imagen"],
                "imagen" => $string_img . "/" . $row["imagen"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getPlanMantenimiento()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_plan FROM planes_mantenimiento WHERE estado = 'A'");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getPlanMantenimientoById($row["id_plan"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function editPlan($nombre, $caracteristicas, $tiempo, $imagen, $id_plan)
    {
        $nombre = utf8_encode($nombre);
        $caracteristicas = utf8_encode($caracteristicas);
        $tiempo = utf8_encode($tiempo);

        $stmt = $this->conn->prepare("UPDATE planes_mantenimiento SET nombre = ?, caracteristicas = ?, tiempo = ?, imagen = ? WHERE id_plan = ?");
        $stmt->bind_param("sssss", $nombre, $caracteristicas, $tiempo, $imagen, $id_plan);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function deletePlan($id_plan)
    {
        return $this->deleteRecord("planes_mantenimiento", "id_plan", $id_plan);
    }

    /* CONTACTOS */
    /* CONTACTOS */
    /* CONTACTOS */
    /* CONTACTOS */

    /* EVENTOS Y SALAS */
    /* EVENTOS Y SALAS */
    /* EVENTOS Y SALAS */
    /* EVENTOS Y SALAS */
    public function createEventoSala($tipo, $titulo, $imagen, $parrafo)
    {
        $fecha_actual = $this->getTime();
        $stmt = $this->conn->prepare("INSERT INTO eventos_salas(tipo, titulo, imagen, parrafo, fecha_creacion) VALUES(?,?,?,?,?)");
        $stmt->bind_param("sssss", $tipo, $titulo, $imagen, $parrafo, $fecha_actual);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function editEventoSala($tipo, $titulo, $imagen, $parrafo, $id)
    {
        $fecha_actual = $this->getTime();
        if ($imagen != "") {
            $stmt = $this->conn->prepare("UPDATE eventos_salas SET tipo = ?, titulo = ?, imagen = ?, parrafo = ? WHERE id = ?");
            $stmt->bind_param("sssss", $tipo, $titulo, $imagen, $parrafo, $id);
            $result = $stmt->execute();
            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            $stmt = $this->conn->prepare("UPDATE eventos_salas SET tipo = ?, titulo = ?, parrafo = ? WHERE id = ?");
            $stmt->bind_param("ssss", $tipo, $titulo, $parrafo, $id);
            $result = $stmt->execute();
            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        }
    }

    public function getEventoSalaById($id)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM eventos_salas WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $string_img = $this->basePointUploadImageAdmin;
            $response = array(
                "id" => $row["id"],
                "titulo" => $row["titulo"],
                "parrafo" => nl2br($row["parrafo"]),
                "web" => $row["imagen"],
                "app" => $string_img . "/" . $row["imagen"],
                "fecha_creacion" => date('d-m-Y', strtotime($row["fecha_creacion"])),
                "tipo" => $row["tipo"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getEventosSalas()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id, tipo FROM eventos_salas WHERE estado = 'A' ORDER BY tipo");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getEventoSalaById($row["id"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function getEventos()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id FROM eventos_salas WHERE estado = 'A' AND tipo = 'E'");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getEventoSalaById($row["id"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function getSalas()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id FROM eventos_salas WHERE estado = 'A' AND tipo = 'S'");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getEventoSalaById($row["id"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function deleteEventoSala($id)
    {
        return $this->deleteRecord("eventos_salas", "id", $id);
    }
    /* EVENTOS Y SALAS */
    /* EVENTOS Y SALAS */
    /* EVENTOS Y SALAS */
    /* EVENTOS Y SALAS */

    /* NOTICIAS Y PROMOCIONES */
    /* NOTICIAS Y PROMOCIONES */
    /* NOTICIAS Y PROMOCIONES */
    /* NOTICIAS Y PROMOCIONES */

    public function getAllNoticiasPromociones()
    {
        $stmt = $this->conn->prepare("SELECT id_noticia_promocion, descripcion, archivo, archivo_miniatura FROM noticias_promociones WHERE estado = 'A' ");
        $result = $stmt->execute();
        $result = $stmt->get_result();

        $response = [];
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = [
                'id_noticia_promocion' => $row['id_noticia_promocion'],
                'descripcion' => $row['descripcion'],
                'file' => $row['archivo'],
                'fileMini' => $row['archivo_miniatura']
            ];
        }
        if ($response != []) {
            return $response;
        } else {
            return false;
        }
    }

    public function getNoticiaById($id)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM noticias_promociones WHERE id_noticia_promocion = ? AND estado = 'A' ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $urlMini = '';
            $string_img = $this->basePointUploadImageAdmin;

            if ($row["archivo_miniatura"] != '' && $row["archivo_miniatura"] != null) {
                $urlMini = $string_img . '/' . $row["archivo_miniatura"];
            }

            $response = array(
                "id_noticia_promocion" => $row["id_noticia_promocion"],
                "descripcion" => nl2br($row["descripcion"]),
                "url_file" => $string_img . '/' . $row["archivo"],
                "filename" => $row["archivo"],
                "url_file_mini" => $urlMini,
                "filename_mini" => $row["archivo_miniatura"],
                "fecha_creacion" => date('d-m-Y', strtotime($row["fecha_creacion"])),
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function createNoticiaPromocion($descripcion, $file)
    {
        $fecha_actual = $this->getTime();
        if ($file != "") {
            $stmt = $this->conn->prepare("INSERT INTO noticias_promociones(descripcion, archivo, fecha_creacion) VALUES(?,?,?)");
            $stmt->bind_param("sss", $descripcion, $file, $fecha_actual);
            $result = $stmt->execute();
            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        }
    }

    public function editNoticiaPromocion($id, $descripcion, $file)
    {
        if ($descripcion != "" && $file != "") {
            $stmt = $this->conn->prepare("UPDATE noticias_promociones SET descripcion = ?, archivo = ? WHERE id_noticia_promocion = ?");
            $stmt->bind_param("sss", $descripcion, $file, $id);
            $result = $stmt->execute();
            if ($result) {
                return true;
            } else {
                return false;
            }
        } else {
            return false;
        }
    }

    public function deleteNoticia($id)
    {
        return $this->deleteRecord("noticias_promociones", "id_noticia_promocion", $id);
    }

    public function newCreateNoticiaPromocion($descripcion, $image, $imageMini)
    {
        $fecha_actual = $this->getTime();
        if ($image != "" && $imageMini != "") {
            $stmt = $this->conn->prepare("INSERT INTO noticias_promociones(descripcion, archivo, archivo_miniatura, fecha_creacion) VALUES(?,?,?,?)");
            $stmt->bind_param("ssss", $descripcion, $image, $imageMini, $fecha_actual);
            $result = $stmt->execute();
            $error = $stmt->error;
            $stmt->close();

            if ($result) {
                return ['status' => 'success', 'msg' => 'Guardado con éxito'];
            }
            return ['status' => 'fail', 'msg' => $error];
        }
        return ['status' => 'fail', 'msg' => 'Error: las rutas de las imagenes están vacías'];;
    }

    public function newEditNoticiaPromocion($id, $descripcion, $image, $imageMini)
    {
        $result = false;
        $error = '';
        if ($descripcion != '' && $image != '' && $imageMini != '') {
            $stmt = $this->conn->prepare("UPDATE noticias_promociones SET descripcion = ?, archivo = ?, archivo_miniatura = ? WHERE id_noticia_promocion = ?");
            $stmt->bind_param("ssss", $descripcion, $image, $imageMini, $id);
            $result = $stmt->execute();
            $error = $stmt->error;
            $stmt->close();
        } else if ($descripcion != '' && $image != '') {
            $stmt = $this->conn->prepare("UPDATE noticias_promociones SET descripcion = ?, archivo = ? WHERE id_noticia_promocion = ?");
            $stmt->bind_param("sss", $descripcion, $image, $id);
            $result = $stmt->execute();
            $error = $stmt->error;
            $stmt->close();
        } else if ($descripcion != '' && $imageMini != '') {
            $stmt = $this->conn->prepare("UPDATE noticias_promociones SET descripcion = ?, archivo_miniatura = ? WHERE id_noticia_promocion = ?");
            $stmt->bind_param("sss", $descripcion, $imageMini, $id);
            $result = $stmt->execute();
            $error = $stmt->error;
            $stmt->close();
        } else {
            $stmt = $this->conn->prepare("UPDATE noticias_promociones SET descripcion = ? WHERE id_noticia_promocion = ?");
            $stmt->bind_param("ss", $descripcion, $id);
            $result = $stmt->execute();
            $error = $stmt->error;
            $stmt->close();
        }

        if ($result) {
            return ['status' => 'success', 'msg' => 'Actualizado con éxito'];
        } else {
            return ['status' => 'fail', 'msg' => $error];;
        }
    }

    /* NOTICIAS Y PROMOCIONES */
    /* NOTICIAS Y PROMOCIONES */
    /* NOTICIAS Y PROMOCIONES */
    /* NOTICIAS Y PROMOCIONES */

    /* COTIZACION */
    /* COTIZACION */
    /* COTIZACION */
    /* COTIZACION */
    public function createCotizacion($id_cliente, $modelo, $mensaje)
    {
        $modelo = utf8_encode($modelo);
        $mensaje = utf8_encode($mensaje);
        $fecha_actual = $this->getTime();
        $stmt = $this->conn->prepare("INSERT INTO cotizaciones(id_cliente, modelo, mensaje, fecha_creacion) VALUES(?,?,?,?)");
        $stmt->bind_param("isss", $id_cliente, $modelo, $mensaje, $fecha_actual);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function getCotizacionById($id_cotizacion)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM cotizaciones WHERE id_cotizacion = ?");
        $stmt->bind_param("i", $id_cotizacion);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_cotizacion" => $row["id_cotizacion"],
                "cliente" => $this->getClienteById($row["id_cliente"]),
                "modelo" => $row["modelo"],
                "mensaje" => nl2br($row["mensaje"]),
                "fecha_creacion" => date('d-m-Y', strtotime($row["fecha_creacion"])),
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getCotizaciones()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_cotizacion FROM cotizaciones WHERE estado = 'A'");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getCotizacionById($row["id_cotizacion"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function deleteCotizacion($id)
    {
        return $this->deleteRecord("cotizaciones", "id_cotizacion", $id);
    }
    public function deleteCliente($id)
    {
        return $this->deleteRecord("clientes", "id_cliente", $id);
    }

    /* REEMBOLSO */
    /* REEMBOLSO */
    /* REEMBOLSO */
    /* REEMBOLSO */

    public function createReembolso($id)
    {
        $stmt = $this->conn->prepare("UPDATE pagos SET estado = 'E' WHERE id_pago = ?");
        $stmt->bind_param("s", $id);
        $result = $stmt->execute();
        $stmt->close();

        $dataClient = $this->getReembolsoById($id);
        $idCita = $dataClient['id_cita'];
        $dispositivo = $dataClient["cita"]["id_cliente"]["dispositivo"];

        if ($result) {
            $this->backRegisterWorkStatus($idCita);
            $this->changeToNoPayment($idCita);
            $this->sendNotificacionReembolso($dispositivo);
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function getReembolsoById($id_pago)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM pagos WHERE id_pago = ?");
        $stmt->bind_param("i", $id_pago);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_pago" => $row["id_pago"],
                "cita" => $this->getCitasById($row["id_cita"]),
                "id_transaccion" => $row["id_transaccion"],
                "monto" => $row["monto"],
                "id_cita" => $row["id_cita"]
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function backRegisterWorkStatus($idCita)
    {
        try {
            $deleteStatus = ['6', '5', '4'];
            $sql = "UPDATE citas_timeline SET estado = 'E' WHERE id_cita = ? AND status = ?";
            $stmt = $this->conn->prepare($sql);

            foreach ($deleteStatus as $status) {
                $stmt->bind_param('ss', $idCita, $status);
                $stmt->execute();
            }
            $stmt->close();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    public function changeToNoPayment($idCita)
    {
        try {
            $sql = "UPDATE citas_timeline SET pagado = 0 WHERE id_cita = ? ";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('s', $idCita);
            $stmt->execute();
            $stmt->close();

            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    public function getReembolso()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_pago FROM pagos WHERE estado = 'A'");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getReembolsoById($row["id_pago"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    /* REEMBOLSO */
    /* REEMBOLSO */
    /* REEMBOLSO */
    /* REEMBOLSO */

    /* NOTIFICACIONES */
    /* NOTIFICACIONES */
    /* NOTIFICACIONES */
    /* NOTIFICACIONES */
    /* public function sendNotificaciones($array_dispositivos){
        $content = array(
            "en" => 'Un bus esta llegando a tu parada programada!'
        );
        
        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => $array_dispositivos,
            'data' => array("foo" => "bar"),
            'contents' => $content
        );
        
        $fields = json_encode($fields);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);
        
        return $response;
    } */

    /* public function sendNotificacion($dispositivo){
        $content = array(
            "en" => 'Notificacion'
        );
        
        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo),
            'data' => array("foo" => "bar"),
            'contents' => $content
        );
        
        $fields = json_encode($fields);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);
        
        return $response;
    } */

    //Notifica al asesor que la cita ha sido reagendada.
    public function sendNotificacionAsesorCitaReagendada($dispositivo_asesor, $cliente, $fecha, $hora)
    {
        $content = array(
            "en" => 'El cliente ' . $cliente . ' ha reagendado su cita para la fecha ' . $fecha . ' con hora ' . $hora
        );

        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo_asesor),
            'data' => array("foo" => "bar"),
            'contents' => $content
        );

        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);
        return $response;
    }

    //Notifica al asesor que la cita ha sido cancelada.
    public function sendNotificacionAsesorCitaCancelada($dispositivo_asesor, $cliente, $fecha_hora)
    {
        $content = array(
            "en" => 'El cliente ' . $cliente . ' ha cancelado su cita en la fecha ' . $fecha_hora
        );

        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo_asesor),
            'data' => array("foo" => "bar"),
            'contents' => $content
        );

        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);
        return $response;
    }


    //Notifica al conductor que la cita ha sido cancelada.
    public function sendNotificacionConductorCitaCancelada($dispositivo_conductor, $cliente, $fecha_hora)
    {
        $content = array(
            "en" => 'El cliente ' . $cliente . ' ha cancelado su cita en la fecha ' . $fecha_hora
        );

        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdacb",
            'include_player_ids' => array($dispositivo_conductor),
            'data' => array("foo" => "bar"),
            'contents' => $content
        );

        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }


    //Notifica al tecnico que se le ha asignado una cita
    public function sendNotificacionCitaAsignada($dispositivo, $cliente, $fecha_hora)
    {
        $content = array(
            "en" => 'Se le ha asignado la cita del cliente ' . $cliente . ' para la fecha ' . $fecha_hora
        );

        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo),
            'data' => array("foo" => "bar"),
            'contents' => $content
        );

        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }

    //Notifica al usuario que su cita a sido asignada
    public function sendNotificacionCitaAsignadaUser($dispositivo, $asesor)
    {
        $content = array(
            "en" => 'Su cita fue asignada al asesor ' . $asesor
        );

        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo),
            'data' => array("foo" => "bar"),
            'contents' => $content
        );

        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }

    public function sendNotificacionReembolso($dispositivo)
    {
        $content = array(
            "en" => 'Se ha realizado el reembolso'
        );
        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo),
            'data' => array("foo" => "bar"),
            'contents' => $content
        );

        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }

    //Notifica al usuario que el conductor va en camino a su direccion
    public function sendNotificacionConductorOnWay($dispositivo, $conductor)
    {
        $content = array(
            "en" => 'El conductor ' . $conductor . ' va en camino a retirar el vehículo'
        );

        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo),
            'data' => array("foo" => "bar"),
            'contents' => $content
        );

        $fields = json_encode($fields);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }

    //Notifica al usuario que el conductor llego a su direccion
    public function sendNotificacionConductorArrived($dispositivo, $conductor)
    {
        $content = array(
            "en" => 'El conductor ' . $conductor . ' llego al punto de retiro'
        );

        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo),
            'data' => array("foo" => "bar"),
            'contents' => $content
        );

        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }

    //Notifica al usuario que el asistente va en camino a su direccion
    public function sendNotificacionOnWay($dispositivo, $asesor)
    {
        $content = array(
            "en" => 'El asesor ' . $asesor . ' va en camino a retirar el vehículo'
        );

        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo),
            'data' => array("foo" => "bar"),
            'contents' => $content
        );

        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }

    //Notifica al usuario que el vehiculo llego al taller
    public function sendNotificacionArrived($dispositivo, $vehiculo)
    {
        $content = array(
            "en" => 'Su vehículo ' . $vehiculo . ' ha llegado al punto de servicio Armorcar'
        );

        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo),
            'data' => array("foo" => "bar"),
            'contents' => $content
        );

        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }

    //Notifica al usuario que los trabajos han sido terminados
    public function sendNotificacionWorkDone($dispositivo, $vehiculo)
    {
        $content = array(
            "en" => 'Los trabajos en el vehículo ' . $vehiculo . ' han finalizado. Puede proceder a realizar el pago del serivicio.'
        );

        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo),
            'data' => array("foo" => "bar"),
            'contents' => $content
        );

        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }

    //Notifica al asesor que el cliente ha realizado el pago
    public function sendNotificacionPaid($dispositivo, $cliente)
    {
        $content = array(
            "en" => 'El cliente ' . $cliente . ' ha realizado el pago de los servicios'
        );

        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo),
            'data' => array("foo" => "bar"),
            'contents' => $content
        );

        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }

    //Notifica al usuario con un mensaje de despedida al retirar su vehiculo
    public function sendNotificacionFinal($dispositivo)
    {
        $content = array(
            "en" => 'Armorcar agradece su confianza, fue un gusto atenderlo, hasta la próxima'
        );

        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo),
            'data' => array("foo" => "bar"),
            'contents' => $content
        );

        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }

    //Notifica al usuario que se ha asignado un conductor
    public function sendNotificacionConductorAsignado($dispositivo, $conductor)
    {
        $content = array(
            "en" => 'Armorcar informa que se le ha asignado a ' . $conductor . ' como el responsable para retirar su vehículo.'
        );

        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo),
            'data' => array("foo" => "bar"),
            'contents' => $content
        );

        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }

    //Notifica al conductor que se le ha asignado un retiro de vehículo
    public function sendNotificacionConductorCitaAsignada($dispositivo_conductor, $cliente)
    {
        $content = array(
            "en" => 'Se le ha asignado retirar el vehículo de ' . $cliente . ' . Por favor revisar sus citas.'
        );

        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo_conductor),
            'data' => array("foo" => "bar"),
            'contents' => $content
        );

        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }
    /* NOTIFICACIONES */
    /* NOTIFICACIONES */
    /* NOTIFICACIONES */
    /* NOTIFICACIONES */


    /* TERMINOS */
    /* TERMINOS */
    /* TERMINOS */
    /* TERMINOS */

    public function getTerminosById($id)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM terminos WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id" => $row["id"],
                "descripcion" => $row["texto"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getTerminos()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id FROM terminos WHERE estado = 'A'");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getTerminosById($row["id"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function editTerminos($descripcion, $id)
    {
        $descripcion = utf8_encode($descripcion);

        $stmt = $this->conn->prepare("UPDATE terminos SET texto = ? WHERE id = ?");
        $stmt->bind_param("ss", $descripcion, $id);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    /* TERMINOS */
    /* TERMINOS */
    /* TERMINOS */
    /* TERMINOS */


    /* DETALLE */
    /* DETALLE */
    /* DETALLE */
    /* DETALLE */

    public function getDetalleById($id)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM imagenes WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id" => $row["id"],
                "imagen" => $row["imagen"],
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getDetalle()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id FROM imagenes WHERE estado = 'A'");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getDetalleById($row["id"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function editDetalle($imagen, $id)
    {
        $imagen = utf8_encode($imagen);

        $stmt = $this->conn->prepare("UPDATE imagenes SET imagen = ? WHERE id = ?");
        $stmt->bind_param("ss", $imagen, $id);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function maintenance($data)
    {

        if (!array_key_exists('api_key', $data)) {
            return ['status' => 'fail', 'msg' => 'No se encontro el campo api_key'];
        }
        $result = $this->authToken($data['api_key']);

        if ($result) {
            if (!array_key_exists('placa', $data)) {
                return ['status' => 'fail', 'msg' => 'No se encontro el campo placa'];
            }

            if (!array_key_exists('mensaje', $data)) {
                return ['status' => 'fail', 'msg' => 'No se encontro el campo mensaje'];
            }

            $dataClient = $this->getDataClient($data['placa']);
            if ($dataClient['status'] == 'success') {
                $this->sendNotification($dataClient['data']['device'], $data['mensaje']);
                return ['status' => 'success', 'msg' => 'Notificación enviada al usuario'];
            }
            return ['status' => 'success', 'msg' => 'El usuario no existe'];
        } else {
            return ['status' => 'fail', 'msg' => 'Token no válido'];
        }
    }

    public function authToken($token)
    {
        try {
            $sql = "SELECT t.id_token
                    FROM tokens as t
                    WHERE t.token = ? AND t.status = 'A'";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('s', $token);
            $stmt->execute();
            $stmt->store_result();
            $num_rows = $stmt->num_rows;
            $stmt->close();
            return $num_rows > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    public function getDataClient($placa)
    {
        try {
            $sql = "SELECT v.id_vehiculo, v.placa, c.dispositivo 
                    FROM vehiculos as v
                    JOIN clientes as c on c.id_cliente = v.id_cliente
                    WHERE v.placa = ? AND v.estado = 'A'";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('s', $placa);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();

            if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
                $response = [
                    'status' => 'success',
                    'data' => [
                        'device' => $row['dispositivo'],
                        'id_vehicle' => $row['id_vehiculo']
                    ]
                ];
                return $response;
            }
            return ['status' => 'fail', 'msg' => 'El registro no existe'];
        } catch (Exception $e) {
            return ['status' => 'fail', 'msg' => $e];
        }
    }

    public function sendNotification($dispositivo, $mg)
    {
        $content = array(
            "en" => $mg
        );

        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo),
            'data' => array("id_vehiculo" => "0"),
            'contents' => $content
        );

        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }

    public function maintenanceDate($data)
    {

        if (!array_key_exists('api_key', $data)) {
            return ['status' => 'fail', 'msg' => 'No se encontro el campo api_key'];
        }
        $result = $this->authToken($data['api_key']);

        if ($result) {
            if (!array_key_exists('placa', $data)) {
                return ['status' => 'fail', 'msg' => 'No se encontro el campo placa'];
            }

            if (!array_key_exists('mensaje', $data)) {
                return ['status' => 'fail', 'msg' => 'No se encontro el campo mensaje'];
            }

            $dataClient = $this->getDataClient($data['placa']);
            if ($dataClient['status'] == 'success') {
                $this->sendNotificationDate($dataClient['data']['device'], $dataClient['data']['id_vehicle'], $data['mensaje']);
                return ['status' => 'success', 'msg' => 'Notificación enviada al usuario'];
            }
            return ['status' => 'fail', 'msg' => 'El usuario no existe'];
        } else {
            return ['status' => 'fail', 'msg' => 'Token no válido'];
        }
    }

    public function sendNotificationDate($dispositivo, $idVehicle, $mg)
    {
        $content = array(
            "en" => $mg
        );

        $fields = array(
            'app_id' => "4d8c03f3-80f2-4fc2-adf2-0b64ec00fdac",
            'include_player_ids' => array($dispositivo),
            'data' => array("id_vehicle" => $idVehicle),
            'contents' => $content
        );

        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }

    /* DETALLE */
    /* DETALLE */
    /* DETALLE */
    /* DETALLE */

    public function createCitaTest($id_cliente, $taller, $vehiculo, $fecha, $hora, $direccion, $motivo_cita, $latitud, $longitud, $id_plan, $coffe, $sugar)
    {
        $fecha_creacion = $this->getTime();
        $taller_data = $this->getTallerByNombre($taller);
        $id_taller = $taller_data["id_taller"];
        $citas_hoy = $this->getCitasByFecha($fecha, $hora);
        $hora = date("H:i:s", strtotime($hora));
        $fin_semana = date("l", strtotime($fecha));

        if ($fin_semana == "Saturday" || $fin_semana == "Sunday") {
            return INVALID;
        } else {
            if ($this->isHoliday($fecha)) {
                return -10;
            }
            $count_asesores = $this->countAsesores();
            if ($direccion != "") {
                $horas_necesarias = strtotime('+48 hour', strtotime($fecha_creacion));
                $horas_necesarias = date('Y-m-d H:i:s', $horas_necesarias);
                $fecha_hora_concat = $fecha . " " . $hora;
                if ($fecha_hora_concat < $horas_necesarias) {
                    // return [
                    //     "cod_err" => OUT_OF_RANGE,
                    //     "data" => [
                    //         "horas_necesarias" => $horas_necesarias,
                    //         "fecha_hora_concat" => $fecha_hora_concat
                    //     ]
                    // ];
                    return OUT_OF_RANGE;
                } else {
                    if ($id_plan == 1 || $id_plan == 2) {
                        if ($hora > "10:30") { // 
                            return ACCESS_DENIED;
                        } else {
                            if (count($citas_hoy) < $count_asesores) {
                                $stmt = $this->conn->prepare("INSERT INTO citas(id_cliente, id_taller, id_vehiculo, id_plan, fecha, hora, direccion, motivo_cita, latitud, longitud, fecha_creacion) VALUES(?,?,?,?,?,?,?,?,?,?,?)");
                                $stmt->bind_param("sssssssssss", $id_cliente, $id_taller, $vehiculo, $id_plan, $fecha, $hora, $direccion, $motivo_cita, $latitud, $longitud, $fecha_creacion);
                                $result = $stmt->execute();
                                $id_cita = $stmt->insert_id;

                                if ($result) {
                                    $this->setVehiculoAgendado($vehiculo);
                                    $this->createCitaTimeLine($id_cita, $id_cliente, $vehiculo);
                                    $dataClient = $this->getDataClientForEmail($id_cliente, $vehiculo);

                                    $dataEmail = [
                                        'title' => utf8_decode('Nueva cita agendada'),
                                        'subject' => utf8_decode('Nueva cita agendada'),
                                        'set_from' => 'Cita Armorcar',
                                        'message' => $this->getEmailMsg($dataClient), //la agendo
                                        'emails' => [
                                            'nestor.cruz@bonsai.com.ec'
                                        ]
                                    ];
                                    return $this->notificationEmail($dataEmail);
                                    // return RECORD_CREATED_SUCCESSFULLY;
                                } else {
                                    return RECORD_CREATION_FAILED;
                                }
                            } else {
                                return RECORD_DOES_NOT_APPLY;
                            }
                        }
                    }
                    if ($id_plan == 3) {
                        if ($hora > "10:30") {
                            return OPERATION_FULL;
                        } else {
                            if (count($citas_hoy) < $count_asesores) {
                                $stmt = $this->conn->prepare("INSERT INTO citas(id_cliente, id_taller, id_vehiculo, id_plan, fecha, hora, direccion, motivo_cita, latitud, longitud, fecha_creacion) VALUES(?,?,?,?,?,?,?,?,?,?,?)");
                                $stmt->bind_param("sssssssssss", $id_cliente, $id_taller, $vehiculo, $id_plan, $fecha, $hora, $direccion, $motivo_cita, $latitud, $longitud, $fecha_creacion);
                                $result = $stmt->execute();
                                $id_cita = $stmt->insert_id;

                                if ($result) {
                                    $this->setVehiculoAgendado($vehiculo);
                                    $this->createCitaTimeLine($id_cita, $id_cliente, $vehiculo);
                                    return RECORD_CREATED_SUCCESSFULLY;
                                } else {
                                    return RECORD_CREATION_FAILED;
                                }
                            } else {
                                return RECORD_DOES_NOT_APPLY;
                            }
                        }
                    }
                }
            } else {
                if ($id_plan == 1 || $id_plan == 2) {
                    if ($hora > "10:30") {
                        return ACCESS_DENIED;
                    }
                    $horas_necesarias = strtotime('+48 hour', strtotime($fecha_creacion));
                    $horas_necesarias = date('Y-m-d H:i:s', $horas_necesarias);
                    $fecha_hora_concat = $fecha . " " . $hora;
                    if ($fecha_hora_concat < $horas_necesarias) {
                        // return [
                        //     "cod_err" => OUT_OF_RANGE,
                        //     "data" => [
                        //         "horas_necesarias" => $horas_necesarias,
                        //         "fecha_hora_concat" => $fecha_hora_concat
                        //     ]
                        // ];
                        return OUT_OF_RANGE;
                    } else {
                        if (count($citas_hoy) < $count_asesores) {
                            $stmt = $this->conn->prepare("INSERT INTO citas(id_cliente, id_taller, id_vehiculo, id_plan, fecha, hora, direccion, motivo_cita, latitud, longitud, coffe, sugar, fecha_creacion) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)");
                            $stmt->bind_param("sssssssssssss", $id_cliente, $id_taller, $vehiculo, $id_plan, $fecha, $hora, $direccion, $motivo_cita, $latitud, $longitud, $coffe, $sugar, $fecha_creacion);
                            $result = $stmt->execute();
                            $id_cita = $stmt->insert_id;

                            if ($result) {
                                $this->setVehiculoAgendado($vehiculo);
                                $this->createCitaTimeLine($id_cita, $id_cliente, $vehiculo);
                                $dataClient = $this->getDataClientForEmail($id_cliente, $vehiculo);
                                $dataEmail = [
                                    'title' => utf8_decode('Nueva cita agendada'),
                                    'subject' => utf8_decode('Nueva cita agendada'),
                                    'set_from' => 'Cita Armorcar',
                                    'message' => $this->getEmailMsg($dataClient), //la agendo
                                    'emails' => [
                                        'nestor.cruz@bonsai.com.ec'
                                    ]
                                ];
                                return $this->notificationEmail($dataEmail);
                                // return RECORD_CREATED_SUCCESSFULLY;
                            } else {
                                return RECORD_CREATION_FAILED;
                            }
                        } else {
                            return RECORD_DOES_NOT_APPLY;
                        }
                    }
                }

                if ($id_plan == 3) {
                    if ($hora > "16:00") {
                        return OPERATION_FULL;
                    }
                    $horas_necesarias = strtotime('+48 hour', strtotime($fecha_creacion));
                    $horas_necesarias = date('Y-m-d H:i:s', $horas_necesarias);
                    $fecha_hora_concat = $fecha . " " . $hora;

                    if ($fecha_hora_concat < $horas_necesarias) {
                        // return [
                        //     "cod_err" => OUT_OF_RANGE,
                        //     "data" => [
                        //         "horas_necesarias" => $horas_necesarias,
                        //         "fecha_hora_concat" => $fecha_hora_concat
                        //     ]
                        // ];
                        return OUT_OF_RANGE;
                    } else {
                        if (count($citas_hoy) < $count_asesores) {
                            $stmt = $this->conn->prepare("INSERT INTO citas(id_cliente, id_taller, id_vehiculo, id_plan, fecha, hora, direccion, motivo_cita, latitud, longitud, coffe, sugar, fecha_creacion) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)");
                            $stmt->bind_param("sssssssssssss", $id_cliente, $id_taller, $vehiculo, $id_plan, $fecha, $hora, $direccion, $motivo_cita, $latitud, $longitud, $coffe, $sugar, $fecha_creacion);
                            $result = $stmt->execute();
                            $id_cita = $stmt->insert_id;
                            if ($result) {
                                $this->setVehiculoAgendado($vehiculo);
                                $this->createCitaTimeLine($id_cita, $id_cliente, $vehiculo);
                                $dataClient = $this->getDataClientForEmail($id_cliente, $vehiculo);
                                $dataEmail = [
                                    'title' => utf8_decode('Nueva cita agendada'),
                                    'subject' => utf8_decode('Nueva cita agendada'),
                                    'set_from' => 'Cita Armorcar',
                                    'message' => $this->getEmailMsg($dataClient), //la agendo
                                    'emails' => [
                                        'nestor.cruz@bonsai.com.ec'
                                    ]
                                ];
                                return $this->notificationEmail($dataEmail);
                            } else {
                                return RECORD_CREATION_FAILED;
                            }
                        } else {
                            return RECORD_DOES_NOT_APPLY;
                        }
                    }
                }
            }
        }
    }

    public function getCompaniasById($id_compania)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM compania WHERE id_compania = ?");
        $stmt->bind_param("i", $id_compania);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response = array(
                "id_compania" => $row["id_compania"],
                "nombre" => $row["nombre"],
                "ruc" => $row["ruc"]
            );
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getCompanias()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_compania FROM compania WHERE estado = 'A'");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res = $this->getCompaniasById($row["id_compania"]);
            if ($res == RECORD_DOES_NOT_EXIST) continue;
            else $response[] = $res;
        }
        return $response;
    }

    public function createCompania($nombre, $ruc)
    {
        $nombre = utf8_encode($nombre);
        $ruc = utf8_encode($ruc);

        if (!$this->isCompaniaExist($ruc)) {
            $stmt = $this->conn->prepare("INSERT INTO compania(nombre, ruc, estado) VALUES(?,?,'A')");
            $stmt->bind_param("ss", $nombre, $ruc);
            $result = $stmt->execute();

            if ($result) {
                return RECORD_CREATED_SUCCESSFULLY;
            } else {
                return RECORD_CREATION_FAILED;
            }
        } else {
            return RECORD_ALREADY_EXISTED;
        }
    }

    private function isCompaniaExist($ruc)
    {
        $stmt = $this->conn->prepare("SELECT ruc FROM compania WHERE ruc = ? AND estado = 'A'");
        $stmt->bind_param("s", $ruc);
        $stmt->execute();
        $stmt->store_result();
        $num_rows = $stmt->num_rows;
        $stmt->close();
        return $num_rows > 0;
    }

    public function editCompania($nombre, $ruc, $id_compania)
    {
        $nombre = utf8_encode($nombre);
        $ruc = utf8_encode($ruc);

        $stmt = $this->conn->prepare("UPDATE compania SET nombre = ?, ruc = ? WHERE id_compania = ?");
        $stmt->bind_param("sss", $nombre, $ruc, $id_compania);
        $result = $stmt->execute();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function deleteCompania($id_compania)
    {
        return $this->deleteRecord("compania", "id_compania", $id_compania);
    }

    public function getFormulariosAll()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM formularios WHERE estado = 'A'");
        // $stmt->bind_param("i", $id_compania);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = $row;
        }
        return $response;
    }

    public function getFormulariosPreguntasByIdFormulario($id_formulario)
    {
        $response = array();

        // 1) Traer preguntas
        $stmt = $this->conn->prepare("SELECT * FROM preguntas_formulario 
                                  WHERE estado = 'A' AND id_formulario = ?
                                  ORDER BY id_pregunta ASC");
        $stmt->bind_param("i", $id_formulario);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $row["options"] = []; // por defecto vacío

            // 2) Si es cerrada => traer opciones
            if (isset($row["tipo"]) && $row["tipo"] === "cerrada") {
                $stmt2 = $this->conn->prepare("SELECT opcion, orden 
                                           FROM opciones_pregunta
                                           WHERE estado='A' AND id_pregunta = ?
                                           ORDER BY orden ASC, id_opcion ASC");
                $stmt2->bind_param("i", $row["id_pregunta"]);
                $stmt2->execute();
                $r2 = $stmt2->get_result();

                $opts = [];
                while ($op = $r2->fetch_array(MYSQLI_ASSOC)) {
                    $opts[] = $op["opcion"];
                }

                $row["options"] = $opts;
            }

            $response[] = $row;
        }

        return $response;
    }


    public function formularioById($id_formulario)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM formularios WHERE estado='A' AND id_formulario=?");
        $stmt->bind_param("i", $id_formulario);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $row["preguntas"] = $this->getFormulariosPreguntasByIdFormulario($id_formulario);
            $response[] = $row;
        }
        return $response;
    }



    // public function createFormularioConPreguntas($nombreFormulario, $descripcion, $numeroPreguntas, $tasks)
    // {
    //     try {
    //         // Iniciar transacción
    //         $this->conn->begin_transaction();

    //         // 1) Insertar formulario
    //         $sqlForm = "INSERT INTO formularios (nombre_formulario, descripcion, numero_preguntas, estado)
    //                 VALUES (?, ?, ?, 'A')";
    //         $stmtForm = $this->conn->prepare($sqlForm);
    //         $stmtForm->bind_param("ssi", $nombreFormulario, $descripcion, $numeroPreguntas);
    //         $stmtForm->execute();

    //         if ($stmtForm->affected_rows <= 0) {
    //             $this->conn->rollback();
    //             return RECORD_CREATION_FAILED;
    //         }

    //         $idFormulario = $this->conn->insert_id;

    //         // 2) Insertar preguntas asociadas
    //         $sqlPregunta = "INSERT INTO preguntas_formulario 
    //                 (nombre_pregunta, descripcion, foto, id_formulario, tipo, foto_requerida, estado)
    //                 VALUES (?, ?, ?, ?, ?, ?, 'A')";
    //         $stmtPreg = $this->conn->prepare($sqlPregunta);

    //         foreach ($tasks as $t) {
    //             $nombrePregunta = isset($t['name']) ? trim($t['name']) : '';
    //             $descPregunta   = isset($t['description']) ? trim($t['description']) : '';
    //             $foto           = isset($t['image_url']) ? trim($t['image_url']) : '';
    //             $tipo           = isset($t['type']) ? trim($t['type']) : 'file';
    //             $fotoReq        = (isset($t['photos_required']) && $t['photos_required'] == 1) ? '1' : '0';

    //             if ($nombrePregunta === '') {
    //                 // si quieres puedes validar más aquí
    //                 continue;
    //             }

    //             $stmtPreg->bind_param(
    //                 "sssiss",
    //                 $nombrePregunta,
    //                 $descPregunta,
    //                 $foto,
    //                 $idFormulario,
    //                 $tipo,
    //                 $fotoReq
    //             );

    //             $stmtPreg->execute();

    //             if ($stmtPreg->affected_rows <= 0) {
    //                 $this->conn->rollback();
    //                 return RECORD_CREATION_FAILED;
    //             }
    //         }

    //         // Todo OK
    //         $this->conn->commit();
    //         return RECORD_CREATED_SUCCESSFULLY;
    //     } catch (Exception $e) {
    //         $this->conn->rollback();
    //         return RECORD_CREATION_FAILED;
    //     }
    // }
    public function createFormularioConPreguntas($nombreFormulario, $descripcion, $numeroPreguntas, $tasks)
    {
        try {
            $this->conn->begin_transaction();

            // 1) Insert formularios
            $sqlForm = "INSERT INTO formularios (nombre_formulario, descripcion, numero_preguntas, estado)
                    VALUES (?, ?, ?, 'A')";
            $stmtForm = $this->conn->prepare($sqlForm);
            $stmtForm->bind_param("ssi", $nombreFormulario, $descripcion, $numeroPreguntas);
            $stmtForm->execute();

            if ($stmtForm->affected_rows <= 0) {
                $this->conn->rollback(); // ✅ OBLIGATORIO
                return RECORD_CREATION_FAILED;
            }

            $idFormulario = $this->conn->insert_id;

            // 2) Insert preguntas_formulario
            $sqlPregunta = "INSERT INTO preguntas_formulario
                        (nombre_pregunta, descripcion, id_formulario, tipo, estado)
                        VALUES (?, ?, ?, ?, 'A')";
            $stmtPreg = $this->conn->prepare($sqlPregunta);

            // 3) Insert opciones (si cerrada)
            $sqlOpcion = "INSERT INTO opciones_pregunta (id_pregunta, opcion, orden, estado)
                      VALUES (?, ?, ?, 'A')";
            $stmtOpt = $this->conn->prepare($sqlOpcion);

            foreach ($tasks as $t) {
                $nombrePregunta = isset($t['name']) ? trim($t['name']) : '';
                $descPregunta   = isset($t['description']) ? trim($t['description']) : '';
                $tipo           = isset($t['type']) ? trim($t['type']) : 'abierta';

                if ($nombrePregunta === '') {
                    $this->conn->rollback();
                    return RECORD_CREATION_FAILED;
                }

                $stmtPreg->bind_param("ssis", $nombrePregunta, $descPregunta, $idFormulario, $tipo);
                $stmtPreg->execute();

                if ($stmtPreg->affected_rows <= 0) {
                    $this->conn->rollback();
                    return RECORD_CREATION_FAILED;
                }

                $idPregunta = $this->conn->insert_id;

                // Si es cerrada, guardar opciones
                if ($tipo === 'cerrada') {
                    $options = isset($t['options']) && is_array($t['options']) ? $t['options'] : [];
                    $options = array_values(array_filter(array_map('trim', $options)));

                    if (count($options) < 2) { // ✅ valida antes de insertar
                        $this->conn->rollback();
                        return RECORD_CREATION_FAILED;
                    }

                    $orden = 1;
                    foreach ($options as $op) {
                        $stmtOpt->bind_param("isi", $idPregunta, $op, $orden);
                        $stmtOpt->execute();

                        if ($stmtOpt->affected_rows <= 0) {
                            $this->conn->rollback();
                            return RECORD_CREATION_FAILED;
                        }

                        $orden++;
                    }
                }
            }

            $this->conn->commit(); // ✅ OBLIGATORIO
            return RECORD_CREATED_SUCCESSFULLY;
        } catch (Exception $e) {
            $this->conn->rollback(); // ✅ OBLIGATORIO
            return RECORD_CREATION_FAILED;
        }
    }



    // public function updateFormularioConPreguntas($idFormulario, $nombreFormulario, $descripcion, $numeroPreguntas, $tasks)
    // {
    //     try {
    //         // Iniciar transacción
    //         $this->conn->begin_transaction();

    //         // 1) Actualizar formulario
    //         $sqlForm = "UPDATE formularios 
    //                 SET nombre_formulario = ?, descripcion = ?, numero_preguntas = ?
    //                 WHERE id_formulario = ?";
    //         $stmtForm = $this->conn->prepare($sqlForm);
    //         $stmtForm->bind_param("ssii", $nombreFormulario, $descripcion, $numeroPreguntas, $idFormulario);
    //         $stmtForm->execute();

    //         if ($stmtForm->affected_rows < 0) { // <0 error en la query
    //             $this->conn->rollback();
    //             return RECORD_CREATION_FAILED;
    //         }

    //         // 2) Eliminar preguntas anteriores
    //         $sqlDel = "DELETE FROM preguntas_formulario WHERE id_formulario = ?";
    //         $stmtDel = $this->conn->prepare($sqlDel);
    //         $stmtDel->bind_param("i", $idFormulario);
    //         $stmtDel->execute();

    //         if ($stmtDel->affected_rows < 0) {
    //             $this->conn->rollback();
    //             return RECORD_CREATION_FAILED;
    //         }

    //         // 3) Insertar nuevas preguntas
    //         $sqlPregunta = "INSERT INTO preguntas_formulario 
    //             (nombre_pregunta, descripcion, foto, id_formulario, tipo, foto_requerida, estado)
    //             VALUES (?, ?, ?, ?, ?, ?, 'A')";
    //         $stmtPreg = $this->conn->prepare($sqlPregunta);

    //         foreach ($tasks as $t) {
    //             $nombrePregunta = isset($t['name']) ? trim($t['name']) : '';
    //             $descPregunta   = isset($t['description']) ? trim($t['description']) : '';
    //             $foto           = isset($t['image_url']) ? trim($t['image_url']) : '';
    //             $tipo           = isset($t['type']) ? trim($t['type']) : 'file';
    //             $fotoReq        = (isset($t['photos_required']) && $t['photos_required'] == 1) ? '1' : '0';

    //             if ($nombrePregunta === '') {
    //                 continue;
    //             }

    //             $stmtPreg->bind_param(
    //                 "sssiss",
    //                 $nombrePregunta,
    //                 $descPregunta,
    //                 $foto,
    //                 $idFormulario,
    //                 $tipo,
    //                 $fotoReq
    //             );

    //             $stmtPreg->execute();

    //             if ($stmtPreg->affected_rows <= 0) {
    //                 $this->conn->rollback();
    //                 return RECORD_CREATION_FAILED;
    //             }
    //         }

    //         // Todo OK
    //         $this->conn->commit();
    //         return RECORD_UPDATED_SUCCESSFULLY;
    //     } catch (Exception $e) {
    //         $this->conn->rollback
    //         return RECORD_CREATION_FAILED;
    //     }
    // }

    public function updateFormularioConPreguntas($idFormulario, $nombreFormulario, $descripcion, $numeroPreguntas, $tasks)
    {
        try {
            $this->conn->begin_transaction();

            // 1) Update formularios
            $sqlUp = "UPDATE formularios
              SET nombre_formulario=?, descripcion=?, numero_preguntas=?
              WHERE id_formulario=?";
            $stmtUp = $this->conn->prepare($sqlUp);
            $stmtUp->bind_param("ssii", $nombreFormulario, $descripcion, $numeroPreguntas, $idFormulario);
            $stmtUp->execute();

            // 2) Borrar preguntas antiguas (opciones se borran por FK CASCADE)
            $sqlDel = "DELETE FROM preguntas_formulario WHERE id_formulario=?";
            $stmtDel = $this->conn->prepare($sqlDel);
            $stmtDel->bind_param("i", $idFormulario);
            $stmtDel->execute();

            // 3) Insert preguntas nuevas
            $sqlPregunta = "INSERT INTO preguntas_formulario
      (nombre_pregunta, descripcion, id_formulario, tipo, estado)
      VALUES (?, ?, ?, ?, 'A')";
            $stmtPreg = $this->conn->prepare($sqlPregunta);

            $sqlOpcion = "INSERT INTO opciones_pregunta (id_pregunta, opcion, orden, estado)
                 VALUES (?, ?, ?, 'A')";
            $stmtOpt = $this->conn->prepare($sqlOpcion);

            foreach ($tasks as $t) {
                $nombrePregunta = isset($t['name']) ? trim($t['name']) : '';
                $descPregunta   = isset($t['description']) ? trim($t['description']) : '';
                $tipo           = isset($t['type']) ? trim($t['type']) : 'abierta';

                if ($nombrePregunta === '') continue;

                $stmtPreg->bind_param("ssis", $nombrePregunta, $descPregunta, $idFormulario, $tipo);
                $stmtPreg->execute();

                if ($stmtPreg->affected_rows <= 0) {
                    $this->conn->rollback();
                    return RECORD_UPDATE_FAILED;
                }

                $idPregunta = $this->conn->insert_id;

                if ($tipo === 'cerrada') {
                    $options = isset($t['options']) && is_array($t['options']) ? $t['options'] : [];
                    $orden = 1;

                    foreach ($options as $op) {
                        $op = trim($op);
                        if ($op === '') continue;

                        $stmtOpt->bind_param("isi", $idPregunta, $op, $orden);
                        $stmtOpt->execute();
                        $orden++;
                    }

                    if (($orden - 1) < 2) {
                        $this->conn->rollback();
                        return RECORD_UPDATE_FAILED;
                    }
                }
            }

            $this->conn->commit();
            return RECORD_CREATED_SUCCESSFULLY;
        } catch (Exception $e) {
            $this->conn->rollback();
            return RECORD_UPDATE_FAILED;
        }
    }


    public function createPlantillaCompleta($nombre, $id_plan, $nota, $hitos)
    {
        $nombre = utf8_encode($nombre);
        $nota   = utf8_encode($nota);

        try {
            $this->conn->begin_transaction();

            // 1) PLANTILLA
            $id_plantilla = $this->insertPlantilla($nombre, $id_plan, $nota);

            // 2) HITOS + 3) TAREAS
            foreach ($hitos as $h) {

                $hito_nombre = isset($h["name"]) ? utf8_encode($h["name"]) : "";
                $role        = isset($h["role"]) ? $h["role"] : "A"; // A=Admin / C=Chofer (como tú envías)
                $tareas      = isset($h["tareas"]) && is_array($h["tareas"]) ? $h["tareas"] : array();

                if ($hito_nombre == "") {
                    throw new Exception("El nombre del hito es obligatorio.");
                }

                // contador tareas (num_tareas)
                $num_tareas = count($tareas);

                $id_hito = $this->insertHitoPlantilla($id_plantilla, $hito_nombre, $num_tareas, $role);

                foreach ($tareas as $t) {

                    $tarea_nombre = isset($t["name"]) ? utf8_encode($t["name"]) : "";
                    $tipo         = isset($t["type"]) ? $t["type"] : "";
                    $tarea_nota   = isset($t["note"]) ? utf8_encode($t["note"]) : "";
                    $formulario   = isset($t["formulario"]) ? $t["formulario"] : "0";

                    if ($tarea_nombre == "" || $tipo == "" || $tipo == "0") {
                        throw new Exception("Existen tareas con nombre o tipo vacío.");
                    }

                    // // Si NO es Formulario (C) => formulario en 0
                    // if ($tipo != "C") {
                    //     $formulario = "0";
                    // } else {
                    //     // si es C, debe venir id_formulario
                    //     if ($formulario == "" || $formulario == "0") {
                    //         throw new Exception("Tipo Formulario requiere seleccionar un formulario.");
                    //     }
                    // }

                    $this->insertTareaPlantilla($id_hito, $tarea_nombre, $tipo, $tarea_nota, $formulario);
                }
            }

            $this->conn->commit();
            return array("status" => "ok", "id_plantilla" => $id_plantilla);
        } catch (Exception $e) {
            $this->conn->rollback();
            return array("status" => "error", "msg" => "Error al crear plantilla: " . $e->getMessage());
        }
    }

    private function insertPlantilla($nombre, $id_plan, $nota)
    {
        // Si NO tienes id_plan en tabla plantilla, elimina ese campo.
        // En tu screenshot de plantilla NO aparece id_plan. Si lo guardas en otra tabla, dime y lo ajusto.
        // Por ahora: lo guardo en "defecto" o no lo guardo.
        // ✅ RECOMENDADO: agregar columna id_plan en plantilla (INT) si vas a usar ese dato.

        $num_hito = 0; // lo actualizamos después si quieres; o lo pasamos en parámetro
        $imagen = "";
        $defecto = "";
        $validar_ruta = "0";

        // ⚠️ Si tu tabla plantilla NO tiene id_plan, comenta esa parte del query
        // y deja: INSERT INTO plantilla(nombre, num_hito, nota, imagen, estado, defecto, validar_ruta)
        // VALUES (?,?,?,?, 'A', ?, ?)

        $stmt = $this->conn->prepare("
        INSERT INTO plantilla(nombre, num_hito, nota, imagen, estado, defecto, validar_ruta, id_plan)
        VALUES(?, ?, ?, ?, 'A', ?, ?,?)
    ");

        $stmt->bind_param("sissssi", $nombre, $num_hito, $nota, $imagen, $defecto, $validar_ruta, $id_plan);

        $ok = $stmt->execute();
        if (!$ok) {
            throw new Exception("No se pudo insertar plantilla.");
        }

        return $this->conn->insert_id;
    }


    public function getPlantillaCompletaById($id_plantilla)
    {
        $stmt = $this->conn->prepare("SELECT * FROM plantilla WHERE id_plantilla = ? AND estado = 'A'");
        $stmt->bind_param("i", $id_plantilla);
        $stmt->execute();
        $res = $stmt->get_result();
        $p = $res->fetch_assoc();
        if (!$p) return null;

        // HITOS
        $stmtH = $this->conn->prepare("SELECT * FROM hitoPlantilla WHERE id_plantilla = ? AND estado = 'A' ORDER BY id_hitoPlantilla ASC");
        $stmtH->bind_param("i", $id_plantilla);
        $stmtH->execute();
        $resH = $stmtH->get_result();

        $hitos = [];
        while ($h = $resH->fetch_assoc()) {
            // TAREAS
            $stmtT = $this->conn->prepare("SELECT * FROM tareaPlantilla WHERE id_hitoPlantilla = ? AND estado = 'A' ORDER BY id_tareaPlantilla ASC");
            $stmtT->bind_param("i", $h["id_hitoPlantilla"]);
            $stmtT->execute();
            $resT = $stmtT->get_result();

            $tareas = [];
            while ($t = $resT->fetch_assoc()) {
                $tareas[] = [
                    "name" => utf8_decode($t["nombre"]),
                    "type" => $t["tipo"],
                    "note" => utf8_decode($t["nota"]),
                    "formulario" => $t["formulario"] ?? "0"
                ];
            }

            $hitos[] = [
                "id_hitoPlantilla" => $h["id_hitoPlantilla"],
                "name" => utf8_decode($h["nombre"]),
                "role" => $h["rol"] ?? "A", // ✅ A=Admin, C=Chofer (ajusta según tu DB)
                "num_tareas" => $h["num_tareas"],
                "tareas" => $tareas
            ];
        }

        return [
            "id_plantilla" => $p["id_plantilla"],
            "nombre" => utf8_decode($p["nombre"]),
            "id_plan" => $p["id_plan"],
            "nota" => utf8_decode($p["nota"]),
            "hitos" => $hitos
        ];
    }

    public function updatePlantillaCompleta($id_plantilla, $nombre, $id_plan, $nota, $hitos)
    {
        $nombre = utf8_encode($nombre);
        $nota   = utf8_encode($nota);

        try {
            $this->conn->begin_transaction();

            // 1) update plantilla
            $stmt = $this->conn->prepare("UPDATE plantilla SET nombre=?, id_plan=?, nota=? WHERE id_plantilla=?");
            $stmt->bind_param("sisi", $nombre, $id_plan, $nota, $id_plantilla);
            $stmt->execute();

            // 2) inactivar hitos + tareas anteriores
            $this->conn->query("UPDATE hitoPlantilla SET estado='E' WHERE id_plantilla=" . (int)$id_plantilla);

            // inactivar tareas por hitos de la plantilla
            $stmtH = $this->conn->prepare("SELECT id_hitoPlantilla FROM hitoPlantilla WHERE id_plantilla=?");
            $stmtH->bind_param("i", $id_plantilla);
            $stmtH->execute();
            $resH = $stmtH->get_result();
            while ($r = $resH->fetch_assoc()) {
                $this->conn->query("UPDATE tareaPlantilla SET estado='E' WHERE id_hitoPlantilla=" . (int)$r["id_hitoPlantilla"]);
            }

            // 3) reinsertar hitos+tareas
            foreach ($hitos as $h) {
                $hito_nombre = isset($h["name"]) ? utf8_encode($h["name"]) : "";
                $role        = isset($h["role"]) ? $h["role"] : "A";
                $tareas      = isset($h["tareas"]) && is_array($h["tareas"]) ? $h["tareas"] : [];

                if ($hito_nombre == "") throw new Exception("El nombre del hito es obligatorio.");

                $num_tareas = count($tareas);
                $id_hito = $this->insertHitoPlantilla($id_plantilla, $hito_nombre, $num_tareas, $role);

                foreach ($tareas as $t) {
                    $tarea_nombre = isset($t["name"]) ? utf8_encode($t["name"]) : "";
                    $tipo         = isset($t["type"]) ? $t["type"] : "";
                    $tarea_nota   = isset($t["note"]) ? utf8_encode($t["note"]) : "";
                    $formulario   = isset($t["formulario"]) ? $t["formulario"] : "0";

                    if ($tarea_nombre == "" || $tipo == "" || $tipo == "0") {
                        throw new Exception("Existen tareas con nombre o tipo vacío.");
                    }

                    if ($tipo == "C" && ($formulario == "" || $formulario == "0")) {
                        throw new Exception("Tipo Formulario requiere seleccionar un formulario.");
                    }

                    $this->insertTareaPlantilla($id_hito, $tarea_nombre, $tipo, $tarea_nota, $formulario);
                }
            }

            $this->conn->commit();
            return ["status" => "ok"];
        } catch (Exception $e) {
            $this->conn->rollback();
            return ["status" => "error", "msg" => "Error al actualizar plantilla: " . $e->getMessage()];
        }
    }


    private function insertHitoPlantilla($id_plantilla, $nombre, $num_tareas, $role)
    {
        $nota = "";     // si luego quieres nota por hito
        $manager = "";  // si luego quieres manager
        $aux = $role;   // A o C
        $aux_2 = "false";
        $id_correo = 0;

        $stmt = $this->conn->prepare("
        INSERT INTO hitoPlantilla(nombre, num_tareas, nota, manager, estado, id_plantilla, aux, id_correo, aux_2)
        VALUES(?, ?, ?, ?, 'A', ?, ?, ?, ?)
    ");

        $stmt->bind_param("sissisis", $nombre, $num_tareas, $nota, $manager, $id_plantilla, $aux, $id_correo, $aux_2);

        $ok = $stmt->execute();
        if (!$ok) {
            throw new Exception("No se pudo insertar hito.");
        }

        return $this->conn->insert_id;
    }

    private function insertTareaPlantilla($id_hitoPlantilla, $nombre, $tipo, $nota, $formulario)
    {
        $valor = ""; // si quieres guardar algo luego

        $stmt = $this->conn->prepare("
        INSERT INTO tareaPlantilla(nombre, valor, tipo, nota, estado, id_hitoPlantilla, formulario)
        VALUES(?, ?, ?, ?, 'A', ?, ?)
    ");

        $stmt->bind_param("ssssii", $nombre, $valor, $tipo, $nota, $id_hitoPlantilla, $formulario);

        $ok = $stmt->execute();
        if (!$ok) {
            throw new Exception("No se pudo insertar tarea.");
        }

        return $this->conn->insert_id;
    }

    public function getPlantillaByIdPlan($id_plan)
    {
        $stmt = $this->conn->prepare("
        SELECT id_plantilla
        FROM plantilla
        WHERE id_plan = ? AND estado = 'A'
        LIMIT 1
    ");
        $stmt->bind_param("i", $id_plan);
        $stmt->execute();
        $res = $stmt->get_result();

        $row = $res->fetch_assoc();
        return $row ? (int)$row["id_plantilla"] : null;
    }

    public function getHitosByPlantilla($id)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * from hitoPlantilla WHERE id_plantilla = ? AND estado = 'A' ORDER BY id_hitoPlantilla ASC");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $row["nombre"] = utf8_decode($row["nombre"]);
            $row["tareasHito"] = $this->getTarea($row["id_hitoPlantilla"]);
            $response[] = $row;
        }
        return $response;
    }

    public function getTarea($id_hitoPlantilla)
    {
        $response = [];
        $stmt = $this->conn->prepare("SELECT * FROM tareaPlantilla WHERE id_hitoPlantilla = ?");
        $stmt->bind_param("i", $id_hitoPlantilla);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $res = []; // ✅ MUY IMPORTANTE reiniciar en cada vuelta

            $res["id_tareaPlantilla"] = (int)$row["id_tareaPlantilla"];
            $res["nombre"] = $row["nombre"]; // ✅ NO utf8_decode
            $res["nota"]   = $row["nota"];   // ✅ NO utf8_decode
            $res["valor"]  = $row["valor"];
            $res["tipo"]   = $row["tipo"];
            $res["formulario"] = $row["formulario"] ?? null; // id del formulario si aplica

            $response[] = $res;
        }

        $stmt->close();
        return $response;
    }


    /* LISTAR TAREAS POR HITOS */
    public function getTareasByHito($id)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * from tareaPlantilla WHERE id_hitoPlantilla = ? AND estado = 'A' ORDER BY id_tareaPlantilla ASC");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $row["nombre"] = utf8_decode($row["nombre"]);
            $row["nota"] = utf8_decode($row["nota"]);
            $response[] = $row;
        }
        return $response;
    }

    public function getFormularios()
    {

        $response = array();
        $stmt = $this->conn->prepare("SELECT * from formularios WHERE estado = 'A' order by id_formulario;");
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $row["preguntas_formulario"] = $this->getPreguntasByFormulario($row["id_formulario"]);
            $response[] = $row;
        }
        return $response;
    }

    public function getPreguntasByFormulario($id_formulario)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM preguntas_formulario WHERE id_formulario = ? AND estado = 'A' order by id_pregunta");
        $stmt->bind_param("s", $id_formulario);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            // $res = $this->getPreguntaById($row["id_pregunta"]);
            // if ($res == RECORD_DOES_NOT_EXIST) continue;
            // else $response[] = $row;
        }
        return $response;
    }

    public function getPreguntaById($id_pregunta)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * from preguntas WHERE id_pregunta = ?");
        $stmt->bind_param("s", $id_pregunta);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $row["opciones"] = $this->getOpcionesByPregunta($row["id_pregunta"]);
            return $row;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getOpcionesByPregunta($id_pregunta)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM opciones_pregunta WHERE estado = 'A' and id_pregunta = '$id_pregunta'");
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            //$row["categorias"] = $this->gatProductoCategorias($row["id_producto"], true);
            $response[] = $row;
        }
        return $response;
    }


    public function crearCita(
        $id_cliente,
        $id_taller,
        $id_vehiculo,
        $id_plan,
        $fecha,
        $hora,
        $motivo_cita,
        $direccion = '',
        $id_asistente = null,
        $id_conductor = null
    ) {
        //Nota: ajusta el nombre de tu conexión si no es $this->conn
        $sql = "INSERT INTO citas
        (id_cliente, id_taller, id_vehiculo, id_asistente, id_conductor, id_plan,
         direccion, fecha, hora, status, motivo_cita,
         revisado, enTaller, estado, coffe, sugar, fecha_creacion)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'AGENDADO', ?, 0, 0, 'A', 'NO', 'NO', NOW())";

        if (!$stmt = $this->conn->prepare($sql)) {
            return false;
        }

        //Tipos: i=int, s=string
        $stmt->bind_param(
            "iiiiisssss",
            $id_cliente,
            $id_taller,
            $id_vehiculo,
            $id_asistente,
            $id_conductor,
            $id_plan,
            $direccion,
            $fecha,
            $hora,
            $motivo_cita
        );

        if (!$stmt->execute()) {
            $stmt->close();
            return false;
        }

        $id_cita = $stmt->insert_id;
        $stmt->close();

        return $id_cita; // <- lo usaremos como $id_cita
    }

    public function crearProyectoGuia($id_plantilla, $id_guia)
    {
        $fecha_finalizacion = date("Y-m-d");
        $fecha_estimada     = date("Y-m-d");

        $stmt = $this->conn->prepare("
        INSERT INTO proyecto (id_plantilla, porcentaje, id_guias, estado, fecha_finalizacion, fecha_estimada)
        VALUES (?, '0', ?, 'A', ?, ?)
    ");

        // id_plantilla y id_guias en tu tabla se ven como varchar/int, pero esto funciona:
        $stmt->bind_param("siss", $id_plantilla, $id_guia, $fecha_finalizacion, $fecha_estimada);

        $ok = $stmt->execute();
        $id_proyecto = $ok ? $this->conn->insert_id : 0;  // 👈 AHORA SÍ (DESPUÉS de execute)

        if (!$ok) {
            // Debug rápido (quítalo luego)
            error_log("crearProyectoGuia ERROR: " . $stmt->error);
        }

        $stmt->close();
        return $id_proyecto;
    }


    public function setHito($nombre, $num_tareas, $id_proyecto, $manager, $aux, $id_correo)
    {
        $sql = "INSERT INTO hito
        (nombre, num_tarea, estado, fecha_creacion, fecha_finalizacion, fecha_estimada, updated_at, nota, id_proyecto, manager, aux, id_correo)
        VALUES (?, ?, 'A', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, '', ?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            error_log("setHito PREPARE: " . $this->conn->error);
            return 0;
        }

        // num_tarea y id_proyecto e id_correo son int
        $stmt->bind_param("siissi", $nombre, $num_tareas, $id_proyecto, $manager, $aux, $id_correo);

        $ok = $stmt->execute();
        if (!$ok) {
            error_log("setHito EXECUTE: " . $stmt->error);
            $stmt->close();
            return 0;
        }

        $idHito = (int)$stmt->insert_id;   // ✅ ID REAL DEL HITO
        $stmt->close();
        return $idHito;
    }



    // public function getTarea($id_hitoPlantilla)
    // {
    //     $response = array();
    //     $stmt = $this->conn->prepare("SELECT * FROM tareaPlantilla p WHERE p.id_hitoPlantilla = ?;");
    //     $stmt->bind_param("s", $id_hitoPlantilla);
    //     $stmt->execute();
    //     $result = $stmt->get_result();
    //     while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
    //         $res["id_tareaPlantilla"] = $row["id_tareaPlantilla"];
    //         $res["nombre"] = $row["nombre"];
    //         $res["valor"] = $row["valor"];
    //         $res["tipo"] = $row["tipo"];
    //         $response[] = $res;
    //     }
    //     return $response;
    // }

    public function setTarea($nombre, $valor, $tipo, $nota, $formulario, $idHito)
    {
        $out = [
            "ok" => false,
            "id_tarea" => 0,
            "errno" => null,
            "error_sql" => null,
            "sqlstate" => null
        ];

        $sql = "
        INSERT INTO tarea
        (nombre, valor, tipo, estado, nota, fecha_creacion, fecha_finalizacion, fecha_estimada, updated_at, id_hito, formulario)
        VALUES(?, ?, ?, 'A', ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, ?, ?)
    ";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            $out["errno"] = $this->conn->errno;
            $out["error_sql"] = "PREPARE FAILED: " . $this->conn->error;
            error_log("setTarea ERROR: " . $out["error_sql"]);
            return $out;
        }

        $nombre = (string)($nombre ?? '');
        $valor  = (string)($valor ?? '');
        $tipo   = (string)($tipo ?? '');
        $nota   = (string)($nota ?? '');
        $idHito = (int)($idHito ?? 0);
        $formulario = ($formulario === null || $formulario === '') ? null : (string)$formulario;

        // ✅ 6 params: nombre, valor, tipo, nota, id_hito, formulario
        // id_hito es int => "i"
        // formulario es varchar nullable => "s" y le pasas null si no hay
        if (!$stmt->bind_param("ssssis", $nombre, $valor, $tipo, $nota, $idHito, $formulario)) {
            $out["errno"] = $stmt->errno;
            $out["error_sql"] = "BIND FAILED: " . $stmt->error;
            error_log("setTarea ERROR: " . $out["error_sql"]);
            $stmt->close();
            return $out;
        }

        $ok = $stmt->execute();
        if (!$ok) {
            $out["errno"] = $stmt->errno;
            $out["sqlstate"] = $stmt->sqlstate;
            $out["error_sql"] = "EXECUTE FAILED: " . $stmt->error;
            error_log("setTarea ERROR: " . $out["error_sql"]);
            $stmt->close();
            return $out;
        }

        $out["ok"] = true;
        $out["id_tarea"] = (int)$this->conn->insert_id;
        $stmt->close();
        return $out;
    }


    public function getVehiculoByIdCliente($id_cliente)
    {
        $response = array();
        $stmt = $this->conn->prepare(" SELECT * FROM vehiculos where estado = 'A' and id_cliente = ?");
        $stmt->bind_param("s", $id_cliente);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $row["modelo"] = $this->getModeloByIdVehiculo($row["modelo"]);
            $row["marca"] = $this->getMarcaByIdVehiculo($row["marca"]);
            $row["blindaje"] = $this->getTipoBlindajeByIdVehiculo($row["nivel_blindaje"]);

            $response[] = $row;
        }
        return $response;
    }

    public function getModeloByIdVehiculo($id_modelo)
    {
        $response = array();
        $stmt = $this->conn->prepare(" SELECT * FROM modelo_vehiculo where estado = 'A' and id = ?");
        $stmt->bind_param("s", $id_modelo);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = $row;
        }
        return $response;
    }

    public function getMarcaByIdVehiculo($id_marca)
    {
        $response = array();
        $stmt = $this->conn->prepare(" SELECT * FROM marca_vehiculo where estado = 'A' and id = ?");
        $stmt->bind_param("s", $id_marca);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = $row;
        }
        return $response;
    }

    public function getTipoBlindajeByIdVehiculo($id_marca)
    {
        $response = array();
        $stmt = $this->conn->prepare(" SELECT * FROM tipo_blindaje where estado = 'A' and id_blindaje = ?");
        $stmt->bind_param("s", $id_marca);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = $row;
        }
        return $response;
    }


    public function getTalleresAll()
    {
        $response = array();
        $stmt = $this->conn->prepare(" SELECT * FROM talleres where estado = 'A'");
        // $stmt->bind_param("s", $nombre);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {

            $response[] = $row;
        }
        return $response;
    }

    public function getPlanAll()
    {
        $response = array();
        $stmt = $this->conn->prepare(" SELECT * FROM planes_mantenimiento where estado = 'A'");
        // $stmt->bind_param("s", $nombre);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {

            $response[] = $row;
        }
        return $response;
    }


    public function getCitasAll()
    {
        $response = array();
        $stmt = $this->conn->prepare(" SELECT * FROM citas where estado = 'A'");
        // $stmt->bind_param("s", $nombre);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $row["vehiculo"] = $this->getVehiculosByIdCita($row["id_vehiculo"]);
            $row["cliente"] = $this->getClienteById2($row["id_cliente"]);
            $row["taller"] = $this->getTallerByIdCita($row["id_taller"]);
            $row["planes"] = $this->getPlanesByIdCita($row["id_plan"]);
            $response[] = $row;
        }
        return $response;
    }

    public function getVehiculosByIdCita($id_vehiculo)
    {
        $response = array();
        $stmt = $this->conn->prepare(" SELECT * FROM vehiculos where estado = 'A' and id_vehiculo = ?");
        $stmt->bind_param("s", $id_vehiculo);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $row["modelo"] = $this->getModeloByIdVehiculo($row["modelo"]);
            $row["marca"] = $this->getMarcaByIdVehiculo($row["marca"]);
            $row["blindaje"] = $this->getTipoBlindajeByIdVehiculo($row["nivel_blindaje"]);

            $response[] = $row;
        }
        return $response;
    }

    public function getClienteById2($id)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM clientes WHERE id_cliente=? ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = $row;
        }
        return $response;
    }

    public function getTallerByIdCita($id_taller)
    {
        $response = array();
        $stmt = $this->conn->prepare(" SELECT * FROM talleres where estado = 'A' and id_taller = ?");
        $stmt->bind_param("s", $id_taller);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = $row;
        }
        return $response;
    }

    public function getPlanesByIdCita($id_plan)
    {
        $response = array();
        $stmt = $this->conn->prepare(" SELECT * FROM planes_mantenimiento where estado = 'A' and id_plan = ?");
        $stmt->bind_param("s", $id_plan);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = $row;
        }
        return $response;
    }

    public function obtenerProjectsTracker($dateStart, $dateEnd)
    {
        $response = array();

        $stmt = $this->conn->prepare("SELECT p.* FROM proyecto p 
        INNER JOIN citas g ON g.id_citas = p.id_guias 
        INNER JOIN plantilla p2 ON p2.id_plantilla = p.id_plantilla WHERE g.estado = 'A' and p2.estado = 'A' 
        and p.estado != 'E' and DATE(p.created_at) BETWEEN '$dateStart' and '$dateEnd' ORDER BY created_at DESC");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {

            $response[] = array(
                'id_proyecto' => $row['id_proyecto'],
                'id_plantilla' => $row['id_plantilla'],
                'projectName' => $row['projectName'],
                'projectManager' => $row['projectManager'],
                'num_hito' => $row['num_hito'],
                'porcentaje' => $row['porcentaje'],
                'nota' => $row['nota'],
                'imagen' => $row['imagen'],
                'estado' => $row['estado'],
                'fecha_creacion' => $row['fecha_creacion'],
                'fecha_finalizacion' => $row['fecha_finalizacion'],
                'fecha_estimada' => $row['fecha_estimada'],
                'updated_at' => $row['updated_at'],
                'id_leads' => $row['id_guias'],
                'created_at' => $row['created_at'],
                'info_lead' => $this->getCitasByIdCita($row['id_guias']),
                'plantilla' => $this->obtenerPlantillaNombre($row['id_plantilla']),
                //'hitos' => $this->getHito($row["id_proyecto"])

            );
        }

        return $response;
    }

    public function getCitasByIdCita($id_cita)
    {
        $response = array();
        $stmt = $this->conn->prepare(" SELECT * FROM citas where estado = 'A' and id_citas = ?");
        $stmt->bind_param("s", $id_cita);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $row["vehiculo"] = $this->getVehiculosByIdCita($row["id_vehiculo"]);
            $row["cliente"] = $this->getClienteById2($row["id_cliente"]);
            $row["taller"] = $this->getTallerByIdCita($row["id_taller"]);
            $row["planes"] = $this->getPlanesByIdCita($row["id_plan"]);
            $response[] = $row;
        }
        return $response;
    }

    public function obtenerPlantillaNombre($id_plantilla)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * from plantilla WHERE id_plantilla = ? ");
        $stmt->bind_param("i", $id_plantilla);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = $row;
        }
        return $response;
    }
    public function getHito($id_proyecto)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM hito WHERE id_proyecto = ?;");
        $stmt->bind_param("s", $id_proyecto);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $row["nombre"] = utf8_decode($row["nombre"]);
            $response[] = $row;
        }
        return $response;
    }

    public function getTemplatesG($tipo)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * from plantilla where estado ='A' and validar_ruta = '$tipo' ORDER BY fecha_creacion ASC");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = array(
                'id_plantilla' => $row['id_plantilla'],
                'nombre' => utf8_decode($row['nombre']),
                'num_hito' => $row['num_hito'],
                'imagen' => $row['imagen'],
                'nota' => $row['nota'],
                'estado' => $row['estado'],
                'defecto' => $row['defecto'],
                'fecha_creacion' => $row['fecha_creacion'],
            );
        }
        return $response;
    }

    public function getTemplates()
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * from plantilla where estado ='A' ORDER BY fecha_creacion ASC ");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = array(
                'id_plantilla' => $row['id_plantilla'],
                'nombre' => utf8_decode($row['nombre']),
                'num_hito' => $row['num_hito'],
                'imagen' => $row['imagen'],
                'nota' => $row['nota'],
                'estado' => $row['estado'],
                'defecto' => $row['defecto'],
                'fecha_creacion' => $row['fecha_creacion'],
            );
        }
        return $response;
    }

    public function getTemplateById($id_plantilla, $date_start, $date_end)
    {
        $response = array();
        $stmt = $this->conn->prepare(" SELECT * FROM hitoPlantilla hp 
                                        WHERE hp.id_plantilla = '$id_plantilla' and hp.estado != 'E' ORDER BY hp.fecha_creacion ASC");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $row["nombre"] = utf8_decode($row["nombre"]);
            $row["listProject"] = $this->getProjectById($id_plantilla, $row["nombre"], $date_start, $date_end);
            $response[] = $row;
        }
        return $response;
    }

    public function getProjectById($id_plantilla, $nombrehito, $date_start, $date_end)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT p.id_proyecto FROM proyecto p  
                                        WHERE p.id_plantilla = ? and DATE(p.created_at) BETWEEN ? and ? and p.estado != 'E' order by p.id_proyecto asc");
        $stmt->bind_param("sss", $id_plantilla, $date_start, $date_end);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            if (is_array($this->getTaskById($row["id_proyecto"], $nombrehito)) && !empty($this->getTaskById($row["id_proyecto"], $nombrehito))) {
                $row["proyectosTask"] = $this->getTaskById($row["id_proyecto"], $nombrehito)[0];
                $response[] = $row;
            }
        }
        return $response;
    }

    public function getTaskById($id_proyecto, $nombrehito)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT p.id_proyecto, h.nombre, t.estado, h.id_hito FROM tarea t 
                                        INNER JOIN hito h 
                                        ON h.id_hito = t.id_hito 
                                        INNER JOIN proyecto p 
                                        ON p.id_proyecto = h.id_proyecto 
                                        WHERE h.id_proyecto = ? and t.estado = 'A' order by t.id_tarea asc limit 1");
        $stmt->bind_param("s", $id_proyecto);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = $row;
        }
        return $response;
    }

    public function getHitosByProjectKanban($id_proyecto)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_hito, nombre, num_tarea, date_format(fecha_creacion, '%m/%d/%Y') as fecha_creacion, date_format(fecha_finalizacion, '%m/%d/%Y') as fecha_finalizacion, date_format(fecha_estimada, '%m/%d/%Y') as fecha_estimada, nota, estado, manager, aux, id_correo, aux_2 from hito WHERE id_proyecto = ? AND estado in ('A', 'C')");
        $stmt->bind_param("i", $id_proyecto);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {



            $response[] = array(
                'id_hito' => $row['id_hito'],
                'nombre' => $row['nombre'],
                'num_tarea' => $row['num_tarea'],
                'fecha_creacion' => $row['fecha_creacion'],
                'fecha_finalizacion' => $row['fecha_finalizacion'],
                'fecha_estimada' => $row['fecha_estimada'],
                'nota' => $row['nota'],
                'estado' => $row['estado'],
                'manager' => $row['manager'],
                'aux' => $row['aux'],
                'id_correo' => $row['id_correo'],
                'aux_2' => $row['aux_2'],
            );
        }
        return $response;
    }

    public function validaProjectXid_proyecto($id_proyecto)
    {

        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM proyecto p WHERE p.id_proyecto = ?");
        $stmt->bind_param("s", $id_proyecto);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $date = new DateTime($row["updated_at"]);
            $row["fecha_actualizada"] = $date->format('d M Y H:i:s');
            $response[] = $row;
        }
        return $response;
    }

    public function getFilesSurvey($id_proyecto)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM image_closer_data WHERE id_proyecto = ? AND status = 'A' ");
        $stmt->bind_param("i", $id_proyecto);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = $row;
        }
        $stmt->close();
        return $response;
    }

    public function getCitasProyectoById($id_proyecto)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT g.* FROM citas g 
              WHERE g.estado = 'A' and g.id_citas = (SELECT p.id_guias FROM proyecto p WHERE p.id_proyecto = ?) ORDER BY g.fecha_creacion DESC");
        $stmt->bind_param("s", $id_proyecto);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $row["vehiculo"] = $this->getVehiculosByIdCita($row["id_vehiculo"]);
            $row["cliente"] = $this->getClienteById($row["id_cliente"]);
            $row["taller"] = $this->getTallerByIdCita($row["id_taller"]);
            $row["planes"] = $this->getPlanesByIdCita($row["id_plan"]);
            $response[] = $row;
        }
        return $response;
    }

    public function getHitoPorcentaje($id_hito)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT( (SELECT count(*) FROM tarea WHERE estado IN('C') AND id_hito = ?) / (SELECT count(*) FROM tarea WHERE estado IN('C','A') AND id_hito = ?)) *100  AS porcentaje FROM DUAL;");
        $stmt->bind_param("ss", $id_hito, $id_hito);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $res["porcentaje"]            = $row["porcentaje"];
            $response[] = $res;
        }
        return $response;
    }

    public function getHitosByProject($id_proyecto)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT id_hito, nombre, num_tarea, date_format(fecha_creacion, '%m/%d/%Y') as fecha_creacion, date_format(fecha_finalizacion, '%m/%d/%Y') as fecha_finalizacion, date_format(fecha_estimada, '%m/%d/%Y') as fecha_estimada, nota, estado, manager, aux, id_correo, aux_2 from hito WHERE id_proyecto = ? AND estado in ('A', 'C')");
        $stmt->bind_param("i", $id_proyecto);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {

            $response[] = array(
                'id_hito' => $row['id_hito'],
                'nombre' => $row['nombre'],
                'num_tarea' => $row['num_tarea'],
                'fecha_creacion' => $row['fecha_creacion'],
                'fecha_finalizacion' => $row['fecha_finalizacion'],
                'fecha_estimada' => $row['fecha_estimada'],
                'nota' => $row['nota'],
                'estado' => $row['estado'],
                'manager' => $row['manager'],
                'aux' => $row['aux'],
                'id_correo' => $row['id_correo'],
                'aux_2' => $row['aux_2'],
                'tareas' => $this->getTareasByHito2($row["id_hito"]),
            );
        }
        return $response;
    }

    public function getTareasByHito2($id)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * from tarea WHERE id_hito = ? AND estado IN ('A', 'C') ORDER BY id_tarea ASC");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = $row;
        }
        return $response;
    }
    public function getTareaByTareas($id_proyecto)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT t.* FROM tarea t 
                                               INNER JOIN hito h
                                               ON h.id_hito = t.id_hito WHERE h.id_proyecto = '$id_proyecto' and t.estado != 'E'");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = $row;
        }
        return $response;
    }

    public function dropKanban($idhito, $nombrehitoDestino, $id_proyecto, $totalPorcentaje)
    {
        $id_hitoNext = $this->getHitoByIdProject($nombrehitoDestino, $id_proyecto);

        $numC = intval($id_hitoNext) - intval($idhito);

        $listIdHito = $this->getListIdHitoByIdProject($idhito, $id_hitoNext, $id_proyecto, $numC);

        if ($numC < 0) {

            foreach ($listIdHito as $id_hito) {
                $this->updateNoTask2($id_hito);
                $proyecto = $this->getProyectoByIdPorcentaje($id_proyecto)[0];
                $porcentaje = doubleval($proyecto["porcentaje"]) - doubleval($totalPorcentaje);

                if ($porcentaje < 0) {
                    $porcentaje = 0;
                }

                $this->updatePorcentajeProyecto($id_proyecto, $porcentaje);
            }
        } else {
            foreach ($listIdHito as $id_hito) {
                $this->updateNoTask($id_hito);

                $proyecto = $this->getProyectoByIdPorcentaje($id_proyecto)[0];
                $porcentaje = doubleval($proyecto["porcentaje"]) + doubleval($totalPorcentaje);
                $this->updatePorcentajeProyecto($id_proyecto, $porcentaje);
            }
        }
    }

    public function updateNoTask2($id_tarea)
    {
        $stmt2 = $this->conn->prepare("UPDATE tarea SET estado = 'A', valor = '' WHERE id_tarea=?;");
        $stmt2->bind_param("i", $id_tarea);
        $result2 = $stmt2->execute();
        $stmt2->close();

        if ($result2) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function updatePorcentajeProyecto($id_proyecto, $porcentaje)
    {
        $response = array();
        $stmt = $this->conn->prepare("UPDATE proyecto set porcentaje = ? WHERE id_proyecto = ? ");
        $stmt->bind_param("ss", $porcentaje, $id_proyecto);
        $result = $stmt->execute();
        $stmt->close();

        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_UPDATED_FAILED;
        }
    }
    public function getProyectoByIdPorcentaje($id_proyecto)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM proyecto p WHERE estado = 'A' and id_proyecto = ?");
        $stmt->bind_param("s", $id_proyecto);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = $row;
            return $response;
        } else return RECORD_DOES_NOT_EXIST;
    }

    public function getHitoByIdProject($nombre, $id_proyecto)
    {
        $response = array();
        $stmt = $this->conn->prepare("select id_hito from hito h where h.id_proyecto = ? and h.nombre = ? and h.estado = 'A' ORDER BY h.updated_at DESC");
        $stmt->bind_param("ss", $id_proyecto, $nombre);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            return $row["id_hito"];
        }
    }

    public function getListIdHitoByIdProject($id_hito, $id_hitoNext, $id_proyecto, $numC)
    {


        if ($numC < 0) {
            $response = array();
            $stmt = $this->conn->prepare("select t.id_tarea from tarea t INNER JOIN hito h ON h.id_hito = t.id_hito where h.id_proyecto = ? and h.estado = 'A' and t.estado = 'C' and (h.id_hito < ? and h.id_hito >= ?) ORDER BY h.updated_at DESC");
            $stmt->bind_param("sss", $id_proyecto, $id_hito, $id_hitoNext);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
                $response[] = $row["id_tarea"];
            }
            return $response;
        } else {
            $response = array();
            $stmt = $this->conn->prepare("select t.id_tarea from tarea t INNER JOIN hito h ON h.id_hito = t.id_hito where h.id_proyecto = ? and h.estado = 'A' and t.estado = 'A' and (h.id_hito >= ? and h.id_hito < ?) ORDER BY h.updated_at DESC");
            $stmt->bind_param("sss", $id_proyecto, $id_hito, $id_hitoNext);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
                $response[] = $row["id_tarea"];
            }
            return $response;
        }
    }

    public function updateNoTask($id_tarea)
    {

        $stmt2 = $this->conn->prepare("UPDATE tarea SET estado = 'C' WHERE id_tarea=?;");
        $stmt2->bind_param("i", $id_tarea);
        $result2 = $stmt2->execute();
        $stmt2->close();

        if ($result2) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function getImagenesTarea($id_tarea)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM image_tarea where id_tarea = ? and status='A' ");
        $stmt->bind_param("i", $id_tarea);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
                $response[] = $row;
            }
            return $response;
        } else {
            return '';
        }
    }

    public function geTareasByHitos($id_hito)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * from tarea WHERE id_hito = ?");
        $stmt->bind_param("i", $id_hito);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $response[] = array(
                'id_tarea' => $row['id_tarea'],
                'nombre' => utf8_decode($row['nombre']),
                'valor' => $row['valor'],
                'tipo' => $row['tipo'],
                'fecha_creacion' => $row['fecha_creacion'],
                'fecha_finalizacion' => $row['fecha_finalizacion'],
                'fecha_estimada' => $row['fecha_estimada'],
                'nota' => utf8_decode($row['nota']),
                'estado' => $row['estado'],
                'id_hito' => $row['id_hito'],
                'imagenes' => $this->getImagenesTarea($row["id_tarea"]),
                'hito' => $this->getHitoById($row["id_hito"])[0],
            );
        }
        return $response;
    }

    public function getHitoById($id_hito)
    {
        $response = array();
        $stmt = $this->conn->prepare("SELECT * FROM hito WHERE id_hito=? ");
        $stmt->bind_param("i", $id_hito);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
            $row["proyecto"] = $this->getCitasProyectoById($row["id_proyecto"])[0];
            $response[] = $row;
        }
        return $response;
    }

    public function guardarTarea($id_tarea, $valor, $id_hito, $totalPorcentaje, $id_proyecto)
    {
        date_default_timezone_set('America/Bogota');
        $fecha = date('Y-m-d H:i:s', time());
        $fecha_final = date('Y-m-d', time());
        $response = array();
        $stmt = $this->conn->prepare("UPDATE tarea SET valor = ?, estado = 'C' WHERE id_tarea = ?");
        $stmt->bind_param("si", $valor, $id_tarea);
        $result = $stmt->execute();
        $stmt->close();
        if ($result) {
            $proyecto = $this->getProyectoByIdPorcentaje($id_proyecto)[0];
            $porcentaje = doubleval($proyecto["porcentaje"]) + doubleval($totalPorcentaje);
            $this->updatePorcentajeProyecto($id_proyecto, $porcentaje);

            //if($id_hito_sgt){
            $porcentajeHito = $this->getHitoPorcentaje($id_hito);
            if (intval($porcentajeHito[0]["porcentaje"]) == 100) {

                $stm = $this->conn->prepare("UPDATE hito SET fecha_finalizacion = ? WHERE id_hito = ?");
                $stm->bind_param("si", $fecha_final, $id_hito);
                $resul = $stm->execute();
                $stm->close();
            }

            return TRUE;
        } else {
            return FALSE;
        }
    }

    public function updateTaskImage($imagen, $id_tarea)
    {

        $stmt = $this->conn->prepare("INSERT INTO image_tarea (id_tarea, image) VALUES(?, ?);");

        $stmt->bind_param("is", $id_tarea, $imagen);
        $result = $stmt->execute();
        $ultimo_id = $stmt->insert_id;
        $stmt->close();
        if ($result) {

            $stmt2 = $this->conn->prepare("UPDATE tarea SET estado = 'C' WHERE id_tarea=?;");
            $stmt2->bind_param("i", $id_tarea);
            $result2 = $stmt2->execute();
            $stmt2->close();

            //return RECORD_CREATED_SUCCESSFULLY;

            return $ultimo_id;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function getFormularioByTarea($id_tarea)
    {
        $response = array(
            "error" => true,
            "msg" => "",
            "formulario" => null,
            "preguntas" => array()
        );

        // Helper: determina si es cerrada
        $isCerrada = function ($tipo) {
            $t = strtoupper(trim((string)$tipo));
            return ($t === "C" || $t === "CERRADA");
        };

        // 1) Obtener id_formulario desde tareas
        $stmt = $this->conn->prepare("SELECT formulario FROM tarea WHERE id_tarea = ? LIMIT 1");
        $stmt->bind_param("i", $id_tarea);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_array(MYSQLI_ASSOC);

        if (!$row) {
            $response["msg"] = "La tarea no existe.";
            return $response;
        }

        $id_formulario = (int)($row["formulario"] ?? 0);
        if ($id_formulario <= 0) {
            $response["msg"] = "La tarea no tiene formulario asignado.";
            return $response;
        }

        // 2) Obtener formulario
        $stmt = $this->conn->prepare("SELECT * FROM formularios WHERE id_formulario = ? AND estado = 'A' LIMIT 1");
        $stmt->bind_param("i", $id_formulario);
        $stmt->execute();
        $resForm = $stmt->get_result();
        $form = $resForm->fetch_array(MYSQLI_ASSOC);

        if (!$form) {
            $response["msg"] = "Formulario no encontrado o inactivo.";
            return $response;
        }

        $response["formulario"] = array(
            "id_formulario" => $form["id_formulario"],
            "nombre_formulario" => $form["nombre_formulario"],
            "descripcion" => $form["descripcion"],
            "numero_preguntas" => $form["numero_preguntas"],
            "estado" => $form["estado"],
            "created_at" => $form["created_at"],
            "updated_at" => $form["updated_at"]
        );

        // 3) Obtener preguntas del formulario
        $stmt = $this->conn->prepare("
        SELECT *
        FROM preguntas_formulario
        WHERE id_formulario = ?
        AND estado = 'A'
        ORDER BY id_pregunta ASC
    ");
        $stmt->bind_param("i", $id_formulario);
        $stmt->execute();
        $resPreg = $stmt->get_result();

        $preguntas = array();
        $idsCerradas = array();

        while ($p = $resPreg->fetch_array(MYSQLI_ASSOC)) {

            $preg = array(
                "id_pregunta" => $p["id_pregunta"],
                "id_formulario" => $p["id_formulario"],
                "nombre_pregunta" => $p["nombre_pregunta"],
                "descripcion" => $p["descripcion"],
                "foto" => $p["foto"],
                "tipo" => $p["tipo"], // A = abierta, C = cerrada (según tu lógica)
                "foto_requerida" => $p["foto_requerida"],
                "estado" => $p["estado"],
                "created_at" => $p["created_at"],
                "updated_at" => $p["updated_at"],
                "opciones" => array() // se llena si es cerrada
            );

            if ($isCerrada($p["tipo"])) {
                $idsCerradas[] = (int)$p["id_pregunta"];
            }

            $preguntas[] = $preg;
        }

        // 4) Traer opciones para preguntas cerradas (en una sola consulta)
        $mapOpciones = array(); // id_pregunta => [opciones...]

        if (count($idsCerradas) > 0) {
            $placeholders = implode(",", array_fill(0, count($idsCerradas), "?"));
            $types = str_repeat("i", count($idsCerradas));

            $sql = "
            SELECT id_opcion, id_pregunta, opcion, orden, estado, created_at, updated_at
            FROM opciones_pregunta
            WHERE estado = 'A'
            AND id_pregunta IN ($placeholders)
            ORDER BY id_pregunta ASC, orden ASC
        ";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param($types, ...$idsCerradas);
            $stmt->execute();
            $resOps = $stmt->get_result();

            while ($op = $resOps->fetch_array(MYSQLI_ASSOC)) {
                $pid = (int)$op["id_pregunta"];
                if (!isset($mapOpciones[$pid])) $mapOpciones[$pid] = array();

                $mapOpciones[$pid][] = array(
                    "id_opcion" => $op["id_opcion"],
                    "id_pregunta" => $op["id_pregunta"],
                    "opcion" => $op["opcion"],
                    "orden" => $op["orden"],
                    "estado" => $op["estado"],
                    "created_at" => $op["created_at"],
                    "updated_at" => $op["updated_at"]
                );
            }
        }

        // 5) Adjuntar opciones a cada pregunta
        for ($i = 0; $i < count($preguntas); $i++) {
            $pid = (int)$preguntas[$i]["id_pregunta"];
            if (isset($mapOpciones[$pid])) {
                $preguntas[$i]["opciones"] = $mapOpciones[$pid];
            }
        }

        $response["preguntas"] = $preguntas;
        $response["error"] = false;
        $response["msg"] = "OK";

        return $response;
    }

    /* =========================================================
   DbHandler: guardarFormularioProyecto()
   Guarda:
   - formularios_proyecto (cabecera)
   - preguntas_proyecto (una fila por pregunta respondida)
   - opciones_proyecto (solo para preguntas cerradas)
   ========================================================= */
    public function guardarFormularioProyecto($id_formulario, $id_tarea, $id_proyecto, $respuestas, $totalPorcentaje, $archivos)
    {
        $resp = array("error" => true, "msg" => "", "data" => null);

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $this->conn->begin_transaction();

            // 1) Cabecera (formularios_proyecto)
            $stmt = $this->conn->prepare("
            INSERT INTO formularios_proyecto (id_formulario, id_tarea, id_proyecto, estado, created_at)
            VALUES (?, ?, ?, 'A', NOW())
        ");
            $stmt->bind_param("iii", $id_formulario, $id_tarea, $id_proyecto);
            $stmt->execute();
            $id_formulario_proyecto = (int)$this->conn->insert_id;

            // 2) Inserts preparados
            $stmtPreg = $this->conn->prepare("
            INSERT INTO preguntas_proyecto
              (id_formulario_proyecto, id_pregunta, tipo, respuesta_texto, estado, created_at)
            VALUES
              (?, ?, ?, ?, 'A', NOW())
        ");

            // ✅ ahora marcado puede ser 0 o 1
            $stmtOp = $this->conn->prepare("
            INSERT INTO opciones_proyecto
              (id_pregunta_proyecto, id_opcion, marcado, estado, created_at)
            VALUES
              (?, ?, ?, 'A', NOW())
        ");

            $stmtArch = $this->conn->prepare("
                INSERT INTO archivos_pregunta_proyecto
                    (id_formulario_proyecto, id_pregunta_proyecto, id_proyecto, id_formulario, id_pregunta, ruta, estado, created_at)
                VALUES
                    (?, ?, ?, ?, ?, ?, 'A', NOW())
                ");

            // ✅ traer todas las opciones de una pregunta
            $stmtGetOps = $this->conn->prepare("
            SELECT id_opcion
            FROM opciones_pregunta
            WHERE id_pregunta = ?
            AND (estado = 'A' OR estado IS NULL)
        ");

            // 3) Insertar respuestas
            foreach ($respuestas as $r) {
                $id_pregunta = (int)($r["id_pregunta"] ?? 0);
                $tipoIn = strtoupper(trim((string)($r["tipo"] ?? "")));

                if ($id_pregunta <= 0) continue;

                // ABIERTA
                if ($tipoIn === "ABIERTA" || $tipoIn === "A") {
                    $tipo = "ABIERTA";
                    $texto = (string)($r["respuesta_texto"] ?? "");

                    $stmtPreg->bind_param("iiss", $id_formulario_proyecto, $id_pregunta, $tipo, $texto);
                    $stmtPreg->execute();
                } else if ($tipoIn === "ARCHIVO" || $tipoIn === "F" || $tipoIn === "FILE") {
                    $tipo = "ARCHIVO";
                    $texto = "Archivos adjuntos";

                    // 1) insertar pregunta_proyecto
                    $stmtPreg->bind_param("iiss", $id_formulario_proyecto, $id_pregunta, $tipo, $texto);
                    $stmtPreg->execute();
                    $id_pregunta_proyecto = (int)$this->conn->insert_id;

                    // 2) guardar rutas en archivos_pregunta_proyecto
                    $rutas = $archivos[(string)$id_pregunta] ?? []; // vienen como strings keys desde JS
                    if (!is_array($rutas)) $rutas = [];

                    foreach ($rutas as $ruta) {
                        $ruta = trim((string)$ruta);
                        if ($ruta === "") continue;

                        $stmtArch->bind_param(
                            "iiiiis",
                            $id_formulario_proyecto,
                            $id_pregunta_proyecto,
                            $id_proyecto,
                            $id_formulario,
                            $id_pregunta,
                            $ruta
                        );
                        $stmtArch->execute();
                    }

                    continue; // ya no pasa por ABIERTA/CERRADA
                }
                // CERRADA
                else {
                    $tipo = "CERRADA";
                    $texto = "";
                    $id_opcion_marcada = (int)($r["id_opcion"] ?? 0);

                    // 3.1 insertar pregunta_proyecto
                    $stmtPreg->bind_param("iiss", $id_formulario_proyecto, $id_pregunta, $tipo, $texto);
                    $stmtPreg->execute();
                    $id_pregunta_proyecto = (int)$this->conn->insert_id;

                    // 3.2 obtener TODAS las opciones de esa pregunta
                    $stmtGetOps->bind_param("i", $id_pregunta);
                    $stmtGetOps->execute();
                    $resultOps = $stmtGetOps->get_result();

                    // 3.3 insertar TODAS las opciones con marcado 0/1
                    while ($op = $resultOps->fetch_assoc()) {
                        $id_opcion = (int)$op["id_opcion"];
                        $marcado = ($id_opcion === $id_opcion_marcada) ? 1 : 0;

                        $stmtOp->bind_param("iii", $id_pregunta_proyecto, $id_opcion, $marcado);
                        $stmtOp->execute();
                    }

                    // ✅ si quieres validar que sí eligió una opción válida
                    if ($id_opcion_marcada <= 0) {
                        throw new Exception("Pregunta cerrada sin opción marcada (id_pregunta: $id_pregunta).");
                    }
                }
            }

            $proyecto = $this->getProyectoByIdPorcentaje($id_proyecto)[0];
            $porcentaje = doubleval($proyecto["porcentaje"]) + doubleval($totalPorcentaje);
            $this->updatePorcentajeProyecto($id_proyecto, $porcentaje);



            // 4) ✅ Marcar la tarea como completada (C)
            $stmtTarea = $this->conn->prepare("
            UPDATE tarea
            SET estado = 'C', updated_at = NOW()
            WHERE id_tarea = ?
            LIMIT 1
        ");
            $stmtTarea->bind_param("i", $id_tarea);
            $stmtTarea->execute();

            if ($stmtTarea->affected_rows <= 0) {
                throw new Exception("No se pudo actualizar el estado de la tarea.");
            }

            $this->conn->commit();


            $resp["error"] = false;
            $resp["msg"] = "Formulario guardado, opciones registradas y tarea completada.";
            $resp["data"] = array(
                "id_formulario_proyecto" => $id_formulario_proyecto
            );
            return $resp;
        } catch (\Throwable $e) {
            $this->conn->rollback();
            $resp["error"] = true;
            $resp["msg"] = "Error: " . $e->getMessage();
            return $resp;
        }
    }

    public function guardarImagenExtra($imagen, $tipo, $id_proyecto, $result, $user_create)
    {
        if ($result == null) {
            $result = "";
        } else {
            $result = implode(',', $result);
        }
        $stmt = $this->conn->prepare("INSERT INTO image_closer_data (id_proyecto, imagen, tipo, permiso, create_user) VALUES(?, ?, ?, ?, ?);");
        $stmt->bind_param("isssi", $id_proyecto, $imagen, $tipo, $result, $user_create);
        $result = $stmt->execute();
        $stmt->close();
        if ($result) {
            return RECORD_CREATED_SUCCESSFULLY;
        } else {
            return RECORD_CREATION_FAILED;
        }
    }

    public function getFormularioRegistradoByTarea($id_tarea)
    {
        // 1) FORMULARIO PROYECTO (por tarea)
        $sql1 = "
        SELECT fp.id_formulario_proyecto, fp.id_formulario, fp.id_tarea, fp.id_proyecto,
               f.nombre_formulario, f.descripcion
        FROM formularios_proyecto fp
        INNER JOIN formularios f ON f.id_formulario = fp.id_formulario
        WHERE fp.id_tarea = ? AND fp.estado = 'A'
        ORDER BY fp.id_formulario_proyecto DESC
        LIMIT 1
    ";

        $stmt = $this->conn->prepare($sql1);
        if (!$stmt) {
            throw new Exception("SQL1 prepare failed: " . $this->conn->error);
        }

        $stmt->bind_param("i", $id_tarea);
        if (!$stmt->execute()) {
            throw new Exception("SQL1 execute failed: " . $stmt->error);
        }

        $fpRes = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$fpRes) return null;

        $id_formulario_proyecto = (int)$fpRes["id_formulario_proyecto"];

        $data = array(
            "id_formulario_proyecto" => $id_formulario_proyecto,
            "id_formulario" => (int)$fpRes["id_formulario"],
            "id_tarea" => (int)$fpRes["id_tarea"],
            "id_proyecto" => (int)$fpRes["id_proyecto"],
            "formulario" => array(
                "nombre" => $fpRes["nombre_formulario"],     // <- sin utf8_decode para evitar caracteres raros
                "descripcion" => $fpRes["descripcion"] ?? ""
            ),
            "preguntas" => array()
        );

        // 2) PREGUNTAS RESPONDIDAS
        $sql2 = "
        SELECT pp.id_pregunta_proyecto, pp.id_pregunta, pp.tipo, pp.respuesta_texto,
               pf.nombre_pregunta
        FROM preguntas_proyecto pp
        INNER JOIN preguntas_formulario pf ON pf.id_pregunta = pp.id_pregunta
        WHERE pp.id_formulario_proyecto = ? AND pp.estado = 'A'
        ORDER BY pp.id_pregunta_proyecto ASC
    ";

        $stmt2 = $this->conn->prepare($sql2);
        if (!$stmt2) {
            throw new Exception("SQL2 prepare failed: " . $this->conn->error);
        }

        $stmt2->bind_param("i", $id_formulario_proyecto);
        if (!$stmt2->execute()) {
            throw new Exception("SQL2 execute failed: " . $stmt2->error);
        }

        $resPreg = $stmt2->get_result();

        while ($p = $resPreg->fetch_assoc()) {
            $id_pregunta_proyecto = (int)$p["id_pregunta_proyecto"];

            // 3) OPCIONES MARCADAS (si aplica)
            $sql3 = "
            SELECT op.id_opcion, op.opcion, oproj.marcado
            FROM opciones_proyecto oproj
            INNER JOIN opciones_pregunta op ON op.id_opcion = oproj.id_opcion
            WHERE oproj.id_pregunta_proyecto = ? AND oproj.estado = 'A'
            ORDER BY oproj.id_opcion_proyecto ASC
        ";

            $stmt3 = $this->conn->prepare($sql3);
            if (!$stmt3) {
                throw new Exception("SQL3 prepare failed: " . $this->conn->error);
            }

            $stmt3->bind_param("i", $id_pregunta_proyecto);
            if (!$stmt3->execute()) {
                throw new Exception("SQL3 execute failed: " . $stmt3->error);
            }

            $resOpt = $stmt3->get_result();
            $opciones = array();

            while ($o = $resOpt->fetch_assoc()) {
                $opciones[] = array(
                    "id_opcion" => (int)$o["id_opcion"],
                    "opcion" => $o["opcion"],
                    "marcado" => (int)$o["marcado"]
                );
            }

            $stmt3->close();

            $sqlArch = "
            SELECT ruta
            FROM archivos_pregunta_proyecto
            WHERE id_pregunta_proyecto = ? AND estado = 'A'
            ORDER BY id_archivo_pregunta_proyecto ASC
        ";

            $stmtArch = $this->conn->prepare($sqlArch);
            if (!$stmtArch) {
                throw new Exception("SQL archivos prepare failed: " . $this->conn->error);
            }

            $stmtArch->bind_param("i", $id_pregunta_proyecto);
            if (!$stmtArch->execute()) {
                throw new Exception("SQL archivos execute failed: " . $stmtArch->error);
            }

            $resArch = $stmtArch->get_result();
            $archivos = array();

            while ($a = $resArch->fetch_assoc()) {
                $archivos[] = array(
                    "ruta" => $a["ruta"]
                );
            }

            $stmtArch->close();

            $data["preguntas"][] = array(
                "id_pregunta_proyecto" => $id_pregunta_proyecto,
                "id_pregunta" => (int)$p["id_pregunta"],
                "tipo" => $p["tipo"],
                "pregunta" => $p["nombre_pregunta"],
                "respuesta_texto" => $p["respuesta_texto"] ?? "",
                "opciones" => $opciones,
                "archivos" => $archivos
            );
        }

        $stmt2->close();

        return $data;
    }

    public function getAssistantDashboardData()
    {
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');
        $nextWeek = date('Y-m-d', strtotime('+7 days'));

        $summary = array(
            'citas_hoy' => 0,
            'citas_mes' => 0,
            'citas_pendientes' => 0,
            'proyectos_activos' => 0,
            'proyectos_completados' => 0,
            'asistentes_activos' => 0,
            'clientes_activos' => 0,
            'vehiculos_activos' => 0
        );

        $summaryQueries = array(
            'citas_hoy' => "SELECT COUNT(*) AS total FROM citas WHERE estado = 'A' AND fecha = ?",
            'citas_mes' => "SELECT COUNT(*) AS total FROM citas WHERE estado = 'A' AND fecha BETWEEN ? AND ?",
            'citas_pendientes' => "SELECT COUNT(*) AS total FROM citas WHERE estado = 'A' AND status NOT IN ('ENTREGADO','PAGADO','CANCELADO')",
            'proyectos_activos' => "SELECT COUNT(*) AS total FROM proyecto WHERE estado = 'A' AND (porcentaje IS NULL OR porcentaje < 100)",
            'proyectos_completados' => "SELECT COUNT(*) AS total FROM proyecto WHERE estado = 'A' AND porcentaje >= 100",
            'asistentes_activos' => "SELECT COUNT(*) AS total FROM asistentes WHERE estado = 'A'",
            'clientes_activos' => "SELECT COUNT(*) AS total FROM clientes WHERE estado = 'A'",
            'vehiculos_activos' => "SELECT COUNT(*) AS total FROM vehiculos WHERE estado = 'A'"
        );

        foreach ($summaryQueries as $key => $sql) {
            $stmt = $this->conn->prepare($sql);
            if ($key === 'citas_hoy') {
                $stmt->bind_param("s", $today);
            } elseif ($key === 'citas_mes') {
                $stmt->bind_param("ss", $monthStart, $monthEnd);
            }
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $summary[$key] = (int)($row['total'] ?? 0);
            $stmt->close();
        }

        $statusChart = array();
        $stmt = $this->conn->prepare("SELECT status, COUNT(*) AS total FROM citas WHERE estado = 'A' GROUP BY status ORDER BY total DESC");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $statusChart[] = array(
                'status' => $this->normalizeUtf8Text($row['status']),
                'total' => (int)$row['total']
            );
        }
        $stmt->close();

        $monthlyProjects = array();
        $stmt = $this->conn->prepare("SELECT DATE_FORMAT(fecha_creacion, '%Y-%m') AS periodo, COUNT(*) AS total FROM proyecto WHERE estado = 'A' AND fecha_creacion >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH) GROUP BY DATE_FORMAT(fecha_creacion, '%Y-%m') ORDER BY periodo ASC");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $monthlyProjects[] = array(
                'periodo' => $row['periodo'],
                'total' => (int)$row['total']
            );
        }
        $stmt->close();

        $recentCitas = array();
        $stmt = $this->conn->prepare("
            SELECT c.id_citas, c.fecha, c.hora, c.status, c.motivo_cita,
                   cl.nombre AS cliente_nombre, v.placa
            FROM citas c
            LEFT JOIN clientes cl ON cl.id_cliente = c.id_cliente
            LEFT JOIN vehiculos v ON v.id_vehiculo = c.id_vehiculo
            WHERE c.estado = 'A'
            ORDER BY c.fecha DESC, c.hora DESC
            LIMIT 8
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $recentCitas[] = array(
                'id_citas' => (int)$row['id_citas'],
                'fecha' => $row['fecha'],
                'hora' => $row['hora'],
                'status' => $this->normalizeUtf8Text($row['status']),
                'motivo_cita' => $this->normalizeUtf8Text($row['motivo_cita']),
                'cliente' => $this->normalizeUtf8Text($row['cliente_nombre']),
                'placa' => $this->normalizeUtf8Text($row['placa'])
            );
        }
        $stmt->close();

        $upcomingCitas = array();
        $stmt = $this->conn->prepare("
            SELECT c.id_citas, c.fecha, c.hora, c.status, cl.nombre AS cliente_nombre, v.placa
            FROM citas c
            LEFT JOIN clientes cl ON cl.id_cliente = c.id_cliente
            LEFT JOIN vehiculos v ON v.id_vehiculo = c.id_vehiculo
            WHERE c.estado = 'A' AND c.fecha BETWEEN ? AND ?
            ORDER BY c.fecha ASC, c.hora ASC
            LIMIT 8
        ");
        $stmt->bind_param("ss", $today, $nextWeek);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $upcomingCitas[] = array(
                'id_citas' => (int)$row['id_citas'],
                'fecha' => $row['fecha'],
                'hora' => $row['hora'],
                'status' => $this->normalizeUtf8Text($row['status']),
                'cliente' => $this->normalizeUtf8Text($row['cliente_nombre']),
                'placa' => $this->normalizeUtf8Text($row['placa'])
            );
        }
        $stmt->close();

        $recentProjects = array();
        $stmt = $this->conn->prepare("
            SELECT p.id_proyecto, p.porcentaje, p.fecha_creacion,
                   pl.nombre AS plantilla_nombre, c.motivo_cita,
                   cl.nombre AS cliente_nombre, v.placa
            FROM proyecto p
            LEFT JOIN plantilla pl ON pl.id_plantilla = p.id_plantilla
            LEFT JOIN citas c ON c.id_citas = p.id_guias
            LEFT JOIN clientes cl ON cl.id_cliente = c.id_cliente
            LEFT JOIN vehiculos v ON v.id_vehiculo = c.id_vehiculo
            WHERE p.estado = 'A'
            ORDER BY p.id_proyecto DESC
            LIMIT 8
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $recentProjects[] = array(
                'id_proyecto' => (int)$row['id_proyecto'],
                'porcentaje' => (float)($row['porcentaje'] ?? 0),
                'fecha_creacion' => $row['fecha_creacion'],
                'plantilla' => $this->normalizeUtf8Text($row['plantilla_nombre']),
                'motivo_cita' => $this->normalizeUtf8Text($row['motivo_cita']),
                'cliente' => $this->normalizeUtf8Text($row['cliente_nombre']),
                'placa' => $this->normalizeUtf8Text($row['placa'])
            );
        }
        $stmt->close();

        return array(
            'summary' => $summary,
            'status_chart' => $statusChart,
            'monthly_projects' => $monthlyProjects,
            'recent_citas' => $recentCitas,
            'upcoming_citas' => $upcomingCitas,
            'recent_projects' => $recentProjects
        );
    }

    private function ensureEmailModuleTables()
    {
        $queries = array(
            "CREATE TABLE IF NOT EXISTS email_templates (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                subject VARCHAR(255) NOT NULL,
                descripcion VARCHAR(255) DEFAULT NULL,
                html LONGTEXT NOT NULL,
                estado VARCHAR(1) NOT NULL DEFAULT 'A',
                fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_modificacion DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS email_default_recipients (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                slot_key VARCHAR(50) NOT NULL,
                id_asistente INT NULL,
                nombre VARCHAR(255) DEFAULT NULL,
                correo VARCHAR(255) DEFAULT NULL,
                estado VARCHAR(1) NOT NULL DEFAULT 'A',
                fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_modificacion DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_email_default_slot (slot_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS email_settings (
                id TINYINT UNSIGNED NOT NULL,
                smtp_host VARCHAR(255) DEFAULT NULL,
                smtp_port INT DEFAULT NULL,
                smtp_secure VARCHAR(20) DEFAULT NULL,
                smtp_username VARCHAR(255) DEFAULT NULL,
                smtp_password VARCHAR(255) DEFAULT NULL,
                from_name VARCHAR(255) DEFAULT NULL,
                from_email VARCHAR(255) DEFAULT NULL,
                reply_to VARCHAR(255) DEFAULT NULL,
                brand_name VARCHAR(255) DEFAULT NULL,
                brand_color VARCHAR(20) DEFAULT NULL,
                footer_text VARCHAR(500) DEFAULT NULL,
                fecha_modificacion DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS email_event_assignments (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                event_key VARCHAR(100) NOT NULL,
                template_id INT UNSIGNED DEFAULT NULL,
                estado VARCHAR(1) NOT NULL DEFAULT 'A',
                fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_modificacion DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_email_event (event_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        foreach ($queries as $sql) {
            $this->conn->query($sql);
        }

        $stmt = $this->conn->prepare("SELECT COUNT(*) AS total FROM email_settings WHERE id = 1");
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ((int)$result["total"] === 0) {
            $now = $this->getTime();
            $defaultBrandName = "ARMORCAR";
            $defaultBrandColor = "#C36D15";
            $defaultFooterText = "Armorcar - Blindaje de Vehiculos";
            $defaultPort = 465;
            $defaultSecure = "ssl";

            $insert = $this->conn->prepare("INSERT INTO email_settings (id, smtp_host, smtp_port, smtp_secure, smtp_username, smtp_password, from_name, from_email, reply_to, brand_name, brand_color, footer_text, fecha_modificacion) VALUES (1, '', ?, ?, '', '', '', '', '', ?, ?, ?, ?)");
            $insert->bind_param("isssss", $defaultPort, $defaultSecure, $defaultBrandName, $defaultBrandColor, $defaultFooterText, $now);
            $insert->execute();
            $insert->close();
        }
    }

    public function getAssistantsForEmailModule()
    {
        $this->ensureEmailModuleTables();

        $data = array();
        $stmt = $this->conn->prepare("SELECT id_asistente, nombre, correo, estado, fecha_creacion FROM asistentes WHERE estado = 'A' ORDER BY nombre ASC");
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $data[] = array(
                "id_asistente" => (int)$row["id_asistente"],
                "nombre" => $this->normalizeUtf8Text($row["nombre"]),
                "correo" => trim($row["correo"]),
                "estado" => $row["estado"],
                "fecha_creacion" => $row["fecha_creacion"]
            );
        }

        $stmt->close();
        return $data;
    }

    public function getEmailTemplatesAdmin()
    {
        $this->ensureEmailModuleTables();

        $data = array();
        $stmt = $this->conn->prepare("SELECT id, subject, descripcion, html, estado, fecha_creacion, fecha_modificacion FROM email_templates WHERE estado = 'A' ORDER BY fecha_creacion DESC, id DESC");
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $data[] = array(
                "id" => (int)$row["id"],
                "subject" => $this->normalizeUtf8Text($row["subject"]),
                "descripcion" => $this->normalizeUtf8Text($row["descripcion"]),
                "html" => $row["html"],
                "estado" => $row["estado"],
                "fecha_creacion" => $row["fecha_creacion"],
                "fecha_modificacion" => $row["fecha_modificacion"]
            );
        }

        $stmt->close();
        return $data;
    }

    public function getEmailTemplateByIdAdmin($id)
    {
        $this->ensureEmailModuleTables();

        $stmt = $this->conn->prepare("SELECT id, subject, descripcion, html, estado, fecha_creacion, fecha_modificacion FROM email_templates WHERE id = ? AND estado = 'A' LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        if (!$row) {
            return null;
        }

        return array(
            "id" => (int)$row["id"],
            "subject" => $this->normalizeUtf8Text($row["subject"]),
            "descripcion" => $this->normalizeUtf8Text($row["descripcion"]),
            "html" => $row["html"],
            "estado" => $row["estado"],
            "fecha_creacion" => $row["fecha_creacion"],
            "fecha_modificacion" => $row["fecha_modificacion"]
        );
    }

    public function saveEmailTemplateAdmin($id, $subject, $descripcion, $html)
    {
        $this->ensureEmailModuleTables();

        $subject = trim($subject);
        $descripcion = trim($descripcion);
        $html = trim($html);

        if ($subject === '' || $descripcion === '' || $html === '') {
            return array("error" => true, "msg" => "Asunto, descripcion y contenido son obligatorios.");
        }

        $now = $this->getTime();

        if ((int)$id > 0) {
            $stmt = $this->conn->prepare("UPDATE email_templates SET subject = ?, descripcion = ?, html = ?, fecha_modificacion = ? WHERE id = ? AND estado = 'A'");
            $stmt->bind_param("ssssi", $subject, $descripcion, $html, $now, $id);
            $ok = $stmt->execute();
            $stmt->close();

            if ($ok) {
                return array("error" => false, "msg" => "Plantilla actualizada correctamente.");
            }

            return array("error" => true, "msg" => "No se pudo actualizar la plantilla.");
        }

        $stmt = $this->conn->prepare("INSERT INTO email_templates(subject, descripcion, html, estado, fecha_creacion, fecha_modificacion) VALUES(?, ?, ?, 'A', ?, ?)");
        $stmt->bind_param("sssss", $subject, $descripcion, $html, $now, $now);
        $ok = $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();

        if ($ok) {
            return array("error" => false, "msg" => "Plantilla creada correctamente.", "id" => (int)$newId);
        }

        return array("error" => true, "msg" => "No se pudo crear la plantilla.");
    }

    public function deleteEmailTemplateAdmin($id)
    {
        $this->ensureEmailModuleTables();

        $stmt = $this->conn->prepare("UPDATE email_templates SET estado = 'E', fecha_modificacion = ? WHERE id = ? AND estado = 'A'");
        $now = $this->getTime();
        $stmt->bind_param("si", $now, $id);
        $ok = $stmt->execute();
        $stmt->close();

        if (!$ok) {
            return array("error" => true, "msg" => "No se pudo eliminar la plantilla.");
        }

        $clean = $this->conn->prepare("UPDATE email_event_assignments SET template_id = NULL, fecha_modificacion = ? WHERE template_id = ?");
        $clean->bind_param("si", $now, $id);
        $clean->execute();
        $clean->close();

        return array("error" => false, "msg" => "Plantilla eliminada correctamente.");
    }

    public function getEmailDefaultRecipients()
    {
        $this->ensureEmailModuleTables();

        $defaults = array(
            "slot_1" => array("id_asistente" => null, "nombre" => "", "correo" => ""),
            "slot_2" => array("id_asistente" => null, "nombre" => "", "correo" => "")
        );

        $stmt = $this->conn->prepare("SELECT slot_key, id_asistente, nombre, correo FROM email_default_recipients WHERE estado = 'A'");
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $defaults[$row["slot_key"]] = array(
                "id_asistente" => $row["id_asistente"] !== null ? (int)$row["id_asistente"] : null,
                "nombre" => $this->normalizeUtf8Text($row["nombre"]),
                "correo" => trim((string)$row["correo"])
            );
        }

        $stmt->close();
        return $defaults;
    }

    public function saveEmailDefaultRecipients($slot1Id, $slot2Id)
    {
        $this->ensureEmailModuleTables();

        if ((int)$slot1Id > 0 && (int)$slot2Id > 0 && (int)$slot1Id === (int)$slot2Id) {
            return array("error" => true, "msg" => "Los destinatarios por defecto deben ser distintos.");
        }

        $assistants = array();
        foreach ($this->getAssistantsForEmailModule() as $assistant) {
            $assistants[(int)$assistant["id_asistente"]] = $assistant;
        }

        $slots = array(
            "slot_1" => (int)$slot1Id,
            "slot_2" => (int)$slot2Id
        );

        $now = $this->getTime();

        foreach ($slots as $slotKey => $assistantId) {
            $nombre = "";
            $correo = "";
            $assistantRef = null;

            if ($assistantId > 0 && isset($assistants[$assistantId])) {
                $assistantRef = $assistantId;
                $nombre = $assistants[$assistantId]["nombre"];
                $correo = $assistants[$assistantId]["correo"];
            }

            $exists = $this->conn->prepare("SELECT id FROM email_default_recipients WHERE slot_key = ? LIMIT 1");
            $exists->bind_param("s", $slotKey);
            $exists->execute();
            $res = $exists->get_result()->fetch_assoc();
            $exists->close();

            if ($res) {
                $update = $this->conn->prepare("UPDATE email_default_recipients SET id_asistente = ?, nombre = ?, correo = ?, estado = 'A', fecha_modificacion = ? WHERE id = ?");
                $update->bind_param("isssi", $assistantRef, $nombre, $correo, $now, $res["id"]);
                $update->execute();
                $update->close();
            } else {
                $insert = $this->conn->prepare("INSERT INTO email_default_recipients(slot_key, id_asistente, nombre, correo, estado, fecha_creacion, fecha_modificacion) VALUES(?, ?, ?, ?, 'A', ?, ?)");
                $insert->bind_param("sissss", $slotKey, $assistantRef, $nombre, $correo, $now, $now);
                $insert->execute();
                $insert->close();
            }
        }

        return array("error" => false, "msg" => "Destinatarios por defecto guardados correctamente.");
    }

    public function getEmailSettingsAdmin()
    {
        $this->ensureEmailModuleTables();

        $stmt = $this->conn->prepare("SELECT smtp_host, smtp_port, smtp_secure, smtp_username, smtp_password, from_name, from_email, reply_to, brand_name, brand_color, footer_text, fecha_modificacion FROM email_settings WHERE id = 1 LIMIT 1");
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $row ? $row : array();
    }

    public function saveEmailSettingsAdmin($data)
    {
        $this->ensureEmailModuleTables();

        $smtp_host = trim((string)($data["smtp_host"] ?? ""));
        $smtp_port = (int)($data["smtp_port"] ?? 0);
        $smtp_secure = trim((string)($data["smtp_secure"] ?? ""));
        $smtp_username = trim((string)($data["smtp_username"] ?? ""));
        $smtp_password = trim((string)($data["smtp_password"] ?? ""));
        $from_name = trim((string)($data["from_name"] ?? ""));
        $from_email = trim((string)($data["from_email"] ?? ""));
        $reply_to = trim((string)($data["reply_to"] ?? ""));
        $brand_name = trim((string)($data["brand_name"] ?? "ARMORCAR"));
        $brand_color = trim((string)($data["brand_color"] ?? "#C36D15"));
        $footer_text = trim((string)($data["footer_text"] ?? ""));
        $now = $this->getTime();

        if ($smtp_port <= 0) {
            $smtp_port = 465;
        }

        if ($from_email === '' && $smtp_username !== '') {
            $from_email = $smtp_username;
        }

        $stmt = $this->conn->prepare("UPDATE email_settings SET smtp_host = ?, smtp_port = ?, smtp_secure = ?, smtp_username = ?, smtp_password = ?, from_name = ?, from_email = ?, reply_to = ?, brand_name = ?, brand_color = ?, footer_text = ?, fecha_modificacion = ? WHERE id = 1");
        $stmt->bind_param("sissssssssss", $smtp_host, $smtp_port, $smtp_secure, $smtp_username, $smtp_password, $from_name, $from_email, $reply_to, $brand_name, $brand_color, $footer_text, $now);
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok) {
            return array("error" => false, "msg" => "Configuracion de correo guardada correctamente.");
        }

        return array("error" => true, "msg" => "No se pudo guardar la configuracion del correo.");
    }

    public function getEmailEventAssignmentsAdmin()
    {
        $this->ensureEmailModuleTables();

        $data = array();
        $stmt = $this->conn->prepare("SELECT event_key, template_id FROM email_event_assignments WHERE estado = 'A'");
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $data[$row["event_key"]] = $row["template_id"] !== null ? (int)$row["template_id"] : null;
        }

        $stmt->close();
        return $data;
    }

    public function saveEmailEventAssignmentsAdmin($assignments)
    {
        $this->ensureEmailModuleTables();

        $allowed = array(
            "password_reset",
            "task_update",
            "appointment_created",
            "vehicle_created",
            "client_welcome",
            "admin_welcome"
        );

        $now = $this->getTime();

        foreach ($allowed as $eventKey) {
            $templateId = isset($assignments[$eventKey]) && (int)$assignments[$eventKey] > 0 ? (int)$assignments[$eventKey] : null;

            $exists = $this->conn->prepare("SELECT id FROM email_event_assignments WHERE event_key = ? LIMIT 1");
            $exists->bind_param("s", $eventKey);
            $exists->execute();
            $row = $exists->get_result()->fetch_assoc();
            $exists->close();

            if ($row) {
                $update = $this->conn->prepare("UPDATE email_event_assignments SET template_id = ?, estado = 'A', fecha_modificacion = ? WHERE id = ?");
                $update->bind_param("isi", $templateId, $now, $row["id"]);
                $update->execute();
                $update->close();
            } else {
                $insert = $this->conn->prepare("INSERT INTO email_event_assignments(event_key, template_id, estado, fecha_creacion, fecha_modificacion) VALUES(?, ?, 'A', ?, ?)");
                $insert->bind_param("siss", $eventKey, $templateId, $now, $now);
                $insert->execute();
                $insert->close();
            }
        }

        return array("error" => false, "msg" => "Asignaciones de eventos guardadas correctamente.");
    }
}
