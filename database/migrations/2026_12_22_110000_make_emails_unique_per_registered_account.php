<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Guests who order get a user record without a password. Their e-mail stays free for a real
     * account, which must not take over the guest's record: nobody has proven the address is theirs.
     */
    public function up(): void
    {
        DB::statement('alter table users drop constraint users_email_unique');
        DB::statement('create unique index users_registered_email_unique on users (email) where password is not null');
        // guest records are still looked up by e-mail at checkout
        DB::statement('create index users_email_index on users (email)');
    }

    /** Fails while a guest and an account share an e-mail; one of the two has to go first. */
    public function down(): void
    {
        DB::statement('alter table users add constraint users_email_unique unique (email)');
        DB::statement('drop index users_registered_email_unique');
        DB::statement('drop index users_email_index');
    }
};
