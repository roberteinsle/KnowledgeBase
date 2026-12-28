<?php

namespace App\Core\Activity;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

final class ActivityLogger
{
    /** Keys whose values are never written to the log. */
    private const MASKED = ['token', 'secret', 'password', 'totp_secret', 'totp_recovery_codes', 'content', 'text_content', 'credential', 'privacy_policy', 'terms_of_use'];

    /** Personal data in entries about a user, removed when the account is deleted. */
    private const PERSONAL = ['name', 'email'];

    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(string $action, ?Model $subject = null, array $properties = [], ?int $userId = null): Activity
    {
        return Activity::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $this->mask($properties) ?: null,
        ]);
    }

    /**
     * Removes name and e-mail address of a deleted account from its entries.
     * The entries themselves stay (what happened when), without the person.
     */
    public function forgetPerson(User $user): void
    {
        Activity::query()
            ->where('subject_type', $user->getMorphClass())
            ->where('subject_id', $user->getKey())
            ->whereNotNull('properties')
            ->eachById(function (Activity $entry) {
                $entry->properties = Arr::except($entry->properties ?? [], self::PERSONAL) ?: null;
                $entry->save();
            });
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    private function mask(array $properties): array
    {
        foreach ($properties as $key => $value) {
            if (in_array($key, self::MASKED, true)) {
                $properties[$key] = '***';
            } elseif (is_array($value)) {
                $properties[$key] = $this->mask($value);
            }
        }

        return $properties;
    }
}
