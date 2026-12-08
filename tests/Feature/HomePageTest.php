<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_guest_is_redirected_to_login()
    {
        $this->get(route('home'))
            ->assertRedirect(route('login'));
    }

    public function test_login_page_is_available_to_guests()
    {
        $this->get(route('login'))
            ->assertStatus(200);
    }
}
