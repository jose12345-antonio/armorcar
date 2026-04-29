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


$file1 = str_replace(' ', '_', $_FILES['uploadedfile_edit']['name']);
$file2 = str_replace(' ', '_', $_FILES['uploadedfile_mini_edit']['name']);

if($file1 != ""){
    $file1 = renameDuplicates($uploaddir, strtolower(basename($file1)));
}

if($file2 != ""){
    $file2 = renameDuplicates($uploaddir, strtolower(basename($file2)));
}

$uploadfile = $uploaddir . $file1;
$uploadfileMini = $uploaddir . $file2;

if (is_writable($uploaddir)) {
    $arr = ['status' => '', 'image' => '', 'imageMini' => ''];
    if(move_uploaded_file($_FILES["uploadedfile_edit"]["tmp_name"], $uploadfile)){
        $imageUrl = "noticias_promociones/" . $file1;
        $arr['image'] = $imageUrl;
    }
    if(move_uploaded_file($_FILES["uploadedfile_mini_edit"]["tmp_name"], $uploadfileMini)){
        $imageMiniUrl = "noticias_promociones/" . $file2;
        $arr['imageMini'] = $imageMiniUrl;
    }
    $arr['status'] = 'success';
    echo json_encode($arr);
} else {
    echo json_encode(array("response" => "fail", "msg" => "TERRIBLE ERROR!"));//$_FILES["uploadedfile"]["tmp_name"],));
}
?>
