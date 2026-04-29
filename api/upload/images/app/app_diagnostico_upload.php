<?php
 
    $image = $_POST['image'];
    $name = $_POST['name'];
    $path = "diagnostico_vehiculos/".$name;
 
    $realImage = base64_decode($image);

    $success = file_put_contents($path, $realImage);

    if($success === FALSE){
        echo 'Hubo un error';
    }else{
        echo 'Subido con éxito';
    }
 
?>