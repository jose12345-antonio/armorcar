<?php
$precio = $_GET["precio"];
$id_cita = $_GET["id_cita"];
$id_cliente = $_GET["id_cliente"];
$id_vehiculo = $_GET["id_vehiculo"];
?>

<!DOCTYPE html>
<html>
<head>
  <link href="theme/css/bootstrap.min.css" rel="stylesheet">
  <link href="theme/css/plugins/sweetalert/sweetalert.css" rel="stylesheet">
  <title>MG | Pago Paymentez</title>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="theme/js/jquery-3.1.1.min.js"></script>
  <script src="https://cdn.paymentez.com/ccapi/sdk/payment_checkout_stable.min.js"></script>
  <script src="theme/js/plugins/sweetalert/sweetalert.min.js"></script>
  <script src="admin/js/alerts.js"></script>
</head>
<body>
<br>

<div class="container">
  <div class="row">
        <div class="card" style="width: 100%;">
            <img src="paymentez.png" class="card-img-top">
            <div class="card-body">
                <center><h5 class="card-title">Pago de Servicios con Tarjeta</h5></center>
                <div class="form-group form-check abc-checkbox abc-checkbox">
                    <input class="form-check-input" type="checkbox" onclick="uncheck()" id="pago_corriente" value="option1">
                    <label class="form-check-label" for="pago_corriente"> Pago Corriente </label>
                </div>
                <div class="form-group form-check abc-checkbox abc-checkbox-success">
                    <input class="form-check-input" type="checkbox" onclick="uncheck()" id="pago_diferido_conInt" value="option2">
                    <label class="form-check-label" for="pago_diferido_conInt"> Pago Diferido con Intereses </label>
                </div>
                <div class="form-group form-check abc-checkbox abc-checkbox-danger">
                    <input class="form-check-input" type="checkbox" onclick="uncheck()" id="pago_diferido_sinInt" value="option3">
                    <label class="form-check-label" for="pago_diferido_sinInt"> Pago Diferido sin Intereses </label>
                </div>
                <center><button class="js-payment-checkout btn btn-danger">Realizar Pago</button></center>
                <div id="response" hidden></div>
            </div>
        </div>
    </div>
</div>

