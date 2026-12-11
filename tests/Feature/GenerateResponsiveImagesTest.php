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
