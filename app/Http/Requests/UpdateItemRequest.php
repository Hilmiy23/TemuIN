<?php

namespace App\Http\Requests;

class UpdateItemRequest extends StoreItemRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['type' => $this->route('item')->type]);
    }

    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['type']);

        return $rules;
    }
}
