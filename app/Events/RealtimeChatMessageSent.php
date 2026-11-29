<?php

namespace App\Events;

use App\Models\ChatMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RealtimeChatMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $chat;
    public $userId;

    /**
     * Create a new event instance.
     */
    public function __construct(ChatMessage $message, int $recipientUserId, string $senderName, ?string $senderAvatar, int $threadId, string $chatUrl)
    {
        $this->userId = $recipientUserId;
        $this->chat = [
            'id' => $message->id,
            'thread_id' => $threadId,
            'sender_id' => $message->id_sender,
            'sender_name' => $senderName,
            'sender_avatar' => $senderAvatar,
            'message' => $message->deleted_for_all 
                ? 'Pesan telah dihapus' 
                : ($message->message ?: ($message->attachment_url ? 'Mengirim lampiran gambar' : 'Pesan baru')),
            'url' => $chatUrl,
            'time' => $message->created_at ? $message->created_at->format('H:i') : date('H:i'),
            'created_at' => $message->created_at ? $message->created_at->toIso8601String() : now()->toIso8601String(),
        ];
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('user.' . $this->userId),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'chat.received';
    }
}
