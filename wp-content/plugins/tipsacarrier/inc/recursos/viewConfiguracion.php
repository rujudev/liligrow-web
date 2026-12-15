<?php

cargar_metodosEnvios(
    $tipsa_carrier_servicios,
    $containerMetEnvios
);

cargar_configuracion(
    $avisoEmail,
    $avisoSMS,
    $avisoLogs,
    $avisoDatos,
    $avisoDrop,
    $containerSelectConf,
    $logoEtiqueta
);

cargar_conexion(
    $codAgeTest,
    $codCliTest,
    $codDepTest,
    $passTest,
    $urlLoginTest,
    $urlWebTest,
    $codAge,
    $codCli,
    $codDep,
    $pass,
    $urlLogin,
    $urlWeb,
    $modo
);

cargar_tienda($nomComercial, $dir, $pob, $cdPostal, $telf);

function activeTab()
{
    return (isset($_GET['tab'])) ? $_GET['tab'] : 'shop';
}

function showIfTab($tab)
{
    if (activeTab() != $tab)
        echo 'style="display: none"';
}

function showMenuActive($tab)
{
    if (activeTab() == $tab)
        echo 'menuActive';
}

function cargar_tienda(&$nomComercial, &$dir, &$pob, &$cdPostal, &$telf)
{
    $nomComercial = get_option('cli_nombre');
    $dir = get_option('cli_direccion');
    $pob = get_option('cli_poblacion');
    $cdPostal = get_option('cli_codpostal');
    $telf = get_option('cli_telefono');
}

function cargar_conexion(&$codAgeTest, &$codCliTest, &$codDepTest, &$passTest, &$urlLoginTest, &$urlWebTest, &$codAge, &$codCli, &$codDep, &$pass, &$urlLogin, &$urlWeb, &$modo)
{
    $codAgeTest = get_option('tipsa_codigo_agencia_test');
    $codCliTest = get_option('tipsa_codigo_cliente_test');
    $codDepTest = get_option('tipsa_codigo_departamento_test');
    $passTest = get_option('tipsa_password_cliente_test');
    $urlLoginTest = get_option('tipsa_url_test');
    $urlWebTest = get_option('tipsa_urlwb_test');

    $codAge = get_option('tipsa_codigo_agencia');
    $codCli = get_option('tipsa_codigo_cliente');
    $codDep = get_option('tipsa_codigo_departamento');
    $pass = get_option('tipsa_password_cliente');
    $urlLogin = get_option('tipsa_url');
    $urlWeb = get_option('tipsa_urlwb');
    $modo = get_option('tipsa_modo_ws');
}

function cargar_configuracion(&$avisoEmail, &$avisoSMS, &$avisoLogs, &$avisoDatos, &$avisoDrop, &$containerSelectConf, &$logoEtiqueta)
{
    if (obtenerOpcion('avisar_email')) $avisoEmail = 'checked';
    if (obtenerOpcion('avisar_sms')) $avisoSMS = 'checked';
    if (obtenerOpcion('tipsa_guardar_logs')) $avisoLogs = 'checked';
    if (obtenerOpcion('eliminar_datos')) $avisoDatos = 'checked';
    if (obtenerOpcion('tipsa_dropshipping')) $avisoDrop = 'checked';
    if (obtenerOpcion('logo_etiqueta')) $logoEtiqueta = 'checked';

    $order_statuses = wc_get_order_statuses();
    $estado_guardado = get_option('tipsa_actualizar_estado');
    foreach ($order_statuses as $key => $status) {
        $containerSelectConf .= "<option value='" . $key . "'";
        if ($estado_guardado === $key) {
            $containerSelectConf .= "selected";
        }
        $containerSelectConf .= ">" . $status . "</option>";
    }
}

