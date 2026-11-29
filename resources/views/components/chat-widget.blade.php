@php
    $chatHistory = app(\App\Services\Chat\ChatConversationStore::class)->history(request());
    $chatEnabled = (bool) config('services.gemini.enabled') && trim((string) config('services.gemini.key')) !== '';
    $quickPrompts = [
        'Tìm thức ăn phù hợp cho bé',
        'Bảng giá Spa theo cân nặng',
        'Hướng dẫn thanh toán',
    ];
    if (auth()->check()) {
        $quickPrompts[] = 'Kiểm tra đơn hàng của tôi';
        $quickPrompts[] = 'Lịch Spa sắp tới';
    }
    $chatConfig = [
        'history' => $chatHistory,
        'messageUrl' => route('chat.messages.store'),
        'historyUrl' => route('chat.history.destroy'),
        'shopUrl' => route('shop.index'),
        'spaUrl' => route('spa.index'),
        'csrfToken' => csrf_token(),
        'authenticated' => auth()->check(),
        'enabled' => $chatEnabled,
        'maxLength' => \App\Services\Chat\ChatGuardrailService::MAX_INPUT_LENGTH,
    ];
@endphp

<div x-data="petstationChat({{ \Illuminate\Support\Js::from($chatConfig) }})"
     x-on:keydown.escape.window="if (open) close()"
     class="relative">
    <button x-ref="launcher"
            x-cloak
            x-show="!open"
            x-transition:enter="transition duration-200 ease-out"
            x-transition:enter-start="translate-y-2 opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            type="button"
            x-on:click="show()"
            class="fixed bottom-20 right-4 z-30 inline-flex min-h-12 items-center gap-2 rounded-full bg-gradient-to-r from-orange-500 to-orange-600 px-4 py-3 text-sm font-black text-white shadow-xl shadow-orange-950/20 ring-1 ring-orange-400 transition hover:-translate-y-0.5 hover:shadow-2xl focus:outline-none focus-visible:ring-4 focus-visible:ring-teal-300 motion-reduce:transform-none sm:bottom-5 sm:right-5"
            aria-label="Hỏi PetStation"
            :aria-expanded="open.toString()"
            aria-controls="petstation-chat-dialog">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M8 10h.01M12 10h.01M16 10h.01"/><path d="M21 11.5a8.4 8.4 0 0 1-9 8 9.8 9.8 0 0 1-4-.8L3 20l1.4-4A8 8 0 1 1 21 11.5Z"/>
        </svg>
        <span>Hỏi PetStation</span>
        <span x-show="unread" class="absolute right-0 top-0 h-3 w-3 rounded-full bg-teal-300 ring-2 ring-white" aria-label="Có phản hồi mới"></span>
    </button>

    <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-30 bg-slate-950/35 backdrop-blur-[1px] sm:hidden" aria-hidden="true"></div>

    <section x-ref="dialog"
             id="petstation-chat-dialog"
             x-cloak
             x-show="open"
             x-transition:enter="transition duration-200 ease-out"
             x-transition:enter-start="translate-y-5 opacity-0 sm:translate-y-2 sm:scale-95"
             x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
             x-transition:leave="transition duration-150 ease-in"
             x-transition:leave-start="translate-y-0 opacity-100 sm:scale-100"
             x-transition:leave-end="translate-y-5 opacity-0 sm:translate-y-2 sm:scale-95"
             x-on:keydown.tab="trapFocus($event)"
             role="dialog"
             aria-modal="true"
             aria-labelledby="petstation-chat-title"
             aria-describedby="petstation-chat-privacy"
             class="fixed inset-x-3 bottom-3 z-40 flex max-h-[calc(100dvh-1.5rem)] flex-col overflow-hidden rounded-3xl border border-white/80 bg-stone-50 shadow-2xl shadow-slate-950/30 sm:inset-x-auto sm:bottom-5 sm:right-5 sm:max-h-[70vh] sm:w-[380px]">
        <header class="flex shrink-0 items-center gap-3 bg-gradient-to-r from-teal-800 to-teal-700 px-4 py-3.5 text-white">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-amber-300 text-xl text-slate-900 shadow-inner" aria-hidden="true">🐾</span>
            <div class="min-w-0 flex-1">
                <h2 id="petstation-chat-title" class="truncate text-base font-black">Trợ lý PetStation</h2>
                <p class="mt-0.5 flex items-center gap-1.5 text-xs font-medium text-teal-50">
                    <span class="h-2 w-2 rounded-full bg-amber-300" aria-hidden="true"></span>
                    {{ $chatEnabled ? 'Sẵn sàng hỗ trợ khi dịch vụ hoạt động' : 'Đang tạm nghỉ — vẫn có thể điều hướng nhanh' }}
                </p>
            </div>
            <button type="button" x-on:click="clearHistory()" :disabled="sending || clearing" class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-teal-50 transition hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 disabled:cursor-not-allowed disabled:opacity-50 sm:flex sm:w-auto sm:px-2 sm:text-xs sm:font-bold" aria-label="Xóa lịch sử trò chuyện">
                <svg class="h-4 w-4 sm:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 10v6M14 10v6"/></svg>
                <span class="hidden sm:inline" x-text="clearing ? 'Đang xóa…' : 'Xóa lịch sử'"></span>
            </button>
            <button x-ref="closeButton" type="button" x-on:click="close()" class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-2xl leading-none text-white transition hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300" aria-label="Đóng trợ lý">×</button>
        </header>

        <div x-ref="messages" class="min-h-0 flex-1 space-y-3 overflow-y-auto px-4 py-4" role="log" aria-live="polite" aria-relevant="additions text">
            <div class="rounded-2xl rounded-tl-md border border-amber-200 bg-amber-50 p-3.5 text-sm leading-6 text-slate-700 shadow-sm">
                <p class="font-bold text-slate-900">{{ $chatEnabled ? 'Chào bạn! Mình có thể giúp gì cho bạn và bé hôm nay?' : 'Trợ lý đang tạm nghỉ.' }}</p>
                <p id="petstation-chat-privacy" class="mt-1.5 text-xs leading-5 text-slate-600">
                    Trợ lý dùng dữ liệu cửa hàng<span x-show="authenticated"> và thông tin đơn hàng, lịch Spa hoặc hồ sơ bé chính chủ khi bạn đăng nhập</span>. PetStation không chia sẻ dữ liệu của khách khác. Lịch sử chỉ lưu trong phiên hiện tại.
                </p>
            </div>

            <template x-for="(message, index) in messages" :key="message.id || index">
                <article :class="message.role === 'user' ? 'ml-8 rounded-br-md bg-orange-600 text-white' : 'mr-8 rounded-bl-md border border-stone-200 bg-white text-slate-700'" class="rounded-2xl px-3.5 py-3 text-sm leading-6 shadow-sm">
                    <p class="whitespace-pre-wrap break-words" x-text="message.text"></p>
                    <div x-show="message.links && message.links.length" class="mt-2.5 flex flex-wrap gap-2 border-t border-current/10 pt-2.5">
                        <template x-for="link in message.links" :key="`${link.label}-${link.url}`">
                            <a x-show="safeUrl(link.url)" :href="safeUrl(link.url)" class="inline-flex items-center rounded-full bg-teal-50 px-3 py-1.5 text-xs font-bold text-teal-800 ring-1 ring-teal-200 transition hover:bg-teal-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600" x-text="link.label"></a>
                        </template>
                    </div>
                </article>
            </template>

            @if($chatEnabled)
            <div x-show="messages.length === 0" class="space-y-2 pt-1" aria-label="Câu hỏi gợi ý">
                <p class="text-xs font-bold uppercase tracking-wide text-stone-500">Bạn có thể hỏi nhanh</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($quickPrompts as $prompt)
                        <button type="button" x-on:click="sendPrompt({{ \Illuminate\Support\Js::from($prompt) }})" :disabled="sending" class="rounded-full border border-orange-200 bg-white px-3 py-2 text-left text-xs font-bold text-orange-800 shadow-sm transition hover:border-orange-300 hover:bg-orange-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 disabled:cursor-not-allowed disabled:opacity-50">{{ $prompt }}</button>
                    @endforeach
                </div>
            </div>
            @else
            <div class="rounded-2xl border border-teal-200 bg-teal-50 p-4 text-sm text-slate-700" role="status">
                <p>Bạn vẫn có thể tiếp tục bằng các liên kết an toàn bên dưới:</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <a href="{{ route('shop.index') }}" class="rounded-full bg-white px-3 py-2 text-xs font-bold text-orange-800 ring-1 ring-orange-200">Xem sản phẩm</a>
                    <a href="{{ route('spa.index') }}" class="rounded-full bg-white px-3 py-2 text-xs font-bold text-teal-800 ring-1 ring-teal-200">Dịch vụ Spa</a>
                    @auth
                        <a href="{{ route('my-orders.index') }}" class="rounded-full bg-white px-3 py-2 text-xs font-bold text-slate-800 ring-1 ring-slate-200">Đơn hàng của tôi</a>
                    @endauth
                </div>
            </div>
            @endif

            <div x-show="sending" class="mr-16 flex items-center gap-2 rounded-2xl rounded-bl-md border border-stone-200 bg-white px-3.5 py-3 text-sm text-slate-600 shadow-sm" aria-live="polite">
                <span class="flex gap-1" aria-hidden="true"><i class="h-2 w-2 animate-bounce rounded-full bg-teal-600 [animation-delay:-.3s] motion-reduce:animate-none"></i><i class="h-2 w-2 animate-bounce rounded-full bg-teal-600 [animation-delay:-.15s] motion-reduce:animate-none"></i><i class="h-2 w-2 animate-bounce rounded-full bg-teal-600 motion-reduce:animate-none"></i></span>
                <span>Trợ lý đang soạn câu trả lời…</span>
            </div>

            <div x-show="error" class="rounded-2xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-900" role="alert">
                <p class="font-bold">Chưa thể gửi câu hỏi</p>
                <p class="mt-1 leading-5" x-text="error"></p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button type="button" x-on:click="retry()" :disabled="sending || !lastFailedMessage" class="rounded-full bg-red-700 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-red-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2 disabled:opacity-50">Thử lại</button>
                    <a :href="shopUrl" class="rounded-full bg-white px-3 py-1.5 text-xs font-bold text-slate-700 ring-1 ring-stone-300 hover:bg-stone-50">Cửa hàng</a>
                    <a :href="spaUrl" class="rounded-full bg-white px-3 py-1.5 text-xs font-bold text-teal-800 ring-1 ring-teal-300 hover:bg-teal-50">Đặt lịch Spa</a>
                </div>
            </div>
        </div>

        @if($chatEnabled)
        <form class="shrink-0 border-t border-stone-200 bg-white p-3" x-on:submit.prevent="send()">
            <label for="petstation-chat-input" class="sr-only">Nhập câu hỏi cho Trợ lý PetStation</label>
            <div class="flex items-end gap-2 rounded-2xl border border-stone-300 bg-stone-50 p-2 focus-within:border-teal-600 focus-within:ring-2 focus-within:ring-teal-100">
                <textarea x-ref="input" id="petstation-chat-input" x-model="draft" x-on:input="resizeInput()" x-on:keydown.enter="handleEnter($event)" :maxlength="maxLength" :disabled="sending" rows="1" placeholder="Nhập câu hỏi của bạn…" class="max-h-28 min-h-10 flex-1 resize-none border-0 bg-transparent px-2 py-2 text-base leading-6 text-slate-900 placeholder:text-stone-400 focus:ring-0 disabled:opacity-60 sm:text-sm"></textarea>
                <button type="submit" :disabled="sending || !draft.trim()" class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-orange-600 text-white transition hover:bg-orange-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-stone-300" :aria-label="sending ? 'Đang gửi câu hỏi' : 'Gửi câu hỏi'">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                </button>
            </div>
            <p class="mt-1.5 px-1 text-[11px] text-stone-500">Enter để gửi · Shift+Enter để xuống dòng</p>
        </form>
        @endif
    </section>
