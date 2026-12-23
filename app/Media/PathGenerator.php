<?php

namespace Crater\Media;

use Crater\Media\Models\Media;

interface PathGenerator
{
    public function getPath(Media $media): string;

    public function getPathForConversions(Media $media): string;

    public function getPathForResponsiveImages(Media $media): string;
}
