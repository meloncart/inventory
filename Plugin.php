<?php namespace Meloncart\Inventory;

use Event;
use Backend;
use System\Classes\PluginBase;

/**
 * Plugin Information File
 */
class Plugin extends PluginBase
{
    /**
     * @var array require plugins
     */
    public $require = ['Meloncart.Shop'];

    /**
     * pluginDetails
     */
    public function pluginDetails()
    {
        return [
            'name' => 'Inventory',
            'description' => 'Multi-warehouse inventory management for Shop',
            'author' => 'Meloncart',
            'icon' => 'icon-building',
        ];
    }

    /**
     * boot
     */
    public function boot()
    {
        return;
        Event::subscribe(\Meloncart\Inventory\Classes\ExtendShopPlugin::class);
    }

    /**
     * registerNavigation
     */
    public function registerNavigation()
    {
        return;
        return [
            'shop' => [
                'sideMenu' => [
                    'warehouses' => [
                        'label' => "Warehouses",
                        'icon' => 'icon-building',
                        'url' => Backend::url('meloncart/inventory/warehouses'),
                        'permissions' => []
                    ],
                ]
            ]
        ];
    }
}
