class Nacex_MessagesandLogs {
    /*

    AUTOR:

        DPT. DE INFORMÁTICA

    DESCRIPCIÓN:

        Devuelve el string según código pasado.

    PARÁMETROS:

        _messagecode código de mensaje.

    DEVUELVE:

        Devuelve el string según código pasado.
    */
    static messages(_messagecode) {
        var _messages = [];
        _messages.push({id: 10001, message: 'M\u00E9todo de Env\u00EDo NO V\u00E1lido.'},
            {id: 10002, message: 'Seleccione un Pedido con un M\u00E9todo de Env\u00EDo Igual a:  '},
            {id: 10003, message: 'MODULO NACEX - COMPLETADO - FUNCION NACEX MASIVO SEARCH - GET JSON COMPLETADO.'},
            {id: 10004, message: 'MODULO NACEX - ERROR - FUNCION NACEX MASIVO SEARCH - GET JSON ERROR    .'},
            {
                id: 10005,
                message: 'MODULO NACEX - ERROR - FUNCION CHECK IMPRIMIR IONA - NO HAY ELEMENTOS SELECCIONADOS.'
            },
            {id: 10006, message: 'MODULO NACEX - ERROR - FUNCION PROCESAR ELEMENTOS IMPRIMIR IONA -  '},
            {id: 10007, message: 'MODULO NACEX - COMPLETADO - FUNCION CHECK IMPRIMIR IONA -  '},
            {id: 10008, message: 'MODULO NACEX - COMPLETADO - FUNCION PROCESAR ELEMENTOS IMPRIMIR IONA -  '},
            {id: 10009, message: 'MODULO NACEX - INFO - FUNCION IMPRIMIR IONA - URL WEBSERVICE -    '},
            {id: 10010, message: 'MODULO NACEX - COMPLETADO - FUNCION IMPRIMIR IONA -  '},
            {id: 10011, message: 'MODULO NACEX - INFO - FUNCION IMPRIMIR IONA - URL IONA -    '},
            {id: 10012, message: 'MODULO NACEX - ERROR - FUNCION IMPRIMIR IONA - ERROR CONECTANDO CON IONA:   '},
            {id: 10013, message: 'MODULO NACEX - ERROR - FUNCION GET INFO ENVIO - COD EXP:  '},
            {id: 10014, message: 'MODULO NACEX - COMPLETADO - FUNCION GET INFO ENVIO - COD EXP:  '},
            {id: 10015, message: 'MODULO NACEX - COMPLETADO - FUNCION DELETE TABLE MASIVO'},
            {id: 10016, message: 'MODULO NACEX - ERROR - FUNCION DELETE TABLE MASIVO'},
            {id: 10017, message: 'MODULO NACEX - ERROR - FUNCION CREATE TABLE MASIVO   '},
            {id: 10018, message: 'MODULO NACEX - COMPLETADO - FUNCION CREATE TABLE MASIVO'},
            {id: 10019, message: 'MODULO NACEX - COMPLETADO - FUNCION CHECK CREAR EXPEDICION'},
            {id: 10020, message: 'MODULO NACEX - COMPLETADO - FUNCION PROCESAR CREAR EXPEDICION -    '},
            {
                id: 10021,
                message: 'MODULO NACEX - ERROR - FUNCION PROCESAR CREAR EXPEDICION - NINGÚN PEDIDO SELECCIONADO.'
            },
            {
                id: 10022,
                message: 'MODULO NACEX - ERROR - FUNCION PROCESAR CREAR EXPEDICION - NINGÚN SERVICIO SELECCIONADO.'
            },
            {
                id: 10023,
                message: 'MODULO NACEX - ERROR - FUNCION PROCESAR CREAR EXPEDICION - FALTA EL NÚMERO DE BULTOS.'
            },
            {
                id: 10024,
                message: 'MODULO NACEX - ERROR - FUNCION PROCESAR CREAR EXPEDICION - ERROR CREANDO EXPEDICIÓN:     '
            },
            {
                id: 10025,
                message: 'MODULO NACEX - ERROR - FUNCION NACEX MASIVO CHANGE STATUS - ERROR CAMBIANDO ESTADO:     '
            },
            {id: 10026, message: 'MODULO NACEX - INFO - FUNCION NACEX MASIVO CHANGE STATUS - ESTADO CAMBIADO:    '},
            {id: 10027, message: 'MODULO NACEX - INFO - FUNCION NACEX GET ETIQUETA - COD EXP:  '},
            {id: 10028, message: 'MODULO NACEX - COMPLETADO - FUNCION NACEX MASIVO CHANGE STATUS - COD EXP: '},
        );

        for (var i = 0; i < _messages.length; i++) {
            if (_messages[i].id == _messagecode) {
                break;
            }
        }
        return _messages[i].message;
    }

    /*

    AUTOR:

        DPT. DE INFORMÁTICA

    DESCRIPCIÓN:

        Escribe en el Log el código del Mensaje.

    PARÁMETROS:

        _messagecode código de mensaje.

    DEVUELVE:

    */
    static consolelog(_messagecode) {
        var _messages = [];
        _messages.push({id: 10001, message: 'NacexMiscLibrary - strstr - Parámetro _string is NOT a String.'},
            {id: 10002, message: 'Seleccione un Pedido con un M\u00E9todo de Env\u00EDo Igual a:  '});

        console.log(_message[_messagecode]);
    }
}