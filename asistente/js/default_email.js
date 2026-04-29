var usuarios;

function guarda(){

    let objetUser1 = [];
    let objetUser2 = [];

    let user1    = $('#user1').val();
    let user2     = $('#user2').val();
    //console.log(usuarios);
    usuarios.forEach(function (info) {
        if(user1 == info["id_usuario"] && user1 != ""){
            objetUser1.push({id_usuario: info["id_usuario"], nombre: info["apellidos"]+" "+info["nombres"], correo: info["correo"]});
        }else if(user1 == ""){
            objetUser1.push({id_usuario: "", nombre: "", correo: ""});
        }
        if(user2 == info["id_usuario"] && user2 != ""){
            objetUser2.push({id_usuario: info["id_usuario"], nombre: info["apellidos"]+" "+info["nombres"], correo: info["correo"]});
        }else if(user2 == ""){
            objetUser2.push({id_usuario: "", nombre: "", correo: ""});
        }
    });
    
    $.post('../api/example2/bluenergy/updateEmailDefault/', {
        user1:    objetUser1,
        user2:     objetUser2,           
    }, function(returnedData) {
        //console.log(returnedData);
        returned=JSON.parse(returnedData);
        //console.log(returned);
        if (returned["error"] == false) {
            SweetAlert("success", returned["msg"]);
        } else {
            SweetAlert("error", returned["msg"]);
        } 
    }); 
    

}



/* CARGAR DATOS DE LOS ESTADOS */
(function ($) {

    $.get('../api/example2/bluenergy/getUsers', {}, function (returnedData) {
        proyecto=JSON.parse(returnedData);
        if (proyecto["error"] == false) {
            //console.log(proyecto);
            usuarios = proyecto['data'];
            proyecto['data'].forEach(function (info) {  
                    $('#user1').append("<option value='"+info["id_usuario"]+"' data-name='"+info["nombres"]+"' >"+info["nombres"]+" "+info["apellidos"]+"</option>"); 
                    $('#user2').append("<option value='"+info["id_usuario"]+"'>"+info["nombres"]+" "+info["apellidos"]+"</option>"); 
                    $('#user1').select2();
                    $('#user2').select2();
            });

            $.get('../api/example/bluenergy/correosDefault', {}, function (returnedData) {
                proyecto=JSON.parse(returnedData);
                if (proyecto["error"] == false) {
                    //console.log(proyecto);
                    proyecto['data'].forEach(function (info2) {  
                            $('#user1').val(info2["id_usuario_1"]);
                            $('#user2').val(info2["id_usuario_2"]);
                            $('#user1').select2();
                            $('#user2').select2();
                    });
                }
            }); 

        }
    }); 

}(jQuery))
/* CARGAR DATOS DE LOS ESTADOS */



