<?php

use App\Models\User;

test('members can not reach any settings page or action', function (string $method, string $url) {
    $member = User::factory()->create();

    $this->actingAs($member)
        ->{$method}($url, ['password' => 'password'])
        ->assertForbidden();

    expect($member->fresh())->not->toBeNull();
})->with([
    'settings redirect' => ['get', '/settings'],
    'profile page' => ['get', '/settings/profile'],
    'profile update' => ['patch', '/settings/profile'],
    'account deletion' => ['delete', '/settings/profile'],
    'security page' => ['get', '/settings/security'],
    'password update' => ['put', '/settings/password'],
    'appearance page' => ['get', '/settings/appearance'],
]);
