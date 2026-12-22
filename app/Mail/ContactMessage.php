<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class ContactMessage extends Mailable
{
    public function __construct(public array $contact)
    {
    }

    public function build(): self
    {
        return $this->subject('New SkillBridge contact form message')
            ->replyTo($this->contact['email'])
            ->text('emails.contact-message');
    }
}
