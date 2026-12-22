<?php

use App\Support\Address;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The customer's details as they were when ordering, so a later profile change leaves past orders
// alone. Nullable: orders without them fall back to the customer's record (Order::contact).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach ([...Address::FIELDS, 'email'] as $column) {
                $table->string($column)->nullable();
            }
        });

        $columns = implode(', ', array_map(fn ($column) => "$column = users.$column", [...Address::FIELDS, 'email']));
        DB::statement("update orders set $columns from users where users.id = orders.user_id");
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([...Address::FIELDS, 'email']);
        });
    }
};
