<?php

namespace App\Notifications;

use App\Models\Chat\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class NewMessageNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Message $message
    ) {}

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        // Calculate the number of conversations that have unread messages for the recipient
        $unreadConversationsCount = $notifiable->conversations()
            ->whereHas('messages', function ($query) use ($notifiable) {
                $query->where('user_id', '!=', $notifiable->id)
                      ->whereDoesntHave('reads', function ($q) use ($notifiable) {
                          $q->where('user_id', $notifiable->id);
                      });
            })
            ->count();

        return [
            'type' => 'chat_message',
            'title' => $this->message->user->name,
            'message' => $this->message->body,
            'url' => url('/chat?conversation_id=' . $this->message->conversation_id),
            'conversation_id' => $this->message->conversation_id,
            'message_id' => $this->message->id,
            'user_id' => $this->message->user_id,
            'unread_conversations_count' => $unreadConversationsCount,
        ];
    }

    /**
     * Get the broadcastable representation of the notification.
     */
    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        $recipient = $this->message->conversation->participants->firstWhere('id', '!=', $this->message->user_id);
        return [
            new \Illuminate\Broadcasting\PrivateChannel('private-user.' . ($recipient?->id ?? 0)),
        ];
    }
}
