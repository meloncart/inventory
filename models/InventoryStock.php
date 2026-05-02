<?php namespace Meloncart\Inventory\Models;

use Db;
use Model;

/**
 * InventoryStock tracks the quantity of a product (or variant) at a specific warehouse.
 *
 * @property int $id
 * @property int $warehouse_id
 * @property int $product_id
 * @property int|null $variant_id
 * @property int $quantity
 * @property int $reserved
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class InventoryStock extends Model
{
    use \October\Rain\Database\Traits\Validation;

    /**
     * @var string table name
     */
    public $table = 'shop_inventory_stocks';

    /**
     * @var array rules for validation
     */
    public $rules = [
        'warehouse' => 'required',
        'product' => 'required',
        'quantity' => 'integer',
        'reserved' => 'integer',
    ];

    /**
     * @var array belongsTo relations
     */
    public $belongsTo = [
        'warehouse' => Warehouse::class,
        'product' => \Meloncart\Shop\Models\Product::class,
        'variant' => \Meloncart\Shop\Models\ProductVariant::class,
    ];

    /**
     * getSalableAttribute returns the available quantity.
     */
    public function getSalableAttribute(): int
    {
        return max(0, $this->quantity - $this->reserved);
    }

    /**
     * getSalableQuantity returns the total salable quantity for a product/variant
     * across all enabled warehouses assigned to the given site.
     */
    public static function getSalableQuantity(int $productId, ?int $variantId, int $siteId): int
    {
        $query = static::getStocksForSite($productId, $variantId, $siteId);

        return (int) $query
            ->selectRaw('COALESCE(SUM(shop_inventory_stocks.quantity - shop_inventory_stocks.reserved), 0) as salable')
            ->value('salable');
    }

    /**
     * reserveForProduct reserves stock across warehouses by priority order.
     */
    public static function reserveForProduct(int $productId, ?int $variantId, int $quantity, int $siteId): void
    {
        $stocks = static::getStocksForSite($productId, $variantId, $siteId)->get();
        $remaining = $quantity;

        foreach ($stocks as $stock) {
            if ($remaining <= 0) {
                break;
            }

            $available = $stock->quantity - $stock->reserved;
            $toReserve = min($remaining, max(0, $available));

            if ($toReserve > 0) {
                Db::table('shop_inventory_stocks')
                    ->where('id', $stock->id)
                    ->update(['reserved' => Db::raw("reserved + {$toReserve}")]);

                $remaining -= $toReserve;
            }
        }
    }

    /**
     * decrementForProduct decrements physical stock and releases the reservation.
     */
    public static function decrementForProduct(int $productId, ?int $variantId, int $quantity, int $siteId, bool $allowNegative = false): void
    {
        $stocks = static::getStocksForSite($productId, $variantId, $siteId)->get();
        $remaining = $quantity;

        foreach ($stocks as $stock) {
            if ($remaining <= 0) {
                break;
            }

            $toDecrement = min($remaining, $stock->quantity);

            if ($allowNegative) {
                $toDecrement = $remaining;
            }

            if ($toDecrement > 0) {
                $query = Db::table('shop_inventory_stocks')->where('id', $stock->id);

                if (!$allowNegative) {
                    $query->where('quantity', '>=', $toDecrement);
                }

                $query->update([
                    'quantity' => Db::raw("quantity - {$toDecrement}"),
                    'reserved' => Db::raw("GREATEST(reserved - {$toDecrement}, 0)"),
                ]);

                $remaining -= $toDecrement;
            }
        }
    }

    /**
     * releaseForProduct releases a reservation without touching physical stock.
     */
    public static function releaseForProduct(int $productId, ?int $variantId, int $quantity, int $siteId): void
    {
        $stocks = static::getStocksForSite($productId, $variantId, $siteId)->get();
        $remaining = $quantity;

        foreach ($stocks as $stock) {
            if ($remaining <= 0) {
                break;
            }

            $toRelease = min($remaining, $stock->reserved);

            if ($toRelease > 0) {
                Db::table('shop_inventory_stocks')
                    ->where('id', $stock->id)
                    ->update(['reserved' => Db::raw("reserved - {$toRelease}")]);

                $remaining -= $toRelease;
            }
        }
    }

    /**
     * getStocksForSite returns inventory stocks for a product at enabled warehouses
     * assigned to the given site, ordered by warehouse priority.
     */
    protected static function getStocksForSite(int $productId, ?int $variantId, int $siteId)
    {
        $query = static::query()
            ->select('shop_inventory_stocks.*')
            ->join('shop_warehouses', 'shop_warehouses.id', '=', 'shop_inventory_stocks.warehouse_id')
            ->join('shop_warehouse_sites', 'shop_warehouse_sites.warehouse_id', '=', 'shop_warehouses.id')
            ->where('shop_warehouses.is_enabled', true)
            ->where('shop_warehouse_sites.site_definition_id', $siteId)
            ->where('shop_inventory_stocks.product_id', $productId)
            ->orderBy('shop_warehouse_sites.priority');

        if ($variantId !== null) {
            $query->where('shop_inventory_stocks.variant_id', $variantId);
        }
        else {
            $query->whereNull('shop_inventory_stocks.variant_id');
        }

        return $query;
    }
}
