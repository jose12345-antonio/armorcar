<?php

$image = $_POST['image'];
$name = $_POST['name'];
$id_cita = $_POST['id_cita'];
$tipo_firma = $_POST['tipo_firma'];
//$path = "firmas_recepcion/" . generateRandomString() . $name;
$path = "firmas_recepcion/" . $name;

function generateRandomString($length = 15)
{
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

$realImage = base64_decode($image);

$success = file_put_contents($path, $realImage);
if ($success === FALSE) {
    echo 'Hubo un error';
} else {

    if ($tipo_firma == "firmacliente"){
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://armorcar.bonsai.com.ec/api/v1/form/firma/',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => array('id_cita' => $id_cita, 'imagen_firma' => $path),
    )
    );
    $response = curl_exec($curl);
    curl_close($curl);
    }

    


    echo 'Subido con éxito';
}

?>