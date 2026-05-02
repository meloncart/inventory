<?php namespace Meloncart\Inventory\Controllers;

use BackendMenu;
use Backend\Classes\Controller;

/**
 * Warehouses Backend Controller
 */
class Warehouses extends Controller
{
    /**
     * @var array implement behaviors
     */
    public $implement = [
        \Backend\Behaviors\FormController::class,
        \Backend\Behaviors\ListController::class,
    ];

    /**
     * @var string formConfig file
     */
    public $formConfig = 'config_form.yaml';

    /**
     * @var string listConfig file
     */
    public $listConfig = 'config_list.yaml';

    /**
     * __construct
     */
    public function __construct()
    {
        parent::__construct();

        BackendMenu::setContext('Meloncart.Shop', 'shop', 'warehouses');
    }
}
