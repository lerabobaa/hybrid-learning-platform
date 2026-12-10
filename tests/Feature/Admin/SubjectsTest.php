<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubjectsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_an_administrator_can_open_the_form_or_create_a_subject(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.subjects'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.subjects.store'))->assertRedirect(route('admin.login'));
        $this->assertDatabaseCount('subjects', 0);
    }

    public function test_an_administrator_can_create_a_subject_with_an_uploaded_icon(): void
    {
        $disk = Storage::fake('public');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a1ZkAAAAASUVORK5CYII=');

        $this->actingAs(Admin::factory()->create(), 'admin')
            ->post(route('admin.subjects.store'), [
                'title' => 'Історія України',
                'description' => 'Від княжої доби до незалежності.',
                'icon' => UploadedFile::fake()->createWithContent('history.png', $png),
            ])
            ->assertRedirect(route('admin.subjects'));

        $subject = Subject::sole();
        $this->assertSame('Історія України', $subject->title);
        $this->assertSame('Від княжої доби до незалежності.', $subject->description);
        $disk->assertExists($subject->icon_path);
        $this->assertSame($png, $disk->get($subject->icon_path));

        $this->get(route('admin.subjects'))
            ->assertOk()
            ->assertSee('Предмет створено.')
            ->assertSee($subject->title)
            ->assertSee($subject->iconUrl());
    }

    public function test_invalid_subject_data_does_not_create_a_subject_or_store_an_icon(): void
    {
        $disk = Storage::fake('public');
        $file = tmpfile();
        fwrite($file, 'Not an image');
        $upload = new UploadedFile(stream_get_meta_data($file)['uri'], 'icon.png', 'image/png', test: true);

        $this->actingAs(Admin::factory()->create(), 'admin')
            ->from(route('admin.subjects'))
            ->post(route('admin.subjects.store'), [
                'title' => str_repeat('а', 121),
                'description' => '',
                'icon' => $upload,
            ])
            ->assertRedirect(route('admin.subjects'))
            ->assertSessionHasErrors(['title', 'description', 'icon']);

        $this->assertDatabaseCount('subjects', 0);
        $this->assertSame([], $disk->allFiles());
        fclose($file);
    }
}
