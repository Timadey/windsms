<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactGroupRequest;
use App\Models\Subscriber;
use App\Models\Tag;
use App\Support\Search;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Contact groups are called tags in the code and tables.
 */
class TagController extends Controller
{
    /** Everyone, on the same page as a group. */
    public function all(Request $request)
    {
        $user = $request->user();

        return $this->page($request, $user->subscribers(), $user->subscribers()->where('created_at', '>=', now()->subWeek())->count(), null);
    }

    public function show(Request $request, Tag $tag)
    {
        abort_unless($tag->user_id === $request->user()->id, 403);

        return $this->page($request, $tag->subscribers(), $tag->subscribers()->wherePivot('created_at', '>=', now()->subWeek())->count(), $tag);
    }

    public function store(ContactGroupRequest $request)
    {
        $tag = $request->user()->tags()->create($request->validated());

        return redirect()->route('tags.show', $tag);
    }

    public function update(ContactGroupRequest $request, Tag $tag)
    {
        abort_unless($tag->user_id === $request->user()->id, 403);

        $tag->update($request->validated());

        return back()->with('success', 'Group saved.');
    }

    public function destroy(Request $request, Tag $tag)
    {
        abort_unless($tag->user_id === $request->user()->id, 403);

        $waiting = $request->user()->campaigns()->whereIn('status', ['scheduled', 'paused'])->whereJsonContains('tag_ids', $tag->id)->value('name');

        if ($waiting) {
            return back()->with('error', "“{$waiting}” still has to be sent to this group, so it cannot be deleted yet.");
        }

        $tag->delete();

        return redirect()->route('subscribers.index')->with('success', 'Group deleted. The people in it are still in your contacts.');
    }

    /** Take one person out of the group, keeping them as a contact. */
    public function remove(Request $request, Tag $tag, Subscriber $subscriber)
    {
        abort_unless($tag->user_id === $request->user()->id, 403);

        $tag->subscribers()->detach($subscriber->id);

        return back()->with('success', 'Removed from the group.');
    }

    /** One page of people, for any list of contacts. */
    public static function people($contacts, string $search)
    {
        $digits = preg_replace('/\D/', '', $search);
        $number = preg_replace('/^(234|0)/', '', $digits);
        // A lone 0 is the start of every number, but not when it is part of a name.
        $byNumber = $number !== '' || ($digits !== '' && $digits === $search);

        return $contacts->with('tags:id')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => Search::contains($q, 'subscribers.name', $search)
                // Typed with spaces or +234, saved without.
                ->when($byNumber, fn ($q) => $q->orWhereLike('phone_number', "%{$number}%"))))
            ->orderByRaw("CASE WHEN subscribers.name IS NULL OR subscribers.name = '' THEN 1 ELSE 0 END")
            ->orderBy('subscribers.name')
            ->orderBy('subscribers.id')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (Subscriber $person) => [
                'id' => $person->id,
                'name' => $person->name,
                'phone' => formatPhoneNumber($person->phone_number),
                'tag_ids' => $person->tags->pluck('id'),
            ]);
    }

    private function page(Request $request, $contacts, int $addedThisWeek, ?Tag $tag)
    {
        $search = $request->string('search')->trim()->substr(0, 100)->value();

        return Inertia::render('Contacts/Group', [
            'group' => $tag?->only(['id', 'name', 'color']),
            'total' => (clone $contacts)->count(),
            'addedThisWeek' => $addedThisWeek,
            'search' => $search,
            'people' => self::people($contacts, $search),
            'groups' => $request->user()->tags()->orderBy('name')->get(['id', 'name', 'color']),
        ]);
    }
}
