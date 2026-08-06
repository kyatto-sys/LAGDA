<?php

// EXAMPLE TEST — ang dalawang pinakasimpleng test.
// Ipinapakita nito kung paano gumagana ang Pest:
// - bisitahin ang '/' (root) -> dapat i-redirect sa /login
// - bisitahin ang '/login' -> dapat bumukas ang page (200)
it('redirects root to login', function () {
    $response = $this->get('/');

    $response->assertRedirect('/login');
});

it('shows the login page', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});
