@extends('layouts.admin')

@section('title', 'Nhật ký hệ thống - PetStation')
@section('header_title', 'Nhật ký hệ thống')

@push('head')
<style>
    dialog:modal {
        overscroll-behavior: contain;
    }
    dialog::backdrop {
        overflow: hidden;
        overscroll-behavior: contain;
    }
</style>
@endpush

@section('content')
@php
    $formatDiffValue = static function (mixed $value): string {
        if ($value === null) {
            return '—';
        }
        if (is_bool($value)) {
            return $value ? 'Có / Hoạt động' : 'Không / Đã khóa';
        }
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        }
        return (string) $value;
    };
@endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-xl font-black text-slate-900">Nhật ký kiểm toán (Audit Logs)</h2>
            <p class="mt-1 text-sm text-slate-500">Theo dõi toàn bộ thay đổi phân quyền, đơn hàng, lịch hẹn Spa, danh mục sản phẩm và đối soát VietQR. Dữ liệu nhật ký ở chế độ chỉ đọc.</p>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full border border-stone-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-600 shadow-sm">
            <span class="h-2 w-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
            Chỉ đọc · {{ number_format($logs->total()) }} bản ghi
        </span>
    </div>

    <form method="GET" action="{{ route('admin.logs.index') }}" class="grid gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm lg:grid-cols-[1fr_210px_165px_165px_auto_auto]">
        <div>
            <label for="log-filter-q" class="sr-only">Từ khóa tìm kiếm</label>
            <input id="log-filter-q"
                   name="q"
                   value="{{ $keyword }}"
                   placeholder="Tìm mô tả, người thực hiện, hành động, IP..."
                   class="w-full rounded-xl border-stone-300 text-sm focus:border-orange-500 focus:ring-orange-500">
        </div>
        <div>
            <label for="log-filter-group" class="sr-only">Nhóm hành động</label>
            <select id="log-filter-group" name="action_group" class="w-full rounded-xl border-stone-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                <option value="">Tất cả nhóm hành động</option>
                @foreach($actionGroups as $groupKey => $groupLabel)
                    <option value="{{ $groupKey }}" @selected(($filters['action_group'] ?? '') === $groupKey)>{{ $groupLabel }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="log-filter-from" class="sr-only">Từ ngày</label>
            <input id="log-filter-from"
                   type="date"
                   name="date_from"
                   value="{{ $filters['date_from'] ?? '' }}"
                   aria-label="Từ ngày"
                   class="w-full rounded-xl border-stone-300 text-sm focus:border-orange-500 focus:ring-orange-500">
        </div>
        <div>
            <label for="log-filter-to" class="sr-only">Đến ngày</label>
            <input id="log-filter-to"
                   type="date"
                   name="date_to"
                   value="{{ $filters['date_to'] ?? '' }}"
                   aria-label="Đến ngày"
                   class="w-full rounded-xl border-stone-300 text-sm focus:border-orange-500 focus:ring-orange-500">
        </div>
        <button type="submit" class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-slate-800">Lọc nhật ký</button>
        <a href="{{ route('admin.logs.index') }}" class="inline-flex items-center justify-center rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-stone-50">Đặt lại</a>
    </form>

    @if($errors->any())
        <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200 text-sm">
                <thead class="bg-stone-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Thời gian</th>
                        <th class="px-4 py-3">Người thực hiện</th>
                        <th class="px-4 py-3">Hành động</th>
                        <th class="px-4 py-3">Đối tượng</th>
                        <th class="px-4 py-3">Mô tả</th>
                        <th class="px-4 py-3">IP</th>
                        <th class="px-4 py-3 text-right">Chi tiết</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($logs as $log)
                        @php
                            $props = is_array($log->properties) ? $log->properties : [];
                            $oldProps = is_array($props['old'] ?? null) ? $props['old'] : [];
                            $newProps = is_array($props['new'] ?? null) ? $props['new'] : [];
                            $metaProps = collect($props)->except(['old', 'new'])->all();
                            $diffKeys = array_values(array_unique(array_merge(array_keys($oldProps), array_keys($newProps))));
                        @endphp
                        <tr class="align-top transition hover:bg-stone-50/80">
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $log->created_at?->format('d/m/Y H:i:s') }}</div>
                                <div class="text-xs text-slate-400">{{ $log->created_at?->diffForHumans() }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900">{{ $log->actor_name }}</div>
                                <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[11px] font-bold {{ $log->actorRoleBadgeClass() }}">
                                    {{ $log->actorRoleLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold ring-1 ring-inset {{ $log->actionBadgeClass() }}">
                                    {{ $log->actionLabel() }}
                                </span>
                                <div class="mt-1 font-mono text-[11px] text-slate-400">{{ $log->action }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-xs font-semibold text-slate-600">
                                {{ $log->subjectLabel() }}
                            </td>
                            <td class="max-w-md px-4 py-3.5 text-slate-700">
                                {{ $log->description }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs text-slate-500">
                                {{ $log->ip_address ?: '—' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                @if($props !== [])
                                    <button type="button"
                                            data-open-log-dialog="log-template-{{ $log->id }}"
                                            class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-orange-100 hover:text-orange-700">
                                        Xem thay đổi
                                    </button>
                                    <template id="log-template-{{ $log->id }}">
                                        <div class="space-y-4">
                                            <div class="grid gap-3 rounded-xl border border-stone-200 bg-stone-50 p-3.5 text-xs sm:grid-cols-2">
                                                <div>
                                                    <span class="font-bold text-slate-400 uppercase">Người thực hiện</span>
                                                    <p class="mt-0.5 font-bold text-slate-900">{{ $log->actor_name }} ({{ $log->actorRoleLabel() }})</p>
                                                </div>
                                                <div>
                                                    <span class="font-bold text-slate-400 uppercase">Thời gian &amp; IP</span>
                                                    <p class="mt-0.5 font-semibold text-slate-800">{{ $log->created_at?->format('d/m/Y H:i:s') }} · {{ $log->ip_address ?: 'N/A' }}</p>
                                                </div>
                                                <div class="sm:col-span-2">
                                                    <span class="font-bold text-slate-400 uppercase">Mô tả</span>
                                                    <p class="mt-0.5 text-sm font-semibold text-slate-800">{{ $log->description }}</p>
                                                </div>
                                            </div>

                                            @if($metaProps !== [])
                                                <div>
                                                    <h2 class="mb-2 text-xs font-black uppercase tracking-wider text-slate-500">Thông tin bổ sung</h2>
                                                    <div class="grid gap-2 rounded-xl border border-stone-200 bg-white p-3 text-xs sm:grid-cols-2">
                                                        @foreach($metaProps as $metaKey => $metaValue)
                                                            <div>
                                                                <span class="font-mono text-slate-400">{{ $metaKey }}:</span>
                                                                <span class="font-semibold text-slate-800">{{ $formatDiffValue($metaValue) }}</span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif

                                            @if($diffKeys !== [])
                                                <div>
                                                    <h2 class="mb-2 text-xs font-black uppercase tracking-wider text-slate-500">Chi tiết thay đổi (Cũ → Mới)</h2>
                                                    <div class="overflow-hidden rounded-xl border border-stone-200">
                                                        <table class="min-w-full divide-y divide-stone-200 text-xs">
                                                            <thead class="bg-stone-50 text-left text-slate-500">
                                                                <tr>
                                                                    <th class="px-3 py-2">Trường</th>
                                                                    <th class="px-3 py-2">Giá trị cũ</th>
                                                                    <th class="px-3 py-2">Giá trị mới</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody class="divide-y divide-stone-100 bg-white">
                                                                @foreach($diffKeys as $diffKey)
                                                                    <tr>
                                                                        <td class="px-3 py-2 font-mono font-semibold text-slate-700">{{ $diffKey }}</td>
                                                                        <td class="px-3 py-2 text-rose-700">
                                                                            {{ array_key_exists($diffKey, $oldProps) ? $formatDiffValue($oldProps[$diffKey]) : '—' }}
                                                                        </td>
                                                                        <td class="px-3 py-2 font-semibold text-emerald-700">
                                                                            {{ array_key_exists($diffKey, $newProps) ? $formatDiffValue($newProps[$diffKey]) : '—' }}
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </template>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty-state icon="📋"
                                               title="Chưa có bản ghi nhật ký phù hợp"
                                               description="Thử thay đổi từ khóa, nhóm hành động hoặc khoảng thời gian để tra cứu dữ liệu."
                                               :href="route('admin.logs.index')"
                                               action="Xem tất cả nhật ký"
                                               compact />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="border-t border-stone-200 px-5 py-4">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>

<dialog id="activity-log-dialog"
        closedby="any"
        aria-labelledby="activity-log-dialog-title"
        class="m-auto w-[calc(100%-2rem)] max-w-2xl rounded-2xl border border-stone-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm">
    <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4">
        <h1 id="activity-log-dialog-title" class="text-base font-black text-slate-900">Chi tiết nhật ký thay đổi</h1>
        <form method="dialog">
            <button type="submit"
                    autofocus
                    class="rounded-xl border border-stone-200 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-stone-100">
                Đóng
            </button>
        </form>
    </div>
    <div id="activity-log-dialog-body" class="max-h-[75vh] overflow-y-auto p-5"></div>
</dialog>
@endsection

@push('scripts')
<script>
(() => {
    const dialog = document.getElementById('activity-log-dialog');
    const body = document.getElementById('activity-log-dialog-body');
    if (!dialog || !body) return;

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-open-log-dialog]');
        if (!trigger) return;

        const templateId = trigger.getAttribute('data-open-log-dialog');
        const template = templateId ? document.getElementById(templateId) : null;
        if (!template || !('content' in template)) return;

        body.replaceChildren(template.content.cloneNode(true));
        dialog.showModal();
    });

    if (!('closedBy' in HTMLDialogElement.prototype)) {
        const isOutside = (event) => {
            const rect = dialog.getBoundingClientRect();
            return event.clientX < rect.left
                || event.clientX > rect.right
                || event.clientY < rect.top
                || event.clientY > rect.bottom;
        };

        let pressedOutside = false;
        dialog.addEventListener('pointerdown', (event) => {
            pressedOutside = isOutside(event);
        });
        dialog.addEventListener('pointerup', (event) => {
            if (pressedOutside && isOutside(event)) {
                dialog.close();
            }
        });
    }
})();
</script>
@endpush
