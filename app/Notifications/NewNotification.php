<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\BroadcastMessage;
use App\Channels\FirebaseChannel;

class NewNotification extends Notification
{
    use Queueable;

    protected array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast', FirebaseChannel::class];
    }

    public function toArray(object $notifiable): array
    {
        return $this->notificationData();
    }

    public function toDatabase(object $notifiable): array
    {
        return $this->notificationData();
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->notificationData());
    }

    protected function notificationData(): array
    {
        return [
            'type'      => $this->data['type'] ?? null,
            'title'     => $this->data['title'] ?? '',
            'message'   => $this->data['message'] ?? '',
            'user_id'   => $this->data['user_id'] ?? null,
            'post_id'   => $this->data['post_id'] ?? null,
            'image'     => $this->data['image'] ?? null,
            'url'       => $this->data['url'] ?? null,
            'icon'      => $this->data['icon'] ?? null,
            'priority'  => $this->data['priority'] ?? 'normal',
            'extra'     => $this->data['extra'] ?? [],
            'created_at'=> now()->toDateTimeString(),
        ];
    }

    public function toFirebase($notifiable): array
    {
        return [
            'title' => $this->data['title'] ?? '',
            'body'  => $this->data['message'] ?? '',
            'data'  => [
                'type'    => (string) ($this->data['type'] ?? ''),
                'post_id' => (string) ($this->data['post_id'] ?? ''),
                'url'     => (string) ($this->data['url'] ?? ''),
            ],
        ];
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new \Illuminate\Broadcasting\PrivateChannel('private-user.' . $this->data['user_id']),
        ];
    }
}