<?php

use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

return new class extends Migration
{
    public function up()
    {
        Schema::create('shop_inventory_stocks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('warehouse_id')->unsigned();
            $table->bigInteger('product_id')->unsigned()->index();
            $table->bigInteger('variant_id')->unsigned()->nullable()->index();
            $table->integer('quantity')->default(0);
            $table->integer('reserved')->default(0);
            $table->timestamps();
            $table->unique(['warehouse_id', 'product_id', 'variant_id'], 'idx_stock_lookup');
        });
    }

    public function down()
    {
        Schema::dropIfExists('shop_inventory_stocks');
    }
};
