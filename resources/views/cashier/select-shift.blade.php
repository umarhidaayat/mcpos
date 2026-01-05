<x-guest-layout>
    <div class="mb-6 text-center">
        <h2 class="text-xl font-bold text-gray-800 dark:text-gray-200">
            {{ session('branch_name') }}
        </h2>
        <p class="text-sm text-gray-500">Silahkan pilih jam kerja Anda:</p>
    </div>

    <div class="grid grid-cols-2 gap-4">
        <form method="POST" action="{{ route('cashier.store-shift') }}" class="w-full">
            @csrf
            <input type="hidden" name="shift" value="pagi">
            <button type="submit" 
                class="w-full flex flex-col items-center justify-center p-6 bg-yellow-50 border-2 border-yellow-200 rounded-xl hover:bg-yellow-100 hover:border-yellow-400 transition cursor-pointer group">
                <span class="text-4xl mb-2 group-hover:scale-110 transition">☀️</span>
                <span class="font-bold text-yellow-800">SHIFT PAGI</span>
            </button>
        </form>

        <form method="POST" action="{{ route('cashier.store-shift') }}" class="w-full">
            @csrf
            <input type="hidden" name="shift" value="malam">
            <button type="submit" 
                class="w-full flex flex-col items-center justify-center p-6 bg-indigo-50 border-2 border-indigo-200 rounded-xl hover:bg-indigo-100 hover:border-indigo-400 transition cursor-pointer group">
                <span class="text-4xl mb-2 group-hover:scale-110 transition">🌙</span>
                <span class="font-bold text-indigo-800">SHIFT MALAM</span>
            </button>
        </form>
    </div>

    <div class="mt-8 text-center">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="underline text-sm text-gray-400 hover:text-gray-600">
                Batal & Logout
            </button>
        </form>
    </div>
</x-guest-layout>