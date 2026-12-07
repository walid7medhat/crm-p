<?php

namespace App\Mail;

use App\Models\User;
use App\Support\Brand\BrandIsolation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BirthdayCelebrationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user)
    {
    }

    public function build()
    {
        $name = $this->user->displayName() ?? $this->user->name;
        $firstName = trim(strtok((string) $name, ' ')) ?: $name;

        $brandKey = BrandIsolation::brandKeyOfUser($this->user);
        $brand = config("brands.brands.{$brandKey}")
            ?? config('brands.brands.' . config('brands.default', 'oia'), []);
        $colors = $brand['colors'] ?? [];
        $companyName = $brand['company_name'] ?? config('app.name');

        return $this->subject("🎉 Happy Birthday, {$firstName}!")
            ->view('emails.birthday-celebration')
            ->with([
                'userName' => $name,
                'firstName' => $firstName,
                'companyName' => $companyName,
                'subtitle' => $brand['copy']['birthday_sub'] ?? "Warm wishes from {$companyName}",
                'primary' => $colors['primary'] ?? '#733E87',
                'primaryInk' => $colors['primary_ink'] ?? '#3f2148',
                'primarySoft' => $colors['primary_soft'] ?? '#f7f2f8',
                'primaryBorder' => $colors['primary_border'] ?? '#e7dcec',
                'accent' => $colors['accent'] ?? '#d4af37',
                'background' => $colors['background'] ?? '#f3f2f6',
            ]);
    }
}
