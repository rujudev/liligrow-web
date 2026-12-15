<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    $ncx_logo200url = plugins_url('/../../images/nacex_200.png', __FILE__);

    require_once(dirname(__FILE__) . '/../utils/Nacex_Shipping_Utilities.php');
    $nsu = new Nacex_Shipping_Utilities();

    require_once(dirname(__FILE__) . '/../models/nacex_feedback.php');
    $fb = new NacexFeedback();

    require_once(dirname(__FILE__) . '/../models/user_guide.php');
    $ug = new UserGuide();
    ?>

    <html>
    <head>
        <title><?php echo __('Customer support', 'nacex') ?></title>

        <!-- Validation scripts -->
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/jquery.validate.min.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/additional-methods.min.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/localization/messages_es.min.js', __FILE__); ?>"></script>

        <script>
            jQuery(document).ready(function () {
                jQuery('.accordion').click(function (el) {
                    var id = el['delegateTarget']['id'].substr(el['delegateTarget']['id'].length - 1);
                    jQuery('#tabContent' + id).slideToggle();
                    jQuery('#tabTitle' + id + ' span').toggleClass('dashicons-arrow-up-alt2');
                });
            });
        </script>
    </head>
    <body>
    <div class="ncx_feedback_container">
        <div class="ncx_feedback_logo" align="center">
            <a target="_blank" title="<?php echo __('Go to Nacex web', 'nacex') ?>" href="https://www.nacex.es">
                <img src="<?php echo $ncx_logo200url ?>" alt="<?php echo __('Nacex logo', 'nacex') ?>"/>
            </a>
        </div>
        <div id="ncx_feedback_table_container">
            <div id="accordion1">
                <h2 id="tabTitle1" class="accordion"><span
                            class="dashicons dashicons-arrow-down-alt2"></span><?php echo __('Can we solve any doubts?', 'nacex') ?>
                </h2>
                <div id="tabContent1" style="display: none;">
                    <!-- <a href="javascript:void(0)" -->
                    <a href="https://www.nacex.com/pages/img/ecommerce/woocommerce/Manual%20NXWoocommerce%202.4.0%20ES.pdf"
                       target="_blank"
                       id="download-ncx-user-guide"><?php echo __('Download user guide', 'nacex') ?></a>
                    <?php //echo $ug->getUserGuideURL();
                    ?>
                </div>
            </div>

            <?php if ($fb->filesExist()): ?>
                <div id="accordion2">
                    <h2 id="tabTitle2" class="accordion"><span
                                class="dashicons dashicons-arrow-down-alt2"></span><?php echo __('No sent emails', 'nacex') ?>
                    </h2>
                    <div id="tabContent2" style="display: none;">
                        <table class="admin__table-primary feedback">
                            <tbody class="log-body">
                            <?php foreach ($fb->filesExist() as $row): ?>
                                <tr>
                                    <?php $filename = substr(strrchr($row, DIRECTORY_SEPARATOR), 1); ?>
                                    <td>
                                        <span><a href="mailto:<?php echo $fb->getInfoFile($row); ?>"><?php echo $filename; ?></a></span>
                                    </td>
                                    <td><span class="action-children"><a
                                                    href="<?php echo $fb->getFileUrl() . $filename; ?>"
                                                    title="<?php echo __('Download file', 'nacex'); ?>"
                                                    class="dashicons dashicons-download"></a></span></td>
                                    <td>
                                            <span class="action-children">
                                                <a href="javascript:;" id="<?php echo $filename; ?>"
                                                   title="<?php echo __('Delete file', 'nacex'); ?>"
                                                   class="dashicons dashicons-trash"></a>
                                                <img src='<?php echo plugins_url('nacex/images/loading.gif') ?>'
                                                     id='ac-loader-<?php echo $filename; ?>'
                                                     style='display: none;width: 16px;'/>
                                            </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <h2><?php echo __('Tell us what can we do for you', 'nacex') ?></h2>

            <form action="<?php echo admin_url('admin-ajax.php') ?>" method="post" class="form atencion-cliente">

                <label for="tipo"><?php echo __('Choose your consultation type', 'nacex') ?></label>
                <select id="tipo" name="tipo">
                    <?php foreach ($nsu->dropDownFormOptions() as $id => $name) : ?>
                        <option id="<?php echo $id; ?>"><?php echo $name; ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" id="tipoId" name="tipoId" value=""/>

                <fieldset>
                    <legend><?php echo __('Fill in the following fields', 'nacex') ?></legend>
                    <input id="nombre" name="nombre" type="text" placeholder="*<?php echo __('Full name', 'nacex') ?>"
                           required/>
                    <input id="company" name="company" type="text" placeholder="*<?php echo __('Company', 'nacex') ?>"
                           required/>
                    <input id="email" name="email" type="email" placeholder="*<?php echo __('Email', 'nacex') ?>"
                           required/>
                    <input id="telf" name="telf" type="tel" placeholder="<?php echo __('Phone', 'nacex') ?>"/>
                    <label for="consulta"><?php echo __('Message', 'nacex') ?>:</label>
                    <textarea id="consulta" name="consulta" cols="75" rows="8"></textarea>
                </fieldset>
                <div class="copia">
                    <input type="checkbox" name="copia"
                           id="chk-copia"/><strong><?php echo __('I want to receive a copy in my e-mail', 'nacex') ?></strong>
                    <span class="mini"><?php echo __('It is possible that the e-mail has some additional personal data of you in order to ease a more detailed and individualized consultation.', 'nacex') ?></span>
                </div>
                <div class="copia">
                    <input type="checkbox" name="privacidad" id="privacidad" required/>
                    <label for="privacidad" class="label-noerror">
                        <?php echo __('I agree with <a href="https://www.nacex.es/irPolitica.do" target="_blank">privacy policy</a>', 'nacex') ?>
                    </label>
                </div>
                <input type="hidden" name="action" value="enviar_mail_feedback">
                <input type="submit" class="ac-submit" value="<?php echo __('Send message', 'nacex') ?>"/>
                <div id='ac-loader' style='display: none;'>
                    <img src='<?php echo plugins_url('nacex/images/loading.gif') ?>'>
                </div>
            </form>
            <div class='notice notice-success' id='nacex-ac-success' style='display: none;'>
                <p><?php echo __('Message sent successfully', 'nacex') ?></p>
            </div>

            <script>
                jQuery(document).ready(function () {
                    jQuery('#tipo').on('change', function () {
                        jQuery("#tipoId").val(jQuery('option:selected', this).attr('id'));
                    });

                    // Enviamos el formulario con AJAX
                    jQuery('.atencion-cliente').on('submit', function (e) {
                        e.preventDefault();

                        var form = jQuery(this);

                        jQuery.ajaxSetup({
                            beforeSend: function () {
                                // Show image container
                                jQuery('.ac-submit').css('float', 'left');
                                jQuery('#ac-loader').show();
                            },
                            complete: function (data) {
                                // Hide image container
                                jQuery('.ac-submit').css('float', 'none');
                                jQuery('#ac-loader').hide();
                            }
                        });

                        jQuery.post(form.attr('action'), form.serialize(), function (data) {
                            if (data.success) {
                                jQuery('#nacex-ac-success').show().delay(2500).fadeOut();
                            } else {
                                //Muestra mensaje de error
                                jQuery('#nacex-ac-success p').text('Couldn\'t sent message. Please, see Not sent email in this same page');
                                jQuery('#nacex-ac-success').removeClass('nacex-success');
                                jQuery('#nacex-ac-success').addClass('notice-error');
                                jQuery('#nacex-ac-success').show().delay(2500).fadeOut();
                            }
                        }, 'json');
                    });

                    jQuery('.log-body .dashicons-trash').on('click', function () {
                        if (confirm('Are you sure you want to delete this file?')) {
                            var filename = jQuery(this).attr('id');
                            var customurl = "<?php echo admin_url('admin-ajax.php'); ?>";

                            jQuery.ajax({
                                url: customurl,
                                type: 'post',
                                data: {action: 'enviar_mail_feedback', filename: filename},
                                beforeSend: function () {
                                    // Show image container
                                    jQuery('[id="ac-loader-' + filename + '"]').show();
                                    jQuery('[id="' + filename + '"]').hide();
                                },
                                success: function (response) {
                                    alert('File removed!');
                                    location.reload();
                                },
                                complete: function (data) {
                                    // Hide image container
                                    jQuery('[id="ac-loader-' + filename + '"]').hide();
                                    jQuery('[id="' + filename + '"]').show();
                                }
                            });
                        } else
                            return false;
                    });
                });
            </script>

        </div>
    </div>

    </body>
    </html>

<?php endif; ?>