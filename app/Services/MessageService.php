<?php

namespace App\Services;

use App\Events\MessageSent;
use App\Models\Message;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Service for managing message operations.
 */
class MessageService
{
    /**
     * Send a message from one user to another.
     *
     * @param  User  $sender  The user sending the message
     * @param  User  $recipient  The user receiving the message
     * @param  string  $messageText  The sanitized message content
     */
    public function sendMessage(User $sender, User $recipient, string $messageText): Message
    {
        $message = Message::create([
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'message' => $messageText,
            'is_read' => false,
        ]);

        $message->load(['sender', 'recipient']);

        try {
            event(new MessageSent($message));
        } catch (\Exception $e) {
            Log::error('Failed to broadcast message', [
                'message_id' => $message->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $message;
    }

    /**
     * Get unread messages for a specific user.
     *
     * @param  User  $user  The user to get unread messages for
     */
    public function getUnreadMessagesForUser(User $user): Collection
    {
        return Message::with('sender')
            ->where('recipient_id', $user->id)
            ->where('is_read', false)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get conversation between two users with pagination.
     *
     * @param  User  $user1  First user
     * @param  User  $user2  Second user
     * @param  int  $perPage  Messages per page
     */
    public function getConversationBetweenUsers(User $user1, User $user2, int $perPage = 50): LengthAwarePaginator
    {
        return Message::with(['sender', 'recipient'])
            ->where(function ($query) use ($user1, $user2) {
                $query->where(function ($q) use ($user1, $user2) {
                    $q->where('sender_id', $user1->id)
                        ->where('recipient_id', $user2->id);
                })->orWhere(function ($q) use ($user1, $user2) {
                    $q->where('sender_id', $user2->id)
                        ->where('recipient_id', $user1->id);
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Mark a specific message as read.
     *
     * @param  Message  $message  The message to mark as read
     */
    public function markMessageAsRead(Message $message): void
    {
        $message->markAsRead();
    }

    /**
     * Mark all messages as read for a user, optionally filtered by sender.
     *
     * @param  User  $user  The recipient user
     * @param  User|null  $sender  Optional sender to filter messages
     */
    public function markAllMessagesAsReadForUser(User $user, ?User $sender = null): void
    {
        $query = Message::where('recipient_id', $user->id)
            ->where('is_read', false);

        if ($sender) {
            $query->where('sender_id', $sender->id);
        }

        $query->update(['is_read' => true]);
    }
}
