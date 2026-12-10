<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\Auth;
use App\Http\HttpRequest;
use App\Http\JsonResponse;
use App\Http\Requests\WorkspaceRequest;
use App\Http\Validation\Parameter;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Workspace\Workspace;
use Closure;
use InvalidArgumentException;

final class WorkspaceController extends Controller
{
    public function boards(HttpRequest $request): JsonResponse
    {
        return $this->run($request, [], static fn (Workspace $workspace): array => $workspace->boards());
    }

    public function createBoard(HttpRequest $request): JsonResponse
    {
        return $this->run($request, [
            'title' => Parameter::requiredText(255),
            'is_public' => Parameter::boolean()->optional(),
        ], static fn (Workspace $workspace, array $fields): Board => $workspace->saveBoard(null, $fields), 201);
    }

    public function editBoard(HttpRequest $request): JsonResponse
    {
        return $this->run($request, [
            'board_id' => Parameter::integer(),
            'title' => Parameter::requiredText(255)->optional(),
            'is_public' => Parameter::boolean()->optional(),
        ], static function (Workspace $workspace, array $fields): Board {
            $boardId = $fields['board_id'];
            unset($fields['board_id']);
            return $workspace->saveBoard($boardId, $fields);
        });
    }

    public function deleteBoard(HttpRequest $request): JsonResponse
    {
        return $this->run($request, ['board_id' => Parameter::integer()],
            static fn (Workspace $workspace, array $data): array => $workspace->deleteBoard($data['board_id']));
    }

    public function columns(HttpRequest $request): JsonResponse
    {
        return $this->run($request, ['board_id' => Parameter::integer()],
            static fn (Workspace $workspace, array $data): array => $workspace->columns($data['board_id']));
    }

    public function createColumn(HttpRequest $request): JsonResponse
    {
        return $this->run($request, [
            'board_id' => Parameter::integer(),
            'title' => Parameter::requiredText(255),
            'color' => $this->color(),
            'ordinal_position' => Parameter::integer(0)->optional(),
        ], static function (Workspace $workspace, array $fields): BoardColumn {
            $boardId = $fields['board_id'];
            unset($fields['board_id']);
            return $workspace->saveColumn($boardId, null, $fields);
        }, 201);
    }

    public function editColumn(HttpRequest $request): JsonResponse
    {
        return $this->run($request, $this->columnIds() + [
            'title' => Parameter::requiredText(255)->optional(),
            'color' => $this->color(),
            'ordinal_position' => Parameter::integer(0)->optional(),
        ], static function (Workspace $workspace, array $fields): BoardColumn {
            ['board_id' => $boardId, 'column_id' => $columnId] = $fields;
            unset($fields['board_id'], $fields['column_id']);
            return $workspace->saveColumn($boardId, $columnId, $fields);
        });
    }

    public function deleteColumn(HttpRequest $request): JsonResponse
    {
        return $this->run($request, $this->columnIds(), static fn (Workspace $workspace, array $data): array
            => $workspace->deleteColumn($data['board_id'], $data['column_id']));
    }

    public function reorderColumns(HttpRequest $request): JsonResponse
    {
        return $this->run($request, [
            'board_id' => Parameter::integer(),
            'positions' => new Parameter(static function (mixed $value): array {
                if (!is_array($value)) {
                    throw new InvalidArgumentException('Provide a map of column IDs to positions.');
                }
                $positions = [];
                foreach ($value as $id => $position) {
                    $positions[Parameter::integer()->validate($id)] = Parameter::integer(0)->validate($position);
                }
                if (count(array_unique($positions)) !== count($positions)) {
                    throw new InvalidArgumentException('Column positions must be unique.');
                }
                return $positions;
            }),
        ], static fn (Workspace $workspace, array $data): array
            => $workspace->reorderColumns($data['board_id'], $data['positions']));
    }

    public function moveColumn(HttpRequest $request, int $direction): JsonResponse
    {
        return $this->run($request, $this->columnIds(), static fn (Workspace $workspace, array $data): array
            => $workspace->moveColumn($data['board_id'], $data['column_id'], $direction));
    }

    public function cards(HttpRequest $request): JsonResponse
    {
        return $this->run($request, [
            'board_id' => Parameter::integer(),
            'column_id' => Parameter::integer()->optional(),
        ], static fn (Workspace $workspace, array $data): array
            => $workspace->cards($data['board_id'], $data['column_id'] ?? null));
    }

    public function createCard(HttpRequest $request): JsonResponse
    {
        return $this->run($request, [
            'column_id' => Parameter::integer(),
            'board_id' => Parameter::integer()->optional(),
            'sort_index' => Parameter::integer(0)->optional(),
            'title' => Parameter::requiredText(255),
        ] + $this->cardFields(), static function (Workspace $workspace, array $fields): Card {
            $boardId = $fields['board_id'] ?? null;
            $columnId = $fields['column_id'];
            $index = $fields['sort_index'] ?? null;
            unset($fields['board_id'], $fields['column_id'], $fields['sort_index']);
            return $workspace->createCard($boardId, $columnId, $fields, $index);
        }, 201);
    }

    public function editCard(HttpRequest $request): JsonResponse
    {
        return $this->run($request, $this->cardIds() + [
            'title' => Parameter::requiredText(255)->optional(),
        ] + $this->cardFields(), static function (Workspace $workspace, array $fields): Card {
            ['board_id' => $boardId, 'card_id' => $cardId] = $fields;
            unset($fields['board_id'], $fields['card_id']);
            return $workspace->editCard($boardId, $cardId, $fields);
        });
    }

    public function deleteCard(HttpRequest $request): JsonResponse
    {
        return $this->run($request, $this->cardIds(), static fn (Workspace $workspace, array $data): array
            => $workspace->deleteCard($data['board_id'], $data['card_id']));
    }

    public function moveCard(HttpRequest $request): JsonResponse
    {
        return $this->run($request, $this->cardIds() + [
            'column_id' => Parameter::integer(),
            'sort_index' => Parameter::integer(0),
        ], static fn (Workspace $workspace, array $data): Card
            => $workspace->moveCard($data['board_id'], $data['card_id'], $data['column_id'], $data['sort_index']));
    }

    private function run(HttpRequest $request, array $rules, Closure $action, int $status = 200): JsonResponse
    {
        $workspace = new Workspace(Auth::requireUser());
        $operation = new WorkspaceRequest($rules, static fn (array $fields): mixed => $action($workspace, $fields));
        return $this->json(['is_successful' => true, 'data' => $operation->run($request)], $status);
    }

    private function columnIds(): array
    {
        return ['board_id' => Parameter::integer(), 'column_id' => Parameter::integer()];
    }

    private function cardIds(): array
    {
        return ['board_id' => Parameter::integer(), 'card_id' => Parameter::integer()];
    }

    private function color(): Parameter
    {
        return (new Parameter(static function (mixed $value): string {
            if (!is_string($value) || preg_match('/\A#?[0-9a-fA-F]{6}\z/', $value) !== 1) {
                throw new InvalidArgumentException('Enter a six-digit hexadecimal color.');
            }
            return $value;
        }))->nullable()->optional();
    }

    private function cardFields(): array
    {
        return [
            'content' => (new Parameter(static function (mixed $value): string {
                if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                    throw new InvalidArgumentException('Enter valid UTF-8 text without null bytes.');
                }
                return $value;
            }))->nullable()->optional(),
            'color' => $this->color(),
            'is_archived' => Parameter::boolean()->optional(),
        ];
    }
}
