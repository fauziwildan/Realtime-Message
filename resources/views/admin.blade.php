<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danmaku Admin Panel</title>
    <!-- Use Tailwind via CDN for simplicity, or local if compiled -->
    <script src="https://cdn.tailwindcss.com"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }
        /* Custom scrollbar for settings drawer */
        .custom-scroll::-webkit-scrollbar {
            width: 6px;
        }
        .custom-scroll::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        .custom-scroll::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        .custom-scroll::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body class="bg-slate-50 min-h-screen text-slate-700 antialiased relative overflow-x-hidden">

    <div class="container mx-auto px-4 py-8 max-w-6xl">
        <!-- Modern Header Action Bar -->
        <div class="flex flex-col md:flex-row items-center justify-between mb-8 gap-4 bg-white p-6 rounded-3xl shadow-sm border border-slate-100">
            <div>
                <h1 class="text-4xl md:text-5xl font-black text-black tracking-tight">Danmaku Control</h1>
                <p class="text-xs text-slate-500 mt-1">Live interaction & event display center</p>
            </div>
            
            <div class="flex items-center gap-3 flex-wrap justify-center">
                <!-- Open Settings Drawer Button -->
                <button type="button" id="openSettingsBtn" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-5 rounded-2xl shadow-lg shadow-indigo-600/10 hover:shadow-indigo-600/20 transition duration-150 flex items-center gap-2 text-sm transform active:scale-98">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Display Settings</span>
                </button>

                <!-- Purge / Reset Button -->
                <form action="{{ route('admin.messages.clear') }}" method="POST" onsubmit="return confirm('CRITICAL ACTION: This will delete ALL messages from the database and wipe the display screen immediately. Are you sure?')" class="m-0">
                    @csrf
                    <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white font-bold py-3 px-5 rounded-2xl shadow-lg shadow-amber-500/10 hover:shadow-amber-500/20 transition duration-150 flex items-center gap-2 text-sm transform active:scale-98">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        <span>Reset Screen</span>
                    </button>
                </form>

                <!-- Logout Button -->
                <form action="{{ route('admin.logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="bg-rose-500 hover:bg-rose-600 text-white font-bold py-3 px-5 rounded-2xl shadow-lg shadow-rose-500/10 hover:shadow-rose-500/20 transition duration-150 flex items-center gap-2 text-sm transform active:scale-98">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Flash Message Notification -->
        @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 p-4 mb-8 rounded-2xl flex items-center gap-3 shadow-sm animate-fade-in" role="alert">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-emerald-500" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2 1 1.414 5-5z" clip-rule="evenodd" />
            </svg>
            <p class="text-sm font-semibold">{{ session('success') }}</p>
        </div>
        @endif

        <!-- SECTION A: Spacious Full-Width Message Moderation -->
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-8 mb-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-6 pb-4 border-b border-slate-100 gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-slate-800">Message Moderation</h2>
                    <p class="text-xs text-slate-500 mt-1">Accept or reject comments sent by attendees in real-time</p>
                </div>
                <div class="self-start sm:self-center bg-indigo-50 border border-indigo-100 text-indigo-700 px-4 py-2 rounded-2xl text-xs font-bold flex items-center gap-1.5 shadow-sm">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-indigo-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-indigo-500"></span>
                    </span>
                    Live Broadcast Active
                </div>
            </div>
            
            <div class="overflow-x-auto rounded-2xl border border-slate-200/80">
                <table class="min-w-full divide-y divide-slate-200/80 table-auto">
                    <thead class="bg-slate-50">
                        <tr>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-slate-400 uppercase tracking-wider w-16">ID</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-slate-400 uppercase tracking-wider w-44">Sender</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-slate-400 uppercase tracking-wider w-full">Message Content</th>
                            <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-slate-400 uppercase tracking-wider w-56 pr-12">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="messages-tbody" class="bg-white divide-y divide-slate-150">
                        @forelse($messages as $message)
                        <tr id="message-row-{{ $message->id }}" class="hover:bg-slate-50/50 transition">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-400 font-medium">#{{ $message->id }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-extrabold text-indigo-600">{{ $message->sender_name ?? 'Anonymous' }}</td>
                            <td class="px-6 py-4 text-sm text-slate-800 font-medium leading-relaxed break-all whitespace-normal w-full max-w-0">{{ $message->content }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium pr-12 w-56">
                                <div class="flex justify-end gap-2.5">
                                    <form action="{{ route('admin.messages.approve', $message->id) }}" method="POST" class="approve-form m-0">
                                        @csrf
                                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-xl shadow-sm hover:shadow transition duration-150 text-xs">
                                            Approve
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.message.reject', $message->id) }}" method="POST" class="reject-form m-0">
                                        @csrf
                                        <button type="submit" class="bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded-xl shadow-sm hover:shadow transition duration-150 text-xs">
                                            Reject
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr id="no-messages-row">
                            <td colspan="4" class="px-6 py-12 whitespace-nowrap text-sm text-center text-slate-400 font-medium">
                                <div class="flex flex-col items-center justify-center py-6">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 text-slate-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0a2 2 0 01-2 2H6a2 2 0 01-2-2m16 0V9a2 2 0 00-2-2H6a2 2 0 00-2 2v4h16z" />
                                    </svg>
                                    <span class="text-slate-500 font-semibold text-base mb-1">Queue is Empty</span>
                                    <span>Waiting for attendees to send new messages...</span>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- SECTION B: Collapsible Slide-over Display Settings Panel (Right Drawer) -->
    <div id="settingsModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex justify-end items-stretch opacity-0 pointer-events-none transition-all duration-300">
        <!-- Slide-over panel container -->
        <div id="settingsPanel" class="w-full max-w-lg bg-white shadow-2xl flex flex-col translate-x-full transition-transform duration-300 relative">
            
            <!-- Drawer Header -->
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="p-2 bg-indigo-50 border border-indigo-100 rounded-xl text-indigo-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-slate-800">Display Config</h2>
                        <p class="text-xs text-slate-400">Manage real-time layout & visuals</p>
                    </div>
                </div>
                <button type="button" id="closeSettingsBtn" class="text-slate-400 hover:text-slate-600 p-2 rounded-xl hover:bg-slate-50 transition duration-150">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Form wraps everything under header, allowing sticky footer layout -->
            <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="flex-1 flex flex-col min-h-0 bg-white">
                @csrf
                
                <!-- Scrollable Form Fields -->
                <div class="flex-1 overflow-y-auto p-6 space-y-6 custom-scroll">
                
                <!-- Resolution configuration -->
                <div class="bg-slate-50/50 p-4 border border-slate-200/60 rounded-2xl space-y-4">
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Screen Settings</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-slate-500 text-xs font-bold mb-1.5 uppercase" for="screen_width">Width (px)</label>
                            <input class="w-full bg-white border border-slate-200 rounded-xl py-2.5 px-3.5 text-slate-800 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition" id="screen_width" type="number" name="screen_width" value="{{ old('screen_width', $setting->screen_width ?? 1920) }}" required>
                        </div>
                        <div>
                            <label class="block text-slate-500 text-xs font-bold mb-1.5 uppercase" for="screen_height">Height (px)</label>
                            <input class="w-full bg-white border border-slate-200 rounded-xl py-2.5 px-3.5 text-slate-800 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition" id="screen_height" type="number" name="screen_height" value="{{ old('screen_height', $setting->screen_height ?? 1080) }}" required>
                        </div>
                    </div>
                    <div>
                        <label class="block text-slate-500 text-xs font-bold mb-1.5 uppercase" for="qr_size">QR Code Size (px)</label>
                        <input class="w-full bg-white border border-slate-200 rounded-xl py-2.5 px-3.5 text-slate-800 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition" id="qr_size" type="number" name="qr_size" value="{{ old('qr_size', $setting->qr_size ?? 150) }}" required>
                    </div>
                </div>

                <!-- Font settings -->
                <div class="bg-slate-50/50 p-4 border border-slate-200/60 rounded-2xl space-y-4">
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Typography Settings</h3>
                    <div>
                        <label class="block text-slate-500 text-xs font-bold mb-1.5 uppercase" for="font_family">Font Family</label>
                        <select class="w-full bg-white border border-slate-200 rounded-xl py-2.5 px-3.5 text-slate-800 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition" id="font_family" name="font_family" required>
                            <option value="sans-serif" {{ (old('font_family', $setting->font_family ?? 'sans-serif') == 'sans-serif') ? 'selected' : '' }}>Sans-Serif (Default)</option>
                            <option value="'Inter', sans-serif" {{ (old('font_family', $setting->font_family) == "'Inter', sans-serif") ? 'selected' : '' }}>Inter</option>
                            <option value="Arial, sans-serif" {{ (old('font_family', $setting->font_family) == 'Arial, sans-serif') ? 'selected' : '' }}>Arial</option>
                            <option value="'Verdana', sans-serif" {{ (old('font_family', $setting->font_family) == "'Verdana', sans-serif") ? 'selected' : '' }}>Verdana</option>
                            <option value="'Tahoma', sans-serif" {{ (old('font_family', $setting->font_family) == "'Tahoma', sans-serif") ? 'selected' : '' }}>Tahoma</option>
                            <option value="'Impact', sans-serif" {{ (old('font_family', $setting->font_family) == "'Impact', sans-serif") ? 'selected' : '' }}>Impact</option>
                            <option value="'Comic Sans MS', cursive" {{ (old('font_family', $setting->font_family) == "'Comic Sans MS', cursive") ? 'selected' : '' }}>Comic Sans MS</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-slate-500 text-xs font-bold mb-1.5 uppercase" for="font_size_min">Min Size (cqw)</label>
                            <input class="w-full bg-white border border-slate-200 rounded-xl py-2.5 px-3.5 text-slate-800 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition" id="font_size_min" type="number" name="font_size_min" value="{{ old('font_size_min', $setting->font_size_min ?? 3) }}" required>
                        </div>
                        <div>
                            <label class="block text-slate-500 text-xs font-bold mb-1.5 uppercase" for="font_size_max">Max Size (cqw)</label>
                            <input class="w-full bg-white border border-slate-200 rounded-xl py-2.5 px-3.5 text-slate-800 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition" id="font_size_max" type="number" name="font_size_max" value="{{ old('font_size_max', $setting->font_size_max ?? 7) }}" required>
                        </div>
                    </div>
                    <div>
                        <label class="block text-slate-500 text-xs font-bold mb-1.5 uppercase" for="custom_font">Or Upload Custom Font File</label>
                        @if(!empty($setting->custom_font_path))
                        <div class="flex items-center gap-3 mb-2.5 p-2.5 bg-emerald-50 border border-emerald-100 rounded-xl">
                            <span class="text-emerald-700 text-xs font-bold flex items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                </svg>
                                Custom Font Active
                            </span>
                            <label class="inline-flex items-center">
                                <input type="checkbox" name="clear_custom_font" value="1" class="rounded border-slate-300 text-rose-500 focus:ring-rose-500">
                                <span class="ml-1.5 text-xs text-rose-600 font-bold">Clear font</span>
                            </label>
                        </div>
                        @endif
                        <input class="w-full bg-white border border-slate-200 rounded-xl py-2 px-3 text-slate-600 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" id="custom_font" type="file" name="custom_font" accept=".ttf,.woff,.woff2,.otf">
                        <p class="text-xxs text-slate-400 mt-1">Accepted formats: .ttf, .woff, .woff2, .otf (Max 10MB)</p>
                    </div>
                </div>

                <!-- Bubble speeds & cleanup -->
                <div class="bg-slate-50/50 p-4 border border-slate-200/60 rounded-2xl space-y-4">
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Animation & Lifecycle</h3>
                    <div>
                        <label class="block text-slate-500 text-xs font-bold mb-1.5 uppercase" for="speed_duration">Bubble Speed Duration (Seconds)</label>
                        <input class="w-full bg-white border border-slate-200 rounded-xl py-2.5 px-3.5 text-slate-800 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition" id="speed_duration" type="number" name="speed_duration" value="{{ old('speed_duration', $setting->speed_duration ?? 30) }}" required min="5" max="120">
                        <p class="text-xxs text-slate-400 mt-1">Duration in seconds for a bubble to cross the screen. Higher = slower, lower = faster.</p>
                    </div>
                    <div>
                        <label class="block text-slate-500 text-xs font-bold mb-1.5 uppercase" for="auto_delete_minutes">Auto Delete Timer (Minutes)</label>
                        <input class="w-full bg-white border border-slate-200 rounded-xl py-2.5 px-3.5 text-slate-800 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition" id="auto_delete_minutes" type="number" name="auto_delete_minutes" value="{{ old('auto_delete_minutes', $setting->auto_delete_minutes ?? 30) }}" required>
                        <p class="text-xxs text-slate-400 mt-1">Expired messages are cleaned up passively from the display board</p>
                    </div>
                </div>

                <!-- Background configuration -->
                <div class="bg-slate-50/50 p-4 border border-slate-200/60 rounded-2xl space-y-4">
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Background Customization</h3>
                    <div>
                        <label class="block text-slate-500 text-xs font-bold mb-1.5 uppercase" for="bg_type">Background Type</label>
                        <select class="w-full bg-white border border-slate-200 rounded-xl py-2.5 px-3.5 text-slate-800 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition" id="bg_type" name="bg_type" required>
                            <option value="color" {{ (old('bg_type', $setting->bg_type ?? 'color') == 'color') ? 'selected' : '' }}>Solid Color</option>
                            <option value="image" {{ (old('bg_type', $setting->bg_type ?? 'color') == 'image') ? 'selected' : '' }}>Image URL</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-slate-500 text-xs font-bold mb-1.5 uppercase" for="bg_value">Background Value (Hex Code / Image URL)</label>
                        <input class="w-full bg-white border border-slate-200 rounded-xl py-2.5 px-3.5 text-slate-800 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition" id="bg_value" type="text" name="bg_value" value="{{ old('bg_value', $setting->bg_value ?? '#000000') }}">
                    </div>
                    <div>
                        <label class="block text-slate-500 text-xs font-bold mb-1.5 uppercase" for="bg_image">Or Upload Local Image Background</label>
                        <input class="w-full bg-white border border-slate-200 rounded-xl py-2 px-3 text-slate-600 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" id="bg_image" type="file" name="bg_image" accept="image/*">
                        <p class="text-xxs text-slate-400 mt-1">Uploading an image overrides the Hex/URL value above</p>
                    </div>
                </div>

                </div> <!-- End Scrollable Form Fields -->

                <!-- Pinned Footer (Permanently visible at bottom right) -->
                <div class="p-6 border-t border-slate-100 flex items-center justify-end gap-3 bg-white shrink-0 shadow-[0_-4px_20px_rgba(0,0,0,0.03)] z-10">
                    <button type="button" id="cancelSettingsBtn" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 px-5 rounded-2xl transition duration-150 text-xs transform active:scale-98">
                        Cancel
                    </button>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-5 rounded-2xl shadow-lg shadow-indigo-600/15 hover:shadow-indigo-600/25 transition duration-150 text-xs transform active:scale-98">
                        Save & Broadcast Settings
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Scripts -->
    <script type="module">
        document.addEventListener('DOMContentLoaded', () => {
            const tbody = document.getElementById('messages-tbody');

            // --- Drawer Open & Close Logic ---
            const openSettingsBtn = document.getElementById('openSettingsBtn');
            const closeSettingsBtn = document.getElementById('closeSettingsBtn');
            const cancelSettingsBtn = document.getElementById('cancelSettingsBtn');
            const settingsModal = document.getElementById('settingsModal');
            const settingsPanel = document.getElementById('settingsPanel');

            function openSettings() {
                settingsModal.classList.remove('opacity-0', 'pointer-events-none');
                settingsModal.classList.add('opacity-100');
                settingsPanel.classList.remove('translate-x-full');
                settingsPanel.classList.add('translate-x-0');
            }

            function closeSettings() {
                settingsModal.classList.add('opacity-0', 'pointer-events-none');
                settingsModal.classList.remove('opacity-100');
                settingsPanel.classList.add('translate-x-full');
                settingsPanel.classList.remove('translate-x-0');
            }

            openSettingsBtn.addEventListener('click', openSettings);
            closeSettingsBtn.addEventListener('click', closeSettings);
            cancelSettingsBtn.addEventListener('click', closeSettings);
            settingsModal.addEventListener('click', (e) => {
                if (e.target === settingsModal) {
                    closeSettings();
                }
            });

            // --- Handle AJAX Form Submissions (Event Delegation for dynamic rows) ---
            tbody.addEventListener('submit', async (e) => {
                const isApprove = e.target.classList.contains('approve-form');
                const isReject = e.target.classList.contains('reject-form');

                if (e.target && (isApprove || isReject)) {
                    e.preventDefault();
                    const form = e.target;
                    const btn = form.querySelector('button');
                    const originalText = btn.innerHTML;
                    btn.innerHTML = isApprove ? 'Approving...' : 'Rejecting...';
                    btn.disabled = true;

                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                'Accept': 'application/json',
                            }
                        });

                        const data = await response.json();
                        if (data.success) {
                            // Remove the row
                            form.closest('tr').remove();
                            
                            // Show "No pending messages" if empty
                            if (tbody.querySelectorAll('tr').length === 0 || 
                               (tbody.querySelectorAll('tr').length === 1 && tbody.querySelector('#no-messages-row'))) {
                                if (!tbody.querySelector('#no-messages-row')) {
                                    tbody.innerHTML = `
                                        <tr id="no-messages-row">
                                            <td colspan="4" class="px-6 py-12 whitespace-nowrap text-sm text-center text-slate-400 font-medium">
                                                <div class="flex flex-col items-center justify-center py-6">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 text-slate-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0a2 2 0 01-2 2H6a2 2 0 01-2-2m16 0V9a2 2 0 00-2-2H6a2 2 0 00-2 2v4h16z" />
                                                    </svg>
                                                    <span class="text-slate-500 font-semibold text-base mb-1">Queue is Empty</span>
                                                    <span>Waiting for attendees to send new messages...</span>
                                                </div>
                                            </td>
                                        </tr>
                                    `;
                                }
                            }
                        }
                    } catch (err) {
                        console.error(err);
                        btn.innerHTML = originalText;
                        btn.disabled = false;
                    }
                }
            });

            // --- Listen for newly submitted messages ---
            const checkEcho = setInterval(() => {
                if (window.Echo) {
                    clearInterval(checkEcho);
                    window.Echo.channel('admin-channel')
                        .listen('MessageSubmitted', (e) => {
                            const msg = e.message;
                            
                            // Remove "no messages" row if it exists
                            const noMsgRow = document.getElementById('no-messages-row');
                            if (noMsgRow) noMsgRow.remove();

                            // Create new row matching the premium styles
                            const tr = document.createElement('tr');
                            tr.id = `message-row-${msg.id}`;
                            tr.className = 'bg-amber-50/70 hover:bg-slate-50/50 transition-colors duration-500'; // Highlight new rows
                            tr.innerHTML = `
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-400 font-medium">#${msg.id}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-extrabold text-indigo-600">${msg.sender_name || 'Anonymous'}</td>
                                <td class="px-6 py-4 text-sm text-slate-800 font-medium leading-relaxed break-all whitespace-normal w-full max-w-0">${msg.content}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium pr-12 w-56">
                                    <div class="flex justify-end gap-2.5">
                                        <form action="/admin/messages/${msg.id}/approve" method="POST" class="approve-form m-0">
                                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-xl shadow-sm hover:shadow transition duration-150 text-xs">
                                                Approve
                                            </button>
                                        </form>
                                        <form action="/admin/message/${msg.id}/reject" method="POST" class="reject-form m-0">
                                            <button type="submit" class="bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded-xl shadow-sm hover:shadow transition duration-150 text-xs">
                                                Reject
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            `;
                            
                            // If row already exists (session update), remove old one first
                            const existingRow = document.getElementById(`message-row-${msg.id}`);
                            if (existingRow) existingRow.remove();
                            
                            // Prepend row to table
                            tbody.insertBefore(tr, tbody.firstChild);

                            // Fade out highlight background slowly
                            setTimeout(() => {
                                tr.classList.remove('bg-amber-50/70');
                            }, 3000);
                        });
                }
            }, 100);
        });
    </script>
</body>
</html>
