<?php

use App\Models\User;

test('the home page sends visitors to the chat', function () {
    $this->get(route('home'))->assertRedirect('/chat');
});

test('a signed-in visitor lands on the chat', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertRedirect('/chat');
});

test('a signed-out visitor is sent on to log in', function () {
    $this->followingRedirects()
        ->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('auth/login'));
});
