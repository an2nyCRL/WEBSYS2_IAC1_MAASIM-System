<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('account_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['account_manager_id', 'id']);
        });

        DB::table('clients')
            ->whereNotNull('account_manager_id')
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('users')
                ->whereColumn('users.id', 'clients.account_manager_id')
                ->where('role', 'account_manager')
                ->where('is_active', true))
            ->orderBy('id')
            ->chunkById(100, function ($clients): void {
                foreach ($clients as $client) {
                    DB::table('projects')->where('client_id', $client->id)->update(['account_manager_id' => $client->account_manager_id]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex(['account_manager_id', 'id']);
        });
        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('account_manager_id');
        });
    }
};
