<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Send a Message</title>
    <!-- Tailwind via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body class="bg-gray-50 min-h-screen flex flex-col items-center justify-center p-4">

    <!-- Card Container -->
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 overflow-hidden relative">
        
        <!-- Header -->
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-indigo-600 mb-2">Send a Danmaku</h1>
            <p class="text-gray-500 text-sm">Write something nice. It will be reviewed before appearing on the big screen!</p>
        </div>

        <!-- Form -->
        <form id="messageForm" class="flex flex-col gap-4">
            <div>
                <input 
                    type="text" 
                    id="sender_name" 
                    name="sender_name" 
                    maxlength="20"
                    placeholder="Your Name (max 20 chars)"
                    class="w-full rounded-xl border border-gray-300 p-4 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition duration-200"
                    required
                >
            </div>
            
            <div class="relative">
                <textarea 
                    id="content" 
                    name="content" 
                    rows="3" 
                    maxlength="100"
                    placeholder="Type your message here..."
                    class="w-full rounded-xl border border-gray-300 p-4 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none resize-none transition duration-200"
                    required
                ></textarea>
                <div class="absolute bottom-3 right-3 text-xs text-gray-400">
                    <span id="charCount">0</span>/100
                </div>
            </div>
            
            <button 
                type="submit" 
                id="submitBtn"
                class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-4 rounded-xl shadow transition duration-200 flex justify-center items-center gap-2"
            >
                <span>Send Message</span>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z" />
                </svg>
            </button>
        </form>

    </div>

    <!-- Toast Notification (Hidden by default) -->
    <div id="toast" class="fixed bottom-4 left-1/2 transform -translate-x-1/2 bg-green-500 text-white px-6 py-3 rounded-full shadow-lg text-sm font-medium transition-all duration-300 opacity-0 pointer-events-none translate-y-4">
        Your message is waiting for admin approval!
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('messageForm');
            const textarea = document.getElementById('content');
            const nameInput = document.getElementById('sender_name');
            const charCount = document.getElementById('charCount');
            const submitBtn = document.getElementById('submitBtn');
            const toast = document.getElementById('toast');

            // Character count listener
            textarea.addEventListener('input', () => {
                charCount.textContent = textarea.value.length;
            });

            // Form Submit Listener (AJAX)
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                
                const content = textarea.value.trim();
                const sender_name = nameInput.value.trim();
                if (!content || !sender_name) return;

                // Set loading state
                const originalBtnHtml = submitBtn.innerHTML;
                submitBtn.innerHTML = `
                    <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Sending...</span>
                `;
                submitBtn.disabled = true;

                try {
                    const response = await fetch('{{ route('submit.store') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({ content, sender_name })
                    });

                    const data = await response.json();

                    if (data.success) {
                        // Clear input
                        textarea.value = '';
                        charCount.textContent = '0';
                        
                        // Show toast
                        showToast(data.message);
                    } else {
                        showToast(data.message || 'Something went wrong. Please try again.', true);
                    }
                } catch (error) {
                    showToast('Network error. Please try again.', true);
                } finally {
                    // Reset button state
                    submitBtn.innerHTML = originalBtnHtml;
                    submitBtn.disabled = false;
                }
            });

            function showToast(message, isError = false) {
                toast.textContent = message;
                
                if (isError) {
                    toast.classList.remove('bg-green-500');
                    toast.classList.add('bg-red-500');
                } else {
                    toast.classList.remove('bg-red-500');
                    toast.classList.add('bg-green-500');
                }

                toast.classList.remove('opacity-0', 'translate-y-4');
                toast.classList.add('opacity-100', 'translate-y-0');

                setTimeout(() => {
                    toast.classList.remove('opacity-100', 'translate-y-0');
                    toast.classList.add('opacity-0', 'translate-y-4');
                }, 4000);
            }
        });
    </script>
</body>
</html>
