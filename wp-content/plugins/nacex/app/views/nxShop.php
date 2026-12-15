<html>
<head>
    <meta http-equiv='content-type' content='text/html;charset=iso-8859-1'>
    <?php
    $host = $_GET ['host'];
    $cp = $_GET ['cp'];
    $agencias_clientes = $_GET ['clientes'];
    ?>
    <script type='text/javascript'>

        if (top.name != null && top.name !== '') {
            try {
                window.opener.seleccionadoNacexShop('E', top.name, 'L');
                top.name = '';
            } catch (e) {
                alert('Error' + e.message);
            }
            window.close();
        } else {
            //http://sv553.altadis.com:8082/selectorNacexShop.do
            top.name = document.location;

            document.location = 'http://<?php echo $host;?>/selectorNacexShop.do?codigo_postal=<?php echo $cp;?>&clientes=<?php echo $agencias_clientes;?>';

        }
    </script>
</head>
<body>
</body>
</html>