<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('the demo account is not seeded outside local development', function () {
    app()->detectEnvironment(fn () => 'production');

    (new DatabaseSeeder)->run();

    expect(User::query()->where('email', 'test@example.com')->exists())->toBeFalse();
});
