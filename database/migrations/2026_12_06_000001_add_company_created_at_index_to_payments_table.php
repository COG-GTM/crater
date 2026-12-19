<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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
        // MySQL DDL is not transactional, so a failed run can leave the index behind.
        if (! $this->mysqlIndexNames()->contains('payments_company_id_created_at_index')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->index(['company_id', 'created_at']);
            });
        }

        // After a rollback, payments_company_id_foreign is an explicit index that
        // InnoDB keeps; the composite index already serves the foreign key. On a
        // fresh schema InnoDB has already dropped its implicit index, so list again.
        if ($this->mysqlIndexNames()->contains('payments_company_id_foreign')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropIndex('payments_company_id_foreign');
            });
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
        if (Schema::getConnection()->getDriverName() === 'mysql' && ! $this->mysqlIndexNames()->contains('payments_company_id_foreign')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->index('company_id', 'payments_company_id_foreign');
            });
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'created_at']);
        });
    }

    /**
     * Index names on payments, read without Doctrine so the migration also runs on Laravel 11+.
     *
     * @return \Illuminate\Support\Collection
     */
    private function mysqlIndexNames()
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return collect();
        }

        return collect(DB::select('SHOW INDEX FROM payments'))->pluck('Key_name')->unique();
    }
}
