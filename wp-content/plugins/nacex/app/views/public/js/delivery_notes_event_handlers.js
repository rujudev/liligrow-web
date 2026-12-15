function setDateRange(ini, end) {
    jQuery('#ncx_date_from').val(ini);
    jQuery('#ncx_date_to').val(end);
}

function printDeliveryNotesTable() {
    jQuery('#ncx_delivery_notes_table_container').printElement({
        pageTitle: '[WordPress - WooCommerce] ' + dneh.text1,
        leaveOpen: false,
        printMode: 'popup'
    });
}

function compfec() {

    if (document.getElementById("ncx_date_from").value == '' || document.getElementById("ncx_date_to").value == '') {
        alert(dneh.text2);
        return;
    }

    if (document.getElementById("ncx_date_from").value.indexOf('T') != -1) {
        if (document.getElementById("ncx_date_from").value.length != 19) {
            document.getElementById("ncx_date_from").value = document.getElementById("ncx_date_from").value + ':00';
        }
    }
    if (document.getElementById("ncx_date_to").value.indexOf('T') != -1) {
        if (document.getElementById("ncx_date_to").value.length != 19) {
            document.getElementById("ncx_date_to").value = document.getElementById("ncx_date_to").value + ':00';
        }
    }
    document.getElementById("fechalist").submit();
}
