<?php

namespace App\Http\Requests\Sisat;

use App\Enums\DocumentStage;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Support\Boards\Board;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Rules of a "document" board: "advance" moves the document to its next
 * stage, "check" marks or unmarks a minimum content and "version" uploads a
 * new version. Each activity extends it in
 * App\Http\Requests\Sisat\{Module}\{Activity}.
 */
class DocumentBoardRules implements SisatRules
{
    public function rules(Request $request, Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $rules = ['step' => ['required', 'string', Rule::in(['advance', 'check', 'version']), 'bail']];

        if ($request->input('step') === 'advance') {
            $rules['from'] = ['required', Rule::enum(DocumentStage::class)];
        }

        if ($request->input('step') === 'check') {
            $rules['content'] = ['required', Rule::in(array_keys(Board::config($activity, 'document')['checklist']))];
            $rules['checked'] = ['required', 'boolean'];
        }

        if ($request->input('step') === 'version') {
            $rules['name'] = ['required', 'string', 'max:160'];
            $rules['notes'] = ['nullable', 'string', 'max:1000'];
            $rules['document'] = ['required', 'file', 'mimetypes:application/pdf', 'max:4096'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from.*' => 'La etapa del documento no es válida.',
            'content.*' => 'El contenido seleccionado no es válido.',
            'checked.*' => 'Indica si el contenido se marca o se desmarca.',
            'name.required' => 'El nombre del documento es obligatorio.',
            'name.max' => 'El nombre del documento no debe exceder los :max caracteres.',
            'notes.max' => 'Los cambios no deben exceder los :max caracteres.',
            'document.required' => 'Selecciona el archivo del documento.',
            'document.file' => 'El documento debe ser un archivo.',
            'document.mimetypes' => 'El documento debe ser un PDF.',
            'document.max' => 'El documento no debe pesar más de 4 MB.',
        ];
    }
}
