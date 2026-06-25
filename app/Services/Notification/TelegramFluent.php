<?php

namespace App\Services\Notification;

class TelegramFluent
{
    protected ?string $chatId = null;

    protected ?string $title = null;

    protected ?string $subtitle = null;

    protected ?string $message = null;

    protected ?string $footer = null;

    protected ?string $nav = null;

    protected ?string $caption = null;

    protected ?string $photo = null;

    protected ?string $video = null;

    protected ?string $voice = null;

    protected ?string $previewUrl = null; // <--- ADD THIS

    protected array $buttons = [];

    // New properties for Invoice/Table
    protected array $keyValues = [];

    protected ?string $tableHtml = null;

    public static function make(): self
    {
        return new self;
    }

    // NEW: Add Key-Value lines (e.g., "No: INV-001")
    public function kv(string $label, string $value): self
    {
        $this->keyValues[] = "<b>{$label}:</b> <code>{$value}</code>";

        return $this;
    }

    // NEW: Generate the Invoice Table

    public function table(array $data, array $columns, ?array $summary = null): self
    {
        // 1. Build Headers & Mask
        $maskParts = [];
        $headers = [];
        $totalWidth = 0;

        foreach ($columns as $headerText => $config) {
            $width = $config['width'] ?? 10;
            $align = $config['align'] ?? 'left'; // 'left' or 'right'

            // Sprintf format: %-10.10s (Left) or %10.10s (Right)
            $prefix = ($align === 'left') ? '-' : '';
            $maskParts[] = "%{$prefix}{$width}.{$width}s";

            $headers[] = $headerText;
            $totalWidth += $width + 1; // +1 for space
        }

        // Remove last space from width calculation
        $totalWidth = ($totalWidth > 0) ? $totalWidth - 1 : 30;
        $mask = implode(' ', $maskParts)."\n";

        // 2. Generate Header Row
        $output = vsprintf($mask, $headers);
        $output .= str_repeat('—', $totalWidth)."\n";

        // 3. Generate Data Rows
        foreach ($data as $row) {
            $rowValues = [];
            foreach ($columns as $config) {
                $key = $config['key'];
                $val = $row[$key] ?? '-';
                $rowValues[] = $val;
            }
            $output .= vsprintf($mask, $rowValues);
        }

        // 4. Generate Summary (Optional)
        if ($summary) {
            $output .= str_repeat('—', $totalWidth)."\n";
            foreach ($summary as $label => $value) {
                $output .= sprintf('%'.($totalWidth).'s', "$label $value")."\n";
            }
        }

        $this->tableHtml = '<pre>'.$output.'</pre>';

        return $this;
    }

    /* ===============================
     *   SETTERS
     * =============================== */

    public function chat(string $chatId): self
    {
        $this->chatId = $chatId;

        return $this;
    }

    public function title(string $text): self
    {
        $this->title = "<b>$text</b>";

        return $this;
    }

    public function subtitle(string $text): self
    {
        $this->subtitle = "<i>$text</i>";

        return $this;
    }

    public function nav(array $links): self
    {
        // Example: Home › Orders › Invoice
        $this->nav = '📁 <b>'.implode(' › ', $links).'</b>';

        return $this;
    }

    public function message(string $text): self
    {
        $this->message = $text;

        return $this;
    }

    public function footer(string $text): self
    {
        $this->footer = "<i>$text</i>";

        return $this;
    }

    public function caption(string $text): self
    {
        $this->caption = $text;

        return $this;
    }

    public function photo(string $url): self
    {
        $this->photo = $url;

        return $this;
    }

    public function video(string $url): self
    {
        $this->video = $url;

        return $this;
    }

    public function voice(string $url): self
    {
        $this->voice = $url;

        return $this;
    }

    public function buttons(array $buttons): self
    {
        $this->buttons = $buttons;

        return $this;
    }

    // ADD THIS METHOD
    public function linkPreview(string $url): self
    {
        $this->previewUrl = $url;

        return $this;
    }

    /* ===============================
     *   MESSAGE BUILDER
     * =============================== */

    private function buildText(): string
    {
        $parts = [];
        if ($this->previewUrl) {
            // The &#8203; is an invisible character.
            // Telegram sees the link, generates the preview, but the user sees no text.
            $parts[] = "<a href='{$this->previewUrl}'>&#8203;</a>";
        }

        if ($this->title) {
            $parts[] = $this->title;
        }
        if ($this->subtitle) {
            $parts[] = $this->subtitle;
        }
        if ($this->nav) {
            $parts[] = "\n".$this->nav."\n";
        }

        // 3. Key-Values (Invoice No, Date, etc.)
        if (! empty($this->keyValues)) {
            $parts[] = implode("\n", $this->keyValues);
        }

        // 5. The Table
        if ($this->tableHtml) {
            $parts[] = $this->tableHtml;
        }

        if ($this->message) {
            $parts[] = $this->message;
        }

        if ($this->footer) {
            $parts[] = "\n────\n".$this->footer;
        }

        return implode("\n\n", $parts);
    }

    /* ===============================
     *   SEND
     * =============================== */

    public function send()
    {
        $chatId = $this->chatId ?? env('TELEGRAM_CHAT_ID');

        $markup = empty($this->buttons)
            ? []
            : [
                'reply_markup' => json_encode([
                    'inline_keyboard' => [$this->buttons],
                ]),
            ];

        $text = $this->buildText();

        /* ------ PHOTO ------ */
        /* ------ PHOTO ------ */
        if ($this->photo) {

            // Send photo first (short caption only)
            $caption = $this->caption ?? strip_tags($this->title ?? '');

            $photoResponse = TelegramService::sendPhoto(
                $this->photo,
                $caption,
                $chatId
            );

            // After photo, send full formatted message in a second message
            if ($this->message || $this->footer || $this->nav || $this->subtitle) {
                TelegramService::sendMessage(
                    $text,
                    $chatId,
                    $markup
                );
            }

            return $photoResponse;
        }

        /* ------ VIDEO ------ */
        if ($this->video) {
            return TelegramService::sendVideo(
                $this->video,
                $this->caption ?? $text,
                $chatId
            );
        }

        /* ------ VOICE ------ */
        if ($this->voice) {
            return TelegramService::sendVoice(
                $this->voice,
                $this->caption ?? '',
                $chatId
            );
        }

        /* ------ TEXT ------ */
        return TelegramService::sendMessage(
            $text,
            $chatId,
            $markup
        );
    }
}
