<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Database;
use App\Http\Validation\Parameter;
use App\Metrics;
use App\Models\Note;

final class CreateNoteRequest extends ActionRequest
{
    protected function rules(): array
    {
        return [
            'title' => Parameter::requiredText(255),
            'content' => Parameter::requiredText(),
        ];
    }

    protected function execute(array $parameters): int
    {
        Database::boot();
        $note = Note::create($parameters);
        Metrics::noteCreated();

        return (int) $note->getKey();
    }
}
