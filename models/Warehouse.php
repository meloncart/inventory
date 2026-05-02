<?php namespace Meloncart\Inventory\Models;

use Model;

/**
 * Warehouse model represents a physical location where inventory is stored.
 *
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property string|null $address_line1
 * @property string|null $city
 * @property string|null $zip
 * @property int|null $state_id
 * @property int|null $country_id
 * @property string|null $contact_name
 * @property string|null $contact_email
 * @property string|null $contact_phone
 * @property bool $is_enabled
 * @property int $sort_order
 * @property int $site_group_id
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class Warehouse extends Model
{
    use \RainLab\Location\Traits\LocationModel;
    use \October\Rain\Database\Traits\Sortable;
    use \October\Rain\Database\Traits\Validation;
    use \October\Rain\Database\Traits\MultisiteGroup;

    /**
     * @var string table name
     */
    public $table = 'shop_warehouses';

    /**
     * @var array rules for validation
     */
    public $rules = [
        'name' => 'required',
        'code' => 'required|unique:shop_warehouses',
    ];

    /**
     * @var array hasMany relations
     */
    public $hasMany = [
        'inventory_stocks' => InventoryStock::class,
    ];

    /**
     * @var array belongsToMany relations
     */
    public $belongsToMany = [
        'sites' => [
            \System\Models\SiteDefinition::class,
            'table' => 'shop_warehouse_sites',
            'key' => 'warehouse_id',
            'otherKey' => 'site_definition_id',
            'pivot' => ['priority'],
        ],
    ];
}
