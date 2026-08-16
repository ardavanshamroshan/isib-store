<?php

namespace Modules\User\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Modules\User\Http\Requests\IssueTokenRequest;
use Modules\User\Models\User;

/**
 * Bearer-token authentication for the JSON API. The web app keeps its own
 * session login (Fortify) — this is the token flow for mobile/API clients.
 */
#[Group('Authentication', weight: 0)]
class AuthController extends Controller
{
    /**
     * Issue a personal access token for valid credentials.
     */
    #[Endpoint(title: 'Issue API token', description: 'Exchange email + password for a Sanctum bearer token. The token device name is derived from the User-Agent header.')]
    #[Response(status: 422, description: 'Validation error or invalid credentials')]
    public function store(IssueTokenRequest $request): JsonResponse
    {
        /** @var User|null $user */
        $user = User::query()->where('email', $request->validated('email'))->first();

        // Constant message for both unknown email and wrong password: never leak which failed.
        if ($user === null || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        $token = $user->createToken($request->deviceName());

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
        ], 201);
    }

    /**
     * The currently authenticated user.
     */
    #[Endpoint(title: 'Current user')]
    #[Response(status: 401, description: 'Unauthenticated')]
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_admin' => $user->isAdmin(),
        ]);
    }

    /**
     * Revoke the token used for the current request.
     */
    #[Endpoint(title: 'Revoke current token')]
    #[Response(status: 204, description: 'Token revoked')]
    #[Response(status: 401, description: 'Unauthenticated')]
    public function destroy(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(status: 204);
    }
}
