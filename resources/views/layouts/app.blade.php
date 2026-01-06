<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SistemMC</title>
    <link rel="icon" href="{{ asset('img/mcpos.png') }}" type="image/png">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#0A2647',   /* Navy Blue Klasik */
                        secondary: '#D4AF37', /* Gold Mewah */
                        bglo: '#F3F4F6',      /* Abu-abu terang */
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-bglo font-sans antialiased text-gray-800">

    <div class="flex h-screen overflow-hidden">
        
        {{-- Kita sembunyikan sidebar di HP (md:block) --}}
        <div class="hidden md:block">
            @include('layouts.sidebar')
        </div>

        {{-- Margin-left 64 (w-64) agar tidak tertutup sidebar --}}
        <div class="flex-1 flex flex-col md:ml-64 transition-all duration-300 h-screen overflow-hidden">
            
            <div class="md:hidden bg-primary text-white h-16 flex items-center justify-between px-4 shadow-md shrink-0">
                <div class="font-bold text-lg flex items-center gap-2">
                    <div class="w-8 h-8 bg-secondary text-primary rounded-lg flex items-center justify-center font-bold text-sm">MC</div>
                    MC-POS
                </div>
                <a href="{{ route('admin.dashboard') }}" class="text-xs bg-secondary text-primary px-3 py-1 rounded font-bold">Menu</a>
            </div>

            <main class="flex-1 overflow-y-auto p-6">
                
                @if(session('success'))
                    <div class="mb-6 bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded shadow-sm" role="alert">
                        <p class="font-bold">Berhasil!</p>
                        <p>{{ session('success') }}</p>
                    </div>
                @endif
                
                @yield('content') 

            </main>
        </div>
    </div>
</body>
</html>