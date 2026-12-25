<?php

namespace Tests\Feature;

use Tests\TestCase;

class LanguageSwitchTest extends TestCase
{
    public function test_guest_can_switch_to_english_and_keep_it_on_the_next_page(): void
    {
        $this->from('/')->post(route('language.switch'), ['locale' => 'en'])
            ->assertRedirect('/')->assertCookie('lms_locale', 'en');

        $this->withCookie('lms_locale', 'en')->get(route('student.login'))
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Welcome!');
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $this->from('/')->post(route('language.switch'), ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');
    }
}
