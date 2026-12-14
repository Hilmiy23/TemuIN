<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\ItemSearch;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(Request $request): View
    {
        $action = $request->query('action');
        if (in_array($action, ['klaim', 'komentar'], true) && $request->integer('item')) {
            $item = Item::visible()->findOrFail($request->integer('item'));
            redirect()->setIntendedUrl(route('items.show', [$item] + ItemSearch::context($request)).'#'.$action);
            $request->session()->put('report_prompt', ($action === 'klaim' ? 'Lanjutkan pengajuan untuk ' : 'Tulis komentar di ').'“'.$item->title.'”.');
        }

        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();
        $request->session()->forget('report_prompt');

        return blank($request->user()->whatsapp) ? redirect()->route('profile.edit') : redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Anda telah keluar dari akun.');
    }
}
