<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCompanyListIndexesToInvoicesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->index(['company_id', 'created_at']);
            $table->index(['company_id', 'customer_id']);
        });

        // After a rollback, invoices_company_id_foreign is an explicit index that
        // InnoDB keeps; the composite indexes already serve the foreign key.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            $indexes = Schema::getConnection()->getDoctrineSchemaManager()->listTableIndexes('invoices');

            if (isset($indexes['invoices_company_id_foreign'])) {
                Schema::table('invoices', function (Blueprint $table) {
                    $table->dropIndex('invoices_company_id_foreign');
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
        // InnoDB drops the implicit index behind invoices_company_id_foreign once a
        // composite index can serve the foreign key, so restore it before dropping.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            $indexes = Schema::getConnection()->getDoctrineSchemaManager()->listTableIndexes('invoices');

            if (! isset($indexes['invoices_company_id_foreign'])) {
                Schema::table('invoices', function (Blueprint $table) {
                    $table->index('company_id', 'invoices_company_id_foreign');
                });
            }
        }

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'created_at']);
            $table->dropIndex(['company_id', 'customer_id']);
        });
    }
}
