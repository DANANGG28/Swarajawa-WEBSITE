@extends('layouts.kuis-wicara', ['judul' => 'Tutor Suara Bahasa Jawa — Si Swara'])

@section('konten')
<div class="w-full max-w-xl mx-auto flex flex-col gap-4 relative" id="voice-tutor-container">
    <!-- Panggung Utama AI Voice Tutor (Single Unified Container) -->
    <div id="ai-stage-container"
        class="bg-white rounded-3xl p-5 sm:p-7 border border-gray-200 shadow-sm flex flex-col items-center justify-between gap-5 relative overflow-hidden select-none transition-all duration-200">
        
        <!-- Center Mascot Stage: Maskot Kapsul Oval Interaktif (Sekaligus Tombol Mic Utama) -->
        <div class="flex flex-col items-center justify-center w-full py-2">
            <div id="mascot-interactive-btn" role="button" tabindex="0" aria-label="Ketuk Si Swara untuk bicara atau berhenti"
                class="relative w-[180px] h-[210px] flex items-center justify-center cursor-pointer group focus:outline-none rounded-full">
                
                <!-- Cincin Gelombang Audio Konsentris di Belakang Kapsul -->
                <svg id="pulse-rings" class="absolute inset-0 w-full h-full pointer-events-none transition-opacity duration-300 opacity-0" viewBox="0 0 180 210">
                    <circle id="pulse-r1" cx="90" cy="105" r="62" fill="none" stroke="#A79BFF" stroke-width="2.5" opacity="0.4" />
                    <circle id="pulse-r2" cx="90" cy="105" r="74" fill="none" stroke="#7B6CF0" stroke-width="2" opacity="0.25" />
                    <circle id="pulse-r3" cx="90" cy="105" r="86" fill="none" stroke="#6C5CE8" stroke-width="1.5" opacity="0.15" />
                </svg>

                <!-- Maskot Kapsul Vektor "Si Swara" -->
                <svg id="mascot-svg" class="relative z-10 w-[140px] h-[190px] drop-shadow-md transition-transform duration-200 group-hover:scale-[1.03]" viewBox="0 0 140 190">
                    <defs>
                        <linearGradient id="pill-body-grad" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#FFFFFF" />
                            <stop offset="60%" stop-color="#F5F2FF" />
                            <stop offset="100%" stop-color="#E9E2FE" />
                        </linearGradient>
                    </defs>

                    <!-- Badan Kapsul Utama -->
                    <rect id="pill-rect-border" x="10" y="10" width="120" height="168" rx="60" fill="url(#pill-body-grad)" stroke="#A79BFF" stroke-width="2.5" class="transition-colors duration-200" />

                    <!-- Aksen Blangkon / Motif Tradisional Jawa ing Kepala Kapsul -->
                    <path d="M 32 32 Q 70 24 108 32 L 104 38 Q 70 30 36 38 Z" fill="#5443C9" opacity="0.22" />

                    <!-- Pipi Merona (Blush) -->
                    <circle id="blush-left" cx="34" cy="102" r="7.5" fill="#F08CA0" opacity="0.4" />
                    <circle id="blush-right" cx="106" cy="102" r="7.5" fill="#F08CA0" opacity="0.4" />

                    <!-- Mata Kiwa & Tengen (Gaze Tracking & Blink) -->
                    <g id="eyes-group">
                        <!-- Mata Kiwa -->
                        <g id="eye-left-container" transform="translate(48, 88)">
                            <ellipse id="eye-left-pupil" cx="0" cy="0" rx="7.5" ry="11.5" fill="#1E1E2A" />
                            <circle id="eye-left-shine" cx="-2.5" cy="-3.5" r="2.4" fill="#FFFFFF" />
                            <path id="eye-left-happy" d="M -8 3 Q 0 -6 8 3" fill="none" stroke="#1E1E2A" stroke-width="3" stroke-linecap="round" class="hidden" />
                        </g>
                        <!-- Mata Tengen -->
                        <g id="eye-right-container" transform="translate(92, 88)">
                            <ellipse id="eye-right-pupil" cx="0" cy="0" rx="7.5" ry="11.5" fill="#1E1E2A" />
                            <circle id="eye-right-shine" cx="-2.5" cy="-3.5" r="2.4" fill="#FFFFFF" />
                            <path id="eye-right-happy" d="M -8 3 Q 0 -6 8 3" fill="none" stroke="#1E1E2A" stroke-width="3" stroke-linecap="round" class="hidden" />
                        </g>
                    </g>

                    <!-- Alis (Munggah nalika mikir / curious) -->
                    <g id="eyebrows-group" opacity="0">
                        <line x1="41" y1="73" x2="55" y2="74" stroke="#1E1E2A" stroke-width="2.2" stroke-linecap="round" />
                        <path d="M 85 75 Q 92 68 100 72" fill="none" stroke="#1E1E2A" stroke-width="2.2" stroke-linecap="round" />
                    </g>

                    <!-- Mulut (Lip-Sync Real-Time) -->
                    <g id="mouth-group" transform="translate(70, 118)">
                        <!-- Mulut Biasa / Senyum Lembut -->
                        <path id="mouth-neutral" d="M -8 -1 Q 0 6 8 -1" fill="none" stroke="#1E1E2A" stroke-width="2.6" stroke-linecap="round" />

                        <!-- Mulut Terbuka Happy -->
                        <path id="mouth-happy" d="M -9 -2 Q 0 10 9 -2 Z" fill="#2D1B4E" class="hidden" />
                        <circle id="mouth-tongue" cx="0" cy="4" r="3.8" fill="#F08CA0" class="hidden" />

                        <!-- Mulut LipSync Terbuka Dinamis -->
                        <rect id="mouth-talking" x="-7" y="-3" width="14" height="6" rx="3" fill="#2D1B4E" class="hidden" />
                    </g>
                </svg>
            </div>

            <!-- Badge Petunjuk Mic (Interaktif) -->
            <div id="mascot-mic-badge" class="mt-2.5 inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-primary-50 text-primary-700 border border-primary-200/80 transition-all duration-200">
                <span id="mascot-mic-icon" class="material-symbols-outlined text-[18px]">mic</span>
                <span id="mascot-mic-label" class="font-heading text-xs sm:text-sm font-bold">Ketuk Si Swara untuk bicara</span>
            </div>
        </div>

        <!-- Wadah Subtitle AI (Hanya Muncul Saat AI Berbicara & Ditempatkan di Container AI Ini) -->
        <div id="ai-subtitle-container" class="w-full hidden transition-all duration-200 animate-in fade-in zoom-in-95">
            <div class="w-full p-4 rounded-2xl bg-surface-container-low border border-primary-200/80 text-black-900 shadow-2xs flex items-start gap-3">
                <div class="w-7 h-7 rounded-full bg-primary-600 text-white flex items-center justify-center shrink-0 font-bold text-xs mt-0.5">
                    S
                </div>
                <div class="flex-1 min-w-0">
                    <p id="ai-subtitle-text" class="font-body text-xs sm:text-sm text-black-900 leading-relaxed"></p>
                    <span id="ai-subtitle-cursor" class="inline-block w-1.5 h-3.5 bg-primary-600 animate-pulse align-middle ml-0.5"></span>
                </div>
                <button id="btn-replay-subtitle" type="button" title="Putar ulang audio"
                    class="shrink-0 p-1.5 rounded-xl bg-white hover:bg-primary-50 text-primary-700 border border-primary-200/60 shadow-2xs transition-all active:scale-95 hidden">
                    <span class="material-symbols-outlined text-[16px]">volume_up</span>
                </button>
            </div>
        </div>

    </div>
