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

$uploaddir = "noticias_promociones/";
if (!file_exists($uploaddir))
    mkdir($uploaddir, 0777, true);

$file1 = str_replace(' ', '_', $_FILES['uploadedfile']['name']);
$file1 = renameDuplicates($uploaddir, strtolower(basename($file1)));

$file2 = str_replace(' ', '_', $_FILES['uploadedfile-mini']['name']);
$file2 = renameDuplicates($uploaddir, strtolower(basename($file2)));

$uploadfile = $uploaddir . $file1;
$uploadfile2 = $uploaddir . $file2;

if (is_writable($uploaddir)) {
    if (move_uploaded_file($_FILES["uploadedfile"]["tmp_name"], $uploadfile) && move_uploaded_file($_FILES["uploadedfile-mini"]["tmp_name"], $uploadfile2)) {
        $url = "noticias_promociones/" . $file1;
        $url2 = "noticias_promociones/" . $file2;

        $json = array("response" => "success", "data" => ["image" => $url, "imageMini" => $url2]);
        echo json_encode($json);
    } else {
        echo json_encode(array("response" => "error", "data2" => $_FILES["uploadedfile"]["tmp_name"]));//$_FILES["uploadedfile"]["tmp_name"],));
    }
} else {
    echo json_encode(array("response" => "error", "data2" => "TERRIBLE ERROR!"));//$_FILES["uploadedfile"]["tmp_name"],));
}
?>
