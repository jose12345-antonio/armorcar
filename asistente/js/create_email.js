
/* CARGAR DATOS */
(function ($) {


    

}(jQuery))
/* CARGAR DATOS */


function guarda(){

    datosExtra = []; 
    let firstName    = $('#titulo').val();
    let lastName     = $('#descriccion').val();
    let email        = $('#body').val();    /* VALIDACIONES */
    if(firstName == ""){
        SweetAlert("error", "Title is a required field.");
    }else if(email == ""){
        SweetAlert("error", "Body is a required field.");
    }else{       
        $.post('../api/example_4/bluenergy/createmailing/', {
            firstName:    firstName,
            lastName:     lastName,
            email:        email,                             
        }, function(returnedData) {
            //console.log(returnedData);
            returned=JSON.parse(returnedData);
            //console.log(returned);
            if (returned["error"] == false) {
                //SweetAlert("error", returned["msg"]);
                SweetAlert("url_success", returned["msg"], "mailing.php");
                //window.location.href = url+"/admin/home.php";
            } else {
                SweetAlert("error", returned["msg"]);
            } 
        }); 

    }

}