<?php
require_once dirname(__DIR__) . '/include/DbHandler.php';
require_once dirname(__DIR__) . '/include/PassHash.php';
require dirname(__DIR__) . '/./libs/Slim/Slim.php';
\Slim\Slim::registerAutoloader();
$app = new \Slim\Slim();
// User id from db - Global Variable
$user_id = NULL;
$request_error = "Ha ocurrido un error al enviar su solicitud.";

/**
 * Verifying required params posted or not
 */
function verifyRequiredParams($required_fields)
{
    $error = false;
    $error_fields = "";
    $request_params = array();
    $request_params = $_REQUEST;

    // Handling PUT request params
    if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
        $app = \Slim\Slim::getInstance();
        parse_str($app->request()->getBody(), $request_params);
    }

    foreach ($required_fields as $field) {
        if (!isset($request_params[$field]) || strlen(trim($request_params[$field])) <= 0) {
            $error = true;
            $error_fields .= $field . ', ';
        }
    }

    if ($error) {
        $response = array();
        $app = \Slim\Slim::getInstance();
        $response["error"] = true;
        $response["message"] = 'Required field(s) ' . substr($error_fields, 0, -2) . ' is missing or empty';
        echoRespnse(400, $response);
        $app->stop();
    }
}

/**
 * Validating email address 
 */
function validateEmail($email)
{
    $app = \Slim\Slim::getInstance();
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response["error"] = true;
        $response["message"] = 'Email address is not valid';
        echoRespnse(200, $response);
        $app->stop();
    }
}

/**
 * Echoing json response to client
 * @param String $status_code Http response code
 * @param Int $response Json response
 */
function echoRespnse($status_code, $response)
{
    header("Content-Type: application/json; charset=utf-8");
    $app = \Slim\Slim::getInstance();
    $app->status($status_code);
    $app->contentType('application/json');
    echo json_encode($response);
}

/**
 * ADMINISTRADORES
 */
$app->post('/admin/create/', function () use ($app) {
    $usuario = $app->request()->post('usuario');
    $correo = $app->request()->post('correo');
    $clave = $app->request()->post('clave');
    $sesion = $app->request()->post('sesion');
    $responsable = $app->request()->post('responsable');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->createAdmin($usuario, $clave, $correo, $sesion, $responsable);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "El usuario ha sido creado con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "El usuario ya existe. Verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/admin/:id', function ($id) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getAdminById($id);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["administrador"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El usuario no existe";
    }
    echoRespnse(200, $response);
});

