<?php

use App\Models\BlogMedia;
use Illuminate\Support\Facades\Artisan;

it('skips an image too large to decode in the memory PHP allows, instead of crashing', function () {
    $headerOfA30000PixelSquarePng = "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.pack('NN', 30000, 30000)."\x08\x06\x00\x00\x00".pack('N', 0);
    file_put_contents(public_path('oversized.png'), $headerOfA30000PixelSquarePng);
    $media = BlogMedia::create(['filename' => 'oversized.png', 'path' => 'oversized.png', 'mime_type' => 'image/png']);
    $memoryLimit = ini_set('memory_limit', '256M');

    try {
        expect(Artisan::call('blog:generate-responsive-images'))->toBe(0)
            ->and(Artisan::output())->toContain('Too large to resize in the memory PHP allows');
    } finally {
        ini_set('memory_limit', $memoryLimit);
        unlink(public_path('oversized.png'));
    }

    expect($media->fresh()->path_xlarge_webp)->toBeNull();
});

function generateResponsiveImagesFor(string $filename, string $mimeType, string $contents): BlogMedia
{
    file_put_contents(public_path($filename), $contents);
    $media = BlogMedia::create(['filename' => $filename, 'path' => $filename, 'mime_type' => $mimeType]);

    try {
        Artisan::call('blog:generate-responsive-images');
    } finally {
        unlink(public_path($filename));
    }

    return $media->fresh();
}

function widthsOfWebpCopies(BlogMedia $media): array
{
    return collect(['small', 'medium', 'large', 'xlarge'])->mapWithKeys(function ($size) use ($media) {
        $path = public_path($media->{"path_{$size}_webp"});
        $width = getimagesize($path)[0];
        unlink($path);

        return [$size => $width];
    })->all();
}

it('makes a webp copy at each size without enlarging the image', function () {
    ob_start();
    imagejpeg(imagecreatetruecolor(1500, 1000));

    expect(widthsOfWebpCopies(generateResponsiveImagesFor('responsive-test.jpg', 'image/jpeg', ob_get_clean())))
        ->toBe(['small' => 320, 'medium' => 768, 'large' => 1280, 'xlarge' => 1500]);
});

it('makes webp copies of a still gif narrower than the largest size', function () {
    ob_start();
    imagegif(imagecreate(500, 300));

    expect(widthsOfWebpCopies(generateResponsiveImagesFor('responsive-test.gif', 'image/gif', ob_get_clean())))
        ->toBe(['small' => 320, 'medium' => 500, 'large' => 500, 'xlarge' => 500]);
});

it('leaves an animated gif as it is, so posts keep showing the animation', function () {
    $header = "GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\xFF\xFF\xFF";
    $frame = "\x21\xF9\x04\x00\x0A\x00\x00\x00\x2C\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02\x44\x01\x00";

    $media = generateResponsiveImagesFor('responsive-animation-test.gif', 'image/gif', $header.$frame.$frame.';');

    expect($media->has_responsive_images)->toBeFalse()
        ->and($media->path_small_webp)->toBeNull();
});
