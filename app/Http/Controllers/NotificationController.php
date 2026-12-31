<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->user()->role;
        $query = Notification::where('target_role', $role);

        return response()->json([
            'unread' => (clone $query)->where('is_read', false)->count(),
            'items' => $query->latest('id')->limit(15)->get()->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->title,
                'message' => $n->message,
                'is_read' => $n->is_read,
                'time' => $n->created_at->diffForHumans(),
                'url' => isset($n->data['order_id'])
                    ? route('kasir.orders.show', $n->data['order_id'])
                    : route($role === 'admin' ? 'admin.stock.index' : 'kasir.dashboard'),
            ]),
        ]);
    }

    public function read(Request $request)
    {
        Notification::where('target_role', $request->user()->role)->where('is_read', false)->update(['is_read' => true]);

        return response()->json(['ok' => true]);
    }
}