</div>

@once
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('petstationChat', (options) => ({
            ...options,
            open: false,
            sending: false,
            clearing: false,
            unread: false,
            draft: '',
            error: '',
            lastFailedMessage: '',
            lastFailedRequestId: '',
            pendingUserId: null,
            messageSequence: 0,
            messages: options.history.map((message, index) => ({ ...message, id: `history-${index}`, links: [] })),
            show() {
                this.open = true;
                this.unread = false;
                window.dispatchEvent(new CustomEvent('petstation-chat-state', { detail: { open: true } }));
                this.$nextTick(() => {
                    this.scrollToBottom();
                    this.$refs.input?.focus();
                });
            },

            close() {
                this.open = false;
                window.dispatchEvent(new CustomEvent('petstation-chat-state', { detail: { open: false } }));
                this.$nextTick(() => this.$refs.launcher?.focus());
            },

            sendPrompt(prompt) {
                if (this.sending) return;
                this.draft = prompt;
                this.$nextTick(() => this.send());
            },

            handleEnter(event) {
                if (event.shiftKey || event.isComposing) return;
                event.preventDefault();
                this.send();
            },

            async send(message = null, retrying = false, requestId = null) {
                const outgoing = (message ?? this.draft).trim();
                if (!outgoing || this.sending || outgoing.length > this.maxLength) return;
                const outgoingRequestId = requestId || this.createRequestId();

                this.sending = true;
                this.error = '';
                this.lastFailedMessage = '';
                this.lastFailedRequestId = '';
                if (!retrying) {
                    this.pendingUserId = `pending-${++this.messageSequence}`;
                    this.messages.push({ role: 'user', text: outgoing, links: [], id: this.pendingUserId });
                }
                this.$nextTick(() => this.scrollToBottom());

                const controller = new AbortController();
                const timeout = window.setTimeout(() => controller.abort(), 20000);
                try {
                    const response = await fetch(this.messageUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({ message: outgoing, request_id: outgoingRequestId }),
                        signal: controller.signal,
                    });
                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) throw { status: response.status, message: payload.message };

                    this.messages.push({
                        role: 'assistant',
                        text: typeof payload.message === 'string' ? payload.message : 'Mình chưa có câu trả lời phù hợp. Bạn thử diễn đạt lại nhé.',
                        links: this.safeLinks(payload.links),
                        id: `assistant-${++this.messageSequence}`,
                    });
                    if (this.draft.trim() === outgoing) this.draft = '';
                    this.pendingUserId = null;
                    this.lastFailedRequestId = '';
                    if (!this.open) this.unread = true;
                    this.$nextTick(() => {
                        this.resizeInput();
                        this.scrollToBottom();
                    });
                } catch (failure) {
                    this.lastFailedMessage = outgoing;
                    this.lastFailedRequestId = outgoingRequestId;
                    this.error = this.failureMessage(failure);
                    this.$nextTick(() => this.scrollToBottom());
                } finally {
                    window.clearTimeout(timeout);
                    this.sending = false;
                }
            },

            retry() {
                if (!this.lastFailedMessage || this.sending) return;
                this.send(this.lastFailedMessage, true, this.lastFailedRequestId);
            },

            async clearHistory() {
                if (this.sending || this.clearing || !window.confirm('Xóa lịch sử trò chuyện trong phiên hiện tại?')) return;
                this.clearing = true;
                this.error = '';
                try {
                    const response = await fetch(this.historyUrl, {
                        method: 'DELETE',
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
                    });
                    if (!response.ok) throw { status: response.status };
                    this.messages = [];
                    this.draft = '';
                    this.lastFailedMessage = '';
                    this.lastFailedRequestId = '';
                    this.pendingUserId = null;
                    this.$nextTick(() => this.$refs.input?.focus());
                } catch (failure) {
                    this.error = this.failureMessage(failure, true);
                } finally {
                    this.clearing = false;
                }
            },

            failureMessage(failure, clearing = false) {
                if (failure?.name === 'AbortError') return 'Phản hồi mất quá nhiều thời gian. Nội dung của bạn vẫn được giữ để thử lại.';
                if (!navigator.onLine) return 'Thiết bị đang mất kết nối mạng. Hãy kiểm tra kết nối rồi thử lại.';
                if (failure?.status === 419) return 'Phiên trang đã hết hạn. Hãy tải lại trang rồi gửi lại câu hỏi.';
                if (failure?.status === 429) return 'Trợ lý đang xử lý nhiều yêu cầu. Bạn vui lòng đợi một chút rồi thử lại.';
                if ([503, 504].includes(failure?.status)) return failure?.message || 'Trợ lý đang tạm nghỉ hoặc phản hồi chậm. Bạn có thể thử lại sau.';
                if (clearing) return 'Chưa thể xóa lịch sử lúc này. Bạn vui lòng thử lại.';
                return failure?.message || 'Không thể kết nối với trợ lý. Nội dung của bạn vẫn được giữ để thử lại.';
            },

            safeLinks(links) {
                if (!Array.isArray(links)) return [];
                return links.filter((link) => link && typeof link.label === 'string' && this.safeUrl(link.url))
                    .slice(0, 6)
                    .map((link) => ({ label: link.label.slice(0, 80), url: this.safeUrl(link.url) }));
            },

            createRequestId() {
                if (window.crypto?.randomUUID) return window.crypto.randomUUID();
                return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (character) => {
                    const random = Math.floor(Math.random() * 16);
                    return (character === 'x' ? random : (random & 0x3) | 0x8).toString(16);
                });
            },

            safeUrl(url) {
                if (typeof url !== 'string' || !url.startsWith('/') || url.startsWith('//')) return '';
                try {
                    const parsed = new URL(url, window.location.origin);
                    return parsed.origin === window.location.origin ? `${parsed.pathname}${parsed.search}${parsed.hash}` : '';
                } catch (_) {
                    return '';
                }
            },

            resizeInput() {
                const input = this.$refs.input;
                if (!input) return;
                input.style.height = 'auto';
                input.style.height = `${Math.min(input.scrollHeight, 112)}px`;
            },

            scrollToBottom() {
                const container = this.$refs.messages;
                if (container) container.scrollTop = container.scrollHeight;
            },

            trapFocus(event) {
                const focusable = [...this.$refs.dialog.querySelectorAll('button:not([disabled]), a[href], textarea:not([disabled])')]
                    .filter((element) => element.offsetParent !== null);
                if (!focusable.length) return;
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            },
        }));
    });
</script>
@endonce
