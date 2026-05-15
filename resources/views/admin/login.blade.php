<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <!-- Tailwind via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">

    <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-8">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-indigo-600 mb-2">Admin Access</h1>
            <p class="text-gray-500 text-sm">Please enter the event password to proceed.</p>
        </div>

        <!-- Login Form -->
        <form action="{{ url('/admin/login') }}" method="POST" class="flex flex-col gap-4">
            @csrf
            
            <div>
                <label for="password" class="block text-gray-700 text-sm font-bold mb-2">Event Password</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    placeholder="••••••••"
                    class="w-full rounded-xl border border-gray-300 p-4 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition duration-200 @error('password') border-red-500 @enderror"
                    required
                >
                @error('password')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <button 
                type="submit" 
                class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-4 rounded-xl shadow transition duration-200"
            >
                Login to Panel
            </button>
        </form>

        <div class="mt-8 text-center">
            <a href="{{ url('/') }}" class="text-indigo-600 hover:text-indigo-800 text-xs font-medium">← Back to Submission Page</a>
        </div>
    </div>

</body>
</html>
