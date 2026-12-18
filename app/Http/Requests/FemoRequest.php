<?php

namespace App\Http\Requests;

use App\Enums\BloodType;
use App\Enums\EvaluationType;
use App\Enums\Laterality;
use App\Enums\WorkAptitude;
use App\Models\Cie;
use App\Rules\SignatureImage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FemoRequest extends FormRequest
{
    /**
     * Activities of section G, numbered as in the state form.
     *
     * @var list<int>
     */
    private const ACTIVITY_NUMBERS = [1, 2, 3, 4, 5, 6, 7];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Checkboxes are only sent when checked, with the value "on", so they are
     * validated with `sometimes` and `accepted`.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $yesNo = Rule::in(['yes', 'no']);
        $checkbox = ['sometimes', 'accepted'];
        $shortText = ['nullable', 'string', 'max:255'];
        $longText = ['nullable', 'string', 'max:5000'];
        $pastDate = ['nullable', 'date', 'before_or_equal:today'];
        $count = ['nullable', 'integer', 'min:0', 'max:99'];
        $activityKeys = implode(',', self::ACTIVITY_NUMBERS);

        return [
            // A. Establecimiento y usuario
            'institution' => $shortText,
            'establishment' => $shortText,
            'clinical_history_number' => ['nullable', 'string', 'max:50'],
            'file_number' => ['nullable', 'string', 'max:50'],
            'blood_type' => ['nullable', Rule::enum(BloodType::class)],
            'laterality' => ['nullable', Rule::enum(Laterality::class)],

            // B. Motivo de consulta
            'evaluation_type' => ['required', Rule::enum(EvaluationType::class)],
            'attended_at' => ['required', 'date', 'before_or_equal:today'],
            'admission_date' => $pastDate,
            'return_date' => ['exclude_unless:evaluation_type,'.EvaluationType::REFOUND->value, 'required', 'date'],
            'last_work_day' => ['exclude_unless:evaluation_type,'.EvaluationType::WITHDRAWAL->value, 'required', 'date'],
            'reason_observation' => $longText,

            // C. Antecedentes personales
            'clinical_history' => $longText,
            'family_history' => $longText,
            'authorizes_transfusions' => ['nullable', $yesNo],
            'hormonal_treatment' => ['nullable', $yesNo],
            'hormonal_treatment_description' => ['exclude_unless:hormonal_treatment,yes', ...$shortText],
            'last_menstruation_date' => $pastDate,
            'pregnancies' => $count,
            'births' => $count,
            'cesareans' => $count,
            'abortions' => $count,
            ...$this->reproductiveRules('gynecological'),
            ...$this->reproductiveRules('male_reproductive'),
            'substances' => ['nullable', 'array:tobacco,alcohol,other'],
            'substances.other.name' => $shortText,
            'substances.*.months' => ['nullable', 'integer', 'min:0', 'max:1200'],
            'substances.*.former' => $checkbox,
            'substances.*.abstinence_months' => ['nullable', 'integer', 'min:0', 'max:1200'],
            'substances.*.none' => $checkbox,
            'physical_activities' => ['nullable', 'array'],
            'physical_activities.*.name' => $shortText,
            'physical_activities.*.time' => $shortText,
            'medications' => ['nullable', 'array'],
            'medications.*.name' => $shortText,
            'medications.*.amount' => $shortText,
            'background_observation' => $longText,

            // D. Enfermedad actual · E. Constantes vitales · F. Examen físico
            'current_illness' => $longText,
            'temperature' => ['nullable', 'numeric', 'between:30,45'],
            'blood_pressure' => ['nullable', 'string', 'regex:/^\d{2,3}\/\d{2,3}$/'],
            'heart_rate' => ['nullable', 'integer', 'between:20,250'],
            'respiratory_rate' => ['nullable', 'integer', 'between:5,80'],
            'oxygen_saturation' => ['nullable', 'integer', 'between:50,100'],
            'weight' => ['required', 'numeric', 'between:1,400'],
            'height' => ['required', 'numeric', 'between:30,250'],
            'abdominal_perimeter' => ['nullable', 'numeric', 'between:20,250'],
            'physical_exam' => ['nullable', 'array'],
            'physical_exam.*' => $checkbox,
            'physical_exam_observation' => $longText,

            // G. Factores de riesgo
            'activities' => ['nullable', 'array:'.$activityKeys],
            'activities.*' => $shortText,
            'risks' => ['nullable', 'array'],
            'risks.*' => ['array:description,'.$activityKeys],
            'risks.*.description' => $shortText,
            ...collect(self::ACTIVITY_NUMBERS)
                ->mapWithKeys(fn (int $number): array => ["risks.*.{$number}" => $checkbox])
                ->all(),
            'preventive_measures' => ['nullable', 'array:'.$activityKeys],
            'preventive_measures.*' => $shortText,

            // H. Historia laboral · I. Actividades extralaborales
            'work_history' => ['nullable', 'array'],
            'work_history.*.workplace' => $shortText,
            'work_history.*.activities' => $shortText,
            'work_history.*.period' => ['nullable', Rule::in(['previous', 'current'])],
            'work_history.*.duration' => $shortText,
            'work_history.*.incident' => $checkbox,
            'work_history.*.accident' => $checkbox,
            'work_history.*.occupational_disease' => $checkbox,
            'work_history.*.qualified_by_iess' => ['nullable', $yesNo],
            'work_history.*.date' => $pastDate,
            'work_history.*.specification' => $shortText,
            'work_history.*.observations' => $shortText,
            'extra_activities' => ['nullable', 'array'],
            'extra_activities.*.type' => $shortText,
            'extra_activities.*.date' => $pastDate,
            'extra_activities.*.description' => $longText,

            // J. Exámenes · K. Diagnóstico
            'exams' => ['nullable', 'array'],
            'exams.*.name' => $shortText,
            'exams.*.date' => $pastDate,
            'exams.*.result' => $shortText,
            'exams_observation' => $longText,
            'diagnoses' => ['nullable', 'array', 'max:6'],
            'diagnoses.*.code' => ['nullable', 'string', Rule::exists(Cie::class, 'code')],
            'diagnoses.*.description' => $shortText,
            'diagnoses.*.type' => ['nullable', Rule::in(['pre', 'def'])],

            // L. Aptitud · M. Recomendaciones · N. Retiro · O. Profesional
            'aptitude' => ['required', Rule::enum(WorkAptitude::class)],
            'aptitude_observation' => $longText,
            'recommendations' => $longText,
            'withdrawal' => ['exclude_unless:evaluation_type,'.EvaluationType::WITHDRAWAL->value, 'nullable', 'array:performed,work_related,observation'],
            'withdrawal.performed' => ['nullable', $yesNo],
            'withdrawal.work_related' => ['nullable', $yesNo],
            'withdrawal.observation' => $longText,
            'professional_name' => $shortText,
            'professional_code' => ['nullable', 'string', 'max:50'],

            // P. Firma del trabajador: only stamped on the PDF, never saved.
            'worker_signature' => ['required', 'string', new SignatureImage],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'max' => [
                'string' => 'El campo :attribute no debe exceder los :max caracteres.',
                'array' => 'No se pueden registrar más de :max elementos en :attribute.',
                'numeric' => 'El campo :attribute no debe ser mayor que :max.',
            ],
            'min' => ['numeric' => 'El campo :attribute no debe ser menor que :min.'],
            'between' => ['numeric' => 'El campo :attribute debe estar entre :min y :max.'],
            'integer' => 'El campo :attribute debe ser un número entero.',
            'numeric' => 'El campo :attribute debe ser un número.',
            'date' => 'El campo :attribute no es una fecha válida.',
            'before_or_equal' => 'El campo :attribute no puede ser una fecha futura.',
            'accepted' => 'El valor marcado en :attribute no es válido.',
            'array' => 'El campo :attribute no tiene un formato válido.',
            'in' => 'El valor seleccionado en :attribute no es válido.',
            'exists' => 'El valor seleccionado en :attribute no existe.',
            'evaluation_type.enum' => 'El motivo de consulta seleccionado no es válido.',
            'aptitude.enum' => 'La aptitud médica seleccionada no es válida.',
            'blood_type.enum' => 'El grupo sanguíneo seleccionado no es válido.',
            'laterality.enum' => 'La lateralidad seleccionada no es válida.',

            'blood_pressure.regex' => 'La presión arterial debe tener el formato 120/80.',
            'diagnoses.*.code.exists' => 'Elige el diagnóstico de la lista CIE-10.',
            'evaluation_type.required' => 'Selecciona el motivo de consulta.',
            'aptitude.required' => 'Selecciona la aptitud médica.',
            'weight.required' => 'Ingresa el peso del empleado.',
            'height.required' => 'Ingresa la talla del empleado.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'institution' => 'institución del sistema',
            'establishment' => 'establecimiento / centro de trabajo',
            'clinical_history_number' => 'número de historia clínica',
            'file_number' => 'número de archivo',
            'blood_type' => 'grupo sanguíneo',
            'laterality' => 'lateralidad',

            'evaluation_type' => 'motivo de consulta',
            'attended_at' => 'fecha de atención',
            'admission_date' => 'fecha de ingreso al trabajo',
            'return_date' => 'fecha de reintegro',
            'last_work_day' => 'fecha del último día laboral',
            'reason_observation' => 'observación del motivo de consulta',

            'clinical_history' => 'antecedentes clínicos y quirúrgicos',
            'family_history' => 'antecedentes familiares',
            'authorizes_transfusions' => 'autorización de transfusiones',
            'hormonal_treatment' => 'tratamiento hormonal',
            'hormonal_treatment_description' => 'tratamiento hormonal (¿cuál?)',
            'last_menstruation_date' => 'fecha de la última menstruación',
            'pregnancies' => 'gestas',
            'births' => 'partos',
            'cesareans' => 'cesáreas',
            'abortions' => 'abortos',
            'gynecological.family_planning' => 'planificación familiar',
            'gynecological.family_planning_method' => 'método de planificación familiar',
            'gynecological.exams.*.name' => 'examen realizado',
            'gynecological.exams.*.years' => 'tiempo del examen (años)',
            'gynecological.exams.*.result' => 'resultado del examen',
            'male_reproductive.family_planning' => 'planificación familiar',
            'male_reproductive.family_planning_method' => 'método de planificación familiar',
            'male_reproductive.exams.*.name' => 'examen realizado',
            'male_reproductive.exams.*.years' => 'tiempo del examen (años)',
            'male_reproductive.exams.*.result' => 'resultado del examen',
            'substances' => 'consumo de sustancias',
            'substances.other.name' => 'otra sustancia',
            'substances.*.months' => 'tiempo de consumo',
            'substances.*.former' => 'ex consumidor',
            'substances.*.abstinence_months' => 'tiempo de abstinencia',
            'substances.*.none' => 'no consume',
            'physical_activities.*.name' => 'actividad física',
            'physical_activities.*.time' => 'tiempo de actividad física',
            'medications.*.name' => 'medicación',
            'medications.*.amount' => 'cantidad de medicación',
            'background_observation' => 'observación de antecedentes',

            'current_illness' => 'enfermedad o problema actual',
            'temperature' => 'temperatura',
            'blood_pressure' => 'presión arterial',
            'heart_rate' => 'frecuencia cardiaca',
            'respiratory_rate' => 'frecuencia respiratoria',
            'oxygen_saturation' => 'saturación de oxígeno',
            'weight' => 'peso',
            'height' => 'talla',
            'abdominal_perimeter' => 'perímetro abdominal',
            'physical_exam' => 'examen físico regional',
            'physical_exam.*' => 'examen físico regional',
            'physical_exam_observation' => 'observación del examen físico',

            'activities' => 'actividades',
            'activities.*' => 'actividad',
            'risks' => 'factores de riesgo',
            'risks.*' => 'factor de riesgo',
            'risks.*.description' => 'descripción del factor de riesgo',
            'preventive_measures' => 'medidas preventivas',
            'preventive_measures.*' => 'medida preventiva',

            'work_history.*.workplace' => 'centro de trabajo',
            'work_history.*.activities' => 'actividades que desempeñaba',
            'work_history.*.period' => 'trabajo anterior o actual',
            'work_history.*.duration' => 'tiempo de trabajo',
            'work_history.*.incident' => 'incidente',
            'work_history.*.accident' => 'accidente',
            'work_history.*.occupational_disease' => 'enfermedad profesional',
            'work_history.*.qualified_by_iess' => 'calificado por el IESS',
            'work_history.*.date' => 'fecha del evento laboral',
            'work_history.*.specification' => 'especificación',
            'work_history.*.observations' => 'observaciones del trabajo',
            'extra_activities.*.type' => 'tipo de actividad extralaboral',
            'extra_activities.*.date' => 'fecha de la actividad extralaboral',
            'extra_activities.*.description' => 'descripción de la actividad extralaboral',

            'exams' => 'exámenes',
            'exams.*.name' => 'nombre del examen',
            'exams.*.date' => 'fecha del examen',
            'exams.*.result' => 'resultado del examen',
            'exams_observation' => 'observaciones de los exámenes',
            'diagnoses' => 'diagnósticos',
            'diagnoses.*.code' => 'código CIE-10',
            'diagnoses.*.description' => 'descripción del diagnóstico',
            'diagnoses.*.type' => 'tipo de diagnóstico',

            'aptitude' => 'aptitud médica',
            'aptitude_observation' => 'observaciones de la aptitud',
            'recommendations' => 'recomendaciones y/o tratamiento',
            'withdrawal' => 'evaluación de retiro',
            'withdrawal.performed' => 'se realiza la evaluación de retiro',
            'withdrawal.work_related' => 'relación de la condición con el trabajo',
            'withdrawal.observation' => 'observación del retiro',
            'professional_name' => 'nombre del profesional',
            'professional_code' => 'código médico',
            'worker_signature' => 'firma del trabajador',
        ];
    }

    /**
     * Family planning and performed exams, shared by the gynecological and the
     * male reproductive background.
     *
     * @return array<string, array<mixed>>
     */
    private function reproductiveRules(string $prefix): array
    {
        return [
            $prefix => ['nullable', 'array:family_planning,family_planning_method,exams'],
            "{$prefix}.family_planning" => ['nullable', Rule::in(['yes', 'no', 'no_answer'])],
            "{$prefix}.family_planning_method" => ["exclude_unless:{$prefix}.family_planning,yes", 'nullable', 'string', 'max:255'],
            "{$prefix}.exams" => ['nullable', 'array'],
            "{$prefix}.exams.*.name" => ['nullable', 'string', 'max:255'],
            "{$prefix}.exams.*.years" => ['nullable', 'integer', 'min:0', 'max:99'],
            "{$prefix}.exams.*.result" => ['nullable', 'string', 'max:255'],
        ];
    }
}