</div>

@endsection

@push('skrip')
<script>
(function() {
    // 1. Elemen Panggung & Maskot
    const mascotBtn = document.getElementById('mascot-interactive-btn');
    const mascotSvg = document.getElementById('mascot-svg');
    const pillRectBorder = document.getElementById('pill-rect-border');
    const eyeLeftPupil = document.getElementById('eye-left-pupil');
    const eyeRightPupil = document.getElementById('eye-right-pupil');
    const eyeLeftShine = document.getElementById('eye-left-shine');
    const eyeRightShine = document.getElementById('eye-right-shine');
    const eyeLeftHappy = document.getElementById('eye-left-happy');
    const eyeRightHappy = document.getElementById('eye-right-happy');
    const eyebrowsGroup = document.getElementById('eyebrows-group');
    const mouthNeutral = document.getElementById('mouth-neutral');
    const mouthHappy = document.getElementById('mouth-happy');
    const mouthTongue = document.getElementById('mouth-tongue');
    const mouthTalking = document.getElementById('mouth-talking');
    const pulseRings = document.getElementById('pulse-rings');

    const mascotMicBadge = document.getElementById('mascot-mic-badge');
    const mascotMicIcon = document.getElementById('mascot-mic-icon');
    const mascotMicLabel = document.getElementById('mascot-mic-label');

    // Subtitle Container ing Jeroning Container AI
    const aiSubtitleContainer = document.getElementById('ai-subtitle-container');
    const aiSubtitleText = document.getElementById('ai-subtitle-text');
    const aiSubtitleCursor = document.getElementById('ai-subtitle-cursor');
    const btnReplaySubtitle = document.getElementById('btn-replay-subtitle');


    // 2. State Aplikasi
    let isRecording = false;
    let isProcessing = false;
    let isAiSpeaking = false;

    let mediaRecorder = null;
    let audioChunks = [];

    const conversationHistory = [];

    let currentAudioPlayer = null;
    let lastSpokenAudio = { base64: null, url: null };

    // 3. Interactive Spring Gaze Tracking
    let targetGazeX = 0, targetGazeY = 0;
    let currentGazeX = 0, currentGazeY = 0;

    window.addEventListener('mousemove', (e) => {
        if (!mascotSvg) return;
        const rect = mascotSvg.getBoundingClientRect();
        const centerX = rect.left + rect.width / 2;
        const centerY = rect.top + rect.height * 0.46;

        targetGazeX = Math.max(-10, Math.min(10, (e.clientX - centerX) * 0.08));
        targetGazeY = Math.max(-7, Math.min(7, (e.clientY - centerY) * 0.08));
    });

    function animateGaze() {
        currentGazeX += (targetGazeX - currentGazeX) * 0.25;
        currentGazeY += (targetGazeY - currentGazeY) * 0.25;

        if (eyeLeftPupil && eyeRightPupil) {
            eyeLeftPupil.setAttribute('cx', currentGazeX);
            eyeLeftPupil.setAttribute('cy', currentGazeY);
            eyeRightPupil.setAttribute('cx', currentGazeX);
            eyeRightPupil.setAttribute('cy', currentGazeY);

            eyeLeftShine.setAttribute('cx', currentGazeX - 2.5);
            eyeLeftShine.setAttribute('cy', currentGazeY - 3.5);
            eyeRightShine.setAttribute('cx', currentGazeX - 2.5);
            eyeRightShine.setAttribute('cy', currentGazeY - 3.5);
        }
        requestAnimationFrame(animateGaze);
    }
    requestAnimationFrame(animateGaze);

    // 4. Natural Eye Blinking Cycle (Saben 3.6s)
    setInterval(() => {
        if (isAiSpeaking) return;
        const eyes = document.getElementById('eyes-group');
        if (!eyes) return;
        eyes.style.transformOrigin = '70px 88px';
        eyes.style.transition = 'transform 0.12s ease-in-out';
        eyes.style.transform = 'scaleY(0.1)';
        setTimeout(() => {
            eyes.style.transform = 'scaleY(1)';
        }, 130);
    }, 3600);

    // 5. Mascot Mood Switcher
    function setMascotMood(mood) {
        eyeLeftPupil.classList.remove('hidden');
        eyeRightPupil.classList.remove('hidden');
        eyeLeftShine.classList.remove('hidden');
        eyeRightShine.classList.remove('hidden');
        eyeLeftHappy.classList.add('hidden');
        eyeRightHappy.classList.add('hidden');
        eyebrowsGroup.setAttribute('opacity', '0');

        mouthNeutral.classList.add('hidden');
        mouthHappy.classList.add('hidden');
        mouthTongue.classList.add('hidden');
        mouthTalking.classList.add('hidden');

        if (mood === 'happy' || mood === 'excited') {
            eyeLeftPupil.classList.add('hidden');
            eyeRightPupil.classList.add('hidden');
            eyeLeftShine.classList.add('hidden');
            eyeRightShine.classList.add('hidden');
            eyeLeftHappy.classList.remove('hidden');
            eyeRightHappy.classList.remove('hidden');
            mouthHappy.classList.remove('hidden');
            mouthTongue.classList.remove('hidden');
        } else if (mood === 'thinking') {
            eyebrowsGroup.setAttribute('opacity', '1');
            targetGazeX = 7;
            targetGazeY = -6;
            mouthNeutral.classList.remove('hidden');
        } else if (mood === 'speaking') {
            mouthTalking.classList.remove('hidden');
        } else {
            mouthNeutral.classList.remove('hidden');
        }
    }

    // 6. Dynamic Mouth Lip-Sync during Audio Playback
    let lipSyncRaf = null;
    function startLipSync() {
        setMascotMood('speaking');
        pulseRings.style.opacity = '1';

        function step(timestamp) {
            if (!isAiSpeaking) return;
            const progress = (Math.sin(timestamp / 75) + 1) / 2; // 0..1
            const h = 4 + progress * 14;
            const w = 12 + progress * 8;
            mouthTalking.setAttribute('height', h);
            mouthTalking.setAttribute('width', w);
            mouthTalking.setAttribute('x', -w / 2);
            mouthTalking.setAttribute('y', -h / 2);
            lipSyncRaf = requestAnimationFrame(step);
        }
        lipSyncRaf = requestAnimationFrame(step);
    }

    function stopLipSync() {
        if (lipSyncRaf) cancelAnimationFrame(lipSyncRaf);
        pulseRings.style.opacity = '0';
        mouthTalking.classList.add('hidden');
        setMascotMood('happy');
    }

    // 7. Streaming Subtitle Berjalan Bareng dengan Audio AI
    function streamSubtitleWithAudio(audio, fullText, onComplete) {
        aiSubtitleContainer.classList.remove('hidden');
        btnReplaySubtitle.classList.add('hidden');
        aiSubtitleCursor.classList.remove('hidden');
        aiSubtitleText.textContent = '';

        const words = fullText.trim().split(/\s+/);
        let isDone = false;

        function updateProgress() {
            if (isDone) return;

            const duration = audio.duration;
            const current = audio.currentTime;

            if (duration && duration > 0 && !isNaN(duration)) {
                const ratio = Math.min(1.0, current / duration);
                const count = Math.min(words.length, Math.floor(ratio * words.length) + 1);
                aiSubtitleText.textContent = words.slice(0, count).join(' ');
            } else {
                const cur = aiSubtitleText.textContent.trim().split(/\s+/).filter(Boolean).length;
                if (cur < words.length) {
                    aiSubtitleText.textContent = words.slice(0, cur + 1).join(' ');
                }
            }

            if (audio.ended || (duration && current >= duration - 0.05)) {
                isDone = true;
                aiSubtitleText.textContent = fullText;
                aiSubtitleCursor.classList.add('hidden');
                btnReplaySubtitle.classList.remove('hidden');
                if (onComplete) onComplete();
                return;
            }

            requestAnimationFrame(updateProgress);
        }

        requestAnimationFrame(updateProgress);

        audio.addEventListener('ended', () => {
            if (!isDone) {
                isDone = true;
                aiSubtitleText.textContent = fullText;
                aiSubtitleCursor.classList.add('hidden');
                btnReplaySubtitle.classList.remove('hidden');
                if (onComplete) onComplete();
            }
        }, { once: true });
    }

    // 8. Putar Audio AI (Ardi untuk Koreksi, Dimas untuk Pelafalan)
    function playAudio(audioBase64, audioUrl, fullText = null) {
        if (currentAudioPlayer) {
            currentAudioPlayer.pause();
            currentAudioPlayer = null;
        }

        lastSpokenAudio = { base64: audioBase64, url: audioUrl };

        let audioSrc = null;
        if (audioBase64 && audioBase64.length > 50) {
            audioSrc = 'data:audio/mpeg;base64,' + audioBase64;
        } else if (audioUrl) {
            audioSrc = audioUrl;
        }

        if (!audioSrc) {
            if (fullText) {
                aiSubtitleContainer.classList.remove('hidden');
                aiSubtitleText.textContent = fullText;
                aiSubtitleCursor.classList.add('hidden');
            }
            return;
        }

        const audio = new Audio(audioSrc);
        currentAudioPlayer = audio;
        isAiSpeaking = true;
        mascotMicIcon.textContent = 'volume_up';
        startLipSync();

        if (fullText) {
            streamSubtitleWithAudio(audio, fullText, () => onAiAudioComplete());
        } else {
            audio.onended = () => onAiAudioComplete();
        }

        audio.onerror = () => onAiAudioComplete();
        audio.play().catch(() => onAiAudioComplete());
    }

    function onAiAudioComplete() {
        isAiSpeaking = false;
        stopLipSync();
        mascotMicLabel.textContent = 'Ketuk Si Swara untuk bicara';
        mascotMicIcon.textContent = 'mic';

    }

    // 9. Perekaman Suara (Dipicu Tombol Maskot)
    // Sesuai permintaan: Saat mic diklik, subtitle sebelumnya langsung MENGHILANG!
    async function startRecording() {
        if (isRecording || isProcessing || isAiSpeaking) return;

        // Hilangkan subtitle sebelumnya ketika tombol mic diklik
        aiSubtitleContainer.classList.add('hidden');
        aiSubtitleText.textContent = '';
        if (currentAudioPlayer) {
            currentAudioPlayer.pause();
            currentAudioPlayer = null;
        }
        isAiSpeaking = false;
        stopLipSync();

        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            audioChunks = [];

            const mimeType = MediaRecorder.isTypeSupported('audio/webm;codecs=opus') ? 'audio/webm;codecs=opus' : '';
            mediaRecorder = mimeType ? new MediaRecorder(stream, { mimeType }) : new MediaRecorder(stream);

            mediaRecorder.ondataavailable = (e) => {
                if (e.data && e.data.size > 0) audioChunks.push(e.data);
            };

            mediaRecorder.onstop = async () => {
                stream.getTracks().forEach(t => t.stop());
                const audioBlob = new Blob(audioChunks, { type: mediaRecorder.mimeType || 'audio/webm' });
                await submitAudio(audioBlob);
            };

            mediaRecorder.start(100);
            isRecording = true;

            // Efek visual merekam pada maskot
            pulseRings.style.opacity = '1';
            pillRectBorder.setAttribute('stroke', '#EF4444');
            mascotMicBadge.classList.remove('bg-primary-50', 'text-primary-700', 'border-primary-200/80');
            mascotMicBadge.classList.add('bg-red-50', 'text-red-700', 'border-red-200');
            mascotMicIcon.textContent = 'stop_circle';
            mascotMicLabel.textContent = 'Mendengarkan... (Ketuk untuk berhenti)';
            setMascotMood('neutral');

        } catch (err) {
            console.warn('Microphone error:', err);
            mascotMicLabel.textContent = 'Mikrofon tidak diizinkan.';
        }
    }

    function stopRecording() {
        if (!isRecording || !mediaRecorder) return;
        isRecording = false;

        // Reset visual maskot
        pulseRings.style.opacity = '0';
        pillRectBorder.setAttribute('stroke', '#A79BFF');
        mascotMicBadge.classList.remove('bg-red-50', 'text-red-700', 'border-red-200');
        mascotMicBadge.classList.add('bg-primary-50', 'text-primary-700', 'border-primary-200/80');
        mascotMicIcon.textContent = 'hourglass_empty';
        mascotMicLabel.textContent = 'Si Swara sedang memikirkan jawaban...';
        setMascotMood('thinking');

        try {
            mediaRecorder.stop();
        } catch (_) {}
    }

    // 10. Kirim Audio ke Backend Voice Tutor
    async function submitAudio(audioBlob) {
        isProcessing = true;
        setMascotMood('thinking');

        const formData = new FormData();
        if (audioBlob) {
            formData.append('audio', audioBlob, 'recording.webm');
        }

        const historySlice = conversationHistory.slice(-4);
        historySlice.forEach((h, idx) => {
            formData.append(`history[${idx}][role]`, h.role);
            formData.append(`history[${idx}][content]`, h.content);
        });

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch("{{ route('kuis.voice-tutor.interact') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken || '',
                    'Accept': 'application/json',
                },
                body: formData,
            });

            if (!res.ok) throw new Error('Server status ' + res.status);
            const data = await res.json();

            if (data.transkripsi_siswa) {
                conversationHistory.push({ role: 'user', content: data.transkripsi_siswa });
            }

            if (data.balasan_teks) {
                conversationHistory.push({ role: 'assistant', content: data.balasan_teks });
            }

            isProcessing = false;
            setMascotMood(data.expression || 'happy');

            // Putar audio dan tampilkan subtitle yang mengalir bersamaan di container AI
            playAudio(data.audio_base64, data.audio_url, data.balasan_teks);

        } catch (err) {
            console.error('Voice tutor interact error:', err);
            isProcessing = false;
            setMascotMood('neutral');
            mascotMicLabel.textContent = 'Gagal mengirim audio. Silakan coba lagi.';
        }
    }

    // 11. Event Listeners Interaktif
    // Maskot Oval Interaktif berfungsi sebagai Tombol Mic Utama
    mascotBtn.addEventListener('click', () => {
        if (isRecording) {
            stopRecording();
        } else if (!isProcessing && !isAiSpeaking) {
            startRecording();
        }
    });

    mascotBtn.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            mascotBtn.click();
        }
    });

    // Replay subtitle audio
    btnReplaySubtitle.addEventListener('click', () => {
        if (lastSpokenAudio.base64 || lastSpokenAudio.url) {
            playAudio(lastSpokenAudio.base64, lastSpokenAudio.url, aiSubtitleText.textContent);
        }
    });

})();
</script>
@endpush
