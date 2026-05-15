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
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="container mx-auto px-4 py-8 max-w-6xl">
        <div class="flex flex-col md:flex-row items-center justify-between mb-8 gap-4">
            <h1 class="text-3xl font-bold text-gray-800">Danmaku Admin Panel</h1>
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded-xl shadow text-sm transition duration-150">
                    Logout
                </button>
            </form>
        </div>
        
        @if(session('success'))
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-8" role="alert">
            <p>{{ session('success') }}</p>
        </div>
        @endif

        <div class="mb-8 flex justify-center">
            <form action="{{ route('admin.messages.clear') }}" method="POST" onsubmit="return confirm('CRITICAL ACTION: This will delete ALL messages from the database and wipe the display screen immediately. Are you sure?')">
                @csrf
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-bold py-4 px-8 rounded-2xl shadow-lg transition duration-150 flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                    <span>Purge All Messages (Reset System)</span>
                </button>
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <!-- SECTION A: Message Moderation -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold text-gray-700 mb-6 border-b pb-2">Message Moderation</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sender</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Message</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="messages-tbody" class="bg-white divide-y divide-gray-200">
                            @forelse($messages as $message)
                            <tr id="message-row-{{ $message->id }}">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">#{{ $message->id }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-indigo-600">{{ $message->sender_name ?? 'Anonymous' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $message->content }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium flex justify-end gap-2">
                                    <form action="{{ route('admin.messages.approve', $message->id) }}" method="POST" class="approve-form">
                                        @csrf
                                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-1 px-3 rounded focus:outline-none focus:shadow-outline transition duration-150">
                                            Approve
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.message.reject', $message->id) }}" method="POST" class="reject-form">
                                        @csrf
                                        <button type="submit" class="bg-red-500 hover:bg-red-600 text-white font-bold py-1 px-3 rounded focus:outline-none focus:shadow-outline transition duration-150">
                                            Reject
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr id="no-messages-row">
                                <td colspan="4" class="px-6 py-4 whitespace-nowrap text-sm text-center text-gray-500">
                                    No pending messages.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- SECTION B: Display Settings -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold text-gray-700 mb-6 border-b pb-2">Display Settings</h2>
                <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="screen_width">
                            LED Processor Width (px)
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="screen_width" type="number" name="screen_width" value="{{ old('screen_width', $setting->screen_width ?? 1920) }}" required>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="screen_height">
                            LED Processor Height (px)
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="screen_height" type="number" name="screen_height" value="{{ old('screen_height', $setting->screen_height ?? 1080) }}" required>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="qr_size">
                            QR Code Size (px)
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="qr_size" type="number" name="qr_size" value="{{ old('qr_size', $setting->qr_size ?? 150) }}" required>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="font_family">
                            Font Family
                        </label>
                        <select class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="font_family" name="font_family" required>
                            <option value="sans-serif" {{ (old('font_family', $setting->font_family ?? 'sans-serif') == 'sans-serif') ? 'selected' : '' }}>Sans-Serif (Default)</option>
                            <option value="'Inter', sans-serif" {{ (old('font_family', $setting->font_family) == "'Inter', sans-serif") ? 'selected' : '' }}>Inter</option>
                            <option value="Arial, sans-serif" {{ (old('font_family', $setting->font_family) == 'Arial, sans-serif') ? 'selected' : '' }}>Arial</option>
                            <option value="'Verdana', sans-serif" {{ (old('font_family', $setting->font_family) == "'Verdana', sans-serif") ? 'selected' : '' }}>Verdana</option>
                            <option value="'Tahoma', sans-serif" {{ (old('font_family', $setting->font_family) == "'Tahoma', sans-serif") ? 'selected' : '' }}>Tahoma</option>
                            <option value="'Impact', sans-serif" {{ (old('font_family', $setting->font_family) == "'Impact', sans-serif") ? 'selected' : '' }}>Impact</option>
                            <option value="'Comic Sans MS', cursive" {{ (old('font_family', $setting->font_family) == "'Comic Sans MS', cursive") ? 'selected' : '' }}>Comic Sans MS</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="font_size_min">
                                Min Text Size (cqw)
                            </label>
                            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="font_size_min" type="number" name="font_size_min" value="{{ old('font_size_min', $setting->font_size_min ?? 3) }}" required>
                        </div>
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="font_size_max">
                                Max Text Size (cqw)
                            </label>
                            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="font_size_max" type="number" name="font_size_max" value="{{ old('font_size_max', $setting->font_size_max ?? 7) }}" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="auto_delete_minutes">
                            Auto Delete Messages Older Than (Minutes)
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="auto_delete_minutes" type="number" name="auto_delete_minutes" value="{{ old('auto_delete_minutes', $setting->auto_delete_minutes ?? 30) }}" required>
                        <p class="text-xs text-gray-500 mt-1">Database will clean itself passively. Messages finish their animation before being removed from display.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="speed_min">
                                Bubble Min Speed (s)
                            </label>
                            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="speed_min" type="number" name="speed_min" value="{{ old('speed_min', $setting->speed_min ?? 14) }}" required>
                        </div>
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="speed_max">
                                Bubble Max Speed (s)
                            </label>
                            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="speed_max" type="number" name="speed_max" value="{{ old('speed_max', $setting->speed_max ?? 22) }}" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="custom_font">
                            Custom Display Font
                        </label>
                        @if(!empty($setting->custom_font_path))
                        <div class="flex items-center gap-4 mb-2 p-2 bg-green-50 border border-green-200 rounded">
                            <span class="text-green-700 text-sm font-bold">✓ Custom font active</span>
                            <label class="inline-flex items-center">
                                <input type="checkbox" name="clear_custom_font" value="1" class="form-checkbox text-red-600">
                                <span class="ml-2 text-sm text-red-600">Clear custom font</span>
                            </label>
                        </div>
                        @endif
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="custom_font" type="file" name="custom_font" accept=".ttf,.woff,.woff2,.otf">
                        <p class="text-xs text-gray-500 mt-1">Upload a custom font file. Overrides the Dropdown Font Family.</p>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="bg_type">
                            Background Type
                        </label>
                        <select class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="bg_type" name="bg_type" required>
                            <option value="color" {{ (old('bg_type', $setting->bg_type ?? 'color') == 'color') ? 'selected' : '' }}>Solid Color</option>
                            <option value="image" {{ (old('bg_type', $setting->bg_type ?? 'color') == 'image') ? 'selected' : '' }}>Image URL</option>
                        </select>
                    </div>

                    <div class="mb-6">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="bg_value">
                            Background Value (Hex or URL)
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="bg_value" type="text" name="bg_value" value="{{ old('bg_value', $setting->bg_value ?? '#000000') }}">
                        <p class="text-xs text-gray-500 mt-1 mb-4">For colors, use hex codes like #1a202c. For images, enter the full URL.</p>

                        <label class="block text-gray-700 text-sm font-bold mb-2" for="bg_image">
                            Or Upload Local Image
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="bg_image" type="file" name="bg_image" accept="image/*">
                        <p class="text-xs text-gray-500 mt-1">Uploading a file will override the Background Value above.</p>
                    </div>

                    <div class="flex items-center justify-end">
                        <button class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline transition duration-150" type="submit">
                            Save Settings & Broadcast
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script type="module">
        document.addEventListener('DOMContentLoaded', () => {
            const tbody = document.getElementById('messages-tbody');

            // Handle AJAX Form Submissions (Event Delegation for dynamic rows)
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
                                            <td colspan="3" class="px-6 py-4 whitespace-nowrap text-sm text-center text-gray-500">
                                                No pending messages.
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

            // Listen for newly submitted messages
            const checkEcho = setInterval(() => {
                if (window.Echo) {
                    clearInterval(checkEcho);
                    window.Echo.channel('admin-channel')
                        .listen('MessageSubmitted', (e) => {
                            const msg = e.message;
                            
                            // Remove "no messages" row if it exists
                            const noMsgRow = document.getElementById('no-messages-row');
                            if (noMsgRow) noMsgRow.remove();

                            // Create new row
                            const tr = document.createElement('tr');
                            tr.id = `message-row-${msg.id}`;
                            tr.className = 'bg-yellow-50 transition-colors duration-500'; // Highlight new/updated rows
                            tr.innerHTML = `
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">#${msg.id}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-indigo-600">${msg.sender_name || 'Anonymous'}</td>
                                <td class="px-6 py-4 text-sm text-gray-900">${msg.content}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium flex justify-end gap-2">
                                    <form action="/admin/messages/${msg.id}/approve" method="POST" class="approve-form">
                                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-1 px-3 rounded focus:outline-none focus:shadow-outline transition duration-150">
                                            Approve
                                        </button>
                                    </form>
                                    <form action="/admin/message/${msg.id}/reject" method="POST" class="reject-form">
                                        <button type="submit" class="bg-red-500 hover:bg-red-600 text-white font-bold py-1 px-3 rounded focus:outline-none focus:shadow-outline transition duration-150">
                                            Reject
                                        </button>
                                    </form>
                                </td>
                            `;
                            
                            // If row already exists (session update), remove old one first
                            const existingRow = document.getElementById(`message-row-${msg.id}`);
                            if (existingRow) existingRow.remove();
                            
                            // Prepend row
                            tbody.insertBefore(tr, tbody.firstChild);

                            // Fade out highlight
                            setTimeout(() => {
                                tr.classList.remove('bg-yellow-50');
                            }, 2000);
                        });
                }
            }, 100);
        });
    </script>
</body>
</html>
