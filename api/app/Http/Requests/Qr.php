<?php

namespace App\Http\Requests;

use App\Http\Requests\Template;

class Qr extends Template
{
    public function rules(): array
    {
        $routeName = $this->route()->getName();
        $rules = [
            'size' => 'nullable|integer',
            'margin' => 'nullable|integer',
        ];

        if ($routeName === 'obra.qr') {
            $rules['cui'] = 'required|integer';
        } elseif ($routeName === 'qr.general') {
            $rules['url'] = 'required|url';
        }

        return $rules;
    }

    public function messages()
    {
        return[
            'cui.exists' => 'CUI proporcionado no existe',
            'size.integer'=> 'El tamaño debe ser entero',
            'size.required' => 'El tamaño es requerido',
            'margin.integer'=> 'El margen debe ser entero',
            'margin.required' => 'El margen es requerido',
        ];
    }

    protected function passedValidation()
    {
        if ($this->route()->getName() === 'obra.qr') {
            $this->merge([
                'url' => 'https://ofi5.mef.gob.pe/inviertews/Repseguim/ResumF12B?codigo=' . $this->input('cui'),
            ]);
        }
    }
}