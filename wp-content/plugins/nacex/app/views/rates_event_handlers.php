<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    require_once(dirname(__FILE__) . '/../utils/service_factory.php');
    require_once(dirname(__FILE__) . '/../controllers/rates_controller.php');

    $nacex_rates_controller = &ServiceFactory::get_instance()->get(RatesController::class);
    $nacex_zones = $nacex_rates_controller->get_shipping_zones_as_html_options();
    /** INFO: ANTONIO FERNANDEZ - 06/09/2019: Añade los valores de selección de metodo*/
    $methods = $nacex_rates_controller->get_shipping_methods_as_html_options();
    ?>

    <script type="text/javascript">
        function showNoticeRate(msg, type, line = null) {
            var c = '';
            switch (type) {
                case 'SUCCESS':
                    c += 'notice-success';
                    break;
                case 'ERROR':
                    c += 'notice-error';
                    break;
                default:
                    c += 'notice-warning';
                    break;
            }

            var container = document.getElementById('notice_container');
            var html = '<div id="' + line + '" class="notice ' + c + ' is-dismissible" style="margin-left: 0px"><p>' + msg + '</p></div>';
            container.innerHTML = html;
            jQuery.LoadingOverlay("hide");
        }

        /*function showNoticeInvalidItems(show = true) {
            var container = document.getElementById('invalid_items_notice_container');
            var html = '';
            if (show) {
                html = '<div class="notice notice-warning" style="margin-left: 0px"><p>Falta alguna tarifa base. Revise que cada zona con tarifas tiene alguna con peso cero.</p></div>';
            }
            container.innerHTML = html;
        }*/

        function updateRate(row) {
            jQuery.LoadingOverlay("show");
            var rate = jQuery('#nacex_zona_rate_db_' + row).val();

            var zona_sel = jQuery('#nacex_zona_rate_' + row + ' option:selected');
            /**INFO: ANTONIO FERNANDEZ - 09/09/2019: Añadimos metodo para que lo tenga en cuenta el metodo a la hora de actualizarlo*/
            var metodo_sel = jQuery('#nacex_metodo_rate_' + row + ' option:selected');
            var peso = jQuery('#nacex_peso_rate_' + row);
            var importe = jQuery('#nacex_importe_rate_' + row);

            var url = '<?php echo esc_url(admin_url('admin-ajax.php')) ?>';

            if (peso.val() != 0) {
                jQuery.ajax({
                    type: "POST",
                    url: url,
                    data: {
                        action: 'nacex_update_rate',
                        rate: rate,
                        zona: zona_sel.val(),
                        /**INFO: ANTONIO FERNANDEZ - 09/09/2019: Añadimos metodo para que lo tenga en cuenta el metodo a la hora de actualizarlo*/
                        metodo: metodo_sel.val(),
                        peso: peso.val(),
                        importe: importe.val()
                    },
                    beforeSend: function () {
                        console.log('Sending UpdateRate');
                    },
                    success: function (data) {
                        if (data.status === 'success') {
                            refreshTable('<?php echo __('Rate updated successfully!', 'nacex') ?>', 'SUCCESS');
                        } else if (data.status === 'warning') {
                            showNoticeRate('<?php echo __('No field modified', 'nacex') ?>', 'WARNING');
                            jQuery.LoadingOverlay("hide");
                        } else if (data.status === 'error') {
                            showNoticeRate('<?php echo __('Error creating rate: already exists a rate with same zone and weight', 'nacex') ?>', 'ERROR');
                            jQuery.LoadingOverlay("hide");
                        }
                    }
                });
            } else {
                showNoticeRate('<?php echo __('Error creating rate: weight cannot be equal 0', 'nacex') ?>', 'ERROR');
            }
        }

        function deleteRate(row, refresh = true) {
            jQuery.LoadingOverlay("show");
            var rate = jQuery('#nacex_zona_rate_db_' + row).val();
            var url = '<?php echo esc_url(admin_url('admin-ajax.php')) ?>';

            jQuery.ajax({
                type: "POST",
                url: url,
                data: {
                    action: 'nacex_delete_rate',
                    rate: rate
                },
                beforeSend: function () {
                    console.log('Sending DeleteRate');
                },
                success: function (data) {
                    if (data.status === 'success' && refresh) {
                        refreshTable('<?php echo __('Rate removed successfully', 'nacex') ?>', 'SUCCESS');
                    } else if (data.status === 'error') {
                        showNoticeRate('<?php echo __('Error deleting rate', 'nacex') ?>', 'ERROR');
                        jQuery.LoadingOverlay("hide");
                    }
                }
            });
        }

        function cancelEditRate(row) {
            refreshTable();
            /*
            var zona_sel = jQuery('#nacex_zona_rate_' + row + ' option:selected').text();
            var zona = jQuery('#nacex_zona_rate_' + row);
            zona.replaceWith("<span id='nacex_zona_text_rate_" + row + "'>" + zona_sel + "</span>");

            var peso = jQuery('#nacex_peso_rate_' + row);
            peso.replaceWith("<span id='nacex_peso_text_rate_" + row + "'>" + peso.val() + "</span>");

            var importe = jQuery('#nacex_importe_rate_' + row);
            importe.replaceWith("<span id='nacex_importe_text_rate_" + row + "'>" + importe.val() + "</span>");

            var edit = jQuery('#nacex_save_rate_' + row);
            edit.replaceWith("<a id='nacex_edit_rate_" + row + "' href='javascript:editRateRow(" + row + ")'>Editar</a>");

            var del = jQuery('#nacex_cancel_rate_' + row);
            del.replaceWith("<a id='nacex_delete_rate_" + row + "' href='javascript:deleteRate(" + row + ")'>Eliminar</a>");
            */
        }

        function editRate(row, zone_id, metodo) {
            var url = '<?php echo esc_url(admin_url('admin-ajax.php')) ?>';

            jQuery.ajax({
                type: "GET",
                url: url,
                data: {
                    /** INFO: ANTONIO FERNANDEZ - 07/09/2019: Llamamos a una nueva función para que nos devuelva
                     el array con la zona y el metodo */
                    action: 'nacex_get_shipping_zones_methods',
                    zone_selected: zone_id,
                    /** INFO: ANTONIO FERNANDEZ - 07/09/2019: añadimos el metodo para enviarlo a la funcion*/
                    method_selected: metodo
                },
                success: function (data) {
                    editRateRow(row, data);
                }
            });
        }

        function editRateRow(row, zones) {
            var zona = jQuery('#nacex_zona_text_rate_' + row);
            zona.replaceWith("<select id='nacex_zona_rate_" + row + "' name='nacex_zona_rate_" + row + "' style='min-width: 120px' >" + zones["data"]["zonas"] + "</select>");

            /** INFO: ANTONIO FERNANDEZ - 07/09/2019: Añadimos la edición de la casilla metodo*/

            var metodo = jQuery('#nacex_metodo_text_rate_' + row);
            metodo.replaceWith("<select id='nacex_metodo_rate_" + row + "' name='nacex_metodo_rate_" + row + "' style='min-width: 120px' >" + zones["data"]["metodos"] + "</select>");

            var peso = jQuery('#nacex_peso_text_rate_' + row);
            peso.replaceWith("<input id='nacex_peso_rate_" + row + "' name='nacex_peso_rate_" + row + "' type='number' step='1' min='0' value='" + peso.text() + "' style='width: 75px' />");

            var importe = jQuery('#nacex_importe_text_rate_' + row);
            importe.replaceWith("<input id='nacex_importe_rate_" + row + "' name='nacex_importe_rate_" + row + "' type='number' step='0.01' min='0' value='" + importe.text() + "' style='width: 75px' />");

            var edit = jQuery('#nacex_edit_rate_' + row);
            edit.replaceWith("<a id='nacex_save_rate_" + row + "' href='javascript:updateRate(" + row + ")'><?php echo __('Update', 'nacex') ?></a>");

            var del = jQuery('#nacex_delete_rate_' + row);
            del.replaceWith("<a id='nacex_cancel_rate_" + row + "' href='javascript:cancelEditRate(" + row + ")'><?php echo __('Cancel', 'nacex') ?></a>");
        }

        function showNewRate() {
            var body = document.getElementById('the-list');
            var rows = body.getElementsByTagName('tr');
            var next_row_id = rows.length + 1;

            var zones_html = "<?php echo $nacex_zones ?>";
            /** INFO: ANTONIO FERNANDEZ - 06/09/2019: Añade los valores de selección de metodo*/
            var methods_html = "<?php echo $methods ?>";
            var zona = "<?php echo __('Zone', 'nacex') ?>";
            var add = "<?php echo __('Add', 'nacex') ?>";
            var cancel = "<?php echo __('Cancel', 'nacex') ?>";
            var more = "<?php echo __('Show more details', 'nacex') ?>";
            var method = "<?php echo __('Method', 'nacex') ?>";
            var weight = "<?php echo __('Weight (kg) - To') ?>";
            var cost = "<?php echo __('Cost', 'nacex') ?>";

            /** INFO: ANTONIO FERNANDEZ - 06/09/2019: Modificamos la siguiente linea para añadir el campo metodo a la hora de añadir una nueva fila */
            var html = '<th scope="row" class="check-column"><input type="checkbox" name="rate[]" value="' + next_row_id + '"></th><td class="zona column-zona has-row-actions column-primary" data-colname="' + zona + '"><input id="nacex_zona_rate_db_' + next_row_id + '" name="nacex_zona_rate_db_' + next_row_id + '" type="hidden" value=""><select id="nacex_zona_rate_' + next_row_id + '" name="nacex_zona_rate_' + next_row_id + '" style="min-width: 120px;" onchange=onchangezone(' + next_row_id + ');>' + zones_html + '</select><div class="row-actions"><span class="save"><a href="javascript:saveRate(' + next_row_id + ')">' + add + '</a> | </span><span class="delete"><a href="javascript:removeNewRate(' + next_row_id + ')">' + cancel + '</a></span></div><button type="button" class="toggle-row"><span class="screen-reader-text">' + more + '</span></button><button type="button" class="toggle-row"><span class="screen-reader-text">' + more + '</span></button></td><td class="importe column-importe" data-colname="' + method + '"><select id="nacex_metodo_rate_' + next_row_id + '" name="nacex_metodo_rate_' + next_row_id + '" style="min-width: 120px">' + methods_html + '</select></td><td class="peso column-peso" data-colname="' + weight + '"><input id="nacex_peso_rate_' + next_row_id + '" name="nacex_peso_rate_' + next_row_id + '" type="number" step="1" min="1" value="0" style="width: 75px"></td><td class="importe column-importe" data-colname="' + cost + ' (€)"><input id="nacex_importe_rate_' + next_row_id + '" name="nacex_importe_rate_' + next_row_id + '" type="number" step="0.01" min="0" value="0" style="width: 75px"></td>';

            var tr = document.createElement('tr');
            tr.id = 'nacex_new_rate_' + next_row_id;
            tr.innerHTML = html;

            if (rows.length < 1) {
                body.appendChild(tr);
            } else {
                body.insertBefore(tr, rows.item(0));
            }
            onchangezone(next_row_id);
        }

        /** INFO: ANTONIO FERNANDEZ - 28/11/2019: Solo muestra servicios segun zona seleccionada */
        function onchangezone(row) {
            document.getElementById('nacex_metodo_rate_' + row).value = "";
            <?php $serint = array();
            $serint = get_option('nacex_available_tip_ser_int');
            unset ($serint[0]);
            ?>
            var serint = <?php echo json_encode($serint)?>;
            if (document.getElementById("nacex_zona_rate_" + row).value == 'NCX - Internacional Zona 1 - 2' || document.getElementById("nacex_zona_rate_" + row).value == 'NCX - Internacional Zona 3 - 5') {
                for (var i = 1; i < document.getElementById('nacex_metodo_rate_' + row).length; i++) {
                    for (var x = 1; x <= Object.keys(serint).length; x++) {
                        if (document.getElementById('nacex_metodo_rate_' + row).options[i].value == serint[x]) {
                            document.getElementById('nacex_metodo_rate_' + row).options[i].style.display = "block";
                            break;
                        } else {
                            document.getElementById('nacex_metodo_rate_' + row).options[i].style.display = "none";
                        }
                    }
                }
            } else if (document.getElementById("nacex_zona_rate_" + row).value.indexOf("NCX") === -1) {
                // Si la zona no es de Nacex (no contiene NCX) -> Mostramos todos los servicios NACEX habilitados disponibles
                for (let j = 1; j < document.getElementById('nacex_metodo_rate_' + row).length; j++) {
                    document.getElementById('nacex_metodo_rate_' + row).options[j].style.display = "block";
                }
            } else {
                for (var i = 1; i < document.getElementById('nacex_metodo_rate_' + row).options.length; i++) {
                    for (var x = 1; x <= Object.keys(serint).length; x++) {
                        if (document.getElementById('nacex_metodo_rate_' + row).options[i].value == serint[x]) {
                            document.getElementById('nacex_metodo_rate_' + row).options[i].style.display = "none";
                            break;
                        } else {
                            document.getElementById('nacex_metodo_rate_' + row).options[i].style.display = "block";
                        }
                    }
                }
            }
        }

        function getRateElement(id) {
            var row = document.getElementById('nacex_new_rate_' + id);
            return row;
        }

        function removeNewRate(id) {
            var elem = getRateElement(id);
            if (elem) {
                elem.parentNode.removeChild(elem);
            }
        }

        /** INFO: ANTONIO FERNANDEZ - 09/09/2019: Creamos la funcion para que realice la acción en cascada de eliminar*/
        function bulkcheck(id) {
            //jQuery.LoadingOverlay("show");
            if ((id == 'doaction' && jQuery('#bulk-action-selector-top option:selected').val() == 'delete')
                ||
                (id == 'doaction2' && jQuery('#bulk-action-selector-bottom option:selected').val() == 'delete')
            ) {
                bulkDelete();

            }
        }

        function bulkDelete() {
            var checked = jQuery("input:checkbox[name='rate[]']:checked");
            var len = checked.length;
            console.log("LEN: " + len);
            checked.each(function (index) {
                console.log(index);
                deleteRate(jQuery(this).val(), index === len - 1);
            });
        }

        function setBulkActionButton() {
            var action1 = jQuery('#doaction');
            var action2 = jQuery('#doaction2');

            if (action1) {
                action1.click(function () {
                    var selector = jQuery('#bulk-action-selector-top option:selected');
                    if ('delete' === selector.val()) {
                        bulkDelete();
                    }
                });
            }
            if (action2) {
                action2.click(function () {
                    var selector = jQuery('#bulk-action-selector-top option:selected');
                    if ('delete' === selector.val()) {
                        bulkDelete();
                    }
                });
            }
        }

        jQuery(document).ready(function () {
            //setBulkActionButton();
        });
    </script>

<?php endif; ?>