@props(['pet' => null])

@php
    $isGuest = ! $pet;
    $guest = config('pets.guest');
    $petName = $pet?->name ?? $guest['name'];
    $petType = $pet?->virtual_pet_type ?? $guest['virtual_pet_type'];
    $petSpecies = $pet?->species ?? $guest['species'];
    if (! config("pets.types.{$petType}")) {
        $petType = array_key_first(array_filter(config('pets.types'), fn ($type) => $type['species'] === $petSpecies))
            ?? $guest['virtual_pet_type'];
    }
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
        'name' => $petName,
        'type' => $petType,
        'emoji' => $emoji,
        'messages' => $messages,
        'baseUrl' => asset('images/pets'),
    ];
@endphp

<div x-data="virtualPetWidget({{ \Illuminate\Support\Js::from($petConfig) }})"
     x-init="init()"
     x-on:mousemove.window.debounce.500ms="markActivity()"
     x-on:keydown.window="markActivity()"
     x-on:touchstart.window="markActivity()"
     x-on:resize.window.debounce.150ms="keepInViewport()"
     x-on:petstation-chat-state.window="handleChatState($event.detail.open)"
     :style="`left: ${posX}px`"
     class="pointer-events-none fixed bottom-20 z-20 w-28 select-none sm:bottom-6 sm:w-36">
    <button x-cloak x-show="minimized" x-transition type="button" x-on:click="restore()" class="pointer-events-auto mr-auto flex items-center gap-1.5 rounded-full border border-orange-200 bg-white/95 px-3 py-2 text-xs font-black text-orange-700 shadow-lg backdrop-blur" :aria-label="`Hiện lại ${name}`">
        <span x-text="emoji"></span><span>Gọi bé</span>
    </button>

    <div x-cloak x-show="!minimized" x-transition.opacity.duration.200ms class="relative">
    <button type="button" x-on:click.stop="minimize()" class="pointer-events-auto absolute -right-1 -top-1 z-10 grid h-7 w-7 place-items-center rounded-full border border-stone-200 bg-white/95 text-base font-black leading-none text-stone-600 shadow-md transition hover:bg-stone-100 lg:hidden" aria-label="Thu gọn thú cưng" title="Thu gọn thú cưng">−</button>
    <div x-show="bubble" x-transition :style="bubblePositionStyle()" class="pointer-events-auto absolute bottom-full mb-2 hidden w-64 max-w-[calc(100vw-2rem)] rounded-2xl border-2 border-orange-300 bg-white p-3 text-xs text-gray-800 shadow-xl lg:block">
        <button type="button" x-on:click="minimize()" class="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full border border-orange-200 bg-white text-sm font-black leading-none text-stone-600 shadow-sm transition hover:bg-orange-50 hover:text-orange-700" aria-label="Thu gọn thú cưng" title="Thu gọn thú cưng">−</button>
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
                    <img x-show="imageOk[petState]" :src="!minimized && state === petState && imageOk[petState] ? `${baseUrl}/${type}/${petState}.gif` : null"
                         x-on:load="imageOk[petState] = true" x-on:error="imageOk[petState] = false"
                         :alt="`${name} - ${petState}`" class="h-full w-full object-contain drop-shadow-md">
                    <div x-show="!imageOk[petState]" class="flex h-full w-full flex-col items-center justify-center rounded-2xl border-2 border-dashed border-orange-300 bg-orange-50/95 shadow-md">
                        <span class="text-4xl" :class="petState === 'walking' ? 'animate-bounce' : ''" x-text="emoji"></span>
                        <span class="mt-1 max-w-full truncate px-1 text-[9px] font-bold text-orange-700" x-text="`[${type} - ${petState}]`"></span>
                    </div>
                </div>
            </template>
        </div>
        <span class="inline-block max-w-32 truncate rounded-full bg-orange-600 px-3 py-0.5 text-[10px] font-bold text-white shadow" x-text="`${name} · ${stateLabels[state]}`"></span>
    </button>
    </div>
</div>

