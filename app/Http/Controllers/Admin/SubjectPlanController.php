<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlanItemType;
use App\Http\Controllers\Controller;
use App\Models\Skill;
use App\Models\Subject;
use App\Models\SubjectPlanItem;
use App\Models\TheoryStep;
use App\Support\PlanOrder;
use App\Support\PracticeSteps;
use App\Support\StudentTests;
use App\Support\TestQuestionBank;
use App\Support\TheoryContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubjectPlanController extends Controller
{
    /** Validated fields that are not columns of the plan item itself. */
    private const RELATED_FIELDS = ['topic', 'position', 'steps', 'skills'];

    public function show(Subject $subject): View
    {
        $testsAvailable = StudentTests::storageAvailable();
        $columns = 'items:id,subject_topic_id,type,title,expected_minutes,is_visible,position,is_pc_only'
            .($testsAvailable ? ',is_final_test,test_question_count' : '');

        return view('admin.subject-plan', [
            'subject' => $subject,
            'testsAvailable' => $testsAvailable,
            'topics' => $subject->topics()->with($columns)->get(),
            'enrollments' => $subject->enrollments()->with('user')->latest('id')->paginate(15),
        ]);
    }

    public function storeTopic(Request $request, Subject $subject): RedirectResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:120']]);

        DB::transaction(function () use ($subject, $data) {
            $subject->newQuery()->lockForUpdate()->findOrFail($subject->id);
            $subject->topics()->create($data + ['position' => $subject->topics()->count() + 1]);
        }, 3);

        return to_route('admin.subjects.plan', $subject)->with('planStatus', 'Тему створено.');
    }

    public function updateTopic(Request $request, Subject $subject, int $topic): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'position' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($subject, $topic, $data) {
            $subject->newQuery()->lockForUpdate()->findOrFail($subject->id);
            $entry = $subject->topics()->findOrFail($topic);
            $topics = $subject->topics();
            $entry->title = $data['title'];
            PlanOrder::move($topics, $topics, $entry, $data['position']);
        }, 3);

        return to_route('admin.subjects.plan', $subject)->with('planStatus', 'Тему оновлено.');
    }

    public function reorderItems(Request $request, Subject $subject, int $topic): JsonResponse
    {
        $data = $request->validate([
            'item' => ['required', 'integer', 'min:1'],
            'target' => ['required', 'integer', 'min:1', 'different:item'],
            'placement' => ['required', 'in:before,after'],
        ]);

        $order = DB::transaction(function () use ($subject, $topic, $data) {
            $subject->newQuery()->lockForUpdate()->findOrFail($subject->id);
            $items = $subject->topics()->findOrFail($topic)->items()->select('id', 'subject_topic_id', 'position');
            $entries = $items->get();
            $entry = $entries->find((int) $data['item']);
            $siblingIds = $entries->except((int) $data['item'])->values()->modelKeys();
            $targetIndex = array_search((int) $data['target'], $siblingIds, true);
            abort_if(! $entry || $targetIndex === false, 404);

            $position = $targetIndex + ($data['placement'] === 'after' ? 2 : 1);
            PlanOrder::move($items, $items, $entry, $position);

            return $items->pluck('id');
        }, 3);

        return response()->json(['order' => $order]);
    }

    public function createItem(Request $request, Subject $subject, string $type): View
    {
        abort_if($type === PlanItemType::Test->value && ! StudentTests::storageAvailable(), 503);

        $topics = $subject->topics()->get();
        $selectedTopic = $topics->firstWhere('id', $request->integer('topic')) ?? $topics->first();
        abort_unless($selectedTopic, 404);

        return view("admin.{$type}-form", compact('subject', 'topics', 'selectedTopic'));
    }

    public function editItem(Subject $subject, int $item, string $type): View
    {
        abort_if($type === PlanItemType::Test->value && ! StudentTests::storageAvailable(), 503);

        $item = $this->item($subject, $item, $type);
        $topics = $subject->topics()->get();
        $selectedTopic = $topics->firstWhere('id', $item->subject_topic_id);

        return view("admin.{$type}-form", compact('subject', 'topics', 'selectedTopic', 'item'));
    }

    public function storeItem(Request $request, Subject $subject, string $type): RedirectResponse
    {
        $data = $this->itemData($request, $subject, $type);

        DB::transaction(function () use ($subject, $data, $type) {
            $subject->newQuery()->lockForUpdate()->findOrFail($subject->id);
            $topic = $subject->topics()->findOrFail($data['topic']);
            $item = $subject->planItems()->make(Arr::except($data, self::RELATED_FIELDS) + ['type' => $type]);
            PlanOrder::move($topic->items(), $topic->items(), $item, $data['position'] ?? $topic->items()->count() + 1);
            $this->saveRelated($item, $data);
        }, 3);

        return to_route('admin.subjects.plan', $subject)->with('planStatus',
            match (PlanItemType::from($type)) {
                PlanItemType::Practice => 'Практику додано до плану.',
                PlanItemType::Test => 'Тест додано до плану.',
                default => 'Теорію додано до плану.',
            },
        );
    }

    public function updateItem(Request $request, Subject $subject, int $item, string $type): RedirectResponse
    {
        $existing = $this->item($subject, $item, $type);
        $data = $this->itemData($request, $subject, $type, $existing);

        DB::transaction(function () use ($subject, $item, $data, $type) {
            $subject->newQuery()->lockForUpdate()->findOrFail($subject->id);
            $item = $this->item($subject, $item, $type);
            $topic = $subject->topics()->findOrFail($data['topic']);
            $position = $data['position'] ?? $topic->items()->count() + 1;
            $item->fill(Arr::except($data, self::RELATED_FIELDS));
            PlanOrder::move($item->topic->items(), $topic->items(), $item, $position);
            $this->saveRelated($item, $data);
        }, 3);

        return to_route('admin.subjects.plan', $subject)->with('planStatus',
            match (PlanItemType::from($type)) {
                PlanItemType::Practice => 'Практику збережено.',
                PlanItemType::Test => 'Тест збережено.',
                default => 'Теорію збережено.',
            },
        );
    }

    public function previewTheory(Request $request, Subject $subject): JsonResponse
    {
        $data = $request->validate(['content' => ['nullable', 'string', 'max:'.TheoryContent::MAX_LENGTH]]);

        return response()->json(['html' => TheoryContent::sanitize($data['content'] ?? '')]);
    }

    public function uploadImage(Request $request, Subject $subject): JsonResponse
    {
        $data = $request->validate([
            'image' => ['bail', 'required', 'image', 'mimes:png,jpg,jpeg,webp,gif', 'max:5120'],
        ]);

        $path = $data['image']->store("theory-images/{$subject->id}", 'public');

        if ($path === false) {
            throw ValidationException::withMessages(['image' => 'Не вдалося зберегти зображення. Спробуйте ще раз.']);
        }

        return response()->json(['url' => Storage::disk('public')->url($path)]);
    }

    private function saveRelated(SubjectPlanItem $item, array $data): void
    {
        if (isset($data['steps'])) {
            $item->updateTheorySteps($data['steps']);
        }

        if (isset($data['skills'])) {
            $item->syncSkills($data['skills']);
        }
    }

    private function item(Subject $subject, int $id, string $type): SubjectPlanItem
    {
        return $subject->planItems()->where('type', $type)->findOrFail($id);
    }

    private function itemData(Request $request, Subject $subject, string $type, ?SubjectPlanItem $existing = null): array
    {
        abort_if($type === PlanItemType::Test->value && ! StudentTests::storageAvailable(), 503);

        $type = PlanItemType::from($type);
        $codeLimit = SubjectPlanItem::PRACTICE_CODE_LIMIT;
        $requiresSteps = $type === PlanItemType::Practice && (! $existing || $existing->practiceSteps() !== []);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'topic' => ['required', 'integer'],
            'position' => ['nullable', 'integer', 'min:1'],
            'is_visible' => ['required', 'boolean'],
            'expected_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'skills' => ['nullable', 'array', 'max:'.Skill::MAX_PER_ITEM],
            'skills.*' => ['nullable', 'string', 'max:'.Skill::MAX_NAME_LENGTH],
        ] + match ($type) {
            PlanItemType::Practice => [
                'is_pc_only' => ['sometimes', 'required', 'boolean'],
                'practice_html' => ['required', 'string', "max:{$codeLimit}"],
                'practice_css' => ['nullable', 'string', "max:{$codeLimit}"],
                'practice_javascript' => ['required_with:practice_steps', 'nullable', 'string', "max:{$codeLimit}"],
                'practice_steps' => [$requiresSteps ? 'required' : 'nullable', 'string', "max:{$codeLimit}"],
            ],
            PlanItemType::Test => [],
            default => [],
        });

        if (! $subject->topics()->whereKey($data['topic'])->exists()) {
            throw ValidationException::withMessages(['topic' => 'Виберіть тему цього предмета.']);
        }

        // The form sends no skills[] field when every tag has been removed.
        $data['skills'] = Skill::storageAvailable() ? Skill::normalizeNames($data['skills'] ?? []) : null;

        if ($type === PlanItemType::Test) {
            return $data + TestQuestionBank::validated($request);
        }

        if ($type === PlanItemType::Practice) {
            $code = [
                'html' => $data['practice_html'],
                'css' => $data['practice_css'] ?? '',
                'javascript' => $data['practice_javascript'] ?? '',
            ];
            if (isset($data['practice_steps'])) {
                $code['steps'] = PracticeSteps::validated($data['practice_steps']);
            }

            return Arr::except($data, ['practice_html', 'practice_css', 'practice_javascript', 'practice_steps']) + [
                'content' => json_encode($code, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ];
        }

        return $data + $this->theoryData($request, $existing);
    }

    private function theoryData(Request $request, ?SubjectPlanItem $existing): array
    {
        if ($request->has('steps')) {
            abort_unless(TheoryStep::storageAvailable(), 503);
            $length = TheoryContent::MAX_LENGTH;
            $steps = $request->validate([
                'steps' => ['required', 'array', 'min:1', 'max:'.TheoryStep::MAX_STEPS],
                'steps.*' => ['required', 'array:id,title,summary,button_label,html,css,javascript'],
                'steps.*.id' => ['nullable', 'uuid', 'distinct', Rule::exists('theory_steps', 'id')
                    ->where('subject_plan_item_id', $existing?->id ?? 0)],
                'steps.*.title' => ['required', 'string', 'max:160'],
                'steps.*.summary' => ['nullable', 'string', 'max:'.TheoryStep::MAX_SUMMARY_LENGTH],
                'steps.*.button_label' => ['nullable', 'string', 'max:80'],
                'steps.*.html' => ['required', 'string', "max:{$length}"],
                'steps.*.css' => ['nullable', 'string', "max:{$length}"],
                'steps.*.javascript' => ['nullable', 'string', "max:{$length}"],
            ])['steps'];

            $codeSize = 0;
            $fallback = [];
            foreach ($steps as $index => &$step) {
                $step += ['summary' => null, 'button_label' => null, 'css' => null, 'javascript' => null];
                $codeSize += strlen($step['html']) + strlen($step['css'] ?? '') + strlen($step['javascript'] ?? '');
                $sanitized = TheoryContent::sanitize($step['html']);
                if (blank($step['css']) && blank($step['javascript'])) {
                    if (! TheoryContent::hasContent($sanitized)) {
                        throw ValidationException::withMessages(["steps.{$index}.html" => 'Додайте текст, зображення або відео.']);
                    }
                    $step['html'] = $sanitized;
                }
                $fallback[] = $sanitized;
            }
            unset($step);

            if ($codeSize > 800_000) {
                throw ValidationException::withMessages(['steps' => 'Загальний обсяг коду теорії має бути до 800 КБ.']);
            }

            return ['steps' => $steps, 'content' => implode("\n", $fallback)];
        }

        // Older clients send one HTML document.
        $data = $request->validate(['content' => ['required', 'string', 'max:'.TheoryContent::MAX_LENGTH]]);
        $data['content'] = TheoryContent::sanitize($data['content']);

        if (! TheoryContent::hasContent($data['content'])) {
            throw ValidationException::withMessages(['content' => 'Додайте текст, зображення або відео.']);
        }

        if (TheoryStep::storageAvailable() && $existing?->theorySteps()->exists()) {
            throw ValidationException::withMessages(['steps' => 'Оновіть сторінку та редагуйте окремі кроки.']);
        }

        return $data;
    }
}
