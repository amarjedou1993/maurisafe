<?php

namespace App\Models;

use App\Enums\MessageStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** A message from the public contact form. */
class ContactMessage extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'company', 'subject', 'message', 'locale', 'status', 'ip_address'];

    protected function casts(): array
    {
        return [
            'status' => MessageStatus::class,
            'handled_at' => 'datetime',
        ];
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /** Internal staff notes, newest first. */
    public function notes(): MorphMany
    {
        return $this->morphMany(StaffNote::class, 'notable')->latest('id');
    }

    /** International digits for tel: and WhatsApp links. A local 8-digit number gets Mauritania's 222. */
    public function phoneDigits(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);
        $digits = str_starts_with($digits, '00') ? substr($digits, 2) : $digits;

        return strlen($digits) === 8 ? '222'.$digits : $digits;
    }
}
