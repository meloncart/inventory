<?php

use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

return new class extends Migration
{
    public function up()
    {
        Schema::create('shop_warehouse_sites', function (Blueprint $table) {
            $table->bigInteger('warehouse_id')->unsigned();
            $table->integer('site_definition_id')->unsigned();
            $table->integer('priority')->default(0);
            $table->unique(['warehouse_id', 'site_definition_id'], 'idx_warehouse_site');
        });
    }

    public function down()
    {
        Schema::dropIfExists('shop_warehouse_sites');
    }
};
