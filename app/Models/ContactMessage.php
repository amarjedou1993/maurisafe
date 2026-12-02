<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A message from the public contact form. */
class ContactMessage extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'company', 'subject', 'message', 'locale', 'status', 'ip_address'];
}
