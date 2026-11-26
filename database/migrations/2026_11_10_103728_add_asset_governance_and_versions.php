<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->foreignId('account_manager_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['client_id', 'name']);
        });

        Schema::create('brand_user', function (Blueprint $table) {
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['brand_id', 'user_id']);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('brand_id')->nullable()->constrained()->restrictOnDelete();
        });

        Schema::create('project_user', function (Blueprint $table) {
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['project_id', 'user_id']);
        });

        Schema::create('asset_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_name');
            $table->string('file_path');
            $table->string('file_type', 30);
            $table->string('mime_type');
            $table->unsignedBigInteger('file_size');
            $table->string('status')->default('draft')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->text('usage_rights')->nullable();
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->unique(['asset_id', 'version']);
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->text('description')->nullable();
            $table->foreignId('current_version_id')->nullable()->constrained('asset_versions')->nullOnDelete();
            $table->timestamp('archived_at')->nullable()->index();
        });

        Schema::create('asset_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_version_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 50);
            $table->text('description');
            $table->timestamps();
            $table->index(['action', 'created_at']);
        });

        DB::table('clients')->orderBy('id')->chunkById(100, function ($clients) {
            foreach ($clients as $client) {
                $brandId = DB::table('brands')->insertGetId([
                    'client_id' => $client->id,
                    'name' => $client->brand_name ?: $client->name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('projects')->where('client_id', $client->id)->update(['brand_id' => $brandId]);

                foreach (DB::table('users')->where('client_id', $client->id)->where('role', 'client_rep')->pluck('id') as $userId) {
                    DB::table('brand_user')->insert([
                        'brand_id' => $brandId,
                        'user_id' => $userId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        DB::table('assets')->orderBy('id')->chunkById(100, function ($assets) {
            foreach ($assets as $asset) {
                $versionId = DB::table('asset_versions')->insertGetId([
                    'asset_id' => $asset->id,
                    'version' => $asset->version,
                    'uploaded_by' => $asset->user_id,
                    'original_name' => basename($asset->file_path),
                    'file_path' => $asset->file_path,
                    'file_type' => $asset->file_type,
                    'mime_type' => $asset->mime_type,
                    'file_size' => $asset->file_size,
                    'status' => $asset->status,
                    'approved_by' => $asset->approved_by,
                    'approved_at' => $asset->approved_at,
                    'expires_at' => $asset->expires_at,
                    'created_at' => $asset->created_at,
                    'updated_at' => $asset->updated_at,
                ]);

                if ($asset->status === 'approved') {
                    DB::table('assets')->where('id', $asset->id)->update(['current_version_id' => $versionId]);
                }

                DB::table('project_user')->insertOrIgnore([
                    'project_id' => $asset->project_id,
                    'user_id' => $asset->user_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_activities');

        Schema::table('assets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_version_id');
            $table->dropIndex(['archived_at']);
            $table->dropColumn(['description', 'archived_at']);
        });

        Schema::dropIfExists('asset_versions');
        Schema::dropIfExists('project_user');

        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('brand_id');
        });

        Schema::dropIfExists('brand_user');
        Schema::dropIfExists('brands');

        Schema::table('clients', function (Blueprint $table) {
            $table->dropConstrainedForeignId('account_manager_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
