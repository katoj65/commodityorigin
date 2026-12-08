<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The legacy composite unique index also satisfies the farm_id foreign
        // key's index requirement on MySQL. Add a standalone index before
        // dropping it so the existing farm relationship remains intact.
        Schema::table('farm_certifications', function (Blueprint $table): void {
            $table->index('farm_id', 'farm_certifications_farm_id_index');
        });

        $metadataForeignKey = collect(Schema::getForeignKeys('farm_certifications'))
            ->first(fn (array $foreignKey): bool => in_array('certification_metadata_id', $foreignKey['columns'], true));

        if ($metadataForeignKey) {
            Schema::table('farm_certifications', function (Blueprint $table) use ($metadataForeignKey): void {
                $table->dropForeign($metadataForeignKey['name'] ?: ['certification_metadata_id']);
            });
        }

        Schema::table('farm_certifications', function (Blueprint $table): void {
            $table->dropUnique('farm_certifications_farm_id_certification_metadata_id_unique');
        });

        Schema::table('farm_certifications', function (Blueprint $table): void {
            $table->string('certification_name')->nullable()->after('certification_metadata_id');
            $table->string('certification_type')->nullable()->after('certification_name');
            $table->string('certificate_number')->nullable()->after('certification_type');
            $table->string('issuing_body')->nullable()->after('certificate_number');
            $table->date('issue_date')->nullable()->after('issuing_body');
            $table->date('expiry_date')->nullable()->after('issue_date');
            $table->string('status', 20)->default('pending')->after('expiry_date');
            $table->text('scope')->nullable()->after('status');
            $table->text('notes')->nullable()->after('scope');
            $table->foreignId('created_by_user_id')->nullable()->after('notes')->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('certification_metadata_id')->nullable()->change();
            $table->foreign('certification_metadata_id')->references('id')->on('certification_metadata')->restrictOnDelete();
            $table->index(['farm_id', 'status'], 'farm_certifications_farm_status_index');
            $table->index(['farm_id', 'expiry_date'], 'farm_certifications_farm_expiry_index');
        });

        $metadataNames = DB::table('certification_metadata')->pluck('name', 'id');
        DB::table('farm_certifications')
            ->whereNull('certification_name')
            ->orderBy('id')
            ->chunkById(200, function ($records) use ($metadataNames): void {
                foreach ($records as $record) {
                    DB::table('farm_certifications')->where('id', $record->id)->update([
                        'certification_name' => $metadataNames[$record->certification_metadata_id] ?? 'Certification',
                    ]);
                }
            });

        Schema::table('farm_documents', function (Blueprint $table): void {
            $table->string('storage_disk', 50)->default('public')->after('file_path');
            $table->foreignId('farm_certification_id')->nullable()->after('storage_disk')
                ->constrained('farm_certifications')->nullOnDelete();
            $table->unique('farm_certification_id', 'farm_documents_certification_unique');
            $table->dropForeign(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('farm_documents')->where('storage_disk', '!=', 'public')->exists()) {
            throw new RuntimeException('Cannot roll back while private certification documents are stored.');
        }

        if (DB::table('farm_documents')->whereNull('user_id')->exists()) {
            throw new RuntimeException('Cannot restore the required farm document uploader while historical documents have no uploader.');
        }

        if (DB::table('farm_certifications')->whereNull('certification_metadata_id')
            ->orWhereNotNull('created_by_user_id')
            ->orWhereNotNull('certificate_number')
            ->orWhereNotNull('issuing_body')
            ->orWhereNotNull('issue_date')
            ->orWhereNotNull('expiry_date')
            ->orWhereNotNull('scope')
            ->orWhereNotNull('notes')
            ->orWhere('status', '!=', 'pending')
            ->exists()) {
            throw new RuntimeException('Cannot roll back while farm certification records contain managed certification data.');
        }

        $hasDuplicateMetadata = DB::table('farm_certifications')
            ->select('farm_id', 'certification_metadata_id')
            ->groupBy('farm_id', 'certification_metadata_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicateMetadata) {
            throw new RuntimeException('Cannot restore the old unique certification constraint while duplicate certification records exist.');
        }

        Schema::table('farm_documents', function (Blueprint $table): void {
            $table->dropUnique('farm_documents_certification_unique');
            $table->dropForeign(['farm_certification_id']);
            $table->dropColumn(['farm_certification_id', 'storage_disk']);
            $table->dropForeign(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('farm_certifications', function (Blueprint $table): void {
            $table->dropIndex('farm_certifications_farm_status_index');
            $table->dropIndex('farm_certifications_farm_expiry_index');
            $table->dropForeign(['created_by_user_id']);
            $table->dropForeign(['certification_metadata_id']);
            $table->dropColumn([
                'certification_name', 'certification_type', 'certificate_number', 'issuing_body',
                'issue_date', 'expiry_date', 'status', 'scope', 'notes', 'created_by_user_id',
            ]);
            $table->unsignedBigInteger('certification_metadata_id')->nullable(false)->change();
            $table->foreign('certification_metadata_id')->references('id')->on('certification_metadata')->cascadeOnDelete();
            $table->unique(['farm_id', 'certification_metadata_id']);
            $table->dropIndex('farm_certifications_farm_id_index');
        });
    }
};
