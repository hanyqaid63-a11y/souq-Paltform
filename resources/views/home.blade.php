@extends('layouts.app')

@section('title', __('ui.brand'))

@section('content')
    <section class="w-full max-w-xl rounded-3xl border border-[#827847]/60 bg-[#101b2a] p-8 text-center shadow-2xl shadow-black/30 sm:p-12">
        <a class="mx-auto mb-5 inline-flex size-14 items-center justify-center rounded-2xl bg-[#d4b85c] text-2xl font-bold text-[#111827]" href="{{ route('home') }}" aria-label="{{ __('ui.brand') }}">
            {{ __('ui.brand') }}
        </a>

        @auth
            <h1 class="text-3xl font-bold text-white">{{ __('ui.welcome', ['name' => auth()->user()->name]) }}</h1>
            <p class="mt-3 text-slate-400">{{ __('ui.home_description') }}</p>
            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('profile') }}" class="rounded-xl border border-[#827847]/70 px-5 py-2.5 font-semibold text-[#e3c96f] transition hover:bg-[#d4b85c]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">
                    {{ __('ui.my_profile') }}
                </a>
                <a href="{{ route('posts.create') }}" class="rounded-xl border border-[#827847]/70 px-5 py-2.5 font-semibold text-[#e3c96f] transition hover:bg-[#d4b85c]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">
                    {{ __('ui.create_post') }}
                </a>
                <a href="{{ route('my-posts') }}" class="rounded-xl border border-[#827847]/70 px-5 py-2.5 font-semibold text-[#e3c96f] transition hover:bg-[#d4b85c]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">
                    {{ __('ui.my_posts') }}
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-xl border border-[#827847]/70 px-5 py-2.5 font-semibold text-[#e3c96f] transition hover:bg-[#d4b85c]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">
                        {{ __('ui.logout') }}
                    </button>
                </form>
            </div>
        @else
            <h1 class="text-3xl font-bold text-white">{{ __('ui.brand') }}</h1>
            <p class="mt-3 text-slate-400">{{ __('ui.guest_home_description') }}</p>
            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('login') }}" class="rounded-xl border border-[#827847]/70 px-5 py-2.5 font-semibold text-[#e3c96f] transition hover:bg-[#d4b85c]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">
                    {{ __('ui.login') }}
                </a>
                <a href="{{ route('register') }}" class="rounded-xl bg-[#d4b85c] px-5 py-2.5 font-bold text-[#151a20] transition hover:bg-[#e1c96e] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#f2d779]">
                    {{ __('ui.create_account') }}
                </a>
            </div>
        @endauth
    </section>
@endsection
