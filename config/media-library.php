<?php

use Crater\Media\FileAdder;
use Crater\Media\Models\Media;

return [

    /*
     * The disk on which to store added files by default. Choose
     * one or more of the disks you've configured in config/filesystems.php.
     */
    'disk_name' => env('MEDIA_DISK', 'public'),

    /*
     * The maximum file size of an item in bytes.
     * Adding a larger file will result in an exception.
     */
    'max_file_size' => 1024 * 1024 * 10,

    /*
     * Uploads whose file name contains any of these extensions will be rejected.
     * The check looks at every extension in the file name, so a file named
     * `malicious.php.jpg` is blocked as well. Matching is case-insensitive
     * and a leading dot is optional.
     */
    'disallowed_extensions' => FileAdder::$defaultDisallowedExtensions,

    /*
     * When this is set to an array of extensions, only uploads whose final
     * extension is in the list will be accepted. Matching is case-insensitive
     * and a leading dot is optional. The `disallowed_extensions` list above
     * is still enforced. Leave `null` to disable allowlisting.
     */
    'allowed_extensions' => null,

    /*
     * The fully qualified class name of the media model.
     */
    'media_model' => Media::class,

    'remote' => [
        /*
         * Any extra headers that should be included when uploading media to
         * a remote disk.
         */
        'extra_headers' => [
            'CacheControl' => 'max-age=604800',
        ],
    ],

    /*
     * The class that contains the strategy for determining a media file's path.
     */
    'path_generator' => \Crater\Generators\CustomPathGenerator::class,

    /*
     * Whether to activate versioning when urls to files get generated.
     * When activated, this attaches a ?v=xx query string to the URL.
     */
    'version_urls' => false,
];
