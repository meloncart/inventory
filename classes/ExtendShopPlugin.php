<?php namespace Meloncart\Inventory\Classes;

use October\Rain\Extension\Container as ExtensionContainer;
use Meloncart\Shop\Models\Product;
use Meloncart\Shop\Models\ProductVariant;
use Meloncart\Shop\Models\OrderStatus;
use Meloncart\Inventory\Models\InventoryStock;
use Meloncart\Inventory\Models\Warehouse;

/**
 * ExtendShopPlugin adds multi-warehouse inventory to the Shop plugin.
 *
 * Uses three hooks:
 * 1. ExtensionContainer::extendClass() — adds inventory_stocks relation and overrides getSalableQuantity()
 * 2. shop.order.stockChanged event — intercepts stock operations to use warehouse-based methods
 * 3. backend.form.extendFields — replaces units_in_stock field with inventory_stocks relation
 */
class ExtendShopPlugin
{
    /**
     * subscribe
     */
    public function subscribe($events)
    {
        $this->extendProductModel();
        $this->extendProductVariantModel();
        $this->extendProductsController();

        $events->listen('shop.order.stockChanged', [static::class, 'handleStockChanged']);
        $events->listen('backend.form.extendFields', [static::class, 'extendFormFields']);
        $events->listen('backend.list.extendColumns', [static::class, 'extendListColumns']);
    }

    // --- Model Extensions ---

    /**
     * extendProductModel
     */
    protected function extendProductModel()
    {
        ExtensionContainer::extendClass(Product::class, static function($model) {
            $model->hasMany['inventory_stocks'] = [
                InventoryStock::class,
                'conditions' => 'variant_id is null'
            ];

            $model->addDynamicMethod('getSalableQuantity', function(?int $siteId = null) use ($model) {
                $siteId = $siteId ?: \Site::getSiteIdFromContext();
                return InventoryStock::getSalableQuantity($model->id, null, $siteId);
            });
        });
    }

    /**
     * extendProductVariantModel
     */
    protected function extendProductVariantModel()
    {
        ExtensionContainer::extendClass(ProductVariant::class, static function($model) {
            $model->hasMany['inventory_stocks'] = [
                InventoryStock::class,
                'key' => 'variant_id'
            ];

            $model->addDynamicMethod('getSalableQuantity', function(?int $siteId = null) use ($model) {
                $siteId = $siteId ?: \Site::getSiteIdFromContext();
                return InventoryStock::getSalableQuantity($model->product_id, $model->id, $siteId);
            });
        });
    }

    /**
     * extendProductsController adds relation config for inventory_stocks
     */
    protected function extendProductsController()
    {
        ExtensionContainer::extendClass(\Meloncart\Shop\Controllers\Products::class, static function($controller) {
            $controller->relationConfig = $controller->mergeConfig(
                $controller->relationConfig,
                '$/meloncart/inventory/controllers/products/config_relation.yaml'
            );
        });
    }

    // --- Stock Operation Interception ---

    /**
     * handleStockChanged intercepts stock operations at the order level and performs
     * warehouse-based operations instead, returning false to prevent the default.
     */
    public static function handleStockChanged($order, $status)
    {
        $siteId = \Site::getSiteIdFromContext();

        match ($status->code) {
            OrderStatus::STATUS_NEW => static::warehouseReserve($order, $siteId),
            OrderStatus::STATUS_SHIPPED => static::warehouseDecrease($order, $siteId),
            OrderStatus::STATUS_CANCELLED => static::warehouseRelease($order, $siteId),
            default => null,
        };

        return false;
    }

    /**
     * warehouseReserve
     */
    protected static function warehouseReserve($order, int $siteId)
    {
        foreach ($order->items as $item) {
            if (!$item->product || !$item->product->track_inventory) {
                continue;
            }

            $variantId = ($item->variant_id && $item->variant) ? $item->variant_id : null;
            InventoryStock::reserveForProduct($item->product_id, $variantId, $item->quantity, $siteId);
        }
    }

    /**
     * warehouseDecrease
     */
    protected static function warehouseDecrease($order, int $siteId)
    {
        foreach ($order->items as $item) {
            if (!$item->product || !$item->product->track_inventory) {
                continue;
            }

            $variantId = ($item->variant_id && $item->variant) ? $item->variant_id : null;
            $allowNegative = $item->product->allow_negative_stock;
            InventoryStock::decrementForProduct($item->product_id, $variantId, $item->quantity, $siteId, $allowNegative);
        }
    }

    /**
     * warehouseRelease
     */
    protected static function warehouseRelease($order, int $siteId)
    {
        foreach ($order->items as $item) {
            if (!$item->product || !$item->product->track_inventory) {
                continue;
            }

            $variantId = ($item->variant_id && $item->variant) ? $item->variant_id : null;
            InventoryStock::releaseForProduct($item->product_id, $variantId, $item->quantity, $siteId);
        }
    }

    // --- Form Extensions ---

    /**
     * extendFormFields replaces units_in_stock with inventory_stocks relation
     */
    public static function extendFormFields($widget)
    {
        if ($widget->isNested) {
            return;
        }

        $model = $widget->getModel();

        if ($model instanceof Product) {
            $widget->removeField('units_in_stock');
            $widget->addTabField('inventory_stocks')
                ->displayAs('relation')
                ->tab('Inventory');
        }

        if ($model instanceof ProductVariant) {
            $widget->removeField('units_in_stock');
            $widget->addTabField('inventory_stocks')
                ->label('Warehouse Stock')
                ->displayAs('relation')
                ->tab('Inventory');
        }
    }

    // --- List Column Extensions ---

    /**
     * extendListColumns replaces units_in_stock column with inventory_stocks count
     */
    public static function extendListColumns($list)
    {
        if ($list->model instanceof ProductVariant) {
            $list->removeColumn('units_in_stock');
            $list->addColumns([
                'inventory_stocks' => [
                    'label' => 'Stock',
                    'relation' => 'inventory_stocks',
                    'relationCount' => true,
                    'sortable' => false,
                    'default' => '-',
                ]
            ]);
        }
    }
}
