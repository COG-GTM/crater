<?php

namespace Crater\Media\Models;

use Crater\Generators\CustomPathGenerator;
use Crater\Media\PathGenerator;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Media extends Model
{
    public const TYPE_OTHER = 'other';

    protected $table = 'media';

    protected $guarded = [];

    protected $casts = [
        'manipulations' => 'array',
        'custom_properties' => 'array',
        'responsive_images' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $media) {
            if (empty($media->uuid)) {
                $media->uuid = (string) Str::uuid();
            }

            if ($media->manipulations === null) {
                $media->manipulations = [];
            }

            if ($media->custom_properties === null) {
                $media->custom_properties = [];
            }

            if ($media->responsive_images === null) {
                $media->responsive_images = [];
            }

            if ($media->order_column === null) {
                $maxOrder = static::where('model_type', $media->model_type)
                    ->where('model_id', $media->model_id)
                    ->where('collection_name', $media->collection_name)
                    ->max('order_column');
                $media->order_column = $maxOrder ? $maxOrder + 1 : 1;
            }
        });

        static::deleted(function (self $media) {
            if (empty($media->disk) || empty($media->file_name)) {
                return;
            }

            if (config("filesystems.disks.{$media->disk}") === null) {
                return;
            }

            $disk = Storage::disk($media->disk);
            $relativePath = $media->getPathRelativeToRoot();

            if ($disk->exists($relativePath)) {
                $disk->delete($relativePath);
            }

            $directory = trim($media->getPathGenerator()->getPath($media), '/');

            if ($directory === (string) $media->getKey() && empty($disk->allFiles($directory))) {
                $disk->deleteDirectory($directory);
            }
        });
    }

    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    public function getPathGenerator(): PathGenerator
    {
        $pathGeneratorClass = config('media-library.path_generator', CustomPathGenerator::class);

        return app($pathGeneratorClass);
    }

    public function getPathRelativeToRoot(): string
    {
        return $this->getPathGenerator()->getPath($this).$this->file_name;
    }

    public function getPath(): string
    {
        return Storage::disk($this->disk)->path($this->getPathRelativeToRoot());
    }

    public function getUrl(): string
    {
        $url = Storage::disk($this->disk)->url($this->getPathRelativeToRoot());

        if (config('media-library.version_urls') && $this->updated_at) {
            $url .= '?v='.$this->updated_at->timestamp;
        }

        return $url;
    }

    public function getFullUrl(): string
    {
        return url($this->getUrl());
    }

    public function getTemporaryUrl(DateTimeInterface $expiration, array $options = []): string
    {
        return Storage::disk($this->disk)->temporaryUrl($this->getPathRelativeToRoot(), $expiration, $options);
    }

    public function getExtensionAttribute(): string
    {
        return pathinfo($this->file_name, PATHINFO_EXTENSION);
    }

    public function getTypeAttribute(): string
    {
        $extension = strtolower($this->extension);
        $mime = strtolower((string) $this->mime_type);

        if (in_array($extension, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true) || Str::startsWith($mime, 'image/')) {
            if ($extension === 'svg' || $mime === 'image/svg+xml') {
                return 'svg';
            }

            return 'image';
        }

        if ($extension === 'pdf' || $mime === 'application/pdf') {
            return 'pdf';
        }

        if ($extension === 'svg' || $mime === 'image/svg+xml') {
            return 'svg';
        }

        if (in_array($extension, ['webm', 'mov', 'mp4'], true) || Str::startsWith($mime, 'video/')) {
            return 'video';
        }

        return static::TYPE_OTHER;
    }
}
