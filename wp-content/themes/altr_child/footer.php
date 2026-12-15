</div><!-- end main-container -->
</div><!-- end page-area -->

<footer id="colophon" class="footer-credits container-fluid">
    <div class="container grid py-4">

        <div class="info">

            <div class="social c-flex">

                <figure class="logo">
                    <picture>
                        <img src="https://www.liligrow.es/wp-content/uploads/2025/02/Diseno_sin_titulo_51_-removebg-preview.png"
                             alt="Logo LiliGrow"
                             class="custom-logo"
                             loading="lazy" />
                    </picture>
                </figure>

                <div class="networks r-flex gap-16">

                    <a href="https://www.facebook.com/profile.php?id=61553575602875"
                       class="facebook"
                       target="_blank"
                       rel="noopener"
                       aria-label="Facebook">

                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 512">
                            <path fill="white" d="M279.14 288l14.22-92.66h-88.91v-60.13c0-25.35 
                            12.42-50.06 52.24-50.06H297V6.26S260.43 0 
                            225.36 0c-73.22 0-121.08 44.38-121.08 
                            124.72v70.62H22.89V288h81.39v224h100.17V288z"/>
                        </svg>

                    </a>

                    <a href="https://wa.me/34603014125"
                       class="whatsapp"
                       target="_blank"
                       rel="noopener"
                       aria-label="WhatsApp">

                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
                            <path fill="white" d="M380.9 97.1C339-6.1 216.8-31 
                            126.8 24.5 36.9 80-7.1 188.2 16.4 
                            289.6L0 512l227.4-59.7c96.5 26.3 
                            198.2-18.5 224.7-115 26.5-96.5-18.3-198.2-70.2-240.2z"/>
                        </svg>

                    </a>

                    <a href="https://www.instagram.com/liligrow_es/"
                       class="instagram"
                       target="_blank"
                       rel="noopener"
                       aria-label="Instagram">

                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
                            <path fill="white" d="M224.1 141c-63.6 0-114.9 
                            51.3-114.9 114.9S160.5 370.8 
                            224.1 370.8 339 319.5 339 
                            255.9 287.7 141 224.1 141zm146.4-27.2c0 
                            14.9-12 26.9-26.9 26.9-14.9 
                            0-26.9-12-26.9-26.9 0-14.9 
                            12-26.9 26.9-26.9 14.9 0 26.9 
                            12 26.9 26.9z"/>
                        </svg>

                    </a>

                    <a href="https://www.tiktok.com/@liligrow"
                       class="tiktok"
                       target="_blank"
                       rel="noopener"
                       aria-label="TikTok">

                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
                            <path fill="white" d="M448,209.9a210.1,210.1,0,0,1-122.8-39.3v178.7A133.4,
                            133.4,0,1,1,209.8,215.3v72.8a61.2,61.2,0,1,0,43.4,
                            58.7V0h72.1a99.5,99.5,0,0,0,.8,12.8A122.2,
                            122.2,0,0,0,448,134.2Z"/>
                        </svg>

                    </a>

                </div>

            </div>

            <div class="categories c-flex">

                <h3 class="mb-1">Categorías de productos</h3>

                <?php
                if ( function_exists( 'get_product_categories_list' ) ) {

                    get_product_categories_list();

                } else {

                    $categories = get_terms(array(
                        'taxonomy'   => 'product_cat',
                        'hide_empty' => true,
                        'parent'     => 0,
                    ));

                    if ( ! empty($categories) && ! is_wp_error($categories) ) {

                        echo '<ul class="c-flex m-0 gap-16">';

                        foreach ($categories as $category) {

                            echo '<li>
                                    <a href="' . esc_url(get_term_link($category)) . '">
                                        <span>' . esc_html($category->name) . '</span>
                                    </a>
                                  </li>';
                        }

                        echo '</ul>';
                    }
                }
                ?>

            </div>

            <div class="account c-flex">

                <h3 class="mb-1">Info</h3>

                <ul class="c-flex m-0 gap-16">

                    <?php if ( is_user_logged_in() ) : ?>

                        <li>
                            <a href="<?php echo esc_url(home_url('/mi-perfil')); ?>">
                                <span>Mi Perfil</span>
                            </a>
                        </li>

                        <li>
                            <a href="<?php echo esc_url(wc_get_cart_url()); ?>">
                                <span>Mi Carrito</span>
                            </a>
                        </li>

                    <?php else : ?>

                        <li>
                            <a href="<?php echo esc_url(home_url('/mi-perfil')); ?>">
                                <span>Iniciar sesión</span>
                            </a>
                        </li>

                    <?php endif; ?>

                    <li>
                        <a href="<?php echo esc_url(home_url('/quienes-somos')); ?>">
                            <span>Quienes somos</span>
                        </a>
                    </li>

                    <li>
                        <a href="<?php echo esc_url(home_url('/preguntas-frecuentes')); ?>">
                            <span>FAQ's</span>
                        </a>
                    </li>

                </ul>

            </div>

            <div class="contact c-flex gap-16">

                <h3 class="mb-1">Información de contacto</h3>

                <div class="info r-flex gap-16">

                    <div class="phone-container r-flex gap-8">
                        <strong>Teléfono:</strong>
                        <a href="tel:+34603014125">603014125</a>
                    </div>

                    <div class="address-container r-flex gap-8">
                        <strong>Dirección:</strong>
                        <a href="https://maps.app.goo.gl/5XwDG1SgQ1oskGbM6"
                           target="_blank"
                           rel="noopener">
                            C/ Maestro Serrano 3, local 2
                        </a>
                    </div>

                    <div class="mail-container r-flex gap-8">
                        <strong>Email:</strong>
                        <a href="mailto:info@liligrow.es">
                            info@liligrow.es
                        </a>
                    </div>

                </div>

            </div>

        </div>

        <hr class="divider">

        <div class="copyright">

            <span>
                Copyright &copy; <?php echo esc_html(date('Y')); ?> - LiliGrow.
                Todos los derechos reservados.
            </span>

            <span>
                Las semillas de marihuana se venden con fines decorativos y de coleccionismo.
                LiliGrow no se hace responsable de su uso indebido.
            </span>

        </div>

        <div class="legal">

            <a href="<?php echo esc_url(home_url('/aviso-legal')); ?>">
                Aviso legal
            </a>

            <a href="<?php echo esc_url(home_url('/politicas-de-privacidad')); ?>">
                Política de privacidad
            </a>

            <a href="<?php echo esc_url(home_url('/politicas-de-devolucion')); ?>">
                Política de devolución
            </a>

            <a href="<?php echo esc_url(home_url('/politica-de-cookies')); ?>">
                Política de cookies
            </a>

        </div>

    </div>

</footer>

</div><!-- end page-wrap -->

<?php wp_footer(); ?>

<script type="text/javascript" src="<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/js/custom-add-to-cart.js'); ?>"></script>

<script type="text/javascript" src="<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/js/custom-site-menu.min.js'); ?>"></script>

<?php if ( is_front_page() || is_page('inicio') ) : ?>

<script type="text/javascript" src="<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/js/custom-home-top-slider.js'); ?>"></script>

<?php endif; ?>

</body>
</html>