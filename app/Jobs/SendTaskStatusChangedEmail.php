<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Mail\TaskStatusChangedMail;
use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendTaskStatusChangedEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public Task $task) {}

    public function handle(): void
    {
        $recipients = collect([$this->task->assignee, $this->task->creator])
            ->filter(fn ($user) => $user?->email);

        foreach ($recipients as $user) {
            Mail::to($user->email)->queue(new TaskStatusChangedMail($this->task));
        }
    }
}
