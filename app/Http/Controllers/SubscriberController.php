<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\Subscriber;
use App\Models\Tag;
use App\Services\ContactService;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Contacts are called subscribers in the code and tables.
 */
class SubscriberController extends Controller
{
    public function __construct(private ContactService $contacts) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $search = $request->string('search')->trim()->substr(0, 100)->value();

        return Inertia::render('Contacts/Index', [
            'total' => $user->subscribers()->count(),
            'groups' => $user->tags()->withCount('subscribers')->orderByDesc('subscribers_count')->orderBy('name')->get()
                ->map(fn (Tag $tag) => $tag->only(['id', 'name', 'color']) + ['count' => $tag->subscribers_count]),
            'search' => $search,
            'people' => $search === '' ? null : TagController::people($user->subscribers(), $search),
        ]);
    }

    public function store(ContactRequest $request)
    {
        $data = $request->validated();
        $existing = $this->contacts->find($request->user(), $data['phone_number']);
        $contact = $existing ?? $request->user()->subscribers()->create(['phone_number' => $data['phone_number'], 'name' => $data['name'] ?? null]);

        if ($existing && ! $existing->name && filled($data['name'] ?? null)) {
            $existing->update(['name' => $data['name']]);
        }

        $contact->tags()->syncWithoutDetaching($data['tag_ids'] ?? []);

        return back()->with('success', $existing
            ? 'That number is already in your contacts'.($existing->name ? " as {$existing->name}." : '.')
            : 'Contact saved.');
    }

    public function update(ContactRequest $request, Subscriber $subscriber)
    {
        abort_unless($subscriber->user_id === $request->user()->id, 403);

        $data = $request->validated();
        $other = $this->contacts->find($request->user(), $data['phone_number']);

        if ($other && $other->isNot($subscriber)) {
            return back()->withErrors(['phone_number' => 'You already have this number'.($other->name ? " as {$other->name}." : '.')]);
        }

        $subscriber->update(['phone_number' => $data['phone_number'], 'name' => $data['name'] ?? null]);

        if (array_key_exists('tag_ids', $data)) {
            $subscriber->tags()->sync($data['tag_ids'] ?? []);
        }

        return back()->with('success', 'Contact saved.');
    }

    public function destroy(Request $request, Subscriber $subscriber)
    {
        abort_unless($subscriber->user_id === $request->user()->id, 403);

        $subscriber->delete();

        return back()->with('success', 'Contact deleted.');
    }
}
