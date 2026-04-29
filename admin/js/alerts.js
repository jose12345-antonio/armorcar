function SweetAlert(tipo, msg, url){
    if (url === undefined) url = 'dashboard.php';
    if(tipo == "success"){
        swal({
                title: "ArmorCar",
                text: msg,
                type: "success"
        });
    }else if(tipo == "warning"){
        swal({
                title: "ArmorCar",
                text: msg,
                type: "warning"
        });
    }else if(tipo == "error"){
        swal({
                title: "ArmorCar",
                text: msg,
                type: "error"
        });
    }else if(tipo == "url_success"){
        swal({
                title: "ArmorCar",
                text: msg,
                type: "success",
                confirmButtonColor: "#23c6c8",
                confirmButtonText: "Ok",
                closeOnConfirm: false
        }, function () {
                window.location.href = url;
        });
    }else if(tipo == "url_error"){
        swal({
                title: "ArmorCar",
                text: msg,
                type: "error",
                confirmButtonColor: "#23c6c8",
                confirmButtonText: "Ok",
                closeOnConfirm: false
        }, function () {
                window.location.href = url;
        });
    }
}

function deleterecord(table, id) {
    swal({
        title: "ArmorCar",
        text: "El registro se va a eliminar para siempre. ¿Está seguro que desea continuar?",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#f5921e",
        confirmButtonText: "Sí",
        cancelButtonText: 'No',
        closeOnConfirm: false
    }, function () {
        $.post('../api/v1/' + table + '/delete/', {
            id: id
        }, function (returnedData) {
            if (returnedData["error"] == false){
				SweetAlert("url_success", returnedData["msg"]);
				location.reload();
			}
            else{
				SweetAlert("url_success", returnedData["msg"]);
				location.reload();
			}
        });
    });
}

function cancelar() {
    swal({
        title: "ArmorCar",
        text: "¿Está seguro que desea cancelar esta operación?",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#f5921e",
        confirmButtonText: "Sí",
        cancelButtonText: 'No',
        closeOnConfirm: false
    }, function () {
        window.history.back(-1);
    });
}