<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicLandingPageTest extends TestCase
{
    public function test_landing_page_is_public_and_shows_application_information(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Dinas Kesehatan Kota Banjarmasin')
            ->assertSee('Sistem Informasi Pengelolaan Magang dan Absensi Digital')
            ->assertSee('Pendaftaran magang')
            ->assertSee('Verifikasi pendaftaran')
            ->assertSee('Absensi digital')
            ->assertSee('Pelaporan kegiatan')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('Login Pengguna Internal');

        $this->assertGuest('web');
    }

    public function test_guest_is_still_required_to_authenticate_for_admin_dashboard(): void
    {
        $this->get(route('dashboard.admin'))
            ->assertRedirect(route('login'));
    }
}
