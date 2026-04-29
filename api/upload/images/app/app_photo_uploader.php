<?php
 
    $image = $_POST['image'];
    $name = $_POST['name'];
    $path = "vehiculos_usuarios/".$name;
 
    $realImage = base64_decode($image);

    file_put_contents($path, $realImage);
 
    echo "Imagen cargada de forma exitosa.";
 
?>