function cargar_metodosEnvios($tipsa_carrier_servicios, &$containerMetEnvios)
{
    $nombre_zona = obtener_metodos_envio();
    $tbodyServ = "";

    foreach ($tipsa_carrier_servicios as $codigo_servicio => $tipsa_servicio) {
        $serv = obtenerOpcion('servicio_' . $codigo_servicio);

        $filas = "";
        $filas .= "<tr>";

        //Configuracion de la imagen del servicio
        $filas .= "<td class='col-2'>";
        $filas .= "<span>";
        $filas .= "<img id='imgEnvios' src='" . TIPSA_PLUGIN_URI . "/img/" . $codigo_servicio . ".webp' class='service_logo' />";
        $filas .= "</span>";
        $filas .= "</td>";

        //Configuracion del nombre y codigo del servicio
        $filas .= "<td value='" . $tipsa_servicio . "'>";
        $filas .= "<strong class='colorMainAzul'>" . $tipsa_servicio . "</strong>";
        $filas .= "</br> Código: ";
        $filas .= "<strong class='colorMainNaranja'>" . $codigo_servicio . "</strong>";
        $filas .= "</td>";

        //Configuracion de los metodos de WooCommerce
        $filas .= "<td>";
        $filas .= "<select class='selectpicker' data-none-selected-text='Sin método' name='servicio_" . $codigo_servicio . "[]' size='7' multiple>";

        foreach ($nombre_zona as $numero_de_zona => $zonas) {
            $filas .= "<optgroup label='" . $numero_de_zona . "'>" . $numero_de_zona;

            foreach ($zonas as $nombre_de_metodo => $metodos) {
                //var_dump($metodos);
                $nombre = $metodos['instance_id'] . '_' . $metodos['title'];
                $filas .= "<option value='" . htmlentities($nombre) . "'";
                if (is_array($serv)) {
                    if (in_array($nombre, $serv)) {
                        $filas .= ' selected';
                    }
                }
                $filas .= ">" . $nombre . "</option>";
            }
            $filas .= "</optgroup>";
        }
        $filas .= "</select>";
        $filas .= "</td>";

        //Configuracion del servicio manual
        $metodo_manual = obtenerOpcion("serviciomanual_$codigo_servicio");
        if ($tipsa_servicio !== 'PICKUP') {
            $filas .= "<td>";
            $filas .= "<input type='text' data-role='tagsinput' name='serviciomanual_" . $codigo_servicio  . "' placeholder='ENTER para añadir' value='" . $metodo_manual . "' size='50' />";
            $filas .= "</td>";
        } else {
            $filas .= "<td>Este tipo de servicio no permite indicar el nombre del método de envío manualmente</td>";
        }

        $tbodyServ .= $filas;
    }

    $containerMetEnvios = $tbodyServ;
}

?>

