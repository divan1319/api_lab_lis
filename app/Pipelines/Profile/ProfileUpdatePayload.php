<?php

namespace App\Pipelines\Profile;

use App\Models\User;

class ProfileUpdatePayload
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public User $user,
        public array $data,
        public mixed $result = null
    ) {}
}
