<?php

use App\Enums\RiskLevel;
use App\Models\Ciiu;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');

    $ciiu = Ciiu::firstOrCreate(
        ['code' => 'A0111'],
        ['description' => 'Cultivo', 'level' => RiskLevel::LOW],
    );

    $this->company = Company::forceCreate([
        'name' => 'Alfa',
        'slug' => 'alfa',
        'ruc' => '1790012345001',
        'ciiu_id' => $ciiu->id,
    ]);

    $this->actingAs(User::factory()->superAdmin()->create());
});

/**
 * A real PNG (1×1 pixel) built from its bytes, so the tests do not need the
 * GD extension. The extra bytes after the image change its content and size.
 */
function fakePng(int $extraBytes = 0): UploadedFile
{
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');

    return UploadedFile::fake()->createWithContent('logo.png', $png.str_repeat("\0", $extraBytes));
}

test('the info page has no logo url until one is uploaded', function () {
    $this->get(route('info.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('info')->where('logo_url', null));
});

test('uploading a logo stores it and replaces the previous one', function () {
    foreach ([100, 200] as $extraBytes) {
        $this->post(route('info.logo'), ['logo' => fakePng($extraBytes)])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('info.show'));
    }

    expect($this->company->metadata()->count())->toBe(1);

    $logo = $this->company->logo;
    expect($logo['filename'])->toBe('logo.png');
    Storage::disk('local')->assertExists($logo['filepath']);

    $this->get(route('info.show'))
        ->assertInertia(fn (Assert $page) => $page->where(
            'logo_url',
            fn ($url) => str_contains($url, $logo['filepath']),
        ));
});

test('invalid logos are rejected', function (?UploadedFile $logo) {
    $this->post(route('info.logo'), ['logo' => $logo])->assertSessionHasErrors('logo');

    expect($this->company->metadata()->count())->toBe(0);
})->with([
    'missing' => fn () => null,
    'not an image' => fn () => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'),
    'svg' => fn () => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
    'too large' => fn () => fakePng(3000 * 1024),
]);
