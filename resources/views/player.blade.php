<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Video Player</title>
    <script src="https://cdn.jsdelivr.net/npm/hls.js@1"></script>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #1a1a2e;
            color: #eee;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            width: 100%;
        }
        h1 {
            margin-bottom: 20px;
            font-weight: 300;
        }
        .player-wrapper {
            background: #000;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 20px;
        }
        video {
            width: 100%;
            display: block;
        }
        .controls {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        button {
            background: #4a4e69;
            color: #fff;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.2s;
        }
        button:hover {
            background: #5a5e79;
        }
        button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .info {
            background: #16213e;
            padding: 15px;
            border-radius: 6px;
            font-family: monospace;
            font-size: 14px;
        }
        .info p {
            margin: 5px 0;
        }
        .error {
            color: #ff6b6b;
        }
        .success {
            color: #51cf66;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Protected Video Streaming</h1>

        @if($video)
            <div class="player-wrapper">
                <video id="video" controls></video>
            </div>

            <div class="controls">
                <button id="startBtn" onclick="startSession()">Start Viewing Session</button>
            </div>

            <div class="info">
                <p>Video: <strong>{{ $video->title }}</strong></p>
                <p>Duration: {{ $video->duration ?? 'N/A' }} seconds</p>
                <p>Segments: {{ $video->segments_count ?? 'N/A' }}</p>
                <p id="sessionInfo"></p>
            </div>

            <script>
                const videoId = '{{ $video->id }}';
                const video = document.getElementById('video');
                const startBtn = document.getElementById('startBtn');
                const sessionInfo = document.getElementById('sessionInfo');
                let hls = null;

                async function startSession() {
                    startBtn.disabled = true;
                    sessionInfo.innerHTML = 'Creating session...';

                    try {
                        const response = await fetch(`/api/videos/${videoId}/session`, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                            }
                        });

                        if (!response.ok) {
                            throw new Error(`HTTP ${response.status}`);
                        }

                        const data = await response.json();
                        sessionInfo.innerHTML = `<span class="success">Session created. Expires: ${data.expires_at}</span>`;

                        loadVideo(data.playlist_url);
                    } catch (error) {
                        sessionInfo.innerHTML = `<span class="error">Error: ${error.message}</span>`;
                        startBtn.disabled = false;
                    }
                }

                function loadVideo(playlistUrl) {
                    if (Hls.isSupported()) {
                        hls = new Hls({
                            debug: false,
                            xhrSetup: function(xhr, url) {
                                xhr.withCredentials = false;
                            }
                        });

                        hls.loadSource(playlistUrl);
                        hls.attachMedia(video);

                        hls.on(Hls.Events.MANIFEST_PARSED, function() {
                            video.play();
                        });

                        hls.on(Hls.Events.ERROR, function(event, data) {
                            if (data.fatal) {
                                sessionInfo.innerHTML = `<span class="error">Playback error: ${data.type}</span>`;
                                startBtn.disabled = false;
                            }
                        });
                    } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                        video.src = playlistUrl;
                        video.addEventListener('loadedmetadata', function() {
                            video.play();
                        });
                    } else {
                        sessionInfo.innerHTML = '<span class="error">HLS not supported in this browser</span>';
                        startBtn.disabled = false;
                    }
                }
            </script>
        @else
            <div class="info">
                <p class="error">No video found. Please run database seeder.</p>
                <p><code>php artisan db:seed</code></p>
            </div>
        @endif
    </div>
</body>
</html>
