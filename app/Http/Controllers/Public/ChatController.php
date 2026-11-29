<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ChatBooking;
use App\Models\ChatMessage;
use App\Models\RoleClient;
use App\Models\RolePhotographer;
use App\Models\User;
use App\Services\BookingScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ChatController extends Controller
{
    /**
     * Helper Format Real-Time Last Seen Status WhatsApp.
     */
    public static function formatLastSeen($lastSeenAt)
    {
        if (!$lastSeenAt) {
            return [
                'is_online' => false,
                'label' => 'Aktif 7+ hari lalu',
                'color' => 'text-gray-500 dark:text-gray-400',
                'dot_color' => 'bg-gray-400',
            ];
        }

        $lastSeen = Carbon::parse($lastSeenAt);
        $diffSeconds = $lastSeen->diffInSeconds(now());

        if ($diffSeconds <= 120) {
            return [
                'is_online' => true,
                'label' => 'Online',
                'color' => 'text-emerald-700 dark:text-emerald-300 font-extrabold',
                'dot_color' => 'bg-emerald-600 animate-pulse',
            ];
        }

        $intMinutes = (int) $lastSeen->diffInMinutes(now());
        $intHours = (int) $lastSeen->diffInHours(now());
        $intDays = (int) $lastSeen->diffInDays(now());

        if ($intDays >= 7) {
            $label = 'Aktif 7+ hari lalu';
        } elseif ($intDays >= 1) {
            $label = "Aktif {$intDays} hari lalu";
        } elseif ($intHours >= 1) {
            $label = "Aktif {$intHours} jam lalu";
        } else {
            $label = "Aktif {$intMinutes} menit lalu";
        }

        return [
            'is_online' => false,
            'label' => $label,
            'color' => 'text-gray-500 dark:text-gray-400',
            'dot_color' => 'bg-gray-400',
        ];
    }

    /**
     * Helper URL Avatar (Mendukung URL eksternal Unsplash/Cloud dan storage lokal).
     */
    public static function resolveAvatarUrl($foto)
    {
        if (!$foto) return null;
        return str_starts_with($foto, 'http') ? $foto : asset('storage/' . $foto);
    }

    /**
     * Format & Urutkan Thread Chat Berdasarkan Pesan / Aktivitas Terbaru Teratas (Newest on Top).
     */
    public static function formatThreadsForUser($rawThreads, $user, $role)
    {
        return $rawThreads->sortByDesc(function ($t) {
            if ($t->lastMessage && $t->lastMessage->created_at) {
                return $t->lastMessage->created_at->timestamp;
            }
            return $t->updated_at ? $t->updated_at->timestamp : 0;
        })->values()->map(function ($t) use ($user, $role) {
            if ($role === 'photographer') {
                $otherUser = $t->client->user ?? null;
                $name = $t->client->nama ?? 'Klien';
                $initial = strtoupper(substr($name, 0, 2));
                $foto = self::resolveAvatarUrl($t->client->foto ?? null);
                $photographerId = null;
                $clientId = $t->client->id ?? null;
                $userId = $t->client->id_user ?? ($otherUser ? $otherUser->id : null);
            } else {
                $otherUser = $t->photographer->user ?? null;
                $name = $t->photographer->nama ?? 'Fotografer';
                $initial = strtoupper(substr($name, 0, 2));
                $foto = self::resolveAvatarUrl($t->photographer->foto ?? null);
                $photographerId = $t->photographer->id ?? null;
                $clientId = null;
                $userId = $t->photographer->id_user ?? ($otherUser ? $otherUser->id : null);
            }

            $status_user = self::formatLastSeen($otherUser ? $otherUser->last_seen_at : null);

            $lastMessageTime = '';
            $lastMessageIso = '';
            $lastTimestamp = 0;

            if ($t->lastMessage && $t->lastMessage->created_at) {
                $lastMessageTime = $t->lastMessage->created_at->setTimezone('Asia/Jakarta')->format('H:i');
                $lastMessageIso = $t->lastMessage->created_at->toIso8601String();
                $lastTimestamp = $t->lastMessage->created_at->timestamp;
            } elseif ($t->updated_at) {
                $lastMessageTime = $t->updated_at->setTimezone('Asia/Jakarta')->format('H:i');
                $lastMessageIso = $t->updated_at->toIso8601String();
                $lastTimestamp = $t->updated_at->timestamp;
            }

            $lastMessageText = 'Belum ada pesan';
            if ($t->lastMessage) {
                if ($t->lastMessage->deleted_for_all) {
                    $lastMessageText = '[Pesan ini telah dihapus]';
                } elseif ($t->lastMessage->attachment_url && empty(trim($t->lastMessage->message ?? ''))) {
                    $lastMessageText = '[Foto]';
                } elseif ($t->lastMessage->attachment_url) {
                    $lastMessageText = '[Foto] ' . $t->lastMessage->message;
                } else {
                    $lastMessageText = $t->lastMessage->message;
                }
            }

            return [
                'id' => $t->id,
                'name' => $name,
                'initial' => $initial,
                'foto' => $foto,
                'photographer_id' => $photographerId,
                'client_id' => $clientId,
                'user_id' => $userId,
                'last_message' => $lastMessageText,
                'last_message_time' => $lastMessageTime,
                'last_message_iso' => $lastMessageIso,
                'last_timestamp' => $lastTimestamp,
                'unread_count' => $t->messages()->where('id_sender', '!=', $user->id)->where('is_read', false)->count(),
                'status_user' => $status_user,
            ];
        });
    }

    /**
     * Helper Format Item Pesan Chat (Mendukung Edit, Hapus, Quote Reply & Foto ala WhatsApp).
     */
    protected static function formatMessageItem($msg, $user)
    {
        $isMe = (int) $msg->id_sender === (int) $user->id;
        $deletedForAll = (bool) $msg->deleted_for_all;

        // WA Standard: Edit maksimal 15 menit jika bukan pesan yang dihapus
        $canEdit = $isMe && !$deletedForAll && $msg->created_at && $msg->created_at->diffInMinutes(now()) <= 15;
        $canDeleteEveryone = $isMe && !$deletedForAll;

        // Quote Reply Data
        $replyToData = null;
        if ($msg->replyTo && !$deletedForAll) {
            $replySenderName = $msg->replyTo->sender ? $msg->replyTo->sender->nama : 'Pengguna';
            $replyToData = [
                'id' => $msg->replyTo->id,
                'id_sender' => $msg->replyTo->id_sender,
                'sender_name' => $replySenderName,
                'message' => $msg->replyTo->deleted_for_all ? '[Pesan ini telah dihapus]' : \Illuminate\Support\Str::limit($msg->replyTo->message, 90),
                'attachment_url' => $msg->replyTo->attachment_url,
            ];
        }

        // Custom Offer Data (Penawaran Khusus Chat)
        $customOfferData = null;
        if ($msg->customOffer && !$deletedForAll) {
            $offer = $msg->customOffer;
            $startTimeStr = $offer->booking_time ? substr($offer->booking_time, 0, 5) : null;
            $endTimeStr = $offer->jam_selesai
                ? substr($offer->jam_selesai, 0, 5)
                : ($offer->booking_time ? date('H:i', strtotime($offer->booking_time . ' +' . ($offer->durasi_jam ?: 4) . ' hours')) : null);

            $startDate = $offer->booking_date;
            $endDate = $offer->effective_end_date;
            $isMultiDay = (bool) $offer->is_multi_day;
            $dayCount = (int) $offer->day_count;

            if ($startDate && $isMultiDay && $endDate) {
                $sameMonthYear = $startDate->format('Y-m') === $endDate->format('Y-m');
                $dateLabel = $sameMonthYear
                    ? $startDate->translatedFormat('d') . ' - ' . $endDate->translatedFormat('d M Y') . " ({$dayCount} hari)"
                    : $startDate->translatedFormat('d M') . ' - ' . $endDate->translatedFormat('d M Y') . " ({$dayCount} hari)";
            } else {
                $dateLabel = $startDate ? $startDate->translatedFormat('d F Y') : '-';
            }

            $tzLabel = \App\Services\BookingScheduleService::getTimezoneLabel();

            $timeRangeLabel = ($startTimeStr && $endTimeStr)
                ? "{$startTimeStr} - {$endTimeStr} {$tzLabel}"
                : ($startTimeStr ? "{$startTimeStr} {$tzLabel}" : '-');

            $dpAmount = (float) round((float) $offer->harga * 0.30);

            $customOfferData = [
                'id' => $offer->id,
                'judul_penawaran' => $offer->judul_penawaran,
                'deskripsi' => $offer->deskripsi,
                'booking_date' => $dateLabel,
                'booking_date_raw' => $startDate ? $startDate->format('Y-m-d') : null,
                'booking_end_date_raw' => $endDate ? $endDate->format('Y-m-d') : null,
                'is_multi_day' => $isMultiDay,
                'day_count' => $dayCount,
                'booking_time' => $startTimeStr ? "{$startTimeStr} {$tzLabel}" : '-',
                'jam_selesai' => $endTimeStr ? "{$endTimeStr} {$tzLabel}" : null,
                'booking_time_range' => $timeRangeLabel,
                'durasi_jam' => $offer->durasi_jam,
                'lokasi' => $offer->lokasi,
                'harga' => (float) $offer->harga,
                'formatted_harga' => 'Rp ' . number_format($offer->harga, 0, ',', '.'),
                'dp_amount' => $dpAmount,
                'formatted_dp_amount' => 'Rp ' . number_format($dpAmount, 0, ',', '.'),
                'status' => $offer->status,
                'id_contract' => $offer->id_contract,
                'invoice_url' => $offer->id_contract ? route('booking.invoice', ['id' => $offer->id_contract, 'from' => 'chat']) : null,
            ];
        }

        return [
            'id' => $msg->id,
            'id_sender' => $msg->id_sender,
            'sender_name' => $msg->sender->nama ?? 'Pengguna',
            'message' => $deletedForAll ? 'Pesan ini telah dihapus' : $msg->message,
            'reply_to' => $replyToData,
            'custom_offer' => $customOfferData,
            'attachment_url' => $deletedForAll ? null : $msg->attachment_url,
            'attachment_type' => $deletedForAll ? null : ($msg->attachment_type ?? 'image'),
            'is_me' => $isMe,
            'is_read' => (bool) $msg->is_read,
            'is_edited' => (bool) $msg->is_edited,
            'edited_at' => $msg->edited_at ? $msg->edited_at->toIso8601String() : null,
            'deleted_for_all' => $deletedForAll,
            'can_edit' => $canEdit,
            'can_delete_everyone' => $canDeleteEveryone,
            'created_at' => $msg->created_at ? $msg->created_at->toIso8601String() : null,
            'time' => $msg->created_at ? $msg->created_at->format('H:i') : '',
        ];
    }

    /**
     * Tampilkan Halaman Chat Client.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $user->update(['last_seen_at' => now()]);

        $client = RoleClient::firstOrCreate(['id_user' => $user->id], [
            'nama' => $user->nama,
            'nomor_telepon' => null,
            'alamat' => null,
        ]);

        $activeThreadId = $request->query('thread');
        $photographerIdParam = $request->query('photographer') ?? $request->query('photographer_id');

        if ($photographerIdParam) {
            $threadByPhoto = ChatBooking::where('id_client', $client->id)
                ->where('id_photographer', $photographerIdParam)
                ->first();

            if (!$threadByPhoto) {
                $targetPhotographer = RolePhotographer::find($photographerIdParam);
                if ($targetPhotographer && $targetPhotographer->isPublishedToCatalog()) {
                    $threadByPhoto = ChatBooking::create([
                        'id_client' => $client->id,
                        'id_photographer' => $photographerIdParam,
                    ]);
                }
            }

            if ($threadByPhoto) {
                $activeThreadId = $threadByPhoto->id;
            }
        } elseif ($activeThreadId) {
            // Check if activeThreadId belongs to a ChatBooking
            $exists = ChatBooking::where('id_client', $client->id)->where('id', $activeThreadId)->exists();
            if (!$exists) {
                // Fallback: check if it was passed as a contract ID belonging to this client
                $contract = \App\Models\Contract::where('id', $activeThreadId)
                    ->where('id_client', $client->id)
                    ->first();
                if ($contract && $contract->id_photographer) {
                    $threadByContract = ChatBooking::firstOrCreate([
                        'id_client' => $client->id,
                        'id_photographer' => $contract->id_photographer,
                    ]);
                    $activeThreadId = $threadByContract->id;
                }
            }
        }

        $rawThreads = ChatBooking::where('id_client', $client->id)
            ->with(['photographer.user', 'lastMessage'])
            ->get();

        $formattedThreads = self::formatThreadsForUser($rawThreads, $user, 'client');
        $threads = $formattedThreads;

        $activeThread = null;
        $messages = collect();

        if ($activeThreadId) {
            $activeThreadModel = ChatBooking::where('id_client', $client->id)
                ->where('id', $activeThreadId)
                ->with(['photographer.user'])
                ->first();

            if ($activeThreadModel) {
                // Mark unread messages from photographer as read
                ChatMessage::where('id_chat_booking', $activeThreadModel->id)
                    ->where('id_sender', '!=', $user->id)
                    ->where('is_read', false)
                    ->update(['is_read' => true]);

                $photoUser = $activeThreadModel->photographer->user ?? null;
                $activeThread = (object) [
                    'id' => $activeThreadModel->id,
                    'name' => $activeThreadModel->photographer->nama ?? 'Fotografer',
                    'initial' => strtoupper(substr($activeThreadModel->photographer->nama ?? 'F', 0, 2)),
                    'foto' => self::resolveAvatarUrl($activeThreadModel->photographer->foto ?? null),
                    'photographer_id' => $activeThreadModel->photographer->id ?? null,
                    'client_id' => null,
                    'user_id' => $activeThreadModel->photographer->id_user ?? ($photoUser ? $photoUser->id : null),
                    'status_user' => self::formatLastSeen($photoUser ? $photoUser->last_seen_at : null),
                ];

                $messages = ChatMessage::where('id_chat_booking', $activeThreadModel->id)
                    ->with(['sender', 'replyTo.sender', 'customOffer'])
                    ->orderBy('created_at', 'asc')
                    ->get();
            }
        }

        $formattedMessages = $messages->filter(function ($msg) use ($user) {
            $deletedBy = $msg->deleted_by_users ?? [];
            return !in_array($user->id, $deletedBy);
        })->map(function ($msg) use ($user) {
            return self::formatMessageItem($msg, $user);
        })->values();

        return view('public.chat.index', compact('threads', 'formattedThreads', 'activeThread', 'formattedMessages'));
    }

    /**
     * Tampilkan Halaman Chat Fotografer.
     */
    public function photographerIndex(Request $request)
    {
        $user = Auth::user();
        $user->update(['last_seen_at' => now()]);

        $photographer = RolePhotographer::where('id_user', $user->id)->firstOrFail();

        $rawThreads = ChatBooking::where('id_photographer', $photographer->id)
            ->with(['client.user', 'lastMessage'])
            ->get();

        $formattedThreads = self::formatThreadsForUser($rawThreads, $user, 'photographer');
        $threads = $formattedThreads;

        $activeThreadId = $request->query('thread');

        $activeThread = null;
        $messages = collect();

        if ($activeThreadId) {
            $activeThreadModel = ChatBooking::where('id_photographer', $photographer->id)
                ->where('id', $activeThreadId)
                ->with(['client.user'])
                ->first();

            if ($activeThreadModel) {
                // Mark unread messages from client as read
                ChatMessage::where('id_chat_booking', $activeThreadModel->id)
                    ->where('id_sender', '!=', $user->id)
                    ->where('is_read', false)
                    ->update(['is_read' => true]);

                $clientUser = $activeThreadModel->client->user ?? null;
                $activeThread = (object) [
                    'id' => $activeThreadModel->id,
                    'name' => $activeThreadModel->client->nama ?? 'Klien',
                    'initial' => strtoupper(substr($activeThreadModel->client->nama ?? 'K', 0, 2)),
                    'foto' => self::resolveAvatarUrl($activeThreadModel->client->foto ?? null),
                    'photographer_id' => null,
                    'client_id' => $activeThreadModel->client->id ?? null,
                    'user_id' => $activeThreadModel->client->id_user ?? ($clientUser ? $clientUser->id : null),
                    'status_user' => self::formatLastSeen($clientUser ? $clientUser->last_seen_at : null),
                ];

                $messages = ChatMessage::where('id_chat_booking', $activeThreadModel->id)
                    ->with(['sender', 'replyTo.sender', 'customOffer'])
                    ->orderBy('created_at', 'asc')
                    ->get();
            }
        }

        $formattedMessages = $messages->filter(function ($msg) use ($user) {
            $deletedBy = $msg->deleted_by_users ?? [];
            return !in_array($user->id, $deletedBy);
        })->map(function ($msg) use ($user) {
            return self::formatMessageItem($msg, $user);
        })->values();

        return view('photographer.chat.index', compact('threads', 'formattedThreads', 'activeThread', 'formattedMessages'));
    }

    /**
     * Memulai atau Membuka Thread Chat dari Fotografer ke Klien Spesifik.
     */
    public function photographerStartChat(Request $request, $clientId)
    {
        $user = Auth::user();
        $photographer = RolePhotographer::where('id_user', $user->id)->firstOrFail();

        $client = RoleClient::findOrFail($clientId);

        $thread = ChatBooking::firstOrCreate([
            'id_client' => $client->id,
            'id_photographer' => $photographer->id,
        ]);

        $params = ['thread' => $thread->id];
        if ($request->filled('prefill')) {
            $params['prefill'] = $request->input('prefill');
        }

        return redirect()->route('photographer.chat', $params);
    }

    /**
     * Mulai Chat dari Halaman Profil Fotografer / Tombol Kontak.
     */
    public function startChat(Request $request, $photographerId)
    {
        $user = Auth::user();
        $photographer = RolePhotographer::findOrFail($photographerId);

        $client = RoleClient::firstOrCreate(['id_user' => $user->id], [
            'nama' => $user->nama,
            'nomor_telepon' => null,
            'alamat' => null,
        ]);

        $thread = ChatBooking::where('id_client', $client->id)
            ->where('id_photographer', $photographer->id)
            ->first();

        if (!$thread) {
            if (!$photographer->isPublishedToCatalog()) {
                abort(404, 'Etalase fotografer ini belum aktif di katalog publik.');
            }
            $thread = ChatBooking::create([
                'id_client' => $client->id,
                'id_photographer' => $photographer->id,
            ]);
        }

        $params = ['thread' => $thread->id];
        if ($request->filled('prefill')) {
            $params['prefill'] = $request->input('prefill');
        }

        if ($user->role === 'photographer') {
            return redirect()->route('photographer.chat', $params);
        }

        return redirect()->route('client.chat', $params);
    }

    /**
     * Ambil Pesan Terbaru via JSON (Dipakai oleh Alpine.js Polling & SPA Switch).
     */
    public function getMessages($chatBookingId)
    {
        $user = Auth::user();
        $user->update(['last_seen_at' => now()]);

        $thread = ChatBooking::findOrFail($chatBookingId);

        // Mark unread messages as read
        ChatMessage::where('id_chat_booking', $thread->id)
            ->where('id_sender', '!=', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $otherUser = null;
        $otherName = '';
        $otherAvatar = '';
        $otherInitial = '';
        $photographerId = null;
        $clientId = null;
        $userId = null;

        if ($user->role === 'photographer') {
            $otherUser = $thread->client->user ?? null;
            $otherName = $thread->client->nama ?? 'Klien';
            $otherAvatar = self::resolveAvatarUrl($thread->client->foto ?? null);
            $otherInitial = strtoupper(substr($otherName, 0, 2));
            $clientId = $thread->client->id ?? null;
            $userId = $thread->client->id_user ?? ($otherUser ? $otherUser->id : null);
        } else {
            $otherUser = $thread->photographer->user ?? null;
            $otherName = $thread->photographer->nama ?? 'Fotografer';
            $otherAvatar = self::resolveAvatarUrl($thread->photographer->foto ?? null);
            $otherInitial = strtoupper(substr($otherName, 0, 2));
            $photographerId = $thread->photographer->id ?? null;
            $userId = $thread->photographer->id_user ?? ($otherUser ? $otherUser->id : null);
        }

        $otherStatus = self::formatLastSeen($otherUser ? $otherUser->last_seen_at : null);
        $otherUserId = $otherUser ? $otherUser->id : null;
        $otherIsTyping = $otherUserId ? \Illuminate\Support\Facades\Cache::has("chat_typing_{$thread->id}_{$otherUserId}") : false;

        $messages = ChatMessage::where('id_chat_booking', $thread->id)
            ->with(['sender', 'replyTo.sender', 'customOffer'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->filter(function ($msg) use ($user) {
                $deletedBy = $msg->deleted_by_users ?? [];
                return !in_array($user->id, $deletedBy);
            })
            ->map(function ($msg) use ($user) {
                return self::formatMessageItem($msg, $user);
            })
            ->values();

        // Muat daftar threads terupdate untuk sinkronisasi real-time sidebar
        if ($user->role === 'photographer') {
            $photographer = RolePhotographer::where('id_user', $user->id)->first();
            $rawThreads = $photographer ? ChatBooking::where('id_photographer', $photographer->id)->with(['client.user', 'lastMessage'])->get() : collect();
            $formattedThreads = self::formatThreadsForUser($rawThreads, $user, 'photographer');
        } else {
            $client = RoleClient::where('id_user', $user->id)->first();
            $rawThreads = $client ? ChatBooking::where('id_client', $client->id)->with(['photographer.user', 'lastMessage'])->get() : collect();
            $formattedThreads = self::formatThreadsForUser($rawThreads, $user, 'client');
        }

        return response()->json([
            'success' => true,
            'thread_id' => $thread->id,
            'other_name' => $otherName,
            'other_avatar' => $otherAvatar,
            'other_initial' => $otherInitial,
            'photographer_id' => $photographerId,
            'client_id' => $clientId,
            'user_id' => $userId,
            'other_status' => $otherStatus,
            'other_is_typing' => $otherIsTyping,
            'messages' => $messages,
            'threads' => $formattedThreads,
        ]);
    }

    /**
     * Set Status Sedang Mengetik (Typing Heartbeat).
     */
    public function setTyping(Request $request)
    {
        $request->validate([
            'id_chat_booking' => ['required', 'exists:chat_bookings,id'],
        ]);

        $user = Auth::user();
        \Illuminate\Support\Facades\Cache::put("chat_typing_{$request->id_chat_booking}_{$user->id}", true, now()->addSeconds(4));

        return response()->json(['success' => true]);
    }

    /**
     * Kirim Pesan Baru ke Thread Chat (Mendukung Teks, Quote Reply, dan Foto Referensi).
     */
    public function sendMessage(Request $request)
    {
        $request->validate([
            'id_chat_booking' => ['required', 'exists:chat_bookings,id'],
            'message' => ['nullable', 'string', 'max:2000'],
            'reply_to_id' => ['nullable', 'exists:chat_messages,id'],
            'attachment' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ], [
            'attachment.file' => 'Lampiran foto tidak valid.',
            'attachment.mimes' => 'Format lampiran foto harus JPG, PNG, atau WEBP.',
            'attachment.max' => 'Ukuran lampiran foto maksimal 5 MB.',
        ]);

        if (empty(trim($request->message ?? '')) && !$request->hasFile('attachment')) {
            return response()->json(['success' => false, 'message' => 'Pesan atau foto tidak boleh kosong.'], 422);
        }

        $user = Auth::user();
        $user->update(['last_seen_at' => now()]);

        $thread = ChatBooking::findOrFail($request->id_chat_booking);

        $isClient = $thread->client && (int) $thread->client->id_user === (int) $user->id;
        $isPhotographer = $thread->photographer && (int) $thread->photographer->id_user === (int) $user->id;
        if (!$isClient && !$isPhotographer && !in_array($user->role, ['admin', 'super_admin'])) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses ke percakapan ini.'], 403);
        }

        $attachmentUrl = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $filename = 'chat_' . time() . '_' . \Illuminate\Support\Str::random(10) . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('chat_attachments', $filename, 'public');
            $attachmentUrl = asset('storage/' . $path);
        }

        $replyToId = null;
        if ($request->filled('reply_to_id')) {
            $validReply = ChatMessage::where('id', $request->reply_to_id)
                ->where('id_chat_booking', $thread->id)
                ->exists();
            if ($validReply) {
                $replyToId = (int) $request->reply_to_id;
            }
        }

        $msg = ChatMessage::create([
            'id_chat_booking' => $thread->id,
            'id_sender' => $user->id,
            'reply_to_id' => $replyToId,
            'message' => $request->message ?? '',
            'attachment_url' => $attachmentUrl,
            'attachment_type' => $attachmentUrl ? 'image' : null,
            'is_read' => false,
        ]);

        $thread->touch();

        \Illuminate\Support\Facades\Cache::forget("chat_typing_{$thread->id}_{$user->id}");

        // Broadcast Real-Time via Laravel Reverb WebSocket (Thread & Recipient User)
        self::broadcastChatMessage($msg, $thread, $user);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => self::formatMessageItem($msg->fresh(['sender', 'replyTo.sender']), $user),
            ]);
        }

        return redirect()->back();
    }

    /**
     * Broadcast real-time message to active chat thread AND to recipient's private user channel.
     */
    public static function broadcastChatMessage(ChatMessage $msg, ChatBooking $thread, User $sender)
    {
        // 1. Broadcast to the active thread channel (chat.{threadId})
        \App\Services\RealtimeBroadcastService::broadcastSafely(
            new \App\Events\MessageSent($msg->fresh(['sender', 'replyTo.sender']), $sender),
            true
        );

        // 2. Broadcast to recipient's personal channel (user.{recipientId}) for navbar badge & toast popup
        $thread->loadMissing(['client.user', 'photographer.user']);
        $recipientUserId = null;
        $senderName = $sender->nama;
        $senderAvatar = null;
        $chatUrl = route('client.chat', ['thread' => $thread->id]);

        if ((int) $sender->id === (int) ($thread->client?->id_user ?? 0)) {
            // Sender is Client -> recipient is Photographer
            $recipientUserId = $thread->photographer?->id_user;
            $senderName = $thread->client?->nama ?? $sender->nama;
            $senderAvatar = self::resolveAvatarUrl($thread->client?->foto ?? null);
            $chatUrl = route('photographer.chat', ['thread' => $thread->id]);
        } else {
            // Sender is Photographer -> recipient is Client
            $recipientUserId = $thread->client?->id_user;
            $senderName = $thread->photographer?->nama ?? $sender->nama;
            $senderAvatar = self::resolveAvatarUrl($thread->photographer?->foto ?? null);
            $chatUrl = route('client.chat', ['thread' => $thread->id]);
        }

        if ($recipientUserId) {
            \App\Services\RealtimeBroadcastService::broadcastSafely(
                new \App\Events\RealtimeChatMessageSent(
                    $msg,
                    (int) $recipientUserId,
                    $senderName,
                    $senderAvatar,
                    (int) $thread->id,
                    $chatUrl
                ),
                false
            );
        }
    }

    /**
     * Edit Pesan Chat (Maksimal 15 Menit sejak dikirim).
     */
    public function updateMessage(Request $request, $id)
    {
        $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $user = Auth::user();
        $user->update(['last_seen_at' => now()]);

        $msg = ChatMessage::findOrFail($id);

        if ((int) $msg->id_sender !== (int) $user->id) {
            return response()->json(['success' => false, 'message' => 'Anda tidak berhak mengedit pesan ini.'], 403);
        }

        if ($msg->deleted_for_all) {
            return response()->json(['success' => false, 'message' => 'Pesan yang sudah dihapus tidak dapat diedit.'], 400);
        }

        if ($msg->created_at && $msg->created_at->diffInMinutes(now()) > 15) {
            return response()->json(['success' => false, 'message' => 'Batas waktu pengeditan pesan (15 menit) telah berakhir.'], 400);
        }

        $msg->update([
            'message' => $request->message,
            'is_edited' => true,
            'edited_at' => now(),
        ]);

        $msg->chatBooking->touch();

        return response()->json([
            'success' => true,
            'message' => self::formatMessageItem($msg->fresh(), $user),
        ]);
    }

    /**
     * Hapus Pesan Chat (Hapus untuk Semua Orang / Hapus untuk Saya).
     */
    public function deleteMessage(Request $request, $id)
    {
        $user = Auth::user();
        $user->update(['last_seen_at' => now()]);

        $msg = ChatMessage::findOrFail($id);
        $mode = $request->input('mode', 'for_everyone'); // 'for_everyone' or 'for_me'

        $thread = $msg->chatBooking;
        $isClient = $thread->client && (int) $thread->client->id_user === (int) $user->id;
        $isPhotographer = $thread->photographer && (int) $thread->photographer->id_user === (int) $user->id;
        if (!$isClient && !$isPhotographer && $user->role !== 'super_admin') {
            return response()->json(['success' => false, 'message' => 'Anda bukan peserta percakapan ini.'], 403);
        }

        if ($mode === 'for_everyone') {
            if ((int) $msg->id_sender !== (int) $user->id) {
                return response()->json(['success' => false, 'message' => 'Hanya pengirim yang dapat menarik pesan untuk semua orang.'], 403);
            }

            if ($msg->attachment_url) {
                if (str_contains($msg->attachment_url, '/storage/chat_attachments/')) {
                    $oldPath = str_replace(asset('storage/'), '', $msg->attachment_url);
                    Storage::disk('public')->delete(ltrim($oldPath, '/'));
                } elseif (str_starts_with($msg->attachment_url, 'chat_attachments/') && Storage::disk('public')->exists($msg->attachment_url)) {
                    Storage::disk('public')->delete($msg->attachment_url);
                }
            }

            $msg->update([
                'deleted_for_all' => true,
                'message' => 'Pesan ini telah dihapus',
                'attachment_url' => null,
            ]);
        } else {
            // for_me: append to deleted_by_users array
            $deletedBy = $msg->deleted_by_users ?? [];
            if (!in_array($user->id, $deletedBy)) {
                $deletedBy[] = $user->id;
                $msg->update(['deleted_by_users' => $deletedBy]);
            }
        }

        $thread->touch();

        return response()->json([
            'success' => true,
            'mode' => $mode,
            'message' => self::formatMessageItem($msg->fresh(), $user),
        ]);
    }

    /**
     * Endpoint API Real-Time Unread Chat Count.
     */
    public function getUnreadCount()
    {
        if (!Auth::check()) {
            return response()->json(['unread_count' => 0]);
        }

        $user = Auth::user();
        $unreadCount = 0;

        if ($user->role === 'client') {
            $client = RoleClient::where('id_user', $user->id)->first();
            if ($client) {
                $threadIds = ChatBooking::where('id_client', $client->id)->pluck('id');
                $unreadCount = ChatMessage::whereIn('id_chat_booking', $threadIds)
                    ->where('id_sender', '!=', $user->id)
                    ->where('is_read', false)
                    ->count();
            }
        } elseif ($user->role === 'photographer') {
            $photographer = RolePhotographer::where('id_user', $user->id)->first();
            if ($photographer) {
                $threadIds = ChatBooking::where('id_photographer', $photographer->id)->pluck('id');
                $unreadCount = ChatMessage::whereIn('id_chat_booking', $threadIds)
                    ->where('id_sender', '!=', $user->id)
                    ->where('is_read', false)
                    ->count();
            }
        }

        return response()->json([
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * Kirim Penawaran Khusus via Chat (Custom Offer / Quote oleh Fotografer).
     */
    public function storeCustomOffer(Request $request)
    {
        $request->validate([
            'id_chat_booking' => ['required', 'exists:chat_bookings,id'],
            'judul_penawaran' => ['required', 'string', 'min:3', 'max:200'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'booking_end_date' => ['nullable', 'date', 'after_or_equal:booking_date'],
            'booking_time' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'jam_selesai' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'durasi_jam' => ['nullable', 'integer', 'min:1', 'max:720'],
            'lokasi' => ['required', 'string', 'max:255'],
            'harga' => ['required', 'numeric', 'min:50000'],
            'deskripsi' => ['required', 'string', 'max:2000'],
        ], [
            'judul_penawaran.required' => 'Judul paket penawaran khusus wajib diisi.',
            'booking_date.required' => 'Tanggal mulai rencana sesi pemotretan wajib ditentukan.',
            'booking_date.after_or_equal' => 'Tanggal sesi minimal hari ini atau mendatang.',
            'booking_end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'booking_time.required' => 'Jam mulai pemotretan wajib ditentukan.',
            'booking_time.regex' => 'Format jam mulai tidak valid.',
            'jam_selesai.required' => 'Jam selesai pemotretan wajib ditentukan.',
            'jam_selesai.regex' => 'Format jam selesai tidak valid.',
            'lokasi.required' => 'Lokasi pemotretan wajib diisi.',
            'harga.required' => 'Total tarif penawaran khusus wajib diisi.',
            'harga.min' => 'Tarif penawaran khusus minimal Rp 50.000.',
            'deskripsi.required' => 'Rincian fasilitas dan ketentuan penawaran wajib dijelaskan.',
        ]);

        $user = Auth::user();
        $thread = ChatBooking::with(['client.user'])->findOrFail($request->id_chat_booking);

        $photographer = RolePhotographer::where('id_user', $user->id)->first();
        if (!$photographer || $thread->id_photographer !== $photographer->id) {
            return response()->json(['success' => false, 'message' => 'Hanya fotografer pemilik obrolan yang dapat membuat penawaran khusus.'], 403);
        }

        if (!$photographer->isFeatureUnlocked()) {
            return response()->json(['success' => false, 'message' => 'Profil fotografer harus lengkap dan diverifikasi Admin terlebih dahulu.'], 403);
        }

        $startDate = $request->booking_date;
        $endDate = $request->filled('booking_end_date') ? $request->booking_end_date : $startDate;
        $startTime = substr($request->booking_time, 0, 5);
        $endTime = substr($request->jam_selesai, 0, 5);

        $startMin = BookingScheduleService::parseTimeToMinutes($startTime);
        $endMin = BookingScheduleService::parseEndTimeToMinutes($endTime);
        if ($startMin === null || $endMin === null) {
            return response()->json([
                'success' => false,
                'message' => 'Format jam mulai atau jam selesai tidak valid.',
                'errors' => ['jam_selesai' => ['Format jam tidak valid.']],
            ], 422);
        }

        // Jika pemotretan pada hari yang sama, jam selesai wajib minimal 1 jam (60 menit) setelah jam mulai
        if ($startDate === $endDate) {
            if ($startMin >= $endMin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Jam selesai harus lebih akhir daripada jam mulai.',
                    'errors' => ['jam_selesai' => ['Jam selesai harus lebih akhir daripada jam mulai.']],
                ], 422);
            }
            if (($endMin - $startMin) < 60) {
                return response()->json([
                    'success' => false,
                    'message' => 'Durasi sesi penawaran khusus minimal 1 jam (60 menit).',
                    'errors' => ['jam_selesai' => ['Durasi sesi pemotretan minimal 1 jam (60 menit).']],
                ], 422);
            }
        }

        if ($startDate === Carbon::now()->toDateString()) {
            $nowMinutes = (Carbon::now()->hour * 60) + Carbon::now()->minute;
            if ($startMin <= $nowMinutes) {
                return response()->json([
                    'success' => false,
                    'message' => 'Jam mulai hari ini tidak boleh sudah terlewat dari waktu sekarang.',
                    'errors' => ['booking_time' => ['Jam mulai hari ini sudah terlewat.']],
                ], 422);
            }
        }

        // Validasi bentrok kalender (jam bebas melewati jam tutup reguler, hanya cek libur & pesanan aktif)
        $conflictError = BookingScheduleService::validateCustomOfferSchedule(
            $photographer->id,
            $startDate,
            $endDate,
            $startMin,
            $endMin
        );
        if ($conflictError !== null) {
            return response()->json([
                'success' => false,
                'message' => $conflictError,
                'errors' => ['booking_date' => [$conflictError]],
            ], 422);
        }

        $dayCount = max(1, (int) Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) + 1);
        $dailyHours = max(1, (int) ceil(($endMin - $startMin) / 60));
        $computedDurasi = $request->filled('durasi_jam')
            ? (int) $request->durasi_jam
            : ($dailyHours * $dayCount);

        $offer = \App\Models\ChatCustomOffer::create([
            'id_chat_booking' => $thread->id,
            'id_photographer' => $photographer->id,
            'id_client' => $thread->id_client,
            'judul_penawaran' => trim($request->judul_penawaran),
            'deskripsi' => trim($request->deskripsi),
            'booking_date' => $startDate,
            'booking_end_date' => $endDate,
            'booking_time' => $startTime,
            'jam_selesai' => $endTime,
            'durasi_jam' => $computedDurasi,
            'lokasi' => trim($request->lokasi),
            'harga' => $request->harga,
            'status' => 'pending',
        ]);

        $formattedHarga = 'Rp ' . number_format($offer->harga, 0, ',', '.');
        $msgText = "Mengirimkan Penawaran Khusus: {$offer->judul_penawaran} — {$formattedHarga}";

        $msg = ChatMessage::create([
            'id_chat_booking' => $thread->id,
            'id_sender' => $user->id,
            'id_custom_offer' => $offer->id,
            'message' => $msgText,
            'attachment_url' => null,
            'attachment_type' => 'custom_offer',
            'is_read' => false,
        ]);

        $thread->touch();

        self::broadcastChatMessage($msg, $thread, $user);

        // Notifikasi In-App ke Klien
        if ($thread->client && $thread->client->id_user) {
            \App\Models\Notification::send(
                $thread->client->id_user,
                'Penawaran Khusus Diterima',
                "Fotografer {$photographer->nama} mengirimkan penawaran khusus '{$offer->judul_penawaran}' seharga {$formattedHarga}.",
                'custom_offer',
                route('client.chat', ['thread' => $thread->id])
            );
        }

        \App\Models\ActivityLog::record(
            'custom_offer_sent',
            "Fotografer {$photographer->nama} mengirimkan penawaran khusus '{$offer->judul_penawaran}' seharga {$formattedHarga} ke klien {$thread->client->nama}",
            $offer
        );

        return response()->json([
            'success' => true,
            'message' => 'Penawaran khusus berhasil dikirimkan ke obrolan klien!',
            'offer_id' => $offer->id,
            'chat_message' => self::formatMessageItem($msg->fresh(['sender', 'customOffer']), $user),
        ]);
    }

    /**
     * Setujui Penawaran Khusus oleh Klien & Terbitkan Kontrak Invoice.
     */
    public function acceptCustomOffer(Request $request, $id)
    {
        $request->validate([
            'payment_type' => ['nullable', 'in:full,dp'],
        ]);

        $user = Auth::user();
        $client = RoleClient::where('id_user', $user->id)->first();

        try {
            $result = DB::transaction(function () use ($request, $id, $user, $client) {
                $offer = \App\Models\ChatCustomOffer::with(['chatBooking', 'photographer.user', 'client'])
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!$client || $offer->id_client !== $client->id) {
                    return ['error' => 'Hanya klien penerima yang berhak menyetujui penawaran ini.', 'status' => 403];
                }

                if ($offer->status !== 'pending') {
                    return ['error' => 'Penawaran ini sudah diproses sebelumnya.', 'status' => 400];
                }

                $startDate = $offer->booking_date ? $offer->booking_date->format('Y-m-d') : null;
                $endDate = $offer->effective_end_date ? $offer->effective_end_date->format('Y-m-d') : $startDate;
                $startTimeStr = $offer->booking_time ? substr($offer->booking_time, 0, 5) : '08:00';
                $endTimeStr = $offer->jam_selesai
                    ? substr($offer->jam_selesai, 0, 5)
                    : date('H:i', strtotime($startTimeStr . ' +' . ($offer->durasi_jam ?: 4) . ' hours'));

                $startMin = BookingScheduleService::parseTimeToMinutes($startTimeStr);
                $endMin = BookingScheduleService::parseEndTimeToMinutes($endTimeStr);

                if ($startDate && $endDate) {
                    $conflictError = BookingScheduleService::validateCustomOfferSchedule(
                        $offer->id_photographer,
                        $startDate,
                        $endDate,
                        $startMin,
                        $endMin
                    );
                    if ($conflictError !== null) {
                        return [
                            'error' => 'Jadwal penawaran ini sudah tidak tersedia: ' . $conflictError,
                            'status' => 422,
                        ];
                    }
                }

                $paymentType = $request->input('payment_type', 'full') === 'dp' ? 'dp' : 'full';
                $totalHarga = (float) $offer->harga;
                $jumlahDp = $paymentType === 'dp' ? (float) round($totalHarga * 0.30) : null;
                $initialAmount = $paymentType === 'dp' ? $jumlahDp : $totalHarga;
                $feeMarketplace = round($totalHarga * 0.10);
                $netPayout = $totalHarga - $feeMarketplace;

                // 1. Buat Contract Resmi
                $contract = \App\Models\Contract::create([
                    'id_photographer' => $offer->id_photographer,
                    'id_client' => $offer->id_client,
                    'jumlah' => $totalHarga,
                    'payment_type' => $paymentType,
                    'jumlah_dp' => $jumlahDp,
                    'fee_marketplace' => $feeMarketplace,
                    'payout_amount' => $netPayout,
                    'status_contract' => 'pending_payment',
                    'status_payout' => null,
                    'is_validated_client' => false,
                    'is_validated_photographer' => true,
                    'payout_notes' => 'Pemesanan Penawaran Khusus Chat: ' . $offer->judul_penawaran,
                ]);

                // 2. Buat ContractBooking Detail
                \App\Models\ContractBooking::create([
                    'id_contract' => $contract->id,
                    'id_service' => null,
                    'booking_date' => $startDate,
                    'booking_end_date' => $endDate,
                    'jam_mulai' => strlen($startTimeStr) === 5 ? $startTimeStr . ':00' : $startTimeStr,
                    'jam_selesai' => strlen($endTimeStr) === 5 ? $endTimeStr . ':00' : $endTimeStr,
                    'durasi' => max(1, (int) $offer->durasi_jam),
                    'spare_before_minutes' => 0,
                    'spare_after_minutes' => 0,
                    'allow_same_location_bypass' => false,
                    'lokasi' => $offer->lokasi,
                    'catatan_khusus' => "Penawaran Khusus Chat: {$offer->judul_penawaran}. " . $offer->deskripsi,
                    'status_booking' => 'confirmed',
                ]);

                // Terapkan batas waktu pembayaran dinamis
                $contract->update([
                    'expired_at' => $contract->calculatePaymentDeadline(),
                ]);

                // 3. Buat Payment Record Awal (Penuh atau DP 30%)
                \App\Models\Payment::create([
                    'id_contract' => $contract->id,
                    'payment_amount' => $initialAmount,
                    'payment_status' => 'pending',
                    'contract_payment_type' => $paymentType,
                    'payment_type' => 'transfer',
                    'external_id' => ($paymentType === 'dp' ? 'INV-ODP-' : 'INV-OFR-') . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(6)),
                ]);

                // 4. Update Status Penawaran Khusus
                $offer->update([
                    'status' => 'accepted',
                    'id_contract' => $contract->id,
                ]);

                return [
                    'offer' => $offer,
                    'contract' => $contract,
                    'payment_type' => $paymentType,
                ];
            });
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Penawaran khusus tidak ditemukan.'], 404);
        }

        if (isset($result['error'])) {
            return response()->json(['success' => false, 'message' => $result['error']], $result['status']);
        }

        $offer = $result['offer'];
        $contract = $result['contract'];
        $paymentLabel = $result['payment_type'] === 'dp' ? 'Uang Muka (DP 30%)' : 'Pembayaran Penuh';
        $contractCode = 'KTRK-' . str_pad($contract->id, 5, '0', STR_PAD_LEFT);

        // 5. Kirim Pesan Konfirmasi di Chat dan Broadcast Real-Time
        $chatMsg = ChatMessage::create([
            'id_chat_booking' => $offer->id_chat_booking,
            'id_sender' => $user->id,
            'message' => "Saya telah menyetujui penawaran khusus '{$offer->judul_penawaran}' ({$contractCode}) dengan skema {$paymentLabel}. Menuju pembayaran invoice...",
            'is_read' => false,
        ]);

        $offer->chatBooking->touch();

        self::broadcastChatMessage($chatMsg, $offer->chatBooking, $user);

        // 6. Notifikasi ke Fotografer
        if ($offer->photographer && $offer->photographer->id_user) {
            \App\Models\Notification::send(
                $offer->photographer->id_user,
                'Penawaran Khusus Disetujui',
                "Klien {$client->nama} telah menyetujui penawaran khusus '{$offer->judul_penawaran}' ({$contractCode}). Klien diarahkan untuk melakukan {$paymentLabel}.",
                'custom_offer_accepted',
                route('photographer.bookings')
            );
        }

        \App\Models\ActivityLog::record(
            'custom_offer_accepted',
            "Klien {$client->nama} menyetujui penawaran khusus '{$offer->judul_penawaran}' ({$contractCode}) dengan {$paymentLabel}",
            $contract
        );

        $invoiceUrl = route('booking.invoice', ['id' => $contract->id, 'from' => 'chat']);

        return response()->json([
            'success' => true,
            'message' => 'Penawaran berhasil disetujui. Mengarahkan ke halaman pembayaran...',
            'invoice_url' => $invoiceUrl,
            'redirect_url' => $invoiceUrl,
        ]);
    }

    /**
     * Tolak Penawaran Khusus oleh Klien.
     */
    public function rejectCustomOffer(Request $request, $id)
    {
        $user = Auth::user();
        $client = RoleClient::where('id_user', $user->id)->first();

        $txResult = DB::transaction(function () use ($id, $user, $client) {
            $offer = \App\Models\ChatCustomOffer::with(['chatBooking', 'photographer.user', 'client'])
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$client || $offer->id_client !== $client->id) {
                return ['error' => 'Hanya klien penerima yang berhak menolak penawaran ini.', 'code' => 403];
            }

            if ($offer->status !== 'pending') {
                return ['error' => 'Penawaran ini sudah diproses sebelumnya.', 'code' => 400];
            }

            $offer->update(['status' => 'rejected']);

            $chatMsg = ChatMessage::create([
                'id_chat_booking' => $offer->id_chat_booking,
                'id_sender' => $user->id,
                'message' => "Mohon maaf, saya belum dapat menyetujui penawaran khusus '{$offer->judul_penawaran}' saat ini.",
                'is_read' => false,
            ]);

            $offer->chatBooking->touch();

            return [
                'offer' => $offer,
                'chatMsg' => $chatMsg,
            ];
        });

        if (isset($txResult['error'])) {
            return response()->json(['success' => false, 'message' => $txResult['error']], $txResult['code']);
        }

        $offer = $txResult['offer'];
        $chatMsg = $txResult['chatMsg'];

        self::broadcastChatMessage($chatMsg, $offer->chatBooking, $user);

        if ($offer->photographer && $offer->photographer->id_user) {
            \App\Models\Notification::send(
                $offer->photographer->id_user,
                'Penawaran Khusus Ditolak',
                "Klien {$client->nama} menolak penawaran khusus '{$offer->judul_penawaran}'.",
                'custom_offer_rejected',
                route('photographer.chat', ['thread' => $offer->id_chat_booking])
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Penawaran khusus ditolak.',
        ]);
    }
}