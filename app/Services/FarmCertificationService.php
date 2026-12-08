<?php

namespace App\Services;

use App\Models\CertificationMetadata;
use App\Models\Farm;
use App\Models\FarmCertification;
use App\Models\FarmDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class FarmCertificationService
{
    /** @param array<string, mixed> $data */
    public function create(Farm $farm, array $data, int $administratorId, ?UploadedFile $file = null): FarmCertification
    {
        $newPath = $file?->store('farm-certifications', 'local');
        if ($file && ! $newPath) {
            throw new RuntimeException('The certificate document could not be stored.');
        }

        try {
            return DB::transaction(function () use ($farm, $data, $administratorId, $file, $newPath): FarmCertification {
                $certification = $farm->certificationRecords()->create([
                    ...$data,
                    'certification_metadata_id' => $this->metadataIdFor($data['certification_name']),
                    'created_by_user_id' => $administratorId,
                ]);

                if ($file && $newPath) {
                    $this->createAttachment($farm, $certification, $file, $newPath, $administratorId);
                }

                return $certification->load(['metadata', 'creator', 'document']);
            });
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }

            throw $exception;
        }
    }

    /** @param array<string, mixed> $data */
    public function update(FarmCertification $certification, array $data, ?UploadedFile $file = null, ?int $administratorId = null): FarmCertification
    {
        $newPath = $file?->store('farm-certifications', 'local');
        if ($file && ! $newPath) {
            throw new RuntimeException('The certificate document could not be stored.');
        }

        $oldDocument = $certification->document;
        $oldPath = $oldDocument?->file_path;
        $oldDisk = $oldDocument?->storage_disk ?: 'local';

        try {
            $updated = DB::transaction(function () use ($certification, $data, $file, $newPath, $administratorId): FarmCertification {
                $certification->fill([
                    ...$data,
                    'certification_metadata_id' => $this->metadataIdFor($data['certification_name']),
                ])->save();

                if ($file && $newPath) {
                    $document = $certification->document ?: new FarmDocument([
                        'farm_id' => $certification->farm_id,
                        'farm_certification_id' => $certification->id,
                    ]);
                    $document->fill([
                        'farm_id' => $certification->farm_id,
                        'farm_certification_id' => $certification->id,
                        'user_id' => $administratorId,
                        'title' => $certification->certification_name.' certificate',
                        'document_type' => 'Certification Certificate',
                        'file_path' => $newPath,
                        'storage_disk' => 'local',
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                    ])->save();
                }

                return $certification->load(['metadata', 'creator', 'document']);
            });
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }

            throw $exception;
        }

        if ($newPath && $oldPath && ($newPath !== $oldPath || $oldDisk !== 'local')) {
            Storage::disk($oldDisk)->delete($oldPath);
        }

        return $updated;
    }

    public function delete(FarmCertification $certification): void
    {
        $document = $certification->document;

        DB::transaction(function () use ($certification, $document): void {
            $document?->delete();
            $certification->delete();
        });

        if ($document) {
            Storage::disk($document->storage_disk ?: 'public')->delete($document->file_path);
        }
    }

    private function metadataIdFor(string $name): ?int
    {
        $id = CertificationMetadata::query()->where('name', trim($name))->value('id');

        return $id ? (int) $id : null;
    }

    private function createAttachment(Farm $farm, FarmCertification $certification, UploadedFile $file, string $path, int $administratorId): FarmDocument
    {
        return FarmDocument::query()->create([
            'farm_id' => $farm->id,
            'farm_certification_id' => $certification->id,
            'user_id' => $administratorId,
            'title' => $certification->certification_name.' certificate',
            'document_type' => 'Certification Certificate',
            'file_path' => $path,
            'storage_disk' => 'local',
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
        ]);
    }
}
