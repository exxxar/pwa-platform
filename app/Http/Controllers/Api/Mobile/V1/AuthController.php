<?php

namespace App\Http\Controllers\Api\Mobile\V1;

use App\Http\Controllers\Controller;
use App\Models\Tenant\TenantRole;
use App\Models\Tenant\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Called only when the app has no valid saved token.
     * A fresh installation creates a fresh guest profile.
     */
    public function initialize(Request $request)
    {
        $tenant = app('tenant');

        $user = TenantUser::query()->create([
            'tenant_id' => $tenant->id,
            'uuid' => (string) Str::uuid(),
            'name' => $this->guestName($tenant),
            'is_active' => true,
            'is_vip' => false,
            'referral_code' => TenantUser::generateReferralCode(),
            'referrals_count' => 0,
            'total_referral_earnings' => 0,
        ]);

        $guestRole = TenantRole::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'guest'],
            ['label' => 'Гость']
        );

        $user->roles()->syncWithoutDetaching([
            $guestRole->id => ['tenant_id' => $tenant->id],
        ]);

        if ($request->filled('ref')) {
            // Referral registration is deliberately not guessed here.
            // Connect the existing ReferralService flow after its exact contract is confirmed.
        }

        return $this->issueToken($user, 201);
    }

    public function me(Request $request)
    {
        return response()->json([
            'user' => $this->userPayload($request->user()),
            'tenant' => $this->tenantPayload(app('tenant')),
        ]);
    }

    /**
     * Upgrade the CURRENT guest profile. Do not create a second user.
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();

        $emailTaken = TenantUser::query()
            ->where('tenant_id', app('tenant')->id)
            ->where('email', $data['email'])
            ->where('id', '!=', $user->id)
            ->exists();

        if ($emailTaken) {
            throw ValidationException::withMessages(['email' => ['Этот email уже используется.']]);
        }

        $user->email = $data['email'];
        // TenantUser has a password mutator that hashes assigned values.
        $user->password = $data['password'];
        $user->save();

        return response()->json([
            'message' => 'Профиль зарегистрирован.',
            'user' => $this->userPayload($user->fresh()),
        ]);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = TenantUser::query()
            ->where('tenant_id', app('tenant')->id)
            ->where('email', $data['email'])
            ->first();

        if (!$user || !$user->password || !Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['Неверный email или пароль.']]);
        }

        if (!$user->is_active || $user->blocked_at) {
            return response()->json(['message' => 'Аккаунт заблокирован или отключён.'], 403);
        }

        return $this->issueToken($user);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Вы вышли из приложения.']);
    }

    private function issueToken(TenantUser $user, int $status = 200)
    {
        $days = max(1, (int) config('fastoran_mini.token_expiration_days', 365));
        $token = $user->createToken(
            config('fastoran_mini.token_name', 'fastoran-mini'),
            ['mobile'],
            now()->addDays($days)
        );

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'expires_at' => now()->addDays($days)->toISOString(),
            'user' => $this->userPayload($user),
            'tenant' => $this->tenantPayload(app('tenant')),
        ], $status);
    }

    private function userPayload(TenantUser $user): array
    {
        return [
            'id' => $user->id,
            'uuid' => $user->uuid,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar' => $user->avatar,
            'is_guest' => empty($user->email) || empty($user->password),
            'referral_code' => $user->referral_code,
            'default_address' => $user->default_address,
        ];
    }

    private function tenantPayload($tenant): array
    {
        return [
            'id' => $tenant->id,
            'uuid' => $tenant->uuid,
            'name' => $tenant->name,
            'short_name' => $tenant->short_name,
            'icon' => $tenant->icon,
            'theme_color' => '#F28C28',
            'settings' => [
                'shop' => $tenant->settings['shop'] ?? [],
                'partners' => $tenant->settings['partners'] ?? [],
                'delivery' => $tenant->settings['delivery'] ?? [],
                'payment' => $tenant->settings['payment'] ?? [],
            ],
        ];
    }

    private function guestName($tenant): string
    {
        $identities = data_get($tenant->settings, 'guests.identities', []);
        if (is_array($identities) && count($identities)) {
            return (string) $identities[array_rand($identities)];
        }

        return 'Гость';
    }
}
