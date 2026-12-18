<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Merchant;
use App\Models\RepairTicket;
use App\Services\Reservations;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class TrackingController extends Controller
{
    private function store(string $slug, bool $lock = false): Merchant
    {
        $merchant = Merchant::where('repair_slug', $slug)->where('repairs_enabled', true)
            ->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();
        abort_unless(in_array($merchant->status(), ['active', 'trial'], true), 404);

        return $merchant;
    }

    public function index(string $slug): Response
    {
        return response()->view('tracking.index', ['merchant' => $this->store($slug)]);
    }

    public function logo(string $slug): StreamedResponse
    {
        $merchant = $this->store($slug);
        abort_unless($merchant->repair_show_logo && $merchant->logo &&
            str_starts_with($merchant->logo, "logos/{$merchant->id}/") &&
            Storage::disk('local')->exists($merchant->logo), 404);

        return Storage::disk('local')->response($merchant->logo, 'logo.jpg', ['Content-Type' => 'image/jpeg']);
    }

    public function lookup(Request $request, string $slug): Response
    {
        $merchant = $this->store($slug);
        $input = validator($request->post(), [
            'number' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9-]+$/D'],
            'last_four' => ['required', 'string', 'regex:/^[0-9]{4}$/D'],
        ]);

        // The manual form must not disclose which half of the pair matched,
        // persist the phone suffix, or issue the more privileged QR link.
        if ($input->passes()) {
            $number = strtoupper($input->validated()['number']);
            $suffix = $input->validated()['last_four'];
            $key = 'repair-lookup:'.hash('sha256', $merchant->id.'|'.$number);
            abort_if(RateLimiter::tooManyAttempts($key, 12), 429);
            $ticket = RepairTicket::forMerchant($merchant->id)->where('number', $number)
                ->whereHas('customer', fn ($q) => $q->forMerchant($merchant->id)->where('phone', 'like', '%'.$suffix))
                ->first();
            if ($ticket) {
                RateLimiter::clear($key);

                return $this->status($merchant, $ticket, false);
            }
            RateLimiter::hit($key, 900);
        }

        return response()->view('tracking.index', ['merchant' => $merchant, 'failed' => true], 422);
    }

    public function show(string $slug, string $token): Response
    {
        $merchant = $this->store($slug);
        $ticket = RepairTicket::forMerchant($merchant->id)->where('token', $token)->firstOrFail();

        return $this->status($merchant, $ticket, true);
    }

    private function status(Merchant $merchant, RepairTicket $ticket, bool $detailed): Response
    {
        $labels = $merchant->repairLabels();
        $stage = $ticket->stage();
        $status = match ($ticket->status) {
            'approval' => 'Perlu persetujuan',
            'rejected' => 'Penawaran ditolak',
            'waiting_parts' => 'Menunggu suku cadang',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            'unrepairable' => 'Tidak dapat diperbaiki',
            default => $labels[$stage - 1],
        };
        $times = [1 => $ticket->created_at];
        foreach ($ticket->events()->forMerchant($merchant->id)->get(['status', 'created_at']) as $event) {
            $times[RepairTicket::stageFor($event->status)] ??= $event->created_at;
        }

        return response()->view('tracking.show', compact('merchant', 'ticket', 'labels', 'stage', 'status', 'times', 'detailed'));
    }

    private function offer(Merchant $merchant, string $token, bool $lock = false): ?RepairTicket
    {
        return RepairTicket::forMerchant($merchant->id)->where('approval_token', $token)
            ->where('decision', 'pending')->where('status', 'approval')
            ->where('approval_expires_at', '>', now())->whereNull('sale_id')
            ->when($lock, fn ($query) => $query->lockForUpdate())->first();
    }

    public function approval(string $slug, string $token): Response
    {
        $merchant = $this->store($slug);
        $ticket = $this->offer($merchant, $token);

        return response()->view('tracking.approval', compact('merchant', 'ticket'), $ticket ? 200 : 410);
    }

    public function decide(Request $request, string $slug, string $token): Response
    {
        // A new estimate replaces the approval token. Recheck the current
        // version, expiry and merchant access under the same write lock.
        return DB::transaction(function () use ($request, $slug, $token) {
            $merchant = $this->store($slug, true);
            $ticket = $this->offer($merchant, $token, true);
            if (! $ticket) {
                return response()->view('tracking.approval', compact('merchant', 'ticket'), 410);
            }

            abort_if($request->user()?->merchant_id === $merchant->id, 403, 'Persetujuan hanya untuk pelanggan.');
            $decision = $request->post('decision');
            if (! in_array($decision, ['approved', 'rejected'], true) || $request->post('confirmed') !== '1') {
                return response()->view('tracking.approval', compact('merchant', 'ticket') + ['failed' => true], 422);
            }

            $approved = $decision === 'approved';
            if ($approved) {
                Reservations::check($ticket);
            }
            $ticket->update([
                'decision' => $decision, 'decided_at' => now(), 'approval_token' => null,
                'status' => $approved ? 'inspecting' : 'rejected',
            ]);
            $ticket->record($ticket->status, $approved ? 'Pelanggan menyetujui biaya perbaikan.' : 'Pelanggan menolak penawaran.');
            // A customer may open this link in a browser with an unrelated staff session.
            AuditLog::create([
                'merchant_id' => $merchant->id, 'user_id' => null, 'action' => 'repair.'.$decision,
                'details' => ['ticket_id' => $ticket->id, 'quote_version' => $ticket->quote_version, 'total' => $ticket->total],
            ]);

            return response()->view('tracking.decision', compact('merchant', 'ticket', 'approved'));
        }, 3);
    }
}
