<?php

use App\Rules\EcuadorianIdCard;
use Illuminate\Support\Facades\Validator;

function idCardPasses(mixed $value): bool
{
    return Validator::make(['id_card' => $value], ['id_card' => [new EcuadorianIdCard]])->passes();
}

test('a well-formed ecuadorian id card passes', function (string $idCard) {
    expect(idCardPasses($idCard))->toBeTrue();
})->with([
    'pichincha' => '1710034065',
    'guayas' => '0926687856',
    'abroad' => '3050000003',
]);

test('a malformed id card fails with a message', function (mixed $idCard) {
    $validator = Validator::make(['id_card' => $idCard], ['id_card' => [new EcuadorianIdCard]]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('id_card'))->toBe('La cédula no es válida.');
})->with([
    'wrong check digit' => '1710034066',
    'nine digits' => '171003406',
    'letters' => '17100340AB',
    'province 25' => '2510034065',
    'province 00' => '0010034065',
    'third digit 6' => '1760034065',
    'not a string' => [1710034065],
]);

test('every id card passes in the local environment', function () {
    app()->detectEnvironment(fn () => 'local');

    expect(idCardPasses('0000000000'))->toBeTrue();
});
