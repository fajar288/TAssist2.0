<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminNotificationService;
use Illuminate\Http\RedirectResponse;

class NotificationController extends Controller
{
    public function __construct(private AdminNotificationService $notifications)
    {
    }

    public function markAsRead(string $id): RedirectResponse
    {
        $this->notifications->markAsRead($id);

        return back();
    }

    public function markAllAsRead(): RedirectResponse
    {
        $this->notifications->markAllAsRead();

        return back();
    }

    public function dismiss(string $id): RedirectResponse
    {
        $this->notifications->dismiss($id);

        return back();
    }

    public function clearAll(): RedirectResponse
    {
        $this->notifications->clearAll();

        return back();
    }
}
