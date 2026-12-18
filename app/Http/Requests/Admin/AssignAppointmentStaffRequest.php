<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignAppointmentStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessSpaAppointments() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'staff_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', User::ROLE_STAFF)
                    ->where('staff_department', User::DEPARTMENT_SPA)
                    ->where('is_active', true),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'staff_id.integer' => 'Nhân viên được chọn không hợp lệ.',
            'staff_id.exists' => 'Chỉ có thể phân công nhân viên Spa đang hoạt động.',
        ];
    }
}
