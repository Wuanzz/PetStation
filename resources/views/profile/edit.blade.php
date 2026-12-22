<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @php($tierProgress = $user->loyaltyTierProgress())
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-orange-600">Điểm thành viên</p>
                        <div class="mt-1 flex flex-wrap items-center gap-3">
                            <span class="text-2xl font-bold text-gray-900">{{ number_format($tierProgress['current_points']) }} điểm</span>
                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $user->loyaltyTierBadgeClass() }}">Hạng {{ $tierProgress['tier_label'] }}</span>
                        </div>
                        <p class="mt-1 text-sm text-gray-600">
                            @if($tierProgress['next_tier_label'])
                                Cần thêm {{ number_format($tierProgress['points_to_next']) }} điểm để đạt hạng {{ $tierProgress['next_tier_label'] }}.
                            @else
                                Bạn đang ở hạng thành viên cao nhất (Vàng).
                            @endif
                        </p>
                    </div>
                    <a href="{{ route('my-points.index') }}" class="inline-flex items-center justify-center rounded-md bg-orange-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-orange-500">
                        Xem lịch sử tích điểm →
                    </a>
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
