<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentMethodRequest;
use App\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    public function index(): View
    {
        $methods = PaymentMethod::orderBy('id')->get();

        return view('payment_methods.index', compact('methods'));
    }

    public function store(PaymentMethodRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        PaymentMethod::create($data);

        return back()->with('status', 'Metode pembayaran berhasil ditambahkan.');
    }

    public function update(PaymentMethodRequest $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $paymentMethod->update($data);

        return back()->with('status', 'Metode pembayaran berhasil diperbarui.');
    }

    public function toggle(PaymentMethod $paymentMethod): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || (! $user->isOwner() && ! $user->isAdminCabang())) {
            abort(403, 'Akses ditolak.');
        }

        $paymentMethod->update(['is_active' => ! $paymentMethod->is_active]);

        $statusText = $paymentMethod->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('status', "Metode pembayaran berhasil {$statusText}.");
    }
}
