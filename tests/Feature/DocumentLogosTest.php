<?php

use App\Models\Company;
use App\Support\DocumentLogos;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->company = createRoleCompany('Acme');
});

function setCompanyLogo(Company $company, ?string $content): void
{
    if ($content !== null) {
        storage()->put('logos/acme', $content);
    }

    $company->metadata()->create(['key' => Company::LOGO_KEY, 'value' => ['filename' => 'acme', 'filepath' => 'logos/acme', 'sha256' => 'x']]);
}

function documentHeader(Company $company): string
{
    return view('documents.partials.header', ['title' => 'Certificado', 'company' => $company])->render();
}

test('the header has our logo, and the one of the company when it has one', function () {
    expect(substr_count(documentHeader($this->company), '<img'))->toBe(1);

    setCompanyLogo($this->company, file_get_contents(public_path('images/logo.jpeg')));

    expect(substr_count($html = documentHeader($this->company), '<img'))->toBe(2)
        ->and($html)->toContain('alt="SEGSA"')->toContain('alt="Acme"')->toContain('Certificado')
        ->and(Pdf::loadHTML($html)->output())->toStartWith('%PDF');
});

test('a missing or damaged logo of the company does not stop the document', function (?string $content) {
    setCompanyLogo($this->company, $content);

    expect(substr_count(documentHeader($this->company), '<img'))->toBe(1);
})->with(['missing' => [null], 'damaged' => ['not an image']]);

test('png and webp logos are printed, on white and with a reduced size', function (string $format) {
    $image = imagecreatetruecolor(1200, 600);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    ob_start();
    "image{$format}"($image);
    setCompanyLogo($this->company, ob_get_clean());

    $logo = DocumentLogos::company($this->company, 90, 30);
    $jpeg = imagecreatefromstring(base64_decode(str_replace('data:image/jpeg;base64,', '', $logo['src'])));

    expect($logo)->toMatchArray(['width' => 60.0, 'height' => 30.0])
        ->and([imagesx($jpeg), imagesy($jpeg)])->toBe([400, 200])
        ->and(imagecolorat($jpeg, 200, 100))->toBe(0xFFFFFF);
})->with(['png', 'webp']);

test('the height of the employee in the femo does not change the size of the logo', function () {
    expect(view('documents.partials.header', ['title' => 'FEMO', 'height' => 175])->render())
        ->toContain('height: 34pt')->not->toContain('height: 90pt');
});

test('the logo keeps its proportions inside the space it has', function () {
    expect(DocumentLogos::segsa(90, 30))->toMatchArray(['width' => 30.0, 'height' => 30.0]);
});

test('every template compiles and none points to a logo that does not exist', function () {
    foreach (File::allFiles(resource_path('views/documents')) as $file) {
        expect($file->getContents())->not->toContain('sisag-logo');
        Blade::compileString($file->getContents());
    }
});
