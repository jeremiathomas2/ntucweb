<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Notifications\SystemNotification;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

class ProfileController extends Controller
{
    /**
     * Show the signed-in user's own profile.
     */
    public function edit(Request $request)
    {
        return view('admin.profile.edit', [
            'pageTitle' => 'My profile',
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the signed-in user's own name and email.
     */
    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey())],
        ]);

        $previousEmail = $user->email;

        // Only the two self-service fields are updatable here; role, active
        // status and password are handled by their own protected flows.
        $user->update($data);

        ActivityLog::record('Updated own profile: '.$user->email, [
            'type' => 'info',
            'subject' => $user->email,
        ]);

        if ($previousEmail !== $user->email) {
            $user->notify(new SystemNotification(
                'Your email address was changed',
                'The sign-in email for your account is now '.$user->email.'.',
                route('admin.profile.edit'),
                'warning',
            ));
        }

        return back()->with('toast', 'Profile updated');
    }

    /**
     * Change the signed-in user's own password.
     */
    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $user->update(['password' => $data['password']]);

        ActivityLog::record('Changed own password: '.$user->email, [
            'type' => 'warning',
            'subject' => $user->email,
        ]);

        $user->notify(new SystemNotification(
            'Your password was changed',
            'Your account password was updated. If this was not you, contact an administrator immediately.',
            route('admin.profile.edit'),
            'warning',
        ));

        return back()->with('toast', 'Password changed');
    }
}
