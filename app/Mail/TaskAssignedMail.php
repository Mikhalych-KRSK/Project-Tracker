<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TaskAssignedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Task $task) {}

    public function build(): self
    {
        return $this
            ->subject("Вас назначили на задачу: {$this->task->title}")
            ->view('emails.tasks.assigned')
            ->with([
                'taskTitle' => $this->task->title,
                'taskDescription' => $this->task->description,
                'taskStatus' => $this->task->status->label(),
                'taskPriority' => $this->task->priority->label(),
                'dueDate' => $this->task?->due_date?->format('d.m.Y H:i'),
                'projectName' => $this->task->project->name,
                'creatorName' => $this->task->creator->first_name.' '.$this->task->creator->last_name,
            ]);
    }
}
