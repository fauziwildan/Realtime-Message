<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index()
    {
        $messages = \App\Models\Message::where('status', 'pending')->get();
        $setting = \App\Models\Setting::first() ?? new \App\Models\Setting();
        return view('admin', compact('messages', 'setting'));
    }

    public function approve($id)
    {
        $this->cleanupOldMessages();

        $message = \App\Models\Message::findOrFail($id);
        $message->status = 'approved';
        $message->save();

        broadcast(new \App\Events\MessageApproved($message));

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Message approved and broadcasted!');
    }

    public function reject($id)
    {
        $this->cleanupOldMessages();

        $message = \App\Models\Message::findOrFail($id);
        $message->status = 'rejected';
        $message->save();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Message rejected!');
    }

    public function clearMessages()
    {
        \App\Models\Message::query()->delete();
        broadcast(new \App\Events\MessagesCleared());

        return back()->with('success', 'All messages cleared!');
    }

    public function markDeleted($id)
    {
        $message = \App\Models\Message::findOrFail($id);
        $message->status = 'deleted';
        $message->save();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Message marked as deleted!');
    }

    private function cleanupOldMessages()
    {
        $setting = \App\Models\Setting::first();
        $minutes = $setting ? $setting->auto_delete_minutes : 30;
        \App\Models\Message::where('created_at', '<', now()->subMinutes($minutes))->delete();
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'bg_type' => 'required|in:color,image',
            'bg_value' => 'nullable|string',
            'bg_image' => 'nullable|image',
            'screen_width' => 'required|integer',
            'screen_height' => 'required|integer',
            'qr_size' => 'required|integer|min:50|max:500',
            'font_family' => 'required|string',
            'font_size_min' => 'required|integer|min:1',
            'font_size_max' => 'required|integer|min:1',
            'auto_delete_minutes' => 'required|integer|min:1',
            'speed_min' => 'required|integer|min:5|max:60',
            'speed_max' => 'required|integer|min:5|max:60|gte:speed_min',
            'custom_font' => 'nullable|file|mimes:ttf,woff,woff2,otf|max:10240',
        ]);

        $setting = \App\Models\Setting::first() ?? new \App\Models\Setting();
        $setting->bg_type = $request->bg_type;
        $setting->screen_width = $request->screen_width;
        $setting->screen_height = $request->screen_height;
        $setting->qr_size = $request->qr_size;
        $setting->font_family = $request->font_family;
        $setting->font_size_min = $request->font_size_min;
        $setting->font_size_max = $request->font_size_max;
        $setting->auto_delete_minutes = $request->auto_delete_minutes;
        $setting->speed_min = $request->speed_min;
        $setting->speed_max = $request->speed_max;

        if ($request->has('clear_custom_font')) {
            $setting->custom_font_path = null;
        }

        if ($request->hasFile('custom_font')) {
            $path = $request->file('custom_font')->store('fonts', 'public');
            $setting->custom_font_path = $path;
        }

        if ($request->hasFile('bg_image')) {
            $path = $request->file('bg_image')->store('backgrounds', 'public');
            $setting->bg_value = \Illuminate\Support\Facades\Storage::url($path);
            $setting->bg_type = 'image'; // Force type if uploaded
        } else {
            $setting->bg_value = $request->bg_value ?? $setting->bg_value;
        }

        $setting->save();

        broadcast(new \App\Events\DisplaySettingsUpdated($setting));

        return back()->with('success', 'Settings updated and broadcasted!');
    }
}
