<?php
require_once(dirname(__FILE__) . '/../models/newService.php');

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class newServicesController
{
    protected $errors = [];
    protected $data = [];
    protected $newService;

    public function __construct()
    {
        $this->newService = new newService();
        $this->init_hooks();
    }

    private function init_hooks()
    {
        add_action('wp_ajax_add_newService', array($this, 'addNewService'));
        add_action('wp_ajax_remove_newService', array($this, 'removeNewService'));
        add_action('wp_ajax_edit_newService', array($this, 'editNewService'));
    }

    public function addNewService()
    {
        if (empty($_POST['newCodigo'])) {
            $this->errors['newCodigo'] = 'El código es obligatorio';
        } else {
            $codes = $this->newService->getAllServices();
            if (array_key_exists($_POST['newCodigo'], $codes)) {
                $this->errors['newCodigo'] = 'Ese código ya se está usando';
            }
        }

        if (empty($_POST['newName'])) {
            $this->errors['newName'] = 'Hay que asignar un nombre';
        }

        if (!empty($this->errors)) {
            $this->data['success'] = false;
            $this->data['errors'] = $this->errors;
        } else {
            $this->data['success'] = true;
            $this->data['message'] = 'Se ha añadido el nuevo servicio';

            // Como no hay errores, creamos/modificamos el CSV con el método creado y lo añadimos
            $this->newService->manageCSV();
        }
        echo json_encode($this->data);
        die();
    }

    public function removeNewService()
    {
        if (empty($_POST['selectedOptions'])) {
            $this->errors['selectedOptions'] = 'No hay ningún servicio seleccionado';
        }

        if (!empty($this->errors)) {
            $this->data['success'] = false;
            $this->data['errors'] = $this->errors;
        } else {
            $this->data['success'] = true;
            $this->data['message'] = 'Se han eliminado los servicios seleccionados';

            $this->newService->removeServicesCSV($_POST['selectedOptions']);
        }

        echo json_encode($this->data);
        die();
    }

    public function editNewService()
    {
        if (empty($_POST['code'])) {
            $this->errors['code'] = 'No hay ningún servicio seleccionado';
        }

        if (empty($_POST['editName'])) {
            $this->errors['editName'] = 'Hay que asignar un nombre';
        }

        if (!empty($this->errors)) {
            $this->data['success'] = false;
            $this->data['errors'] = $this->errors;
        } else {
            $this->data['success'] = true;
            $this->data['message'] = 'Se ha modificado el servicio';

            // Como no hay errores, creamos/modificamos el CSV con el método creado y lo añadimos
            $this->newService->editServiceCSV();
        }

        echo json_encode($this->data);
        die();
    }
}