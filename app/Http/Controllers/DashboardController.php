<?php

namespace App\Http\Controllers;

use App\Services\MessageService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller for handling dashboard display.
 */
class DashboardController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private MessageService $messageService,
        private UserService $userService
    ) {}

    /**
     * Display the dashboard with user list and unread messages.
     */
    public function index(Request $request): View
    {
        $users = $this->userService->getUsersExcept($request->user());
        $unreadMessages = $this->messageService->getUnreadMessagesForUser($request->user());

        return view('dashboard', [
            'users' => $users,
            'unreadMessages' => $unreadMessages,
            'currentUser' => $request->user(),
        ]);
    }
}