<div class="wrap">
    <div class="eHead">
        <img src="<?php echo TIPSA_PLUGIN_URI . '/img/logo.webp' ?>" class="tipsaLogo" />
        <h2>Configuración general</h2>
    </div>

    <div class="containerAviso dNone">
        <i id="closeAviso" class="fa-sharp fa-solid fa-xmark"></i>
        <span>
            <i class="fa-solid fa-circle-exclamation"></i>
            <strong>Está en modo de pruebas: </strong>
            ningúno del los envíos que haga será válido
        </span>
    </div>

    <br />

    <div id="envOptions">

        <?php $active_tab = (isset($_GET['tab'])) ? $_GET['tab'] : 'shop'; ?>

        <!-- Menú de las diferentes opciones de configuración -->
        <div class="containerMenu">
            <ul>
                <li class="<?php showMenuActive('shop') ?>">
                    <a href="<?php echo get_admin_url(null, 'admin.php?page=tipsa-carrier-options&tab=shop&t=' . time()) ?>" data-target="shop">
                        <i class="fa-solid fa-shop"></i>
                        Tienda
                    </a>
                </li>
                <li class="<?php showMenuActive('configuracion') ?>">
                    <a href="<?php echo get_admin_url(null, 'admin.php?page=tipsa-carrier-options&tab=configuracion&t=' . time()) ?>" data-target="configuracion">
                        <i class="fa-solid fa-gear"></i>
                        Conexión
                    </a>
                </li>
                <li class="<?php showMenuActive('advanced') ?>">
                    <a href="<?php echo get_admin_url(null, 'admin.php?page=tipsa-carrier-options&tab=advanced&t=' . time()) ?>" data-target="advanced">
                        <i class="fa-solid fa-wrench"></i>
                        Configuración
                    </a>
                </li>
                <li class="<?php showMenuActive('metodos_envio') ?>">
                    <a href="<?php echo get_admin_url(null, 'admin.php?page=tipsa-carrier-options&tab=metodos_envio&t=' . time()) ?>" data-target="metodos_envio">
                        <i class="fa-solid fa-paper-plane"></i>
                        Metodos Envío
                    </a>
                </li>
            </ul>
        </div>

        <hr>

        <!-- Formulario general de todas las ventanas -->
        <form method="post" action="options.php" width="100%">
            <input type="hidden" name="option_db" value="<?php echo activeTab(); ?>">
            <?php
                //Inputs hidden del formulario
                settings_fields(TIPSA_PLUGIN_OPTIONS);
                do_settings_sections(TIPSA_PLUGIN_OPTIONS);
            ?>

            <!-- Configuración de la tienda -->
            <div class="containerDataShop" <?php showIfTab('shop') ?> data-section="shop">
                <div class="row">
                    <div class="col-4 tituloInput">
                        Nombre Comercial
                    </div>

                    <div class="col-4">
                        <div class="form-group">
                            <input type="text" class="form-control" name="cli_nombre" maxlength="80" value="<?php echo $nomComercial; ?>" placeholder="Nombre Comercial">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-4 tituloInput">
                        Dirección
                    </div>

                    <div class="col-4">
                        <div class="form-group">
                            <input type="text" class="form-control" name="cli_direccion" maxlength="200" value="<?php echo $dir; ?>" placeholder="Dirección">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-4 tituloInput">
                        Población
                    </div>

                    <div class="col-4">
                        <div class="form-group">
                            <input type="text" class="form-control" name="cli_poblacion" maxlength="50" value="<?php echo $pob; ?>" placeholder="Población">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-4 tituloInput">
                        Código Postal
                    </div>

                    <div class="col-4">
                        <div class="form-group">
                            <input type="text" class="form-control" name="cli_codpostal" maxlength="5" value="<?php echo $cdPostal; ?>" placeholder="Código Postal">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-4 tituloInput">
                        Teléfono
                    </div>

                    <div class="col-4">
                        <div class="form-group">
                            <input type="text" class="form-control" name="cli_telefono" id="exampleInputEmail1" value="<?php echo $telf; ?>" placeholder="Teléfono">
                            <small class="form-text text-muted">Opcional</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Configuración de los datos de conexion de Dinapaq -->
            <div class="containerConexion" <?php showIfTab('configuracion') ?> data-section="configuracion">

                <div class="row btnsConexion">
                    <div class="col-3 btnsMode">
                        <input type="button" id="testConnection" class="button button-info btnConex" value="Probar conexión" />
                        <i data-toggle="popover" title="Guardar antes de probar" data-content="La conexión se prueba con el usuario guardado de lo contrario dará error de sesión." class="fa-regular fa-circle-question styleInterrogation"></i>
                    </div>

                    <div class="col-5">
                        <div class="containerPruebaConex"></div>
                    </div>
                    <div class="col-3 btnsMode" data-toggle="buttons" id="modo_ws_div">
                        <input id="tipsa_modo_ws" name="tipsa_modo_ws" value="<?php echo $modo; ?>" hidden />
                        <button type="button" class="btnConex button button-info" name="modo_ws" id="modo_prod" autocomplete="off" value="Producción">Producción</button>
                        <button type="button" class="btnConex button button-info" name="modo_ws" id="modo_val" autocomplete="off" value="Pruebas">Pruebas</button>
                        <i data-toggle="popover" title="Configuración de entorno/modo" data-content="• El entorno de pruebas es para generar envíos de prueba. </br> •  El modo producción es para los envíos reales, utilizando el usuario que le proporcione su agencia." class="fa-regular fa-circle-question styleInterrogation"></i>
                    </div>
                </div>

                <br />

                <div class="containerTest" style="display:none;">
                    <h3 class="bannerOpciones">Credenciales</h3>
                    <div class="row">
                        <div class="col-2 tituloInput2">
                            Código Agencia Test
                        </div>

                        <div class="col-3">
                            <div class="form-group">
                                <input type="text" class="form-control" size="6" name="tipsa_codigo_agencia_test" maxlength="6" pattern="[0-9]{6}" value="<?php echo $codAgeTest; ?>" placeholder="Código Agencia" />
                            </div>
                        </div>
                        <div class="col-2 tituloInput2">
                            Código Cliente Test
                        </div>

                        <div class="col-3">
                            <div class="form-group">
                                <input type="text" class="form-control" size="5" name="tipsa_codigo_cliente_test" maxlength="5" pattern="[a-zA-Z0-9]{1,5}" value="<?php echo $codCliTest; ?>" placeholder="Código Cliente" />
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-2 tituloInput2">
                            Código Departamento Test
                        </div>

                        <div class="col-3">
                            <div class="form-group">
                                <input type="text" class="form-control" size="5" name="tipsa_codigo_departamento_test" maxlength="5" value="<?php echo $codDepTest; ?>" placeholder="Código Departamento" />
                                <small class="form-text text-muted">Opcional</small>
                            </div>
                        </div>
                        <div class="col-2 tituloInput2">
                            Contraseña Test
                        </div>

                        <div class="col-3">
                            <div class="form-group">
                                <input type="text" class="form-control" size="25" name="tipsa_password_cliente_test" maxlength="25" value="<?php echo $passTest; ?>" placeholder="Contraseña" />
                            </div>
                        </div>
                    </div>

                    <h3 style="display:none;" class="bannerOpciones">URLs de conexión</h3>

                    <div  class="row btnsConexion">
                        <div class="col-3 tituloInput">
                            <span>
                                URL Login WS Test
                                <i data-toggle="popover" title="Login WS de pruebas" data-content="http://79.171.110.38:8097/SOAP?service=LoginWSService. </br> Puede que en su hosting deban abrir el puerto 8097 a esa IP" class="fa-regular fa-circle-question styleInterrogation"></i>
                            </span>
                        </div>

                        <div class="col-8">
                            <div class="form-group">
                                <input type="text" class="form-control" size="100" name="tipsa_url_test" maxlength="100" value="<?php echo $urlLoginTest; ?>" />
                            </div>
                        </div>
                    </div>

                    <div class="row btnsConexion">
                        <div class="col-3 tituloInput">
                            <span>
                                URL Web WS Test
                                <i data-toggle="popover" title="Web WS de pruebas" data-content="http://79.171.110.38:8097/SOAP?service=WebServService. </br> Puede que en su hosting deban abrir el puerto 8097 a esa IP" class="fa-regular fa-circle-question styleInterrogation"></i>
                            </span>
                        </div>

                        <div class="col-8">
                            <div class="form-group">
                                <input type="text" class="form-control" size="100" name="tipsa_urlwb_test" maxlength="100" value="<?php echo $urlWebTest; ?>" />
                            </div>
                        </div>
                    </div>
                </div>


                <div class="containerProd dNone">
                    <h3 class="bannerOpciones">Credenciales</h3>
                    <div class="row">
                        <div class="col-2 tituloInput2">
                            Código Agencia
                        </div>

                        <div class="col-3">
                            <div class="form-group">
                                <input type="text" class="form-control" size="6" name="tipsa_codigo_agencia" maxlength="6" pattern="[0-9]{6}" value="<?php echo $codAge; ?>" placeholder="Código Agencia" />
                            </div>
                        </div>
                        <div class="col-2 tituloInput2">
                            Código Cliente
                        </div>

                        <div class="col-3">
                            <div class="form-group">
                                <input type="text" class="form-control" size="5" name="tipsa_codigo_cliente" maxlength="5" pattern="[a-zA-Z0-9]{1,5}" value="<?php echo $codCli; ?>" placeholder="Código Cliente" />
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-2 tituloInput2">
                            Código Departamento
                        </div>

                        <div class="col-3">
                            <div class="form-group">
                                <input type="text" class="form-control" size="5" name="tipsa_codigo_departamento" maxlength="5" value="<?php echo $codDep; ?>" placeholder="Código Departamento" />
                                <small class="form-text text-muted">Opcional</small>
                            </div>
                        </div>
                        <div class="col-2 tituloInput2">
                            Contraseña
                        </div>

                        <div class="col-3">
                            <div class="form-group">
                                <input type="text" class="form-control" size="25" name="tipsa_password_cliente" maxlength="25" value="<?php echo $pass; ?>" placeholder="Contraseña" />
                            </div>
                        </div>
                    </div>

                    <h3 style="display:none;" class="bannerOpciones">URLs de conexión</h3>

                    <div style="display:none;" class="row">
                        <div class="col-2 tituloInput">
                            <span>
                                URL Login WS
                                <i data-toggle="popover" title="Login WS por defecto" data-content="https://ws.tipsa-dinapaq.com/SOAP?service=LoginWSService" class="fa-regular fa-circle-question styleInterrogation"></i>
                            </span>
                        </div>

                        <div class="col-8">
                            <div class="form-group">
                                <input type="text" class="form-control" size="100" name="tipsa_url" maxlength="100" value="<?php echo $urlLogin; ?>" />
                            </div>
                        </div>
                    </div>

                    <div style="display:none;" class="row">
                        <div class="col-2 tituloInput">
                            <span>
                                URL Web WS
                                <i data-toggle="popover" title="Web WS por defecto" data-content="https://ws.tipsa-dinapaq.com/SOAP?service=WebServService" class="fa-regular fa-circle-question styleInterrogation"></i>
                            </span>
                        </div>

                        <div class="col-8">
                            <div class="form-group">
                                <input type="text" class="form-control" size="100" name="tipsa_urlwb" maxlength="100" value="<?php echo $urlWeb; ?>" />
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Configuración de la seccion de configuración -->
            <div class="containerConfiguracion" <?php showIfTab('advanced') ?> data-section="advanced">
                <h3 class="bannerOpciones">Avisos a destinatarios</h3>
                <div class="row">
                    <div class="col-3 tituloInput">
                        Enviar Email
                        <i data-toggle="popover" title="Enviar email al destinatario" data-content="Desde Tipsa se enviará un email con el seguimiento" style="font-size:15px" class="fa-regular fa-circle-question"></i>
                    </div>

                    <div class="col-3">
                        <div class="form-group">
                            <input type="checkbox" id="inputAvisarEmail" name="avisar_email" value="1" <?php echo $avisoEmail; ?> data-width="100%" data-toggle="toggle" data-on='
                            <i class="fa-solid fa-envelope"></i> Activado' data-off='
                            <i class="fa-solid fa-envelope"></i> Desactivado'>
                        </div>
                    </div>
                    <div class="col-2 tituloInput">
                        Enviar SMS
                        <i data-toggle="popover" title="Enviar SMS al destinatario" data-content="<strong>EL ENVÍO DE SMS TIENE COSTE EXTRA.</strong> Desde Tipsa se enviará un SMS con el seguimiento" style="font-size:15px" class="fa-regular fa-circle-question"></i>
                    </div>

                    <div class="col-3">
                        <div class="form-group">
                            <input type="checkbox" id="inputAvisarSms" name="avisar_sms" value="1" <?php echo $avisoSMS; ?> data-width="100%" data-toggle="toggle" data-on='
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-phone-fill" viewBox="0 0 16 16">
                            <path d="M3 2a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V2zm6 11a1 1 0 1 0-2 0 1 1 0 0 0 2 0z"/>
                            </svg> Activado' data-off='
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-phone-fill" viewBox="0 0 16 16">
                            <path d="M3 2a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V2zm6 11a1 1 0 1 0-2 0 1 1 0 0 0 2 0z"/>
                            </svg> Desactivado'>
                        </div>
                    </div>
                </div>

                <br />

                <h3 class="bannerOpciones">Ajustes avanzados</h3>

                <div class="row">
                    <div class="col-3 tituloInput">
                        Actualizar estado
                        <i data-toggle="popover" style="font-size:15px" title="Actualizar estado al generar envío" data-content="En el momento de generar el envío en Tipsa, se cambiará el estado del pedido al aquí seleccionado. Si no se quiere esta opción, seleccionar 'No actualizar al generar'" class="fa-regular fa-circle-question"></i>
                    </div>

                    <div class="col-3">
                        <div class="form-group formSelect">
                            <select name="tipsa_actualizar_estado" class="selectEstados">
                                <option value=""> No actualizar al generar</option>
                                <?php echo $containerSelectConf; ?>
                            </select>
                        </div>
                    </div>

                    <div class="col-2 tituloInput">
                        Guardar logs
                        <i data-toggle="popover" style="font-size:15px" title="Enviar email al destinatario" data-content="Si se activa, los errores en la generación de los envíos se guardaran en el directorio.</br> <?= TIPSA_LOGS_URI ?> </br><strong>El historial de los logs se guarda un máximo de 30 días.</strong>" class="fa-regular fa-circle-question"></i>
                    </div>

                    <div class="col-3">
                        <div class="form-group">
                            <input type="checkbox" id="inputTipsaGuardarLogs" name="tipsa_guardar_logs" value="1" <?php echo $avisoLogs; ?> data-width="100%" data-toggle="toggle" data-on='
                            <i class="fa-solid fa-file-lines"></i> Activado' data-off='
                            <i class="fa-solid fa-file-lines"></i> Desactivado'>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-3 tituloInput">
                        Eliminar datos
                        <i data-toggle="popover" style="font-size:15px" title="Eliminar todos los datos" data-content="Si activa esta opción se eliminarán todos los datos del plugin en el momento de desinstalarlo" class="fa-regular fa-circle-question"></i>
                    </div>

                    <div class="col-3">
                        <div class="form-group">
                            <input type="checkbox" id="inputEliminarDatos" name="eliminar_datos" value="1" <?php echo $avisoDatos; ?> data-width="100%" data-toggle="toggle" data-on='
                            <i class="fa-solid fa-database"></i> Activado' data-off='
                            <i class="fa-solid fa-database"></i> Desactivado'>
                        </div>
                    </div>
                    <div class="col-2 tituloInput">
                        Dropshipping
                        <i data-toggle="popover" style="font-size:15px" title="Dropshipping" data-content="Si activa esta opción imprimirá en la etiqueta el SKU del artículo y la cantidad" class="fa-regular fa-circle-question"></i>
                    </div>

                    <div class="col-3">
                        <div class="form-group">
                            <input type="checkbox" id="inputTipsaDropshipping" name="tipsa_dropshipping" value="1" <?php echo $avisoDrop; ?> data-width="100%" data-toggle="toggle" data-on='
                            <i class="fa-sharp fa-solid fa-box"></i> Activado' data-off='
                            <i class="fa-sharp fa-solid fa-box"></i> Desactivado'>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-3 tituloInput">
                        Etiqueta Logo
                        <i data-toggle="popover" style="font-size:15px" title="Etiqueta con Logo" data-content="Además de activar la esta opción tienes que mandar el logo a tu agencia para que lo guarden en tu ficha de cliente del Dinapaq" class="fa-regular fa-circle-question"></i>
                    </div>

                    <div class="col-3">
                        <div class="form-group">
                            <input type="checkbox" id="inputLogo" name="logo_etiqueta" value="1" <?php echo $logoEtiqueta; ?> data-width="100%" data-toggle="toggle" data-on='
                            <i class="fa-solid fa-image"></i> Activado' data-off='
                            <i class="fa-solid fa-image"></i> Desactivado'>
                        </div>
                    </div>
                    <div class="col-2 tituloInput" style="visibility: hidden;">
                    </div>

                    <div class="col-3" style="visibility: hidden;">
                    </div>
                </div>

            </div>

            <!-- Configuración de metodos de envio -->
            <div class="containerEnvio" <?php showIfTab('metodos_envio') ?> data-section="metodos_envio">

                <!-- Modal -->
                <div class="modal fade" id="modalMetEnvio" tabindex="-1" role="dialog" aria-labelledby="modalMetEnvioLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                        <div class="modal-content">
                            <div class="modal-header modal-header2">
                                <h5 class="modal-title colorMainAzul" id="exampleModalLabel">Datos a tener en cuenta</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <p class="textInfoMetEnv">
                                    <i class="fa-regular fa-square colorMainNaranja"></i>
                                    Aquí relacionará con Tipsa las zonas y métodos creadas desde
                                    <strong>woocommerce</strong>
                                    <strong class="colorMainNaranja">></strong>
                                    <strong>ajustes</strong>
                                    <strong class="colorMainNaranja">></strong>
                                    <strong>envios</strong>
                                </p>

                                <p class="textInfoMetEnv">
                                    <i class="fa-regular fa-square colorMainNaranja"></i>
                                    Tenga cuidado en no asignar el mismo
                                    <strong>método de WooCommerce</strong>
                                    a más de un
                                    <strong>servicio de Tipsa.</strong>
                                </p>

                                <p class="textInfoMetEnv">
                                    <i class="fa-regular fa-square colorMainNaranja"></i>
                                    El servicio
                                    <strong>19 Horas</strong>
                                    tiene que ser activado desde
                                    <strong>su agencia Tipsa.</strong>
                                </p>

                                <p class="textInfoMetEnv">
                                    <i class="fa-regular fa-square colorMainNaranja"></i>
                                    Los servicios
                                    <strong>90, 91 y 92</strong>
                                    requieren de peso y volumen en sus productos.
                                </p>

                                <p class="textInfoMetEnv">
                                    <i class="fa-regular fa-square colorMainNaranja"></i>
                                    El campo de métodos manuales es para introducir a mano el nombre de métodos que no aparezcan en métodos de woocommerce. Es útil para los casos en los que un método de envío no aparezca en el listado.
                                    </br>
                                    Por ejemplo, en pedidos hechos manualmente desde el backoffice o por algunos plugins de tarifas.
                                    </br>
                                    Tambien tener en cuenta a la hora de introducir el nombre del método manual que es sensible a mayúsculas y minúsculas.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <h3 class="bannerOpciones">Configuración de los métodos de envío <i data-toggle="modal" data-target="#modalMetEnvio" class="fa-regular fa-circle-question colorMainNaranja"></i></h3>

                <table class="form-table" id="tableEnvios">
                    <tr>
                        <th></th>
                        <th>Servicio TIPSA</th>
                        <th>Métodos de Woocommerce</th>
                        <th>Métodos manuales</th>
                    </tr>
                    <?php echo $containerMetEnvios; ?>
                </table>

            </div>
            <?php submit_button(); ?>
        </form>
    </div>
</div>