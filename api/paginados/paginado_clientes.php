<?php
include '../include/simpleConn.php';
include '../include/DbHandler.php';

$draw = $_POST['draw'];
$row = $_POST['start'];
$rowperpage = $_POST['length']; // Rows display per page
$columnIndex = $_POST['order'][0]['column']; // Column index
$columnName = $_POST['columns'][$columnIndex]['data']; // Column name
$columnSortOrder = $_POST['order'][0]['dir']; // asc or desc
$searchValue = $_POST['search']['value']; // Search value
$db = new DbHandler();

$searchArray = array();

## Search 
$searchQuery = " ";
if($searchValue != ''){
   $searchQuery = " AND (nombre LIKE :nombre OR 
        direccion LIKE :direccion OR celular LIKE :celular OR
        correo LIKE :correo) ";
   $searchArray = array( 
        'nombre'=>"%$searchValue%",
        'direccion'=>"%$searchValue%",
        'celular'=>"%$searchValue%",
        'correo'=>"%$searchValue%",
   );
}

## Total number of records without filtering
$stmt = $conn->prepare("SELECT COUNT(*) AS allcount FROM clientes WHERE estado = 'A'");
$stmt->execute();
$records = $stmt->fetch();
$totalRecords = $records['allcount'];

## Total number of records with filtering
$stmt = $conn->prepare("SELECT COUNT(*) AS allcount FROM clientes WHERE 1 ".$searchQuery." AND estado = 'A'");
$stmt->execute($searchArray);
$records = $stmt->fetch();
$totalRecordwithFilter = $records['allcount'];

## Fetch records
$stmt = $conn->prepare("SELECT * FROM clientes WHERE 1 ".$searchQuery." AND estado = 'A' ORDER BY ".$columnName." ".$columnSortOrder." LIMIT :limit,:offset");

// Bind values
foreach($searchArray as $key=>$search){
   $stmt->bindValue(':'.$key, $search,PDO::PARAM_STR);
}

$stmt->bindValue(':limit', (int)$row, PDO::PARAM_INT);
$stmt->bindValue(':offset', (int)$rowperpage, PDO::PARAM_INT);
$stmt->execute();
$empRecords = $stmt->fetchAll();

$data = array();

foreach($empRecords as $row){

      $data[] = array(
         "nombre"=> utf8_decode($row['nombre']),
         "direccion" => utf8_decode($row["direccion"]),
         "telefono" => $row["telefono"],
         "celular" => $row["celular"],
         "correo" => $row["correo"],
        );
}

## Response
$response = array(
   "draw" => intval($draw),
   "iTotalRecords" => $totalRecords,
   "iTotalDisplayRecords" => $totalRecordwithFilter,
   "aaData" => $data
);

echo json_encode($response);