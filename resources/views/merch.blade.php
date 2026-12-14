<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="description" content="Official Integrated Computer Society (ICS) Apparel &amp; Merch Portal for campus uniform reservations, size guides, order tracking, and student support.">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <script>
    (function () {
      const nativeFetch = window.fetch.bind(window);
      window.fetch = function (input, init) {
        const options = Object.assign({}, init || {});
        const method = String(options.method || (input && input.method) || 'GET').toUpperCase();
        let target = '';
        try {
          target = typeof input === 'string' ? input : ((input && input.url) || String(input));
        } catch (e) { target = ''; }
        let sameOrigin = false;
        try { sameOrigin = !!target && new URL(target, window.location.href).origin === window.location.origin; } catch (e) { sameOrigin = false; }
        if (sameOrigin && !['GET', 'HEAD', 'OPTIONS'].includes(method)) {
          const headers = new Headers(options.headers || (input && input.headers) || {});
          if (!headers.has('X-CSRF-TOKEN') && !headers.has('X-XSRF-TOKEN')) {
            const meta = document.querySelector('meta[name="csrf-token"]');
            if (meta) headers.set('X-CSRF-TOKEN', meta.getAttribute('content') || '');
          }
          options.headers = headers;
        }
        return nativeFetch(input, options);
      };
    })();
  </script>
  <title>ICS Integrated Computer Society | Apparel & Merch Reservation System</title>

  <!-- Performance Optimization: DNS Prefetch & Preconnect -->
  <link rel="dns-prefetch" href="//fonts.googleapis.com">
  <link rel="dns-prefetch" href="//fonts.gstatic.com">
  <link rel="dns-prefetch" href="//cdn.jsdelivr.net">
  <link rel="dns-prefetch" href="//onepass-gdbe.onrender.com">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://onepass-gdbe.onrender.com" crossorigin>
  <!-- Google Fonts: Plus Jakarta Sans & Space Grotesk -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">

  <!-- Tailwind CSS CDN -->
  @vite('resources/css/app.css')

  <!-- Canvas Confetti CDN -->
  <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
  <!-- QRCode.js CDN for Normal Phone Camera Scannable Online Payment QR -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>


  <!-- Tailwind Theme Extension: ICS Red Palette -->


  <style>
    /* Prevent horizontal page overflow while preserving sticky headers */
    html, body {
      overflow-x: clip;
      width: 100%;
      position: relative;
    }

    /* Custom Scrollbar */
    ::-webkit-scrollbar {
      width: 8px;
      height: 8px;
    }

    ::-webkit-scrollbar-track {
      background: var(--bg-ground);
    }

    ::-webkit-scrollbar-thumb {
      background: var(--crimson-800);
      border-radius: 4px;
    }

    ::-webkit-scrollbar-thumb:hover {
      background: var(--crimson-700);
    }

    /* Circuit & Ambient Background Pattern */
    .ics-matrix-bg {
      background-color: var(--bg-ground);
      background-image:
        radial-gradient(circle at 15% 20%, var(--glow-red) 0%, transparent 40%),
        radial-gradient(circle at 85% 80%, var(--glow-gold) 0%, transparent 40%);
    }

    /* Hide scrollbar for horizontal mobile pill tabs */
    .no-scrollbar::-webkit-scrollbar {
      display: none;
    }

    .no-scrollbar {
      -ms-overflow-style: none;
      scrollbar-width: none;
    }

    /* Print Styles: Cleanly print official claim slip without blank pages */
    @media print {
      @page {
        size: portrait;
        margin: 12mm 15mm;
      }

      body.slip-modal-open {
        background: var(--print-paper) !important;
        color: var(--print-ink) !important;
        margin: 0 !important;
        padding: 0 !important;
      }

      /* Hide everything at the top level except the slip modal to eliminate blank pages in Chromium */
      body.slip-modal-open > *:not(#slip-modal) {
        display: none !important;
      }

      body.slip-modal-open #slip-modal {
        display: block !important;
        position: static !important;
        background: transparent !important;
        padding: 0 !important;
        margin: 0 !important;
        inset: auto !important;
        width: 100% !important;
      }

      body.slip-modal-open #printable-claim-slip {
        display: block !important;
        position: static !important;
        box-shadow: none !important;
        border: 2px solid var(--border-subtle) !important;
        border-radius: 1rem !important;
        width: 100% !important;
        max-width: 100% !important;
        padding: 1.5rem !important;
        background: var(--print-paper) !important;
        color: var(--print-ink) !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
      }

      .no-print,
      header,
      nav {
        display: none !important;
      }
    }
  </style>
  <link rel="stylesheet" href="{{ asset('css/ics-ui.css') }}">
  <script src="{{ asset('js/ics-receipt.js') }}"></script>
</head>

