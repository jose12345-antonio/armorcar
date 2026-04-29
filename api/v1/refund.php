<?php

$transaction_id = $_POST["TRANSACTION_ID"];       
$appcode="AUDIECUADOR-EC-SERVER";
$appkey="koqhyn2S5LYXO0Vn0yGeezF5LDDZ02";
//$appcode="TPP3-EC-SERVER";
//$appkey="JdXTDl2d0o0B8ANZ1heJOq7tf62PC6";
$fecha_actual = time();
$variableTimestamp= (string)(time());
        
$uniq_token_string = $appkey.$variableTimestamp;
$uniq_token_hash = hash('sha256', $uniq_token_string);
$auth_token = base64_encode($appcode.';'.$variableTimestamp.';'.$uniq_token_hash);

$urlrefund = 'https://ccapi.paymentez.com/v2/transaction/refund/';
//$urlrefund ='https://ccapi-stg.paymentez.com/v2/transaction/refund/';
$data = array('id' => $transaction_id);

//url contra la que atacamos
$ch = curl_init($urlrefund);

//a true, obtendremos una respuesta de la url, en otro caso, 
//true si es correcto, false si no lo es
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

//establecemos el verbo http que queremos utilizar para la petición
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");

//enviamos el array data
$payload = json_encode( array( "transaction"=> $data ) );

curl_setopt($ch, CURLOPT_POSTFIELDS,($payload));

curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'Content-Type:application/json',
    'Auth-Token:'.$auth_token)
);

//obtenemos la respuesta
$response = curl_exec($ch);

//Descodificamos para leer
$getresponse = json_decode($response,true);

//Asoc$getresponseiamos los campos del JSON a variables

curl_close($ch);
echo $response;
?>