<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SupabaseStorageService
{
    public function isConfigured(): bool
    {
        return $this->baseUrl() !== '' && $this->serviceRoleKey() !== '';
    }

    /**
     * Upload a file to Supabase Storage when configured, or fall back to Laravel public disk locally.
     *
     * @return array{url: string, path: string, driver: 'supabase'|'local'}
     */
    public function upload(UploadedFile $file, string $folder): array
    {
        $folder = trim($folder, '/');

        if (! $this->isConfigured()) {
            $localPath = $file->store($folder, 'public');
            if ($localPath === false) {
                throw new RuntimeException('Gagal menyimpan file ke penyimpanan lokal.');
            }

            return [
                'url' => Storage::url($localPath),
                'path' => $localPath,
                'driver' => 'local',
            ];
        }

        $objectPath = $this->buildObjectPath($folder, $file);
        $bucket = $this->bucket();
        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw new RuntimeException('Gagal membaca isi file yang diunggah.');
        }

        $mimeType = $file->getMimeType() ?: 'application/octet-stream';
        $uploadEndpoint = "{$this->baseUrl()}/storage/v1/object/{$bucket}/{$objectPath}";

        $response = Http::timeout(60)
            ->withHeaders([
                'Authorization' => 'Bearer '.$this->serviceRoleKey(),
                'apikey' => $this->serviceRoleKey(),
                'x-upsert' => 'true',
            ])
            ->withBody($contents, $mimeType)
            ->put($uploadEndpoint);

        if (! $response->successful()) {
            Log::error('Supabase Storage upload failed', [
                'status' => $response->status(),
                'bucket' => $bucket,
                'object_path' => $objectPath,
                'body' => mb_substr($response->body(), 0, 500),
            ]);

            throw new RuntimeException(
                "Gagal mengunggah file ke Supabase Storage (HTTP {$response->status()})."
            );
        }

        return [
            'url' => $this->publicUrl($objectPath),
            'path' => $objectPath,
            'driver' => 'supabase',
        ];
    }

    public function publicUrl(string $objectPath): string
    {
        $cleanPath = ltrim($objectPath, '/');

        return "{$this->baseUrl()}/storage/v1/object/public/{$this->bucket()}/{$cleanPath}";
    }

    private function buildObjectPath(string $folder, UploadedFile $file): string
    {
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $slug = Str::slug($originalName) ?: 'file';
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $unique = now()->format('YmdHis').'-'.Str::lower(Str::random(8));

        return "{$folder}/{$unique}-{$slug}.{$ext}";
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.supabase.url', ''), '/');
    }

    private function serviceRoleKey(): string
    {
        return (string) config('services.supabase.service_role_key', '');
    }

    private function bucket(): string
    {
        return trim((string) config('services.supabase.storage_bucket', 'inlislite-media'), '/') ?: 'inlislite-media';
    }
}
