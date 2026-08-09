<?php

namespace App\Services;

use App\Models\Tag;
use App\Models\User;

class TagService
{
    /**
     * Create a new tag
     */
    public function createTag(array $data, User $user): Tag
    {
        return Tag::create([
            'user_id' => $user->id,
            'name' => $data['name'],
            'color' => $data['color'] ?? '#3b82f6',
        ]);
    }

    /**
     * Update a tag
     */
    public function updateTag(Tag $tag, array $data): Tag
    {
        $tag->update($data);

        return $tag;
    }

    /**
     * Delete a tag
     */
    public function deleteTag(Tag $tag): void
    {
        $tag->delete();
    }
}
