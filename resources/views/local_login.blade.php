<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Sign In | ICS Merch Portal</title>
  @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-4">
  <div class="w-full max-w-xl space-y-5">
    <div class="bg-gradient-to-br from-slate-900 via-slate-950 to-[#210d13] border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-2xl space-y-6">
      <!-- Header -->
      <div class="flex items-center justify-between gap-3 pb-5 border-b border-slate-800">
        <div class="flex items-center gap-3">
          <div class="w-12 h-12 rounded-2xl bg-red-900/80 border border-red-700/70 p-2 flex items-center justify-center shrink-0">
            <img src="{{ asset('images/ics-logo.png') }}" alt="ICS Logo" class="w-full h-full object-contain">
          </div>
          <div>
            <p class="text-[10px] font-mono font-bold uppercase tracking-widest text-amber-300">ICS Integrated Identity</p>
            <h1 class="text-xl font-black text-white leading-tight">Sign in to ICS Merch Store</h1>
            <p class="text-xs text-slate-400">Local Database Directory Sign-In (OnePass Fallback)</p>
          </div>
        </div>
        <a href="{{ route('home') }}" class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-semibold text-slate-300 transition shrink-0">
          Store &rarr;
        </a>
      </div>

      @if(session('error'))
      <div class="p-3.5 rounded-2xl bg-rose-950/70 border border-rose-800 text-rose-200 text-xs font-semibold">
        {{ session('error') }}
      </div>
      @endif

      @if($errors->any())
      <div class="p-3.5 rounded-2xl bg-rose-950/70 border border-rose-800 text-rose-200 text-xs font-semibold">
        {{ $errors->first() }}
      </div>
      @endif

      <!-- Manual Email / Student ID Sign In -->
      <form method="POST" action="{{ route('oauth.local_login') }}" class="space-y-3">
        @csrf
        <input type="hidden" name="intended" value="{{ $intended ?? '' }}">
        <div>
          <label for="identifier" class="block text-xs font-bold text-slate-300 mb-1.5">Institutional Email or Student Number</label>
          <input
            type="text"
            id="identifier"
            name="identifier"
            value="{{ old('identifier') }}"
            required
            autofocus
            placeholder="e.g. ebula251056@navotaspolytechniccollege.edu.ph or 251505"
            class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-amber-400">
        </div>
        <button
          type="submit"
          class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-red-700 to-red-800 hover:from-red-600 hover:to-red-700 text-white text-sm font-bold border border-red-600/80 shadow-lg transition cursor-pointer">
          Continue &amp; Sign In
        </button>
      </form>

      <!-- Quick One-Click Saved Accounts (Admins) -->
      @if($admins->isNotEmpty())
      <div class="pt-4 border-t border-slate-800 space-y-2.5">
        <div class="flex items-center justify-between">
          <p class="text-[11px] font-bold uppercase tracking-wider text-amber-300">Administrators &amp; Officers (Quick Sign-In)</p>
          <span class="text-[10px] font-mono text-slate-500">{{ $admins->count() }} saved</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
          @foreach($admins as $adm)
          <form method="POST" action="{{ route('oauth.local_login') }}">
            @csrf
            <input type="hidden" name="intended" value="{{ $intended ?? '' }}">
            <input type="hidden" name="identifier" value="{{ $adm['email'] }}">
            <button
              type="submit"
              class="w-full text-left p-3 rounded-2xl bg-slate-950/90 hover:bg-slate-800/90 border border-slate-800 hover:border-amber-500/50 transition cursor-pointer">
              <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-white truncate">{{ $adm['name'] }}</span>
                <span class="px-2 py-0.5 rounded-full text-[9px] font-mono font-bold bg-amber-950 text-amber-300 border border-amber-800 shrink-0">{{ $adm['role'] }}</span>
              </div>
              <p class="text-[10px] font-mono text-slate-400 truncate mt-1">{{ $adm['email'] }}</p>
            </button>
          </form>
          @endforeach
        </div>
      </div>
      @endif

      <!-- Quick One-Click Saved Accounts (Students) -->
      @if($students->isNotEmpty())
      <div class="pt-4 border-t border-slate-800 space-y-2.5">
        <div class="flex items-center justify-between">
          <p class="text-[11px] font-bold uppercase tracking-wider text-cyan-300">Saved Student Accounts (Quick Sign-In)</p>
          <span class="text-[10px] font-mono text-slate-500">{{ $students->count() }} saved</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-56 overflow-y-auto pr-1">
          @foreach($students as $stu)
          <form method="POST" action="{{ route('oauth.local_login') }}">
            @csrf
            <input type="hidden" name="intended" value="{{ $intended ?? '' }}">
            <input type="hidden" name="identifier" value="{{ $stu->email ?: $stu->student_id }}">
            <button
              type="submit"
              class="w-full text-left p-3 rounded-2xl bg-slate-950/80 hover:bg-slate-800/90 border border-slate-800 hover:border-cyan-500/50 transition cursor-pointer">
              <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-white truncate">{{ $stu->name }}</span>
                <span class="px-2 py-0.5 rounded-full text-[9px] font-mono font-bold shrink-0
                  @if($stu->status === 'Enrolled') bg-emerald-950 text-emerald-300 border border-emerald-800
                  @elseif($stu->status === 'Banned') bg-rose-950 text-rose-300 border border-rose-800
                  @else bg-amber-950 text-amber-300 border border-amber-800 @endif">
                  {{ $stu->status ?? 'Pending' }}
                </span>
              </div>
              <p class="text-[10px] font-mono text-slate-400 truncate mt-1">{{ $stu->student_id }} &bull; {{ $stu->email }}</p>
            </button>
          </form>
          @endforeach
        </div>
      </div>
      @endif

      <div class="pt-3 border-t border-slate-800 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400">
        <span>Fallback active while external OnePass is unavailable.</span>
        <a href="{{ route('oauth.login', ['provider' => 'onepass']) }}" class="text-amber-300 hover:underline font-semibold">
          Try Live OnePass SSO &nearr;
        </a>
      </div>
    </div>
  </div>
</body>
</html>
