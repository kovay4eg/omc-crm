<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function __construct(mixed $resource, private readonly bool $isOwnAccount = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'gender' => $this->when($this->isOwnAccount || $request->user()?->isAdminPro() === true, fn () => $this->gender),
            'is_admin_pro' => $this->isAdminPro(),
            'mail_access' => $this->canAccessAdminProMail(),
            'google_connected' => $this->hasGoogleConnection(),
            'google_account_email' => $this->google_email,
            'two_factor_enabled' => $this->hasTwoFactorEnabled(),
        ];
    }
}