<body class="storefront ics-matrix-bg text-slate-100 min-h-screen flex flex-col font-sans antialiased selection:bg-ics-700 selection:text-white">

  <!-- ======================================================== -->
  <!-- TOP APP BAR & HEADER (ICS BRANDING & PROFILE) -->
  <!-- ======================================================== -->
  <header class="sticky top-0 z-40 bg-ics-dark/95 backdrop-blur-md border-b border-ics-900/80 shadow-2xl">
    <div class="w-full max-w-[1780px] 2xl:max-w-[1920px] mx-auto px-4 sm:px-6 lg:px-8 xl:px-10">
      <div class="flex items-center justify-between gap-2 h-18 py-2">

        <!-- ICS Brand Identity & Emblem -->
        <div class="flex items-center gap-2.5 sm:gap-3.5 cursor-pointer group min-w-0" onclick="icsApp.switchPortalView('student')">
          <div class="relative w-9 h-9 sm:w-11 sm:h-11 flex-shrink-0 rounded-2xl p-0.5 bg-gradient-to-br from-ics-gold via-ics-700 to-ics-900 shadow-lg transition-transform duration-200 group-hover:scale-105 motion-reduce:transform-none">
            <img src="{{ asset('images/ics-logo.png') }}"
              alt="ICS Integrated Computer Society"
              class="w-full h-full object-contain rounded-xl bg-ics-950 p-0.5">
          </div>
          <div class="min-w-0">
            <div class="flex items-center gap-1.5 sm:gap-2 min-w-0">
              <h1 class="text-sm sm:text-base font-bold leading-tight text-white font-display flex items-center gap-1.5 truncate">
                <span>ICS</span>
                <span class="text-slate-500 font-normal" aria-hidden="true">/</span>
                <span class="text-amber-300 hidden sm:inline">Integrated Computer Society</span>
                <span class="text-amber-300 sm:hidden truncate">Merch Portal</span>
              </h1>
            </div>
            <p class="text-[11px] text-slate-300 font-medium hidden sm:block mt-0.5">
              Official Merch Portal
            </p>
          </div>
        </div>

        <!-- View Switcher & Action Controls -->
        <div class="flex items-center gap-1.5 sm:gap-3 flex-shrink-0">


          <!-- Desktop Size Guide Trigger -->
          <button
            onclick="icsApp.openSizeGuideModal()"
            class="hidden lg:flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-200 hover:text-white hover:bg-ics-900/60 border border-slate-800 transition-colors whitespace-nowrap flex-shrink-0">
            <svg aria-hidden="true" class="w-4 h-4 text-ics-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
            </svg>
            <span>Size Guide</span>
          </button>

          <!-- Desktop & Mobile Customer Support Desk Trigger -->
          <button
            type="button"
            id="nav-support-btn" aria-label="Open student support"
            onclick="icsApp.openStudentSupportModal()"
            class="flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-xl text-xs font-bold text-emerald-300 bg-emerald-950/90 hover:bg-emerald-900 border border-emerald-700/80 hover:border-emerald-500 shadow-md transition-colors whitespace-nowrap flex-shrink-0 cursor-pointer"
            title="Customer Support & Helpdesk">
            <div class="relative flex items-center justify-center">
              <svg aria-hidden="true" class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
              </svg>
              <span id="header-support-ping" class="hidden absolute -top-1 -right-1 inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
            </div>
            <span class="hidden sm:inline">Support</span>
          </button>

          <!-- Reservation Cart Button (Always visible on mobile & desktop) -->
          <button
            id="nav-cart-btn" aria-label="Open reservation cart"
            onclick="icsApp.openCartDrawer()"
            class="relative px-2.5 sm:px-3.5 py-1.5 bg-gradient-to-r from-ics-gold to-yellow-400 hover:from-yellow-400 hover:to-yellow-300 active:scale-95 text-ics-dark rounded-xl text-xs font-bold shadow-lg transition-transform flex items-center gap-1.5 sm:gap-2 whitespace-nowrap flex-shrink-0">
            <svg aria-hidden="true" class="w-4 h-4 text-ics-dark" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
            </svg>
            <span class="hidden sm:inline">My Cart</span>
            <span id="nav-cart-badge" class="bg-ics-800 text-white text-[11px] font-bold w-5 h-5 rounded-full flex items-center justify-center border-2 border-ics-dark">
              0
            </span>
          </button>

          <!-- Unified Header User Profile & Auth Widget -->
          <div id="header-user-profile-container" class="relative hidden lg:block">
            @if(session('student_user'))
            @php $stu = session('student_user'); @endphp
            <!-- Logged-in Student Profile Pill Button (ICS Black & Red Design) -->
            <button
              type="button"
              id="user-profile-menu-btn"
              onclick="icsApp.toggleProfileDropdown()"
              class="flex items-center gap-2.5 p-1 px-3 py-1 rounded-2xl bg-slate-900 border border-ics-600/70 hover:border-ics-500 shadow-md transition group"
              title="View student account menu">
              @if(!empty($stu['avatar']))
              <img src="{{ $stu['avatar'] }}" alt="{{ $stu['name'] }}" onerror="this.style.display='none'; document.getElementById('header-student-avatar-box')?.classList.remove('hidden');" class="w-7 h-7 rounded-xl object-cover border border-ics-600/70 shadow flex-shrink-0" id="header-student-avatar-img">
              <div id="header-student-avatar-box" class="hidden w-7 h-7 rounded-xl bg-gradient-to-tr from-ics-800 to-ics-crimson border border-ics-700 flex items-center justify-center text-white font-bold text-xs shadow flex-shrink-0">
                {{ $stu['initials'] ?? 'ST' }}
              </div>
              @else
              <div id="header-student-avatar-box" class="w-7 h-7 rounded-xl bg-gradient-to-tr from-ics-800 to-ics-crimson border border-ics-700 flex items-center justify-center text-white font-bold text-xs shadow flex-shrink-0">
                {{ $stu['initials'] ?? 'ST' }}
              </div>
              @endif
              <div class="text-left max-w-[130px] truncate">
                <p class="text-xs font-bold text-white leading-tight flex items-center gap-1 truncate">
                  <span id="header-student-name-text" class="truncate">{{ $stu['name'] }}</span>
                  <span class="text-[9px] px-1.5 py-0.2 rounded bg-ics-950 text-ics-300 font-mono font-bold flex-shrink-0 border border-ics-800">Student</span>
                </p>
                <p id="header-student-id-text" class="text-[10px] text-ics-gold font-mono leading-tight truncate">{{ $stu['student_id'] }} &bull; {{ $stu['section'] ?? 'AIS' }}</p>
              </div>
              <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-ics-400 transition-transform group-hover:translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </button>

            <!-- Dynamic Unified Dropdown Menu (ICS Black & Red Design) -->
            <div id="user-profile-dropdown" class="hidden absolute right-0 mt-2 w-72 bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl py-2 z-50 text-xs">
              <div class="px-4 py-3 border-b border-slate-800 bg-slate-950/80 rounded-t-2xl flex items-center gap-3">
                @if(!empty($stu['avatar']))
                <img src="{{ $stu['avatar'] }}" alt="{{ $stu['name'] }}" onerror="this.style.display='none'; document.getElementById('dropdown-student-avatar-box')?.classList.remove('hidden');" class="w-10 h-10 rounded-xl object-cover border border-ics-600/70 shadow flex-shrink-0" id="dropdown-student-avatar-img">
                <div id="dropdown-student-avatar-box" class="hidden w-10 h-10 rounded-xl bg-gradient-to-tr from-ics-800 to-ics-crimson border border-ics-700 flex items-center justify-center text-white font-bold text-sm shadow flex-shrink-0">
                  {{ $stu['initials'] ?? 'ST' }}
                </div>
                @else
                <div id="dropdown-student-avatar-box" class="w-10 h-10 rounded-xl bg-gradient-to-tr from-ics-800 to-ics-crimson border border-ics-700 flex items-center justify-center text-white font-bold text-sm shadow flex-shrink-0">
                  {{ $stu['initials'] ?? 'ST' }}
                </div>
                @endif
                <div class="min-w-0 flex-1">
                  <p class="text-slate-400 text-[10px] uppercase font-mono tracking-wider font-semibold">Active Student Account</p>
                  <p class="font-bold text-white text-sm mt-0.5 truncate" id="dropdown-student-name">{{ $stu['name'] }}</p>
                  <p class="text-ics-gold font-mono text-[11px] truncate" id="dropdown-student-id">{{ $stu['student_id'] }} &bull; {{ $stu['department'] ?? 'Information Systems' }}</p>
                  <div class="flex items-center gap-1.5 mt-1.5 flex-wrap">
                    <span class="inline-block px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-ics-950 text-ics-300 border border-ics-800">
                      Verified
                    </span>
                    @if(!empty($stu['section']))
                    <span class="inline-block px-1.5 py-0.2 rounded-full text-[9px] font-mono text-slate-300 bg-slate-800 border border-slate-700">
                      Sec {{ $stu['section'] }}
                    </span>
                    @endif
                  </div>
                </div>
              </div>

              <div class="px-2 pt-2 space-y-1">
                <a href="https://onepass-gdbe.onrender.com/profile" target="_blank" rel="noopener noreferrer" class="w-full text-left px-3 py-2 rounded-xl bg-ics-950/60 hover:bg-ics-900/80 text-white flex items-center gap-2.5 transition border border-ics-900/80 group">
                  <svg class="w-4 h-4 text-ics-crimson group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                  </svg>
                  <span class="font-bold text-xs text-white">View OnePass Profile</span>
                  <svg class="w-3 h-3 text-ics-gold ml-auto group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                  </svg>
                </a>
                <!-- Student Order History & Past Purchases Trigger -->
                <button type="button" onclick="icsApp.openStudentOrderHistoryModal()" class="w-full text-left px-3 py-2 rounded-xl bg-amber-500/10 hover:bg-amber-500/20 text-amber-300 flex items-center gap-2.5 transition border border-amber-500/30 group">
                  <svg class="w-4 h-4 text-amber-400 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                  </svg>
                  <span class="font-bold text-xs">My Orders &amp; History</span>
                  <span class="text-[10px] px-2 py-0.5 rounded-full bg-amber-950 font-mono text-amber-300 ml-auto border border-amber-800" id="dropdown-order-count">{{ count($reservations) }}</span>
                </button>
                <a href="{{ route('oauth.login') }}" class="w-full text-left px-3 py-2 rounded-xl hover:bg-slate-800 text-slate-200 flex items-center gap-2.5 transition">
                  <svg class="w-4 h-4 text-ics-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                  </svg>
                  <span>Switch Student Account (OnePass)</span>
                </a>
                <button type="button" onclick="icsApp.studentLogout()" class="w-full text-left px-3 py-2 rounded-xl hover:bg-rose-950/50 text-rose-300 flex items-center gap-2.5 transition">
                  <svg class="w-4 h-4 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                  </svg>
                  <span>Sign Out</span>
                </button>
              </div>

              @if(!empty($isAdminUser) && $isAdminUser)
              <div class="px-2 pt-2 mt-2 border-t border-slate-800">
                <a href="{{ route('admin') }}" class="w-full text-left px-3 py-2 rounded-xl bg-slate-950/80 hover:bg-slate-800 text-slate-200 hover:text-white flex items-center gap-2.5 transition border border-slate-800 group shadow-sm text-xs font-semibold">
                  <svg class="w-4 h-4 text-amber-400 group-hover:rotate-45 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  </svg>
                  <span>Admin Management Console</span>
                  <span class="text-slate-400 group-hover:text-white ml-auto">&rarr;</span>
                </a>
              </div>
              @endif
            </div>
            @else
            <!-- Guest Student: Direct OnePass SSO Login Button + Register Link (ICS Black & Red Design) -->
            <div class="flex items-center gap-2">
              <a
                href="{{ route('oauth.login') }}"
                id="header-student-login-btn"
                class="flex px-3.5 py-1.5 rounded-xl text-xs font-bold bg-ics-800 hover:bg-ics-700 text-white border border-ics-600/80 shadow-md transition-colors items-center gap-2 whitespace-nowrap flex-shrink-0"
                title="Sign in with your verified OnePass campus account">
                <svg aria-hidden="true" class="w-3.5 h-3.5 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span>Student Login (OnePass)</span>
              </a>
              <a
                href="https://onepass-gdbe.onrender.com/onepass/login"
                target="_blank"
                rel="noopener noreferrer"
                class="px-2.5 py-1.5 rounded-xl text-xs font-semibold text-ics-gold hover:text-amber-300 hover:bg-slate-800 border border-slate-800 hover:border-slate-700 transition-colors flex items-center gap-1 whitespace-nowrap flex-shrink-0"
                title="Don't have an account yet? Register on OnePass">
                <span>Register</span>
                <svg aria-hidden="true" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
              </a>
            </div>
            @endif
          </div>


          <!-- Mobile Hamburger Toggle Button -->
          <button
            id="mobile-hamburger-btn"
            onclick="icsApp.toggleMobileDrawer()"
            aria-controls="mobile-nav-drawer"
            aria-expanded="false"
            class="p-2 rounded-xl bg-slate-900 border border-slate-800 hover:border-ics-700 text-slate-200 transition lg:hidden flex items-center justify-center focus:outline-none"
            aria-label="Open Navigation Menu">
            <svg class="w-5 h-5 text-ics-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>

        </div>

      </div>
    </div>
  </header>

  <!-- ======================================================== -->
  <!-- MOBILE OFF-CANVAS NAVIGATION DRAWER (STUDENT & ADMIN) -->
  <!-- ======================================================== -->
  <div id="mobile-nav-backdrop" onclick="icsApp.closeMobileDrawer()" class="hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm transition-opacity duration-300 lg:hidden"></div>

  <div id="mobile-nav-drawer" class="fixed top-0 right-0 bottom-0 w-80 max-w-[88vw] z-50 bg-slate-900 border-l border-ics-900 shadow-2xl flex flex-col transform translate-x-full transition-transform duration-300 ease-in-out lg:hidden overflow-y-auto">

    <!-- Drawer Header -->
    <div class="p-4 border-b border-slate-800 flex items-center justify-between bg-slate-950 sticky top-0 z-10">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-ics-800 border border-ics-600 flex items-center justify-center p-1">
          <img src="{{ asset('images/ics-logo.png') }}" alt="ICS" class="w-full h-full object-contain">
        </div>
        <div>
          <h2 class="text-xs font-bold text-white font-display">ICS Merch Portal</h2>
          <p class="text-[11px] text-amber-300">Mobile Navigation Menu</p>
        </div>
      </div>
      <button onclick="icsApp.closeMobileDrawer()" aria-label="Close navigation menu" class="text-slate-300 hover:text-white p-1.5 rounded-lg bg-slate-800">
        <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>

    <!-- Drawer Body -->
    <div class="p-4 space-y-4 flex-1">

      <!-- Active User Profile Card (Dynamic) -->
      @if(session('student_user'))
      @php $mStu = session('student_user'); @endphp
      <div id="mob-user-profile-card" class="p-3 rounded-2xl bg-ics-950/90 border border-ics-900 flex items-center justify-between shadow">
        <a href="https://onepass-gdbe.onrender.com/profile" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2.5 hover:opacity-90 transition group w-full" title="Open OnePass Profile">
          @if(!empty($mStu['avatar']))
          <img src="{{ $mStu['avatar'] }}" alt="{{ $mStu['name'] }}" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.classList.remove('hidden');" class="w-9 h-9 rounded-xl object-cover border border-ics-700 shadow group-hover:border-ics-crimson transition">
          <div class="hidden w-9 h-9 rounded-xl bg-gradient-to-tr from-ics-800 to-ics-crimson border border-ics-700 flex items-center justify-center text-white font-bold text-xs shadow group-hover:scale-105 transition-transform">
            {{ $mStu['initials'] ?? 'ST' }}
          </div>
          @else
          <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-ics-800 to-ics-crimson border border-ics-700 flex items-center justify-center text-white font-bold text-xs shadow group-hover:scale-105 transition-transform">
            {{ $mStu['initials'] ?? 'ST' }}
          </div>
          @endif
          <div>
            <p class="text-xs font-bold text-white leading-tight flex items-center gap-1" id="mob-user-name">
              <span>{{ $mStu['name'] }}</span>
              <svg class="w-3 h-3 text-ics-gold opacity-75" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
              </svg>
            </p>
            <p class="text-[10px] text-ics-gold font-mono" id="mob-user-id">{{ $mStu['student_id'] }} &bull; {{ $mStu['section'] ?? 'Student' }}</p>
          </div>
        </a>
      </div>
      @else
      <div id="mob-user-profile-card" class="p-3.5 rounded-2xl bg-slate-950/80 border border-slate-800 space-y-2.5">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-slate-800 border border-slate-700 flex items-center justify-center text-slate-300 font-bold text-xs">
              <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
              </svg>
            </div>
            <div>
              <p class="text-xs font-bold text-white">Guest Student</p>
              <p class="text-[10px] text-slate-400 font-mono">Sign in to reserve merch</p>
            </div>
          </div>
          <a
            href="{{ route('oauth.login') }}"
            class="px-3 py-1.5 rounded-xl bg-ics-800 hover:bg-ics-700 text-white text-xs font-bold border border-ics-600 transition-colors shadow flex items-center gap-1.5 whitespace-nowrap">
            <span>Sign In (OnePass)</span>
          </a>
        </div>
        <div class="pt-2 border-t border-slate-800/80 flex items-center justify-between text-[11px]">
          <span class="text-slate-400">No student account yet?</span>
          <a
            href="https://onepass-gdbe.onrender.com/onepass/login"
            target="_blank"
            rel="noopener noreferrer"
            class="text-ics-gold hover:text-amber-300 font-bold flex items-center gap-1">
            <span>Register on OnePass</span>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
            </svg>
          </a>
        </div>
      </div>
      @endif

      @if(!empty($isAdminUser) && $isAdminUser)
      <!-- Portal Switcher Options (Visible only to authorized Admins) -->
      <div>
        <p class="text-xs text-slate-400 mb-2 font-semibold">Switch Portal View</p>
        <div class="space-y-2">
          <button
            id="mob-portal-student"
            onclick="icsApp.switchPortalView('student'); icsApp.closeMobileDrawer();"
            class="w-full p-3 rounded-2xl bg-gradient-to-r from-ics-800 to-ics-700 text-white font-bold text-xs flex items-center justify-between border border-ics-600 shadow">
            <div class="flex items-center gap-2.5">
              <svg class="w-4 h-4 text-ics-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
              </svg>
              <span>Student Catalog Portal</span>
            </div>
            <span class="text-[10px] px-2 py-0.5 rounded-full bg-slate-950/60 font-mono">{{ count($products) }} Merch</span>
          </button>

          <a
            id="mob-portal-admin"
            href="{{ route('admin') }}"
            class="w-full p-3 rounded-2xl bg-slate-950/80 hover:bg-slate-800 text-slate-300 font-semibold text-xs flex items-center justify-between border border-slate-800">
            <div class="flex items-center gap-2.5">
              <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
              </svg>
              <span>Admin Management Portal</span>
            </div>
            <span class="text-[10px] px-2 py-0.5 rounded-full bg-slate-900 font-mono text-amber-300">6 Modules</span>
          </a>
        </div>
      </div>
      @endif

      <!-- Context-Aware Links: Student Portal Links -->
      <div id="mob-drawer-student-links" class="space-y-3 pt-2 border-t border-slate-800">
        <p class="text-xs text-slate-400 font-semibold">Student Quick Actions</p>

        <div class="space-y-1">
          <!-- Customer Support Desk -->
          <button onclick="icsApp.openStudentSupportModal(); icsApp.closeMobileDrawer();" class="w-full text-left p-2.5 rounded-xl hover:bg-slate-800 text-emerald-300 text-xs font-semibold flex items-center justify-between cursor-pointer">
            <div class="flex items-center gap-2.5">
              <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
              </svg>
              <span>Customer Support &amp; Chat</span>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-mono bg-emerald-950 text-emerald-300 border border-emerald-800">Direct Line</span>
          </button>

          <!-- My Orders & History -->
          <button onclick="icsApp.openStudentOrderHistoryModal(); icsApp.closeMobileDrawer();" class="w-full text-left p-2.5 rounded-xl hover:bg-slate-800 text-amber-300 text-xs font-semibold flex items-center justify-between">
            <div class="flex items-center gap-2.5">
              <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
              </svg>
              <span>My Orders &amp; History</span>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-mono bg-amber-950 text-amber-300 border border-amber-800">{{ count($reservations) }}</span>
          </button>

          <button onclick="icsApp.openCartDrawer(); icsApp.closeMobileDrawer();" class="w-full text-left p-2.5 rounded-xl hover:bg-slate-800 text-slate-200 text-xs font-medium flex items-center justify-between">
            <div class="flex items-center gap-2.5">
              <svg class="w-4 h-4 text-ics-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
              </svg>
              <span>View Reservation Cart</span>
            </div>
            <span id="mob-drawer-cart-count" class="px-2 py-0.5 rounded-full text-[10px] font-mono bg-ics-800 text-white font-bold">0</span>
          </button>

          <button onclick="icsApp.openSizeGuideModal(); icsApp.closeMobileDrawer();" class="w-full text-left p-2.5 rounded-xl hover:bg-slate-800 text-slate-200 text-xs font-medium flex items-center gap-2.5">
            <svg class="w-4 h-4 text-ics-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
            </svg>
            <span>Interactive Size Guide</span>
          </button>

          <button onclick="document.getElementById('tracker-section')?.scrollIntoView({behavior:'smooth'}); icsApp.closeMobileDrawer();" class="w-full text-left p-2.5 rounded-xl hover:bg-slate-800 text-slate-200 text-xs font-medium flex items-center gap-2.5">
            <svg aria-hidden="true" class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </svg>
            <span>Order Status Tracker</span>
          </button>
        </div>

        <p class="text-xs text-slate-400 pt-2 font-semibold">Categories</p>
        <div class="grid grid-cols-2 gap-1.5">
          <button onclick="icsApp.setCategoryFilter('all'); icsApp.closeMobileDrawer();" class="text-left p-2 rounded-xl bg-slate-950/60 hover:bg-slate-800 text-slate-300 text-[11px] font-medium truncate">All Merch</button>
          <button onclick="icsApp.setCategoryFilter('general'); icsApp.closeMobileDrawer();" class="text-left p-2 rounded-xl bg-slate-950/60 hover:bg-slate-800 text-slate-300 text-[11px] font-medium truncate">Collegiate</button>
          <button onclick="icsApp.setCategoryFilter('pe'); icsApp.closeMobileDrawer();" class="text-left p-2 rounded-xl bg-slate-950/60 hover:bg-slate-800 text-slate-300 text-[11px] font-medium truncate">Athletics & PE</button>
          <button onclick="icsApp.setCategoryFilter('department'); icsApp.closeMobileDrawer();" class="text-left p-2 rounded-xl bg-slate-950/60 hover:bg-slate-800 text-slate-300 text-[11px] font-medium truncate">Dept & Varsity</button>
        </div>

        <div id="mob-drawer-logout-wrap" class="{{ session('student_user') ? '' : 'hidden ' }}pt-3 border-t border-slate-800">
          <button
            type="button"
            onclick="icsApp.studentLogout(); icsApp.closeMobileDrawer();"
            class="w-full p-2.5 rounded-xl bg-rose-950/80 hover:bg-rose-900 text-rose-200 text-xs font-bold border border-rose-800/80 transition flex items-center justify-center gap-2">
            <svg class="w-4 h-4 text-rose-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
            <span>Log Out</span>
          </button>
        </div>
      </div>

      @if(!empty($isAdminUser) && $isAdminUser)
      <!-- Admin Console Link (Visible only to authorized Admins) -->
      <div class="pt-2 border-t border-slate-800">
        <a href="{{ route('admin') }}" class="w-full text-left p-3 rounded-2xl bg-gradient-to-r from-slate-950 to-slate-900 border border-slate-800 text-slate-300 hover:text-white hover:border-amber-500/50 flex items-center justify-between shadow transition">
          <div class="flex items-center gap-2.5">
            <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            <div>
              <span class="text-xs font-bold text-white block">ICS Admin Console</span>
              <span class="text-[9px] text-slate-400 font-mono">Staff & Logistics Portal &rarr;</span>
            </div>
          </div>
          <span class="text-[9px] px-2 py-0.5 rounded-full bg-amber-950 text-amber-300 border border-amber-800 font-mono font-bold">Admin</span>
        </a>
      </div>
      @endif
    </div>



  </div>

  <!-- ======================================================== -->
  <!-- 1. STUDENT CATALOG PORTAL -->
  <!-- ======================================================== -->
  <main id="student-view-container" class="flex-1 pb-16 transition-opacity duration-300">

    @if(session('success'))
    <div class="w-full max-w-[1780px] 2xl:max-w-[1920px] mx-auto px-4 sm:px-6 lg:px-8 xl:px-10 pt-4">
      <div class="p-4 rounded-2xl bg-emerald-950/90 border border-emerald-600/80 text-emerald-200 text-xs flex items-center justify-between shadow-2xl">
        <div class="flex items-center gap-2.5">
          <svg class="w-5 h-5 text-emerald-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          <span class="font-bold">{{ session('success') }}</span>
        </div>
        <button onclick="this.parentElement.parentElement.remove()" aria-label="Dismiss notification" class="text-slate-400 hover:text-white p-1 rounded-lg">
          <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>
    </div>
    @endif

    @if(session('error'))
    <div class="w-full max-w-[1780px] 2xl:max-w-[1920px] mx-auto px-4 sm:px-6 lg:px-8 xl:px-10 pt-4">
      <div class="p-4 rounded-2xl bg-rose-950/90 border border-rose-600/80 text-rose-200 text-xs flex items-center justify-between gap-3 shadow-2xl">
        <div class="flex items-center gap-2.5">
          <svg class="w-5 h-5 text-rose-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          <span class="font-bold">{{ session('error') }}</span>
        </div>
        <button onclick="this.parentElement.parentElement.remove()" aria-label="Dismiss notification" class="text-slate-400 hover:text-white p-1 rounded-lg flex-shrink-0 leading-none" title="Dismiss">
          <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>
    </div>
    @endif

    @if(session('info'))
    <div class="w-full max-w-[1780px] 2xl:max-w-[1920px] mx-auto px-4 sm:px-6 lg:px-8 xl:px-10 pt-4">
      <div class="p-4 rounded-2xl bg-slate-900 border border-slate-700 text-slate-200 text-xs flex items-center justify-between shadow-2xl">
        <div class="flex items-center gap-2.5">
          <svg class="w-5 h-5 text-blue-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          <span class="font-bold">{{ session('info') }}</span>
        </div>
        <button onclick="this.parentElement.parentElement.remove()" aria-label="Dismiss notification" class="text-slate-400 hover:text-white p-1 rounded-lg">
          <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>
    </div>
    @endif


    @php
      $productsByCode = $products->keyBy('item_code');
      $curatedHero = [
        ['code' => 'ICS-VARSITY', 'img' => 'images/hero/hero_jacket.png', 'category' => 'Signature Outerwear', 'fallbackName' => 'Official ICS Sublimation Track & Bomber Jacket', 'fallbackPrice' => 780],
        ['code' => 'ICS-DEPT-TECH', 'img' => 'images/hero/hero_polo.png', 'category' => 'Tech & Officer Polo', 'fallbackName' => 'Official ICS Sublimation Tech & Officer Polo', 'fallbackPrice' => 380],
        ['code' => 'ICS-LANYARD', 'img' => 'images/hero/hero_lanyard.png', 'category' => 'Everyday Essential', 'fallbackName' => 'Official ICS Organization Lanyard', 'fallbackPrice' => 95],
        ['code' => 'ICS-PE-SHIRT', 'img' => 'images/hero/hero_pe_shirt.png', 'category' => 'Athletics & PE', 'fallbackName' => 'ICS Athletics PE Dry-Fit Shirt', 'fallbackPrice' => 320],
        ['code' => 'ICS-PE-PANTS', 'img' => 'images/hero/hero_pe_pants.png', 'category' => 'Athletics & PE', 'fallbackName' => 'ICS Athletics PE Track Jogger Pants', 'fallbackPrice' => 380],
      ];
      $heroImagesByCode = collect($curatedHero)->mapWithKeys(fn($entry) => [$entry['code'] => asset($entry['img'])])->all();
      $sellerCutouts = config('merchandise.seller_cutouts');
      $topProducts = $products->sort(function ($a, $b) {
        return ((int) $b->units_sold <=> (int) $a->units_sold) ?: ((int) $a->id <=> (int) $b->id);
      })->take(5)->values();
      $heroSlides = [];
      foreach ($topProducts as $prod) {
        $imagePath = ltrim((string) $prod->image_path, '/');
        $imagePath = $sellerCutouts[$imagePath] ?? $imagePath;
        $heroSlides[] = [
          'id' => $prod->id,
          'code' => $prod->item_code,
          'name' => $prod->name,
          'price' => number_format($prod->price, 2),
          'category' => $prod->category ?: 'Campus essential',
          'units_sold' => (int) $prod->units_sold,
          'image' => $imagePath !== ''
            ? (preg_match('/^https?:\/\//i', $imagePath) ? $imagePath : asset($imagePath))
            : ($heroImagesByCode[$prod->item_code] ?? asset($curatedHero[0]['img'])),
        ];
      }
      if (!$heroSlides) {
        foreach ($curatedHero as $entry) {
          $prod = $productsByCode->get($entry['code']);
          $heroSlides[] = [
            'id' => $prod ? $prod->id : $entry['code'],
            'code' => $prod ? $prod->item_code : $entry['code'],
            'name' => $prod ? $prod->name : $entry['fallbackName'],
            'price' => $prod ? number_format($prod->price, 2) : number_format($entry['fallbackPrice'], 2),
            'category' => $entry['category'],
            'units_sold' => $prod ? (int) $prod->units_sold : 0,
            'image' => asset($entry['img']),
          ];
        }
      }
    @endphp
    <section class="store-hero" aria-labelledby="store-hero-title">
      <div class="hero-inner">
        <div class="hero-copy">
          <h2 id="store-hero-title">Made for campus.<br>Worn with pride.</h2>
          <p class="hero-description">Official society jackets, tech polos, uniforms, and essentials. Browse styles, check your fit, and reserve ahead for smooth campus pickup.</p>
          <div class="hero-actions">
            <a href="#catalog-section" class="ics-button">
              <span>Explore the collection</span>
              <svg aria-hidden="true" class="w-4 h-4 btn-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
            </a>
            <button type="button" onclick="icsApp.openSizeGuideModal()" class="hero-size-guide">
              <span>Find your size</span>
              <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
            </button>
          </div>
          <div class="hero-details">
            <span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 4 4L19 6"/></svg> Official campus apparel</span>
            <span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h16v13H4zM8 7V4h8v3M9 12h6"/></svg> Convenient booth pickup</span>
          </div>
        </div>

        <!-- Red-Background 2-Second Swipeable Showcase with Centered IG Pagination Dots -->
        <div class="hero-feature" id="hero-feature-card" aria-roledescription="carousel" aria-label="Featured ICS Merchandise Showcase">
          <div class="feature-overline">
            <span id="hero-slide-category">Top 5 Best Sales</span>
            <span id="hero-slide-counter" class="feature-counter">1 / {{ count($heroSlides) }}</span>
          </div>

          <div class="hero-carousel-stage" id="hero-carousel-stage" tabindex="0" aria-label="Swipe left or right to browse featured ICS apparel">
            <div class="hero-carousel-track" id="hero-carousel-track">
              @foreach($heroSlides as $idx => $slide)
              <div
                class="hero-slide"
                role="group"
                aria-roledescription="slide"
                aria-label="{{ ($idx + 1) }} of {{ count($heroSlides) }}: {{ $slide['name'] }}"
                data-slide-index="{{ $idx }}"
                data-product-id="{{ $slide['id'] }}"
                data-product-code="{{ $slide['code'] }}"
                data-title="{{ $slide['name'] }}"
                data-category="{{ $slide['category'] }}"
                data-price="{{ $slide['price'] }}"
                data-units-sold="{{ $slide['units_sold'] }}"
                data-image="{{ $slide['image'] }}">
                <img src="{{ $slide['image'] }}" alt="{{ $slide['name'] }}" draggable="false" {{ $idx === 0 ? 'fetchpriority="high"' : '' }}>
              </div>
              @endforeach
            </div>

            <button type="button" id="hero-prev-btn" class="hero-carousel-arrow prev" aria-label="Previous item">
              <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </button>
            <button type="button" id="hero-next-btn" class="hero-carousel-arrow next" aria-label="Next item">
              <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </button>

            <!-- Centered Instagram-Style Dots -->
            <div class="hero-carousel-dots" id="hero-carousel-dots" role="tablist" aria-label="Choose a featured item slide">
              @foreach($heroSlides as $idx => $slide)
              <button
                type="button"
                role="tab"
                class="hero-dot {{ $idx === 0 ? 'is-active' : '' }}"
                data-slide-to="{{ $idx }}"
                aria-label="Show {{ $slide['name'] }}"
                aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"></button>
              @endforeach
            </div>
          </div>

          <div class="feature-caption">
            <div class="feature-caption-meta">
              <span class="hero-slide-sub" id="hero-slide-price">₱{{ $heroSlides[0]['price'] }} / Official Pre-order</span>
              <strong id="hero-slide-title">{{ $heroSlides[0]['name'] }}</strong>
            </div>
            <button type="button" id="hero-slide-cta" onclick="icsApp.openProductModal(this.dataset.targetId || '{{ $heroSlides[0]['id'] }}')" data-target-id="{{ $heroSlides[0]['id'] }}" class="feature-cta-btn" aria-label="Reserve highlighted item">
              <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
            </button>
          </div>
        </div>
      </div>
    </section>

    @php
    $activeReservations = $reservations->filter(function($r) {
    return in_array($r->status, ['Pending', 'Payment Under Verification', 'In Production', 'Ready for Pickup']);
    });
    $hasActiveOrders = ($studentUser && $activeReservations->count() > 0);
    @endphp
    <!-- ======================================================== -->
    <!-- SHOPEE-STYLE ORDER & RESERVATION TRACKER -->
    <!-- ======================================================== -->
    <section id="tracker-section" class="w-full max-w-[1780px] 2xl:max-w-[1920px] mx-auto px-4 sm:px-6 lg:px-8 xl:px-10 mt-6 {{ $hasActiveOrders ? '' : 'hidden' }}">
      <div class="bg-slate-900 rounded-3xl border border-slate-800 shadow-2xl p-5 sm:p-7 relative">

        <!-- Tracker Header -->
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 pb-5 border-b border-slate-800/80">
          <div class="flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-ics-800 to-ics-700 flex items-center justify-center text-white shadow-lg flex-shrink-0">
              <svg aria-hidden="true" class="w-6 h-6 text-ics-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
              </svg>
            </div>
            <div>
              <div class="flex items-center gap-2 flex-wrap">
                <h3 class="text-base sm:text-lg font-bold text-white font-display">
                  Order Status &amp; Pickup Tracker
                </h3>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-950 text-amber-200 border border-amber-800">
                  Live updates
                </span>
              </div>
              <p class="text-xs text-slate-400">
                Real-time progress for your uniform pre-orders from queue confirmation to pickup release.
              </p>
            </div>
          </div>

          <!-- Reservation Selector / Search -->
          <div class="flex items-center gap-2 w-full md:w-auto">
            <div class="relative flex-1 md:w-72">
              <select id="tracker-ref-select" onchange="icsApp.selectTrackerReservation(this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-mono focus:outline-none focus:border-ics-500">
                @if($studentUser && $activeReservations->count() > 0)
                @foreach($activeReservations as $res)
                <option value="{{ $res->ref_code }}">{{ $res->ref_code }} ({{ $res->status }}) — ₱{{ number_format($res->total_amount, 2) }}</option>
                @endforeach
                @else
                <option value="" disabled selected>No active pre-orders in progress</option>
                @endif
              </select>
            </div>
            <button onclick="icsApp.openStudentOrderHistoryModal()" class="px-3 py-2 rounded-xl text-xs font-bold bg-amber-500/10 hover:bg-amber-500/20 text-amber-300 border border-amber-500/40 transition flex items-center gap-1.5 shadow">
              <svg class="w-3.5 h-3.5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
              </svg>
              <span>Order History</span>
            </button>
            <button onclick="icsApp.printActiveTrackedSlip()" class="px-3 py-2 rounded-xl text-xs font-bold bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition flex items-center gap-1.5 shadow">
              <svg class="w-3.5 h-3.5 text-ics-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
              </svg>
              <span>Claim Slip</span>
            </button>
          </div>
        </div>

        <!-- Buyer Account Summary Bar -->
        <div class="mt-4 p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800/80 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
          <div class="flex items-center gap-3">
            @if(!empty($studentUser['avatar']))
            <img id="tracker-buyer-avatar-img" src="{{ $studentUser['avatar'] }}" onerror="this.style.display='none'; document.getElementById('tracker-buyer-avatar')?.classList.remove('hidden');" class="w-9 h-9 rounded-xl object-cover border border-ics-600 shadow" alt="Avatar">
            <div id="tracker-buyer-avatar" class="hidden w-9 h-9 rounded-xl bg-gradient-to-tr from-ics-800 to-ics-600 flex items-center justify-center font-bold text-white text-xs">
              {{ $studentUser['initials'] ?? 'ST' }}
            </div>
            @else
            <div id="tracker-buyer-avatar" class="w-9 h-9 rounded-xl bg-gradient-to-tr from-ics-800 to-ics-600 flex items-center justify-center font-bold text-white text-xs">
              {{ $studentUser['initials'] ?? 'ST' }}
            </div>
            @endif
            <div>
              <p class="font-bold text-white" id="tracker-buyer-name">{{ $studentUser['name'] ?? 'Guest Student' }}</p>
              <p class="text-[11px] text-slate-400 font-mono" id="tracker-buyer-meta">
                @if($studentUser)
                ID: {{ $studentUser['student_id'] }} / {{ $studentUser['section'] ?? $studentUser['department'] ?? 'AIS' }}
                @else
                Sign in with OnePass to activate live tracking
                @endif
              </p>
            </div>
          </div>
          <div class="flex items-center gap-4 text-xs font-mono">
            <div>
              <span class="text-[10px] text-slate-500 uppercase block">Ref Code:</span>
              <span id="tracker-badge-ref" class="font-bold text-ics-gold font-mono">{{ count($reservations) > 0 ? $reservations[0]->ref_code : 'None' }}</span>
            </div>
            <div>
              <span class="text-[10px] text-slate-500 uppercase block">Total Due:</span>
              <span id="tracker-badge-total" class="font-bold text-white">₱{{ count($reservations) > 0 ? number_format($reservations[0]->total_amount, 2) : '0.00' }}</span>
            </div>
            <div>
              <span class="text-[10px] text-slate-500 uppercase block">Current Status:</span>
              <span id="tracker-badge-status" class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-950 text-blue-300 border border-blue-800">{{ count($reservations) > 0 ? $reservations[0]->status : 'No Order' }}</span>
            </div>
          </div>
        </div>

        <!-- Shopee-Style 4-Stage Horizontal Progress Line -->
        <div class="mt-8 px-2 sm:px-6">
          <div class="relative">
            <!-- Background connecting line -->
            <div class="absolute top-5 left-0 right-0 h-1 bg-slate-800 -translate-y-1/2 rounded-full z-0"></div>
            <!-- Active colored connecting line (width controlled by JS: 0%, 33%, 66%, 100%) -->
            <div id="tracker-progress-bar-fill" class="absolute top-5 left-0 h-1 bg-gradient-to-r from-emerald-500 via-ics-gold to-blue-500 -translate-y-1/2 rounded-full z-0 transition-transform duration-500" style="width: 66%;"></div>

            <!-- Steps Grid (4 Milestones) -->
            <div class="grid grid-cols-4 relative z-10 text-center">

              <!-- Step 1: Order Placed -->
              <div id="tracker-step-1" class="flex flex-col items-center">
                <div class="tracker-step-circle w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm bg-emerald-600 text-white shadow-lg ring-4 ring-slate-900 transition-colors duration-300">
                  <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                  </svg>
                </div>
                <p class="text-xs font-bold text-white mt-2.5">Order Placed</p>
                <p class="text-[11px] text-slate-400 hidden sm:block mt-0.5">Recorded in Queue</p>
              </div>

              <!-- Step 2: Preparing & Sizing -->
              <div id="tracker-step-2" class="flex flex-col items-center">
                <div class="tracker-step-circle w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm bg-emerald-600 text-white shadow-lg ring-4 ring-slate-900 transition-colors duration-300">
                  <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                  </svg>
                </div>
                <p class="text-xs font-bold text-white mt-2.5">Sizing & Prep</p>
                <p class="text-[11px] text-slate-400 hidden sm:block mt-0.5">Stock Allocated</p>
              </div>

              <!-- Step 3: Ready for Pickup -->
              <div id="tracker-step-3" class="flex flex-col items-center">
                <div class="tracker-step-circle w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm bg-blue-600 text-white shadow-lg ring-4 ring-slate-900 transition-colors duration-300">
                  <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                  </svg>
                </div>
                <p class="text-xs font-bold text-white mt-2.5">Ready for Pickup</p>
                <p class="text-[11px] text-blue-300 hidden sm:block mt-0.5">At ICS Center</p>
              </div>

              <!-- Step 4: Claimed / Complete -->
              <div id="tracker-step-4" class="flex flex-col items-center">
                <div class="tracker-step-circle w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm bg-slate-800 text-slate-400 shadow ring-4 ring-slate-900 transition-colors duration-300">
                  <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                  </svg>
                </div>
                <p class="text-xs font-bold text-slate-400 mt-2.5">Claimed</p>
                <p class="text-[11px] text-slate-500 hidden sm:block mt-0.5">Released to Student</p>
              </div>

            </div>
          </div>
        </div>

        <!-- Dynamic Status Notification Box (Shopee-Style Shipping Update) -->
        <div class="mt-8 p-4 rounded-2xl bg-slate-950/80 border border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <div id="tracker-status-icon-box" class="w-9 h-9 rounded-xl bg-blue-950/80 text-blue-400 border border-blue-800 flex items-center justify-center flex-shrink-0">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
            <div>
              <p id="tracker-status-headline" class="text-xs font-bold text-white">
                Item Ready at ICS Student Council Center!
              </p>
              <p id="tracker-status-subtext" class="text-[11px] text-slate-400">
                Scheduled Pickup: <span id="tracker-pickup-date-display" class="text-ics-gold font-mono font-semibold">2026-10-08</span> (<span id="tracker-pickup-slot-display">10:30 AM - 12:30 PM Batch 2</span>)
              </p>
              <p class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1.5 flex-wrap">
                <span>Payment:</span>
                <span id="tracker-payment-badge" class="font-semibold text-white font-mono">Cash on Pickup</span>
              </p>
              <p id="tracker-payment-reference" class="hidden mt-1 text-[11px] text-ics-gold font-mono break-all"></p>
              <button type="button" id="tracker-receipt-link-container" onclick="icsApp.viewActiveReceipt()" class="hidden mt-1 text-[11px] font-bold text-blue-400 hover:text-blue-300 underline">View payment receipt</button>
            </div>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <button
              id="tracker-cancel-btn"
              onclick="icsApp.cancelActiveTrackedReservation()"
              class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-rose-950/80 hover:bg-rose-900 text-rose-300 border border-rose-800 transition flex items-center gap-1.5 shadow">
              <svg class="w-3.5 h-3.5 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
              <span>Cancel Reservation</span>
            </button>
            <button onclick="icsApp.openSizeGuideModal()" class="px-3 py-1.5 rounded-xl text-xs font-medium text-slate-400 hover:text-white transition">
              Fitting Info
            </button>
            <button onclick="icsApp.printActiveTrackedSlip()" class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-gradient-to-r from-ics-700 to-ics-800 hover:from-ics-600 hover:to-ics-700 text-white shadow transition flex items-center gap-1.5">
              <span>Print Slip</span>
              <svg class="w-3.5 h-3.5 text-ics-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
              </svg>
            </button>
          </div>
        </div>

      </div>
    </section>

    <!-- Toolbar: Search & Category Filter Buttons -->
    <section id="catalog-section" class="w-full max-w-[1780px] 2xl:max-w-[1920px] mx-auto px-4 sm:px-6 lg:px-8 xl:px-10 mt-6">
      <div class="bg-slate-900/90 rounded-3xl border border-slate-800/90 shadow-xl p-4 flex flex-col md:flex-row gap-4 items-center justify-between min-w-0 w-full">

        <!-- Category & Department Filters (Wrap cleanly on desktop so no labels clip) -->
        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 w-full md:w-auto flex-1 pb-1 lg:pb-0 min-w-0">
          <button
            data-cat="all"
            onclick="icsApp.setCategoryFilter('all')"
            class="cat-filter-btn flex-shrink-0 px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-bold bg-ics-700 text-white shadow transition">
            All Merch ({{ count($products) }})
          </button>
          <button
            data-cat="general"
            onclick="icsApp.setCategoryFilter('general')"
            class="cat-filter-btn flex-shrink-0 px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold bg-slate-800/80 hover:bg-slate-800 text-slate-300 transition">
            Collegiate Uniforms
          </button>
          <button
            data-cat="CICS"
            onclick="icsApp.setCategoryFilter('CICS')"
            class="cat-filter-btn flex-shrink-0 px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold bg-slate-800/80 hover:bg-slate-800 text-slate-300 transition">
            ICS Tech
          </button>
          <button
            data-cat="EDUC"
            onclick="icsApp.setCategoryFilter('EDUC')"
            class="cat-filter-btn flex-shrink-0 px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold bg-slate-800/80 hover:bg-slate-800 text-slate-300 transition">
            College of Educ
          </button>
          <button
            data-cat="BSBA"
            onclick="icsApp.setCategoryFilter('BSBA')"
            class="cat-filter-btn flex-shrink-0 px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold bg-slate-800/80 hover:bg-slate-800 text-slate-300 transition">
            Business Admin (BSBA)
          </button>
          <button
            data-cat="pe"
            onclick="icsApp.setCategoryFilter('pe')"
            class="cat-filter-btn flex-shrink-0 px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold bg-slate-800/80 hover:bg-slate-800 text-slate-300 transition">
            Athletics & PE
          </button>
          <button
            data-cat="accessory"
            onclick="icsApp.setCategoryFilter('accessory')"
            class="cat-filter-btn flex-shrink-0 px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold bg-slate-800/80 hover:bg-slate-800 text-slate-300 transition">
            Lanyards & Accessories
          </button>
        </div>

        <!-- Search Input -->
        <div class="relative w-full md:w-72">
          <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
          <input
            type="text"
            aria-label="Search the merchandise collection" id="student-search-input"
            oninput="icsApp.handleSearch(this.value)"
            placeholder="Search uniforms, jackets, pants..."
            class="w-full bg-slate-950 border border-slate-700/80 rounded-2xl pl-10 pr-4 py-2 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-ics-500 focus:ring-1 focus:ring-ics-500">
        </div>

      </div>
    </section>

    <!-- Product Grid Section -->
    <section class="w-full max-w-[1780px] 2xl:max-w-[1920px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-10 mt-5 sm:mt-8">
      <div class="collection-heading">
        <div class="flex items-baseline flex-wrap gap-x-3">
          <h2>The collection</h2>
          <span class="collection-count">{{ count($products) }} items available</span>
        </div>
        <p>Pick your style, check your fit, and reserve for campus pickup.</p>
      </div>
      <div id="catalog-grid" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-3 sm:gap-6">
        <!-- Rendered reactively via JS with initial SSR fallback -->
        @foreach($products as $product)
        <div class="product-card group bg-slate-900/90 rounded-2xl sm:rounded-3xl border border-slate-800/90 overflow-hidden shadow-md hover:border-ics-700/70 transition-colors duration-200 flex flex-col cursor-pointer active:scale-[0.99]"
          role="button" tabindex="0" aria-label="View {{ $product->name }}" onkeydown="if(event.target === this && (event.key === 'Enter' || event.key === ' ')) {event.preventDefault(); icsApp.openProductModal('{{ $product->id }}');}" data-id="{{ $product->id }}"
          data-code="{{ $product->item_code }}"
          data-category="{{ $product->category }}"
          data-dept="{{ $product->dept }}"
          onclick="icsApp.openProductModal('{{ $product->id }}')">

          <!-- Thumbnail Image Container -->
          <div class="relative aspect-square sm:aspect-[4/3] bg-slate-950 overflow-hidden">
            <img src="{{ asset($product->image_path) }}"
              alt="{{ $product->name }}"
              class="w-full h-full object-cover"
              onerror="this.src='{{ asset('images/male_polo.jpg') }}'">

            <!-- Badges -->
            <div class="absolute top-1.5 left-1.5 sm:top-3 sm:left-3 flex flex-wrap gap-1 sm:gap-1.5">
              <span class="px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-lg text-[10px] sm:text-[11px] font-semibold bg-ics-800 text-white shadow border border-ics-600 capitalize">
                {{ $product->category }}
              </span>
              @if($product->dept !== 'all')
              <span class="hidden sm:inline-block px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-slate-950/90 text-amber-300 border border-amber-500/40">
                {{ $product->dept }}
              </span>
              @endif
            </div>

          </div>

          <!-- Product Body -->
          <div class="p-2.5 sm:p-5 flex-1 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between text-[11px] text-slate-400 mb-1">
                <span class="text-amber-300 font-semibold truncate">{{ $product->item_code }}</span>
                <span class="truncate ml-1">{{ $product->gender }}</span>
              </div>
              <h3 class="text-xs sm:text-sm font-bold text-white group-hover:text-ics-300 transition-colors leading-snug line-clamp-2">
                {{ $product->name }}
              </h3>
              <p class="hidden sm:block text-xs text-slate-400 mt-1 line-clamp-2 leading-relaxed">
                {{ $product->description }}
              </p>
            </div>

            <div class="mt-2 sm:mt-4 pt-2 sm:pt-4 border-t border-slate-800/80 flex flex-col gap-2">
              <div class="flex items-center justify-between gap-1.5">
                <div>
                  <p class="text-[11px] text-slate-400 font-medium">Price</p>
                  <p class="text-xs sm:text-base font-extrabold text-white tabular-nums">
                    ₱{{ number_format($product->price, 2) }}
                  </p>
                </div>

                <!-- Stock status badge -->
                <div class="text-right">
                  @if($product->current_stock <= 0)
                    <span id="prod-stock-badge-{{ $product->id }}" class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-900/90 text-rose-200 border border-rose-700">Out of Stock</span>
                  @elseif($product->current_stock < 20)
                    <span id="prod-stock-badge-{{ $product->id }}" class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-900/90 text-amber-200 border border-amber-600">Low Stock ({{ $product->current_stock }})</span>
                  @else
                    <span id="prod-stock-badge-{{ $product->id }}" class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-900/90 text-emerald-200 border border-emerald-700">In Stock ({{ $product->current_stock }})</span>
                  @endif
                </div>
              </div>

              <button
                id="prod-reserve-btn-{{ $product->id }}"
                type="button"
                {{ $product->current_stock <= 0 ? 'disabled' : '' }}
                onclick="event.stopPropagation(); icsApp.openProductModal('{{ $product->id }}')"
                class="w-full px-2 sm:px-3.5 py-1.5 sm:py-2 rounded-lg sm:rounded-xl text-[11px] sm:text-xs font-bold bg-ics-800 hover:bg-ics-700 text-white transition-colors flex items-center justify-center gap-1 shadow {{ $product->current_stock <= 0 ? 'opacity-50 cursor-not-allowed' : '' }}">
                <span>Reserve</span>
                <svg aria-hidden="true" class="w-3 h-3 sm:w-3.5 sm:h-3.5 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
              </button>
            </div>

          </div>

        </div>
        @endforeach
      </div>
      <div id="catalog-empty-state" class="hidden catalog-empty" role="status"><h3>No matching items yet.</h3><p>Try a different search or browse the whole collection.</p><button type="button" class="ics-button" onclick="icsApp.setCategoryFilter('all'); icsApp.handleSearch(''); document.getElementById('student-search-input').value = '';">View all merchandise</button></div>
    </section>

  </main>

  <!-- ======================================================== -->
  <!-- INSTITUTIONAL FOOTER & LIVE VISITOR TELEMETRY (STOREFRONT) -->
  <!-- ======================================================== -->
  @php
    $storeVisitorStats = $visitorStats ?? [
      'today' => 0, 'week' => 0, 'month' => 0, 'year' => 0,
      'total' => 0, 'views_today' => 0, 'total_views' => 0, 'online_now' => 0,
    ];
    $storeOdometerDigits = str_split(str_pad((string) ((int) ($storeVisitorStats['total'] ?? 0)), 6, '0', STR_PAD_LEFT));
  @endphp
  <footer id="storefront-about-footer" class="mt-14 border-t border-slate-800/90 bg-[#080a0f] text-slate-300">
    <!-- Pre-Footer CTA Band -->
    <div class="relative overflow-hidden border-b border-slate-800/80 bg-gradient-to-b from-[#17090e] via-[#0f080c] to-[#080a0f]">
      <div class="w-full max-w-[1780px] 2xl:max-w-[1920px] mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 text-center space-y-4">
        <p class="text-[11px] font-mono font-bold uppercase tracking-[0.24em] text-rose-400">Integrated Computer Society &bull; Official Campus Merch</p>
        <h2 class="text-2xl sm:text-4xl font-black text-white font-display tracking-tight max-w-2xl mx-auto leading-tight">
          Reserve your official ICS gear in minutes.
        </h2>
        <p class="text-xs sm:text-sm text-slate-400 max-w-xl mx-auto leading-relaxed">
          Sign in with <strong class="text-slate-200">OnePass</strong>, choose your uniform sizes, verify payment online or on pickup, and track your release live.
        </p>
        <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
          @if(!empty($studentUser) && !empty($studentUser['onepass_authenticated']))
            @if(!empty($isAdminUser))
            <a href="{{ route('admin') }}" class="px-5 py-2.5 rounded-lg bg-ics-700 hover:bg-ics-600 text-white text-xs font-mono font-bold uppercase tracking-wider transition shadow-lg">
              Open Admin Console
            </a>
            @else
            <a href="#catalog-section" class="px-5 py-2.5 rounded-lg bg-ics-700 hover:bg-ics-600 text-white text-xs font-mono font-bold uppercase tracking-wider transition shadow-lg">
              Browse Merchandise
            </a>
            @endif
          @else
          <a href="{{ route('oauth.login') }}" class="px-5 py-2.5 rounded-lg bg-ics-700 hover:bg-ics-600 text-white text-xs font-mono font-bold uppercase tracking-wider transition shadow-lg">
            Sign In with OnePass
          </a>
          @endif
          <button type="button" onclick="icsApp.openSizeGuideModal()" class="px-5 py-2.5 rounded-lg bg-slate-950/90 hover:bg-slate-900 border border-slate-700 text-slate-200 text-xs font-mono font-bold uppercase tracking-wider transition">
            Open Size Guide
          </button>
        </div>
      </div>
    </div>

    <!-- Main Footer Columns: Brand & Partnerships + Legal + Institutional + Live Visitor Counter -->
    <div class="w-full max-w-[1780px] 2xl:max-w-[1920px] mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-12 gap-10 items-start">

        <!-- Column 1: Brand Identity & Partnerships -->
        <div class="xl:col-span-4 space-y-4">
          <div class="flex items-center gap-2.5">
            <img src="{{ asset('images/ics-logo.png') }}" alt="ICS Logo" class="w-7 h-7 object-contain">
            <span class="text-lg font-black text-white font-display tracking-tight">ICS Merch Store<span class="text-rose-500">.</span></span>
          </div>
          <p class="text-xs sm:text-sm text-slate-400 leading-relaxed max-w-sm">
            The official apparel &amp; merchandise reservation platform for the Integrated Computer Society at Navotas Polytechnic College. Built with OnePass OIDC Single Sign-On and RA 10173 compliance.
          </p>
          <div class="flex flex-wrap items-center gap-2.5 pt-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-800 text-[11px] font-semibold text-slate-300">
              <span class="w-2 h-2 rounded-full bg-emerald-400"></span>Navotas Polytechnic College
            </span>
            <a href="https://onepass-gdbe.onrender.com/" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-800 hover:border-rose-500/50 text-[11px] font-semibold text-slate-300 hover:text-white transition">
              <span class="w-2 h-2 rounded-full bg-rose-500"></span>OnePass Partner &nearr;
            </a>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-800 text-[11px] font-semibold text-slate-300">
              <span class="w-2 h-2 rounded-full bg-amber-400"></span>PayMongo Sandbox
            </span>
          </div>
        </div>

        <!-- Column 2: Partnerships & Legal -->
        <div class="xl:col-span-2 space-y-3">
          <h4 class="text-[11px] font-mono font-bold uppercase tracking-[0.2em] text-rose-400">Documentation</h4>
          <ul class="space-y-2.5 text-sm text-slate-400">
            <li><a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener noreferrer" class="hover:text-white transition">Privacy Policy (RA 10173)</a></li>
            <li><a href="{{ route('legal.terms') }}" target="_blank" rel="noopener noreferrer" class="hover:text-white transition">Terms of Service</a></li>
            <li><a href="https://onepass-gdbe.onrender.com/" target="_blank" rel="noopener noreferrer" class="hover:text-white transition">OnePass OIDC SSO</a></li>
            <li><button type="button" onclick="icsApp.openSizeGuideModal()" class="hover:text-white transition text-left">Apparel Size Guide</button></li>
          </ul>
        </div>

        <!-- Column 3: Institutional -->
        <div class="xl:col-span-2 space-y-3">
          <h4 class="text-[11px] font-mono font-bold uppercase tracking-[0.2em] text-rose-400">Institutional</h4>
          <ul class="space-y-2.5 text-sm text-slate-400">
            <li><a href="{{ route('oauth.login') }}" class="hover:text-white transition">Student Member Login</a></li>
            <li><a href="https://onepass-gdbe.onrender.com/onepass/login" target="_blank" rel="noopener noreferrer" class="hover:text-white transition">OnePass Registration</a></li>
            <li><button type="button" onclick="icsApp.openSupportModal()" class="hover:text-white transition text-left">Student Support Desk</button></li>
            @if(!empty($isAdminUser))
            <li><a href="{{ route('admin') }}" class="text-amber-300 hover:text-amber-200 font-semibold transition">Executive Administration &rarr;</a></li>
            @endif
          </ul>
        </div>

        <!-- Column 4: Live Visitor Counter (Real devices, 24h cooldown) -->
        <div class="xl:col-span-4">
          <div class="rounded-2xl bg-slate-950/90 border border-slate-800/90 p-4 sm:p-5 space-y-3.5 shadow-xl">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[11px] font-mono font-bold uppercase tracking-[0.18em] text-amber-300">Visitor Counter</span>
              <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-950/90 border border-emerald-800/70 text-[10px] font-mono font-bold text-emerald-300">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                <span id="store-visitor-online">{{ number_format($storeVisitorStats['online_now'] ?? 0) }}</span> Online
              </span>
            </div>

            <div id="store-visitor-odometer" class="flex items-center justify-center gap-1 py-2 rounded-xl bg-[#05070b] border border-slate-800/80" aria-label="Total unique visitors">
              @foreach($storeOdometerDigits as $digit)
              <span class="w-8 h-10 rounded-md bg-gradient-to-b from-slate-800 via-slate-950 to-slate-900 border border-slate-700/80 flex items-center justify-center font-mono text-lg font-black text-white">{{ $digit }}</span>
              @endforeach
            </div>

            <div class="grid grid-cols-5 gap-1.5 text-center font-mono">
              <div class="p-2 rounded-xl bg-slate-900/90 border border-slate-800">
                <span class="block text-[9px] uppercase text-emerald-400 font-bold">Today</span>
                <span id="store-visitor-today" class="text-sm font-black text-white">{{ number_format($storeVisitorStats['today'] ?? 0) }}</span>
              </div>
              <div class="p-2 rounded-xl bg-slate-900/90 border border-slate-800">
                <span class="block text-[9px] uppercase text-cyan-400 font-bold">Week</span>
                <span id="store-visitor-week" class="text-sm font-black text-white">{{ number_format($storeVisitorStats['week'] ?? 0) }}</span>
              </div>
              <div class="p-2 rounded-xl bg-slate-900/90 border border-slate-800">
                <span class="block text-[9px] uppercase text-blue-400 font-bold">Month</span>
                <span id="store-visitor-month" class="text-sm font-black text-white">{{ number_format($storeVisitorStats['month'] ?? 0) }}</span>
              </div>
              <div class="p-2 rounded-xl bg-slate-900/90 border border-slate-800">
                <span class="block text-[9px] uppercase text-purple-400 font-bold">Year</span>
                <span id="store-visitor-year" class="text-sm font-black text-white">{{ number_format($storeVisitorStats['year'] ?? 0) }}</span>
              </div>
              <div class="p-2 rounded-xl bg-ics-950/60 border border-ics-800/70">
                <span class="block text-[9px] uppercase text-amber-300 font-bold">Total</span>
                <span id="store-visitor-total" class="text-sm font-black text-amber-300">{{ number_format($storeVisitorStats['total'] ?? 0) }}</span>
              </div>
            </div>
            <p class="text-[10px] font-mono text-slate-500 text-center">Real devices only &bull; 1 count per device every 24h</p>
          </div>
        </div>
      </div>

      @if(!empty($isAdminUser) && !empty($adminFooterStats))
      <!-- Admin-Only Sales Strip (Strictly hidden from students & guests) -->
      <div id="store-admin-only-summary" class="mt-8 p-4 rounded-2xl bg-[#120b10] border border-ics-800/70 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-center gap-2.5">
          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase bg-rose-950 text-rose-300 border border-rose-700/70">Admin Only</span>
          <span class="text-xs text-slate-300 font-semibold">Live Storefront Sales &amp; Stock Snapshot</span>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 font-mono text-xs">
          <div class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800">
            <span class="text-[10px] text-cyan-400 block uppercase">Total Sold</span>
            <strong class="text-white text-sm">{{ number_format($adminFooterStats['total_sold']) }}</strong>
          </div>
          <div class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800">
            <span class="text-[10px] text-emerald-400 block uppercase">Total Revenue</span>
            <strong class="text-emerald-300 text-sm">₱{{ number_format($adminFooterStats['total_revenue'], 2) }}</strong>
          </div>
          <div class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800">
            <span class="text-[10px] text-emerald-300 block uppercase">On-Hand Stock</span>
            <strong class="text-white text-sm">{{ number_format($adminFooterStats['total_stock']) }}</strong>
          </div>
          <div class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800">
            <span class="text-[10px] text-amber-400 block uppercase">Reserved</span>
            <strong class="text-amber-300 text-sm">{{ number_format($adminFooterStats['total_reserved']) }}</strong>
          </div>
        </div>
      </div>
      @endif
    </div>

    <!-- Bottom Institutional Copyright & Service Status Bar -->
    <div class="border-t border-slate-800/80 bg-[#05070b]">
      <div class="w-full max-w-[1780px] 2xl:max-w-[1920px] mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs font-mono text-slate-500">
        <span>&copy; {{ date('Y') }} ICS Merch Store &middot; Integrated Computer Society &middot; Navotas Polytechnic College</span>
        <span class="inline-flex items-center gap-2 text-emerald-400">
          <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
          Public service status
        </span>
      </div>
    </div>
  </footer>

  <!-- MODAL: PRODUCT DETAIL & SIZE SELECTOR (STUDENT VIEW) -->
  <!-- ======================================================== -->
  <div id="product-modal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-start justify-center p-4">
    <div class="my-auto bg-slate-900 border border-slate-800 rounded-3xl max-w-2xl w-full p-6 shadow-2xl relative text-left">
      <!-- High-contrast Extreme Corner Close Button -->
      <button
        type="button"
        onclick="icsApp.closeProductModal()"
        class="absolute top-3.5 right-3.5 sm:top-4 sm:right-4 z-50 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-slate-950 text-white hover:bg-rose-600 hover:text-white border-2 border-slate-700/90 hover:border-rose-500 shadow-2xl flex items-center justify-center transition-colors duration-200 cursor-pointer active:scale-95 group focus:outline-none focus:ring-2 focus:ring-rose-500/50"
        title="Close (Esc)">
        <svg class="w-5 h-5 text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 items-start">
        <!-- Photo -->
        <div class="aspect-square bg-slate-950 rounded-2xl overflow-hidden border border-slate-800 shadow relative group cursor-pointer" onclick="icsApp.openReceiptViewModalDirect(document.getElementById('modal-product-img').src)" title="Click to view full photo & zoom">
          <img id="modal-product-img" src="{{ asset('images/male_polo.jpg') }}" alt="Product" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
          <div class="absolute bottom-2.5 right-2.5 px-2 py-0.5 rounded-lg bg-slate-950/85 border border-slate-700/80 text-[10px] font-mono text-cyan-300 flex items-center gap-1 shadow pointer-events-none">
            <svg class="w-3.5 h-3.5 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
            <span>Click to Zoom</span>
          </div>
        </div>

        <!-- Details -->
        <div class="space-y-4">
          <div>
            <div class="flex items-center gap-2 mb-1">
              <span id="modal-product-code" class="text-xs font-mono text-ics-gold font-bold"></span>
              <span id="modal-product-cat" class="px-2 py-0.5 rounded text-[10px] font-bold bg-ics-900 text-ics-300 uppercase"></span>
            </div>
            <h3 id="modal-product-name" class="text-lg font-black text-white font-display leading-tight"></h3>
            <p id="modal-product-price" class="text-xl font-black text-ics-gold font-mono mt-1"></p>
          </div>

          <p id="modal-product-desc" class="text-xs text-slate-300 leading-relaxed"></p>
          <div class="text-[11px] text-slate-400">
            <span>Material: </span><strong id="modal-product-material" class="text-slate-200"></strong>
          </div>

          <!-- Size Selection -->
          <div>
            <div class="flex items-center justify-between mb-2">
              <span class="text-xs font-bold text-slate-200">Choose Size:</span>
              <button onclick="icsApp.openSizeGuideModal()" class="text-[11px] text-amber-300 hover:underline inline-flex items-center gap-1">
                <span>Size Chart</span>
                <svg aria-hidden="true" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
              </button>
            </div>
            <div id="modal-sizes-grid" class="flex flex-wrap gap-2">
              <!-- Rendered via JS -->
            </div>
            <p id="modal-size-price-note" class="hidden text-[11px] text-slate-400 mt-1.5">
              Original price applies to XS–M. Larger sizes add +₱20 per step (L to 3XL).
            </p>
          </div>

          <!-- Quantity Stepper -->
          <div>
            <span class="text-xs font-bold text-slate-200 block mb-2">Quantity:</span>
            <div class="flex flex-wrap items-center gap-3">
              <div class="flex items-center border border-slate-700 rounded-xl bg-slate-950 p-1">
                <button onclick="icsApp.adjustQty(-1)" class="w-7 h-7 rounded-lg bg-slate-800 text-white font-bold flex items-center justify-center hover:bg-slate-700">-</button>
                <span id="modal-product-qty" class="w-10 text-center font-mono font-bold text-white text-xs">1</span>
                <button onclick="icsApp.adjustQty(1)" class="w-7 h-7 rounded-lg bg-slate-800 text-white font-bold flex items-center justify-center hover:bg-slate-700">+</button>
              </div>
              <div class="text-xs font-mono text-slate-400">
                Subtotal: <strong id="modal-product-subtotal" class="text-white">₱0.00</strong>
              </div>
            </div>
          </div>

          <!-- Add to Cart CTA -->
          <button
            id="modal-add-to-cart-btn"
            onclick="icsApp.addToCartFromModal()"
            class="w-full py-3 rounded-2xl bg-gradient-to-r from-ics-700 to-ics-800 hover:from-ics-600 hover:to-ics-700 text-white text-xs font-bold shadow-lg transition flex items-center justify-center gap-2 border border-ics-600">
            <svg class="w-4 h-4 text-ics-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
            </svg>
            <span>Add to Reservation Cart</span>
          </button>

        </div>
      </div>

    </div>
  </div>

  <!-- ======================================================== -->
  <!-- MODAL: INTERACTIVE SIZE GUIDE TABLE (DUAL UNIT TOGGLE) -->
  <!-- ======================================================== -->
  <div id="size-guide-modal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-start justify-center p-4">
    <div class="my-auto bg-slate-900 border border-slate-800 rounded-3xl max-w-2xl w-full p-6 shadow-2xl relative text-left">
      <div class="flex items-center justify-between pb-3 border-b border-slate-800">
        <div>
          <h3 class="text-base font-black text-white font-display">
            Official ICS Apparel Sizing Guide
          </h3>
          <p class="text-xs text-slate-400">Accurate anatomical dimensions for campus uniforms and apparel</p>
        </div>
        <button onclick="icsApp.closeSizeGuideModal()" class="text-slate-400 hover:text-white p-1">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Unit Switcher -->
      <div class="flex flex-wrap items-center justify-between gap-3 mt-4">
        <div class="flex gap-2">
          <button id="size-tab-tops" onclick="icsApp.setSizeTab('tops')" class="px-3 py-1 rounded-xl text-xs font-bold bg-ics-800 text-white">Tops & Jackets</button>
          <button id="size-tab-bottoms" onclick="icsApp.setSizeTab('bottoms')" class="px-3 py-1 rounded-xl text-xs font-bold bg-slate-800 text-slate-400">Slacks & Skirts</button>
        </div>
        <div class="bg-slate-950 p-1 rounded-xl border border-slate-800 flex items-center text-xs">
          <button id="unit-btn-in" onclick="icsApp.setSizeUnit('in')" class="px-2.5 py-1 rounded-lg font-bold bg-ics-700 text-white">Inches (in)</button>
          <button id="unit-btn-cm" onclick="icsApp.setSizeUnit('cm')" class="px-2.5 py-1 rounded-lg font-bold text-slate-400">Centimeters (cm)</button>
        </div>
      </div>

      <!-- Sizing Table -->
      <div class="overflow-x-auto mt-4">
        <table id="size-guide-table" class="w-full text-center text-xs border border-slate-800 rounded-xl overflow-hidden">
          <!-- Rendered dynamically via JS -->
        </table>
      </div>

      <div class="mt-4 pt-3 border-t border-slate-800 text-[11px] text-slate-400 flex items-center justify-between">
        <span>* Measurements allow &plusmn; 0.5 in tolerance.</span>
        <button onclick="icsApp.closeSizeGuideModal()" class="px-4 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold">Close Guide</button>
      </div>
    </div>
  </div>

  <!-- ======================================================== -->
  <!-- DRAWER: RESERVATION CART & CHECKOUT -->
  <!-- ======================================================== -->
  <div id="cart-drawer" class="hidden fixed inset-0 z-50 overflow-hidden bg-slate-950/70 backdrop-blur-sm">
    <div class="absolute inset-y-0 right-0 max-w-full flex pl-10">
      <div class="w-screen max-w-md bg-slate-900 border-l border-ics-900 shadow-2xl flex flex-col">

        <!-- Drawer Header -->
        <div class="p-5 border-b border-slate-800 flex items-center justify-between bg-slate-950/60">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-ics-800 border border-ics-600 flex items-center justify-center text-white">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
              </svg>
            </div>
            <div>
              <h3 class="text-sm font-black text-white font-display">Student Reservation Cart</h3>
              <p class="text-[10px] text-ics-gold font-mono" id="cart-item-count-text">0 items selected</p>
            </div>
          </div>
          <button onclick="icsApp.closeCartDrawer()" class="text-slate-400 hover:text-white p-1">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <!-- Cart Items List -->
        <div id="cart-items-container" class="flex-1 overflow-y-auto p-4 space-y-3">
          <!-- Rendered dynamically -->
        </div>

        <!-- Drawer Footer & Checkout Action -->
        <div class="p-5 border-t border-slate-800 bg-slate-950/80 space-y-2.5">
          <div class="flex justify-between text-xs text-slate-400">
            <span>Items Subtotal:</span>
            <span id="cart-subtotal" class="font-mono text-white font-bold">₱0.00</span>
          </div>
          <div class="flex justify-between text-xs text-slate-400">
            <span class="flex items-center gap-1">
              <span>Additional Reservation Fee:</span>
              <span class="text-[10px] text-ics-gold font-mono">(Handling)</span>
            </span>
            <span id="cart-fee" class="font-mono text-ics-gold font-bold">₱10.00</span>
          </div>
          <div class="flex justify-between text-sm font-black text-white pt-2 border-t border-slate-800/80">
            <span>Grand Total Amount:</span>
            <span id="cart-grandtotal" class="font-mono text-ics-gold text-base">₱0.00</span>
          </div>

          <button
            id="checkout-drawer-btn"
            onclick="icsApp.openCheckoutModal()"
            class="w-full py-3 rounded-2xl bg-gradient-to-r from-ics-gold via-yellow-400 to-amber-300 hover:opacity-95 text-ics-dark text-xs font-black shadow-xl transition flex items-center justify-center gap-2 mt-2">
            <span>Proceed to Student Checkout</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
            </svg>
          </button>
        </div>

      </div>
    </div>
  </div>

  <!-- ======================================================== -->
  <!-- MODAL: LOGIN REQUIRED PROMPT (GUEST AUTH GUARD) -->
  <!-- ======================================================== -->
  <div id="login-prompt-modal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-md flex items-center justify-center p-4">
    <div class="bg-gradient-to-b from-slate-900 to-slate-950 border border-slate-800 rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl relative text-center">

      <!-- Close Button -->
      <button onclick="icsApp.closeLoginPromptModal()" class="absolute top-4 right-4 text-slate-400 hover:text-white p-2 rounded-xl hover:bg-slate-800 transition">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>

      <!-- Glowing Icon (ICS Black & Red Design) -->
      <div class="w-16 h-16 mx-auto rounded-3xl bg-gradient-to-tr from-ics-700 to-ics-crimson p-0.5 shadow-xl shadow-ics-950/60 flex items-center justify-center mb-4">
        <div class="w-full h-full bg-slate-950 rounded-[22px] flex items-center justify-center">
          <svg class="w-8 h-8 text-ics-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
          </svg>
        </div>
      </div>

      <!-- Badge (ICS Black & Red Design) -->
      <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-ics-950 border border-ics-800 text-ics-300 text-xs font-mono font-bold mb-3">
        <span class="w-2 h-2 rounded-full bg-ics-gold animate-pulse"></span>
        <span>OnePass Single Sign-On Required</span>
      </div>

      <h3 id="login-prompt-title" class="text-lg font-black text-white font-display">
        Student Login Required
      </h3>
      <p id="login-prompt-desc" class="text-xs text-slate-400 mt-2 leading-relaxed">
        You can freely browse uniforms and add items to your cart, but completing a reservation requires signing in with your official OnePass student account.
      </p>

      <div class="mt-4 p-3 rounded-2xl bg-slate-950/80 border border-slate-800/80 text-left text-[11px] text-slate-300 flex items-center gap-2.5">
        <div class="w-7 h-7 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center flex-shrink-0">
          <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
          </svg>
        </div>
        <span id="login-prompt-tip">Your cart items and size selections are preserved safely in your session.</span>
      </div>

      <!-- Action Buttons -->
      <div class="mt-6 space-y-2.5">
        <a
          href="{{ route('oauth.login') }}"
          class="w-full py-3 px-4 rounded-2xl bg-gradient-to-r from-ics-700 via-ics-crimson to-ics-800 hover:from-ics-600 hover:to-ics-700 text-white text-xs font-black shadow-xl shadow-ics-950/60 transition flex items-center justify-center gap-2 group active:scale-95 border border-ics-600/70">
          <svg class="w-4 h-4 text-ics-gold group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
          </svg>
          <span>Continue with OnePass SSO</span>
        </a>

        <!-- Register on OnePass Hyperlink 
        <div class="pt-2 pb-1 border-t border-slate-800/80 flex flex-col items-center justify-center gap-1.5 text-center">
          <p class="text-[11px] text-slate-400">Don't have an official student account yet?</p>
          <a
            href="https://onepass-gdbe.onrender.com/onepass/login"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-ics-gold hover:text-amber-300 text-xs font-bold border border-slate-700 transition shadow-md">
            <span>Register on OnePass</span>
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
            </svg>
          </a>
        </div>
