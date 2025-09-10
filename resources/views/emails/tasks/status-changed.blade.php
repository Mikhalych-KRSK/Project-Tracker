<h1>Статус задачи изменен: {{ $task->title }}</h1>

<p><strong>Проект:</strong> {{ $project->name }}</p>
<p><strong>Назначен:</strong> {{ $assignee->first_name }} {{ $assignee->last_name }}</p>
<p><strong>Создатель:</strong> {{ $creator->first_name }} {{ $creator->last_name }}</p>
<p><strong>Новый статус:</strong> {{ $task->status?->label() }}</p>
