class Nacex_MiscLibrary {

    static hidedocumentid(..._args) {
        for (var i = 0; i < _args.length; i++) {
            document.getElementById(_args[i]).hidden = true;
        }
    }

    static showdocumentid(..._args) {
        for (var i = 0; i < _args.length; i++) {
            document.getElementById(_args[i]).hidden = false;
        }
    }

    static show_tr(..._args) {
        for (var i = 0; i < _args.length; i++) {
            document.getElementById(_args[i]).style.display = '';
        }
    }

    static hide_tr(..._args) {
        for (var i = 0; i < _args.length; i++) {
            document.getElementById(_args[i]).style.display = 'none';
        }
    }

    static disable(..._args) {
        for (var i = 0; i < _args.length; i++) {
            document.getElementById(_args[i]).disabled = true;
        }
    }

    static enable(..._args) {
        for (var i = 0; i < _args.length; i++) {
            document.getElementById(_args[i]).disabled = false;
        }
    }

    static strstr(_string, _needle) {
        if (typeof _string === 'string') {
            var pos = _string.indexOf(_needle)
            if (pos != -1) {
                _string = _string.substr(0, pos);
            }
            return _string;
        } else {
            MessagesandLogs.consolelog('10001');
        }
    }

    static get_checked_or_not(_name, _accion) {
        var _checkboxes = document.getElementsByName(_name);
        var _arraycheckboxes = [];
        for (var i = 0; i < _checkboxes.length; i++) {
            if (_checkboxes[i].checked == _accion) {
                _arraycheckboxes.push(_checkboxes[i]);
            }
        }
        return _arraycheckboxes;
    }

    static set_checked_or_not(_name, _accion) {
        var _checkboxes = document.getElementsByName(_name);
        for (var i = 0; i < _checkboxes.length; i++) {
            _checkboxes[i].checked = _accion;
        }
    }

    static check_all(name) {
        var checkboxes = document.getElementsByName(name);

        for (var i = 0, n = checkboxes.length; i < n; i++) {
            if (checkboxes[i].checked == true) {
                checkboxes[i].checked = false;
            } else {
                checkboxes[i].checked = true;
            }
        }
    }

    static select_checked(name) {
        var checkboxes = document.getElementsByName(name);
        var checkboxesChecked = [];
        for (var i = 0; i < checkboxes.length; i++) {
            if (checkboxes[i].checked) {
                checkboxesChecked.push(checkboxes[i]);
            }
        }
        return checkboxesChecked;
    }

    static check_imprimir_iona(_name) {
        return new Promise((resolve, reject) => {
            document.getElementById('message').innerHTML = "";
            var _checkboxesChecked = Nacex_MiscLibrary.select_checked(_name);
            if (_checkboxesChecked.length === 0) {
                alert(nml.text1);
                reject(Nacex_MessagesandLogs.messages(10005));
            } else {
                resolve(_checkboxesChecked);
            }
        });
    }

    static procesar_elementos_imprimir_iona(_elementos) {
        return new Promise((resolve, reject) => {
            var _seleccionados = [];
            try {
                for (var _total = 0; _total < _elementos.length; _total++) {
                    if (_elementos[_total].checked) {
                        _seleccionados.push({
                            codexp: _elementos[_total].value,
                            albaran: _elementos[_total].id,
                            pedido: _elementos[_total].getAttribute("pedido")
                        });
                    }
                }
                resolve(_seleccionados);
            } catch (e) {
                reject(Nacex_MessagesandLogs.messages(10006) + e);
            }
        });
    }

    static set_session_storage_json_error_data(_codexp, _pedido, _albaran) {
        var _data = {
            'codexp': _codexp,
            'pedido': _pedido,
            'albaran': _albaran
        };
        sessionStorage.setItem('error_data', JSON.stringify(_data));
    }

