<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\AiChat;
use App\Http\Resources\AiChatResource;
use App\Services\AiChatService;
use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Throwable;

class AiChatController extends Controller
{
    public function __construct(
        private readonly AiChatService $chats,
        private readonly SearchService $search,
    ) {
    }

    /**
     * Display the full-page AI chat.
     *
     * Messages are provided via the shared `chatMessages` Inertia prop
     * (see HandleInertiaRequests) so the chat page and the floating
     * chat widget always stay in sync.
     */
    public function index(): Response
    {
        return Inertia::render('Chat/ChatPage');
    }

    /** Search public, available market listings by title or item type. */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $query = trim((string) ($validated['q'] ?? ''));

        $results = $this->search->suggestChatMarkets($query)->map(fn ($market): array => [
            'id' => $market->id,
            'title' => $market->title,
            'type' => $market->type,
            'lot_code' => $market->lot_code,
            'available_quantity' => (float) $market->available_quantity,
            'unit' => $market->unit,
            'url' => route('market.show', $market),
        ])->values();

        return response()->json(['results' => $results]);
    }

    /**
     * Send a message and record the AI's reply.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'request_id' => ['required', 'uuid'],
            'agent_id' => ['nullable', 'integer', 'exists:agents,id'],
        ]);

        try {
            $this->chats->sendMessage(
                $request->user()->id,
                $validated['message'],
                $validated['request_id'],
                $validated['agent_id'] ?? null,
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('AI chat submission could not be completed.', [
                'provider' => 'openrouter',
                'model' => config('ai.providers.openrouter.models.text.default', 'openrouter/free'),
                'exception' => $exception::class,
                'request_id' => $validated['request_id'],
            ]);

            throw ValidationException::withMessages([
                'message' => 'The message could not be completed. Your draft is still here. Please refresh the chat before retrying.',
            ]);
        }

        return back();
    }

    /** Send a chat message through the authenticated JSON API. */
    public function storeMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'request_id' => ['required', 'uuid'],
            'agent_id' => ['nullable', 'integer', 'exists:agents,id'],
        ]);

        try {
            $exchange = $this->chats->sendMessage(
                $request->user()->id,
                $validated['message'],
                $validated['request_id'],
                $validated['agent_id'] ?? null,
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('AI chat JSON submission could not be completed.', [
                'provider' => 'openrouter',
                'model' => config('ai.providers.openrouter.models.text.default', 'openrouter/free'),
                'exception' => $exception::class,
                'request_id' => $validated['request_id'],
            ]);

            return response()->json([
                'message' => 'The message could not be completed. Your draft is still here. Please retry.',
            ], 503);
        }

        return response()->json([
            'messages' => AiChatResource::collection(collect($exchange))->resolve($request),
        ]);
    }

    /**
     * Edit a user's own message. AI messages cannot be edited.
     */
    public function update(Request $request, AiChat $chat): RedirectResponse
    {
        $this->authorizeOwner($request, $chat);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $this->chats->updateMessage($chat, $validated['message']);

        return back();
    }

    /**
     * Delete a chat message (user or AI).
     */
    public function destroy(Request $request, AiChat $chat): RedirectResponse
    {
        $this->authorizeOwner($request, $chat);

        $this->chats->destroy($chat);

        return back();
    }

    /**
     * Ensure the authenticated user owns the given chat message.
     */
    private function authorizeOwner(Request $request, AiChat $chat): void
    {
        if ($chat->user_id !== $request->user()->id) {
            throw new AccessDeniedHttpException('You do not own this message.');
        }
    }
}
