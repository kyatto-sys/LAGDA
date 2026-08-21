<?php

test('unified login page loads', function () {
    $response = $this->get('/login');
    $response->assertStatus(200);
    $response->assertSee('Sign In');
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
