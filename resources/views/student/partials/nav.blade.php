<div class="bg-stone-950 text-stone-300 border-b border-stone-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap items-center justify-between gap-3 py-2.5 text-xs">
        <div class="flex flex-wrap gap-1.5">
            <a href="{{ route('student.dashboard') }}" class="px-3 py-1.5 rounded-lg transition {{ request()->routeIs('student.dashboard') ? 'text-amber-400 font-semibold border-b-2 border-amber-400 rounded-b-none' : 'hover:text-white' }}">{{ __('Overview') }}</a>
            <a href="{{ route('student.courses') }}" class="px-3 py-1.5 rounded-lg transition {{ request()->routeIs('student.courses') ? 'text-amber-400 font-semibold border-b-2 border-amber-400 rounded-b-none' : 'hover:text-white' }}">{{ __('My courses') }}</a>
            <a href="{{ route('student.orders') }}" class="px-3 py-1.5 rounded-lg transition {{ request()->routeIs('student.orders*') || request()->routeIs('student.invoice') ? 'text-amber-400 font-semibold border-b-2 border-amber-400 rounded-b-none' : 'hover:text-white' }}">{{ __('Orders & invoices') }}</a>
            <a href="{{ route('student.sessions') }}" class="px-3 py-1.5 rounded-lg transition {{ request()->routeIs('student.sessions') ? 'text-amber-400 font-semibold border-b-2 border-amber-400 rounded-b-none' : 'hover:text-white' }}">{{ __('Devices') }}</a>
            <a href="{{ route('student.notifications') }}" class="px-3 py-1.5 rounded-lg transition {{ request()->routeIs('student.notifications') ? 'text-amber-400 font-semibold border-b-2 border-amber-400 rounded-b-none' : 'hover:text-white' }}">{{ __('Notifications') }}</a>
            <a href="{{ route('student.tickets') }}" class="px-3 py-1.5 rounded-lg transition {{ request()->routeIs('student.tickets') ? 'text-amber-400 font-semibold border-b-2 border-amber-400 rounded-b-none' : 'hover:text-white' }}">{{ __('Support') }}</a>
            <a href="{{ route('student.profile') }}" class="px-3 py-1.5 rounded-lg transition {{ request()->routeIs('student.profile') ? 'text-amber-400 font-semibold border-b-2 border-amber-400 rounded-b-none' : 'hover:text-white' }}">{{ __('Profile') }}</a>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="text-xs font-semibold text-amber-400 hover:text-amber-300">{{ __('Sign out') }}</button>
        </form>
    </div>
</div>
