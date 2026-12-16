<?php

test('home redirects guest to login page', function (): void {
    $response = $this->get(route('home'));

    $response->assertRedirect(route('login'));
});
