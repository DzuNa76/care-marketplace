
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Customer - Care Marketplace</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-gray-100">

    <header class="bg-white shadow-sm">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
            <a href="{{ route('customer.dashboard') }}"
               class="text-xl font-bold text-blue-700">
                Care Marketplace
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">
                    Logout
                </button>
            </form>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-6 py-10">

        <div>
            <h2 class="text-2xl font-bold text-gray-800">
                Selamat datang, {{ auth()->user()->name }}!
            </h2>

            <p class="mt-2 text-gray-600">
                Selamat datang di dashboard customer Care Marketplace.
                Temukan layanan dan pantau pemesanan Anda di sini.
            </p>
        </div>

        <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">

            {{-- Booking Saya --}}
            <a href="{{ route('customer.bookings.index') }}"
               class="group rounded-xl bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-md">

                <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                    <svg xmlns="http://www.w3.org/2000/svg"
                         class="h-6 w-6"
                         fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor">
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              stroke-width="2"
                              d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v14H4V6a1 1 0 011-1z"/>
                    </svg>
                </div>

                <h3 class="mt-4 font-semibold text-gray-800 group-hover:text-blue-700">
                    Booking Saya
                </h3>

                <p class="mt-2 text-sm text-gray-500">
                    Lihat riwayat dan status pemesanan layanan Anda.
                </p>

                <p class="mt-4 text-sm font-semibold text-blue-600">
                    {{ auth()->user()->bookings()->count() }} Total Pemesanan →
                </p>
            </a>

            {{-- Cari Layanan --}}
            <a href="{{ route('customer.services.index') }}"
               class="group rounded-xl bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-md">

                <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-green-100 text-green-700">
                    <svg xmlns="http://www.w3.org/2000/svg"
                         class="h-6 w-6"
                         fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor">
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              stroke-width="2"
                              d="M21 21l-5-5m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>

                <h3 class="mt-4 font-semibold text-gray-800 group-hover:text-green-700">
                    Cari Layanan
                </h3>

                <p class="mt-2 text-sm text-gray-500">
                    Temukan caregiver, babysitter, perawat, dan cleaning service.
                </p>

                <p class="mt-4 text-sm font-semibold text-green-600">
                    Jelajahi Layanan →
                </p>
            </a>

            {{-- Profil Saya --}}
            <div class="rounded-xl bg-white p-6 shadow-sm">

                <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-purple-100 text-purple-700">
                    <svg xmlns="http://www.w3.org/2000/svg"
                         class="h-6 w-6"
                         fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor">
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              stroke-width="2"
                              d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM5 21a7 7 0 0114 0H5z"/>
                    </svg>
                </div>

                <h3 class="mt-4 font-semibold text-gray-800">
                    Profil Saya
                </h3>

                <p class="mt-2 text-sm text-gray-500">
                    Informasi akun Anda.
                </p>

                <p class="mt-4 text-sm font-medium text-gray-400">
                    Pengelolaan profil segera tersedia.
                </p>
            </div>

        </div>

    </main>

</body>
</html>