    static nacexcontenido() {

        if ((document.getElementById("ncx_ge_contenido").value) == "OTROS") {

            this.show_tr("container_ncx_descripcion_contenido");
            document.getElementById("nacex_descripcion_contenido").type = "text";
            document.getElementById("nacex_descripcion_contenido").focus();

        } else {

            this.hide_tr("container_ncx_descripcion_contenido");
            document.getElementById("nacex_descripcion_contenido").focus();

        }

    }

    static descripcioncontenido() {

        var x = document.getElementById("nacex_descripcion_contenido").value;

        x = x.trim();

        if ((document.getElementById("ncx_ge_contenido").value) == "OTROS" && (x == "")) {

            alert(nml.text3);
            setTimeout(function () {
                document.getElementById("nacex_descripcion_contenido").focus();
            }, 2);
            document.getElementById("nacex_descripcion_contenido").value = "";

        } else {

            document.getElementById("nacex_descripcion_contenido").value = x;

        }

    }

    static getRadioChecked(radios) {
        for (i = 0; i < radios.length; i++) {
            var elem = jQuery("[id='" + radios[i] + "']");
            if (elem.is(':checked')) return elem.val();
        }
    }

    //------------------------------------------------------------------------------------------------

    static sivalormuestraoculta(_campo_validar, _valor, _campos_mostrar_ocultar, _campo_focus) {
        if (document.getElementById(_campo_validar).value == _valor) {
            for (var i = 0; i < _campos_mostrar_ocultar.length; i++) {
                JQ(_campos_mostrar_ocultar[i]).show('1000');
            }
            document.getElementById(_campo_focus).focus();
        } else {
            for (var i = 0; i < _campos_mostrar_ocultar.length; i++) {
                JQ(_campos_mostrar_ocultar[i]).hide('1000');
            }
        }
    }

    //--------------------------------------------------------------------------------------------------


    /*****************************************************************************
     * @brief
     * @author
     * @date
     * @return
     * @arg
     * @note
     *
     *****************************************************************************/
    static delete_table(_table, _tblbody) {
        return new Promise((resolve, reject) => {
            try {
                var table_delete = document.getElementById(_table);
                if (table_delete != null) {
                    var tblbody_delete = document.getElementById(_tblbody);
                    tblbody_delete.parentNode.removeChild(tblbody_delete);
                    table_delete.parentNode.removeChild(table_delete);
                }
                resolve('OK');
            } catch (_e) {
                reject(_e);
            }
        });
    }

