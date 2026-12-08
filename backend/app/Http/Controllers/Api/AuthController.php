<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\VerifyEmailOtpMail;
use App\Models\User;
use App\Services\ImageService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private ImageService $images) {}

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->symbols()],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'user',
            // Akun baru harus memverifikasi email sebelum bisa masuk.
            'email_verified_at' => null,
        ]);

        $this->sendVerificationOtp($user->email);

        return response()->json([
            'message' => 'Kode verifikasi telah dikirim ke email Anda.',
            'email' => $user->email,
            'verification_required' => true,
        ], 201);
    }

    /** Kirim (atau kirim ulang) kode verifikasi email. */
    public function resendVerification(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if ($user->email_verified_at !== null) {
            return response()->json(['message' => 'Email sudah diverifikasi.'], 422);
        }

        $this->sendVerificationOtp($user->email);

        return response()->json(['message' => 'Kode verifikasi telah dikirim ulang.']);
    }

    /** Verifikasi email dengan kode OTP, lalu terbitkan token akses. */
    public function verifyEmail(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $record = DB::table('email_verification_tokens')
            ->where('email', $data['email'])
            ->first();

        $valid = $record !== null
            && Carbon::parse($record->created_at)->gt(Carbon::now()->subMinutes(15))
            && Hash::check($data['otp'], $record->token);

        if (! $valid) {
            throw ValidationException::withMessages([
                'otp' => ['Kode verifikasi salah atau kedaluwarsa.'],
            ]);
        }

        $user = User::where('email', $data['email'])->first();
        $user->forceFill(['email_verified_at' => Carbon::now()])->save();

        DB::table('email_verification_tokens')->where('email', $data['email'])->delete();

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('mobile')->plainTextToken,
        ]);
    }

    private function sendVerificationOtp(string $email): void
    {
        $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('email_verification_tokens')->where('email', $email)->delete();
        DB::table('email_verification_tokens')->insert([
            'email' => $email,
            'token' => Hash::make($otp),
            'created_at' => Carbon::now(),
        ]);

        Mail::to($email)->send(new VerifyEmailOtpMail($otp));
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $user->password || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        // Email belum diverifikasi: minta verifikasi dulu, jangan terbitkan token.
        if ($user->email_verified_at === null) {
            return response()->json([
                'message' => 'Email belum diverifikasi. Cek kode verifikasi di email Anda.',
                'verification_required' => true,
                'email' => $user->email,
            ], 403);
        }

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'current_password' => ['required_with:password', 'current_password'],
            'password' => ['sometimes', 'confirmed', Password::min(6)],
        ]);

        unset($data['avatar']);

        if ($request->hasFile('avatar')) {
            $this->images->delete($user->avatar);
            $data['avatar'] = $this->images->storeAsWebp($request->file('avatar'), 'avatars', 512, 85);
        }

        $user->fill($data);
        $user->save();

        return response()->json($user);
    }
}