@once
<script>
    document.addEventListener('alpine:init', () => {
        const STORAGE_KEY = 'petstation.virtualPet.minimized';
        const readStoredMinimized = () => {
            try {
                return window.localStorage.getItem(STORAGE_KEY) === '1';
            } catch (_) {
                return false;
            }
        };
        const writeStoredMinimized = (minimized) => {
            try {
                if (minimized) {
                    window.localStorage.setItem(STORAGE_KEY, '1');
                } else {
                    window.localStorage.removeItem(STORAGE_KEY);
                }
            } catch (_) {}
        };

        Alpine.data('virtualPetWidget', (options) => {
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const initialMinimized = readStoredMinimized();

            return {
            ...options,
            states: ['walking', 'idle', 'happy', 'sleeping'],
            stateLabels: { walking: 'đi dạo', idle: 'nghỉ', happy: 'vui vẻ', sleeping: 'ngủ' },
            reducedMotion,
            imageOk: Object.fromEntries(['walking', 'idle', 'happy', 'sleeping'].map((petState) => [petState, !reducedMotion])),
            state: initialMinimized ? 'sleeping' : (reducedMotion ? 'idle' : 'walking'),
            posX: initialMinimized && window.innerWidth < 1024 ? 16 : 24,
            direction: 1,
            // Keep the mobile viewport and its primary CTAs unobstructed on first paint.
            // The pet remains tappable and can open its bubble on demand.
            bubble: !initialMinimized && !reducedMotion && window.innerWidth >= 1024,
            minimized: initialMinimized,
            message: options.messages[0],
            messageIndex: 0,
            lastActivity: Date.now(),
            movementTimer: null,
            stateTimer: null,
            sleepTimer: null,
            manualSleep: initialMinimized,
            minimizedByChat: false,

            init() {
                this.keepInViewport();
                if (this.reducedMotion) {
                    this.bubble = false;
                    return;
                }
                this.movementTimer = setInterval(() => {
                    if (this.minimized || this.state !== 'walking') return;
                    const maxX = this.maxPosition();
                    this.posX += this.direction * 2;
                    if (this.posX >= maxX) { this.posX = maxX; this.direction = -1; }
                    if (this.posX <= 24) { this.posX = 24; this.direction = 1; }
                }, 40);
                if (!this.minimized) {
                    this.scheduleIdle();
                }
                this.sleepTimer = setInterval(() => {
                    if (!this.minimized && Date.now() - this.lastActivity >= 45000 && this.state !== 'sleeping') this.goToSleep(false);
                }, 1000);
                setInterval(() => this.nextMessage(), 12000);
            },

            widgetWidth() {
                return window.innerWidth < 640 ? 112 : 144;
            },

            maxPosition() {
                const rightReserve = window.innerWidth >= 640 ? 204 : 16;
                return Math.max(16, window.innerWidth - this.widgetWidth() - rightReserve);
            },

            keepInViewport() {
                this.posX = Math.min(Math.max(16, this.posX), this.maxPosition());
            },

            bubblePositionStyle() {
                const width = Math.min(256, window.innerWidth - 32);
                const centeredLeft = this.posX + (this.widgetWidth() / 2) - (width / 2);
                const viewportLeft = Math.min(Math.max(16, centeredLeft), window.innerWidth - width - 16);
                return `left: ${viewportLeft - this.posX}px; width: ${width}px`;
            },

            minimize(persist = true) {
                clearTimeout(this.stateTimer);
                this.minimized = true;
                this.bubble = false;
                this.manualSleep = true;
                this.state = 'sleeping';
                if (persist) {
                    this.minimizedByChat = false;
                    writeStoredMinimized(true);
                }
                if (window.innerWidth < 1024) {
                    this.posX = 16;
                }
            },

            handleChatState(isOpen) {
                if (isOpen) {
                    if (!this.minimized) {
                        this.minimizedByChat = true;
                        this.posX = 16;
                        this.minimize(false);
                    }
                    return;
                }
                if (this.minimizedByChat) {
                    this.minimizedByChat = false;
                    this.restore(false);
                }
            },

            restore(persist = true) {
                this.minimized = false;
                this.minimizedByChat = false;
                if (persist) {
                    writeStoredMinimized(false);
                }
                if (this.reducedMotion) {
                    this.manualSleep = false;
                    this.state = 'idle';
                    this.bubble = false;
                    return;
                }
                this.wakeUp();
            },

            markActivity() {
                this.lastActivity = Date.now();
                if (this.minimized) return;
                if (this.state === 'sleeping') {
                    if (this.manualSleep) return;
                    this.wakeUp();
                }
            },

            wakeUp() {
                this.manualSleep = false;
                this.state = 'idle';
                this.message = `${this.name} thức dậy rồi nè!`;
                this.bubble = !this.reducedMotion;
                if (!this.reducedMotion) {
                    this.scheduleWalk();
                }
            },

            scheduleIdle() {
                clearTimeout(this.stateTimer);
                this.stateTimer = setTimeout(() => {
                    if (this.minimized || this.state !== 'walking') return;
                    this.state = 'idle';
                    this.scheduleWalk();
                }, 5000 + Math.random() * 3000);
            },

            scheduleWalk() {
                clearTimeout(this.stateTimer);
                this.stateTimer = setTimeout(() => {
                    if (this.minimized || this.state !== 'idle') return;
                    this.state = 'walking';
                    this.scheduleIdle();
                }, 3000 + Math.random() * 2000);
            },

            makeHappy() {
                this.markActivity();
                clearTimeout(this.stateTimer);
                this.manualSleep = false;
                this.state = 'happy';
                this.message = `${this.name} thích lắm! Cảm ơn bạn nha 💛`;
                this.bubble = true;
                this.stateTimer = setTimeout(() => {
                    if (this.minimized) return;
                    this.state = this.reducedMotion ? 'idle' : 'walking';
                    if (!this.reducedMotion) {
                        this.scheduleIdle();
                    }
                }, 3000);
            },

            goToSleep(isUserAction = true) {
                clearTimeout(this.stateTimer);
                this.manualSleep = isUserAction;
                this.state = 'sleeping';
                this.message = `${this.name} ngủ ngon nhé... zzz`;
                this.bubble = isUserAction && !this.minimized;
                if (isUserAction) this.lastActivity = Date.now() - 45000;
            },

            nextMessage() {
                if (window.innerWidth < 1024 || this.minimized || this.state === 'sleeping' || !this.messages.length) return;
                this.messageIndex = (this.messageIndex + 1) % this.messages.length;
                this.message = this.messages[this.messageIndex];
                this.bubble = true;
            }
            };
        });
    });
</script>
@endonce