-->
        <button
          type="button"
          onclick="icsApp.closeLoginPromptModal()"
          class="w-full py-2.5 px-4 rounded-2xl bg-slate-800/80 hover:bg-slate-800 text-slate-300 text-xs font-semibold border border-slate-700/80 transition">
          Continue Browsing Catalog
        </button>
      </div>

    </div>
  </div>

  <!-- ======================================================== -->
  <!-- MODAL: STUDENT CHECKOUT FORM -->
  <!-- ======================================================== -->
  <div id="checkout-modal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl max-w-xl w-full p-6 shadow-2xl relative text-left">
      <div class="flex items-center justify-between pb-3 border-b border-slate-800">
        <div>
          <h3 class="text-base font-black text-white font-display">Complete your reservation</h3>
          <p class="text-xs text-slate-400">Choose a pickup schedule and payment method.</p>
        </div>
        <button onclick="icsApp.closeCheckoutModal()" class="text-slate-400 hover:text-white p-1">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <form id="checkout-form" onsubmit="icsApp.submitReservation(event)" class="mt-4 space-y-3.5">
        <div id="checkout-error" class="hidden payment-notice payment-notice-error" role="alert" tabindex="-1"></div>
        <!-- Logged-in Student Account (Automatic) -->
        @php
        $activeStudent = session('student_user') ?? [
          'name' => 'Guest Student',
          'student_id' => '2026-00000',
          'department' => 'Integrated Computer Society',
          'year_level' => '1st Year',
          'section' => '1A',
          'contact' => '',
          'avatar' => null,
          'initials' => 'GS'
        ];
        @endphp
        <div class="checkout-student p-3.5 rounded-2xl bg-slate-950/90 border border-slate-800 flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <div id="chk-display-avatar" class="w-10 h-10 rounded-xl bg-gradient-to-tr from-ics-800 to-ics-600 flex items-center justify-center text-white font-black text-sm shadow overflow-hidden flex-shrink-0">
              @if(!empty($activeStudent['avatar']))
              <img src="{{ $activeStudent['avatar'] }}" alt="{{ $activeStudent['name'] }}" onerror="this.style.display='none'; document.getElementById('chk-avatar-initials')?.classList.remove('hidden');" class="w-full h-full object-cover" id="chk-avatar-img">
              <span id="chk-avatar-initials" class="hidden">{{ $activeStudent['initials'] ?? 'ST' }}</span>
              @else
              <span id="chk-avatar-initials">{{ $activeStudent['initials'] ?? 'ST' }}</span>
              @endif
            </div>
            <div>
              <div class="flex items-center gap-2">
                <p class="text-xs font-bold text-white" id="chk-display-name">{{ $activeStudent['name'] }}</p>
                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-950 text-emerald-300 border border-emerald-800">
                  Verified Student
                </span>
              </div>
              <p class="text-[11px] text-slate-400 font-mono mt-0.5" id="chk-display-id">
                Student ID: {{ $activeStudent['student_id'] }} &bull; {{ $activeStudent['section'] ?? 'AIS' }} ({{ $activeStudent['year_level'] ?? '2nd Year' }})
              </p>
            </div>
          </div>
          <button type="button" onclick="icsApp.openStudentLoginModal()" class="text-[10px] text-ics-gold hover:underline font-semibold uppercase flex items-center gap-1">
            <span>Change</span>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
          </button>
        </div>

        <!-- Hidden pre-filled student inputs -->
        <input type="hidden" id="chk-name" value="{{ $activeStudent['name'] ?? '' }}">
        <input type="hidden" id="chk-id" value="{{ $activeStudent['student_id'] ?? '' }}">
        <input type="hidden" id="chk-dept" value="{{ $activeStudent['department'] ?? '' }}">
        <input type="hidden" id="chk-year" value="{{ $activeStudent['year_level'] ?? '' }}">
        <input type="hidden" id="chk-contact" value="{{ $activeStudent['contact'] ?? 'Verified Student' }}">

        <div>
          <label class="block text-[11px] font-bold text-slate-300 uppercase mb-1">Scheduled Pickup Date *</label>
          <input type="date" id="chk-date" min="{{ date('Y-m-d') }}" value="{{ date('Y-m-d', strtotime('+2 days')) }}" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
        </div>

        <div>
          <label class="block text-[11px] font-bold text-slate-300 uppercase mb-1">Pickup Time Window</label>
          <select id="chk-slot" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
            <option value="08:30 AM - 10:30 AM (Batch 1 Morning)">08:30 AM - 10:30 AM (Batch 1 Morning)</option>
            <option value="10:30 AM - 12:30 PM (Batch 2 Midday)" selected>10:30 AM - 12:30 PM (Batch 2 Midday)</option>
            <option value="01:30 PM - 03:30 PM (Batch 3 Afternoon)">01:30 PM - 03:30 PM (Batch 3 Afternoon)</option>
            <option value="03:30 PM - 05:00 PM (Batch 4 Late Afternoon)">03:30 PM - 05:00 PM (Batch 4 Late Afternoon)</option>
          </select>
        </div>

        <div>
          <label class="block text-[11px] font-bold text-slate-300 uppercase mb-1">Additional Notes</label>
          <input type="text" id="chk-notes" placeholder="e.g. Paid in advance, fitting required..." class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
        </div>

        <!-- PAYMENT METHOD SELECTION (PAYMONGO INSPIRED LAYOUT) -->
        <div class="pt-2">
          <!-- Order & Customer Header Breakdown (PayMongo Style) -->
          <div class="checkout-summary p-4 rounded-2xl bg-gradient-to-br from-slate-950 via-slate-900 to-blue-950/40 border border-slate-800 shadow-inner mb-3">
            <div class="flex items-start justify-between gap-3 border-b border-slate-800 pb-3">
              <div class="flex items-center gap-3">
                <div id="pm-header-initials" class="w-10 h-10 rounded-xl bg-blue-600/20 border border-blue-500/30 flex items-center justify-center text-blue-400 font-black text-sm">
                  {{ $activeStudent['initials'] ?? 'IC' }}
                </div>
                <div>
                  <h4 class="text-xs font-black text-white uppercase tracking-wider" id="pm-header-order-title">ICS Merchandise Order</h4>
                  <p class="text-[10px] text-slate-400">
                    Billed to <strong class="text-white" id="pm-header-billed-name">{{ $activeStudent['name'] ?? 'ICS Student' }}</strong>, 
                    <span class="text-blue-300 font-mono" id="pm-header-billed-email">{{ $activeStudent['email'] ?? (($activeStudent['student_id'] ?? 'student') . '@student.npc.edu.ph') }}</span>
                  </p>
                </div>
              </div>
              <div class="text-right">
                <span class="text-[9px] uppercase tracking-wider text-slate-400 block font-semibold">Total Due</span>
                <span class="text-base font-black text-emerald-400 font-mono" id="pm-header-total-due">₱0.00</span>
              </div>
            </div>

            <!-- Breakdown Summary Rows -->
            <div class="pt-2.5 space-y-1.5 text-[11px]">
              <div class="flex items-center justify-between text-slate-300">
                <span class="text-slate-400">ICS Apparel & Merch Reservation (<span id="pm-summary-student-name">{{ $activeStudent['name'] ?? 'ICS Student' }}</span>)</span>
                <span class="font-mono font-semibold text-white" id="pm-breakdown-subtotal">₱0.00</span>
              </div>
              <div class="flex items-center justify-between text-slate-300">
                <span class="text-slate-400">Subtotal</span>
                <span class="font-mono font-semibold text-white" id="pm-breakdown-subtotal-val">₱0.00</span>
              </div>
              <div class="flex items-center justify-between text-slate-300">
                <span class="text-slate-400">Reservation fee</span><span class="font-mono text-ics-gold">₱10.00</span>
              </div>
            </div>
          </div>

          <!-- Payment Method Category Selection -->
          <div class="space-y-2 mb-3">
            <div class="flex items-center justify-between">
              <label class="block text-[11px] font-bold text-slate-300 uppercase tracking-wide">Select Payment Method *</label>
              <span class="text-[9px] font-mono px-2 py-0.5 rounded-full bg-blue-950 text-blue-300 border border-blue-800">Choose how to pay</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
              <!-- Category: Card (Mastercard / Visa) -->
              <label class="cursor-pointer">
                <input type="radio" name="chk_payment_method" value="Debit/Credit Card" onchange="icsApp.togglePaymentMethod('card')" class="peer sr-only">
                <div class="p-3 rounded-2xl bg-slate-950 border-2 border-slate-800 peer-checked:border-indigo-500 peer-checked:bg-indigo-950/30 hover:border-slate-700 transition flex items-center justify-between">
                  <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-indigo-600/20 border border-indigo-500/40 text-indigo-400 flex items-center justify-center">
                      <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2" stroke-width="2"/><path d="M3 10h18" stroke-width="2"/></svg>
                    </div>
                    <div>
                      <p class="text-xs font-bold text-white">Card</p>
                      <p class="text-[9px] text-slate-400 font-mono">Mastercard &bull; Visa</p>
                    </div>
                  </div>
                  <span class="w-4 h-4 rounded-full border border-slate-700 peer-checked:border-indigo-400 peer-checked:bg-indigo-500 flex items-center justify-center"></span>
                </div>
              </label>

              <!-- Category: E-Wallets (GCash & Maya) -->
              <label class="cursor-pointer">
                <input type="radio" name="chk_payment_method" value="GCash Online" onchange="icsApp.togglePaymentMethod('gcash')" class="peer sr-only">
                <div class="p-3 rounded-2xl bg-slate-950 border-2 border-slate-800 peer-checked:border-blue-500 peer-checked:bg-blue-950/30 hover:border-slate-700 transition flex items-center justify-between">
                  <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-blue-600/20 border border-blue-500/40 text-blue-400 flex items-center justify-center">
                      <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="7" y="2" width="10" height="20" rx="2" stroke-width="2"/><path d="M11 18h2" stroke-width="2" stroke-linecap="round"/></svg>
                    </div>
                    <div>
                      <p class="text-xs font-bold text-white">E-Wallets</p>
                      <p class="text-[9px] text-slate-400 font-mono">GCash &bull; Maya</p>
                    </div>
                  </div>
                  <span class="w-4 h-4 rounded-full border border-slate-700 peer-checked:border-blue-400 peer-checked:bg-blue-500 flex items-center justify-center"></span>
                </div>
              </label>
            </div>

            <!-- Alternative: Cash on Pickup -->
            <label class="cursor-pointer block">
              <input type="radio" name="chk_payment_method" value="Cash on Pickup" checked onchange="icsApp.togglePaymentMethod('cash')" class="peer sr-only">
              <div class="p-2.5 px-3 rounded-2xl bg-slate-950 border-2 border-slate-800 peer-checked:border-amber-400 peer-checked:bg-amber-950/20 hover:border-slate-700 transition flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                  <div class="w-6 h-6 rounded-lg bg-amber-950 text-amber-400 flex items-center justify-center text-xs font-bold border border-amber-800">
                    ₱
                  </div>
                  <div>
                    <span class="text-xs font-bold text-white">Cash on Pickup</span>
                    <span class="text-[10px] text-slate-400 ml-1.5">(Pay at ICS Student Council Booth)</span>
                  </div>
                </div>
                <span class="text-[9px] font-mono px-2 py-0.5 rounded bg-slate-900 text-slate-400 border border-slate-800">School Pickup</span>
              </div>
            </label>
          </div>
        </div>

        <!-- ======================================================== -->
        <!-- DEBIT / CREDIT CARD PAYMONGO-STYLE FORM SECTION -->
        <!-- ======================================================== -->

        <div id="card-payment-box" class="hidden payment-card-choice">
          <div class="payment-card-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18M7 15h4"/></svg></div>
          <h4>Pay with your card</h4><p>Continue to the payment portal to complete your card checkout. Keep this tab open; your confirmation will appear here.</p>
          <button type="button" class="ics-button" onclick="icsApp.openSandboxSimulatorPopup()">Open payment portal <span aria-hidden="true">→</span></button>
          <p class="payment-helper">Visa and Mastercard via PayMongo. Card details stay on the provider's page.</p>
        </div>

        <div id="gcash-payment-box" class="hidden p-3.5 rounded-2xl bg-slate-950 border border-blue-900/60 space-y-3 transition-colors duration-200">
          <!-- E-Wallet Sub-Selector (GCash or Maya) -->
          <div class="flex items-center justify-between pb-2 border-b border-slate-800">
            <span class="text-xs font-bold text-white">Choose E-Wallet Channel:</span>
            <div class="inline-flex rounded-xl p-1 bg-slate-900 border border-slate-700">
              <button
                type="button"
                onclick="icsApp.togglePaymentMethod('gcash')"
                aria-pressed="true"
                id="btn-ewallet-gcash"
                class="px-3 py-1 rounded-lg text-[10px] font-bold transition bg-blue-600 text-white cursor-pointer">
                GCash
              </button>
              <button
                type="button"
                onclick="icsApp.togglePaymentMethod('maya')"
                aria-pressed="false"
                id="btn-ewallet-maya"
                class="px-3 py-1 rounded-lg text-[10px] font-bold transition text-slate-400 hover:text-white cursor-pointer">
                Maya
              </button>
            </div>
          </div>

          <!-- Real-Time Status Notification -->
          <div id="sandbox-realtime-banner" class="p-2.5 rounded-xl bg-blue-950/40 border border-blue-700/60 flex items-center justify-between gap-2 text-[11px]">
            <div class="flex items-center gap-2 text-blue-300 font-semibold">
              <span id="sandbox-status-dot" class="w-2 h-2 rounded-full bg-blue-400 flex-shrink-0"></span>
              <span id="sandbox-status-text">Open the payment portal or scan this link with your phone camera.</span>
            </div>
            <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-slate-900 text-slate-200 border border-slate-700 flex-shrink-0">Online</span>
          </div>

          <div class="flex flex-col sm:flex-row items-center gap-3.5 bg-blue-950/30 p-3.5 rounded-2xl border border-blue-900/50">
            <!-- Normal Camera Scannable QR Code -->
            <div
              onclick="icsApp.openQrZoomModal()"
              title="Click to view and enlarge QR code"
              class="group relative cursor-pointer bg-white p-2.5 rounded-2xl shadow-lg border-2 border-blue-400 hover:border-blue-300 transition-colors duration-200 flex flex-col items-center justify-center flex-shrink-0 w-32 h-auto text-center">
              <div id="dynamic-qr-container" class="w-24 h-24 flex items-center justify-center overflow-hidden rounded">
                <span class="text-[10px] text-slate-600">Preparing checkout link…</span>
              </div>
              <span class="text-[10px] font-bold text-blue-800 flex items-center justify-center gap-1 mt-1">
                <svg aria-hidden="true" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7h4l2-3h6l2 3h4v12H3V7z"/><circle cx="12" cy="13" r="3" stroke-width="2"/></svg>
                <span>Camera QR</span>
              </span>
            </div>

            <!-- Channel Info & Portal Launcher -->
            <div class="flex-1 text-left min-w-0 w-full">
              <div class="flex items-center gap-2 flex-wrap">
                <span id="online-channel-badge" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-600 text-white">GCash Online</span>
                <span class="text-[11px] text-slate-300 font-semibold">Online checkout</span>
              </div>
              <h4 id="online-channel-title" class="text-xs font-bold text-white mt-1">Scan QR Code or Open Payment Portal</h4>
              <p class="text-[11px] text-slate-300 leading-relaxed">
                Scan with your phone camera or open the secure payment checkout below.
              </p>

              <div class="mt-2 pt-2 border-t border-blue-900/50 flex items-center justify-between">
                <span class="text-[11px] text-slate-400 font-semibold">Amount to Pay:</span>
                <span id="gcash-amount-badge" class="text-xs font-extrabold tabular-nums text-amber-300">₱0.00</span>
              </div>

              <!-- Portal Launcher -->
              <div class="mt-2.5">
                <button
                  type="button"
                  onclick="icsApp.openSandboxSimulatorPopup()"
                  class="w-full py-2.5 px-3 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                  <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="7" y="2" width="10" height="20" rx="2" stroke-width="2"/><path d="M11 18h2" stroke-width="2" stroke-linecap="round"/></svg>
                  <span>Open Payment Portal</span>
                </button>
              </div>
            </div>
          </div>

          <div>
            <label id="online-ref-label" for="chk-gcash-ref" class="block mb-1 text-[10px] font-bold text-slate-300 uppercase">Payment Reference Number</label>
            <input
              type="text"
              id="chk-gcash-ref"
              maxlength="255"
              oninput="icsApp.saveCheckoutProgress()"
              placeholder="e.g. 100293847582 or GCASH-REF-XXXX"
              class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-mono placeholder-slate-500 focus:outline-none focus:border-blue-500 transition-colors">
          </div>

          <div>
            <label for="chk-receipt-file" class="block mb-1 text-[10px] font-bold text-slate-300 uppercase">Payment Receipt / Screenshot</label>
            <div class="relative border-2 border-dashed border-slate-700 hover:border-blue-400 rounded-2xl p-3 bg-slate-900/80 text-center transition">
              <input type="file" id="chk-receipt-file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" onchange="icsApp.handleReceiptFileSelect(event)" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
              <div id="receipt-upload-placeholder" class="space-y-1">
                <svg class="w-6 h-6 mx-auto text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <p class="text-[11px] font-bold text-slate-300">Tap here to select and upload your payment receipt</p>
                <p class="text-[9px] text-slate-400">Upload a JPG, PNG, or WebP for council verification.</p>
              </div>
              <div id="receipt-upload-preview-container" class="hidden relative z-20 flex items-center justify-center gap-3">
                <img id="receipt-upload-preview-img" onclick="icsApp.openCheckoutReceipt()" alt="Receipt preview" class="w-14 h-14 object-contain rounded-xl border-2 border-blue-400 shadow-md cursor-pointer" title="Click to view full receipt image">
                <div class="text-left text-[11px]">
                  <p class="font-bold text-emerald-400 flex items-center gap-1">
                    <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Receipt Screenshot Attached
                  </p>
                  <p id="receipt-file-name" class="text-slate-400 text-[10px] truncate max-w-[180px] font-mono"></p>
                  <button type="button" onclick="icsApp.openCheckoutReceipt()" class="text-[10px] font-bold text-cyan-400 hover:text-cyan-300 underline cursor-pointer mt-0.5 inline-flex items-center gap-1">
                    <svg aria-hidden="true" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>View full receipt</span>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Summary & Submit with Additional Fee of 30 -->
        <div class="pt-3 border-t border-slate-800 space-y-2">
          <div class="flex justify-between text-xs text-slate-400">
            <span>Items Subtotal:</span>
            <span id="chk-subtotal-preview" class="font-mono text-white font-semibold">₱0.00</span>
          </div>
          <div class="flex justify-between text-xs text-slate-400">
            <span class="flex items-center gap-1">
              <span>Additional Reservation Fee:</span>
              <span class="text-[10px] text-ics-gold font-mono">(Handling)</span>
            </span>
            <span id="chk-fee-preview" class="font-mono text-ics-gold font-bold">₱10.00</span>
          </div>
          <div class="pt-2 border-t border-slate-800/80 space-y-2">
            <!-- Real-Time Verified Helper Notice Banner -->
            <div id="chk-payment-ready-notice" class="hidden p-3 rounded-2xl bg-emerald-950/80 border border-emerald-500/70 text-emerald-200 text-xs space-y-1.5">
              <p id="payment-ready-label" class="font-bold" role="status"></p>
              <p id="payment-ready-reference" class="font-mono break-all select-all"></p>
              <button type="button" onclick="icsApp.openCheckoutReceipt()" class="min-h-[32px] font-bold text-emerald-100 hover:text-white underline">View payment receipt</button>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <p class="text-[10px] text-slate-400 uppercase font-semibold" id="chk-total-label">Total Payable:</p>
                <p id="chk-total-preview" class="text-lg font-black text-ics-gold font-mono">₱0.00</p>
              </div>
            <button
              id="chk-submit-btn"
              type="submit"
              class="w-full sm:w-auto px-6 py-2.5 rounded-2xl bg-gradient-to-r from-ics-700 to-ics-800 hover:from-ics-600 hover:to-ics-700 text-white text-xs font-bold shadow-xl transition flex items-center justify-center gap-2 border border-ics-600 cursor-pointer">
              <span>Confirm & Generate Slip</span>
              <svg class="w-4 h-4 text-ics-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
              </svg>
            </button>
          </div>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- ======================================================== -->
  <!-- MODAL: STUDENT ORDER HISTORY & PURCHASE ARCHIVE -->
  <!-- ======================================================== -->
  <div id="student-order-history-modal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-md flex items-center justify-center p-3 sm:p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl max-w-3xl w-full p-5 sm:p-7 shadow-2xl relative text-left my-8 flex flex-col max-h-[90vh]">
      <!-- Header -->
      <div class="flex items-center justify-between pb-4 border-b border-slate-800 flex-shrink-0">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-400 flex items-center justify-center shadow-sm">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
            </svg>
          </div>
          <div>
            <h3 class="text-base sm:text-lg font-black text-white font-display flex items-center gap-2">
              <span>My Orders &amp; Purchase History</span>
              <span id="order-history-total-badge" class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-amber-950 text-amber-300 border border-amber-800">
                {{ count($reservations) }} Orders
              </span>
            </h3>
            <p class="text-xs text-slate-400">
              Complete archive of your merchandise reservations, ordered items, sizes, and claim statuses.
            </p>
          </div>
        </div>
        <button onclick="icsApp.closeStudentOrderHistoryModal()" class="w-8 h-8 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white flex items-center justify-center transition">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <!-- Scrollable Orders List Container -->
      <div id="student-order-history-list" class="overflow-y-auto space-y-4 py-4 pr-1 flex-1">
        <!-- Rendered dynamically by icsApp.renderStudentOrderHistoryModal() -->
      </div>

      <!-- Modal Footer -->
      <div class="pt-3 border-t border-slate-800 flex items-center justify-between text-xs text-slate-400 flex-shrink-0">
        <span class="font-mono text-[11px] text-slate-400">Integrated Computer Society Store</span>
        <button onclick="icsApp.closeStudentOrderHistoryModal()" class="px-4 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-semibold transition">
          Close
        </button>
      </div>
    </div>
  </div>

  <!-- ======================================================== -->
  <!-- MODAL / PRINTABLE CLAIM SLIP (WITH VISUAL BARCODE / QR) -->
  <!-- ======================================================== -->
  <div id="slip-modal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-sm flex items-start justify-center p-4">
    <div class="my-auto bg-white text-slate-900 rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl relative text-left" id="printable-claim-slip">
      <!-- High-contrast Extreme Corner Close Button (Always visible on white backgrounds) -->
      <button
        type="button"
        onclick="icsApp.closeSlipModal()"
        class="absolute top-3.5 right-3.5 sm:top-4 sm:right-4 z-50 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-slate-950 text-white hover:bg-rose-600 hover:text-white border-2 border-slate-700/90 hover:border-rose-500 shadow-2xl flex items-center justify-center transition-all duration-200 cursor-pointer active:scale-95 group focus:outline-none focus:ring-2 focus:ring-rose-500/50 no-print"
        title="Close Slip (Esc)">
        <svg class="w-5 h-5 text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>

      <!-- Slip Header -->
      <div class="flex items-center justify-between pb-4 border-b-2 border-slate-900 pr-12">
        <div class="flex items-center gap-3">
          <img src="{{ asset('images/ics-logo.png') }}" alt="ICS" class="w-12 h-12 object-contain rounded-xl p-0.5 bg-slate-900">
          <div>
            <h2 class="text-sm font-black uppercase tracking-tight text-red-900 leading-none">
              INTEGRATED COMPUTER SOCIETY
            </h2>
            <p class="text-[10px] text-slate-600 font-bold uppercase tracking-wider mt-0.5">
              Official Uniform & Merch Reservation Claim Slip
            </p>
            <p class="text-[9px] text-slate-500 font-mono">Official Student Copy | Verified Claim Slip</p>
          </div>
        </div>
      </div>

      <!-- Slip Details -->
      <div class="mt-4 space-y-4">

        <div class="flex items-center justify-between bg-slate-100 p-3 rounded-2xl border border-slate-200">
          <div>
            <p class="text-[10px] text-slate-500 font-bold uppercase">Reservation Code</p>
            <p id="slip-ref" class="text-base font-black font-mono text-red-800"></p>
          </div>
          <div class="text-right">
            <p class="text-[10px] text-slate-500 font-bold uppercase">Status</p>
            <p id="slip-status" class="text-xs font-bold font-mono text-emerald-700"></p>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-3 text-xs">
          <div>
            <p class="text-[10px] text-slate-500 font-bold uppercase">Student Name</p>
            <p id="slip-student-name" class="font-bold text-slate-900"></p>
          </div>
          <div>
            <p class="text-[10px] text-slate-500 font-bold uppercase">Student ID</p>
            <p id="slip-student-id" class="font-mono text-slate-900"></p>
          </div>
          <div>
            <p class="text-[10px] text-slate-500 font-bold uppercase">Department</p>
            <p id="slip-dept" class="text-slate-700"></p>
          </div>
          <div>
            <p class="text-[10px] text-slate-500 font-bold uppercase">Pickup Slot</p>
            <p id="slip-pickup-slot" class="font-semibold text-slate-900"></p>
          </div>
          <div>
            <p class="text-[10px] text-slate-500 font-bold uppercase">Payment Method</p>
            <p id="slip-payment-method" class="font-bold text-slate-900"></p>
          </div>
          <div>
            <p class="text-[10px] text-slate-500 font-bold uppercase">Payment Status</p>
            <p id="slip-payment-status" class="font-mono font-bold text-slate-800"></p>
          </div>
          <div id="slip-payment-reference-row" class="col-span-2 hidden">
            <p id="slip-payment-reference-label" class="text-[10px] text-slate-500 font-bold uppercase"></p>
            <p id="slip-payment-reference" class="font-mono font-bold text-slate-900 break-all"></p>
          </div>
        </div>

        <!-- Items Table -->
        <div class="border border-slate-200 rounded-xl overflow-hidden">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-100 text-slate-600 text-[10px] uppercase font-mono border-b border-slate-200">
              <tr>
                <th class="py-2 px-3">Item Description</th>
                <th class="py-2 px-2 text-center">Size</th>
                <th class="py-2 px-2 text-center">Qty</th>
                <th class="py-2 px-3 text-right">Subtotal</th>
              </tr>
            </thead>
            <tbody id="slip-items-tbody" class="divide-y divide-slate-100">
              <!-- Rendered via JS -->
            </tbody>
            <tfoot class="bg-slate-50 text-xs">
              <tr class="text-slate-600">
                <td colspan="3" class="py-1 px-3 text-right">Items Subtotal:</td>
                <td id="slip-subtotal" class="py-1 px-3 text-right font-mono">₱0.00</td>
              </tr>
              <tr class="text-slate-600">
                <td colspan="3" class="py-1 px-3 text-right">Additional Reservation Fee:</td>
                <td class="py-1 px-3 text-right font-mono text-red-900 font-semibold">+₱10.00</td>
              </tr>
              <tr class="font-bold border-t border-slate-200">
                <td colspan="3" class="py-2 px-3 text-right text-xs text-slate-900">Total Amount Due:</td>
                <td id="slip-grandtotal" class="py-2 px-3 text-right text-sm font-mono text-red-900 font-black"></td>
              </tr>
            </tfoot>
          </table>
        </div>

        <!-- Barcode / QR Simulation -->
        <div class="pt-3 border-t border-dashed border-slate-300 flex items-center justify-between">
          <div>
            <p class="text-[10px] text-slate-500 font-mono">Present this slip at the ICS Council Office.</p>
            <p class="text-[9px] text-slate-400">Claims valid for 3 working days from scheduled date.</p>
          </div>
          <div class="text-right">
            <!-- Simulated Code Bars -->
            <div class="inline-flex gap-0.5 h-8 items-center bg-slate-100 p-1 rounded">
              <span class="w-1 h-full bg-slate-900"></span>
              <span class="w-0.5 h-full bg-slate-900"></span>
              <span class="w-1.5 h-full bg-slate-900"></span>
              <span class="w-0.5 h-full bg-slate-900"></span>
              <span class="w-2 h-full bg-slate-900"></span>
              <span class="w-1 h-full bg-slate-900"></span>
              <span class="w-0.5 h-full bg-slate-900"></span>
              <span class="w-1.5 h-full bg-slate-900"></span>
            </div>
          </div>
        </div>

      </div>

      <!-- Slip Footer Actions (No Print) -->
      <div class="mt-6 pt-4 border-t border-slate-200 flex justify-end gap-3 no-print">
        <button onclick="icsApp.closeSlipModal()" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-200 text-slate-700 hover:bg-slate-300 transition">
          Close
        </button>
        <button onclick="icsApp.printCurrentSlip()" class="px-5 py-2 rounded-xl text-xs font-bold bg-slate-900 hover:bg-black text-white transition flex items-center gap-1.5 shadow cursor-pointer">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
          </svg>
          <span>Print Claim Slip</span>
        </button>
      </div>

    </div>
  </div>

  <!-- ======================================================== -->
  <!-- MODAL: RECEIPT VIEWER (ZOOMABLE PREVIEW FOR BOTH STORE & ADMIN) -->
  <!-- ======================================================== -->
  <div id="receipt-view-modal" onclick="if(event.target === this) icsApp.closeReceiptViewModal()" class="hidden fixed inset-0 z-[80] overflow-y-auto bg-slate-950/90 backdrop-blur-md flex items-center justify-center p-3 sm:p-5">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl max-w-2xl w-full p-5 sm:p-6 shadow-2xl relative text-left flex flex-col max-h-[92vh]">
      <!-- High-contrast Extreme Corner Close Button (Always visible on white/dark backgrounds) -->
      <button
        type="button"
        onclick="icsApp.closeReceiptViewModal()"
        class="absolute top-3.5 right-3.5 sm:top-4 sm:right-4 z-50 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-slate-950 text-white hover:bg-rose-600 hover:text-white border-2 border-slate-700/90 hover:border-rose-500 shadow-2xl flex items-center justify-center transition-colors duration-200 cursor-pointer active:scale-95 group focus:outline-none focus:ring-2 focus:ring-rose-500/50"
        title="Close Receipt Viewer (Esc)">
        <svg class="w-5 h-5 text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>

      <div class="flex items-center justify-between pb-3 border-b border-slate-800 shrink-0 pr-12">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-xl bg-blue-950 text-blue-400 border border-blue-800 flex items-center justify-center">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
          </div>
          <div>
            <h3 class="text-sm font-black text-white font-display">Payment Receipt</h3>
            <p class="text-[11px] text-slate-400" id="receipt-view-subtitle"></p>
          </div>
        </div>
      </div>

      <div class="mt-4 space-y-3 flex-1 overflow-y-auto pr-1">
        @include('partials.payment-receipt-details')

        <!-- Zoom Toolbar Controls -->
        <div id="receipt-zoom-toolbar" class="flex items-center justify-between bg-slate-950/80 px-3 py-1.5 rounded-xl border border-slate-800 text-xs">
          <span class="text-[11px] font-bold text-slate-400 flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
            <span>Zoom Level:</span>
            <span id="receipt-zoom-level-text" class="font-mono text-cyan-300 font-bold">100%</span>
            <span class="text-[9px] text-slate-500 hidden sm:inline">(Click image to toggle 2x Zoom)</span>
          </span>
          <div class="flex items-center gap-1">
            <button type="button" onclick="icsApp.zoomReceipt(-0.25)" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs transition border border-slate-700 cursor-pointer" title="Zoom Out (-)">
              −
            </button>
            <button type="button" onclick="icsApp.resetReceiptZoom()" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold text-xs transition border border-slate-700 cursor-pointer" title="Reset Zoom">
              Reset
            </button>
            <button type="button" onclick="icsApp.zoomReceipt(0.25)" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs transition border border-slate-700 cursor-pointer" title="Zoom In (+)">
              +
            </button>
            <button type="button" onclick="icsApp.rotateReceipt()" class="ml-1 px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs transition border border-slate-700 flex items-center gap-1 cursor-pointer" title="Rotate 90 deg">
              <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
              <span>Rotate</span>
            </button>
          </div>
        </div>

        <!-- Receipt Image Frame with Drag & Click Zoom -->
        <div id="receipt-view-frame" class="relative rounded-2xl border border-slate-800 bg-slate-950 overflow-hidden flex items-center justify-center p-2 min-h-[220px] max-h-[460px] select-none cursor-grab active:cursor-grabbing">
          <img
            id="receipt-view-img"
            src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
            alt="Payment Receipt"
            onclick="icsApp.toggleReceiptZoom(event)"
            title="Click to zoom in / reset"
            class="max-h-[420px] max-w-full w-auto object-contain rounded-xl shadow-lg transition-transform duration-100 ease-out origin-center cursor-zoom-in"
          />
          <div id="receipt-view-empty-notice" class="hidden py-8 px-4 text-center">
            <svg class="w-10 h-10 mx-auto text-slate-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            <p class="text-xs font-bold text-slate-300">Receipt image unavailable</p>
          </div>
        </div>

        <!-- Modal Actions -->
        <div class="pt-3 border-t border-slate-800 flex items-center justify-between shrink-0">
          <a id="receipt-view-download-link" href="" target="_blank" download="receipt.jpg" class="text-xs text-blue-400 hover:underline flex items-center gap-1 font-semibold">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            Download receipt image
          </a>
          <button type="button" onclick="icsApp.closeReceiptViewModal()" class="px-4 py-1.5 rounded-xl text-xs font-semibold bg-slate-800 text-slate-300 hover:bg-slate-700 transition cursor-pointer">
            Close
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- ======================================================== -->
  <!-- MODAL: ENLARGED NORMAL CAMERA QR CODE (REAL-TIME SANDBOX) -->
  <!-- ======================================================== -->
  <div id="qr-zoom-modal" onclick="if(event.target === this) icsApp.closeQrZoomModal()" class="hidden fixed inset-0 z-[70] overflow-y-auto bg-slate-950/90 backdrop-blur-md flex items-center justify-center p-4">
    <div class="bg-white text-slate-900 rounded-3xl max-w-sm sm:max-w-md w-full p-6 sm:p-7 shadow-2xl relative text-center border-2 border-blue-500 animate-in fade-in zoom-in-95 duration-200">

      <!-- High-contrast Extreme Corner Close Button (Always visible on white backgrounds) -->
      <button
        type="button"
        onclick="icsApp.closeQrZoomModal()"
        class="absolute top-3.5 right-3.5 sm:top-4 sm:right-4 z-50 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-slate-950 text-white hover:bg-rose-600 hover:text-white border-2 border-slate-700/90 hover:border-rose-500 shadow-2xl flex items-center justify-center transition-colors duration-200 cursor-pointer active:scale-95 group focus:outline-none focus:ring-2 focus:ring-rose-500/50"
        title="Close (Esc)">
        <svg class="w-5 h-5 text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>

      <!-- Modal Header -->
      <div class="mb-4">
        <div id="qr-zoom-badge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-blue-700 text-xs font-bold mb-1.5">
          <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
          </svg>
          <span id="qr-zoom-channel-text">GCash / Maya / Card Normal Camera QR</span>
        </div>
        <h3 class="text-lg font-black text-slate-900 font-display">Scan with Normal Phone Camera</h3>
        <p class="text-xs text-slate-500">Scan with your phone camera to open checkout. For local demos, both devices need the same Wi-Fi.</p>
      </div>

      <!-- High Definition Dynamic Normal-Camera QR Code Canvas -->
      <div class="relative bg-white p-4 sm:p-5 rounded-2xl border-2 border-dashed border-blue-400 inline-block mx-auto shadow-inner">
        <div id="qr-zoom-dynamic-container" class="w-60 h-60 sm:w-64 sm:h-64 flex items-center justify-center mx-auto">
          <img
            src="{{ asset('images/gcash_qr_code_hd.png') }}"
            alt="ICS Official QR Code"
            class="w-60 h-60 object-contain mx-auto rounded-lg select-none">
        </div>
        <div class="mt-2 text-[11px] font-bold text-blue-900 tracking-wider uppercase font-mono">
          ICS ONLINE PAYMENT SANDBOX (REAL-TIME SYNC)
        </div>
      </div>

      <!-- Payment Amount & Real-Time Status Badge -->
      <div class="mt-4 p-3 bg-blue-50 rounded-2xl border border-blue-200 flex items-center justify-between text-left">
        <div>
          <span class="text-[10px] text-blue-700 font-bold uppercase block">Exact Amount to Pay:</span>
          <span id="qr-zoom-amount" class="text-lg font-black font-mono text-blue-950">₱0.00</span>
        </div>
        <div class="text-right">
          <span class="text-[10px] text-slate-500 block">Real-Time Status</span>
          <span id="qr-zoom-live-status" class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-600">
            Waiting for Scan...
          </span>
        </div>
      </div>

      <!-- Modal Buttons -->
      <div class="mt-4 flex flex-col sm:flex-row gap-2">
        <button
          type="button"
          onclick="icsApp.openSandboxSimulatorPopup()"
          class="flex-1 py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition-colors flex items-center justify-center gap-1.5 shadow-md cursor-pointer">
          <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="7" y="2" width="10" height="20" rx="2" stroke-width="2"/><path d="M11 18h2" stroke-width="2" stroke-linecap="round"/></svg>
          <span>Open Mobile Payment UI</span>
        </button>
        <button
          type="button"
          onclick="icsApp.closeQrZoomModal()"
          class="py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
          Close
        </button>
      </div>

      <p class="text-[10px] text-slate-400 mt-3 italic">
        Tip: Scan using your phone camera on the same Wi-Fi/Hotspot, or click "Open Mobile Payment UI" to demonstrate live!
      </p>
    </div>
  </div>

  <!-- ======================================================== -->
  <!-- FLOATING SUPPORT DESK BUTTON (STUDENT PORTAL) -->
  <!-- ======================================================== -->
  <div id="floating-support-btn-container" class="hidden sm:block fixed bottom-5 right-5 z-40 transition-transform duration-300">
    <button
      onclick="icsApp.openStudentSupportModal()"
      title="Chat Support &amp; Order Helpdesk"
      class="group relative flex items-center gap-2 px-3.5 py-2 rounded-full bg-slate-900 hover:bg-slate-800 border border-emerald-500/80 hover:border-emerald-400 text-white shadow-xl transition-colors duration-200 active:scale-95">
      <div class="relative">
        <svg aria-hidden="true" class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
        </svg>
        <span id="student-chat-icon-ping" class="hidden absolute -top-1 -right-1 flex h-2 w-2">
          <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
        </span>
      </div>
      <div class="text-left">
        <div class="flex items-center gap-1.5">
          <span class="text-xs font-bold block text-white leading-none">Support Desk</span>
          <span id="student-chat-unread-badge" class="hidden px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-bold leading-none shadow">1 New</span>
        </div>
        <span id="student-chat-btn-subtext" class="hidden xl:block text-[10px] text-emerald-300 leading-none mt-0.5 transition-colors">Order Help &amp; Inquiries</span>
      </div>
    </button>
  </div>

  <!-- ======================================================== -->
  <!-- MODAL: STUDENT SUPPORT TICKETS & CHAT DESK -->
  <!-- ======================================================== -->
  <div id="student-support-modal" onclick="if(event.target === this) icsApp.closeStudentSupportModal()" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-sm flex items-center justify-center p-2 sm:p-4 py-4 sm:py-6">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl max-w-xl sm:max-w-2xl w-full shadow-2xl relative text-left flex flex-col max-h-[94vh] sm:max-h-[88vh] my-auto overflow-hidden">
      <!-- Modal Sticky Header with High-Contrast Pinned Close Button -->
      <div class="sticky top-0 z-50 bg-slate-900/95 backdrop-blur-md border-b border-slate-800 px-5 sm:px-6 py-4 flex items-center justify-between gap-3 rounded-t-3xl flex-shrink-0">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-9 h-9 rounded-2xl bg-emerald-950 border border-emerald-800 text-emerald-400 flex items-center justify-center shadow flex-shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
            </svg>
          </div>
          <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <h3 class="text-sm font-black text-white font-display truncate">ICS Student Support & Chat Desk</h3>
              <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-950 text-emerald-300 border border-emerald-800 flex-shrink-0">Direct Officer Line</span>
            </div>
            <p class="text-[11px] text-slate-400 truncate">Order cancellation requests, size exchanges, and verification support</p>
          </div>
        </div>

        <!-- High-contrast Extreme Corner Close Button (Pinned & Always Visible) -->
        <button
          type="button"
          onclick="icsApp.closeStudentSupportModal()"
          class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-slate-950 text-white hover:bg-rose-600 hover:text-white border-2 border-slate-700/80 hover:border-rose-500 shadow-2xl flex items-center justify-center transition-colors duration-200 cursor-pointer active:scale-95 group focus:outline-none focus:ring-2 focus:ring-rose-500/50 flex-shrink-0 ml-2"
          title="Close (Esc)">
          <svg class="w-5 h-5 text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Scrollable Modal Body (Can scroll down to bottom or up to top) -->
      <div class="overflow-y-auto flex-1 p-4 sm:p-6 space-y-4">
        <!-- Tab Switcher (New Ticket vs Active Chat vs My Tickets) -->
        <div class="flex items-center gap-1.5 p-1 rounded-2xl bg-slate-950 border border-slate-800 text-xs flex-shrink-0">
          <button
            id="student-tab-new"
            onclick="icsApp.switchStudentSupportTab('new')"
            class="flex-1 py-1.5 rounded-xl font-bold bg-emerald-600 text-white shadow transition flex items-center justify-center gap-1.5">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>New Ticket</span>
          </button>
          <button
            id="student-tab-chat"
            onclick="icsApp.switchStudentSupportTab('chat')"
            class="flex-1 py-1.5 rounded-xl font-bold text-slate-400 hover:text-white transition flex items-center justify-center gap-1.5">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
            </svg>
            <span>Live Conversation</span>
          </button>
          <button
            id="student-tab-history"
            onclick="icsApp.switchStudentSupportTab('history')"
            class="flex-1 py-1.5 rounded-xl font-bold text-slate-400 hover:text-white transition flex items-center justify-center gap-1.5">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
            </svg>
            <span>My Tickets</span>
            <span id="student-my-tickets-count" class="text-[10px] px-1.5 py-0.2 rounded-full bg-slate-800 text-slate-300 font-mono">0</span>
          </button>
        </div>

        <!-- Tab View 1: New Ticket Form (Spam Prevention) -->
        <div id="student-support-view-new" class="space-y-3.5">

          <!-- Logged-in Student Identity Card -->
          <div class="p-3 rounded-2xl bg-slate-950/70 border border-slate-800 flex items-center justify-between text-xs">
            <div class="flex items-center gap-2.5">
              <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-ics-800 to-ics-600 flex items-center justify-center text-white font-bold text-xs shadow">
                JS
              </div>
              <div>
                <p class="font-bold text-white leading-tight" id="student-ticket-user-name">Julian Angelo Santos</p>
                <p class="text-[10px] text-slate-400 font-mono leading-tight" id="student-ticket-user-id">Student ID: 2025-01429-AIS / AIS 2B</p>
              </div>
            </div>
            <span class="text-[10px] font-mono text-emerald-400 bg-emerald-950/80 px-2 py-0.5 rounded-full border border-emerald-800">Verified Student</span>
          </div>

          <!-- 1. Select Ticket Reason (Category) -->
          <div>
            <label class="block text-xs font-semibold text-slate-200 mb-2">
              How can we help you today? *
            </label>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
              <!-- Reason: Cancel Reservation -->
              <label class="cursor-pointer">
                <input type="radio" name="support_ticket_reason" value="Cancel Reservation" checked onchange="icsApp.onSupportReasonChange('Cancel Reservation')" class="peer sr-only">
                <div class="p-2.5 rounded-2xl bg-slate-950 border-2 border-slate-800 peer-checked:border-rose-500 peer-checked:bg-rose-950/20 transition-colors text-left h-full flex flex-col justify-between">
                  <svg aria-hidden="true" class="w-5 h-5 text-rose-400 mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                  <div>
                    <p class="text-xs font-bold text-white">Cancel Order</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Request cancellation</p>
                  </div>
                </div>
              </label>

              <!-- Reason: Change Size -->
              <label class="cursor-pointer">
                <input type="radio" name="support_ticket_reason" value="Change Item Size" onchange="icsApp.onSupportReasonChange('Change Item Size')" class="peer sr-only">
                <div class="p-2.5 rounded-2xl bg-slate-950 border-2 border-slate-800 peer-checked:border-blue-500 peer-checked:bg-blue-950/20 transition-colors text-left h-full flex flex-col justify-between">
                  <svg aria-hidden="true" class="w-5 h-5 text-blue-400 mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8h16M4 16h16M8 4v4M12 4v2M16 4v4"/></svg>
                  <div>
                    <p class="text-xs font-bold text-white">Change Size</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Adjust apparel size</p>
                  </div>
                </div>
              </label>

              <!-- Reason: Wrong Item -->
              <label class="cursor-pointer">
                <input type="radio" name="support_ticket_reason" value="Wrong Item Selected" onchange="icsApp.onSupportReasonChange('Wrong Item Selected')" class="peer sr-only">
                <div class="p-2.5 rounded-2xl bg-slate-950 border-2 border-slate-800 peer-checked:border-amber-500 peer-checked:bg-amber-950/20 transition-colors text-left h-full flex flex-col justify-between">
                  <svg aria-hidden="true" class="w-5 h-5 text-amber-400 mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                  <div>
                    <p class="text-xs font-bold text-white">Wrong Item</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Swap or fix item</p>
                  </div>
                </div>
              </label>

              <!-- Reason: Payment Verification -->
              <label class="cursor-pointer">
                <input type="radio" name="support_ticket_reason" value="Payment Inquiry" onchange="icsApp.onSupportReasonChange('Payment Inquiry')" class="peer sr-only">
                <div class="p-2.5 rounded-2xl bg-slate-950 border-2 border-slate-800 peer-checked:border-purple-500 peer-checked:bg-purple-950/20 transition-colors text-left h-full flex flex-col justify-between">
                  <svg aria-hidden="true" class="w-5 h-5 text-purple-400 mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2" stroke-width="2"/><path d="M3 10h18" stroke-width="2"/></svg>
                  <div>
                    <p class="text-xs font-bold text-white">Payment Help</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">GCash &amp; receipt status</p>
                  </div>
                </div>
              </label>

              <!-- Reason: General Question -->
              <label class="cursor-pointer col-span-2 sm:col-span-2">
                <input type="radio" name="support_ticket_reason" value="General Inquiry" onchange="icsApp.onSupportReasonChange('General Inquiry')" class="peer sr-only">
                <div class="p-2.5 rounded-2xl bg-slate-950 border-2 border-slate-800 peer-checked:border-emerald-500 peer-checked:bg-emerald-950/20 transition-colors text-left h-full flex flex-col justify-between">
                  <svg aria-hidden="true" class="w-5 h-5 text-emerald-400 mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                  <div>
                    <p class="text-xs font-bold text-white">General Inquiry</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Other questions or uniform concerns</p>
                  </div>
                </div>
              </label>
            </div>
          </div>

          <!-- 2. Related Reservation (Auto Populated) -->
          <div>
            <label class="block text-xs font-semibold text-slate-200 mb-1">
              Linked Order Reference (Optional)
            </label>
            <select id="student-ticket-res-select" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
              <option value="">-- No specific reservation / General inquiry --</option>
              <!-- Populated via JS based on current student's reservations -->
            </select>
          </div>

          <!-- 3. Subject Title -->
          <div>
            <label class="block text-xs font-semibold text-slate-200 mb-1">
              Subject *
            </label>
            <input
              type="text"
              id="student-ticket-subject"
              value="Request to cancel uniform reservation"
              placeholder="e.g. Request to cancel confirmed uniform reservation"
              class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500 font-sans">
          </div>

          <!-- 4. Message / Detailed Explanation -->
          <div>
            <label class="block text-xs font-semibold text-slate-200 mb-1">
              Message / Details *
            </label>
            <textarea
              id="student-ticket-message"
              rows="3"
              placeholder="Provide details for the admin support officer (e.g. why you want to cancel, which size you need, or mistake details)..."
              class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-600 font-sans"></textarea>
          </div>

          <!-- Anti-Spam Safety Notice & Daily Limit -->
          <div class="p-3 rounded-2xl bg-blue-950/40 border border-blue-900/60 flex items-start gap-2.5 text-[11px] text-slate-300">
            <svg class="w-4 h-4 text-cyan-400 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Tickets are sent directly to the ICS Council logistics officers. Please describe your concern clearly.</span>
          </div>

          <!-- Action Buttons (Submit + Close) -->
          <div class="flex items-center gap-2.5 pt-2">
            <button
              type="button"
              onclick="icsApp.closeStudentSupportModal()"
              class="px-4 py-2.5 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white font-bold text-xs transition cursor-pointer">
              Close
            </button>
            <button
              type="button"
              onclick="icsApp.submitSupportTicket()"
              class="flex-1 py-2.5 rounded-2xl bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 hover:opacity-95 text-white font-bold text-xs shadow-xl transition flex items-center justify-center gap-2 cursor-pointer">
              <span>Open Ticket & Start Conversation</span>
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
              </svg>
            </button>
          </div>

        </div>

        <!-- Tab View 2: Active Conversation Screen -->
        <div id="student-support-view-chat" class="hidden space-y-3">

          <!-- Ticket Header Banner with Instant Back Navigation -->
          <div class="p-3 rounded-2xl bg-slate-950 border border-slate-800 flex items-center justify-between text-xs gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
              <button
                type="button"
                onclick="icsApp.switchStudentSupportTab('history')"
                class="px-2.5 py-1.5 rounded-xl bg-slate-800/90 hover:bg-slate-700 text-slate-300 hover:text-white text-[11px] font-bold flex items-center gap-1.5 transition border border-slate-700 shadow-sm cursor-pointer flex-shrink-0"
                title="Back to my tickets history">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Back</span>
              </button>
              <div class="min-w-0">
                <div class="flex items-center gap-1.5 flex-wrap">
                  <span id="student-active-ticket-code" class="font-mono font-bold text-ics-gold">TCK-2026-0001</span>
                  <span id="student-active-ticket-reason" class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-rose-950 text-rose-300 border border-rose-800">Cancel Reservation</span>
                </div>
                <p id="student-active-ticket-subject" class="font-semibold text-white mt-0.5 truncate text-[11px]">Request to cancel uniform reservation</p>
              </div>
            </div>
            <div class="text-right flex-shrink-0">
              <span id="student-active-ticket-status" class="px-2.5 py-1 rounded-full text-[10px] font-mono font-bold bg-amber-950 text-amber-300 border border-amber-800">
                In Progress
              </span>
            </div>
          </div>

          <!-- Chat Stream Box with Scroll Controls (Scrollable to top and bottom) -->
          <div class="relative">
            <div id="student-chat-messages-container" class="bg-slate-950/80 rounded-2xl border border-slate-800 p-4 space-y-3 min-h-[260px] max-h-[360px] overflow-y-auto scroll-smooth">
              <!-- Rendered dynamically -->
            </div>

            <!-- Floating Scroll-to-Bottom Button (Appears when scrolled up) -->
            <button
              id="student-chat-scroll-bottom-btn"
              type="button"
              onclick="icsApp.scrollStudentChatToBottom(true)"
              class="hidden absolute bottom-3 right-3 px-3 py-1.5 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-xl border border-emerald-400/50 flex items-center gap-1.5 transition-colors duration-200 cursor-pointer z-10"
              title="Scroll down to newest messages">
              <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
              </svg>
              <span>Latest messages</span>
            </button>
          </div>

          <!-- Reply Input Form -->
          <div id="student-chat-input-wrapper" class="space-y-2">
            <form onsubmit="icsApp.sendStudentChatMessage(event)" class="flex items-center gap-2">
              <input
                type="text"
                id="student-chat-input"
                placeholder="Type your message to ICS Admin..."
                class="flex-1 bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 font-sans">
              <button
                type="submit"
                class="px-4 py-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white text-xs font-bold shadow-lg transition flex items-center gap-1.5 cursor-pointer">
                <span>Send</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                </svg>
              </button>
            </form>
          </div>

          <!-- Bottom Footer Navigation & Close Link -->
          <div class="flex items-center justify-between text-xs text-slate-400 pt-1">
            <span class="text-[11px] text-slate-500">Live conversation stream</span>
            <button
              type="button"
              onclick="icsApp.closeStudentSupportModal()"
              class="text-[11px] text-slate-400 hover:text-white underline cursor-pointer">
              Close Support Desk
            </button>
          </div>

          <!-- Ticket Resolved Alert Banner -->
          <div id="student-chat-resolved-banner" class="hidden p-3 rounded-2xl bg-emerald-950/30 border border-emerald-800 text-xs text-emerald-300 text-center space-y-2">
            <div>
              <p class="font-bold flex items-center justify-center gap-1.5">
                <svg aria-hidden="true" class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                <span>This ticket has been marked as Resolved and closed by the Admin.</span>
              </p>
              <p class="text-[10px] text-slate-400 mt-0.5">If you need further help with another request, please open a new ticket.</p>
            </div>
            <div>
              <button
                type="button"
                onclick="icsApp.deleteCurrentStudentTicket()"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-950/80 hover:bg-rose-900 text-rose-300 border border-rose-800 text-xs font-bold transition shadow-sm cursor-pointer"
                title="Delete this resolved ticket">
                <svg class="w-3.5 h-3.5 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
                <span>Delete Resolved Ticket</span>
              </button>
            </div>
          </div>

          <!-- Anti-Spam: Waiting for Admin Reply Banner -->
          <div id="student-chat-waiting-banner" class="hidden p-3 rounded-2xl bg-amber-950/40 border border-amber-800 text-xs text-amber-200 text-center space-y-1">
            <div class="flex items-center justify-center gap-1.5 font-bold text-amber-300">
              <svg class="w-4 h-4 text-amber-400 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              <span>Waiting for a response from the admin (Anti-Spam)</span>
            </div>
            <p class="text-[11px] text-amber-200/90">Your message has been sent. You cannot chat again until the ICS Admin Officer replies.</p>
          </div>

        </div>

        <!-- Tab View 3: My Tickets History (Privacy Enforced) -->
        <div id="student-support-view-history" class="hidden space-y-3">
          <div class="flex items-center justify-between text-xs text-slate-400 pb-1 border-b border-slate-800">
            <span>My Support Tickets History (Private)</span>
            <button onclick="icsApp.switchStudentSupportTab('new')" class="text-emerald-400 hover:underline font-bold text-[11px] flex items-center gap-1 cursor-pointer">
              <span>+ Open New Ticket</span>
            </button>
          </div>

          <div id="student-tickets-history-container" class="space-y-2.5 max-h-[380px] overflow-y-auto">
            <!-- Rendered dynamically -->
          </div>

          <div class="pt-3 border-t border-slate-800 flex justify-end">
            <button
              type="button"
              onclick="icsApp.closeStudentSupportModal()"
              class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold transition cursor-pointer">
              Close Window
            </button>
          </div>
        </div>

      </div>

    </div>
  </div>

  <!-- Toast Notification Container (Top Floating / High Z-Index / Non-blocking) -->
  <div id="toast-container" class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] space-y-2 pointer-events-none flex flex-col items-center max-w-[92vw] sm:max-w-md w-full px-4" style="z-index: 99999;"></div>

  <!-- ======================================================== -->
  <!-- APPLICATION SCRIPT & REACTIVE LOGIC -->
  <!-- ======================================================== -->
  <script>
    /**
     * ICS Apparel & Merch Reservation System
     * Reactive Client Architecture & Server Synchronization
     */
    class IcsMerchApp {
      constructor() {
        const rawCatalog = @json($products);
        this.catalog = Array.isArray(rawCatalog) ? rawCatalog : Object.values(rawCatalog || {});
        const rawRes = @json($reservations);
        this.reservations = Array.isArray(rawRes) ? rawRes : Object.values(rawRes || {});
        const rawTickets = @json($supportTickets ?? []);
        this.supportTickets = Array.isArray(rawTickets) ? rawTickets : Object.values(rawTickets || {});

        // Logged-in Student Account (Verified via OnePass OAuth)
        this.currentUser = @json($studentUser ?? null);
        this.isAdminUser = {{ !empty($isAdminUser) && $isAdminUser ? 'true' : 'false' }};
        this.isSubmittingReservation = false;

        this.sizeSurcharges = @json(\App\Models\Product::SIZE_SURCHARGES);
        this.cart = this.loadCartFromStorage();
        this.syncCartPrices();
        this.currentView = 'student'; // 'student' or 'admin'
        this.adminTab = 'dashboard'; // 'dashboard', 'infomgmt', 'reservations', 'reports', 'usermgmt', 'actlogs'
        this.categoryFilter = 'all';
        this.searchQuery = '';

        this.selectedProduct = null;
        this.selectedSize = null;
        this.selectedQty = 1;
        this.sizeUnit = 'in';
        this.sizeTab = 'tops';

        this.donutChart = null;
        this.barChart = null;
        this.activeTrackedRef = null;

        this.selectedPaymentMethod = 'Cash on Pickup';
        this.receiptBase64 = null;
        this.activeViewingReceiptReservation = null;
        this.isRealtimePaymentVerified = false;
        this.draftGcashRef = '';
        this.draftMayaRef = '';
        this.sandboxToken = null;
        this.sandboxUrl = null;
        this.qrScanUrl = null;
        this.sandboxPollTimer = null;
        this.sandboxPopupRef = null;
        this.paymentBroadcastChannel = null;

        // Support Tickets & Live Chat Helpdesk State
        this.supportTickets = @json($supportTickets ?? []);
        this.activeAdminTicketId = (this.supportTickets && this.supportTickets.length > 0) ? this.supportTickets[0].id : null;
        this.activeStudentTicketId = null;
        this.adminTicketFilter = 'all';

        this.init();
      }

      init() {
        this.restoreSavedCheckoutProgressIfAny();
        this.setupPaymentCrossWindowListeners();
        this.updateCartBadge();
        this.renderSizeGuide();
        this.initTracker();
        this.syncStudentIdentityToForms();
        this.updateStudentMyTicketsCount();
        this.updateStudentChatBadge();
        this.initHeroCarousel();
        this.setupSupportBroadcastSync();
        this.startRealtimeSync();

        @if(session('success'))
        this.showToast(@json(session('success')), 'success');
        @endif
        @if(session('info'))
        this.showToast(@json(session('info')), 'info');
        @endif
        @if(session('error'))
        this.showToast(@json(session('error')), 'error');
        @endif

        // Silently pre-warm OnePass Render server in background to avoid OAuth cold-start delays
        try {
          fetch('https://onepass-gdbe.onrender.com/', {
            mode: 'no-cors',
            cache: 'no-cache',
            signal: AbortSignal.timeout ? AbortSignal.timeout(1500) : undefined
          }).catch(() => {});
        } catch (e) {}

        document.addEventListener('keydown', (e) => {
          if (e.key === 'Escape') {
            this.closeMobileDrawer();
            this.closeQrZoomModal();
            this.closeStudentSupportModal();
            this.closeLoginPromptModal();
            this.closeProductModal();
            this.closeSizeGuideModal();
            this.closeReceiptViewModal();
            this.closeSlipModal();
          }
        });

        window.matchMedia('(min-width: 1024px)').addEventListener('change', (e) => {
          const drawer = document.getElementById('mobile-nav-drawer');
          if (e.matches && drawer && !drawer.classList.contains('translate-x-full')) {
            this.closeMobileDrawer();
          }
        });
      }

      syncStudentIdentityToForms() {
        if (!this.currentUser) return;
        const u = this.currentUser;
        const chkName = document.getElementById('chk-display-name');
        if (chkName) chkName.textContent = u.name;
        const chkId = document.getElementById('chk-display-id');
        if (chkId) chkId.textContent = `Student ID: ${u.student_id} • ${u.section || 'AIS'} (${u.year_level || '2nd Year'})`;
        const inName = document.getElementById('chk-name');
        if (inName) inName.value = u.name;
        const inId = document.getElementById('chk-id');
        if (inId) inId.value = u.student_id;
        const inDept = document.getElementById('chk-dept');
        if (inDept) inDept.value = u.department || 'Associate in Information Systems (AIS)';
        const inYear = document.getElementById('chk-year');
        if (inYear) inYear.value = u.year_level || '2nd Year';
        const inContact = document.getElementById('chk-contact');
        if (inContact) inContact.value = u.contact || 'Verified Student';

        const pmInit = document.getElementById('pm-header-initials');
        if (pmInit) pmInit.textContent = u.initials || (u.name ? u.name.slice(0, 2).toUpperCase() : 'IC');
        const pmBilledName = document.getElementById('pm-header-billed-name');
        if (pmBilledName) pmBilledName.textContent = u.name || 'ICS Student';
        const pmBilledEmail = document.getElementById('pm-header-billed-email');
        if (pmBilledEmail) pmBilledEmail.textContent = u.email || `${u.student_id || 'student'}@student.npc.edu.ph`;
        const pmSummaryName = document.getElementById('pm-summary-student-name');
        if (pmSummaryName) pmSummaryName.textContent = u.name || 'ICS Student';

        const avatarBox = document.getElementById('chk-display-avatar');
        if (avatarBox) {
          if (u.avatar) {
            avatarBox.innerHTML = `<img src="${this.escapeHtml(u.avatar)}" alt="${this.escapeHtml(u.name)}" class="w-full h-full object-cover" id="chk-avatar-img">`;
          } else {
            avatarBox.innerHTML = `<span id="chk-avatar-initials">${this.escapeHtml(u.initials || 'ST')}</span>`;
          }
        }
      }

      // ==========================================
      // STUDENT PORTAL AUTHENTICATION (ONEPASS OIDC SSO)
      // Direct Single Sign-On (Zero Manual Typing)
      // ==========================================
      openStudentLoginModal() {
        window.location.href = "{{ route('oauth.login') }}";
      }

      async studentLogout() {
        try {
          await fetch('{{ route("student.logout") }}', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
          });
        } catch (e) {
          // fallback
        }
        this.currentUser = null;
        window.location.reload();
      }

      applyStudentToUi(user) {
        this.currentUser = user;
        this.syncStudentIdentityToForms();

        // 1. Update Desktop Header Profile Container
        const profileContainer = document.getElementById('header-user-profile-container');
        if (profileContainer) {
          const avatarHtml = user.avatar ?
            `<img src="${this.escapeHtml(user.avatar)}" alt="${this.escapeHtml(user.name)}" onerror="this.style.display='none'; document.getElementById('header-student-avatar-box')?.classList.remove('hidden');" class="w-7 h-7 rounded-xl object-cover border border-ics-600/70 shadow flex-shrink-0" id="header-student-avatar-img"><div id="header-student-avatar-box" class="hidden w-7 h-7 rounded-xl bg-gradient-to-tr from-ics-800 to-ics-crimson border border-ics-700 flex items-center justify-center text-white font-bold text-xs shadow flex-shrink-0">${user.initials || 'ST'}</div>` :
            `<div id="header-student-avatar-box" class="w-7 h-7 rounded-xl bg-gradient-to-tr from-ics-800 to-ics-crimson border border-ics-700 flex items-center justify-center text-white font-bold text-xs shadow flex-shrink-0">${user.initials || 'ST'}</div>`;

          profileContainer.innerHTML = `
            <button
              type="button"
              id="user-profile-menu-btn"
              onclick="icsApp.toggleProfileDropdown()"
              class="flex items-center gap-2.5 p-1 px-3 py-1 rounded-2xl bg-slate-900 border border-ics-600/70 hover:border-ics-500 shadow-md transition group"
              title="View student account menu">
              ${avatarHtml}
              <div class="text-left max-w-[130px] truncate">
                <p class="text-xs font-bold text-white leading-tight flex items-center gap-1 truncate">
                  <span id="header-student-name-text" class="truncate">${this.escapeHtml(user.name)}</span>
                  <span class="text-[9px] px-1.5 py-0.2 rounded bg-ics-950 text-ics-300 font-mono font-bold flex-shrink-0 border border-ics-800">Student</span>
                </p>
                <p id="header-student-id-text" class="text-[10px] text-ics-gold font-mono leading-tight truncate">${this.escapeHtml(user.student_id)} &bull; ${this.escapeHtml(user.section || 'AIS')}</p>
              </div>
              <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-ics-400 transition-transform group-hover:translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </button>

            <!-- Dynamic Unified Dropdown Menu (ICS Black & Red Design) -->
            <div id="user-profile-dropdown" class="hidden absolute right-0 mt-2 w-72 bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl py-2 z-50 text-xs">
              <div class="px-4 py-3 border-b border-slate-800 bg-slate-950/80 rounded-t-2xl">
                <p class="text-slate-400 text-[10px] uppercase font-mono tracking-wider font-semibold">Active Student Account</p>
                <p class="font-bold text-white text-sm mt-0.5" id="dropdown-student-name">${this.escapeHtml(user.name)}</p>
                <p class="text-ics-gold font-mono text-[11px]" id="dropdown-student-id">${this.escapeHtml(user.student_id)} &bull; ${this.escapeHtml(user.department || 'Information Systems')}</p>
                <div class="flex items-center gap-2 mt-2">
                  <span class="inline-block px-2 py-0.5 rounded-full text-[9px] font-bold bg-ics-950 text-ics-300 border border-ics-800">
                    Verified ICS Student
                  </span>
                  ${user.section ? `<span class="inline-block px-2 py-0.5 rounded-full text-[9px] font-mono text-slate-300 bg-slate-800 border border-slate-700">Section ${this.escapeHtml(user.section)}</span>` : ''}
                </div>
              </div>

              <div class="px-2 pt-2 space-y-1">
                <a href="https://onepass-gdbe.onrender.com/profile" target="_blank" rel="noopener noreferrer" class="w-full text-left px-3 py-2 rounded-xl bg-ics-950/60 hover:bg-ics-900/80 text-white flex items-center gap-2.5 transition border border-ics-900/80 group">
                  <svg class="w-4 h-4 text-ics-crimson group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                  </svg>
                  <span class="font-bold text-xs text-white">View OnePass Profile</span>
                  <svg class="w-3 h-3 text-ics-gold ml-auto group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
                <!-- Student Order History & Past Purchases Trigger -->
                <button type="button" onclick="icsApp.openStudentOrderHistoryModal()" class="w-full text-left px-3 py-2 rounded-xl bg-amber-500/10 hover:bg-amber-500/20 text-amber-300 flex items-center gap-2.5 transition border border-amber-500/30 group">
                  <svg class="w-4 h-4 text-amber-400 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                  </svg>
                  <span class="font-bold text-xs">My Orders &amp; History</span>
                  <span class="text-[10px] px-2 py-0.5 rounded-full bg-amber-950 font-mono text-amber-300 ml-auto border border-amber-800" id="dropdown-order-count">${(this.reservations || []).length}</span>
                </button>
                <a href="{{ route('oauth.login') }}" class="w-full text-left px-3 py-2 rounded-xl hover:bg-slate-800 text-slate-200 flex items-center gap-2.5 transition">
                  <svg class="w-4 h-4 text-ics-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                  </svg>
                  <span>Switch Student Account (OnePass)</span>
                </a>
                <button type="button" onclick="icsApp.studentLogout()" class="w-full text-left px-3 py-2 rounded-xl hover:bg-rose-950/50 text-rose-300 flex items-center gap-2.5 transition">
                  <svg class="w-4 h-4 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                  </svg>
                  <span>Sign Out</span>
                </button>
              </div>

              ${this.isAdminUser ? `
              <div class="px-2 pt-2 mt-2 border-t border-slate-800">
                <a href="{{ route('admin') }}" class="w-full text-left px-3 py-2 rounded-xl bg-slate-950/80 hover:bg-slate-800 text-slate-200 hover:text-white flex items-center gap-2.5 transition border border-slate-800 group shadow-sm text-xs font-semibold">
                  <svg class="w-4 h-4 text-amber-400 group-hover:rotate-45 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  </svg>
                  <span>Admin Management Console</span>
                  <span class="text-slate-400 group-hover:text-white ml-auto">&rarr;</span>
                </a>
              </div>
              ` : ''}
            </div>
          `;
        }

        // 2. Update Mobile Drawer Card
        const mobCard = document.getElementById('mob-user-profile-card');
        if (mobCard) {
          const mobAvatarHtml = user.avatar ?
            `<img src="${this.escapeHtml(user.avatar)}" alt="${this.escapeHtml(user.name)}" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.classList.remove('hidden');" class="w-9 h-9 rounded-xl object-cover border border-ics-700 shadow group-hover:border-ics-crimson transition"><div class="hidden w-9 h-9 rounded-xl bg-gradient-to-tr from-ics-800 to-ics-crimson border border-ics-700 flex items-center justify-center text-white font-bold text-xs shadow group-hover:scale-105 transition-transform">${user.initials || 'ST'}</div>` :
            `<div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-ics-800 to-ics-crimson border border-ics-700 flex items-center justify-center text-white font-bold text-xs shadow group-hover:scale-105 transition-transform">${user.initials || 'ST'}</div>`;

          mobCard.className = 'p-3 rounded-2xl bg-ics-950/90 border border-ics-900 flex items-center justify-between shadow';
          mobCard.innerHTML = `
            <a href="https://onepass-gdbe.onrender.com/profile" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2.5 hover:opacity-90 transition group w-full" title="Open OnePass Profile">
              ${mobAvatarHtml}
              <div>
                <p class="text-xs font-bold text-white leading-tight flex items-center gap-1" id="mob-user-name">
                  <span>${this.escapeHtml(user.name)}</span>
                  <svg class="w-3 h-3 text-ics-gold opacity-75" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </p>
                <p class="text-[10px] text-ics-gold font-mono" id="mob-user-id">${this.escapeHtml(user.student_id)} &bull; ${this.escapeHtml(user.section || 'Student')}</p>
              </div>
            </a>
          `;
        }
        document.getElementById('mob-drawer-logout-wrap')?.classList.remove('hidden');
      }

      renderLoggedOutStudentUi() {
        // 1. Revert Desktop Profile Container
        const profileContainer = document.getElementById('header-user-profile-container');
        if (profileContainer) {
          profileContainer.innerHTML = `
            <div class="flex items-center gap-2">
              <a
                href="{{ route('oauth.login') }}"
                id="header-student-login-btn"
                class="flex px-3.5 py-1.5 rounded-xl text-xs font-bold bg-gradient-to-r from-ics-700 via-ics-crimson to-ics-800 hover:from-ics-600 hover:to-ics-700 text-white border border-ics-600/70 shadow-md transition items-center gap-2 active:scale-95 group"
                title="Sign in with your verified OnePass campus account">
                <span class="w-2 h-2 rounded-full bg-ics-gold animate-pulse"></span>
                <svg class="w-3.5 h-3.5 text-white group-hover:rotate-12 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span>Student Login (OnePass)</span>
              </a>
              <a
                href="https://onepass-gdbe.onrender.com/onepass/login"
                target="_blank"
                rel="noopener noreferrer"
                class="px-2.5 py-1.5 rounded-xl text-xs font-bold text-ics-gold hover:text-amber-300 hover:bg-slate-800 border border-slate-800 hover:border-slate-700 transition flex items-center gap-1 shadow-sm"
                title="Don't have an account yet? Register on OnePass">
                <span>Register</span>
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
              </a>
            </div>
          `;
        }

        // 2. Revert Mobile Drawer Card
        const mobCard = document.getElementById('mob-user-profile-card');
        if (mobCard) {
          mobCard.className = 'p-3.5 rounded-2xl bg-slate-950/80 border border-slate-800 space-y-2.5';
          mobCard.innerHTML = `
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-slate-800 border border-slate-700 flex items-center justify-center text-slate-300 font-bold text-xs">
                  <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                  </svg>
                </div>
                <div>
                  <p class="text-xs font-bold text-white">Guest Student</p>
                  <p class="text-[10px] text-slate-400 font-mono">Sign in to reserve merch</p>
                </div>
              </div>
              <a
                href="{{ route('oauth.login') }}"
                class="px-3 py-1.5 rounded-xl bg-gradient-to-r from-ics-700 to-ics-800 hover:from-ics-600 hover:to-ics-700 text-white text-[10px] font-bold border border-ics-600 transition shadow flex items-center gap-1.5">
                <span class="w-1.5 h-1.5 rounded-full bg-ics-gold animate-pulse"></span>
                <span>Sign In (OnePass)</span>
              </a>
            </div>
            <div class="pt-2 border-t border-slate-800/80 flex items-center justify-between text-[11px]">
              <span class="text-slate-400">No student account yet?</span>
              <a
                href="https://onepass-gdbe.onrender.com/onepass/login"
                target="_blank"
                rel="noopener noreferrer"
                class="text-ics-gold hover:text-amber-300 font-bold flex items-center gap-1">
                <span>Register on OnePass</span>
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
              </a>
            </div>
          `;
        }
        document.getElementById('mob-drawer-logout-wrap')?.classList.add('hidden');
      }

      // ==========================================
      // SHOPEE-STYLE LIVE ORDER TRACKER
      // ==========================================
      initTracker() {
        this.updateTrackerVisibility();
      }

      updateTrackerVisibility() {
        const trackerSection = document.getElementById('tracker-section');
        if (!trackerSection) return;

        if (!this.currentUser) {
          trackerSection.classList.add('hidden');
          return;
        }

        const activeStatuses = ['pending', 'payment under verification', 'in production', 'ready for pickup', 'cancelled'];
        const activeList = (this.reservations || []).filter(r => {
          const isMine = (
            (this.currentUser.student_id && String(r.student_id).trim().toLowerCase() === String(this.currentUser.student_id).trim().toLowerCase()) ||
            (this.currentUser.email && String(r.student_id).trim().toLowerCase() === String(this.currentUser.email).trim().toLowerCase()) ||
            (this.currentUser.name && String(r.student_name).trim().toLowerCase() === String(this.currentUser.name).trim().toLowerCase())
          );
          if (!isMine) return false;

          const statusLower = String(r.status || '').trim().toLowerCase();
          // Auto-hide cancelled reservation in code after 10 minutes (600,000 ms) without showing timer UI
          if (statusLower === 'cancelled') {
            const updated = r.updated_at ? new Date(r.updated_at).getTime() : 0;
            if (updated && (Date.now() - updated > 600000)) {
              return false;
            }
          }

          return activeStatuses.includes(statusLower);
        });

        if (activeList.length === 0) {
          trackerSection.classList.add('hidden');
          return;
        }

        trackerSection.classList.remove('hidden');

        const selectEl = document.getElementById('tracker-ref-select');
        if (selectEl) {
          selectEl.innerHTML = activeList.map(res =>
            `<option value="${this.escapeHtml(res.ref_code)}">${this.escapeHtml(res.ref_code)} (${this.escapeHtml(res.status)}) — ₱${Number(res.total_amount).toFixed(2)}</option>`
          ).join('');
        }

        if (!this.activeTrackedRef || !activeList.some(r => r.ref_code === this.activeTrackedRef)) {
          this.selectTrackerReservation(activeList[0].ref_code);
        } else {
          this.selectTrackerReservation(this.activeTrackedRef);
        }
      }

      openLoginPromptModal(actionType = 'reservation') {
        const titleEl = document.getElementById('login-prompt-title');
        const descEl = document.getElementById('login-prompt-desc');
        const tipEl = document.getElementById('login-prompt-tip');

        if (actionType === 'reservation') {
          if (titleEl) titleEl.textContent = 'Student Login Required to Reserve';
          if (descEl) descEl.textContent = 'You can browse and select uniforms freely, but confirming your official reservation requires logging in with your OnePass campus credentials for verification.';
          if (tipEl) tipEl.textContent = 'Your selected uniform sizes and cart items will remain saved!';
        } else if (actionType === 'support') {
          if (titleEl) titleEl.textContent = 'Student Login Required for Support';
          if (descEl) descEl.textContent = 'To message ICS officers, inquire about order status, or file a size exchange request, please log in with your verified OnePass student account.';
          if (tipEl) tipEl.textContent = 'Officers will reply directly to your student account tickets.';
        }

        const modal = document.getElementById('login-prompt-modal');
        if (modal) modal.classList.remove('hidden');
      }

      closeLoginPromptModal() {
        const modal = document.getElementById('login-prompt-modal');
        if (modal) modal.classList.add('hidden');
      }

      selectTrackerReservation(refCode) {
        const res = this.reservations.find(r => r.ref_code === refCode);
        if (!res) return;
        this.activeTrackedRef = refCode;

        // Update selector value if called programmatically
        const selectEl = document.getElementById('tracker-ref-select');
        if (selectEl && selectEl.value !== refCode) {
          selectEl.value = refCode;
        }

        // Buyer Account Details
        const initials = (res.student_name || 'JS')
          .split(' ')
          .map(n => n[0])
          .slice(0, 2)
          .join('')
          .toUpperCase() || 'JS';

        const avatarEl = document.getElementById('tracker-buyer-avatar');
        if (avatarEl) avatarEl.textContent = initials;

        const buyerNameEl = document.getElementById('tracker-buyer-name');
        if (buyerNameEl) buyerNameEl.textContent = res.student_name;

        const buyerMetaEl = document.getElementById('tracker-buyer-meta');
        if (buyerMetaEl) {
          buyerMetaEl.textContent = `ID: ${res.student_id} / ${res.department || 'AIS 2B'}`;
        }

        const badgeRefEl = document.getElementById('tracker-badge-ref');
        if (badgeRefEl) badgeRefEl.textContent = res.ref_code;

        const badgeTotalEl = document.getElementById('tracker-badge-total');
        if (badgeTotalEl) badgeTotalEl.textContent = '₱' + Number(res.total_amount).toFixed(2);

        // Status badge styling
        const badgeStatusEl = document.getElementById('tracker-badge-status');
        const st = (res.status || 'Pending').toLowerCase();

        let statusBadgeClass = 'px-2 py-0.5 rounded text-[10px] font-bold ';
        if (st.includes('ready')) {
          statusBadgeClass += 'bg-blue-950 text-blue-300 border border-blue-800';
        } else if (st.includes('claim') || st.includes('complete')) {
          statusBadgeClass += 'bg-emerald-950 text-emerald-300 border border-emerald-800';
        } else if (st.includes('cancel')) {
          statusBadgeClass += 'bg-rose-950 text-rose-300 border border-rose-800 font-extrabold';
        } else {
          statusBadgeClass += 'bg-amber-950 text-amber-300 border border-amber-800';
        }
        if (badgeStatusEl) {
          badgeStatusEl.className = statusBadgeClass;
          badgeStatusEl.textContent = st.includes('cancel') ? 'Cancelled' : res.status;
        }

        // Milestone progression logic
        // Step 1: Order Placed
        // Step 2: Sizing & Prep
        // Step 3: Ready for Pickup
        // Milestone progression logic
        let stepProgress = 1;
        let fillWidth = '12%';

        const fillEl = document.getElementById('tracker-progress-bar-fill');

        if (st.includes('cancel')) {
          stepProgress = 0;
          fillWidth = '100%';
          if (fillEl) {
            fillEl.style.width = '100%';
            fillEl.className = 'absolute top-5 left-0 h-1 bg-gradient-to-r from-rose-600 via-rose-500 to-red-600 -translate-y-1/2 rounded-full z-0 transition-transform duration-500';
          }
        } else {
          if (fillEl) {
            fillEl.className = 'absolute top-5 left-0 h-1 bg-gradient-to-r from-emerald-500 via-ics-gold to-blue-500 -translate-y-1/2 rounded-full z-0 transition-transform duration-500';
          }
          if (st.includes('ready')) {
            stepProgress = 3;
            fillWidth = '70%';
          } else if (st.includes('claim') || st.includes('complete')) {
            stepProgress = 4;
            fillWidth = '100%';
          } else if (st.includes('prep') || st.includes('process')) {
            stepProgress = 2;
            fillWidth = '38%';
          } else {
            stepProgress = 1;
            fillWidth = '12%';
          }
          if (fillEl) fillEl.style.width = fillWidth;
        }

        for (let i = 1; i <= 4; i++) {
          const stepEl = document.getElementById(`tracker-step-${i}`);
          if (!stepEl) continue;
          const circle = stepEl.querySelector('.tracker-step-circle');
          const title = stepEl.querySelector('p:first-of-type');
          if (!circle || !title) continue;

          if (st.includes('cancel')) {
            circle.className = 'tracker-step-circle w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm bg-rose-950 text-rose-400 shadow ring-4 ring-slate-900 border border-rose-800 transition-colors duration-300';
            circle.innerHTML = `<svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>`;
            title.className = 'text-xs font-bold text-rose-400 mt-2.5';
          } else if (i < stepProgress) {
            // Completed milestone
            circle.className = 'tracker-step-circle w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm bg-emerald-600 text-white shadow-lg ring-4 ring-slate-900 transition-colors duration-300';
            circle.innerHTML = `<svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>`;
            title.className = 'text-xs font-bold text-white mt-2.5';
          } else if (i === stepProgress) {
            // Current active milestone
            if (st.includes('claim') || st.includes('complete')) {
              circle.className = 'tracker-step-circle w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm bg-emerald-600 text-white shadow-lg ring-4 ring-slate-900 transition-colors duration-300';
              circle.innerHTML = `<svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>`;
              title.className = 'text-xs font-bold text-emerald-400 mt-2.5';
            } else if (st.includes('ready')) {
              circle.className = 'tracker-step-circle w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm bg-blue-600 text-white shadow-lg ring-4 ring-slate-900 transition-colors duration-300';
              circle.innerHTML = `<svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>`;
              title.className = 'text-xs font-bold text-blue-400 mt-2.5';
            } else {
              circle.className = 'tracker-step-circle w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm bg-amber-500 text-white shadow-lg ring-4 ring-slate-900 transition-colors duration-300';
              circle.innerHTML = `<svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`;
              title.className = 'text-xs font-bold text-amber-400 mt-2.5';
            }
          } else {
            // Future upcoming milestone
            circle.className = 'tracker-step-circle w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm bg-slate-800 text-slate-500 shadow ring-4 ring-slate-900 transition-colors duration-300';
            circle.innerHTML = `<svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>`;
            title.className = 'text-xs font-bold text-slate-500 mt-2.5';
          }
        }

        // Headline & Subtext update
        const headlineEl = document.getElementById('tracker-status-headline');
        const iconBoxEl = document.getElementById('tracker-status-icon-box');
        const pickupDateEl = document.getElementById('tracker-pickup-date-display');
        const pickupSlotEl = document.getElementById('tracker-pickup-slot-display');

        if (pickupDateEl) pickupDateEl.textContent = res.pickup_date || 'Schedule Pending';
        if (pickupSlotEl) pickupSlotEl.textContent = res.pickup_slot || 'Regular Office Hours';

        if (st.includes('ready')) {
          if (headlineEl) headlineEl.textContent = 'Item Ready at ICS Student Council Center!';
          if (iconBoxEl) iconBoxEl.className = 'w-9 h-9 rounded-xl bg-blue-950/80 text-blue-400 border border-blue-800 flex items-center justify-center flex-shrink-0';
        } else if (st.includes('claim') || st.includes('complete')) {
          if (headlineEl) headlineEl.textContent = 'Merchandise Claimed & Verified by Student';
          if (iconBoxEl) iconBoxEl.className = 'w-9 h-9 rounded-xl bg-emerald-950/80 text-emerald-400 border border-emerald-800 flex items-center justify-center flex-shrink-0';
        } else if (st.includes('cancel')) {
          if (headlineEl) headlineEl.textContent = 'Reservation Cancelled — Items Restocked';
          if (iconBoxEl) iconBoxEl.className = 'w-9 h-9 rounded-xl bg-rose-950/80 text-rose-400 border border-rose-800 flex items-center justify-center flex-shrink-0';
        } else {
          if (headlineEl) headlineEl.textContent = 'Reservation Queued & Processing';
          if (iconBoxEl) iconBoxEl.className = 'w-9 h-9 rounded-xl bg-amber-950/80 text-amber-400 border border-amber-800 flex items-center justify-center flex-shrink-0';
        }

        // Update Tracker Payment Info
        const payBadgeEl = document.getElementById('tracker-payment-badge');
        const receiptLinkBox = document.getElementById('tracker-receipt-link-container');
        if (payBadgeEl) {
          payBadgeEl.textContent = `${res.payment_method || 'Cash on Pickup'} · ${res.payment_status || 'Unpaid'}`;
        }
        const referenceEl = document.getElementById('tracker-payment-reference');
        if (referenceEl) {
          const [label, reference] = window.icsReceipt.reference(res);
          referenceEl.textContent = reference ? `${label}: ${reference}` : '';
          referenceEl.classList.toggle('hidden', !reference);
        }
        receiptLinkBox?.classList.toggle('hidden', !window.icsReceipt.hasDetails(res));

        // Update Tracker Cancel Button
        const cancelBtn = document.getElementById('tracker-cancel-btn');
        if (cancelBtn) {
          if (st.includes('cancel')) {
            cancelBtn.disabled = true;
            cancelBtn.className = 'px-3.5 py-1.5 rounded-xl text-xs font-bold bg-slate-900 text-slate-600 border border-slate-800 cursor-not-allowed flex items-center gap-1.5 opacity-60';
            cancelBtn.innerHTML = `
              <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
              <span>Reservation Cancelled</span>
            `;
          } else if (st.includes('claim') || st.includes('complete')) {
            cancelBtn.disabled = true;
            cancelBtn.className = 'px-3.5 py-1.5 rounded-xl text-xs font-bold bg-slate-900 text-slate-600 border border-slate-800 cursor-not-allowed flex items-center gap-1.5 opacity-60';
            cancelBtn.innerHTML = `<span>Claimed (Cannot Cancel)</span>`;
          } else if (st.includes('ready')) {
            cancelBtn.disabled = false;
            cancelBtn.className = 'px-3.5 py-1.5 rounded-xl text-xs font-bold bg-amber-950/80 hover:bg-amber-900 text-amber-300 border border-amber-800 transition flex items-center gap-1.5 shadow cursor-pointer';
            cancelBtn.innerHTML = `
              <svg class="w-3.5 h-3.5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
              <span>Confirmed (Chat Admin to Cancel)</span>
            `;
          } else {
            cancelBtn.disabled = false;
            cancelBtn.className = 'px-3.5 py-1.5 rounded-xl text-xs font-bold bg-rose-950/80 hover:bg-rose-900 text-rose-300 border border-rose-800 transition flex items-center gap-1.5 shadow cursor-pointer';
            cancelBtn.innerHTML = `
              <svg class="w-3.5 h-3.5 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
              <span>Cancel Reservation</span>
            `;
          }
        }
      }

      async cancelActiveTrackedReservation() {
        if (!this.activeTrackedRef) {
          this.showToast('Please select a reservation to cancel', 'warning');
          return;
        }
        const res = this.reservations.find(r => r.ref_code === this.activeTrackedRef);
        if (!res) return;

        if (res.status === 'Cancelled') {
          this.showToast('This reservation is already cancelled.', 'info');
          return;
        }
        if (res.status === 'Claimed') {
          this.showToast('Cannot cancel an order that has already been claimed.', 'warning');
          return;
        }
        if (res.status === 'Ready for Pickup') {
          if (confirm(`Order [${res.ref_code}] is already confirmed by the ICS Council Admin!\n\nTo prevent inventory discrepancies, cancellation requires submitting a support request to the admin.\n\nWould you like to open Support Chat to request cancellation now?`)) {
            this.openStudentSupportModal('Cancel Reservation', res.ref_code);
          }
          return;
        }

        if (!confirm(`Are you sure you want to cancel reservation [${res.ref_code}]? Reserved merchandise units will be restored to inventory.`)) {
          return;
        }

        await this.updateReservationStatus(res.id, 'Cancelled', true);
      }

      printActiveTrackedSlip() {
        if (!this.activeTrackedRef) {
          this.showToast('Please select a reservation to view slip', 'info');
          return;
        }
        const res = (this.reservations || []).find(r => r.ref_code === this.activeTrackedRef);
        this.viewPrintClaimSlip(res || this.activeTrackedRef);
      }

      initCharts() {}

      // ==========================================
      // MOBILE NAVIGATION DRAWER
      // ==========================================
      toggleMobileDrawer() {
        const drawer = document.getElementById('mobile-nav-drawer');
        if (!drawer) return;
        const isOpen = !drawer.classList.contains('translate-x-full');
        if (isOpen) {
          this.closeMobileDrawer();
        } else {
          this.openMobileDrawer();
        }
      }

      openMobileDrawer() {
        const drawer = document.getElementById('mobile-nav-drawer');
        const backdrop = document.getElementById('mobile-nav-backdrop');
        if (drawer) drawer.classList.remove('translate-x-full');
        if (backdrop) backdrop.classList.remove('hidden');
        document.getElementById('mobile-hamburger-btn')?.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
        this.updateMobileDrawerContent();
      }

      closeMobileDrawer() {
        const drawer = document.getElementById('mobile-nav-drawer');
        const backdrop = document.getElementById('mobile-nav-backdrop');
        if (drawer) drawer.classList.add('translate-x-full');
        if (backdrop) backdrop.classList.add('hidden');
        document.getElementById('mobile-hamburger-btn')?.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
      }

      updateMobileDrawerContent() {
        const studentLinks = document.getElementById('mob-drawer-student-links');
        const adminLinks = document.getElementById('mob-drawer-admin-links');
        const mobStudentBtn = document.getElementById('mob-portal-student');
        const mobAdminBtn = document.getElementById('mob-portal-admin');

        if (this.currentView === 'admin') {
          if (studentLinks) studentLinks.classList.add('hidden');
          if (adminLinks) adminLinks.classList.remove('hidden');
          if (mobAdminBtn) {
            mobAdminBtn.className = 'w-full p-3 rounded-2xl bg-gradient-to-r from-ics-800 to-ics-700 text-white font-bold text-xs flex items-center justify-between border border-ics-600 shadow';
          }
          if (mobStudentBtn) {
            mobStudentBtn.className = 'w-full p-3 rounded-2xl bg-slate-950/80 hover:bg-slate-800 text-slate-300 font-semibold text-xs flex items-center justify-between border border-slate-800';
          }
        } else {
          if (studentLinks) studentLinks.classList.remove('hidden');
          if (adminLinks) adminLinks.classList.add('hidden');
          if (mobStudentBtn) {
            mobStudentBtn.className = 'w-full p-3 rounded-2xl bg-gradient-to-r from-ics-800 to-ics-700 text-white font-bold text-xs flex items-center justify-between border border-ics-600 shadow';
          }
          if (mobAdminBtn) {
            mobAdminBtn.className = 'w-full p-3 rounded-2xl bg-slate-950/80 hover:bg-slate-800 text-slate-300 font-semibold text-xs flex items-center justify-between border border-slate-800';
          }
        }
      }

      // ==========================================
      // VIEW SWITCHING (STUDENT vs ADMIN)
      // ==========================================
      switchPortalView(view) {
        if (view === 'admin') {
          window.location.href = "{{ route('admin') }}";
          return;
        }

        this.currentView = 'student';
        const studentContainer = document.getElementById('student-view-container');
        const adminContainer = document.getElementById('admin-view-container');
        const studentSwitch = document.getElementById('portal-switch-student');
        const adminSwitch = document.getElementById('portal-switch-admin');

        if (adminContainer) adminContainer.classList.add('hidden');
        if (studentContainer) studentContainer.classList.remove('hidden');

        if (studentSwitch) studentSwitch.className = 'px-3.5 py-1.5 rounded-xl text-xs font-bold bg-gradient-to-r from-ics-800 to-ics-700 text-white shadow-md transition flex items-center gap-1.5';
        if (adminSwitch) adminSwitch.className = 'px-3.5 py-1.5 rounded-xl text-xs font-bold text-slate-400 hover:text-white transition flex items-center gap-1.5';

        this.updateMobileDrawerContent();
      }

      // Admin Tab Navigation (Whiteboard wireframe tabs + Mobile quick tabs)
      setAdminTab(tabName) {
        this.adminTab = tabName;
        const tabs = ['dashboard', 'infomgmt', 'reservations', 'reports', 'usermgmt', 'actlogs', 'support'];

        tabs.forEach(t => {
          const sec = document.getElementById(`admin-sec-${t}`);
          const btn = document.getElementById(`admin-tab-btn-${t}`);
          if (sec) {
            if (t === tabName) sec.classList.remove('hidden');
            else sec.classList.add('hidden');
          }
          if (btn) {
            if (t === tabName) {
              btn.className = 'admin-nav-btn w-full text-left px-3.5 py-2.5 rounded-2xl text-xs font-bold transition flex items-center justify-between bg-ics-800 text-white shadow-md';
            } else {
              btn.className = 'admin-nav-btn w-full text-left px-3.5 py-2.5 rounded-2xl text-xs font-bold transition flex items-center justify-between text-slate-400 hover:text-white hover:bg-slate-800/80';
            }
          }

          // Sync horizontal mobile quick tabs
          const mobTab = document.getElementById(`admin-mob-tab-${t}`);
          if (mobTab) {
            if (t === tabName) {
              mobTab.className = 'admin-mob-tab flex-shrink-0 px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 bg-ics-800 text-white shadow border border-ics-600';
            } else {
              mobTab.className = 'admin-mob-tab flex-shrink-0 px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 bg-slate-900 border border-slate-800 text-slate-400 hover:text-white';
            }
          }

          // Sync mobile drawer admin module links
          const drawerTab = document.getElementById(`mob-drawer-tab-${t}`);
          if (drawerTab) {
            if (t === tabName) {
              drawerTab.className = 'w-full text-left p-2.5 rounded-xl text-xs font-bold bg-ics-800 text-white flex items-center justify-between shadow';
            } else {
              drawerTab.className = 'w-full text-left p-2.5 rounded-xl text-xs font-medium text-slate-300 hover:bg-slate-800 flex items-center justify-between';
            }
          }
        });

        if (tabName === 'dashboard') {
          setTimeout(() => this.initCharts(), 150);
        } else if (tabName === 'support') {
          this.renderAdminTicketsList();
          if (this.activeAdminTicketId) {
            this.selectAdminTicket(this.activeAdminTicketId);
          }
        }
      }

      quickSwitchRole(role) {
        this.toggleProfileDropdown();
        this.switchPortalView(role);
      }

      toggleProfileDropdown() {
        const drop = document.getElementById('user-profile-dropdown');
        drop.classList.toggle('hidden');
      }

      // ==========================================
      // STUDENT CATALOG FILTER & SEARCH
      // ==========================================
      setCategoryFilter(cat) {
        this.categoryFilter = cat;
        document.querySelectorAll('.cat-filter-btn').forEach(btn => {
          if (btn.getAttribute('data-cat') === cat) {
            btn.className = 'cat-filter-btn flex-shrink-0 px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-bold bg-ics-700 text-white shadow transition';
          } else {
            btn.className = 'cat-filter-btn flex-shrink-0 px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold bg-slate-800/80 hover:bg-slate-800 text-slate-300 transition';
          }
        });
        this.filterCatalogGrid();
      }

      handleSearch(q) {
        this.searchQuery = q.toLowerCase().trim();
        this.filterCatalogGrid();
      }

      filterCatalogGrid() {
        let visibleCount = 0;
        const cards = document.querySelectorAll('.product-card');
        cards.forEach(card => {
          const category = card.getAttribute('data-category');
          const dept = card.getAttribute('data-dept');
          const code = (card.getAttribute('data-code') || '').toLowerCase();
          const title = (card.querySelector('h3')?.textContent || '').toLowerCase();
          const desc = (card.querySelector('p')?.textContent || '').toLowerCase();

          const matchesCat = (
            this.categoryFilter === 'all' ||
            category === this.categoryFilter ||
            dept === this.categoryFilter
          );
          const matchesQuery = (!this.searchQuery || title.includes(this.searchQuery) || code.includes(this.searchQuery) || desc.includes(this.searchQuery));

          if (matchesCat && matchesQuery) {
            visibleCount++;
            card.classList.remove('hidden');
          } else {
            card.classList.add('hidden');
          }
        });
        document.getElementById('catalog-empty-state')?.classList.toggle('hidden', visibleCount > 0);
      }

      // ==========================================
      // PRODUCT DETAIL MODAL & SIZING
      // ==========================================
      openProductModal(prodId) {
        const prod = this.catalog.find(p => p.id == prodId || p.item_code == prodId);
        if (!prod) return;

        this.selectedProduct = prod;
        this.selectedQty = 1;
        this.selectedSize = null;

        document.getElementById('modal-product-img').src = '{{ asset("") }}' + prod.image_path;
        document.getElementById('modal-product-code').textContent = prod.item_code;
        document.getElementById('modal-product-cat').textContent = prod.category;
        document.getElementById('modal-product-name').textContent = prod.name;
        document.getElementById('modal-product-price').textContent = '₱' + Number(prod.price).toFixed(2);
        document.getElementById('modal-product-desc').textContent = prod.description;
        document.getElementById('modal-product-material').textContent = prod.material || 'Collegiate Grade Blend';
        document.getElementById('modal-product-qty').textContent = '1';
        document.getElementById('modal-product-subtotal').textContent = '₱' + Number(prod.price).toFixed(2);

        // Render Size Pills
        const sizesGrid = document.getElementById('modal-sizes-grid');
        sizesGrid.innerHTML = '';

        const sizes = prod.sizes || {
          'XS': 5,
          'S': 10,
          'M': 15,
          'L': 12,
          'XL': 8,
          '2XL': 4,
          '3XL': 1
        };
        const sizeKeys = Object.keys(sizes);
        const hasPlusSizeSurcharge = sizeKeys.some(sz => this.getSizeSurcharge(sz) > 0);
        document.getElementById('modal-size-price-note')?.classList.toggle('hidden', !hasPlusSizeSurcharge);

        sizeKeys.forEach(sz => {
          const count = sizes[sz];
          const isOut = count <= 0;
          const surcharge = this.getSizeSurcharge(sz);
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.setAttribute('aria-pressed', 'false');
          btn.className = `px-3.5 py-1.5 rounded-xl text-xs font-mono font-bold border transition ${
            isOut 
              ? 'bg-slate-950 text-slate-600 border-slate-800 cursor-not-allowed line-through' 
              : 'bg-slate-950 hover:bg-slate-800 text-slate-200 border-slate-700 hover:border-ics-gold'
          }`;
          btn.textContent = surcharge > 0 ? `${sz} (${count}) +₱${surcharge}` : `${sz} (${count})`;
          btn.disabled = isOut;
          btn.onclick = () => this.selectModalSize(sz, btn);
          sizesGrid.appendChild(btn);

          // Auto-select first in-stock size
          if (!this.selectedSize && !isOut) {
            this.selectModalSize(sz, btn);
          }
        });

        const prodModal = document.getElementById('product-modal');
        if (prodModal) {
          prodModal.classList.remove('hidden');
          prodModal.style.display = 'flex';
        }
      }

      getSizeSurcharge(size) {
        const key = String(size || '').trim().toUpperCase();
        return Number((this.sizeSurcharges && this.sizeSurcharges[key]) || 0);
      }

      getUnitPriceForSize(basePrice, size) {
        return Number((Number(basePrice || 0) + this.getSizeSurcharge(size)).toFixed(2));
      }

      syncCartPrices() {
        if (!Array.isArray(this.cart) || !Array.isArray(this.catalog)) return;
        let changed = false;
        this.cart.forEach(item => {
          const prod = this.catalog.find(p => p.item_code === item.productId || String(p.id) === String(item.productId));
          if (!prod) return;
          const expected = this.getUnitPriceForSize(prod.price, item.size);
          if (Number(item.price) !== expected) {
            item.price = expected;
            changed = true;
          }
        });
        if (changed) {
          try { localStorage.setItem('ics_cart', JSON.stringify(this.cart)); } catch (e) {}
        }
      }

      updateModalPricing() {
        if (!this.selectedProduct) return;
        const unitPrice = this.getUnitPriceForSize(this.selectedProduct.price, this.selectedSize);
        const surcharge = this.getSizeSurcharge(this.selectedSize);
        const priceEl = document.getElementById('modal-product-price');
        if (priceEl) {
          priceEl.innerHTML = surcharge > 0
            ? `₱${unitPrice.toFixed(2)} <span class="text-xs font-sans font-semibold text-amber-300/90">(+₱${surcharge} for ${this.escapeHtml(this.selectedSize)})</span>`
            : `₱${unitPrice.toFixed(2)}`;
        }
        const subEl = document.getElementById('modal-product-subtotal');
        if (subEl) {
          subEl.textContent = '₱' + (unitPrice * this.selectedQty).toFixed(2);
        }
      }

      selectModalSize(size, buttonEl) {
        this.selectedSize = size;
        document.querySelectorAll('#modal-sizes-grid button').forEach(b => {
          b.setAttribute('aria-pressed', String(b === buttonEl));
        });
        this.updateModalPricing();
      }

      adjustQty(delta) {
        this.selectedQty = Math.max(1, this.selectedQty + delta);
        document.getElementById('modal-product-qty').textContent = this.selectedQty;
        this.updateModalPricing();
      }

      closeProductModal() {
        const prodModal = document.getElementById('product-modal');
        if (prodModal) {
          prodModal.classList.add('hidden');
          prodModal.style.display = 'none';
        }
      }

      // ==========================================
      // RESERVATION CART & STORAGE
      // ==========================================
      loadCartFromStorage() {
        try {
          return JSON.parse(localStorage.getItem('ics_cart') || '[]');
        } catch (e) {
          return [];
        }
      }

      saveCartToStorage() {
        localStorage.setItem('ics_cart', JSON.stringify(this.cart));
        this.updateCartBadge();
      }

      updateCartBadge() {
        const badge = document.getElementById('nav-cart-badge');
        const count = this.cart.reduce((sum, item) => sum + item.quantity, 0);
        if (badge) badge.textContent = count;

        const mobDrawerBadge = document.getElementById('mob-drawer-cart-count');
        if (mobDrawerBadge) mobDrawerBadge.textContent = count;

        const countText = document.getElementById('cart-item-count-text');
        if (countText) countText.textContent = `${count} items in reservation`;
      }

      addToCartFromModal() {
        if (this.isRealtimePaymentVerified) {this.showToast('Confirm your paid reservation before changing the cart.', 'warning'); return;}
        if (!this.selectedProduct) return;
        if (!this.selectedSize) {
          this.showToast('Please select a size first!', 'warning');
          return;
        }

        const unitPrice = this.getUnitPriceForSize(this.selectedProduct.price, this.selectedSize);
        const existing = this.cart.find(c => c.productId === this.selectedProduct.item_code && c.size === this.selectedSize);
        if (existing) {
          existing.quantity += this.selectedQty;
          existing.price = unitPrice;
        } else {
          this.cart.push({
            productId: this.selectedProduct.item_code,
            productName: this.selectedProduct.name,
            price: unitPrice,
            size: this.selectedSize,
            quantity: this.selectedQty,
            imageSrc: this.selectedProduct.image_path
          });
        }

        this.saveCartToStorage();
        this.closeProductModal();
        this.showToast(`Added ${this.selectedQty}x ${this.selectedProduct.name} (${this.selectedSize}) to cart!`, 'success');
        this.openCartDrawer();
      }

      openCartDrawer() {
        this.renderCartItems();
        document.getElementById('cart-drawer').classList.remove('hidden');
      }

      closeCartDrawer() {
        document.getElementById('cart-drawer').classList.add('hidden');
      }

      renderCartItems() {
        const container = document.getElementById('cart-items-container');
        container.innerHTML = '';

        if (this.cart.length === 0) {
          container.innerHTML = `
            <div class="text-center py-12 text-slate-500">
              <svg class="w-12 h-12 mx-auto text-slate-600 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
              <p class="text-sm font-bold text-slate-400">Your reservation cart is empty</p>
              <p class="text-xs text-slate-500 mt-1">Browse the ICS catalog and reserve your size</p>
            </div>
          `;
          document.getElementById('cart-subtotal').textContent = '₱0.00';
          const cartFeeEl = document.getElementById('cart-fee');
          if (cartFeeEl) cartFeeEl.textContent = '₱0.00';
          document.getElementById('cart-grandtotal').textContent = '₱0.00';
          return;
        }

        let total = 0;
        this.cart.forEach((item, index) => {
          const subtotal = item.price * item.quantity;
          total += subtotal;

          const el = document.createElement('div');
          el.className = 'flex items-center gap-3 p-3 rounded-2xl bg-slate-950/80 border border-slate-800';
          el.innerHTML = `
            <img src="{{ asset('') }}${this.escapeHtml(item.imageSrc)}" alt="${this.escapeHtml(item.productName)}" class="w-14 h-14 rounded-xl object-cover border border-slate-800 flex-shrink-0">
            <div class="flex-1 min-w-0">
              <h4 class="text-xs font-bold text-white truncate">${this.escapeHtml(item.productName)}</h4>
              <div class="flex items-center gap-2 text-[11px] text-slate-400 font-mono mt-0.5">
                <span class="text-ics-gold font-bold">Size: ${this.escapeHtml(item.size)}</span>
                <span>₱${item.price.toFixed(2)}</span>
              </div>
              <div class="flex items-center justify-between mt-2">
                <div class="flex items-center border border-slate-700 rounded-lg bg-slate-900 p-0.5 text-xs font-mono">
                  <button onclick="icsApp.updateCartQty(${index}, -1)" class="w-5 h-5 flex items-center justify-center text-slate-400 hover:text-white">-</button>
                  <span class="w-6 text-center font-bold text-white">${item.quantity}</span>
                  <button onclick="icsApp.updateCartQty(${index}, 1)" class="w-5 h-5 flex items-center justify-center text-slate-400 hover:text-white">+</button>
                </div>
                <button onclick="icsApp.removeCartItem(${index})" class="text-[10px] text-rose-400 hover:underline">Remove</button>
              </div>
            </div>
          `;
          container.appendChild(el);
        });

        const additionalFee = 10.00;
        const grandTotal = total + additionalFee;

        document.getElementById('cart-subtotal').textContent = '₱' + total.toFixed(2);
        const cartFeeEl = document.getElementById('cart-fee');
        if (cartFeeEl) cartFeeEl.textContent = '₱' + additionalFee.toFixed(2);
        document.getElementById('cart-grandtotal').textContent = '₱' + grandTotal.toFixed(2);
      }

      updateCartQty(index, delta) {
        if (this.isRealtimePaymentVerified) {this.showToast('Confirm your paid reservation before changing the cart.', 'warning'); return;}
        if (!this.cart[index]) return;
        this.cart[index].quantity += delta;
        if (this.cart[index].quantity <= 0) {
          this.cart.splice(index, 1);
        }
        this.saveCartToStorage();
        this.renderCartItems();
      }

      removeCartItem(index) {
        if (this.isRealtimePaymentVerified) {this.showToast('Confirm your paid reservation before changing the cart.', 'warning'); return;}
        this.cart.splice(index, 1);
        this.saveCartToStorage();
        this.renderCartItems();
      }

      // ==========================================
      // CHECKOUT MODAL & REAL-TIME SANDBOX PAYMENT
      // ==========================================
      async openCheckoutModal() {
        if (!this.currentUser) {
          this.closeCartDrawer();
          this.openLoginPromptModal('reservation');
          return;
        }
        this.restoreSavedCheckoutProgressIfAny();
        if (this.cart.length === 0) {
          this.showToast('Please add items to your cart first!', 'warning');
          return;
        }
        this.closeCartDrawer();
        this.syncStudentIdentityToForms();
        const subtotal = this.cart.reduce((sum, it) => sum + (it.price * it.quantity), 0);
        const fee = 10.00;
        const grandTotal = subtotal + fee;

        const subEl = document.getElementById('chk-subtotal-preview');
        if (subEl) subEl.textContent = '₱' + subtotal.toFixed(2);
        const feeEl = document.getElementById('chk-fee-preview');
        if (feeEl) feeEl.textContent = '₱' + fee.toFixed(2);
        const totalEl = document.getElementById('chk-total-preview');
        if (totalEl) totalEl.textContent = '₱' + grandTotal.toFixed(2);

        // Update PayMongo Styled Breakdown & Headers
        const pmTotalDue = document.getElementById('pm-header-total-due');
        if (pmTotalDue) pmTotalDue.textContent = '₱' + grandTotal.toFixed(2);
        const pmSubtotal = document.getElementById('pm-breakdown-subtotal');
        if (pmSubtotal) pmSubtotal.textContent = '₱' + subtotal.toFixed(2);
        const pmSubtotalVal = document.getElementById('pm-breakdown-subtotal-val');
        if (pmSubtotalVal) pmSubtotalVal.textContent = '₱' + subtotal.toFixed(2);

        document.getElementById('checkout-error')?.classList.add('hidden');
        if (this.sandboxToken) {
          try {
            const response = await fetch('{{ url('api/payment/sandbox') }}/' + this.sandboxToken + '/status', {
              headers: {'Accept': 'application/json'}, cache: 'no-store'
            });
            if ([404, 410].includes(response.status)) {
              this.clearSavedCheckoutProgress();
            } else {
              const data = await response.json();
              if (!response.ok || !data.session) throw new Error('Unable to verify saved payment.');
              const payment = data.session;
              if (payment.student_id !== this.currentUser?.student_id) this.clearSavedCheckoutProgress();
              else if (payment.status === 'paid') this.handleVerifiedSandboxPayment(payment, true);
              else {
                this.sandboxUrl = payment.sandbox_url;
                this.qrScanUrl = payment.qr_scan_url;
                this._providerMethod = payment.method;
                this.restoreCheckoutMethod(payment.method);
                this.renderSandboxQrCode(this.qrScanUrl);
                if (!this.sandboxPollTimer) this.sandboxPollTimer = setInterval(() => this.pollSandboxPaymentStatus(), 1500);
              }
            }
          } catch (error) {
            this.showToast('Unable to verify saved payment. Check your connection and reopen checkout.', 'error');
            return;
          }
        } else {
          this.restoreCheckoutMethod(this.selectedPaymentMethod || 'Cash on Pickup');
        }
        this.updateReceiptUploadPreview();
        this.applyVerifiedPaymentLock();

        document.getElementById('checkout-modal').classList.remove('hidden');
      }

      closeCheckoutModal() {
        this.saveCheckoutProgress();
        document.getElementById('checkout-modal').classList.add('hidden');
        this.closeQrZoomModal();
        if (this.sandboxPollTimer) {
          clearInterval(this.sandboxPollTimer);
          this.sandboxPollTimer = null;
        }
      }

      saveCheckoutProgress() {
        if (this.selectedPaymentMethod === 'Cash on Pickup') return;
        const referenceNumber = this.confirmedPayment ? '' : document.getElementById('chk-gcash-ref')?.value || '';
        if (!this.sandboxToken && !this.receiptBase64 && !referenceNumber) return;
        const progress = {
          selectedPaymentMethod: this.selectedPaymentMethod,
          referenceNumber,
          receiptBase64: this.receiptBase64 || null,
          receiptFileName: this.receiptFileName || '',
          sandboxToken: this.sandboxToken || null,
          studentId: this.currentUser?.student_id,
          cart: this.cart,
          savedAt: Date.now()
        };
        try {
          localStorage.setItem('ics_checkout_saved_progress', JSON.stringify(progress));
        } catch (e) {
          console.warn('Could not cache checkout progress:', e);
        }
      }

      restoreSavedCheckoutProgressIfAny() {
        try {
          const raw = localStorage.getItem('ics_checkout_saved_progress');
          if (!raw) return false;
          const progress = JSON.parse(raw);
          if (!progress || progress.studentId !== this.currentUser?.student_id || Date.now() - (progress.savedAt || 0) > 24 * 3600 * 1000) {
            localStorage.removeItem('ics_checkout_saved_progress');
            return false;
          }
          if (progress.sandboxToken && Array.isArray(progress.cart)) {
            this.cart = progress.cart;
            this.saveCartToStorage();
          }
          this.selectedPaymentMethod = progress.selectedPaymentMethod || 'GCash Online';
          this.isRealtimePaymentVerified = false;
          this.confirmedPayment = null;
          this.receiptBase64 = progress.receiptBase64 || null;
          this.receiptFileName = progress.receiptFileName || '';
          this.sandboxToken = progress.sandboxToken || null;

          const refInput = document.getElementById('chk-gcash-ref');
          if (refInput) refInput.value = progress.isRealtimePaymentVerified ? '' : progress.referenceNumber || '';
          return true;
        } catch (e) {
          console.warn('Error reading saved checkout progress:', e);
          return false;
        }
      }

      clearSavedCheckoutProgress() {
        try {
          localStorage.removeItem('ics_checkout_saved_progress');
        } catch (e) {}
        this.isRealtimePaymentVerified = false;
        this.confirmedPayment = null;
        this.sandboxToken = null;
        this.sandboxUrl = null;
        this.qrScanUrl = null;
        this.receiptUpload = null;
        this.receiptBase64 = null;
        this.receiptFileName = '';
        const refInput = document.getElementById('chk-gcash-ref');
        if (refInput) refInput.value = '';
        this.draftGcashRef = '';
        this.draftMayaRef = '';
        this.restoreCheckoutMethod('Cash on Pickup');
        this.updateReceiptUploadPreview();
        this.applyVerifiedPaymentLock();
      }

      restoreCheckoutMethod(method) {
        const category = {
          'Cash on Pickup': 'cash',
          'GCash Online': 'gcash',
          'Maya Online': 'maya',
          'Debit/Credit Card': 'card'
        }[method];
        this.togglePaymentMethod(category || 'cash', true);
      }

      applyVerifiedPaymentLock() {
        const payment = this.confirmedPayment;
        const readyNotice = document.getElementById('chk-payment-ready-notice');
        readyNotice?.classList.toggle('hidden', !payment);
        document.querySelectorAll('input[name="chk_payment_method"]').forEach(radio => {
          radio.disabled = Boolean(payment);
        });
        if (!payment) return;

        document.getElementById('gcash-payment-box')?.classList.add('hidden');
        document.getElementById('card-payment-box')?.classList.add('hidden');
        const readyLabel = document.getElementById('payment-ready-label');
        const referenceLabel = document.getElementById('payment-ready-reference');
        const [label, reference] = window.icsReceipt.reference(payment);
        const status = payment.payment_status === 'Test Payment' ? 'Test payment complete. No money was charged.' : 'Payment confirmed.';
        if (readyLabel) readyLabel.textContent = `${payment.payment_method}. ${status} Confirm your reservation below.`;
        if (referenceLabel) referenceLabel.textContent = `${label}: ${reference}`;
      }

      openCheckoutReceipt() {
        const payment = this.confirmedPayment;
        if (payment) {
          this.openReceiptViewModal(payment);
        } else if (this.receiptBase64) {
          const total = this.cart.reduce((sum, item) => sum + item.price * item.quantity, 10);
          this.openReceiptViewModal({
            student_name: this.currentUser?.name,
            total_amount: total,
            payment_reference: document.getElementById('chk-gcash-ref')?.value.trim(),
            payment_reference_label: this.selectedPaymentMethod === 'Maya Online' ? 'Maya Ref' : 'GCash Ref',
            payment_method: this.selectedPaymentMethod,
            payment_status: 'Pending submission',
            receipt_image: this.receiptBase64
          });
        }
      }

      openReceiptViewModalDirect(imgSrc) {
        if (imgSrc) this.openReceiptViewModal(imgSrc);
      }

      openQrZoomModal() {
        const subtotal = this.cart.reduce((sum, it) => sum + (it.price * it.quantity), 0);
        const fee = 10.00;
        const grandTotal = subtotal + fee;
        const qrAmountEl = document.getElementById('qr-zoom-amount');
        if (qrAmountEl) qrAmountEl.textContent = '₱' + grandTotal.toFixed(2);
        if (this.qrScanUrl) {
          this.renderSandboxQrCode(this.qrScanUrl);
        }
        const modal = document.getElementById('qr-zoom-modal');
        if (modal) modal.classList.remove('hidden');
      }

      closeQrZoomModal() {
        const modal = document.getElementById('qr-zoom-modal');
        if (modal) modal.classList.add('hidden');
      }

      togglePaymentMethod(method, isRestoring = false) {
        if (!isRestoring && this.isRealtimePaymentVerified) {
          this.showToast('Payment has already been confirmed and locked to this method.', 'warning');
          return;
        }

        const gcashBox = document.getElementById('gcash-payment-box');
        const cardBox = document.getElementById('card-payment-box');
        const totalLabel = document.getElementById('chk-total-label');
        const channelBadge = document.getElementById('online-channel-badge');
        const channelInline = document.getElementById('online-channel-name-inline');
        const refLabel = document.getElementById('online-ref-label');
        const zoomChannelText = document.getElementById('qr-zoom-channel-text');
        const headerTitle = document.getElementById('pm-header-order-title');
        const refInput = document.getElementById('chk-gcash-ref');

        const previousMethod = this.selectedPaymentMethod;
        const radioValue = method === 'cash' ? 'Cash on Pickup' : method === 'card' ? 'Debit/Credit Card' : 'GCash Online';
        const radio = document.querySelector(`input[name="chk_payment_method"][value="${radioValue}"]`);
        if (radio) radio.checked = true;

        if (!this.isRealtimePaymentVerified && refInput) {
          if (this.selectedPaymentMethod === 'GCash Online') {
            this.draftGcashRef = refInput.value;
          } else if (this.selectedPaymentMethod === 'Maya Online') {
            this.draftMayaRef = refInput.value;
          }
        }

        this.selectedPaymentMethod = method === 'maya' ? 'Maya Online' : radioValue;
        if (this.selectedPaymentMethod !== previousMethod) {
          this.receiptUpload = null;
          this.receiptBase64 = null;
          this.receiptFileName = '';
          this.updateReceiptUploadPreview();
        }

        if (method === 'cash') {
          if (gcashBox) gcashBox.classList.add('hidden');
          if (cardBox) cardBox.classList.add('hidden');
          if (totalLabel) totalLabel.textContent = 'Total Payable upon Pickup:';
          if (headerTitle) headerTitle.textContent = 'ICS Merchandise Order (Cash on Pickup)';
          if (this.sandboxPollTimer) {
            clearInterval(this.sandboxPollTimer);
            this.sandboxPollTimer = null;
          }
          return;
        }

        if (method === 'card') {
          if (gcashBox) gcashBox.classList.add('hidden');
          if (cardBox) cardBox.classList.remove('hidden');
          if (headerTitle) headerTitle.textContent = 'ICS Merchandise Order (Debit/Credit Card)';
          if (totalLabel) totalLabel.textContent = 'Total Card Charge:';
          if (channelBadge) {
            channelBadge.textContent = 'Visa / Mastercard (Direct)';
            channelBadge.className = 'px-2 py-0.5 rounded-full text-[9px] font-black bg-indigo-500 text-white';
          }
          if (channelInline) {
            channelInline.textContent = 'Debit / Credit Card';
            channelInline.className = 'text-indigo-300';
          }
          if (zoomChannelText) zoomChannelText.textContent = 'Card Normal Camera QR';
          if (refInput) refInput.value = '';
        } else if (method === 'maya') {
          if (cardBox) cardBox.classList.add('hidden');
          if (gcashBox) gcashBox.classList.remove('hidden');
          if (headerTitle) headerTitle.textContent = 'ICS Merchandise Order (Maya Online)';
          if (totalLabel) totalLabel.textContent = 'Total Maya to Send:';
          if (channelBadge) {
            channelBadge.textContent = 'Maya Official Checkout';
            channelBadge.className = 'px-2 py-0.5 rounded-full text-[9px] font-black bg-emerald-500 text-slate-950';
          }
          if (channelInline) {
            channelInline.textContent = 'Maya';
            channelInline.className = 'text-emerald-300';
          }
          if (refLabel) refLabel.textContent = 'Maya Reference Number';
          if (zoomChannelText) zoomChannelText.textContent = 'E-Wallet Camera QR (GCash & Maya)';
          if (refInput && !this.isRealtimePaymentVerified) {
            refInput.value = this.draftMayaRef || '';
            refInput.placeholder = 'e.g. MAYA-938475829102 or Ref No.';
          }
        } else {
          if (cardBox) cardBox.classList.add('hidden');
          if (gcashBox) gcashBox.classList.remove('hidden');
          if (headerTitle) headerTitle.textContent = 'ICS Merchandise Order (GCash Online)';
          if (totalLabel) totalLabel.textContent = 'Total GCash to Send:';
          if (channelBadge) {
            channelBadge.textContent = 'GCash Online Checkout';
            channelBadge.className = 'px-2 py-0.5 rounded-full text-[9px] font-black bg-blue-500 text-white';
          }
          if (channelInline) {
            channelInline.textContent = 'GCash';
            channelInline.className = 'text-blue-300';
          }
          if (refLabel) refLabel.textContent = 'GCash Reference Number';
          if (zoomChannelText) zoomChannelText.textContent = 'E-Wallet Camera QR (GCash & Maya)';
          if (refInput && !this.isRealtimePaymentVerified) {
            refInput.value = this.draftGcashRef || '';
            refInput.placeholder = 'e.g. 100293847582 or GCASH-REF-XXXX';
          }
        }

        const subtotal = this.cart.reduce((sum, it) => sum + (it.price * it.quantity), 0);
        const grandTotal = subtotal + 10.00;
        const badge = document.getElementById('gcash-amount-badge');
        if (badge) badge.textContent = '₱' + grandTotal.toFixed(2);

        for (const [channel, style] of [['gcash', 'bg-blue-600 text-white'], ['maya', 'bg-emerald-500 text-slate-950']]) {
          const button = document.getElementById('btn-ewallet-' + channel);
          if (!button) continue;
          const selected = method === channel;
          button.setAttribute('aria-pressed', String(selected));
          button.className = 'px-3 py-1 rounded-lg text-[10px] font-bold transition cursor-pointer ' + (selected ? style : 'text-slate-400 hover:text-white');
        }

        if (!isRestoring) this.initSandboxPaymentSession(this.selectedPaymentMethod);
      }

      async initSandboxPaymentSession(methodName) {
        if (this._initializingPayment) return;
        this._initializingPayment = true;
        const subtotal = this.cart.reduce((sum, it) => sum + (it.price * it.quantity), 0);
        const grandTotal = subtotal + 10.00;

        // If we already have an active unpaid sandbox token for this modal, just update its method
        if (this.sandboxToken && !this.isRealtimePaymentVerified) {
          try {
            const stepResponse = await fetch(`{{ url('api/payment/sandbox') }}/${this.sandboxToken}/step`, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
              },
              body: JSON.stringify({ method: methodName })
            });
            const stepData = await stepResponse.json();
            if (stepResponse.status === 409) {
              this.restoreCheckoutMethod(this._providerMethod || methodName);
              this.showToast(stepData.message, 'warning');
              this._initializingPayment = false;
              return;
            }
            if (!stepResponse.ok || !stepData.success) throw new Error(stepData.message || 'Payment session expired.');
            if (stepData.session.status === 'paid') {
              this._initializingPayment = false;
              this.handleVerifiedSandboxPayment(stepData.session);
              return;
            }
            this._providerMethod = stepData.session.method;
            this.sandboxUrl = stepData.session.sandbox_url;
            this.qrScanUrl = stepData.session.qr_scan_url;
            this.renderSandboxQrCode(this.qrScanUrl);
            this.saveCheckoutProgress();
          } catch (e) {this.sandboxToken = null; this._initializingPayment = false; this.showToast(e.message || 'Payment session unavailable. Reopen checkout to retry.', 'error'); return;}
          this._initializingPayment = false;
          if (this.selectedPaymentMethod === 'Cash on Pickup') return;
          if (this.selectedPaymentMethod !== this._providerMethod) {
            this.initSandboxPaymentSession(this.selectedPaymentMethod);
            return;
          }
          if (!this.sandboxPollTimer) {
            this.sandboxPollTimer = setInterval(() => this.pollSandboxPaymentStatus(), 1500);
          }
          return;
        }

        try {
          const res = await fetch('{{ route("api.payment.sandbox.create") }}', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
              method: methodName,
              amount: grandTotal,
              student_name: document.getElementById('chk-name')?.value || (this.currentUser?.name ?? 'Juan Dela Cruz'),
              student_id: document.getElementById('chk-id')?.value || (this.currentUser?.student_id ?? '2024-10822-AIS'),
              department: document.getElementById('chk-dept')?.value || (this.currentUser?.department ?? 'AIS'),
              year_level: document.getElementById('chk-year')?.value || (this.currentUser?.year_level ?? '2nd Year'),
              contact: document.getElementById('chk-contact')?.value || (this.currentUser?.contact ?? '09171234567'),
              items: this.cart
            })
          });

          const data = await res.json();
          if (!res.ok || !data.success) throw new Error(Object.values(data.errors || {}).flat().join(' ') || data.message || 'Payment portal could not start.');
          if (data.success && data.token) {
            this._providerMethod = data.session.method;
            for (const id of ['chk-total-preview', 'gcash-amount-badge', 'pm-header-total-due']) {
              const amount = document.getElementById(id);
              if (amount) amount.textContent = '₱' + Number(data.session.amount).toFixed(2);
            }
            this.sandboxToken = data.token;
            this.sandboxUrl = data.sandbox_url;
            this.qrScanUrl = data.qr_scan_url || data.sandbox_url;
            this.renderSandboxQrCode(this.qrScanUrl);
            this.saveCheckoutProgress();

            if (this.sandboxPollTimer) clearInterval(this.sandboxPollTimer);
            this.sandboxPollTimer = setInterval(() => this.pollSandboxPaymentStatus(), 1500);
            if (this.selectedPaymentMethod === 'Cash on Pickup') {clearInterval(this.sandboxPollTimer); this.sandboxPollTimer = null;}
          }
        } catch (err) {
          this.showToast(err.message || 'Payment portal could not start. Please retry.', 'error');
        } finally {
          this._initializingPayment = false;
          if (methodName !== this.selectedPaymentMethod && this.selectedPaymentMethod !== 'Cash on Pickup') this.initSandboxPaymentSession(this.selectedPaymentMethod);
        }
      }

      renderSandboxQrCode(targetUrl) {
        if (!targetUrl || typeof QRCode === 'undefined') return;

        const smallContainer = document.getElementById('dynamic-qr-container');
        if (smallContainer) {
          smallContainer.innerHTML = '';
          new QRCode(smallContainer, {
            text: targetUrl,
            width: 96,
            height: 96,
            colorDark: '#0f172a',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
          });
        }

        const zoomContainer = document.getElementById('qr-zoom-dynamic-container');
        if (zoomContainer) {
          zoomContainer.innerHTML = '';
          new QRCode(zoomContainer, {
            text: targetUrl,
            width: 240,
            height: 240,
            colorDark: '#0f172a',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
          });
        }
      }

      openSandboxSimulatorPopup() {
        if (this._initializingPayment || !this.sandboxToken || !this.sandboxUrl || this._providerMethod !== this.selectedPaymentMethod) {
          this.showToast('Preparing the payment portal. Try again in a moment.', 'info');
          this.initSandboxPaymentSession(this.selectedPaymentMethod);
          return;
        }
        const width = 440;
        const height = 780;
        const left = Math.max(20, Math.round((window.screen.width - width) / 2));
        const top = Math.max(20, Math.round((window.screen.height - height) / 2));
        this.sandboxPopupRef = window.open(
          this.sandboxUrl,
          'ICS_Online_Payment_Sandbox',
          `width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=yes`
        );
        if (!this.sandboxPopupRef) this.showToast('Your browser blocked the payment window. Allow popups for this site and try again.', 'warning');
        if (this.sandboxPopupRef && this.sandboxPopupRef.focus) {
          try {
            this.sandboxPopupRef.focus();
          } catch (e) {}
        }
      }

      setupPaymentCrossWindowListeners() {
        const refresh = data => {if (data?.type === 'ICS_PAYMENT_SUCCESS' && data.token === this.sandboxToken) this.pollSandboxPaymentStatus();};
        window.addEventListener('message', event => {if (event.origin === window.location.origin) refresh(event.data);});
        if (typeof BroadcastChannel !== 'undefined') {this.paymentBroadcastChannel = new BroadcastChannel('ics_payment_channel'); this.paymentBroadcastChannel.onmessage = event => refresh(event.data);}
        window.addEventListener('storage', event => {
          if (event.key !== 'ics_payment_paid_token' || !event.newValue) return;
          try {
            const payload = JSON.parse(event.newValue);
            if (payload?.token && payload.token === this.sandboxToken) this.pollSandboxPaymentStatus();
          } catch (e) {}
        });
        const syncOnReturn = () => {
          if (!document.hidden && this.sandboxToken && !this.isRealtimePaymentVerified) this.pollSandboxPaymentStatus();
        };
        window.addEventListener('focus', syncOnReturn);
        document.addEventListener('visibilitychange', syncOnReturn);
      }

      handleVerifiedSandboxPayment(session, restoring = false) {
        if (!session || session.token !== this.sandboxToken || session.student_id !== this.currentUser?.student_id
          || session.status !== 'paid' || !session.reference_number || this.isRealtimePaymentVerified) return;

        this.restoreCheckoutMethod(session.method);
        this.receiptUpload = null;
        this.confirmedPayment = window.icsReceipt.fromSession(
          session, this.receiptBase64 || session.receipt_image || session.receipt_base64
        );
        this.isRealtimePaymentVerified = true;
        if (this.sandboxPollTimer) clearInterval(this.sandboxPollTimer);
        this.sandboxPollTimer = null;
        this.applyVerifiedPaymentLock();
        this.saveCheckoutProgress();
        if (restoring) return;

        this.closeQrZoomModal();
        document.getElementById('checkout-modal')?.classList.remove('hidden');
        const button = document.getElementById('chk-submit-btn');
        button?.scrollIntoView({behavior: 'smooth', block: 'nearest'});
        button?.focus({preventScroll: true});
        this.showToast('Payment confirmed. Select Confirm & Generate Slip to finalize your reservation.', 'success');
      }

      async pollSandboxPaymentStatus() {
        if (!this.sandboxToken || this.isRealtimePaymentVerified || this._isPollingSandbox) return;
        this._isPollingSandbox = true;

        try {
          const res = await fetch(`{{ url('api/payment/sandbox') }}/${this.sandboxToken}/status`, {headers: {'Accept': 'application/json'}, cache: 'no-store'});
          if (!res.ok) return;
          const data = await res.json();
          if (!data.success || !data.session) return;

          // If payment was verified while network request was in-flight, exit immediately
          if (this.isRealtimePaymentVerified) return;

          const s = data.session;
          const banner = document.getElementById('sandbox-realtime-banner');
          const statusDot = document.getElementById('sandbox-status-dot');
          const statusText = document.getElementById('sandbox-status-text');
          const zoomStatus = document.getElementById('qr-zoom-live-status');

          if (s.status === 'scanned') {
            if (banner) banner.className = 'p-2.5 rounded-xl bg-blue-950/60 border border-blue-500/80 flex items-center justify-between gap-2 text-[11px]';
            if (statusDot) statusDot.className = 'w-2.5 h-2.5 rounded-full bg-blue-400 animate-ping flex-shrink-0';
            if (statusText) statusText.textContent = `QR Scanned! Customer opened ${s.method} portal on phone...`;
            if (zoomStatus) {
              zoomStatus.textContent = 'QR Scanned on Phone!';
              zoomStatus.className = 'inline-flex items-center gap-1 text-[11px] font-bold text-blue-600';
            }
          } else if (s.status === 'authenticated') {
            if (banner) banner.className = 'p-2.5 rounded-xl bg-indigo-950/60 border border-indigo-400/80 flex items-center justify-between gap-2 text-[11px]';
            if (statusDot) statusDot.className = 'w-2.5 h-2.5 rounded-full bg-indigo-400 flex-shrink-0';
            if (statusText) statusText.textContent = `Portal Verified (${s.student_name})! Awaiting confirmation...`;
            if (zoomStatus) {
              zoomStatus.textContent = 'Logged In! Confirming...';
              zoomStatus.className = 'inline-flex items-center gap-1 text-[11px] font-bold text-indigo-600';
            }
          } else if (s.status === 'paid') {
            this.handleVerifiedSandboxPayment(s);
          }
        } catch (err) {
          // Ignore transient poll errors
        } finally {
          this._isPollingSandbox = false;
        }
      }

      updateReceiptUploadPreview() {
        const attached = Boolean(this.receiptBase64);
        document.getElementById('receipt-upload-placeholder')?.classList.toggle('hidden', attached);
        document.getElementById('receipt-upload-preview-container')?.classList.toggle('hidden', !attached);
        const preview = document.getElementById('receipt-upload-preview-img');
        const fileName = document.getElementById('receipt-file-name');
        if (preview && attached) preview.src = this.receiptBase64;
        else preview?.removeAttribute('src');
        if (fileName) fileName.textContent = attached ? this.receiptFileName || 'Uploaded receipt' : '';
      }

      async handleReceiptFileSelect(event) {
        const input = event.target;
        const file = input.files[0];
        if (!file || this.isRealtimePaymentVerified || !['GCash Online', 'Maya Online'].includes(this.selectedPaymentMethod)) return;
        input.value = '';
        this.receiptUpload = null;
        if (!/^image\/(jpeg|png|webp)$/i.test(file.type) && !/\.(jpe?g|png|webp)$/i.test(file.name)) {
          this.showToast('Please upload a JPG, PNG, or WebP receipt image.', 'warning');
          return;
        }

        const upload = Symbol();
        this.receiptUpload = upload;
        let url;
        try {
          url = URL.createObjectURL(file);
          const image = new Image();
          image.src = url;
          await image.decode();
          if (this.receiptUpload !== upload) return;

          const scale = Math.min(1, 1800 / Math.max(image.naturalWidth, image.naturalHeight));
          const canvas = document.createElement('canvas');
          canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
          canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
          const context = canvas.getContext('2d');
          context.fillStyle = '#fff';
          context.fillRect(0, 0, canvas.width, canvas.height);
          context.drawImage(image, 0, 0, canvas.width, canvas.height);
          const receipt = canvas.toDataURL('image/jpeg', 0.9);
          if (!receipt.startsWith('data:image/jpeg;base64,')) throw new Error('Image encoding failed.');

          this.receiptBase64 = receipt;
          this.receiptFileName = file.name;
          this.updateReceiptUploadPreview();
          this.saveCheckoutProgress();
          this.showToast('Payment receipt attached for council verification.', 'info');
        } catch (error) {
          if (this.receiptUpload === upload) this.showToast('Could not open that receipt image. Try another JPG, PNG, or WebP.', 'error');
        } finally {
          if (url) URL.revokeObjectURL(url);
          if (this.receiptUpload === upload) this.receiptUpload = null;
        }
      }

      async submitReservation(e) {
        if (e && e.preventDefault) e.preventDefault();

        // Anti-Spam / Double-Submit Protection: Lock concurrent or rapid repeated clicks
        if (this.isSubmittingReservation) {
          return;
        }

        if (this.receiptUpload) {
          this.showToast('Please wait for the receipt image to finish loading.', 'warning');
          return;
        }

        if (!this.cart || this.cart.length === 0) {
          this.showToast('Your reservation cart is empty. Please add merchandise items first.', 'warning');
          return;
        }

        const subtotal = this.cart.reduce((sum, it) => sum + (it.price * it.quantity), 0);
        const fee = 10.00;
        const total = subtotal + fee;

        const paymentRef = (document.getElementById('chk-gcash-ref')?.value || '').trim();
        document.getElementById('checkout-error')?.classList.add('hidden');
        if (this.selectedPaymentMethod === 'Debit/Credit Card' && !this.isRealtimePaymentVerified && this.sandboxToken) {
          await this.pollSandboxPaymentStatus();
        }
        if (this.selectedPaymentMethod === 'Debit/Credit Card' && !this.isRealtimePaymentVerified) {this.showToast('Complete card payment in the portal before confirming your reservation.', 'warning'); return;}

        if (!this.isRealtimePaymentVerified && ['GCash Online', 'Maya Online'].includes(this.selectedPaymentMethod)) {
          if (!paymentRef && !this.receiptBase64) {
            this.showToast(`For ${this.selectedPaymentMethod}, complete payment in the portal or provide your wallet receipt for council verification.`, 'warning');
            return;
          }
        }

        // Lock submission immediately
        this.isSubmittingReservation = true;

        const submitBtn = document.getElementById('chk-submit-btn');
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.classList.add('opacity-60', 'pointer-events-none', 'cursor-not-allowed');
          submitBtn.innerHTML = `
            <svg class="w-4 h-4 animate-spin inline mr-1.5" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <span>Processing Order...</span>
          `;
        }

        const payload = {
          student_name: document.getElementById('chk-name').value,
          student_id: document.getElementById('chk-id').value,
          department: document.getElementById('chk-dept').value,
          year_level: document.getElementById('chk-year').value,
          contact: document.getElementById('chk-contact').value,
          pickup_date: document.getElementById('chk-date').value,
          pickup_slot: document.getElementById('chk-slot').value,
          notes: document.getElementById('chk-notes').value,
          items: this.cart,
          total_amount: total,
          payment_method: this.selectedPaymentMethod,
          payment_reference: this.isRealtimePaymentVerified ? null : paymentRef,
          payment_token: this.isRealtimePaymentVerified ? this.sandboxToken : null,
          receipt_image: this.receiptBase64 || null
        };

        try {
          const res = await fetch('{{ route("api.reservations.store") }}', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify(payload)
          });

          let data;
          try {
            data = await res.json();
          } catch (parseErr) {
            throw new Error('Server returned invalid response');
          }

          if (!res.ok || !data.success) {
            let errorMsg = data.message || 'Failed to complete reservation. Please try again.';
            if (data.errors) {
              errorMsg = Object.values(data.errors).flat().join(' ');
            }
            const errorBox = document.getElementById('checkout-error');
            if (errorBox) {errorBox.textContent = errorMsg; errorBox.classList.remove('hidden'); errorBox.focus();}
            this.showToast(errorMsg, 'error');
            return;
          }

          // Clear cart & saved progress immediately on successful creation
          this.cart = [];
          this.saveCartToStorage();
          this.updateCartBadge();
          this.clearSavedCheckoutProgress();
          this.closeCheckoutModal();

          // Confetti celebration (only on fresh new reservations, not duplicate spam callbacks)
          if (window.confetti && !data.is_duplicate) {
            window.confetti({
              particleCount: 120,
              spread: 70,
              origin: {
                y: 0.6
              }
            });
          }

          this.showToast(data.message || 'Reservation successfully recorded in queue!', 'success');

          // Update Shopee-Style Live Tracker with New Reservation
          if (data.reservation) {
            if (!this.currentUser) {
              this.currentUser = {
                name: data.reservation.student_name,
                student_id: data.reservation.student_id,
                email: ''
              };
            }
            if (!Array.isArray(this.reservations)) {
              this.reservations = [];
            }

            // Deduplicate in memory
            const existingIdx = this.reservations.findIndex(x => x.ref_code === data.reservation.ref_code);
            if (existingIdx === -1) {
              this.reservations.unshift(data.reservation);
            } else {
              this.reservations[existingIdx] = data.reservation;
            }

            this.activeTrackedRef = data.reservation.ref_code;
            this.updateTrackerVisibility();

            // Refresh order history modal and badge if present
            const dropdownOrderBadge = document.getElementById('dropdown-order-count');
            if (dropdownOrderBadge) dropdownOrderBadge.textContent = this.reservations.length;

            // Smoothly scroll to the Shopee-Style Order Tracker so student sees the progress bar immediately!
            setTimeout(() => {
              const trackerSection = document.getElementById('tracker-section');
              if (trackerSection) {
                trackerSection.classList.remove('hidden');
                trackerSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
              }
            }, 250);
          }

          // View Confirmation Slip - Guard to prevent duplicate popups
          const isSlipModalOpen = document.body.classList.contains('slip-modal-open');
          if (!isSlipModalOpen && data.reservation) {
            this.viewPrintClaimSlip(data.reservation);
          }
        } catch (err) {
          console.error(err);
          this.showToast('Failed to complete reservation. Please try again.', 'error');
        } finally {
          this.isSubmittingReservation = false;
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.classList.remove('opacity-60', 'pointer-events-none', 'cursor-not-allowed');
            submitBtn.innerHTML = `
              <span>Confirm & Generate Slip</span>
              <svg class="w-4 h-4 text-ics-gold inline ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            `;
          }
        }
      }

      // ==========================================
      // STUDENT ORDER HISTORY & PURCHASE ARCHIVE
      // ==========================================
      openStudentOrderHistoryModal() {
        const modal = document.getElementById('student-order-history-modal');
        if (!modal) return;
        this.renderStudentOrderHistoryModal();
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
      }

      closeStudentOrderHistoryModal() {
        const modal = document.getElementById('student-order-history-modal');
        if (modal) modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
      }

      renderStudentOrderHistoryModal() {
        const listContainer = document.getElementById('student-order-history-list');
        const badge = document.getElementById('order-history-total-badge');
        const orders = this.reservations || [];

        if (badge) {
          badge.textContent = `${orders.length} Orders`;
        }

        if (!listContainer) return;

        if (orders.length === 0) {
          listContainer.innerHTML = `
            <div class="text-center py-12 px-4 rounded-2xl bg-slate-950/60 border border-slate-800">
              <div class="w-16 h-16 rounded-2xl bg-slate-900 border border-slate-800 text-slate-500 flex items-center justify-center mx-auto mb-3">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                </svg>
              </div>
              <h4 class="text-sm font-bold text-white">No Reservation History Found</h4>
              <p class="text-xs text-slate-400 max-w-sm mx-auto mt-1">
                You have not placed any uniform pre-orders yet. Browse our collegiate catalog to start your reservation!
              </p>
              <button onclick="icsApp.closeStudentOrderHistoryModal(); window.scrollTo({top: 400, behavior: 'smooth'});" class="mt-4 px-4 py-2 rounded-xl text-xs font-bold bg-gradient-to-r from-ics-700 to-ics-800 text-white shadow hover:from-ics-600 hover:to-ics-700 transition">
                Browse Merchandise Catalog
              </button>
            </div>
          `;
          return;
        }

        const escapeText = value => String(value).replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
        let html = '';
        orders.forEach(r => {
          let statusBadgeClass = 'bg-amber-950 text-amber-300 border-amber-700';
          if (r.status === 'Ready for Pickup') statusBadgeClass = 'bg-blue-950 text-blue-300 border-blue-700';
          else if (r.status === 'Claimed') statusBadgeClass = 'bg-emerald-950 text-emerald-300 border-emerald-700';
          else if (r.status === 'Cancelled') statusBadgeClass = 'bg-rose-950 text-rose-300 border-rose-700';

          const createdDate = r.created_at ? new Date(r.created_at).toLocaleString('en-US', {
            month: 'short', day: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true
          }) : 'Recorded Order';

          const items = Array.isArray(r.items) ? r.items : [];
          let itemsTableHtml = '';

          items.forEach(it => {
            const itemName = it.productName || it.name || 'Merchandise Item';
            const size = it.size || 'M';
            const qty = Number(it.quantity || 1);
            const price = Number(it.price || 0);
            const subtotal = price * qty;

            itemsTableHtml += `
              <tr class="border-b border-slate-900/80 text-[11px] text-slate-300">
                <td class="py-2 pr-2 font-medium text-white">
                  ${itemName}
                  <span class="inline-block text-[9px] px-1.5 py-0.2 rounded bg-amber-500/10 text-amber-300 border border-amber-500/30 ml-1 font-mono">Size ${size}</span>
                </td>
                <td class="py-2 px-2 text-center font-mono">×${qty}</td>
                <td class="py-2 px-2 text-right font-mono text-slate-400">₱${price.toFixed(2)}</td>
                <td class="py-2 pl-2 text-right font-mono font-bold text-white">₱${subtotal.toFixed(2)}</td>
              </tr>
            `;
          });

          const [referenceLabel, reference] = window.icsReceipt.reference(r);

          html += `
            <div class="p-4 rounded-2xl bg-slate-950/80 border border-slate-800 hover:border-slate-700 transition">
              <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 pb-3 border-b border-slate-800/80">
                <div class="flex items-center gap-2 flex-wrap">
                  <span class="font-mono font-bold text-sm text-ics-gold">${this.escapeHtml(r.ref_code)}</span>
                  <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border ${statusBadgeClass}">
                    ${this.escapeHtml(r.status)}
                  </span>
                  <span class="text-[10px] text-slate-400 font-mono">${createdDate}</span>
                </div>
                <div class="text-right font-mono text-emerald-400 font-black text-sm">
                  ₱${Number(r.total_amount || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}
                </div>
              </div>

              <!-- Pickup & Payment Meta -->
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3 pt-1 text-xs">
                <div class="p-2.5 rounded-xl bg-slate-900/60 border border-slate-800/60">
                  <span class="text-[10px] text-slate-400 uppercase font-semibold block">Pickup Schedule</span>
                  <p class="font-bold text-white mt-0.5">${this.escapeHtml(r.pickup_date || 'Schedule to be confirmed')}</p>
                  <p class="text-[11px] text-slate-400">${this.escapeHtml(r.pickup_slot || 'Standard Window')}</p>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-900/60 border border-slate-800/60">
                  <span class="text-[10px] text-slate-400 uppercase font-semibold block">Payment Method</span>
                  <p class="font-bold text-white mt-0.5 flex items-center gap-1.5">
                    <span>${this.escapeHtml(r.payment_method || 'Cash on Pickup')}</span>
                    <span class="text-[9px] font-mono px-1.5 py-0.2 rounded ${r.payment_status === 'Verified' ? 'bg-emerald-950 text-emerald-300 border border-emerald-800' : 'bg-amber-950 text-amber-300 border border-amber-800'}">
                      ${this.escapeHtml(r.payment_status || 'Unpaid')}
                    </span>
                  </p>
                  ${reference ? `<p class="text-[10px] text-ics-gold font-mono mt-0.5 break-all">${escapeText(referenceLabel)}: ${escapeText(reference)}</p>` : ''}
                  ${window.icsReceipt.hasDetails(r) ? `
                    <button type="button" onclick="icsApp.openReceiptViewModal(icsApp.reservations.find(x => x.id == ${Number(r.id) || 0}))" class="mt-1 text-[10px] text-blue-400 hover:text-blue-300 font-bold underline cursor-pointer">
                      View payment receipt
                    </button>
                  ` : ''}
                </div>
              </div>

              <!-- Items Breakdown Table -->
              <div class="mt-3 pt-2">
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider mb-1.5">Items Ordered (${items.length}):</p>
                <div class="overflow-x-auto rounded-xl bg-slate-900/40 p-2.5 border border-slate-800/40">
                  <table class="w-full text-left">
                    <thead>
                      <tr class="text-[9px] font-mono uppercase text-slate-500 border-b border-slate-800">
                        <th class="pb-1">Product & Size</th>
                        <th class="pb-1 text-center">Qty</th>
                        <th class="pb-1 text-right">Price</th>
                        <th class="pb-1 text-right">Subtotal</th>
                      </tr>
                    </thead>
                    <tbody>
                      ${itemsTableHtml}
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- Action Buttons -->
              <div class="mt-3 pt-3 border-t border-slate-800/80 flex items-center justify-between gap-2 flex-wrap">
                <div class="text-[10px] text-slate-400 italic">
                  ${r.notes ? `Note: "${this.escapeHtml(r.notes)}"` : 'Official Student Pre-Order'}
                </div>
                <div class="flex items-center gap-2">
                  ${r.status !== 'Claimed' ? `
                    <button type="button" onclick="icsApp.closeStudentOrderHistoryModal(); icsApp.selectTrackerReservation(icsApp.reservations.find(x => x.id == ${Number(r.id) || 0})?.ref_code); document.getElementById('tracker-section')?.scrollIntoView({behavior:'smooth'});" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 transition flex items-center gap-1.5 cursor-pointer">
                      <svg class="w-3.5 h-3.5 text-ics-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                      <span>Track Order</span>
                    </button>
                  ` : ''}
                  <button type="button" onclick="icsApp.viewPrintClaimSlip(icsApp.reservations.find(x => x.id == ${Number(r.id) || 0}))" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-gradient-to-r from-ics-700 to-ics-800 hover:from-ics-600 hover:to-ics-700 text-white shadow transition flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>View Slip</span>
                  </button>
                </div>
              </div>
            </div>
          `;
        });

        listContainer.innerHTML = html;
      }

      // ==========================================
      // CLAIM SLIP DISPLAY & PRINT
      // ==========================================
      async viewPrintClaimSlip(resObj, autoPrint = false) {
        if (typeof resObj === 'string' || typeof resObj === 'number') {
          const targetId = String(resObj).trim();
          resObj = (this.reservations || []).find(r => String(r.id) === targetId || String(r.ref_code) === targetId || r.id == targetId) || null;
          if (!resObj || !resObj.items || (Array.isArray(resObj.items) && resObj.items.length === 0)) {
            try {
              const res = await fetch(`{{ url('api/reservations') }}/${encodeURIComponent(targetId)}`, {
                headers: { 'Accept': 'application/json' }
              });
              if (res.ok) {
                const data = await res.json();
                if (data.success && data.reservation) {
                  resObj = data.reservation;
                }
              }
            } catch (e) {
              console.warn('Student slip fetch error:', e);
            }
          }
        }
        if (!resObj) return;

        document.body.classList.add('slip-modal-open');
        const refEl = document.getElementById('slip-ref');
        if (refEl) refEl.textContent = resObj.ref_code || 'N/A';
        const statEl = document.getElementById('slip-status');
        if (statEl) statEl.textContent = resObj.status || 'Pending';
        const nameEl = document.getElementById('slip-student-name');
        if (nameEl) nameEl.textContent = resObj.student_name || 'Student';
        const idEl = document.getElementById('slip-student-id');
        if (idEl) idEl.textContent = resObj.student_id || 'N/A';
        const deptEl = document.getElementById('slip-dept');
        if (deptEl) deptEl.textContent = resObj.department || 'Associate in Information Systems (AIS)';
        const slotEl = document.getElementById('slip-pickup-slot');
        if (slotEl) slotEl.textContent = `${resObj.pickup_date || 'Scheduled Date'} (${resObj.pickup_slot || 'Official Pickup Slot'})`;

        const tbody = document.getElementById('slip-items-tbody');
        if (tbody) tbody.innerHTML = '';
        let total = 0;

        let items = resObj.items || [];
        if (typeof items === 'string') {
          try { items = JSON.parse(items); } catch (e) { items = []; }
        }
        items.forEach(it => {
          const price = Number(it.price) || 0;
          const qty = Number(it.quantity) || 1;
          const sub = price * qty;
          total += sub;
          if (tbody) {
            const tr = document.createElement('tr');
            tr.innerHTML = `
              <td class="py-2 px-3 font-medium text-slate-800">${this.escapeHtml(it.productName || it.name || 'Apparel Item')}</td>
              <td class="py-2 px-2 text-center font-mono font-bold text-red-800">${this.escapeHtml(it.size || 'N/A')}</td>
              <td class="py-2 px-2 text-center font-mono">${qty}</td>
              <td class="py-2 px-3 text-right font-mono font-bold">₱${sub.toFixed(2)}</td>
            `;
            tbody.appendChild(tr);
          }
        });

        const slipSubtotalEl = document.getElementById('slip-subtotal');
        if (slipSubtotalEl) slipSubtotalEl.textContent = '₱' + total.toFixed(2);

        const fee = 10.00;
        const recordedTotal = Number(resObj.total_amount) || 0;
        const grandTotal = recordedTotal > 0 ? recordedTotal : (total + fee);
        const grandTotalEl = document.getElementById('slip-grandtotal');
        if (grandTotalEl) grandTotalEl.textContent = '₱' + grandTotal.toFixed(2);

        const payMethodEl = document.getElementById('slip-payment-method');
        const payStatusEl = document.getElementById('slip-payment-status');
        if (payMethodEl) payMethodEl.textContent = resObj.payment_method || 'Cash on Pickup';
        if (payStatusEl) payStatusEl.textContent = resObj.payment_status || 'Unpaid';
        const [paymentRefLabel, paymentRef] = window.icsReceipt.reference(resObj);
        document.getElementById('slip-payment-reference-row').classList.toggle('hidden', !paymentRef);
        document.getElementById('slip-payment-reference-label').textContent = paymentRefLabel;
        document.getElementById('slip-payment-reference').textContent = paymentRef || '';

        const modal = document.getElementById('slip-modal');
        if (modal) {
          modal.style.display = 'flex';
          modal.classList.remove('hidden');
        }

        if (autoPrint) {
          setTimeout(() => this.printCurrentSlip(), 200);
        }
      }

      printCurrentSlip() {
        document.body.classList.add('slip-modal-open');
        const modal = document.getElementById('slip-modal');
        if (modal) {
          modal.style.display = 'flex';
          modal.classList.remove('hidden');
        }
        setTimeout(() => {
          window.print();
        }, 120);
      }

      // ==========================================
      // RECEIPT VIEWER MODAL & VERIFICATION
      // ==========================================
      async openReceiptViewModal(resObj) {
        if (typeof resObj === 'string' && (resObj.startsWith('data:image') || resObj.startsWith('http://') || resObj.startsWith('https://') || resObj.includes('.jpg') || resObj.includes('.png') || resObj.includes('.webp') || resObj.includes('receipts/') || resObj.includes('images/'))) {
          resObj = {
            id: 'IMG_PREVIEW',
            ref_code: 'IMAGE PREVIEW',
            student_name: 'Image Viewer',
            student_id: 'N/A',
            total_amount: 0,
            payment_reference: 'N/A',
            receipt_image: resObj,
            payment_status: 'Preview'
          };
        } else if (typeof resObj === 'string' || typeof resObj === 'number') {
          const targetId = String(resObj).trim();
          resObj = (this.reservations || []).find(r => String(r.id) === targetId || String(r.ref_code) === targetId || r.id == targetId) || null;
          if (!resObj) {
            try {
              const res = await fetch(`{{ url('api/reservations') }}/${encodeURIComponent(targetId)}`, {
                headers: { 'Accept': 'application/json' }
              });
              if (res.ok) {
                const data = await res.json();
                if (data.success && data.reservation) {
                  resObj = data.reservation;
                  this.reservations = this.reservations || [];
                  this.reservations.push(resObj);
                }
              }
            } catch (err) {
              console.warn('Receipt lookup error:', err);
            }
          }
        }
        if (!resObj) {
          this.showToast('Unable to open receipt viewer: reservation record not found.', 'warning');
          return;
        }
        this.activeViewingReceiptReservation = resObj;
        window.icsReceipt.show(resObj);

        // Reset transforms
        this.receiptZoomScale = 1;
        this.receiptPanX = 0;
        this.receiptPanY = 0;
        this.receiptRotation = 0;
        this.applyReceiptTransform();
        this.initReceiptPanAndZoomEvents();

        const modal = document.getElementById('receipt-view-modal');
        if (modal) {
          modal.style.display = 'flex';
          modal.classList.remove('hidden');
        }
      }

      closeReceiptViewModal() {
        const modal = document.getElementById('receipt-view-modal');
        if (modal) {
          modal.style.display = 'none';
          modal.classList.add('hidden');
        }
        this.activeViewingReceiptReservation = null;
        this.receiptZoomScale = 1;
        this.receiptPanX = 0;
        this.receiptPanY = 0;
        this.receiptRotation = 0;
      }

      zoomReceipt(delta) {
        let newScale = (this.receiptZoomScale || 1) + delta;
        newScale = Math.max(0.5, Math.min(newScale, 4.0));
        this.receiptZoomScale = newScale;
        if (newScale === 1) {
          this.receiptPanX = 0;
          this.receiptPanY = 0;
        }
        this.applyReceiptTransform();
      }

      toggleReceiptZoom(e) {
        if (e && e.stopPropagation) e.stopPropagation();
        if ((this.receiptZoomScale || 1) <= 1.1) {
          this.receiptZoomScale = 2.0;
        } else {
          this.receiptZoomScale = 1.0;
          this.receiptPanX = 0;
          this.receiptPanY = 0;
        }
        this.applyReceiptTransform();
      }

      rotateReceipt() {
        this.receiptRotation = ((this.receiptRotation || 0) + 90) % 360;
        this.applyReceiptTransform();
      }

      resetReceiptZoom() {
        this.receiptZoomScale = 1;
        this.receiptPanX = 0;
        this.receiptPanY = 0;
        this.receiptRotation = 0;
        this.applyReceiptTransform();
      }

      applyReceiptTransform() {
        const img = document.getElementById('receipt-view-img');
        const zoomText = document.getElementById('receipt-zoom-level-text');
        const scale = this.receiptZoomScale || 1;
        const x = this.receiptPanX || 0;
        const y = this.receiptPanY || 0;
        const rot = this.receiptRotation || 0;

        if (img) {
          img.style.transform = `translate(${x}px, ${y}px) scale(${scale}) rotate(${rot}deg)`;
          if (scale <= 1.1) {
            img.classList.remove('cursor-zoom-out');
            img.classList.add('cursor-zoom-in');
          } else {
            img.classList.remove('cursor-zoom-in');
            img.classList.add('cursor-zoom-out');
          }
        }
        if (zoomText) {
          zoomText.textContent = `${Math.round(scale * 100)}%`;
        }
      }

      initReceiptPanAndZoomEvents() {
        const frame = document.getElementById('receipt-view-frame');
        if (!frame || frame._hasZoomEventsAttached) return;
        frame._hasZoomEventsAttached = true;

        let isDragging = false;
        let startX = 0;
        let startY = 0;
        let hasMoved = false;

        frame.addEventListener('mousedown', (e) => {
          if (e.target.tagName === 'BUTTON' || e.target.closest('button')) return;
          isDragging = true;
          hasMoved = false;
          startX = e.clientX - (this.receiptPanX || 0);
          startY = e.clientY - (this.receiptPanY || 0);
        });

        window.addEventListener('mousemove', (e) => {
          if (!isDragging) return;
          hasMoved = true;
          this.receiptPanX = e.clientX - startX;
          this.receiptPanY = e.clientY - startY;
          this.applyReceiptTransform();
        });

        window.addEventListener('mouseup', () => {
          isDragging = false;
        });

        // Touch support for mobile / tablet drag pan
        frame.addEventListener('touchstart', (e) => {
          if (e.touches.length === 1) {
            isDragging = true;
            startX = e.touches[0].clientX - (this.receiptPanX || 0);
            startY = e.touches[0].clientY - (this.receiptPanY || 0);
          }
        }, { passive: true });

        window.addEventListener('touchmove', (e) => {
          if (!isDragging || e.touches.length !== 1) return;
          this.receiptPanX = e.touches[0].clientX - startX;
          this.receiptPanY = e.touches[0].clientY - startY;
          this.applyReceiptTransform();
        }, { passive: true });

        window.addEventListener('touchend', () => {
          isDragging = false;
        });

        // Mousewheel zoom support
        frame.addEventListener('wheel', (e) => {
          e.preventDefault();
          const delta = e.deltaY < 0 ? 0.25 : -0.25;
          this.zoomReceipt(delta);
        }, { passive: false });
      }

      viewActiveReceipt() {
        if (!this.activeTrackedRef) return;
        const res = this.reservations.find(r => r.ref_code === this.activeTrackedRef);
        if (res && window.icsReceipt.hasDetails(res)) {
          this.openReceiptViewModal(res);
        } else {
          this.showToast('No receipt attached for this reservation.', 'info');
        }
      }

      closeSlipModal() {
        document.body.classList.remove('slip-modal-open');
        const modal = document.getElementById('slip-modal');
        if (modal) {
          modal.style.display = 'none';
          modal.classList.add('hidden');
        }
      }


      /**
       * REALTIME LIVE POLLING ENGINE (STUDENT STORE)
       * Automatically syncs product catalog stock, order tracking milestone status,
       * and helpdesk chat without page reloads every 3 seconds.
       */
      // ==========================================
      // HERO SWIPEABLE CAROUSEL (2S AUTO-SLIDE)
      // ==========================================
      removeHeroImageBackground(imageEl) {
        const originalWidth = imageEl.naturalWidth;
        const originalHeight = imageEl.naturalHeight;
        if (!originalWidth || !originalHeight) return null;

        const scale = Math.min(1, 900 / Math.max(originalWidth, originalHeight));
        const width = Math.max(1, Math.round(originalWidth * scale));
        const height = Math.max(1, Math.round(originalHeight * scale));
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;

        const context = canvas.getContext('2d', { willReadFrequently: true });
        if (!context) return null;

        try {
          context.drawImage(imageEl, 0, 0, width, height);
          const imageData = context.getImageData(0, 0, width, height);
          const pixels = imageData.data;
          const pixelCount = width * height;
          const cornerPixels = [0, width - 1, (height - 1) * width, pixelCount - 1];
          if (cornerPixels.some((pixelIndex) => pixels[pixelIndex * 4 + 3] === 0)) return null;
          const visited = new Uint8Array(pixelCount);
          const queue = new Int32Array(pixelCount);
          let head = 0;
          let tail = 0;
          const borderSamples = [];
          const sampleXStep = Math.max(1, Math.floor(width / 4));
          const sampleYStep = Math.max(1, Math.floor(height / 4));

          const addBorderSample = (pixelIndex) => {
            const offset = pixelIndex * 4;
            if (pixels[offset + 3] === 0) return;
            borderSamples.push([pixels[offset], pixels[offset + 1], pixels[offset + 2]]);
          };
          for (let x = 0; x < width; x += sampleXStep) {
            addBorderSample(x);
            addBorderSample((height - 1) * width + x);
          }
          for (let y = 0; y < height; y += sampleYStep) {
            addBorderSample(y * width);
            addBorderSample(y * width + width - 1);
          }
          if (!borderSamples.length) return null;

          const nearestBorderDistance = (red, green, blue) => {
            let nearestSquared = Infinity;
            for (const sample of borderSamples) {
              const redDelta = red - sample[0];
              const greenDelta = green - sample[1];
              const blueDelta = blue - sample[2];
              nearestSquared = Math.min(nearestSquared, redDelta * redDelta + greenDelta * greenDelta + blueDelta * blueDelta);
            }
            return Math.sqrt(nearestSquared);
          };

          const enqueueIfBorderBackground = (pixelIndex) => {
            if (visited[pixelIndex]) return;
            const offset = pixelIndex * 4;
            const red = pixels[offset];
            const green = pixels[offset + 1];
            const blue = pixels[offset + 2];
            if (pixels[offset + 3] !== 0 && nearestBorderDistance(red, green, blue) > 46) return;

            visited[pixelIndex] = 1;
            queue[tail++] = pixelIndex;
          };

          for (let x = 0; x < width; x++) {
            enqueueIfBorderBackground(x);
            enqueueIfBorderBackground((height - 1) * width + x);
          }
          for (let y = 1; y < height - 1; y++) {
            enqueueIfBorderBackground(y * width);
            enqueueIfBorderBackground(y * width + width - 1);
          }

          while (head < tail) {
            const pixelIndex = queue[head++];
            const offset = pixelIndex * 4;
            const distance = pixels[offset + 3] === 0
              ? 0
              : nearestBorderDistance(pixels[offset], pixels[offset + 1], pixels[offset + 2]);
            const removedAlpha = Math.max(0, Math.min(1, (46 - distance) / 14));
            pixels[offset + 3] = Math.round(pixels[offset + 3] * (1 - removedAlpha));

            const x = pixelIndex % width;
            const y = Math.floor(pixelIndex / width);
            if (x > 0) enqueueIfBorderBackground(pixelIndex - 1);
            if (x < width - 1) enqueueIfBorderBackground(pixelIndex + 1);
            if (y > 0) enqueueIfBorderBackground(pixelIndex - width);
            if (y < height - 1) enqueueIfBorderBackground(pixelIndex + width);
          }

          if (tail < pixelCount * 0.005) return null;
          context.putImageData(imageData, 0, 0);
          return canvas.toDataURL('image/png');
        } catch (error) {
          return null;
        }
      }

      initHeroCarousel() {
        const stage = document.getElementById('hero-carousel-stage');
        const track = document.getElementById('hero-carousel-track');
        if (!stage || !track) return;

        let slides = Array.from(track.querySelectorAll('.hero-slide'));
        let dots = Array.from(document.querySelectorAll('#hero-carousel-dots .hero-dot'));
        const dotsContainer = document.getElementById('hero-carousel-dots');
        const prevBtn = document.getElementById('hero-prev-btn');
        const nextBtn = document.getElementById('hero-next-btn');
        const titleEl = document.getElementById('hero-slide-title');
        const counterEl = document.getElementById('hero-slide-counter');
        const priceEl = document.getElementById('hero-slide-price');
        const ctaEl = document.getElementById('hero-slide-cta');
        const featureCard = document.getElementById('hero-feature-card');

        if (!slides.length) return;
        let current = 0;
        let timer = null;
        let hovered = false;
        let focused = false;
        const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const heroImageCache = new Map();
        const assetRoot = @json(asset(''));
        const curatedImages = @json($heroImagesByCode);
        const sellerCutouts = @json($sellerCutouts);

        const prepareHeroImage = (imageEl) => {
          if (!imageEl || imageEl.dataset.transparencyReady === 'true') return;
          const source = imageEl.getAttribute('src') || '';
          if (!source) return;
          imageEl.dataset.transparencySource = source;

          const cached = heroImageCache.get(source);
          if (cached) {
            if (cached !== source) imageEl.src = cached;
            imageEl.dataset.transparencyReady = 'true';
            return;
          }

          const finish = () => {
            if (imageEl.dataset.transparencyReady === 'true') return;
            const processed = this.removeHeroImageBackground(imageEl);
            heroImageCache.set(source, processed || source);
            if (processed) imageEl.src = processed;
            imageEl.dataset.transparencyReady = 'true';
          };
          const fallback = () => {
            heroImageCache.set(source, source);
            imageEl.dataset.transparencyReady = 'true';
          };

          imageEl.addEventListener('load', finish, { once: true });
          imageEl.addEventListener('error', fallback, { once: true });
          if (imageEl.complete) {
            if (imageEl.naturalWidth) finish();
            else fallback();
          }
        };

        const updateUi = (idx) => {
          current = (idx + slides.length) % slides.length;
          track.style.transform = `translateX(-${current * 100}%)`;
          dots.forEach((dot, i) => {
            const active = i === current;
            dot.classList.toggle('is-active', active);
            dot.setAttribute('aria-selected', active ? 'true' : 'false');
          });
          const s = slides[current];
          if (titleEl) titleEl.textContent = s.dataset.title || '';
          if (counterEl) counterEl.textContent = `${current + 1} / ${slides.length}`;
          if (priceEl) priceEl.textContent = `₱${s.dataset.price || '0.00'} / Official Pre-order`;
          if (ctaEl) ctaEl.dataset.targetId = s.dataset.productId || s.dataset.productCode || '';
        };

        const stopAuto = () => {
          if (timer) {
            clearInterval(timer);
            timer = null;
          }
        };

        const startAuto = () => {
          stopAuto();
          if (slides.length <= 1 || reducedMotion || hovered || focused || document.hidden) return;
          timer = setInterval(() => updateUi(current + 1), 2000);
        };

        const bindDots = () => dots.forEach((dot, i) => {
          dot.addEventListener('click', (e) => {
            e.stopPropagation();
            updateUi(i);
            startAuto();
          });
        });

        this.updateHeroBestSellers = (products) => {
          if (!Array.isArray(products) || !dotsContainer) return;
          const topProducts = products
            .filter((product) => product && (product.id || product.item_code))
            .slice()
            .sort((a, b) => (Number(b.units_sold) || 0) - (Number(a.units_sold) || 0) || (Number(a.id) || 0) - (Number(b.id) || 0))
            .slice(0, 5);
          if (!topProducts.length) return;

          const nextIds = topProducts.map((product) => String(product.id || product.item_code));
          if (nextIds.join('|') === slides.map((slide) => String(slide.dataset.productId || slide.dataset.productCode)).join('|')) return;

          const activeId = String(slides[current]?.dataset.productId || slides[current]?.dataset.productCode || '');
          track.replaceChildren();
          dotsContainer.replaceChildren();

          topProducts.forEach((product, index) => {
            const name = String(product.name || product.item_code || 'Campus item');
            const slide = document.createElement('div');
            slide.className = 'hero-slide';
            slide.setAttribute('role', 'group');
            slide.setAttribute('aria-roledescription', 'slide');
            slide.setAttribute('aria-label', `${index + 1} of ${topProducts.length}: ${name}`);
            slide.dataset.slideIndex = String(index);
            slide.dataset.productId = String(product.id || product.item_code);
            slide.dataset.productCode = String(product.item_code || '');
            slide.dataset.title = name;
            slide.dataset.category = String(product.category || 'Campus essential');
            slide.dataset.price = (Number(product.price) || 0).toFixed(2);
            slide.dataset.unitsSold = String(Number(product.units_sold) || 0);

            const img = document.createElement('img');
            const originalPath = String(product.image_path || '').replace(/^\/+/, '');
            const imagePath = sellerCutouts[originalPath] || originalPath;
            img.src = /^https?:\/\//i.test(imagePath)
              ? imagePath
              : imagePath
                ? assetRoot + imagePath
                : (curatedImages[product.item_code] || curatedImages['ICS-VARSITY']);
            img.alt = name;
            img.draggable = false;
            if (index === 0) img.setAttribute('fetchpriority', 'high');
            slide.appendChild(img);
            track.appendChild(slide);
            prepareHeroImage(img);

            const dot = document.createElement('button');
            dot.type = 'button';
            dot.setAttribute('role', 'tab');
            dot.className = `hero-dot${index === 0 ? ' is-active' : ''}`;
            dot.dataset.slideTo = String(index);
            dot.setAttribute('aria-label', `Show ${name}`);
            dot.setAttribute('aria-selected', index === 0 ? 'true' : 'false');
            dotsContainer.appendChild(dot);
          });

          slides = Array.from(track.querySelectorAll('.hero-slide'));
          dots = Array.from(dotsContainer.querySelectorAll('.hero-dot'));
          bindDots();
          current = Math.max(0, nextIds.indexOf(activeId));
          updateUi(current);
          startAuto();
        };

        bindDots();
        slides.forEach((slide) => prepareHeroImage(slide.querySelector('img')));

        if (prevBtn) {
          prevBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            updateUi(current - 1);
            startAuto();
          });
        }
        if (nextBtn) {
          nextBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            updateUi(current + 1);
            startAuto();
          });
        }

        if (featureCard) {
          featureCard.addEventListener('mouseenter', () => { hovered = true; stopAuto(); });
          featureCard.addEventListener('mouseleave', () => { hovered = false; startAuto(); });
          featureCard.addEventListener('focusin', () => { focused = true; stopAuto(); });
          featureCard.addEventListener('focusout', () => { focused = false; startAuto(); });
        }

        stage.addEventListener('keydown', (e) => {
          if (e.key === 'ArrowLeft') { e.preventDefault(); updateUi(current - 1); startAuto(); }
          if (e.key === 'ArrowRight') { e.preventDefault(); updateUi(current + 1); startAuto(); }
        });

        let startX = 0;
        let dragOffset = 0;
        let dragging = false;

        const onEnd = () => {
          if (!dragging) return;
          dragging = false;
          stage.classList.remove('is-dragging');
          if (dragOffset < -36) {
            updateUi(current + 1);
          } else if (dragOffset > 36) {
            updateUi(current - 1);
          } else {
            updateUi(current);
          }
          dragOffset = 0;
          startAuto();
        };

        stage.addEventListener('pointerdown', (e) => {
          if (e.target.closest('button')) return;
          dragging = true;
          startX = e.clientX;
          dragOffset = 0;
          stage.classList.add('is-dragging');
          stopAuto();
        });

        stage.addEventListener('pointermove', (e) => {
          if (!dragging) return;
          dragOffset = e.clientX - startX;
          track.style.transform = `translateX(calc(-${current * 100}% + ${dragOffset}px))`;
        });

        stage.addEventListener('pointerup', (e) => {
          const moved = Math.abs(dragOffset);
          const s = slides[current];
          onEnd();
          if (moved < 8 && !e.target.closest('button') && s) {
            this.openProductModal(s.dataset.productId || s.dataset.productCode);
          }
        });
        stage.addEventListener('pointercancel', onEnd);
        document.addEventListener('visibilitychange', () => (document.hidden ? stopAuto() : startAuto()));

        updateUi(0);
        startAuto();
      }

      setupSupportBroadcastSync() {
        try {
          if ('BroadcastChannel' in window) {
            this._supportChannel = new BroadcastChannel('ics_support_sync');
            this._supportChannel.onmessage = () => {
              this.runRealtimeSyncNow();
              if (this.isStudentSupportOpen && this.activeStudentTicketId) {
                this.pollStudentChatNow();
              }
            };
          }
        } catch (e) {}
        window.addEventListener('focus', () => {
          this.runRealtimeSyncNow();
          if (this.activeStudentTicketId) this.pollStudentChatNow();
        });
      }

      notifySupportChannel(ticketId = null) {
        try {
          if (this._supportChannel) {
            this._supportChannel.postMessage({ type: 'support_update', ticketId, ts: Date.now() });
          }
        } catch (e) {}
      }

      updateStoreVisitorCounterUI(stats) {
        if (!stats || typeof stats !== 'object') return;
        const setNum = (id, val) => {
          const el = document.getElementById(id);
          if (el) el.textContent = Number(val || 0).toLocaleString();
        };
        setNum('store-visitor-today', stats.today);
        setNum('store-visitor-week', stats.week);
        setNum('store-visitor-month', stats.month);
        setNum('store-visitor-year', stats.year);
        setNum('store-visitor-total', stats.total);
        setNum('store-visitor-online', stats.online_now);

        const odo = document.getElementById('store-visitor-odometer');
        if (odo) {
          const digits = String(Math.max(0, Number(stats.total || 0))).padStart(6, '0').split('');
          odo.replaceChildren(...digits.map((d) => {
            const tile = document.createElement('span');
            tile.className = 'w-8 h-10 rounded-md bg-gradient-to-b from-slate-800 via-slate-950 to-slate-900 border border-slate-700/80 flex items-center justify-center font-mono text-lg font-black text-white';
            tile.textContent = d;
            return tile;
          }));
        }
      }

      async runRealtimeSyncNow() {
        if (document.hidden || this._syncInProgress) return;
        this._syncInProgress = true;
        try {
          const queryParams = new URLSearchParams();
          if (this.activeTrackedRef) {
            queryParams.append('tracking_code', this.activeTrackedRef);
          }
          const qs = queryParams.toString() ? '?' + queryParams.toString() : '';
          const res = await fetch('{{ route("api.realtime.sync") }}' + qs, {
            headers: {
              'Accept': 'application/json'
            }
          });
          if (!res.ok) return;
          const data = await res.json();
          if (!data || !data.success) return;

          if (data.products && Array.isArray(data.products)) {
            this.catalog = data.products;
            this.updateCatalogStockBadges();
            if (typeof this.updateHeroBestSellers === 'function') {
              this.updateHeroBestSellers(data.products);
            }
          }

          if (data.reservations && Array.isArray(data.reservations)) {
            this.reservations = data.reservations;
            this.updateTrackerVisibility();
          }

          if (this.activeTrackedRef) {
            const matchedRes = (this.reservations || []).find(r => r.ref_code === this.activeTrackedRef) || data.tracked_reservation;
            if (matchedRes) {
              const currentStatus = matchedRes.status;
              if (this._lastTrackedStatus && this._lastTrackedStatus !== currentStatus) {
                this.showToast('Order [' + matchedRes.ref_code + '] status updated to: ' + currentStatus, 'info');
              }
              this._lastTrackedStatus = currentStatus;
              this.updateTrackerView(matchedRes);
            }
          }

          if (data.visitor_stats) {
            this.updateStoreVisitorCounterUI(data.visitor_stats);
          }

          if (data.support_tickets && Array.isArray(data.support_tickets)) {
            this.supportTickets = data.support_tickets;
            this.updateStudentMyTicketsCount();
            this.updateStudentChatBadge();
            const histContainer = document.getElementById('student-tickets-history-container');
            if (histContainer && !histContainer.classList.contains('hidden')) {
              if (typeof this.renderTicketsListHtml === 'function') {
                this.renderTicketsListHtml(histContainer, this.supportTickets);
              }
            }
          }

        } catch (err) {
          // Silently ignore transient network drops
        } finally {
          this._syncInProgress = false;
        }
      }

      startRealtimeSync() {
        if (this._syncInterval) clearInterval(this._syncInterval);
        this._syncInterval = setInterval(() => this.runRealtimeSyncNow(), 3000);
      }

      /**
       * Updates the stock pills and buttons on the catalog grid live
       */
      updateCatalogStockBadges() {
        if (!this.catalog) return;
        this.catalog.forEach(p => {
          const badgeEl = document.getElementById('prod-stock-badge-' + p.id);
          if (badgeEl) {
            if (p.current_stock <= 0) {
              badgeEl.className = 'px-1.5 py-0.5 sm:px-2 sm:py-0.5 rounded-full text-[8px] sm:text-[10px] font-bold bg-rose-900/90 text-rose-200 border border-rose-700';
              badgeEl.textContent = 'Out of Stock';
            } else if (p.current_stock < 20) {
              badgeEl.className = 'px-1.5 py-0.5 sm:px-2 sm:py-0.5 rounded-full text-[8px] sm:text-[10px] font-bold bg-amber-900/90 text-amber-200 border border-amber-600';
              badgeEl.textContent = 'Low Stock (' + p.current_stock + ')';
            } else {
              badgeEl.className = 'px-1.5 py-0.5 sm:px-2 sm:py-0.5 rounded-full text-[8px] sm:text-[10px] font-bold bg-emerald-900/90 text-emerald-200 border border-emerald-700';
              badgeEl.textContent = 'In Stock (' + p.current_stock + ')';
            }
          }

          const btnEl = document.getElementById('prod-reserve-btn-' + p.id);
          if (btnEl) {
            if (p.current_stock <= 0) {
              btnEl.disabled = true;
              btnEl.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
              btnEl.disabled = false;
              btnEl.classList.remove('opacity-50', 'cursor-not-allowed');
            }
          }
        });
      }


      // ==========================================
      // SIZE GUIDE MODAL (DUAL UNIT TOGGLE)
      // ==========================================
      openSizeGuideModal() {
        this.renderSizeGuide();
        document.getElementById('size-guide-modal').classList.remove('hidden');
      }

      closeSizeGuideModal() {
        document.getElementById('size-guide-modal').classList.add('hidden');
      }

      setSizeTab(tab) {
        this.sizeTab = tab;
        document.getElementById('size-tab-tops').className = tab === 'tops' ? 'px-3 py-1 rounded-xl text-xs font-bold bg-ics-800 text-white' : 'px-3 py-1 rounded-xl text-xs font-bold bg-slate-800 text-slate-400';
        document.getElementById('size-tab-bottoms').className = tab === 'bottoms' ? 'px-3 py-1 rounded-xl text-xs font-bold bg-ics-800 text-white' : 'px-3 py-1 rounded-xl text-xs font-bold bg-slate-800 text-slate-400';
        this.renderSizeGuide();
      }

      setSizeUnit(unit) {
        this.sizeUnit = unit;
        document.getElementById('unit-btn-in').className = unit === 'in' ? 'px-2.5 py-1 rounded-lg font-bold bg-ics-700 text-white' : 'px-2.5 py-1 rounded-lg font-bold text-slate-400';
        document.getElementById('unit-btn-cm').className = unit === 'cm' ? 'px-2.5 py-1 rounded-lg font-bold bg-ics-700 text-white' : 'px-2.5 py-1 rounded-lg font-bold text-slate-400';
        this.renderSizeGuide();
      }

      renderSizeGuide() {
        const table = document.getElementById('size-guide-table');
        if (!table) return;

        const isTops = this.sizeTab === 'tops';
        const isCm = this.sizeUnit === 'cm';
        const mult = isCm ? 2.54 : 1;
        const fmt = val => (val * mult).toFixed(isCm ? 1 : 1);

        if (isTops) {
          table.innerHTML = `
            <thead class="bg-slate-950 text-ics-gold font-mono uppercase text-[10px]">
              <tr>
                <th class="py-2.5 px-3">Size</th>
                <th class="py-2.5 px-3">Chest Width (${this.sizeUnit})</th>
                <th class="py-2.5 px-3">Body Length (${this.sizeUnit})</th>
                <th class="py-2.5 px-3">Shoulder (${this.sizeUnit})</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-800 text-slate-300 font-mono">
              <tr><td class="py-2 px-3 font-bold text-white">XS</td><td>${fmt(18.0)}</td><td>${fmt(26.0)}</td><td>${fmt(16.0)}</td></tr>
              <tr><td class="py-2 px-3 font-bold text-white">S</td><td>${fmt(19.0)}</td><td>${fmt(27.0)}</td><td>${fmt(17.0)}</td></tr>
              <tr><td class="py-2 px-3 font-bold text-white">M</td><td>${fmt(20.0)}</td><td>${fmt(28.0)}</td><td>${fmt(18.0)}</td></tr>
              <tr><td class="py-2 px-3 font-bold text-white">L</td><td>${fmt(21.5)}</td><td>${fmt(29.0)}</td><td>${fmt(19.0)}</td></tr>
              <tr><td class="py-2 px-3 font-bold text-white">XL</td><td>${fmt(23.0)}</td><td>${fmt(30.0)}</td><td>${fmt(20.0)}</td></tr>
              <tr><td class="py-2 px-3 font-bold text-white">2XL</td><td>${fmt(24.5)}</td><td>${fmt(31.0)}</td><td>${fmt(21.0)}</td></tr>
              <tr><td class="py-2 px-3 font-bold text-white">3XL</td><td>${fmt(26.0)}</td><td>${fmt(32.0)}</td><td>${fmt(22.0)}</td></tr>
            </tbody>
          `;
        } else {
          table.innerHTML = `
            <thead class="bg-slate-950 text-ics-gold font-mono uppercase text-[10px]">
              <tr>
                <th class="py-2.5 px-3">Size</th>
                <th class="py-2.5 px-3">Waistline (${this.sizeUnit})</th>
                <th class="py-2.5 px-3">Hips (${this.sizeUnit})</th>
                <th class="py-2.5 px-3">Outseam Length (${this.sizeUnit})</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-800 text-slate-300 font-mono">
              <tr><td class="py-2 px-3 font-bold text-white">XS</td><td>${fmt(26.0)} - ${fmt(28.0)}</td><td>${fmt(34.0)}</td><td>${fmt(38.0)}</td></tr>
              <tr><td class="py-2 px-3 font-bold text-white">S</td><td>${fmt(28.0)} - ${fmt(30.0)}</td><td>${fmt(36.0)}</td><td>${fmt(39.0)}</td></tr>
              <tr><td class="py-2 px-3 font-bold text-white">M</td><td>${fmt(30.0)} - ${fmt(32.0)}</td><td>${fmt(38.0)}</td><td>${fmt(40.0)}</td></tr>
              <tr><td class="py-2 px-3 font-bold text-white">L</td><td>${fmt(32.0)} - ${fmt(34.0)}</td><td>${fmt(40.0)}</td><td>${fmt(41.0)}</td></tr>
              <tr><td class="py-2 px-3 font-bold text-white">XL</td><td>${fmt(34.0)} - ${fmt(36.0)}</td><td>${fmt(42.0)}</td><td>${fmt(41.5)}</td></tr>
              <tr><td class="py-2 px-3 font-bold text-white">2XL</td><td>${fmt(36.0)} - ${fmt(38.0)}</td><td>${fmt(44.0)}</td><td>${fmt(42.0)}</td></tr>
              <tr><td class="py-2 px-3 font-bold text-white">3XL</td><td>${fmt(38.0)} - ${fmt(40.0)}</td><td>${fmt(46.0)}</td><td>${fmt(42.5)}</td></tr>
            </tbody>
          `;
        }
      }

      // ==========================================
      // TOAST NOTIFICATIONS
      // ==========================================
      showToast(message, type = 'info') {
        const container = document.getElementById('toast-container');
        if (!container) return;

        // Anti-Duplicate Toast Guard: Never show identical message if already visible
        const existingToasts = Array.from(container.querySelectorAll('span.leading-snug'));
        if (existingToasts.some(el => el.textContent.trim() === String(message).trim())) {
          return;
        }

        const toast = document.createElement('div');
        const bgColors = {
          success: 'bg-emerald-950/95 border-emerald-500/80 text-emerald-100 shadow-emerald-950/70',
          warning: 'bg-amber-950/95 border-amber-500/80 text-amber-100 shadow-amber-950/70',
          error: 'bg-rose-950/95 border-rose-500/80 text-rose-100 shadow-rose-950/70',
          info: 'bg-slate-900/95 border-ics-600/80 text-slate-100 shadow-black/70'
        };

        const icons = {
          success: `<svg class="w-4 h-4 text-emerald-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>`,
          warning: `<svg class="w-4 h-4 text-amber-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>`,
          error: `<svg class="w-4 h-4 text-rose-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>`,
          info: `<svg class="w-4 h-4 text-ics-gold flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`
        };

        toast.className = `p-3 px-4 rounded-2xl border-2 shadow-2xl backdrop-blur-md text-xs font-semibold flex items-center justify-between gap-3 transform transition-all duration-300 -translate-y-4 opacity-0 pointer-events-auto cursor-pointer group hover:scale-[1.02] w-full max-w-md ${bgColors[type] || bgColors.info}`;
        toast.innerHTML = `
          <div class="flex items-center gap-2.5">
            ${icons[type] || icons.info}
            <span class="leading-snug">${this.escapeHtml(message)}</span>
          </div>
          <button type="button" onclick="event.stopPropagation(); this.closest('div').remove()" class="text-slate-400 hover:text-white p-1 rounded-lg hover:bg-white/10 transition flex-shrink-0" title="Dismiss">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
          </button>
        `;

        // Click to dismiss immediately
        toast.onclick = () => {
          toast.classList.add('opacity-0', '-translate-y-4');
          setTimeout(() => toast.remove(), 200);
        };

        container.appendChild(toast);

        requestAnimationFrame(() => {
          toast.classList.remove('-translate-y-4', 'opacity-0');
        });

        setTimeout(() => {
          if (toast.isConnected) {
            toast.classList.add('opacity-0', '-translate-y-4');
            setTimeout(() => toast.remove(), 250);
          }
        }, 3000);
      }

      // ==========================================
      // STUDENT SUPPORT DESK & CHAT (SPAM PROTECTED & PRIVATE)
      // ==========================================
      populateStudentReservationsDropdown() {
        const select = document.getElementById('student-ticket-res-select');
        if (!select) return;

        if (!this.currentUser) {
          select.innerHTML = '<option value="">-- No specific reservation / General inquiry --</option>';
          return;
        }

        const studentReservations = this.reservations.filter(r =>
          r.student_id === this.currentUser.student_id ||
          (r.student_name && r.student_name.toLowerCase() === this.currentUser.name.toLowerCase())
        );

        select.innerHTML = '<option value="">-- No specific reservation / General inquiry --</option>';
        studentReservations.forEach(r => {
          const opt = document.createElement('option');
          opt.value = r.ref_code;
          opt.textContent = `${r.ref_code} — Status: ${r.status} (${r.pickup_date})`;
          select.appendChild(opt);
        });
      }

      updateStudentChatBadge() {
        const lastReadMsgId = Number(localStorage.getItem('ics_student_last_read_msg_id') || 0);
        let unreadCount = 0;
        let latestAdminMsg = null;

        (this.supportTickets || []).forEach(ticket => {
          (ticket.messages || []).forEach(msg => {
            if (msg.sender_type !== 'student') {
              if (Number(msg.id) > lastReadMsgId) {
                unreadCount++;
              }
              if (!latestAdminMsg || Number(msg.id) > Number(latestAdminMsg.id)) {
                latestAdminMsg = msg;
              }
            }
          });
        });

        const pingEl = document.getElementById('student-chat-icon-ping');
        const badgeEl = document.getElementById('student-chat-unread-badge');
        const subtextEl = document.getElementById('student-chat-btn-subtext');

        if (unreadCount > 0 && latestAdminMsg) {
          if (pingEl) pingEl.classList.remove('hidden');
          if (badgeEl) {
            badgeEl.textContent = `${unreadCount} NEW`;
            badgeEl.classList.remove('hidden');
          }
          if (subtextEl) {
            const sender = latestAdminMsg.sender_name || 'Admin Officer';
            const rawMsg = latestAdminMsg.message || 'Sent an update';
            const snippet = rawMsg.length > 22 ? rawMsg.substring(0, 22) + '...' : rawMsg;
            subtextEl.textContent = `${sender}: "${snippet}"`;
            subtextEl.className = 'text-[9px] text-rose-400 font-bold leading-none animate-pulse';
          }

          if (this._lastNotifiedAdminMsgId && Number(latestAdminMsg.id) > Number(this._lastNotifiedAdminMsgId)) {
            const sender = latestAdminMsg.sender_name || 'Admin Officer';
            const rawMsg = latestAdminMsg.message || 'Sent an update';
            const snippet = rawMsg.length > 40 ? rawMsg.substring(0, 40) + '...' : rawMsg;
            this.showToast(`${sender}: "${snippet}"`, 'info');
          }
          this._lastNotifiedAdminMsgId = Number(latestAdminMsg.id);
        } else {
          if (pingEl) pingEl.classList.add('hidden');
          if (badgeEl) badgeEl.classList.add('hidden');
          if (subtextEl) {
            subtextEl.textContent = 'Order Help & Cancellation';
            subtextEl.className = 'text-[9px] text-emerald-400 font-mono leading-none transition-colors';
          }
        }
      }

      markStudentChatAsRead() {
        let maxMsgId = 0;
        (this.supportTickets || []).forEach(ticket => {
          (ticket.messages || []).forEach(msg => {
            if (Number(msg.id) > maxMsgId) {
              maxMsgId = Number(msg.id);
            }
          });
        });
        if (maxMsgId > 0) {
          localStorage.setItem('ics_student_last_read_msg_id', String(maxMsgId));
        }
        this.updateStudentChatBadge();
      }

      updateStudentMyTicketsCount() {
        const countBadge = document.getElementById('student-my-tickets-count');
        if (!countBadge) return;
        if (!this.currentUser) {
          countBadge.textContent = '0';
          return;
        }
        const myTickets = (this.supportTickets || []).filter(t => t.student_id === this.currentUser.student_id);
        countBadge.textContent = myTickets.length;
      }

      openStudentSupportModal(preselectReason = null, preselectResRef = null) {
        const user = this.currentUser || {
          name: 'Student Buyer',
          student_id: 'GUEST',
          section: 'Student'
        };

        this.populateStudentReservationsDropdown();
        this.updateStudentMyTicketsCount();

        const nameEl = document.getElementById('student-ticket-user-name');
        const idEl = document.getElementById('student-ticket-user-id');
        if (nameEl) nameEl.textContent = user.name;
        if (idEl) idEl.textContent = user.student_id === 'GUEST' ? 'Student ID: Guest Buyer / Visitor' : `Student ID: ${user.student_id} / ${user.section || 'Student'}`;

        if (preselectReason) {
          const radio = document.querySelector(`input[name="support_ticket_reason"][value="${preselectReason}"]`);
          if (radio) {
            radio.checked = true;
            this.onSupportReasonChange(preselectReason);
          }
        }
        if (preselectResRef) {
          const select = document.getElementById('student-ticket-res-select');
          if (select) select.value = preselectResRef;
          const subjInput = document.getElementById('student-ticket-subject');
          if (subjInput && (!subjInput.value || subjInput.value.includes('cancel uniform reservation'))) {
            subjInput.value = `Request to cancel confirmed reservation [${preselectResRef}]`;
          }
        }

        // Check if student has an active unresolved ticket
        const activeTicket = (this.supportTickets || []).find(t =>
          t.student_id === user.student_id &&
          t.status !== 'Resolved'
        );

        if (activeTicket && !preselectReason) {
          this.openStudentTicketChat(activeTicket.id);
        } else {
          this.switchStudentSupportTab('new');
        }

        const modal = document.getElementById('student-support-modal');
        if (modal) {
          modal.style.display = 'flex';
          modal.classList.remove('hidden');
        }
        this.isStudentSupportOpen = true;
        this.markStudentChatAsRead();
      }

      closeStudentSupportModal() {
        this.isStudentSupportOpen = false;
        if (this._studentChatPollInterval) {
          clearInterval(this._studentChatPollInterval);
          this._studentChatPollInterval = null;
        }
        const modal = document.getElementById('student-support-modal');
        if (modal) {
          modal.style.display = 'none';
          modal.classList.add('hidden');
        }
        this.activeStudentTicketId = null;
      }

      switchStudentSupportTab(tab) {
        if (tab !== 'chat' && this._studentChatPollInterval) {
          clearInterval(this._studentChatPollInterval);
          this._studentChatPollInterval = null;
        }

        const views = {
          new: document.getElementById('student-support-view-new'),
          chat: document.getElementById('student-support-view-chat'),
          history: document.getElementById('student-support-view-history')
        };
        const tabs = {
          new: document.getElementById('student-tab-new'),
          chat: document.getElementById('student-tab-chat'),
          history: document.getElementById('student-tab-history')
        };

        ['new', 'chat', 'history'].forEach(t => {
          if (views[t]) {
            if (t === tab) views[t].classList.remove('hidden');
            else views[t].classList.add('hidden');
          }
          if (tabs[t]) {
            if (t === tab) {
              tabs[t].className = 'flex-1 py-1.5 rounded-xl font-bold bg-emerald-600 text-white shadow transition flex items-center justify-center gap-1.5';
            } else {
              tabs[t].className = 'flex-1 py-1.5 rounded-xl font-bold text-slate-400 hover:text-white transition flex items-center justify-center gap-1.5';
            }
          }
        });

        if (tab === 'history') {
          this.renderStudentTicketsHistory();
        } else if (tab === 'chat') {
          if (this.activeStudentTicketId) {
            this.openStudentTicketChat(this.activeStudentTicketId, false);
          } else {
            const myLatest = (this.supportTickets || []).find(t => t.student_id === this.currentUser.student_id);
            if (myLatest) {
              this.openStudentTicketChat(myLatest.id, false);
            } else {
              this.switchStudentSupportTab('new');
              this.showToast('No existing conversations. Please open a support ticket first.', 'info');
            }
          }
        }
      }

      onSupportReasonChange(reason) {
        const subjInput = document.getElementById('student-ticket-subject');
        const resSelect = document.getElementById('student-ticket-res-select');
        const ref = resSelect ? resSelect.value : '';
        const refStr = ref ? ` [${ref}]` : '';

        if (!subjInput) return;
        if (reason === 'Cancel Reservation') {
          subjInput.value = `Request to cancel uniform reservation${refStr}`;
        } else if (reason === 'Change Item Size') {
          subjInput.value = `Request to exchange / change uniform size${refStr}`;
        } else if (reason === 'Wrong Item Selected') {
          subjInput.value = `Incorrect item selected in order${refStr}`;
        } else if (reason === 'Payment Inquiry') {
          subjInput.value = `GCash payment verification / inquiry${refStr}`;
        } else {
          subjInput.value = `General uniform and reservation inquiry`;
        }
      }

      async submitSupportTicket() {
        const reasonInput = document.querySelector('input[name="support_ticket_reason"]:checked');
        const reason = reasonInput ? reasonInput.value : 'General Inquiry';
        const reservationRef = document.getElementById('student-ticket-res-select')?.value || null;
        const subject = document.getElementById('student-ticket-subject')?.value?.trim();
        const message = document.getElementById('student-ticket-message')?.value?.trim();

        if (!subject) {
          this.showToast('Please provide a subject title for your ticket.', 'warning');
          return;
        }
        if (!message) {
          this.showToast('Please provide a message explaining your request.', 'warning');
          return;
        }

        try {
          const res = await fetch('{{ route("api.support.tickets.store") }}', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
              student_id: this.currentUser.student_id,
              student_name: this.currentUser.name,
              student_email: this.currentUser.email,
              reservation_ref: reservationRef,
              reason: reason,
              subject: subject,
              message: message
            })
          });

          const data = await res.json();
          if (data.success && data.ticket) {
            this.showToast(data.message || 'Support ticket created successfully!', 'success');

            // Add or update local ticket list
            this.supportTickets.unshift(data.ticket);
            this.activeStudentTicketId = data.ticket.id;
            this.updateStudentMyTicketsCount();
            this.renderAdminTicketsList();

            // Clear inputs
            const msgInput = document.getElementById('student-ticket-message');
            if (msgInput) msgInput.value = '';

            // Wake up Admin Desk & open chat view
            this.notifySupportChannel(data.ticket.id);
            this.openStudentTicketChat(data.ticket.id);
          } else {
            this.showToast(data.message || 'Failed to submit ticket.', 'error');
          }
        } catch (err) {
          console.error(err);
          this.showToast('Connection error. Please try again.', 'error');
        }
      }

      escapeHtml(value) {
        if (value === null || value === undefined) return '';
        return String(value)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#039;');
      }

      createMessageBubbleElement(msg, isMe) {
        const div = document.createElement('div');
        const isSystem = msg.is_system;

        if (isSystem) {
          div.className = 'p-3 rounded-2xl bg-amber-950/30 border border-amber-900/60 text-xs text-amber-200 text-center font-mono my-2';
          div.innerHTML = `
            <div class="flex items-center justify-center gap-1.5 mb-1 text-[11px] font-bold text-amber-400">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
              <span>ICS System Notification</span>
            </div>
            <p class="text-xs text-amber-100">${this.escapeHtml(msg.message)}</p>
            <span class="text-[10px] text-amber-400/80 block mt-1">${msg.created_at ? new Date(msg.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : ''}</span>
          `;
        } else if (isMe) {
          div.className = 'flex justify-end';
          div.innerHTML = `
            <div class="max-w-[80%] bg-emerald-700 text-white rounded-2xl rounded-tr-sm p-3 shadow-md space-y-1">
              <div class="flex items-center justify-between gap-4 text-[10px] text-emerald-200">
                <span class="font-bold">You (Student)</span>
                <span>${msg.created_at ? new Date(msg.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : 'Just now'}</span>
              </div>
              <p class="text-xs leading-relaxed whitespace-pre-wrap">${this.escapeHtml(msg.message)}</p>
            </div>
          `;
        } else {
          div.className = 'flex justify-start';
          div.innerHTML = `
            <div class="max-w-[80%] bg-slate-900 border border-slate-700 text-slate-100 rounded-2xl rounded-tl-sm p-3 shadow-md space-y-1">
              <div class="flex items-center justify-between gap-4 text-[10px] text-amber-300">
                <span class="font-bold">${this.escapeHtml(msg.sender_name || 'ICS Officer Support')}</span>
                <span class="text-slate-400">${msg.created_at ? new Date(msg.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : ''}</span>
              </div>
              <p class="text-xs leading-relaxed whitespace-pre-wrap text-slate-200">${this.escapeHtml(msg.message)}</p>
            </div>
          `;
        }
        return div;
      }

      updateStudentTicketStatusUi(status) {
        const statusEl = document.getElementById('student-active-ticket-status');
        if (statusEl) {
          statusEl.textContent = status;
          if (status === 'Resolved') {
            statusEl.className = 'px-2.5 py-1 rounded-full text-[10px] font-mono font-bold bg-emerald-950 text-emerald-300 border border-emerald-800';
          } else if (status === 'In Progress') {
            statusEl.className = 'px-2.5 py-1 rounded-full text-[10px] font-mono font-bold bg-amber-950 text-amber-300 border border-amber-800';
          } else {
            statusEl.className = 'px-2.5 py-1 rounded-full text-[10px] font-mono font-bold bg-blue-950 text-blue-300 border border-blue-800';
          }
        }

        const inputWrapper = document.getElementById('student-chat-input-wrapper');
        const waitingBanner = document.getElementById('student-chat-waiting-banner');
        const resolvedBanner = document.getElementById('student-chat-resolved-banner');

        if (status === 'Resolved') {
          if (inputWrapper) inputWrapper.classList.add('hidden');
          if (waitingBanner) waitingBanner.classList.add('hidden');
          if (resolvedBanner) resolvedBanner.classList.remove('hidden');
        } else {
          if (inputWrapper) inputWrapper.classList.remove('hidden');
          if (resolvedBanner) resolvedBanner.classList.add('hidden');
          if (waitingBanner) waitingBanner.classList.add('hidden');
        }
      }

      async pollStudentChatNow() {
        const modal = document.getElementById('student-support-modal');
        const isModalOpen = modal && !modal.classList.contains('hidden');
        const chatView = document.getElementById('student-support-view-chat');
        const isChatActive = chatView && !chatView.classList.contains('hidden');

        if (!isModalOpen || !isChatActive || !this.activeStudentTicketId || document.hidden) {
          return;
        }

        if (this._isPollingStudentChat) return;
        this._isPollingStudentChat = true;

        try {
          const stuId = (this.currentUser && this.currentUser.student_id) || '';
          const lastId = this._studentChatLastMsgId || 0;
          const res = await fetch(`{{ url('api/support-tickets') }}/${this.activeStudentTicketId}/messages?after_id=${lastId}&student_id=${encodeURIComponent(stuId)}`);
          if (!res.ok) return;
          const data = await res.json();
          if (!data || !data.success) return;

          if (data.ticket_status) {
            this.updateStudentTicketStatusUi(data.ticket_status);
          }

          if (data.messages && data.messages.length > 0) {
            const container = document.getElementById('student-chat-messages-container');
            if (container) {
              if (container.querySelector('.text-slate-500')) {
                container.innerHTML = '';
              }

              let hasNew = false;
              data.messages.forEach(msg => {
                if (this._renderedStudentMsgIds && this._renderedStudentMsgIds.has(msg.id)) {
                  return;
                }
                if (!this._renderedStudentMsgIds) this._renderedStudentMsgIds = new Set();
                this._renderedStudentMsgIds.add(msg.id);
                this._studentChatLastMsgId = Math.max(this._studentChatLastMsgId || 0, msg.id);

                const isMe = msg.sender_type === 'student';
                if (isMe) {
                  const optBubble = container.querySelector('[data-optimistic="true"]');
                  if (optBubble) {
                    optBubble.removeAttribute('data-optimistic');
                    return;
                  }
                }

                const div = this.createMessageBubbleElement(msg, isMe);
                container.appendChild(div);
                hasNew = true;
              });

              if (hasNew) {
                this.markStudentChatAsRead();
                if (!this._userIsScrolledUpStudentChat) {
                  this.scrollStudentChatToBottom(true);
                } else {
                  const btn = document.getElementById('student-chat-scroll-bottom-btn');
                  if (btn) btn.classList.remove('hidden');
                }
              }
            }
          }
        } catch (e) {
          // Silently swallow network drops
        } finally {
          this._isPollingStudentChat = false;
        }
      }

      startStudentChatPoller() {
        if (this._studentChatPollInterval) {
          clearInterval(this._studentChatPollInterval);
        }
        this._studentChatPollInterval = setInterval(() => this.pollStudentChatNow(), 450);
      }

      async openStudentTicketChat(ticketId, switchTab = true) {
        this.activeStudentTicketId = ticketId;
        this.markStudentChatAsRead();
        const ticket = (this.supportTickets || []).find(t => t.id === ticketId);

        if (switchTab) {
          this.switchStudentSupportTab('chat');
        }

        if (ticket) {
          const codeEl = document.getElementById('student-active-ticket-code');
          const reasonEl = document.getElementById('student-active-ticket-reason');
          const subjEl = document.getElementById('student-active-ticket-subject');
          if (codeEl) codeEl.textContent = ticket.ticket_code;
          if (reasonEl) reasonEl.textContent = ticket.reason;
          if (subjEl) subjEl.textContent = ticket.subject;
          this.updateStudentTicketStatusUi(ticket.status);
        }

        const container = document.getElementById('student-chat-messages-container');
        if (container && !container._hasScrollListener) {
          container._hasScrollListener = true;
          container.addEventListener('scroll', () => {
            const distanceFromBottom = container.scrollHeight - container.scrollTop - container.clientHeight;
            this._userIsScrolledUpStudentChat = distanceFromBottom > 60;
            const btn = document.getElementById('student-chat-scroll-bottom-btn');
            if (btn) {
              if (this._userIsScrolledUpStudentChat) {
                btn.classList.remove('hidden');
              } else {
                btn.classList.add('hidden');
              }
            }
          });
        }
        this._userIsScrolledUpStudentChat = false;
        const scrollBtn = document.getElementById('student-chat-scroll-bottom-btn');
        if (scrollBtn) scrollBtn.classList.add('hidden');

        this._studentChatCache = this._studentChatCache || {};
        const cached = this._studentChatCache[ticketId] || (ticket && ticket.messages);

        if (cached && cached.length > 0) {
          // Instant 0ms render from memory cache like Messenger
          this.renderStudentChatMessages(cached, ticket, true);
          setTimeout(() => this.scrollStudentChatToBottom(false), 50);
        } else if (container) {
          container.innerHTML = `
            <div class="text-center py-6 text-slate-500 text-xs flex items-center justify-center gap-2">
              <svg class="animate-spin w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
              <span>Connecting to conversation...</span>
            </div>
          `;
        }

        try {
          const stuId = (this.currentUser && this.currentUser.student_id) || '';
          const res = await fetch(`{{ url('api/support-tickets') }}/${ticketId}/messages?student_id=${encodeURIComponent(stuId)}`);
          const data = await res.json();
          if (data.success) {
            const msgs = data.messages || [];
            this._studentChatCache[ticketId] = msgs;
            if (ticket) ticket.messages = msgs;
            this.renderStudentChatMessages(msgs, data.ticket || ticket, true);
            setTimeout(() => this.scrollStudentChatToBottom(false), 50);
            this.startStudentChatPoller();
          } else {
            if (container && !cached) container.innerHTML = `<p class="text-rose-400 text-xs text-center py-4">${this.escapeHtml(data.message || 'Error loading messages')}</p>`;
          }
        } catch (e) {
          console.error(e);
          if (container && (!cached || cached.length === 0)) {
            container.innerHTML = `<p class="text-slate-400 text-xs text-center py-4">Unable to load messages right now.</p>`;
          }
        }
      }

      scrollStudentChatToBottom(smooth = true) {
        const container = document.getElementById('student-chat-messages-container');
        if (!container) return;
        this._userIsScrolledUpStudentChat = false;
        const btn = document.getElementById('student-chat-scroll-bottom-btn');
        if (btn) btn.classList.add('hidden');
        requestAnimationFrame(() => {
          if (smooth) {
            container.scrollTo({
              top: container.scrollHeight,
              behavior: 'smooth'
            });
          } else {
            container.scrollTop = container.scrollHeight;
          }
        });
      }

      renderStudentChatMessages(messagesOrTicket, ticket, forceScrollBottom = false) {
        const container = document.getElementById('student-chat-messages-container');
        if (!container) return;

        let messages = [];
        let actualTicket = ticket;
        if (Array.isArray(messagesOrTicket)) {
          messages = messagesOrTicket;
        } else if (messagesOrTicket && messagesOrTicket.messages) {
          messages = messagesOrTicket.messages;
          actualTicket = messagesOrTicket;
        }

        this._renderedStudentMsgIds = new Set();
        this._studentChatLastMsgId = 0;
        container.innerHTML = '';

        if (!messages || messages.length === 0) {
          container.innerHTML = `
            <div class="text-center py-8 text-slate-500 text-xs">
              <p>No messages yet in this ticket.</p>
              <p class="text-[11px] text-slate-600 mt-1">Send a message below and an ICS Officer will reply shortly.</p>
            </div>
          `;
          return;
        }

        messages.forEach(msg => {
          this._renderedStudentMsgIds.add(msg.id);
          this._studentChatLastMsgId = Math.max(this._studentChatLastMsgId, msg.id);
          const isMe = msg.sender_type === 'student';
          const div = this.createMessageBubbleElement(msg, isMe);
          container.appendChild(div);
        });

        // Smart Messenger-style scroll: only auto-scroll if forceScrollBottom is true or user is not reading older messages
        if (forceScrollBottom || !this._userIsScrolledUpStudentChat) {
          setTimeout(() => this.scrollStudentChatToBottom(false), 20);
        }

        if (actualTicket && actualTicket.status) {
          this.updateStudentTicketStatusUi(actualTicket.status);
        }
      }

      async sendStudentChatMessage(e) {
        if (e) e.preventDefault();
        const input = document.getElementById('student-chat-input');
        const message = input ? input.value.trim() : '';
        if (!message) return;
        if (!this.activeStudentTicketId) {
          this.showToast('No active support ticket selected.', 'warning');
          return;
        }

        // Student sent a new message: always auto-scroll to bottom
        this._userIsScrolledUpStudentChat = false;

        // Instant Optimistic UI (0ms delay): append student bubble immediately without waiting
        input.value = '';
        input.focus();

        const container = document.getElementById('student-chat-messages-container');
        if (container) {
          if (container.querySelector('.text-slate-500')) {
            container.innerHTML = '';
          }
          const div = document.createElement('div');
          div.className = 'flex justify-end';
          div.setAttribute('data-optimistic', 'true');
          div.innerHTML = `
            <div class="max-w-[80%] bg-emerald-700 text-white rounded-2xl rounded-tr-sm p-3 shadow-md space-y-1">
              <div class="flex items-center justify-between gap-4 text-[10px] text-emerald-200">
                <span class="font-bold">You (Student)</span>
                <span>Just now</span>
              </div>
              <p class="text-xs leading-relaxed whitespace-pre-wrap">${this.escapeHtml(message)}</p>
            </div>
          `;
          container.appendChild(div);
          this.scrollStudentChatToBottom(true);
        }

        try {
          const res = await fetch(`{{ url('api/support-tickets') }}/${this.activeStudentTicketId}/messages`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': this.csrfToken,
              'Accept': 'application/json'
            },
            body: JSON.stringify({
              sender_type: 'student',
              sender_name: (this.currentUser && this.currentUser.name) || 'Student',
              student_id: (this.currentUser && this.currentUser.student_id) || '',
              message: message
            })
          });

          const data = await res.json();
          if (data.success) {
            const ticket = (this.supportTickets || []).find(t => t.id === this.activeStudentTicketId);
            const returnedMsg = data.message_record || data.message;
            if (returnedMsg && returnedMsg.id) {
              if (!this._renderedStudentMsgIds) this._renderedStudentMsgIds = new Set();
              this._renderedStudentMsgIds.add(returnedMsg.id);
              this._studentChatLastMsgId = Math.max(this._studentChatLastMsgId || 0, returnedMsg.id);
              if (ticket) {
                if (!ticket.messages) ticket.messages = [];
                ticket.messages.push(returnedMsg);
              }
              if (this._studentChatCache && this._studentChatCache[this.activeStudentTicketId]) {
                this._studentChatCache[this.activeStudentTicketId].push(returnedMsg);
              }
            }
            this.notifySupportChannel(this.activeStudentTicketId);
          } else {
            this.showToast(data.message || 'Could not send message.', 'warning');
          }
        } catch (err) {
          console.error(err);
          this.showToast('Network error while sending message.', 'error');
        }
      }

      renderTicketsListHtml(container, tickets) {
        if (!tickets || tickets.length === 0) {
          container.innerHTML = `
            <div class="text-center py-8 text-slate-500 text-xs p-4 rounded-2xl bg-slate-950 border border-slate-800">
              <p class="font-semibold text-slate-400">No Tickets Yet</p>
              <p class="text-[11px] text-slate-500 mt-1">You have not submitted any support tickets. If you need assistance with an order, click below.</p>
              <button onclick="icsApp.switchStudentSupportTab('new')" class="mt-3 px-3 py-1.5 rounded-xl bg-emerald-700 text-white text-xs font-bold">Open First Ticket</button>
            </div>
          `;
          return;
        }

        container.innerHTML = '';
        tickets.forEach(t => {
          const card = document.createElement('div');
          card.className = 'p-3 rounded-2xl bg-slate-950 border border-slate-800 hover:border-slate-700 transition space-y-2';

          const badgeBg = t.status === 'Resolved' ?
            'bg-emerald-950 text-emerald-300 border-emerald-800' :
            (t.status === 'In Progress' ? 'bg-amber-950 text-amber-300 border-amber-800' : 'bg-blue-950 text-blue-300 border-blue-800');

          const adminMsgs = (t.messages || []).filter(m => m.sender_type !== 'student');
          const lastMsg = adminMsgs.length > 0 ? adminMsgs[adminMsgs.length - 1] : null;
          const lastMsgSnippet = lastMsg ? `<p class="text-[11px] text-emerald-400 font-medium truncate mt-1"><strong class="text-white">${this.escapeHtml(lastMsg.sender_name || 'Admin Officer')}:</strong> ${this.escapeHtml(lastMsg.message)}</p>` : '';

          card.innerHTML = `
            <div class="flex items-center justify-between text-xs">
              <div class="flex items-center gap-2">
                <span class="font-mono font-bold text-ics-gold">${this.escapeHtml(t.ticket_code)}</span>
                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-slate-800 text-slate-300 border border-slate-700">${this.escapeHtml(t.reason)}</span>
              </div>
              <span class="px-2 py-0.5 rounded-full text-[9px] font-mono font-bold ${badgeBg} border">
                ${this.escapeHtml(t.status)}
              </span>
            </div>
            <div>
              <p class="text-xs font-bold text-white leading-tight">${this.escapeHtml(t.subject)}</p>
              ${t.reservation_ref ? `<p class="text-[10px] text-slate-400 font-mono mt-0.5">Order Ref: <strong class="text-slate-200">${this.escapeHtml(t.reservation_ref)}</strong></p>` : ''}
              ${lastMsgSnippet}
            </div>
            <div class="pt-2 border-t border-slate-800/80 flex items-center justify-between text-[11px]">
              <span class="text-slate-500 font-mono text-[10px]">${new Date(t.created_at).toLocaleDateString()}</span>
              <div class="flex items-center gap-1.5">
                ${t.status === 'Resolved' ? `
                  <button 
                    type="button"
                    onclick="icsApp.deleteStudentTicket(${Number(t.id) || 0})"
                    class="px-2 py-1 rounded-lg bg-rose-950/80 hover:bg-rose-900 text-rose-300 border border-rose-800 font-bold text-[10px] transition flex items-center gap-1 shadow-sm cursor-pointer"
                    title="Delete resolved ticket">
                    <svg class="w-3 h-3 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span>Delete</span>
                  </button>
                ` : ''}
                <button 
                  onclick="icsApp.openStudentTicketChat(${t.id})" 
                  class="px-2.5 py-1 rounded-lg bg-emerald-950 hover:bg-emerald-900 text-emerald-300 border border-emerald-800 font-bold text-[10px] transition flex items-center gap-1">
                  <span>View Chat</span>
                  <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
              </div>
            </div>
          `;
          container.appendChild(card);
        });
      }

      async renderStudentTicketsHistory() {
        const container = document.getElementById('student-tickets-history-container');
        if (!container) return;

        // Instant Render (0ms): If tickets are already cached in memory, display them right away!
        if (this.supportTickets && this.supportTickets.length > 0) {
          this.renderTicketsListHtml(container, this.supportTickets);
        } else {
          container.innerHTML = `
            <div class="text-center py-6 text-slate-500 text-xs">Loading ticket history...</div>
          `;
        }

        try {
          const stuId = (this.currentUser && this.currentUser.student_id) || '';
          const res = await fetch(`{{ route("api.support.tickets") }}?student_id=${encodeURIComponent(stuId)}`);
          const data = await res.json();

          if (data.success && data.tickets) {
            this.supportTickets = data.tickets;
            this.renderTicketsListHtml(container, data.tickets);
          } else if (!this.supportTickets || this.supportTickets.length === 0) {
            this.renderTicketsListHtml(container, []);
          }
        } catch (e) {
          console.error(e);
          if (!this.supportTickets || this.supportTickets.length === 0) {
            container.innerHTML = `<p class="text-rose-400 text-xs text-center py-4">Error loading tickets history.</p>`;
          }
        }
      }

      async deleteStudentTicket(ticketId, ticketCode) {
        const ticketRecord = (this.supportTickets || []).find(t => t.id === ticketId);
        const resolvedCode = ticketCode || (ticketRecord ? ticketRecord.ticket_code : 'ticket');
        if (!confirm(`Are you sure you want to delete resolved ticket [${resolvedCode}]?\n\nThis action cannot be undone and conversation history will be permanently deleted.`)) {
          return;
        }

        try {
          const res = await fetch(`{{ url('api/support-tickets') }}/${ticketId}`, {
            method: 'DELETE',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': this.csrfToken,
              'Accept': 'application/json'
            },
            body: JSON.stringify({
              student_id: this.currentUser.student_id,
              role: 'student'
            })
          });

          const data = await res.json();
          if (data.success) {
            this.showToast(data.message || 'Ticket deleted successfully!', 'success');
            this.supportTickets = (this.supportTickets || []).filter(t => t.id !== ticketId);
            if (this.activeStudentTicketId === ticketId) {
              this.activeStudentTicketId = null;
              this.switchStudentSupportTab('history');
            }
            this.renderStudentTicketsHistory();
            this.updateStudentMyTicketsCount();
          } else {
            this.showToast(data.message || 'Could not delete ticket.', 'warning');
          }
        } catch (err) {
          console.error(err);
          this.showToast('Network error while deleting ticket.', 'error');
        }
      }

      deleteCurrentStudentTicket() {
        if (!this.activeStudentTicketId) return;
        const currentTicket = (this.supportTickets || []).find(t => t.id === this.activeStudentTicketId);
        const code = currentTicket ? currentTicket.ticket_code : 'ticket';
        this.deleteStudentTicket(this.activeStudentTicketId, code);
      }

      // ==========================================
      // ADMIN SUPPORT HELPDESK & CONVERSATION LIST
      // ==========================================


      async updateReservationStatus(id, newStatus, skipConfirm = false) {
        if (newStatus === 'Cancelled' && !skipConfirm) {
          if (!confirm('Are you sure you want to cancel this reservation? Reserved merchandise stock will be automatically returned to available inventory.')) {
            return;
          }
        }
        try {
          const res = await fetch(`{{ url('api/reservations') }}/${id}/status`, {
            method: 'PATCH',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
              status: newStatus
            })
          });
          const data = await res.json();
          this.showToast(`Reservation status updated to: ${newStatus}`, 'success');
          setTimeout(() => window.location.reload(), 800);
        } catch (e) {
          this.showToast(`Status updated to ${newStatus}`, 'success');
          setTimeout(() => window.location.reload(), 800);
        }
      }

      updateTrackerView(res) {
        if (!res) return;
        this.selectTrackerReservation(res.ref_code);
      }

      renderAdminTicketsList() {}
      selectAdminTicket() {}

    }

    // Initialize Global Singleton
    window.icsApp = new IcsMerchApp();
  </script>

</body>

</html>
