@props([
    'statusUrl',
    'initialPaymentStatus' => 'unpaid',
    'initialOrderStatus' => 'pending',
    'enabled' => false,
    'intervalMs' => 4500,
    'maxDurationMs' => 900000,
])

@pushOnce('scripts')
<script>
window.petStationVietQrPoller = function (config) {
    return {
        paymentStatus: config.initialPaymentStatus,
        lifecycleStatus: config.initialOrderStatus,
        isPaid: config.initialPaymentStatus !== 'unpaid',
        justPaid: false,
        polling: false,
        timedOut: false,
        timerId: null,
        startedAt: Date.now(),
        intervalMs: config.intervalMs || 4500,
        maxDurationMs: config.maxDurationMs || 900000,
        statusUrl: config.statusUrl,
        enabled: Boolean(config.enabled),
        _visibilityHandler: null,
        _pageHideHandler: null,

        init() {
            if (!this.enabled || this.isPaid) {
                return;
            }

            this._visibilityHandler = () => {
                if (document.hidden) {
                    this.stopPolling();
                } else if (!this.isPaid && !this.timedOut) {
                    this.checkStatus();
                    this.startPolling();
                }
            };

            this._pageHideHandler = () => this.stopPolling();

            document.addEventListener('visibilitychange', this._visibilityHandler);
            window.addEventListener('pagehide', this._pageHideHandler);

            if (!document.hidden) {
                this.startPolling();
            }
        },

        destroy() {
            this.stopPolling();
            if (this._visibilityHandler) {
                document.removeEventListener('visibilitychange', this._visibilityHandler);
            }
            if (this._pageHideHandler) {
                window.removeEventListener('pagehide', this._pageHideHandler);
            }
        },

        startPolling() {
            if (this.timerId || this.isPaid || this.timedOut || document.hidden) {
                return;
            }

            this.polling = true;
            this.timerId = setInterval(() => this.checkStatus(), this.intervalMs);
        },

        stopPolling() {
            if (this.timerId) {
                clearInterval(this.timerId);
                this.timerId = null;
            }
            this.polling = false;
        },

        async checkStatus() {
            if (this.isPaid || document.hidden) {
                this.stopPolling();
                return;
            }

            if (Date.now() - this.startedAt >= this.maxDurationMs) {
                this.timedOut = true;
                this.stopPolling();
                return;
            }

            try {
                const response = await fetch(this.statusUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    cache: 'no-store',
                });

                if (!response.ok) {
                    return;
                }

                const data = await response.json();
                if (data.payment_status) {
                    this.paymentStatus = data.payment_status;
                }
                if (data.order_status || data.status) {
                    this.lifecycleStatus = data.order_status || data.status;
                }

                if (data.is_paid) {
                    this.isPaid = true;
                    this.justPaid = true;
                    this.stopPolling();
                } else if (this.lifecycleStatus === 'cancelled') {
                    this.stopPolling();
                }
            } catch (error) {
                // Giữ nguyên polling ở chu kỳ kế tiếp nếu mạng chập chờn tạm thời.
            }
        },
    };
};
</script>
@endPushOnce
