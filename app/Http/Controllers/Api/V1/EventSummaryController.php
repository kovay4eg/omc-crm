<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\EventSummaryResource;
use App\Models\Event;
use App\Models\EventSummary;
use App\Models\EventSummaryHistory;
use App\Models\EventSummaryImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EventSummaryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'summary_status' => ['nullable', Rule::in([EventSummary::STATUS_DRAFT, EventSummary::STATUS_PUBLISHED])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $query = Event::query()->eligibleForPublicSummary()
            ->with(['summary.author', 'summary.images'])->latest('event_date')->latest('id');
        if (($search = trim($filters['search'] ?? '')) !== '') {
            $query->where('title', 'like', "%{$search}%");
        }
        if ($status = $filters['summary_status'] ?? null) {
            $query->whereHas('summary', fn ($builder) => $builder->where('status', $status));
        }

        return EventSummaryResource::collection($query->paginate($filters['per_page'] ?? 30)->withQueryString());
    }

    public function show(Event $event): EventSummaryResource
    {
        abort_unless($event->isEligibleForPublicSummary(), 404);

        return new EventSummaryResource($event->load(['summary.author', 'summary.images']));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->summaryRules() + $this->standaloneRules());

        $event = DB::transaction(function () use ($request, $data): Event {
            $event = Event::query()->create([
                'title' => $data['title'],
                'description' => $data['description'] ?? '',
                'event_date' => $data['event_date'],
                'status' => EventStatus::Published,
                'summary_only' => true,
                'has_registration_button' => false,
                'registration_type' => 'none',
                'user_id' => $request->user()->id,
            ]);
            $this->saveSummary($request, $event, $data);

            return $event;
        });

        return (new EventSummaryResource($event->load(['summary.author', 'summary.images'])))
            ->response()->setStatusCode(201);
    }

    public function update(Request $request, Event $event): EventSummaryResource
    {
        $data = $request->validate($this->summaryRules() + ['create_only' => ['sometimes', 'boolean']]
            + ($event->summary_only ? $this->standaloneRules(partial: true) : []));

        DB::transaction(function () use ($request, $event, $data): void {
            $locked = Event::query()->lockForUpdate()->findOrFail($event->id);
            abort_unless($locked->isEligibleForPublicSummary(), 422, 'Підсумок доступний для заходу, що відбувся.');
            abort_if($request->boolean('create_only') && $locked->summary()->exists(), 409,
                'Підсумок вже створено. Відкрийте його для редагування.');

            if ($locked->summary_only) {
                $details = Arr::only($data, ['title', 'description', 'event_date']);
                if (array_key_exists('description', $details)) {
                    $details['description'] ??= '';
                }
                if ($details !== []) {
                    $locked->update($details);
                }
            }
            $this->saveSummary($request, $locked, $data);
        });

        return new EventSummaryResource($event->refresh()->load(['summary.author', 'summary.images']));
    }

    private function summaryRules(): array
    {
        return [
            'summary' => ['required', 'string'],
            'status' => ['required', Rule::in([EventSummary::STATUS_DRAFT, EventSummary::STATUS_PUBLISHED])],
            'smm_title' => ['nullable', 'string', 'max:255'],
            'smm_description' => ['nullable', 'string', 'max:500'],
            'smm_image_file' => ['nullable', 'image', 'max:10240'],
            'remove_smm_image' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:20'],
            'images.*' => ['image', 'max:10240'],
        ];
    }

    private function standaloneRules(bool $partial = false): array
    {
        $presence = $partial ? ['sometimes', 'required'] : ['required'];

        return [
            'title' => [...$presence, 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'event_date' => [...$presence, 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    private function saveSummary(Request $request, Event $event, array $data): void
    {
        $summary = $event->summary()->firstOrNew();
        $created = ! $summary->exists;
        $images = $request->file('images', []);
        abort_if(count($images) + ($created ? 0 : $summary->images()->count()) > 20, 422,
            'До підсумку можна додати не більше 20 фотографій.');

        $old = $created ? [] : $summary->only(['summary', 'status', 'smm_title', 'smm_description']);
        $attributes = Arr::only($data, ['summary', 'status', 'smm_title', 'smm_description']);
        $attributes['user_id'] = $request->user()->id;
        $attributes['published_at'] = $data['status'] === EventSummary::STATUS_PUBLISHED
            ? ($summary->published_at ?? now())
            : null;
        if ($request->boolean('remove_smm_image')) {
            $attributes['smm_image'] = null;
        }
        if ($request->hasFile('smm_image_file')) {
            $attributes['smm_image'] = $request->file('smm_image_file')->store('event-summaries/smm', 'public');
        }
        $summary->fill($attributes)->save();

        $nextSort = (int) $summary->images()->max('sort_order') + 1;
        foreach ($images as $image) {
            $summary->images()->create([
                'image' => $image->store('event-summaries/gallery', 'public'),
                'sort_order' => $nextSort++,
            ]);
        }

        $action = match (true) {
            $created => 'created',
            $old['status'] !== $summary->status && $summary->isPublished() => 'published',
            $old['status'] !== $summary->status => 'unpublished',
            default => 'updated',
        };
        EventSummaryHistory::query()->create([
            'event_summary_id' => $summary->id,
            'user_id' => $request->user()->id,
            'action' => $action,
            'description' => ($created ? 'Створено' : 'Оновлено').' підсумок через мобільний застосунок.',
            'changes' => $created ? null : ['before' => $old, 'after' => $summary->only(array_keys($old))],
        ]);
        system_log($created ? 'create_event_summary' : 'update_event_summary',
            ($created ? 'Створено' : 'Оновлено').' підсумок заходу з мобільного застосунку: '.$event->title);
    }

    public function destroyImage(Request $request, EventSummaryImage $image): JsonResponse
    {
        $eventTitle = $image->eventSummary()->with('event')->first()?->event?->title;
        $image->delete();
        system_log('delete_event_summary_image', 'Видалено фото підсумку з мобільного застосунку: '.($eventTitle ?: 'захід'));

        return response()->json(['message' => 'Фото видалено.']);
    }

    public function reorderImages(Request $request, EventSummary $summary): JsonResponse
    {
        $data = $request->validate(['image_ids' => ['required', 'array'], 'image_ids.*' => ['integer', 'distinct']]);
        $valid = $summary->images()->whereKey($data['image_ids'])->pluck('id')->all();
        abort_unless(count($valid) === count($data['image_ids']), 422, 'Список містить сторонні фотографії.');
        foreach ($data['image_ids'] as $sort => $id) {
            $summary->images()->whereKey($id)->update(['sort_order' => $sort]);
        }
        system_log('reorder_event_summary_images', 'Змінено порядок фото підсумку з мобільного застосунку.');

        return response()->json(['message' => 'Порядок фотографій збережено.']);
    }
}
