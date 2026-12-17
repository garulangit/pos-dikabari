<?php

namespace App\Http\Controllers;

use App\Models\RepairDeposit;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\User;
use App\Services\Sales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function __construct(private Sales $sales) {}

    private function visibleShifts(User $actor): Builder
    {
        return Shift::forMerchant($actor->merchant_id)
            ->with(['user' => fn ($q) => $q->where('merchant_id', $actor->merchant_id)])
            ->when($actor->role !== 'owner', fn ($q) => $q->where('user_id', $actor->id));
    }

    public function index(Request $request): View
    {
        $actor = $request->user();
        $current = $this->sales->currentShift($actor);
        $balance = $current ? $this->sales->drawer($current) : null;
        $shifts = $this->visibleShifts($actor)
            ->orderByRaw('closed_at is null desc')->latest('id')->paginate(15);

        return view('shifts.index', compact('current', 'balance', 'shifts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['opening_cash' => ['required', 'integer', 'between:0,999999999999']]);
        $this->sales->open($request->user(), $data['opening_cash']);

        return to_route('pos')->with('success', 'Sif aktif. Anda bisa mulai berjualan.');
    }

    public function show(Request $request, int $id): View
    {
        $shift = $this->visibleShifts($request->user())->findOrFail($id);
        $balance = $this->sales->drawer($shift);
        $sales = Sale::forMerchant($shift->merchant_id)->where('shift_id', $id)
            ->latest('id')->paginate(15)->withQueryString();
        $returns = Sale::forMerchant($shift->merchant_id)->where('refund_shift_id', $id)
            ->latest('refunded_at')->paginate(15, ['*'], 'returns')->withQueryString();

        $deposits = RepairDeposit::forMerchant($shift->merchant_id)
            ->where(fn ($q) => $q->where('shift_id', $id)->orWhere('refund_shift_id', $id))
            ->with(['ticket' => fn ($q) => $q->where('merchant_id', $shift->merchant_id)->select('id', 'number')])
            ->latest('id')->paginate(15, ['*'], 'deposits')->withQueryString();

        return view('shifts.show', compact('shift', 'balance', 'sales', 'returns', 'deposits'));
    }

    public function close(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'actual_cash' => ['required', 'integer', 'between:0,999999999999999'],
            'expected_cash' => ['required', 'integer'],
        ]);
        $this->sales->close($request->user(), $id, $data['actual_cash'], $data['expected_cash']);

        return to_route('shifts.show', $id)->with('success', 'Sif ditutup. Saldo akhir sudah tercatat.');
    }
}
