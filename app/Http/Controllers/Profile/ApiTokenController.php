<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\StoreApiTokenRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApiTokenController extends Controller
{
    public function index(Request $request): View
    {
        $tokens = $request->user()
            ->tokens()
            ->latest('created_at')
            ->get();

        return view('profile.api-tokens', [
            'tokens' => $tokens,
            'maxTokens' => StoreApiTokenRequest::MAX_TOKENS_PER_USER,
        ]);
    }

    public function store(StoreApiTokenRequest $request): RedirectResponse
    {
        $newToken = $request->user()->createToken(trim($request->validated('name')));

        return redirect()
            ->route('profile.api-tokens.index')
            ->with('created_token', [
                'name' => $newToken->accessToken->name,
                'plain_text' => $newToken->plainTextToken,
            ]);
    }

    public function destroy(Request $request, int $tokenId): RedirectResponse
    {
        $token = $request->user()
            ->tokens()
            ->whereKey($tokenId)
            ->first();

        if ($token === null) {
            abort(404);
        }

        $token->delete();

        return redirect()
            ->route('profile.api-tokens.index')
            ->with('status', 'Token API berhasil dicabut.');
    }
}
