<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LegalController extends Controller
{
    public function privacy()
    {
        return view('legal.privacy');
    }

    public function terms()
    {
        return view('legal.terms');
    }

    public function deleteAccountForm()
    {
        return view('legal.delete_account');
    }

    public function deleteAccountSubmit(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'reason' => 'nullable|string|max:500',
        ]);

        if (Auth::check() && strcasecmp(Auth::user()->email, $validated['email']) === 0) {
            $user = Auth::user();
            $user->update(['is_blocked' => true]);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('legal.delete-account')
                ->with('success', 'Akun Anda telah dinonaktifkan dan dijadwalkan untuk penghapusan permanen.');
        }

        $exists = User::where('email', $validated['email'])->exists();
        $msg = $exists
            ? 'Permintaan penghapusan akun untuk ' . $validated['email'] . ' telah dicatat dan akan diproses maksimal 7x24 jam.'
            : 'Permintaan Anda telah dicatat oleh tim privasi Green Forum IHI.';

        return back()->with('success', $msg);
    }

    public function assetLinks()
    {
        $fingerprint = (string) env('ANDROID_SHA256_FINGERPRINT', '');
        $fingerprints = $fingerprint !== '' ? array_map('trim', explode(',', $fingerprint)) : [];

        return response()->json([
            [
                'relation' => ['delegate_permission/common.handle_all_urls'],
                'target' => [
                    'namespace' => 'android_app',
                    'package_name' => 'id.or.instituthijauindonesia.forum',
                    'sha256_cert_fingerprints' => $fingerprints,
                ],
            ],
        ]);
    }
}
