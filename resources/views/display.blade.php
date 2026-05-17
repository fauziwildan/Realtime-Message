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
        body,
        html {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            background-color: #000;
            /* Fallback */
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
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.8);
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
            backdrop-filter: blur(1px);
            -webkit-backdrop-filter: blur(1px);
            border-radius: 50%;
            /* Perfect Circle */
            aspect-ratio: 1 / 1;
            /* Maintain perfect 1:1 ratio */
            width: 13vw;
            /* Fixed proportional width */
            height: 13vw;
            /* Fixed proportional height */
            min-width: 175px;
            /* Perfect minimum size for small resolutions */
            min-height: 175px;
            max-width: 250px;
            /* Safe boundary for huge resolutions */
            max-height: 250px;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: inset 0 0 20px rgba(255, 255, 255, 0.4), inset 10px 0 40px rgba(255, 0, 255, 0.15), inset -10px 0 40px rgba(0, 255, 255, 0.15), 0 10px 20px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.6);
            padding: 1.5rem;
            /* Perfect inner spacing */
            animation: bobUpDown 4s ease-in-out infinite;
            overflow: hidden;
        }

        .balloon-text-container {
            max-width: 85%;
            /* Keeps text perfectly centered inside the circle safety boundary */
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            width: 100%;
        }

        .balloon-name {
            font-weight: 900;
            text-transform: uppercase;
            color: #3b82f6;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.9), 0 0 6px rgba(0, 0, 0, 0.9);
            font-size: clamp(0.75rem, 0.9vw, 1.1rem);
            margin-bottom: 4px;
            width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .balloon-text {
            color: #ffffff;
            /* Readability against dark nebula */
            font-weight: bold;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.9), 0 0 6px rgba(0, 0, 0, 0.9);
            font-size: clamp(0.85rem, 1.1vw, 1.35rem);
            white-space: normal;
            word-break: break-word;
            width: 100%;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            /* Limit text to exactly 3 lines inside the circular boundary */
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* Animation & States */
        @keyframes slideRight {
            from {
                left: -30vw;
            }

            /* Start safely off-screen for any orb size */
            to {
                left: 100vw;
            }
        }

        @keyframes bobUpDown {
            0% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-30px);
            }

            100% {
                transform: translateY(0);
            }
        }

        .danmaku-new.balloon-wrapper,
        .danmaku-normal.balloon-wrapper {
            z-index: 50;
            opacity: 1;
        }

        .danmaku-faded.balloon-wrapper {
            z-index: 10;
            opacity: 0.45 !important;
            /* Dimmed but visible */
            transform: scale(0.75);
            /* Visually shrinks the bubble for depth */
        }
    </style>
</head>

<body>

    @php
        $bgImage = $setting->bg_type === 'image' ? "url('{$setting->bg_value}')" : 'none';
        $bgColor = $setting->bg_type === 'color' ? $setting->bg_value : 'transparent';
    @endphp

    <div id="app-viewport" class="w-screen h-screen overflow-hidden flex items-center justify-center relative"
        style="background-image: {{ $bgImage }}; background-color: {{ $bgColor }}; background-size: cover; background-position: center;">

        <!-- Inner Stage: Resolution Aware -->
        <div id="danmaku-stage"
            style="width: {{ $setting->screen_width ?? 1920 }}px; height: {{ $setting->screen_height ?? 1080 }}px; max-width: 100%; max-height: 100%; font-family: {{ !empty($setting->custom_font_path) ? "'CustomAdminFont', sans-serif" : ($setting->font_family ?? 'sans-serif') }};">
            <!-- Messages spawn here -->
        </div>

        <!-- QR Code: Pinned to absolute browser corner -->
        <div id="qr-wrapper" class="qr-wrapper">
            <div id="qr-code-container" class="qr-code-svg">
                {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size($setting->qr_size ?? 150)->margin(0)->backgroundColor(255, 255, 255, 0)->color(255, 255, 255)->generate(url('/submit')) !!}
            </div>
        </div>
    </div>

    <script type="module">
        document.addEventListener('DOMContentLoaded', () => {
            const viewport = document.getElementById('app-viewport');
            const stage = document.getElementById('danmaku-stage');
            let messages = {!! json_encode($approvedMessages) !!};
            let currentSettings = {!! json_encode($setting) !!};

            const BUBBLE_HEIGHT = 250; // Max physical height boundary for safety calculations
            let messageQueue = [];
            let activeSpawns = [];

            // FIFO Queue Manager Loop - Staggered release for smooth premium flow
            setInterval(() => {
                if (messageQueue.length > 0) {
                    processSpawnQueue();
                }
            }, 300); // Premium fast release: ticks every 300ms for rich bubble flow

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

                const minTop = 35; // Safe padding to prevent the translateY(-30px) bobbing animation from clipping the top boundary
                const maxTop = Math.max(minTop, stageHeight - BUBBLE_HEIGHT - 15); // Safe padding for bottom boundary

                let isSafe = false;
                let chosenTop = 0;

                // Determine Layer
                const isForeground = msgObj.isNew || msgObj.loopCount <= 2;

                // Read the dynamic speed duration directly from settings, defaulting to 30 seconds if not fetched yet.
                const duration = parseFloat(currentSettings.speed_duration) || 30;

                // Calculate the perfect horizontal safety delay dynamically based on the current duration!
                // Let the target horizontal center-to-center separation be 265px (snug gap for 250px bubble)
                const targetSpacingPx = 265;
                const stageWidth = currentSettings.screen_width || 1920;
                const totalDistancePx = 1.3 * stageWidth; // Matches CSS slideRight from -30vw to 100vw
                const bubbleVelocity = totalDistancePx / duration; // pixels per second
                const horizontalSafetyDelayMs = (targetSpacingPx / bubbleVelocity) * 1000;

                // Soft Collision Detection (Organic Dense Swarm)
                for (let i = 0; i < 10; i++) {
                    chosenTop = Math.random() * (maxTop - minTop) + minTop;
                    const bubbleCenterY = chosenTop + (BUBBLE_HEIGHT / 2);

                    isSafe = activeSpawns.every(spawn => {
                        // Check vertical center distance. If they are closer than BUBBLE_HEIGHT * 0.85, their edges overlap.
                        const verticalDistance = Math.abs(bubbleCenterY - spawn.centerY);
                        const overlapsVertically = verticalDistance < (BUBBLE_HEIGHT * 0.85);

                        if (overlapsVertically) {
                            const timePassed = Date.now() - spawn.spawnTime;
                            if (timePassed < horizontalSafetyDelayMs) { // Dynamically calculated safe delay to prevent overlap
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
                    const limit = parseInt(currentSettings.auto_delete_minutes) || 30;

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