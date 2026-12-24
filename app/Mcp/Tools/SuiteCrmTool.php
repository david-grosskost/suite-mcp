<?php

namespace App\Mcp\Tools;

use App\Exceptions\ToolException;
use App\Models\User;
use App\Support\Arguments;
use App\Support\AuditLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Throwable;

/**
 * What every tool has in common: arguments checked, one line in the log, and
 * no exception ever shown as it is.
 */
abstract class SuiteCrmTool extends Tool
{
    public function handle(Request $request, AuditLog $log): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return Response::error((new ToolException('connection_lost'))->getMessage());
        }

        $startedAt = microtime(true);
        $received = new Arguments($request->all());

        try {
            $answer = $this->answer($user, $this->validated($request));
            $response = Response::structured($answer);
            // A writing tells whether it wrote or only showed what it would.
            $result = is_string($answer['status'] ?? null) ? $answer['status'] : 'ok';
            $log->record($user, $this->name(), $received, $startedAt, $result, $answer);

            return $response;
        } catch (ToolException $exception) {
            $log->record($user, $this->name(), $received, $startedAt, $exception->reason);

            return Response::error($exception->getMessage());
        } catch (ValidationException $exception) {
            $log->record($user, $this->name(), $received, $startedAt, 'invalid_arguments');

            return Response::error(implode(' ', $exception->validator->errors()->all()));
        } catch (Throwable $exception) {
            // Class and place only: its message may hold a value of the CRM.
            Log::error('MCP tool failure', [
                'tool' => $this->name(),
                'exception' => $exception::class,
                'at' => basename($exception->getFile()).':'.$exception->getLine(),
            ]);
            $log->record($user, $this->name(), $received, $startedAt, 'internal');

            return Response::error((new ToolException('internal'))->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    abstract protected function answer(User $user, Arguments $arguments): array;

    /**
     * @return array<string, list<mixed>>
     */
    protected function rules(): array
    {
        return [];
    }

    private function validated(Request $request): Arguments
    {
        $rules = $this->rules();
        $known = array_map(fn (string $key): string => explode('.', $key)[0], array_keys($rules));

        // A misspelt argument ignored in silence would give a wrong answer.
        if (array_diff(array_keys($request->all()), $known) !== []) {
            throw new ToolException('unknown_argument', ['known' => implode(', ', array_unique($known))]);
        }

        return new Arguments($request->validate($rules));
    }
}
