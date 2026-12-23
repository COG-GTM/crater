<?php

namespace Crater\Media;

use Crater\Media\Exceptions\FileCannotBeAdded;
use Crater\Media\Models\Media;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;

trait InteractsWithMedia
{
    public static function bootInteractsWithMedia(): void
    {
        static::deleting(function (HasMedia $model) {
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                return;
            }

            $model->media()->get()->each->delete();
        });
    }

    public function media(): MorphMany
    {
        return $this->morphMany(config('media-library.media_model', Media::class), 'model')
            ->orderBy('order_column')
            ->orderBy('id');
    }

    public function addMedia($file): FileAdder
    {
        return app(FileAdder::class)
            ->setSubject($this)
            ->setFile($file);
    }

    public function addMediaFromRequest(string $key): FileAdder
    {
        if (! request()->hasFile($key)) {
            throw new FileCannotBeAdded("Request does not contain a file with key `{$key}`.");
        }

        return $this->addMedia(request()->file($key));
    }

    public function addMediaFromBase64(string $base64data): FileAdder
    {
        return app(FileAdder::class)
            ->setSubject($this)
            ->setFileFromBase64($base64data);
    }

    public function getMedia(string $collectionName = 'default'): Collection
    {
        return $this->media
            ->where('collection_name', $collectionName)
            ->values();
    }

    public function getFirstMedia(string $collectionName = 'default'): ?Media
    {
        return $this->getMedia($collectionName)->first();
    }

    public function clearMediaCollection(string $collectionName = 'default'): self
    {
        $this->getMedia($collectionName)->each->delete();
        $this->unsetRelation('media');

        return $this;
    }
}
