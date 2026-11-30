<?php

namespace Tests\Feature;

use App\CrmTeamCall;
use App\CrmUser;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Accounting\AccountingTestCase;

/** Team Chat: conversation list data, files, and voice / video calls between two teammates. */
class TeamChatTest extends AccountingTestCase
{
    private CrmUser $other;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->other = $this->makeUser('accounts', 'Other Person');
    }

    private function send(array $data)
    {
        return $this->postJson(route('crm.internal_chat.send'), array_merge(['receiver_id' => $this->other->id], $data));
    }

    private function upload(UploadedFile $file)
    {
        return $this->post(route('crm.internal_chat.send'), ['receiver_id' => $this->other->id, 'attachment' => $file], ['Accept' => 'application/json']);
    }

    private function row(int $id)
    {
        return DB::table('crm_internal_messages')->where('id', $id)->first();
    }

    private function agent(CrmUser $who)
    {
        return collect($this->getJson(route('crm.internal_chat.agents'))->assertOk()->json())->firstWhere('id', $who->id);
    }

    private function startCall(string $type = 'video')
    {
        return $this->postJson(route('crm.team_calls.start'), ['receiver_id' => $this->other->id, 'type' => $type, 'offer' => '{"type":"offer"}']);
    }

    private function callLog(int $callId)
    {
        return DB::table('crm_internal_messages')->where('call_id', $callId)->get();
    }

    // ── Conversation list ────────────────────────────────────────────────────

    public function test_the_list_shows_what_the_filters_need(): void
    {
        $this->assertNull($this->agent($this->other)['last_message_at']);

        $this->send(['message_body' => 'Hello'])->assertOk();
        $agent = $this->agent($this->other);
        $this->assertSame('Hello', $agent['last_message']);
        $this->assertTrue($agent['last_from_me']);
        $this->assertSame(0, $agent['unread_count']);

        $this->signIn($this->other);
        $this->assertSame(1, $this->agent($this->admin)['unread_count']);
        $this->getJson(route('crm.internal_chat.messages', $this->admin->id))->assertOk();
        $this->assertSame(0, $this->agent($this->admin)['unread_count']);
    }

    public function test_the_list_says_who_is_logged_in_so_an_old_tab_can_notice_a_new_login(): void
    {
        $this->getJson(route('crm.internal_chat.agents'))->assertHeader('X-Crm-User', (string) $this->admin->id);
        $this->signIn($this->other);
        $this->getJson(route('crm.internal_chat.agents'))->assertHeader('X-Crm-User', (string) $this->other->id);
    }

    public function test_the_page_opens_with_the_filters_call_buttons_and_composer(): void
    {
        $this->get(route('crm.team_chat.index'))->assertOk()
            ->assertSee('data-filter="unread"', false)
            ->assertSee('data-filter="read"', false)
            ->assertSee('data-filter="recent"', false)
            ->assertSee('startCall(\'video\')', false)
            ->assertSee('id="ccIncoming"', false);
    }

    public function test_an_empty_message_is_refused(): void
    {
        $this->send(['message_body' => ''])->assertUnprocessable();
    }

    // ── Files ────────────────────────────────────────────────────────────────

    public function test_a_file_is_saved_privately_under_a_random_name(): void
    {
        $id = $this->upload(UploadedFile::fake()->create('Job Card <1>.pdf', 300, 'application/pdf'))->assertOk()->json('id');

        $row = $this->row($id);
        $this->assertSame('Job Card <1>.pdf', $row->attachment_name);
        $this->assertSame(300 * 1024, (int) $row->attachment_size);
        $this->assertMatchesRegularExpression('#^chat_attachments/[A-Za-z0-9]{40}\.pdf$#', $row->attachment_path);
        Storage::disk('local')->assertExists($row->attachment_path);
        $this->assertFileDoesNotExist(public_path($row->attachment_path));

        $message = collect($this->getJson(route('crm.internal_chat.messages', $this->other->id))->json())->firstWhere('id', $id);
        $this->assertSame(route('crm.internal_chat.attachment', $id), $message['attachment_url']);
        $this->assertArrayNotHasKey('attachment_path', $message);
    }

    public function test_every_common_type_can_be_sent(): void
    {
        foreach (['photo.jpg', 'photo.PNG', 'clip.mp4', 'voice.mp3', 'sheet.xlsx', 'letter.docx', 'plan.pdf', 'files.zip', 'artwork.ai', 'design.psd', 'dieline.cdr'] as $name) {
            $this->upload(UploadedFile::fake()->create($name, 5))->assertOk();
        }
    }

    public function test_files_that_could_run_are_refused(): void
    {
        foreach (['shell.php', 'shell.phtml', 'page.html', 'drawing.svg', 'tool.exe', 'script.js', 'noextension'] as $name) {
            $this->upload(UploadedFile::fake()->create($name, 1))->assertUnprocessable()->assertJsonValidationErrors('attachment');
        }
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_file_over_the_limit_is_refused(): void
    {
        $this->upload(UploadedFile::fake()->create('huge.pdf', 51201))->assertUnprocessable();
    }

    public function test_only_the_two_people_in_the_conversation_can_open_a_file(): void
    {
        $id = $this->upload(UploadedFile::fake()->create('secret.pdf', 5, 'application/pdf'))->json('id');
        $url = route('crm.internal_chat.attachment', $id);

        $this->get($url)->assertOk();
        $this->signIn($this->other);
        $this->get($url)->assertOk();
        $this->signIn($this->makeUser('admin', 'Third Person'));
        $this->get($url)->assertForbidden();
    }

    public function test_pictures_open_in_the_browser_and_other_types_download(): void
    {
        $picture = $this->upload(UploadedFile::fake()->create('a.png', 5))->json('id');
        $archive = $this->upload(UploadedFile::fake()->create('a.zip', 5))->json('id');

        $response = $this->get(route('crm.internal_chat.attachment', $picture))->assertOk();
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('inline', $response->headers->get('Content-Disposition'));

        $this->assertStringStartsWith('attachment', $this->get(route('crm.internal_chat.attachment', [$picture, 'download' => 1]))->headers->get('Content-Disposition'));

        $response = $this->get(route('crm.internal_chat.attachment', $archive))->assertOk();
        $this->assertSame('application/octet-stream', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('attachment', $response->headers->get('Content-Disposition'));
    }

    public function test_a_forwarded_file_stays_until_its_last_message_is_deleted(): void
    {
        $id = $this->upload(UploadedFile::fake()->create('shared.pdf', 5, 'application/pdf'))->json('id');
        $path = $this->row($id)->attachment_path;
        $third = $this->makeUser('admin', 'Third Person');
        $this->postJson(route('crm.internal_chat.forward'), ['message_id' => $id, 'receiver_ids' => [$third->id]])->assertJson(['success' => true]);
        $copy = DB::table('crm_internal_messages')->where('receiver_id', $third->id)->first();
        $this->assertSame($path, $copy->attachment_path);
        $this->assertSame(5 * 1024, (int) $copy->attachment_size);

        $this->postJson(route('crm.internal_chat.delete', $id))->assertJson(['success' => true]);
        Storage::disk('local')->assertExists($path);
        $this->postJson(route('crm.internal_chat.delete', $copy->id))->assertJson(['success' => true]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_a_message_from_someone_elses_conversation_cannot_be_forwarded(): void
    {
        $id = $this->send(['message_body' => 'Private'])->json('id');
        $this->signIn($this->makeUser('admin', 'Third Person'));
        $this->postJson(route('crm.internal_chat.forward'), ['message_id' => $id, 'receiver_ids' => [$this->admin->id]])->assertJson(['success' => false]);
    }

    public function test_a_file_for_a_customer_stays_public_but_safely_named(): void
    {
        $lead = \App\CrmEmail::withoutGlobalScopes()->create(['workspace_id' => $this->workspace->id, 'client_name' => 'Portal Customer', 'client_email' => 'portal@example.test', 'subject' => 'Boxes', 'message' => 'Hi', 'status' => 'New']);
        $order = \App\SalesOrder::create(['crm_email_id' => $lead->id, 'sales_agent_id' => $this->admin->id, 'payment_status' => 'pending', 'status' => 'pending_payment']);

        $this->post(route('crm.internal_chat.send'), [
            'receiver_id' => 'customer-' . $order->id,
            'attachment' => UploadedFile::fake()->create('quote <b>.pdf', 5, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertOk()->assertJson(['success' => true]);

        $body = DB::table('customer_chats')->where('sales_order_id', $order->id)->value('message_body');
        $this->assertStringContainsString('quote &lt;b&gt;.pdf', $body);
        $this->assertSame(1, preg_match('#chat_attachments/([A-Za-z0-9]{40}\.pdf)#', $body, $match));
        $this->assertFileExists(public_path('chat_attachments/' . $match[1]));
        @unlink(public_path('chat_attachments/' . $match[1]));

        $this->post(route('crm.internal_chat.send'), ['receiver_id' => 'customer-' . $order->id, 'attachment' => UploadedFile::fake()->create('shell.php', 1)], ['Accept' => 'application/json'])
            ->assertUnprocessable();
    }

    // ── Calls ────────────────────────────────────────────────────────────────

    public function test_camera_and_microphone_are_allowed_on_this_site_only(): void
    {
        $response = (new \App\Http\Middleware\SecurityHeaders())->handle(request(), fn () => response('ok'));
        $policy = $response->headers->get('Permissions-Policy');
        $this->assertStringContainsString('camera=(self)', $policy);
        $this->assertStringContainsString('microphone=(self)', $policy);
    }

    public function test_a_full_call_from_ringing_to_hanging_up(): void
    {
        $id = $this->startCall('video')->assertOk()->json('id');
        $this->assertSame('ringing', $this->getJson(route('crm.team_calls.show', $id))->json('status'));

        $this->signIn($this->other);
        $incoming = $this->getJson(route('crm.team_calls.incoming'))->assertOk()->json('call');
        $this->assertSame($id, $incoming['id']);
        $this->assertSame('video', $incoming['type']);
        $this->assertSame($this->admin->name, $incoming['caller_name']);
        $this->assertSame('{"type":"offer"}', $incoming['offer']);
        $this->postJson(route('crm.team_calls.answer', $id), ['answer' => '{"type":"answer"}'])->assertJson(['success' => true]);
        $this->assertNull($this->getJson(route('crm.team_calls.incoming'))->json('call'), 'no longer ringing');
        $this->assertNull($this->getJson(route('crm.team_calls.show', $id))->json('answer'), 'the callee does not need it');

        $this->signIn($this->admin);
        $state = $this->getJson(route('crm.team_calls.show', $id))->json();
        $this->assertSame('active', $state['status']);
        $this->assertSame('{"type":"answer"}', $state['answer']);

        $this->travel(125)->seconds();
        $this->signIn($this->other);
        $this->getJson(route('crm.team_calls.show', $id));
        $this->signIn($this->admin);
        $this->getJson(route('crm.team_calls.show', $id));
        $this->postJson(route('crm.team_calls.end', $id))->assertJson(['success' => true]);
        $this->assertSame('ended', CrmTeamCall::find($id)->status);

        $log = $this->callLog($id);
        $this->assertCount(1, $log);
        $this->assertSame('Video call · 2:05', $log[0]->message_body);
        $this->assertSame(1, (int) $log[0]->is_read);
        $message = collect($this->getJson(route('crm.internal_chat.messages', $this->other->id))->json())->firstWhere('call_id', $id);
        $this->assertSame('video', $message['call_type']);

        // Hanging up twice (both sides at once) logs it once.
        $this->postJson(route('crm.team_calls.end', $id))->assertOk();
        $this->assertCount(1, $this->callLog($id));
    }

    public function test_an_unanswered_call_is_missed_and_unread_for_the_person_called(): void
    {
        $id = $this->startCall('audio')->json('id');
        $this->postJson(route('crm.team_calls.end', $id))->assertOk();

        $this->assertSame('missed', CrmTeamCall::find($id)->status);
        $this->assertSame('Missed voice call', $this->callLog($id)[0]->message_body);
        $this->signIn($this->other);
        $agent = $this->agent($this->admin);
        $this->assertSame(1, $agent['unread_count']);
        $this->assertTrue($agent['last_is_call']);
    }

    public function test_a_call_stops_ringing_by_itself(): void
    {
        $id = $this->startCall()->json('id');
        $this->travel(46)->seconds();
        $this->signIn($this->other);
        $this->assertNull($this->getJson(route('crm.team_calls.incoming'))->json('call'));
        $this->assertSame('missed', CrmTeamCall::find($id)->status);
    }

    public function test_declining_tells_the_caller(): void
    {
        $id = $this->startCall()->json('id');
        $this->signIn($this->other);
        $this->postJson(route('crm.team_calls.decline', $id))->assertJson(['success' => true]);
        $this->signIn($this->admin);
        $this->assertSame('declined', $this->getJson(route('crm.team_calls.show', $id))->json('status'));
        $this->assertSame('Declined video call', $this->callLog($id)[0]->message_body);
    }

    public function test_a_call_cannot_be_answered_after_it_ended(): void
    {
        $id = $this->startCall()->json('id');
        $this->postJson(route('crm.team_calls.end', $id));
        $this->signIn($this->other);
        $this->postJson(route('crm.team_calls.answer', $id), ['answer' => '{}'])->assertStatus(409);
    }

    public function test_a_live_call_closes_when_one_side_disappears(): void
    {
        $id = $this->startCall()->json('id');
        $this->signIn($this->other);
        $this->postJson(route('crm.team_calls.answer', $id), ['answer' => '{}'])->assertOk();

        $this->travel(31)->seconds();
        $this->assertSame('ended', $this->getJson(route('crm.team_calls.show', $id))->json('status'));
    }

    public function test_someone_already_on_a_call_shows_as_busy(): void
    {
        $this->startCall()->assertOk();
        $this->startCall()->assertStatus(409)->assertJsonFragment(['message' => 'You are already on a call.']);

        $this->signIn($this->makeUser('admin', 'Third Person'));
        $this->startCall()->assertStatus(409)->assertJsonFragment(['message' => 'Other Person is on another call.']);
    }

    public function test_only_people_on_the_call_can_touch_it(): void
    {
        $id = $this->startCall()->json('id');
        $this->signIn($this->makeUser('admin', 'Third Person'));
        $this->getJson(route('crm.team_calls.show', $id))->assertForbidden();
        $this->postJson(route('crm.team_calls.end', $id))->assertForbidden();
        $this->postJson(route('crm.team_calls.answer', $id), ['answer' => '{}'])->assertForbidden();
        $this->assertSame('ringing', CrmTeamCall::find($id)->status);

        // The caller cannot answer their own call.
        $this->signIn($this->admin);
        $this->postJson(route('crm.team_calls.answer', $id), ['answer' => '{}'])->assertForbidden();
    }

    public function test_calls_follow_who_may_see_whom_in_team_chat(): void
    {
        $sales = $this->makeUser('sales', 'Sales Person');
        $designer = $this->makeUser('designer', 'Designer Person');

        $this->signIn($sales);
        $this->postJson(route('crm.team_calls.start'), ['receiver_id' => $designer->id, 'type' => 'audio', 'offer' => '{}'])->assertForbidden();
        $this->postJson(route('crm.team_calls.start'), ['receiver_id' => $this->admin->id, 'type' => 'audio', 'offer' => '{}'])->assertOk();
    }

    public function test_a_call_log_cannot_be_edited_or_forwarded(): void
    {
        $id = $this->startCall()->json('id');
        $this->postJson(route('crm.team_calls.end', $id));
        $log = $this->callLog($id)[0];

        $this->postJson(route('crm.internal_chat.edit', $log->id), ['message_body' => 'Changed'])->assertJson(['success' => false]);
        $this->postJson(route('crm.internal_chat.forward'), ['message_id' => $log->id, 'receiver_ids' => [$this->other->id]])->assertJson(['success' => false]);
    }
}
