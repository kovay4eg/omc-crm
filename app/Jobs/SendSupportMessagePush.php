<?php

namespace App\Jobs;

use App\Models\AdminProAssignment;
use App\Models\SupportMessage;
use App\Models\User;
use App\Services\FcmPushService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendSupportMessagePush implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $messageId, public bool $newConversation = false) {}

    public function handle(FcmPushService $push): void
    {
        $message = SupportMessage::query()->with(['conversation.user'])->find($this->messageId);
        $conversation = $message?->conversation;

        if (! $message || ! $conversation) {
            return;
        }

        if ($message->sender_type === 'admin_pro') {
            $recipient = $conversation->user;
            $title = 'Відповідь служби підтримки';
            $preview = str($message->body)->stripTags()->limit(180)->toString();
        } else {
            $adminProId = AdminProAssignment::currentUserId();
            $recipient = $adminProId !== null ? User::query()->find($adminProId) : null;
            $title = $this->newConversation ? 'Нове звернення до підтримки' : 'Нове повідомлення у підтримці';
            $preview = $this->newConversation ? $conversation->requester_name.': '.$conversation->subject : $conversation->subject;
        }

        if ($recipient instanceof User) {
            $push->sendToUser($recipient, $title, $preview, [
                'type' => 'support_message', 'conversation_id' => (string) $conversation->id,
            ]);
        }
    }
}
