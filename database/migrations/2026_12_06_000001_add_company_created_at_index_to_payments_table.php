<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCompanyCreatedAtIndexToPaymentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->index(['company_id', 'created_at']);
        });

        // After a rollback, payments_company_id_foreign is an explicit index that
        // InnoDB keeps; the composite index already serves the foreign key.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            $indexes = Schema::getConnection()->getDoctrineSchemaManager()->listTableIndexes('payments');

            if (isset($indexes['payments_company_id_foreign'])) {
                Schema::table('payments', function (Blueprint $table) {
                    $table->dropIndex('payments_company_id_foreign');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // InnoDB drops the implicit index behind payments_company_id_foreign once a
        // composite index can serve the foreign key, so restore it before dropping.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            $indexes = Schema::getConnection()->getDoctrineSchemaManager()->listTableIndexes('payments');

            if (! isset($indexes['payments_company_id_foreign'])) {
                Schema::table('payments', function (Blueprint $table) {
                    $table->index('company_id', 'payments_company_id_foreign');
                });
            }
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'created_at']);
        });
    }
}
