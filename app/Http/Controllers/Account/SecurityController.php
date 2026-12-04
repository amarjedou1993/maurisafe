<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\TrustedDevice;
use App\Support\Audit;
use App\Support\TrustedDevices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('account.security', [
            'user' => $user,
            'devices' => $user->trustedDevices()->valid()->latest('last_used_at')->get(),
            'currentDevice' => TrustedDevices::current($request, $user),
        ]);
    }

    public function updateName(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('name', [
            'name' => ['required', 'string', 'max:255'],
        ], [], ['name' => __('full name')]);

        $user = $request->user();
        $name = preg_replace('/\s+/u', ' ', trim($data['name']));

        if ($name !== $user->name) {
            $old = $user->name;
            $user->forceFill(['name' => $name])->save();
            Audit::record('account.name_changed', $user, ['name' => $old], ['name' => $name]);
        }

        return back()->with('status', __('Your name is saved.'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $request->input('password')])->save();

        // Sign out every other browser that uses this account.
        DB::table('sessions')
            ->where('user_id', $user->getKey())
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        Audit::record('password.changed', $user);

        return back()->with('status', __('Password changed. Other devices have been signed out.'));
    }

    /** Stop skipping the emailed code on one remembered browser. */
    public function forgetDevice(Request $request, TrustedDevice $device): RedirectResponse
    {
        abort_unless($device->user_id === $request->user()->getKey(), 404);

        $device->delete();
        Audit::record('device.forgotten', $request->user(), [], ['device' => $device->label]);

        return back()->with('status', __('That device will need an emailed code next time.'));
    }

    public function forgetAllDevices(Request $request): RedirectResponse
    {
        $count = TrustedDevices::forgetAll($request->user());
        Audit::record('device.forgotten', $request->user(), [], ['devices' => $count, 'all' => true]);

        return back()->with('status', __('Every device will need an emailed code next time.'));
    }
}
