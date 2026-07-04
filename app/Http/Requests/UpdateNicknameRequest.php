<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates POST /edit-nickname (PlayerController::updateNickname()).
 */
class UpdateNicknameRequest extends FormRequest
{
    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'nickname' => 'required|string|max:20|min:1',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nickname.required' => 'กรุณาใส่ชื่อเล่น',
            'nickname.max' => 'ชื่อเล่นต้องไม่เกิน 20 ตัวอักษร',
            'nickname.min' => 'ชื่อเล่นต้องมีอย่างน้อย 1 ตัวอักษร',
        ];
    }
}
