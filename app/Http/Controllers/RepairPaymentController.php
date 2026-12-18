<?php

namespace App\Http\Controllers;

use App\Services\RepairPayments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RepairPaymentController extends Controller
{
    public function __construct(private RepairPayments $payments) {}

    private function rules(Request $request): array
    {
        $integer = $request->isJson() ? 'integer:strict' : 'integer';

        return [
            'idempotency_key' => ['required', 'uuid'],
            'shift_id' => ['required', $integer, 'min:1'],
            'quote_version' => ['required', $integer, 'min:0'],
            'payment_method' => ['required', 'in:cash,qris'],
            'qris_confirmed' => ['nullable', 'boolean'],
        ];
    }

    public function deposit(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate($this->rules($request) + [
            'amount' => ['required', $request->isJson() ? 'integer:strict' : 'integer', 'between:1,999999999999'],
        ]);
        $this->payments->deposit($request->user(), $id, $data);

        return to_route('repairs.show', $id)->with('success', 'Uang muka sudah tercatat pada tiket.');
    }

    public function refund(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'shift_id' => ['required', 'integer', 'min:1'],
            'deposit_id' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:3', 'max:200'],
            'confirmed' => ['required', 'accepted'],
        ]);
        $this->payments->refund($request->user(), $id, $data);

        return to_route('repairs.show', $id)->with('success', 'Pengembalian uang muka sudah dicatat.');
    }

    public function checkout(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate($this->rules($request) + [
            'deposit_id' => ['required', $request->isJson() ? 'integer:strict' : 'integer', 'min:0'],
            'paid' => ['nullable', $request->isJson() ? 'integer:strict' : 'integer', 'between:0,999999999999'],
        ]);
        $sale = $this->payments->checkout($request->user(), $id, $data);

        return to_route('sales.show', $sale->id)->with('success', 'Servis lunas. Catat serah terima barang melalui tiket.');
    }
}
