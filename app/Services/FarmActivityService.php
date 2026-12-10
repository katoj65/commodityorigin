<?php

namespace App\Services;

use App\Models\Farm;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FarmActivityService
{
    private const DEFAULT_PER_PAGE = 20;

    private const MAX_PER_PAGE = 50;

    /**
     * Return one globally ordered page of actual records linked directly to
     * the selected farm. The database paginates a UNION before returning rows,
     * so PHP only holds one page plus one event to detect the next page.
     *
     * @return array{data: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function forFarm(Farm $farm, int $page = 1, int $perPage = self::DEFAULT_PER_PAGE, ?string $cursor = null): array
    {
        $page = max(1, $page);
        $perPage = min(self::MAX_PER_PAGE, max(1, $perPage));
        $cursorData = $this->decodeCursor($cursor);

        $total = DB::table('farm_collections')->where('farm_id', $farm->id)->count()
            + DB::table('farm_documents')->where('farm_id', $farm->id)->count()
            + DB::table('farm_sustainability_practices')->where('farm_id', $farm->id)->count()
            + DB::table('user_farm_ownership')->where('farm_id', $farm->id)->count();

        $query = DB::query()->fromSub($this->eventSources($farm), 'farm_activity_events');
        if ($cursorData !== null) {
            $this->applyCursor($query, $cursorData);
        }

        $rows = $query
            ->orderByRaw('CASE WHEN event_date IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('event_date')
            ->orderByDesc('source_id')
            ->orderByDesc('type')
            ->limit($perPage + 1)
            ->get();

        $hasMore = $rows->count() > $perPage;
        $pageRows = $rows->take($perPage);
        $lastRow = $pageRows->last();
        $data = $pageRows
            ->map(fn (object $row): array => $this->normaliseEvent($row, $farm))
            ->values()
            ->all();

        return [
            'data' => $data,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'has_more' => $hasMore,
                'next_cursor' => $hasMore && $lastRow ? $this->encodeCursor($lastRow) : null,
                'timezone' => config('app.timezone'),
            ],
        ];
    }

    /**
     * Build source-specific projections with identical columns for a single
     * database-level sort and page operation.
     */
    private function eventSources(Farm $farm): Builder
    {
        $collections = DB::table('farm_collections')
            ->where('farm_id', $farm->id)
            ->selectRaw("'collection' AS type, id AS source_id, COALESCE(collection_date, created_at) AS event_date, created_at AS recorded_at, collection_code AS title_value, 'Coffee collection' AS category_value, coffee_type AS description_value, COALESCE(collection_code, reference) AS reference_value, status AS status_value, quantity AS amount_value, unit AS unit_value, NULL AS primary_value, NULL AS owner_first_name, NULL AS owner_last_name, NULL AS owner_email, CASE WHEN collection_date IS NULL THEN 'datetime' ELSE 'date' END AS date_precision");

        $documents = DB::table('farm_documents')
            ->where('farm_id', $farm->id)
            ->selectRaw("'document' AS type, id AS source_id, created_at AS event_date, created_at AS recorded_at, 'Document uploaded' AS title_value, COALESCE(document_type, 'Farm document') AS category_value, title AS description_value, original_name AS reference_value, NULL AS status_value, NULL AS amount_value, NULL AS unit_value, NULL AS primary_value, NULL AS owner_first_name, NULL AS owner_last_name, NULL AS owner_email, 'datetime' AS date_precision");

        $practices = DB::table('farm_sustainability_practices')
            ->leftJoin('sustainability_practices_metadata as practice_metadata', 'practice_metadata.slug', '=', 'farm_sustainability_practices.practice')
            ->where('farm_sustainability_practices.farm_id', $farm->id)
            ->selectRaw("'practice' AS type, farm_sustainability_practices.id AS source_id, farm_sustainability_practices.created_at AS event_date, farm_sustainability_practices.created_at AS recorded_at, COALESCE(practice_metadata.name, farm_sustainability_practices.practice) AS title_value, 'Farm practice' AS category_value, farm_sustainability_practices.description AS description_value, NULL AS reference_value, NULL AS status_value, NULL AS amount_value, NULL AS unit_value, NULL AS primary_value, NULL AS owner_first_name, NULL AS owner_last_name, NULL AS owner_email, 'datetime' AS date_precision");

        $ownership = DB::table('user_farm_ownership')
            ->leftJoin('users as ownership_user', 'ownership_user.id', '=', 'user_farm_ownership.user_id')
            ->where('user_farm_ownership.farm_id', $farm->id)
            ->selectRaw("'ownership' AS type, user_farm_ownership.id AS source_id, user_farm_ownership.created_at AS event_date, user_farm_ownership.created_at AS recorded_at, 'Ownership relationship recorded' AS title_value, 'Ownership relationship' AS category_value, NULL AS description_value, NULL AS reference_value, NULL AS status_value, user_farm_ownership.ownership_percentage AS amount_value, NULL AS unit_value, user_farm_ownership.is_primary AS primary_value, ownership_user.first_name AS owner_first_name, ownership_user.last_name AS owner_last_name, ownership_user.email AS owner_email, 'datetime' AS date_precision");

        return $collections
            ->unionAll($documents)
            ->unionAll($practices)
            ->unionAll($ownership);
    }

    /** @return array<string, mixed> */
    private function normaliseEvent(object $row, Farm $farm): array
    {
        $type = (string) $row->type;
        $eventDate = $this->normaliseTimestamp($row->event_date);
        $recordedAt = $this->normaliseTimestamp($row->recorded_at);
        $description = $row->description_value;
        $reference = $row->reference_value;
        $title = (string) $row->title_value;
        $category = (string) $row->category_value;

        if ($type === 'collection') {
            $title = $row->title_value ? 'Collection '.$row->title_value : 'Coffee collection';
            $quantity = $row->amount_value !== null
                ? trim((string) $row->amount_value).' '.($row->unit_value ?: 'kg')
                : null;
            $description = collect([$description, $quantity])->filter()->implode(' · ') ?: null;
            $reference = $row->reference_value;
            $dateLabel = $eventDate
                ? ($row->date_precision === 'date' ? 'Collection date' : 'Recorded on (collection date unavailable)')
                : 'Collection date and recording date unavailable';
        } elseif ($type === 'document') {
            $dateLabel = $eventDate ? 'Uploaded' : 'Upload date not recorded';
        } elseif ($type === 'practice') {
            $title = Str::headline($title);
            $dateLabel = $eventDate ? 'Recorded' : 'Date not recorded';
        } else {
            $ownerName = trim(implode(' ', array_filter([
                $row->owner_first_name,
                $row->owner_last_name,
            ])));
            $description = $ownerName ?: ($row->owner_email ?: 'Owner details unavailable');
            if ($row->amount_value !== null) {
                $description .= ' · '.$row->amount_value.'% ownership';
            }
            if ((bool) $row->primary_value) {
                $description .= ' · Primary owner';
            }
            $reference = 'OWN-'.$row->source_id;
            $dateLabel = $eventDate ? 'Relationship recorded' : 'Relationship record date not recorded';
        }

        return [
            'id' => $type.':'.$row->source_id,
            'type' => $type,
            'title' => $title,
            'category' => $category,
            'description' => $description,
            'event_date' => $eventDate,
            'recorded_at' => $recordedAt,
            'date_label' => $dateLabel,
            'date_precision' => (string) $row->date_precision,
            'group_label' => $this->groupLabel($eventDate),
            'reference' => $reference,
            'status' => $row->status_value,
            'source_id' => (int) $row->source_id,
            'source_route' => $type === 'collection'
                ? route('farm.collections.activity-show', [$farm->id, $row->source_id])
                : null,
        ];
    }

    /** @param array{date: ?string, source_id: int, type: string} $cursor */
    private function applyCursor(Builder $query, array $cursor): void
    {
        $tie = function (Builder $query) use ($cursor): void {
            $query->where('source_id', '<', $cursor['source_id'])
                ->orWhere(function (Builder $query) use ($cursor): void {
                    $query->where('source_id', $cursor['source_id'])
                        ->where('type', '<', $cursor['type']);
                });
        };

        if ($cursor['date'] === null) {
            $query->whereNull('event_date')->where($tie);

            return;
        }

        $query->where(function (Builder $query) use ($cursor, $tie): void {
            $query->whereNull('event_date')
                ->orWhere('event_date', '<', $cursor['date'])
                ->orWhere(function (Builder $query) use ($cursor, $tie): void {
                    $query->where('event_date', $cursor['date'])->where($tie);
                });
        });
    }

    private function encodeCursor(object $row): string
    {
        return base64_encode(json_encode([
            'date' => $row->event_date,
            'source_id' => (int) $row->source_id,
            'type' => (string) $row->type,
        ], JSON_THROW_ON_ERROR));
    }

    /** @return array{date: ?string, source_id: int, type: string}|null */
    private function decodeCursor(?string $cursor): ?array
    {
        if ($cursor === null || $cursor === '') {
            return null;
        }

        $decoded = base64_decode($cursor, true);
        $data = $decoded === false ? null : json_decode($decoded, true);
        $allowedTypes = ['collection', 'document', 'practice', 'ownership'];

        if (! is_array($data)
            || ! (array_key_exists('date', $data) && (is_string($data['date']) || $data['date'] === null))
            || ! isset($data['source_id'])
            || filter_var($data['source_id'], FILTER_VALIDATE_INT) === false
            || (int) $data['source_id'] < 1
            || ! isset($data['type'])
            || ! in_array($data['type'], $allowedTypes, true)) {
            throw ValidationException::withMessages(['cursor' => 'The activity cursor is invalid.']);
        }

        return [
            'date' => $data['date'],
            'source_id' => (int) $data['source_id'],
            'type' => $data['type'],
        ];
    }

    private function normaliseTimestamp(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $timezone = config('app.timezone');
        $date = $value instanceof CarbonInterface
            ? CarbonImmutable::instance($value)
            : CarbonImmutable::parse((string) $value, $timezone);

        return $date->setTimezone($timezone)->toIso8601String();
    }

    private function groupLabel(?string $eventDate): string
    {
        if (! $eventDate) {
            return 'Date not recorded';
        }

        $timezone = config('app.timezone');
        $date = CarbonImmutable::parse($eventDate)->setTimezone($timezone)->startOfDay();
        $today = CarbonImmutable::now($timezone)->startOfDay();

        if ($date->equalTo($today)) {
            return 'Today';
        }

        if ($date->equalTo($today->subDay())) {
            return 'Yesterday';
        }

        if ($date->isSameWeek($today) && $date->lessThan($today)) {
            return 'Earlier this week';
        }

        if ($date->isSameMonth($today) && $date->lessThan($today)) {
            return 'Earlier this month';
        }

        return $date->format('F Y');
    }
}
