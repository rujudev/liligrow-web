<?php

class newServices
{
    public function __construct()
    {
        require_once(dirname(__FILE__) . '/../utils/constants_holder.php');
    }

    public function printNewServiceButtons($tipo)
    {
        echo '
        <div class="actionsNewServiceNacex">
            <div id="newservice" title="Añadir servicio" class="addNewServiceNacex' . $tipo . '" onclick="jQuery(\'#add' . $tipo . 'Service\').show();">
				<p class="ncx_button add-newservice"><i class="dashicons dashicons-plus"></i><span> Añadir servicio</span></p>
			</div>
			<div id="newservice" title="Eliminar servicio" class="removeNewServiceNacex' . $tipo . '" onclick="jQuery(\'#remove' . $tipo . 'Service\').show();">
				<p class="ncx_button remove-newservice"><i class="dashicons dashicons-trash"></i><span> Eliminar servicio</span></p>
			</div>
			<div id="newservice" title="Editar servicio" class="editNewServiceNacex' . $tipo . '" onclick="jQuery(\'#edit' . $tipo . 'Service\').show();">
				<p class="ncx_button edit-newservice"><i class="dashicons dashicons-edit"></i><span> Editar servicio</span></p>
			</div>
        </div>
			';
    }

    public function printAddNewService($tipo)
    {
        echo '
			<div id="add' . $tipo . 'Service" style="display:none;">
			    <fieldset>
                    <legend>Añadir servicio</legend>
                    <div id="codigo-group' . $tipo . '" class="form-group">
                        <label for="newCodigo' . $tipo . '">Código*: </label>
                        <input id="newCodigo' . $tipo . '" type="text" maxlength="2" size="2"/>
                    </div>
                    <div id="name-group' . $tipo . '" class="form-group">
                        <label for="newName' . $tipo . '">Nombre*: </label>
                        <input id="newName' . $tipo . '" type="text" maxlength="50" placeholder="Nombre del servicio"/>
                    </div>
                    
                    <input id="saveNewService" class="ncx_button_small" type="button" title="Guardar" value="Guardar" onclick="saveNewNacexService(\'' . admin_url('admin-ajax.php') . '\',\'' . $tipo . '\')" />
                    <input id="closeNewService" class="ncx_button_cancel" type="button" title="Cancelar" value="Cancelar" onclick="jQuery(\'#add' . $tipo . 'Service\').hide();jQuery(\'.addNewServiceNacex' . $tipo . '\').show();"/>
                </fieldset>
			</div>';
    }

    public function printRemoveNewService($tipo)
    {
        echo '
			<div id="remove' . $tipo . 'Service" style="display:none;">
			    <fieldset>
                    <legend>Eliminar servicio</legend>
                    <div id="multiselect-group' . $tipo . '" class="form-group">
                        <select multiple="multiple" id="remove' . $tipo . 'ServiceSelect">';
        if (ConstantsHolder::getNewServices($tipo) !== false) {
            foreach (ConstantsHolder::getNewServices($tipo) as $serv => $value) {
                echo '<option value="' . $serv . '">' . $serv . ' - ' . utf8_encode($value) . '</option>';
            }
        }
        echo '</select>
                    </div>
                                                                        
                    <input id="saveNewService" class="ncx_button_small" type="button" title="Eliminar" value="Eliminar" onclick="removeNewNacexService(\'' . admin_url('admin-ajax.php') . '\',\'' . $tipo . '\')" />
                    <input id="closeNewService" class="ncx_button_cancel" type="button" title="Cancelar" value="Cancelar" onclick="jQuery(\'#remove' . $tipo . 'Service\').hide();jQuery(\'.removeNewServiceNacex' . $tipo . '\').show();"/>
                </fieldset>
			</div>';
    }

    public function printEditNewService($tipo)
    {
        echo '
			<div id="edit' . $tipo . 'Service" style="display:none;">
			    <fieldset>
			        <legend>Editar servicio</legend>
                    <div id="select-group' . $tipo . '" class="form-group">
                        <select id="edit' . $tipo . 'ServiceSelect">
                            <option value="">Selecciona un servicio</option>';
        if (ConstantsHolder::getNewServices($tipo) !== false) {
            foreach (ConstantsHolder::getNewServices($tipo) as $serv => $value) {
                echo '<option value="' . $serv . '" onclick="toEditData(\'' . $serv . ';' . $value . ';' . $tipo . '\');jQuery(\'#editForm' . $tipo . 'Service\').show();">' . $serv . ' - ' . utf8_encode($value) . '</option>';
            }
        }
        echo '</select>
                    </div>
                
                    <div id="editForm' . $tipo . 'Service" style="display:none;">
                        <div id="codigo-group' . $tipo . '" class="form-group">
                            <label for="editCodigo' . $tipo . '">Código*: <span id="editedCode"></span></label>
                        </div>
                        <div id="name-group' . $tipo . '" class="form-group">
                            <label for="editName' . $tipo . '">Nombre*: </label>
                            <input id="editName' . $tipo . '" type="text" maxlength="50" value=""/>
                        </div>
                    </div>
                    
                    <input id="saveNewService" class="ncx_button_small" type="button" title="Guardar" value="Guardar" onclick="editNewNacexService(\'' . admin_url('admin-ajax.php') . '\',\'' . $tipo . '\')" />
                    <input id="closeNewService" class="ncx_button_cancel" type="button" title="Cancelar" value="Cancelar" onclick="jQuery(\'#edit' . $tipo . 'Service\').hide();jQuery(\'.editNewServiceNacex' . $tipo . '\').show();"/>
				</fieldset>
			</div>';
    }
}