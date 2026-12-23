<?php

namespace Crater\Media;

use Crater\Media\Exceptions\FileCannotBeAdded;
use Crater\Media\Exceptions\FileNameNotAllowed;
use Crater\Media\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class FileAdder
{
    /**
     * Default list of executable extensions blocked anywhere in an uploaded file name.
     *
     * @var array<int, string>
     */
    public static array $defaultDisallowedExtensions = [
        'php', 'php3', 'php4', 'php5', 'php6', 'php7', 'php8',
        'phtml', 'phtm', 'pht', 'phps', 'phar',
        'shtml', 'shtm', 'stm',
        'htaccess', 'htpasswd',
        'cgi', 'pl', 'asp', 'aspx', 'jsp', 'jspx',
    ];

    protected ?Model $subject = null;

    protected string $pathToFile = '';

    protected string $fileName = '';

    protected array $customProperties = [];

    protected bool $isTempFile = false;

    public function __destruct()
    {
        if ($this->isTempFile && is_file($this->pathToFile)) {
            @unlink($this->pathToFile);
        }
    }

    public function setSubject(Model $subject): self
    {
        $this->subject = $subject;

        return $this;
    }

    public function setFile($file): self
    {
        if ($file instanceof UploadedFile) {
            $this->pathToFile = $file->getPath().'/'.$file->getFilename();
            $this->fileName = $file->getClientOriginalName();

            return $this;
        }

        if (is_string($file)) {
            $this->pathToFile = $file;
            $this->fileName = pathinfo($file, PATHINFO_BASENAME);

            return $this;
        }

        throw new FileCannotBeAdded('Unsupported file source.');
    }

    public function setFileFromBase64(string $base64data): self
    {
        if (strpos($base64data, ';base64,') !== false) {
            [, $base64data] = explode(';base64,', $base64data, 2);
        }

        $binaryData = base64_decode($base64data, true);

        if ($binaryData === false) {
            throw new FileCannotBeAdded('Invalid base64 data.');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'crater-media-');

        if ($tmpFile === false) {
            throw new FileCannotBeAdded('Unable to create temporary file.');
        }

        file_put_contents($tmpFile, $binaryData);

        $this->pathToFile = $tmpFile;
        $this->fileName = basename($tmpFile);
        $this->isTempFile = true;

        return $this;
    }

    public function usingFileName(string $fileName): self
    {
        $this->fileName = $fileName;

        return $this;
    }

    public function withCustomProperties(array $customProperties): self
    {
        $this->customProperties = $customProperties;

        return $this;
    }

    public function defaultSanitizer(string $fileName): string
    {
        $sanitizedFileName = preg_replace('#\p{C}+#u', '', $fileName);

        $sanitizedFileName = str_replace(['#', '/', '\\', ' '], '-', $sanitizedFileName);

        $this->guardAgainstDisallowedFileName($fileName, $sanitizedFileName);

        return $sanitizedFileName;
    }

    protected function guardAgainstDisallowedFileName(string $originalFileName, string $sanitizedFileName): void
    {
        $extensions = $this->extensionsFromFileName($sanitizedFileName);

        $offending = array_intersect($extensions, $this->disallowedExtensions());

        if ($offending !== []) {
            throw FileNameNotAllowed::create($originalFileName, $sanitizedFileName, reset($offending));
        }

        $allowedExtensions = $this->allowedExtensions();

        if ($allowedExtensions === null) {
            return;
        }

        $finalExtension = strtolower(pathinfo($sanitizedFileName, PATHINFO_EXTENSION));

        if (! in_array($finalExtension, $allowedExtensions, true)) {
            throw FileNameNotAllowed::create($originalFileName, $sanitizedFileName, $finalExtension ?: null);
        }
    }

    /**
     * @return array<int, string>
     */
    protected function extensionsFromFileName(string $fileName): array
    {
        $parts = explode('.', strtolower($fileName));

        array_shift($parts);

        return $parts;
    }

    /**
     * @return array<int, string>
     */
    protected function disallowedExtensions(): array
    {
        $extensions = config('media-library.disallowed_extensions') ?? self::$defaultDisallowedExtensions;

        return $this->normalizeExtensions($extensions);
    }

    /**
     * @return array<int, string>|null
     */
    protected function allowedExtensions(): ?array
    {
        $extensions = config('media-library.allowed_extensions');

        if ($extensions === null) {
            return null;
        }

        return $this->normalizeExtensions($extensions);
    }

    /**
     * @param  array<int, string>  $extensions
     * @return array<int, string>
     */
    protected function normalizeExtensions(array $extensions): array
    {
        return array_map(
            fn (string $extension) => ltrim(strtolower($extension), '.'),
            $extensions,
        );
    }

    public function toMediaCollection(string $collectionName = 'default', string $diskName = ''): Media
    {
        try {
            if (! $this->subject) {
                throw new FileCannotBeAdded('No subject model set for media upload.');
            }

            if (! is_file($this->pathToFile)) {
                throw new FileCannotBeAdded("File `{$this->pathToFile}` does not exist.");
            }

            $fileSize = filesize($this->pathToFile);
            $maxFileSize = config('media-library.max_file_size', 1024 * 1024 * 10);

            if ($maxFileSize && $fileSize > $maxFileSize) {
                throw new FileCannotBeAdded('File size exceeds the maximum allowed limit.');
            }

            $sanitizedFileName = $this->defaultSanitizer($this->fileName);
            $targetDisk = $diskName !== '' ? $diskName : config('media-library.disk_name', 'public');
            $disk = Storage::disk($targetDisk);
            $mediaClass = config('media-library.media_model', Media::class);

            /** @var Media $media */
            $media = new $mediaClass();
            $media->collection_name = $collectionName;
            $media->name = pathinfo($sanitizedFileName, PATHINFO_FILENAME);
            $media->file_name = $sanitizedFileName;
            $media->mime_type = mime_content_type($this->pathToFile) ?: null;
            $media->disk = $targetDisk;
            $media->conversions_disk = $targetDisk;
            $media->size = $fileSize;
            $media->manipulations = [];
            $media->custom_properties = $this->customProperties;
            $media->responsive_images = [];

            $this->subject->media()->save($media);

            $stream = fopen($this->pathToFile, 'rb');

            if ($stream === false) {
                Media::withoutEvents(fn () => $media->delete());

                throw new FileCannotBeAdded("Unable to read file `{$this->pathToFile}`.");
            }

            try {
                $options = config("filesystems.disks.{$targetDisk}.driver") === 'local'
                    ? []
                    : config('media-library.remote.extra_headers', []);

                $written = $disk->put($media->getPathRelativeToRoot(), $stream, $options);

                if ($written === false) {
                    throw new FileCannotBeAdded("Unable to store file `{$sanitizedFileName}` on disk `{$targetDisk}`.");
                }
            } catch (\Throwable $e) {
                Media::withoutEvents(fn () => $media->delete());

                throw $e;
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            $this->subject->unsetRelation('media');

            return $media;
        } finally {
            if ($this->isTempFile && is_file($this->pathToFile)) {
                @unlink($this->pathToFile);
            }
        }
    }
}
