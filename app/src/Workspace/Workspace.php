<?php

declare(strict_types=1);

namespace App\Workspace;

use App\Database;
use App\Http\HttpException;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\User;
use Closure;

final class Workspace
{
    public function __construct(private readonly User $user)
    {
    }

    public function boards(): array
    {
        return $this->user->boards()->orderBy('board_id')->get()->all();
    }

    public function saveBoard(?int $boardId, array $fields): Board
    {
        if ($boardId === null) {
            return $this->user->boards()->create($fields + ['is_public' => false]);
        }

        return $this->mutate($boardId, static function (Board $board) use ($fields): Board {
            $board->fill($fields)->save();
            return $board;
        });
    }

    public function deleteBoard(int $boardId): array
    {
        return $this->mutate($boardId, static function (Board $board): array {
            $board->delete();
            return [];
        });
    }

    public function columns(int $boardId): array
    {
        return $this->board($boardId)->columns()->orderBy('ordinal_position')->orderBy('column_id')->get()->all();
    }

    public function saveColumn(int $boardId, ?int $columnId, array $fields): BoardColumn
    {
        return $this->mutate($boardId, function (Board $board) use ($columnId, $fields): BoardColumn {
            $column = $columnId === null ? new BoardColumn(['color' => null]) : $this->column($board, $columnId);
            if ($columnId === null && !isset($fields['ordinal_position'])) {
                $last = $board->columns()->max('ordinal_position');
                if ($last === 2147483647) {
                    throw new HttpException(409, 'Reorder columns before appending another one.');
                }
                $fields['ordinal_position'] = $last === null ? 0 : (int) $last + 1;
            }
            if (isset($fields['ordinal_position'])) {
                $position = $board->columns()->where('ordinal_position', $fields['ordinal_position']);
                if ($columnId !== null) {
                    $position->where('column_id', '<>', $columnId);
                }
                if ($position->exists()) {
                    throw new HttpException(409, 'This column position is already in use.');
                }
            }

            $board->columns()->save($column->fill($fields));
            return $column;
        });
    }

    public function deleteColumn(int $boardId, int $columnId): array
    {
        return $this->mutate($boardId, function (Board $board) use ($columnId): array {
            $this->column($board, $columnId)->delete();
            return [];
        });
    }

    public function reorderColumns(int $boardId, array $positions): array
    {
        return $this->mutate($boardId, static function (Board $board) use ($positions): array {
            $columns = $board->columns()->get();
            $expected = $columns->modelKeys();
            $received = array_keys($positions);
            sort($expected, SORT_NUMERIC);
            sort($received, SORT_NUMERIC);
            if ($expected !== $received) {
                throw new HttpException(422, 'Provide a position for every column on this board.', [
                    'positions' => 'Column IDs must match the board columns.',
                ]);
            }
            foreach ($columns as $column) {
                $column->update(['ordinal_position' => $positions[$column->getKey()]]);
            }
            return [];
        });
    }

    public function moveColumn(int $boardId, int $columnId, int $direction): array
    {
        return $this->mutate($boardId, function (Board $board) use ($columnId, $direction): array {
            $this->column($board, $columnId);
            $columns = $board->columns()->orderBy('ordinal_position')->orderBy('column_id')->get();
            $index = $columns->search(static fn (BoardColumn $column): bool => $column->getKey() === $columnId);
            $neighbor = $columns->get($index + $direction);
            if ($neighbor !== null) {
                $current = $columns[$index];
                $position = $current->ordinal_position;
                $current->update(['ordinal_position' => $neighbor->ordinal_position]);
                $neighbor->update(['ordinal_position' => $position]);
            }
            return [];
        });
    }

    public function cards(int $boardId, ?int $columnId): array
    {
        $board = $this->board($boardId);
        $cards = $columnId === null
            ? $board->cards()
            : $board->cards()->where('column_id', $this->column($board, $columnId)->getKey());
        return $cards->orderBy('column_id')->orderBy('sort_index')->orderBy('card_id')->get()->all();
    }

    public function createCard(?int $boardId, int $columnId, array $fields, ?int $index): Card
    {
        $boardId ??= BoardColumn::query()
            ->whereKey($columnId)
            ->whereIn('board_id', $this->user->boards()->select('board_id'))
            ->value('board_id') ?? throw new HttpException(404, 'Column not found.');

        return $this->mutate($boardId, function (Board $board) use ($columnId, $fields, $index): Card {
            $this->column($board, $columnId);
            $card = $board->cards()->make($fields + [
                'column_id' => $columnId,
                'content' => null,
                'color' => null,
                'is_archived' => false,
            ]);
            $this->placeCard($board, $card, $columnId, $index);
            return $card;
        });
    }

    public function editCard(int $boardId, int $cardId, array $fields): Card
    {
        return $this->mutate($boardId, function (Board $board) use ($cardId, $fields): Card {
            $card = $this->card($board, $cardId);
            $card->fill($fields)->save();
            return $card;
        });
    }

    public function deleteCard(int $boardId, int $cardId): array
    {
        return $this->mutate($boardId, function (Board $board) use ($cardId): array {
            $card = $this->card($board, $cardId);
            $columnId = $card->column_id;
            $card->delete();
            $this->saveCardOrder($this->orderedCards($board, $columnId));
            return [];
        });
    }

    public function moveCard(int $boardId, int $cardId, int $columnId, int $index): Card
    {
        return $this->mutate($boardId, function (Board $board) use ($cardId, $columnId, $index): Card {
            $this->column($board, $columnId);
            $card = $this->card($board, $cardId);
            $this->placeCard($board, $card, $columnId, $index);
            return $card;
        });
    }

    private function placeCard(Board $board, Card $card, int $columnId, ?int $index): void
    {
        $source = $card->column_id;
        $destination = $this->orderedCards($board, $columnId, $card->getKey());
        $index ??= count($destination);
        if ($index > count($destination)) {
            throw new HttpException(422, 'Invalid card position.', ['sort_index' => 'Position is outside the column.']);
        }

        $card->column_id = $columnId;
        array_splice($destination, $index, 0, [$card]);
        $this->saveCardOrder($destination);
        if ($source !== $columnId) {
            $this->saveCardOrder($this->orderedCards($board, $source));
        }
    }

    private function orderedCards(Board $board, int $columnId, ?int $excluded = null): array
    {
        $cards = $board->cards()->where('column_id', $columnId);
        if ($excluded !== null) {
            $cards->where('card_id', '<>', $excluded);
        }
        return $cards->orderBy('sort_index')->orderBy('card_id')->get()->all();
    }

    private function saveCardOrder(array $cards): void
    {
        foreach ($cards as $index => $card) {
            $card->sort_index = $index;
            if (!$card->exists || $card->isDirty()) {
                $card->save();
            }
        }
    }

    private function board(int $boardId, bool $lock = false): Board
    {
        $boards = $this->user->boards();
        if ($lock) {
            $boards->lockForUpdate();
        }
        return $boards->find($boardId) ?? throw new HttpException(404, 'Board not found.');
    }

    private function column(Board $board, int $columnId): BoardColumn
    {
        return $board->columns()->find($columnId) ?? throw new HttpException(404, 'Column not found.');
    }

    private function card(Board $board, int $cardId): Card
    {
        return $board->cards()->find($cardId) ?? throw new HttpException(404, 'Card not found.');
    }

    private function mutate(int $boardId, Closure $action): mixed
    {
        // Serialize position changes and deletes for the same board.
        return Database::connection()->transaction(fn () => $action($this->board($boardId, true)));
    }
}
