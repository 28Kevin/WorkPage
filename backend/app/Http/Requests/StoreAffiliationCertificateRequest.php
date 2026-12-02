<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAffiliationCertificateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Expedicion: va arriba (ciudad y fecha) y al pie (fecha y hora).
            'city' => ['required', 'string', 'max:80'],
            'issue_date' => ['required', 'date'],
            'issue_time' => ['required', 'date_format:H:i:s,H:i'],

            'arl_name' => ['required', 'string', 'max:150'],
            'company_name' => ['required', 'string', 'max:150'],

            'work_center' => ['required', 'string', 'max:120'],
            'risk_class' => ['required', 'integer', 'between:1,5'],
            'contribution_rate' => ['required', 'numeric', 'min:0', 'max:100'],

            'document_type' => ['nullable', 'string', 'in:C,CE,PA,TI,PPT'],
            'document_number' => ['required', 'string', 'max:20', 'regex:/^[0-9]+$/'],
            'full_name' => ['required', 'string', 'min:5', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'contributor_type' => ['required', 'string', 'max:40'],
            'status' => ['required', 'string', 'max:40'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'city' => 'ciudad',
            'issue_date' => 'fecha de expedición',
            'issue_time' => 'hora de expedición',
            'arl_name' => 'ARL',
            'company_name' => 'empresa',
            'work_center' => 'centro de trabajo',
            'risk_class' => 'clase de riesgo',
            'contribution_rate' => 'porcentaje de cotización',
            'document_type' => 'tipo de documento',
            'document_number' => 'número de identificación',
            'full_name' => 'nombre',
            'start_date' => 'fecha de inicio de afiliación',
            'end_date' => 'fecha fin de afiliación',
            'contributor_type' => 'tipo de cotizante',
            'status' => 'estado',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'document_number.regex' => 'El número de identificación debe contener solo dígitos.',
            'end_date.after_or_equal' => 'La fecha fin no puede ser anterior a la de inicio.',
        ];
    }
}
