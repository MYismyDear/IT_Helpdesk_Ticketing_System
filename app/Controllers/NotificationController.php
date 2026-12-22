<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Helpers\View;
use App\Repositories\NotificationRepository;

/**
 * User-scoped internal notifications controller.
 */
final class NotificationController
{
    private NotificationRepository $notifications;

    public function __construct(?NotificationRepository $notifications = null)
    {
        $this->notifications = $notifications ?? new NotificationRepository();
    }

    public function index(Request $request): void
    {
        $page = max(1, (int) $request->query('page', 1));
        $result = $this->notifications->paginateForUser(Auth::id(), $page, 20);

        Response::html(View::render('staff/notifications', [
            'pageTitle' => 'Notifications',
            'notifications' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'totalPages' => max(1, (int) ceil($result['total'] / 20)),
        ]));
    }

    public function markRead(Request $request): void
    {
        $id = $request->paramInt('id');
        if ($id <= 0 || !$this->notifications->markReadForUser($id, Auth::id())) {
            Response::abort(403, 'Notification not found or unauthorized.');
            return;
        }
        Session::flash('success', 'Notification marked as read.');
        Response::redirect('/notifications');
    }

    public function markAllRead(Request $request): void
    {
        $this->notifications->markAllReadForUser(Auth::id());
        Session::flash('success', 'All notifications marked as read.');
        Response::redirect('/notifications');
    }
}
