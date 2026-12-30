<?php

namespace App\Services\Workflows\Nodes;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Workflows\RunContext;
use App\Services\Workflows\StepResult;
use App\Services\Workflows\WorkflowStepException;
use App\Support\WorkspaceContext;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Emails members of the workspace. Outside addresses are refused, so a workflow
 * cannot be used to send mail to arbitrary people.
 */
class NotifyTeamNode implements NodeHandler
{
    /** Mailers that record a message instead of sending it. */
    private const RECORDING_MAILERS = ['log', 'array'];

    public function __construct(
        private WorkspaceContext $workspaces,
        private UserRepositoryInterface $users,
    ) {}

    public function rules(): array
    {
        return [
            'recipients' => ['required', 'string', 'max:255', 'regex:/^(admins|agents|assigned_agent|[^@\s]+@[^@\s]+)$/'],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:5000'],
        ];
    }

    public function branches(): ?array
    {
        return null;
    }

    public function execute(array $config, RunContext $context): StepResult
    {
        $emails = $this->emails($config['recipients'], $context);

        if ($emails === []) {
            throw new WorkflowStepException('No workspace member matches the recipients.');
        }

        // Placeholders may carry line breaks, which are not allowed in a subject.
        $subject = Str::limit(Str::squish($this->text($config['subject'])), 180);

        try {
            Mail::raw($this->text($config['message']), function (Message $mail) use ($emails, $subject): void {
                $mail->to($emails)->subject($subject);
            });
        } catch (Throwable $exception) {
            report($exception);

            throw new WorkflowStepException('The mail server did not accept the notification.', previous: $exception);
        }

        return new StepResult([
            'recipients' => $emails,
            'subject' => $subject,
            'delivery' => in_array(config('mail.default'), self::RECORDING_MAILERS, true) ? 'recorded' : 'sent',
        ]);
    }

    /**
     * @return list<string>
     */
    private function emails(string $recipients, RunContext $context): array
    {
        $workspaceId = $this->workspaces->id();

        $members = match ($recipients) {
            'admins' => $this->users->membersWithRole($workspaceId, UserRole::Admin),
            'agents' => $this->users->membersWithRole($workspaceId, UserRole::Agent),
            'assigned_agent' => [$this->assignedAgent($workspaceId, $context)],
            default => [$this->users->findInWorkspaceByEmail($workspaceId, $recipients)],
        };

        return collect($members)->filter()->pluck('email')->all();
    }

    private function assignedAgent(int $workspaceId, RunContext $context): ?User
    {
        $agentId = $context->lead()->assigned_agent_id;

        return $agentId === null ? null : $this->users->findInWorkspace($workspaceId, $agentId);
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) || $value === null
            ? (string) $value
            : (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
