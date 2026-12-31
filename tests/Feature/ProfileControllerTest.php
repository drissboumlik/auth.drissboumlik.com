<?php

declare(strict_types=1);

namespace Tests\Feature;

use DOMDocument;
use App\Models\Media;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = UserFactory::new()->create();
        $this->actingAs($this->user);
    }

    #[Test]
    public function guest_cannot_access_profile_page(): void
    {
        auth()->logout();

        $this->get(route('profile'))->assertRedirect(route('login'));
    }

    #[Test]
    public function profile_page_loads_successfully(): void
    {
        $this->get(route('profile'))
            ->assertOk()
            ->assertViewIs('profile')
            ->assertViewHas('user')
            ->assertSee($this->user->name)
            ->assertSee($this->user->email)
            ->assertSee(route('api.profile.update'));
    }

    #[Test]
    public function profile_page_renders_logout_button_outside_profile_form_without_nested_forms(): void
    {
        $response = $this->get(route('profile'))->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('form="profile-form"', $html);
        $this->assertStringContainsString('window.openAuthLogoutModal', $html);
        $this->assertStringContainsString(json_encode(route('logout')), $html);
        $this->assertStringNotContainsString("getElementById('logout-form')", $html);

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $profileForm = $dom->getElementById('profile-form');
        $this->assertNotNull($profileForm);
        $this->assertSame(0, $profileForm->getElementsByTagName('form')->length);
    }

    #[Test]
    public function profile_and_home_pages_render_avatar_with_compressed_src_and_original_data_src(): void
    {
        $media = Media::findOrCreateFromUrls(
            'https://ws.test/original.png',
            'https://ws.test/compressed.webp',
        );
        $this->user->syncMedia('avatar', $media)->save();
        $this->actingAs($this->user->fresh());

        $this->get(route('profile'))
            ->assertOk()
            ->assertSee('src="https://ws.test/compressed.webp"', false)
            ->assertSee('data-src="https://ws.test/original.png"', false)
            ->assertSee('lazyload', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('src="https://ws.test/compressed.webp"', false)
            ->assertSee('data-src="https://ws.test/original.png"', false)
            ->assertSee('lazyload', false);
    }
}
