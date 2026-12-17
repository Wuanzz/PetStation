@props(['pet' => null])

@php
    $isGuest = ! $pet;
    $guest = config('pets.guest');
    $petName = $pet?->name ?? $guest['name'];
    $petType = $pet ? $pet->resolvedVirtualPetType() : $guest['virtual_pet_type'];
    $petSpecies = $pet?->species ?? $guest['species'];
    $type = config('pets.types.' . $petType, []);
    $emoji = $type['emoji'] ?? ($petSpecies === 'cat' ? '🐱' : '🐶');
    $messages = [];

    if ($pet) {
        $nextAppointment = $pet->appointments()
            ->with('spaService:id,name')
            ->whereIn('status', ['pending', 'confirmed'])
            ->where(function ($query): void {
                $query->whereDate('appointment_date', '>', now()->toDateString())
                    ->orWhere(function ($query): void {
                        $query->whereDate('appointment_date', now()->toDateString())
                            ->where('time_slot', '>=', now()->format('H:i'));
                    });
            })
            ->orderBy('appointment_date')
            ->orderBy('time_slot')
            ->first();

        if ($nextAppointment) {
            $messages[] = sprintf(
                '%s có lịch %s lúc %s ngày %s đó nhé!',
                $petName,
                $nextAppointment->spaService?->name ?? 'Spa',
                substr($nextAppointment->time_slot, 0, 5),
                $nextAppointment->appointment_date->format('d/m/Y')
            );
        }

        if ($pet->health_note) {
            $messages[] = "Nhớ lưu ý sức khỏe của {$petName}: {$pet->health_note}";
        }

        if ($pet->age_months !== null) {
            $ageTip = $pet->age_months < 12
                ? 'đang tuổi lớn, nhớ ăn đủ dinh dưỡng và tiêm phòng đúng lịch nhé!'
                : ($pet->age_months > 84
                    ? 'đã lớn tuổi, mình nên vận động nhẹ và khám sức khỏe định kỳ nhé!'
                    : 'đang tuổi trưởng thành, mình cùng vận động đều mỗi ngày nhé!');
            $messages[] = "{$petName} {$ageTip}";
        }

        if ((float) $pet->weight_kg > 0) {
            $messages[] = "{$petName} hiện nặng " . number_format((float) $pet->weight_kg, 2, ',', '.') . ' kg. Nhớ theo dõi cân nặng đều đặn nha!';
        }

        $ownerName = auth()->user()?->name ?? 'bạn';
        $messages[] = "Chào {$ownerName}, {$petName} muốn được vuốt ve nè!";
    } else {
        $messages = [
            'Xin chào! Đăng nhập và chọn một bé đại diện để mình đồng hành cùng bạn nhé!',
            'PetStation luôn sẵn sàng chăm sóc các bé yêu của bạn 🐾',
        ];
    }

    $petConfig = [
        'userId' => (string) (auth()->id() ?? 'guest'),
        'petId' => (string) ($pet?->id ?? 'guest'),
        'name' => $petName,
        'type' => $petType,
        'emoji' => $emoji,
        'messages' => $messages,
        'baseUrl' => asset('images/pets'),
    ];
@endphp