<script>
  var precio = '<?php echo $_GET["precio"]; ?>';
  var id_cita = '<?php echo $_GET["id_cita"]; ?>';
  var id_cliente = '<?php echo $_GET["id_cliente"]; ?>';
  var id_vehiculo = '<?php echo $_GET["id_vehiculo"]; ?>';

  var checkbox1;
  var checkbox2;
  var checkbox3;

  var statusDetails = {
    0: "Esperando para ser Pagada.",
    1: "Se requiere verificación, por favor revise la sección de Verificar",
    2: "Pagada Parcialmente",
    3: "Pagada",
    4: "En Disputa",
    5: "Sobrepagada",
    6: "Fraude",
    7: "Reverso",
    8: "Contracargo",
    9: "Rechazada por el procesador",
    10: "Error en el sistema",
    11:	"Fraude detectado por Paymentez",
    12: "Blacklist de Paymentez",
    13: "Tiempo de tolerancia",
    14: "Expirada por Paymentez",
    15: "Expirado por el carrier",
    16: "Rechazado por Paymentez",
    17: "Abandonada por Paymentez",
    18: "Abandonada por el cliente",
    19: "Código de autorización invalido",
    20: "Código de autorización expirado",
    21: "Fraude Paymentez - Reverso pendiente",
    22: "AuthCode Inválido - Reverso pendiente",
    23: "AuthCode Expirado - Reverso pendiente",
    24: "Fraude Paymentez - Reverso solicitado",
    25: "AuthCode Inválido - Reverso solicitado",
    26: "AuthCode Expirado - Reverso solicitado",
    27: "Comercio - Reverso pendiente",
    28: "Comercio - Reverso solicitado",
    29: "Anulada",
    30: "Transacción asentada (solo para Ecuador)",
    31: "Esperando OTP",
    32: "OTP validado correctamente",
    33: "OTP no validado",
    34: "Reverso parcial",
    35: "Método 3DS solicitado, esperando para continuar",
    36: "Desafío 3DS solicitado, esperando el CRES",
    37: "Rechazada por 3DS",
  }

  function uncheck(){
    checkbox1 = document.getElementById("pago_corriente");
    checkbox2 = document.getElementById("pago_diferido_conInt");
    checkbox3 = document.getElementById("pago_diferido_sinInt"); 
    checkbox1.onclick = function(){ 
      if(checkbox1.checked != false){ 
        checkbox2.checked =null;
        checkbox3.checked =null; 
      }
    }
    checkbox2.onclick = function(){ 
      if(checkbox2.checked != false){ 
        checkbox1.checked=null; 
        checkbox3.checked =null; 
      }
    }
    checkbox3.onclick = function(){ 
      if(checkbox3.checked != false){ 
        checkbox1.checked=null; 
        checkbox2.checked =null;
      }
    }  
  }

  let paymentCheckout = new PaymentCheckout.modal({
    client_app_code: 'AUDIECUADOR-EC-CLIENT',
    client_app_key: 'ca4DeXXsgzqKx7RMleLsbHJQMxukIM',
    locale: 'es', // User's preferred language (es, en, pt). English will be used by default.
    env_mode: 'prod', // `prod`, `stg`, `local` to change environment. Default is `stg`

    onOpen: function () {
      console.log('modal open');
    },
    onClose: function () {
      console.log('modal closed');
    },

    onResponse: function (response) { // The callback to invoke when the Checkout process is completed
      if (response.transaction["status"] == "success") {
        var id_tran_mail = response.transaction["id"];
        var auth_code_mail = response.transaction["authorization_code"];
        $.post('api/v1/pago/create/', {
          id_cita: id_cita,
          id_cliente: id_cliente,
          id_vehiculo: id_vehiculo,
          monto: precio,
          transaction_id: id_tran_mail,
          auth_code_mail: auth_code_mail,
        }, function(returnedData){
          if(returnedData["error"] == false){
            SweetAlert("url_success", returnedData["msg"], "paymentez.php");
          } else {
            SweetAlert("error", returnedData['msg']);
          }
        })

      } else if (response.transaction["status"] == "failure") {
        const currentStatus = response.transaction["current_status"]
        const idTransaction = response.transaction["id"]
        const sd = statusDetails[response.transaction["status_detail"]]
        const id = response.transaction["id"]

        const msg = `${response.transaction["message"]} - ${sd}`
        showMessage("error", currentStatus, msg)
        const sendData = {
          id_cita: id_cita,
          code_status_detail: response.transaction["status_detail"],
          text_status_detail: sd,
          transaction_id: id
        }
        insertError(sendData)
      }  
      document.getElementById('response').innerHTML = JSON.stringify(response);
    }
  });

  let btnOpenCheckout = document.querySelector('.js-payment-checkout');
  btnOpenCheckout.addEventListener('click', function () {
      var tipo_pago;
      if($("#pago_corriente").is(":checked")){
          tipo_pago = 0;
      }
      if($("#pago_diferido_conInt").is(":checked")){
          tipo_pago = 2;
      }
      if($("#pago_diferido_sinInt").is(":checked")){
          tipo_pago = 3;
      }
      console.log(tipo_pago);
      var precio_total = parseFloat(precio);
      var subtotal;
      var iva_calculado;
      subtotal = precio_total/1.12;
      subtotal = subtotal.toFixed(2);
      subtotal = parseFloat(subtotal);
      
      iva_calculado = subtotal * 0.12;
      iva_calculado = iva_calculado.toFixed(2);
      iva_calculado = parseFloat(iva_calculado);
    
      paymentCheckout.open({
          user_id: id_cliente,
          user_email: '', //optional
          user_phone: '', //optional
          order_description: 'Pago de Servicios',
          order_amount: precio_total,
          order_vat: iva_calculado,
          order_reference: '#234323411',
          order_installments_type: tipo_pago, // optional: The installments type are only available for Ecuador and Mexico. The valid values are: https://paymentez.github.io/api-doc/#payment-methods-cards-debit-with-token-base-case-installments-type
          order_taxable_amount: subtotal, // optional: Only available for Ecuador. The taxable amount, if it is zero, it is calculated on the total. Format: Decimal with two fraction digits.
          order_tax_percentage: 12, // optional: Only available for Ecuador. The tax percentage to be applied to this order.
      });
  });

  window.addEventListener('popstate', function () {
    paymentCheckout.close();
  });

  function insertError(sendData){
    fetch(`api/v1/pago/error/`,{
      method: "POST",
      headers: {
          'Content-Type': 'application/json'
      },
      body: JSON.stringify(sendData)
    }).then(response => {
      if(!response.ok) throw Error(`${response.status} (${response.statusText})`)
      return response.json()
    }).then(data => {
      if(data['status'] == 'success'){
        console.log(data['msg']);
      } else {
        console.log(data['msg']);
      }
    }).catch(err => console.log(err))
  }

  function showMessage(type, title, msg){
    swal({
      title: title,
      text: msg,
      type: type
    });
  }

</script>
</body>
</html>