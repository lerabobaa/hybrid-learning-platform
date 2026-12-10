<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class SubjectController extends Controller
{
    public function index(): View
    {
        return view('admin.subjects', ['subjects' => Subject::orderBy('title')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:500'],
            'icon' => ['bail', 'required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $path = $data['icon']->store('subject-icons', 'public');

        if ($path === false) {
            throw ValidationException::withMessages(['icon' => 'Не вдалося зберегти іконку. Спробуйте ще раз.']);
        }

        try {
            Subject::create([
                'title' => $data['title'],
                'description' => $data['description'],
                'icon_path' => $path,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);

            throw $exception;
        }

        return to_route('admin.subjects')->with('subjectStatus', 'Предмет створено.');
    }
}
