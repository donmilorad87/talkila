<?php

use Illuminate\Database\Migrations\Migration;

class ChangeColumnOrderInPayoutsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // PostgreSQL does not support column reordering via ALTER TABLE.
        // Column order is cosmetic only; skipping this migration.
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // No-op: column reorder is not supported in PostgreSQL.
    }
}
