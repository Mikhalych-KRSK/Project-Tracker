<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ProjectStatusChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Project $project) {}

    public function build(): self
    {
        return $this
            ->subject("Статус проекта изменён: {$this->project->name}")
            ->view('emails.projects.status-changed')
            ->with([
                'projectName' => $this->project->name,
                'projectDescription' => $this->project->description,
                'projectStatus' => $this->project->status?->label(),
                'creatorName' => $this->project->creator->first_name . ' ' . $this->project->creator->last_name,
            ]);
    }
}
