<x-app-layout>
    @php
        $initialItems = old('items');
        if (! is_array($initialItems) || count($initialItems) === 0) {
            $firstService = $servicePayload->first();
            $initialItems = [
                [
                    'service_id' => $firstService['id'] ?? '',
                    'quantity'   => $firstService['minimum_quantity'] ?? 1,
                    'item_notes' => '',
                ],
            ];
        }
    @endphp

    <div class="max-w-6xl mx-auto space-y-6"
         x-data="orderPos(
             @js($servicePayload),
             @js($customers),
             @js($initialItems),
             {{ (int) old('customer_id', 0) }},
             {{ (int) old('discount_amount', 0) }},
             {{ (int) old('additional_fee', 0) }}
         )">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Buat Order Baru (POS)</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Cabang aktif: <strong class="text-indigo-600">{{ $branch->name }} ({{ $branch->code }})</strong>.
                    Harga final &amp; nomor nota selalu dihitung di server.
                </p>
            </div>
            <a href="{{ route('orders.index') }}" class="text-xs sm:text-sm font-semibold text-slate-500 hover:text-slate-800">
                &larr; Kembali ke Daftar Order
            </a>
        </div>

        @if ($errors->any())
            <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs sm:text-sm space-y-1">
                <div class="font-bold">Terjadi kesalahan validasi:</div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('orders.store') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            @csrf

            <!-- Kolom Kiri (2/3): Pelanggan & Item Layanan -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Card Pelanggan -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700">1. Data Pelanggan</h2>
                        <a href="{{ route('customers.create') }}" target="_blank"
                           class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                            + Pelanggan Baru
                        </a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Cari Cepat (Nama / No. HP)</label>
                            <input type="text" x-model="customerSearch"
                                   placeholder="Ketik nama atau 08..."
                                   class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Pilih Pelanggan *</label>
                            <select name="customer_id" x-model.number="customerId" required
                                    class="w-full px-3.5 py-2 bg-white border border-slate-300 rounded-xl text-xs sm:text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                                <option value="">-- Pilih Pelanggan --</option>
                                <template x-for="cust in filteredCustomers" :key="cust.id">
                                    <option :value="cust.id" :selected="cust.id === customerId"
                                            x-text="`${cust.name} (${cust.phone}) [${cust.type}]`"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Card Item Layanan -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700">2. Item Layanan Laundry</h2>
                            <p class="text-[11px] text-slate-400 mt-0.5">Tambahkan satu atau beberapa layanan kiloan, satuan, sepatu, atau karpet.</p>
                        </div>
                        <button type="button" @click="addItem()"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-xl text-xs font-bold transition">
                            <span>+ Tambah Item</span>
                        </button>
                    </div>

                    <div class="space-y-4">
                        <template x-for="(item, index) in items" :key="index">
                            <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/80 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-500 uppercase" x-text="`Item #${index + 1}`"></span>
                                    <button type="button" x-show="items.length > 1" @click="removeItem(index)"
                                            class="text-xs font-bold text-rose-600 hover:text-rose-800">
                                        Hapus
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                    <div class="sm:col-span-6">
                                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Layanan *</label>
                                        <select :name="`items[${index}][service_id]`"
                                                x-model.number="item.service_id"
                                                @change="onServiceChange(index)"
                                                required
                                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs sm:text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                                            <option value="">-- Pilih Layanan --</option>
                                            <template x-for="svc in services" :key="svc.id">
                                                <option :value="svc.id" :selected="svc.id === Number(item.service_id)"
                                                        x-text="`[${svc.category}] ${svc.name} — Rp ${formatRupiah(svc.effective_price)}/${svc.unit}`"></option>
                                            </template>
                                        </select>
                                    </div>

                                    <div class="sm:col-span-3">
                                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                                            Kuantitas (<span x-text="getService(item.service_id)?.unit || 'unit'"></span>) *
                                        </label>
                                        <input type="number"
                                               :name="`items[${index}][quantity]`"
                                               x-model="item.quantity"
                                               :step="getService(item.service_id)?.quantity_step || 0.001"
                                               :min="getService(item.service_id)?.minimum_quantity || 0.001"
                                               required
                                               class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs sm:text-sm font-mono focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                                        <div class="text-[10px] text-slate-400 mt-0.5" x-show="getService(item.service_id)">
                                            Min: <span x-text="getService(item.service_id)?.minimum_quantity"></span>
                                            <span x-text="getService(item.service_id)?.unit"></span>
                                        </div>
                                    </div>

                                    <div class="sm:col-span-3 text-right">
                                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Estimasi Subtotal</label>
                                        <div class="py-2 px-3 rounded-xl bg-white border border-slate-200 font-mono font-bold text-slate-800 text-xs sm:text-sm">
                                            Rp <span x-text="formatRupiah(itemSubtotal(item))"></span>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <input type="text"
                                           :name="`items[${index}][item_notes]`"
                                           x-model="item.item_notes"
                                           placeholder="Catatan item (opsional: noda kerah, pisahkan warna, dll)..."
                                           class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan (1/3): Ringkasan & Simpan -->
            <div class="space-y-6">
                <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4 sticky top-24">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700">3. Ringkasan Estimasi</h2>

                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200/70 text-[11px] text-amber-800 leading-relaxed">
                        <strong>Info:</strong> Nominal di layar ini hanya <em>estimasi kasir</em>. Harga cabang aktif &amp; total resmi akan dihitung ulang oleh server saat disimpan.
                    </div>

                    <div class="space-y-3 text-xs sm:text-sm">
                        <div class="flex justify-between text-slate-600">
                            <span>Estimasi Subtotal</span>
                            <span class="font-mono font-bold text-slate-900">Rp <span x-text="formatRupiah(estimatedSubtotal())"></span></span>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Diskon Order (Rp)</label>
                            <input type="number" name="discount_amount" x-model.number="discountAmount" min="0" step="1"
                                   class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-mono focus:bg-white focus:border-indigo-500">
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Biaya Tambahan / Express (Rp)</label>
                            <input type="number" name="additional_fee" x-model.number="additionalFee" min="0" step="1"
                                   class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-mono focus:bg-white focus:border-indigo-500">
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Catatan Order</label>
                            <textarea name="notes" rows="2" placeholder="Catatan umum untuk nota..."
                                      class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:border-indigo-500">{{ old('notes') }}</textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-200 flex justify-between items-center">
                            <span class="font-bold text-slate-800">Estimasi Total</span>
                            <span class="text-xl font-black font-mono text-indigo-600">
                                Rp <span x-text="formatRupiah(estimatedTotal())"></span>
                            </span>
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full py-3 px-4 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white rounded-xl text-sm font-extrabold shadow-lg shadow-indigo-600/25 transition">
                        Simpan &amp; Terbitkan Nota
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script>
        function orderPos(services, customers, initialItems, initialCustomerId, initialDiscount, initialFee) {
            return {
                services: services || [],
                customers: customers || [],
                customerSearch: '',
                customerId: initialCustomerId || '',
                discountAmount: initialDiscount || 0,
                additionalFee: initialFee || 0,
                items: initialItems && initialItems.length ? initialItems : [{ service_id: '', quantity: 1, item_notes: '' }],

                get filteredCustomers() {
                    const q = this.customerSearch.trim().toLowerCase();
                    if (!q) return this.customers;
                    return this.customers.filter(c =>
                        c.name.toLowerCase().includes(q) ||
                        c.phone.toLowerCase().includes(q) ||
                        c.id === Number(this.customerId)
                    );
                },

                getService(id) {
                    return this.services.find(s => s.id === Number(id)) || null;
                },

                onServiceChange(index) {
                    const svc = this.getService(this.items[index].service_id);
                    if (svc) {
                        const currentQty = parseFloat(this.items[index].quantity || 0);
                        if (!currentQty || currentQty < svc.minimum_quantity) {
                            this.items[index].quantity = svc.minimum_quantity;
                        }
                    }
                },

                addItem() {
                    const first = this.services[0];
                    this.items.push({
                        service_id: first ? first.id : '',
                        quantity: first ? first.minimum_quantity : 1,
                        item_notes: '',
                    });
                },

                removeItem(index) {
                    if (this.items.length > 1) {
                        this.items.splice(index, 1);
                    }
                },

                itemSubtotal(item) {
                    const svc = this.getService(item.service_id);
                    const qty = parseFloat(item.quantity || 0);
                    if (!svc || isNaN(qty) || qty <= 0) return 0;
                    return Math.round(svc.effective_price * qty);
                },

                estimatedSubtotal() {
                    return this.items.reduce((sum, item) => sum + this.itemSubtotal(item), 0);
                },

                estimatedTotal() {
                    const total = this.estimatedSubtotal() - (Number(this.discountAmount) || 0) + (Number(this.additionalFee) || 0);
                    return Math.max(0, total);
                },

                formatRupiah(value) {
                    return new Intl.NumberFormat('id-ID').format(Math.round(value || 0));
                }
            };
        }
    </script>
</x-app-layout>
