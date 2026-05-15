<?php

namespace App\Http\Controllers;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function create()
    {
        return view('submit');
    }

    public function store(Request $request)
    {
        $this->cleanupOldMessages();

        $request->validate([
            'content' => 'required|string|max:100',
            'sender_name' => 'required|string|max:20',
        ]);

        $sessionId = request()->hasHeader('User-Agent') && str_contains(request()->header('User-Agent'), 'python-requests')
            ? Str::uuid()->toString() // Jika yang kirim bot python, buat ID acak palsu
            : session()->getId();

        // Find existing message for this session or create new
        $message = \App\Models\Message::updateOrCreate(
            ['session_id' => $sessionId],
            [
                'content' => $request->input('content'),
                'sender_name' => $request->input('sender_name'),
                'status' => 'pending',
            ]
        );

        broadcast(new \App\Events\MessageSubmitted($message));

        return response()->json([
            'success' => true,
            'message' => 'Your message is waiting for admin approval!',
        ]);
    }

    public function approve(\App\Models\Message $message)
    {
        $message->update(['status' => 'approved']);

        // Broadcast to the display
        broadcast(new \App\Events\MessageApproved($message));

        return response()->json(['success' => true, 'message' => 'Approved successfully']);
    }

    private function cleanupOldMessages()
    {
        $setting = \App\Models\Setting::first();
        $minutes = $setting ? $setting->auto_delete_minutes : 30;
        \App\Models\Message::where('created_at', '<', now()->subMinutes($minutes))->delete();
    }
}