<div x-data="virtualPetWidget({{ \Illuminate\Support\Js::from($petConfig) }})"
     x-cloak
     x-on:mousemove.window.debounce.500ms="markActivity()"
     x-on:keydown.window="markActivity()"
     x-on:touchstart.window="markActivity()"
     x-on:resize.window.debounce.150ms="keepInViewport()"
     x-on:petstation-chat-state.window="handleChatState($event.detail.open)"
     class="pointer-events-none select-none">
    <button x-show="isMinimized"
            x-transition:enter="transition duration-200 ease-out"
            x-transition:enter-start="translate-y-2 opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            type="button"
            x-on:click="restore()"
            class="pointer-events-auto fixed bottom-20 left-4 z-20 inline-flex min-h-11 items-center gap-2 rounded-full border border-orange-200 bg-white/95 py-1.5 pl-2 pr-3.5 text-xs font-extrabold text-slate-800 shadow-lg shadow-orange-950/10 backdrop-blur transition hover:-translate-y-0.5 hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500 motion-reduce:transform-none sm:bottom-5 sm:left-5"
            :aria-label="`Hiện lại thú cưng ${name}`"
            :title="`Hiện lại ${name}`">
        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-orange-100 text-base leading-none" x-text="emoji" aria-hidden="true"></span>
        <span class="max-w-28 truncate" x-text="name"></span>
        <svg class="h-3.5 w-3.5 shrink-0 text-orange-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <circle cx="7" cy="8.5" r="2"/><circle cx="12" cy="6.5" r="2"/><circle cx="17" cy="8.5" r="2"/>
            <path d="M12 11c-2.9 0-5.2 2.1-5.2 4.6 0 1.6 1.2 2.4 2.7 2.4 1 0 1.7-.4 2.5-.4s1.5.4 2.5.4c1.5 0 2.7-.8 2.7-2.4C17.2 13.1 14.9 11 12 11Z"/>
        </svg>
    </button>

    <div x-show="!isMinimized"
         x-transition.opacity.duration.200ms
         :style="`left: ${posX}px`"
         class="fixed bottom-24 z-20 w-32 sm:bottom-6 sm:w-36">
        <div x-show="bubble"
             x-transition
             :style="bubblePositionStyle()"
             class="pointer-events-auto absolute bottom-full mb-2 hidden w-64 max-w-[calc(100vw-2rem)] rounded-2xl border-2 border-orange-300 bg-white p-3 text-xs text-gray-800 shadow-xl lg:block">
            <button type="button"
                    x-on:click="minimize()"
                    aria-label="Thu gọn thú cưng"
                    title="Thu gọn"
                    class="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full border border-orange-200 bg-white text-slate-600 shadow-sm transition hover:bg-orange-50 hover:text-orange-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.75" stroke-linecap="round" aria-hidden="true">
                    <path d="M5 12h14"/>
                </svg>
            </button>
            <p x-text="message" class="pr-2 leading-relaxed"></p>
            <div class="mt-2 flex flex-wrap gap-1.5 border-t border-orange-100 pt-2">
                <button type="button" x-on:click="makeHappy()" class="rounded-full bg-orange-100 px-2 py-1 text-[10px] font-bold text-orange-700 hover:bg-orange-200">Vuốt ve</button>
                <button type="button" x-show="state !== 'sleeping'" x-on:click="goToSleep(true)" class="rounded-full bg-indigo-50 px-2 py-1 text-[10px] font-bold text-indigo-700 hover:bg-indigo-100">Cho bé ngủ</button>
                <button type="button" x-show="state === 'sleeping'" x-on:click="wakeUp()" class="rounded-full bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-700 hover:bg-emerald-100">Đánh thức</button>
                @auth
                    <a href="{{ route('my-pets.index') }}" class="rounded-full bg-gray-100 px-2 py-1 text-[10px] font-bold text-gray-700 hover:bg-gray-200">Đổi bé</a>
                @endauth
            </div>
        </div>

        <button type="button" x-on:click="makeHappy()" class="pointer-events-auto group block w-full cursor-pointer text-center" :title="`Vuốt ve ${name}`">
            <div :class="direction < 0 ? '-scale-x-100' : ''" class="relative mx-auto h-20 w-28 transition-transform sm:h-24 sm:w-32">
                <template x-for="petState in states" :key="petState">
                    <div x-show="state === petState" class="absolute inset-0">
                        <img x-show="imageOk[petState]" :src="state === petState && imageOk[petState] ? `${baseUrl}/${type}/${petState}.gif` : null"
                             x-on:load="imageOk[petState] = true" x-on:error="imageOk[petState] = false"
                             :alt="`${name} - ${petState}`" class="h-full w-full object-contain drop-shadow-md">
                        <div x-show="!imageOk[petState]" class="flex h-full w-full flex-col items-center justify-center rounded-2xl border-2 border-dashed border-orange-300 bg-orange-50/95 shadow-md">
                            <span class="text-4xl" :class="petState === 'walking' ? 'animate-bounce' : ''" x-text="emoji"></span>
                            <span class="mt-1 max-w-full truncate px-1 text-[9px] font-bold text-orange-700" x-text="`[${type} - ${petState}]`"></span>
                        </div>
                    </div>
                </template>
            </div>
        </button>

        <div class="pointer-events-auto mt-0.5 flex max-w-full items-center justify-center gap-1">
            <button type="button"
                    x-on:click="makeHappy()"
                    :title="`Vuốt ve ${name}`"
                    class="min-w-0 truncate rounded-full bg-orange-600 px-2.5 py-0.5 text-[10px] font-bold text-white shadow transition hover:bg-orange-700">
                <span x-text="`${name} · ${stateLabels[state]}`"></span>
            </button>
            <button type="button"
                    x-on:click="minimize()"
                    :class="(bubble || isMinimized) ? 'lg:hidden' : ''"
                    aria-label="Thu gọn thú cưng"
                    title="Thu gọn"
                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-orange-200 bg-white/95 text-slate-600 shadow-sm transition hover:bg-orange-50 hover:text-orange-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.75" stroke-linecap="round" aria-hidden="true">
                    <path d="M5 12h14"/>
                </svg>
            </button>
        </div>
    </div>
