<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuthController extends Controller
{
    public function current(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->is_admin) {
            return response()->json(['message' => 'Non connecté.'], 401);
        }

        return response()->json(['user' => $this->publicUser($user)]);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $credentials['email'] = mb_strtolower(trim($credentials['email']));

        if (! Auth::guard('web')->attempt($credentials, false)) {
            return $this->invalidCredentials();
        }

        $user = $request->user();

        if (! $user instanceof User || ! $user->is_admin) {
            Auth::guard('web')->logout();
            $request->session()->regenerate();

            return $this->invalidCredentials();
        }

        $request->session()->regenerate();

        return response()->json(['user' => $this->publicUser($user)]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['csrf_token' => $request->session()->token()]);
    }

    /**
     * @return array{id: int, name: string, email: string}
     */
    private function publicUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ];
    }

    private function invalidCredentials(): JsonResponse
    {
        return response()->json([ 
            'message' => 'Connexion refusée. Vérifiez votre email et votre mot de passe.',
        ], 422);
    }
}
