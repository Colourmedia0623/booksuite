<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * AVIF and HEIC/HEIF pictures (newer phones and websites) become an ordinary JPEG, or a PNG when they have
 * see-through parts, as soon as they arrive. Everything after this, every upload rule and store, sees a
 * picture it already knows. The type is worked out from the file's content, never its name.
 */
class ModernImages
{
    private const BRANDS = ['avif', 'avis', 'heic', 'heix', 'hevc', 'hevx', 'heim', 'heis', 'mif1', 'msf1'];

    public function handle(Request $request, Closure $next)
    {
        if ($request->files->count() && class_exists(\Imagick::class)) {
            $request->files->replace($this->walk($request->files->all()));
        }
        return $next($request);
    }

    private function walk(array $files): array
    {
        foreach ($files as $k => $f) {
            if (is_array($f)) { $files[$k] = $this->walk($f); continue; }
            if ($f instanceof \Symfony\Component\HttpFoundation\File\UploadedFile && $f->isValid() && ($new = $this->convert($f))) { $files[$k] = $new; }
        }
        return $files;
    }

    private function convert(\Symfony\Component\HttpFoundation\File\UploadedFile $f): ?UploadedFile
    {
        $head = @file_get_contents($f->getPathname(), false, null, 0, 32);
        if (! $head || substr($head, 4, 4) !== 'ftyp' || ! in_array(strtolower(substr($head, 8, 4)), self::BRANDS, true)) { return null; }
        try {
            $im = new \Imagick();
            $im->setResourceLimit(\Imagick::RESOURCETYPE_AREA, 60_000_000);
            $im->readImage($f->getPathname() . '[0]');
            if ($im->getImageWidth() * $im->getImageHeight() > 40_000_000) { return null; }
            if (method_exists($im, 'autoOrient')) { $im->autoOrient(); }
            $alpha = $im->getImageAlphaChannel() && $im->getImageChannelRange(\Imagick::CHANNEL_ALPHA)['minima'] < \Imagick::getQuantum();
            $im->stripImage();
            if ($alpha) {
                $im->setImageFormat('png');
                $ext = 'png'; $mime = 'image/png';
            } else {
                $im->setImageBackgroundColor('white');
                $im = $im->mergeImageLayers(\Imagick::LAYERMETHOD_FLATTEN);
                $im->setImageFormat('jpeg'); $im->setImageCompressionQuality(88);
                $ext = 'jpg'; $mime = 'image/jpeg';
            }
            $tmp = tempnam(sys_get_temp_dir(), 'img') . '.' . $ext;
            file_put_contents($tmp, $im->getImageBlob());
            $im->clear();
            register_shutdown_function(fn () => @unlink($tmp));
            $name = (pathinfo($f->getClientOriginalName(), PATHINFO_FILENAME) ?: 'photo') . '.' . $ext;
            return new UploadedFile($tmp, $name, $mime, null, true);
        } catch (\Throwable $e) {
            return null; // not a picture we can read: the upload's own rules turn it away
        }
    }
}