</div>

@once
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('virtualPetWidget', (options) => ({
            ...options,
            states: ['walking', 'idle', 'happy', 'sleeping'],
            stateLabels: { walking: 'đi dạo', idle: 'nghỉ', happy: 'vui vẻ', sleeping: 'ngủ' },
            reducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
            imageOk: Object.fromEntries(['walking', 'idle', 'happy', 'sleeping'].map((petState) => [petState, !window.matchMedia('(prefers-reduced-motion: reduce)').matches])),
            state: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'idle' : 'walking',
            posX: 24,
            direction: 1,
            // Keep the mobile viewport and its primary CTAs unobstructed on first paint.
            // The pet remains tappable and can open its bubble on demand.
            bubble: false,
            isMinimized: false,
            hasGreeted: false,
            message: options.messages[0] ?? '',
            messageIndex: 0,
            lastActivity: Date.now(),
            movementTimer: null,
            stateTimer: null,
            stateEndsAt: 0,
            restoredRemainingMs: null,
            sleepTimer: null,
            messageTimer: null,
            manualSleep: false,
            minimizedByChat: false,
            initialized: false,
            persistenceBound: false,
            lastSavedAt: 0,

            init() {
                if (this.initialized) return;
                this.initialized = true;

                const restored = this.restoreState();
                this.keepInViewport();

                if (this.reducedMotion) {
                    this.bubble = false;
                    if (this.state === 'walking' || this.state === 'happy') {
                        this.state = 'idle';
                    }
                    this.bindPersistenceEvents();
                    this.saveState(true);
                    return;
                }

                if (!restored) {
                    this.bubble = window.innerWidth >= 1024;
                    this.messageIndex = 0;
                    this.message = this.messages[0] ?? '';
                    if (this.bubble) {
                        this.hasGreeted = true;
                    }
                    this.scheduleIdle();
                } else {
                    if (this.hasGreeted) {
                        this.bubble = false;
                        if (this.isGreetingMessage(this.message) && this.messages.length > 1) {
                            const nextIdx = this.nextNonGreetingIndex(this.messageIndex);
                            this.messageIndex = nextIdx;
                            this.message = this.messages[nextIdx] ?? this.message;
                        }
                    } else {
                        this.bubble = window.innerWidth >= 1024 && !this.isMinimized;
                        if (this.bubble) {
                            this.hasGreeted = true;
                        }
                    }

                    if (!this.isMinimized) {
                        this.resumeStateTimer();
                    }
                }

                this.movementTimer = setInterval(() => {
                    if (this.isMinimized || this.state !== 'walking') return;
                    const maxX = this.maxPosition();
                    this.posX += this.direction * 2;
                    if (this.posX >= maxX) { this.posX = maxX; this.direction = -1; }
                    if (this.posX <= 24) { this.posX = 24; this.direction = 1; }
                    this.saveState(false);
                }, 40);

                this.sleepTimer = setInterval(() => {
                    if (this.isMinimized) return;
                    if (Date.now() - this.lastActivity >= 45000 && this.state !== 'sleeping') this.goToSleep(false);
                }, 1000);

                this.messageTimer = setInterval(() => this.nextMessage(), 12000);
                this.bindPersistenceEvents();
                this.saveState(true);
            },

            storageKey() {
                return `petstation_virtual_pet_state_${this.userId}_${this.petId}`;
            },

            minPosition() {
                return 16;
            },

            widgetWidth() {
                return window.innerWidth < 640 ? 128 : 144;
            },

            maxPosition() {
                return Math.max(16, window.innerWidth - this.widgetWidth() - 16);
            },

            computePercentX() {
                const minX = this.minPosition();
                const span = this.maxPosition() - minX;
                if (span <= 0) return 0;
                return Math.min(1, Math.max(0, (this.posX - minX) / span));
            },

            keepInViewport() {
                this.posX = Math.min(Math.max(this.minPosition(), this.posX), this.maxPosition());
                if (window.innerWidth < 1024) {
                    this.bubble = false;
                }
                if (this.initialized) {
                    this.saveState(false);
                }
            },

            getRemainingStateMs() {
                if (this.state === 'sleeping') return 0;
                if (this.stateEndsAt > Date.now()) {
                    return Math.max(0, this.stateEndsAt - Date.now());
                }
                return typeof this.restoredRemainingMs === 'number' ? this.restoredRemainingMs : 0;
            },

            isGreetingMessage(text) {
                return typeof text === 'string' && /^(Xin chào|Chào )/i.test(text.trim());
            },

            nextNonGreetingIndex(currentIndex) {
                if (!this.messages.length) return 0;
                for (let offset = 1; offset <= this.messages.length; offset += 1) {
                    const candidate = (currentIndex + offset) % this.messages.length;
                    if (!this.isGreetingMessage(this.messages[candidate])) {
                        return candidate;
                    }
                }
                return (currentIndex + 1) % this.messages.length;
            },

            restoreState() {
                try {
                    const raw = window.sessionStorage.getItem(this.storageKey());
                    if (!raw) return false;
                    const saved = JSON.parse(raw);
                    if (!saved || typeof saved !== 'object') return false;

                    if (typeof saved.isMinimized === 'boolean') {
                        this.isMinimized = saved.isMinimized;
                    }
                    if (typeof saved.percentX === 'number' && Number.isFinite(saved.percentX)) {
                        const clampedPercent = Math.min(1, Math.max(0, saved.percentX));
                        const minX = this.minPosition();
                        const span = Math.max(0, this.maxPosition() - minX);
                        this.posX = Math.round(minX + clampedPercent * span);
                    } else if (typeof saved.posX === 'number' && Number.isFinite(saved.posX)) {
                        this.posX = saved.posX;
                    }
                    if (saved.direction === 1 || saved.direction === -1) {
                        this.direction = saved.direction;
                    }
                    if (this.states.includes(saved.state)) {
                        this.state = saved.state;
                    }
                    this.manualSleep = Boolean(saved.manualSleep);
                    this.hasGreeted = Boolean(saved.hasGreeted);

                    if (typeof saved.remainingStateMs === 'number' && Number.isFinite(saved.remainingStateMs) && saved.remainingStateMs > 0) {
                        this.restoredRemainingMs = Math.min(saved.remainingStateMs, 15000);
                    }
                    if (typeof saved.lastActivity === 'number' && Number.isFinite(saved.lastActivity)) {
                        this.lastActivity = this.state === 'sleeping'
                            ? saved.lastActivity
                            : Math.max(saved.lastActivity, Date.now() - 5000);
                    }
                    if (Number.isInteger(saved.messageIndex) && saved.messageIndex >= 0 && saved.messageIndex < this.messages.length) {
                        this.messageIndex = saved.messageIndex;
                        this.message = this.messages[this.messageIndex] ?? this.message;
                    }
                    return true;
                } catch (_) {
                    return false;
                }
            },

            saveState(force = false) {
                const now = Date.now();
                if (!force && now - this.lastSavedAt < 500) return;
                this.lastSavedAt = now;
                const payload = {
                    isMinimized: this.minimizedByChat ? false : Boolean(this.isMinimized),
                    percentX: this.computePercentX(),
                    posX: Math.round(this.posX),
                    direction: this.direction === -1 ? -1 : 1,
                    state: this.state,
                    remainingStateMs: this.getRemainingStateMs(),
                    manualSleep: Boolean(this.manualSleep),
                    hasGreeted: Boolean(this.hasGreeted),
                    messageIndex: this.messageIndex,
                    lastActivity: this.lastActivity,
                    updatedAt: now,
                };
                try {
                    window.sessionStorage.setItem(this.storageKey(), JSON.stringify(payload));
                } catch (_) {}
            },

            bindPersistenceEvents() {
                if (this.persistenceBound) return;
                this.persistenceBound = true;
                const persistNow = () => this.saveState(true);
                window.addEventListener('pagehide', persistNow);
                window.addEventListener('beforeunload', persistNow);
                document.addEventListener('visibilitychange', () => {
                    if (document.visibilityState === 'hidden') persistNow();
                });
            },

            resumeStateTimer() {
                const remaining = typeof this.restoredRemainingMs === 'number' && this.restoredRemainingMs > 0
                    ? Math.max(400, this.restoredRemainingMs)
                    : null;
                this.restoredRemainingMs = null;

                if (this.state === 'walking') {
                    this.scheduleIdle(remaining);
                } else if (this.state === 'idle') {
                    this.scheduleWalk(remaining);
                } else if (this.state === 'happy') {
                    clearTimeout(this.stateTimer);
                    const delay = remaining ?? 3000;
                    this.stateEndsAt = Date.now() + delay;
                    this.stateTimer = setTimeout(() => {
                        this.state = 'walking';
                        this.scheduleIdle();
                        this.saveState(true);
                    }, delay);
                }
            },

            bubblePositionStyle() {
                const width = Math.min(256, window.innerWidth - 32);
                const centeredLeft = this.posX + (this.widgetWidth() / 2) - (width / 2);
                const viewportLeft = Math.min(Math.max(16, centeredLeft), window.innerWidth - width - 16);
                return `left: ${viewportLeft - this.posX}px; width: ${width}px`;
            },

            minimize() {
                clearTimeout(this.stateTimer);
                this.isMinimized = true;
                this.minimizedByChat = false;
                this.bubble = false;
                this.saveState(true);
            },

            handleChatState(isOpen) {
                if (isOpen) {
                    this.minimizedByChat = !this.isMinimized;
                    if (this.minimizedByChat) {
                        clearTimeout(this.stateTimer);
                        this.isMinimized = true;
                        this.bubble = false;
                    }
                    return;
                }
                if (this.minimizedByChat) {
                    this.minimizedByChat = false;
                    this.isMinimized = false;
                    this.keepInViewport();
                    if (!this.reducedMotion) {
                        this.resumeStateTimer();
                    }
                    this.saveState(true);
                }
            },

            restore() {
                this.minimizedByChat = false;
                this.isMinimized = false;
                this.keepInViewport();
                this.wakeUp();
            },

            markActivity() {
                this.lastActivity = Date.now();
                if (this.isMinimized) return;
                if (this.state === 'sleeping') {
                    if (this.manualSleep) return;
                    this.wakeUp();
                }
            },

            wakeUp() {
                this.manualSleep = false;
                this.state = 'idle';
                this.message = `${this.name} thức dậy rồi nè!`;
                this.bubble = window.innerWidth >= 1024;
                if (this.bubble) this.hasGreeted = true;
                this.scheduleWalk();
                this.saveState(true);
            },

            scheduleIdle(durationMs = null) {
                clearTimeout(this.stateTimer);
                const delay = durationMs ?? (5000 + Math.random() * 3000);
                this.stateEndsAt = Date.now() + delay;
                this.stateTimer = setTimeout(() => {
                    if (this.state !== 'walking' || this.isMinimized) return;
                    this.state = 'idle';
                    this.scheduleWalk();
                    this.saveState(true);
                }, delay);
            },

            scheduleWalk(durationMs = null) {
                clearTimeout(this.stateTimer);
                const delay = durationMs ?? (3000 + Math.random() * 2000);
                this.stateEndsAt = Date.now() + delay;
                this.stateTimer = setTimeout(() => {
                    if (this.state !== 'idle' || this.isMinimized) return;
                    this.state = 'walking';
                    this.scheduleIdle();
                    this.saveState(true);
                }, delay);
            },

            makeHappy() {
                this.markActivity();
                clearTimeout(this.stateTimer);
                this.manualSleep = false;
                this.state = 'happy';
                this.message = `${this.name} thích lắm! Cảm ơn bạn nha 💛`;
                this.bubble = window.innerWidth >= 1024;
                if (this.bubble) this.hasGreeted = true;
                this.stateEndsAt = Date.now() + 3000;
                this.stateTimer = setTimeout(() => {
                    if (this.isMinimized) return;
                    this.state = 'walking';
                    this.scheduleIdle();
                    this.saveState(true);
                }, 3000);
                this.saveState(true);
            },

            goToSleep(isUserAction = true) {
                clearTimeout(this.stateTimer);
                this.stateEndsAt = 0;
                this.manualSleep = isUserAction;
                this.state = 'sleeping';
                this.message = `${this.name} ngủ ngon nhé... zzz`;
                this.bubble = isUserAction && window.innerWidth >= 1024;
                if (isUserAction) this.lastActivity = Date.now() - 45000;
                this.saveState(true);
            },

            nextMessage() {
                if (window.innerWidth < 1024 || this.isMinimized || this.state === 'sleeping' || !this.messages.length) return;
                const nextIdx = this.hasGreeted && this.messages.length > 1
                    ? this.nextNonGreetingIndex(this.messageIndex)
                    : (this.messageIndex + 1) % this.messages.length;
                this.messageIndex = nextIdx;
                this.message = this.messages[this.messageIndex];
                this.bubble = true;
                this.hasGreeted = true;
                this.saveState(false);
            }
        }));
    });
</script>
@endonce
