<?php

use Illuminate\Validation\Rules\Password;

test('the password rule is the same in every environment', function () {
    // The starter kit used to enforce its rule only in production, so a weak
    // password worked locally and then failed on deploy.
    $rule = Password::defaults()->toPasswordRulesString();

    foreach (['local', 'testing', 'production'] as $environment) {
        $this->app->detectEnvironment(fn () => $environment);

        expect(Password::defaults()->toPasswordRulesString())->toBe($rule);
    }
});

test('a short or simple password is refused', function () {
    $validator = Validator::make(['password' => 'password'], [
        'password' => ['required', Password::defaults()],
    ]);

    expect($validator->errors()->has('password'))->toBeTrue()
        ->and($validator->errors()->first('password'))->toContain('12');
});
