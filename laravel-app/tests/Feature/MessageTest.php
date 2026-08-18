<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_send_a_direct_message_to_any_other_user(): void
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();

        $response = $this->actingAs($sender)
            ->post(route('messages.store', $recipient), ['body' => 'Hey, are you around?']);

        $response->assertRedirect(route('messages.show', $recipient));

        $this->assertDatabaseHas('conversations', [
            'user_one_id' => min($sender->id, $recipient->id),
            'user_two_id' => max($sender->id, $recipient->id),
        ]);
        $this->assertDatabaseHas('direct_messages', [
            'sender_id' => $sender->id,
            'body' => 'Hey, are you around?',
        ]);
    }

    public function test_conversation_is_shared_regardless_of_who_started_it(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();

        $this->actingAs($a)->post(route('messages.store', $b), ['body' => 'Hi from A']);
        $this->actingAs($b)->post(route('messages.store', $a), ['body' => 'Hi from B']);

        $this->assertDatabaseCount('conversations', 1);

        $thread = $this->actingAs($a)->get(route('messages.show', $b));
        $thread->assertOk();
        $thread->assertSee('Hi from A');
        $thread->assertSee('Hi from B');
    }

    public function test_a_user_cannot_message_themselves(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('messages.store', $user), ['body' => 'Talking to myself'])
            ->assertNotFound();
    }

    public function test_opening_a_conversation_marks_the_other_persons_messages_as_read(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();

        $this->actingAs($a)->post(route('messages.store', $b), ['body' => 'Hi from A']);

        $this->assertSame(1, $b->fresh()->unreadMessagesCount());

        $this->actingAs($b)->get(route('messages.show', $a));

        $this->assertSame(0, $b->fresh()->unreadMessagesCount());
    }
}
