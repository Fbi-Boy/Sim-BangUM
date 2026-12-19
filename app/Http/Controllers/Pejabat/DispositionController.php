<?php

namespace App\Http\Controllers\Pejabat;

use App\Http\Controllers\Controller;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\LetterDispositionUpdate;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\DispositionHierarchy;
use App\Support\DispositionProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DispositionController extends Controller
{
    /** Surat yang menunggu disposisi pertama dari Kepala Bagian. */
    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->hasAnyRole(['super_admin', 'kepala_bagian']), 403);

        $waiting = fn () => IncomingLetter::awaitingDispositionBy($user);
        $urgency = $request->query('status');

        return view('pejabat.dispositions.index', [
            'letters' => $waiting()->with(['directedTo', 'registeredBy'])
                ->when(is_string($urgency) && isset(IncomingLetter::URGENCY_LABELS[$urgency]), fn ($q) => $q->where('urgency', $urgency))
                ->searchSimbu(['subject', 'sender_name', 'external_letter_number'])
                ->latest('forwarded_at')->latest('id')->paginateSimbu(),
            'counts' => $waiting()->selectRaw('urgency, count(*) as total')->groupBy('urgency')->pluck('total', 'urgency'),
            'todayCount' => $waiting()->where('forwarded_at', '>=', today())->count(),
            'lateCount' => $waiting()->where('forwarded_at', '<', now()->subDays(3))->count(),
        ]);
    }

    /** Disposisi pertama: dari surat masuk. */
    public function createFromLetter(IncomingLetter $incomingLetter)
    {
        $this->authorizeLetter($incomingLetter);
        $incomingLetter->load(['documents', 'dispositions.toUser']);

        return view('pejabat.dispositions.create', [
            'letter' => $incomingLetter,
            'parent' => null,
            'recipients' => DispositionHierarchy::recipientsFor(Auth::user()),
            'action' => route('pejabat.dispositions.letters.store', $incomingLetter),
        ]);
    }

    public function storeFromLetter(Request $request, IncomingLetter $incomingLetter)
    {
        $this->authorizeLetter($incomingLetter);
        $data = $this->validated($request, null);

        DB::transaction(function () use ($incomingLetter, $data) {
            foreach ($data['to_user_ids'] as $toUserId) {
                $this->createDisposition($incomingLetter, null, (int) $toUserId, $data);
            }
            $incomingLetter->update(['status' => IncomingLetter::STATUS_IN_PROCESS]);
        });

        return redirect()->route('pejabat.dispositions.index')
            ->with('success', 'Disposisi dikirim ke '.count($data['to_user_ids']).' penerima.');
    }

    /** Disposisi lanjutan: meneruskan disposisi yang saya terima ke bawahan. */
    public function createFromParent(LetterDisposition $disposition)
    {
        $this->authorizeParent($disposition);
        $disposition->load(['incomingLetter.documents', 'fromUser', 'children.toUser']);

        return view('pejabat.dispositions.create', [
            'letter' => $disposition->incomingLetter,
            'parent' => $disposition,
            'recipients' => DispositionHierarchy::recipientsFor(Auth::user()),
            'action' => route('pejabat.dispositions.forward.store', $disposition),
        ]);
    }

    public function storeFromParent(Request $request, LetterDisposition $disposition)
    {
        $this->authorizeParent($disposition);
        $data = $this->validated($request, $disposition);

        DB::transaction(function () use ($disposition, $data) {
            $names = [];
            foreach ($data['to_user_ids'] as $toUserId) {
                $child = $this->createDisposition($disposition->incomingLetter, $disposition, (int) $toUserId, $data);
                $names[] = $child->toUser->name;
            }

            $disposition->update(['status' => LetterDisposition::STATUS_DELEGATED]);
            LetterDispositionUpdate::create([
                'letter_disposition_id' => $disposition->id,
                'updated_by_user_id' => Auth::id(),
                'status' => LetterDisposition::STATUS_DELEGATED,
                'progress_note' => 'Diteruskan ke '.implode(', ', $names).'.',
            ]);
        });

        return redirect()->route('dispositions.show', $disposition)
            ->with('success', 'Disposisi diteruskan ke '.count($data['to_user_ids']).' penerima.');
    }

    // ------------------------------------------------------------------

    public function cancel(Request $request, LetterDisposition $disposition)
    {
        abort_unless($disposition->canBeCancelledBy(Auth::user()), 403, 'Disposisi ini tidak bisa Anda batalkan.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        DispositionProgress::cancel($disposition, Auth::id(), $data['reason']);

        return back()->with('success', 'Disposisi dibatalkan.');
    }

    private function validated(Request $request, ?LetterDisposition $parent): array
    {
        $allowed = DispositionHierarchy::recipientsFor(Auth::user())->pluck('id')->all();

        $dueRules = ['nullable', 'date', 'after_or_equal:today'];
        if ($parent?->due_at) {
            $dueRules[] = 'before_or_equal:'.$parent->due_at->toDateString();
        }

        return $request->validate([
            'to_user_ids' => ['required', 'array', 'min:1'],
            'to_user_ids.*' => ['integer', 'distinct', Rule::in($allowed)],
            'instruction' => ['required', 'string', 'max:2000'],
            'priority' => ['required', 'in:normal,urgent,immediate'],
            'due_at' => $dueRules,
        ], [
            'to_user_ids.required' => 'Pilih minimal satu penerima.',
            'to_user_ids.*.in' => 'Penerima harus bawahan Anda.',
            'due_at.before_or_equal' => 'Tenggat tidak boleh melewati tenggat disposisi dari atasan ('.$parent?->due_at?->format('d/m/Y').').',
            'due_at.after_or_equal' => 'Tenggat tidak boleh tanggal yang sudah lewat.',
        ]);
    }

    private function createDisposition(IncomingLetter $letter, ?LetterDisposition $parent, int $toUserId, array $data): LetterDisposition
    {
        $disp = LetterDisposition::create([
            'parent_disposition_id' => $parent?->id,
            'incoming_letter_id' => $letter->id,
            'from_user_id' => Auth::id(),
            'to_user_id' => $toUserId,
            'instruction' => $data['instruction'],
            'priority' => $data['priority'],
            'due_at' => $data['due_at'] ?? $parent?->due_at,
            'status' => LetterDisposition::STATUS_ASSIGNED,
        ]);

        LetterDispositionUpdate::create([
            'letter_disposition_id' => $disp->id,
            'updated_by_user_id' => Auth::id(),
            'status' => LetterDisposition::STATUS_ASSIGNED,
            'progress_note' => 'Disposisi dibuat.',
        ]);

        ActivityLogger::log('letter.disposition.created', $disp, 'Disposisi ke '.(User::find($toUserId)->name ?? "user #{$toUserId}"));

        return $disp;
    }

    /** Hanya Kabag yang dituju (atau super admin) yang boleh mendisposisikan surat. */
    private function authorizeLetter(IncomingLetter $letter): void
    {
        $user = Auth::user();

        if ($user->hasRole('super_admin')) {
            abort_unless(in_array($letter->status, [
                IncomingLetter::STATUS_REGISTERED, IncomingLetter::STATUS_AWAITING_DIRECTION, IncomingLetter::STATUS_IN_PROCESS,
            ]), 422, 'Surat sudah selesai.');

            return;
        }

        abort_unless($user->hasRole('kepala_bagian'), 403, 'Disposisi pertama hanya oleh Kepala Bagian.');
        abort_unless(in_array($letter->status, [IncomingLetter::STATUS_AWAITING_DIRECTION, IncomingLetter::STATUS_IN_PROCESS]), 422, 'Surat belum diteruskan atau sudah selesai.');
        abort_if($letter->directed_to_user_id && (int) $letter->directed_to_user_id !== (int) $user->id, 403, 'Surat ini ditujukan ke Kepala Bagian lain.');
    }

    /** Hanya penerima disposisi yang boleh meneruskannya. */
    private function authorizeParent(LetterDisposition $disposition): void
    {
        abort_unless((int) $disposition->to_user_id === (int) Auth::id(), 403, 'Bukan disposisi Anda.');
        abort_unless($disposition->isForwardable(), 422, 'Disposisi ini tidak bisa diteruskan lagi.');
    }
}
