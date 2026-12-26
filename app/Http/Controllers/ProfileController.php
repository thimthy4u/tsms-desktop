<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user()->load('teacher');

        $assignments = $user->teacher
            ? DB::table('teacher_classes as tc')
                ->join('classes as c', 'c.id', '=', 'tc.class_id')
                ->join('subjects as s', 's.id', '=', 'tc.subject_id')
                ->where('tc.teacher_id', $user->teacher->id)
                ->orderBy('c.name')
                ->get([
                    'c.name as class',
                    'c.academic_year',
                    's.name as subject',
                ])
            : [];

        return Inertia::render('Profile/Show', [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'avatar_url' => $user->avatar_url,
                'staff_id' => $user->teacher?->staff_id,
                'phone' => $user->teacher?->phone,
                'created_at' => $user->created_at?->toDateString(),
            ],

            'assignments' => $assignments,
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => 'required|string|max:255',

            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($user->id),
            ],

            'phone' => 'nullable|string|max:30',
        ]);

        DB::transaction(function () use ($user, $data) {
            $user->update([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);

            $user->teacher?->update([
                'phone' => $data['phone'] ?? null,
            ]);
        });

        return back()->with(
            'success',
            'Profile updated.'
        );
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => [
                'required',
                'current_password',
            ],

            'password' => [
                'required',
                'confirmed',
                Password::min(8),
            ],
        ]);

        $request->user()->update([
            'password' => $data['password'],
        ]);

        return back()->with(
            'success',
            'Password changed.'
        );
    }

    public function avatar(Request $request)
    {
        $request->validate([
            'avatar' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ]);

        $user = $request->user();

        $disk = config(
            'filesystems.avatar_disk',
            'public'
        );

        $storage = Storage::disk($disk);

        $oldPath = $user->avatar_path;
        $newPath = null;

        try {
            // Upload the new image first.
            $newPath = $request
                ->file('avatar')
                ->store('avatars', $disk);

            if (! $newPath) {
                throw new \RuntimeException(
                    'Avatar upload failed.'
                );
            }

            // Save the new image path.
            $user->update([
                'avatar_path' => $newPath,
            ]);

        } catch (\Throwable $e) {

            // Remove the new file if the database update failed.
            if ($newPath) {
                try {
                    $storage->delete($newPath);
                } catch (\Throwable $cleanupError) {
                    report($cleanupError);
                }
            }

            report($e);

            return back()->withErrors([
                'avatar' => 'Unable to upload photo. Please try again.',
            ]);
        }

        // Delete old image only after the new image is saved.
        if ($oldPath && $oldPath !== $newPath) {
            try {
                $storage->delete($oldPath);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with(
            'success',
            'Photo updated.'
        );
    }

    public function removeAvatar(Request $request)
    {
        $user = $request->user();

        $disk = config(
            'filesystems.avatar_disk',
            'public'
        );

        $oldPath = $user->avatar_path;

        if (! $oldPath) {
            return back()->with(
                'success',
                'Photo removed.'
            );
        }

        try {
            $user->update([
                'avatar_path' => null,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors([
                'avatar' => 'Unable to remove photo.',
            ]);
        }

        try {
            Storage::disk($disk)->delete($oldPath);
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with(
            'success',
            'Photo removed.'
        );
    }
}
