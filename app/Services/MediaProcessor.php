<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Originalele se păstrează neschimbate; versiunile publicate sunt recodate (WebP) separat.
 * Încărcările din panou sunt validate după extensie, semnătură de format și MIME și primesc nume generate.
 */
class MediaProcessor
{
    public const WIDTHS = [480, 960, 1600];

    private const IMAGE_MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/bmp' => 'bmp', 'image/x-ms-bmp' => 'bmp'];

    public function root(): string
    {
        return public_path('media');
    }

    public function storeOriginal(string $sourceFile, string $relPath, array $attrs = []): Media
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($sourceFile) ?: 'application/octet-stream';
        $sha = hash_file('sha256', $sourceFile);
        if ($existing = Media::where('sha256', $sha)->first()) {
            return $existing;
        }
        $relPath = $this->safeRelPath($relPath);
        $dest = $this->root().'/'.$relPath;
        @mkdir(dirname($dest), 0775, true);
        copy($sourceFile, $dest);
        $size = @getimagesize($sourceFile);
        $kind = isset(self::IMAGE_MIMES[$mime]) ? 'image' : ($mime === 'image/svg+xml' ? 'svg' : 'document');

        return Media::create($attrs + [
            'path' => $relPath, 'sha256' => $sha, 'mime' => $mime, 'bytes' => filesize($sourceFile),
            'width' => $size[0] ?? null, 'height' => $size[1] ?? null, 'kind' => $kind,
        ]);
    }

    /** Încărcare din panou: doar imagini raster și PDF; numele original nu este folosit pe disc. */
    public function storeUpload(UploadedFile $file, array $attrs = []): Media
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $ext = strtolower($file->getClientOriginalExtension());
        $allowed = self::IMAGE_MIMES + ['application/pdf' => 'pdf'];
        $okExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'];
        if (! isset($allowed[$mime]) || ! in_array($ext, $okExt, true) || in_array($allowed[$mime], ['bmp'], true)) {
            throw new \InvalidArgumentException('Tip de fișier nepermis.');
        }
        if ($mime !== 'application/pdf' && @getimagesize($file->getRealPath()) === false) {
            throw new \InvalidArgumentException('Fișierul nu este o imagine validă.');
        }
        if ($mime === 'application/pdf' && ! str_starts_with((string) file_get_contents($file->getRealPath(), false, null, 0, 5), '%PDF-')) {
            throw new \InvalidArgumentException('Fișierul nu este un PDF valid.');
        }
        $name = now()->format('Y/m').'/'.Str::lower(Str::random(20)).'.'.$allowed[$mime];
        $media = $this->storeOriginal($file->getRealPath(), 'incarcari/'.$name, $attrs + ['original_name' => mb_substr($file->getClientOriginalName(), 0, 200)]);
        if ($media->kind === 'image' && empty($media->variants)) {
            $this->makeVariants($media);
        }

        return $media;
    }

    /** @return array<string,string> lățime => cale; imaginea este recodată, fără metadate EXIF */
    public function makeVariants(Media $media): array
    {
        if ($media->kind !== 'image') {
            return [];
        }
        $src = $this->root().'/'.$media->path;
        $img = match ($media->mime) {
            'image/jpeg' => @imagecreatefromjpeg($src), 'image/png' => @imagecreatefrompng($src), 'image/webp' => @imagecreatefromwebp($src),
            'image/gif' => @imagecreatefromgif($src), 'image/bmp', 'image/x-ms-bmp' => @imagecreatefrombmp($src), default => false,
        };
        if (! $img) {
            return [];
        }
        if ($media->mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $o = @exif_read_data($src)['Orientation'] ?? 1;
            $img = match ($o) { 3 => imagerotate($img, 180, 0), 6 => imagerotate($img, -90, 0), 8 => imagerotate($img, 90, 0), default => $img };
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $variants = [];
        $widths = array_values(array_filter(self::WIDTHS, fn ($t) => $t < $w));
        $widths[] = min($w, max(self::WIDTHS));
        foreach (array_unique($widths) as $tw) {
            $th = (int) round($h * $tw / $w);
            $dst = imagecreatetruecolor($tw, $th);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 255, 255, 255, 127));
            imagecopyresampled($dst, $img, 0, 0, 0, 0, $tw, $th, $w, $h);
            $rel = 'v/'.substr($media->sha256, 0, 2).'/'.substr($media->sha256, 0, 16).'-'.$tw.'.webp';
            @mkdir(dirname($this->root().'/'.$rel), 0775, true);
            imagewebp($dst, $this->root().'/'.$rel, 80);
            imagedestroy($dst);
            $variants[(string) $tw] = $rel;
        }
        imagedestroy($img);
        ksort($variants, SORT_NUMERIC);
        $media->update(['variants' => $variants, 'width' => $w, 'height' => $h]);

        return $variants;
    }

    private function safeRelPath(string $rel): string
    {
        $parts = [];
        foreach (explode('/', str_replace('\\', '/', $rel)) as $p) {
            if ($p === '' || $p === '.' || $p === '..') {
                continue;
            }
            $parts[] = preg_replace('/[^A-Za-z0-9._\-()+%]+/u', '-', \App\Support\Text::class ? strtr($p, ['ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ț' => 't']) : $p);
        }
        $rel = implode('/', $parts);
        // Fără extensii executabile în directorul public.
        if (preg_match('/\.(php\d?|phtml|phar|cgi|pl|py|sh|htaccess)$/i', $rel)) {
            $rel .= '.txt';
        }

        return $rel;
    }
}
