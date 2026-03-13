<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMessageRequest;
use App\Http\Resources\MessageResource;
use App\Models\User;
use App\Services\MessageService;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controller for handling message operations.
 */
class MessageController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private MessageService $messageService,
        private UserService $userService
    ) {}

    /**
     * Send a new message.
     */
    public function send(StoreMessageRequest $request): JsonResponse
    {
        $recipient = $this->userService->findById($request->validated('recipient_id'));

        $message = $this->messageService->sendMessage(
            $request->user(),
            $recipient,
            $request->validated('message')
        );

        return response()->json([
            'success' => true,
            'message' => new MessageResource($message),
        ]);
    }

    /**
     * Get conversation between current user and another user.
     */
    public function getConversation(Request $request, User $user): JsonResponse
    {
        $messages = $this->messageService->getConversationBetweenUsers(
            $request->user(),
            $user
        );

        $this->messageService->markAllMessagesAsReadForUser($request->user(), $user);

        return response()->json([
            'messages' => MessageResource::collection($messages->items())->collection->reverse()->values(),
            'pagination' => [
                'total' => $messages->total(),
                'per_page' => $messages->perPage(),
                'current_page' => $messages->currentPage(),
                'last_page' => $messages->lastPage(),
            ],
        ]);
    }

    /**
     * Get unread messages for the current user.
     */
    public function getUnread(Request $request): JsonResponse
    {
        $unreadMessages = $this->messageService->getUnreadMessagesForUser($request->user());

        return response()->json([
            'unread_count' => $unreadMessages->count(),
            'messages' => MessageResource::collection($unreadMessages),
        ]);
    }
}
