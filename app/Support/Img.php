<?php

namespace App\Support;

/** Gambar situs: memakai berkas buatan pengguna di public/images bila ada, selain itu placeholder. */
class Img
{
    private static array $cache = [];

    public static function url(string $name): string
    {
        return self::$cache[$name] ??= self::resolve($name);
    }

    private static function resolve(string $name): string
    {
        foreach (['png', 'jpg', 'jpeg', 'webp', 'svg'] as $ext) {
            $file = public_path("images/$name.$ext");

            if (is_file($file)) {
                return asset("images/$name.$ext").'?v='.filemtime($file);
            }
        }

        // Logo putih jatuh kembali ke logo biasa buatan pengguna sebelum placeholder.
        if ($name === 'logo-putih') {
            return self::url('logo');
        }

        return asset("images/placeholder/$name.svg");
    }
}
