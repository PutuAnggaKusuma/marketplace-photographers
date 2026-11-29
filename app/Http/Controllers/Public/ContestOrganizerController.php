<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ContestRegistration;
use App\Models\ContestSubmission;
use App\Models\Notification;
use App\Models\PhotoContest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ContestOrganizerController extends Controller
{
    /**
     * Halaman kelola lomba milik pengaju/penyelenggara (seleksi peserta, penjurian, & ringkasan escrow).
     */
    public function manage($id)
    {
        $contest = PhotoContest::with(['registrations.user', 'submissions.user'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        $escrow = $contest->calculateEscrowSummary();

        return view('public.contests.manage', compact('contest', 'escrow'));
    }

    /**
     * Setujui pendaftaran calon peserta oleh penyelenggara lomba.
     */
    public function approveParticipant($registrationId)
    {
        $user = Auth::user();

        $txResult = DB::transaction(function () use ($registrationId, $user) {
            $registration = ContestRegistration::lockForUpdate()->findOrFail($registrationId);
            $contest = PhotoContest::lockForUpdate()->findOrFail($registration->id_contest);

            if (!$contest->isOwnedBy($user)) {
                return ['abort' => 403];
            }

            if (in_array($contest->status, ['ditutup', 'ditolak'])) {
                return ['error' => 'Lomba sedang ditutup atau tidak aktif.'];
            }

            if ($registration->status_pendaftaran === 'disetujui') {
                return ['info' => 'Peserta ini sudah disetujui sebelumnya.'];
            }

            $isPaid = (float) $contest->biaya_pendaftaran > 0;
            $statusBayar = $isPaid ? 'menunggu_pembayaran' : 'gratis';
            $deadline = $isPaid ? now()->addHours(24) : null;

            $registration->update([
                'status_pendaftaran' => 'disetujui',
                'status_pembayaran' => $statusBayar,
                'waktu_batas_pembayaran' => $deadline,
                'catatan_admin' => null,
            ]);

            return ['ok' => true, 'contest' => $contest, 'registration' => $registration, 'isPaid' => $isPaid];
        });

        if (isset($txResult['abort'])) {
            abort($txResult['abort'], 'Anda tidak memiliki akses untuk mengelola lomba ini.');
        }
        if (isset($txResult['error'])) {
            return redirect()->back()->with('error', $txResult['error']);
        }
        if (isset($txResult['info'])) {
            return redirect()->back()->with('info', $txResult['info']);
        }

        $contest = $txResult['contest'];
        $registration = $txResult['registration'];
        $message = $txResult['isPaid']
            ? "Pendaftaran Anda untuk lomba '{$contest->judul_lomba}' disetujui penyelenggara. Silakan selesaikan pembayaran biaya pendaftaran."
            : "Selamat! Pendaftaran Anda untuk lomba '{$contest->judul_lomba}' disetujui penyelenggara.";

        Notification::send(
            $registration->id_user,
            'Pendaftaran Lomba Disetujui',
            $message,
            'contest_participant_approved',
            route('public.contests.show', $contest->id)
        );

        ActivityLog::record(
            'contest_participant_approved_by_organizer',
            "Penyelenggara menyetujui pendaftaran {$registration->nama_lengkap} pada lomba '{$contest->judul_lomba}'",
            $contest
        );

        return redirect()->back()->with('success', 'Peserta berhasil disetujui.');
    }

    /**
     * Tolak pendaftaran calon peserta oleh penyelenggara lomba.
     */
    public function rejectParticipant(Request $request, $registrationId)
    {
        $request->validate([
            'catatan' => 'nullable|string|max:500',
        ]);

        $user = Auth::user();
        $reason = $request->input('catatan') ?: 'Kualifikasi pendaftaran belum memenuhi kriteria penyelenggara.';

        $txResult = DB::transaction(function () use ($registrationId, $user, $reason) {
            $registration = ContestRegistration::lockForUpdate()->findOrFail($registrationId);
            $contest = PhotoContest::lockForUpdate()->findOrFail($registration->id_contest);

            if (!$contest->isOwnedBy($user)) {
                return ['abort' => 403];
            }

            if ($registration->status_pembayaran === 'lunas') {
                return ['error' => 'Peserta yang sudah melunasi pembayaran tidak dapat ditolak dari sini.'];
            }

            $registration->update([
                'status_pendaftaran' => 'ditolak',
                'catatan_admin' => $reason,
            ]);

            return ['ok' => true, 'contest' => $contest, 'registration' => $registration];
        });

        if (isset($txResult['abort'])) {
            abort($txResult['abort'], 'Anda tidak memiliki akses untuk mengelola lomba ini.');
        }
        if (isset($txResult['error'])) {
            return redirect()->back()->with('error', $txResult['error']);
        }

        $contest = $txResult['contest'];
        $registration = $txResult['registration'];

        Notification::send(
            $registration->id_user,
            'Pendaftaran Lomba Ditolak',
            "Pendaftaran Anda pada lomba '{$contest->judul_lomba}' ditolak oleh penyelenggara. Alasan: {$reason}",
            'contest_participant_rejected',
            route('public.contests.show', $contest->id)
        );

        return redirect()->back()->with('info', 'Pendaftaran peserta ditolak.');
    }

    /**
     * Tetapkan pemenang (Juara 1, 2, 3) atau batalkan status pemenang oleh penyelenggara lomba.
     */
    public function setWinner(Request $request, $submissionId)
    {
        $request->validate([
            'rank' => 'required|in:winner_1,winner_2,winner_3,none',
            'catatan_juri' => 'nullable|string|max:500',
        ]);

        $user = Auth::user();
        $rank = $request->input('rank');

        $txResult = DB::transaction(function () use ($submissionId, $user, $rank, $request) {
            $submission = ContestSubmission::lockForUpdate()->findOrFail($submissionId);
            $contest = PhotoContest::lockForUpdate()->findOrFail($submission->id_contest);

            if (!$contest->isOwnedBy($user)) {
                return ['abort' => 403];
            }

            if ($contest->status === 'ditutup') {
                return ['error' => 'Lomba ini telah ditutup oleh Admin dan tidak dapat dijurikan.'];
            }

            if ($submission->status_submission === 'rejected') {
                return ['error' => 'Karya yang didiskualifikasi tidak dapat dijadikan pemenang.'];
            }

            if ($rank === 'none') {
                $submission->update([
                    'status_submission' => 'verified',
                    'catatan_juri' => $request->input('catatan_juri'),
                ]);

                $hasAnyWinners = ContestSubmission::where('id_contest', $contest->id)
                    ->whereIn('status_submission', ['winner_1', 'winner_2', 'winner_3'])
                    ->exists();

                if (!$hasAnyWinners) {
                    if ($contest->status === 'selesai') {
                        $isPastDeadline = $contest->end_date && \Carbon\Carbon::parse($contest->end_date)->endOfDay()->isPast();
                        $contest->status = $isPastDeadline ? 'ditutup' : 'buka';
                    }
                    if ((float) $contest->biaya_pendaftaran > 0 && $contest->payout_status === 'ready') {
                        $contest->payout_status = 'holding';
                    }
                    $contest->save();
                }
            } else {
                ContestSubmission::where('id_contest', $contest->id)
                    ->where('status_submission', $rank)
                    ->where('id', '!=', $submission->id)
                    ->update(['status_submission' => 'verified']);

                $submission->update([
                    'status_submission' => $rank,
                    'catatan_juri' => $request->input('catatan_juri'),
                ]);

                if ($contest->status === 'buka') {
                    $contest->status = 'selesai';
                }

                if ((float) $contest->biaya_pendaftaran > 0 && !in_array($contest->payout_status, ['paid', 'held_by_admin'])) {
                    $escrow = $contest->calculateEscrowSummary();
                    $contest->platform_fee_amount = $escrow['platform_fee'];
                    $contest->payout_amount = $escrow['net_payout'];
                    $contest->payout_status = $escrow['net_payout'] > 0 ? 'ready' : 'none';
                }

                $contest->save();
            }

            return ['ok' => true, 'contest' => $contest, 'submission' => $submission];
        });

        if (isset($txResult['abort'])) {
            abort($txResult['abort'], 'Anda tidak memiliki akses untuk menjurikan lomba ini.');
        }
        if (isset($txResult['error'])) {
            return redirect()->back()->with('error', $txResult['error']);
        }

        $contest = $txResult['contest'];
        $submission = $txResult['submission'];

        if ($rank !== 'none') {
            $rankLabel = match ($rank) {
                'winner_1' => 'Juara 1',
                'winner_2' => 'Juara 2',
                'winner_3' => 'Juara 3',
                default => 'Pemenang',
            };

            Notification::send(
                $submission->id_user,
                "Selamat! Karya Anda Meraih {$rankLabel}",
                "Karya '{$submission->judul_karya}' ditetapkan sebagai {$rankLabel} pada lomba '{$contest->judul_lomba}'.",
                'contest_winner',
                route('public.contests.show', $contest->id)
            );
        }

        return redirect()->back()->with('success', 'Penilaian pemenang berhasil disimpan.');
    }
}
