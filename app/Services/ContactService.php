<?php

namespace App\Services;

use App\Models\Subscriber;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ContactService
{
    /** The user's contact with this number, however it was saved in the past. */
    public function find(User $user, string $phone): ?Subscriber
    {
        return $user->subscribers()->whereIn('phone_number', self::variants($phone))->first();
    }

    /**
     * Which of these numbers are already contacts.
     *
     * @param  string[]  $phones
     * @return array<string, int> phone => contact id
     */
    public function existing(User $user, array $phones): array
    {
        $found = [];

        foreach (array_chunk($phones, 500) as $chunk) {
            $user->subscribers()->whereIn('phone_number', array_merge(...array_map(self::variants(...), $chunk)))
                ->toBase()->get(['id', 'phone_number'])
                ->each(function ($row) use (&$found) {
                    $found[formatPhoneNumber($row->phone_number)] = $row->id;
                });
        }

        return $found;
    }

    /**
     * Save new people and put everyone listed in the group.
     *
     * @param  array<string, string>  $people  phone => name
     * @return int how many were new
     */
    public function save(User $user, array $people, ?Tag $group): int
    {
        return DB::transaction(function () use ($user, $people, $group) {
            $phones = array_map('strval', array_keys($people));
            $new = array_diff($phones, array_map('strval', array_keys($this->existing($user, $phones))));
            $added = 0;

            foreach (array_chunk($new, 500) as $chunk) {
                $added += Subscriber::insertOrIgnore(array_map(fn ($phone) => [
                    'user_id' => $user->id, 'phone_number' => $phone, 'name' => $people[$phone] ?: null,
                    'created_at' => now(), 'updated_at' => now(),
                ], $chunk));
            }

            if ($group) {
                foreach (array_chunk(array_values($this->existing($user, $phones)), 500) as $ids) {
                    $group->subscribers()->syncWithoutDetaching($ids);
                }
            }

            return $added;
        });
    }

    /** @return string[] */
    private static function variants(string $phone): array
    {
        $international = formatPhoneNumber($phone, false);

        return [$phone, $international, "+{$international}"];
    }
}
