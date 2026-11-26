<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Mesin Absensi Fingerprint Solution X105 3D - Tirtafield BioTerminal TF-800</title>
    <meta name="description" content="Tirtafield BioTerminal TF-800 3D LIVE SIMULATOR Solution X105 Standalone Biometric Terminal">

    <link rel="icon" type="image/jpeg" href="{{ asset('images/app.jpg') }}">
    <link rel="shortcut icon" href="{{ asset('images/app.jpg') }}">

    <!-- Google Fonts: Inter & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@500;700;800&family=Playfair+Display:ital,wght@1,600&display=swap" rel="stylesheet">

    <!-- Google Material Symbols Rounded -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                        serifItalic: ['Playfair Display', 'serif'],
                    },
                }
            }
        }
    </script>

    <style>
        * {
            box-sizing: border-box;
            user-select: none;
            -webkit-user-select: none;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at 50% 45%, #181d28 0%, #0d1017 55%, #050608 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #E2E8F0;
            overflow-x: hidden;
            overflow-y: auto;
            perspective: 1500px;
        }

        .material-symbols-rounded {
            font-family: 'Material Symbols Rounded';
            font-weight: 500;
            font-style: normal;
            font-size: 20px;
            display: inline-block;
            line-height: 1;
            text-transform: none;
            letter-spacing: normal;
            word-wrap: normal;
            white-space: nowrap;
            direction: ltr;
        }

        /* 3D Scene Viewport & Machine Container */
        .scene-3d-viewport {
            perspective: 1500px;
            perspective-origin: 50% 50%;
            width: 100%;
            max-width: 760px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            cursor: grab;
        }
        .scene-3d-viewport:active {
            cursor: grabbing;
        }

        /* 3D Rotatable Machine Chassis (Tebal & Kokoh ~90px Depth) */
        .machine-3d-chassis {
            transform-style: preserve-3d;
            transition: transform 0.06s ease-out;
            will-change: transform;
            position: relative;
        }

        /* Front Face (Bezel & Components) - Depth +45px */
        .chassis-front {
            position: relative;
            transform: translateZ(45px);
            background: linear-gradient(145deg, #2c2f38 0%, #1c1d23 50%, #121317 100%);
            border-radius: 28px;
            box-shadow: 
                0 35px 75px rgba(0, 0, 0, 0.95),
                0 15px 30px rgba(0, 0, 0, 0.8),
                inset 0 1px 2px rgba(255, 255, 255, 0.22),
                inset 0 -3px 6px rgba(0, 0, 0, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.08);
            backface-visibility: hidden;
        }

        /* 3D Thick Side Panels (Extrusion 90px Depth) */
        .chassis-side-left {
            position: absolute;
            left: 0;
            top: 14px;
            bottom: 14px;
            width: 90px;
            transform-origin: left center;
            transform: rotateY(-90deg) translateZ(0px) translateX(-45px);
            background: linear-gradient(90deg, #0e1014 0%, #1d1f26 60%, #131419 100%);
            border-radius: 6px;
            border-left: 2px solid rgba(255,255,255,0.08);
            box-shadow: inset 0 0 20px rgba(0,0,0,0.9);
        }

        .chassis-side-right {
            position: absolute;
            right: 0;
            top: 14px;
            bottom: 14px;
            width: 90px;
            transform-origin: right center;
            transform: rotateY(90deg) translateZ(0px) translateX(45px);
            background: linear-gradient(270deg, #0e1014 0%, #1d1f26 60%, #131419 100%);
            border-radius: 6px;
            border-right: 2px solid rgba(255,255,255,0.08);
            box-shadow: inset 0 0 20px rgba(0,0,0,0.9);
        }

        .chassis-side-top {
            position: absolute;
            top: 0;
            left: 14px;
            right: 14px;
            height: 90px;
            transform-origin: center top;
            transform: rotateX(90deg) translateZ(0px) translateY(-45px);
            background: linear-gradient(180deg, #272a33 0%, #101115 100%);
            border-radius: 6px;
            box-shadow: inset 0 0 20px rgba(0,0,0,0.9);
        }

        .chassis-side-bottom {
            position: absolute;
            bottom: 0;
            left: 14px;
            right: 14px;
            height: 90px;
            transform-origin: center bottom;
            transform: rotateX(-90deg) translateZ(0px) translateY(45px);
            background: linear-gradient(0deg, #090a0d 0%, #17181f 100%);
            border-radius: 6px;
            box-shadow: inset 0 0 20px rgba(0,0,0,0.95);
        }

        /* 3D Back Wall Plate - Depth -45px */
        .chassis-back {
            position: absolute;
            inset: 0;
            transform: translateZ(-45px) rotateY(180deg);
            background: #090a0e;
            border-radius: 28px;
            box-shadow: 0 0 45px rgba(0, 0, 0, 0.95);
            border: 2px solid #16171f;
        }

        /* Realistic Floor Drop Shadow that tilts with 3D rotation */
        .machine-3d-shadow {
            position: absolute;
            bottom: -36px;
            width: 88%;
            height: 48px;
            background: radial-gradient(ellipse at center, rgba(0, 0, 0, 0.9) 0%, rgba(0, 0, 0, 0.35) 55%, transparent 75%);
            filter: blur(14px);
            pointer-events: none;
            transition: transform 0.08s ease-out;
            transform-origin: center center;
        }

        /* Keypad Button Styling */
        .keypad-btn {
            position: relative;
            background: linear-gradient(180deg, #2d3037 0%, #1a1c21 70%, #121317 100%);
            border: 1px solid rgba(255, 255, 255, 0.13);
            border-bottom: 2px solid rgba(0, 0, 0, 0.85);
            border-radius: 8px;
            color: #F8FAFC;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 48px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.15);
            transition: all 0.08s ease;
            cursor: pointer;
            outline: none;
        }

        @media (min-width: 640px) {
            .keypad-btn {
                height: 52px;
            }
        }

        .keypad-btn:hover {
            background: linear-gradient(180deg, #373a43 0%, #202228 70%, #15161b 100%);
            border-color: rgba(255, 255, 255, 0.25);
            color: #FFFFFF;
        }

        .keypad-btn:active, .keypad-btn.key-pressed {
            transform: translateY(2px);
            background: linear-gradient(180deg, #141518 0%, #1e2025 100%);
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.8), inset 0 2px 4px rgba(0, 0, 0, 0.6);
            border-color: rgba(255, 255, 255, 0.05);
        }

        /* Optical Scanner Well & Laser Glow */
        .scanner-well {
            background: radial-gradient(ellipse at center, #111317 0%, #0a0b0d 85%);
            box-shadow: inset 0 6px 14px rgba(0, 0, 0, 0.95), inset 0 0 0 1px rgba(255, 255, 255, 0.04);
        }

        .scanner-prism {
            background: radial-gradient(circle at 50% 60%, #00FF88 0%, #00B359 60%, #004D26 100%);
            box-shadow: 0 0 24px rgba(0, 255, 136, 0.6), inset 0 1px 3px rgba(255, 255, 255, 0.8);
            position: relative;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .scanner-prism:hover {
            box-shadow: 0 0 35px rgba(0, 255, 136, 0.9), inset 0 1px 4px rgba(255, 255, 255, 0.95);
            transform: scale(1.02);
        }

        .scanner-prism.scanning {
            box-shadow: 0 0 45px rgba(0, 255, 136, 1.0), inset 0 0 10px #FFFFFF;
            animation: scannerPulse 0.4s infinite alternate ease-in-out;
        }

        .scanner-prism.error-flash {
            background: radial-gradient(circle at 50% 60%, #FF2A4D 0%, #C40026 60%, #660014 100%) !important;
            box-shadow: 0 0 40px rgba(255, 42, 77, 0.9), inset 0 1px 4px rgba(255, 255, 255, 0.8) !important;
        }

        @keyframes scannerPulse {
            0% { filter: brightness(1.0); }
            100% { filter: brightness(1.4); }
        }

        /* Scanning Laser Beam Line */
        .laser-beam {
            position: absolute;
            left: 0;
            right: 0;
            height: 3px;
            background: #FFFFFF;
            box-shadow: 0 0 12px 3px #00FF9D;
            top: -10px;
            opacity: 0;
            pointer-events: none;
        }

        .scanner-prism.scanning .laser-beam {
            opacity: 1;
            animation: laserSweep 1.0s infinite ease-in-out;
        }

        @keyframes laserSweep {
            0% { top: 0%; opacity: 0.9; }
            50% { top: 95%; opacity: 1; }
            100% { top: 0%; opacity: 0.9; }
        }

        /* Screen Glass Reflection */
        .lcd-glass {
            position: relative;
            overflow: hidden;
        }
        .lcd-glass::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(135deg, rgba(255,255,255,0.06) 0%, rgba(255,255,255,0.02) 40%, transparent 60%);
            pointer-events: none;
        }

        /* Custom Scrollbar for LCD Menu */
        .lcd-scrollbar::-webkit-scrollbar {
            width: 4px;
        }
        .lcd-scrollbar::-webkit-scrollbar-track {
            background: rgba(0, 20, 60, 0.6);
        }
        .lcd-scrollbar::-webkit-scrollbar-thumb {
            background: #0088FF;
            border-radius: 4px;
        }
    </style>
</head>
<body class="p-3 sm:p-5 select-none">

    <!-- Minimal Header Controls (Tanpa Section Tambahan) -->
    <div class="fixed top-3 left-3 z-50">
        <a href="{{ auth()->check() ? route('web.dashboard') : route('login') }}" 
           class="inline-flex items-center space-x-1 px-3 py-1.5 rounded-lg bg-black/40 hover:bg-black/70 text-slate-400 hover:text-white backdrop-blur-md border border-white/10 text-xs font-medium transition-all shadow-md">
            <span class="material-symbols-rounded text-sm">arrow_back</span>
            <span class="hidden sm:inline">Portal Absensi</span>
        </a>
    </div>

    <div class="fixed top-3 right-3 z-50 flex items-center space-x-2">
        <!-- Sound Toggle -->
        <button id="btnSoundToggle" onclick="toggleAudio()" 
                class="p-2 rounded-lg bg-black/40 hover:bg-black/70 text-slate-300 hover:text-white backdrop-blur-md border border-white/10 text-xs transition-all shadow-md flex items-center space-x-1"
                title="Aktifkan/Matikan Suara">
            <span id="soundIcon" class="material-symbols-rounded text-base text-emerald-400">volume_up</span>
            <span id="soundText" class="hidden sm:inline text-[11px] font-semibold">Audio ON</span>
        </button>

        <!-- Fullscreen Toggle -->
        <button onclick="toggleFullScreen()" 
                class="p-2 rounded-lg bg-black/40 hover:bg-black/70 text-slate-300 hover:text-white backdrop-blur-md border border-white/10 text-xs transition-all shadow-md flex items-center"
                title="Mode Layar Penuh">
            <span class="material-symbols-rounded text-base">fullscreen</span>
        </button>
    </div>

    <!-- ========================================================================= -->
    <!-- CHASSIS UTAMA MESIN ABSENSI FINGERPRINT: SOLUTION X105 3D TEBAL           -->
    <!-- 1. 3D bergerak HANYA saat menahan cursor (drag). Tidak bergerak saat hover -->
    <!-- 2. Bodi mesin tebal realistis (90px extrusion depth)                      -->
    <!-- 3. Keypad numerik mendukung ketik HURUF & ANGKA (Multi-tap T9 / Keyboard)  -->
    <!-- 4. PIN sama persis dengan aplikasi & presensi langsung disetujui (No Appr) -->
    <!-- ========================================================================= -->
    <main class="scene-3d-viewport my-auto py-2">

        <!-- 3D Shadow underneath the machine -->
        <div id="machine3dShadow" class="machine-3d-shadow"></div>

        <!-- 3D Rotatable Machine Chassis -->
        <div id="solutionX105Wrapper" class="machine-3d-chassis w-full max-w-[740px]">

            <!-- Front Plate of the Machine (Solution X105) -->
            <div id="chassisFrontFace" class="chassis-front p-5 sm:p-7 sm:pb-8">

                <div class="grid grid-cols-12 gap-5 sm:gap-7 items-stretch">

                    <!-- ============================================================= -->
                    <!-- KOLOM KIRI (7/12 cols): LAYAR TFT LCD & 4x4 KEYPAD FISIK      -->
                    <!-- ============================================================= -->
                    <div class="col-span-7 flex flex-col justify-between">

                        <!-- 1. BINGKAI & TFT COLOR LCD SCREEN -->
                        <div class="bg-[#0b0c0f] p-2 sm:p-2.5 rounded-xl sm:rounded-2xl border border-black/80 shadow-[inset_0_3px_8px_rgba(0,0,0,0.95),0_1px_1px_rgba(255,255,255,0.08)]">
                            
                            <!-- LCD Screen Canvas (Aspect ~ 4:3) -->
                            <div id="lcdScreen" class="lcd-glass w-full aspect-[4/3] rounded-lg overflow-hidden relative font-sans text-white bg-gradient-to-br from-[#0c2e78] via-[#071f54] to-[#030d29] border border-blue-400/20 shadow-inner flex flex-col justify-between p-2 sm:p-2.5">
                                
                                <!-- LCD TOP STATUS BAR -->
                                <div class="bg-[#041133]/90 -mx-2 sm:-mx-2.5 -mt-2 sm:-mt-2.5 px-2.5 py-1 flex items-center justify-between text-[10.5px] sm:text-[11.5px] font-mono border-b border-blue-400/20 text-slate-200">
                                    <div class="flex items-center space-x-1.5 font-bold tracking-wider">
                                        <span id="lcdDateDisplay">26-11-16</span>
                                        <span class="text-blue-300">|</span>
                                        <span id="lcdDayDisplay" class="text-blue-300 uppercase">SEN</span>
                                    </div>
                                    <div class="flex items-center space-x-1.5">
                                        <span id="lcdInputModeBadge" onclick="toggleInputMode()" class="px-1.5 py-0.2 rounded bg-amber-500/20 text-amber-300 border border-amber-400/30 text-[9.5px] font-bold cursor-pointer hover:bg-amber-500/30 transition-colors" title="Klik untuk ubah mode Huruf (ABC) / Angka (123)">
                                            ABC
                                        </span>
                                        <span id="lcdSlotBadge" class="px-1.5 py-0.2 rounded bg-blue-600/60 text-white font-bold text-[10px] tracking-wide uppercase">
                                            MASUK
                                        </span>
                                    </div>
                                </div>

                                <!-- SCREEN CONTENT CONTAINER (DINAMIS BERDASARKAN STATE) -->
                                <div id="lcdContentArea" class="flex-1 flex flex-col justify-between py-1.5 relative">

                                    <!-- STATE A: IDLE / CLOCK SCREEN (STANDBY SESUAI GAMBAR SOLUTION X105) -->
                                    <div id="screenViewIdle" class="w-full h-full flex items-center justify-between">
                                        
                                        <!-- Left: Digital Clock & Slot Label -->
                                        <div class="flex flex-col justify-center pl-1 sm:pl-2">
                                            <!-- Big Digital Clock HH:MM -->
                                            <div class="font-mono font-extrabold text-2xl sm:text-4xl text-white tracking-tight flex items-baseline drop-shadow-[0_2px_4px_rgba(0,0,0,0.6)]">
                                                <span id="clockHours">15</span>
                                                <span id="clockColon" class="text-blue-300 mx-0.5 animate-pulse">:</span>
                                                <span id="clockMinutes">11</span>
                                            </div>
                                            
                                            <!-- Seconds Display / SS -->
                                            <div class="text-slate-300 font-mono text-xs sm:text-sm font-semibold pl-1 drop-shadow mt-0.5">
                                                <span>/</span> <span id="clockSeconds">12</span>
                                            </div>

                                            <!-- Attendance Slot Indicator (Masuk / Pulang / Istirahat) -->
                                            <div class="mt-1.5 sm:mt-2.5 flex items-center space-x-1.5">
                                                <span id="lcdCurrentSlotLabel" class="text-xs sm:text-sm font-bold text-emerald-300 tracking-wide bg-blue-950/70 px-2 py-0.5 rounded border border-blue-500/30 shadow-sm">
                                                    Masuk
                                                </span>
                                            </div>

                                            <!-- Active Employee Preview / Switcher on Standby -->
                                            <div onclick="openEmployeeMenu()" class="mt-1 flex items-center space-x-1 text-[10px] text-cyan-300 cursor-pointer hover:text-white transition-colors" title="Klik untuk pilih pegawai lain">
                                                <span class="material-symbols-rounded text-xs text-blue-400">person</span>
                                                <span id="standbyEmployeeName" class="truncate max-w-[110px] font-semibold">Pusimpel</span>
                                                <span class="text-[9px] text-slate-400">▼</span>
                                            </div>
                                        </div>

                                        <!-- Right: Hologram Biometric Hand Illustration -->
                                        <div class="relative w-24 sm:w-32 h-full flex items-center justify-center pr-1">
                                            <svg viewBox="0 0 100 120" class="w-full h-full max-h-[115px] drop-shadow-[0_0_12px_rgba(0,200,255,0.7)]" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <ellipse cx="50" cy="22" rx="20" ry="8" fill="url(#laserGrad)" opacity="0.8" />
                                                <ellipse cx="50" cy="22" rx="16" ry="5" stroke="#FFFFFF" stroke-width="1.2" opacity="0.9" />
                                                <path d="M 35 24 L 25 55 L 75 55 L 65 24 Z" fill="url(#beamGrad)" opacity="0.35" />
                                                
                                                <g stroke="#38BDF8" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" opacity="0.95">
                                                    <path d="M 38 88 C 30 75 25 65 28 55 C 30 48 35 48 38 56 C 39 52 42 42 46 42 C 50 42 51 50 51 56 C 53 49 57 40 62 40 C 66 40 67 48 66 56 C 68 50 72 46 76 47 C 80 48 80 56 76 66 C 73 74 68 85 62 90 Z" fill="#0A369D" fill-opacity="0.35" />
                                                    <path d="M 32 62 Q 50 68 68 62" stroke="#67E8F9" stroke-width="0.9" />
                                                    <path d="M 34 72 Q 50 78 65 72" stroke="#67E8F9" stroke-width="0.9" />
                                                    <path d="M 38 82 Q 50 86 62 82" stroke="#67E8F9" stroke-width="0.9" />
                                                    <path d="M 50 44 L 50 86" stroke="#67E8F9" stroke-width="0.7" stroke-dasharray="2 2" />
                                                    <path d="M 40 56 L 44 84" stroke="#67E8F9" stroke-width="0.7" stroke-dasharray="2 2" />
                                                    <path d="M 60 56 L 56 84" stroke="#67E8F9" stroke-width="0.7" stroke-dasharray="2 2" />
                                                </g>

                                                <circle cx="50" cy="22" r="7" fill="#FFE600" opacity="0.8" filter="blur(2px)" />
                                                <circle cx="50" cy="22" r="3" fill="#FFFFFF" />

                                                <defs>
                                                    <radialGradient id="laserGrad" cx="50%" cy="50%" r="50%">
                                                        <stop offset="0%" stop-color="#FFE600" />
                                                        <stop offset="40%" stop-color="#FF3B30" />
                                                        <stop offset="70%" stop-color="#007AFF" />
                                                        <stop offset="100%" stop-color="#00FF88" />
                                                    </radialGradient>
                                                    <linearGradient id="beamGrad" x1="50%" y1="0%" x2="50%" y2="100%">
                                                        <stop offset="0%" stop-color="#00FFFF" stop-opacity="0.8"/>
                                                        <stop offset="100%" stop-color="#0066FF" stop-opacity="0.0"/>
                                                    </linearGradient>
                                                </defs>
                                            </svg>
                                        </div>

                                    </div>

                                    <!-- STATE B: INPUT NIK / USER ID (MENDUKUNG HURUF DAN ANGKA) -->
                                    <div id="screenViewNik" class="hidden w-full h-full flex-col justify-between bg-[#041238]/95 rounded p-2 border border-blue-400/30">
                                        <div class="flex items-center justify-between border-b border-blue-500/30 pb-1">
                                            <span class="text-[10.5px] font-mono text-cyan-300 font-bold uppercase tracking-wider">LANGKAH 1: INPUT NIK</span>
                                            <span id="nikInputModeLabel" onclick="toggleInputMode()" class="text-[9.5px] text-amber-300 font-mono font-bold cursor-pointer px-1 rounded bg-amber-500/20">
                                                MODE: ABC
                                            </span>
                                        </div>
                                        <div class="my-auto text-center py-1">
                                            <div class="text-[10.5px] text-slate-300 mb-0.5">Ketik NIK (Huruf & Angka) / PIN:</div>
                                            <div class="inline-block bg-[#02091c] px-3 py-1 rounded border border-blue-400/50 shadow-inner min-w-[140px]">
                                                <span id="nikValueDisplay" class="font-mono text-lg sm:text-xl font-extrabold text-white tracking-widest">P242101</span>
                                                <span class="text-cyan-400 animate-pulse font-mono font-bold">_</span>
                                            </div>
                                            <div id="nikPreviewName" class="text-xs font-bold text-emerald-400 mt-1 truncate max-w-[210px] mx-auto">
                                                Pusimpel
                                            </div>
                                        </div>
                                        <div class="flex justify-between items-center text-[10px] font-mono text-slate-300 bg-blue-950/60 px-2 py-0.5 rounded border border-blue-800/40">
                                            <span class="text-emerald-300 font-bold">[M/OK] Lanjut PIN</span>
                                            <span class="text-amber-300 font-bold">[ESC] Batal</span>
                                        </div>
                                    </div>

                                    <!-- STATE C: INPUT PIN KEAMANAN (PIN SAMA DENGAN APLIKASI) -->
                                    <div id="screenViewPinPassword" class="hidden w-full h-full flex-col justify-between bg-[#041238]/95 rounded p-2 border border-emerald-400/30">
                                        <div class="flex items-center justify-between border-b border-blue-500/30 pb-1">
                                            <span class="text-[10.5px] font-mono text-emerald-300 font-bold uppercase tracking-wider">LANGKAH 2: MASUKKAN PIN</span>
                                            <span class="text-[9.5px] text-emerald-400 font-mono font-bold">PIN APLIKASI</span>
                                        </div>
                                        <div class="my-auto text-center py-1">
                                            <div id="pinEmployeeTarget" class="text-xs font-bold text-white mb-0.5 truncate max-w-[210px] mx-auto">
                                                Pusimpel (P242101)
                                            </div>
                                            <div class="text-[10.5px] text-slate-300 mb-1">Ketik PIN (Sama dengan Aplikasi):</div>
                                            <div class="inline-block bg-[#02091c] px-4 py-1.5 rounded-lg border border-emerald-400/60 shadow-inner min-w-[130px]">
                                                <span id="pinMaskDisplay" class="font-mono text-xl font-black text-emerald-300 tracking-[0.25em]">● ● ● ● ● ●</span>
                                                <span class="text-emerald-400 animate-pulse font-mono font-bold">_</span>
                                            </div>
                                        </div>
                                        <div class="flex justify-between items-center text-[10px] font-mono text-slate-300 bg-blue-950/60 px-2 py-0.5 rounded border border-blue-800/40">
                                            <span class="text-emerald-300 font-bold">[M/OK] Verifikasi</span>
                                            <span class="text-amber-300 font-bold">[ESC] Batal</span>
                                        </div>
                                    </div>

                                    <!-- STATE D: PILIH METODE (FINGERPRINT ATAU PIN) -->
                                    <div id="screenViewMethodChoice" class="hidden w-full h-full flex-col justify-between bg-[#041238]/95 rounded p-2 border border-blue-400/30">
                                        <div class="flex items-center justify-between border-b border-blue-500/30 pb-1">
                                            <span class="text-[10.5px] font-mono text-cyan-300 font-bold uppercase tracking-wider">PILIH METODE ABSEN</span>
                                            <span class="text-[9.5px] text-slate-300">X105</span>
                                        </div>
                                        <div class="my-auto text-center py-1">
                                            <div id="choiceEmployeeName" class="text-xs font-bold text-white mb-1.5 truncate max-w-[210px] mx-auto">
                                                Pusimpel
                                            </div>
                                            <div class="flex flex-col gap-1.5 max-w-[210px] mx-auto">
                                                <button onclick="triggerBiometricScan()" class="px-2 py-1.5 rounded bg-emerald-950/80 hover:bg-emerald-900 border border-emerald-500/40 text-[11px] font-bold text-emerald-300 flex items-center justify-between transition-colors">
                                                    <span>1. Sidik Jari</span>
                                                    <span class="text-[10px] bg-emerald-500/20 px-1 rounded">Sentuh Sensor</span>
                                                </button>
                                                <button onclick="openPinPasswordInput()" class="px-2 py-1.5 rounded bg-blue-950/80 hover:bg-blue-900 border border-blue-500/40 text-[11px] font-bold text-cyan-300 flex items-center justify-between transition-colors">
                                                    <span>2. Masukkan PIN</span>
                                                    <span class="text-[10px] bg-blue-500/20 px-1 rounded">Tekan [M/OK]</span>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="flex justify-between items-center text-[10px] font-mono text-slate-300 bg-blue-950/60 px-2 py-0.5 rounded border border-blue-800/40">
                                            <span class="text-cyan-300 font-bold">[1/2] Pilih</span>
                                            <span class="text-amber-300 font-bold">[ESC] Batal</span>
                                        </div>
                                    </div>

                                    <!-- STATE E: EMPLOYEE PICKER DIRECTORY -->
                                    <div id="screenViewMenu" class="hidden w-full h-full flex-col justify-between bg-[#041238]/95 rounded p-1.5 border border-blue-400/30">
                                        <div class="flex items-center justify-between border-b border-blue-500/30 pb-1">
                                            <span class="text-[10.5px] font-mono text-cyan-300 font-bold uppercase tracking-wider">DAFTAR PEGAWAI</span>
                                            <span class="text-[9.5px] text-slate-300">▲/▼ Gulir</span>
                                        </div>
                                        <div id="lcdEmployeeList" class="lcd-scrollbar flex-1 overflow-y-auto my-1 space-y-1 pr-1 text-left">
                                            <!-- Injected by JavaScript from $users data -->
                                        </div>
                                        <div class="flex justify-between items-center text-[10px] font-mono text-slate-300 bg-blue-950/60 px-2 py-0.5 rounded border border-blue-800/40">
                                            <span class="text-emerald-300 font-bold">[OK] Pilih</span>
                                            <span class="text-amber-300 font-bold">[ESC] Tutup</span>
                                        </div>
                                    </div>

                                    <!-- STATE F: SCANNING / VERIFYING IN PROGRESS -->
                                    <div id="screenViewScanning" class="hidden w-full h-full flex-col items-center justify-center text-center p-2">
                                        <div class="w-10 h-10 rounded-full border-2 border-cyan-400 border-t-transparent animate-spin mb-2"></div>
                                        <div id="scanStatusTitle" class="text-xs sm:text-sm font-bold text-white uppercase tracking-wider font-mono">
                                            MEMVERIFIKASI...
                                        </div>
                                        <div id="scanStatusSub" class="text-[11px] text-cyan-300 font-mono mt-1">
                                            Membaca Sidik Jari Optik
                                        </div>
                                    </div>

                                    <!-- STATE G: VERIFICATION SUCCESS (TANPA FOTO, TANPA LOKASI, TANPA APPROVAL DIREKTUR) -->
                                    <div id="screenViewSuccess" class="hidden w-full h-full flex-col justify-between bg-gradient-to-br from-emerald-950/90 to-blue-950/90 rounded p-2 border border-emerald-400/50">
                                        <div class="flex items-center justify-between border-b border-emerald-500/30 pb-1 text-[10.5px] font-mono text-emerald-300 font-bold">
                                            <span id="succModeLabel">VERIFIKASI BERHASIL</span>
                                            <span id="succTime">15:11:00</span>
                                        </div>
                                        <div class="text-center my-auto">
                                            <div class="text-base sm:text-lg font-black text-emerald-400 tracking-wide flex items-center justify-center space-x-1">
                                                <span class="text-lg">✓</span>
                                                <span>TERIMA KASIH!</span>
                                            </div>
                                            <div id="succEmpName" class="text-xs sm:text-sm font-bold text-white mt-0.5 truncate max-w-[220px] mx-auto">
                                                RAJA HAFIZA RAMANDA
                                            </div>
                                            <div class="text-[11px] text-slate-300 font-mono mt-0.5">
                                                NIK: <b id="succEmpNik" class="text-emerald-300">K202609</b>
                                            </div>
                                            <div id="succSlotBadge" class="inline-block mt-1 px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 font-bold text-[10px] border border-emerald-500/30">
                                                Masuk • Tepat Waktu
                                            </div>
                                        </div>
                                        <div class="text-center text-[9px] font-mono text-emerald-300 font-semibold bg-emerald-950/70 rounded py-0.5 border border-emerald-500/30">
                                            ✓ Masuk Database Presensi (Disetujui Langsung)
                                        </div>
                                    </div>

                                    <!-- STATE H: VERIFICATION ERROR / REJECTED (DENGAN OPSI PIN FALLBACK) -->
                                    <div id="screenViewError" class="hidden w-full h-full flex-col justify-between bg-gradient-to-br from-rose-950/95 to-red-950/95 rounded p-2 border border-rose-500/50">
                                        <div class="flex items-center justify-between border-b border-rose-500/30 pb-1 text-[10.5px] font-mono text-rose-300 font-bold">
                                            <span id="errorHeaderTitle">VERIFIKASI GAGAL</span>
                                            <span>✕ DITOLAK</span>
                                        </div>
                                        <div class="text-center my-auto py-1">
                                            <div id="errorMainTitle" class="text-sm sm:text-base font-black text-rose-400 tracking-wide">
                                                SIDIK JARI TIDAK TERBACA
                                            </div>
                                            <div id="errorDescText" class="text-[11px] text-rose-200 mt-0.5 max-w-[210px] mx-auto">
                                                Jari tidak bisa? Boleh gunakan PIN.
                                            </div>
                                            <div id="errorPinSuggestion" class="mt-2">
                                                <button onclick="openPinPasswordInput()" class="px-2.5 py-1 rounded bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs shadow-md border border-blue-400 flex items-center justify-center space-x-1 mx-auto animate-pulse">
                                                    <span class="material-symbols-rounded text-sm">dialpad</span>
                                                    <span>Gunakan PIN [Tekan M/OK]</span>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="flex justify-between items-center text-[9.5px] font-mono text-rose-300/90 bg-rose-950/60 px-2 py-0.5 rounded">
                                            <span>[M/OK] Gunakan PIN</span>
                                            <span>[ESC] Batal</span>
                                        </div>
                                    </div>

                                </div>

                                <!-- LCD BOTTOM SUBTLE GLOW OVERLAY -->
                                <div class="h-0.5 w-full bg-gradient-to-r from-transparent via-cyan-400/40 to-transparent"></div>

                            </div>

                        </div>

                        <!-- 2. KEYPAD FISIK 4x4 EMBOSSED (MENDUKUNG KETIK HURUF & ANGKA MULTI-TAP) -->
                        <div class="grid grid-cols-4 gap-2 sm:gap-2.5 mt-3.5 sm:mt-4">
                            
                            <!-- Row 1 -->
                            <button onclick="pressKey('1')" class="keypad-btn">
                                <span class="text-base sm:text-lg font-bold">1</span>
                            </button>
                            <button onclick="pressKey('2')" class="keypad-btn flex-col">
                                <span class="text-base sm:text-lg font-bold leading-none">2</span>
                                <span class="text-[8.5px] sm:text-[9.5px] font-semibold text-slate-400 tracking-wider">ABC</span>
                            </button>
                            <button onclick="pressKey('3')" class="keypad-btn flex-col">
                                <span class="text-base sm:text-lg font-bold leading-none">3</span>
                                <span class="text-[8.5px] sm:text-[9.5px] font-semibold text-slate-400 tracking-wider">DEF</span>
                            </button>
                            <button onclick="pressKey('ESC')" class="keypad-btn text-amber-400 hover:text-amber-300">
                                <span class="text-xs sm:text-sm font-black tracking-wider">ESC</span>
                            </button>

                            <!-- Row 2 -->
                            <button onclick="pressKey('4')" class="keypad-btn flex-col">
                                <span class="text-base sm:text-lg font-bold leading-none">4</span>
                                <span class="text-[8.5px] sm:text-[9.5px] font-semibold text-slate-400 tracking-wider">GHI</span>
                            </button>
                            <button onclick="pressKey('5')" class="keypad-btn flex-col">
                                <span class="text-base sm:text-lg font-bold leading-none">5</span>
                                <span class="text-[8.5px] sm:text-[9.5px] font-semibold text-slate-400 tracking-wider">JKL</span>
                            </button>
                            <button onclick="pressKey('6')" class="keypad-btn flex-col">
                                <span class="text-base sm:text-lg font-bold leading-none">6</span>
                                <span class="text-[8.5px] sm:text-[9.5px] font-semibold text-slate-400 tracking-wider">MNO</span>
                            </button>
                            <button onclick="pressKey('UP')" class="keypad-btn text-slate-300 hover:text-white" title="Pindah Slot / Navigasi Atas">
                                <span class="text-base sm:text-lg font-bold">▲</span>
                            </button>

                            <!-- Row 3 -->
                            <button onclick="pressKey('7')" class="keypad-btn flex-col">
                                <span class="text-base sm:text-lg font-bold leading-none">7</span>
                                <span class="text-[8px] sm:text-[9px] font-semibold text-slate-400 tracking-wider">PQRS</span>
                            </button>
                            <button onclick="pressKey('8')" class="keypad-btn flex-col">
                                <span class="text-base sm:text-lg font-bold leading-none">8</span>
                                <span class="text-[8.5px] sm:text-[9.5px] font-semibold text-slate-400 tracking-wider">TUV</span>
                            </button>
                            <button onclick="pressKey('9')" class="keypad-btn flex-col">
                                <span class="text-base sm:text-lg font-bold leading-none">9</span>
                                <span class="text-[8px] sm:text-[9px] font-semibold text-slate-400 tracking-wider">WXYZ</span>
                            </button>
                            <button onclick="pressKey('DOWN')" class="keypad-btn text-slate-300 hover:text-white" title="Pindah Slot / Navigasi Bawah">
                                <span class="text-base sm:text-lg font-bold">▼</span>
                            </button>

                            <!-- Row 4 -->
                            <button onclick="pressKey('BACK')" class="keypad-btn flex-col" title="Hapus Karakter">
                                <span class="text-sm sm:text-base font-bold leading-none">0/◄</span>
                            </button>
                            <button onclick="pressKey('0')" class="keypad-btn">
                                <span class="text-base sm:text-lg font-bold">0</span>
                            </button>
                            <button onclick="pressKey('RIGHT')" class="keypad-btn text-slate-300 hover:text-white" title="Ganti Mode Huruf (ABC) / Angka (123)">
                                <span class="text-base sm:text-lg font-bold">►</span>
                            </button>
                            <button onclick="pressKey('OK')" class="keypad-btn text-emerald-400 hover:text-emerald-300 font-black" title="Menu / Konfirmasi / Gunakan PIN">
                                <span class="text-[11px] sm:text-xs tracking-wider">M/OK</span>
                            </button>

                        </div>

                    </div>

                    <!-- ============================================================= -->
                    <!-- KOLOM KANAN (5/12 cols): SPEAKER, SENSOR SIDIK JARI & LOGO    -->
                    <!-- ============================================================= -->
                    <div class="col-span-5 flex flex-col justify-between items-center pl-1 sm:pl-2">
                        
                        <!-- 1. SPEAKER GRILLE (2 Baris Lubang Suara) -->
                        <div class="w-full flex flex-col items-center justify-center gap-1.5 pt-1 pb-1">
                            <div class="flex items-center gap-1.5">
                                <span class="w-3.5 sm:w-4 h-1 sm:h-1.5 rounded-full bg-[#0a0b0e] shadow-[inset_0_1px_2px_rgba(0,0,0,0.9),0_1px_0_rgba(255,255,255,0.06)]"></span>
                                <span class="w-3.5 sm:w-4 h-1 sm:h-1.5 rounded-full bg-[#0a0b0e] shadow-[inset_0_1px_2px_rgba(0,0,0,0.9),0_1px_0_rgba(255,255,255,0.06)]"></span>
                                <span class="w-3.5 sm:w-4 h-1 sm:h-1.5 rounded-full bg-[#0a0b0e] shadow-[inset_0_1px_2px_rgba(0,0,0,0.9),0_1px_0_rgba(255,255,255,0.06)]"></span>
                                <span class="w-3.5 sm:w-4 h-1 sm:h-1.5 rounded-full bg-[#0a0b0e] shadow-[inset_0_1px_2px_rgba(0,0,0,0.9),0_1px_0_rgba(255,255,255,0.06)]"></span>
                                <span class="w-3.5 sm:w-4 h-1 sm:h-1.5 rounded-full bg-[#0a0b0e] shadow-[inset_0_1px_2px_rgba(0,0,0,0.9),0_1px_0_rgba(255,255,255,0.06)]"></span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="w-3.5 sm:w-4 h-1 sm:h-1.5 rounded-full bg-[#0a0b0e] shadow-[inset_0_1px_2px_rgba(0,0,0,0.9),0_1px_0_rgba(255,255,255,0.06)]"></span>
                                <span class="w-3.5 sm:w-4 h-1 sm:h-1.5 rounded-full bg-[#0a0b0e] shadow-[inset_0_1px_2px_rgba(0,0,0,0.9),0_1px_0_rgba(255,255,255,0.06)]"></span>
                                <span class="w-3.5 sm:w-4 h-1 sm:h-1.5 rounded-full bg-[#0a0b0e] shadow-[inset_0_1px_2px_rgba(0,0,0,0.9),0_1px_0_rgba(255,255,255,0.06)]"></span>
                                <span class="w-3.5 sm:w-4 h-1 sm:h-1.5 rounded-full bg-[#0a0b0e] shadow-[inset_0_1px_2px_rgba(0,0,0,0.9),0_1px_0_rgba(255,255,255,0.06)]"></span>
                                <span class="w-3.5 sm:w-4 h-1 sm:h-1.5 rounded-full bg-[#0a0b0e] shadow-[inset_0_1px_2px_rgba(0,0,0,0.9),0_1px_0_rgba(255,255,255,0.06)]"></span>
                            </div>
                        </div>

                        <!-- 2. SENSOR SIDIK JARI OPTIK DALAM CERUK ERGONOMIS -->
                        <div class="w-full flex flex-col items-center justify-center my-auto py-2">
                            
                            <!-- Ergonomic Finger Guide Recess / Well -->
                            <div class="scanner-well relative w-28 sm:w-36 h-36 sm:h-44 rounded-2xl sm:rounded-3xl p-3 sm:p-4 flex flex-col justify-end items-center border border-black/90 shadow-[inset_0_6px_15px_rgba(0,0,0,0.95)]">
                                
                                <div class="absolute top-3 w-16 sm:w-20 h-10 border-t-2 border-slate-700/40 rounded-t-full pointer-events-none"></div>

                                <!-- Glowing Optical Sensor Glass Prism Target -->
                                <div id="sensorPrism" 
                                     onclick="triggerBiometricScan()" 
                                     class="scanner-prism w-20 sm:w-24 h-16 sm:h-20 rounded-xl sm:rounded-2xl border-2 border-emerald-300/40 flex items-center justify-center relative overflow-hidden group"
                                     title="Tempelkan Jari / Klik di sini untuk Absensi Sidik Jari (Tanpa Foto & Lokasi, Langsung Disetujui)">
                                    
                                    <div class="laser-beam"></div>

                                    <div class="w-full h-full opacity-30 flex flex-col justify-around py-1.5 px-2 pointer-events-none">
                                        <div class="w-full h-px bg-white/60"></div>
                                        <div class="w-full h-px bg-white/60"></div>
                                        <div class="w-full h-px bg-white/60"></div>
                                        <div class="w-full h-px bg-white/60"></div>
                                    </div>

                                    <span class="material-symbols-rounded text-white/90 text-2xl sm:text-3xl absolute drop-shadow-[0_0_8px_rgba(255,255,255,0.8)] group-hover:scale-110 transition-transform">
                                        fingerprint
                                    </span>

                                </div>

                                <span class="text-[9.5px] sm:text-[10.5px] font-semibold text-slate-400 mt-2 tracking-tight">
                                    Sentuh Sensor Jari
                                </span>

                            </div>

                        </div>

                        <!-- 3. BRAND LOGO SOLUTION X105 (PERSIS SEPERTI DI GAMBAR) -->
                        <div class="w-full flex flex-col items-center justify-center pb-2 pt-1 text-center">
                            <div class="flex items-center justify-center space-x-0.5 tracking-tight font-black text-white text-xl sm:text-2xl drop-shadow-[0_2px_3px_rgba(0,0,0,0.9)]">
                                <span>solut</span>
                                <div class="relative inline-flex flex-col items-center justify-center">
                                    <span class="w-1.5 sm:w-2 h-2 sm:h-2.5 bg-[#FF1E27] rounded-[1px] mb-0.5 shadow-[0_0_6px_rgba(255,30,39,0.9)]"></span>
                                    <span class="leading-none text-white font-black">ı</span>
                                </div>
                                <span>on</span>
                            </div>
                            <div class="font-serifItalic italic font-semibold text-slate-200 text-sm sm:text-base tracking-widest -mt-0.5 drop-shadow-[0_1px_2px_rgba(0,0,0,0.8)]">
                                X105
                            </div>
                        </div>

                    </div>

                </div>

            </div>

            <!-- 3D Extrusion Side Panels (Tebal 90px) -->
            <div class="chassis-side-left"></div>
            <div class="chassis-side-right"></div>
            <div class="chassis-side-top"></div>
            <div class="chassis-side-bottom"></div>
            <div class="chassis-back"></div>

        </div>

        <!-- 3D Quick Rotate Controls & Hint (Minimalist Floating Pills) -->
        <div class="mt-5 flex flex-wrap items-center justify-center gap-2 z-20">
            <button onclick="rotate3DDelta(-25)" 
                    class="px-3 py-1.5 rounded-full bg-slate-900/80 hover:bg-slate-800 text-slate-300 hover:text-white border border-slate-700/80 text-xs font-semibold backdrop-blur-md flex items-center space-x-1.5 shadow-lg transition-all active:scale-95"
                    title="Putar Mesin ke Kiri">
                <span class="material-symbols-rounded text-sm text-blue-400">rotate_left</span>
                <span>Putar Kiri</span>
            </button>

            <button onclick="reset3DView()" 
                    class="px-3 py-1.5 rounded-full bg-slate-900/80 hover:bg-slate-800 text-slate-300 hover:text-white border border-slate-700/80 text-xs font-semibold backdrop-blur-md flex items-center space-x-1.5 shadow-lg transition-all active:scale-95"
                    title="Kembalikan Tampilan Depan">
                <span class="material-symbols-rounded text-sm text-emerald-400">center_focus_strong</span>
                <span>Tampak Depan</span>
            </button>

            <button onclick="rotate3DDelta(25)" 
                    class="px-3 py-1.5 rounded-full bg-slate-900/80 hover:bg-slate-800 text-slate-300 hover:text-white border border-slate-700/80 text-xs font-semibold backdrop-blur-md flex items-center space-x-1.5 shadow-lg transition-all active:scale-95"
                    title="Putar Mesin ke Kanan">
                <span>Putar Kanan</span>
                <span class="material-symbols-rounded text-sm text-blue-400">rotate_right</span>
            </button>
        </div>

        <div class="mt-2 text-center text-[11px] text-slate-500 font-medium">
            <span>🖱️ <b>Tahan & geser kursor</b> ke kiri/kanan untuk memutar mesin 3D</span>
        </div>

    </main>

    <!-- Script Logika Mesin Absensi Solution X105 3D -->
    <script>
        const EMPLOYEES = @json($users);
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const PUNCH_URL = '{{ route("fingerprint.punch") }}';

        // Mesin Internal State
        const STATE = {
            soundEnabled: true,
            currentView: 'IDLE', // 'IDLE', 'NIK', 'PIN_PASSWORD', 'CHOICE', 'MENU', 'SCANNING', 'SUCCESS', 'ERROR'
            currentSlot: 'masuk', // 'masuk', 'istirahatKeluar', 'istirahatMasuk', 'pulang'
            currentNikInput: '',
            currentPinPasswordInput: '',
            inputMode: 'ABC', // 'ABC' (bisa huruf) atau '123' (angka murni)
            selectedEmployee: EMPLOYEES.length > 0 ? EMPLOYEES[0] : { nik: 'P242101', name: 'Pusimpel', pin: '123456' },
            isProcessing: false,
            returnTimer: null,
        };

        // =========================================================================
        // 3D INTERACTIVE ROTATION CONTROLLER (HANYA BERGERAK KETIKA MENAHAN CURSOR)
        // =========================================================================
        const TRANSFORM_3D = {
            rotY: 0,
            rotX: 0,
            targetRotY: 0,
            targetRotX: 0,
            isDragging: false,
            startX: 0,
            startY: 0,
        };

        const machineWrapper = document.getElementById('solutionX105Wrapper');
        const machineShadow = document.getElementById('machine3dShadow');

        function render3DLoop() {
            // Smooth damping / interpolation towards target
            TRANSFORM_3D.rotY += (TRANSFORM_3D.targetRotY - TRANSFORM_3D.rotY) * 0.14;
            TRANSFORM_3D.rotX += (TRANSFORM_3D.targetRotX - TRANSFORM_3D.rotX) * 0.14;

            if (machineWrapper) {
                machineWrapper.style.transform = `rotateY(${TRANSFORM_3D.rotY.toFixed(2)}deg) rotateX(${TRANSFORM_3D.rotX.toFixed(2)}deg)`;
            }

            if (machineShadow) {
                const shadowShiftX = TRANSFORM_3D.rotY * 2.2;
                const shadowScaleX = Math.max(0.65, 1 - Math.abs(TRANSFORM_3D.rotY) * 0.005);
                machineShadow.style.transform = `translateX(${shadowShiftX.toFixed(1)}px) scaleX(${shadowScaleX.toFixed(2)}) rotateZ(${(-TRANSFORM_3D.rotY * 0.15).toFixed(1)}deg)`;
            }

            requestAnimationFrame(render3DLoop);
        }
        requestAnimationFrame(render3DLoop);

        function rotate3DDelta(deltaY) {
            TRANSFORM_3D.targetRotY = Math.max(-65, Math.min(65, TRANSFORM_3D.targetRotY + deltaY));
        }

        function reset3DView() {
            TRANSFORM_3D.targetRotY = 0;
            TRANSFORM_3D.targetRotX = 0;
        }

        // 3D Drag Listener: HANYA bergerak saat tombol mouse ditahan (drag)
        window.addEventListener('mousedown', (e) => {
            if (e.target.closest('.keypad-btn, .scanner-prism, button, a, select')) return;
            TRANSFORM_3D.isDragging = true;
            TRANSFORM_3D.startX = e.clientX;
            TRANSFORM_3D.startY = e.clientY;
            document.body.style.cursor = 'grabbing';
        });

        window.addEventListener('mousemove', (e) => {
            // HANYA berputar jika mouse sedang ditahan / drag! (Hover biasa tidak menggerakkan mesin)
            if (TRANSFORM_3D.isDragging) {
                const dx = e.clientX - TRANSFORM_3D.startX;
                const dy = e.clientY - TRANSFORM_3D.startY;
                TRANSFORM_3D.startX = e.clientX;
                TRANSFORM_3D.startY = e.clientY;
                TRANSFORM_3D.targetRotY = Math.max(-65, Math.min(65, TRANSFORM_3D.targetRotY + dx * 0.45));
                TRANSFORM_3D.targetRotX = Math.max(-20, Math.min(20, TRANSFORM_3D.targetRotX - dy * 0.25));
            }
        });

        window.addEventListener('mouseup', () => {
            TRANSFORM_3D.isDragging = false;
            document.body.style.cursor = 'default';
        });

        // Touch Drag untuk Ponsel / Tablet
        window.addEventListener('touchstart', (e) => {
            if (e.target.closest('.keypad-btn, .scanner-prism, button, a, select')) return;
            if (e.touches.length === 1) {
                TRANSFORM_3D.isDragging = true;
                TRANSFORM_3D.startX = e.touches[0].clientX;
                TRANSFORM_3D.startY = e.touches[0].clientY;
            }
        }, { passive: true });

        window.addEventListener('touchmove', (e) => {
            if (TRANSFORM_3D.isDragging && e.touches.length === 1) {
                const dx = e.touches[0].clientX - TRANSFORM_3D.startX;
                const dy = e.touches[0].clientY - TRANSFORM_3D.startY;
                TRANSFORM_3D.startX = e.touches[0].clientX;
                TRANSFORM_3D.startY = e.touches[0].clientY;
                TRANSFORM_3D.targetRotY = Math.max(-65, Math.min(65, TRANSFORM_3D.targetRotY + dx * 0.45));
                TRANSFORM_3D.targetRotX = Math.max(-20, Math.min(20, TRANSFORM_3D.targetRotX - dy * 0.25));
            }
        }, { passive: true });

        window.addEventListener('touchend', () => {
            TRANSFORM_3D.isDragging = false;
        });

        // =========================================================================
        // ALPHANUMERIC MULTI-TAP KEYPAD MAPPING (MENGETIK HURUF & ANGKA)
        // =========================================================================
        const KEYPAD_ALPHA = {
            '1': ['1', '-', '_'],
            '2': ['A', 'B', 'C', '2'],
            '3': ['D', 'E', 'F', '3'],
            '4': ['G', 'H', 'I', '4'],
            '5': ['J', 'K', 'L', '5'],
            '6': ['M', 'N', 'O', '6'],
            '7': ['P', 'Q', 'R', 'S', '7'],
            '8': ['T', 'U', 'V', '8'],
            '9': ['W', 'X', 'Y', 'Z', '9'],
            '0': ['0', ' '],
        };

        let multiTapTimer = null;
        let lastKey = null;
        let multiTapIndex = 0;

        function toggleInputMode() {
            STATE.inputMode = STATE.inputMode === 'ABC' ? '123' : 'ABC';
            const badge1 = document.getElementById('lcdInputModeBadge');
            const badge2 = document.getElementById('nikInputModeLabel');
            if (badge1) badge1.textContent = STATE.inputMode;
            if (badge2) badge2.textContent = 'MODE: ' + STATE.inputMode;
            playKeySound();
        }

        // =========================================================================
        // NATIVE WEB AUDIO SYNTHESIZER
        // =========================================================================
        let audioCtx = null;
        function getAudioContext() {
            if (!audioCtx) {
                const AudioCtxClass = window.AudioContext || window.webkitAudioContext;
                audioCtx = new AudioCtxClass();
            }
            if (audioCtx.state === 'suspended') {
                audioCtx.resume();
            }
            return audioCtx;
        }

        function playKeySound() {
            if (!STATE.soundEnabled) return;
            try {
                const ctx = getAudioContext();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(1250, ctx.currentTime);
                gain.gain.setValueAtTime(0.09, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.04);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.04);
            } catch (e) {}
        }

        function playScanChirp() {
            if (!STATE.soundEnabled) return;
            try {
                const ctx = getAudioContext();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(550, ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(1700, ctx.currentTime + 0.22);
                gain.gain.setValueAtTime(0.12, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.22);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.22);
            } catch (e) {}
        }

        function playSuccessChime() {
            if (!STATE.soundEnabled) return;
            try {
                const ctx = getAudioContext();
                [523.25, 659.25, 783.99].forEach((freq, idx) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    const startT = ctx.currentTime + (idx * 0.11);
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, startT);
                    gain.gain.setValueAtTime(0.14, startT);
                    gain.gain.exponentialRampToValueAtTime(0.001, startT + 0.4);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(startT);
                    osc.stop(startT + 0.4);
                });
            } catch (e) {}
        }

        function playErrorBuzz() {
            if (!STATE.soundEnabled) return;
            try {
                const ctx = getAudioContext();
                [180, 130].forEach((freq, idx) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    const startT = ctx.currentTime + (idx * 0.12);
                    osc.type = 'sawtooth';
                    osc.frequency.setValueAtTime(freq, startT);
                    gain.gain.setValueAtTime(0.11, startT);
                    gain.gain.exponentialRampToValueAtTime(0.001, startT + 0.18);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(startT);
                    osc.stop(startT + 0.18);
                });
            } catch (e) {}
        }

        function speakVoice(text) {
            if (!STATE.soundEnabled || !window.speechSynthesis) return;
            try {
                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = 'id-ID';
                utterance.rate = 1.05;
                utterance.pitch = 1.0;
                window.speechSynthesis.speak(utterance);
            } catch (e) {}
        }

        function toggleAudio() {
            STATE.soundEnabled = !STATE.soundEnabled;
            const icon = document.getElementById('soundIcon');
            const text = document.getElementById('soundText');
            if (STATE.soundEnabled) {
                icon.textContent = 'volume_up';
                icon.className = 'material-symbols-rounded text-base text-emerald-400';
                text.textContent = 'Audio ON';
                playKeySound();
            } else {
                icon.textContent = 'volume_off';
                icon.className = 'material-symbols-rounded text-base text-slate-500';
                text.textContent = 'Audio OFF';
            }
        }

        function toggleFullScreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {});
            } else {
                if (document.exitFullscreen) {
                    document.exitFullscreen().catch(() => {});
                }
            }
        }

        // =========================================================================
        // JAM DIGITAL REAL-TIME
        // =========================================================================
        function updateClock() {
            const now = new Date();
            const pad = (n) => String(n).padStart(2, '0');

            const hours = pad(now.getHours());
            const minutes = pad(now.getMinutes());
            const seconds = pad(now.getSeconds());

            document.getElementById('clockHours').textContent = hours;
            document.getElementById('clockMinutes').textContent = minutes;
            document.getElementById('clockSeconds').textContent = seconds;

            const yy = String(now.getFullYear()).slice(-2);
            const mm = pad(now.getMonth() + 1);
            const dd = pad(now.getDate());
            document.getElementById('lcdDateDisplay').textContent = `${yy}-${mm}-${dd}`;

            const days = ['MIN', 'SEN', 'SEL', 'RAB', 'KAM', 'JUM', 'SAB'];
            document.getElementById('lcdDayDisplay').textContent = days[now.getDay()];
        }
        setInterval(updateClock, 1000);
        updateClock();

        // =========================================================================
        // PENGELOLAAN VIEW LCD
        // =========================================================================
        const views = {
            IDLE: document.getElementById('screenViewIdle'),
            NIK: document.getElementById('screenViewNik'),
            PIN_PASSWORD: document.getElementById('screenViewPinPassword'),
            CHOICE: document.getElementById('screenViewMethodChoice'),
            MENU: document.getElementById('screenViewMenu'),
            SCANNING: document.getElementById('screenViewScanning'),
            SUCCESS: document.getElementById('screenViewSuccess'),
            ERROR: document.getElementById('screenViewError'),
        };

        function switchView(viewName) {
            STATE.currentView = viewName;
            Object.keys(views).forEach(key => {
                if (key === viewName) {
                    views[key].classList.remove('hidden');
                    views[key].classList.add('flex');
                } else {
                    views[key].classList.add('hidden');
                    views[key].classList.remove('flex');
                }
            });
        }

        // =========================================================================
        // SLOT PRESENSI (MASUK, ISTIRAHAT KELUAR, ISTIRAHAT MASUK, PULANG)
        // =========================================================================
        const slots = [
            { id: 'masuk', label: 'Masuk', color: 'text-emerald-300' },
            { id: 'istirahatKeluar', label: 'Ist. Keluar', color: 'text-amber-300' },
            { id: 'istirahatMasuk', label: 'Ist. Masuk', color: 'text-blue-300' },
            { id: 'pulang', label: 'Pulang', color: 'text-rose-300' },
        ];
        let currentSlotIdx = 0;

        function cycleSlot(direction = 1) {
            currentSlotIdx = (currentSlotIdx + direction + slots.length) % slots.length;
            const s = slots[currentSlotIdx];
            STATE.currentSlot = s.id;
            
            const labelEl = document.getElementById('lcdCurrentSlotLabel');
            labelEl.textContent = s.label;
            labelEl.className = `text-xs sm:text-sm font-bold tracking-wide bg-blue-950/70 px-2 py-0.5 rounded border border-blue-500/30 shadow-sm ${s.color}`;
            
            document.getElementById('lcdSlotBadge').textContent = s.label.toUpperCase();
        }

        // =========================================================================
        // INTERAKSI KEYPAD MESIN (ANGKA, HURUF MULTI-TAP, M/OK, ESC, PANAH, BACKSPACE)
        // =========================================================================
        function pressKey(key) {
            playKeySound();

            if (STATE.isProcessing) return;

            if (STATE.currentView === 'SUCCESS') {
                if (STATE.returnTimer) clearTimeout(STATE.returnTimer);
                switchView('IDLE');
                return;
            }

            if (STATE.currentView === 'ERROR') {
                if (key === 'OK') {
                    if (STATE.returnTimer) clearTimeout(STATE.returnTimer);
                    openPinPasswordInput();
                    return;
                } else if (key === 'ESC') {
                    if (STATE.returnTimer) clearTimeout(STATE.returnTimer);
                    switchView('IDLE');
                    return;
                }
            }

            // Tombol Huruf & Angka (0-9)
            if (/^[0-9]$/.test(key)) {
                if (STATE.currentView === 'IDLE') {
                    // Mulai ketik NIK dari posisi Standby
                    STATE.currentNikInput = '';
                    switchView('NIK');
                    appendAlphanumericChar(key);
                    return;
                }

                if (STATE.currentView === 'NIK') {
                    appendAlphanumericChar(key);
                    return;
                }

                if (STATE.currentView === 'PIN_PASSWORD') {
                    // PIN selalu murni angka
                    if (STATE.currentPinPasswordInput.length < 10) {
                        STATE.currentPinPasswordInput += key;
                        updatePinPasswordView();
                    }
                    return;
                }

                if (STATE.currentView === 'CHOICE') {
                    if (key === '1') {
                        triggerBiometricScan();
                    } else if (key === '2') {
                        openPinPasswordInput();
                    }
                    return;
                }
            }

            // Tombol Backspace 0/◄
            if (key === 'BACK') {
                if (STATE.currentView === 'NIK') {
                    if (multiTapTimer) clearTimeout(multiTapTimer);
                    lastKey = null;
                    STATE.currentNikInput = STATE.currentNikInput.slice(0, -1);
                    if (STATE.currentNikInput.length === 0) {
                        switchView('IDLE');
                    } else {
                        updateNikView();
                    }
                } else if (STATE.currentView === 'PIN_PASSWORD') {
                    STATE.currentPinPasswordInput = STATE.currentPinPasswordInput.slice(0, -1);
                    updatePinPasswordView();
                }
                return;
            }

            // Tombol Batal / ESC
            if (key === 'ESC') {
                if (multiTapTimer) clearTimeout(multiTapTimer);
                lastKey = null;
                STATE.currentNikInput = '';
                STATE.currentPinPasswordInput = '';
                switchView('IDLE');
                return;
            }

            // Tombol Panah Atas / Bawah
            if (key === 'UP') {
                if (STATE.currentView === 'MENU') {
                    scrollMenu(-1);
                } else {
                    cycleSlot(-1);
                }
                return;
            }

            if (key === 'DOWN') {
                if (STATE.currentView === 'MENU') {
                    scrollMenu(1);
                } else {
                    cycleSlot(1);
                }
                return;
            }

            // Tombol Panah Kanan ►: Ubah Mode Huruf (ABC) / Angka (123)
            if (key === 'RIGHT') {
                if (STATE.currentView === 'MENU') {
                    scrollMenu(1);
                } else if (STATE.currentView === 'NIK' || STATE.currentView === 'IDLE') {
                    toggleInputMode();
                } else {
                    cycleSlot(1);
                }
                return;
            }

            // Tombol Menu / OK
            if (key === 'OK') {
                if (multiTapTimer) clearTimeout(multiTapTimer);
                lastKey = null;

                if (STATE.currentView === 'NIK') {
                    // Setelah input NIK, lanjut ke Masukkan PIN
                    openPinPasswordInput();
                } else if (STATE.currentView === 'PIN_PASSWORD') {
                    // Verifikasi dengan PIN
                    submitPinAttendance();
                } else if (STATE.currentView === 'CHOICE') {
                    openPinPasswordInput();
                } else if (STATE.currentView === 'MENU') {
                    selectMenuEmployee();
                } else {
                    openEmployeeMenu();
                }
                return;
            }
        }

        // Mengetik Huruf & Angka Menggunakan Multi-Tap Alphanumeric
        function appendAlphanumericChar(digit) {
            if (STATE.inputMode === '123') {
                // Mode angka langsung
                if (STATE.currentNikInput.length < 12) {
                    STATE.currentNikInput += digit;
                    updateNikView();
                }
                return;
            }

            // Mode ABC (Multi-tap huruf)
            const chars = KEYPAD_ALPHA[digit] || [digit];

            if (lastKey === digit && multiTapTimer) {
                // Tekan tombol yang sama berulang -> ganti huruf (misal 7: P -> Q -> R -> S -> 7)
                clearTimeout(multiTapTimer);
                multiTapIndex = (multiTapIndex + 1) % chars.length;
                STATE.currentNikInput = STATE.currentNikInput.slice(0, -1) + chars[multiTapIndex];
                updateNikView();
            } else {
                // Karakter baru
                if (multiTapTimer) clearTimeout(multiTapTimer);
                lastKey = digit;
                multiTapIndex = 0;
                if (STATE.currentNikInput.length < 12) {
                    STATE.currentNikInput += chars[0];
                    updateNikView();
                }
            }

            multiTapTimer = setTimeout(() => {
                lastKey = null;
                multiTapTimer = null;
                multiTapIndex = 0;
            }, 800);
        }

        // Update Tampilan Input NIK dan Pencarian Otomatis Karyawan
        function updateNikView() {
            document.getElementById('nikValueDisplay').textContent = STATE.currentNikInput;
            const inputVal = STATE.currentNikInput.trim().toUpperCase();
            const digitsOnly = inputVal.replace(/\D/g, '');

            // 1. Cari kecocokan persis NIK
            let matched = EMPLOYEES.find(e => e.nik.toUpperCase() === inputVal || String(e.id) === inputVal);

            // 2. Jika belum cocok, cari berdasarkan angka NIK (misal '202609' cocok dengan 'K202609', '242101' cocok dengan 'P242101')
            if (!matched && digitsOnly.length >= 3) {
                matched = EMPLOYEES.find(e => e.nik.replace(/\D/g, '').endsWith(digitsOnly) || digitsOnly.endsWith(e.nik.replace(/\D/g, '')));
            }

            // 3. Jika user mengetik PIN di sini (misal '131518' atau '123456')
            if (!matched && digitsOnly.length >= 4) {
                matched = EMPLOYEES.find(e => e.pin === inputVal || e.pin === digitsOnly);
            }

            const previewEl = document.getElementById('nikPreviewName');
            if (matched) {
                STATE.selectedEmployee = matched;
                previewEl.textContent = `✓ ${matched.name} (${matched.nik})`;
                previewEl.className = 'text-xs font-bold text-emerald-400 mt-1 truncate max-w-[210px] mx-auto';
            } else {
                previewEl.textContent = inputVal.length > 0 ? 'Mencari NIK Karyawan...' : 'Ketik NIK / Pilih Pegawai';
                previewEl.className = 'text-xs font-bold text-slate-400 mt-1 truncate max-w-[210px] mx-auto';
            }
        }

        // Buka Layar Input PIN Keamanan
        function openPinPasswordInput() {
            STATE.currentPinPasswordInput = '';
            const emp = STATE.selectedEmployee;
            document.getElementById('pinEmployeeTarget').textContent = emp ? `${emp.name} (${emp.nik})` : 'Karyawan Tirtafield';
            updatePinPasswordView();
            switchView('PIN_PASSWORD');
        }

        function updatePinPasswordView() {
            const count = STATE.currentPinPasswordInput.length;
            const maskText = count > 0 ? '● '.repeat(count).trim() : '______';
            document.getElementById('pinMaskDisplay').textContent = maskText;
        }

        // =========================================================================
        // VERIFIKASI VIA PIN (PIN SAMA DENGAN APLIKASI - DISENTUJUI TANPA APPROVAL)
        // =========================================================================
        async function submitPinAttendance() {
            if (STATE.isProcessing) return;
            STATE.isProcessing = true;

            const targetNik = STATE.selectedEmployee?.nik || STATE.currentNikInput || 'P242101';
            const pinVal = STATE.currentPinPasswordInput;

            document.getElementById('scanStatusTitle').textContent = 'MEMVERIFIKASI PIN...';
            document.getElementById('scanStatusSub').textContent = `Memeriksa PIN Akun ${STATE.selectedEmployee?.name || targetNik}`;
            switchView('SCANNING');

            try {
                const response = await fetch(PUNCH_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        nik: targetNik,
                        pin: pinVal,
                        verify_mode: 'PIN',
                        slot_type: STATE.currentSlot,
                        device_sn: 'X105-KPR01',
                        device_name: 'Solution X105'
                    })
                });

                const result = await response.json();
                await new Promise(r => setTimeout(r, 500));

                if (response.ok && result.success) {
                    playSuccessChime();
                    speakVoice('Terima kasih!');

                    const user = result.data.user;
                    const punch = result.data.punch;

                    document.getElementById('succModeLabel').textContent = 'VERIFIKASI PIN SUKSES';
                    document.getElementById('succEmpName').textContent = user.name;
                    document.getElementById('succEmpNik').textContent = user.nik;
                    document.getElementById('succTime').textContent = punch.time + ' WIB';
                    document.getElementById('succSlotBadge').textContent = `${punch.slot_label} (PIN) • ${punch.punctuality}`;

                    switchView('SUCCESS');
                } else {
                    playErrorBuzz();
                    speakVoice('PIN salah, silakan coba lagi');

                    document.getElementById('errorHeaderTitle').textContent = 'VERIFIKASI PIN GAGAL';
                    document.getElementById('errorMainTitle').textContent = 'PIN TIDAK SESUAI';
                    document.getElementById('errorDescText').textContent = result.message || 'PIN yang dimasukkan tidak cocok dengan PIN di aplikasi Tirtafield.';
                    document.getElementById('errorPinSuggestion').classList.remove('hidden');

                    switchView('ERROR');
                }
            } catch (err) {
                playErrorBuzz();
                document.getElementById('errorHeaderTitle').textContent = 'KONEKSI GAGAL';
                document.getElementById('errorMainTitle').textContent = 'SERVER TIDAK TERJANGKAU';
                document.getElementById('errorDescText').textContent = 'Gagal menghubungi server Tirtafield.';
                switchView('ERROR');
            } finally {
                STATE.isProcessing = false;
                STATE.currentPinPasswordInput = '';

                if (STATE.returnTimer) clearTimeout(STATE.returnTimer);
                STATE.returnTimer = setTimeout(() => {
                    switchView('IDLE');
                }, 3000);
            }
        }

        // =========================================================================
        // VERIFIKASI VIA SIDIK JARI (LANGSUNG DISETUJUI / TANPA APPROVAL)
        // =========================================================================
        async function triggerBiometricScan() {
            if (STATE.isProcessing) return;
            STATE.isProcessing = true;

            const prism = document.getElementById('sensorPrism');
            prism.classList.add('scanning');
            prism.classList.remove('error-flash');

            playScanChirp();

            document.getElementById('scanStatusTitle').textContent = 'MEMVERIFIKASI...';
            document.getElementById('scanStatusSub').textContent = 'Membaca Sidik Jari Optik';
            switchView('SCANNING');

            const targetNik = STATE.selectedEmployee?.nik || 'P242101';

            try {
                const response = await fetch(PUNCH_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        nik: targetNik,
                        verify_mode: 'FINGERPRINT',
                        slot_type: STATE.currentSlot,
                        biometric_score: 99.4,
                        device_sn: 'X105-KPR01',
                        device_name: 'Solution X105'
                    })
                });

                const result = await response.json();
                await new Promise(r => setTimeout(r, 600));

                prism.classList.remove('scanning');

                if (response.ok && result.success) {
                    playSuccessChime();
                    speakVoice('Terima kasih!');

                    const user = result.data.user;
                    const punch = result.data.punch;

                    document.getElementById('succModeLabel').textContent = 'VERIFIKASI BIOMETRIK SUKSES';
                    document.getElementById('succEmpName').textContent = user.name;
                    document.getElementById('succEmpNik').textContent = user.nik;
                    document.getElementById('succTime').textContent = punch.time + ' WIB';
                    document.getElementById('succSlotBadge').textContent = `${punch.slot_label} • ${punch.punctuality}`;

                    switchView('SUCCESS');
                } else {
                    prism.classList.add('error-flash');
                    playErrorBuzz();
                    speakVoice('Silakan coba lagi atau gunakan PIN');

                    document.getElementById('errorHeaderTitle').textContent = 'VERIFIKASI JARI GAGAL';
                    document.getElementById('errorMainTitle').textContent = 'SIDIK JARI TIDAK TERBACA';
                    document.getElementById('errorDescText').textContent = 'Sidik jari tidak cocok atau basah. Gunakan PIN di bawah:';
                    document.getElementById('errorPinSuggestion').classList.remove('hidden');

                    switchView('ERROR');
                }

            } catch (err) {
                prism.classList.remove('scanning');
                prism.classList.add('error-flash');
                playErrorBuzz();
                document.getElementById('errorHeaderTitle').textContent = 'ERROR JARINGAN';
                document.getElementById('errorMainTitle').textContent = 'TERPUTUS';
                document.getElementById('errorDescText').textContent = 'Koneksi ke server terputus.';
                switchView('ERROR');
            } finally {
                STATE.isProcessing = false;
                STATE.currentNikInput = '';

                if (STATE.returnTimer) clearTimeout(STATE.returnTimer);
                STATE.returnTimer = setTimeout(() => {
                    prism.classList.remove('error-flash');
                    if (STATE.currentView === 'SUCCESS') {
                        switchView('IDLE');
                    }
                }, 3000);
            }
        }

        // =========================================================================
        // MENU DAFTAR PEGAWAI PADA LAYAR LCD
        // =========================================================================
        let menuCursorIdx = 0;

        function openEmployeeMenu() {
            menuCursorIdx = 0;
            renderEmployeeMenu();
            switchView('MENU');
        }

        function renderEmployeeMenu() {
            const listEl = document.getElementById('lcdEmployeeList');
            listEl.innerHTML = '';
            
            EMPLOYEES.forEach((emp, idx) => {
                const item = document.createElement('div');
                const isSelected = idx === menuCursorIdx;
                item.className = `px-2 py-1 rounded text-xs cursor-pointer flex items-center justify-between transition-colors ${isSelected ? 'bg-blue-600 text-white font-bold' : 'hover:bg-blue-900/50 text-slate-300'}`;
                item.innerHTML = `
                    <div class="truncate max-w-[150px]">
                        <span>${idx + 1}. ${emp.name}</span>
                    </div>
                    <span class="font-mono text-[10px] text-cyan-300">${emp.nik}</span>
                `;
                item.onclick = () => {
                    menuCursorIdx = idx;
                    selectMenuEmployee();
                };
                listEl.appendChild(item);
            });
        }

        function scrollMenu(dir) {
            menuCursorIdx = (menuCursorIdx + dir + EMPLOYEES.length) % EMPLOYEES.length;
            renderEmployeeMenu();
            
            const listEl = document.getElementById('lcdEmployeeList');
            const items = listEl.children;
            if (items[menuCursorIdx]) {
                items[menuCursorIdx].scrollIntoView({ block: 'nearest' });
            }
        }

        function selectMenuEmployee() {
            if (EMPLOYEES[menuCursorIdx]) {
                STATE.selectedEmployee = EMPLOYEES[menuCursorIdx];
                const standbyEl = document.getElementById('standbyEmployeeName');
                if (standbyEl) standbyEl.textContent = STATE.selectedEmployee.name;
            }
            document.getElementById('choiceEmployeeName').textContent = `${STATE.selectedEmployee.name} (${STATE.selectedEmployee.nik})`;
            switchView('CHOICE');
        }

        // =========================================================================
        // DUKUNGAN KEYBOARD FISIK KOMPUTER (HURUF A-Z & ANGKA 0-9)
        // =========================================================================
        window.addEventListener('keydown', (e) => {
            // Jika user mengetik huruf langsung dari keyboard fisik
            if (/^[a-zA-Z]$/.test(e.key)) {
                if (STATE.currentView === 'IDLE') {
                    STATE.currentNikInput = e.key.toUpperCase();
                    switchView('NIK');
                    updateNikView();
                } else if (STATE.currentView === 'NIK') {
                    if (STATE.currentNikInput.length < 12) {
                        STATE.currentNikInput += e.key.toUpperCase();
                        updateNikView();
                    }
                }
                return;
            }

            if (e.key >= '0' && e.key <= '9') {
                pressKey(e.key);
            } else if (e.key === 'Enter') {
                pressKey('OK');
            } else if (e.key === 'Escape') {
                pressKey('ESC');
            } else if (e.key === 'Backspace') {
                pressKey('BACK');
            } else if (e.key === 'ArrowUp') {
                pressKey('UP');
            } else if (e.key === 'ArrowDown') {
                pressKey('DOWN');
            } else if (e.key === 'ArrowRight') {
                pressKey('RIGHT');
            } else if (e.key === ' ' || e.key === 'Spacebar') {
                triggerBiometricScan();
            }
        });
    </script>
</body>
</html>
