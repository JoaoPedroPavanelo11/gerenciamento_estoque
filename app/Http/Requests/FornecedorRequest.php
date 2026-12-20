<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FornecedorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Aceita o CNPJ com ou sem pontuação, mas guarda só os números
    protected function prepareForValidation(): void
    {
        if ($this->filled('cnpj')) {
            $this->merge(['cnpj' => preg_replace('/\D/', '', (string) $this->input('cnpj'))]);
        }
    }

    public function rules(): array
    {
        return [
            'nome' => [
                'required',
                'string',
                'max:120',
                Rule::unique('fornecedores')
                    ->where('usuario_id', $this->user()->id)
                    ->ignore($this->route('id')),
            ],
            'cnpj' => 'nullable|digits:14',
            'telefone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome do fornecedor.',
            'nome.max' => 'O nome pode ter no máximo 120 caracteres.',
            'nome.unique' => 'Você já tem um fornecedor com esse nome.',
            'cnpj.digits' => 'O CNPJ precisa ter 14 números.',
            'telefone.max' => 'O telefone pode ter no máximo 20 caracteres.',
            'email.email' => 'Informe um e-mail válido.',
        ];
    }
}
