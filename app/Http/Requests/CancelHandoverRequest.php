<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelHandoverRequest extends FormRequest
{
    protected $errorBag = 'handover';

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:500']];
    }

    public function attributes(): array
    {
        return ['reason' => 'alasan pembatalan'];
    }
}