    /*****************************************************************************
     * @brief   functions to print on IONA and check Status expedition on WS.
     * @author  Informatica NACEX
     * @date    4/7/2019
     * @note    Add this functions to html where you want to print expeditions.
     *          Notice that set up of variables has to be adapted to the ecoommerce
     *
     *****************************************************************************/
    /*
                  function imprimir_iona(_etiqueta){
                          const _iona = '<?php echo get_option('nacex_url_print') ?>';

                    return new Promise ((resolve, reject) =>{
                          console.log(Nacex_MessagesandLogs.messages(10011)+_iona);

                          let p = jQuery.post(_iona + 'print', {
                              eti: _etiqueta
                          });

                          p.done(function (_data) {
                              resolve('OK');
                          });
                          p.fail(function (_data) {
                              console.error(Nacex_MessagesandLogs.messages(10012)+_data.responseText);
                              reject('error_conectando_con_iona');
                          });
                    });
                  }
                  function get_info_envio (_expCod){
                      const _wsUrl = '<?php echo get_option('nacex_url_ws') ?>';
                      const _user = '<?php echo get_option('nacex_wsusername') ?>';
                      const _pass = '<?php echo get_option('nacex_wspassword') ?>';

                      return new Promise ((resolve, reject) => {
                          var _url = _wsUrl + 'ws?method=getInfoEnvio&user=' + _user +
                              '&pass=' + _pass +
                              '&data=tipo=E|codexp=' + _expCod;

                          let p = jQuery.post({
                              url: _url
                          });

                          p.done(function (_data) {
                              resolve(_data);
                          });
                          p.fail(function (_data) {
                              console.error(Nacex_MessagesandLogs.messages(10013)+_expCod);
                              reject('KO');
                          });

                      });
                  }
                  function get_etiqueta (_expCod){
                      const _wsUrl = '<?php echo get_option('nacex_url_ws') ?>';
                      const _user = '<?php echo get_option('nacex_wsusername') ?>';
                      const _pass = '<?php echo get_option('nacex_wspassword') ?>';
                      const _modelo = '<?php echo get_option('nacex_modelo_etiquetadora') ?>';

                      return new Promise ((resolve, reject) => {
                          var _url = _wsUrl + 'ws?method=getEtiqueta&user=' + _user +
                              '&pass=' + _pass +
                              '&data=modelo=' + _modelo +
                              '|codexp=' + _expCod;

                          let p = jQuery.post({
                              url: _url
                          });

                          p.done(function (_data) {
                              if (_data.substring(0,5) == 'ERROR' ){resolve(_data);}
                              resolve(_data);
                          });
                          p.fail(function (_data) {
                              console.error(Nacex_MessagesandLogs.messages(10013));
                              reject('KO');
                          });

                      });
                  }
        /*****************************************************************************
         * @brief   functions to search an expedition.
         * @author  Informatica NACEX
         * @date    4/7/2019
         * @note    Add this functions to html where you want to search an expedition.
         *
         *****************************************************************************/
    /*<div id="contenedor_busqueda_albaran" align="left">
            Albaran:<input id="albaran" name="albaran" type="number"  min="0" value="" onkeyup="busqueda_albaran(event)"/>
            </div>
            <div id="contenedor_resultado_busqueda_albaran" hidden align="left">
            <h1>DETALLE ALBARÁN</h1>
    <h3>Consultado</h3>
        Albaran:<input id="resultado_albaran" name="resultado_albaran" type="text" disabled value=""/>
            </div>
                  function check_input_albaran () {
                      return new Promise ((resolve, reject) => {

                          if (albaran.value == ""){
                              alert("ERROR VALOR NULL");
                              reject ("pepe");
                          }else {
                              var _delegacion = albaran.value.substr(0,4);
                              var _albaran = albaran.value.substr(4);
                              resolve([_delegacion,_albaran]);
                          }
                      });
                  }
                  function buscar_albaran (_data) {
                      var _wsUrl = '<?php echo get_option('nacex_url_ws') ?>';
                      var _user = '<?php echo get_option('nacex_wsusername') ?>';
                      var _pass = '<?php echo get_option('nacex_wspassword') ?>';

                      return new Promise ((resolve, reject) => {
                          var _url = _wsUrl + 'ws?method=getInfoEnvio&user=' + _user +
                              '&pass=' + _pass +
                              '&data=tipo=E' +
                              '|del=' + _data[0] +
                              '|num=' + _data[1];
                          console.log(_url);
                          let p = jQuery.get({
                              url: _url
                          });
                          p.done(function (_data) {
                              if (_data.substring(0,5) == 'ERROR' ){reject(_data);}
                              var _data =_data.split('|');
                              resolve(_data);
                          });
                          p.fail(function (_data) {
                              reject(_data);
                          });
                      });
                  }
                  function procesar_resultado_buscar_albaran (_data){

                      return new Promise ((resolve,reject) =>{
                        try{
                            for (var i=0; i<_data.length; i++) {
                                resultado_albaran.value = _data[1]+"/"+_data[2];
                            }
                            Nacex_MiscLibrary.showdocumentid("contenedor_resultado_busqueda_albaran");
                            resolve('OK');
                        }catch (_e) {
                            reject(_e);
                        }
                      });
                  }
                 async function busqueda_albaran(_obj) {
                     if( _obj.keyCode == 13){
                         try{
                             const _result_check_input_albaran = await check_input_albaran();
                             const _result_buscar_albaran = await  buscar_albaran(_result_check_input_albaran);
                             const _result_procesar_resultado_buscar_albaran = await procesar_resultado_buscar_albaran(_result_buscar_albaran);
                         }catch (_e) {
                            console.error(_e);
                         }
                     }
                 }
    */

}