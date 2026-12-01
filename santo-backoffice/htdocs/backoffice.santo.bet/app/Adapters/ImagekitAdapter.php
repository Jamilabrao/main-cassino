<?php

namespace App\Adapters;

use ImageKit\ImageKit;
use League\Flysystem\Config;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToWriteFile;
use League\Flysystem\UnableToDeleteFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\FileAttributes;
use League\Flysystem\StorageAttributes;
use League\Flysystem\UnableToMoveFile;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToRetrieveMetadata;

class ImagekitAdapter implements FilesystemAdapter
{
    protected $imagekit;

    public function __construct(ImageKit $imagekit)
    {
        $this->imagekit = $imagekit;
    }

    public function fileExists(string $path): bool
    {
        try {
            $response = $this->imagekit->getFileDetails($path);
            return isset($response->success);
        } catch (\Exception $e) {
            return false;
        }
    }

    public function directoryExists(string $path): bool
    {
        return false;
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $this->writeStream($path, fopen('data://text/plain,' . $contents, 'r'), $config);
    }

    public function writeStream(string $path, $resource, Config $config): void
    {
        try {
            $response = $this->imagekit->uploadFile([
                'file' => base64_encode(stream_get_contents($resource)),
                'fileName' => basename($path),
                'folder' => dirname($path),
            ]);

            if (isset($response->error)) {
                throw new UnableToWriteFile($response->error->message);
            }
        } catch (\Exception $e) {
            throw new UnableToWriteFile($e->getMessage());
        }
    }

    public function delete(string $path): void
    {
        try {
            $response = $this->imagekit->deleteFile($path);

            if (isset($response->error)) {
                throw new UnableToDeleteFile($response->error->message);
            }
        } catch (\Exception $e) {
            throw new UnableToDeleteFile($e->getMessage());
        }
    }

    public function createDirectory(string $path, Config $config): void {}

    public function deleteDirectory(string $path): void {}

    public function setVisibility(string $path, string $visibility): void {}

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, null, 'public');
    }

    public function mimeType(string $path): FileAttributes
    {
        $metadata = $this->getMetadata($path);
        return new FileAttributes($path, null, null, null, $metadata['mimetype']);
    }

    public function lastModified(string $path): FileAttributes
    {
        $metadata = $this->getMetadata($path);
        return new FileAttributes($path, null, null, $metadata['timestamp']);
    }

    public function fileSize(string $path): FileAttributes
    {
        $metadata = $this->getMetadata($path);
        return new FileAttributes($path, $metadata['size']);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        return [];
    }

    public function move(string $source, string $destination, Config $config): void
    {
        throw new UnableToMoveFile('File moving is not supported by ImageKit.');
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        throw new UnableToCopyFile('File copying is not supported by ImageKit.');
    }

    public function read(string $path): string
    {
        $response = $this->readStream($path);
        return stream_get_contents($response['stream']);
    }

    public function readStream(string $path)
    {
        try {
            $response = $this->imagekit->getFileDetails($path);

            if (isset($response->error)) {
                throw new UnableToReadFile($response->error->message);
            }

            $stream = fopen('php://temp', 'r+');
            fwrite($stream, $response->result->file);
            rewind($stream);

            return ['type' => 'file', 'path' => $path, 'stream' => $stream];
        } catch (\Exception $e) {
            throw new UnableToReadFile($e->getMessage());
        }
    }

    protected function getMetadata(string $path)
    {
        try {
            $response = $this->imagekit->getFileDetails($path);

            if (isset($response->error)) {
                throw new UnableToRetrieveMetadata($response->error->message);
            }

            return [
                'size' => $response->result->size,
                'mimetype' => $response->result->mimetype,
                'timestamp' => strtotime($response->result->createdAt),
            ];
        } catch (\Exception $e) {
            throw new UnableToRetrieveMetadata($e->getMessage());
        }
    }
}
