<?php

namespace App\Http\Requests;

use App\Http\Requests\Template;

class QrGeneral extends Template
{
    public function rules(): array
    {
        return [
            'url' => 'required|url:http,https'
        ];
    }
}