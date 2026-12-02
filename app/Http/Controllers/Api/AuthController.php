<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\FirebaseAuthRequest;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Requests\Api\RequestOtpRequest;
use App\Http\Requests\Api\VerifyOtpRequest;
use App\Models\User;
use App\Services\FirebaseIdTokenVerifier;
use App\Support\OtpCodeGenerator;
use App\Support\TokenAbilityResolver;
use App\Support\UserRoleResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);
        $data['auth_provider'] = 'local';
        $data['role'] = UserRoleResolver::resolveForEmail($data['email']);
        $user = User::create($data);

        return response()->json([
            'message' => 'User created successfully',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'auth_provider' => $user->auth_provider,
                'role' => $user->role,
            ],
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Credentials tidak valid.'],
            ]);
        }

        return $this->issueTokenResponse($user, $data['mode'] ?? 'read');
    }

    public function firebaseLogin(FirebaseAuthRequest $request, FirebaseIdTokenVerifier $verifier): JsonResponse
    {
        $validated = $request->validated();

        try {
            $claims = $verifier->verify($validated['id_token']);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 401);
        }

        $email = $claims['email'] ?: "{$claims['uid']}@phone.yume.local";
        $user = User::where('firebase_uid', $claims['uid'])->first()
            ?? User::where('email', $email)->first();

        if (! $user) {
            $fallbackName = $claims['name']
                ?: ($claims['phone_number'] ? 'User '.$claims['phone_number'] : Str::before($email, '@'));

            $user = User::create([
                'firebase_uid' => $claims['uid'],
                'name' => $fallbackName,
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'auth_provider' => $claims['provider'],
                'role' => UserRoleResolver::resolveForEmail($email),
                'phone_number' => $claims['phone_number'],
                'email_verified_at' => $claims['email_verified'] ? now() : null,
            ]);
        } else {
            $user->update([
                'firebase_uid' => $user->firebase_uid ?: $claims['uid'],
                'auth_provider' => $claims['provider'],
                'role' => UserRoleResolver::resolveForEmail($user->email),
                'phone_number' => $claims['phone_number'] ?: $user->phone_number,
                'email_verified_at' => $user->email_verified_at ?: ($claims['email_verified'] ? now() : null),
            ]);
        }

        return $this->issueTokenResponse($user->fresh(), $validated['mode'] ?? 'manage');
    }

    public function requestOtp(RequestOtpRequest $request): JsonResponse
    {
        $email = strtolower(trim((string) $request->validated('email')));
        $code = OtpCodeGenerator::generate();
        $secret = (string) config('app.key');

        DB::table('email_otp_codes')->insert([
            'email' => $email,
            'code_hash' => OtpCodeGenerator::hash($email, $code, $secret),
            'expires_at' => now()->addMinutes(OtpCodeGenerator::EXPIRY_MINUTES),
            'used_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Mail::raw(
            "Kode OTP YUME STICKER Anda adalah: {$code}. Berlaku selama 5 menit.",
            function ($message) use ($email): void {
                $message->to($email)->subject('Kode OTP Login YUME STICKER');
            }
        );

        $payload = [
            'message' => 'Kode OTP 6 digit berhasil dibuat dan dikirim ke email.',
            'expires_in_seconds' => OtpCodeGenerator::EXPIRY_MINUTES * 60,
        ];

        if (app()->environment('local')) {
            $payload['dev_otp'] = $code;
        }

        return response()->json($payload);
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $email = strtolower(trim((string) $validated['email']));
        $code = (string) $validated['code'];

        $this->consumeEmailOtpOrFail($email, $code);

        $user = User::where('email', $email)->first();
        if (! $user) {
            $user = User::create([
                'name' => trim((string) ($validated['name'] ?? Str::before($email, '@'))),
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'auth_provider' => 'email_otp',
                'role' => UserRoleResolver::resolveForEmail($email),
                'email_verified_at' => now(),
            ]);
        } else {
            $user->update([
                'role' => UserRoleResolver::resolveForEmail($user->email),
                'email_verified_at' => $user->email_verified_at ?: now(),
            ]);
        }

        return $this->issueTokenResponse($user->fresh(), $validated['mode'] ?? 'manage');
    }

    public function registerWithOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'code' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar. Silakan masuk.',
            'code.required' => 'Kode OTP wajib diisi.',
            'code.size' => 'Kode OTP harus 6 digit.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $email = strtolower(trim((string) $validated['email']));
        $this->consumeEmailOtpOrFail($email, (string) $validated['code']);

        $user = User::create([
            'name' => Str::before($email, '@'),
            'email' => $email,
            'password' => Hash::make((string) $validated['password']),
            'auth_provider' => 'local',
            'role' => UserRoleResolver::resolveForEmail($email),
            'email_verified_at' => now(),
        ]);

        $tokenResult = $user->createToken('manage', TokenAbilityResolver::resolve('manage'));

        return response()->json([
            'message' => 'Pendaftaran berhasil.',
            'token' => $tokenResult->plainTextToken,
            'token_type' => 'Bearer',
            'mode' => 'manage',
            'abilities' => TokenAbilityResolver::resolve('manage'),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'auth_provider' => $user->auth_provider,
                'role' => $user->role,
                'whatsapp_linked' => false,
                'whatsapp_jid' => null,
            ],
        ], 201);
    }

    private function consumeEmailOtpOrFail(string $email, string $code): void
    {
        $record = DB::table('email_otp_codes')
            ->where('email', $email)
            ->whereNull('used_at')
            ->orderByDesc('id')
            ->first();

        if (! $record) {
            throw ValidationException::withMessages([
                'code' => ['Kode OTP tidak ditemukan atau sudah digunakan.'],
            ]);
        }

        $expiresAt = Carbon::parse($record->expires_at);
        if (OtpCodeGenerator::isExpired($expiresAt)) {
            throw ValidationException::withMessages([
                'code' => ['Kode OTP sudah kedaluwarsa. Minta kode baru.'],
            ]);
        }

        $secret = (string) config('app.key');
        if (! OtpCodeGenerator::verify($email, $code, (string) $record->code_hash, $secret)) {
            throw ValidationException::withMessages([
                'code' => ['Kode OTP tidak cocok.'],
            ]);
        }

        DB::table('email_otp_codes')
            ->where('id', $record->id)
            ->update(['used_at' => now(), 'updated_at' => now()]);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        $abilities = $user->currentAccessToken()?->abilities ?? [];

        return response()->json([
            'message' => 'User '.$user->name,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'auth_provider' => $user->auth_provider,
                'role' => UserRoleResolver::isAdmin($user) ? 'admin' : 'user',
                'phone_number' => $user->phone_number,
                'whatsapp_jid' => $user->whatsapp_jid,
                'whatsapp_link_code' => $user->whatsapp_link_code,
                'whatsapp_linked' => $user->whatsapp_jid !== null,
            ],
            'abilities' => $abilities,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logout',
        ]);
    }

    private function issueTokenResponse(User $user, string $mode): JsonResponse
    {
        $abilities = TokenAbilityResolver::resolve($mode);
        $token = $user->createToken("sticker-{$mode}", $abilities)->plainTextToken;

        return response()->json([
            'token_type' => 'Bearer',
            'token' => $token,
            'mode' => $mode,
            'abilities' => $abilities,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'auth_provider' => $user->auth_provider,
                'role' => UserRoleResolver::isAdmin($user) ? 'admin' : 'user',
                'phone_number' => $user->phone_number,
                'whatsapp_jid' => $user->whatsapp_jid,
                'whatsapp_link_code' => $user->whatsapp_link_code,
                'whatsapp_linked' => $user->whatsapp_jid !== null,
            ],
        ]);
    }
}
