<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alarm;
use App\Models\Note;
use App\Models\Puzzle;
use App\Models\PuzzleSubmission;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MishpolController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:120'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => mb_strtolower($validated['email']),
            'password' => $validated['password'],
            'api_token' => $this->issueToken(),
        ]);

        return response()->json([
            'token' => $user->api_token,
            'user' => $this->serializeUser($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', mb_strtolower($validated['email']))->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Неверный email или пароль'], 422);
        }

        $user->forceFill(['api_token' => $this->issueToken()])->save();

        return response()->json([
            'token' => $user->api_token,
            'user' => $this->serializeUser($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        return response()->json([
            'user' => $this->serializeUser($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        $user->forceFill(['api_token' => null])->save();

        return response()->json(['success' => true]);
    }

    public function updateAvatar(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        $validated = $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,jpg,png,webp,gif', 'max:5120'],
        ]);

        $file = $validated['avatar'];
        $directory = public_path('uploads/avatars');

        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = 'avatar_' . $user->id . '_' . Str::uuid() . '.' . $extension;
        $file->move($directory, $filename);

        if (! empty($user->avatar) && str_starts_with($user->avatar, '/uploads/avatars/')) {
            $oldPath = public_path(ltrim($user->avatar, '/'));
            if (File::exists($oldPath)) {
                File::delete($oldPath);
            }
        }

        $user->forceFill([
            'avatar' => '/uploads/avatars/' . $filename,
        ])->save();

        return response()->json([
            'user' => $this->serializeUser($user->fresh()),
        ]);
    }

    public function notes(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        $items = $user->notes()->latest()->get()->map(fn (Note $note) => $this->serializeNote($note))->all();

        return response()->json(['items' => $items]);
    }

    public function storeNote(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:4000'],
            'tag' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:20'],
        ]);

        $note = $user->notes()->create([
            'title' => $validated['title'],
            'body' => $validated['body'] ?? null,
            'tag' => $validated['tag'] ?? 'Главная',
            'color' => $validated['color'] ?? '#45507D',
        ]);

        return response()->json(['item' => $this->serializeNote($note)], 201);
    }

    public function updateNote(Request $request, Note $note): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($note->user_id !== $user->id) {
            return response()->json(['message' => 'Можно редактировать только свои заметки'], 403);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:4000'],
            'tag' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:20'],
        ]);

        $note->update([
            'title' => $validated['title'],
            'body' => $validated['body'] ?? null,
            'tag' => $validated['tag'] ?? 'Главная',
            'color' => $validated['color'] ?? '#45507D',
        ]);

        return response()->json(['item' => $this->serializeNote($note->fresh())]);
    }

    public function deleteNote(Request $request, Note $note): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($note->user_id !== $user->id) {
            return response()->json(['message' => 'Можно удалять только свои заметки'], 403);
        }

        $note->delete();

        return response()->json(['success' => true]);
    }

    public function alarms(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        $items = $user->alarms()
            ->orderBy('hour')
            ->orderBy('minute')
            ->orderBy('id')
            ->get()
            ->map(fn (Alarm $alarm) => $this->serializeAlarm($alarm))
            ->all();

        return response()->json(['items' => $items]);
    }

    public function storeAlarm(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'hour' => ['required', 'integer', 'min:0', 'max:23'],
            'minute' => ['required', 'integer', 'min:0', 'max:59'],
            'enabled' => ['nullable', 'boolean'],
            'days' => ['nullable', 'array'],
            'days.*' => ['integer', 'min:1', 'max:7'],
        ]);

        $days = collect($validated['days'] ?? [])
            ->map(fn ($day): int => (int) $day)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $alarm = $user->alarms()->create([
            'label' => $validated['label'],
            'hour' => (int) $validated['hour'],
            'minute' => (int) $validated['minute'],
            'enabled' => (bool) ($validated['enabled'] ?? true),
            'days' => $days,
        ]);

        return response()->json([
            'item' => $this->serializeAlarm($alarm),
        ], 201);
    }

    public function updateAlarm(Request $request, Alarm $alarm): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($alarm->user_id !== $user->id) {
            return response()->json(['message' => 'Можно редактировать только свои будильники'], 403);
        }

        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $alarm->update(['enabled' => (bool) $validated['enabled']]);

        return response()->json(['item' => $this->serializeAlarm($alarm->fresh())]);
    }

    public function deleteAlarm(Request $request, Alarm $alarm): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($alarm->user_id !== $user->id) {
            return response()->json(['message' => 'Можно удалять только свои будильники'], 403);
        }

        $alarm->delete();

        return response()->json(['success' => true]);
    }

    public function dashboard(): JsonResponse
    {
        return response()->json([
            'featured_notes' => [
                ['icon' => 'medication', 'title' => 'Проверить аптечку', 'time' => 'Сегодня'],
                ['icon' => 'call', 'title' => 'Созвон с семьей', 'time' => '18:30'],
                ['icon' => 'night', 'title' => 'Подготовить вечерний ритуал', 'time' => '21:00'],
            ],
            'grid_notes' => [
                ['color' => '#45507D', 'title' => "План\nна неделю", 'body' => "Пн: бассейн\nСр: йога\nПт: прогулка", 'tag' => 'Главная'],
                ['color' => '#3F496F', 'title' => 'Покупки', 'body' => "Вода\nФрукты\nЛекарства", 'tag' => 'Дом'],
                ['color' => '#4C5888', 'title' => 'Мои дела', 'body' => "Записаться к врачу\nОплатить интернет\nПроверить почту", 'tag' => 'Личное'],
                ['color' => '#3A446D', 'title' => 'Поездка', 'body' => "Собрать документы\nПроверить билет\nВызвать такси", 'tag' => 'Планы'],
            ],
            'alarms' => [
                ['label' => 'Подъём', 'days' => 'Пн–Пт', 'time' => '06:30'],
                ['label' => 'Прогулка', 'days' => 'Сб–Вс', 'time' => '08:00'],
            ],
            'profile' => [
                'name' => 'Екатерина',
                'plan' => 'Семейный план',
                'email' => 'ekaterina@mishpol.ru',
                'sleep_stats' => '7ч 20м',
                'alarms_count' => 2,
                'notes_count' => 7,
            ],
            'sleep_time' => '23:30',
            'wake_time' => '06:30',
        ]);
    }

    public function weather(): JsonResponse
    {
        $response = Http::timeout(10)->get('https://api.open-meteo.com/v1/forecast', [
            'latitude' => 55.7558,
            'longitude' => 37.6173,
            'current' => 'temperature_2m,weather_code,precipitation_probability',
            'timezone' => 'Europe/Moscow',
        ]);

        if (! $response->successful()) {
            return response()->json([
                'temperature' => 0,
                'weather_code' => 0,
                'precipitation' => 0,
            ]);
        }

        $current = $response->json('current', []);

        return response()->json([
            'temperature' => round((float) ($current['temperature_2m'] ?? 0)),
            'weather_code' => (int) ($current['weather_code'] ?? 0),
            'precipitation' => (int) ($current['precipitation_probability'] ?? 0),
        ]);
    }

    public function puzzles(): JsonResponse
    {
        $items = Puzzle::query()
            ->with('author:id,name')
            ->withCount('submissions')
            ->orderByDesc('is_featured')
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (Puzzle $puzzle): array => $this->serializePuzzle($puzzle, false))
            ->all();

        return response()->json(['items' => $items]);
    }

    public function showPuzzle(Puzzle $puzzle): JsonResponse
    {
        $puzzle->load('author:id,name')->loadCount('submissions');

        return response()->json([
            'item' => $this->serializePuzzle($puzzle, true),
        ]);
    }

    public function storePuzzle(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        $validated = $this->validatePuzzleRequest($request);
        $puzzle = Puzzle::create($validated + ['created_by' => $user->id]);
        $puzzle->load('author:id,name')->loadCount('submissions');

        return response()->json([
            'item' => $this->serializePuzzle($puzzle, true),
        ], 201);
    }

    public function updatePuzzle(Request $request, Puzzle $puzzle): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($puzzle->created_by !== null && $puzzle->created_by !== $user->id) {
            return response()->json(['message' => 'Редактировать может только автор головоломки'], 403);
        }

        $validated = $this->validatePuzzleRequest($request, $puzzle);
        $puzzle->update($validated + ['created_by' => $puzzle->created_by ?? $user->id]);
        $puzzle->load('author:id,name')->loadCount('submissions');

        return response()->json([
            'item' => $this->serializePuzzle($puzzle, true),
        ]);
    }

    public function submissions(Puzzle $puzzle): JsonResponse
    {
        $items = $puzzle->submissions()
            ->with('user:id,name')
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (PuzzleSubmission $submission): array => $this->serializeSubmission($submission))
            ->all();

        return response()->json(['items' => $items]);
    }

    public function storeSubmission(Request $request, Puzzle $puzzle): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
            'answer_data' => ['required', 'array'],
        ]);

        $answerData = $this->normalizeBoardPayload($validated['answer_data'], $puzzle->board_size);
        $solutionData = $this->normalizeBoardPayload($puzzle->solution_data, $puzzle->board_size);
        $isCorrect = $solutionData['cells'] !== [] && $answerData['cells'] === $solutionData['cells'];

        $submission = $puzzle->submissions()->create([
            'user_id' => $user->id,
            'author_name' => $user->name,
            'notes' => $validated['notes'] ?? null,
            'answer_data' => $answerData,
            'is_correct' => $isCorrect,
        ]);
        $submission->load('user:id,name');

        return response()->json([
            'item' => $this->serializeSubmission($submission),
            'is_correct' => $isCorrect,
        ], 201);
    }

    private function validatePuzzleRequest(Request $request, ?Puzzle $puzzle = null): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', 'in:draft,published,archived'],
            'difficulty' => ['nullable', 'integer', 'min:1', 'max:5'],
            'board_size' => ['required', 'integer', 'min:2', 'max:20'],
            'board_data' => ['nullable', 'array'],
            'solution_data' => ['nullable', 'array'],
            'is_featured' => ['nullable', 'boolean'],
            'slug' => ['nullable', 'string', 'max:255'],
        ]);

        $boardSize = (int) $validated['board_size'];
        $boardData = $this->normalizeBoardPayload($validated['board_data'] ?? [], $boardSize);
        $solutionData = $this->normalizeBoardPayload($validated['solution_data'] ?? [], $boardSize);

        return [
            'title' => $validated['title'],
            'slug' => $this->makeUniqueSlug($validated['slug'] ?? $validated['title'], $puzzle),
            'status' => $validated['status'] ?? 'published',
            'difficulty' => (int) ($validated['difficulty'] ?? 1),
            'board_size' => $boardSize,
            'cells_count' => count(array_filter($solutionData['cells'])),
            'board_data' => $boardData,
            'solution_data' => $solutionData,
            'description' => $validated['description'] ?? null,
            'is_featured' => (bool) ($validated['is_featured'] ?? false),
        ];
    }

    private function makeUniqueSlug(string $source, ?Puzzle $puzzle = null): string
    {
        $base = Str::slug($source);
        if ($base === '') {
            $base = 'puzzle';
        }

        $slug = $base;
        $suffix = 2;

        while (
            Puzzle::query()
                ->when($puzzle !== null, fn ($query) => $query->whereKeyNot($puzzle->getKey()))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }

    private function normalizeBoardPayload(mixed $payload, int $boardSize): array
    {
        $cells = [];

        if (is_array($payload)) {
            if (array_key_exists('cells', $payload) && is_array($payload['cells'])) {
                $cells = $payload['cells'];
            } elseif (array_is_list($payload)) {
                $cells = $payload;
            }
        }

        $expectedCount = $boardSize * $boardSize;
        $cells = array_slice(array_map(static fn ($value): int => (int) ((int) $value > 0), $cells), 0, $expectedCount);

        if (count($cells) < $expectedCount) {
            $cells = array_pad($cells, $expectedCount, 0);
        }

        return [
            'size' => $boardSize,
            'cells' => $cells,
        ];
    }

    private function serializePuzzle(Puzzle $puzzle, bool $includeSolution): array
    {
        return [
            'id' => $puzzle->id,
            'title' => $puzzle->title,
            'slug' => $puzzle->slug,
            'status' => $puzzle->status,
            'difficulty' => $puzzle->difficulty,
            'board_size' => $puzzle->board_size,
            'cells_count' => $puzzle->cells_count,
            'board_data' => $this->normalizeBoardPayload($puzzle->board_data, $puzzle->board_size),
            'solution_data' => $includeSolution ? $this->normalizeBoardPayload($puzzle->solution_data, $puzzle->board_size) : null,
            'description' => $puzzle->description,
            'is_featured' => (bool) $puzzle->is_featured,
            'submissions_count' => $puzzle->submissions_count ?? 0,
            'author' => $puzzle->author ? $this->serializeUser($puzzle->author) : null,
            'created_at' => optional($puzzle->created_at)?->toIso8601String(),
            'updated_at' => optional($puzzle->updated_at)?->toIso8601String(),
        ];
    }

    private function serializeSubmission(PuzzleSubmission $submission): array
    {
        return [
            'id' => $submission->id,
            'author_name' => $submission->author_name,
            'notes' => $submission->notes,
            'is_correct' => (bool) $submission->is_correct,
            'answer_data' => $submission->answer_data,
            'user' => $submission->user ? $this->serializeUser($submission->user) : null,
            'created_at' => optional($submission->created_at)?->toIso8601String(),
        ];
    }

    private function serializeNote(Note $note): array
    {
        return [
            'id' => $note->id,
            'title' => $note->title,
            'body' => $note->body ?? '',
            'tag' => $note->tag,
            'color' => $note->color,
            'created_at' => optional($note->created_at)?->toIso8601String(),
        ];
    }

    private function serializeAlarm(Alarm $alarm): array
    {
        return [
            'id' => $alarm->id,
            'label' => $alarm->label,
            'hour' => (int) $alarm->hour,
            'minute' => (int) $alarm->minute,
            'time' => sprintf('%02d:%02d', (int) $alarm->hour, (int) $alarm->minute),
            'enabled' => (bool) $alarm->enabled,
            'days' => array_values(array_map('intval', $alarm->days ?? [])),
            'created_at' => optional($alarm->created_at)?->toIso8601String(),
        ];
    }

    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar_url' => $user->avatar ? url($user->avatar) : null,
        ];
    }

    private function requireUser(Request $request): User|JsonResponse
    {
        $token = $request->bearerToken();
        if (! $token) {
            return response()->json(['message' => 'Требуется авторизация'], 401);
        }

        $user = User::query()->where('api_token', $token)->first();
        if (! $user) {
            return response()->json(['message' => 'Сессия недействительна, войди снова'], 401);
        }

        return $user;
    }

    private function issueToken(): string
    {
        return Str::random(80);
    }
}
