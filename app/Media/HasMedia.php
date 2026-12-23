<?php

namespace Crater\Media;

use Crater\Media\Models\Media;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;

interface HasMedia
{
    public function media(): MorphMany;

    public function addMedia($file): FileAdder;

    public function addMediaFromRequest(string $key): FileAdder;

    public function addMediaFromBase64(string $base64data): FileAdder;

    public function getMedia(string $collectionName = 'default'): Collection;

    public function getFirstMedia(string $collectionName = 'default'): ?Media;

    public function clearMediaCollection(string $collectionName = 'default'): self;
}
