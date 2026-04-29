<?php
header("Content-Type: application/json; charset=utf-8");
function renameDuplicates($path, $file){   
    $fileName = pathinfo($path . $file, PATHINFO_FILENAME);
    $fileExtension = "." . pathinfo($path . $file, PATHINFO_EXTENSION);
    $returnValue = $fileName . $fileExtension;
    $copy = 1;
    while(file_exists($path . $returnValue)){
        $returnValue = $fileName . '-mg-'. $copy . $fileExtension;
        $copy++;
    }
    return $returnValue;
}

$uploaddir = "detalle_vehiculos/";
if (!file_exists($uploaddir))
    mkdir($uploaddir, 0777, true);

$file1 = str_replace(' ', '_', $_FILES['uploadedfile_edit']['name']);
$file1 = renameDuplicates($uploaddir, strtolower(basename($file1)));
echo $file1;
$uploadfile = $uploaddir . $file1;
if (is_writable($uploaddir)) {
    if (move_uploaded_file($_FILES["uploadedfile_edit"]["tmp_name"], $uploadfile)) {
        $url = "detalle_vehiculos/" . $file1;
        $json = array("response" => "success", "data" => $url);
        echo json_encode($json);
    } else {
        echo json_encode(array("response" => "error", "data2" => $_FILES["uploadedfile_edit"]["tmp_name"]));//$_FILES["uploadedfile"]["tmp_name"],));
    }
} else {
    echo json_encode(array("response" => "error", "data2" => "TERRIBLE ERROR!"));//$_FILES["uploadedfile"]["tmp_name"],));
}
?>
