<?php

namespace App\Http\Controllers;

use App\Models\ContactImport;
use App\Models\Tag;
use App\Services\ContactReader;
use App\Services\ContactService;
use App\Support\NigerianPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Adding many contacts: read them, let the user check, then save.
 */
class ContactImportController extends Controller
{
    /** Broken numbers offered for fixing; a longer list needs fixing at its source. */
    private const FIXABLE = 50;

    public function __construct(private ContactService $contacts) {}

    public function store(Request $request, ContactReader $reader): RedirectResponse
    {
        $data = $request->validate([
            'source' => ['required', 'in:paste,file,phone'],
            'numbers' => ['required_if:source,paste', 'nullable', 'string', 'max:1000000'],
            'file' => ['required_if:source,file', 'nullable', 'file', 'extensions:csv,txt,xlsx', 'max:5120'],
            'contacts' => ['required_if:source,phone', 'nullable', 'array', 'max:5000'],
            'contacts.*.name' => ['nullable', 'string'],
            'contacts.*.tel' => ['nullable', 'array', 'max:20'],
            'contacts.*.tel.*' => ['string', 'max:60'],
            'tag_id' => ['nullable', $this->ownGroup($request)],
        ], [
            'numbers.required_if' => 'Paste some numbers first.',
            'file.extensions' => 'Choose a CSV or Excel (.xlsx) file.',
            'file.max' => 'That file is too big. The most is 5 MB.',
        ]);

        try {
            $read = match ($data['source']) {
                'paste' => $reader->fromText($data['numbers']),
                'file' => $reader->fromFile($request->file('file')),
                'phone' => $reader->fromPhoneBook($data['contacts']),
            };
        } catch (\Exception $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        if ($read['people'] === [] && $read['problems'] === []) {
            throw ValidationException::withMessages([$data['source'] === 'file' ? 'file' : 'numbers' => 'We could not find any phone numbers there.']);
        }

        if (count($read['people']) > ContactReader::MAX_ROWS) {
            throw ValidationException::withMessages(['numbers' => 'Add at most '.number_format(ContactReader::MAX_ROWS).' numbers at a time.']);
        }

        ContactImport::updateOrCreate(['user_id' => $request->user()->id], $read + ['source' => $data['source'], 'tag_id' => $data['tag_id'] ?? null]);

        return redirect()->route('subscribers.import.show');
    }

    public function show(Request $request)
    {
        $user = $request->user();
        $import = ContactImport::where('user_id', $user->id)->first();

        if (! $import) {
            return redirect()->route('subscribers.index');
        }

        $existing = count($this->contacts->existing($user, array_map('strval', array_keys($import->people))));

        return Inertia::render('Contacts/Import', [
            'source' => $import->source,
            'ready' => count($import->people) - $existing,
            'existing' => $existing,
            'repeats' => $import->repeats,
            'problems' => array_slice($import->problems, 0, self::FIXABLE),
            'problemCount' => count($import->problems),
            'groups' => $user->tags()->orderBy('name')->get(['id', 'name', 'color']),
            'groupId' => $import->tag_id,
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $user = $request->user();
        $import = ContactImport::where('user_id', $user->id)->first();

        if (! $import) {
            return redirect()->route('subscribers.index');
        }

        $data = $request->validate([
            'tag_id' => ['nullable', $this->ownGroup($request)],
            'new_group' => ['nullable', 'string', 'max:50'],
            'fixes' => ['nullable', 'array'],
            'fixes.*' => ['nullable', 'string', 'max:60'],
        ]);

        $people = $import->people;

        foreach ($data['fixes'] ?? [] as $i => $value) {
            $problem = $import->problems[$i] ?? null;

            // Left alone or cleared: leave that person out.
            if (! $problem || blank($value) || $value === $problem['raw']) {
                continue;
            }

            $phone = NigerianPhone::normalise($value)
                ?? throw ValidationException::withMessages(["fixes.{$i}" => 'Still not right. Fix it, or clear it to leave it out.']);
            $people[$phone] = ($people[$phone] ?? '') ?: $problem['name'];
        }

        $group = filled($data['new_group'] ?? null)
            ? Tag::firstOrCreate(['user_id' => $user->id, 'name' => trim($data['new_group'])], ['color' => '#1B66C9'])
            : Tag::find($data['tag_id'] ?? null);

        $added = $this->contacts->save($user, $people, $group);
        $import->delete();

        return redirect()->to($group ? route('tags.show', $group) : route('subscribers.index'))
            ->with('success', $added === 1 ? '1 contact saved.' : number_format($added).' contacts saved.');
    }

    private function ownGroup(Request $request)
    {
        return Rule::exists('tags', 'id')->where('user_id', $request->user()->id);
    }
}
