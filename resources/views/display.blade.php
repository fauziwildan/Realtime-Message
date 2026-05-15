<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danmaku Display</title>
    <!-- Tailwind via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style id="dynamic-font-style">
        @if(!empty($setting->custom_font_path))
            @font-face {
                font-family: 'CustomAdminFont';
                src: url('/storage/{{ $setting->custom_font_path }}');
            }
        @endif
    </style>
    <style>
        /* Essential reset to ensure no scrollbars on the display */
        body, html {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            background-color: #000; /* Fallback */
            display: flex;
            justify-content: center;
            align-items: center;
        }

        #danmaku-stage {
            position: relative;
            container-type: size;
            container-name: led;
            overflow: hidden;
            flex-shrink: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            /* width, height, and background are managed via JS/Inline */
        }

        .qr-wrapper {
            position: absolute;
            bottom: 0;
            right: 0;
            z-index: 100;
            padding: 1cqw;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .qr-text {
            color: #fff;
            font-weight: bold;
            font-size: clamp(1rem, 2cqw, 4rem);
            text-align: center;
            -webkit-text-stroke: 1px black;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.8);
        }

        .qr-code-svg {
            width: {{ $setting->qr_size ?? 150 }}px;
            height: {{ $setting->qr_size ?? 150 }}px;
            background: transparent;
            padding: 0;
            transition: all 0.3s ease;
        }
        
        .qr-code-svg svg {
            width: 100%;
            height: 100%;
        }

        /* Orb Style Danmaku */
        .balloon-wrapper {
            position: absolute;
            white-space: nowrap;
            will-change: transform, left;
        }

        .balloon-inner {
            background: radial-gradient(circle at 30% 30%, rgba(255, 255, 255, 0.4) 0%, rgba(255, 255, 255, 0.05) 40%, transparent 70%);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            border-radius: 50%; /* CRITICAL: Perfect Circle */
            aspect-ratio: 1 / 1; /* CRITICAL: Maintain perfect 1:1 ratio */
            width: max-content; /* Grow based on text length */
            max-width: 12vw; /* Smaller maximum orb size */
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: inset 0 0 20px rgba(255, 255, 255, 0.4), inset 10px 0 40px rgba(255, 0, 255, 0.15), inset -10px 0 40px rgba(0, 255, 255, 0.15), 0 10px 20px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.6);
            padding: 1rem; /* Small padding */
            animation: bobUpDown 4s ease-in-out infinite;
        }

        .balloon-text-container {
            max-width: 75%; /* Keep text safely away from the curved edges */
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

        .balloon-name {
            font-weight: 900;
            text-transform: uppercase;
            color: #3b82f6;
            text-shadow: 0 2px 4px rgba(0,0,0,0.4);
            font-size: clamp(0.7rem, 0.8vw, 1.2rem);
            margin-bottom: 2px;
            width: 100%;
            white-space: normal;
        }

        .balloon-text {
            color: #ffffff; /* Readability against dark nebula */
            font-weight: bold;
            text-shadow: 0 2px 4px rgba(0,0,0,0.4);
            font-size: clamp(0.9rem, 1.1vw, 1.8rem);
            white-space: normal;
            word-break: break-word;
            width: 100%;
        }

        /* Animation & States */
        @keyframes slideRight {
            from { left: -30vw; } /* Start safely off-screen for any orb size */
            to { left: 100vw; }
        }

        @keyframes bobUpDown {
            0% { transform: translateY(0); }
            50% { transform: translateY(-30px); }
            100% { transform: translateY(0); }
        }

        .danmaku-new.balloon-wrapper, .danmaku-normal.balloon-wrapper {
            z-index: 50;
            opacity: 1;
        }

        .danmaku-faded.balloon-wrapper {
            z-index: 10;
            opacity: 0.45 !important; /* Dimmed but visible */
            transform: scale(0.75); /* Visually shrinks the bubble for depth */
        }
    </style>
</head>
<body>

    @php
        $bgImage = $setting->bg_type === 'image' ? "url('{$setting->bg_value}')" : 'none';
        $bgColor = $setting->bg_type === 'color' ? $setting->bg_value : 'transparent';
    @endphp

    <div id="app-viewport" class="w-screen h-screen overflow-hidden flex items-center justify-center relative" style="background-image: {{ $bgImage }}; background-color: {{ $bgColor }}; background-size: cover; background-position: center;">
        
        <!-- Inner Stage: Resolution Aware -->
        <div id="danmaku-stage" style="width: {{ $setting->screen_width ?? 1920 }}px; height: {{ $setting->screen_height ?? 1080 }}px; max-width: 100%; max-height: 100%; font-family: {{ !empty($setting->custom_font_path) ? "'CustomAdminFont', sans-serif" : ($setting->font_family ?? 'sans-serif') }};">
            <!-- Messages spawn here -->
        </div>

        <!-- QR Code: Pinned to absolute browser corner -->
        <div id="qr-wrapper" class="qr-wrapper">
            <div id="qr-code-container" class="qr-code-svg">
                {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(300)->margin(0)->backgroundColor(255, 255, 255, 0)->color(255, 255, 255)->generate(url('/submit')) !!}
            </div>
        </div>
    </div>

    <script type="module">
        document.addEventListener('DOMContentLoaded', () => {
            const viewport = document.getElementById('app-viewport');
            const stage = document.getElementById('danmaku-stage');
            let messages = {!! json_encode($approvedMessages) !!};
            let currentSettings = {!! json_encode($setting) !!};

            const BUBBLE_HEIGHT = 220; // Estimated max height for safety calculations
            let messageQueue = [];
            let activeSpawns = [];

            // FIFO Queue Manager Loop - Batch processing for high density
            setInterval(() => {
                let spawnsThisTick = 0;
                // Attempt to spawn up to 3 bubbles per tick if space allows
                while (messageQueue.length > 0 && spawnsThisTick < 3) {
                    const success = processSpawnQueue();
                    if (!success) break; // If no safe spot found, stop processing this tick
                    spawnsThisTick++;
                }
            }, 200);

            // Cleanup active spawns array to prevent memory leaks
            setInterval(() => {
                const now = Date.now();
                activeSpawns = activeSpawns.filter(s => now - s.spawnTime < 5000); // 5s is plenty to clear the text-safe zone
            }, 2000);

            function queueMessage(msgObj) {
                messageQueue.push(msgObj);
            }

            // Initial Spawn of persisted messages
            messages.forEach(msg => {
                msg.loopCount = 0;
                msg.isNew = false;
                queueMessage(msg);
            });

            function processSpawnQueue() {
                const msgObj = messageQueue[0]; // Peek at front of queue
                const stageHeight = currentSettings.screen_height || 1080;
                const maxTop = Math.max(0, stageHeight - BUBBLE_HEIGHT);

                let isSafe = false;
                let chosenTop = 0;

                // Determine Layer
                const isForeground = msgObj.isNew || msgObj.loopCount <= 2;

                // Flocking Speed (Slight Variance)
                const minSpd = currentSettings.speed_min || 15;
                const maxSpd = currentSettings.speed_max || 19;
                const duration = Math.random() * (maxSpd - minSpd) + minSpd;

                // Soft Collision Detection (Organic Dense Swarm)
                for (let i = 0; i < 10; i++) {
                    chosenTop = Math.random() * maxTop;
                    const bubbleCenterY = chosenTop + (BUBBLE_HEIGHT / 2);

                    isSafe = activeSpawns.every(spawn => {
                        // Check vertical center distance. If they are closer than BUBBLE_HEIGHT * 0.7, their edges overlap.
                        const verticalDistance = Math.abs(bubbleCenterY - spawn.centerY);
                        const overlapsVertically = verticalDistance < (BUBBLE_HEIGHT * 0.7);

                        if (overlapsVertically) {
                            const timePassed = Date.now() - spawn.spawnTime;
                            if (timePassed < 1800) { // 1.8s allows edge overlap but text remains safely separated
                                return false; // Unsafe spot
                            }
                        }
                        return true; // Safe from this spawn
                    });

                    if (isSafe) break; // Found a good spot!
                }

                if (!isSafe) {
                    return false; // Abort this tick, message waits at front of queue
                }

                // It's safe! Remove from queue and record spawn
                messageQueue.shift();
                activeSpawns.push({
                    centerY: chosenTop + (BUBBLE_HEIGHT / 2),
                    spawnTime: Date.now(),
                    duration: duration
                });

                spawnBubbleToDOM(msgObj, chosenTop, duration, isForeground);
                return true;
            }

            function spawnBubbleToDOM(msgObj, topPosition, duration, isForeground) {
                const wrapper = document.createElement('div');
                wrapper.className = 'balloon-wrapper';
                
                const inner = document.createElement('div');
                inner.className = 'balloon-inner';

                const textContainer = document.createElement('div');
                textContainer.className = 'balloon-text-container';
                
                textContainer.innerHTML = `
                    <div class="balloon-name">${msgObj.sender_name || 'Guest'}</div>
                    <div class="balloon-text">${msgObj.content}</div>
                `;

                inner.appendChild(textContainer);
                wrapper.appendChild(inner);

                wrapper.style.top = `${topPosition}px`;

                // Apply Strict Depth Layers
                if (msgObj.isNew) {
                    wrapper.classList.add('danmaku-new');
                    wrapper.style.zIndex = Math.floor(Math.random() * 81) + 20; // Foreground
                } else if (!isForeground) {
                    wrapper.classList.add('danmaku-faded');
                    wrapper.style.zIndex = Math.floor(Math.random() * 10) + 1; // Background Depth
                } else {
                    wrapper.classList.add('danmaku-normal');
                    wrapper.style.zIndex = Math.floor(Math.random() * 81) + 20; // Foreground
                }

                wrapper.style.animation = `slideRight ${duration}s linear forwards`;

                // Looping/Respawning Logic (Finish Before Delete)
                wrapper.addEventListener('animationend', () => {
                    const createdAt = new Date(msgObj.created_at).getTime();
                    const ageInMinutes = (Date.now() - createdAt) / 60000;
                    const limit = currentSettings.auto_delete_minutes || 30;

                    if (ageInMinutes >= limit) {
                        // Lifecycle End
                        wrapper.remove();
                        console.log(`Message #${msgObj.id} expired (${Math.round(ageInMinutes)} mins). Final journey complete.`);
                        
                        // Passive Database Cleanup
                        fetch(`/admin/message/${msgObj.id}/delete`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            }
                        }).catch(err => console.error("Error marking message deleted:", err));
                    } else {
                        // Continue Looping
                        wrapper.remove();
                        msgObj.isNew = false;
                        msgObj.loopCount++;
                        
                        // Push back into the queue for natural respawn
                        queueMessage(msgObj);
                    }
                });

                stage.appendChild(wrapper);
            }

            // Fallback interval to ensure window.Echo is loaded via Vite
            const checkEcho = setInterval(() => {
                if (window.Echo) {
                    clearInterval(checkEcho);
                    initListeners();
                }
            }, 100);

            function initListeners() {
                const echoChannel = window.Echo.channel('event-channel');

                // Listen to new approved messages
                echoChannel.listen('.MessageApproved', (e) => {
                    if (e.message.status === 'deleted') return;

                    const msgObj = {
                        id: e.message.id,
                        content: e.message.content,
                        sender_name: e.message.sender_name,
                        created_at: e.message.created_at,
                        loopCount: 0,
                        isNew: true
                    };
                    messages.push(msgObj);
                    
                    // Queue for processing instead of instant spawn
                    queueMessage(msgObj);
                });

                // Listen for Purge All event
                echoChannel.listen('.MessagesCleared', (e) => {
                    messages = []; 
                    messageQueue = []; // Clear active queue
                    activeSpawns = []; // Clear collision map
                    document.querySelectorAll('.balloon-wrapper').forEach(el => el.remove());
                });

                // Listen to Display Settings updates
                echoChannel.listen('.DisplaySettingsUpdated', (e) => {
                    const setting = e.setting;
                    currentSettings = setting;
                    
                    // Update Stage Resolution
                    stage.style.width = `${setting.screen_width}px`;
                    stage.style.height = `${setting.screen_height}px`;

                    // Custom Font Handling
                    if (setting.custom_font_path) {
                        const fontUrl = '/storage/' + setting.custom_font_path;
                        document.getElementById('dynamic-font-style').innerHTML = `@font-face { font-family: 'CustomAdminFont'; src: url('${fontUrl}'); }`;
                        stage.style.fontFamily = "'CustomAdminFont', sans-serif";
                    } else {
                        document.getElementById('dynamic-font-style').innerHTML = "";
                        stage.style.fontFamily = setting.font_family; // Fallback to dropdown
                    }
                    
                    // Update QR Size
                    const qrContainer = document.getElementById('qr-code-container');
                    if (qrContainer && setting.qr_size) {
                        qrContainer.style.width = setting.qr_size + 'px';
                        qrContainer.style.height = setting.qr_size + 'px';
                    }
                    
                    // Update Viewport Background
                    if (setting.bg_type === 'image') {
                        viewport.style.backgroundImage = `url('${setting.bg_value}')`;
                        viewport.style.backgroundSize = "cover";
                        viewport.style.backgroundPosition = "center";
                        viewport.style.backgroundColor = "transparent";
                    } else {
                        viewport.style.backgroundColor = setting.bg_value;
                        viewport.style.backgroundImage = "none";
                    }
                    console.log("Settings updated:", setting);
                });
            }
        });
    </script>
</body>
</html>
