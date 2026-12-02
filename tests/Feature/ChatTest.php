<?php

use App\Ai\Agents\Assistant;
use App\Ai\Agents\TitleWriter;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Ai\Prompts\AgentPrompt;

beforeEach(fn () => TitleWriter::fake(['Meeting Edwin']));

/**
 * A single first message for a brand new conversation.
 */
function firstMessage(string $text = 'Hello!'): array
{
    return [
        'id' => (string) Str::uuid7(),
        'messages' => [
            [
                'id' => 'msg_1',
                'role' => 'user',
                'parts' => [['type' => 'text', 'text' => $text]],
            ],
        ],
    ];
}

test('guest user goes to login page', function () {
    $this->get('/chat')->assertRedirect('/login');
});

test('the chat page renders', function () {
    $this->actingAs(User::factory()->create())
        ->get('/chat')
        ->assertInertia(
            fn ($page) => $page
                ->component('chat')
        );
});

test('an answer streams back', function () {
    Assistant::fake(['Hello! How can I help you today?']);

    $response = $this->actingAs(User::factory()->create())
        ->post('/chat/stream', firstMessage());

    // the answer arrives in pieces: one "text-delta" event per word
    $response->assertOk();
    expect($response->streamedContent())
        ->toContain('"type":"text-delta"')
        ->toContain('"delta":"Hello!"')
        ->toContain('"delta":" How"')
        ->toContain('"delta":" can"');

    Assistant::assertPrompted('Hello!');
});

test('fast mode is the default', function () {
    Assistant::fake(['Fast answer']);

    $this->actingAs(User::factory()->create())
        ->post('/chat/stream', firstMessage('Be quick'))
        ->streamedContent();

    Assistant::assertPrompted('Be quick');
    Assistant::assertNotPrompted(
        fn (AgentPrompt $prompt) => $prompt->agent->isSmartest
    );
});

test('smart mode answers with the smartest model', function () {
    Assistant::fake(['Smart answer']);

    $response = $this->actingAs(User::factory()->create())
        ->post('/chat/stream', [...firstMessage('Think hard'), 'smart' => true]);

    $response->assertOk();
    expect($response->streamedContent())->toContain('"delta":"Smart"');

    Assistant::assertPrompted(
        fn (AgentPrompt $prompt) => $prompt->agent->isSmartest
    );
});

test('each mode really points at a different Gemini model', function () {
    config(['ai.providers.gemini.models.text.smartest' => 'gemini-smart-x']);

    $providers = fn (bool $smart) => (new ReflectionMethod(Assistant::class, 'provider'))
        ->invoke(new Assistant(isSmartest: $smart));

    expect($providers(false)['gemini'])->toBeNull()
        ->and($providers(true)['gemini'])->toBe('gemini-smart-x');

    // The backup provider must stay on its own default, never the smart model.
    expect($providers(true)['gemini-backup'])->toBeNull();
});

test('smart mode is rejected when it is not a boolean', function () {
    $payload = firstMessage();
    $payload['smart'] = 'maybe';

    $this->actingAs(User::factory()->create())
        ->postJson('/chat/stream', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('smart');
});

test('the shipped config gives smart mode a model of its own', function () {
    // No config() override here on purpose: the point is to catch a real .env
    // or .env.example where smartest quietly points at the default model.
    $fast = config('ai.providers.gemini.models.text.default');
    $smart = config('ai.providers.gemini.models.text.smartest');

    expect($smart)->toBeString()->not->toBe('')
        ->and($smart)->not->toBe($fast);
});
