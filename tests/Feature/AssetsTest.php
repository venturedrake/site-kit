<?php

use Illuminate\Support\Facades\File;

test('the assets command cuts the icon set and the default sharing image', function () {
    File::delete([public_path('favicon.ico'), public_path('site-kit/icon-512.png'), public_path('site-kit/share-default.png')]);
    config(['site-kit.brand.icon' => 'brand-icon.png']);

    $this->artisan('site-kit:assets')->assertSuccessful();

    $ico = unpack('vreserved/vtype/vcount', File::get(public_path('favicon.ico')));

    expect($ico)->toBe(['reserved' => 0, 'type' => 1, 'count' => 3])
        ->and(getimagesize(public_path('site-kit/icon-512.png'))[0])->toBe(512)
        ->and(getimagesize(public_path('site-kit/apple-touch-icon.png'))[0])->toBe(180)
        ->and(array_slice(getimagesize(public_path('site-kit/share-default.png')), 0, 2))->toBe([1200, 630]);
});

test('the assets command explains itself when no source icon is configured', function () {
    $this->artisan('site-kit:assets')
        ->expectsOutputToContain('site-kit.brand.icon')
        ->assertFailed();
});
