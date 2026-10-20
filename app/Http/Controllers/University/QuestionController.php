<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class QuestionController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function list(Request $request): JsonResponse
    {
        $track = $request->input('track');
        $search = trim((string) $request->input('search', ''));
        $category = $request->input('category');

        $query = Question::query()
            ->when(in_array($track, ['basic', 'advanced'], true), fn ($q) => $q->where('track', $track))
            ->when($search !== '', fn ($q) => $q->where('question_text', 'like', "%{$search}%"))
            ->when($category, fn ($q) => $q->where('category', $category))
            ->orderByDesc('id');

        return $this->paginate($query, $request, fn (Question $q) => $this->payload($q));
    }

    public function show(Request $request): JsonResponse
    {
        $question = Question::findOrFail((int) $request->input('id'));

        return $this->ok($this->payload($question, withAnswer: true));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateQuestion($request);
        $data['created_by'] = $request->user()->id;
        $data['is_active'] = true;

        $question = Question::create($data);
        $this->audit->log('question_add', 'question', $question->id, $question->track);

        return $this->ok(['id' => $question->id], 'Question created.');
    }

    public function update(Request $request): JsonResponse
    {
        $question = Question::findOrFail((int) $request->input('id'));
        $data = $this->validateQuestion($request, $question->track);
        unset($data['track']); // track is immutable once created

        $question->update($data);
        $this->audit->log('question_update', 'question', $question->id, $question->track);

        return $this->ok(null, 'Question updated.');
    }

    public function destroy(Request $request): JsonResponse
    {
        $question = Question::findOrFail((int) $request->input('id'));
        $question->update(['is_active' => false]);
        $this->audit->log('question_delete', 'question', $question->id, $question->track);

        return $this->ok(null, 'Question deleted.');
    }

    public function bulk(Request $request): JsonResponse
    {
        $request->validate([
            'track' => ['required', Rule::in(['basic', 'advanced'])],
            'questions' => ['required', 'array', 'min:1', 'max:500'],
        ]);

        $track = $request->input('track');
        $errors = [];
        $valid = [];

        foreach ($request->input('questions', []) as $i => $row) {
            if (! is_array($row)) {
                $errors[] = ['row' => $i, 'errors' => ['Row must be an object.']];

                continue;
            }

            $validator = validator($row, [
                'question_text' => ['required', 'string', 'max:5000'],
                'option_a' => ['required', 'string', 'max:1000'],
                'option_b' => ['required', 'string', 'max:1000'],
                'option_c' => ['required', 'string', 'max:1000'],
                'option_d' => ['required', 'string', 'max:1000'],
                'correct_option' => ['required', 'integer', 'between:0,3'],
                'category' => ['nullable', 'string', 'max:255'],
            ]);

            if ($validator->fails()) {
                $errors[] = ['row' => $i, 'errors' => $validator->errors()->all()];

                continue;
            }

            $valid[] = $validator->validated();
        }

        // All valid rows land together or not at all.
        DB::transaction(function () use ($valid, $track, $request) {
            foreach ($valid as $v) {
                Question::create([
                    'track' => $track,
                    'category' => $v['category'] ?? null,
                    'question_text' => $v['question_text'],
                    'option_a' => $v['option_a'],
                    'option_b' => $v['option_b'],
                    'option_c' => $v['option_c'],
                    'option_d' => $v['option_d'],
                    'correct_option' => $v['correct_option'],
                    'is_active' => true,
                    'created_by' => $request->user()->id,
                ]);
            }
        });
        $added = count($valid);

        $this->audit->log('questions_bulk_import', 'question', null, $track, [
            'added' => $added,
            'errors' => count($errors),
        ]);

        return $this->ok(['added' => $added, 'failed' => $errors], "Imported {$added} question(s).");
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:png,jpg,jpeg,gif,webp', 'max:2048'],
        ]);

        $file = $request->file('image');
        // Extension guessed from the file content, not the client-supplied name.
        $name = $file->hashName();
        $file->move(public_path('uploads/questions'), $name);
        $path = 'uploads/questions/'.$name;

        $this->audit->log('image_upload', 'question', null, null, ['path' => $path]);

        return $this->ok(['image_path' => $path], 'Image uploaded.');
    }

    public function categories(Request $request): JsonResponse
    {
        $categories = Question::query()
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->all();

        return $this->ok($categories);
    }

    private function validateQuestion(Request $request, ?string $existingTrack = null): array
    {
        return $request->validate([
            'track' => [$existingTrack ? 'nullable' : 'required', Rule::in(['basic', 'advanced'])],
            'category' => ['nullable', 'string', 'max:255'],
            'question_text' => ['required', 'string'],
            'option_a' => ['required', 'string', 'max:1000'],
            'option_b' => ['required', 'string', 'max:1000'],
            'option_c' => ['required', 'string', 'max:1000'],
            'option_d' => ['required', 'string', 'max:1000'],
            'correct_option' => ['required', 'integer', 'between:0,3'],
            'image_path' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function payload(Question $q, bool $withAnswer = false): array
    {
        $data = [
            'id' => $q->id,
            'track' => $q->track,
            'category' => $q->category,
            'question_text' => $q->question_text,
            'option_a' => $q->option_a,
            'option_b' => $q->option_b,
            'option_c' => $q->option_c,
            'option_d' => $q->option_d,
            'correct_option' => $q->correct_option,
            'image_path' => $q->image_path,
            'is_active' => $q->is_active,
        ];

        return $data;
    }
}
