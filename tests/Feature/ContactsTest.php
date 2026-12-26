<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\ContactImport;
use App\Models\Subscriber;
use App\Models\Tag;
use App\Models\User;
use App\Services\ContactReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class ContactsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->user = User::factory()->create());
    }

    private function contact(string $phone, ?string $name = null): Subscriber
    {
        return Subscriber::factory()->create(['user_id' => $this->user->id, 'phone_number' => $phone, 'name' => $name]);
    }

    private function csv(string $text): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('list.csv', $text);
    }

    public function test_a_pasted_list_is_checked_fixed_and_saved(): void
    {
        $this->contact('2348031110002', 'Saved long ago');
        $group = Tag::factory()->create(['user_id' => $this->user->id, 'name' => 'VIP']);
        $paste = "Customers\n1. Ada Okafor - 0803 111 0001\nTunde: +234 803 111 0002\n08031110003, 08031110004\n0803 111 0001\nNgozi 0803 123 456\n+44 7700 900123\n";

        $this->post(route('subscribers.import.store'), ['source' => 'paste', 'numbers' => $paste, 'tag_id' => $group->id])->assertRedirect(route('subscribers.import.show'));
        $this->get(route('subscribers.import.show'))->assertInertia(fn ($page) => $page
            ->where('ready', 3)->where('existing', 1)->where('repeats', 1)->where('problemCount', 2)->where('groupId', $group->id)
            ->where('problems.0', ['raw' => '0803 123 456', 'name' => 'Ngozi', 'problem' => 'too_short'])
            ->where('problems.1.problem', 'foreign'));
        $this->assertSame(1, Subscriber::count(), 'nothing is saved before it is checked');

        $this->put(route('subscribers.import.save'), ['tag_id' => $group->id, 'fixes' => ['0803 123 45']])->assertSessionHasErrors('fixes.0');
        $this->put(route('subscribers.import.save'), ['tag_id' => $group->id, 'fixes' => ['0803 123 4567', '+44 7700 900123']])->assertRedirect(route('tags.show', $group));

        $this->assertSame(['Ada Okafor', 'Ngozi', 'Saved long ago'], $group->subscribers()->whereNotNull('name')->orderBy('name')->pluck('name')->all());
        $this->assertSame(5, $group->subscribers()->count());
        $this->assertSame(5, Subscriber::count());
        $this->assertSame(0, ContactImport::count());
    }

    public function test_spreadsheets_are_read_with_or_without_headings(): void
    {
        $read = fn ($file) => (new ContactReader)->fromFile($file)['people'];

        $this->assertSame(['08031110001' => 'Ada Okafor', '08031110002' => 'Bola Ade'],
            $read($this->csv("S/N;First Name;Last Name;Phone\n1;Ada;Okafor;0803 111 0001\n2;Bola;Ade;2348031110002\n")));
        $this->assertSame(['08031110001' => 'Ada', '08031110002' => ''], $read($this->csv("Ada,08031110001\n,08031110002\n")));

        $path = tempnam(sys_get_temp_dir(), 'contacts').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(['Name', 'GSM']));
        $writer->addRow(Row::fromValues(['Ọlá Bísí', 8031110003]));
        $writer->addRow(Row::fromValues(['Chidi', '0803-111-0004']));
        $writer->close();

        $this->assertSame(['08031110003' => 'Ọlá Bísí', '08031110004' => 'Chidi'], $read(new UploadedFile($path, 'list.xlsx', test: true)));
        unlink($path);
    }

    public function test_unusable_files_are_refused_with_a_reason(): void
    {
        foreach ([$this->csv("Name,Town\nAda,Ibadan\n"), UploadedFile::fake()->createWithContent('list.xlsx', 'not excel'), UploadedFile::fake()->create('list.pdf', 5)] as $file) {
            $this->post(route('subscribers.import.store'), ['source' => 'file', 'file' => $file])->assertSessionHasErrors('file');
        }

        $this->post(route('subscribers.import.store'), ['source' => 'paste', 'numbers' => 'hello'])->assertSessionHasErrors('numbers');
        $this->assertSame(0, ContactImport::count());
    }

    public function test_people_picked_from_a_phone_book(): void
    {
        $this->post(route('subscribers.import.store'), ['source' => 'phone', 'contacts' => [
            ['name' => 'Ada', 'tel' => ['+234 803 111 0001', '08031110001']],
            ['name' => 'Aunty UK', 'tel' => ['+44 7700 900123']],
            ['name' => 'No number', 'tel' => []],
        ]])->assertSessionHasNoErrors();

        $this->get(route('subscribers.import.show'))->assertInertia(fn ($page) => $page->where('ready', 1)->where('repeats', 0)->where('problemCount', 1));
        $this->put(route('subscribers.import.save'), ['new_group' => 'Family'])->assertSessionHasNoErrors();
        $this->assertSame('Ada', Tag::where('name', 'Family')->sole()->subscribers()->sole()->name);
    }

    public function test_one_person_can_be_added_edited_and_removed(): void
    {
        $group = Tag::factory()->create(['user_id' => $this->user->id]);
        $this->post(route('subscribers.store'), ['name' => 'Ada', 'phone_number' => '+234 803 111 0001', 'tag_ids' => [$group->id]])->assertSessionHasNoErrors();
        $ada = Subscriber::sole();
        $this->assertSame('08031110001', $ada->phone_number);

        $this->post(route('subscribers.store'), ['name' => 'Someone else', 'phone_number' => '08031110001'])->assertSessionHas('success', 'That number is already in your contacts as Ada.');
        $this->post(route('subscribers.store'), ['phone_number' => '123'])->assertSessionHasErrors('phone_number');

        $bola = $this->contact('08031110002', 'Bola');
        $this->put(route('subscribers.update', $bola), ['phone_number' => '08031110001'])->assertSessionHasErrors('phone_number');
        $this->put(route('subscribers.update', $bola), ['name' => 'Bola A', 'phone_number' => '08031110003', 'tag_ids' => [$group->id]])->assertSessionHasNoErrors();
        $this->assertSame(2, $group->subscribers()->count());

        $this->delete(route('tags.remove', [$group, $ada]));
        $this->assertSame([1, 2], [$group->subscribers()->count(), Subscriber::count()]);
        $this->delete(route('subscribers.destroy', $ada));
        $this->assertSame(1, Subscriber::count());
    }

    public function test_groups_are_managed_and_searched(): void
    {
        $this->post(route('tags.store'), ['name' => 'VIP', 'color' => '#FFB020'])->assertRedirect(route('tags.show', $group = Tag::sole()));
        $this->post(route('tags.store'), ['name' => 'VIP'])->assertSessionHasErrors('name');
        $group->subscribers()->attach([$this->contact('08031110001', 'Ada')->id, $this->contact('08031110002', 'Bola')->id]);

        $this->get(route('tags.show', $group))->assertInertia(fn ($page) => $page->where('total', 2)->where('addedThisWeek', 2)->has('people.data', 2));
        $this->get(route('tags.show', [$group, 'search' => 'bol']))->assertInertia(fn ($page) => $page->where('total', 2)->has('people.data', 1));
        $this->get(route('subscribers.index', ['search' => '+234 803 111 0002']))->assertInertia(fn ($page) => $page->where('people.data.0.name', 'Bola'));
        $this->get(route('subscribers.all'))->assertInertia(fn ($page) => $page->where('group', null)->where('total', 2));

        Campaign::factory()->create(['user_id' => $this->user->id, 'status' => 'scheduled', 'tag_ids' => [$group->id]]);
        $this->delete(route('tags.destroy', $group))->assertSessionHas('error');
        Campaign::query()->delete();
        $this->delete(route('tags.destroy', $group))->assertSessionHas('success');
        $this->assertSame([0, 2], [Tag::count(), Subscriber::count()]);
    }

    public function test_other_peoples_contacts_are_out_of_reach(): void
    {
        $group = Tag::factory()->create();
        $person = Subscriber::factory()->create();

        $this->get(route('tags.show', $group))->assertForbidden();
        $this->put(route('tags.update', $group), ['name' => 'Mine'])->assertForbidden();
        $this->delete(route('subscribers.destroy', $person))->assertForbidden();
        $this->put(route('subscribers.update', $person), ['phone_number' => '08031110001'])->assertForbidden();
        $this->post(route('subscribers.import.store'), ['source' => 'paste', 'numbers' => '08031110001', 'tag_id' => $group->id])->assertSessionHasErrors('tag_id');
        $this->post(route('subscribers.store'), ['phone_number' => '08031110001', 'tag_ids' => [$group->id]])->assertSessionHasErrors('tag_ids.0');
    }

    public function test_old_addresses_lead_to_contacts(): void
    {
        $this->get('/subscribers')->assertRedirect('/contacts');
        $this->get('/tags')->assertRedirect('/contacts');
    }
}
