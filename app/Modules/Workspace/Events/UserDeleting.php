<?php

namespace App\Modules\Workspace\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired before a user (and via foreign keys everything personal) is deleted.
 * Modules that keep files or data without a foreign key clean up here.
 */
final class UserDeleting
{
    use Dispatchable;

    public function __construct(public readonly User $user) {}
}
