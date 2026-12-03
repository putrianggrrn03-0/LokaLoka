<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use Illuminate\Http\Request;

class LogController extends Controller
{
    public function index(Request $request)
    {
        $query = AdminLog::with('admin')->latest();

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($w) use ($search) {
                $w->where('description', 'like', "%{$search}%")->orWhere('action', 'like', "%{$search}%");
            });
        }

        $group = $request->query('jenis');
        if ($group && in_array($group, ['buyer', 'partner', 'product', 'order', 'review', 'category'], true)) {
            $query->where('action', 'like', $group.'.%');
        }

        return view('admin.logs.index', [
            'logs' => $query->paginate(20)->withQueryString(),
            'search' => $search,
            'group' => $group,
        ]);
    }
}
