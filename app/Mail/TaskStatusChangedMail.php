<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TaskStatusChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Task $task) {}

    public function build(): self
    {
        return $this->subject("Статус задачи изменен: {$this->task->title}")
            ->view('emails.tasks.status-changed')
            ->with([
                'task' => $this->task,
                'assignee' => $this->task->assignee,
                'creator' => $this->task->creator,
                'project' => $this->task->project,
            ]);
    }
}
