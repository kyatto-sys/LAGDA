<?php

it('redirects root to login', function () {
    $response = $this->get('/');

    $response->assertRedirect('/login');
});

it('shows the login page', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});
