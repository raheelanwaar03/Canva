@extends('layouts.app')

@php
    $headerTitle = 'Membership Plans';
    $pendingPayment = $pendingPayment ?? \App\Models\PackagePayment::where('user_id', auth()->id())
        ->whereIn('status', ['pending', 0, '0'])
        ->with('package')
        ->latest()
        ->first();
@endphp

@section('content')
<div class="space-y-4 pt-1 pb-6">

    <!-- Header Banner -->
    <div class="text-center mb-3">
        <h2 class="text-xl font-extrabold text-slate-900">Choose Your Plan</h2>
        <p class="text-xs text-slate-500 mt-1">Upgrade or activate your package to unlock daily ads</p>
    </div>

    <!-- Flash Messages -->
    @if (session('error'))
        <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl text-xs font-bold flex items-start space-x-2 shadow-sm">
            <i class="fa-solid fa-circle-exclamation text-rose-500 mt-0.5 flex-shrink-0"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if (session('success'))
        <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-2xl text-xs font-bold flex items-start space-x-2 shadow-sm">
            <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 flex-shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Pending Upgrade Request Warning Banner -->
    @if ($pendingPayment)
        <div class="p-4 bg-amber-50 border border-amber-300 text-amber-900 rounded-2xl shadow-sm space-y-1.5">
            <div class="flex items-center space-x-2">
                <i class="fa-solid fa-clock text-amber-500 text-sm"></i>
                <h4 class="text-xs font-black uppercase tracking-wide">Upgrade Request Under Review</h4>
            </div>
            <p class="text-[11px] font-medium leading-relaxed text-amber-800">
                You already have a pending request
                @if ($pendingPayment->package)
                    for <strong>{{ $pendingPayment->package->name }}</strong>
                @endif
                (Rs {{ number_format($pendingPayment->amount, 0) }}). You cannot submit a new upgrade request until Admin approves or rejects it.
            </p>
        </div>
    @endif

    <!-- Active Package Alert -->
    @if($activePackage)
        <div class="glass-card-item rounded-2xl p-3.5 border-l-4 border-emerald-500 flex items-center justify-between">
            <div>
                <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Current Plan</span>
                <div class="text-sm font-bold text-slate-800">{{ $activePackage->package->name }}</div>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">Active</span>
        </div>
    @endif

    <!-- 4 Packages Grid -->
    <div class="space-y-3.5">
        @foreach($packages as $pkg)
            @php
                $isCurrent = $activePackage && $activePackage->package_id === $pkg->id;
                $canUpgrade = $activePackage && $pkg->price > $activePackage->package->price;
                $priceToShow = $canUpgrade ? ($pkg->price - $activePackage->package->price) : $pkg->price;
                $isPendingTarget = $pendingPayment && $pendingPayment->package_id === $pkg->id;
            @endphp

            <div class="glass-card-item rounded-2xl p-4 relative overflow-hidden {{ $isCurrent ? 'ring-2 ring-indigo-500 bg-white/95' : ($isPendingTarget ? 'ring-2 ring-amber-400 bg-amber-50/30' : '') }}">
                <div class="flex items-center justify-between mb-2">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">{{ $pkg->name }}</h3>
                    </div>
                    <div class="text-right">
                        <div class="text-lg font-black text-slate-900">Rs {{ number_format($priceToShow, 0) }}</div>
                        @if($canUpgrade)
                            <span class="text-[10px] text-emerald-600 font-bold block">Upgrade Difference</span>
                        @else
                            <span class="text-[10px] text-slate-400 block">Standard Price</span>
                        @endif
                    </div>
                </div>

                <!-- Action CTA Button -->
                @if($isCurrent)
                    <button disabled class="w-full bg-slate-100 text-slate-400 font-bold py-3 rounded-xl text-xs cursor-not-allowed">
                        Current Active Plan
                    </button>
                @elseif($pendingPayment && ($canUpgrade || !$activePackage))
                    <button disabled class="w-full bg-amber-100 text-amber-700 border border-amber-200 font-bold py-3 rounded-xl text-xs cursor-not-allowed flex items-center justify-center space-x-1.5">
                        <i class="fa-solid fa-clock text-[11px]"></i>
                        <span>{{ $isPendingTarget ? 'Pending Admin Approval' : 'Request Already Pending' }}</span>
                    </button>
                @elseif($canUpgrade)
                    <a href="{{ route('packages.checkout', $pkg->id) }}"
                       style="background: linear-gradient(90deg, #00c6ff 0%, #0072ff 50%, #9b51e0 100%);"
                       class="block text-center text-white font-bold py-3 px-4 rounded-xl text-xs shadow-md hover:opacity-95 transition tracking-wide">
                        Upgrade for Rs {{ number_format($priceToShow, 0) }} →
                    </a>
                @elseif(!$activePackage)
                    <a href="{{ route('packages.checkout', $pkg->id) }}"
                       style="background: linear-gradient(90deg, #00c6ff 0%, #0072ff 50%, #9b51e0 100%);"
                       class="block text-center text-white font-bold py-3 px-4 rounded-xl text-xs shadow-md hover:opacity-95 transition tracking-wide">
                        Activate Plan →
                    </a>
                @else
                    <button disabled class="w-full bg-slate-50 text-slate-300 font-medium py-3 rounded-xl text-xs cursor-not-allowed">
                        Lower Plan
                    </button>
                @endif
            </div>
        @endforeach
    </div>

</div>
@endsection

