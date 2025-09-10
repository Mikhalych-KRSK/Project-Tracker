<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Mail\ProjectStatusChangedMail;
use App\Models\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendProjectStatusChangedEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public Project $project) {}

    public function handle(): void
    {
        $recipients = collect([$this->project->creator])
            ->filter(fn ($user) => $user?->email);

        foreach ($recipients as $user) {
            Mail::to($user->email)->queue(new ProjectStatusChangedMail($this->project));
        }
    }
}
