<?php
header("Content-Type: application/json; charset=utf-8");
function renameDuplicates($path, $file){   
    $fileName = pathinfo($path . $file, PATHINFO_FILENAME);
    $fileExtension = "." . pathinfo($path . $file, PATHINFO_EXTENSION);
    $returnValue = $fileName . $fileExtension;
    $copy = 1;
    while(file_exists($path . $returnValue)){
        $returnValue = $fileName . '-foto-'. $copy . $fileExtension;
        $copy++;
    }
    return $returnValue;
}

$uploaddir = "fotos_recepcion/";
if (!file_exists($uploaddir)){
    mkdir($uploaddir, 0777, true);
}

$filename = str_replace(' ', '_', $_FILES['uploadFile']['name']);
$filename = renameDuplicates($uploaddir, strtolower(basename($filename)));

$uploadfile = $uploaddir . $filename;

if (is_writable($uploaddir)) {
    if (move_uploaded_file($_FILES["uploadFile"]["tmp_name"], $uploadfile)) {
        $url = "http://18.191.120.236/armorcar/api/upload/images/app/fotos_recepcion/" . $filename;
        echo json_encode(["status" => "success", "data" => $url]);
    } else {
        echo json_encode(["status" => "fail", "msg" => "Error al subir el archivo"]);
    }
} else {
    echo json_encode(["status" => "fail", "msg" => "La ruta en la que se intenta almacenar el archivo no existe"]);
}

?>