$app->post('/admin/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteAdmin($id);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El administrador ha sido eliminado";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/admin/edit/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('usuario', 'clave'));
    $id_admin = $app->request()->post('id_admin');
    $usuario = $app->request()->post('usuario');
    $password = $app->request()->post('clave');
    $sesion = $app->request()->post('sesion');
    $responsable = $app->request()->post('responsable');
    $db = new DbHandler();
    $resultado = $db->updateAdminPassword($id_admin, $usuario, $password, $sesion, $responsable);

    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "Los datos del administrador han sido actualizada";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/admin/all/', function () use ($app) {
    empty($app->request->get('estado')) ? $estado = "A" : $estado = $app->request->get('estado');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getAdmin($estado);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["administradores"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->post('/admin/login/', function () use ($app) {
    verifyRequiredParams(array('usuario', 'clave'));
    $usuario = $app->request()->post('usuario');
    $clave = $app->request()->post('clave');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->adminlogin($usuario, $clave);

    if ($resultado == 2) {
        $datosusuario = $db->getAdminByUsuario($usuario);
        $response["error"] = false;
        $response["msg"] = "Inicio éxitoso";
        $response["administrador"] = $datosusuario;
    } else if ($resultado == 1) {
        $response["error"] = true;
        $response["msg"] = "La contraseña es incorrecta.";
    } else {
        $response["error"] = true;
        $response["msg"] = "El usuario no se encuentra registrado";
    }
    echoRespnse(200, $response);
});

/**
 * CLIENTES
 */
$app->post('/app/cliente/create/', function () use ($app) {
    verifyRequiredParams(array('correo', 'clave'));
    $correo = $app->request()->post('correo');
    $clave = $app->request()->post('clave');
    $dispositivo = $app->request()->post('dispositivo');
    $db = new DbHandler();
    $result = $db->createClienteInapp($correo, $clave, $dispositivo);

    $response = $app->response();
    $response['Content-Type'] = 'application/json';
    $response->write(json_encode($result));
});
$app->post('/cliente/create/', function () use ($app) {
    verifyRequiredParams(array('correo', 'clave'));
    $correo = $app->request()->post('correo');
    $clave = $app->request()->post('clave');
    $direccion = $app->request()->post('direccion');
    $cedula = $app->request()->post('cedula');
    $telefono = $app->request()->post('telefono');
    $celular = $app->request()->post('celular');
    $nombre = $app->request()->post('nombre');
    $db = new DbHandler();
    $result = $db->createCliente1($correo, $clave, $nombre, $cedula, $direccion, $telefono, $celular);

    if ($result == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "El usuario ha sido creado con éxito.";
    } else if ($result == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "El usuario ya existe. Verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});
$app->post('/cliente/password/reset/', function () use ($app) {
    verifyRequiredParams(array('correo'));
    $correo = $app->request()->post('correo');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->setTemporaryPassword($correo);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Se ha enviado un codigo de verificación al correo";
    } else if ($resultado == RECORD_DOES_NOT_EXIST) {
        $response["error"] = true;
        $response["msg"] = "Ese cliente no existe. Verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/cliente/password/edit/', function () use ($app) {
    verifyRequiredParams(array('correo', 'clave'));
    $correo = $app->request()->post('correo');
    $clave = $app->request()->post('clave');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->updateClientePassword($correo, $clave);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Cambio de contraseña exitoso";
    } else if ($resultado == RECORD_DOES_NOT_EXIST) {
        $response["error"] = true;
        $response["msg"] = "Ese cliente no existe. Verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/cliente/edit/', function () use ($app) {
    verifyRequiredParams(array('nombre', 'correo', 'celular', 'id_cliente'));
    $nombre = $app->request()->post('nombre');
    $direccion = $app->request()->post('direccion');
    $telefono = $app->request()->post('telefono');
    $celular = $app->request()->post('celular');
    $correo = $app->request()->post('correo');
    $clave = $app->request()->post('clave');
    $id_cliente = $app->request()->post('id_cliente');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->editCliente($id_cliente, $nombre, $direccion, $telefono, $celular, $correo, $clave);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Cliente modificado con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});
$app->post('/cliente/edit1/', function () use ($app) {
    verifyRequiredParams(array('nombre', 'correo', 'celular', 'id_cliente'));
    $nombre = $app->request()->post('nombre');
    $direccion = $app->request()->post('direccion');
    $telefono = $app->request()->post('telefono');
    $celular = $app->request()->post('celular');
    $correo = $app->request()->post('correo');

    $id_cliente = $app->request()->post('id_cliente');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->editCliente1($id_cliente, $nombre, $direccion, $telefono, $celular, $correo);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Cliente modificado con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});


$app->get('/cliente/:id_cliente', function ($id_cliente) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getClienteById($id_cliente);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["cliente"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El cliente no existe";
    }
    echoRespnse(200, $response);
});

$app->post('/cliente/login/', function () use ($app) {
    verifyRequiredParams(array('correo', 'clave'));
    $correo = $app->request()->post('correo');
    $clave = $app->request()->post('clave');
    $dispositivo = $app->request()->post('dispositivo');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->clienteLogin($correo, $clave, $dispositivo);

    if ($resultado == 2) {
        $datosusuario = $db->getClienteByCorreo($correo);
        $response["error"] = false;
        $response["msg"] = "Inicio éxitoso";
        $response["cliente"] = $datosusuario;
    } else if ($resultado == 1) {
        $response["error"] = true;
        $response["msg"] = "La contraseña es incorrecta.";
    } else {
        $response["error"] = true;
        $response["msg"] = "El usuario no se encuentra registrado";
    }
    echoRespnse(200, $response);
});

$app->post('/cliente/datos/', function () use ($app) {
    verifyRequiredParams(array('nombre', 'celular'));
    $id_cliente = $app->request()->post('id_cliente');
    $nombre = $app->request()->post('nombre');
    $direccion = $app->request()->post('direccion');
    $telefono = $app->request()->post('telefono');
    $celular = $app->request()->post('celular');
    $cedula = $app->request()->post('cedula');
    $ruc = $app->request()->post('ruc');
    $razon = $app->request()->post('razon_social');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->clienteDatos($id_cliente, $nombre, $direccion, $telefono, $celular, $cedula, $ruc, $razon);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Información actualizada.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en creación. Por favor intentelo más tarde.";
    }
    echoRespnse(200, $response);
});

$app->get('/clientes/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getClientes();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["clientes"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

/**
 * TALLERES
 */
$app->post('/taller/create/', function () use ($app) {
    verifyRequiredParams(array('nombre', 'direccion'));
    $nombre = $app->request()->post('nombre');
    $direccion = $app->request()->post('direccion');
    $telefono = $app->request()->post('telefono');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->createTaller($nombre, $direccion, $telefono);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Taller creado con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "Ya existe ese taller. Por favor verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});
$app->post('/blindaje/create/', function () use ($app) {
    verifyRequiredParams(array('nombre', 'direccion'));
    $nombre = $app->request()->post('nombre');
    $direccion = $app->request()->post('direccion');

    $response = array();
    $db = new DbHandler();
    $resultado = $db->createBlindaje($nombre, $direccion);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Blindaje creado con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "Ya existe ese taller. Por favor verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/talleres/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getTalleres();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["talleres"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});
$app->get('/blindaje/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getBlindaje();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["niveles_blindaje"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->post('/marca_vehiculo/create/', function () use ($app) {
    verifyRequiredParams(array('marca'));
    $marca = $app->request()->post('marca');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->createMarcaVehiculo($marca);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Marca creada con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "Ya existe esta marca. Por favor verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/modelo_vehiculo/create/', function () use ($app) {
    verifyRequiredParams(array('marca', 'modelo'));
    $marca = $app->request()->post('marca');
    $modelo = $app->request()->post('modelo');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->createModeloVehiculo($marca, $modelo);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Modelo creada con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "Ya existe este modelo. Por favor verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/marca_vehiculo/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getMarcaVehiculo();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["marcas"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->get('/modelo_vehiculo/', function () use ($app) {
    $id_marca = $app->request()->get('marca');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getModeloVehiculo($id_marca);
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["modelos"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->get('/modelo_vehiculo/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getModelosVehiculo();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["modelos"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});


$app->get('/taller/:id_taller', function ($id_taller) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getTallerById($id_taller);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["taller"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El taller no existe";
    }
    echoRespnse(200, $response);
});
$app->get('/blindaje/:id_taller', function ($id_taller) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getBlindajeById($id_taller);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["taller"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El Blindaje no existe";
    }
    echoRespnse(200, $response);
});
$app->post('/taller/edit/', function () use ($app) {
    verifyRequiredParams(array('id_taller', 'nombre', 'direccion'));
    $id_taller = $app->request()->post('id_taller');
    $nombre = $app->request()->post('nombre');
    $direccion = $app->request()->post('direccion');
    $telefono = $app->request()->post('telefono');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->editTaller($nombre, $direccion, $telefono, $id_taller);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Taller modificado con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});
$app->post('/blindaje/edit/', function () use ($app) {
    verifyRequiredParams(array('id_taller', 'nombre', 'direccion'));
    $id_taller = $app->request()->post('id_taller');
    $nombre = $app->request()->post('nombre');
    $direccion = $app->request()->post('direccion');

    $response = array();
    $db = new DbHandler();
    $resultado = $db->editBlindaje($nombre, $direccion, $id_taller);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Blindaje modificado con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});
$app->post('/taller/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id_taller = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteTaller($id_taller);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El taller ha sido eliminado";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});
$app->post('/blindaje/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id_taller = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteBlindaje($id_taller);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El Blindaje ha sido eliminado";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

/**
 * FERIADOS
 */
$app->post('/feriados/create/', function () use ($app) {
    $date = $app->request()->post('date');
    $description = utf8_decode($app->request()->post('description'));
    $response = array();
    $db = new DbHandler();
    $resultado = $db->createHoliday($description, $date);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Feriado creado con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "Ya existe ese feriado. Por favor verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});
$app->get('/feriados/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getHolidays();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["data"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});
$app->get('/feriados/:id_feriado', function ($id_feriado) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getHolidayById($id_feriado);
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["data"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El feriado no existe";
    }
    echoRespnse(200, $response);
});
$app->post('/feriados/edit/', function () use ($app) {
    $idHoliday = $app->request()->post('id_holiday');
    $description = $app->request()->post('description');
    $date = $app->request()->post('date');

    $response = array();
    $db = new DbHandler();
    $resultado = $db->editHoliday($idHoliday, $description, $date);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Feriado modificado con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});
$app->get('/feriados/delete/:id_feriado', function ($id_feriado) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->deleteHoliday($id_feriado);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El feriado ha sido eliminado";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});
/**
 * VEHÍCULOS
 */
$app->post('/vehiculo/create/', function () use ($app) {
    verifyRequiredParams(array('id_cliente', 'placa'));
    $id_cliente = $app->request()->post('id_cliente');
    $placa = $app->request()->post('placa');
    $modelo = $app->request()->post('modelo');
    $chasis = $app->request()->post('chasis');
    $anio = $app->request()->post('anio');
    $color = $app->request()->post('color');
    $foto = $app->request()->post('foto');
    $ruc = $app->request()->post('ruc');
    $razon = $app->request()->post('razon');
    $isEmpresa = $app->request()->post('isEmpresa');
    if ($chasis == "") {
        $chasis = "NO ESPECIFICADO";
    }
    $response = array();
    $db = new DbHandler();
    $resultado = $db->createVehiculo($id_cliente, $placa, $modelo, $chasis, $anio, $color, $foto, $ruc, $razon, $isEmpresa);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Vehículo agregado con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "Ya tiene registrado un vehículo con esa información.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/vehiculo/edit/', function () use ($app) {
    verifyRequiredParams(array('id_cliente', 'placa'));
    $id_cliente = $app->request()->post('id_cliente');
    $modelo = $app->request()->post('modelo');
    $placa = $app->request()->post('placa');
    $chasis = $app->request()->post('chasis');
    $anio = $app->request()->post('anio');
    $color = $app->request()->post('color');
    $foto = $app->request()->post('foto');
    $ruc = $app->request()->post('ruc');
    $razon = $app->request()->post('razon');
    $isEmpresa = $app->request()->post('isEmpresa');
    $id_vehiculo = $app->request()->post('id_vehiculo');
    if ($chasis == "") {
        $chasis = "NO ESPECIFICADO";
    }
    $response = array();
    $db = new DbHandler();
    $resultado = $db->editVehiculo($id_cliente, $modelo, $placa, $chasis, $anio, $color, $foto, $ruc, $razon, $isEmpresa, $id_vehiculo);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Vehículo modificado con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/vehiculos/cliente/:id_cliente', function ($id_cliente) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getVehiculosByCliente($id_cliente);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["vehiculos"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "No tiene vehículos registrados";
    }
    echoRespnse(200, $response);
});

$app->get('/vehiculos_not_taller/cliente/:id_cliente', function ($id_cliente) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getVehiculosByClienteNotInTaller($id_cliente);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["vehiculos"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "No tiene vehículos registrados";
    }
    echoRespnse(200, $response);
});

$app->get('/vehiculos_taller/cliente/:id_cliente', function ($id_cliente) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getVehiculosInTallerByCliente($id_cliente);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["vehiculos"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "No tiene vehículos registrados";
    }
    echoRespnse(200, $response);
});

$app->get('/vehiculo/:id_vehiculo', function ($id_vehiculo) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getVehiculoById($id_vehiculo);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["vehiculo"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El vehículo no existe";
    }
    echoRespnse(200, $response);
});
$app->get('/selectvehiculo/:id_vehiculo', function ($id_cliente) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getVehiculos2($id_cliente);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["vehiculo"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El vehículo no existe";
    }
    echoRespnse(200, $response);
});

$app->get('/vehiculos/:id_vehiculo', function ($id_vehiculo) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getVehiculoById($id_vehiculo);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["vehiculo"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El vehículo no existe";
    }
    echoRespnse(200, $response);
});

$app->get('/vehiculo/cita/:id_vehiculo', function ($id_vehiculo) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getCitaByVehiculo($id_vehiculo);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["cita"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El vehículo no tiene cita";
    }
    echoRespnse(200, $response);
});
/* $app->post('/vehiculo1/delete/', function() use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id_vehiculo = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteVehiculo_clientes($id_vehiculo);
    if($resultado != 0){
        $response["error"] = false;
        $response["msg"] = "El vehículo ha sido eliminado";
    }else{
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
}); */
$app->post('/vehiculo/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id_vehiculo = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteVehiculo($id_vehiculo);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El vehículo ha sido eliminado";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/modelo_vehiculo/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id_modelo = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteModeloVehiculo($id_modelo);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El modelo ha sido eliminado";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/marca_vehiculo/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id_marca = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteMarcaVehiculo($id_marca);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "La marca ha sido eliminada";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});


/**
 * CONDUCTORES
 */
$app->post('/conductores/create/', function () use ($app) {
    $nombre = $app->request()->post('nombre');
    $correo = $app->request()->post('correo');
    $clave = $app->request()->post('clave');
    $imagen = $app->request()->post('imagen');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->createConductor($nombre, $correo, $clave, $imagen);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Conductor creado con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "Ya existe este conductor. Por favor verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});
$app->post('/vehiculos1/create/', function () use ($app) {
    $imagen_vehiculo = "https://armorcar.bonsai.com.ec/api/upload/images/admin/" . $app->request()->post('imagen_vehiculo');
    $cliente = $app->request()->post('cliente');
    $codigo_armorcar = $app->request()->post('codigo_armorcar');
    $fecha_entregado = $app->request()->post('fecha_entregado');
    $garantia = $app->request()->post('garantia');
    $placa = $app->request()->post('placa');
    $chasis = $app->request()->post('chasis');
    $marca_vehiculo =   $app->request()->post('marca_vehiculo');
    $modelo_vehiculo = $app->request()->post('modelo_vehiculo');
    $compania_vehiculo = $app->request()->post('compania_vehiculo');
    $anio = $app->request()->post('anio');
    $color = $app->request()->post('color');
    $tonalidad = $app->request()->post('tonalidad');
    $nivel_blindaje = $app->request()->post('nivel_blindaje');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->createVehiculo1($imagen_vehiculo, $cliente, $codigo_armorcar, $fecha_entregado, $garantia, $placa, $chasis, $marca_vehiculo, $modelo_vehiculo, $compania_vehiculo, $anio, $color, $tonalidad, $nivel_blindaje);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Vehiculo creado con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "Ya existe un vehículo con esta placa. Por favor verifique nuevamente los datos";
    } else if ($resultado == CODIGO_ARMORCAR_EXISTE) {
        $response["error"] = true;
        $response["msg"] = "Ya existe un vehículo con este código armorcar";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/conductores/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getConductores();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["conductores"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});
$app->get('/vehiculos/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getVehiculos();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["vehiculos"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->get('/conductor/:id_conductor', function ($id_conductor) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getConductorById($id_conductor);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["conductores"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El conductor no existe";
    }
    echoRespnse(200, $response);
});

$app->post('/conductor/edit/', function () use ($app) {
    $id_conductor = $app->request()->post('id_conductor');
    $nombre = $app->request()->post('nombre');
    $correo = $app->request()->post('correo');
    $clave = $app->request()->post('clave');
    $imagen = $app->request()->post('imagen');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->editConductor($nombre, $correo, $clave,  $imagen, $id_conductor);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Conductor modificado con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/vehiculos1/edit/', function () use ($app) {

    $imagen_vehiculo = $app->request()->post('imagen_vehiculo');
    $cliente = $app->request()->post('cliente');
    $codigo_armorcar = $app->request()->post('codigo_armorcar');
    $fecha_entregado = $app->request()->post('fecha_entregado');
    $garantia = $app->request()->post('garantia');
    $placa = $app->request()->post('placa');
    $chasis = $app->request()->post('chasis');
    $marca_vehiculo =   $app->request()->post('marca_vehiculo');
    $modelo_vehiculo = $app->request()->post('modelo_vehiculo');
    $compania_vehiculo = $app->request()->post('compania_vehiculo');
    $anio = $app->request()->post('anio');
    $color = $app->request()->post('color');
    $tonalidad = $app->request()->post('tonalidad');
    $nivel_blindaje = $app->request()->post('nivel_blindaje');
    $id_vehiculo = $app->request()->post('id_vehiculo');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->editVehiculos1($imagen_vehiculo, $cliente, $codigo_armorcar, $fecha_entregado, $garantia, $placa, $chasis, $marca_vehiculo, $modelo_vehiculo, $compania_vehiculo, $anio, $color, $tonalidad, $nivel_blindaje, $id_vehiculo);

    //var_dump($resultado);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Vehiculo modificado con éxito.";
    } else if ($resultado == CODIGO_ARMORCAR_EXISTE) {
        $response["error"] = true;
        $response["msg"] = "Ya existe este codigo armorcar.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "Ya existe un vehículo con esta placa.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la edicion. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/conductor/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id_conductor = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteConductor($id_conductor);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El conductor ha sido eliminado";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/conductor/login/', function () use ($app) {
    verifyRequiredParams(array('correo', 'clave'));
    $correo = $app->request()->post('correo');
    $clave = $app->request()->post('clave');
    $dispositivo = $app->request()->post('dispositivo');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->conductorLogin($correo, $clave, $dispositivo);

    if ($resultado == 2) {
        $datosusuario = $db->getConductorByCorreo($correo);
        $response["error"] = false;
        $response["msg"] = "Inicio éxitoso";
        $response["conductor"] = $datosusuario;
    } else if ($resultado == 1) {
        $response["error"] = true;
        $response["msg"] = "La contraseña es incorrecta.";
    } else {
        $response["error"] = true;
        $response["msg"] = "El conductor no se encuentra registrado";
    }
    echoRespnse(200, $response);
});

$app->get('/conductor/citas/:id_conductor', function ($id_conductor) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getCitasByConductor($id_conductor);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["citas"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El usuario no tiene citas";
    }
    echoRespnse(200, $response);
});

$app->post('/conductor/position/', function () use ($app) {
    $response = array();
    $id_conductor = $app->request()->post('id_conductor');
    $latitud = $app->request()->post('latitud');
    $longitud = $app->request()->post('longitud');
    $db = new DbHandler();
    echo "latitud";
    $resultado = $db->updateConductorPosition($id_conductor, $latitud, $longitud);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Posición Actualizada";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/conductor/asignar/', function () use ($app) {
    $response = array();
    $id_conductor = $app->request()->post('id_conductor');
    $id_cita = $app->request()->post('id_cita');
    $db = new DbHandler();
    $resultado = $db->asignarConductor($id_conductor, $id_cita);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Conductor Asignado";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

/**
 * MÉTODOS DE PAGOS
 */
$app->post('/metodos_pago/create/', function () use ($app) {
    verifyRequiredParams(array('nombre'));
    $nombre = $app->request()->post('nombre');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->createMetodoPago($nombre);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Método de pago creado con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "Ya existe este método de pago. Por favor verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/metodos_pago/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getMetodosPago();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["pagos"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->get('/metodos_pago/:id_pagos', function ($id_pagos) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getMetodosPagoById($id_pagos);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["pagos"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El método de pago no existe";
    }
    echoRespnse(200, $response);
});

$app->post('/metodos_pago/edit/', function () use ($app) {
    verifyRequiredParams(array('id_pagos', 'nombre'));
    $id_pagos = $app->request()->post('id_pagos');
    $nombre = $app->request()->post('nombre');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->editMetodoPago($nombre, $id_pagos);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Método de pago modificado con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/metodos_pago/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id_pagos = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteMetodoPago($id_pagos);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El método de pago ha sido eliminado";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

/**
 * ASISTENTES
 */
$app->post('/asistentes/create/', function () use ($app) {
    verifyRequiredParams(array('nombre', 'correo', 'clave'));
    $nombre = $app->request()->post('nombre');
    $correo = $app->request()->post('correo');
    $clave = $app->request()->post('clave');
    $imagen = $app->request()->post('imagen');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->createAsistente($nombre, $correo, $clave, $imagen);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "El asesor ha sido creado con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "El usuario ya existe. Verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/asistente/:id', function ($id) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getAsistenteById($id);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["asistente"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El usuario no existe";
    }
    echoRespnse(200, $response);
});

$app->post('/asistente/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id_asistente = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteAsistente($id_asistente);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El asistente ha sido eliminado";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/asistente/edit/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('nombre', 'correo'));
    $id_asistente = $app->request()->post('id_asistente');
    $nombre = $app->request()->post('nombre');
    $correo = $app->request()->post('correo');
    $password = $app->request()->post('clave');
    $imagen = $app->request()->post('imagen');
    $db = new DbHandler();
    $resultado = $db->updateAsistenteData($id_asistente, $nombre, $correo, $password, $imagen !== null ? $imagen : null);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Los datos del asistente han sido actualizada";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/asistentes/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getAsistente();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["asistentes"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->post('/asistente/login/', function () use ($app) {
    verifyRequiredParams(array('correo', 'clave'));
    $correo = $app->request()->post('correo');
    $clave = $app->request()->post('clave');
    $dispositivo = $app->request()->post('dispositivo');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->asistenteLogin($correo, $clave, $dispositivo);

    if ($resultado == 2) {
        $datosusuario = $db->getAsistenteByCorreo($correo);
        $response["error"] = false;
        $response["msg"] = "Inicio éxitoso";
        $response["asistente"] = $datosusuario;
    } else if ($resultado == 1) {
        $response["error"] = true;
        $response["msg"] = "La contraseña es incorrecta.";
    } else {
        $response["error"] = true;
        $response["msg"] = "El usuario no se encuentra registrado";
    }
    echoRespnse(200, $response);
});

$app->post('/asistente/password/reset/', function () use ($app) {
    verifyRequiredParams(array('correo'));
    $correo = $app->request()->post('correo');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->setTemporaryPasswordAsistente($correo);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Se ha enviado una nueva contraseña temporal al correo ingresado.";
    } else if ($resultado == RECORD_DOES_NOT_EXIST) {
        $response["error"] = true;
        $response["msg"] = "El correo ingresado no existe en asistentes.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error al intentar recuperar la contraseña.";
    }
    echoRespnse(200, $response);
});

$app->get('/asistente/citas/:id_asistente', function ($id_asistente) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getCitasByAsistente($id_asistente);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["citas"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El usuario no tiene citas";
    }
    echoRespnse(200, $response);
});

$app->post('/asistente/position/', function () use ($app) {
    $response = array();
    $id_asistente = $app->request()->post('id_asistente');
    $latitud = $app->request()->post('latitud');
    $longitud = $app->request()->post('longitud');
    $db = new DbHandler();
    echo "latitud";
    $resultado = $db->updateAsistentePosition($id_asistente, $latitud, $longitud);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Posición Actualizada";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});


/**
 * AGENDAR CITAS
 */
$app->post('/citas/create/', function () use ($app) {
    $id_cliente = $app->request()->post('id_cliente');
    $taller = $app->request()->post('taller');
    $vehiculo = $app->request()->post('vehiculo');
    $fecha = $app->request()->post('fecha');
    $hora = $app->request()->post('hora');
    $direccion = $app->request()->post('direccion');
    $motivo_cita = $app->request()->post('motivo_cita');
    $latitud = $app->request()->post('latitud');
    $longitud = $app->request()->post('longitud');
    $id_plan = $app->request()->post('id_plan');
    $coffe = $app->request()->post('type_coffe');
    $sugar = $app->request()->post('type_sugar');
    $motivo_preventivo = $app->request()->post('motivo_preventivo');

    $response = array();
    $db = new DbHandler();
    $resultado = $db->createCita($id_cliente, $taller, $vehiculo, $fecha, $hora, $direccion, $motivo_cita, $latitud, $longitud, $id_plan, $coffe, $sugar, $motivo_preventivo);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Cita registrada con éxito.";
    } else if ($resultado == ACCESS_DENIED) {
        $response["error"] = true;
        $response["msg"] = "Las citas para el mantenimiento preventivo y correctivo solo pueden ser agendadas hasta las 10:30am."; // 11:00
    } else if ($resultado == RECORD_DOES_NOT_APPLY) {
        $response["error"] = true;
        $response["msg"] = "Ya existe una cita agendada en ese horario. Por favor seleccione otra fecha u hora.";
    } else if ($resultado == OPERATION_FULL) {
        $response["error"] = true;
        $response["msg"] = "Para el mantenimiento Express no se puede agendar citas después de las 4:00pm";
    } else if ($resultado == OUT_OF_RANGE) {
        $response["error"] = true;
        // $response["msg"] = "Las citas deben agendarse dentro de 48 horas laborables.";
        $response["msg"] = "Los mantenimientos correctivos deben agendarse después de 24 horas laborables a partir de la fecha actual.";
    } else if ($resultado == INVALID) {
        $response["error"] = true;
        $response["msg"] = "Lo sentimos, no se puede agendar citas los días Sábados y Domingos.";
    } else if ($resultado == -10) {
        $response["error"] = true;
        $response["msg"] = "No atendemos los días feriados";
    } else if ($resultado == -11) {
        $response["error"] = true;
        $response["msg"] = "Los horarios de atención disponibles son 8:15 - 8:45 - 9:15 - 9:45 ";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/citas/reagendar/', function () use ($app) {
    $id_cita = $app->request()->post('id_cita');
    $id_cliente = $app->request()->post('id_cliente');
    $taller = $app->request()->post('taller');
    $vehiculo = $app->request()->post('vehiculo');
    $fecha = $app->request()->post('fecha');
    $hora = $app->request()->post('hora');
    $direccion = $app->request()->post('direccion');
    $latitud = $app->request()->post('latitud');
    $longitud = $app->request()->post('longitud');
    $id_plan = $app->request()->post('id_plan');
    $response = array();
    $db = new DbHandler();
    $cita_data = $db->getCitasByIdShort($id_cita);
    $cliente = $cita_data["id_cliente"]["nombre"];
    $dispositivo_asesor = $cita_data["asistente"]["dispositivo"];
    $resultado = $db->reagendarCitas($id_cliente, $taller, $vehiculo, $fecha, $hora, $direccion, $latitud, $longitud, $id_plan, $id_cita);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $db->sendNotificacionAsesorCitaReagendada($dispositivo_asesor, $cliente, $fecha, $hora);
        $response["error"] = false;
        $response["msg"] = "Cita registrada con éxito.";
    } else if ($resultado == ACCESS_DENIED) {
        $response["error"] = true;
        $response["msg"] = "Las citas para el mantenimiento preventivo y correctivo solo pueden ser agendadas hasta las 10:30am."; // 11:00
    } else if ($resultado == NO_PUEDE) {
        $response["error"] = true;
        $response["msg"] = "Las citas express solo pueden ser agendadas hasta las 04:00pm.";
    } else if ($resultado == RECORD_DOES_NOT_APPLY) {
        $response["error"] = true;
        $response["msg"] = "Ya existe una cita agendada en ese horario. Por favor seleccione otra fecha u hora.";
    } else if ($resultado == OPERATION_FULL) {
        $response["error"] = true;
        $response["msg"] = "No puede agendar citas después de las 4:00pm";
    } else if ($resultado == OUT_OF_RANGE) {
        $response["error"] = true;
        $response["msg"] = "Para retiro de vehículos debe agendar con 48 horas de anticipación.";
    } else if ($resultado == INVALID) {
        $response["error"] = true;
        $response["msg"] = "Lo sentimos, no se puede agendar citas los días Sábados y Domingos.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/citas/reagendar2/', function () use ($app) {
    $id_cita = $app->request()->post('id_cita');
    $id_cliente = $app->request()->post('id_cliente');
    $taller = $app->request()->post('taller');
    $vehiculo = $app->request()->post('vehiculo');
    $fecha = $app->request()->post('fecha');
    $hora = $app->request()->post('hora');
    $direccion = $app->request()->post('direccion');
    $motivo_cita = $app->request()->post('motivo_cita');
    $latitud = $app->request()->post('latitud');
    $longitud = $app->request()->post('longitud');
    $id_plan = $app->request()->post('id_plan');
    $coffe = $app->request()->post('type_coffe');
    $sugar = $app->request()->post('type_sugar');
    $response = array();

    $db = new DbHandler();
    $cita_data = $db->getCitasByIdShort($id_cita);
    $cliente = $cita_data["id_cliente"]["nombre"];
    //$dispositivo_asesor = $cita_data["asistente"]["dispositivo"];

    $resultado = $db->reagendarCitas2($id_cliente, $taller, $vehiculo, $fecha, $hora, $direccion, $motivo_cita, $latitud, $longitud, $id_plan, $id_cita, $coffe, $sugar);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Cita registrada con éxito.";
    } else if ($resultado == ACCESS_DENIED) {
        $response["error"] = true;
        $response["msg"] = "Las citas para el mantenimiento preventivo y correctivo solo pueden ser agendadas hasta las 10:30am."; // 11:00
    } else if ($resultado == RECORD_DOES_NOT_APPLY) {
        $response["error"] = true;
        $response["msg"] = "Ya existe una cita agendada en ese horario. Por favor seleccione otra fecha u hora.";
    } else if ($resultado == OPERATION_FULL) {
        $response["error"] = true;
        $response["msg"] = "Para el mantenimiento Express no se puede agendar citas después de las 4:00pm";
    } else if ($resultado == OUT_OF_RANGE) {
        $response["error"] = true;
        // $response["msg"] = "Las citas deben agendarse dentro de 48 horas laborables.";
        $response["msg"] = "Los mantenimientos correctivos deben agendarse después de 24 horas laborables a partir de la fecha actual.";
    } else if ($resultado == INVALID) {
        $response["error"] = true;
        $response["msg"] = "Lo sentimos, no se puede agendar citas los días Sábados y Domingos.";
    } else if ($resultado == -10) {
        $response["error"] = true;
        $response["msg"] = "No atendemos los días feriados";
    } else if ($resultado == -11) {
        $response["error"] = true;
        $response["msg"] = "Los horarios de atención disponibles son 8:15 - 8:45 - 9:15 - 9:45 ";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/citas/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getCitas();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["citas"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->get('/citas/completadas/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getCitasCompletadas();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["citas"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->get('/citas/canceladas/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getCitasCanceladas();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["citas"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->get('/citas/completadasByCliente/', function () use ($app) {
    $id_cliente = $app->request()->get('id_cliente');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getCitasCompletadasByCliente($id_cliente);
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["citas"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->post('/citas/edit/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id_asistente'));
    $id_cita = $app->request()->post('id_cita');
    $id_asistente = $app->request()->post('id_asistente');
    $db = new DbHandler();
    $asistente_data = $db->getAsistenteById($id_asistente);
    $cita_data = $db->getCitasByIdShort($id_cita);
    $dispositivo = $asistente_data["dispositivo"];
    $dispositivo_cliente = $cita_data["id_cliente"]["dispositivo"];
    $asistente = $asistente_data["nombre"];
    $cliente = $cita_data["id_cliente"]["nombre"];
    $fecha_hora = $cita_data["fecha"] . " " . $cita_data["hora"];
    $resultado = $db->updateCita($id_cita, $id_asistente);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $db->sendNotificacionCitaAsignada($dispositivo, $cliente, $fecha_hora);
        $db->sendNotificacionCitaAsignadaUser($dispositivo_cliente, $asistente);
        $response["error"] = false;
        $response["msg"] = "Los datos de la cita han sido actualizados";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/cita/reagendar/', function () use ($app) {
    $response = array();
    $id_cita = $app->request()->post('id_cita');
    $fecha = $app->request()->post('fecha');
    $hora = $app->request()->post('hora');
    $db = new DbHandler();
    $resultado = $db->reagendarCita($id_cita, $fecha, $hora);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Cita reagendada";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/cita/cancelar/', function () use ($app) {
    $response = array();
    $id_cita = $app->request()->post('id_cita');
    $id_vehiculo = $app->request()->post('id_vehiculo');
    $motivo = $app->request()->post('motivo');
    $db = new DbHandler();

    //$cita_data = $db->getCitasByIdShort2($id_cita);
    //$cliente = $cita_data["id_cliente"]["nombre"];
    //$fecha_hora = $cita_data["fecha"] . " " . $cita_data["hora"];
    //$dispositivo_conductor = $cita_data["conductor"]["dispositivo"];
    //$dispositivo_asesor = $cita_data["asistente"]["dispositivo"];

    $resultado = $db->cancelarCita($id_cita, $id_vehiculo, $motivo);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        //$db->sendNotificacionAsesorCitaCancelada($dispositivo_asesor, $cliente, $fecha_hora);
        //$db->sendNotificacionConductorCitaCancelada($dispositivo_conductor, $cliente, $fecha_hora);
        $response["error"] = false;
        $response["msg"] = "Cita cancelada exitosamente";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});
$app->post('/cita_tec/cancelar/', function () use ($app) {
    $response = array();
    $idCita = $app->request()->post('id_cita');
    $idVehiculo = $app->request()->post('id_vehiculo');
    $motivo = $app->request()->post('motivo');
    $db = new DbHandler();
    $resultado = $db->cancelarCita($idCita, $idVehiculo, $motivo);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["status"] = "success";
        $response["msg"] = "Cita eliminada exitosamente";
    } else {
        $response["status"] = "fail";
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});
$app->get('/meeting/finish/:idMeeting', function ($idMeeting) use ($app) {
    $db = new DbHandler();
    $result = $db->finishMeeting($idMeeting);

    $response = $app->response();
    $response['Content-Type'] = 'application/json';
    $response->write(json_encode($result));
});

$app->post('/update/citaEnCamino/', function () use ($app) {
    $response = array();
    $id_cita = $app->request()->post('id_cita');

    $db = new DbHandler();
    $cita_data = $db->getCitasById($id_cita);
    $dispositivo_cliente = $cita_data["id_cliente"]["dispositivo"];
    $conductor = $cita_data["id_conductor"]["nombre"];
    $resultado = $db->statusEnCamino($id_cita);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $db->sendNotificacionConductorOnWay($dispositivo_cliente, $conductor);
        $response["error"] = false;
        $response["msg"] = "Se le ha notificado al usuario que va en camino a retirar el vehículo";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/update/llegoDomicilio/', function () use ($app) {
    $response = array();
    $id_cita = $app->request()->post('id_cita');

    $db = new DbHandler();
    $cita_data = $db->getCitasById($id_cita);
    $dispositivo_cliente = $cita_data["id_cliente"]["dispositivo"];
    $conductor = $cita_data["id_conductor"]["nombre"];
    $resultado = $db->statusllegoDomicilio($id_cita);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $db->sendNotificacionConductorArrived($dispositivo_cliente, $conductor);
        $response["error"] = false;
        $response["msg"] = "Se le ha notificado al usuario que ha llegado al destino marcado";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/update/llegoTaller/', function () use ($app) {
    $response = array();
    $id_cita = $app->request()->post('id_cita');
    $db = new DbHandler();
    $vehiculo_data = $db->getCitasByIdVehiculoData($id_cita);
    $vehiculo = $vehiculo_data["vehiculo"]["modelo"];
    $dispositivo_cliente = $vehiculo_data["cliente"]["dispositivo"];

    $db = new DbHandler();
    $resultado = $db->statusllegoTaller($id_cita);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $db->sendNotificacionArrived($dispositivo_cliente, $vehiculo);
        $response["error"] = false;
        $response["msg"] = "Se le ha notificado al usuario que ha llegado al taller";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/cita/:id_cita', function ($id_cita) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getCitasById($id_cita);
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["cita"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->post('/cita/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id_cita = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteCita($id_cita);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El registro ha sido removido";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

/**
 * TIMELINE CITAS
 */
$app->get('/timeline/:id_vehiculo', function ($id_vehiculo) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getCitaTimeLine($id_vehiculo);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        //var_dump ($resultado);

        $response["error"] = false;
        $response["timeline"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    //var_dump ($response);
    //echo json_encode($response);
    echoRespnse(200, $response);
});

$app->get('/timelineCita/:id_cita', function ($id_cita) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getCitaTimeLineCita($id_cita);
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["timeline"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->get('/timeline_data/:id_timeline', function ($id_time) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getTimeLineById($id_time);
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["timeline"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->post('/timeline/pickup/', function () use ($app) {
    $response = array();
    $id_cita = $app->request()->post('id_cita');
    $db = new DbHandler();
    $cita_data = $db->getCitasByIdShort($id_cita);
    $asistente = $cita_data["asistente"]["nombre"];
    $dispositivo_cliente = $cita_data["id_cliente"]["dispositivo"];
    $resultado = $db->recibirVehiculo($id_cita);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $db->sendNotificacionOnWay($dispositivo_cliente, $asistente);
        $response["error"] = false;
        $response["msg"] = "Vehículo marcado.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/timeline/finish/', function () use ($app) {
    $response = array();
    $id_cita = $app->request()->post('id_cita');
    $id_cliente = $app->request()->post('id_cliente');
    $id_vehiculo = $app->request()->post('id_vehiculo');
    $db = new DbHandler();
    $resultado = $db->finishCita($id_cita, $id_cliente, $id_vehiculo);
    $cita_data = $db->getCitasByIdShort($id_cita);
    $dispositivo = $cita_data["id_cliente"]["dispositivo"];
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $db->sendNotificacionFinal($dispositivo);
        $response["error"] = false;
        $response["msg"] = "Cita terminada correctamente.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

/**
 * FORMULARIO INGRESO DE VEHÍCULO
 */
$app->post('/form_IngresoVehiculos/create/', function () use ($app) {
    $id_cliente = $app->request()->post('id_cliente');
    $id_cita = $app->request()->post('id_cita');
    $citas_registradas = $app->request()->post('citas_registradas');
    $prueba_ruta = $app->request()->post('prueba_ruta');
    $lavada_especial = $app->request()->post('lavada_especial');
    $servicio_movilidad = $app->request()->post('servicio_movilidad');
    $id_metodo_pago = $app->request()->post('id_metodo_pago');
    $fecha_actual = $app->request()->post('fecha_actual');
    $numero_cono = $app->request()->post('numero_cono');
    $cliente = $app->request()->post('cliente');
    $direccion = $app->request()->post('direccion');
    $telefono_oficina = $app->request()->post('telefono_oficina');
    $telefono_casa = $app->request()->post('telefono_casa');
    $telefono_celular = $app->request()->post('telefono_celular');
    $correo = $app->request()->post('correo');
    $modelo_auto = $app->request()->post('modelo_auto');
    $chasis = $app->request()->post('chasis');
    $motor = $app->request()->post('motor');
    $kilometraje = $app->request()->post('kilometraje');
    $color = $app->request()->post('color');
    $numero_placa = $app->request()->post('numero_placa');
    $fecha_venta = $app->request()->post('fecha_venta');
    $asistente = $app->request()->post('asistente');
    $fecha_entrega = $app->request()->post('fecha_entrega');
    $hora_entrega = $app->request()->post('hora_entrega');
    $precio_mantenimiento = $app->request()->post('precio_mantenimiento');
    $observaciones = $app->request()->post('observaciones');
    $antena = $app->request()->post('antena');
    $encendedor = $app->request()->post('encendedor');
    $llanta = $app->request()->post('llanta');
    $radio = $app->request()->post('radio');
    $moquetas = $app->request()->post('moquetas');
    $gata = $app->request()->post('gata');
    $plumas = $app->request()->post('plumas');
    $espejo = $app->request()->post('espejo');
    $herman = $app->request()->post('herman');
    $vidrio_electrico = $app->request()->post('vidrio_electrico');
    $extinguidor = $app->request()->post('extinguidor');
    $triangulos = $app->request()->post('triangulos');
    $llaves_ruedas = $app->request()->post('llaves_ruedas');
    $seguro_aros = $app->request()->post('seguro_aros');
    $cd = $app->request()->post('cd');
    $botiquin = $app->request()->post('botiquin');
    $signos = $app->request()->post('signos');
    $tapacubos = $app->request()->post('tapacubos');
    $tapagas = $app->request()->post('tapagas');
    $combustible = $app->request()->post('combustible');
    $abc_motor = $app->request()->post('abc_motor');
    $abc_precio = $app->request()->post('abc_precio');
    $cambio_aceite = $app->request()->post('cambio_aceite');
    $precio_cambio_aceite = $app->request()->post('precio_cambio_aceite');
    $problemas_clientes = $app->request()->post('problemas_clientes');
    $imagen_vehiculo = $app->request()->post('imagen_vehiculo');
    $firma = $app->request()->post('firma');


    $response = array();
    $db = new DbHandler();
    $resultado = $db->createFormIngresoVehiculo(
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
    );

    $vehiculo_data = $db->getCitasByIdVehiculoData($id_cita);
    $vehiculo = $vehiculo_data["vehiculo"]["modelo"];
    $dispositivo_cliente = $vehiculo_data["cliente"]["dispositivo"];

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        //$db->sendNotificacionArrived($dispositivo_cliente, $vehiculo);
        $response["error"] = false;
        $response["msg"] = "Información registrada con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "La información ya existe. Verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/form_IngresoVehiculos/createv2/', function () use ($app) {

    $id_cliente = $app->request()->post('id_cliente');
    $id_cita = $app->request()->post('id_cita');
    $citas_registradas = $app->request()->post('citas_registradas');
    $prueba_ruta = $app->request()->post('prueba_ruta');
    $servicio_movilidad = $app->request()->post('servicio_movilidad');
    $id_metodo_pago = $app->request()->post('id_metodo_pago');
    $fecha_actual = $app->request()->post('fecha_actual');
    $cliente = $app->request()->post('cliente');
    $direccion = $app->request()->post('direccion');
    $telefono_oficina = $app->request()->post('telefono_oficina');
    $telefono_casa = $app->request()->post('telefono_casa');
    $telefono_celular = $app->request()->post('telefono_celular');
    $correo = $app->request()->post('correo');
    $modelo_auto = $app->request()->post('modelo_auto');
    $chasis = $app->request()->post('chasis');
    $motor = $app->request()->post('motor');
    $kilometraje = $app->request()->post('kilometraje');
    $color = $app->request()->post('color');
    $numero_placa = $app->request()->post('numero_placa');
    $fecha_venta = $app->request()->post('fecha_venta');
    $asistente = $app->request()->post('asistente');
    $fecha_entrega = $app->request()->post('fecha_entrega');
    $hora_entrega = $app->request()->post('hora_entrega');
    $precio_mantenimiento = $app->request()->post('precio_mantenimiento');
    $observaciones = $app->request()->post('observaciones');
    $antena = $app->request()->post('antena');
    $parachoque_delantero = $app->request()->post('parachoque_delantero');
    $capo = $app->request()->post('capo');
    $guardafango_delanteroderecho = $app->request()->post('guardafango_delanteroderecho');
    $retrovisor_derecho = $app->request()->post('retrovisor_derecho');
    $puerta_delanteraderecha = $app->request()->post('puerta_delanteraderecha');
    $puerta_traseraderecha =  $app->request()->post('puerta_traseraderecha');
    $guardafango_traseroderecho = $app->request()->post('guardafango_traseroderecho');
    $parachoque_trasero = $app->request()->post('parachoque_trasero');
    $tapa_portamaletas = $app->request()->post('tapa_portamaletas');
    $guardafango_traseroizquierdo   = $app->request()->post('guardafango_traseroizquierdo');
    $guardafango_delanteroizquierdo = $app->request()->post('guardafango_delanteroizquierdo');
    $retrovisor_izquierdo   = $app->request()->post('retrovisor_izquierdo');
    $retrovisor_interior = $app->request()->post('retrovisor_interior');
    $puerta_delanteraizquierda = $app->request()->post('puerta_delanteraizquierda');
    $puerta_traseraizquierda = $app->request()->post('puerta_traseraizquierda');
    $techo = $app->request()->post('techo');
    $aros = $app->request()->post('aros');
    $operacion_controlllaves = $app->request()->post('operacion_controlllaves');
    $parasoles = $app->request()->post('parasoles');
    $cortinas_puertas = $app->request()->post('cortinas_puertas');
    $cortina_posterior = $app->request()->post('cortina_posterior');
    $techo_interior = $app->request()->post('techo_interior');
    $panel = $app->request()->post('panel');
    $luces_panel = $app->request()->post('luces_panel');
    $palanca_cambios = $app->request()->post('palanca_cambios');
    $volante = $app->request()->post('volante');
    $bocina = $app->request()->post('bocina');
    $limpia_parabrisas = $app->request()->post('limpia_parabrisas');
    $luces_freno = $app->request()->post('luces_freno');
    $direccionales = $app->request()->post('direccionales');
    $faros_delanteros = $app->request()->post('faros_delanteros');
    $faros_traseros = $app->request()->post('faros_traseros');
    $acondicionador_aire = $app->request()->post('acondicionador_aire');
    $bateria = $app->request()->post('bateria');
    $alarma = $app->request()->post('alarma');
    $antena_celular = $app->request()->post('antena_celular');
    $cinturones_seguridad = $app->request()->post('cinturones_seguridad');
    $luces_estribo = $app->request()->post('luces_estribo');
    $luces_puerta   = $app->request()->post('luces_puerta');
    $telefono_celularconexion = $app->request()->post('telefono_celularconexion');
    $herramientas = $app->request()->post('herramientas');
    $sunroof = $app->request()->post('sunroof');
    $parasol_derecho = $app->request()->post('parasol_derecho');
    $parasol_izquierdo = $app->request()->post('parasol_izquierdo');
    $freno_mano = $app->request()->post('freno_mano');
    $luces_interiores = $app->request()->post('luces_interiores');
    $perno_seguridad = $app->request()->post('perno_seguridad');
    $parlantes = $app->request()->post('parlantes');
    $mascarilla = $app->request()->post('mascarilla');
    $asiento_conductor = $app->request()->post('asiento_conductor');
    $asiento_copiloto = $app->request()->post('asiento_copiloto');
    $asiento_traseroderecho = $app->request()->post('asiento_traseroderecho');
    $asiento_traseroizquierdo = $app->request()->post('asiento_traseroizquierdo');
    $sensorparqueo_trasero = $app->request()->post('sensorparqueo_trasero');
    $sensorparqueo_delantero = $app->request()->post('sensorparqueo_delantero');
    $pernos_llantas = $app->request()->post('pernos_llantas');
    $vidrios = $app->request()->post('vidrios');
    $botiquin_generico = $app->request()->post('botiquin_generico');
    $botiquin_original = $app->request()->post('botiquin_original');
    $manual_vehiculo = $app->request()->post('manual_vehiculo');
    $parrilla_techo = $app->request()->post('parrilla_techo');
    $emblema_delantero = $app->request()->post('emblema_delantero');
    $emblema_trasero = $app->request()->post('emblema_trasero');
    $tapiceria_adelante = $app->request()->post('tapiceria_adelante');
    $tapiceria_atras = $app->request()->post('tapiceria_atras');
    $alfombras = $app->request()->post('alfombras');
    $combustible = $app->request()->post('combustible');
    $problemas_clientes = $app->request()->post('problemas_clientes');
    $imagen_vehiculo = $app->request()->post('imagen_vehiculo');
    $firma = $app->request()->post('firma');




    $response = array();
    $db = new DbHandler();
    $resultado = $db->createFormIngresoVehiculoV2($id_cliente, $id_cita, $citas_registradas, $prueba_ruta, $servicio_movilidad, $id_metodo_pago, $fecha_actual, $cliente, $direccion, $telefono_oficina, $telefono_casa, $telefono_celular, $correo, $modelo_auto, $chasis, $motor, $kilometraje, $color, $numero_placa, $fecha_venta, $asistente, $fecha_entrega, $hora_entrega, $precio_mantenimiento, $observaciones, $antena, $parachoque_delantero, $capo, $guardafango_delanteroderecho, $retrovisor_derecho, $puerta_delanteraderecha, $puerta_traseraderecha, $guardafango_traseroderecho, $parachoque_trasero, $tapa_portamaletas, $guardafango_traseroizquierdo, $guardafango_delanteroizquierdo, $retrovisor_izquierdo, $retrovisor_interior, $puerta_delanteraizquierda, $puerta_traseraizquierda, $techo, $aros, $operacion_controlllaves, $parasoles, $cortinas_puertas, $cortina_posterior, $techo_interior, $panel, $luces_panel, $palanca_cambios, $volante, $bocina, $limpia_parabrisas, $luces_freno, $direccionales, $faros_delanteros, $faros_traseros, $acondicionador_aire, $bateria, $alarma, $antena_celular, $cinturones_seguridad, $luces_estribo, $luces_puerta, $telefono_celularconexion, $herramientas, $sunroof, $parasol_derecho, $parasol_izquierdo, $freno_mano, $luces_interiores, $perno_seguridad, $parlantes, $mascarilla, $asiento_conductor, $asiento_copiloto, $asiento_traseroderecho, $asiento_traseroizquierdo, $sensorparqueo_trasero, $sensorparqueo_delantero, $pernos_llantas, $vidrios, $botiquin_generico, $botiquin_original, $manual_vehiculo, $parrilla_techo, $emblema_delantero, $emblema_trasero, $tapiceria_adelante, $tapiceria_atras, $alfombras, $combustible, $problemas_clientes, $imagen_vehiculo, $firma);

    $vehiculo_data = $db->getCitasByIdVehiculoData($id_cita);
    $vehiculo = $vehiculo_data["vehiculo"]["modelo"];
    $dispositivo_cliente = $vehiculo_data["cliente"]["dispositivo"];

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        //$db->sendNotificacionArrived($dispositivo_cliente, $vehiculo);
        $response["error"] = false;
        $response["msg"] = "Información registrada con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "La información ya existe. Verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/form_IngresoVehiculos2/create/', function () use ($app) {
    $id_cliente = $app->request()->post('id_cliente');
    $id_cita = $app->request()->post('id_cita');
    $citas_registradas = $app->request()->post('citas_registradas');
    $prueba_ruta = $app->request()->post('prueba_ruta');
    $lavada_especial = $app->request()->post('lavada_especial');
    $servicio_movilidad = $app->request()->post('servicio_movilidad');
    $id_metodo_pago = $app->request()->post('id_metodo_pago');
    $fecha_actual = $app->request()->post('fecha_actual');
    $numero_cono = $app->request()->post('numero_cono');
    $cliente = $app->request()->post('cliente');
    $direccion = $app->request()->post('direccion');
    $telefono_oficina = $app->request()->post('telefono_oficina');
    $telefono_casa = $app->request()->post('telefono_casa');
    $telefono_celular = $app->request()->post('telefono_celular');
    $correo = $app->request()->post('correo');
    $modelo_auto = $app->request()->post('modelo_auto');
    $chasis = $app->request()->post('chasis');
    $motor = $app->request()->post('motor');
    $kilometraje = $app->request()->post('kilometraje');
    $color = $app->request()->post('color');
    $numero_placa = $app->request()->post('numero_placa');
    $fecha_venta = $app->request()->post('fecha_venta');
    $asistente = $app->request()->post('asistente');
    $fecha_entrega = $app->request()->post('fecha_entrega');
    $hora_entrega = $app->request()->post('hora_entrega');
    $precio_mantenimiento = $app->request()->post('precio_mantenimiento');
    $observaciones = $app->request()->post('observaciones');
    $antena = $app->request()->post('antena');
    $encendedor = $app->request()->post('encendedor');
    $llanta = $app->request()->post('llanta');
    $radio = $app->request()->post('radio');
    $moquetas = $app->request()->post('moquetas');
    $gata = $app->request()->post('gata');
    $plumas = $app->request()->post('plumas');
    $espejo = $app->request()->post('espejo');
    $herman = $app->request()->post('herman');
    $vidrio_electrico = $app->request()->post('vidrio_electrico');
    $extinguidor = $app->request()->post('extinguidor');
    $triangulos = $app->request()->post('triangulos');
    $llaves_ruedas = $app->request()->post('llaves_ruedas');
    $seguro_aros = $app->request()->post('seguro_aros');
    $cd = $app->request()->post('cd');
    $botiquin = $app->request()->post('botiquin');
    $signos = $app->request()->post('signos');
    $tapacubos = $app->request()->post('tapacubos');
    $tapagas = $app->request()->post('tapagas');
    $combustible = $app->request()->post('combustible');
    $abc_motor = $app->request()->post('abc_motor');
    $abc_precio = $app->request()->post('abc_precio');
    $cambio_aceite = $app->request()->post('cambio_aceite');
    $precio_cambio_aceite = $app->request()->post('precio_cambio_aceite');
    $problemas_clientes = $app->request()->post('problemas_clientes');
    $imagen_vehiculo = $app->request()->post('imagen_vehiculo');

    $response = array();
    $db = new DbHandler();
    $resultado = $db->createFormIngresoVehiculo2(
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
    );

    $vehiculo_data = $db->getCitasByIdVehiculoData($id_cita);
    $vehiculo = $vehiculo_data["vehiculo"]["modelo"];
    $dispositivo_cliente = $vehiculo_data["cliente"]["dispositivo"];

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Información registrada con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "La información ya existe. Verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/form_ingreso/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getAllForms();
    if ($resultado != []) {
        $response["error"] = false;
        $response["formularios"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->get('/form/citas/:id_cita', function ($id_cita) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getFormByCitas($id_cita);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["form"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "No se pudo cargar la data";
    }
    echoRespnse(200, $response);
});


$app->get('/form/citas2/:id_cita', function ($id_cita) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getFormByCitas2($id_cita);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["form"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "No se pudo cargar la data";
    }
    echoRespnse(200, $response);
});

$app->get('/form_ingreso/:id_form', function ($id_form) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getFormVehiculosById($id_form);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["form"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El form no existe";
    }
    echoRespnse(200, $response);
});

$app->get('/form/:id_form', function ($id_form) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getFormById($id_form);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["form"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El form no existe";
    }
    echoRespnse(200, $response);
});

$app->post('/form/edit/', function () use ($app) {
    $id_form = $app->request()->post('id_form');
    $id_cliente = $app->request()->post('id_cliente');
    $id_cita = $app->request()->post('id_cita');
    $citas_registradas = $app->request()->post('citas_registradas');
    $prueba_ruta = $app->request()->post('prueba_ruta');
    $lavada_especial = $app->request()->post('lavada_especial');
    $servicio_movilidad = $app->request()->post('servicio_movilidad');
    $id_metodo_pago = $app->request()->post('id_metodo_pago');
    $fecha_actual = $app->request()->post('fecha_actual');
    $numero_cono = $app->request()->post('numero_cono');
    $cliente = $app->request()->post('cliente');
    $direccion = $app->request()->post('direccion');
    $telefono_oficina = $app->request()->post('telefono_oficina');
    $telefono_casa = $app->request()->post('telefono_casa');
    $telefono_celular = $app->request()->post('telefono_celular');
    $correo = $app->request()->post('correo');
    $modelo_auto = $app->request()->post('modelo_auto');
    $chasis = $app->request()->post('chasis');
    $motor = $app->request()->post('motor');
    $kilometraje = $app->request()->post('kilometraje');
    $color = $app->request()->post('color');
    $numero_placa = $app->request()->post('numero_placa');
    $fecha_venta = $app->request()->post('fecha_venta');
    $asistente = $app->request()->post('asistente');
    $fecha_entrega = $app->request()->post('fecha_entrega');
    $hora_entrega = $app->request()->post('hora_entrega');
    $precio_mantenimiento = $app->request()->post('precio_mantenimiento');
    $observaciones = $app->request()->post('observaciones');
    $antena = $app->request()->post('antena');
    $encendedor = $app->request()->post('encendedor');
    $llanta = $app->request()->post('llanta');
    $radio = $app->request()->post('radio');
    $moquetas = $app->request()->post('moquetas');
    $gata = $app->request()->post('gata');
    $plumas = $app->request()->post('plumas');
    $espejo = $app->request()->post('espejo');
    $herman = $app->request()->post('herman');
    $vidrio_electrico = $app->request()->post('vidrio_electrico');
    $extinguidor = $app->request()->post('extinguidor');
    $triangulos = $app->request()->post('triangulos');
    $llaves_ruedas = $app->request()->post('llaves_ruedas');
    $seguro_aros = $app->request()->post('seguro_aros');
    $cd = $app->request()->post('cd');
    $botiquin = $app->request()->post('botiquin');
    $signos = $app->request()->post('signos');
    $tapacubos = $app->request()->post('tapacubos');
    $tapagas = $app->request()->post('tapagas');
    $combustible = $app->request()->post('combustible');
    $abc_motor = $app->request()->post('abc_motor');
    $abc_precio = $app->request()->post('abc_precio');
    $cambio_aceite = $app->request()->post('cambio_aceite');
    $precio_cambio_aceite = $app->request()->post('precio_cambio_aceite');
    $problemas_clientes = $app->request()->post('problemas_clientes');
    $imagen_vehiculo = $app->request()->post('imagen_vehiculo');
    $response = array();

    $db = new DbHandler();
    $resultado = $db->updateFormIngreso(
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
    );

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Datos actualizados";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/form/revisada/', function () use ($app) {
    $id_cita = $app->request()->post('id_cita');
    $response = array();

    $db = new DbHandler();
    $resultado = $db->setRevisado($id_cita);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Datos revisados";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/form/firma/', function () use ($app) {
    $id_cita = $app->request()->post('id_cita');
    $imagen_firma = $app->request()->post('imagen_firma');
    $response = array();

    $db = new DbHandler();
    $resultado = $db->saveFirma($id_cita, $imagen_firma);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Firma enviadas";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/upload/imagenproforma', function () use ($app) {
    $id_cita = $app->request()->post('id_cita');
    $linkimagen = $app->request()->post('linkimagen');
    $response = array();

    $db = new DbHandler();
    $resultado = $db->saveImagenProforma($id_cita, $linkimagen);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Imagen enviada";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/form/observaciones/', function () use ($app) {
    $id_cita = $app->request()->post('id_cita');
    $observaciones = $app->request()->post('observaciones');
    $response = array();

    $db = new DbHandler();
    $resultado = $db->saveObservaciones($id_cita, $observaciones);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Observaciones enviadas";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/form/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id_form = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteForm($id_form);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El registro ha sido removido";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

/**
 * FORMULARIO MANTENIMIENTO
 */
$app->post('/form_trabajo/create/', function () use ($app) {
    $id_cita = $app->request()->post('id_cita');
    $tipo_mantenimiento = $app->request()->post('tipo_mantenimiento');
    $descripcion_trabajo = $app->request()->post('descripcion_trabajo');
    $intervalo_mantenimiento = $app->request()->post('intervalo_mantenimiento');
    $archivo = $app->request()->post('archivo');
    $precio = $app->request()->post('precio');
    $fin = $app->request()->post('fin_mantenimiento');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->createTrabajo($id_cita, $tipo_mantenimiento, $descripcion_trabajo, $intervalo_mantenimiento, $archivo, $precio, $fin);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Trabajo registrado con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

/**
 * ESTADOS
 */
$app->get('/estados/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getEstados();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["estados"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->post('/estado/edit/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id_estado'));
    $id_estado = $app->request()->post('id_estado');
    $nombre = $app->request()->post('nombre');
    $db = new DbHandler();
    $resultado = $db->updateEstado($id_estado, $nombre);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Datos actualizados";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/estado/:id_estado', function ($id_estado) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getEstadoById($id_estado);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["estado"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El estado no existe";
    }
    echoRespnse(200, $response);
});

/**
 * PAGOS
 */
$app->post('/pago/create/', function () use ($app) {
    $response = array();
    $id_cita = $app->request()->post('id_cita');
    $id_cliente = $app->request()->post('id_cliente');
    $id_vehiculo = $app->request()->post('id_vehiculo');
    $monto = $app->request()->post('monto');
    $transaction_id = $app->request()->post('transaction_id');
    $auth_code_mail = $app->request()->post('auth_code_mail');
    $db = new DbHandler();
    $cita_data = $db->getCitasByIdShort($id_cita);
    $dispositivo = $cita_data["asistente"]["dispositivo"];
    $cliente = $cita_data["id_cliente"]["nombre"];
    $correo = $cita_data["id_cliente"]["correo"];
    $vehiculo_data = $db->getVehiculoById($id_vehiculo);
    $vehiculo = $vehiculo_data["modelo"]["descripcion"];
    $resultado = $db->createPago($id_cita, $id_cliente, $id_vehiculo, $monto, $correo, $vehiculo, $transaction_id, $auth_code_mail);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        //$db->sendNotificacionPaid($dispositivo, $cliente);
        $response["error"] = false;
        $response["msg"] = "Proforma validada correctamente";
    } else {
        $response["error"] = true;
        $response["msg"] = "No se pudo validar su proforma en este momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/pago/error/', function () use ($app) {
    $json = $app->request()->getBody();
    $data = json_decode($json, true);

    $db = new DbHandler();
    $result = $db->insertPaymentError($data);
    $response = $app->response();
    $response['Content-Type'] = 'application/json';
    $response->write(json_encode($result));
});

/**
 * CONTACTOS
 */
$app->post('/contactos/create/', function () use ($app) {
    $correo = $app->request()->post('correo');
    $telefono = $app->request()->post('telefono');
    $mensaje = $app->request()->post('mensaje');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->createContacto($correo, $telefono, $mensaje);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Contacto creado con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "Ya existe este contacto. Por favor verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/contactos/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getContactos();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["contactos"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->get('/contactos/:id_contacto', function ($id_contacto) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getContactosById($id_contacto);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["contactos"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El contacto no existe";
    }
    echoRespnse(200, $response);
});

$app->post('/contactos/edit/', function () use ($app) {
    $id_contacto = $app->request()->post('id_contacto');
    $correo = $app->request()->post('correo');
    $telefono = $app->request()->post('telefono');
    $mensaje = $app->request()->post('mensaje');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->editContacto($correo, $telefono, $mensaje, $id_contacto);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Contacto modificado con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/contacto/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id_contacto = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteContacto($id_contacto);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El contacto ha sido eliminado";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

/**
 * MANTENIMIENTOS
 */
$app->post('/mantenimientos/create/', function () use ($app) {
    $nombre = $app->request()->post('nombre');
    $caracteristicas = $app->request()->post('caracteristicas');
    $tiempo = $app->request()->post('tiempo');
    $imagen = $app->request()->post('imagen');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->createPlanMantenimiento($nombre, $caracteristicas, $tiempo, $imagen);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Plan de mantenimiento creado con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "Ya existe este plan de mantenimiento. Por favor verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/mantenimientos/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getPlanMantenimiento();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["mantenimientos"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->get('/mantenimientos/:id_plan', function ($id_plan) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getPlanMantenimientoById($id_plan);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["mantenimientos"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El plan de mantenimiento no existe";
    }
    echoRespnse(200, $response);
});

$app->post('/mantenimientos/edit/', function () use ($app) {
    $id_plan = $app->request()->post('id_plan');
    $nombre = $app->request()->post('nombre');
    $caracteristicas = $app->request()->post('caracteristicas');
    $tiempo = $app->request()->post('tiempo');
    $imagen = $app->request()->post('imagen');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->editPlan($nombre, $caracteristicas, $tiempo, $imagen, $id_plan);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Plan de mantenimiento modificado con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/mantenimiento/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id_plan = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deletePlan($id_plan);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El plan de mantenimiento ha sido eliminado";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

/**
 * EVENTOS Y SALA
 */
$app->post('/eventos_salas/create/', function () use ($app) {
    $tipo = $app->request()->post('tipo');
    $titulo = $app->request()->post('titulo');
    $imagen = $app->request()->post('imagen');
    $parrafo = $app->request()->post('parrafo');
    $string_msg = "";
    if ($imagen == "") {
        $imagen = "eventos_salas/AUDI-NEGRO.png";
    }
    $response = array();
    $db = new DbHandler();
    $resultado = $db->createEventoSala($tipo, $titulo, $imagen, $parrafo);

    if ($tipo == "E") {
        $tipo = "Evento creado";
        $string_msg = " ese evento.";
    }
    if ($tipo == "S") {
        $tipo = "Sala de prensa creada";
        $string_msg = " esa sala de prensa.";
    }

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = $tipo . " con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "Ya existe" . $string_msg . "Por favor verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/evento_sala/edit/', function () use ($app) {
    $id = $app->request()->post('id');
    $tipo = $app->request()->post('tipo');
    $titulo = $app->request()->post('titulo');
    $imagen = $app->request()->post('imagen');
    $parrafo = $app->request()->post('parrafo');
    $string_msg = "";
    $response = array();
    $db = new DbHandler();
    $resultado = $db->editEventoSala($tipo, $titulo, $imagen, $parrafo, $id);

    if ($tipo == "E") {
        $tipo = "Evento modificado";
        $string_msg = " ese evento.";
    }
    if ($tipo == "S") {
        $tipo = "Sala de prensa modificada";
        $string_msg = " esa sala de prensa.";
    }

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = $tipo . " con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "Ya existe" . $string_msg . "Por favor verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/eventos_salas/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getEventosSalas();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["eventos_salas"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});
$app->get('/eventos/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getEventos();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["eventos"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->get('/salas/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getSalas();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["salas"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->get('/evento_sala/:id', function ($id) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getEventoSalaById($id);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["info"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El evento o sala no existe";
    }
    echoRespnse(200, $response);
});

$app->post('/evento_sala/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteEventoSala($id);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El registro ha sido eliminado";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

/**
 * NOTICIAS Y PROMOCIONES
 */
$app->get('/noticias/all/', function () use ($app) {
    $db = new DbHandler();
    $resultado = $db->getAllNoticiasPromociones();

    $response = array();
    if ($resultado) {
        $response["error"] = false;
        $response["files"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->get('/noticia/:id', function ($id) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getNoticiaById($id);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["data"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "La noticia no existe";
    }
    echoRespnse(200, $response);
});

$app->post('/noticia/create/', function () use ($app) {
    $descripcion = $app->request()->post('descripcion');
    $file = $app->request()->post('file');

    $db = new DbHandler();
    $resultado = $db->createNoticiaPromocion($descripcion, $file);

    $response = array();
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Guardado con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/noticia/edit/', function () use ($app) {
    $id = $app->request()->post('id');
    $descripcion = $app->request()->post('descripcion');
    $file = $app->request()->post('file');

    $db = new DbHandler();
    $resultado = $db->editNoticiaPromocion($id, $descripcion, $file);

    $response = array();
    if ($resultado) {
        $response["error"] = false;
        $response["msg"] = "Cambiado con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/noticia/delete/', function () use ($app) {
    $response = array();
    $id = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteNoticia($id);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El registro ha sido eliminado";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});


$app->post('/create_noticia', function () use ($app) {
    $descripcion = $app->request()->post('descripcion');
    $image = $app->request()->post('image');
    $imageMini = $app->request()->post('imageMini');

    $db = new DbHandler();
    $resultado = $db->newCreateNoticiaPromocion($descripcion, $image, $imageMini);
    echoRespnse(200, $resultado);
});

$app->post('/edit_noticia', function () use ($app) {
    $id = $app->request()->post('id');
    $descripcion = $app->request()->post('descripcion');
    $image = $app->request()->post('image');
    $imageMini = $app->request()->post('imageMini');

    $db = new DbHandler();
    $resultado = $db->newEditNoticiaPromocion($id, $descripcion, $image, $imageMini);
    echoRespnse(200, $resultado);
});

/**
 * COTIZACIÓN
 */
$app->post('/cotizacion/create/', function () use ($app) {
    $id_cliente = $app->request()->post('id_cliente');
    $modelo = $app->request()->post('modelo');
    $mensaje = $app->request()->post('mensaje');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->createCotizacion($id_cliente, $modelo, $mensaje);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Cotización enviada con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/cotizaciones/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getCotizaciones();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["cotizaciones"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->post('/cotizacion/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id_cotizacion'));
    $id = $app->request()->post('id_cotizacion');
    $db = new DbHandler();
    $resultado = $db->deleteCotizacion($id);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El registro fue removido de la sección";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});
$app->post('/cliente/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteCliente($id);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El registro fue removido de la sección";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

/**
 * TÉRMINOS
 */
$app->get('/terminos/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getTerminos();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["terminos"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->get('/terminos/:id', function ($id) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getTerminosById($id);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["terminos"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El evento o sala no existe";
    }
    echoRespnse(200, $response);
});

$app->post('/terminos/edit/', function () use ($app) {
    $id = $app->request()->post('id');
    $descripcion = $app->request()->post('descripcion');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->editTerminos($descripcion, $id);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Términos y Condiciones modificado con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

/**
 * DETALLES
 */
$app->get('/detalle/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getDetalle();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["detalle"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->get('/detalle/:id', function ($id) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getDetalleById($id);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["detalle"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "La imagen no existe";
    }
    echoRespnse(200, $response);
});

$app->post('/detalle/edit/', function () use ($app) {
    $imagen = $app->request()->post('imagen');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->editDetalle($imagen, 1);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Imagen modificada con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});
/**
 * REEMBOLSO
 */
$app->post('/pago/reembolso/', function () use ($app) {
    $id = $app->request()->post('id_pago');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->createReembolso($id);
    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Su solicitud se ha procesado con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en su solicitud. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});
$app->get('/reembolso/:id', function ($id) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getReembolsoById($id);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["reembolso"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "El registro no existe";
    }
    echoRespnse(200, $response);
});

$app->get('/reembolso/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getReembolso();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["reembolso"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

/**
 * MANTENIMENTO
 */
$app->post('/mg/maintenance/', function () use ($app) {
    $json = $app->request()->getBody();
    $data = json_decode($json, true);
    $db = new DbHandler();

    $result = $db->maintenance($data);

    $response = $app->response();
    $response['Content-Type'] = 'application/json';
    $response->write(json_encode($result));
});

$app->post('/mg/maintenance_date/', function () use ($app) {
    $json = $app->request()->getBody();
    $data = json_decode($json, true);
    $db = new DbHandler();

    $result = $db->maintenanceDate($data);

    $response = $app->response();
    $response['Content-Type'] = 'application/json';
    $response->write(json_encode($result));
});

/**
 * TEST
 */
$app->post('/citas/create_test/', function () use ($app) {
    $id_cliente = $app->request()->post('id_cliente');
    $taller = $app->request()->post('taller');
    $vehiculo = $app->request()->post('vehiculo');
    $fecha = $app->request()->post('fecha');
    $hora = $app->request()->post('hora');
    $direccion = $app->request()->post('direccion');
    $motivo_cita = $app->request()->post('motivo_cita');
    $latitud = $app->request()->post('latitud');
    $longitud = $app->request()->post('longitud');
    $id_plan = $app->request()->post('id_plan');
    $coffe = $app->request()->post('type_coffe');
    $sugar = $app->request()->post('type_sugar');

    $response = array();
    $db = new DbHandler();
    $resultado = $db->createCitaTest($id_cliente, $taller, $vehiculo, $fecha, $hora, $direccion, $motivo_cita, $latitud, $longitud, $id_plan, $coffe, $sugar);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Cita registrada con éxito.";
    } else if ($resultado == ACCESS_DENIED) {
        $response["error"] = true;
        $response["msg"] = "Las citas para el mantenimiento preventivo y correctivo solo pueden ser agendadas hasta las 10:30am."; // 11:00
    } else if ($resultado == RECORD_DOES_NOT_APPLY) {
        $response["error"] = true;
        $response["msg"] = "Ya existe una cita agendada en ese horario. Por favor seleccione otra fecha u hora.";
    } else if ($resultado == OPERATION_FULL) {
        $response["error"] = true;
        $response["msg"] = "Para el mantenimiento Express no se puede agendar citas después de las 4:00pm";
    } else if ($resultado == OUT_OF_RANGE) {
        $response["error"] = true;
        // $response["msg"] = "Las citas deben agendarse dentro de 48 horas laborables.";
        $response["msg"] = "Las citas deben agendarse después de 48 horas laborables a partir de la fecha actual.";
    } else if ($resultado == INVALID) {
        $response["error"] = true;
        $response["msg"] = "Lo sentimos, no se puede agendar citas los días Sábados y Domingos.";
    } else if ($resultado == -10) {
        $response["error"] = true;
        $response["msg"] = "No atendemos los días feriados";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});


/* COMPAÑIAS*/


$app->get('/companias/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getCompanias();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["companias"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

$app->post('/compania/create/', function () use ($app) {
    $nombre = $app->request()->post('nombre');
    $ruc = $app->request()->post('ruc');

    $response = array();
    $db = new DbHandler();
    $resultado = $db->createCompania($nombre, $ruc);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Compañía creado con éxito.";
    } else if ($resultado == RECORD_ALREADY_EXISTED) {
        $response["error"] = true;
        $response["msg"] = "Ya existe esta compañía. Por favor verifique nuevamente los datos";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la creación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/companias/:id_compania', function ($id_compania) use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getCompaniasById($id_compania);

    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["companias"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "La compañía no existe";
    }
    echoRespnse(200, $response);
});

$app->post('/companias/edit/', function () use ($app) {
    $id_compania = $app->request()->post('id_compania');
    $nombre = $app->request()->post('nombre');
    $ruc = $app->request()->post('ruc');

    $response = array();
    $db = new DbHandler();
    $resultado = $db->editCompania($nombre, $ruc, $id_compania);

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $response["error"] = false;
        $response["msg"] = "Compañía modificada con éxito.";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error en la modificación. Por favor vuelva a verificar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->post('/compania/delete/', function () use ($app) {
    $response = array();
    verifyRequiredParams(array('id'));
    $id_compania = $app->request()->post('id');
    $db = new DbHandler();
    $resultado = $db->deleteCompania($id_compania);
    if ($resultado != 0) {
        $response["error"] = false;
        $response["msg"] = "El compañía ha sido eliminada";
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor vuelva a intentar en otro momento.";
    }
    echoRespnse(200, $response);
});

$app->get('/armorcar/formularios/all', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getFormulariosAll();


    $response["error"] = false;
    $response["formularios"] = $resultado;

    echoRespnse(200, $response);
});

$app->post('/armorcar/preguntasByIdFormulario/all', function () use ($app) {
    $id_formulario        = trim($app->request->post('id_formulario'));
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getFormulariosPreguntasByIdFormulario($id_formulario);

    $response["error"] = false;
    $response["preguntas"] = $resultado;

    echoRespnse(200, $response);
});

$app->post('/armorcar/formulario/ById', function () use ($app) {
    $id_formulario = (int)$app->request->post('id_formulario');

    $response = array();
    $db = new DbHandler();

    $resultado = $db->formularioById($id_formulario); // ✅ CORRECTO

    $response["error"] = false;
    $response["formulario"] = $resultado;

    echoRespnse(200, $response);
});

$app->post('/formularios/create/', function () use ($app) {
    $response = array();
    $db = new DbHandler();

    $id_formulario = (int)$app->request->post('id_formulario'); // 👈 NUEVO

    // Datos enviados por jQuery
    $title        = trim($app->request->post('title'));
    $description  = trim($app->request->post('description'));
    $number_task  = (int)$app->request->post('number_task');
    $tasks        = $app->request->post('tasks'); // puede venir como array o JSON

    // Si viene como string JSON, lo decodificamos
    if (is_string($tasks)) {
        $tasks = json_decode($tasks, true);
    }

    if (empty($title)) {
        $response["error"] = true;
        $response["msg"]   = "El nombre del formulario es obligatorio.";
        echoRespnse(200, $response);
        return;
    }

    if (!is_array($tasks) || count($tasks) == 0) {
        $response["error"] = true;
        $response["msg"]   = "Debe existir al menos una tarea.";
        echoRespnse(200, $response);
        return;
    }

    // 👉 SI TIENE ID: ACTUALIZA. SI NO: CREA
    if ($id_formulario > 0) {
        $resultado = $db->updateFormularioConPreguntas($id_formulario, $title, $description, $number_task, $tasks);
        if ($resultado === RECORD_CREATED_SUCCESSFULLY) {
            $response["error"] = false;
            $response["msg"]   = "Formulario actualizado con éxito.";
        } else {
            $response["error"] = true;
            $response["msg"]   = "Hubo un error al actualizar el formulario. Intente nuevamente.";
        }
    } else {
        $resultado = $db->createFormularioConPreguntas($title, $description, $number_task, $tasks);
        if ($resultado === RECORD_CREATED_SUCCESSFULLY) {
            $response["error"] = false;
            $response["msg"]   = "Formulario creado con éxito.";
        } else {
            $response["error"] = true;
            $response["msg"]   = "Hubo un error al crear el formulario. Intente nuevamente.";
        }
    }

    echoRespnse(200, $response);
});

$app->post('/plantillas/create', function () use ($app) {

    $nombre  = $app->request()->post('nombre');
    $id_plan = $app->request()->post('id_plan');
    $nota    = $app->request()->post('nota');
    $hitos   = $app->request()->post('hitos'); // ✅ aquí llega array (Form Data)

    $response = array();

    // Validaciones mínimas
    if ($nombre == "" || $id_plan == "" || $nota == "") {
        $response["error"] = true;
        $response["msg"] = "Campos obligatorios: nombre, id_plan y nota.";
        echoRespnse(200, $response);
        return;
    }

    if (!is_array($hitos) || count($hitos) == 0) {
        $response["error"] = true;
        $response["msg"] = "Debe enviar al menos 1 hito.";
        echoRespnse(200, $response);
        return;
    }

    $db = new DbHandler();
    $resultado = $db->createPlantillaCompleta($nombre, $id_plan, $nota, $hitos);

    if ($resultado["status"] == "ok") {
        $response["error"] = false;
        $response["msg"] = "Plantilla creada con éxito.";
        $response["id_plantilla"] = $resultado["id_plantilla"];
    } else {
        $response["error"] = true;
        $response["msg"] = $resultado["msg"];
    }

    echoRespnse(200, $response);
});

$app->get('/plantillas/byId', function () use ($app) {
    $id_plantilla = (int)$app->request()->get('id_plantilla');
    $response = array();

    if ($id_plantilla <= 0) {
        $response["error"] = true;
        $response["msg"] = "ID de plantilla inválido.";
        echoRespnse(200, $response);
        return;
    }

    $db = new DbHandler();
    $plantilla = $db->getPlantillaCompletaById($id_plantilla);

    if (!$plantilla) {
        $response["error"] = true;
        $response["msg"] = "No se encontró la plantilla.";
    } else {
        $response["error"] = false;
        $response["plantilla"] = $plantilla;
    }

    echoRespnse(200, $response);
});


$app->post('/plantillas/update', function () use ($app) {

    $id_plantilla = (int)$app->request()->post('id_plantilla');
    $nombre  = $app->request()->post('nombre');
    $id_plan = $app->request()->post('id_plan');
    $nota    = $app->request()->post('nota');
    $hitos   = $app->request()->post('hitos');

    $response = array();

    if ($id_plantilla <= 0) {
        $response["error"] = true;
        $response["msg"] = "ID plantilla inválido.";
        echoRespnse(200, $response);
        return;
    }

    if ($nombre == "" || $id_plan == "" || $nota == "") {
        $response["error"] = true;
        $response["msg"] = "Campos obligatorios: nombre, id_plan y nota.";
        echoRespnse(200, $response);
        return;
    }

    if (!is_array($hitos) || count($hitos) == 0) {
        $response["error"] = true;
        $response["msg"] = "Debe enviar al menos 1 hito.";
        echoRespnse(200, $response);
        return;
    }

    $db = new DbHandler();
    $resultado = $db->updatePlantillaCompleta($id_plantilla, $nombre, $id_plan, $nota, $hitos);

    $response["error"] = ($resultado["status"] !== "ok");
    $response["msg"]   = $resultado["status"] === "ok" ? "Plantilla actualizada con éxito." : $resultado["msg"];

    echoRespnse(200, $response);
});


$app->get('/armorcar/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getTemplates();
    if ($resultado != RECORD_DOES_NOT_EXIST) {
        $response["error"] = false;
        $response["plantillas"] = $resultado;
    } else {
        $response["error"] = true;
        $response["msg"] = "Hubo un error. Por favor verificar nuevamente";
    }
    echoRespnse(200, $response);
});

/* OBTENER HITOS POR PLANTILLA*/
$app->post('/armorcar/getHitosByPlantilla', function () use ($app) {
    $response = array();
    $id_plantilla = $app->request()->post('id_plantilla');
    $db = new DbHandler();
    $resultado = $db->getHitosByPlantilla($id_plantilla);

    $response["error"] = false;
    $response["data"] = $resultado;

    echoRespnse(200, $response);
});
/* OBTENER HITOS POR PLANTILLA*/

$app->post('/armorcar/getTareasByHito', function () use ($app) {
    $response = array();
    $id_hitoPlantilla = $app->request()->post('id_hitoPlantilla');
    $db = new DbHandler();
    $resultado = $db->getTareasByHito($id_hitoPlantilla);

    $response["error"] = false;
    $response["data"] = $resultado;

    echoRespnse(200, $response);
});

$app->get('/armorcar/formularios/all/', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getFormularios();

    $response["error"]  = false;
    $response["formularios"]   = $resultado;

    echoRespnse(200, $response);
});

$app->post('/armorcar/crearCita', function () use ($app) {

    $res = [];
    $db = new DbHandler();

    // Campos mínimos obligatorios
    $id_cliente  =  $app->request()->post('id_cliente') ?? null;
    $id_taller   =  $app->request()->post('id_taller') ?? null;
    $id_vehiculo =  $app->request()->post('id_vehiculo') ?? null;
    $id_plan     =  $app->request()->post('id_plan') ?? null;
    $fecha       =  $app->request()->post('fecha') ?? null;   // YYYY-MM-DD
    $hora        =  $app->request()->post('hora') ?? null;    // HH:MM:SS
    $motivo_cita = trim($app->request()->post('motivo_cita') ?? '');

    // Opcionales
    $direccion   = trim($app->request()->post('direccion') ?? '');
    $id_asistente  =  $app->request()->post('id_asistente') ?? null;
    $id_conductor  =  $app->request()->post('id_conductor') ?? null;

    if (!$id_cliente || !$id_taller || !$id_vehiculo || !$id_plan || !$fecha || !$hora || $motivo_cita === '') {
        $res['error'] = true;
        $res['msg'] = 'Faltan campos obligatorios.';
        echoRespnse(200, $res);
        return;
    }

    // crear cita
    $id_cita = $db->crearCita(
        $id_cliente,
        $id_taller,
        $id_vehiculo,
        $id_plan,
        $fecha,
        $hora,
        $motivo_cita,
        $direccion,
        $id_asistente,
        $id_conductor
    );

    if (!$id_cita) {
        $res['error'] = true;
        $res['msg'] = 'No se pudo crear la cita.';
        echoRespnse(200, $res);
        return;
    }

    // ====== DESDE AQUÍ, MISMO FLUJO QUE TENÍAS ======
    // motivo2 fijo = 1
    $motivo2 = $db->getPlantillaByIdPlan($id_plan);

    $id_proyecto = $db->crearProyectoGuia($motivo2, $id_cita);

    if (!$id_proyecto || (int)$id_proyecto <= 0) {
        $res["error"] = true;
        $res["msg"] = "Proyecto se insertó pero no se obtuvo id_proyecto (insert_id=0). Revisa crearProyectoGuia.";
        echoRespnse(200, $res);
        return;
    }


    // TRAER DATOS DE PLANTILLA
    $hitoPlantilla = $db->getHitosByPlantilla($motivo2);

    $resultado = null;
    foreach ($hitoPlantilla as $values) {
        $idHito = "";
        $numTareas = (int)($values["num_tarea"] ?? $values["num_tareas"] ?? 0);

        $idHito = $db->setHito(
            $values["nombre"],
            $numTareas,
            (int)$id_proyecto,
            $values["manager"],
            $values["aux"],
            (int)$values["id_correo"]
        );

        $res["debug_id_hito"] = $idHito;


        if (!$idHito) {
            $res["error"] = true;
            $res["msg"] = "Error creando hito para el proyecto.";
            echoRespnse(200, $res);
            return;
        }

        $tareaPlantilla = $db->getTarea((int)$values["id_hitoPlantilla"]);

        foreach ($tareaPlantilla as $value) {

            $respT = $db->setTarea(
                $value["nombre"],
                $value["valor"],
                $value["tipo"],
                $value["nota"],
                $value["formulario"] ?? null,
                (int)$idHito
            );

            if (!$respT["ok"]) {
                $res["error"] = true;
                $res["msg"] = "Error creando tareas del hito.";
                $res["id_hito"] = $idHito;
                $res["error_tarea"] = $respT; // ✅ AQUÍ ves errno + error_sql
                echoRespnse(200, $res);
                return;
            }
        }
    }

    // ✅ IMPORTANTE: responder SIEMPRE
    $res["error"] = false;
    $res["msg"] = "Cita y proyecto creados con éxito.";
    $res["id_cita"] = $id_cita;
    $res["id_proyecto"] = $id_proyecto;

    echoRespnse(200, $res);
    return;
});  // ← cierra la ruta

$app->post('/armorcar/editarCita', function () use ($app) {

    $res = [];
    $db = new DbHandler();

    $id_cita     = $app->request()->post('id_cita') ?? null;
    $id_cliente  = $app->request()->post('id_cliente') ?? null;
    $id_taller   = $app->request()->post('id_taller') ?? null;
    $id_vehiculo = $app->request()->post('id_vehiculo') ?? null;
    $id_plan     = $app->request()->post('id_plan') ?? null;
    $fecha       = $app->request()->post('fecha') ?? null;
    $hora        = $app->request()->post('hora') ?? null;
    $motivo_cita = trim($app->request()->post('motivo_cita') ?? '');
    $direccion   = trim($app->request()->post('direccion') ?? '');

    if (!$id_cita || !$id_cliente || !$id_taller || !$id_vehiculo || !$id_plan || !$fecha || !$hora || $motivo_cita === '') {
        $res['error'] = true;
        $res['msg'] = 'Faltan campos obligatorios.';
        echoRespnse(200, $res);
        return;
    }

    $tallerData = $db->getTallerById($id_taller);
    if ($tallerData == RECORD_DOES_NOT_EXIST) {
        $res['error'] = true;
        $res['msg'] = 'El taller seleccionado no existe.';
        echoRespnse(200, $res);
        return;
    }

    $resultado = $db->reagendarCitas2(
        $id_cliente,
        $tallerData["nombre"],
        $id_vehiculo,
        $fecha,
        $hora,
        $direccion,
        $motivo_cita,
        '',
        '',
        $id_plan,
        $id_cita,
        'NO',
        'NO'
    );

    if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
        $res["error"] = false;
        $res["msg"] = "Cita actualizada con éxito.";
    } else if ($resultado == ACCESS_DENIED) {
        $res["error"] = true;
        $res["msg"] = "Las citas para el mantenimiento preventivo y correctivo solo pueden ser agendadas hasta las 10:30am.";
    } else if ($resultado == RECORD_DOES_NOT_APPLY) {
        $res["error"] = true;
        $res["msg"] = "Ya existe una cita agendada en ese horario. Por favor seleccione otra fecha u hora.";
    } else if ($resultado == OPERATION_FULL) {
        $res["error"] = true;
        $res["msg"] = "Para el mantenimiento Express no se puede agendar citas después de las 4:00pm";
    } else if ($resultado == OUT_OF_RANGE) {
        $res["error"] = true;
        $res["msg"] = "Los mantenimientos correctivos deben agendarse después de 24 horas laborables a partir de la fecha actual.";
    } else if ($resultado == INVALID) {
        $res["error"] = true;
        $res["msg"] = "Lo sentimos, no se puede agendar citas los días Sábados y Domingos.";
    } else if ($resultado == -10) {
        $res["error"] = true;
        $res["msg"] = "No atendemos los días feriados";
    } else if ($resultado == -11) {
        $res["error"] = true;
        $res["msg"] = "Los horarios de atención disponibles son 8:15 - 8:45 - 9:15 - 9:45 ";
    } else {
        $res["error"] = true;
        $res["msg"] = "No se pudo actualizar la cita.";
    }

    echoRespnse(200, $res);
    return;
});


$app->get('/armorcar/getCitasAll', function () use ($app) {
    $response = array();
    $db = new DbHandler();

    $resultado = $db->getCitasAll();

    $response["error"] = false;
    $response["citas"] = $resultado;

    echoRespnse(200, $response);
});


$app->get('/armorcar/getClientes', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getClientes();

    $response["error"] = false;
    $response["data"] = $resultado;

    echoRespnse(200, $response);
});

$app->post('/armorcar/getVehiculoByIdCliente', function () use ($app) {
    $response = array();
    $id_cliente = $app->request()->post('id_cliente');
    $db = new DbHandler();
    $resultado = $db->getVehiculoByIdCliente($id_cliente);

    $response["error"] = false;
    $response["data"] = $resultado;

    echoRespnse(200, $response);
});

$app->get('/armorcar/getTallerAll', function () use ($app) {
    $response = array();
    $db = new DbHandler();

    $resultado = $db->getTalleresAll();

    $response["error"] = false;
    $response["taller"] = $resultado;

    echoRespnse(200, $response);
});

$app->get('/armorcar/getPlanesMantenimientoAll', function () use ($app) {
    $response = array();
    $db = new DbHandler();

    $resultado = $db->getPlanAll();

    $response["error"] = false;
    $response["planes"] = $resultado;

    echoRespnse(200, $response);
});

$app->post('/armorcar/obtenerProjectsTracker/', function () use ($app) {

    $dateStart = $app->request()->post('dateStart');
    $dateEnd =  $app->request()->post('dateEnd');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->obtenerProjectsTracker($dateStart, $dateEnd);

    $response["error"] = false;
    $response["data"] = $resultado;

    echoRespnse(200, $response);
});

$app->post('/armorcar/getTemplatesG',  function () use ($app) {
    $id_tipo = $app->request()->post('id_tipo');
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getTemplatesG($id_tipo);

    $response["error"] = false;
    $response["data"] = $resultado;

    echoRespnse(200, $response);
});

$app->get('/armorcar/getTemplates', function () use ($app) {
    $response = array();
    $db = new DbHandler();
    $resultado = $db->getTemplates();

    $response["error"] = false;
    $response["data"] = $resultado;

    echoRespnse(200, $response);
});
$app->post('/armorcar/getTemplateById/', function () use ($app) {
    $id_plantilla  = $app->request()->post('id_plantilla');
    $date_start  = $app->request()->post('date_start');
    $date_end  = $app->request()->post('date_end');

    $response = array();
    $db = new DbHandler();
    $resultado = $db->getTemplateById($id_plantilla, $date_start, $date_end);

    $response["error"]  = false;
    $response["proyecto"]   = $resultado;
    // $response["cliente"] = ;

    echoRespnse(200, $response);
});

$app->post('/armorcar/getHitosByProjectKanban', function () use ($app) {
    $response = array();
    $id_proyecto = $app->request()->post('id_proyecto');

    $db = new DbHandler();
    $resultado = $db->getHitosByProjectKanban($id_proyecto);
    //datos del proyecto
    $proyecto = $db->validaProjectXid_proyecto($id_proyecto);
    //datos del survey
    $files = $db->getFilesSurvey($id_proyecto);
    //datos del lead
    $lead = $db->getCitasProyectoById($id_proyecto);
    //$survey = $db->getSurveyByLead($lead[0]["id"]);
    //$extra     = $db->getExtra($lead[0]["id"]);

    //$installer = $db->getInstaller();

    $cont = 0;
    foreach ($resultado as $key => $value) {
        //$actualiza = $db->actualizapPorcentaje($value["id_hito"]);

        $procentajeHito = $db->getHitoPorcentaje($value["id_hito"]);
        $resultado[$cont]["porcentaje"] = intval($procentajeHito[0]["porcentaje"]);
        $cont = $cont + 1;
    }

    $response["proyecto"] = $proyecto;
    //$response["porcentaje"] = $actualiza;
    $response["guias"] = $lead;
    //$response["survey"] = $survey;
    $response["error"] = false;
    $response["data"] = $resultado;
    //$response["installer"] = $installer;
    //$response["extra"] = $extra;
    $response["files"] = $files;

    echoRespnse(200, $response);
});

$app->post('/armorcar/getHitosByProject', function () use ($app) {
    $response = array();
    $id_proyecto = $app->request()->post('id_proyecto');

    $db = new DbHandler();
    $resultado = $db->getHitosByProject($id_proyecto);
    //datos del proyecto
    $proyecto = $db->validaProjectXid_proyecto($id_proyecto);
    //datos del survey
    $files = $db->getFilesSurvey($id_proyecto);
    //datos del lead
    $lead = $db->getCitasProyectoById($id_proyecto);

    $tareas = $db->getTareaByTareas($id_proyecto);
    //$survey = $db->getSurveyByLead($lead[0]["id"]);
    //$extra     = $db->getExtra($lead[0]["id"]);

    //$installer = $db->getInstaller();

    $cont = 0;
    foreach ($resultado as $key => $value) {
        //$actualiza = $db->actualizapPorcentaje($value["id_hito"]);

        $procentajeHito = $db->getHitoPorcentaje($value["id_hito"]);
        $resultado[$cont]["porcentaje"] = intval($procentajeHito[0]["porcentaje"]);
        $cont = $cont + 1;
    }

    $response["proyecto"] = $proyecto;
    //$response["porcentaje"] = $actualiza;
    $response["guias"] = $lead;
    //$response["survey"] = $survey;
    $response["error"] = false;
    $response["data"] = $resultado;
    //$response["installer"] = $installer;
    //$response["extra"] = $extra;
    $response["files"] = $files;
    $response["tareas"] = $tareas;

    echoRespnse(200, $response);
});

$app->post('/armorcar/dropKanban', function () use ($app) {

    $idhito  = $app->request()->post('id_hito');
    $nombrehitoDestino = $app->request()->post('nombre_hitoDestino');
    $id_proyecto = $app->request()->post('id_proyecto');
    $totalPorcentaje = $app->request()->post('totalPorcentaje');

    $response = array();
    $db = new DbHandler();

    $resultado = $db->dropKanban($idhito, $nombrehitoDestino, $id_proyecto, $totalPorcentaje);
    // $proyecto = $db->getProyectoByIdPorcentaje($id_proyecto)[0];
    // $porcentaje = doubleval($proyecto["porcentaje"]) + doubleval($totalPorcentaje);
    // $db->updatePorcentajeProyecto($id_proyecto, $porcentaje);

    if ($resultado != RECORD_CREATION_FAILED) {
        $response["error"] = false;
        $response["msg"] = "Task update successfully";
    } else {
        $response["error"] = true;
        $response["msg"] = "Error update task";
    }
    echoRespnse(200, $response);
});

$app->post('/armorcar/geTareasByHitos', function () use ($app) {
    $response = array();
    $id_hito = $app->request()->post('id_hito');
    $db = new DbHandler();
    $resultado = $db->geTareasByHitos($id_hito);

    $response["error"] = false;
    $response["data"] = $resultado;

    echoRespnse(200, $response);
});

$app->post('/armorcar/guardarTarea', function () use ($app) {

    $valor  = $app->request()->post('valor');
    $id_tarea = $app->request()->post('id_tarea');
    $id_hito = $app->request()->post('id_hito');
    $totalPorcentaje = $app->request()->post('totalPorcentaje');
    $id_proyecto = $app->request()->post('id_proyecto');

    $response = array();
    $db = new DbHandler();

    $resultado = $db->guardarTarea($id_tarea, $valor, $id_hito, $totalPorcentaje, $id_proyecto);


    if ($resultado != false) {
        $response["error"] = false;
        $response["msg"] = "Tarea Guardada Exitosamente";
    } else {
        $response["error"] = true;
        $response["msg"] = "Error al guardar la tarea";
    }
    echoRespnse(200, $response);
});

$app->post('/armorcar/updateTaskImageKanban', function () use ($app) {

    $imagen  = $app->request()->post('imagen');
    $id_tarea = $app->request()->post('id_tarea');
    $id_hito = $app->request()->post('id_hito');
    $id_proyecto = $app->request()->post('id_proyecto');
    $totalPorcentaje = $app->request()->post('totalPorcentaje');
    $response = array();
    $db = new DbHandler();

    //var_dump($id_campo);
    $img = [];
    for ($i = 0; $i < count($imagen); $i++) {
        $resultado = $db->updateTaskImage($imagen[$i], $id_tarea);
        $img[] = [
            'id' => $resultado,
            'url' => $imagen[$i],
        ];
    }


    //if($id_hito_sgt){
    // $db->verificarPorcentajeHitoImagen($id_tarea, $id_hito, $id_correo, $id_proyecto, $id_lead, $id_hito_sgt);
    $proyecto = $db->getProyectoByIdPorcentaje($id_proyecto)[0];
    $porcentaje = doubleval($proyecto["porcentaje"]) + doubleval($totalPorcentaje);
    $db->updatePorcentajeProyecto($id_proyecto, $porcentaje);
    //}

    if ($resultado != RECORD_CREATION_FAILED) {
        $response["error"] = false;
        $response["ultimo_id"] = $img;
        $response["msg"] = "Task update successfully";
    } else {
        $response["error"] = true;
        $response["msg"] = "Error update task";
    }
    echo json_encode($response);
});

$app->post('/armorcar/getFormularioByTarea', function () use ($app) {

    $id_tarea = (int)$app->request()->post('id_tarea');

    $response = array();
    $db = new DbHandler();

    if ($id_tarea <= 0) {
        $response["error"] = true;
        $response["msg"]   = "id_tarea es obligatorio";
        $response["data"]  = null;
        echoRespnse(200, $response);
        return;
    }

    $resultado = $db->getFormularioByTarea($id_tarea);

    // si tu función retorna error/msg, respétalo
    $response["error"] = isset($resultado["error"]) ? $resultado["error"] : false;
    $response["msg"]   = isset($resultado["msg"]) ? $resultado["msg"] : "OK";
    $response["data"]  = $resultado;

    echoRespnse(200, $response);
});

/* =========================================================
   API: /armorcar/guardarFormularioProyecto
   (igual estilo que tu ejemplo)
   ========================================================= */
$app->post('/armorcar/guardarFormularioProyecto', function () use ($app) {

    $id_formulario = (int)$app->request()->post('id_formulario');
    $id_tarea      = (int)$app->request()->post('id_tarea');
    $id_proyecto   = (int)$app->request()->post('id_proyecto');
    $archivosRaw = $app->request()->post('archivos'); // string JSON

    $archivos = json_decode($archivosRaw, true);
    if (!is_array($archivos)) $archivos = [];

  

    // ✅ default 0
    $totalPorcentaje = $app->request()->post('totalPorcentaje');
    if ($totalPorcentaje === null || $totalPorcentaje === '') $totalPorcentaje = 0;

    $respuestasRaw = $app->request()->post('respuestas');

    $response = array();
    $db = new DbHandler();

    if ($id_formulario <= 0 || $id_tarea <= 0 || $id_proyecto <= 0) {
        $response["error"] = true;
        $response["msg"] = "Parámetros inválidos.";
        echoRespnse(200, $response);
        return;
    }

    $respuestas = json_decode($respuestasRaw, true);
    if (!is_array($respuestas)) $respuestas = array();

    $resultado = $db->guardarFormularioProyecto($id_formulario, $id_tarea, $id_proyecto, $respuestas, $totalPorcentaje, $archivos);

    $response["error"] = $resultado["error"];
    $response["msg"]   = $resultado["msg"];
    $response["data"]  = $resultado["data"];

    echoRespnse(200, $response);
});

$app->post('/armorcar/guardarImagenExtra', function () use ($app) {

    $imagen  = $app->request()->post('imagen');
    $tipo = $app->request()->post('tipo');
    $id_proyecto = $app->request()->post('id_proyecto');
    $result = $app->request()->post('result');
    $user_create = $app->request()->post('user_create');

    $response = array();
    $db = new DbHandler();

    $img = [];
    for ($i = 0; $i < count($imagen); $i++) {
        $resultado = $db->guardarImagenExtra($imagen[$i], $tipo, $id_proyecto, $result, $user_create);
    }

    if ($resultado != RECORD_CREATION_FAILED) {
        $response["error"] = false;
        $response["msg"] = "Archivo cargado correctamente";
    } else {
        $response["error"] = true;
        $response["msg"] = "Error al cargar los archivos";
    }
    echoRespnse(200, $response);
});

$app->post('/armorcar/getFormularioRegistradoByTarea', function () use ($app) {
    $response = array();

    try {
        $id_tarea = (int)$app->request()->post('id_tarea');

        if ($id_tarea <= 0) {
            $response["error"] = true;
            $response["message"] = "id_tarea inválido.";
            echoRespnse(400, $response);
            return;
        }

        $db = new DbHandler();
        $data = $db->getFormularioRegistradoByTarea($id_tarea);

        if (!$data) {
            $response["error"] = true;
            $response["message"] = "No existe formulario registrado para esta tarea.";
            $response["data"] = null;
            echoRespnse(200, $response);
            return;
        }

        $response["error"] = false;
        $response["data"] = $data;
        echoRespnse(200, $response);
    } catch (Exception $e) {
        $response["error"] = true;
        $response["message"] = "Error interno: " . $e->getMessage();
        echoRespnse(500, $response);
    }
});

$app->get('/armorcar/getAdministradores', function () use ($app) {
    $response = array();

    try {
        $db = new DbHandler();
        $data = $db->getAdministradores();

        $response["error"] = false;
        $response["data"] = $data;
        echoRespnse(200, $response);
    } catch (Exception $e) {
        $response["error"] = true;
        $response["message"] = "Error interno: " . $e->getMessage();
        $response["data"] = array();
        echoRespnse(500, $response);
    }
});



// /* OBTENER PROJECTS TRACKER POR FILTROS */
// $app->post('/bluenergy/obtenerProjectsTrackerFiltro/', function ($request, $response, $args) {

//     $lev        = $request->getParsedBody()['levels'];
//     $id_user    = $request->getParsedBody()['id_principal'];
//     $consulta   = $request->getParsedBody()['consulta'];

//     $response = array();
//     $db = new DbHandler2();
//     $resultado = $db->obtenerProjectsTracker($lev, $id_user, $consulta);

//     $response["error"] = false;
//     $response["data"] = $resultado;

//     echo json_encode($response);
// });
// /* OBTENER PROJECTS TRACKER POR FILTROS */

/* COMPAÑIAS*/

$app->run();
