<?php
if (isset($_POST['id_admin'])){
    ini_set('session.gc_maxlifetime', 28800000000);
    ini_set("session.cookie_lifetime","2880000");
    session_start();
    $_SESSION['id_admin'] = $_POST['id_admin'];
	$_SESSION["administrador"] = $_POST["administrador"];
    $id=$_SESSION['id_admin'];
    if ($id==8) {
        header("Location: citas_agendadas.php"); 
    }else{
        header("Location: admins.php");
    }
    
	//$_SESSION["tipo"] = $_POST["tipo"];
	//$_SESSION["isReset"] = $_POST["isReset"];
	/*if($_SESSION["isReset"] == "Y"){
		header("Location: update.php");
	}else{
		header("Location: admins.php");
	}*/
}else{
    session_start();
    session_unset(); 
    session_destroy(); 
}
?>
<!DOCTYPE html>
<html>

<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>ARMORCAR | Login</title>

    <link href="../theme/css/bootstrap.min.css" rel="stylesheet">
    <link href="../theme/font-awesome/css/font-awesome.css" rel="stylesheet">
    <link href="../theme/css/animate.css" rel="stylesheet">
    <link href="../theme/css/style.css" rel="stylesheet">
    <link href="../theme/css/plugins/sweetalert/sweetalert.css" rel="stylesheet">
    <script src="../theme/js/plugins/sweetalert/sweetalert.min.js"></script>

</head>

<body class="">

    <div class="middle-box text-center loginscreen animated fadeInDown">
        <div id="content">
            <div>
                <h1 class="logo-name">
                    <img alt="image" src="../api/upload/LOGO-ARMORCAR_BLANCO.png" width="100%" />
                </h1>
            </div>
            <form id="formlogin" method="post" class="m-t" role="form" action="login.php">
                <div class="form-group">
                    <input type="text" class="form-control" id="correo" placeholder="Usuario">
                </div>
                <div class="form-group">
                    <input type="password" class="form-control" id="password" placeholder="Contraseña" autocomplete="off">
                </div>
                <!--a href="#"><small>Forgot password?</small></a-->
            </form>
            <button id="btnlogin" type="submit" class="btn btn-primary block full-width m-b">Iniciar Sesión</button>
            <p class="m-t" style="color: white"> <small>Bonsai Digital Development &copy; 2022</small> </p>
        </div>
    </div>
    <div class="spiner-example" id="espera" hidden>
        <div class="sk-spinner sk-spinner-chasing-dots">
            <div class="sk-dot1"></div>
            <div class="sk-dot2"></div>
        </div>
    </div>

    <!-- Mainly scripts -->
    <script src="../theme/js/jquery-3.1.1.min.js"></script>
    <script src="../theme/js/popper.min.js"></script>
    <script src="../theme/js/bootstrap.js"></script>
    
</body>
</html>
    <script>
        $(document).ready(function() {
			$("#correo").focus();
			
			$("#correo").keypress(function(e){
                if(e.which == 13){
                    $("#password").focus();
                }
            });
			
			$("#password").keypress(function(e){
                if(e.which == 13){
                    login();
                }
            });
			
            $('#btnlogin').click(function() {
				$("#content").hide();
				$("#espera").show();
                if ($("#correo").val() === "" || $("#password").val() === "") {
                    $("#content").show();
				    $("#espera").hide();
                    swal({
                        title: "ARMORCAR",
                        text: "Debes llenar todos los campos para poder ingresar al sistema",
                        type: "error"
                    });
                } else {
                    $.post('../api/v1/admin/login/', {
                        usuario: $("#correo").val(),
                        clave: $("#password").val()
                    },
                    function(returnedData) {
                        if (returnedData["error"] == true) {
                            console.log('error');
                            swal({
                                title: "ARMORCAR",
                                text: returnedData["msg"],
                                type: "error"
                            });
							$("#content").show();
							$("#espera").hide();
                        } else {
                            $("#formlogin").append("<input type='hidden' name='id_admin' value='" + 
                            returnedData["administrador"]["id_admin"] + "'><input type='hidden' name='administrador' value='" + $("#correo").val() + "'>");
                            $("#formlogin").submit();
                        }
                    });
                }             
                
            });
            
            function login(){
			 if ($("#correo").val() === "" || $("#password").val() === "") {
				 swal({
                     title: "ARMORCAR",
                     text: "Debes llenar todos los campos para poder ingresar al sistema",
                     type: "error"
                 });
			 } else {
				 $("#content").hide();
				 $("#espera").show();
				 $.post('../api/v1/admin/login/', {
					 usuario: $("#correo").val(),
					 clave: $("#password").val()
				 }, function(returnedData) {
					 if (returnedData["error"] == true) {
						 swal({
                             title: "ARMORCAR",
                             text: returnedData["msg"],
                             type: "error"
                         });
						 $("#content").show();
						 $("#espera").hide();
					 } else {
						 $("#formlogin").append("<input type='hidden' name='id_admin' value='" + returnedData["administrador"]["id_admin"] + "'><input type='hidden' name='administrador' value='" + $("#correo").val() + "'>");
                         $("#formlogin").submit();
					 }
				 });
			 }
		 }
        });
    </script>
