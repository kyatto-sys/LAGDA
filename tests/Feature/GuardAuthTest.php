<?php

// ============================================================
// TEST: GUARD AUTH — mga simpleng test ng guard login.
// Tinitiyak nito na: bumubukas ang guard login page (200), mali ang
// pag-login ay may error, at ang lahat ng guard pages (dashboard,
// records, scan-qr, frames) ay nangangailangan ng login.
// ============================================================

test('guard login page loads', function () {
    $response = $this->get('/guard/login');
    $response->assertStatus(200);
    $response->assertSee('Guard Login');
});

test('guard login with invalid credentials fails', function () {
    $response = $this->post('/guard/login', [
        'email' => 'wrong@test.com',
        'password' => 'wrongpassword',
    ]);
    $response->assertSessionHasErrors();
});

test('guard dashboard requires authentication', function () {
    $response = $this->get('/guard/dashboard');
    $response->assertRedirect('/guard/login');
});

test('guard records requires authentication', function () {
    $response = $this->get('/guard/records');
    $response->assertRedirect('/guard/login');
});

test('guard scan qr requires authentication', function () {
    $response = $this->get('/guard/scan-qr');
    $response->assertRedirect('/guard/login');
});

test('guard frames requires authentication', function () {
    $response = $this->get('/guard/frames');
    $response->assertRedirect('/guard/login');
});
