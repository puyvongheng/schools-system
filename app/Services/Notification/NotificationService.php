<?php

namespace App\Services\Notification;

use App\Events\SystemNotificationEvent;
use App\Models\User;

class NotificationService
{
    protected array $targets = [];
    protected string $title = "System Notification";
    protected ?string $subtitle = null;
    protected string $message = "";
    protected string $eventType = "single";

    protected ?string $url = "/notifications";
    protected ?string $avatar = null;
    protected array $actions = [];

    protected bool $personalize = true;

    // NEW
    protected ?string $icon = null;
    protected array $tags = [];
    protected array $meta = [];
    protected ?string $category = null;
    protected ?int $priority = 1; // 1=normal, 2=high
    protected ?int $expiresAt = null;
    protected bool $urgent = false;
    protected bool $silent = false;
    protected ?int $delaySeconds = null;
protected ?string $footer = null;


    public function footer(string $text): self
{
    $this->footer = $text;
    return $this;
}


    /* ============================================================
     *  ENTRY POINTS
     * ============================================================ */

    // ផ្ញើ Notification ទៅអ្នកប្រើតែម្នាក់

    public static function toUser(int $userId): self
    {
        $self = new self();
        $self->targets = [User::findOrFail($userId)];
        $self->eventType = 'single';
        return $self;
    }
    // ផ្ញើ Notification ទៅអ្នកប្រើច្រើន (array/collection)

    public static function toUsers($users): self
    {
        $self = new self();
        $self->targets = $users instanceof \Illuminate\Support\Collection
            ? $users->all()
            : (array) $users;

        $self->eventType = "broadcast";
        return $self;
    }

    // ផ្ញើ Notification ទៅអ្នកទាំងអស់
    public static function toAll(): self
    {
        return self::toUsers(User::all());
    }

    // ផ្ញើ Notification ទៅអ្នកដែលមានតួនាទី Admin

    public static function toAdmins(): self
    {
        return self::toUsers(User::role('admin')->get());
    }


    /* ============================================================
     *  MESSAGE CUSTOMIZATION
     * ============================================================ */

    // កំណត់ចំណងជើង Notification
    public function title(string $text): self
    {
        $this->title = $text;
        return $this;
    }

    public function subtitle(string $text): self
    {
        $this->subtitle = $text;
        return $this;
    }

    public function message(string $text): self
    {
        $this->message = $text;
        return $this;
    }

    public function rawMessage(string $text): self
    {
        $this->personalize = false;
        $this->message = $text;
        return $this;
    }

    public function icon(string $emoji): self
    {
        $this->icon = $emoji;
        return $this;
    }

    public function tags(array $tags): self
    {
        $this->tags = $tags;
        return $this;
    }

    public function meta(array $meta): self
    {
        $this->meta = $meta;
        return $this;
    }

    
    public function category(string $cat): self
    {
        $this->category = $cat;
        return $this;
    }

    public function priority(int $level): self
    {
        $this->priority = $level;
        return $this;
    }

    public function expiresAt(int $timestamp): self
    {
        $this->expiresAt = $timestamp;
        return $this;
    }

    public function urgent(bool $flag = true): self
    {
        $this->urgent = $flag;
        return $this;
    }

    public function silent(bool $flag = true): self
    {
        $this->silent = $flag;
        return $this;
    }

    public function delay(int $seconds): self
    {
        $this->delaySeconds = $seconds;
        return $this;
    }


    /* Message styles */
    public function success(?string $msg = null): self
    {
        return $this->icon("✅")->message($msg ?? $this->message);
    }
    public function error(?string $msg = null): self
    {
        return $this->icon("❌")->message($msg ?? $this->message);
    }
    public function warning(?string $msg = null): self
    {
        return $this->icon("⚠️")->message($msg ?? $this->message);
    }
    public function info(?string $msg = null): self
    {
        return $this->icon("ℹ️")->message($msg ?? $this->message);
    }



    /* ============================================================
     *  OPTIONS
     * ============================================================ */

    public function url(string $url): self
    {
        $this->url = $url;
        return $this;
    }
    public function avatar(string $avatarUrl): self
    {
        $this->avatar = $avatarUrl;
        return $this;
    }
    public function actions(array $actions): self
    {
        $this->actions = $actions;
        return $this;
    }
    public function noIntro(): self
    {
        $this->personalize = false;
        return $this;
    }


    /* ============================================================
     *  INTERNAL BUILDERS
     * ============================================================ */

    private function defaultActions(): array
    {
        return [
            ['label' => 'Open', 'action' => 'open_url', 'type' => 'primary'],
            ['label' => 'Remove', 'action' => 'remove', 'type' => 'default'],
        ];
    }

    private function buildPayload(User $user): array
    {
        $msg = $this->personalize
            ? "Hi " . ($user->name ?? $user->email) . ", " . $this->message
            : $this->message;

        return [
            'title'     => $this->title,
            'subtitle'  => $this->subtitle,
            'message'   => ($this->icon ? $this->icon . " " : "") . $msg,
            'avatar'    => $this->avatar ?? asset('default.png'),
            'url'       => $this->url,
            'actions'   => $this->actions ?: $this->defaultActions(),
            'tags'      => $this->tags,
            'meta'      => $this->meta,
            'category'  => $this->category,
            'priority'  => $this->priority,
            'expires_at' => $this->expiresAt,
            'urgent'    => $this->urgent,
            'silent'    => $this->silent,
        ];
    }


    /* ============================================================
     *  SEND
     * ============================================================ */

    public function send(): int
    {
        // Delay Sending (async-like)
        if ($this->delaySeconds) {
            sleep($this->delaySeconds);
        }
        // 1️⃣ Create Notification record in database
        $notification = \App\Models\Notification\Notification::create([
            'title'      => $this->title,
            'message'    => ($this->icon ? $this->icon . " " : "") . $this->message,
            'icon'       => $this->icon,
            'tags'       => $this->tags,
            'meta'       => $this->meta,
            'category'   => $this->category,
            'priority'   => $this->priority,
            'expires_at' => $this->expiresAt ? now()->addSeconds($this->expiresAt) : null,
            'actions'    => $this->actions,
            'type'       => $this->eventType === "broadcast" ? "system" : "system",
            'created_by' => auth()->id(),
        ]);





        $sent = 0;

        foreach ($this->targets as $user) {


            // Create pivot record
            \App\Models\Notification\UserNotification::create([
                'user_id'         => $user->id,
                'notification_id' => $notification->id,
                'is_read'         => false,
                'send_status'     => true,
            ]);






            event(new SystemNotificationEvent(
                receiver_id: $user->id,
                event_type: $this->eventType,
                // payload: $this->buildPayload($user)

                payload: [
                    'id'        => $notification->id,
                    'title'     => $this->title,
                    'subtitle'  => $this->subtitle,
                    'message'   => ($this->icon ? $this->icon . " " : "") . $this->message,
                    'avatar'    => $this->avatar ?? asset('default.png'),
                    'url'       => $this->url,
                    'actions'   => $this->actions ?: $this->defaultActions(),
                    'tags'      => $this->tags,
                    'meta'      => $this->meta,
                    'category'  => $this->category,
                    'priority'  => $this->priority,
                    'expires_at' => $this->expiresAt,
                    'urgent'    => $this->urgent,
                    'silent'    => $this->silent,
                ]

            ));





            $sent++;
        }

        return $sent;
    }




}
