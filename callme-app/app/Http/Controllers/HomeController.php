<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\Order;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->isAgent()) {
            return redirect()->route('queue');
        }
        if ($user->role === 'packer') {
            return redirect()->route('packing');
        }

        $today = now()->startOfDay();
        $counts = [
            'today' => Order::where('created_at', '>=', $today)->count(),
            'fake_today' => Order::where('created_at', '>=', $today)->where('is_fake', true)->count(),
            'queue' => Order::inQueue()->count(),
            'confirmed_today' => Order::where('confirmed_at', '>=', $today)->count(),
            'cancelled_today' => Order::where('status', 'cancelled')->where('updated_at', '>=', $today)->count(),
        ];

        return view('home', compact('counts'));
    }

    public function packing()
    {
        return view('packing');
    }

    public function locale(Request $request, string $locale)
    {
        abort_unless(in_array($locale, SetLocale::LOCALES, true), 404);
        $request->session()->put('locale', $locale);
        $request->user()?->forceFill(['locale' => $locale])->save();

        return back();
    }
}
