<?php

$server = "52.15.156.107";
$username = "induwagen";
$password = "Bonsai!2022";
$dbname = "armorcar";

try{
    $conn = new PDO("mysql:host=$server;dbname=$dbname","$username","$password");
    $conn->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
 }catch(PDOException $e){
    die('Unable to connect with the database');
 }